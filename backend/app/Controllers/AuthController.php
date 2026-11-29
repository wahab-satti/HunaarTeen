<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\{Api,Auth,Config,DatabaseConnection,InputValidator};
use App\Models\{BaseUser,TeenFreelancer};
use App\Services\GmailOtpMailer;
use PDO;
use Throwable;

final class AuthController {
    private PDO $db;
    public function __construct(){ $this->db=DatabaseConnection::getInstance()->getConnection(); }

    public function register(): never {
        $b=Api::body();
        $name=InputValidator::text($b['name']??'','Name',100);
        $email=InputValidator::email($b['email']??'');
        $phone=InputValidator::phone($b['phone']??'');
        $role=(string)($b['role']??'');
        if(!in_array($role,['teen','freelancer','parent','client'],true)) Api::fail('Choose teen, adult freelancer, parent, or client.');
        $password=(string)($b['password']??'');
        if(strlen($password)<8) Api::fail('Password must be at least 8 characters.');
        $birth=null;
        if($role==='teen') { $birth=(string)($b['birth_date']??''); try { $valid=TeenFreelancer::isEligibleAge($birth); } catch(Throwable){$valid=false;} if(!$valid) Api::fail('Teen accounts must be ages 15 to 19.'); }
        if($role==='freelancer') { $birth=(string)($b['birth_date']??''); try { $age=(new \DateTimeImmutable($birth))->diff(new \DateTimeImmutable('today'))->y; $valid=$age>=20; } catch(Throwable){$valid=false;} if(!$valid) Api::fail('Independent freelancer accounts are for ages 20 and above.'); }
        $provider=null;
        if($role==='parent') { $provider=(string)($b['wallet_provider']??''); if(!in_array($provider,['JazzCash','EasyPaisa'],true)) Api::fail('Choose JazzCash or EasyPaisa for the guardian wallet.'); }
        $q=$this->db->prepare('SELECT id FROM users WHERE email=?'); $q->execute([$email]);
        if($q->fetch()) Api::fail('That email is already registered. Sign in instead.',409,'duplicate_email');
        $q=$this->db->prepare('SELECT last_sent_at FROM email_verifications WHERE email=?'); $q->execute([$email]); $pending=$q->fetch();
        if($pending&&$pending['last_sent_at']&&strtotime((string)$pending['last_sent_at'])>time()-60) Api::fail('A verification code was sent recently. Wait a minute or check your inbox.',429,'otp_cooldown');
        $otp=(string)random_int(100000,999999);
        $q=$this->db->prepare("INSERT INTO email_verifications(email,name,password_hash,role,phone,birth_date,wallet_provider,otp_hash,attempts,expires_at,last_sent_at) VALUES(?,?,?,?,?,?,?, ?,0,DATE_ADD(NOW(),INTERVAL 10 MINUTE),NOW()) ON DUPLICATE KEY UPDATE name=VALUES(name),password_hash=VALUES(password_hash),role=VALUES(role),phone=VALUES(phone),birth_date=VALUES(birth_date),wallet_provider=VALUES(wallet_provider),otp_hash=VALUES(otp_hash),attempts=0,expires_at=VALUES(expires_at),last_sent_at=NOW()");
        $q->execute([$email,$name,BaseUser::hashPassword($password),$role,$phone,$birth,$provider,password_hash($otp,PASSWORD_DEFAULT)]);
        try { (new GmailOtpMailer())->send($email,$name,$otp); }
        catch(Throwable $e) { $this->db->prepare('UPDATE email_verifications SET last_sent_at=NULL WHERE email=?')->execute([$email]); error_log('[HunarTeen mail] '.$e->getMessage()); Api::fail('We could not email the code. Check Gmail settings in backend/.env, then try again.',503,'email_delivery_failed'); }
        Api::ok(['message'=>'Verification code sent. Check your email to finish creating your account.','email'=>$email],202);
    }

