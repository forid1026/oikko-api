@extends('layouts.admin', ['title' => ucfirst($labels[0]) . ' #' . $item->id])
@section('crumb', $labels[1])

@section('content')
    <div class="u-head">
        <div>
            <nav class="u-crumbs">
                <a href="{{ route('admin.dashboard') }}">Dashboard</a><span>/</span>
                <a href="{{ route("admin.$r.index") }}">{{ $labels[1] }}</a><span>/</span><span>#{{ $item->id }}</span>
            </nav>
            <h1>{{ ucfirst($labels[0]) }} #{{ $item->id }} <span class="u-pill {{ $item->status === $statuses[0] ? 'wait' : 'ok' }}" style="vertical-align:middle">{{ ucfirst($item->status) }}</span></h1>
        </div>
    </div>

    <div class="u-form">
        <div class="u-col">
            <section class="u-sec">
                <div class="u-sec-h"><h3>Details</h3></div>
                <div class="u-sec-b">
                    <dl class="dl-grid">
                        @foreach ($details as $label => $fn)
                            @php($v = (string) $fn($item))
                            <div>
                                <dt>{{ $label }}</dt>
                                <dd>
                                    @if ($label === 'Contact' && filter_var($v, FILTER_VALIDATE_EMAIL))
                                        <a href="mailto:{{ $v }}">{{ $v }}</a>
                                    @elseif ($label === 'Contact' && preg_match('/^[0-9০-৯+\-\s]{8,}$/u', $v))
                                        <a href="tel:{{ preg_replace('/\s/', '', $v) }}">{{ $v }}</a>
                                    @else
                                        {{ $v !== '' ? $v : '—' }}
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </section>
        </div>

        <div class="u-col">
            <section class="u-sec">
                <div class="u-sec-h"><h3>Follow-up</h3><p>Update the status and keep a private note.</p></div>
                <div class="u-sec-b">
                    <form method="POST" action="{{ route("admin.$r.update", $item->id) }}">
                        @csrf @method('PUT')
                        <div class="field">
                            <label for="status">Status</label>
                            <select id="status" name="status" class="u-select" style="width:100%;margin-left:0">
                                @foreach ($statuses as $s)
                                    <option value="{{ $s }}" @selected(old('status', $item->status) === $s)>{{ ucfirst($s) }}</option>
                                @endforeach
                            </select>
                            @error('status')<small class="err">{{ $message }}</small>@enderror
                        </div>
                        <div class="field">
                            <label for="admin_note">Private note</label>
                            <textarea id="admin_note" name="admin_note" rows="5">{{ old('admin_note', $item->admin_note) }}</textarea>
                            @error('admin_note')<small class="err">{{ $message }}</small>@enderror
                        </div>
                        <button class="u-btn u-btn-primary" type="submit"><i class="fa-solid fa-floppy-disk"></i>Save</button>
                        <a class="u-btn" href="{{ route("admin.$r.index") }}">Back to list</a>
                    </form>
                </div>
            </section>

            <section class="u-sec">
                <div class="u-sec-b u-meta">
                    <div><span>Received</span><b>{{ $item->created_at?->timezone('Asia/Dhaka')->format('d M Y, h:i A') }}</b></div>
                    <div><span>Last updated</span><b>{{ $item->updated_at?->diffForHumans() }}</b></div>
                    @if ($item->ip_address)<div><span>IP address</span><b>{{ $item->ip_address }}</b></div>@endif
                </div>
                <div class="u-sec-b">
                    <form method="POST" action="{{ route("admin.$r.destroy", $item->id) }}" data-confirm="This {{ $labels[0] }} will be deleted permanently.">
                        @csrf @method('DELETE')
                        <button class="u-btn u-btn-danger" type="submit"><i class="fa-solid fa-trash-can"></i>Delete</button>
                    </form>
                </div>
            </section>
        </div>
    </div>
@endsection
