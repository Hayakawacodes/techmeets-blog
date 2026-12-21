<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Support extends Model
{
    // まとめて保存してよい項目
    protected $fillable = ['user_id', 'post_id', 'amount', 'stripe_session_id'];

    // この応援をしたユーザー（応援は1人のユーザーに属する）
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // 応援された記事（応援は1つの記事に属する）
    public function post()
    {
        return $this->belongsTo(Post::class);
    }
}
