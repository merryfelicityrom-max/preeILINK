@extends('peerly.layout')

@section('title', 'My Sessions')

@section('content')
@php
    $sessionMetrics = [
        ['Pending', 'Awaiting confirmation', 'amber', 'M12 6v6l4 2M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0z'],
        ['Confirmed', 'Approved tutoring requests', 'blue', 'M3 6h18v15H3zM7 3v6M17 3v6M3 11h18M8 16l2 2 5-5'],
        ['Completed', 'Finished tutoring sessions', 'green', 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0zM7 12l3 3 7-7'],
    ];
@endphp

@verbatim
<style>
    #pl-sessions, #pl-sessions * { box-sizing: border-box; }
    #pl-sessions {
        --ink: #15352e;
        --muted: #536a62;
        --green: #17624f;
        --line: #dce7e1;
        display: grid;
        gap: 14px;
        width: 100%;
        min-width: 0;
        color: var(--ink);
        font-family: Inter, system-ui, 'Segoe UI', sans-serif;
    }
    #pl-sessions h1, #pl-sessions h2, #pl-sessions h3, #pl-sessions p { margin: 0; }
    #pl-sessions .ps-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
    }
    #pl-sessions .ps-kicker {
        color: #397765;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 1.1px;
        text-transform: uppercase;
        margin-bottom: 4px;
    }
    #pl-sessions .ps-head h1 {
        font-size: clamp(24px, 2.3vw, 30px);
        line-height: 1.2;
        letter-spacing: -.7px;
        margin-bottom: 5px;
    }
    #pl-sessions .ps-head p { color: var(--muted); font-size: 13px; }
    #pl-sessions .ps-book {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 38px;
        padding: 9px 15px;
        border: 1px solid var(--green);
        border-radius: 8px;
        background: var(--green);
        color: white;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
    }
    #pl-sessions .ps-book:hover { background: #104b3c; color: white; }
    #pl-sessions .ps-book svg { width: 17px; height: 17px; flex-shrink: 0; }
    #pl-sessions .ps-metrics {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        align-items: stretch;
    }
    #pl-sessions .ps-stat {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        align-content: start;
        gap: 8px 10px;
        min-width: 0;
        min-height: 110px;
        padding: 16px;
        background: white;
        border: 1px solid var(--line);
        border-radius: 12px;
    }
    #pl-sessions .ps-stat h3 { font-size: 13px; font-weight: 650; color: var(--muted); }
    #pl-sessions .ps-stat strong {
        display: block;
        margin-top: 5px;
        font-size: 30px;
        line-height: 1.15;
        font-variant-numeric: tabular-nums;
    }
    #pl-sessions .ps-stat p { grid-column: 1 / -1; color: var(--muted); font-size: 12px; line-height: 1.4; }
    #pl-sessions .ps-icon {
        display: grid;
        place-items: center;
        width: 38px;
        height: 38px;
        border-radius: 9px;
        background: #e7f2eb;
        color: var(--green);
    }
    #pl-sessions .ps-icon svg { width: 21px; height: 21px; }
    #pl-sessions .ps-icon.amber { background: #fff2d8; color: #80500c; }
    #pl-sessions .ps-icon.blue { background: #edf0f7; color: #4a5b85; }
    #pl-sessions .ps-panel {
        min-width: 0;
        background: #fff;
        padding: 16px;
        border: 1px solid var(--line);
        border-radius: 12px;
    }
    #pl-sessions .ps-panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding-bottom: 13px;
        border-bottom: 1px solid #e5ede8;
        margin-bottom: 10px;
    }
    #pl-sessions .ps-panel-head h2 { font-size: 18px; line-height: 1.3; margin-bottom: 4px; }
    #pl-sessions .ps-panel-head p { color: var(--muted); font-size: 12px; }
    #pl-sessions .ps-total { color: var(--muted); font-size: 12px; font-weight: 650; }
    #pl-sessions .ps-table { min-width: 0; max-width: 100%; overflow-x: auto; }
    #pl-sessions .ps-table table { width: 100%; }
    #pl-sessions .ps-table th { background: #f3f7f4; font-size: 11px; }
    #pl-sessions .ps-table td, #pl-sessions .ps-table th { padding: 12px 10px; }
    #pl-sessions .ps-table tbody tr:hover { background: #f8faf8; }
    #pl-sessions .ps-table .tag { white-space: nowrap; }
    #pl-sessions .ps-table .tag.pending { background: #fff2d8; color: #80500c; }
    #pl-sessions .ps-table .tag.confirmed { background: #edf0f7; color: #4a5b85; }
    #pl-sessions .ps-table .tag.completed { background: #e7f2eb; color: #17624f; }
    #pl-sessions .ps-table .tag.cancelled { background: #edf0ee; color: #53635d; }
    #pl-sessions a:focus-visible { outline: 3px solid #79aa94; outline-offset: 3px; }
    @media (max-width: 900px) {
        #pl-sessions .ps-stat { padding: 13px; }
    }
    @media (max-width: 650px) {
        #pl-sessions .ps-metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        #pl-sessions .ps-panel { padding: 13px; }
        #pl-sessions .ps-book { width: 100%; }
    }
    @media (max-width: 440px) {
        #pl-sessions .ps-metrics { grid-template-columns: 1fr; }
    }
</style>
@endverbatim

<div id="pl-sessions" role="region" aria-labelledby="ps-title">
    <div class="ps-head">
        <div>
            <div class="ps-kicker">Student Workspace</div>
            <h1 id="ps-title">My Sessions</h1>
            <p>Track and manage your tutoring requests and session schedules.</p>
        </div>
        <a class="ps-book" href="{{ route('find.tutors') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Book a New Session
        </a>
    </div>

    <div class="ps-metrics" role="group" aria-label="Session summary">
        @foreach($sessionMetrics as $metric)
            <div class="ps-stat">
                <div>
                    <h3>{{ $metric[0] }}</h3>
                    <strong>{{ $rows->where('status', $metric[0])->count() }}</strong>
                </div>
                <span class="ps-icon {{ $metric[2] }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $metric[3] }}"/></svg>
                </span>
                <p>{{ $metric[1] }}</p>
            </div>
        @endforeach
    </div>

    <section class="ps-panel" aria-labelledby="ps-table-title">
        <div class="ps-panel-head">
            <div>
                <h2 id="ps-table-title">All Tutoring Sessions</h2>
                <p>Review your bookings and their current status.</p>
            </div>
            <span class="ps-total">{{ $rows->count() }} {{ $rows->count() === 1 ? 'booking' : 'bookings' }}</span>
        </div>
        <div class="ps-table">
            @include('peerly.booking-table', ['mode' => 'student'])
        </div>
    </section>
</div>
@endsection
