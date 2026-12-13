<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PostController extends Controller
{
    // 選べるカテゴリー
    private const CATEGORIES = ['技術', '日記', 'お知らせ'];

    // 入力チェックのルール（作成・編集で共通）
    private function rules(): array
    {
        return [
            'title'    => 'required|max:255',
            'content'  => 'required',
            'category' => 'required|in:' . implode(',', self::CATEGORIES),
        ];
    }

    // 一覧（新しい順に5件ずつ）
    public function index()
    {
        $posts = Post::latest()->paginate(5);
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
        $validated['user_id'] = auth()->id();
        Post::create($validated);
        return redirect()->route('posts.index')->with('success', '投稿を作成しました');
    }

    // 詳細
    public function show(Post $post)
    {
         $post->load('comments.user');   // ★コメントと、その書き込んだ人をまとめて読み込む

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
        $post->update($validated);
        return redirect()->route('posts.show', $post)->with('success', '投稿を更新しました');
    }

    // 削除
    public function destroy(Post $post)
    {
        // ★PostPolicy の delete で判定（投稿者本人でなければ403エラー）
        Gate::authorize('delete', $post);

        $post->delete();
        return redirect()->route('posts.index')->with('success', '投稿を削除しました');
    }
}