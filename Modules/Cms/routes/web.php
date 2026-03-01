<?php

use Illuminate\Support\Facades\Route;
use Modules\Cms\App\Http\Controllers\Admin\BlockController;
use Modules\Cms\App\Http\Controllers\Admin\BlogCategoryController;
use Modules\Cms\App\Http\Controllers\Admin\BlogPostController;
use Modules\Cms\App\Http\Controllers\Admin\BlogTagController;
use Modules\Cms\App\Http\Controllers\Admin\MenuController;
use Modules\Cms\App\Http\Controllers\Admin\PageController as AdminPageController;
use Modules\Cms\App\Http\Controllers\Admin\SeoController;

/*
|--------------------------------------------------------------------------
| CMS Web Routes
|--------------------------------------------------------------------------
*/

Route::prefix('admin/cms')->middleware(['web', 'auth'])->name('cms.admin.')->group(function () {
    Route::get('pages/check-slug', [AdminPageController::class, 'checkSlug'])->name('pages.check-slug');
    Route::get('pages/blocks-list', [BlockController::class, 'list'])->name('pages.blocks-list');
    Route::resource('pages', AdminPageController::class)->names('pages');
    Route::get('pages/{page}/preview', [AdminPageController::class, 'preview'])->name('pages.preview');
    Route::get('blocks/check-identifier', [BlockController::class, 'checkIdentifier'])->name('blocks.check-identifier');
    Route::resource('blocks', BlockController::class)->names('blocks');

    Route::get('menus', [MenuController::class, 'index'])->name('menus.index');
    Route::get('menus/create', [MenuController::class, 'create'])->name('menus.create');
    Route::post('menus', [MenuController::class, 'store'])->name('menus.store');
    Route::get('menus/{menu}/edit', [MenuController::class, 'edit'])->name('menus.edit');
    Route::put('menus/{menu}', [MenuController::class, 'update'])->name('menus.update');
    Route::delete('menus/{menu}', [MenuController::class, 'destroy'])->name('menus.destroy');

    Route::redirect('redirects', '/admin/settings/redirects', 301)->name('redirects.index');
    Route::redirect('redirects/create', '/admin/settings/redirects', 301);
    Route::get('redirects/{redirect}/edit', fn () => redirect('/admin/settings/redirects', 301));

    Route::get('sitemap', [SeoController::class, 'sitemapIndex'])->name('sitemap.index');
    Route::post('sitemap/regenerate', [SeoController::class, 'sitemapRegenerate'])->name('sitemap.regenerate');
    Route::post('sitemap/regenerate-ajax', [SeoController::class, 'sitemapRegenerateAjax'])->name('sitemap.regenerate-ajax');

    Route::get('blog/check-slug', [BlogPostController::class, 'checkSlug'])->name('blog.check-slug');
    Route::get('blog/categories/check-slug', [BlogCategoryController::class, 'checkSlug'])->name('blog.categories.check-slug');
    Route::get('blog/tags/check-slug', [BlogTagController::class, 'checkSlug'])->name('blog.tags.check-slug');
    Route::resource('blog/posts', BlogPostController::class)->names('blog.posts');
    Route::get('blog/posts/{post}/preview', [BlogPostController::class, 'preview'])->name('blog.preview');
    Route::resource('blog/categories', BlogCategoryController::class)->names('blog.categories');
    Route::resource('blog/tags', BlogTagController::class)->names('blog.tags');
});
