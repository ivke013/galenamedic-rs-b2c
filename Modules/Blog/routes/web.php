<?php

use Illuminate\Support\Facades\Route;
use Modules\Blog\App\Http\Controllers\PostController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::group([], function () {
    Route::resource('blog/posts', PostController::class)->names('blog.posts');
    Route::post('blog/posts/{post}/publish', [PostController::class, 'publish'])->name('blog.posts.publish');
});
