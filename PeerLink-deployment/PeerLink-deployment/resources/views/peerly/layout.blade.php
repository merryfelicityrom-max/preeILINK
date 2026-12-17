<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') | PeerLink</title>
    @verbatim
    <style>
        :root {
            --forest: #102d2a;
            --green: #126352;
            --green-hover: #0e5144;
            --lime: #dcf293;
            --background: #f3f6f5;
            --white: #fff;
            --text: #102d2a;
            --muted: #536d66;
            --border: #d6dddb;
            --soft: #e8f1ed;
            --radius: 15px;
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--background); color: var(--text); font: 15px/1.55 system-ui, -apple-system, 'Segoe UI', sans-serif; }
        a { color: var(--green); text-decoration: none; }
        a:hover { text-decoration: underline; }
        h1,h2,h3,p { margin: 0 0 12px; }
        h1 { font-size: 34px; letter-spacing: -.035em; line-height: 1.18; }
        h2 { font-size: 22px; letter-spacing: -.025em; }
        h3 { font-size: 18px; }
        .muted, .help { color: var(--muted); }
        .small, .help { font-size: 12px; }
        .eyebrow { font-size: 11px; font-weight: 750; letter-spacing: .08em; text-transform: uppercase; color: var(--green); margin-bottom: 10px; }
        .shell { display: flex; min-height: 100vh; }
        aside { width: 245px; flex: none; background: var(--forest); color: white; padding: 28px 18px; display: flex; flex-direction: column; gap: 23px; }
        .brand { display: inline-flex; align-items: center; gap: 11px; font-size: 26px; font-weight: 800; letter-spacing: -.04em; color: var(--forest); }
        .brand:hover { text-decoration: none; }
        .logo { display: grid; place-items: center; background: var(--lime); color: var(--forest); width: 42px; height: 42px; border-radius: 12px; font-size: 23px; flex: none; }
        .brand small { display: block; color: var(--muted); font-size: 9px; letter-spacing: .08em; font-weight: 600; }
        aside .brand { color: white; }
        aside .brand small { color: #b8cdc5; }
        aside .eyebrow { color: #b8cdc5; padding-left: 12px; margin: 0; }
        .nav { display: grid; gap: 6px; }
        .nav a, .nav button { padding: 12px 14px; border-radius: 8px; color: #c5d8d0; background: transparent; border: 1px solid transparent; text-align: left; font: 600 14px/1.5 system-ui,sans-serif; cursor: pointer; }
        .nav a:hover,.nav a.active,.nav button:hover { background: #20433c; color: var(--lime); border-color: #35564f; text-decoration: none; }
        .nav a.active { box-shadow: inset 3px 0 var(--lime); }
        .bottom { margin-top: auto; }
        .nav form button { width: 100%; }
        .workspace { flex: 1; min-width: 0; }
        .topbar { background: var(--white); border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 17px 32px; }
        .user { display: flex; align-items: center; gap: 10px; }
        .avatar { display: grid; place-items: center; width: 42px; height: 42px; flex: none; border-radius: 50%; background: var(--lime); color: var(--forest); font-weight: 750; }
        .avatar.big { width: 60px; height: 60px; font-size: 21px; }
        main { max-width: 1250px; margin: auto; padding: 30px 32px 50px; }
        .hero { background: var(--forest); color: white; padding: 32px; border-radius: 20px; margin-bottom: 26px; }
        .hero .eyebrow { color: var(--lime); }
        .hero .muted { color: #b5ccc4; }
        .hero h1,.hero h2 { color: white; }
        .hero .btn.secondary { background: transparent; color: var(--lime); border-color: #719086; }
        .hero .btn.secondary:hover { background: #24463f; }
        .hero .btn:not(.secondary):not(.danger) { background: var(--lime); color: var(--forest); border-color: var(--lime); }
        .hero .btn:not(.secondary):not(.danger):hover { background: #e8f8b7; }
        .card { background: white; border: 1px solid var(--border); border-radius: var(--radius); padding: 24px; margin-bottom: 18px; min-width: 0; }
        .grid { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 18px; }
        .grid.two { grid-template-columns: repeat(2,minmax(0,1fr)); }
        .number { font-size: 32px; font-weight: 750; letter-spacing: -.04em; }
        .btn { display: inline-flex; justify-content: center; align-items: center; background: var(--green); color: white; border: 1px solid var(--green); border-radius: 9px; padding: 11px 17px; font: 650 13px/1.5 system-ui,sans-serif; cursor: pointer; text-align: center; }
        .btn:hover { background: var(--green-hover); text-decoration: none; }
        .btn.secondary { background: white; color: var(--green); border-color: #b9cdc4; }
        .btn.secondary:hover { background: var(--soft); }
        .btn.danger { background: white; color: #a52323; border-color: #edbcbc; }
        .btn.danger:hover { background: #fff0f0; }
        .btn.tiny { padding: 6px 10px; font-size: 12px; }
        .row { display: flex; align-items: center; flex-wrap: wrap; gap: 12px; }
        .between { justify-content: space-between; }
        .field { margin-bottom: 15px; }
        label { display: block; margin: 0 0 6px; font-size: 13px; font-weight: 650; }
        input,select,textarea { width: 100%; padding: 12px; border: 1px solid #cbd8d2; border-radius: 9px; background: white; color: var(--text); font: inherit; font-size: 14px; }
        textarea { resize: vertical; }
        :focus-visible { outline: 3px solid #79a996; outline-offset: 2px; }
        .tablewrap { overflow: auto; }
        table { width: 100%; min-width: 600px; border-collapse: collapse; text-align: left; }
        th,td { padding: 12px 9px; border-bottom: 1px solid #e2eae6; vertical-align: middle; }
        th { color: var(--muted); font-size: 11px; text-transform: uppercase; letter-spacing: .06em; }
        td { font-size: 13px; }
        .tag { display: inline-block; border-radius: 7px; padding: 5px 9px; background: var(--soft); color: var(--green); font-size: 12px; font-weight: 650; }
        .tag.pending { background: #fff2d8; color: #80500c; }
        .tag.confirmed,.tag.completed,.tag.verified { background: #e4f3e7; color: #215e3b; }
        .tag.cancelled { background: #edf0ee; color: #53635d; }
        .notice { padding: 14px 18px; background: #e5f3e8; border: 1px solid #c4dfcd; color: #205d39; border-radius: 10px; margin-bottom: 18px; }
        .notice.error { background: #fff0f0; color: #a51c1c; border-color: #f5c9c9; }
        .notice ul { margin: 0; padding-left: 18px; }
        .empty { text-align: center; padding: 30px 12px; color: var(--muted); }
        .inline { display: inline-block; margin: 2px; }
        .spaced { margin-top: 18px; }
        .nowrap { white-space: nowrap; }
        .auth { max-width: 1240px; padding: 36px 48px 60px; }
        .auth .brand { margin-bottom: 32px; }
        .auth-hero { min-height: 285px; padding: 42px; display: flex; flex-direction: column; justify-content: flex-start; }
        .auth-hero h1 { font-size: clamp(36px,5vw,60px); margin: 8px 0 16px; letter-spacing: -.04em; }
        .auth-hero .muted { font-size: 17px; }
        .role-title { margin: 0 0 16px; }
        .role-grid { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: clamp(18px,5vw,72px); }
        .role-card { display: flex; flex-direction: column; align-items: flex-start; min-height: 200px; padding: 24px; }
        .role-card p { flex: 1; margin-bottom: 16px; }
        .role-card .btn { width: 100%; }
        .role-card.selected { border-color: var(--green); }
        .account-panel { max-width: 480px; margin: 44px auto 0; scroll-margin-top: 25px; }
        .account-panel .btn { width: 100%; }
        .account-panel .card { padding: 28px; }
        @media (max-width: 900px) {
            aside { width: 190px; padding: 20px 12px; }
            .topbar,main { padding: 20px; }
            .grid { grid-template-columns: repeat(2,minmax(0,1fr)); }
            .auth { padding: 26px; }
            .role-grid { gap: 14px; }
        }
        @media (max-width: 650px) {
            .shell { display: block; }
            aside { width: auto; gap: 9px; padding: 15px; }
            .nav { display: flex; flex-wrap: wrap; gap: 3px; }
            .nav a,.nav button { padding: 8px 10px; font-size: 12px; }
            .bottom { margin-top: 0; }
            .topbar { padding: 12px 15px; }
            .grid,.grid.two,.role-grid { grid-template-columns: 1fr; }
            main,.auth { padding: 18px; }
            .hero,.card,.account-panel .card { padding: 21px; }
            .auth-hero { min-height: 230px; }
            .role-card { min-height: auto; margin-bottom: 0; }
            h1 { font-size: 27px; }
            .account-panel { margin-top: 26px; }
        }
        @media (prefers-reduced-motion: no-preference) { html { scroll-behavior: smooth; } }
        /* Shared workspace styling for student, admin, registrar and peer tutor. */
        .uniform-shell { background: #f3f6f5; }
        .uniform-shell > aside { width: 210px; padding: 22px 16px; gap: 16px; }
        .uniform-shell > aside .brand { font-size: 23px; gap: 10px; letter-spacing: -.02em; }
        .uniform-shell > aside .logo { width: 36px; height: 36px; font-size: 20px; border-radius: 10px; }
        .uniform-shell > aside .eyebrow { padding: 12px 10px 0; color: #a8c6be; font-size: 11px; }
        .uniform-shell > aside .nav { gap: 6px; }
        .uniform-shell > aside .nav a, .uniform-shell > aside .nav button { display: flex; align-items: center; gap: 10px; min-height: 42px; padding: 9px 12px; font-size: 14px; font-weight: 600; }
        .uniform-shell > aside .nav a.active { background: #254740; color: #dcf293; box-shadow: inset 3px 0 #dcf293; }
        .uniform-shell > aside .nav svg { width: 18px; height: 18px; flex-shrink: 0; }
        .uniform-shell > aside .bottom { margin-top: auto; }
        .uniform-shell > .workspace { min-width: 0; }
        .uniform-shell > .workspace > .topbar { min-height: 58px; padding: 10px 24px; gap: 12px; }
        .uniform-shell > .workspace > .topbar .avatar { width: 34px; height: 34px; }
        .uniform-shell > .workspace > .topbar .user { min-width: 0; }
        .uniform-shell > .workspace > .topbar > .small { min-width: 0; overflow-wrap: anywhere; }
        .uniform-shell > aside .nav form { margin: 0; }
        .uniform-shell > .workspace > .topbar .user strong { overflow-wrap: anywhere; }
        .uniform-shell > .workspace > main { max-width: 1400px; width: 100%; padding: 20px 24px 30px; }
        .uniform-shell main h1 { font-size: clamp(25px, 2.5vw, 32px); line-height: 1.2; }
        .uniform-shell main h2 { font-size: 18px; }
        .uniform-shell main .card { border-radius: 12px; }
        @media (min-width: 901px) {
            .uniform-shell > aside { position: sticky; top: 0; height: 100vh; height: 100dvh; overflow-y: auto; }
        }
        @media (max-width: 900px) {
            .uniform-shell > aside { width: 180px; padding: 18px 12px; }
            .uniform-shell > .workspace > main { padding: 16px; }
            .uniform-shell > .workspace > .topbar { padding: 10px 16px; }
        }
        @media (max-width: 650px) {
            .uniform-shell > aside { width: auto; padding: 14px; gap: 8px; }
            .uniform-shell > aside .eyebrow { padding: 4px 0 0; }
            .uniform-shell > aside .nav { gap: 5px; }
            .uniform-shell > aside .nav a, .uniform-shell > aside .nav button { min-height: 36px; font-size: 12px; padding: 7px 9px; }
            .uniform-shell > aside .bottom { margin-top: 0; }
            .uniform-shell > .workspace > main { padding: 14px; }
            .uniform-shell > .workspace > .topbar { min-height: 52px; flex-wrap: wrap; gap: 8px; }
        }

        /* Simple Find Tutors page; other workspaces unchanged. */

        .directory-shell main > .eyebrow { display: none; }
        .directory-shell main p { margin-bottom: 10px; }
        .directory-shell main .card:has(select) { padding: 14px 16px; margin-bottom: 17px; border-radius: 12px; }
        .directory-shell main form:has(select) { margin: 0; }
        .directory-shell main form:has(select) .grid { gap: 10px; }
        .directory-shell main form:has(select) .field { margin-bottom: 8px; min-width: 0; }
        .directory-shell main form:has(select) label { font-size: 12px; margin-bottom: 4px; }
        .directory-shell main form:has(select) input,
        .directory-shell main form:has(select) select { min-height: 38px; padding: 8px 10px; font-size: 13px; }
        .directory-shell main form:has(select) .btn { min-height: 34px; padding: 7px 13px; }
        .directory-shell main form:has(select) .row { gap: 8px; }
        .directory-shell main form:has(select) .spaced { margin-top: 8px; }
        .directory-shell main .grid:has(> .pl-simple-tutor, > .pl-tutor-card) { grid-template-columns: repeat(3,minmax(0,1fr)); gap: 12px; align-items: stretch; }
        @media (max-width: 1050px) {
            .directory-shell main .grid:has(> .pl-simple-tutor, > .pl-tutor-card) { grid-template-columns: repeat(2,minmax(0,1fr)); }
        }
        
        @media (max-width: 650px) {

            .directory-shell main .card:has(select) { padding: 12px; }
            .directory-shell main .grid:has(> .pl-simple-tutor, > .pl-tutor-card) { grid-template-columns: 1fr; }
        }
    </style>
    @endverbatim
</head>
<body>
@auth
    @php
        $role = auth()->user()->peerly_role;
        $isStudent = $role === 'student';
        $isUniformWorkspace = in_array($role, ['student', 'admin', 'registrar', 'tutor'], true);
        $roleLabel = $role === 'tutor' ? 'Peer Tutor' : ucfirst($role);
        $isTutorDirectory = $role === 'student' && request()->routeIs('find.tutors');
    @endphp
    <div class="shell {{ $isUniformWorkspace ? 'uniform-shell' : '' }} {{ $isStudent ? 'student-shell' : '' }} {{ $isTutorDirectory ? 'directory-shell' : '' }}">
        <aside>
            <a class="brand" href="{{ route('dashboard') }}">
                <span class="logo">P</span>
                <span>
                    PeerLink
                    @if(!$isUniformWorkspace)
                        <small>NORTHBRIDGE UNIVERSITY</small>
                    @endif
                </span>
            </a>
            <div class="eyebrow">{{ $isUniformWorkspace ? $roleLabel : $roleLabel.' workspace' }}</div>
            <nav class="nav" aria-label="Workspace navigation">
                @if($role === 'student')
                    <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg><span>Dashboard</span></a>
                    <a class="{{ request()->routeIs('find.tutors','tutor.profile','sessions.create') ? 'active' : '' }}" href="{{ route('find.tutors') }}" @if(request()->routeIs('find.tutors')) aria-current="page" @endif><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="7" r="4"/><path d="M2 21v-2a4 4 0 0 1 4-4h6a4 4 0 0 1 4 4v2M17 3a4 4 0 0 1 0 8M19 15a4 4 0 0 1 3 4v2"/></svg><span>Find Tutors</span></a>
                    <a class="{{ request()->routeIs('sessions.index') ? 'active' : '' }}" href="{{ route('sessions.index') }}" @if(request()->routeIs('sessions.index')) aria-current="page" @endif><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 11h18"/></svg><span>My Sessions</span></a>
                @elseif($role === 'tutor')
                    <a class="{{ request()->routeIs('peer-tutor.dashboard') ? 'active' : '' }}" href="{{ route('peer-tutor.dashboard') }}" data-pt-nav="dashboard" @if(request()->routeIs('peer-tutor.dashboard')) aria-current="page" @endif><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg><span>Dashboard</span></a>
                    <a href="{{ route('peer-tutor.dashboard') }}#pt-sessions" data-pt-nav="sessions"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 11h18"/></svg><span>My Sessions</span></a>
                    <a href="{{ route('peer-tutor.dashboard') }}#pt-profile" data-pt-nav="profile"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="7" r="4"/><path d="M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2"/></svg><span>My Profile</span></a>
                @elseif($role === 'admin')
                    <a class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg><span>Admin Dashboard</span></a>
                    <a class="{{ request()->routeIs('registrar.dashboard') ? 'active' : '' }}" href="{{ route('registrar.dashboard') }}" @if(request()->routeIs('registrar.dashboard')) aria-current="page" @endif><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2h6v2M9 10h6M9 14h6M9 18h4"/></svg><span>Student Registry</span></a>
                @elseif($role === 'registrar')
                    <a class="{{ request()->routeIs('registrar.dashboard') ? 'active' : '' }}" href="{{ route('registrar.dashboard') }}" @if(request()->routeIs('registrar.dashboard')) aria-current="page" @endif><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2h6v2M9 10h6M9 14h6M9 18h4"/></svg><span>Student Registry</span></a>
                @endif
            </nav>
            <div class="bottom nav">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit">
                        @if($isUniformWorkspace)
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/></svg>
                            <span>Sign Out</span>
                        @else
                            Sign Out ↗
                        @endif
                    </button>
                </form>
            </div>
        </aside>
        <div class="workspace">
            <header class="topbar">
                <span class="muted small">{{ $roleLabel }} Workspace / @yield('title', 'Dashboard')</span>
                <div class="user">
                    <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    <div><strong>{{ auth()->user()->name }}</strong><div class="muted small">{{ $roleLabel }}</div></div>
                </div>
            </header>
            <main>
@else
    <main class="auth">
        <a class="brand" href="{{ route('login') }}"><span class="logo">P</span><span>PeerLink</span></a>
@endauth
    @if(session('success'))
        <div class="notice" role="status">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="notice error" role="alert"><ul>
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul></div>
    @endif
    @yield('content')
    </main>
@auth
        </div>
    </div>
@endauth
</body>
</html>
