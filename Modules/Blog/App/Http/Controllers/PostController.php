<?php

namespace Modules\Blog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Blog\App\Models\Post;
use Modules\Blog\App\Services\PostService;

/**
 * PostController - Post management
 * 
 * @package Modules\Blog\App\Http\Controllers
 */
class PostController extends Controller
{
    /**
     * PostService instance
     * 
     * @var PostService
     */
    protected PostService $postService;

    /**
     * PostController constructor
     * 
     * @param PostService $postService
     */
    public function __construct(PostService $postService)
    {
        $this->postService = $postService;
    }

    /**
     * Display a listing of posts
     * 
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $query = Post::with(['categories', 'tags']);

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by category
        if ($request->has('category_id')) {
            $query->whereHas('categories', function ($q) use ($request) {
                $q->where('post_categories.id', $request->category_id);
            });
        }

        $posts = $query->latest('published_at')->paginate(20);

        return view('blog::posts.index', compact('posts'));
    }

    /**
     * Show the form for creating a new post
     * 
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('blog::posts.create');
    }

    /**
     * Store a newly created post
     * 
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        // TODO: Add form request validation
        $post = $this->postService->create($request->all());

        return redirect()->route('blog.posts.index');
    }

    /**
     * Display the specified post
     * 
     * @param Post $post Post instance
     * @return \Illuminate\View\View
     */
    public function show(Post $post)
    {
        $post->load(['categories', 'tags']);
        return view('blog::posts.show', compact('post'));
    }

    /**
     * Show the form for editing the specified post
     * 
     * @param Post $post Post instance
     * @return \Illuminate\View\View
     */
    public function edit(Post $post)
    {
        $post->load(['categories', 'tags']);
        return view('blog::posts.edit', compact('post'));
    }

    /**
     * Update the specified post
     * 
     * @param Request $request
     * @param Post $post Post instance
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, Post $post)
    {
        // TODO: Add form request validation
        $this->postService->update($post, $request->all());

        return redirect()->route('blog.posts.index');
    }

    /**
     * Remove the specified post
     * 
     * @param Post $post Post instance
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Post $post)
    {
        $this->postService->delete($post);

        return redirect()->route('blog.posts.index');
    }

    /**
     * Publish post
     * 
     * @param Post $post Post instance
     * @return \Illuminate\Http\RedirectResponse
     */
    public function publish(Post $post)
    {
        $this->postService->publish($post);

        return redirect()->back()->with('success', 'Post published');
    }
}
