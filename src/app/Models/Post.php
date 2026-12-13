<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    // フォームから保存してよい項目
    protected $fillable = ['title', 'content', 'category', 'user_id'];

    // この投稿を書いたユーザー（投稿は1人のユーザーに属する）
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // この投稿に付いているコメント
    public function comments()
    {
        return $this->hasMany(Comment::class);
    }
}