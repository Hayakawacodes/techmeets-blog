<?php

namespace Database\Seeders;

use App\Models\Event;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    public function run(): void
    {
        Event::create([
            'title'       => 'はじめての料理教室',
            'location'    => '東京・渋谷',
            'description' => '包丁の使い方から学べる初心者向けの料理教室です。',
        ]);

        Event::create([
            'title'       => '朝ヨガ体験会',
            'location'    => '東京・代々木公園',
            'description' => '朝の公園で気持ちよく体を動かしましょう。',
        ]);

        Event::create([
            'title'       => 'プログラミング勉強会',
            'location'    => 'オンライン',
            'description' => 'Laravel の基本をみんなで学びます。',
        ]);
    }
}
