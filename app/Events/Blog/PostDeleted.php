<?php

namespace App\Events\Blog;

use Modules\Blog\App\Models\Post;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * PostDeleted Event
 * 
 * Emituje se kada se blog post obriše
 * 
 * @package App\Events\Blog
 */
class PostDeleted
{
    use Dispatchable, SerializesModels;

    /**
     * Post instance
     * 
     * @var Post
     */
    public Post $post;

    /**
     * Create a new event instance.
     * 
     * @param Post $post Post instance
     */
    public function __construct(Post $post)
    {
        $this->post = $post;
    }
}
