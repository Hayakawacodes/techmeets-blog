<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    // フォームから保存してよい項目
    protected $fillable = ['title', 'content', 'category'];
}