<?php

namespace App\Http\Controllers;

use App\Enums\PostStatus;
use App\Models\Post;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * The blog: the published posts.
     */
    public function __invoke(): View
    {
        return view('home', [
            'posts' => Post::query()
                ->where('status', PostStatus::Published)
                ->with(['author', 'coauthor', 'tags'])
                ->latest('id')
                ->get(),
        ]);
    }
}
