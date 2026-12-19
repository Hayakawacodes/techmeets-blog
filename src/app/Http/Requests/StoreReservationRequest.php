<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// 予約フォームの入力チェック
// Controller の引数に書くだけで、メソッドが動く前に自動でチェックされる
// （エラーがあれば自動で元の画面に戻り、$errors にメッセージが入る）
class StoreReservationRequest extends FormRequest
{
    // このリクエストを送ってよいか
    // ログイン必須はルートの auth ミドルウェアで確認するので、ここでは常に true
    public function authorize(): bool
    {
        return true;
    }

    // 入力チェックのルール
    public function rules(): array
    {
        return [
            'name'        => 'required|max:255',
            'email'       => 'required|email|max:255',
            'people'      => 'required|integer|min:1|max:10', // 1回の予約は1〜10人
            'reserved_at' => 'required|date|after:now',       // 過去の日時は予約できない
        ];
    }
}
