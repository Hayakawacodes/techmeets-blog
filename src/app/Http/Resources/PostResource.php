<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id'         => $this->id,
            'title'      => $this->title,
            'content'    => $this->content,
            'user'       => [
                'name' => $this->user->name,   // 投稿者の名前（パスワードやメールアドレスは返さない）
            ],
            'image_url'  => $this->imageUrl(), // 画像のURL（30分だけ有効）。画像がなければ null
            'created_at' => $this->created_at->toISOString(), // ISO 8601（世界標準時）。例：2026-12-16T03:00:00.000000Z
        ];
    }
}