<?php

use App\Http\Controllers\AuditHistoryController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\TagController;
use DH\AuditorLaravel\Http\Middleware\LogViewerAccess;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// The blog is open to everyone, as in auditor-bundle-demo: the changes of a guest are blamed on an anonymous user,
// those of a signed-in user on that user. Reading the audits needs to sign in.
Route::resource('posts', PostController::class);
Route::resource('authors', AuthorController::class);
Route::resource('tags', TagController::class)->except('show');
Route::post('posts/{post}/comments', [CommentController::class, 'store'])->name('posts.comments.store');
Route::delete('comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');

// The journal of the whole blog, read like the viewer: signed-in users only, logged by the access log of the viewer
// (first, so that the refused requests are logged too)
Route::get('history', AuditHistoryController::class)
    ->middleware([
        ...(config('auditor.viewer.access_log.enabled') ? [LogViewerAccess::class] : []),
        'auth',
        'can:viewAudit',
    ])
    ->name('history');

Route::middleware('guest')->group(function (): void {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->name('login.store');
});
Route::post('logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
