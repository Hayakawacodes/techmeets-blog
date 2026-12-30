<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Support;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

class StripeWebhookTest extends TestCase
{
    use RefreshDatabase;

    // テスト専用の値（本物のキーではない）
    private const SECRET = 'whsec_test_dummy';

    private User $user;

    private Post $post;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.stripe.secret' => 'sk_test_dummy',
            'services.stripe.webhook_secret' => self::SECRET,
        ]);

        // Stripe への通信を偽物に置き換える。もし1回でも通信しようとしたら、テストが失敗する
        $httpClient = $this->createMock(ClientInterface::class);
        $httpClient->expects($this->never())->method('request');
        ApiRequestor::setHttpClient($httpClient);

        // テストの記録を、本物のログファイルに書き込まない
        Log::spy();

        $this->user = User::factory()->create();
        $this->post = Post::factory()->create();
    }

    protected function tearDown(): void
    {
        // 置き換えた通信の部品を元に戻す（ほかのテストに影響させない）
        ApiRequestor::setHttpClient(null);

        parent::tearDown();
    }

    // ===== 正常系 =====

    public function test_paid_checkout_saves_support()
    {
        // 準備
        $payload = $this->payload();

        // 実行
        $response = $this->sendWebhook($payload, $this->sign($payload));

        // 検証
        $response->assertOk();
        $this->assertDatabaseCount('supports', 1);
        $this->assertDatabaseHas('supports', [
            'user_id' => $this->user->id,
            'post_id' => $this->post->id,
            'amount' => 500,
            'stripe_session_id' => 'cs_test_dummy',
        ]);
        $support = Support::sole();
        $this->assertTrue($support->user->is($this->user));
        $this->assertTrue($support->post->is($this->post));
    }

    public function test_same_notification_twice_saves_only_one_support()
    {
        // 準備
        $payload = $this->payload();

        // 実行（同じお知らせを2回送る）
        $firstResponse = $this->sendWebhook($payload, $this->sign($payload));
        $secondResponse = $this->sendWebhook($payload, $this->sign($payload));

        // 検証（2回目もOKを返す。返さないと Stripe が送り直し続ける）
        $firstResponse->assertOk();
        $secondResponse->assertOk();
        $this->assertDatabaseCount('supports', 1);
        $this->assertDatabaseHas('supports', ['stripe_session_id' => 'cs_test_dummy']);
    }

    // ===== 拒否されるお知らせ =====

    public function test_signature_made_with_wrong_secret_is_rejected()
    {
        // 準備
        $payload = $this->payload();
        $signature = $this->sign($payload, 'whsec_wrong_dummy');

        // 実行
        $response = $this->sendWebhook($payload, $signature);

        // 検証
        $response->assertBadRequest();
        $this->assertDatabaseCount('supports', 0);
    }

    public function test_missing_signature_is_rejected()
    {
        // 準備
        $payload = $this->payload();

        // 実行
        $response = $this->sendWebhook($payload, null);

        // 検証
        $response->assertBadRequest();
        $this->assertDatabaseCount('supports', 0);
    }

    public function test_changed_body_is_rejected()
    {
        // 準備（署名を作った後に、金額を書き換える）
        $signature = $this->sign($this->payload());
        $changedPayload = $this->payload(['amount_total' => 999999]);

        // 実行
        $response = $this->sendWebhook($changedPayload, $signature);

        // 検証
        $response->assertBadRequest();
        $this->assertDatabaseCount('supports', 0);
    }

    public function test_old_signature_is_rejected()
    {
        // 準備（Stripe のライブラリが許すのは5分以内なので、10分前の署名を作る）
        $payload = $this->payload();
        $signature = $this->sign($payload, self::SECRET, time() - 600);

        // 実行
        $response = $this->sendWebhook($payload, $signature);

        // 検証
        $response->assertBadRequest();
        $this->assertDatabaseCount('supports', 0);
    }

    public function test_invalid_json_is_rejected()
    {
        // 準備（署名は正しいが、本文が JSON ではない）
        $payload = 'JSONではない本文';

        // 実行
        $response = $this->sendWebhook($payload, $this->sign($payload));

        // 検証
        $response->assertBadRequest();
        $this->assertDatabaseCount('supports', 0);
    }

    public function test_notification_is_not_accepted_when_secret_is_not_configured()
    {
        // 準備
        config(['services.stripe.webhook_secret' => null]);
        $payload = $this->payload();

        // 実行
        $response = $this->sendWebhook($payload, $this->sign($payload));

        // 検証
        $response->assertInternalServerError();
        $response->assertSee('Webhook secret is not configured');
        $this->assertDatabaseCount('supports', 0);
    }

    // ===== 受け取るが、保存しないお知らせ =====

    public function test_unpaid_checkout_is_not_saved()
    {
        // 準備
        $payload = $this->payload(['payment_status' => 'unpaid']);

        // 実行
        $response = $this->sendWebhook($payload, $this->sign($payload));

        // 検証
        $response->assertOk();
        $this->assertDatabaseCount('supports', 0);
    }

    public function test_other_event_types_are_not_saved()
    {
        // 準備（中身は支払い済みのまま、お知らせの種類だけを変える）
        $paymentPayload = $this->payload([], 'payment_intent.succeeded');
        $expiredPayload = $this->payload([], 'checkout.session.expired');

        // 実行
        $paymentResponse = $this->sendWebhook($paymentPayload, $this->sign($paymentPayload));
        $expiredResponse = $this->sendWebhook($expiredPayload, $this->sign($expiredPayload));

        // 検証
        $paymentResponse->assertOk();
        $expiredResponse->assertOk();
        $this->assertDatabaseCount('supports', 0);
    }

    public function test_checkout_without_metadata_is_not_saved()
    {
        // 準備（このアプリの応援ではない決済には、記事やユーザーのメモがない）
        $payload = $this->payload(['metadata' => []]);

        // 実行
        $response = $this->sendWebhook($payload, $this->sign($payload));

        // 検証
        $response->assertOk();
        $this->assertDatabaseCount('supports', 0);
    }

    public function test_checkout_for_deleted_post_is_not_saved()
    {
        // 準備（決済中に、応援された記事が削除された）
        $payload = $this->payload();
        $this->post->delete();

        // 実行
        $response = $this->sendWebhook($payload, $this->sign($payload));

        // 検証（保存できないので、あとで調べられるように記録が残る）
        $response->assertOk();
        $this->assertDatabaseCount('supports', 0);
        Log::shouldHaveReceived('warning')->once()->with(
            '応援された記事かユーザーが見つからず、保存できませんでした',
            ['session_id' => 'cs_test_dummy']
        );
    }

    // ===== テストで共通に使う処理 =====

    // Stripe から届くお知らせの本文（JSON）を作る。変えたい項目だけを渡すと上書きできる
    private function payload(array $session = [], string $type = 'checkout.session.completed'): string
    {
        return json_encode([
            'id' => 'evt_test_dummy',
            'object' => 'event',
            'type' => $type,
            'data' => [
                'object' => array_merge([
                    'id' => 'cs_test_dummy',
                    'object' => 'checkout.session',
                    'payment_status' => 'paid',
                    'amount_total' => 500,
                    // Stripe は metadata の値を文字列で返す
                    'metadata' => [
                        'post_id' => (string) $this->post->id,
                        'user_id' => (string) $this->user->id,
                    ],
                ], $session),
            ],
        ]);
    }

    // Stripe と同じ方法で署名を作る（「時刻.本文」を秘密鍵で HMAC-SHA256 にする）
    private function sign(string $payload, string $secret = self::SECRET, ?int $timestamp = null): string
    {
        $timestamp ??= time();
        $signature = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);

        return "t={$timestamp},v1={$signature}";
    }

    // お知らせを送る。署名は本文の1文字の違いでも変わるので、作った本文をそのまま送る
    private function sendWebhook(string $payload, ?string $signature): TestResponse
    {
        $server = ['CONTENT_TYPE' => 'application/json'];
        if ($signature !== null) {
            $server['HTTP_STRIPE_SIGNATURE'] = $signature;
        }

        return $this->call('POST', '/api/webhook/stripe', [], [], [], $server, $payload);
    }
}
