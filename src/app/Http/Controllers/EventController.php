<?php

namespace App\Http\Controllers;

use App\Models\Event;

class EventController extends Controller
{
    // イベント一覧
    public function index()
    {
        $events = Event::latest()->paginate(10);
        return view('events.index', compact('events'));
    }

    // イベント詳細（予約フォームもここに表示する）
    public function show(Event $event)
    {
        return view('events.show', compact('event'));
    }
}