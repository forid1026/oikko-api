<div class="u-form">
    <div class="u-col">
        <section class="u-sec">
            <div class="u-sec-h">
                <h3>Post</h3>
                <p>Title, summary and article content.</p>
            </div>
            <div class="u-sec-b">
                <div class="field">
                    <label for="title">Title <span class="req">*</span></label>
                    <input id="title" name="title" value="{{ old('title', $blog->title) }}" @unless ($blog->exists) data-slug-from @endunless placeholder="5 tips for your student visa interview" class="@error('title') is-invalid @enderror" required>
                    @error('title')
                        <small class="err">{{ $message }}</small>
                    @enderror
                </div>
                <div class="field">
                    <label for="slug">Slug</label>
                    <input id="slug" name="slug" value="{{ old('slug', $blog->slug) }}" data-slug-to class="@error('slug') is-invalid @enderror">
                    <small class="hint">{{ $blog->exists ? 'Changing the slug will break old links.' : 'Leave empty to generate it from the title.' }}</small>
                    @error('slug')
                        <small class="err">{{ $message }}</small>
                    @enderror
                </div>
                <div class="field">
                    <label for="excerpt">Excerpt</label>
                    <textarea id="excerpt" name="excerpt" rows="3" class="@error('excerpt') is-invalid @enderror">{{ old('excerpt', $blog->excerpt) }}</textarea>
                    <small class="hint">A short summary shown on blog cards. Up to 1000 characters.</small>
                    @error('excerpt')
                        <small class="err">{{ $message }}</small>
                    @enderror
                </div>
                <div class="field">
                    <label for="content">Content</label>
                    <textarea id="content" name="content" rows="16" class="@error('content') is-invalid @enderror">{{ old('content', $blog->content) }}</textarea>
                    @error('content')
                        <small class="err">{{ $message }}</small>
                    @enderror
                </div>
            </div>
        </section>

        <section class="u-sec">
            <div class="u-sec-h">
                <h3>SEO</h3>
                <p>How this post appears in search engines.</p>
            </div>
            <div class="u-sec-b">
                <div class="field">
                    <label for="meta_title">Meta title</label>
                    <input id="meta_title" name="meta_title" value="{{ old('meta_title', $blog->meta_title) }}" class="@error('meta_title') is-invalid @enderror">
                    @error('meta_title')
                        <small class="err">{{ $message }}</small>
                    @enderror
                </div>
                <div class="field">
                    <label for="meta_keywords">Meta keywords</label>
                    <input id="meta_keywords" name="meta_keywords" value="{{ old('meta_keywords', $blog->meta_keywords) }}" class="@error('meta_keywords') is-invalid @enderror">
                    @error('meta_keywords')
                        <small class="err">{{ $message }}</small>
                    @enderror
                </div>
                <div class="field">
                    <label for="meta_description">Meta description</label>
                    <textarea id="meta_description" name="meta_description" rows="3" class="@error('meta_description') is-invalid @enderror">{{ old('meta_description', $blog->meta_description) }}</textarea>
                    @error('meta_description')
                        <small class="err">{{ $message }}</small>
                    @enderror
                </div>
            </div>
        </section>

        <section class="u-sec">
            <div class="u-sec-h">
                <h3>Schema (JSON-LD)</h3>
                <p>Structured data for search engines. Paste the JSON, or the full &lt;script type="application/ld+json"&gt; block. Leave empty for none.</p>
            </div>
            <div class="u-sec-b">
                @php
                    $schemaItems = old('schemas', $blog->exists ? $blog->schemas->pluck('schema_markup')->all() : []);
                    if (! count($schemaItems)) { $schemaItems = ['']; }
                @endphp
                <div id="schema-list">
                    @foreach ($schemaItems as $i => $markup)
                        <div class="field schema-item">
                            <textarea name="schemas[]" rows="9" spellcheck="false" style="font-family:ui-monospace,Consolas,monospace;font-size:12.5px" class="@error('schemas.'.$i) is-invalid @enderror" placeholder='{"@@context":"https://schema.org","@@type":"Article", ...}'>{{ $markup }}</textarea>
                            @error('schemas.'.$i)
                                <small class="err">{{ $message }}</small>
                            @enderror
                            <button type="button" class="u-btn u-btn-sm u-btn-danger" data-schema-remove style="margin-top:6px"><i class="fa-solid fa-trash-can"></i>Remove</button>
                        </div>
                    @endforeach
                </div>
                <button type="button" class="u-btn" id="schema-add"><i class="fa-solid fa-plus"></i>Add another schema</button>
                <template id="schema-tpl">
                    <div class="field schema-item">
                        <textarea name="schemas[]" rows="9" spellcheck="false" style="font-family:ui-monospace,Consolas,monospace;font-size:12.5px" placeholder='{"@@context":"https://schema.org","@@type":"FAQPage", ...}'></textarea>
                        <button type="button" class="u-btn u-btn-sm u-btn-danger" data-schema-remove style="margin-top:6px"><i class="fa-solid fa-trash-can"></i>Remove</button>
                    </div>
                </template>
            </div>
        </section>
    </div>

    <div class="u-col">
        <section class="u-sec">
            <div class="u-sec-h">
                <h3>Publishing</h3>
            </div>
            <div class="u-sec-b">
                <label class="u-toggle">
                    <input type="hidden" name="is_published" value="0">
                    <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $blog->is_published))>
                    <i class="trk"></i>
                    <span><b>Published</b><small>Drafts are not returned by the API.</small></span>
                </label>
                <div class="field">
                    <label for="published_at">Publish date</label>
                    <input id="published_at" type="datetime-local" name="published_at" value="{{ old('published_at', $blog->published_at?->format('Y-m-d\TH:i')) }}" class="@error('published_at') is-invalid @enderror">
                    <small class="hint">Leave empty to publish immediately. A future date schedules the post.</small>
                    @error('published_at')
                        <small class="err">{{ $message }}</small>
                    @enderror
                </div>
                <div class="field">
                    <label for="blog_category_id">Category</label>
                    <select id="blog_category_id" name="blog_category_id" class="u-select" style="width:100%;margin-left:0">
                        <option value="">Uncategorised</option>
                        @foreach ($categories as $c)
                            <option value="{{ $c->id }}" @selected((string) old('blog_category_id', $blog->blog_category_id) === (string) $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                    @error('blog_category_id')
                        <small class="err">{{ $message }}</small>
                    @enderror
                </div>
            </div>
        </section>

        <section class="u-sec">
            <div class="u-sec-h">
                <h3>Featured image</h3>
                <p>JPG, PNG or WebP, up to 4 MB.</p>
            </div>
            <div class="u-sec-b">
                <div class="field">
                    <label class="drop {{ $blog->featured_image_url ? 'has' : '' }}" data-drop>
                        <img src="{{ $blog->featured_image_url }}" alt="" {{ $blog->featured_image_url ? '' : 'hidden' }}>
                        <span class="drop-hint"><i class="fa-solid fa-cloud-arrow-up" style="font-size:22px"></i><b>{{ $blog->featured_image_url ? 'Replace image' : 'Choose an image' }}</b><small>or drag it here</small></span>
                        <input type="file" name="featured_image" accept="image/jpeg,image/png,image/webp">
                    </label>
                    @error('featured_image')
                        <small class="err">{{ $message }}</small>
                    @enderror
                </div>
                <div class="field">
                    <label for="alter_txt">Image alt text</label>
                    <input id="alter_txt" name="alter_txt" value="{{ old('alter_txt', $blog->alter_txt) }}" placeholder="Describe the image" class="@error('alter_txt') is-invalid @enderror">
                    <small class="hint">Used for SEO and accessibility.</small>
                    @error('alter_txt')
                        <small class="err">{{ $message }}</small>
                    @enderror
                </div>
            </div>
        </section>

        @if ($blog->exists)
            <section class="u-sec">
                <div class="u-sec-b u-meta">
                    <div><span>Status</span><b>{{ ucfirst($blog->state()) }}</b></div>
                    <div><span>Created</span><b>{{ $blog->created_at?->format('j M Y, g:i A') }}</b></div>
                    <div><span>Last updated</span><b>{{ $blog->updated_at?->diffForHumans() }}</b></div>
                </div>
            </section>
        @endif
    </div>
</div>

@push('scripts')
    <script>
        (function () {
            var list = document.getElementById('schema-list');
            if (!list) return;
            document.getElementById('schema-add').addEventListener('click', function () {
                list.appendChild(document.getElementById('schema-tpl').content.cloneNode(true));
            });
            list.addEventListener('click', function (e) {
                var b = e.target.closest('[data-schema-remove]');
                if (!b) return;
                var item = b.closest('.schema-item');
                if (list.querySelectorAll('.schema-item').length > 1) item.remove();
                else item.querySelector('textarea').value = '';
            });
        })();
    </script>
@endpush
