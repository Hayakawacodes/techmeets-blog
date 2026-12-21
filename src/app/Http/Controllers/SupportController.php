<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Services\SupportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiConnectionException;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\AuthenticationException;
use Stripe\Exception\CardException;
use Stripe\Exception\InvalidRequestException;
use Stripe\Exception\RateLimitException;
use Stripe\Stripe;
use Throwable;

class SupportController extends Controller
{
    // 応援の金額（円）
    private const AMOUNT = 500;

    // エラーのとき、ユーザーに見せるメッセージ（くわしい原因はログにだけ残す）
    private const MESSAGE_CONNECTION = '通信エラーが発生しました。時間をおいて再試行してください';
    private const MESSAGE_INVALID_REQUEST = '決済リクエストが不正です';
    private const MESSAGE_AUTHENTICATION = '決済の設定に問題があります';
    private const MESSAGE_OTHER = '決済でエラーが発生しました';

    // SupportService（応援の保存）を Laravel が自動で渡してくれる
    public function __construct(
        private SupportService $supportService
    ) {
    }

    // 「応援する」ボタン → Stripe の決済ページへ移動
    public function create(Post $post)
    {
        Stripe::setApiKey(config('services.stripe.secret'));

        try {
            $session = Session::create([
                'mode' => 'payment',
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'jpy',
                        'product_data' => [
                            'name' => "『{$post->title}』の書き手を応援",
                        ],
                        'unit_amount' => self::AMOUNT,
                    ],
                    'quantity' => 1,
                ]],
                // 決済後に「誰が・どの記事を」応援したか分かるようにするメモ
                'metadata' => [
                    'post_id' => $post->id,
                    'user_id' => auth()->id(),
                ],
                // {CHECKOUT_SESSION_ID} は Stripe が本物のIDに置き換える。
                // route() の引数で渡すと { } が変換されてしまうので、文字のままつなげる
                'success_url' => route('supports.success') . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('posts.show', $post),
            ]);
        } catch (CardException $e) {
            // カード拒否・残高不足など（お客さんが対応できるので、理由をそのまま見せる）
            return back()->withErrors(['payment' => $e->getMessage()]);
        } catch (ApiConnectionException | RateLimitException $e) {
            // Stripe につながらない・混み合っている（時間をおけば直ることが多い）
            // RateLimitException は InvalidRequestException の子どもなので、先に受け止める
            $this->logStripeError('Stripe に接続できないか、混み合っています', $e);

            return back()->withErrors(['payment' => self::MESSAGE_CONNECTION]);
        } catch (InvalidRequestException $e) {
            // 送った内容がおかしい（コードのバグの可能性）
            $this->logStripeError('Stripe へのリクエストが不正です。コードを確認してください', $e);

            return back()->withErrors(['payment' => self::MESSAGE_INVALID_REQUEST]);
        } catch (AuthenticationException $e) {
            // APIキーが間違っている・空になっている
            $this->logStripeError('Stripe の APIキーが不正です。.env の STRIPE_SECRET を確認してください', $e);

            return back()->withErrors(['payment' => self::MESSAGE_AUTHENTICATION]);
        } catch (ApiErrorException $e) {
            // 上のどれにも当てはまらない Stripe のエラー
            $this->logStripeError('Stripe で想定外のエラーが発生しました', $e);

            return back()->withErrors(['payment' => self::MESSAGE_OTHER]);
        }

        return redirect()->away($session->url);
    }

    // 決済が終わって、Stripe から戻ってきたとき
    public function success(Request $request)
    {
        $sessionId = $request->query('session_id');

        if (! is_string($sessionId) || $sessionId === '') {
            return $this->notCompleted();
        }

        Stripe::setApiKey(config('services.stripe.secret'));

        // URLは誰でも手で開けるので、本当に支払われたかを Stripe に問い合わせる
        try {
            $session = Session::retrieve($sessionId);
        } catch (CardException $e) {
            return $this->resultUnknown($e->getMessage());
        } catch (ApiConnectionException | RateLimitException $e) {
            $this->logStripeError('Stripe に接続できないか、混み合っています', $e);

            return $this->resultUnknown(self::MESSAGE_CONNECTION);
        } catch (InvalidRequestException $e) {
            // URL の session_id が間違っているときも、ここに来る
            $this->logStripeError('Stripe へのリクエストが不正です。コードか session_id を確認してください', $e);

            return $this->resultUnknown(self::MESSAGE_INVALID_REQUEST);
        } catch (AuthenticationException $e) {
            $this->logStripeError('Stripe の APIキーが不正です。.env の STRIPE_SECRET を確認してください', $e);

            return $this->resultUnknown(self::MESSAGE_AUTHENTICATION);
        } catch (ApiErrorException $e) {
            $this->logStripeError('Stripe で想定外のエラーが発生しました', $e);

            return $this->resultUnknown(self::MESSAGE_OTHER);
        }

        if ($session->payment_status !== 'paid') {
            return $this->notCompleted();
        }

        // 保存は SupportService に任せる（Webhook と同じ処理を使う）
        $post = null;
        $saveFailed = false;

        try {
            $support = $this->supportService->saveFromSession($session);
            $post = $support?->post;
        } catch (Throwable $e) {
            // 支払いは済んでいるので、エラー画面にはせず、お礼と「記録待ち」の案内を出す
            // session_id を残しておけば、あとでどの決済か調べられる
            Log::error('支払い済みの応援を保存できませんでした', [
                'session_id' => $session->id,
                'exception' => $e,
            ]);
            $saveFailed = true;
        }

        return view('supports.success', compact('post', 'saveFailed'));
    }

    // 支払いが終わっていないときは、記事一覧に戻す
    private function notCompleted()
    {
        return redirect()->route('posts.index')->with('error', '決済が完了していません');
    }

    // 決済の結果を確認できなかったとき。記事が分からないので、記事一覧に戻す
    // すでに支払い済みかもしれないので、二重に支払わないように伝える
    private function resultUnknown(string $message)
    {
        return redirect()->route('posts.index')->withErrors([
            'payment' => $message . '（お支払いが済んでいる場合があります。もう一度支払わずに、少し待ってからご確認ください）',
        ]);
    }

    // 開発者が原因を調べるための記録
    // Stripe のメッセージ本文にはAPIキーの一部が入ることがあるので、記録しない
    private function logStripeError(string $summary, ApiErrorException $e): void
    {
        Log::error($summary, [
            'type' => $e::class,
            'status' => $e->getHttpStatus(),
            'code' => $e->getStripeCode(),
            'param' => $e->getError()?->param,
            'request_id' => $e->getRequestId(), // Stripe のダッシュボードで検索できる番号
        ]);
    }
}
