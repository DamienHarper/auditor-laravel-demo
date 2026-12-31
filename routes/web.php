<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\TagController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// The blog is open to everyone, as in auditor-bundle-demo: the changes of a guest are blamed on an anonymous user,
// those of a signed-in user on that user. Reading the audits needs to sign in.
Route::resource('posts', PostController::class);
Route::resource('authors', AuthorController::class);
Route::resource('tags', TagController::class)->except('show');
Route::post('posts/{post}/comments', [CommentController::class, 'store'])->name('posts.comments.store');
Route::post('posts/{post}/assistant', [PostController::class, 'assistant'])->middleware('auth')->name('posts.assistant');
Route::post('authors/{author}/archive-posts', [AuthorController::class, 'archivePosts'])->name('authors.archive-posts');
Route::delete('comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');

Route::middleware('guest')->group(function (): void {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->name('login.store');
});
Route::post('logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// An administrator acts as another user (gate "impersonate"): see App\Auth\Impersonation
Route::middleware('auth')->group(function (): void {
    Route::post('impersonate/stop', [ImpersonationController::class, 'destroy'])->name('impersonation.stop');
    Route::post('impersonate/{user:email}', [ImpersonationController::class, 'store'])->name('impersonation.start');
});
