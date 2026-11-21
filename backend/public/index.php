<?php
declare(strict_types=1);
use App\Core\{Api,Config,Router};
use App\Controllers\{AdminController,AuthController,GigController,GuardianController,MarketplaceController,SafepayController,SkillController};
require dirname(__DIR__).'/vendor/autoload.php';
Config::load(dirname(__DIR__).'/.env');
ini_set('display_errors','0');
$origin=$_SERVER['HTTP_ORIGIN']??'';
$allowed=array_map('trim',explode(',',Config::get('FRONTEND_ORIGINS','http://localhost:5173')??''));
if($origin!==''&&in_array($origin,$allowed,true)){header("Access-Control-Allow-Origin: $origin");header('Vary: Origin');}
header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Requested-With, X-SFPY-SIGNATURE');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
if(($_SERVER['REQUEST_METHOD']??'GET')==='OPTIONS'){http_response_code(204);exit;}
$path=parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/';
if($path==='/api/health')Api::ok(['app'=>'HunarTeen API','status'=>'running']);
try {
    $router=new Router();
    $auth=new AuthController();$guard=new GuardianController();$gigs=new GigController();$marketplace=new MarketplaceController();$payments=new SafepayController();$admin=new AdminController();$skills=new SkillController();
    $router->add('POST','/api/auth/register',fn()=> $auth->register());
    $router->add('POST','/api/auth/verify-email',fn()=> $auth->verifyEmail());
    $router->add('POST','/api/auth/resend-email-otp',fn()=> $auth->resendEmailOtp());
    $router->add('POST','/api/auth/login',fn()=> $auth->login());
    $router->add('GET','/api/me',fn()=> $auth->me());
    $router->add('GET','/api/guardian-links',fn()=> $guard->list());
    $router->add('POST','/api/guardian-links',fn()=> $guard->request());
    $router->add('POST','/api/guardian-links/{id}/verify',fn($p)=>$guard->verify($p));
    $router->add('GET','/api/guardian/gig-requests',fn()=> $guard->gigRequests());
    $router->add('POST','/api/guardian/gig-requests/{id}/decision',fn($p)=>$guard->decideGigRequest($p));
    $router->add('GET','/api/guardian/application-reviews',fn()=> $marketplace->guardianReviews());
    $router->add('POST','/api/guardian/application-reviews/{id}/decision',fn($p)=>$marketplace->decideGuardianReview($p));
    $router->add('GET','/api/guardian/monitored-chats',fn()=> $marketplace->monitoredChats());
    $router->add('GET','/api/parent/wallet',fn()=> $marketplace->wallet());
    $router->add('POST','/api/parent/wallet',fn()=> $marketplace->saveWallet());
    $router->add('GET','/api/freelancer/profile',fn()=> $marketplace->profile());
    $router->add('POST','/api/freelancer/profile',fn()=> $marketplace->saveProfile());
    $router->add('GET','/api/notifications',fn()=> $marketplace->notifications());
    $router->add('POST','/api/notifications/{id}/read',fn($p)=>$marketplace->markNotificationRead($p));
    $router->add('GET','/api/gigs',fn()=> $gigs->index());
    $router->add('POST','/api/gigs',fn()=> $gigs->create());
    $router->add('POST','/api/gigs/{id}/fund',fn($p)=>$gigs->fund($p));
    $router->add('POST','/api/gigs/{id}/guardian-approval-request',fn($p)=>$gigs->requestGuardianApproval($p));
    $router->add('POST','/api/gigs/{id}/applications',fn($p)=>$marketplace->apply($p));
    $router->add('GET','/api/gigs/{id}/applications',fn($p)=>$marketplace->applications($p));
    $router->add('POST','/api/gigs/{id}/applications/{application_id}/select',fn($p)=>$marketplace->selectApplicant($p));
    $router->add('GET','/api/applications/{id}/messages',fn($p)=>$marketplace->messages($p));
    $router->add('POST','/api/applications/{id}/messages',fn($p)=>$marketplace->sendMessage($p));
    $router->add('POST','/api/offers/{id}/respond',fn($p)=>$marketplace->respondOffer($p));
    $router->add('POST','/api/gigs/{id}/review',fn($p)=>$marketplace->rateGig($p));
    $router->add('POST','/api/gigs/{id}/accept',fn($p)=>$gigs->accept($p));
    $router->add('POST','/api/gigs/{id}/submission',fn($p)=>$gigs->submit($p));
    $router->add('GET','/api/gigs/{id}/preview',fn($p)=>$gigs->preview($p));
    $router->add('POST','/api/gigs/{id}/approve',fn($p)=>$gigs->approve($p));
    $router->add('POST','/api/gigs/{id}/dispute',fn($p)=>$gigs->dispute($p));
    $router->add('POST','/api/safepay/webhook',fn()=> $payments->webhook());
    $router->add('GET','/api/payments/{tracker}',fn($p)=>$payments->status($p));
    $router->add('POST','/api/admin/gigs/{id}/resolve',fn($p)=>$admin->resolve($p));
    $router->add('POST','/api/skills/quiz',fn()=> $skills->submit());
    $router->dispatch($_SERVER['REQUEST_METHOD']??'GET',$path);
} catch(Throwable $e) {
    error_log('[HunarTeen API] '.$e->getMessage());
    Api::fail('The server could not complete the request. Check the PHP error log.',500,'server_error');
}
