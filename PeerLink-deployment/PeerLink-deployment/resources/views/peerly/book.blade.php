@extends('peerly.layout')
@section('title', 'Book a Session')

@section('content')
@verbatim
<style>
    #pl-book {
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
    #pl-book h1, #pl-book h2, #pl-book p { margin: 0; }
    #pl-book .pb-back { display: inline-flex; align-items: center; gap: 7px; width: fit-content; font-size: 13px; font-weight: 600; color: var(--green); }
    #pl-book .pb-head h1 { font-size: clamp(25px, 2.4vw, 32px); line-height: 1.2; letter-spacing: -.7px; margin-bottom: 5px; }
    #pl-book .pb-head p { color: var(--muted); font-size: 13px; }
    #pl-book .pb-card { background: #fff; border: 1px solid var(--line); border-radius: 12px; padding: 18px; display: grid; gap: 16px; }
    #pl-book .pb-tutor { display: flex; align-items: center; gap: 12px; padding: 12px 14px; background: #f3f7f4; border: 1px solid #e3ebe5; border-radius: 10px; min-width: 0; }
    #pl-book .pb-avatar { display: grid; place-items: center; width: 44px; height: 44px; flex: none; border-radius: 10px; background: #e7f2eb; color: var(--green); font-size: 20px; font-weight: 750; }
    #pl-book .pb-tutor-info { flex: 1; min-width: 0; overflow-wrap: anywhere; }
    #pl-book .pb-tutor-info small { color: var(--muted); font-size: 11px; }
    #pl-book .pb-tutor-info h2 { font-size: 17px; line-height: 1.4; }
    #pl-book .pb-tutor-info p { font-size: 12px; color: var(--muted); }
    #pl-book .pb-form { display: grid; gap: 12px; margin: 0; }
    #pl-book .pb-form h2 { font-size: 18px; letter-spacing: -.3px; }
    #pl-book .pb-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
    #pl-book .pb-field { min-width: 0; }
    #pl-book label { display: block; font-size: 13px; font-weight: 650; margin-bottom: 5px; }
    #pl-book input:not([type=hidden]), #pl-book select, #pl-book textarea { display: block; width: 100%; min-width: 0; border: 1px solid #cbd8d2; border-radius: 8px; padding: 9px 11px; min-height: 40px; font: inherit; font-size: 13px; color: var(--ink); background: #fff; }
    #pl-book textarea { resize: vertical; min-height: 78px; }
    #pl-book .pb-error { display: block; color: #a52323; font-size: 12px; margin-top: 4px; }
    #pl-book [aria-invalid=true] { border-color: #c76c6c; }
    #pl-book .pb-note { display: flex; align-items: flex-start; gap: 8px; color: var(--muted); background: #f3f7f4; border-radius: 8px; padding: 10px 12px; font-size: 12px; }
    #pl-book svg { width: 17px; height: 17px; flex: none; }
    #pl-book .pb-note svg { color: var(--green); }
    #pl-book .pb-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 9px; border-top: 1px solid var(--line); padding-top: 13px; }
    #pl-book .pb-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; border: 1px solid var(--green); border-radius: 8px; background: var(--green); color: #fff; padding: 9px 15px; min-height: 40px; font: inherit; font-size: 13px; font-weight: 700; cursor: pointer; text-decoration: none; }
    #pl-book .pb-btn:hover { background: #104b3c; }
    #pl-book .pb-btn-secondary { background: #fff; color: var(--green); border-color: var(--line); }
    #pl-book .pb-btn-secondary:hover { background: #f3f7f4; }
    #pl-book :focus-visible { outline: 3px solid #79aa94; outline-offset: 2px; }
    @media (max-width: 650px) {
        #pl-book .pb-grid { grid-template-columns: 1fr; gap: 12px; }
        #pl-book .pb-card { padding: 14px; }
        #pl-book .pb-actions .pb-btn { flex: 1 1 auto; }
    }
</style>
@endverbatim

<div id="pl-book" aria-labelledby="pb-title">
    <a class="pb-back" href="{{ route('tutor.profile', ['id' => $tutor->id]) }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5m7-7-7 7 7 7"/></svg>
        Back to Tutor Profile
    </a>

    <div class="pb-head">
        <h1 id="pb-title">Book a Tutoring Session</h1>
        <p>Select your preferred schedule and learning concerns.</p>
    </div>

    <section class="pb-card" aria-label="Booking details">
        <div class="pb-tutor">
            <span class="pb-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($tutor->name, 0, 1)) }}</span>
            <div class="pb-tutor-info">
                <small>Selected peer tutor</small>
                <h2>{{ $tutor->name }}</h2>
                <p>{{ $tutor->subject }} &middot; {{ $tutor->specialty }}</p>
            </div>
        </div>

        <form class="pb-form" method="POST" action="{{ route('sessions.store') }}">
            @csrf
            <input type="hidden" name="tutor_id" value="{{ $tutor->id }}">
            <h2>Session Details</h2>

            <div class="pb-grid">
                <div class="pb-field">
                    <label for="session_date">Preferred session date</label>
                    <input id="session_date" type="date" name="session_date" min="{{ now('Asia/Manila')->toDateString() }}" value="{{ old('session_date') }}" required @error('session_date') aria-invalid="true" aria-describedby="pb-date-error" @enderror>
                    @error('session_date')<span class="pb-error" id="pb-date-error">{{ $message }}</span>@enderror
                </div>
                <div class="pb-field">
                    <label for="session_time">Preferred session time (PHT)</label>
                    <input id="session_time" type="time" name="session_time" value="{{ old('session_time') }}" required @error('session_time') aria-invalid="true" aria-describedby="pb-time-error" @enderror>
                    @error('session_time')<span class="pb-error" id="pb-time-error">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="pb-field">
                <label for="session_type">Session type</label>
                <select id="session_type" name="session_type" required @error('session_type') aria-invalid="true" aria-describedby="pb-type-error" @enderror>
                    <option value="">Select type</option>
                    @foreach(['In Person', 'Online'] as $type)
                        <option value="{{ $type }}" @selected(old('session_type') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
                @error('session_type')<span class="pb-error" id="pb-type-error">{{ $message }}</span>@enderror
            </div>

            <div class="pb-field">
                <label for="learning_concerns">Learning concerns (optional)</label>
                <textarea id="learning_concerns" name="learning_concerns" rows="3" maxlength="1000" placeholder="What would you like help with?" @error('learning_concerns') aria-invalid="true" aria-describedby="pb-concerns-error" @enderror>{{ old('learning_concerns') }}</textarea>
                @error('learning_concerns')<span class="pb-error" id="pb-concerns-error">{{ $message }}</span>@enderror
            </div>

            <div class="pb-note">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 11v6m0-10h.01"/></svg>
                <span>Your request will remain <strong>Pending</strong> until an administrator confirms it. Check My Sessions for updates.</span>
            </div>

            <div class="pb-actions">
                <button class="pb-btn" type="submit">Submit Booking Request</button>
                <a class="pb-btn pb-btn-secondary" href="{{ route('tutor.profile', ['id' => $tutor->id]) }}">Cancel</a>
            </div>
        </form>
    </section>
</div>
@endsection
