@once
@verbatim
<style>
    /* Same palette, spacing and corners as the Student Dashboard. */
    .pl-simple-tutor {
        box-sizing: border-box;
        display: flex;
        flex-direction: column;
        align-self: stretch;
        min-width: 0;
        min-height: 210px;
        gap: 12px;
        padding: 16px;
        margin: 0;
        background: #fff;
        color: #15352e;
        border: 1px solid #dce7e1;
        border-radius: 12px;
        font-family: Inter, system-ui, 'Segoe UI', sans-serif;
        transition: border-color .2s, box-shadow .2s;
    }
    .pl-simple-tutor:hover {
        border-color: #80ab97;
        box-shadow: 0 4px 12px #173e320b;
    }
    .pl-simple-tutor .pl-simple-head {
        display: flex;
        align-items: center;
        gap: 11px;
        min-width: 0;
    }
    .pl-simple-tutor .pl-simple-avatar {
        display: grid;
        place-items: center;
        flex: 0 0 44px;
        width: 44px;
        height: 44px;
        border-radius: 10px;
        background: #e7f2eb;
        color: #17624f;
        font-size: 20px;
        font-weight: 750;
    }
    .pl-simple-tutor .pl-simple-name { min-width: 0; }
    .pl-simple-tutor h3 {
        margin: 0;
        font-size: 16px;
        line-height: 1.35;
        font-weight: 700;
        overflow-wrap: anywhere;
    }
    .pl-simple-tutor .pl-simple-role { color: #536a62; font-size: 12px; }
    .pl-simple-tutor .pl-simple-info {
        display: grid;
        gap: 7px;
        padding-top: 10px;
        border-top: 1px solid #e3ebe5;
    }
    .pl-simple-tutor .pl-simple-detail {
        display: grid;
        grid-template-columns: 82px minmax(0, 1fr);
        gap: 8px;
        align-items: baseline;
        font-size: 12px;
        line-height: 1.5;
    }
    .pl-simple-tutor .pl-simple-label { color: #536a62; }
    .pl-simple-tutor .pl-simple-value {
        color: #15352e;
        font-weight: 600;
        overflow-wrap: anywhere;
    }
    .pl-simple-tutor .pl-simple-button {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 38px;
        margin-top: auto;
        padding: 8px 12px;
        border: 1px solid #17624f;
        border-radius: 8px;
        background: #17624f;
        color: #fff;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
    }
    .pl-simple-tutor .pl-simple-button:hover {
        background: #104b3c;
        color: #fff;
        text-decoration: none;
    }
    .pl-simple-tutor .pl-simple-button:focus-visible {
        outline: 3px solid #79aa94;
        outline-offset: 3px;
    }
    /* Keep the directory rows aligned, including long tutor names. */
    .directory-shell main .grid:has(> .pl-simple-tutor) {
        grid-auto-rows: 1fr;
        align-items: stretch;
    }
    @media (max-width: 650px) {
        .pl-simple-tutor { padding: 14px; min-height: 0; }
        .directory-shell main .grid:has(> .pl-simple-tutor) { grid-auto-rows: auto; }
    }
    @media (prefers-reduced-motion: reduce) {
        .pl-simple-tutor { transition: none; }
    }
</style>
@endverbatim
@endonce

<article class="pl-simple-tutor">
    <div class="pl-simple-head">
        <span class="pl-simple-avatar" aria-hidden="true">
            {{ mb_strtoupper(mb_substr(trim($tutor->name ?? '') ?: 'Tutor', 0, 1)) }}
        </span>
        <div class="pl-simple-name">
            <h3>{{ $tutor->name }}</h3>
            <span class="pl-simple-role">Peer Tutor</span>
        </div>
    </div>

    <div class="pl-simple-info">
        <div class="pl-simple-detail">
            <span class="pl-simple-label">Subject</span>
            <span class="pl-simple-value">{{ $tutor->subject }}</span>
        </div>
        <div class="pl-simple-detail">
            <span class="pl-simple-label">Level</span>
            <span class="pl-simple-value">{{ $tutor->level }}</span>
        </div>
        <div class="pl-simple-detail">
            <span class="pl-simple-label">Specialty</span>
            <span class="pl-simple-value">{{ $tutor->specialty }}</span>
        </div>
    </div>

    <a class="pl-simple-button"
       href="{{ route('tutor.profile', ['id' => $tutor->id]) }}"
       aria-label="View profile of {{ $tutor->name }}">
        View Profile
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
             stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
             stroke-linejoin="round" aria-hidden="true">
            <path d="M5 12h14m-6-6 6 6-6 6"/>
        </svg>
    </a>
</article>
