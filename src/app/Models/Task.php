<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    // フォームから保存してよい項目
    protected $fillable = ['title', 'is_done', 'user_id'];

    // DBの 0 / 1 を、PHPでは false / true として扱う
    protected $casts = [
        'is_done' => 'boolean',
    ];

    // このタスクを作ったユーザー（タスクは1人のユーザーに属する）
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
