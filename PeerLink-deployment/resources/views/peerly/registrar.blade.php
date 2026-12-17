@extends('peerly.layout')

@section('title', 'Student Registry')

@section('content')
@php
    $totalStudents = $students->count();
    $pendingStudents = $students->whereNull('peerly_verified_at')->count();
    $verifiedStudents = $students->whereNotNull('peerly_verified_at')->count();
    $registryMetrics = [
        ['All', 'Total students', $totalStudents, 'Registered student accounts', 'blue', 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M22 21v-2a4 4 0 0 0-3-3.9M16 3.2a4 4 0 0 1 0 7.6'],
        ['Pending', 'Awaiting review', $pendingStudents, 'Pending verification', 'amber', 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0zM12 6v6l4 2'],
        ['Verified', 'Verified', $verifiedStudents, 'Enrollment verified', 'green', 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0zM7 12l3 3 7-7'],
    ];
@endphp

@verbatim
<style>
    #pl-registry, #pl-registry * { box-sizing: border-box; }
    #pl-registry {
        --pr-ink: #15352e;
        --pr-muted: #536a62;
        --pr-green: #17624f;
        --pr-line: #dce7e1;
        --pr-soft: #f3f7f4;
        display: grid;
        gap: 14px;
        width: 100%;
        min-width: 0;
        color: var(--pr-ink);
        font-family: Inter, system-ui, 'Segoe UI', sans-serif;
    }
    #pl-registry [hidden] { display: none !important; }
    #pl-registry h1, #pl-registry h2, #pl-registry h3, #pl-registry p { margin: 0; }
    #pl-registry .pr-kicker { color: #397765; font-size: 11px; font-weight: 700; letter-spacing: 1.1px; text-transform: uppercase; }
    #pl-registry .pr-head h1 { font-size: clamp(25px,2.5vw,32px); line-height: 1.2; letter-spacing: -.7px; margin: 4px 0 6px; }
    #pl-registry .pr-head p { font-size: 13px; color: var(--pr-muted); }
    #pl-registry .pr-metrics { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 12px; align-items: stretch; }
    #pl-registry .pr-stat { display: grid; grid-template-columns: minmax(0,1fr) auto; grid-template-rows: 1fr auto; align-items: start; gap: 8px 12px; min-width: 0; min-height: 108px; padding: 15px 16px; border: 1px solid var(--pr-line); border-radius: 12px; background: #fff; color: var(--pr-ink); font: inherit; text-align: left; cursor: pointer; transition: border-color .18s, box-shadow .18s; }
    #pl-registry .pr-stat:hover, #pl-registry .pr-stat[aria-pressed="true"] { border-color: #79aa94; box-shadow: 0 0 0 1px #79aa94; }
    #pl-registry .pr-stat-label { display: block; color: var(--pr-muted); font-size: 13px; font-weight: 650; line-height: 1.4; }
    #pl-registry .pr-stat strong { display: block; font-size: 30px; font-weight: 750; line-height: 1.25; margin-top: 4px; font-variant-numeric: tabular-nums; }
    #pl-registry .pr-stat-description { grid-column: 1/-1; color: var(--pr-muted); font-size: 12px; line-height: 1.4; }
    #pl-registry .pr-icon { display: inline-grid; place-items: center; width: 39px; height: 39px; border-radius: 10px; color: var(--pr-green); background: #e7f2eb; flex: none; }
    #pl-registry .pr-icon svg { width: 21px; height: 21px; }
    #pl-registry .pr-icon.blue { background: #edf0f7; color: #4a5b85; }
    #pl-registry .pr-icon.amber { background: #fff2d8; color: #80500c; }
    #pl-registry .pr-panel { display: grid; gap: 14px; min-width: 0; padding: 16px; border: 1px solid var(--pr-line); border-radius: 12px; background: #fff; }
    #pl-registry .pr-panel-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; }
    #pl-registry .pr-panel h2 { font-size: 18px; line-height: 1.3; letter-spacing: -.3px; }
    #pl-registry .pr-panel-head p { margin-top: 4px; color: var(--pr-muted); font-size: 12px; }
    #pl-registry .pr-count { color: var(--pr-muted); font-size: 12px; font-weight: 650; }
    #pl-registry .pr-notice { display: flex; gap: 9px; align-items: flex-start; padding: 11px 12px; border-radius: 8px; background: var(--pr-soft); color: var(--pr-muted); font-size: 12px; line-height: 1.55; }
    #pl-registry .pr-notice svg { width: 17px; height: 17px; color: var(--pr-green); flex: none; margin-top: 1px; }
    #pl-registry .pr-tools { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; }
    #pl-registry .pr-filters { display: flex; flex-wrap: wrap; gap: 5px; }
    #pl-registry .pr-filter { padding: 8px 11px; background: #fff; color: var(--pr-muted); border: 1px solid var(--pr-line); border-radius: 8px; font: 650 12px/1.4 system-ui,sans-serif; cursor: pointer; }
    #pl-registry .pr-filter:hover, #pl-registry .pr-filter[aria-pressed="true"] { background: #e7f2eb; color: var(--pr-green); border-color: #bed8c8; }
    #pl-registry .pr-search { display: flex; align-items: center; gap: 8px; margin-left: auto; flex: 1 1 240px; max-width: 380px; min-width: 0; }
    #pl-registry .pr-search input { min-width: 0; min-height: 38px; padding: 8px 10px; border-radius: 8px; font-size: 13px; }
    #pl-registry .pr-clear { white-space: nowrap; }
    #pl-registry .pr-table { width: 100%; min-width: 0; overflow-x: auto; border: 1px solid #e5ede8; border-radius: 9px; }
    #pl-registry .pr-table table { min-width: 690px; width: 100%; margin: 0; border-collapse: collapse; }
    #pl-registry .pr-table th, #pl-registry .pr-table td { padding: 11px 12px; text-align: left; vertical-align: middle; }
    #pl-registry .pr-table th { background: #f1f6f3; }
    #pl-registry .pr-table td { font-size: 13px; overflow-wrap: anywhere; }
    #pl-registry .pr-table tbody tr:last-child td { border-bottom: 0; }
    #pl-registry .pr-table tbody tr:hover { background: #fafcfb; }
    #pl-registry .pr-person { display: flex; align-items: center; gap: 9px; min-width: 130px; }
    #pl-registry .pr-initial { display: grid; place-items: center; width: 34px; height: 34px; flex: none; border-radius: 9px; color: var(--pr-green); background: #e7f2eb; font-weight: 750; }
    #pl-registry .pr-person strong { font-size: 13px; overflow-wrap: anywhere; }
    #pl-registry .pr-email { color: var(--pr-muted); }
    #pl-registry .pr-status { display: inline-block; border-radius: 7px; padding: 5px 9px; font-size: 12px; font-weight: 650; white-space: nowrap; }
    #pl-registry .pr-status.pending { background: #fff2d8; color: #80500c; }
    #pl-registry .pr-status.verified { background: #e7f2eb; color: #17624f; }
    #pl-registry .pr-btn { display: inline-flex; justify-content: center; align-items: center; gap: 6px; padding: 8px 12px; min-height: 34px; border: 1px solid var(--pr-green); border-radius: 8px; background: var(--pr-green); color: #fff; font: 650 12px/1.4 system-ui,sans-serif; cursor: pointer; white-space: nowrap; }
    #pl-registry .pr-btn:hover { background: #104b3c; }
    #pl-registry .pr-btn.secondary { background: #fff; color: var(--pr-green); border-color: var(--pr-line); }
    #pl-registry .pr-btn.secondary:hover { background: var(--pr-soft); }
    #pl-registry .pr-empty { padding: 22px 12px; text-align: center; border-radius: 9px; background: var(--pr-soft); color: var(--pr-muted); font-size: 13px; }
    #pl-registry .pr-footer { color: var(--pr-muted); font-size: 12px; }
    #pl-registry button:focus-visible, #pl-registry input:focus-visible { outline: 3px solid #79aa94; outline-offset: 2px; }
    #pl-registry .pr-sr { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0; }
    @media (max-width: 850px) { #pl-registry .pr-search { margin-left: 0; max-width: none; } }
    @media (max-width: 650px) { #pl-registry .pr-metrics { grid-template-columns: 1fr; } #pl-registry .pr-stat { min-height: 0; } #pl-registry .pr-panel { padding: 13px; } }
    @media (prefers-reduced-motion: reduce) { #pl-registry .pr-stat { transition: none; } }
</style>
@endverbatim

<div id="pl-registry" role="region" aria-labelledby="pr-title">
    <header class="pr-head">
        <div class="pr-kicker">Student records</div>
        <h1 id="pr-title">Student Registry</h1>
        <p>Review registered student accounts and record verification.</p>
    </header>

    <section class="pr-metrics" aria-label="Student registration summary">
        @foreach($registryMetrics as $metric)
            <button type="button" class="pr-stat" data-pr-filter="{{ $metric[0] }}" aria-pressed="{{ $metric[0] === 'All' ? 'true' : 'false' }}" aria-controls="pr-results" disabled>
                <span><span class="pr-stat-label">{{ $metric[1] }}</span><strong>{{ $metric[2] }}</strong></span>
                <span class="pr-icon {{ $metric[4] }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $metric[5] }}"/></svg>
                </span>
                <span class="pr-stat-description">{{ $metric[3] }}</span>
            </button>
        @endforeach
    </section>

    <section class="pr-panel" aria-labelledby="pr-students-title">
        <div class="pr-panel-head">
            <div><h2 id="pr-students-title">Registered Students</h2><p>Manage student records and enrollment verification.</p></div>
            <span class="pr-count">{{ $totalStudents }} {{ $totalStudents === 1 ? 'student' : 'students' }}</span>
        </div>
        <div class="pr-notice">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
            <span>Verify only after checking student enrollment through your institution's records.</span>
        </div>

        <div class="pr-tools" id="pr-tools" hidden>
            <div class="pr-filters" role="group" aria-label="Filter by verification status">
                @foreach(['All', 'Pending', 'Verified'] as $status)
                    <button type="button" class="pr-filter" data-pr-filter="{{ $status }}" aria-pressed="{{ $status === 'All' ? 'true' : 'false' }}" aria-controls="pr-results">{{ $status }}</button>
                @endforeach
            </div>
            <div class="pr-search">
                <label class="pr-sr" for="pr-query">Search by student name or email</label>
                <input type="search" id="pr-query" placeholder="Search name or email..." autocomplete="off">
                <button type="button" class="pr-btn secondary pr-clear" id="pr-clear">Clear</button>
            </div>
        </div>

        <div id="pr-results">
            @if($students->isEmpty())
                <div class="pr-empty">No students have registered.</div>
            @else
                <div class="pr-table" id="pr-table-wrap" tabindex="0" role="region" aria-label="Student records table">
                    <table>
                        <thead><tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Registration date</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
                        <tbody>
                            @foreach($students as $student)
                                <tr data-pr-row data-status="{{ $student->peerly_verified_at ? 'Verified' : 'Pending' }}">
                                    <td><div class="pr-person"><span class="pr-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($student->name, 0, 1)) }}</span><strong data-pr-name>{{ $student->name }}</strong></div></td>
                                    <td class="pr-email" data-pr-email>{{ $student->email }}</td>
                                    <td>{{ $student->created_at?->format('M j, Y') ?? '—' }}</td>
                                    <td><span class="pr-status {{ $student->peerly_verified_at ? 'verified' : 'pending' }}">{{ $student->peerly_verified_at ? 'Verified' : 'Pending' }}</span></td>
                                    <td>
                                        @if(!$student->peerly_verified_at)
                                            <form method="POST" action="{{ route('registrar.students.verify', ['id' => $student->id]) }}" onsubmit="return confirm('Have you checked this student’s enrollment?')">
                                                @csrf
                                                @method('PATCH')
                                                <button class="pr-btn" type="submit">Verify Student</button>
                                            </form>
                                        @else
                                            <span class="pr-count">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="pr-empty" id="pr-no-match" hidden>No students match your search or selected status.</div>
            @endif
        </div>
        <p class="pr-footer" id="pr-result-count" role="status" aria-live="polite">Showing {{ $totalStudents }} of {{ $totalStudents }} students</p>
    </section>
</div>

@verbatim
<script>
(function () {
    const root = document.getElementById('pl-registry');
    if (!root) return;
    const tools = root.querySelector('#pr-tools');
    const query = root.querySelector('#pr-query');
    const clear = root.querySelector('#pr-clear');
    const filters = Array.from(root.querySelectorAll('[data-pr-filter]'));
    const rows = Array.from(root.querySelectorAll('[data-pr-row]'));
    const table = root.querySelector('#pr-table-wrap');
    const empty = root.querySelector('#pr-no-match');
    const counter = root.querySelector('#pr-result-count');
    let status = 'All';

    function render() {
        const term = query.value.trim().toLowerCase();
        let count = 0;
        rows.forEach(function (row) {
            const name = row.querySelector('[data-pr-name]').textContent;
            const email = row.querySelector('[data-pr-email]').textContent;
            const matches = (status === 'All' || row.dataset.status === status) &&
                (name + ' ' + email).toLowerCase().includes(term);
            row.hidden = !matches;
            if (matches) count++;
        });
        filters.forEach(function (button) {
            button.setAttribute('aria-pressed', String(button.dataset.prFilter === status));
        });
        if (table) table.hidden = count === 0;
        if (empty) empty.hidden = count !== 0;
        counter.textContent = 'Showing ' + count + ' of ' + rows.length + ' students';
    }

    filters.forEach(function (button) {
        button.disabled = false;
        button.addEventListener('click', function () { status = button.dataset.prFilter; render(); });
    });
    query.addEventListener('input', render);
    clear.addEventListener('click', function () { status = 'All'; query.value = ''; render(); });
    tools.hidden = false;
    render();
})();
</script>
@endverbatim
@endsection