    public function verifyEmail(): never {
        $b=Api::body(); $email=InputValidator::email($b['email']??''); $otp=trim((string)($b['otp']??''));
        if(!preg_match('/^\d{6}$/',$otp)) Api::fail('Enter the six-digit code from your email.',422,'invalid_otp');
        $q=$this->db->prepare('SELECT * FROM email_verifications WHERE email=?'); $q->execute([$email]); $pending=$q->fetch();
        if(!$pending||strtotime((string)$pending['expires_at'])<time()) Api::fail('That code expired. Request a new one.',422,'otp_expired');
        if((int)$pending['attempts']>=5) Api::fail('Too many incorrect codes. Request a new code to try again.',429,'otp_attempts_exceeded');
        if(!password_verify($otp,(string)$pending['otp_hash'])) { $this->db->prepare('UPDATE email_verifications SET attempts=attempts+1 WHERE email=?')->execute([$email]); Api::fail('That code is incorrect. Please check the email and try again.',422,'invalid_otp'); }
        try {
            $this->db->beginTransaction();
            $q=$this->db->prepare('INSERT INTO users(name,email,password_hash,role,phone,birth_date,wallet_provider) VALUES(?,?,?,?,?,?,?)');
            $q->execute([$pending['name'],$email,$pending['password_hash'],$pending['role'],$pending['phone'],$pending['birth_date'],$pending['wallet_provider']]);
            $id=(int)$this->db->lastInsertId(); $this->db->prepare('DELETE FROM email_verifications WHERE email=?')->execute([$email]); $this->db->commit();
        } catch(Throwable $e) { if($this->db->inTransaction())$this->db->rollBack(); if($e instanceof \PDOException&&$e->getCode()==='23000')Api::fail('That email is already registered. Sign in instead.',409,'duplicate_email'); throw $e; }
        $user=['id'=>$id,'name'=>$pending['name'],'email'=>$email,'role'=>$pending['role']];
        Api::ok(['message'=>'Email verified. Your account is ready.','token'=>Auth::issue($user),'user'=>$user],201);
    }

    public function resendEmailOtp(): never {
        $b=Api::body(); $email=InputValidator::email($b['email']??'');
        $q=$this->db->prepare('SELECT name,last_sent_at FROM email_verifications WHERE email=?'); $q->execute([$email]); $pending=$q->fetch();
        if(!$pending) Api::fail('No pending registration found. Start creating your account again.',404,'pending_registration_not_found');
        if($pending['last_sent_at']&&strtotime((string)$pending['last_sent_at'])>time()-60) Api::fail('Wait one minute before requesting another code.',429,'otp_cooldown');
        $otp=(string)random_int(100000,999999);
        $this->db->prepare('UPDATE email_verifications SET otp_hash=?,attempts=0,expires_at=DATE_ADD(NOW(),INTERVAL 10 MINUTE),last_sent_at=NOW() WHERE email=?')->execute([password_hash($otp,PASSWORD_DEFAULT),$email]);
        try { (new GmailOtpMailer())->send($email,(string)$pending['name'],$otp); }
        catch(Throwable $e) { $this->db->prepare('UPDATE email_verifications SET last_sent_at=NULL WHERE email=?')->execute([$email]); error_log('[HunarTeen mail] '.$e->getMessage()); Api::fail('The code could not be sent. Check Gmail settings in backend/.env.',503,'email_delivery_failed'); }
        Api::ok(['message'=>'A new verification code was sent.']);
    }

    public function login(): never {
        $b=Api::body(); $email=InputValidator::email($b['email']??'');
        $q=$this->db->prepare('SELECT id,name,email,role,password_hash FROM users WHERE email=?'); $q->execute([$email]); $u=$q->fetch();
        if(!$u||!password_verify((string)($b['password']??''),$u['password_hash'])) Api::fail('Email or password is incorrect.',401,'invalid_credentials');
        unset($u['password_hash']); $u['id']=(int)$u['id']; Api::ok(['token'=>Auth::issue($u),'user'=>$u]);
    }
    public function me(): never { Api::ok(['user'=>Auth::user()]); }
}
