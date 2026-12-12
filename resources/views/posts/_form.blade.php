{{-- Fields of a post. Variables: post, statuses, authors, tags. --}}
<div>
    <label for="title" class="form-label">Title</label>
    <input type="text" id="title" name="title" value="{{ old('title', $post->title) }}" class="form-input" required>
    @error('title')<p class="form-error">{{ $message }}</p>@enderror
</div>
<div>
    <label for="excerpt" class="form-label">Excerpt</label>
    <textarea id="excerpt" name="excerpt" rows="2" class="form-textarea">{{ old('excerpt', $post->excerpt) }}</textarea>
    @error('excerpt')<p class="form-error">{{ $message }}</p>@enderror
</div>
<div>
    <label for="body" class="form-label">Body</label>
    <textarea id="body" name="body" rows="8" class="form-textarea" required>{{ old('body', $post->body) }}</textarea>
    @error('body')<p class="form-error">{{ $message }}</p>@enderror
</div>
<div>
    <label for="status" class="form-label">Status</label>
    <select id="status" name="status" class="form-select">
        @foreach ($statuses as $status)
            <option value="{{ $status->value }}" @selected(old('status', $post->status?->value) === $status->value)>{{ $status->label() }}</option>
        @endforeach
    </select>
    @error('status')<p class="form-error">{{ $message }}</p>@enderror
</div>
@foreach (['author_id' => ['Author', '— Select author —'], 'coauthor_id' => ['Co-author', '— Select co-author —']] as $field => [$label, $placeholder])
    <div>
        <label for="{{ $field }}" class="form-label">{{ $label }}</label>
        <select id="{{ $field }}" name="{{ $field }}" class="form-select">
            <option value="">{{ $placeholder }}</option>
            @foreach ($authors as $author)
                <option value="{{ $author->id }}" @selected((string) old($field, $post->{$field}) === (string) $author->id)>{{ $author->name }}</option>
            @endforeach
        </select>
        @error($field)<p class="form-error">{{ $message }}</p>@enderror
    </div>
@endforeach
<div>
    <label for="tags" class="form-label">Tags</label>
    @php($selected = array_map(strval(...), array_filter((array) old('tags', $post->exists ? $post->tags->modelKeys() : []), is_scalar(...))))
    <select id="tags" name="tags[]" multiple size="5" class="form-select">
        @foreach ($tags as $tag)
            <option value="{{ $tag->id }}" @selected(in_array((string) $tag->id, $selected, true))>{{ $tag->name }}</option>
        @endforeach
    </select>
    @error('tags')<p class="form-error">{{ $message }}</p>@enderror
    @error('tags.*')<p class="form-error">{{ $message }}</p>@enderror
</div>
