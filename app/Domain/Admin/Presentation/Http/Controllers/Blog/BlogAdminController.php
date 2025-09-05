<?php

namespace App\Domain\Admin\Presentation\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class BlogAdminController extends Controller
{
    /**
     * Blog Admin landing page (overview/links).
     */
    public function index(): Response
    {
        return Inertia::render('admin/blog/Index');
    }

    /** Posts list/management */
    public function posts(): Response
    {
        return Inertia::render('admin/blog/Posts');
    }

    /** Create a new post */
    public function postCreate(): Response
    {
        return Inertia::render('admin/blog/PostCreate');
    }

    /** Edit an existing post */
    public function postEdit(string $id): Response
    {
        return Inertia::render('admin/blog/PostEdit', [
            'postId' => $id,
        ]);
    }

    /** SEO management for a post */
    public function postSeo(string $id): Response
    {
        return Inertia::render('admin/blog/PostSeo', [
            'postId' => $id,
        ]);
    }

    /** Tags management */
    public function tags(): Response
    {
        return Inertia::render('admin/blog/Tags');
    }

    /** Categories (Topics) management */
    public function categories(): Response
    {
        return Inertia::render('admin/blog/Categories');
    }
}