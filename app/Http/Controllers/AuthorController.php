<?php

namespace App\Http\Controllers;

use App\Http\Requests\AuthorRequest;
use App\Models\Author;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthorController extends Controller
{
    public function index(): View
    {
        return view('authors.index', [
            'authors' => Author::query()->withCount('posts')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('authors.create', ['author' => new Author]);
    }

    public function store(AuthorRequest $request): RedirectResponse
    {
        Author::create($request->validated());

        return to_route('authors.index')->with('success', 'Author created.');
    }

    public function show(Author $author): View
    {
        $author->load(['posts' => fn ($query) => $query->orderBy('id')]);

        return view('authors.show', ['author' => $author]);
    }

    public function edit(Author $author): View
    {
        return view('authors.edit', ['author' => $author]);
    }

    public function update(AuthorRequest $request, Author $author): RedirectResponse
    {
        $author->update($request->validated());

        return to_route('authors.show', $author)->with('success', 'Author updated.');
    }

    public function archivePosts(Author $author): RedirectResponse
    {
        $count = $author->archivePublishedPosts();

        return to_route('authors.show', $author)->with('success', $count === 0 ? 'No published post to archive.' : $count.' '.Str::plural('post', $count).' archived.');
    }

    public function destroy(Author $author): RedirectResponse
    {
        $author->delete();

        return to_route('authors.index')->with('success', 'Author deleted.');
    }
}
