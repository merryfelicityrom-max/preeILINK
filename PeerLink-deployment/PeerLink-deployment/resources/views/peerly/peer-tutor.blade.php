@extends('peerly.layout')

@section('title', 'Peer Tutor Dashboard')

@section('content')
@php
    $now = now('Asia/Manila');
    $tutorName = $tutor->name ?? auth()->user()->name ?? 'Peer Tutor';
    $bio = trim((string) ($tutor->bio ?? ''));

    // Reminders are limited to the signed-in tutor's assigned bookings.
    $teachingSubject = $tutor->specialty ?? $tutor->subject ?? 'Tutoring';
    $confirmedSessions = $rows->where('status', 'Confirmed')
        ->map(function ($booking) {
            try {
                if (empty($booking->session_date) || empty($booking->session_time)) {
                    return null;
                }
                return [
                    'booking' => $booking,
                    'starts' => \Carbon\Carbon::parse(
                        $booking->session_date.' '.$booking->session_time,
                        'Asia/Manila'
                    ),
                ];
            } catch (\Exception $exception) {
                return null;
            }
        })
        ->filter(fn ($session) => $session !== null)
        ->sortBy(fn ($session) => $session['starts']->timestamp)
        ->values();

    $todaySessions = $confirmedSessions
        ->filter(fn ($session) => $session['starts']->isSameDay($now))
        ->values();

    // Only confirmed bookings already assigned to this tutor are included.
    $alarmSessions = $confirmedSessions
        ->filter(fn ($session) => $session['starts']->gte($now))
        ->map(function ($session) use ($teachingSubject) {
            $booking = $session['booking'];
            $starts = $session['starts'];
            return [
                'id' => (string) ($booking->id ?? ''),
                'startsAt' => $starts->timestamp * 1000,
                'subject' => (string) ($booking->specialty ?? $teachingSubject),
                'student' => (string) ($booking->student_name ?? 'Student'),
                'time' => $starts->format('M j, g:i A').' PHT',
                'day' => $starts->toDateString(),
                'spokenTime' => $starts->format('g:i A'),
            ];
        })->values();

    $nextConfirmed = $confirmedSessions->first(fn ($session) => $session['starts']->gte($now));

    $voiceReminder = '';
    if ($todaySessions->isNotEmpty()) {
        $reminderCount = $todaySessions->count();
        $voiceReminder = 'Hello '.$tutorName.'. This is your PeerLink teaching reminder. '
            .'You have '.$reminderCount.' confirmed tutoring '
            .($reminderCount === 1 ? 'session' : 'sessions').' scheduled today. ';

        foreach ($todaySessions as $session) {
            $booking = $session['booking'];
            $starts = $session['starts'];
            $voiceReminder .= $starts->lt($now)
                ? 'Earlier today, you had a session scheduled to teach '
                : 'You are scheduled to teach ';
            $voiceReminder .= $teachingSubject.' to '.($booking->student_name ?? 'a student')
                .' at '.$starts->format('g:i A').'. ';
            if (!empty($booking->session_type)) {
                $voiceReminder .= 'Session type: '.$booking->session_type.'. ';
            }
        }
        $voiceReminder .= 'Please check My Tutoring Sessions for details.';
    }

    $metrics = [
        ['All sessions', $rows->count(), 'all', 'M4 6h16M4 12h16M4 18h16', 'All assigned bookings'],
        ['Confirmed sessions', $rows->where('status', 'Confirmed')->count(), 'Confirmed', 'M3 6h18v15H3zM7 3v6M17 3v6M3 11h18M8 16l2 2 5-5', 'Accepted tutoring sessions'],
        ['Pending requests', $rows->where('status', 'Pending')->count(), 'Pending', 'M12 8v4l3 2M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0', 'Awaiting your response'],
        ['Completed sessions', $rows->where('status', 'Completed')->count(), 'Completed', 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0M7 12l3 3 7-7', 'Finished tutoring sessions'],
    ];
@endphp

@verbatim
<style>
    #pt-dashboard { --pt-green:#126352; --pt-text:#102d2a; --pt-muted:#536d66; --pt-border:#dce7e1; display:grid; gap:14px; color:var(--pt-text); }
    #pt-dashboard * { box-sizing:border-box; }
    #pt-dashboard h1,#pt-dashboard h2,#pt-dashboard h3,#pt-dashboard p { margin:0; }
    #pt-dashboard h1 { font-size:clamp(25px,3vw,32px); line-height:1.2; letter-spacing:-.025em; }
    #pt-dashboard h2 { font-size:18px; line-height:1.4; }
    #pt-dashboard h3 { font-size:16px; line-height:1.4; }
    #pt-dashboard p { color:var(--pt-muted); font-size:14px; line-height:1.55; }
    #pt-dashboard .pt-heading { display:grid; gap:5px; }
    #pt-dashboard .pt-metrics { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:13px; }
    #pt-dashboard .pt-stat { display:grid; grid-template-columns:minmax(0,1fr) auto; grid-template-areas:"label icon" "number icon"; align-items:center; gap:5px 8px; padding:15px 16px; min-height:97px; background:white; border:1px solid var(--pt-border); border-radius:12px; color:var(--pt-text); text-align:left; font:inherit; cursor:pointer; min-width:0; }
    #pt-dashboard .pt-stat:hover { border-color:#79a996; }
    #pt-dashboard .pt-stat[aria-pressed="true"] { border-color:#126352; background:#f8fbf9; box-shadow:inset 0 0 0 1px #126352; }
    #pt-dashboard .pt-stat-icon { grid-area:icon; align-self:start; display:grid; place-items:center; width:34px; height:34px; border-radius:9px; background:#e8f1ed; color:var(--pt-green); }
    #pt-dashboard .pt-stat-icon svg { width:19px; height:19px; }
    #pt-dashboard .pt-stat strong { grid-area:number; font-size:30px; line-height:1.2; font-weight:750; }
    #pt-dashboard .pt-stat span:last-child { grid-area:label; color:var(--pt-muted); font-size:13px; font-weight:600; overflow-wrap:anywhere; }
    #pt-dashboard .pt-stat[data-filter="Pending"] .pt-stat-icon { background:#fff2d8; color:#80500c; }
    #pt-dashboard .pt-stat[data-filter="Confirmed"] .pt-stat-icon { background:#e5eff8; color:#28567b; }
    #pt-dashboard .pt-stat[data-filter="Completed"] .pt-stat-icon { background:#e4f3e7; color:#215e3b; }
    #pt-dashboard .pt-panel { background:#fff; border:1px solid var(--pt-border); border-radius:12px; padding:16px 18px; min-width:0; }
    #pt-dashboard .pt-profile { display:flex; gap:12px; align-items:center; flex-wrap:wrap; }
    #pt-dashboard #pt-sessions,#pt-dashboard #pt-profile { scroll-margin-top:16px; }
    #pt-dashboard .pt-avatar { width:48px; height:48px; display:grid; place-items:center; flex:none; border-radius:50%; background:#e6f1ea; color:var(--pt-green); font-size:22px; font-weight:750; }
    #pt-dashboard .pt-profile-info { min-width:0; flex:1; }
    #pt-dashboard .pt-profile-info p { overflow-wrap:anywhere; }
    #pt-dashboard .pt-profile-info small { color:var(--pt-muted); font-size:12px; }
    #pt-dashboard .pt-bio { flex-basis:100%; padding-top:10px; border-top:1px solid var(--pt-border); overflow-wrap:anywhere; }
    #pt-dashboard .pt-panel-head { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px; }
    #pt-dashboard .pt-filters { display:grid; grid-template-columns:minmax(0,1fr) minmax(145px,210px); gap:10px; padding:12px; background:#f3f6f5; border-radius:9px; }
    #pt-dashboard label { display:block; font-size:12px; font-weight:650; margin-bottom:5px; }
    #pt-dashboard input,#pt-dashboard select,#pt-dashboard textarea { min-width:0; width:100%; padding:9px 11px; font-size:13px; border:1px solid #cbd8d2; border-radius:8px; background:#fff; color:var(--pt-text); }
    #pt-dashboard .pt-request { padding:16px 0; border-bottom:1px solid var(--pt-border); }
    #pt-dashboard .pt-request:last-child { border-bottom:0; padding-bottom:0; }
    #pt-dashboard .pt-request[hidden],#pt-dashboard [hidden] { display:none !important; }
    #pt-dashboard .pt-request-head { display:flex; justify-content:space-between; align-items:flex-start; gap:10px; flex-wrap:wrap; }
    #pt-dashboard .pt-request-head p { font-size:13px; margin-top:3px; }
    #pt-dashboard .pt-detail { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px 18px; background:#f5f8f6; border-radius:8px; padding:12px; margin:12px 0 0; }
    #pt-dashboard .pt-detail div { min-width:0; overflow-wrap:anywhere; }
    #pt-dashboard .pt-detail dt { color:var(--pt-muted); font-size:12px; }
    #pt-dashboard .pt-detail dd { margin:3px 0 0; font-size:13px; }
    #pt-dashboard .pt-actions { display:grid; gap:10px; margin-top:12px; }
    #pt-dashboard .pt-actions form { margin:0; }
    #pt-dashboard .pt-action-form { display:grid; gap:10px; max-width:680px; }
    #pt-dashboard .pt-action-row { display:flex; align-items:end; gap:10px; flex-wrap:wrap; }
    #pt-dashboard .pt-action-row > div { flex:1 1 240px; min-width:0; }
    #pt-dashboard .pt-btn { display:inline-flex; align-items:center; justify-content:center; min-height:38px; padding:8px 14px; background:var(--pt-green); border:1px solid var(--pt-green); border-radius:8px; color:white; font:650 13px/1.4 system-ui,sans-serif; cursor:pointer; text-decoration:none; }
    #pt-dashboard .pt-btn:hover { background:#0e5144; }
    #pt-dashboard .pt-btn.secondary { color:var(--pt-green); background:white; border-color:#b9cdc4; }
    #pt-dashboard .pt-btn.secondary:hover { background:#e8f1ed; }
    #pt-dashboard .pt-btn.danger { color:#a52323; border-color:#edbcbc; background:white; }
    #pt-dashboard .pt-btn.danger:hover { background:#fff0f0; }
    #pt-dashboard .pt-status { display:inline-block; white-space:nowrap; border-radius:7px; padding:5px 10px; font-size:12px; font-weight:650; color:#53635d; background:#edf0ee; }
    #pt-dashboard .pt-status.pending { background:#fff2d8; color:#80500c; }
    #pt-dashboard .pt-status.confirmed { background:#e5eff8; color:#28567b; }
    #pt-dashboard .pt-status.completed { background:#e4f3e7; color:#215e3b; }
    #pt-dashboard .pt-empty { display:grid; justify-items:center; gap:6px; padding:26px 12px 22px; text-align:center; }
    #pt-dashboard .pt-empty-icon { width:42px; height:42px; display:grid; place-items:center; background:#e8f1ed; color:var(--pt-green); border-radius:12px; margin-bottom:3px; }
    #pt-dashboard .pt-empty-icon svg { width:23px; height:23px; }
    #pt-dashboard .pt-empty strong { font-size:14px; }
    #pt-dashboard .pt-empty p { font-size:13px; }
    #pt-dashboard .pt-count { background:#edf3ef; border-radius:7px; padding:4px 9px; }
    #pt-dashboard .pt-count { font-size:12px; color:var(--pt-muted); }
    #pt-dashboard :focus-visible { outline:3px solid #79a996; outline-offset:2px; }
    @media(max-width:1000px) { #pt-dashboard .pt-metrics { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media(max-width:650px) {
        #pt-dashboard { gap:12px; }
        #pt-dashboard .pt-panel,#pt-dashboard .pt-stat { padding:14px; }
        #pt-dashboard .pt-detail,#pt-dashboard .pt-filters { grid-template-columns:1fr; }
        #pt-dashboard .pt-action-row .pt-btn { width:100%; }
    }
    @media(max-width:380px) { #pt-dashboard .pt-metrics { grid-template-columns:1fr; } }

/* Uniform PeerLink notification system */
#pt-dashboard .pt-heading { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; }
#pt-dashboard .pn-heading-text { flex:1 1 260px; min-width:0; }
#pt-dashboard .pn-tools { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
#pt-dashboard .pn-button { display:inline-flex; align-items:center; justify-content:center; gap:7px; min-height:40px; padding:8px 11px; border:1px solid transparent; border-radius:9px; background:#e7f2eb; color:#17624f; font:600 13px/1.3 Inter,system-ui,'Segoe UI',sans-serif; cursor:pointer; white-space:nowrap; }
#pt-dashboard .pn-button:hover { background:#d7ebdf; }
#pt-dashboard .pn-button[aria-expanded="true"], #pt-dashboard .pn-button[aria-pressed="true"] { background:#dfeee4; border-color:#c5dfcf; }
#pt-dashboard .pn-button svg { flex:none; width:18px; height:18px; }
#pt-dashboard .pn-bell-button { min-width:62px; }
#pt-dashboard .pn-voice-button { min-width:100px; }
#pt-dashboard .pn-count { display:inline-grid; place-items:center; min-width:22px; height:22px; padding:0 5px; border-radius:999px; background:#cce7d6; color:#17624f; font-size:12px; font-weight:750; }
#pt-dashboard .pn-count.is-empty { color:#61736c; background:#dce7e1; }
#pt-dashboard .pn-date { display:inline-flex; align-items:center; gap:6px; color:#536a62; font:400 12px/1.4 Inter,system-ui,'Segoe UI',sans-serif; white-space:nowrap; }
#pt-dashboard .pn-date svg { color:#17624f; flex:none; }
#pt-dashboard .pn-reminder { display:grid; gap:12px; min-width:0; width:100%; padding:16px; border:1px solid #e0eee5; border-radius:12px; background:#eaf5ef; color:#15352e; font-family:Inter,system-ui,'Segoe UI',sans-serif; }
#pt-dashboard .pn-reminder-head { display:flex; align-items:flex-start; gap:11px; }
#pt-dashboard .pn-reminder-icon { display:grid; place-items:center; color:#17624f; width:28px; height:30px; flex:0 0 28px; }
#pt-dashboard .pn-reminder-icon svg { width:24px; height:24px; }
#pt-dashboard .pn-reminder-copy { display:grid; gap:4px; min-width:0; }
#pt-dashboard .pn-reminder h2 { margin:0; font-size:18px; font-weight:700; line-height:1.35; color:#17624f; letter-spacing:-.01em; }
#pt-dashboard .pn-reminder p { margin:0; color:#536a62; font-size:13px; line-height:1.5; }
#pt-dashboard .pn-list { display:grid; gap:8px; }
#pt-dashboard .pn-session { display:grid; gap:3px; padding:13px 15px; border:1px solid #e5eee8; border-radius:9px; background:#fff; min-width:0; overflow-wrap:anywhere; }
#pt-dashboard .pn-session strong { color:#15352e; font-size:15px; font-weight:700; line-height:1.4; }
#pt-dashboard .pn-session p { font-size:13px; }
#pt-dashboard .pn-session .pn-past { color:#815719; font-size:12px; margin-top:3px; }
#pt-dashboard .pn-actions { display:grid; gap:10px; justify-items:stretch; }
#pt-dashboard .pn-listen { display:flex; width:100%; min-height:44px; align-items:center; justify-content:center; gap:8px; padding:10px 14px; border:1px solid #17624f; border-radius:8px; background:#17624f; color:#fff; font:700 14px/1.4 Inter,system-ui,'Segoe UI',sans-serif; cursor:pointer; text-align:center; }
#pt-dashboard .pn-listen svg { width:18px; height:18px; flex:none; }
#pt-dashboard .pn-listen:hover { background:#104b3c; border-color:#104b3c; }
#pt-dashboard .pn-link { justify-self:center; color:#17624f; font-size:12px; font-weight:700; text-decoration:none; }
#pt-dashboard .pn-link:hover { text-decoration:underline; }
#pt-dashboard .pn-reminder .pn-status { font-size:12px; color:#536a62; }
#pt-dashboard .pn-status:empty { display:none; }
#pt-dashboard .pn-reminder.is-empty { background:#f5f8f6; border-color:#dce7e1; }
#pt-dashboard .pn-button:focus-visible, #pt-dashboard .pn-listen:focus-visible, #pt-dashboard .pn-link:focus-visible { outline:3px solid #79aa94; outline-offset:3px; }
#pt-dashboard [hidden] { display:none !important; }
@media(max-width:650px) {
    #pt-dashboard .pn-tools { width:100%; }
    #pt-dashboard .pn-reminder { padding:12px; gap:10px; }
    #pt-dashboard .pn-reminder h2 { font-size:16px; }
    #pt-dashboard .pn-session { padding:11px 12px; }
}


/* Unified PeerLink dashboard presentation */
#pt-dashboard {
    --pt-green:#17624f; --pt-text:#15352e; --pt-muted:#536a62; --pt-border:#dce7e1;
    --card-radius:12px; --card-padding:16px; --card-gap:14px;
    display:grid; gap:var(--card-gap); width:100%; min-width:0;
    font-family:Inter,system-ui,'Segoe UI',sans-serif;
}
#pt-dashboard .pt-heading h1 { font-size:clamp(25px,2.3vw,32px); line-height:1.18; letter-spacing:-.7px; margin:0 0 4px; }
#pt-dashboard .pt-heading p { color:var(--pt-muted); font-size:14px; line-height:1.45; }
#pt-dashboard .pt-hero {
    position:relative; overflow:hidden; display:grid; grid-template-columns:minmax(0,1fr) 150px;
    align-items:center; gap:14px; min-height:140px; padding:19px 23px;
    border-radius:var(--card-radius); background:linear-gradient(115deg,#143f35,#21644f);
    color:white;
}
#pt-dashboard .pt-hero .pt-kicker { color:#c7e7c9; font-size:10px; font-weight:700; letter-spacing:1.1px; text-transform:uppercase; }
#pt-dashboard .pt-hero h2 { font-size:clamp(23px,2.2vw,31px); line-height:1.2; letter-spacing:-.5px; color:#fff; margin:4px 0; overflow-wrap:anywhere; }
#pt-dashboard .pt-hero p { font-size:13px; line-height:1.5; color:#e0eee5; }
#pt-dashboard .pt-hero-art { display:block; width:100%; max-width:132px; height:auto; margin:auto; }
#pt-dashboard .pt-hero-actions { display:flex; flex-wrap:wrap; gap:8px; margin-top:12px; }
#pt-dashboard .pt-hero-btn { display:inline-flex; align-items:center; justify-content:center; min-height:38px; padding:7px 12px; gap:7px; border:1px solid transparent; border-radius:7px; font-size:13px; line-height:1.4; font-weight:700; text-decoration:none; }
#pt-dashboard .pt-hero-btn.light { background:#fff; color:#17624f; }
#pt-dashboard .pt-hero-btn.light:hover { background:#e4f2e8; }
#pt-dashboard .pt-hero-btn.outline { color:#fff; border-color:#c2e0ce80; background:transparent; }
#pt-dashboard .pt-hero-btn.outline:hover { background:#ffffff18; }
#pt-dashboard .pt-metrics { gap:var(--card-gap); grid-template-columns:repeat(4,minmax(0,1fr)); align-items:stretch; }
#pt-dashboard .pt-stat {
    grid-template-areas:none; grid-template-columns:minmax(0,1fr) auto; grid-template-rows:1fr auto;
    gap:5px 9px; align-items:start; min-height:116px; padding:var(--card-padding);
    border-radius:var(--card-radius); border:1px solid var(--pt-border); color:var(--pt-text); background:#fff;
    align-content:start; transition:border-color .2s,box-shadow .2s;
}
#pt-dashboard .pt-stat:hover { border-color:#80ab97; box-shadow:0 4px 12px #173e320b; }
#pt-dashboard .pt-stat[aria-pressed="true"] { background:white; border-color:#80ab97; box-shadow:none; }
#pt-dashboard .pt-stat-copy { min-width:0; display:block; }
#pt-dashboard .pt-stat-copy .pt-stat-label { color:var(--pt-muted); font-size:13px; line-height:1.4; font-weight:650; display:block; min-height:2.8em; overflow-wrap:anywhere; }
#pt-dashboard .pt-stat-copy strong { grid-area:auto; display:block; font-size:30px; font-weight:750; line-height:1.1; margin-top:3px; font-variant-numeric:tabular-nums; }
#pt-dashboard .pt-stat .pt-stat-icon, #pt-dashboard .pt-stat[data-filter] .pt-stat-icon {
    grid-area:auto; display:inline-grid; place-items:center; width:36px; height:36px; border-radius:9px;
    background:#e7f2eb; color:#17624f; align-self:start;
}
#pt-dashboard .pt-stat-icon svg { width:20px; height:20px; }
#pt-dashboard .pt-stat .pt-stat-description { grid-column:1/-1; color:var(--pt-muted); font-size:12px; line-height:1.4; font-weight:400; }
#pt-dashboard .pt-lower { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); align-items:stretch; gap:var(--card-gap); }
#pt-dashboard .pt-panel { min-width:0; padding:var(--card-padding); border-radius:var(--card-radius); }
#pt-dashboard .pt-lower .pt-panel { display:flex; flex-direction:column; gap:11px; }
#pt-dashboard .pt-lower .pt-panel-head { margin-bottom:0; }
#pt-dashboard .pt-panel h2 { font-size:18px; line-height:1.3; letter-spacing:-.2px; }
#pt-dashboard .pt-panel-link { color:#17624f; font-size:12px; font-weight:700; text-decoration:none; white-space:nowrap; }
#pt-dashboard .pt-panel-link:hover { text-decoration:underline; }
#pt-dashboard .pt-next-session { display:flex; align-items:center; gap:10px; flex:1; flex-wrap:wrap; border:1px solid #e3ebe5; border-radius:9px; background:#f3f7f4; padding:11px; min-width:0; color:var(--pt-text); text-decoration:none; }
#pt-dashboard a.pt-next-session:hover { border-color:#80ab97; }
#pt-dashboard .pt-next-icon { display:grid; place-items:center; width:36px; height:36px; border-radius:9px; background:#e7f2eb; color:#17624f; flex:none; }
#pt-dashboard .pt-next-icon svg { width:20px; height:20px; }
#pt-dashboard .pt-next-copy { flex:1 1 130px; min-width:0; overflow-wrap:anywhere; }
#pt-dashboard .pt-next-copy strong { display:block; font-size:13px; margin-bottom:3px; }
#pt-dashboard .pt-next-copy p { color:var(--pt-muted); font-size:12px; line-height:1.5; }
#pt-dashboard .pt-profile-content { display:flex; align-items:center; flex-wrap:wrap; gap:10px; flex:1; }
#pt-dashboard .pt-profile-info h3 { font-size:14px; }
#pt-dashboard .pt-profile-info p, #pt-dashboard .pt-bio { font-size:12px; line-height:1.5; }
#pt-dashboard .pt-status.confirmed { border-radius:16px; background:#dff1e6; color:#24634b; }
#pt-dashboard .pt-count { background:#e7f2eb; color:#17624f; }
#pt-dashboard .pt-filters, #pt-dashboard .pt-detail { border:1px solid #e3ebe5; border-radius:9px; }
@media(max-width:1100px) { #pt-dashboard .pt-metrics { grid-template-columns:repeat(2,minmax(0,1fr)); } }
@media(max-width:850px) { #pt-dashboard .pt-lower { grid-template-columns:1fr; } }
@media(max-width:650px) {
    #pt-dashboard { --card-padding:13px; --card-gap:12px; }
    #pt-dashboard .pt-hero { grid-template-columns:1fr; min-height:0; padding:18px; }
    #pt-dashboard .pt-hero-art { display:none; }
    #pt-dashboard .pt-hero-btn { max-width:100%; white-space:normal; }
}
@media(max-width:440px) { #pt-dashboard .pt-metrics { grid-template-columns:1fr; } }
@media(prefers-reduced-motion:reduce) { #pt-dashboard .pt-stat { transition:none; } }

</style>
@endverbatim

<style>
#pt-dashboard #pt-alarm-notice {
    width: min(460px, calc(100vw - 32px)); max-width: 100%; max-height: calc(100vh - 32px);
    padding: 0; overflow: auto; border: 1px solid #d7e4de; border-radius: 20px;
    box-shadow: 0 22px 80px #102d2a3d; color: #15352e; background: #fff;
}
#pt-dashboard #pt-alarm-notice::backdrop { background: #102d2a80; }
#pt-dashboard #pt-alarm-notice:not([open]) { display: none; }
#pt-dashboard .pa-popup-head { padding: 22px; background: #edf6f0; display: flex; gap: 14px; align-items: center; }
#pt-dashboard .pa-popup-icon { width: 48px; height: 48px; border-radius: 14px; display: grid; place-items: center; background: #d5ebdd; color: #17624f; flex: none; }
#pt-dashboard .pa-popup-head h2 { font-size: 21px; line-height:1.25; margin: 0 0 5px; }
#pt-dashboard .pa-popup-head p, #pt-dashboard .pa-popup-body p { font-size: 13px; line-height: 1.5; color: #536a62; }
#pt-dashboard .pa-popup-body { padding: 20px 22px; display: grid; gap: 12px; }
#pt-dashboard .pa-popup-list { display: grid; gap: 8px; margin:0; padding:0; list-style:none; }
#pt-dashboard .pa-popup-list li { padding: 12px; border:1px solid #dce7e1; border-radius:10px; background:#f6f9f7; overflow-wrap:anywhere; }
#pt-dashboard .pa-popup-list li strong { display:block; font-size:15px; color:#15352e; }
#pt-dashboard .pa-popup-list li span { display:block; font-size:13px; color:#536a62; }
#pt-dashboard .pa-popup-actions { display:flex; flex-wrap:wrap; align-items:center; gap:8px; }
#pt-dashboard .pa-popup-actions .pa-primary { background:#17624f; color:white; }
#pt-dashboard .pa-popup-actions a { text-decoration:none; }
#pt-dashboard #pt-alarm-setting[aria-pressed="true"] { background:#dff1e6; color:#17624f; }
#pt-dashboard #pt-alarm-feedback { font-size:12px; color:#536a62; margin-top:8px; }
#pt-dashboard #pt-alarm-popup-status { font-size:12px; color:#536a62; }
</style>

<div id="pt-dashboard" data-tutor-id="{{ auth()->id() }}">
    <header class="pt-heading">
        <div class="pn-heading-text">
            <h1>Peer Tutor Dashboard</h1>
            <p>Manage your tutoring sessions and guide your students' learning progress.</p>
        </div>
        <div class="pn-tools">
            <button type="button" class="pn-button pn-bell-button" id="pt-notification-button"
                    aria-label="Notifications: {{ $todaySessions->count() }} confirmed sessions today"
                    aria-expanded="{{ $todaySessions->isNotEmpty() ? 'true' : 'false' }}"
                    aria-controls="pt-daily-reminder" title="Today's notifications" hidden>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                <span class="pn-count {{ $todaySessions->isEmpty() ? 'is-empty' : '' }}">{{ $todaySessions->count() }}</span>
            </button>
            <button type="button" class="pn-button" id="pt-alarm-setting" aria-pressed="false"
                    title="Enable automatic alarm sound and spoken announcements" hidden>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l3 2M5 3 2 6m17-3 3 3M7 20l-2 2m12-2 2 2"/></svg>
                <span id="pt-alarm-label">Enable sound</span>
            </button>
            <div class="pn-date">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18v15H3zM7 3v6M17 3v6M3 11h18"/></svg>
                {{ $now->format('M j, Y') }}
            </div>
        </div>
    </header>

    <div id="pt-alarm-data" data-sessions="{{ json_encode($alarmSessions) }}" data-tutor-name="{{ $tutorName }}" hidden></div>
    <dialog id="pt-alarm-notice" aria-labelledby="pt-alarm-notice-title" aria-describedby="pt-alarm-message">
        <div class="pa-popup-head">
            <span class="pa-popup-icon" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
            </span>
            <div>
                <h2 id="pt-alarm-notice-title">Tutoring session reminder</h2>
                <p id="pt-alarm-message"></p>
            </div>
        </div>
        <div class="pa-popup-body">
            <ul class="pa-popup-list" id="pt-alarm-popup-list"></ul>
            <p id="pt-alarm-popup-status" role="status" aria-live="polite"></p>
            <div class="pa-popup-actions">
                <button type="button" id="pt-alarm-popup-play" class="pn-button">Play voice &amp; sound</button>
                <button type="button" id="pt-alarm-stop" class="pn-button" autofocus>Dismiss / Stop</button>
                <a class="pn-button pa-primary" href="#pt-sessions" data-pt-reminder-link data-pt-alarm-link id="pt-alarm-view">My Tutoring Sessions</a>
            </div>
        </div>
    </dialog>
    <section class="pn-reminder {{ $todaySessions->isEmpty() ? 'is-empty' : '' }}"
             id="pt-daily-reminder"
             aria-labelledby="pt-reminder-title"
             data-message="{{ $voiceReminder }}"
             data-day="{{ $now->toDateString() }}"
             @if($todaySessions->isEmpty()) hidden @endif>
        <div class="pn-reminder-head">
            <span class="pn-reminder-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg></span>
            <div class="pn-reminder-copy">
                <h2 id="pt-reminder-title">Today's tutoring reminder</h2>
                @if($todaySessions->isNotEmpty())
                    <p>You are scheduled to teach {{ $todaySessions->count() }} confirmed {{ $todaySessions->count() === 1 ? 'session' : 'sessions' }} today.</p>
                @else
                    <p>You have no confirmed tutoring sessions scheduled today.</p>
                @endif
            </div>
        </div>

        @if($todaySessions->isNotEmpty())
            <div class="pn-list">
                @foreach($todaySessions as $session)
                    <div class="pn-session">
                        <strong>{{ $teachingSubject }}</strong>
                        <p>Student: {{ $session['booking']->student_name ?? 'Student' }}</p>
                        <p>Time: {{ $session['starts']->format('g:i A') }} PHT &middot; {{ $session['booking']->session_type ?? 'Session type not set' }}</p>
                        @if($session['starts']->lt($now))
                            <p class="pn-past">Scheduled earlier today</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        <div class="pn-actions">
            @if($todaySessions->isNotEmpty())
                <button type="button" class="pn-listen" id="pt-reminder-play" hidden>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4V5zm4 4a4 4 0 0 1 0 6m3-9a8 8 0 0 1 0 12"/></svg>
                    <span id="pt-reminder-play-label">Listen to reminder</span>
                </button>
            @endif
            <button type="button" id="pt-alarm-test" class="pn-button" hidden>Test alarm</button>
            <a class="pn-link" href="#pt-sessions" data-pt-reminder-link>View my sessions &rarr;</a>
        </div>
        <p id="pt-alarm-feedback" role="status" aria-live="polite">Popups are automatic. Enable sound for spoken reminders and alarms. Keep this dashboard open.</p>
        <p class="pn-status" id="pt-reminder-status" role="status" aria-live="polite"></p>
    </section>

    <section class="pt-hero" aria-labelledby="pt-welcome-title">
        <div>
            <div class="pt-kicker">Your teaching journey</div>
            <h2 id="pt-welcome-title">Welcome back, {{ $tutorName }}!</h2>
            <p>Manage your tutoring requests, support learners, and keep track of your sessions.</p>
            <div class="pt-hero-actions">
                <a class="pt-hero-btn light" href="#pt-sessions" data-pt-filter-link="all">My Tutoring Sessions <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></a>
                <a class="pt-hero-btn outline" href="#pt-profile">Teaching Profile</a>
            </div>
        </div>
        <svg class="pt-hero-art" viewBox="0 0 210 155" fill="none" aria-hidden="true">
            <circle cx="105" cy="77" r="70" stroke="#ffffff" stroke-opacity=".18"/>
            <circle cx="105" cy="77" r="53" stroke="#ffffff" stroke-opacity=".3"/>
            <path d="M45 44Q75 35 105 55Q135 35 165 44V107Q135 98 105 120Q75 98 45 107Z" fill="#ffffff" fill-opacity=".08" stroke="#c7e7c9" stroke-width="2" stroke-linejoin="round"/>
            <path d="M105 55V120M57 59Q76 52 94 68M57 73Q76 66 94 82M57 87Q76 80 94 96M116 68Q134 52 153 59M116 82Q134 66 153 73M116 96Q134 80 153 87" stroke="#c7e7c9" stroke-width="1.6" stroke-linecap="round"/>
            <path d="M178 22v16m-8-8h16M23 113v14m-7-7h14" stroke="#c7e7c9" stroke-width="2" stroke-linecap="round"/>
        </svg>
    </section>

    <section class="pt-metrics" aria-label="Session summary">
        @foreach($metrics as $metric)
            <button class="pt-stat" type="button" data-filter="{{ $metric[2] }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" aria-controls="pt-sessions">
                <div class="pt-stat-copy"><span class="pt-stat-label">{{ $metric[0] }}</span><strong>{{ $metric[1] }}</strong></div>
                <span class="pt-stat-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="{{ $metric[3] }}"/>
                    </svg>
                </span>
                <p class="pt-stat-description">{{ $metric[4] }}</p>
            </button>
        @endforeach
    </section>

    <div class="pt-lower">
        <section class="pt-panel" aria-labelledby="pt-next-title">
            <div class="pt-panel-head">
                <h2 id="pt-next-title">Next tutoring session</h2>
                <a class="pt-panel-link" href="#pt-sessions" data-pt-filter-link="all">View all sessions</a>
            </div>
            @if($nextConfirmed)
                <a class="pt-next-session" href="#pt-sessions" data-pt-filter-link="Confirmed">
                    <span class="pt-next-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18v15H3zM7 3v6M17 3v6M3 11h18"/></svg></span>
                    <div class="pt-next-copy">
                        <strong>{{ $nextConfirmed['booking']->specialty ?? $teachingSubject }}</strong>
                        <p>Student: {{ $nextConfirmed['booking']->student_name ?? 'Student' }}</p>
                        <p>{{ $nextConfirmed['starts']->format('M j, Y · g:i A') }} PHT · {{ $nextConfirmed['booking']->session_type ?? 'Session type not set' }}</p>
                    </div>
                    <span class="pt-status confirmed">Confirmed</span>
                </a>
            @else
                <div class="pt-next-session">
                    <span class="pt-next-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18v15H3zM7 3v6M17 3v6M3 11h18M8 16h8"/></svg></span>
                    <div class="pt-next-copy"><strong>No upcoming confirmed session</strong><p>Review pending student requests and confirm your next session.</p></div>
                </div>
                <a class="pt-panel-link" href="#pt-sessions" data-pt-filter-link="Pending">Review pending requests &rarr;</a>
            @endif
        </section>

        <section class="pt-panel" id="pt-profile" aria-labelledby="pt-profile-title">
            <div class="pt-panel-head"><h2 id="pt-profile-title">My teaching profile</h2></div>
            <div class="pt-profile-content">
                <span class="pt-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($tutorName, 0, 1)) }}</span>
                <div class="pt-profile-info">
                    <h3>{{ $tutorName }}</h3>
                    <p>{{ $tutor->subject ?? 'Subject not set' }} · {{ $tutor->specialty ?? 'Specialty not set' }} · {{ $tutor->level ?? 'Level not set' }}</p>
                </div>
                @if($bio !== '' && strcasecmp($bio, $tutorName) !== 0)
                    <p class="pt-bio">{{ $bio }}</p>
                @endif
            </div>
        </section>
    </div>

    <section class="pt-panel" id="pt-sessions" aria-labelledby="pt-session-title">
        <div class="pt-panel-head">
            <div>
                <h2 id="pt-session-title">My Tutoring Sessions</h2>
                <p>Review requests, arrange meetings and record attendance.</p>
            </div>
            <span class="pt-count" id="pt-count" aria-live="polite">{{ $rows->count() }} sessions</span>
        </div>

        <div class="pt-filters">
            <div>
                <label for="pt-search">Search student</label>
                <input type="search" id="pt-search" placeholder="Search by student name">
            </div>
            <div>
                <label for="pt-status">Session status</label>
                <select id="pt-status">
                    <option value="all">All statuses</option>
                    @foreach(['Pending', 'Confirmed', 'Completed', 'Cancelled'] as $status)
                        <option value="{{ $status }}">{{ $status }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @foreach($rows as $booking)
            @php
                $starts = null;
                $bookingStatus = $booking->status ?? 'Unknown';
                $studentName = $booking->student_name ?? 'Student';
                try {
                    if (!empty($booking->session_date) && !empty($booking->session_time)) {
                        $starts = \Carbon\Carbon::parse(
                            $booking->session_date.' '.$booking->session_time,
                            'Asia/Manila'
                        );
                    }
                } catch (\Exception $exception) {
                    // An invalid schedule must not enable session actions.
                    $starts = null;
                }
                $future = $starts !== null && $starts->gt($now);
                $online = ($booking->session_type ?? '') === 'Online';
            @endphp

            <article class="pt-request" data-booking-id="{{ $booking->id }}" data-status="{{ $bookingStatus }}" data-student="{{ $studentName }}">
                <div class="pt-request-head">
                    <div>
                        <h3>{{ $studentName }}</h3>
                        <p>{{ $starts ? $starts->format('M j, Y · g:i A').' (PHT)' : 'Schedule unavailable' }} · {{ $booking->session_type ?? 'Session type not set' }}</p>
                    </div>
                    <span class="pt-status {{ strtolower($bookingStatus) }}">{{ $bookingStatus }}</span>
                </div>

                <dl class="pt-detail">
                    <div><dt>Learning concerns</dt><dd>{{ ($booking->learning_concerns ?? '') ?: 'Not specified' }}</dd></div>
                    <div><dt>{{ $online ? 'Meeting link' : 'Meeting location' }}</dt><dd>{{ ($booking->session_venue ?? '') ?: 'Not arranged yet' }}</dd></div>
                    @if(!empty($booking->attendance))
                        <div><dt>Attendance</dt><dd>{{ $booking->attendance }}</dd></div>
                    @endif
                    @if(!empty($booking->tutor_notes))
                        <div><dt>Session notes</dt><dd>{{ $booking->tutor_notes }}</dd></div>
                    @endif
                </dl>

                @if(in_array($bookingStatus, ['Pending', 'Confirmed'], true) && $starts === null)
                    <div class="pt-actions">
                        <p>Session actions are unavailable because the schedule is missing or invalid. Please contact the administrator.</p>
                    </div>
                @elseif(in_array($bookingStatus, ['Pending', 'Confirmed'], true))
                    <div class="pt-actions">
                        @if($bookingStatus === 'Pending' && $future)
                            <form class="pt-action-form" method="POST" action="{{ route('peer-tutor.sessions.update', ['id' => $booking->id]) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="action" value="accept">
                                <div class="pt-action-row">
                                    <div>
                                        <label for="venue-{{ $booking->id }}">{{ $online ? 'HTTPS meeting link' : 'Meeting location' }}</label>
                                        <input id="venue-{{ $booking->id }}" name="session_venue" type="{{ $online ? 'url' : 'text' }}" maxlength="500" placeholder="{{ $online ? 'https://meet.google.com/...' : 'Library, Room 2' }}" required>
                                    </div>
                                    <button class="pt-btn" type="submit">Accept request</button>
                                </div>
                            </form>
                        @endif

                        @if($bookingStatus === 'Pending')
                            @if(!$future)
                                <p>The requested schedule has passed. This request can no longer be accepted.</p>
                            @endif
                            <form method="POST" action="{{ route('peer-tutor.sessions.update', ['id' => $booking->id]) }}" onsubmit="return confirm('Decline this tutoring request?')">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="action" value="decline">
                                <button class="pt-btn danger" type="submit">Decline request</button>
                            </form>
                        @elseif($future)
                            <form class="pt-action-form" method="POST" action="{{ route('peer-tutor.sessions.update', ['id' => $booking->id]) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="action" value="venue">
                                <div class="pt-action-row">
                                    <div>
                                        <label for="venue-{{ $booking->id }}">Update {{ $online ? 'meeting link' : 'meeting location' }}</label>
                                        <input id="venue-{{ $booking->id }}" name="session_venue" type="{{ $online ? 'url' : 'text' }}" maxlength="500" value="{{ $booking->session_venue ?? '' }}" required>
                                    </div>
                                    <button class="pt-btn secondary" type="submit">Save meeting details</button>
                                </div>
                            </form>
                        @else
                            <form class="pt-action-form" method="POST" action="{{ route('peer-tutor.sessions.update', ['id' => $booking->id]) }}" onsubmit="return confirm('Record attendance and mark this session as completed?')">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="action" value="complete">
                                <div>
                                    <label for="attendance-{{ $booking->id }}">Student attendance</label>
                                    <select id="attendance-{{ $booking->id }}" name="attendance" required>
                                        <option value="">Select attendance</option>
                                        <option value="Present">Present</option>
                                        <option value="Absent">Absent</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="notes-{{ $booking->id }}">Session notes (optional)</label>
                                    <textarea id="notes-{{ $booking->id }}" name="tutor_notes" maxlength="1000" rows="3" placeholder="Record what the student worked on."></textarea>
                                    <p>Notes are visible to the student and administrator.</p>
                                </div>
                                <div><button class="pt-btn" type="submit">Complete session</button></div>
                            </form>
                        @endif
                    </div>
                @endif
            </article>
        @endforeach

        <div id="pt-empty" class="pt-empty" @if($rows->isNotEmpty()) hidden @endif>
            <span class="pt-empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 11h18M9 16h6"/>
                </svg>
            </span>
            <strong>{{ $rows->isEmpty() ? 'No tutoring requests yet' : 'No matching sessions' }}</strong>
            <p>{{ $rows->isEmpty() ? 'Student booking requests will appear here.' : 'Try a different student name or session status.' }}</p>
        </div>
    </section>
</div>

<script>
    (function () {
        const root = document.getElementById('pt-dashboard');
        if (!root) return;
        const search = root.querySelector('#pt-search');
        const status = root.querySelector('#pt-status');
        const sessions = Array.from(root.querySelectorAll('.pt-request'));
        const cards = Array.from(root.querySelectorAll('.pt-stat'));
        const empty = root.querySelector('#pt-empty');
        const count = root.querySelector('#pt-count');

        function filterSessions() {
            const term = search.value.trim().toLowerCase();
            let visible = 0;
            sessions.forEach(function (session) {
                const matchesStatus = status.value === 'all' || session.dataset.status === status.value;
                const matchesName = (session.dataset.student || '').toLowerCase().includes(term);
                session.hidden = !(matchesStatus && matchesName);
                if (!session.hidden) visible++;
            });
            cards.forEach(function (card) {
                card.setAttribute('aria-pressed', String(card.dataset.filter === status.value));
            });
            count.textContent = visible + (visible === 1 ? ' session' : ' sessions');
            empty.hidden = visible !== 0;
        }

        search.addEventListener('input', filterSessions);
        status.addEventListener('change', filterSessions);
        cards.forEach(function (card) {
            card.addEventListener('click', function () {
                status.value = card.dataset.filter;
                search.value = '';
                filterSessions();
                location.hash = '#pt-sessions';
                root.querySelector('#pt-sessions').scrollIntoView({block:'start'});
            });
        });
        filterSessions();
        root.querySelectorAll('[data-pt-filter-link]').forEach(function (link) {
            link.addEventListener('click', function () {
                search.value = '';
                status.value = link.dataset.ptFilterLink || 'all';
                filterSessions();
            });
        });

        // Open the existing sessions list, clearing incompatible search filters.
        root.querySelectorAll('[data-pt-reminder-link]').forEach(function (link) {
            link.addEventListener('click', function () {
                search.value = '';
                status.value = link.hasAttribute('data-pt-alarm-link') || root.querySelector('#pt-daily-reminder').dataset.message
                    ? 'Confirmed' : 'all';
                filterSessions();
            });
        });

        // Highlight the appropriate sidebar section when using its anchor links.
        function updateNavigation() {
            const active = location.hash === '#pt-sessions' ? 'sessions' :
                location.hash === '#pt-profile' ? 'profile' : 'dashboard';
            document.querySelectorAll('[data-pt-nav]').forEach(function (link) {
                const selected = link.dataset.ptNav === active;
                link.classList.toggle('active', selected);
                if (selected) {
                    link.setAttribute('aria-current', active === 'dashboard' ? 'page' : 'location');
                } else {
                    link.removeAttribute('aria-current');
                }
            });
        }
        window.addEventListener('hashchange', updateNavigation);
        updateNavigation();
    })();
</script>
<script>
(function () {
    'use strict';
    const byId = id => document.getElementById(id);
    const root = byId('pt-dashboard');
    const data = byId('pt-alarm-data');
    const popup = byId('pt-alarm-notice');
    const title = byId('pt-alarm-notice-title');
    const summary = byId('pt-alarm-message');
    const list = byId('pt-alarm-popup-list');
    const status = byId('pt-alarm-popup-status');
    const toggle = byId('pt-alarm-setting');
    const label = byId('pt-alarm-label');
    const play = byId('pt-alarm-popup-play');
    const stop = byId('pt-alarm-stop');
    const view = byId('pt-alarm-view');
    const test = byId('pt-alarm-test');
    const feedback = byId('pt-alarm-feedback');
    const bell = byId('pt-notification-button');
    const reminder = byId('pt-daily-reminder');
    const listen = byId('pt-reminder-play');
    const listenLabel = byId('pt-reminder-play-label');
    const reminderStatus = byId('pt-reminder-status');
    if (!root || !data || !popup || !toggle || !play || !stop || !test) return;

    // Keep all times in Philippine time. The server provides epoch milliseconds.
    const LEAD_MS = 10 * 60 * 1000;
    const GRACE_MS = 60 * 1000;
    const PREF = 'peerlink.popup.voice.tutor.' + root.dataset.tutorId;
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
        return JSON.stringify([session.id, Number(session.startsAt), session.subject, session.student]);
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
        const tutor = data.dataset.tutorName || 'Peer Tutor';
        if (item.kind === 'test') {
            return 'Hello ' + tutor + '. This is a test of your PeerLink voice notification and alarm.';
        }
        const parts = item.sessions.map(session =>
            (session.subject || 'Tutoring session') + ' to ' + (session.student || 'your student') +
            ' at ' + (session.spokenTime || session.time) + ' Philippine time'
        );
        return 'Hello ' + tutor + '. This is your PeerLink teaching reminder. ' +
            (item.kind === 'soon' ? 'You are scheduled to teach a confirmed tutoring session soon. ' :
                'You are scheduled to teach today. ') +
            parts.join('. ') + '. Please prepare for your teaching session and check My Tutoring Sessions for details.';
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
            'You have a confirmed session to teach today.';
        list.replaceChildren();
        const shown = kind === 'test' ? [{subject:'Sample tutoring session', student:'Sample student', time:'Test only'}] : items;
        shown.forEach(session => {
            const li = document.createElement('li');
            const name = document.createElement('strong');
            const student = document.createElement('span');
            const time = document.createElement('span');
            name.textContent = session.subject || 'Tutoring session';
            student.textContent = 'Student: ' + (session.student || 'Student');
            time.textContent = session.time;
            li.append(name, student, time);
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
            const updatedRoot = html.getElementById('pt-dashboard');
            const updatedData = html.getElementById('pt-alarm-data');
            if (!updatedRoot || !updatedData || updatedRoot.dataset.tutorId !== root.dataset.tutorId) {
                if (response.redirected) {
                    alive = false;
                    dismiss(false);
                    feedback.textContent = 'Session expired. Sign in again for tutoring reminders.';
                }
                return;
            }
            sessions = parseSessions(updatedData);
            const freshBell = html.getElementById('pt-notification-button');
            if (bell && freshBell) {
                const sourceCount = freshBell.querySelector('.pn-count');
                const targetCount = bell.querySelector('.pn-count');
                if (sourceCount && targetCount) {
                    targetCount.textContent = sourceCount.textContent;
                    targetCount.classList.toggle('is-empty', sourceCount.classList.contains('is-empty'));
                }
                bell.setAttribute('aria-label', freshBell.getAttribute('aria-label') || 'Notifications');
            }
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
    view.addEventListener('click', function (event) {
        const rendered = Array.from(root.querySelectorAll('.pt-request[data-booking-id]'));
        const needsRefresh = current && current.kind !== 'test' && current.sessions.some(session =>
            !rendered.some(card => card.dataset.bookingId === String(session.id) && card.dataset.status === 'Confirmed')
        );
        dismiss();
        if (needsRefresh) {
            event.preventDefault();
            window.location.hash = 'pt-sessions';
            window.location.reload();
        }
    });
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
