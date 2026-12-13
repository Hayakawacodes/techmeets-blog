<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    // 保存してよい項目（マスアサインメント対策）
    protected $fillable = [
        'user_id',
        'body',
    ];

    // このコメントが付いている投稿
    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    // このコメントを書いたユーザー
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}