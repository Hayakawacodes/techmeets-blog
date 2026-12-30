<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Post extends Model
{
    use HasFactory;

    // フォームから保存してよい項目
    protected $fillable = ['title', 'content', 'category', 'user_id', 'image_path'];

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

    // この投稿にいいねしたユーザー（likes テーブルを通してつながる）
    public function likedUsers()
    {
        return $this->belongsToMany(User::class, 'likes')->withTimestamps();
    }

    // 画像を表示するためのURL（画像がなければ null）
    // バケットは非公開なので url() では見られない。30分だけ有効な署名付きURLを作る
    public function imageUrl(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        return Storage::disk('s3')->temporaryUrl($this->image_path, now()->addMinutes(30));
    }
}