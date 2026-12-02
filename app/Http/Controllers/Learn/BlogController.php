<?php

namespace App\Http\Controllers\Learn;

use App\Http\Controllers\Controller;
use App\Models\Post;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(setting('show_blog'), 404);

        $search = trim((string) $request->query('q'));
        $tag = trim((string) $request->query('tag'));
        $filtering = $search !== '' || $tag !== '';

        $query = Post::published()->with('author');
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")->orWhere('excerpt', 'like', "%{$search}%")->orWhere('body', 'like', "%{$search}%"));
        }
        if ($tag !== '') {
            $query->tagged($tag);
        }

        // On the unfiltered first page the newest featured post gets the hero slot.
        $featured = ! $filtering && ! $request->query('page')
            ? Post::published()->with('author')->where('featured', true)->latest('published_at')->first()
            : null;

        $posts = $query->when($featured, fn ($q) => $q->whereKeyNot($featured->id))
            ->latest('published_at')->paginate(9)->withQueryString();

        $tags = Post::published()->pluck('tags')->flatten()->filter()->countBy()->sortDesc()->take(15);

        return view('learn.blog.index', compact('posts', 'featured', 'tags', 'search', 'tag'));
    }

    public function show(Post $post)
    {
        abort_unless(setting('show_blog'), 404);
        $this->authorize('view', $post);

        if ($post->isLive()) {
            Post::whereKey($post->id)->increment('views_count');
        }

        $post->load('author');
        $tags = $post->tags ?? [];

        $related = Post::published()->whereKeyNot($post->id)
            ->when($tags, fn ($q) => $q->where(function ($w) use ($tags) {
                foreach ($tags as $t) {
                    $w->orWhereJsonContains('tags', $t);
                }
            }))
            ->latest('published_at')->take(3)->get();

        if ($related->count() < 3) {
            $related = $related->merge(
                Post::published()->whereKeyNot($post->id)->whereNotIn('id', $related->pluck('id'))->latest('published_at')->take(3 - $related->count())->get()
            );
        }

        return view('learn.blog.show', ['post' => $post, 'related' => $related]);
    }

    public function feed()
    {
        abort_unless(setting('show_blog'), 404);

        $posts = Post::published()->with('author')->latest('published_at')->take(20)->get();

        return response()
            ->view('learn.blog.feed', ['posts' => $posts])
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }
}
