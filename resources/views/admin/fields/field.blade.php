{{--
    One form field from a field definition (App\Support\FormFields).
    $f: the field, $value: the saved value, $name (optional): the input name (defaults to $f['name']).
--}}
@php
    $name  = $name ?? $f['name'];
    $key   = str_replace(['[', ']'], ['.', ''], $name);
    $id    = 'f_' . preg_replace('/[^a-z0-9_]/i', '_', $name);
    $type  = $f['type'] ?? 'text';
    $val   = old($key, $value);
    $req   = in_array('required', $f['rules'] ?? [], true);
    $bad   = $errors->has($key) ? 'is-invalid' : '';
@endphp

@if ($type === 'toggle')
    <div class="field">
        <label class="u-toggle">
            <input type="hidden" name="{{ $name }}" value="0">
            <input type="checkbox" name="{{ $name }}" value="1" @checked((bool) $val)>
            <i class="trk"></i>
            <span><b>{{ $f['label'] }}</b>@isset($f['hint'])<small>{!! $f['hint'] !!}</small>@endisset</span>
        </label>
    </div>
@elseif ($type === 'image')
    @php($url = \App\Support\FormFields::url($value))
    <div class="field">
        <label>{{ $f['label'] }}</label>
        <label class="drop {{ $url ? 'has' : '' }}" data-drop>
            <img src="{{ $url }}" alt="" {{ $url ? '' : 'hidden' }}>
            <span class="drop-hint"><i class="fa-solid fa-cloud-arrow-up" style="font-size:22px"></i><b>{{ $url ? 'Replace image' : 'Choose an image' }}</b><small>JPG, PNG or WebP, up to 4 MB</small></span>
            <input type="file" name="{{ $name }}" accept="image/jpeg,image/png,image/webp">
        </label>
        @if ($url)
            <label class="check-inline"><input type="checkbox" name="{{ $name }}_remove" value="1" data-img-remove> Remove this image</label>
        @endif
        @isset($f['hint'])<small class="hint">{!! $f['hint'] !!}</small>@endisset
        @error($key)<small class="err">{{ $message }}</small>@enderror
    </div>
@elseif ($type === 'gallery')
    <div class="field" data-gal>
        <label>{{ $f['label'] }}</label>
        <div class="gal">
            @foreach ((array) $value as $path)
                <div class="gal-item" data-gal-item>
                    <img class="gal-thumb" src="{{ \App\Support\FormFields::url($path) }}" alt="">
                    <input type="hidden" name="{{ $name }}_keep[]" value="{{ $path }}">
                    <button type="button" data-gal-del title="Remove"><i class="fa-solid fa-xmark"></i></button>
                </div>
            @endforeach
            <span data-gal-new style="display:contents"></span>
        </div>
        <input type="file" name="{{ $name }}_new[]" accept="image/jpeg,image/png,image/webp" multiple data-gal-input>
        <small class="hint">{!! $f['hint'] ?? 'Add one or more photos. Removed photos are deleted when you save.' !!}</small>
        @error($key . '_new.*')<small class="err">{{ $message }}</small>@enderror
    </div>
@elseif ($type === 'list')
    @php($rows = array_values((array) ($val ?? [])) ?: [''])
    <div class="field" data-rep data-next="{{ count($rows) }}">
        <label>{{ $f['label'] }}</label>
        <div class="rep-rows" data-rep-rows>
            @foreach ($rows as $i => $row)
                <div class="rep-row" data-rep-row>
                    <div class="rep-main"><input name="{{ $name }}[{{ $i }}]" value="{{ $row }}" class="{{ $errors->has($key . '.' . $i) ? 'is-invalid' : '' }}"></div>
                    <div class="rep-tools">
                        <button type="button" class="u-ib" data-rep-up title="Move up"><i class="fa-solid fa-arrow-up"></i></button>
                        <button type="button" class="u-ib danger" data-rep-del title="Remove"><i class="fa-solid fa-trash-can"></i></button>
                    </div>
                </div>
            @endforeach
        </div>
        <template>
            <div class="rep-row" data-rep-row>
                <div class="rep-main"><input name="{{ $name }}[__i__]" value=""></div>
                <div class="rep-tools">
                    <button type="button" class="u-ib" data-rep-up title="Move up"><i class="fa-solid fa-arrow-up"></i></button>
                    <button type="button" class="u-ib danger" data-rep-del title="Remove"><i class="fa-solid fa-trash-can"></i></button>
                </div>
            </div>
        </template>
        <button type="button" class="u-btn u-btn-sm" data-rep-add><i class="fa-solid fa-plus"></i>{{ $f['add'] ?? 'Add item' }}</button>
        @isset($f['hint'])<small class="hint">{!! $f['hint'] !!}</small>@endisset
        @foreach ($errors->get($key . '.*') as $msgs)<small class="err">{{ $msgs[0] }}</small>@endforeach
    </div>
