<?php

namespace App\Http\Controllers;

use App\Services\SupportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Exception\UnexpectedValueException;
use Stripe\Webhook;

class StripeWebhookController extends Controller
{
    // SupportService（応援の保存）を Laravel が自動で渡してくれる
    public function __construct(
        private SupportService $supportService
    ) {
    }

    // Stripe からの「お知らせ」を受け取る
    public function handle(Request $request)
    {
        $secret = config('services.stripe.webhook_secret');

        // 署名シークレットが空だと偽物を見分けられないので、受け付けない
        if (! $secret) {
            Log::error('STRIPE_WEBHOOK_SECRET が設定されていません');

            return response('Webhook secret is not configured', 500);
        }

        // 本当に Stripe から届いたものかを確かめる（本文は1文字も変えずに渡す）
        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                $request->header('Stripe-Signature', ''),
                $secret
            );
        } catch (SignatureVerificationException $e) {
            // 合言葉（whsec_）の間違いか、偽の通知の可能性がある。署名や合言葉そのものは記録しない
            Log::warning('Webhook の署名が不正です。STRIPE_WEBHOOK_SECRET の間違いか、偽の通知の可能性があります', [
                'has_signature' => $request->hasHeader('Stripe-Signature'),
            ]);

            return response('Invalid signature', 400);
        } catch (UnexpectedValueException $e) {
            // 本文が正しい JSON ではない
            return response('Invalid payload', 400);
        }

        if ($event->type === 'payment_intent.succeeded') {
            Log::info('決済完了: ' . $event->data->object->id);
        }

        // 決済ページでの支払いが終わったお知らせ。完了ページに戻らなくても、ここで保存される
        if ($event->type === 'checkout.session.completed') {
            $support = $this->supportService->saveFromSession($event->data->object);

            if ($support) {
                Log::info('Webhook で応援を確認: supports の id ' . $support->id);
            }
        }

        // 「受け取りました」の返事。返さないと Stripe が何度も送り直してくる
        return response('OK', 200);
    }
}
