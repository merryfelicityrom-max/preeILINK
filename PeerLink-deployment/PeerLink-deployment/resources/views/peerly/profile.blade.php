@extends('peerly.layout')
@section('title', 'Tutor Profile')
@section('content')
@php
    // Use the tutor's existing information; no new database fields are required.
    $aboutTutor = $tutor->bio ?? $tutor->about ?? $tutor->description ?? null;
@endphp
@verbatim
<style>
    #pl-profile { display: grid; gap: 14px; min-width: 0; color: #15352e; }
    #pl-profile h1, #pl-profile h2, #pl-profile p { margin: 0; }
    #pl-profile .pp-back { display: inline-flex; align-items: center; gap: 7px; width: fit-content; color: #17624f; font-size: 13px; font-weight: 650; }
    #pl-profile svg { flex-shrink: 0; }
    #pl-profile .pp-panel { background: #fff; border: 1px solid #dce7e1; border-radius: 12px; padding: 20px; min-width: 0; display: grid; gap: 14px; align-content: start; }
    #pl-profile .pp-header { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
    #pl-profile .pp-avatar { display: grid; place-items: center; width: 68px; height: 68px; flex: 0 0 68px; background: #e7f2eb; color: #17624f; border-radius: 12px; font-size: 29px; font-weight: 750; }
    #pl-profile .pp-name { flex: 1 1 170px; min-width: 0; overflow-wrap: anywhere; }
    #pl-profile .pp-kicker { color: #397765; font-size: 11px; font-weight: 750; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 3px; }
    #pl-profile .pp-name h1 { font-size: clamp(24px, 3vw, 32px); line-height: 1.2; margin-bottom: 5px; }
    #pl-profile .pp-muted { font-size: 13px; color: #536a62; line-height: 1.6; }
    #pl-profile .pp-grid { display: grid; grid-template-columns: minmax(0,1.4fr) minmax(0,1fr); gap: 14px; align-items: stretch; }
    #pl-profile h2 { font-size: 18px; }
    #pl-profile .pp-detail { display: flex; gap: 11px; align-items: center; min-width: 0; padding: 11px 0; border-bottom: 1px solid #e3ebe5; }
    #pl-profile .pp-detail:last-child { border-bottom: 0; }
    #pl-profile .pp-icon { display: grid; place-items: center; width: 36px; height: 36px; flex: 0 0 36px; background: #e7f2eb; color: #17624f; border-radius: 9px; }
    #pl-profile .pp-detail-text { min-width: 0; overflow-wrap: anywhere; }
    #pl-profile .pp-detail strong { display: block; font-size: 14px; }
    #pl-profile .pp-about { white-space: pre-line; overflow-wrap: anywhere; }
    #pl-profile .pp-book { min-height: 40px; display: inline-flex; gap: 8px; align-items: center; justify-content: center; border-radius: 9px; }
    #pl-profile .pp-note { padding: 12px; border-radius: 9px; background: #f3f7f4; color: #536a62; font-size: 13px; line-height: 1.6; }
    @media (max-width: 850px) { #pl-profile .pp-grid { grid-template-columns: 1fr; } }
    @media (max-width: 650px) { #pl-profile .pp-panel { padding: 15px; } #pl-profile .pp-avatar { width: 54px; height: 54px; flex-basis: 54px; font-size: 24px; } }
</style>
@endverbatim
<div id="pl-profile">
    <a class="pp-back" href="{{ route('find.tutors') }}">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6"/></svg>
        Back to Find Tutors
    </a>
    <header class="pp-panel pp-header">
        <span class="pp-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($tutor->name, 0, 1)) }}</span>
        <div class="pp-name">
            <div class="pp-kicker">Peer Tutor</div>
            <h1>{{ $tutor->name }}</h1>
            <p class="pp-muted">{{ $tutor->subject }} &middot; {{ $tutor->level }}</p>
        </div>
    </header>
    <div class="pp-grid">
        <section class="pp-panel" aria-labelledby="pp-info-title">
            <h2 id="pp-info-title">Tutor Information</h2>
            <div>
                <div class="pp-detail">
                    <span class="pp-icon"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 6C9 3 5 3 2 4v15c4-1 7-1 10 2 3-3 6-3 10-2V4c-3-1-7-1-10 2zm0 0v15"/></svg></span>
                    <div class="pp-detail-text"><p class="pp-muted">Subject</p><strong>{{ $tutor->subject }}</strong></div>
                </div>
                <div class="pp-detail">
                    <span class="pp-icon"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m2 10 10-5 10 5-10 5-10-5zM6 12v6c4 3 8 3 12 0v-6M22 10v7"/></svg></span>
                    <div class="pp-detail-text"><p class="pp-muted">Academic level</p><strong>{{ $tutor->level }}</strong></div>
                </div>
                <div class="pp-detail">
                    <span class="pp-icon"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="5"/><path d="m8 12-2 9 6-3 6 3-2-9"/></svg></span>
                    <div class="pp-detail-text"><p class="pp-muted">Specialization</p><strong>{{ $tutor->specialty }}</strong></div>
                </div>
            </div>
            <h2>About the Tutor</h2>
            <p class="pp-muted pp-about">{{ filled($aboutTutor) ? $aboutTutor : 'No tutor description has been provided.' }}</p>
        </section>
        <section class="pp-panel" aria-labelledby="pp-book-title">
            <h2 id="pp-book-title">Book a Session</h2>
            <p class="pp-muted">Request a tutoring session with {{ $tutor->name }}.</p>
            <div class="pp-note">Choose a date and time, submit your request, then check My Sessions for confirmation.</div>
            {{-- Keep the same route and parameters as your existing Book a Session button. --}}
            <a class="btn pp-book" href="{{ route('sessions.create', [$tutor->id]) }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 11h18M12 14v4m-2-2h4"/></svg>
                Book a Session
            </a>
            <a class="btn secondary pp-book" href="{{ route('sessions.index') }}">My Sessions</a>
        </section>
    </div>
</div>
@endsection
