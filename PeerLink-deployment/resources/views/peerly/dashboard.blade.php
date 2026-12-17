@extends('peerly.layout')

@section('title', 'Student Dashboard')

@section('content')
@php
    $currentTime = now('Asia/Manila');
    $subjectCount = \Illuminate\Support\Facades\DB::table('peerly_tutors')
        ->distinct()->count('subject');

    $upcoming = $rows->filter(function ($booking) use ($currentTime) {
        return $booking->status === 'Confirmed' &&
            \Carbon\Carbon::parse($booking->session_date.' '.$booking->session_time, 'Asia/Manila')->gte($currentTime);
    })->sortBy(function ($booking) {
        return \Carbon\Carbon::parse($booking->session_date.' '.$booking->session_time, 'Asia/Manila')->timestamp;
    });
    // Browser alarm uses confirmed future sessions only (Philippine time).
    $alarmSessions = $upcoming->map(function ($booking) {
        $starts = \Carbon\Carbon::parse($booking->session_date.' '.$booking->session_time, 'Asia/Manila');
        return [
            'id' => (string) ($booking->id ?? ''),
            'startsAt' => $starts->timestamp * 1000,
            'subject' => (string) ($booking->specialty ?? 'Tutoring session'),
            'tutor' => (string) ($booking->tutor_name ?? 'Tutor'),
            'time' => $starts->format('M j, g:i A').' PHT',
            'day' => $starts->toDateString(),
            'spokenTime' => $starts->format('g:i A'),
        ];
    })->values();

    $nextSession = $upcoming->first();
    $completedCount = $rows->where('status', 'Completed')->count();
    $pendingCount = $rows->where('status', 'Pending')->count();
    $latestBookings = $rows->sortByDesc(function ($booking) {
        return $booking->session_date.' '.$booking->session_time;
    })->take(3);
    $statusStyles = [
        'Confirmed' => 'confirmed',
        'Completed' => 'completed',
        'Pending' => 'pending',
        'Cancelled' => 'cancelled',
    ];
    $studentName = \Illuminate\Support\Str::before(trim(auth()->user()->name ?? '') ?: 'Student', ' ');

    // Today's confirmed tutoring sessions in Philippine time.
    $todaySessions = $rows->where('status', 'Confirmed')
        ->map(function ($booking) {
            return [
                'booking' => $booking,
                'starts' => \Carbon\Carbon::parse(
                    $booking->session_date.' '.$booking->session_time,
                    'Asia/Manila'
                ),
            ];
        })
        ->filter(fn ($session) => $session['starts']->isSameDay($currentTime))
        ->sortBy(fn ($session) => $session['starts']->timestamp)
        ->values();

    $voiceReminder = '';
    if ($todaySessions->isNotEmpty()) {
        $count = $todaySessions->count();
        $voiceReminder = 'Hello '.$studentName.'. This is your PeerLink reminder. '
            .'You have '.$count.' confirmed tutoring '.($count === 1 ? 'session' : 'sessions').' scheduled today. ';

        foreach ($todaySessions as $session) {
            $booking = $session['booking'];
            $starts = $session['starts'];
            $voiceReminder .= $starts->lt($currentTime)
                ? 'Earlier today, you had a session scheduled for '
                : 'You have a session scheduled for ';
            $voiceReminder .= $booking->specialty.' with '.$booking->tutor_name
                .' at '.$starts->format('g:i A').'. ';
            $voiceReminder .= 'Session type: '.$booking->session_type.'. ';
        }

        $voiceReminder .= 'Please check My Sessions for details.';
    }

    $metrics = [
        ['Subjects available', $subjectCount, 'Explore the tutor directory', 'green', 'M12 6C9 3 5 3 2 4v15c4-1 7-1 10 2 3-3 6-3 10-2V4c-3-1-7-1-10 2zm0 0v15', route('find.tutors')],
        ['Upcoming sessions', $upcoming->count(), 'Confirmed future sessions', 'blue', 'M3 6h18v15H3zM7 3v6M17 3v6M3 11h18M12 14v3l2 1', route('sessions.index')],
        ['Pending requests', $pendingCount, 'Awaiting confirmation', 'amber', 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0zM12 6v6l4 2', route('sessions.index')],
        ['Completed sessions', $completedCount, 'Finished tutoring sessions', 'gold', 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0zM7 12l3 3 7-7', route('sessions.index')],
    ];
@endphp

@verbatim
<style>
#pl-student, #pl-student * { box-sizing: border-box; }
#pl-student {
    --ink: #15352e; --muted: #536a62; --green: #17624f;
    --line: #dce7e1; --soft: #f3f7f4;
    display: grid; gap: 13px; width: 100%; min-width: 0;
    color: var(--ink); font-family: Inter, system-ui, 'Segoe UI', sans-serif;
}
#pl-student h1, #pl-student h2, #pl-student h3, #pl-student p { margin: 0; }
#pl-student a { text-decoration: none; }
#pl-student svg { flex-shrink: 0; }
#pl-student .pl-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
#pl-student .pl-kicker { color: #397765; font-size: 10px; font-weight: 700; letter-spacing: 1.1px; text-transform: uppercase; }
#pl-student .pl-head h1 { font-size: clamp(24px, 2.3vw, 30px); line-height: 1.18; letter-spacing: -.7px; margin: 2px 0 4px; }
#pl-student .pl-head p { font-size: 13px; line-height: 1.45; color: var(--muted); }
#pl-student .pl-date { display: inline-flex; align-items: center; gap: 8px; color: var(--muted); background: #fff; border: 1px solid var(--line); padding: 8px 12px; border-radius: 8px; font-size: 12px; }
#pl-student .pl-date svg { color: var(--green); }

/* Smaller welcome section, with a restrained illustration. */
#pl-student .pl-hero { position: relative; overflow: hidden; display: grid; grid-template-columns: minmax(0,1fr) 120px; align-items: center; gap: 14px; min-height: 132px; padding: 17px 21px; border-radius: 13px; color: #fff; background: linear-gradient(110deg,#153f34,#226a53); }
#pl-student .pl-hero .pl-kicker { color: #c7e7c9; }
#pl-student .pl-hero h2 { font-size: clamp(22px,2.2vw,29px); line-height: 1.2; letter-spacing: -.5px; color: #fff; margin: 4px 0; overflow-wrap: anywhere; }
#pl-student .pl-hero p { font-size: 13px; line-height: 1.5; color: #e0eee5; }
#pl-student .pl-hero-art { display: block; width: 100%; max-width: 120px; height: auto; margin: auto; }
#pl-student .pl-buttons { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
#pl-student .pl-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; min-height: 34px; padding: 7px 12px; border: 1px solid transparent; border-radius: 7px; font-size: 12px; line-height: 1.4; font-weight: 700; }
#pl-student .pl-btn-light { background: #fff; color: #17624f; }
#pl-student .pl-btn-light:hover { background: #e4f2e8; }
#pl-student .pl-btn-outline { color: #fff; border-color: #c2e0ce80; background: transparent; }
#pl-student .pl-btn-outline:hover { background: #ffffff18; }

/* Live statistics, aligned and compact. */
#pl-student .pl-metrics { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 12px; }
#pl-student .pl-stat { display: grid; grid-template-columns: minmax(0,1fr) auto; gap: 5px 9px; align-items: start; min-width: 0; padding: 13px 15px; background: #fff; color: var(--ink); border: 1px solid var(--line); border-radius: 11px; transition: border-color .2s, box-shadow .2s; }
#pl-student .pl-stat:hover { border-color: #80ab97; box-shadow: 0 4px 12px #173e320b; }
#pl-student .pl-stat h3 { color: var(--muted); font-size: 13px; line-height: 1.4; font-weight: 650; overflow-wrap: anywhere; }
#pl-student .pl-stat strong { display: block; font-size: 28px; line-height: 1.1; margin-top: 5px; font-variant-numeric: tabular-nums; }
#pl-student .pl-stat p { grid-column: 1 / -1; color: var(--muted); font-size: 11px; line-height: 1.4; }
#pl-student .pl-icon { display: inline-grid; place-items: center; flex: 0 0 auto; width: 36px; height: 36px; border-radius: 9px; background: #e7f2eb; color: #17624f; }
#pl-student .pl-icon svg { width: 20px; height: 20px; }
#pl-student .pl-icon.blue { color: #4a5b85; background: #edf0f7; }
#pl-student .pl-icon.gold { color: #84642f; background: #f6f0e4; }

/* Session and shortcuts stay side by side on desktop. */
#pl-student .pl-lower { display: grid; grid-template-columns: minmax(0,1.2fr) minmax(0,.8fr); gap: 12px; align-items: stretch; }
#pl-student .pl-panel { display: flex; flex-direction: column; gap: 10px; min-width: 0; padding: 14px 16px; background: #fff; border: 1px solid var(--line); border-radius: 11px; }
#pl-student .pl-panel-head { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 6px; }
#pl-student .pl-panel h2 { font-size: 16px; line-height: 1.3; letter-spacing: -.2px; }
#pl-student .pl-link { color: var(--green); font-weight: 700; font-size: 12px; }
#pl-student .pl-link:hover { text-decoration: underline; }
#pl-student .pl-session { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; flex: 1; border: 1px solid #e3ebe5; border-radius: 9px; background: var(--soft); padding: 11px; color: var(--ink); }
#pl-student a.pl-session:hover { border-color: #80ab97; }
#pl-student .pl-session-info { flex: 1 1 130px; min-width: 0; overflow-wrap: anywhere; }
#pl-student .pl-session-info strong { display: block; font-size: 13px; margin-bottom: 3px; }
#pl-student .pl-session-info p { color: var(--muted); font-size: 12px; line-height: 1.5; }
#pl-student .pl-status { background: #dff1e6; color: #24634b; padding: 5px 9px; border-radius: 16px; font-size: 11px; font-weight: 700; }
#pl-student .pl-actions { display: grid; gap: 7px; }
#pl-student .pl-action { display: flex; align-items: center; gap: 9px; padding: 8px 10px; color: var(--ink); border: 1px solid #e3ebe5; border-radius: 8px; }
#pl-student .pl-action:hover { background: var(--soft); border-color: #80ab97; }
#pl-student .pl-action .pl-icon { width: 30px; height: 30px; }
#pl-student .pl-action .pl-icon svg { width: 17px; height: 17px; }
#pl-student .pl-action-text { flex: 1; min-width: 0; }
#pl-student .pl-action strong { display: block; font-size: 13px; }
#pl-student .pl-action small { color: var(--muted); font-size: 11px; line-height: 1.4; display: block; }
#pl-student .pl-action > svg { color: var(--green); }
#pl-student .pl-guide { background: #fff; border: 1px solid var(--line); border-radius: 9px; padding: 10px 14px; }
#pl-student .pl-guide summary { cursor: pointer; color: var(--green); font-size: 13px; font-weight: 700; }
#pl-student .pl-guide ol { margin: 10px 0 3px; padding-left: 22px; color: var(--muted); font-size: 13px; line-height: 1.8; }
#pl-student a:focus-visible, #pl-student summary:focus-visible { outline: 3px solid #79aa94; outline-offset: 3px; }

@media (max-width: 1050px) {

    #pl-student .pl-stat { padding: 12px; }
}
@media (max-width: 850px) {
    #pl-student .pl-lower { grid-template-columns: 1fr; }
}
@media (max-width: 650px) {

    #pl-student .pl-hero { grid-template-columns: 1fr; padding: 16px; }
    #pl-student .pl-hero-art { display: none; }
    #pl-student .pl-metrics { grid-template-columns: repeat(2,minmax(0,1fr)); }
}
@media (max-width: 440px) { #pl-student .pl-metrics { grid-template-columns: 1fr; } }
@media (prefers-reduced-motion: reduce) { #pl-student .pl-stat { transition: none; } }

/* Refined dashboard: simple typography, compact live cards, readable booking list. */

#pl-student { gap: 14px; }
#pl-student .pl-head h1 { font-size: clamp(25px,2.3vw,32px); margin: 0 0 4px; }
#pl-student .pl-head p { font-size: 14px; }
#pl-student .pl-date { border: 0; background: transparent; padding: 5px 0; }
#pl-student .pl-hero { min-height: 140px; grid-template-columns: minmax(0,1fr) 150px; padding: 19px 23px; background: linear-gradient(115deg,#143f35,#21644f); border-radius: 14px; }
#pl-student .pl-hero h2 { font-size: clamp(23px,2.2vw,31px); }
#pl-student .pl-hero-art { max-width: 132px; }
#pl-student .pl-buttons { margin-top: 12px; }
#pl-student .pl-btn { min-height: 38px; font-size: 13px; }
#pl-student .pl-metrics { grid-template-columns: repeat(4,minmax(0,1fr)); gap: 12px; }
#pl-student .pl-stat { min-height: 105px; padding: 13px 14px; align-content: start; }
#pl-student .pl-stat h3 { font-size: 13px; }
#pl-student .pl-stat strong { font-size: 30px; }
#pl-student .pl-stat p { font-size: 12px; }
#pl-student .pl-icon.amber { color: #80500c; background: #fff2d8; }
#pl-student .pl-panel { padding: 16px; gap: 11px; }
#pl-student .pl-panel h2 { font-size: 17px; }
#pl-student .pl-panel-head .pl-link { font-size: 12px; }
#pl-student .pl-subtext { color: var(--muted); font-size: 12px; margin-top: 3px; }
#pl-student .pl-record-list { display: grid; }
#pl-student .pl-record { display: grid; grid-template-columns: 36px minmax(0,1fr) minmax(95px,auto) auto; align-items: center; gap: 12px; min-width: 0; color: var(--ink); padding: 10px 3px; border-top: 1px solid #e3ebe5; }
#pl-student .pl-record:hover { background: var(--soft); }
#pl-student .pl-record-info { min-width: 0; overflow-wrap: anywhere; }
#pl-student .pl-record-info strong, #pl-student .pl-record-info small { display: block; }
#pl-student .pl-record-info strong { font-size: 13px; }
#pl-student .pl-record-info small, #pl-student .pl-record-date { font-size: 12px; color: var(--muted); }
#pl-student .pl-status { justify-self: start; white-space: nowrap; }
#pl-student .pl-status.pending { background: #fff2d8; color: #80500c; }
#pl-student .pl-status.completed { background: #e0f0e5; color: #215e3b; }
#pl-student .pl-status.cancelled, #pl-student .pl-status.other { background: #edf0ee; color: #53635d; }
#pl-student .pl-record-empty { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; padding: 12px 0 3px; border-top: 1px solid #e3ebe5; color: var(--muted); font-size: 13px; }

@media (max-width: 1100px) {
    #pl-student .pl-metrics { grid-template-columns: repeat(2,minmax(0,1fr)); }
}

@media (max-width: 650px) {

    #pl-student .pl-hero { grid-template-columns: 1fr; min-height: 0; padding: 18px; }
    #pl-student .pl-record { grid-template-columns: 36px minmax(0,1fr) auto; gap: 7px 10px; }
    #pl-student .pl-record-date { grid-column: 2 / -1; grid-row: 2; }
    #pl-student .pl-record .pl-status { grid-column: 3; grid-row: 1; }
}
@media (max-width: 400px) {
    #pl-student .pl-metrics { grid-template-columns: 1fr; }
    #pl-student .pl-record .pl-status { grid-column: 2 / -1; grid-row: 3; }
}

/* Unified dashboard card system. */
#pl-student { --card-radius: 12px; --card-padding: 16px; --card-gap: 14px; gap: var(--card-gap); }
#pl-student .pl-hero, #pl-student .pl-stat, #pl-student .pl-panel, #pl-student .pl-guide { border-radius: var(--card-radius); }
#pl-student .pl-stat, #pl-student .pl-panel { padding: var(--card-padding); }
#pl-student .pl-metrics, #pl-student .pl-lower { gap: var(--card-gap); align-items: stretch; }
#pl-student .pl-stat { grid-template-rows: 1fr auto; min-height: 116px; }
#pl-student .pl-stat h3 { font-size: 13px; min-height: 2.8em; }
#pl-student .pl-stat strong { font-size: 30px; line-height: 1.1; margin-top: 3px; }
#pl-student .pl-icon, #pl-student .pl-icon.blue, #pl-student .pl-icon.amber, #pl-student .pl-icon.gold { background: #e7f2eb; color: #17624f; }
#pl-student .pl-lower { grid-template-columns: repeat(2,minmax(0,1fr)); }
#pl-student .pl-panel h2 { font-size: 18px; }
#pl-student .pl-actions { flex: 1; grid-auto-rows: 1fr; }
#pl-student .pl-action { min-height: 48px; }
#pl-student .pl-btn { min-height: 38px; }
@media (max-width: 850px) { #pl-student .pl-lower { grid-template-columns: 1fr; } }
@media (max-width: 650px) { #pl-student { --card-padding: 13px; --card-gap: 12px; } }


/* Uniform PeerLink notification system */
#pl-student .pl-head { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; }
#pl-student .pn-heading-text { flex:1 1 260px; min-width:0; }
#pl-student .pn-tools { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
#pl-student .pn-button { display:inline-flex; align-items:center; justify-content:center; gap:7px; min-height:40px; padding:8px 11px; border:1px solid transparent; border-radius:9px; background:#e7f2eb; color:#17624f; font:600 13px/1.3 Inter,system-ui,'Segoe UI',sans-serif; cursor:pointer; white-space:nowrap; }
#pl-student .pn-button:hover { background:#d7ebdf; }
#pl-student .pn-button[aria-expanded="true"], #pl-student .pn-button[aria-pressed="true"] { background:#dfeee4; border-color:#c5dfcf; }
#pl-student .pn-button svg { flex:none; width:18px; height:18px; }
#pl-student .pn-bell-button { min-width:62px; }
#pl-student .pn-voice-button { min-width:100px; }
#pl-student .pn-count { display:inline-grid; place-items:center; min-width:22px; height:22px; padding:0 5px; border-radius:999px; background:#cce7d6; color:#17624f; font-size:12px; font-weight:750; }
#pl-student .pn-count.is-empty { color:#61736c; background:#dce7e1; }
#pl-student .pn-date { display:inline-flex; align-items:center; gap:6px; color:#536a62; font:400 12px/1.4 Inter,system-ui,'Segoe UI',sans-serif; white-space:nowrap; }
#pl-student .pn-date svg { color:#17624f; flex:none; }
#pl-student .pn-reminder { display:grid; gap:12px; min-width:0; width:100%; padding:16px; border:1px solid #e0eee5; border-radius:12px; background:#eaf5ef; color:#15352e; font-family:Inter,system-ui,'Segoe UI',sans-serif; }
#pl-student .pn-reminder-head { display:flex; align-items:flex-start; gap:11px; }
#pl-student .pn-reminder-icon { display:grid; place-items:center; color:#17624f; width:28px; height:30px; flex:0 0 28px; }
#pl-student .pn-reminder-icon svg { width:24px; height:24px; }
#pl-student .pn-reminder-copy { display:grid; gap:4px; min-width:0; }
#pl-student .pn-reminder h2 { margin:0; font-size:18px; font-weight:700; line-height:1.35; color:#17624f; letter-spacing:-.01em; }
#pl-student .pn-reminder p { margin:0; color:#536a62; font-size:13px; line-height:1.5; }
#pl-student .pn-list { display:grid; gap:8px; }
#pl-student .pn-session { display:grid; gap:3px; padding:13px 15px; border:1px solid #e5eee8; border-radius:9px; background:#fff; min-width:0; overflow-wrap:anywhere; }
#pl-student .pn-session strong { color:#15352e; font-size:15px; font-weight:700; line-height:1.4; }
#pl-student .pn-session p { font-size:13px; }
#pl-student .pn-session .pn-past { color:#815719; font-size:12px; margin-top:3px; }
#pl-student .pn-actions { display:grid; gap:10px; justify-items:stretch; }
#pl-student .pn-listen { display:flex; width:100%; min-height:44px; align-items:center; justify-content:center; gap:8px; padding:10px 14px; border:1px solid #17624f; border-radius:8px; background:#17624f; color:#fff; font:700 14px/1.4 Inter,system-ui,'Segoe UI',sans-serif; cursor:pointer; text-align:center; }
#pl-student .pn-listen svg { width:18px; height:18px; flex:none; }
#pl-student .pn-listen:hover { background:#104b3c; border-color:#104b3c; }
#pl-student .pn-link { justify-self:center; color:#17624f; font-size:12px; font-weight:700; text-decoration:none; }
#pl-student .pn-link:hover { text-decoration:underline; }
#pl-student .pn-reminder .pn-status { font-size:12px; color:#536a62; }
#pl-student .pn-status:empty { display:none; }
#pl-student .pn-reminder.is-empty { background:#f5f8f6; border-color:#dce7e1; }
#pl-student .pn-button:focus-visible, #pl-student .pn-listen:focus-visible, #pl-student .pn-link:focus-visible { outline:3px solid #79aa94; outline-offset:3px; }
#pl-student [hidden] { display:none !important; }
@media(max-width:650px) {
    #pl-student .pn-tools { width:100%; }
    #pl-student .pn-reminder { padding:12px; gap:10px; }
    #pl-student .pn-reminder h2 { font-size:16px; }
    #pl-student .pn-session { padding:11px 12px; }
}

</style>
@endverbatim


<style>
#pl-student #pl-alarm-notice {
    width: min(460px, calc(100vw - 32px)); max-width: 100%; max-height: calc(100vh - 32px);
    padding: 0; overflow: auto; border: 1px solid #d7e4de; border-radius: 20px;
    box-shadow: 0 22px 80px #102d2a3d; color: #15352e; background: #fff;
}
#pl-student #pl-alarm-notice::backdrop { background: #102d2a80; }
#pl-student #pl-alarm-notice:not([open]) { display: none; }
#pl-student .pa-popup-head { padding: 22px; background: #edf6f0; display: flex; gap: 14px; align-items: center; }
#pl-student .pa-popup-icon { width: 48px; height: 48px; border-radius: 14px; display: grid; place-items: center; background: #d5ebdd; color: #17624f; flex: none; }
#pl-student .pa-popup-head h2 { font-size: 21px; line-height:1.25; margin: 0 0 5px; }
#pl-student .pa-popup-head p, #pl-student .pa-popup-body p { font-size: 13px; line-height: 1.5; color: #536a62; }
#pl-student .pa-popup-body { padding: 20px 22px; display: grid; gap: 12px; }
#pl-student .pa-popup-list { display: grid; gap: 8px; margin:0; padding:0; list-style:none; }
#pl-student .pa-popup-list li { padding: 12px; border:1px solid #dce7e1; border-radius:10px; background:#f6f9f7; overflow-wrap:anywhere; }
#pl-student .pa-popup-list li strong { display:block; font-size:15px; color:#15352e; }
#pl-student .pa-popup-list li span { display:block; font-size:13px; color:#536a62; }
#pl-student .pa-popup-actions { display:flex; flex-wrap:wrap; align-items:center; gap:8px; }
#pl-student .pa-popup-actions .pa-primary { background:#17624f; color:white; }
#pl-student .pa-popup-actions a { text-decoration:none; }
#pl-student #pl-alarm-setting[aria-pressed="true"] { background:#dff1e6; color:#17624f; }
#pl-student #pl-alarm-feedback { font-size:12px; color:#536a62; margin-top:8px; }
#pl-student #pl-alarm-popup-status { font-size:12px; color:#536a62; }
</style>

<div id="pl-student" role="region" aria-labelledby="pl-dashboard-title" data-student-id="{{ auth()->id() }}">
    <header class="pl-head">
        <div class="pn-heading-text">
            <h1 id="pl-dashboard-title">Student Dashboard</h1>
            <p>Manage your tutoring sessions and learning progress.</p>
        </div>
        <div class="pn-tools">
            <button type="button" class="pn-button pn-bell-button" id="pl-notification-button"
                    aria-label="Notifications: {{ $todaySessions->count() }} confirmed sessions today"
                    aria-expanded="{{ $todaySessions->isNotEmpty() ? 'true' : 'false' }}"
                    aria-controls="pl-daily-reminder" title="Today's notifications" hidden>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                <span class="pn-count {{ $todaySessions->isEmpty() ? 'is-empty' : '' }}">{{ $todaySessions->count() }}</span>
            </button>
            <button type="button" class="pn-button" id="pl-alarm-setting" aria-pressed="false"
                    title="Enable automatic alarm sound and spoken announcements" hidden>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l3 2M5 3 2 6m17-3 3 3M7 20l-2 2m12-2 2 2"/></svg>
                <span id="pl-alarm-label">Enable sound</span>
            </button>
            <div class="pn-date">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18v15H3zM7 3v6M17 3v6M3 11h18"/></svg>
                {{ $currentTime->format('M j, Y') }}
            </div>
        </div>
    </header>

    <div id="pl-alarm-data" data-sessions="{{ json_encode($alarmSessions) }}" data-student-name="{{ $studentName }}" hidden></div>
    <dialog id="pl-alarm-notice" aria-labelledby="pl-alarm-notice-title" aria-describedby="pl-alarm-message">
        <div class="pa-popup-head">
            <span class="pa-popup-icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
            </span>
            <div>
                <h2 id="pl-alarm-notice-title">Tutoring session reminder</h2>
                <p id="pl-alarm-message"></p>
            </div>
        </div>
        <div class="pa-popup-body">
            <ul class="pa-popup-list" id="pl-alarm-popup-list"></ul>
            <p id="pl-alarm-popup-status" role="status" aria-live="polite"></p>
            <div class="pa-popup-actions">
                <button type="button" id="pl-alarm-popup-play" class="pn-button">Play voice &amp; sound</button>
                <button type="button" id="pl-alarm-stop" class="pn-button" autofocus>Dismiss / Stop</button>
                <a class="pn-button pa-primary" href="{{ route('sessions.index') }}" id="pl-alarm-view">My Sessions</a>
            </div>
        </div>
    </dialog>
    <section class="pn-reminder {{ $todaySessions->isEmpty() ? 'is-empty' : '' }}"
             id="pl-daily-reminder"
             aria-labelledby="pl-reminder-title"
             data-message="{{ $voiceReminder }}"
             data-day="{{ $currentTime->toDateString() }}"
             @if($todaySessions->isEmpty()) hidden @endif>
        <div class="pn-reminder-head">
            <span class="pn-reminder-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg></span>
            <div class="pn-reminder-copy">
                <h2 id="pl-reminder-title">Today's tutoring reminder</h2>
                @if($todaySessions->isNotEmpty())
                    <p>You have {{ $todaySessions->count() }} confirmed {{ $todaySessions->count() === 1 ? 'session' : 'sessions' }} scheduled today.</p>
                @else
                    <p>You have no confirmed tutoring sessions scheduled today.</p>
                @endif
            </div>
        </div>

        @if($todaySessions->isNotEmpty())
            <div class="pn-list">
                @foreach($todaySessions as $session)
                    <div class="pn-session">
                        <strong>{{ $session['booking']->specialty }}</strong>
                        <p>Tutor: {{ $session['booking']->tutor_name ?? 'Tutor' }}</p>
                        <p>Time: {{ $session['starts']->format('g:i A') }} PHT &middot; {{ $session['booking']->session_type ?? 'Session type not set' }}</p>
                        @if($session['starts']->lt($currentTime))
                            <p class="pn-past">Scheduled earlier today</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        <div class="pn-actions">
            @if($todaySessions->isNotEmpty())
                <button type="button" class="pn-listen" id="pl-reminder-play" hidden>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4V5zm4 4a4 4 0 0 1 0 6m3-9a8 8 0 0 1 0 12"/></svg>
                    <span id="pl-reminder-play-label">Listen to reminder</span>
                </button>
            @endif
            <button type="button" id="pl-alarm-test" class="pn-button" hidden>Test alarm</button>
            <a class="pn-link" href="{{ route('sessions.index') }}">View my sessions &rarr;</a>
        </div>
        <p id="pl-alarm-feedback" role="status" aria-live="polite">Popups are automatic. Enable sound for spoken reminders and alarms. Keep this dashboard open.</p>
        <p class="pn-status" id="pl-reminder-status" role="status" aria-live="polite"></p>
    </section>

    <section class="pl-hero" aria-labelledby="pl-welcome-title">
        <div>
            <div class="pl-kicker">Your learning journey</div>
            <h2 id="pl-welcome-title">Welcome back, {{ $studentName }}!</h2>
            <p>Find support for your subjects and manage your tutoring schedule.</p>
            <div class="pl-buttons">
                <a class="pl-btn pl-btn-light" href="{{ route('find.tutors') }}">Find Tutors <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></a>
                <a class="pl-btn pl-btn-outline" href="{{ route('sessions.index') }}">My Sessions</a>
            </div>
        </div>
        <svg class="pl-hero-art" viewBox="0 0 210 155" fill="none" aria-hidden="true">
            <circle cx="105" cy="77" r="70" stroke="#ffffff" stroke-opacity=".18"/>
            <circle cx="105" cy="77" r="53" stroke="#ffffff" stroke-opacity=".3"/>
            <path d="M45 44Q75 35 105 55Q135 35 165 44V107Q135 98 105 120Q75 98 45 107Z" fill="#ffffff" fill-opacity=".08" stroke="#c7e7c9" stroke-width="2" stroke-linejoin="round"/>
            <path d="M105 55V120M57 59Q76 52 94 68M57 73Q76 66 94 82M57 87Q76 80 94 96M116 68Q134 52 153 59M116 82Q134 66 153 73M116 96Q134 80 153 87" stroke="#c7e7c9" stroke-width="1.6" stroke-linecap="round"/>
            <path d="M178 22v16m-8-8h16M23 113v14m-7-7h14" stroke="#c7e7c9" stroke-width="2" stroke-linecap="round"/>
        </svg>
    </section>

    <div class="pl-metrics" role="group" aria-label="Tutoring summary">
        @foreach($metrics as $metric)
            <a class="pl-stat" href="{{ $metric[5] }}">
                <div><h3>{{ $metric[0] }}</h3><strong>{{ $metric[1] }}</strong></div>
                <span class="pl-icon {{ $metric[3] }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $metric[4] }}"/></svg></span>
                <p>{{ $metric[2] }}</p>
            </a>
        @endforeach
    </div>

    <div class="pl-lower">
        <div class="pl-panel" role="region" aria-labelledby="pl-next-title">
            <div class="pl-panel-head"><h2 id="pl-next-title">Next tutoring session</h2><a class="pl-link" href="{{ route('sessions.index') }}">View all sessions</a></div>
            @if($nextSession)
                <a class="pl-session" href="{{ route('sessions.index') }}">
                    <span class="pl-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18v15H3zM7 3v6M17 3v6M3 11h18"/></svg></span>
                    <div class="pl-session-info"><strong>{{ $nextSession->specialty }}</strong><p>Tutor: {{ $nextSession->tutor_name }}</p><p>{{ \Carbon\Carbon::parse($nextSession->session_date.' '.$nextSession->session_time, 'Asia/Manila')->format('M j, Y · g:i A') }} · {{ $nextSession->session_type }}</p></div>
                    <span class="pl-status">Confirmed</span>
                </a>
            @else
                <div class="pl-session">
                    <span class="pl-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18v15H3zM7 3v6M17 3v6M3 11h18M8 16h8"/></svg></span>
                    <div class="pl-session-info"><strong>No upcoming confirmed session</strong><p>Book a tutoring session or check your pending requests.</p></div>
                </div>
                <a class="pl-link" href="{{ route('find.tutors') }}">Find your next tutor &rarr;</a>
            @endif
        </div>

        <div class="pl-panel" role="region" aria-labelledby="pl-actions-title">
            <div class="pl-panel-head"><h2 id="pl-actions-title">Quick actions</h2></div>
            <div class="pl-actions">
                <a class="pl-action" href="{{ route('find.tutors') }}"><span class="pl-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="7" r="4"/><path d="M2 21v-2a4 4 0 0 1 4-4h6a4 4 0 0 1 4 4v2M17 3a4 4 0 0 1 0 8M19 15a4 4 0 0 1 3 4v2"/></svg></span><span class="pl-action-text"><strong>Find a peer tutor</strong><small>Browse subjects and tutors.</small></span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg></a>
                <a class="pl-action" href="{{ route('sessions.index') }}"><span class="pl-icon blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18v15H3zM7 3v6M17 3v6M3 11h18M8 15h3M8 18h8"/></svg></span><span class="pl-action-text"><strong>My Sessions</strong><small>Track requests and bookings.</small></span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg></a>
            </div>
        </div>
    </div>

    <section class="pl-panel pl-records" aria-labelledby="pl-records-title">
        <div class="pl-panel-head">
            <div><h2 id="pl-records-title">Latest scheduled bookings</h2><p class="pl-subtext">Your last three bookings by scheduled date.</p></div>
            <a class="pl-link" href="{{ route('sessions.index') }}">All bookings &rarr;</a>
        </div>
        <div class="pl-record-list">
            @forelse($latestBookings as $booking)
                <a class="pl-record" href="{{ route('sessions.index') }}">
                    <span class="pl-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18v15H3zM7 3v6M17 3v6M3 11h18"/></svg></span>
                    <span class="pl-record-info"><strong>{{ $booking->specialty }}</strong><small>{{ $booking->tutor_name }} &middot; {{ $booking->session_type }}</small></span>
                    <span class="pl-record-date">{{ \Carbon\Carbon::parse($booking->session_date.' '.$booking->session_time, 'Asia/Manila')->format('M j, Y · g:i A') }}</span>
                    <span class="pl-status {{ $statusStyles[$booking->status] ?? 'other' }}">{{ $booking->status }}</span>
                </a>
            @empty
                <div class="pl-record-empty"><p>No bookings yet. Find Tutors to get started.</p><a class="pl-link" href="{{ route('find.tutors') }}">Browse tutors &rarr;</a></div>
            @endforelse
        </div>
    </section>

    <details class="pl-guide">
        <summary>Need help? How to use your student account</summary>
        <ol><li>Open <a class="pl-link" href="{{ route('find.tutors') }}">Find Tutors</a> and choose a subject and tutor.</li><li>Request an available tutoring date and time.</li><li>Open <a class="pl-link" href="{{ route('sessions.index') }}">My Sessions</a> to track your request and check its status.</li><li>Attend your confirmed session and review your completed sessions.</li></ol>
    </details>
</div>
<script>
(function () {
    'use strict';
    const byId = id => document.getElementById(id);
    const root = byId('pl-student');
    const data = byId('pl-alarm-data');
    const popup = byId('pl-alarm-notice');
    const title = byId('pl-alarm-notice-title');
    const summary = byId('pl-alarm-message');
    const list = byId('pl-alarm-popup-list');
    const status = byId('pl-alarm-popup-status');
    const toggle = byId('pl-alarm-setting');
    const label = byId('pl-alarm-label');
    const play = byId('pl-alarm-popup-play');
    const stop = byId('pl-alarm-stop');
    const view = byId('pl-alarm-view');
    const test = byId('pl-alarm-test');
    const feedback = byId('pl-alarm-feedback');
    const bell = byId('pl-notification-button');
    const reminder = byId('pl-daily-reminder');
    const listen = byId('pl-reminder-play');
    const listenLabel = byId('pl-reminder-play-label');
    const reminderStatus = byId('pl-reminder-status');
    if (!root || !data || !popup || !toggle || !play || !stop || !test) return;

    // Keep all times in Philippine time. The server provides epoch milliseconds.
    const LEAD_MS = 10 * 60 * 1000;
    const GRACE_MS = 60 * 1000;
    const PREF = 'peerlink.popup.voice.' + root.dataset.studentId;
    const SEEN = PREF + '.seen.v2';
    const Audio = window.AudioContext || window.webkitAudioContext;
    const synth = window.speechSynthesis;
    const canSpeak = Boolean(synth && window.SpeechSynthesisUtterance);

    function read(storage, key) {
        try { return window[storage].getItem(key); } catch (e) { return null; }
    }
    function save(storage, key, value) {
        try { window[storage].setItem(key, value); } catch (e) {}
    }
    function parseSessions(element) {
        try {
            const items = JSON.parse(element.dataset.sessions);
            return Array.isArray(items) ? items.filter(s => Number.isFinite(Number(s.startsAt))) : [];
        } catch (e) { return []; }
    }

    let sessions = parseSessions(data);
    let muted = read('localStorage', PREF + '.muted') === 'yes';
    let soundEnabled = false;
    let context = null;
    let current = null;
    let utterance = null;
    let manualVoice = false;
    let startVoiceTimer = null;
    let voiceTimeout = null;
    let repeatTimer = null;
    let generation = 0;
    let fetching = false;
    let alive = true;
    const seen = new Set();
    try {
        const saved = JSON.parse(read('sessionStorage', SEEN) || '[]');
        if (Array.isArray(saved)) saved.forEach(k => seen.add(k));
    } catch (e) {}
    const tones = new Set();

    function renderSound() {
        label.textContent = muted ? 'Sound: Off' : soundEnabled ? 'Sound: On' : 'Enable sound';
        toggle.setAttribute('aria-pressed', String(soundEnabled && !muted));
    }
    function todayPHT() {
        const parts = new Intl.DateTimeFormat('en-CA', {
            timeZone: 'Asia/Manila', year: 'numeric', month: '2-digit', day: '2-digit'
        }).formatToParts(new Date());
        const get = key => parts.find(part => part.type === key).value;
        return get('year') + '-' + get('month') + '-' + get('day');
    }
    function bookingKey(session) {
        return JSON.stringify([session.id, Number(session.startsAt), session.subject, session.tutor]);
    }
    function seenKey(kind, session) { return kind + ':' + bookingKey(session); }
    function remember(item) {
        if (!item || item.kind === 'test') return;
        item.sessions.forEach(session => {
            seen.add(seenKey(item.kind, session));
            if (item.kind === 'soon') seen.add(seenKey('today', session));
        });
        save('sessionStorage', SEEN, JSON.stringify(Array.from(seen).slice(-300)));
    }

    function stopAudio() {
        generation++;
        clearTimeout(startVoiceTimer);
        clearTimeout(voiceTimeout);
        clearTimeout(repeatTimer);
        startVoiceTimer = voiceTimeout = repeatTimer = null;
        utterance = null;
        if (canSpeak) synth.cancel();
        tones.forEach(tone => { try { tone.stop(); } catch (e) {} });
        manualVoice = false;
        if (listenLabel) listenLabel.textContent = 'Listen to reminder';
    }
    function enableSound() {
        muted = false;
        soundEnabled = true;
        save('localStorage', PREF + '.muted', 'no');
        renderSound();
        // Run inside a click: this is required by many browser autoplay policies.
        if (Audio) {
            try {
                if (!context || context.state === 'closed') context = new Audio();
                if (context.state !== 'running') context.resume().catch(() => {});
            } catch (e) {}
        }
    }
    function chime() {
        if (!context || context.state !== 'running') return false;
        const now = context.currentTime;
        [0, .23, .46].forEach((offset, index) => {
            const tone = context.createOscillator();
            const gain = context.createGain();
            const t = now + offset;
            tone.type = 'sine';
            tone.frequency.value = index === 1 ? 880 : 660;
            gain.gain.setValueAtTime(.001, t);
            gain.gain.exponentialRampToValueAtTime(.15, t + .02);
            gain.gain.exponentialRampToValueAtTime(.001, t + .19);
            tone.connect(gain);
            gain.connect(context.destination);
            tones.add(tone);
            tone.onended = function () { tones.delete(tone); tone.disconnect(); gain.disconnect(); };
            tone.start(t);
            tone.stop(t + .20);
        });
        return true;
    }
    function speak(text, target, expectedGeneration) {
        if (!canSpeak) {
            target.textContent = 'Speech is unavailable in this browser. Read the displayed reminder.';
            return;
        }
        if (expectedGeneration !== generation) return;
        const line = new window.SpeechSynthesisUtterance(text);
        const voices = synth.getVoices();
        const voice = voices.find(v => /^en[-_]PH$/i.test(v.lang))
            || voices.find(v => /^en[-_]US$/i.test(v.lang))
            || voices.find(v => /^en/i.test(v.lang));
        if (voice) line.voice = voice;
        line.lang = voice ? voice.lang : 'en-US';
        line.rate = .94;
        line.pitch = 1;
        utterance = line;
        target.textContent = 'Preparing the voice announcement…';
        line.onstart = function () {
            if (utterance !== line) return;
            clearTimeout(voiceTimeout);
            target.textContent = 'Playing voice reminder…';
        };
        line.onend = function () {
            if (utterance !== line) return;
            utterance = null;
            manualVoice = false;
            if (listenLabel) listenLabel.textContent = 'Listen to reminder';
            target.textContent = 'Voice reminder finished.';
        };
        line.onerror = function () {
            if (utterance !== line) return;
            utterance = null;
            manualVoice = false;
            clearTimeout(voiceTimeout);
            if (listenLabel) listenLabel.textContent = 'Listen to reminder';
            target.textContent = 'Browser audio was blocked or unavailable. Click Play voice & sound to try again.';
        };
        voiceTimeout = setTimeout(function () {
            if (utterance !== line) return;
            utterance = null;
            manualVoice = false;
            if (listenLabel) listenLabel.textContent = 'Listen to reminder';
            synth.cancel();
            target.textContent = 'Click Play voice & sound to allow Chrome to play the announcement.';
        }, 4500);
        try { synth.speak(line); } catch (e) { line.onerror(); }
    }
    function describeVoice(item) {
        const student = data.dataset.studentName || 'Student';
        if (item.kind === 'test') {
            return 'Hello ' + student + '. This is a test of your PeerLink voice notification and alarm.';
        }
        const parts = item.sessions.map(session =>
            (session.subject || 'Tutoring session') + ' with ' + (session.tutor || 'your tutor') +
            ' at ' + (session.spokenTime || session.time) + ' Philippine time'
        );
        return 'Hello ' + student + '. This is your PeerLink reminder. ' +
            (item.kind === 'soon' ? 'Your confirmed tutoring session is starting soon. ' :
                'You have a confirmed tutoring session scheduled today. ') +
            parts.join('. ') + '. Please prepare for your session and check My Sessions for details.';
    }
    function playPopup(explicit) {
        if (!current) return;
        if (muted && !explicit) {
            status.textContent = 'Sound is off. You can still read this reminder or play it manually.';
            return;
        }
        stopAudio();
        const item = current;
        const g = generation;
        const announce = () => {
            if (g !== generation || current !== item) return;
            speak(describeVoice(item), status, g);
        };
        // Wait briefly for the browser to unlock its audio context after a click.
        let started = false;
        function begin() {
            if (started || g !== generation || current !== item) return;
            started = true;
            clearTimeout(startVoiceTimer);
            if (chime()) startVoiceTimer = setTimeout(announce, 750);
            else announce(); // Speech can also work without Web Audio.
        }
        if (explicit && context && context.state !== 'running') {
            startVoiceTimer = setTimeout(begin, 600);
            context.resume().then(begin).catch(begin);
        } else begin();
        // Repeat the starting-soon chime once if the popup remains unacknowledged.
        if (current.kind === 'soon' && soundEnabled) {
            repeatTimer = setTimeout(function () {
                if (g !== generation || current !== item || utterance) return;
                if (chime()) status.textContent = 'Tutoring session starts soon. Dismiss to stop the reminder.';
            }, 15000);
        }
    }
    function dismiss(acknowledge = true) {
        if (acknowledge) remember(current);
        stopAudio();
        current = null;
        if (popup.open) popup.close();
    }
    function showPopup(kind, items) {
        if (current) dismiss();
        current = { kind, sessions: items };
        title.textContent = kind === 'test' ? 'Test voice notification' :
            kind === 'soon' ? 'Tutoring session starts soon!' : 'Your tutoring schedule today';
        summary.textContent = kind === 'test' ? 'This is a sample alarm, not a real booking.' :
            kind === 'soon' ? 'A confirmed session is starting within 10 minutes.' :
            'You have a confirmed tutoring session today.';
        list.replaceChildren();
        const shown = kind === 'test' ? [{subject:'Sample tutoring session', tutor:'Sample tutor', time:'Test only'}] : items;
        shown.forEach(session => {
            const li = document.createElement('li');
            const name = document.createElement('strong');
            const tutor = document.createElement('span');
            const time = document.createElement('span');
            name.textContent = session.subject || 'Tutoring session';
            tutor.textContent = 'Tutor: ' + (session.tutor || 'Tutor');
            time.textContent = session.time;
            li.append(name, tutor, time);
            list.append(li);
        });
        view.hidden = kind === 'test';
        status.textContent = 'Click Play voice & sound if audio is not available automatically.';
        if (!popup.open) popup.showModal();
        if (kind !== 'test') playPopup(false);
    }
    function checkSchedule() {
        if (!alive) return;
        const now = Date.now();
        const date = todayPHT();
        const activeKeys = new Set(current && current.kind !== 'test' ?
            current.sessions.map(s => seenKey(current.kind, s)) : []);
        const due = sessions.filter(s => Number(s.startsAt) >= now - GRACE_MS &&
            Number(s.startsAt) - now <= LEAD_MS &&
            !seen.has(seenKey('soon', s)) && !activeKeys.has(seenKey('soon', s)));
        if (due.length) {
            // Preserve earlier starting-soon items if a second session becomes due.
            const combined = current && current.kind === 'soon' ?
                [...current.sessions, ...due] : due;
            showPopup('soon', combined);
            return;
        }
        if (current) return;
        const today = sessions.filter(s => s.day === date && Number(s.startsAt) > now &&
            !seen.has(seenKey('today', s)) && !seen.has(seenKey('soon', s)));
        if (today.length) showPopup('today', today);
    }
    // Refresh only reminder data, not the entire dashboard, so newly confirmed bookings
    // are picked up automatically without a database migration or new controller route.
    async function refreshSchedule() {
        if (!alive || fetching || document.hidden) return;
        fetching = true;
        try {
            const response = await fetch(window.location.href, {
                credentials: 'same-origin', cache: 'no-store',
                headers: { Accept: 'text/html' }
            });
            if (!alive || !response.ok) return;
            const html = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (!alive) return;
            const updatedRoot = html.getElementById('pl-student');
            const updatedData = html.getElementById('pl-alarm-data');
            if (!updatedRoot || !updatedData || updatedRoot.dataset.studentId !== root.dataset.studentId) {
                if (response.redirected) {
                    alive = false;
                    dismiss(false);
                    feedback.textContent = 'Session expired. Sign in again for tutoring reminders.';
                }
                return;
            }
            sessions = parseSessions(updatedData);
            checkSchedule();
        } catch (error) { /* Keep the last loaded schedule if the server is temporarily unavailable. */ }
        finally { fetching = false; }
    }

    if (bell && reminder) {
        bell.hidden = false;
        bell.setAttribute('aria-expanded', String(!reminder.hidden));
        bell.addEventListener('click', function () {
            reminder.hidden = !reminder.hidden;
            bell.setAttribute('aria-expanded', String(!reminder.hidden));
        });
    }
    toggle.hidden = false;
    test.hidden = false;
    renderSound();
    toggle.addEventListener('click', function () {
        if (soundEnabled && !muted) {
            muted = true;
            soundEnabled = false;
            save('localStorage', PREF + '.muted', 'yes');
            stopAudio();
            if (current) status.textContent = 'Sound is off.';
            feedback.textContent = 'Sound is off. Visual popups remain automatic.';
            renderSound();
            return;
        }
        enableSound();
        feedback.textContent = 'Alarm and voice enabled. Keep this dashboard open.';
        if (current) playPopup(true);
        else {
            // A short spoken confirmation establishes that sound is available.
            stopAudio();
            speak('PeerLink voice reminders are enabled.', feedback, generation);
        }
    });
    test.addEventListener('click', function () {
        enableSound();
        showPopup('test', []);
        playPopup(true);
    });
    play.addEventListener('click', function () { enableSound(); playPopup(true); });
    stop.addEventListener('click', function () { dismiss(); });
    view.addEventListener('click', function () { dismiss(); });
    popup.addEventListener('cancel', function (e) { e.preventDefault(); dismiss(); });
    popup.addEventListener('close', function () { if (current && !popup.open) dismiss(); });

    if (listen && reminder && reminder.dataset.message) {
        listen.hidden = false;
        listen.addEventListener('click', function () {
            if (manualVoice) { stopAudio(); reminderStatus.textContent = 'Voice reminder stopped.'; return; }
            stopAudio();
            manualVoice = true;
            if (listenLabel) listenLabel.textContent = 'Stop voice';
            speak(reminder.dataset.message, reminderStatus, generation);
        });
    }

    const monitor = setInterval(checkSchedule, 1000);
    const refresh = setInterval(refreshSchedule, 30000);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) { checkSchedule(); refreshSchedule(); }
    });
    window.addEventListener('pagehide', function () {
        alive = false;
        stopAudio();
        clearInterval(monitor);
        clearInterval(refresh);
    });
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) window.location.reload();
    });
    checkSchedule();
})();
</script>

@endsection
