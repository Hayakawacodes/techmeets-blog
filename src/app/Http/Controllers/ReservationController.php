<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReservationRequest;
use App\Models\Event;
use App\Models\Reservation;
use App\Repositories\ReservationRepository;
use App\Services\ReservationService;

class ReservationController extends Controller
{
    // Repository（DB操作）と Service（作成・キャンセル）を Laravel が自動で渡してくれる
    public function __construct(
        private ReservationRepository $reservationRepository,
        private ReservationService $reservationService
    ) {
    }

    // 予約一覧（日時の早い順）
    public function index()
    {
        $reservations = $this->reservationRepository->paginate();
        return view('reservations.index', compact('reservations'));
    }

    // 予約作成（入力チェックは StoreReservationRequest が先に済ませている）
    public function store(StoreReservationRequest $request, Event $event)
    {
        $this->reservationService->createReservation($event, $request->validated());
        return redirect()->route('reservations.index')->with('success', '予約しました');
    }

    // 予約のキャンセル
    public function destroy(Reservation $reservation)
    {
        $this->reservationService->cancelReservation($reservation);
        return redirect()->route('reservations.index')->with('success', '予約をキャンセルしました');
    }
}
