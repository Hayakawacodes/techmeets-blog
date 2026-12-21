<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Repositories\PostRepository;
use App\Services\PostService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PostController extends Controller
{
    // 選べるカテゴリー
    private const CATEGORIES = ['技術', '日記', 'お知らせ'];

    // Repository（DB操作）と Service（作成・更新・削除）を Laravel が自動で渡してくれる
    public function __construct(
        private PostRepository $postRepository,
        private PostService $postService
    ) {
    }

    // 入力チェックのルール（作成・編集で共通）
    private function rules(): array
    {
        return [
            'title'    => 'required|max:255',
            'content'  => 'required',
            'category' => 'required|in:' . implode(',', self::CATEGORIES),
            // 画像は任意。画像ファイルだけ・2MB（2048KB）まで
            'image'    => 'nullable|image|max:2048',
        ];
    }

    // 一覧（新しい順に5件ずつ）
    public function index()
    {
        $posts = $this->postRepository->paginate();
        return view('posts.index', compact('posts'));
    }

    // 作成画面
    public function create()
    {
        return view('posts.create', ['categories' => self::CATEGORIES]);
    }

    // 保存
    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());
        // 画像ファイル（選ばれていなければ null）も一緒に Service に渡す。S3への保存は Service が行う
        $this->postService->createPost($validated, auth()->id(), $request->file('image'));
        return redirect()->route('posts.index')->with('success', '投稿を作成しました');
    }

    // 詳細（コメントと、その書き込んだ人もまとめて読み込む）
    // ★ここだけ Post ではなく ID を受け取る（Repository で1回だけ取得するため）
    public function show(string $post)
    {
        $post = $this->postRepository->findWithComments((int) $post);
        return view('posts.show', compact('post'));
    }

    // 編集画面
    public function edit(Post $post)
    {
        // ★PostPolicy の update で判定（投稿者本人でなければ403エラー）
        Gate::authorize('update', $post);

        return view('posts.edit', ['post' => $post, 'categories' => self::CATEGORIES]);
    }

    // 更新
    public function update(Request $request, Post $post)
    {
        // ★PostPolicy の update で判定（投稿者本人でなければ403エラー）
        Gate::authorize('update', $post);

        $validated = $request->validate($this->rules());
        // 新しい画像が選ばれていれば Service が S3 に保存し、古い画像を削除する
        $this->postService->updatePost($post, $validated, $request->file('image'));
        return redirect()->route('posts.show', $post)->with('success', '投稿を更新しました');
    }

    // 削除
    public function destroy(Post $post)
    {
        // ★PostPolicy の delete で判定（投稿者本人でなければ403エラー）
        Gate::authorize('delete', $post);

        $this->postService->deletePost($post);
        return redirect()->route('posts.index')->with('success', '投稿を削除しました');
    }
}
