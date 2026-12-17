@extends('peerly.layout')
@section('title', 'Find Tutors')
@section('content')
@verbatim
<style>
    #pl-directory { display: grid; gap: 14px; color: #15352e; min-width: 0; }
    #pl-directory h1, #pl-directory h2, #pl-directory p { margin: 0; }
    #pl-directory .pd-head { display: grid; gap: 5px; }
    #pl-directory .pd-head p, #pl-directory .pd-muted { color: #536a62; font-size: 14px; }
    #pl-directory .pd-panel { background: #fff; border: 1px solid #dce7e1; border-radius: 12px; padding: 16px; display: grid; gap: 12px; }
    #pl-directory .pd-panel h2, #pl-directory .pd-results h2 { font-size: 18px; line-height: 1.3; }
    #pl-directory .pd-filters { display: grid; grid-template-columns: minmax(0,1.3fr) repeat(2,minmax(0,1fr)) auto; gap: 10px; align-items: end; }
    #pl-directory .pd-field { min-width: 0; }
    #pl-directory .pd-field label { font-size: 12px; margin-bottom: 5px; }
    #pl-directory .pd-field input, #pl-directory .pd-field select { min-height: 40px; padding: 8px 10px; font-size: 13px; }
    #pl-directory .pd-buttons { display: flex; gap: 7px; }
    #pl-directory .pd-buttons .btn { min-height: 40px; padding: 8px 13px; white-space: nowrap; }
    #pl-directory .pd-results { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
    #pl-directory .pd-grid { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 14px; align-items: stretch; }
    #pl-directory .pd-grid > article, #pl-directory .pd-grid > .card { margin: 0; min-width: 0; }
    #pl-directory .pd-empty { grid-column: 1 / -1; text-align: center; padding: 28px 16px; background: #fff; border: 1px solid #dce7e1; border-radius: 12px; }
    @media (max-width: 1100px) {
        #pl-directory .pd-filters { grid-template-columns: repeat(3,minmax(0,1fr)); }
        #pl-directory .pd-buttons { grid-column: 1 / -1; }
        #pl-directory .pd-grid { grid-template-columns: repeat(2,minmax(0,1fr)); }
    }
    @media (max-width: 650px) {
        #pl-directory .pd-filters, #pl-directory .pd-grid { grid-template-columns: 1fr; }
        #pl-directory .pd-panel { padding: 14px; }
    }
</style>
@endverbatim
<div id="pl-directory">
    <header class="pd-head">
        <h1>Find a Peer Tutor</h1>
        <p>Browse tutors by subject, academic level, or area of expertise.</p>
    </header>
    <section class="pd-panel" aria-labelledby="pd-filter-title">
        <h2 id="pd-filter-title">Search and Filter Tutors</h2>
        <form method="GET" action="{{ route('find.tutors') }}" class="pd-filters">
            <div class="pd-field">
                <label for="q">Tutor name or subject</label>
                <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Search tutors">
            </div>
            <div class="pd-field">
                <label for="subject">Subject area</label>
                <select id="subject" name="subject">
                    <option value="">All subjects</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject }}" @selected(request('subject') === $subject)>{{ $subject }}</option>
                    @endforeach
                </select>
            </div>
            <div class="pd-field">
                <label for="level">Academic level</label>
                <select id="level" name="level">
                    <option value="">All levels</option>
                    @foreach($levels as $level)
                        <option value="{{ $level }}" @selected(request('level') === $level)>{{ $level }}</option>
                    @endforeach
                </select>
            </div>
            <div class="pd-buttons">
                <button type="submit" class="btn">Search</button>
                <a class="btn secondary" href="{{ route('find.tutors') }}">Clear</a>
            </div>
        </form>
    </section>
    <div class="pd-results">
        <h2>Available Peer Tutors</h2>
        <span class="tag">{{ $tutors->count() }} {{ $tutors->count() === 1 ? 'tutor' : 'tutors' }}</span>
    </div>
    <div class="pd-grid">
        @forelse($tutors as $tutor)
            @include('peerly.tutor-card', ['tutor' => $tutor])
        @empty
            <div class="pd-empty">
                <p><strong>No tutors match your search.</strong></p>
                <p class="pd-muted" style="margin:8px 0 12px">Try another subject or academic level.</p>
                <a class="btn secondary" href="{{ route('find.tutors') }}">Clear filters</a>
            </div>
        @endforelse
    </div>
</div>
@endsection
