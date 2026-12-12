{{-- Fields of an author. Variables: author. --}}
<div>
    <label for="name" class="form-label">Name</label>
    <input type="text" id="name" name="name" value="{{ old('name', $author->name) }}" class="form-input" required>
    @error('name')<p class="form-error">{{ $message }}</p>@enderror
</div>
<div>
    <label for="email" class="form-label">Email</label>
    <input type="email" id="email" name="email" value="{{ old('email', $author->email) }}" class="form-input" required>
    @error('email')<p class="form-error">{{ $message }}</p>@enderror
</div>
<div>
    <label for="bio" class="form-label">Bio</label>
    <textarea id="bio" name="bio" rows="5" class="form-textarea">{{ old('bio', $author->bio) }}</textarea>
    @error('bio')<p class="form-error">{{ $message }}</p>@enderror
</div>
