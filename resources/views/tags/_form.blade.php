{{-- Fields of a tag. Variables: tag. The colours named by TagColorLabelResolver are suggested. --}}
<div>
    <label for="name" class="form-label">Tag name</label>
    <input type="text" id="name" name="name" value="{{ old('name', $tag->name) }}" class="form-input" required>
    @error('name')<p class="form-error">{{ $message }}</p>@enderror
</div>
<div>
    <label for="color" class="form-label">Color</label>
    <input type="color" id="color" name="color" value="{{ old('color', $tag->color ?? '#3b82f6') }}" class="form-color" list="tag-colors" required>
    <datalist id="tag-colors">
        @foreach (array_keys(\App\Audit\TagColorLabelResolver::NAMES) as $color)
            <option value="{{ $color }}"></option>
        @endforeach
    </datalist>
    @error('color')<p class="form-error">{{ $message }}</p>@enderror
</div>
