<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// 予約には、まだ「誰の予約か」の記録がなく、ログインしていれば誰の予約でも操作できる
// 後で本人だけに制限しても使えるように、一覧とキャンセルは、本人が画面から予約したもので確認する
class EventReservationTest extends TestCase
{
    use RefreshDatabase;

    // ===== イベントの表示 =====

    public function test_event_index_shows_events()
    {
        // 準備
        $this->createEvent(['title' => '料理教室', 'location' => '東京・渋谷']);
        $this->createEvent(['title' => '朝ヨガ', 'location' => '代々木公園']);

        // 実行
        $response = $this->get(route('events.index'));

        // 検証
        $response->assertOk();
        $response->assertViewIs('events.index');
        $response->assertSee('料理教室');
        $response->assertSee('東京・渋谷');
        $response->assertSee('朝ヨガ');
        $response->assertSee('代々木公園');
    }

    public function test_event_index_shows_10_events_per_page()
    {
        // 準備（1ページの件数より1件多く作る）
        for ($i = 1; $i <= 11; $i++) {
            $this->createEvent(['title' => "イベント{$i}"]);
        }

        // 実行
        $firstPage = $this->get(route('events.index'));
        $secondPage = $this->get(route('events.index', ['page' => 2]));

        // 検証
        $firstPage->assertOk();
        $secondPage->assertOk();
        $this->assertCount(10, $firstPage->viewData('events'));
        $this->assertCount(1, $secondPage->viewData('events'));
    }

    public function test_event_detail_shows_reservation_form_to_user()
    {
        // 準備
        $user = User::factory()->create();
        $event = $this->createEvent(['title' => '勉強会', 'description' => '勉強会の説明です。']);

        // 実行
        $response = $this->actingAs($user)->get(route('events.show', $event));

        // 検証
        $response->assertOk();
        $response->assertViewIs('events.show');
        $response->assertSee('勉強会の説明です。');
        $response->assertSee('予約する</button>', false);
    }

    public function test_event_detail_shows_login_guide_to_guest()
    {
        // 準備
        $event = $this->createEvent(['title' => '勉強会']);

        // 実行
        $response = $this->get(route('events.show', $event));

        // 検証（予約フォームの代わりに、ログインの案内が出る）
        $response->assertOk();
        $response->assertSee('勉強会');
        $response->assertSee('予約するには');
        $response->assertDontSee('予約する</button>', false);
    }

    public function test_missing_event_returns_404()
    {
        // 準備（存在しないIDを使う）
        $missingId = 999;

        // 実行
        $response = $this->get(route('events.show', $missingId));

        // 検証
        $response->assertNotFound();
    }

    // ===== 予約・一覧・キャンセル =====

