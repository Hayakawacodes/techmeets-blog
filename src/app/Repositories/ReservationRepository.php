<?php

namespace App\Repositories;

use App\Models\Event;
use App\Models\Reservation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

// 予約（reservations テーブル）のDB操作をまとめるクラス
class ReservationRepository
{
    // 1ページに表示する件数
    private const PER_PAGE = 10;

    // 一覧（予約日時の早い順に10件ずつ。イベント情報もまとめて読み込む）
    public function paginate(): LengthAwarePaginator
    {
        return Reservation::with('event')
            ->orderBy('reserved_at')
            ->paginate(self::PER_PAGE);
    }

    // 1件取得（見つからなければ404）
    public function findById(int $id): Reservation
    {
        return Reservation::findOrFail($id);
    }

    // 指定したイベントの予約として作成する（event_id が自動で入る）
    public function createForEvent(Event $event, array $data): Reservation
    {
        return $event->reservations()->create($data);
    }

    // 削除（予約のキャンセル）
    public function delete(Reservation $reservation): void
    {
        $reservation->delete();
    }
}
