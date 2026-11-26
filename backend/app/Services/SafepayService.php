<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\{Api,Config};
final class SafepayService {
    private function client(): \Safepay\SafepayClient {
        $secret=Config::get('SAFEPAY_SECRET_KEY','');
        if(!$secret||!Config::get('SAFEPAY_API_KEY','')) Api::fail('Add your Safepay sandbox API and secret keys to backend/.env.',503,'payment_not_configured');
        return new \Safepay\SafepayClient(['api_key'=>$secret,'api_base'=>'https://sandbox.api.getsafepay.com']);
    }
    public function checkout(int $transactionId,float $amount): array {
        try {
            $sf=$this->client();
            $session=$sf->order->setup([
                'merchant_api_key'=>Config::get('SAFEPAY_API_KEY',''),
                'intent'=>'CYBERSOURCE','mode'=>'payment','currency'=>'PKR',
                'amount'=>(int)round($amount*100),
                'metadata'=>['order_id'=>(string)$transactionId]
            ]);
            $tracker=(string)$session->tracker->token;
            $tbt=$sf->passport->create();
            $url=\Safepay\Checkout::constructURL([
                'environment'=>'sandbox','tracker'=>$tracker,'tbt'=>$tbt->token,'source'=>'hosted',
                'redirect_url'=>Config::get('SAFEPAY_SUCCESS_URL',''),
                'cancel_url'=>Config::get('SAFEPAY_CANCEL_URL','')
            ]);
            return ['tracker'=>$tracker,'checkout_url'=>(string)$url];
        } catch(\Throwable $e) {
            error_log('Safepay checkout error: '.$e->getMessage());
            Api::fail('Could not start sandbox checkout. Check the Safepay keys and try again.',502,'safepay_error');
        }
    }
    public function verifyWebhook(string $raw,string $signature): bool {
        $secret=Config::get('SAFEPAY_WEBHOOK_SECRET','');
        if(!$secret||$signature==='') return false;
        try { \Safepay\Webhook::constructEvent($raw,$signature,$secret); return true; }
        catch(\Throwable) { return false; }
    }
}
