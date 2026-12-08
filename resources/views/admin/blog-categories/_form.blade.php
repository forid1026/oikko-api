<div class="u-form">
    <div class="u-col">
        <section class="u-sec">
            <div class="u-sec-h">
                <h3>Category</h3>
                <p>Name and URL slug.</p>
            </div>
            <div class="u-sec-b">
                <div class="u-two">
                    <div class="field">
                        <label for="name">Name <span class="req">*</span></label>
                        <input id="name" name="name" value="{{ old('name', $category->name) }}" @unless ($category->exists) data-slug-from @endunless placeholder="Study tips" class="@error('name') is-invalid @enderror" required>
                        @error('name')
                            <small class="err">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="field">
                        <label for="slug">Slug</label>
                        <input id="slug" name="slug" value="{{ old('slug', $category->slug) }}" data-slug-to placeholder="study-tips" class="@error('slug') is-invalid @enderror">
                        <small class="hint">{{ $category->exists ? 'Changing the slug will break old links.' : 'Leave empty to generate it from the name.' }}</small>
                        @error('slug')
                            <small class="err">{{ $message }}</small>
                        @enderror
                    </div>
                </div>
            </div>
        </section>

        <section class="u-sec">
            <div class="u-sec-h">
                <h3>SEO</h3>
                <p>How this category appears in search engines.</p>
            </div>
            <div class="u-sec-b">
                <div class="field">
                    <label for="meta_title">Meta title</label>
                    <input id="meta_title" name="meta_title" value="{{ old('meta_title', $category->meta_title) }}" class="@error('meta_title') is-invalid @enderror">
                    @error('meta_title')
                        <small class="err">{{ $message }}</small>
                    @enderror
                </div>
                <div class="field">
                    <label for="meta_description">Meta description</label>
                    <textarea id="meta_description" name="meta_description" rows="3" class="@error('meta_description') is-invalid @enderror">{{ old('meta_description', $category->meta_description) }}</textarea>
                    @error('meta_description')
                        <small class="err">{{ $message }}</small>
                    @enderror
                </div>
            </div>
        </section>
    </div>

    <div class="u-col">
        <section class="u-sec">
            <div class="u-sec-h">
                <h3>Image</h3>
                <p>Optional. JPG, PNG or WebP, up to 4 MB.</p>
            </div>
            <div class="u-sec-b">
                <div class="field">
                    <label class="drop {{ $category->image_url ? 'has' : '' }}" data-drop>
                        <img src="{{ $category->image_url }}" alt="" {{ $category->image_url ? '' : 'hidden' }}>
                        <span class="drop-hint"><i class="fa-solid fa-cloud-arrow-up" style="font-size:22px"></i><b>{{ $category->image_url ? 'Replace image' : 'Choose an image' }}</b><small>or drag it here</small></span>
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
                    </label>
                    @error('image')
                        <small class="err">{{ $message }}</small>
                    @enderror
                </div>
            </div>
        </section>

        @if ($category->exists)
            <section class="u-sec">
                <div class="u-sec-b u-meta">
                    <div><span>Created</span><b>{{ $category->created_at?->format('j M Y, g:i A') }}</b></div>
                    <div><span>Last updated</span><b>{{ $category->updated_at?->diffForHumans() }}</b></div>
                </div>
            </section>
        @endif
    </div>
</div>
