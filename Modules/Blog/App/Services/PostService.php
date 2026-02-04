<?php

namespace Modules\Blog\App\Services;

use Modules\Blog\App\Models\Post;
use App\Events\Blog\PostCreated;
use App\Events\Blog\PostUpdated;
use App\Events\Blog\PostDeleted;
use App\Events\Blog\PostPublished;

/**
 * PostService - Business logika za blog posts
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Post management (create, update, delete, publish)
 * - Categories i Tags management
 * - Translatable content support
 * - SEO optimizacija
 * - Emituje evente: PostCreated, PostUpdated, PostDeleted, PostPublished
 * 
 * @package Modules\Blog\App\Services
 */
class PostService
{
    /**
     * Create a new post
     * 
     * @param array $data Post data
     * @return Post
     */
    public function create(array $data): Post
    {
        $post = Post::create([
            'title' => $data['title'] ?? [],
            'slug' => $data['slug'] ?? [],
            'excerpt' => $data['excerpt'] ?? [],
            'content' => $data['content'] ?? [],
            'status' => $data['status'] ?? Post::STATUS_DRAFT,
            'published_at' => $data['published_at'] ?? null,
            'meta_title' => $data['meta_title'] ?? [],
            'meta_description' => $data['meta_description'] ?? [],
            'author_id' => $data['author_id'] ?? auth()->id(),
        ]);

        // Attach categories if provided
        if (isset($data['category_ids'])) {
            $post->categories()->attach($data['category_ids']);
        }

        // Attach tags if provided
        if (isset($data['tag_ids'])) {
            $post->tags()->attach($data['tag_ids']);
        }

        event(new PostCreated($post));

        return $post;
    }

    /**
     * Update post
     * 
     * @param Post $post Post instance
     * @param array $data Post data
     * @return Post
     */
    public function update(Post $post, array $data): Post
    {
        $post->update($data);

        // Sync categories if provided
        if (isset($data['category_ids'])) {
            $post->categories()->sync($data['category_ids']);
        }

        // Sync tags if provided
        if (isset($data['tag_ids'])) {
            $post->tags()->sync($data['tag_ids']);
        }

        event(new PostUpdated($post));

        return $post;
    }

    /**
     * Delete post
     * 
     * @param Post $post Post instance
     * @return bool
     */
    public function delete(Post $post): bool
    {
        event(new PostDeleted($post));

        return $post->delete();
    }

    /**
     * Publish post
     * 
     * @param Post $post Post instance
     * @return Post
     */
    public function publish(Post $post): Post
    {
        $post->update([
            'status' => Post::STATUS_PUBLISHED,
            'published_at' => $post->published_at ?? now(),
        ]);

        event(new PostPublished($post));

        return $post;
    }
}
