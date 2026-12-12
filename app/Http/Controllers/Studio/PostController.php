<?php

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Http\Requests\PostRequest;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');

        $posts = Post::query()->with('author')
            ->when($request->query('q'), fn ($q, $s) => $q->where('title', 'like', "%{$s}%"))
            ->when($status === 'published', fn ($q) => $q->published())
            ->when($status === 'scheduled', fn ($q) => $q->where('published', true)->where('published_at', '>', now()))
            ->when($status === 'draft', fn ($q) => $q->where('published', false))
            ->orderByRaw('published_at is null desc')->latest('published_at')->latest('id')
            ->paginate(20)->withQueryString();

        return view('studio.posts.index', compact('posts', 'status'));
    }

    public function create()
    {
        $this->authorize('create', Post::class);

        return view('studio.posts.form', ['post' => new Post(['published' => true])]);
    }

    public function store(PostRequest $request)
    {
        $this->authorize('create', Post::class);

        $post = new Post($this->payload($request));
        $post->author_id = $request->user()->id;
        $this->handleCover($request, $post);
        $post->save();

        return redirect()->route('studio.posts.edit', $post)->with('success', __('Post created.'));
    }

    public function edit(Post $post)
    {
        $this->authorize('update', $post);

        return view('studio.posts.form', ['post' => $post]);
    }

    public function update(PostRequest $request, Post $post)
    {
        $this->authorize('update', $post);

        $post->fill($this->payload($request, $post));
        $this->handleCover($request, $post);
        $post->save();

        return back()->with('success', __('Post saved.'));
    }

    public function destroy(Post $post)
    {
        $this->authorize('delete', $post);

        if ($post->cover_image && ! str_starts_with($post->cover_image, 'http')) {
            Storage::disk('public')->delete($post->cover_image);
        }
        $post->delete();

        return redirect()->route('studio.posts.index')->with('success', __('Post deleted.'));
    }

    protected function payload(PostRequest $request, ?Post $post = null): array
    {
        $data = $request->safe()->only(['title', 'excerpt', 'body', 'seo_title', 'meta_description']);
        $data['tags'] = $request->tagList();
        $data['published'] = $request->boolean('published');
        $data['featured'] = $request->boolean('featured');
        foreach (['show_author', 'show_date', 'show_toc', 'noindex'] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }

        $publishedAt = $request->input('published_at');
        $data['published_at'] = $publishedAt
            ? Carbon::parse($publishedAt)
            : ($data['published'] ? ($post?->published_at ?? now()) : null);

        return $data;
    }

    protected function handleCover(PostRequest $request, Post $post): void
    {
        $owned = $post->cover_image && ! str_starts_with($post->cover_image, 'http');

        if (($request->boolean('remove_cover') || $request->hasFile('cover')) && $owned) {
            Storage::disk('public')->delete($post->cover_image);
            $post->cover_image = null;
        } elseif ($request->boolean('remove_cover')) {
            $post->cover_image = null;
        }

        if ($request->hasFile('cover')) {
            $post->cover_image = $request->file('cover')->store('posts', 'public');
        }
    }
}
