<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\Config;
use RuntimeException;

final class GmailOtpMailer {
    public function send(string $to,string $name,string $otp): void {
        $host=Config::get('MAIL_HOST','smtp.gmail.com');
        $port=(int)Config::get('MAIL_PORT','587');
        $username=Config::get('MAIL_USERNAME','');
        $password=str_replace(' ','',Config::get('MAIL_PASSWORD','')??'');
        $from=Config::get('MAIL_FROM_ADDRESS',$username);
        $fromName=Config::get('MAIL_FROM_NAME','HunarTeen');
        if(!$username||!$password||!$from) throw new RuntimeException('Gmail SMTP settings are incomplete.');
        $socket=stream_socket_client("tcp://{$host}:{$port}",$errno,$errstr,15,STREAM_CLIENT_CONNECT);
        if(!$socket) throw new RuntimeException("Gmail SMTP connection failed: {$errstr} ({$errno})");
        stream_set_timeout($socket,15);
        try {
            $this->expect($socket,[220]);
            $this->command($socket,'EHLO hunaarteen.local',[250]);
            $this->command($socket,'STARTTLS',[220]);
            if(!stream_socket_enable_crypto($socket,true,STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('Could not start secure Gmail SMTP connection.');
            $this->command($socket,'EHLO hunaarteen.local',[250]);
            $this->command($socket,'AUTH LOGIN',[334]);
            $this->command($socket,base64_encode($username),[334]);
            $this->command($socket,base64_encode($password),[235]);
            $this->command($socket,'MAIL FROM:<'.$from.'>',[250]);
            $this->command($socket,'RCPT TO:<'.$to.'>',[250,251]);
            $this->command($socket,'DATA',[354]);
            $safeName=htmlspecialchars($name,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
            $subject='Your HunarTeen verification code';
            $html='<div style="font-family:Arial,sans-serif;max-width:520px;margin:auto;padding:32px;color:#17233d"><div style="font-size:22px;font-weight:bold;color:#6d5dfc">HunarTeen</div><h2>Verify your email</h2><p>Hello '.$safeName.',</p><p>Use this one-time code to finish creating your account:</p><div style="font-size:32px;letter-spacing:8px;font-weight:bold;padding:18px;background:#f2f1ff;border-radius:12px;text-align:center">'.$otp.'</div><p>This code expires in 10 minutes. If you did not request it, you can ignore this email.</p></div>';
            $body="From: {$fromName} <{$from}>\r\nTo: {$to}\r\nSubject: {$subject}\r\nMIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n\r\n".$html;
            $body=str_replace(["\r\n.","\n."],["\r\n..","\n.."],str_replace("\n","\r\n",$body));
            fwrite($socket,rtrim($body,"\r\n")."\r\n.\r\n");
            $this->expect($socket,[250]);
            $this->command($socket,'QUIT',[221]);
        } finally { fclose($socket); }
    }
    private function command($socket,string $line,array $codes): void { fwrite($socket,$line."\r\n"); $this->expect($socket,$codes); }
    private function expect($socket,array $codes): void {
        $response='';
        do { $line=fgets($socket,515); if($line===false) throw new RuntimeException('Gmail SMTP ended the connection unexpectedly.'); $response.=$line; } while(strlen($line)>=4&&$line[3]==='-');
        $code=(int)substr($response,0,3);
        if(!in_array($code,$codes,true)) throw new RuntimeException('Gmail SMTP rejected a command: '.trim($response));
    }
}
