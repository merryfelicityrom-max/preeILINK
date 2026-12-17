@extends('peerly.layout')

@section('title', 'Admin Dashboard')

@section('content')
@php
    $bookingStatuses = ['All', 'Pending', 'Confirmed', 'Completed', 'Cancelled'];
    $requestedStatus = request()->query('booking_status', 'All');
    $activeStatus = in_array($requestedStatus, $bookingStatuses, true) ? $requestedStatus : 'All';
    $bookingCounts = ['All' => $rows->count()];
    foreach (array_slice($bookingStatuses, 1) as $status) {
        $bookingCounts[$status] = $rows->where('status', $status)->count();
    }
    $visibleBookings = $activeStatus === 'All' ? $rows : $rows->where('status', $activeStatus)->values();
    $pendingCount = $bookingCounts['Pending'];
    $adminMetrics = [
        ['Registered students', $studentCount, 'View student records', 'green', 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M22 21v-2a4 4 0 0 0-3-3.9M16 3.2a4 4 0 0 1 0 7.6', route('registrar.dashboard')],
        ['Peer tutors', $tutors->count(), 'Manage the tutor directory', 'blue', 'M12 6C9 3 5 3 2 4v15c4-1 7-1 10 2 3-3 6-3 10-2V4c-3-1-7-1-10 2zm0 0v15', '#pa-tutors'],
        ['Pending bookings', $pendingCount, 'Review tutoring requests', 'amber', 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0zM12 6v6l4 2', route('admin.dashboard', ['booking_status' => 'Pending']).'#pa-bookings'],
        ['Completed sessions', $bookingCounts['Completed'], 'View finished sessions', 'green', 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0zM7 12l3 3 7-7', route('admin.dashboard', ['booking_status' => 'Completed']).'#pa-bookings'],
    ];
@endphp

@verbatim
<style>
    #pl-admin, #pl-admin * { box-sizing: border-box; }
    #pl-admin {
        --pa-ink: #15352e;
        --pa-muted: #536a62;
        --pa-green: #17624f;
        --pa-line: #dce7e1;
        --pa-soft: #f3f7f4;
        display: grid;
        gap: 14px;
        width: 100%;
        min-width: 0;
        color: var(--pa-ink);
        font-family: Inter, system-ui, 'Segoe UI', sans-serif;
    }
    #pl-admin h1, #pl-admin h2, #pl-admin h3, #pl-admin p { margin: 0; }
    #pl-admin a { text-decoration: none; }
    #pl-admin svg { flex-shrink: 0; }
    #pl-admin .pa-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; }
    #pl-admin .pa-kicker { color: #397765; font-size: 11px; font-weight: 700; letter-spacing: 1.1px; text-transform: uppercase; }
    #pl-admin .pa-head h1 { font-size: clamp(25px, 2.5vw, 32px); line-height: 1.2; letter-spacing: -.7px; margin: 3px 0 5px; }
    #pl-admin .pa-subtitle { color: var(--pa-muted); font-size: 13px; line-height: 1.55; }
    #pl-admin .pa-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 40px; padding: 9px 14px; border: 1px solid var(--pa-green); border-radius: 8px; background: var(--pa-green); color: #fff; font-family: inherit; font-size: 13px; font-weight: 700; line-height: 1.4; cursor: pointer; }
    #pl-admin .pa-btn:hover { background: #104b3c; color: #fff; }
    #pl-admin .pa-btn svg { width: 17px; height: 17px; }
    #pl-admin .pa-metrics { display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: 12px; align-items: stretch; }
    #pl-admin .pa-stat { display: grid; grid-template-columns: minmax(0,1fr) auto; grid-template-rows: 1fr auto; align-items: start; gap: 8px 12px; min-width: 0; min-height: 110px; padding: 15px 16px; border: 1px solid var(--pa-line); border-radius: 12px; background: #fff; color: var(--pa-ink); transition: border-color .18s, box-shadow .18s; }
    #pl-admin .pa-stat:hover { border-color: #83ae9a; box-shadow: 0 4px 12px #15352e0b; }
    #pl-admin .pa-stat h3 { color: var(--pa-muted); font-size: 13px; font-weight: 650; line-height: 1.4; overflow-wrap: anywhere; }
    #pl-admin .pa-stat strong { display: block; font-size: 30px; font-weight: 750; line-height: 1.25; margin-top: 4px; font-variant-numeric: tabular-nums; }
    #pl-admin .pa-stat p { grid-column: 1 / -1; color: var(--pa-muted); font-size: 12px; line-height: 1.4; }
    #pl-admin .pa-icon { display: inline-grid; place-items: center; width: 39px; height: 39px; border-radius: 10px; background: #e7f2eb; color: var(--pa-green); flex-shrink: 0; }
    #pl-admin .pa-icon svg { width: 21px; height: 21px; }
    #pl-admin .pa-icon.blue { background: #edf0f7; color: #4a5b85; }
    #pl-admin .pa-icon.amber { background: #fff2d8; color: #80500c; }
    #pl-admin .pa-panel { display: flex; flex-direction: column; gap: 14px; min-width: 0; padding: 16px; background: #fff; border: 1px solid var(--pa-line); border-radius: 12px; scroll-margin-top: 16px; }
    #pl-admin .pa-panel-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; padding-bottom: 12px; border-bottom: 1px solid #e5ede8; }
    #pl-admin .pa-panel h2 { font-size: 18px; line-height: 1.3; letter-spacing: -.3px; }
    #pl-admin .pa-panel-head p { color: var(--pa-muted); font-size: 12px; margin-top: 4px; }
    #pl-admin .pa-count { font-size: 12px; color: var(--pa-muted); font-weight: 650; white-space: nowrap; }
    #pl-admin .pa-table { min-width: 0; overflow-x: auto; }
    #pl-admin .pa-table table { margin: 0; }
    #pl-admin .pa-table th { background: #f1f6f3; }
    #pl-admin .pa-table td, #pl-admin .pa-table th { padding: 10px; }
    #pl-admin .pa-manage { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 14px; align-items: stretch; }
    #pl-admin .pa-form { display: grid; gap: 12px; margin: 0; }
    #pl-admin .pa-field { min-width: 0; }
    #pl-admin .pa-field label { font-size: 13px; margin-bottom: 5px; }
    #pl-admin .pa-field input, #pl-admin .pa-field select, #pl-admin .pa-field textarea { width: 100%; min-width: 0; font-size: 13px; padding: 9px 11px; border: 1px solid #cbd8d2; border-radius: 8px; }
    #pl-admin .pa-field input, #pl-admin .pa-field select { min-height: 40px; }
    #pl-admin .pa-error { display: block; margin-top: 4px; color: #a52323; font-size: 12px; }
    #pl-admin .pa-field [aria-invalid="true"] { border-color: #a52323; }
    #pl-admin .pa-form-footer { display: flex; justify-content: flex-start; }
    #pl-admin .pa-directory { display: grid; gap: 0; max-height: 460px; overflow-y: auto; }
    #pl-admin .pa-tutor { display: flex; align-items: flex-start; gap: 10px; min-width: 0; padding: 12px 0; border-bottom: 1px solid #e5ede8; }
    #pl-admin .pa-tutor:first-child { padding-top: 0; }
    #pl-admin .pa-tutor:last-child { border-bottom: 0; }
    #pl-admin .pa-initial { display: grid; place-items: center; width: 39px; height: 39px; border-radius: 10px; flex: none; color: var(--pa-green); background: #e7f2eb; font-size: 16px; font-weight: 750; }
    #pl-admin .pa-tutor-text { min-width: 0; flex: 1; overflow-wrap: anywhere; }
    #pl-admin .pa-tutor-text strong { display: block; font-size: 14px; }
    #pl-admin .pa-tutor-text p { color: var(--pa-muted); font-size: 12px; }
    #pl-admin .pa-level { display: inline-block; margin-top: 4px; color: var(--pa-muted); font-size: 11px; }
    #pl-admin .pa-empty { background: var(--pa-soft); border-radius: 8px; padding: 16px; font-size: 13px; color: var(--pa-muted); }
    #pl-admin a:focus-visible, #pl-admin button:focus-visible { outline: 3px solid #79aa94; outline-offset: 3px; }
    #pl-admin .pa-filters { display: flex; flex-wrap: wrap; gap: 6px; }
    #pl-admin .pa-filter { display: inline-flex; align-items: center; gap: 7px; min-height: 34px; padding: 6px 11px; border: 1px solid var(--pa-line); border-radius: 8px; color: var(--pa-muted); background: #fff; font-size: 12px; font-weight: 650; }
    #pl-admin .pa-filter:hover, #pl-admin .pa-filter.is-active { background: #e7f2eb; border-color: #a7c8b5; color: var(--pa-green); }
    #pl-admin .pa-filter-count { font-variant-numeric: tabular-nums; font-size: 11px; }
    #pl-admin .pa-table tbody tr:hover { background: #f7faf8; }
    #pl-admin .pa-form { grid-template-columns: repeat(2,minmax(0,1fr)); }
    #pl-admin .pa-field-full, #pl-admin .pa-form-footer { grid-column: 1 / -1; }
    #pl-admin .pa-directory { align-content: start; }
    #pl-admin .pa-tutor { align-items: center; }
    #pl-admin .pa-level { background: #f3f7f4; padding: 2px 7px; border-radius: 6px; }
    @media (max-width: 1100px) { #pl-admin .pa-metrics { grid-template-columns: repeat(2,minmax(0,1fr)); } }
    @media (max-width: 900px) { #pl-admin .pa-manage { grid-template-columns: 1fr; } }
    @media (max-width: 480px) { #pl-admin .pa-form { grid-template-columns: 1fr; } }
    @media (max-width: 650px) { #pl-admin .pa-metrics { grid-template-columns: 1fr; } #pl-admin .pa-stat { min-height: 0; } #pl-admin .pa-head .pa-btn { width: 100%; } #pl-admin .pa-panel { padding: 14px; } }
    @media (prefers-reduced-motion: reduce) { #pl-admin .pa-stat { transition: none; } }
</style>
@endverbatim

<div id="pl-admin" role="region" aria-labelledby="pa-title">
    <div class="pa-head">
        <div>
            <div class="pa-kicker">Admin workspace</div>
            <h1 id="pa-title">Admin Dashboard</h1>
            <p class="pa-subtitle">Manage tutoring appointments, peer tutors, and student registrations.</p>
        </div>
        <a class="pa-btn" href="{{ route('registrar.dashboard') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>
            Open Student Registry
        </a>
    </div>

    <section class="pa-metrics" aria-label="Administration summary">
        @foreach($adminMetrics as $metric)
            <a class="pa-stat" href="{{ $metric[5] }}">
                <div><h3>{{ $metric[0] }}</h3><strong>{{ $metric[1] }}</strong></div>
                <span class="pa-icon {{ $metric[3] }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $metric[4] }}"/></svg></span>
                <p>{{ $metric[2] }}</p>
            </a>
        @endforeach
    </section>

    <section class="pa-panel" id="pa-bookings" aria-labelledby="pa-bookings-title">
        <div class="pa-panel-head">
            <div><h2 id="pa-bookings-title">Booking Requests</h2><p>Review and manage tutoring session requests.</p></div>
            <span class="pa-count">{{ $visibleBookings->count() }} of {{ $bookingCounts['All'] }} bookings</span>
        </div>
        <nav class="pa-filters" aria-label="Filter booking requests">
            @foreach($bookingStatuses as $status)
                <a class="pa-filter {{ $activeStatus === $status ? 'is-active' : '' }}"
                   href="{{ route('admin.dashboard', $status === 'All' ? [] : ['booking_status' => $status]) }}#pa-bookings"
                   @if($activeStatus === $status) aria-current="true" @endif>
                    {{ $status }} <span class="pa-filter-count">{{ $bookingCounts[$status] }}</span>
                </a>
            @endforeach
        </nav>
        @if($visibleBookings->isEmpty())
            <p class="pa-empty">No bookings match this status. <a href="{{ route('admin.dashboard') }}#pa-bookings">View all bookings</a>.</p>
        @else
            <div class="pa-table">
                @include('peerly.booking-table', ['mode' => 'admin', 'rows' => $visibleBookings])
            </div>
        @endif
    </section>

    <div class="pa-manage">
        <section class="pa-panel" aria-labelledby="pa-add-title">
            <div class="pa-panel-head">
                <div><h2 id="pa-add-title">Add a Peer Tutor</h2><p>Enter the tutor's academic information.</p></div>
            </div>
            <form class="pa-form" method="POST" action="{{ route('admin.tutors.store') }}">
                @csrf
                @foreach(['name' => 'Full name', 'subject' => 'Subject area', 'specialty' => 'Specialization'] as $field => $label)
                    <div class="pa-field {{ $field === 'name' ? 'pa-field-full' : '' }}">
                        <label for="{{ $field }}">{{ $label }}</label>
                        <input id="{{ $field }}" name="{{ $field }}" value="{{ old($field) }}" maxlength="255" required @error($field) aria-invalid="true" aria-describedby="pa-error-{{ $field }}" @enderror>
                        @error($field)<span class="pa-error" id="pa-error-{{ $field }}">{{ $message }}</span>@enderror
                    </div>
                @endforeach
                <div class="pa-field">
                    <label for="level">Academic level</label>
                    <select id="level" name="level" required @error('level') aria-invalid="true" aria-describedby="pa-error-level" @enderror>
                        @foreach(['Freshman', 'Sophomore', 'Junior', 'Senior'] as $level)
                            <option value="{{ $level }}" @selected(old('level') === $level)>{{ $level }}</option>
                        @endforeach
                    </select>
                    @error('level')<span class="pa-error" id="pa-error-level">{{ $message }}</span>@enderror
                </div>
                <div class="pa-field pa-field-full">
                    <label for="bio">Biography (optional)</label>
                    <textarea id="bio" name="bio" maxlength="1000" rows="3" placeholder="Write a short tutor introduction." @error('bio') aria-invalid="true" aria-describedby="pa-error-bio" @enderror>{{ old('bio') }}</textarea>
                    @error('bio')<span class="pa-error" id="pa-error-bio">{{ $message }}</span>@enderror
                </div>
                <div class="pa-form-footer">
                    <button class="pa-btn" type="submit"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Add Tutor</button>
                </div>
            </form>
        </section>

        <section class="pa-panel" id="pa-tutors" aria-labelledby="pa-tutors-title">
            <div class="pa-panel-head">
                <div><h2 id="pa-tutors-title">Tutor Directory</h2><p>View the registered peer tutors.</p></div>
                <span class="pa-count">{{ $tutors->count() }} {{ $tutors->count() === 1 ? 'tutor' : 'tutors' }}</span>
            </div>
            <div class="pa-directory">
                @forelse($tutors as $tutor)
                    <div class="pa-tutor">
                        <span class="pa-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($tutor->name, 0, 1)) }}</span>
                        <div class="pa-tutor-text">
                            <strong>{{ $tutor->name }}</strong>
                            <p>{{ $tutor->subject }} &middot; {{ $tutor->specialty }}</p>
                            <span class="pa-level">{{ $tutor->level }}</span>
                        </div>
                    </div>
                @empty
                    <p class="pa-empty">No tutors have been registered.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
