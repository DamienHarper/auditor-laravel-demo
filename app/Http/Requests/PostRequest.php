<?php

namespace App\Http\Requests;

use App\Enums\PostStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PostRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string'],
            'status' => ['required', Rule::enum(PostStatus::class)],
            'author_id' => ['nullable', 'integer', 'exists:authors,id'],
            'coauthor_id' => ['nullable', 'integer', 'exists:authors,id', 'different:author_id'],
            'tags' => ['array'],
            'tags.*' => ['integer', 'distinct', 'exists:tags,id'],
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'author_id' => 'author',
            'coauthor_id' => 'co-author',
        ];
    }

    /**
     * The keys of the tags of the post.
     *
     * @return list<int>
     */
    public function tagIds(): array
    {
        return array_map(intval(...), array_values($this->validated('tags', [])));
    }
}