@elseif ($type === 'pairs')
    @php($rows = array_values((array) ($val ?? [])))
    <div class="field" data-rep data-next="{{ count($rows) }}">
        <label>{{ $f['label'] }}</label>
        @isset($f['hint'])<small class="hint" style="margin:0 0 8px">{!! $f['hint'] !!}</small>@endisset
        <div class="rep-rows" data-rep-rows>
            @foreach ($rows as $i => $row)
                <div class="rep-row" data-rep-row>
                    <div class="rep-main rep-card">
                        @foreach ($f['fields'] as $sub)
                            @include('admin.fields.field', ['f' => $sub, 'value' => $row[$sub['name']] ?? null, 'name' => "{$name}[{$i}][{$sub['name']}]"])
                        @endforeach
                    </div>
                    <div class="rep-tools" style="flex-direction:column">
                        <button type="button" class="u-ib" data-rep-up title="Move up"><i class="fa-solid fa-arrow-up"></i></button>
                        <button type="button" class="u-ib danger" data-rep-del title="Remove"><i class="fa-solid fa-trash-can"></i></button>
                    </div>
                </div>
            @endforeach
        </div>
        <template>
            <div class="rep-row" data-rep-row>
                <div class="rep-main rep-card">
                    @foreach ($f['fields'] as $sub)
                        @include('admin.fields.field', ['f' => $sub, 'value' => null, 'name' => "{$name}[__i__][{$sub['name']}]"])
                    @endforeach
                </div>
                <div class="rep-tools" style="flex-direction:column">
                    <button type="button" class="u-ib" data-rep-up title="Move up"><i class="fa-solid fa-arrow-up"></i></button>
                    <button type="button" class="u-ib danger" data-rep-del title="Remove"><i class="fa-solid fa-trash-can"></i></button>
                </div>
            </div>
        </template>
        <button type="button" class="u-btn u-btn-sm" data-rep-add><i class="fa-solid fa-plus"></i>{{ $f['add'] ?? 'Add row' }}</button>
    </div>
@else
    <div class="field">
        <label for="{{ $id }}">{{ $f['label'] }} @if ($req)<span class="req">*</span>@endif</label>
        @if ($type === 'textarea')
            <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $f['rows'] ?? 3 }}" class="{{ $bad }}" placeholder="{{ $f['placeholder'] ?? '' }}">{{ $val }}</textarea>
        @elseif ($type === 'richtext')
            <textarea id="{{ $id }}" name="{{ $name }}" rows="14" data-editor class="{{ $bad }}">{{ $val }}</textarea>
        @elseif ($type === 'select')
            <select id="{{ $id }}" name="{{ $name }}" class="u-select {{ $bad }}" style="width:100%;margin-left:0">
                @if (! $req)<option value="">{{ $f['empty'] ?? '— None —' }}</option>@endif
                @foreach ($f['options'] ?? [] as $ov => $ol)
                    <option value="{{ $ov }}" @selected((string) $val === (string) $ov)>{{ $ol }}</option>
                @endforeach
            </select>
        @else
            <input id="{{ $id }}" name="{{ $name }}" value="{{ $val }}" class="{{ $bad }}"
                   type="{{ ['email' => 'email', 'number' => 'number', 'url' => 'text'][$type] ?? 'text' }}"
                   placeholder="{{ $f['placeholder'] ?? '' }}"
                   @if ($type === 'number') step="{{ $f['step'] ?? 1 }}" @endif
                   @if (! empty($f['slug_from']) && ! ($exists ?? false)) data-slug-from @endif
                   @if ($type === 'slug') data-slug-to @endif>
        @endif
        @if ($type === 'slug' && ! isset($f['hint']))
            <small class="hint">{{ ($exists ?? false) ? 'Changing the slug breaks old links.' : 'Leave empty to make it from the title.' }}</small>
        @endif
        @isset($f['hint'])<small class="hint">{!! $f['hint'] !!}</small>@endisset
        @error($key)<small class="err">{{ $message }}</small>@enderror
    </div>
@endif
