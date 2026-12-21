<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostResource;
use App\Models\User;
use App\Repositories\PostRepository;
use App\Services\PostService;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function __construct(
        private PostService $postService,
        private PostRepository $postRepository
    ) {}

    public function index()
    {
        $posts = $this->postRepository->paginate();
        // 投稿者をまとめて1回で読み込む（1件ずつ取りに行く N+1 問題を防ぐ）
        $posts->load('user');

        return PostResource::collection($posts);
    }

    public function show(int $id)
    {
        $post = $this->postRepository->findById($id);
        return new PostResource($post);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'   => 'required|max:200',
            'content' => 'required',
        ]);

        // 今週の API は認証なし。Seeder で作ったテスト用ユーザーの投稿として保存する
        $userId = User::where('email', 'test@example.com')->firstOrFail()->id;

        // category は必須の列だが、API のフォームには入力欄がないので「日記」で保存する
        $validated['category'] = '日記';

        $post = $this->postService->createPost($validated, $userId);
        return new PostResource($post);
    }
}