    public function test_user_can_reserve_event()
    {
        // 準備
        $user = User::factory()->create();
        $event = $this->createEvent();
        $data = $this->validData();

        // 実行
        $response = $this->actingAs($user)->post(route('reservations.store', $event), $data);

        // 検証
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('reservations.index'));
        $response->assertSessionHas('success', '予約しました');
        $this->assertDatabaseCount('reservations', 1);
        $this->assertDatabaseHas('reservations', ['event_id' => $event->id] + $data);
    }

    public function test_index_shows_own_reservations_in_date_order()
    {
        // 準備（本人が、遅い日時 → 早い日時の順に予約する）
        $user = User::factory()->create();
        $event = $this->createEvent(['title' => '予約したイベント']);
        $late = $this->reserve($user, $event, [
            'name' => '遅い予約',
            'reserved_at' => now()->addDays(5)->format('Y-m-d H:i:s'),
        ]);
        $early = $this->reserve($user, $event, [
            'name' => '早い予約',
            'reserved_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
        ]);

        // 実行
        $response = $this->actingAs($user)->get(route('reservations.index'));

        // 検証
        $response->assertOk();
        $response->assertViewIs('reservations.index');
        $response->assertSee('予約したイベント');
        $response->assertSeeInOrder(['早い予約', '遅い予約']);
        $this->assertSame(
            [$early->id, $late->id],
            $response->viewData('reservations')->pluck('id')->all()
        );
    }

    public function test_user_can_cancel_own_reservation()
    {
        // 準備（消す予約と、残す予約を作る）
        $user = User::factory()->create();
        $event = $this->createEvent();
        $reservation = $this->reserve($user, $event);
        $remainingReservation = $this->reserve($user, $event);

        // 実行
        $response = $this->actingAs($user)->delete(route('reservations.destroy', $reservation));

        // 検証
        $response->assertRedirect(route('reservations.index'));
        $response->assertSessionHas('success', '予約をキャンセルしました');
        $this->assertDatabaseMissing('reservations', ['id' => $reservation->id]);
        $this->assertDatabaseHas('reservations', ['id' => $remainingReservation->id]);
    }

    // ===== 異常系 =====

    public function test_all_fields_are_required()
    {
        // 準備
        $data = ['name' => '', 'email' => '', 'people' => '', 'reserved_at' => ''];

        // 実行・検証
        $this->assertReservationIsRejected($data, ['name', 'email', 'people', 'reserved_at']);
    }

    public function test_email_format_must_be_valid()
    {
        // 準備
        $data = $this->validData(['email' => 'メールではない文字']);

        // 実行・検証
        $this->assertReservationIsRejected($data, ['email']);
    }

    public function test_people_and_reserved_at_must_have_valid_format()
    {
        // 準備
        $data = $this->validData(['people' => '1.5', 'reserved_at' => '日時ではない文字']);

        // 実行・検証
        $this->assertReservationIsRejected($data, ['people', 'reserved_at']);
    }

    public function test_reserving_missing_event_returns_404()
    {
        // 準備（存在しないイベントIDを使う）
        $user = User::factory()->create();
        $missingId = 999;

        // 実行
        $response = $this->actingAs($user)->post(route('reservations.store', $missingId), $this->validData());

        // 検証
        $response->assertNotFound();
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_cancelling_missing_reservation_returns_404()
    {
        // 準備（存在しない予約IDを使う）
        $user = User::factory()->create();
        $missingId = 999;

        // 実行
        $response = $this->actingAs($user)->delete(route('reservations.destroy', $missingId));

        // 検証
        $response->assertNotFound();
    }

    // ===== 境界値 =====

    // 境界値: 1人（有効範囲の下限）
    public function test_one_person_is_valid()
    {
        // 準備
        $data = $this->validData(['people' => 1]);

        // 実行・検証
        $this->assertReservationIsAccepted($data);
    }

    // 直前値: 0人（下限の1つ下 → 無効）
    public function test_zero_people_is_invalid()
    {
        // 準備
        $data = $this->validData(['people' => 0]);

        // 実行・検証
        $this->assertReservationIsRejected($data, ['people']);
    }

    // 境界値: 10人（有効範囲の上限）
    public function test_10_people_is_valid()
    {
        // 準備
        $data = $this->validData(['people' => 10]);

        // 実行・検証
        $this->assertReservationIsAccepted($data);
    }

    // 直後値: 11人（上限の1つ超 → 無効）
    public function test_11_people_is_invalid()
    {
        // 準備
        $data = $this->validData(['people' => 11]);

        // 実行・検証
        $this->assertReservationIsRejected($data, ['people']);
    }

    // 境界値: 名前255文字（有効範囲の上限）
    public function test_name_with_255_characters_is_valid()
    {
        // 準備
        $data = $this->validData(['name' => str_repeat('あ', 255)]);

        // 実行・検証
        $this->assertReservationIsAccepted($data);
    }

    // 直後値: 名前256文字（上限の1つ超 → 無効）
    public function test_name_with_256_characters_is_invalid()
    {
        // 準備
        $data = $this->validData(['name' => str_repeat('あ', 256)]);

        // 実行・検証
        $this->assertReservationIsRejected($data, ['name']);
    }

    // 境界値: 現在の1秒後（有効範囲で一番早い日時）
    public function test_reserved_at_one_second_later_is_valid()
    {
        // 準備（時刻を止めて、1秒の差を正確に比べる）
        $this->travelTo(now()->startOfSecond());
        $data = $this->validData(['reserved_at' => now()->addSecond()->format('Y-m-d H:i:s')]);

        // 実行・検証
        $this->assertReservationIsAccepted($data);
    }

    // 直前値: 現在とちょうど同じ日時（「現在より後」ではない → 無効）
    public function test_reserved_at_now_is_invalid()
    {
        // 準備（時刻を止めて、ちょうど同じ日時にする）
        $this->travelTo(now()->startOfSecond());
        $data = $this->validData(['reserved_at' => now()->format('Y-m-d H:i:s')]);

        // 実行・検証
        $this->assertReservationIsRejected($data, ['reserved_at']);
    }

    // ===== 認可（未ログイン） =====

    public function test_guest_cannot_open_reservation_index()
    {
        // 準備
        $url = route('reservations.index');

        // 実行
        $response = $this->get($url);

        // 検証
        $response->assertRedirect(route('login'));
    }

    public function test_guest_cannot_reserve_event()
    {
        // 準備
        $event = $this->createEvent();

        // 実行
        $response = $this->post(route('reservations.store', $event), $this->validData());

        // 検証
        $response->assertRedirect(route('login'));
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_guest_cannot_cancel_reservation()
    {
        // 準備（ログインしないまま、予約だけを直接作る）
        $reservation = $this->createEvent()->reservations()->create($this->validData());

        // 実行
        $response = $this->delete(route('reservations.destroy', $reservation));

        // 検証
        $response->assertRedirect(route('login'));
        $this->assertDatabaseHas('reservations', ['id' => $reservation->id]);
    }

    // ===== テストで共通に使う処理 =====

    // イベントを作る（Factory がないので create() を使う）
    private function createEvent(array $overrides = []): Event
    {
        return Event::create(array_merge([
            'title' => 'テストイベント',
            'location' => 'オンライン',
            'description' => 'イベントの説明',
        ], $overrides));
    }

    // 正しい入力データ。変えたい項目だけを渡すと上書きできる
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => '予約する人',
            'email' => 'reserve@example.com',
            'people' => 2,
            'reserved_at' => now()->addDay()->format('Y-m-d H:i:s'),
        ], $overrides);
    }

    // 指定したユーザー本人が、画面から予約する
    private function reserve(User $user, Event $event, array $overrides = []): Reservation
    {
        $data = $this->validData(['email' => $user->email] + $overrides);
        $this->actingAs($user)->post(route('reservations.store', $event), $data)
            ->assertSessionHasNoErrors();

        return Reservation::latest('id')->firstOrFail();
    }

    // 予約を送信し、保存されることを確認する
    private function assertReservationIsAccepted(array $data): void
    {
        $user = User::factory()->create();
        $event = $this->createEvent();

        // 実行
        $response = $this->actingAs($user)->post(route('reservations.store', $event), $data);

        // 検証
        $response->assertSessionHasNoErrors();
        $response->assertRedirect(route('reservations.index'));
        $this->assertDatabaseHas('reservations', ['event_id' => $event->id] + $data);
    }

    // 予約を送信し、指定した項目だけがエラーになり、保存されないことを確認する
    private function assertReservationIsRejected(array $data, array $errorFields): void
    {
        $user = User::factory()->create();
        $event = $this->createEvent();

        // 実行
        $response = $this->actingAs($user)->post(route('reservations.store', $event), $data);

        // 検証
        $response->assertSessionHasErrors($errorFields);
        $this->assertEqualsCanonicalizing($errorFields, session('errors')->keys());
        $this->assertDatabaseCount('reservations', 0);
    }
}
