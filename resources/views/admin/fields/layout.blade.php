{{-- Two-column form (main + side) from a field list. $fields, $values (array of saved values), $exists --}}
@php($layout = \App\Support\FormFields::layout($fields))
<div class="u-form">
    @foreach (['main', 'side'] as $col)
        <div class="u-col">
            @foreach ($layout[$col] as $section => $items)
                <section class="u-sec">
                    <div class="u-sec-h"><h3>{{ $section }}</h3></div>
                    <div class="u-sec-b">
                        @foreach ($items as $f)
                            @include('admin.fields.field', ['f' => $f, 'value' => $values[$f['name']] ?? ($f['default'] ?? null)])
                        @endforeach
                    </div>
                </section>
            @endforeach
            @if ($col === 'side' && ! empty($meta))
                <section class="u-sec">
                    <div class="u-sec-b u-meta">
                        @foreach ($meta as $k => $v)<div><span>{{ $k }}</span><b>{{ $v }}</b></div>@endforeach
                    </div>
                </section>
            @endif
        </div>
    @endforeach
</div>
