<?php

namespace App\Services;

use App\Models\Post;
use App\Models\Support;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session;

// 応援（投げ銭）の「ルール（業務の決まりごと）」をまとめるクラス
// 完了ページ（SupportController）と Webhook（StripeWebhookController）の両方から使う
class SupportService
{
    // 支払い済みの Checkout Session を supports に保存する
    // 保存した（またはすでに保存済みの）応援を返す。保存できないときは null を返す
    public function saveFromSession(Session $session): ?Support
    {
        // ルール：支払いが終わったものだけを保存する
        if ($session->payment_status !== 'paid') {
            return null;
        }

        $postId = $session->metadata->post_id ?? null;
        $userId = $session->metadata->user_id ?? null;

        // このアプリの応援ではない決済（stripe trigger の練習用など）は保存しない
        if (! $postId || ! $userId) {
            return null;
        }

        // 決済中に記事やユーザーが削除された場合。保存できないので、あとで調べられるように記録する
        if (! Post::whereKey($postId)->exists() || ! User::whereKey($userId)->exists()) {
            Log::warning('応援された記事かユーザーが見つからず、保存できませんでした', ['session_id' => $session->id]);

            return null;
        }

        // 同じ stripe_session_id があれば保存しない（完了ページと Webhook の両方から来ても1行のまま）
        return Support::firstOrCreate(
            ['stripe_session_id' => $session->id],
            [
                'user_id' => $userId,
                'post_id' => $postId,
                'amount' => $session->amount_total,
            ]
        );
    }
}
