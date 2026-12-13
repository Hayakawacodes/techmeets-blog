<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Reservation;
use App\Repositories\ReservationRepository;

// 予約の「ルール（業務の決まりごと）」をまとめるクラス
// DBの読み書きそのものは ReservationRepository に任せる
// 入力チェックは StoreReservationRequest の担当
class ReservationService
{
    public function __construct(
        private ReservationRepository $reservationRepository
    ) {
    }

    // 予約する（ルール：予約は必ずどれかのイベントに付く）
    public function createReservation(Event $event, array $data): Reservation
    {
        return $this->reservationRepository->createForEvent($event, $data);
    }

    // 予約をキャンセルする
    public function cancelReservation(Reservation $reservation): void
    {
        $this->reservationRepository->delete($reservation);
    }
}
