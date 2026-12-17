@extends('peerly.layout')

@section('title', ($register ?? request()->routeIs('register')) ? 'Register' : 'Login')

@section('content')
@php
    $register = (bool) ($register ?? request()->routeIs('register'));
    $roles = [
        'student' => ['Student', 'Find a peer tutor and book a session that works for you.', 'Continue as student', 'M2 9l10-5 10 5-10 5L2 9zm4 2v5c3 3 9 3 12 0v-5m4-2v7'],
        'admin' => ['Administrator', 'Manage tutors, requests, and completed sessions.', 'Continue as admin', 'M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11zm-3-10 2 2 4-4'],
        'registrar' => ['Registrar', 'Review registrations and verify enrollment records.', 'Continue as registrar', 'M8 4H5v17h14V4h-3M9 3h6v4H9zM8 12h8M8 16h8'],
        'tutor' => ['Peer Tutor', 'Guide students and manage your tutoring sessions.', 'Continue as peer tutor', 'M12 6C9 3 5 3 2 4v15c4-1 7-1 10 2 3-3 6-3 10-2V4c-3-1-7-1-10 2zm0 0v15'],
    ];
    $requestedRole = old('role', request()->query('role'));
    $chosenRole = $register ? 'student' : (is_string($requestedRole) && isset($roles[$requestedRole]) ? $requestedRole : null);
    $defaultEmails = [];
@endphp

@verbatim
<style>
    #peer-auth, #peer-auth * { box-sizing: border-box; }
    #peer-auth {
        --ink: #183a33; --muted: #536b63; --green: #17624f;
        --line: #dce7e1; --paper: #f5f8f5;
        font-family: 'Inter', 'Segoe UI', Arial, sans-serif;
        color: var(--ink); line-height: 1.5;
    }
    #peer-auth button, #peer-auth input { font-family: inherit; }
    #peer-auth .pa-home {
        max-width: 1240px; margin: 24px auto; padding: 12px;
        background: #fff; border: 1px solid var(--line); border-radius: 28px;
        box-shadow: 0 20px 65px #173e3210;
    }
    #peer-auth .pa-shell { display: grid; grid-template-columns: minmax(0, .86fr) minmax(0, 1.14fr); gap: 12px; }
    #peer-auth .pa-hero, #peer-auth .pa-side {
        position: relative; isolation: isolate; overflow: hidden;
        display: flex; flex-direction: column; justify-content: space-between;
        gap: 36px; min-width: 0; padding: clamp(28px, 4.2vw, 56px);
        background: radial-gradient(ellipse at 100% 0%, #347e64 0%, transparent 60%), linear-gradient(145deg, #123b32, #1b604c);
        color: #fff;
    }
    #peer-auth .pa-hero { border-radius: 20px; min-height: 565px; }
    #peer-auth .pa-hero::after, #peer-auth .pa-side::after {
        content: ''; position: absolute; z-index: -1; width: 340px; height: 340px;
        right: -170px; bottom: -160px; border: 1px solid #b8decb35; border-radius: 50%;
        box-shadow: 0 0 0 40px #b8decb0b, 0 0 0 80px #b8decb09;
        pointer-events: none;
    }
    #peer-auth .pa-brand { display: flex; align-items: center; gap: 11px; font-size: 23px; font-weight: 750; letter-spacing: -.7px; color: #fff; }
    #peer-auth .pa-mark { display: inline-grid; place-items: center; width: 40px; height: 40px; border: 1px solid #ffffff50; background: #ffffff16; border-radius: 12px; flex-shrink: 0; }
    #peer-auth .pa-mark svg { width: 24px; height: 24px; }
    #peer-auth .pa-kicker { color: #356e5e; font-size: 11px; font-weight: 750; letter-spacing: 1.8px; text-transform: uppercase; }
    #peer-auth .pa-hero .pa-kicker, #peer-auth .pa-side .pa-kicker { color: #d0e9db; }
    #peer-auth .pa-hero h1, #peer-auth .pa-side h2 {
        font-size: clamp(37px, 4vw, 58px); line-height: 1.06; letter-spacing: -2px;
        margin: 18px 0; color: #fff; font-weight: 730;
    }
    #peer-auth .pa-accent { color: #c7e7c9; }
    #peer-auth .pa-hero p, #peer-auth .pa-side p { color: #e0eee5; font-size: 15px; line-height: 1.75; margin: 0; max-width: 400px; }
    #peer-auth .pa-art { display: block; width: min(100%, 300px); height: auto; margin: 0 auto; }
    #peer-auth .pa-side-foot { display: flex; align-items: center; gap: 9px; color: #d1e7da; font-size: 12px; }
    #peer-auth .pa-side-foot svg { flex-shrink: 0; }
    #peer-auth .pa-roles { display: flex; flex-direction: column; justify-content: center; padding: clamp(24px, 3vw, 42px); min-width: 0; }
    #peer-auth .pa-section-title { font-size: clamp(26px, 2.6vw, 34px); line-height: 1.2; letter-spacing: -1px; margin: 9px 0; color: var(--ink); }
    #peer-auth .pa-sub { color: var(--muted); font-size: 14px; line-height: 1.65; margin: 0; }
    #peer-auth .pa-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin-top: 25px; }
    #peer-auth .pa-card { display: flex; flex-direction: column; align-items: flex-start; width: 100%; min-width: 0; padding: 20px; text-align: left; background: #fff; color: var(--ink); border: 1px solid var(--line); border-radius: 16px; cursor: pointer; font: inherit; box-shadow: 0 3px 8px #173e3205; transition: transform .2s, border-color .2s, box-shadow .2s, background .2s; }
    #peer-auth .pa-card:hover { transform: translateY(-3px); border-color: #79aa94; background: #f9fcf9; box-shadow: 0 10px 22px #173e3210; }
    #peer-auth .pa-icon { display: inline-grid; place-items: center; width: 48px; height: 48px; border-radius: 13px; background: #e7f2eb; color: var(--green); margin-bottom: 14px; flex-shrink: 0; }
    #peer-auth .pa-icon svg { width: 25px; height: 25px; }
    #peer-auth .pa-card[data-peer-role="admin"] .pa-icon { background: #edf0f7; color: #4a5b85; }
    #peer-auth .pa-card[data-peer-role="registrar"] .pa-icon { background: #f6f0e4; color: #84642f; }
    #peer-auth .pa-card[data-peer-role="tutor"] .pa-icon { background: #e9f1f1; color: #356b70; }
    #peer-auth .pa-role-name { font-size: 17px; font-weight: 730; margin-bottom: 6px; }
    #peer-auth .pa-role-desc { flex: 1; font-size: 13px; color: var(--muted); line-height: 1.6; }
    #peer-auth .pa-card-link { display: flex; justify-content: space-between; align-items: center; gap: 5px; width: 100%; border-top: 1px solid #e8eee9; margin-top: 18px; padding-top: 12px; font-size: 12px; color: var(--green); font-weight: 700; }
    #peer-auth .pa-card-link svg { flex: 0 0 17px; transition: transform .2s; }
    #peer-auth .pa-card:hover .pa-card-link svg { transform: translateX(3px); }
    #peer-auth .pa-note { color: var(--muted); font-size: 12px; margin: 22px 0 0; text-align: center; }

    /* Full-screen login */
    #peer-auth #loginModal { position: fixed; inset: 0; width: 100%; height: 100vh; height: 100dvh; max-width: none; max-height: none; margin: 0; padding: 0; border: 0; border-radius: 0; background: var(--paper); color: var(--ink); overflow: auto; }
    #peer-auth #loginModal:not([open]) { display: none; }
    #peer-auth #loginModal[open] { display: block; animation: paOpen .32s ease-out; }
    #peer-auth #loginModal::backdrop { background: #173e3260; }
    #peer-auth .pa-split { display: grid; grid-template-columns: minmax(0, 43%) minmax(0, 57%); min-height: 100%; }
    #peer-auth .pa-side { padding: clamp(34px, 5vw, 78px); }
    #peer-auth .pa-side h2 { font-size: clamp(36px, 4vw, 62px); }
    #peer-auth .pa-main { display: flex; flex-direction: column; padding: 78px clamp(24px, 5vw, 76px) 36px; min-width: 0; }
    #peer-auth .pa-close { position: fixed; right: 28px; top: 24px; z-index: 2; display: grid; place-items: center; width: 44px; height: 44px; padding: 0; border: 1px solid var(--line); border-radius: 50%; background: #fff; color: var(--green); cursor: pointer; box-shadow: 0 4px 12px #173e3208; }
    #peer-auth .pa-close:hover { background: #e7f2ec; }
    #peer-auth .pa-formbox { width: 100%; max-width: 470px; margin: auto; padding: clamp(24px, 3vw, 42px); background: #fff; border: 1px solid var(--line); border-radius: 24px; box-shadow: 0 18px 55px #173e320a; }
    #peer-auth .pa-formbox .pa-icon { margin-bottom: 15px; width: 54px; height: 54px; }
    #peer-auth .pa-formbox h2 { font-size: clamp(27px, 3vw, 36px); letter-spacing: -1.1px; color: var(--ink); margin: 9px 0; line-height: 1.2; }
    #peer-auth .pa-form { margin-top: 25px; }
    #peer-auth .pa-field { margin-bottom: 17px; }
    #peer-auth .pa-field label { display: block; font-size: 13px; font-weight: 650; color: var(--ink); margin-bottom: 7px; }
    #peer-auth .pa-field input:not([type=checkbox]) { display: block; width: 100%; min-height: 47px; padding: 12px 14px; border: 1px solid #cedbd3; border-radius: 10px; background: #fafcfb; color: var(--ink); font: inherit; font-size: 14px; transition: border-color .15s, box-shadow .15s; }
    #peer-auth .pa-field input::placeholder { color: #6f8077; }
    #peer-auth .pa-field input:focus { border-color: #397765; outline: 3px solid #dcece4; background: #fff; }
    #peer-auth .pa-check { display: flex; align-items: center; gap: 8px; color: var(--muted); font-size: 13px; cursor: pointer; margin: 0 0 22px; }
    #peer-auth .pa-check input { width: 16px; height: 16px; accent-color: var(--green); margin: 0; }
    #peer-auth .pa-submit { display: block; width: 100%; min-height: 48px; border: 0; padding: 13px; border-radius: 10px; background: var(--green); color: #fff; font: inherit; font-weight: 700; font-size: 14px; cursor: pointer; box-shadow: 0 6px 14px #17624f20; }
    #peer-auth .pa-submit:hover { background: #104b3c; }
    #peer-auth .pa-footer { text-align: center; margin-top: 22px; color: var(--muted); font-size: 13px; }
    #peer-auth .pa-footer a { color: var(--green); font-weight: 700; text-decoration: underline; text-underline-offset: 3px; }
    #peer-auth .pa-back { display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; margin: 20px auto 0; padding: 15px 8px 0; border: 0; border-top: 1px solid #e5ece6; background: transparent; color: var(--green); font: inherit; font-weight: 650; font-size: 13px; cursor: pointer; }
    #peer-auth .pa-error { background: #fff0ef; color: #9d302c; padding: 12px 16px; border: 1px solid #f1c9c4; border-radius: 9px; margin: 15px 0; font-size: 13px; }
    #peer-auth .pa-error ul { margin: 0; padding-left: 18px; }
    #peer-auth button:focus-visible, #peer-auth a:focus-visible { outline: 3px solid #397765; outline-offset: 3px; }
    @keyframes paOpen { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    @media (max-width: 1050px) { #peer-auth .pa-shell { grid-template-columns: minmax(0, .85fr) minmax(0, 1.15fr); } #peer-auth .pa-roles { padding: 20px; } #peer-auth .pa-card { padding: 15px; } }
    @media (max-width: 850px) { #peer-auth .pa-shell { grid-template-columns: 1fr; } #peer-auth .pa-hero { min-height: 0; gap: 24px; } #peer-auth .pa-hero .pa-art { display: none; } #peer-auth .pa-roles { padding: 26px; } }
    @media (max-width: 720px) { #peer-auth .pa-split { grid-template-columns: 1fr; } #peer-auth .pa-side { display: none; } #peer-auth .pa-main { min-height: 100vh; min-height: 100dvh; padding: 76px 18px 26px; } #peer-auth .pa-close { right: 16px; top: 16px; } }
    @media (max-width: 480px) { #peer-auth .pa-home { margin: 8px auto; padding: 7px; border-radius: 20px; } #peer-auth .pa-hero { padding: 27px 22px; border-radius: 14px; } #peer-auth .pa-roles { padding: 20px 12px; } #peer-auth .pa-grid { grid-template-columns: 1fr; } #peer-auth .pa-card { padding: 20px; } }
    @media (prefers-reduced-motion: reduce) { #peer-auth #loginModal[open] { animation: none; } #peer-auth .pa-card, #peer-auth .pa-card-link svg { transition: none; } }

    /* Interactive account walkthrough */
    #peer-auth .pa-help { display: inline-flex; align-items: center; justify-content: center; gap: 8px; align-self: center; padding: 10px 16px; margin-top: 20px; border: 1px solid var(--line); border-radius: 10px; background: #f5f8f5; color: var(--green); font: inherit; font-size: 13px; font-weight: 700; cursor: pointer; }
    #peer-auth .pa-help:hover { background: #e7f2eb; border-color: #79aa94; }
    #peer-auth .pa-formbox .pa-help { display: flex; width: 100%; }
    #peer-auth #peerGuide { position: fixed; inset: 0; width: min(620px, calc(100% - 28px)); max-width: none; max-height: calc(100% - 28px); margin: auto; padding: 0; border: 1px solid var(--line); border-radius: 24px; background: #fff; color: var(--ink); overflow: auto; box-shadow: 0 24px 80px #123b3240; }
    #peer-auth #peerGuide:not([open]) { display: none; }
    #peer-auth #peerGuide[open] { display: block; animation: paOpen .25s ease-out; }
    #peer-auth #peerGuide::backdrop { background: #123b3280; backdrop-filter: blur(4px); }
    #peer-auth .pg-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; padding: 25px 28px; background: linear-gradient(135deg,#123b32,#1b604c); color: #fff; }
    #peer-auth .pg-header h2 { margin: 5px 0; color: #fff; font-size: clamp(21px,4vw,28px); line-height: 1.2; }
    #peer-auth .pg-header p { margin: 5px 0 0; font-size: 13px; color: #d1e7da; }
    #peer-auth .pg-close { flex: 0 0 38px; height: 38px; display: grid; place-items: center; border: 1px solid #ffffff55; border-radius: 10px; background: #ffffff15; color: #fff; cursor: pointer; padding: 0; }
    #peer-auth .pg-body { padding: 24px 28px 28px; }
    #peer-auth .pg-label { display: block; font-size: 12px; font-weight: 700; color: var(--muted); margin-bottom: 9px; }
    #peer-auth .pg-roles { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 9px; }
    #peer-auth .pg-role { display: flex; align-items: center; gap: 9px; padding: 12px; border: 1px solid var(--line); border-radius: 10px; background: #fff; color: var(--ink); text-align: left; font: inherit; font-size: 13px; font-weight: 650; cursor: pointer; }
    #peer-auth .pg-role svg { flex: 0 0 20px; }
    #peer-auth .pg-role[aria-pressed="true"] { background: #e7f2eb; border-color: #397765; color: #104b3c; }
    #peer-auth .pg-meta { display: flex; justify-content: space-between; gap: 8px; margin-top: 23px; font-size: 12px; color: var(--muted); font-weight: 650; }
    #peer-auth .pg-progress { display: grid; grid-template-columns: repeat(4,1fr); gap: 6px; margin: 9px 0 17px; }
    #peer-auth .pg-progress span { height: 5px; border-radius: 10px; background: #dce7e1; }
    #peer-auth .pg-progress span.active { background: var(--green); }
    #peer-auth .pg-step { min-height: 155px; padding: 20px; background: #f5f8f5; border: 1px solid var(--line); border-radius: 15px; }
    #peer-auth .pg-step h3 { color: var(--ink); font-size: 20px; margin: 7px 0; }
    #peer-auth .pg-step p { color: var(--muted); font-size: 14px; line-height: 1.65; margin: 0; }
    #peer-auth .pg-controls { display: flex; justify-content: space-between; gap: 10px; margin-top: 21px; }
    #peer-auth .pg-nav { display: inline-flex; align-items: center; justify-content: center; gap: 7px; min-height: 42px; padding: 10px 18px; border-radius: 10px; border: 1px solid var(--line); background: #fff; color: var(--green); font: inherit; font-size: 13px; font-weight: 700; cursor: pointer; }
    #peer-auth .pg-nav.primary { background: var(--green); border-color: var(--green); color: #fff; }
    #peer-auth .pg-nav:disabled { opacity: .45; cursor: not-allowed; }
    @media(max-width:480px) { #peer-auth .pg-body { padding: 18px; } #peer-auth .pg-header { padding: 20px 18px; } #peer-auth .pg-role { padding: 9px; font-size: 12px; } }
    @media(prefers-reduced-motion:reduce) { #peer-auth #peerGuide[open] { animation: none; } }

    /* Refined portal: four equal role cards, compact hero */
    #peer-auth .pa-home {
        max-width: 1320px; margin: 18px auto; padding: 0;
        background: transparent; border: 0; border-radius: 0; box-shadow: none;
    }
    #peer-auth .pa-shell { display: block; }
    #peer-auth .pa-hero {
        display: grid; grid-template-columns: minmax(0, 1fr) minmax(150px, .38fr);
        align-items: center; gap: 14px 32px; min-height: 0;
        padding: clamp(24px, 3.3vw, 44px); border-radius: 22px;
        background: radial-gradient(ellipse at 95% 10%, #31745e 0%, transparent 65%), #143e33;
    }
    #peer-auth .pa-hero .pa-brand { grid-column: 1 / -1; font-size: 20px; }
    #peer-auth .pa-hero .pa-mark { width: 35px; height: 35px; border-radius: 9px; }
    #peer-auth .pa-hero h1 { font-size: clamp(32px, 3.8vw, 52px); margin: 9px 0 12px; letter-spacing: -1.6px; }
    #peer-auth .pa-hero p { max-width: 610px; font-size: 15px; }
    #peer-auth .pa-hero .pa-art { width: min(100%, 300px); display: block; }
    #peer-auth .pa-hero .pa-side-foot { display: none; }
    #peer-auth .pa-roles { display: block; padding: 32px 0 0; }
    #peer-auth .pa-role-heading { text-align: center; }
    #peer-auth .pa-section-title { font-size: clamp(26px, 2.6vw, 34px); margin: 4px 0 7px; }
    #peer-auth .pa-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-top: 25px; align-items: stretch; }
    #peer-auth .pa-card { align-items: center; text-align: center; padding: 26px 19px 20px; min-height: 252px; border-radius: 18px; box-shadow: 0 5px 22px #173e3209; }
    #peer-auth .pa-card:hover { transform: translateY(-4px); background: #fff; box-shadow: 0 12px 30px #173e3217; }
    #peer-auth .pa-card .pa-icon { width: 60px; height: 60px; border-radius: 17px; margin-bottom: 16px; }
    #peer-auth .pa-card .pa-icon svg { width: 29px; height: 29px; }
    #peer-auth .pa-role-name { font-size: 20px; font-weight: 750; margin-bottom: 8px; }
    #peer-auth .pa-role-desc { font-size: 14px; max-width: 230px; }
    #peer-auth .pa-card-link { justify-content: center; gap: 9px; border: 0; margin-top: 22px; padding: 12px 10px; background: #edf5f0; border-radius: 9px; font-size: 13px; min-height: 44px; transition: background .2s, color .2s; }
    #peer-auth .pa-card:hover .pa-card-link { background: var(--green); color: #fff; }
    #peer-auth .pa-help-panel { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 17px 22px; margin-top: 20px; border: 1px solid var(--line); background: #f6f9f6; border-radius: 14px; }
    #peer-auth .pa-help-copy { text-align: left; }
    #peer-auth .pa-help-copy strong { display: block; font-size: 14px; color: var(--ink); }
    #peer-auth .pa-help-copy p { font-size: 13px; margin: 3px 0 0; color: var(--muted); }
    #peer-auth .pa-help-panel .pa-help { margin: 0; background: #fff; flex-shrink: 0; }
    #peer-auth .pa-note { margin: 18px 0 8px; }
    #peer-auth .pa-formbox { max-width: 470px; }
    @media (max-width: 1050px) {
        #peer-auth .pa-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        #peer-auth .pa-card { min-height: 224px; }
    }
    @media (max-width: 650px) {
        #peer-auth .pa-home { margin: 8px auto; }
        #peer-auth .pa-hero { grid-template-columns: 1fr; gap: 16px; padding: 24px; }
        #peer-auth .pa-hero .pa-art { display: none; }
        #peer-auth .pa-roles { padding-top: 25px; }
        #peer-auth .pa-help-panel { flex-direction: column; align-items: stretch; padding: 16px; }
        #peer-auth .pa-help-panel .pa-help { align-self: stretch; }
    }
    @media (max-width: 480px) { #peer-auth .pa-grid { grid-template-columns: 1fr; } }
    @media (prefers-reduced-motion: reduce) { #peer-auth .pa-card-link { transition: none; } #peer-auth .pa-card:hover { transform: none; } }


    /* Balanced full-screen authentication layout */
    #peer-auth #loginModal {
        width: 100vw; height: 100vh; height: 100dvh;
        max-width: none; max-height: none; overflow-x: hidden;
    }
    #peer-auth #loginModal .pa-split {
        display: grid; grid-template-columns: minmax(0, 40fr) minmax(0, 60fr);
        width: 100%; max-width: none; min-height: 100vh; min-height: 100dvh;
        margin: 0; padding: 0; gap: 0; align-items: stretch;
    }
    #peer-auth #loginModal .pa-side {
        position: relative; inset: auto; float: none; width: 100%; min-width: 0;
        max-width: none; height: auto; margin: 0; border: 0; border-radius: 0;
        padding: clamp(24px, 4vw, 64px); gap: clamp(18px, 4vh, 40px);
        justify-content: space-between; overflow-wrap: anywhere;
    }
    #peer-auth #loginModal .pa-side h2 {
        font-size: clamp(28px, 3.3vw, 50px); line-height: 1.12;
        letter-spacing: -1.4px; margin: 12px 0 16px; max-width: 470px;
    }
    #peer-auth #loginModal .pa-side p { font-size: 15px; line-height: 1.65; }
    #peer-auth #loginModal .pa-side .pa-art { width: min(100%, 260px); max-height: 130px; }
    #peer-auth #loginModal .pa-main {
        width: 100%; min-width: 0; max-width: none; margin: 0;
        display: flex; flex-direction: column; justify-content: center;
        padding: 48px clamp(20px, 4vw, 64px) 24px;
        background: radial-gradient(ellipse at 100% 0%, #e7f1e9, transparent 58%), #f5f8f5;
    }
    #peer-auth #loginModal .pa-formbox {
        width: 100%; max-width: 440px; margin: auto; flex-shrink: 0;
        padding: clamp(20px, 2.5vw, 32px); border-radius: 20px;
    }
    #peer-auth #loginModal .pa-formbox .pa-icon { width: 42px; height: 42px; margin-bottom: 9px; border-radius: 11px; }
    #peer-auth #loginModal .pa-formbox .pa-icon svg { width: 23px; height: 23px; }
    #peer-auth #loginModal .pa-formbox h2 { font-size: clamp(25px, 2.4vw, 32px); margin: 5px 0 7px; }
    #peer-auth #loginModal .pa-formbox .pa-sub { font-size: 13px; line-height: 1.45; }
    #peer-auth #loginModal .pa-form { margin: 18px 0 0; }
    #peer-auth #loginModal .pa-field { margin-bottom: 12px; }
    #peer-auth #loginModal .pa-field label { margin-bottom: 5px; }
    #peer-auth #loginModal .pa-field input:not([type=checkbox]) { min-height: 42px; padding: 10px 12px; }
    #peer-auth #loginModal .pa-check { margin: 0 0 14px; }
    #peer-auth #loginModal .pa-submit { min-height: 44px; padding: 11px; }
    #peer-auth #loginModal .pa-footer { margin-top: 14px; }
    #peer-auth #loginModal .pa-help { margin-top: 12px; padding: 8px 12px; }
    #peer-auth #loginModal .pa-back { margin: 10px auto 0; padding: 10px 8px 0; }
    #peer-auth #loginModal .pa-close { top: 12px; right: 16px; width: 36px; height: 36px; }
    @media (max-height: 680px) and (min-width: 761px) {
        #peer-auth #loginModal .pa-side { padding: 25px 30px; gap: 18px; }
        #peer-auth #loginModal .pa-side .pa-art { max-height: 95px; }
        #peer-auth #loginModal .pa-main { padding-top: 42px; padding-bottom: 16px; }
        #peer-auth #loginModal .pa-formbox { padding: 20px 26px; }
        #peer-auth #loginModal .pa-formbox .pa-icon { width: 36px; height: 36px; margin-bottom: 6px; }
        #peer-auth #loginModal .pa-form { margin-top: 12px; }
    }
    @media (max-width: 760px) {
        #peer-auth #loginModal .pa-split { grid-template-columns: minmax(0, 1fr); }
        #peer-auth #loginModal .pa-side { display: none; }
        #peer-auth #loginModal .pa-main { min-height: 100vh; min-height: 100dvh; padding: 56px 16px 22px; }
        #peer-auth #loginModal .pa-formbox { padding: 24px; }
    }


    /* Compact, top-aligned role selection page */
    #peer-auth .pa-home { margin: 8px auto 12px; }
    #peer-auth .pa-hero {
        grid-template-columns: auto minmax(0, 1fr) minmax(80px, 120px);
        gap: 16px 28px; padding: 18px 26px; min-height: 0;
        border-radius: 18px;
    }
    #peer-auth .pa-hero .pa-brand { grid-column: auto; align-self: center; white-space: nowrap; }
    #peer-auth .pa-hero h1 { font-size: clamp(23px, 2.5vw, 34px); line-height: 1.15; margin: 5px 0; letter-spacing: -.8px; }
    #peer-auth .pa-hero p { font-size: 13px; line-height: 1.45; }
    #peer-auth .pa-hero .pa-art { width: 100%; max-height: 76px; }
    #peer-auth .pa-roles { padding: 16px 0 0; }
    #peer-auth .pa-section-title { font-size: clamp(23px, 2.3vw, 30px); margin: 3px 0 4px; }
    #peer-auth .pa-role-heading .pa-sub { font-size: 13px; }
    #peer-auth .pa-help-panel { margin: 12px 0 0; padding: 9px 14px; border-radius: 11px; }
    #peer-auth .pa-help-copy p { margin: 1px 0 0; font-size: 12px; }
    #peer-auth .pa-help-panel .pa-help { padding: 8px 12px; font-size: 12px; }
    #peer-auth .pa-grid { margin-top: 12px; gap: 14px; }
    #peer-auth .pa-card { padding: 16px 14px 14px; min-height: 0; border-radius: 15px; }
    #peer-auth .pa-card .pa-icon { width: 44px; height: 44px; border-radius: 12px; margin-bottom: 8px; }
    #peer-auth .pa-card .pa-icon svg { width: 24px; height: 24px; }
    #peer-auth .pa-role-name { font-size: 17px; margin-bottom: 5px; }
    #peer-auth .pa-role-desc { font-size: 13px; line-height: 1.45; }
    #peer-auth .pa-card-link { margin-top: 12px; min-height: 36px; padding: 8px; font-size: 12px; }
    #peer-auth .pa-note { margin: 12px 0 0; }
    @media (min-width: 1051px) and (max-height: 680px) {
        #peer-auth .pa-hero { padding: 12px 22px; }
        #peer-auth .pa-hero .pa-art { max-height: 60px; }
        #peer-auth .pa-roles { padding-top: 10px; }
        #peer-auth .pa-card { padding: 12px; }
        #peer-auth .pa-card .pa-icon { width: 38px; height: 38px; }
        #peer-auth .pa-help-panel { margin-top: 8px; }
        #peer-auth .pa-grid { margin-top: 9px; }
    }
    @media (max-width: 850px) {
        #peer-auth .pa-hero { grid-template-columns: minmax(0, 1fr); gap: 10px; padding: 20px; }
        #peer-auth .pa-hero .pa-art { display: none; }
    }
    @media (max-width: 650px) {
        #peer-auth .pa-help-panel { align-items: stretch; gap: 8px; padding: 12px; }
    }

</style>
@endverbatim

<div id="peer-auth">
    <section class="pa-home">
        <div class="pa-shell">
            <header class="pa-hero">
                <div class="pa-brand"><span class="pa-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 6C9 3 5 3 2 4v15c4-1 7-1 10 2 3-3 6-3 10-2V4c-3-1-7-1-10 2zm0 0v15"/></svg></span> PeerLink</div>
                <div>
                    <div class="pa-kicker">Peer tutoring workspace</div>
                    <h1>Learn together. <span class="pa-accent">Grow together.</span></h1>
                    <p>Connect with peers, book tutoring sessions, and take the next step in your learning journey.</p>
                </div>
                <svg class="pa-art" viewBox="0 0 320 150" fill="none" aria-hidden="true">
                    <path d="M160 26v99M41 75h238" stroke="#9fcbb4" stroke-opacity=".23" stroke-dasharray="4 7"/>
                    <circle cx="160" cy="75" r="62" stroke="#b5dfc5" stroke-opacity=".24"/>
                    <circle cx="160" cy="75" r="74" stroke="#b5dfc5" stroke-opacity=".12"/>
                    <path d="M160 75 69 37M160 75l90-35M160 75l-85 50M160 75l85 48" stroke="#c1e5d0" stroke-opacity=".6" stroke-dasharray="3 5"/>
                    <rect x="122" y="39" width="76" height="72" rx="19" fill="#d7ecd9"/>
                    <path d="M160 62c-7-6-16-7-23-4v29c8-3 16-1 23 5 7-6 15-8 23-5V58c-7-3-16-2-23 4zm0 0v30" stroke="#245d49" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                    <g fill="#2f725c" stroke="#a5cfb5" stroke-width="1.2"><rect x="46" y="14" width="46" height="46" rx="14"/><rect x="227" y="17" width="46" height="46" rx="14"/><rect x="53" y="103" width="44" height="44" rx="14"/><rect x="223" y="101" width="44" height="44" rx="14"/></g>
                    <g stroke="#e1f0e3" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="69" cy="30" r="5"/><path d="M59 47c0-10 20-10 20 0M237 41h26m-13-13v26"/><path d="m64 124 7 7 14-14M235 117h20m-20 6h20m-20 6h12"/></g>
                </svg>
                <div class="pa-side-foot"><svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M20 21v-2a4 4 0 0 0-3-3.9"/><circle cx="10" cy="7" r="4"/><path d="M17 3a4 4 0 0 1 0 8"/></svg> A better way to learn together.</div>
            </header>
            <section class="pa-roles" aria-labelledby="paRoleHeading">
                @if($errors->any() && !$chosenRole)
                    <div class="pa-error" role="alert">{{ $errors->first() }}</div>
                @endif
                <div class="pa-help-panel">
                    <div class="pa-help-copy">
                        <strong>New to PeerLink?</strong>
                        <p>Learn how to access your account and use your workspace with a step-by-step guide.</p>
                    </div>
                <button type="button" class="pa-help" data-peer-guide><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 2.5-3 4M12 17h.01"/></svg> How to use PeerLink</button>
                </div>
                <div class="pa-grid">
                    @foreach($roles as $key => $details)
                        <button type="button" class="pa-card" data-peer-role="{{ $key }}">
                            <span class="pa-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $details[3] }}"/></svg>
                            </span>
                            <span class="pa-role-name">{{ $details[0] }}</span>
                            <span class="pa-role-desc">{{ $details[1] }}</span>
                            <span class="pa-card-link">{{ $details[2] }}
                                <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                            </span>
                        </button>
                    @endforeach
                </div>
                <p class="pa-note">PeerLink &middot; Peer Tutoring Management System</p>
            </section>
        </div>
    </section>

    <dialog id="loginModal" aria-labelledby="modalTitle"
        data-roles="{{ json_encode($roles) }}"
        data-default-emails="{{ json_encode($defaultEmails) }}"
        data-register="{{ $register ? '1' : '0' }}"
        data-initial-role="{{ $chosenRole ?? '' }}"
        data-old-email="{{ json_encode(old('email')) }}"
        data-login-url="{{ route('login') }}">
        <div class="pa-split">
            <div class="pa-side" role="complementary" aria-label="About PeerLink">
                <div class="pa-brand"><span class="pa-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 6C9 3 5 3 2 4v15c4-1 7-1 10 2 3-3 6-3 10-2V4c-3-1-7-1-10 2zm0 0v15"/></svg></span> PeerLink</div>
                <div>
                    <div class="pa-kicker">Your learning journey</div>
                    <h2>Learn together.<br><span class="pa-accent">Grow together.</span></h2>
                    <p>Connect with peer tutors, manage your sessions, and make progress together.</p>
                </div>
                <svg class="pa-art" viewBox="0 0 320 150" fill="none" aria-hidden="true">
                    <path d="M160 26v99M41 75h238" stroke="#9fcbb4" stroke-opacity=".23" stroke-dasharray="4 7"/>
                    <circle cx="160" cy="75" r="62" stroke="#b5dfc5" stroke-opacity=".24"/>
                    <circle cx="160" cy="75" r="74" stroke="#b5dfc5" stroke-opacity=".12"/>
                    <path d="M160 75 69 37M160 75l90-35M160 75l-85 50M160 75l85 48" stroke="#c1e5d0" stroke-opacity=".6" stroke-dasharray="3 5"/>
                    <rect x="122" y="39" width="76" height="72" rx="19" fill="#d7ecd9"/>
                    <path d="M160 62c-7-6-16-7-23-4v29c8-3 16-1 23 5 7-6 15-8 23-5V58c-7-3-16-2-23 4zm0 0v30" stroke="#245d49" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                    <g fill="#2f725c" stroke="#a5cfb5" stroke-width="1.2"><rect x="46" y="14" width="46" height="46" rx="14"/><rect x="227" y="17" width="46" height="46" rx="14"/><rect x="53" y="103" width="44" height="44" rx="14"/><rect x="223" y="101" width="44" height="44" rx="14"/></g>
                    <g stroke="#e1f0e3" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="69" cy="30" r="5"/><path d="M59 47c0-10 20-10 20 0M237 41h26m-13-13v26"/><path d="m64 124 7 7 14-14M235 117h20m-20 6h20m-20 6h12"/></g>
                </svg>
                <div class="pa-side-foot"><svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M20 21v-2a4 4 0 0 0-3-3.9"/><circle cx="10" cy="7" r="4"/><path d="M17 3a4 4 0 0 1 0 8"/></svg> A better way to learn together.</div>
            </div>
            <div class="pa-main">
                <button type="button" class="pa-close" data-peer-close aria-label="Close login">
                    <svg aria-hidden="true" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
                <div class="pa-formbox">
                    <span class="pa-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path id="modalIcon" d="{{ $roles['student'][3] }}"/></svg>
                    </span>
                    <div class="pa-kicker">Account access</div>
                    <h2 id="modalTitle">{{ $register ? 'Student Registration' : 'Student Login' }}</h2>
                    <p class="pa-sub" id="modalDescription">Welcome back. Please sign in to continue.</p>
                    @if($errors->any())
                        <div class="pa-error" role="alert"><ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul></div>
                    @endif
                    <form id="peerAuthForm" class="pa-form" method="POST" action="{{ route($register ? 'register.submit' : 'login.submit') }}">
                        @csrf
                        <input type="hidden" name="role" id="selectedRole" value="{{ $chosenRole }}">
                        @if($register)
                            <div class="pa-field">
                                <label for="peerName">Full name</label>
                                <input id="peerName" name="name" type="text" value="{{ old('name') }}" placeholder="Enter your full name" autocomplete="name" maxlength="255" required>
                            </div>
                        @endif
                        <div class="pa-field">
                            <label for="peerEmail">Email address</label>
                            <input id="peerEmail" name="email" type="email" value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email" required>
                        </div>
                        <div class="pa-field">
                            <label for="peerPassword">Password</label>
                            <input id="peerPassword" name="password" type="password" placeholder="Enter your password" autocomplete="{{ $register ? 'new-password' : 'current-password' }}" @if($register) minlength="8" @endif required>
                        </div>
                        @if($register)
                            <div class="pa-field">
                                <label for="peerConfirmation">Confirm password</label>
                                <input id="peerConfirmation" name="password_confirmation" type="password" placeholder="Confirm your password" minlength="8" autocomplete="new-password" required>
                            </div>
                        @endif
                        <label class="pa-check"><input id="showPassword" type="checkbox"> Show password</label>
                        <button class="pa-submit" id="submitButton" type="submit">{{ $register ? 'Create account' : 'Sign in' }}</button>
                    </form>
                    <div class="pa-footer" id="studentRegister">
                        @if($register)
                            Already registered? <a href="{{ route('login', ['role' => 'student']) }}">Sign in</a>
                        @else
                            New student? <a href="{{ route('register') }}">Create an account</a>
                        @endif
                    </div>
                    <button type="button" class="pa-help" data-peer-guide><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 2.5-3 4M12 17h.01"/></svg> How to use this account</button>
                    <button type="button" class="pa-back" data-peer-close><svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5m6 6-6-6 6-6"/></svg> Back to role selection</button>
                </div>
            </div>
        </div>
    </dialog>

    {{-- Interactive account guide: opens independently of the login pop-up --}}
    <dialog id="peerGuide" aria-labelledby="pgHeading">
        <header class="pg-header">
            <div>
                <div style="font-size:11px;font-weight:700;letter-spacing:1.5px;color:#d1e7da">PEERLINK USER GUIDE</div>
                <h2 id="pgHeading">How to use your account</h2>
                <p>Choose your role and follow the four simple steps.</p>
            </div>
            <button type="button" class="pg-close" id="pgClose" aria-label="Close account guide" autofocus>
                <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </header>
        <div class="pg-body">
            <div class="pg-label" id="pgRoleLabel">Select your account type</div>
            <div class="pg-roles" role="group" aria-labelledby="pgRoleLabel">
                @foreach($roles as $key => $details)
                    <button type="button" class="pg-role" data-guide-role="{{ $key }}" aria-pressed="false">
                        <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $details[3] }}"/></svg>
                        {{ $details[0] }}
                    </button>
                @endforeach
            </div>
            <div class="pg-meta"><span id="pgRoleName">Student guide</span><span id="pgCount">Step 1 of 4</span></div>
            <div class="pg-progress" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
            <section class="pg-step" aria-live="polite" aria-atomic="true">
                <div class="pa-kicker" id="pgStepLabel">STEP 01</div>
                <h3 id="pgTitle"></h3>
                <p id="pgDescription"></p>
            </section>
            <div class="pg-controls">
                <button type="button" class="pg-nav" id="pgPrev" disabled>Previous</button>
                <button type="button" class="pg-nav primary" id="pgNext">Next</button>
            </div>
        </div>
    </dialog>
</div>

<script>
(function () {
    const root = document.getElementById('peer-auth');
    if (!root) return;
    const modal = root.querySelector('#loginModal');
    if (!modal) return;
    const get = id => root.querySelector('#' + id);
    const roles = JSON.parse(modal.dataset.roles);
    const defaultEmails = JSON.parse(modal.dataset.defaultEmails);
    const isRegister = modal.dataset.register === '1';
    const oldEmail = JSON.parse(modal.dataset.oldEmail);
    const loginUrl = modal.dataset.loginUrl;
    const form = get('peerAuthForm');
    const originalAction = form.action;
    let previousOverflow = '';

    function togglePassword(show) {
        get('peerPassword').type = show ? 'text' : 'password';
        if (get('peerConfirmation')) get('peerConfirmation').type = show ? 'text' : 'password';
    }

    function openLoginModal(role, restore = false) {
        if (!Object.prototype.hasOwnProperty.call(roles, role)) return;
        if (isRegister && role !== 'student') {
            const url = new URL(loginUrl, window.location.href);
            url.searchParams.set('role', role);
            window.location.href = url.toString();
            return;
        }
        const selected = roles[role];
        get('selectedRole').value = role;
        get('modalIcon').setAttribute('d', selected[3]);
        get('modalTitle').textContent = isRegister ? 'Student Registration' : selected[0] + ' Login';
        get('modalDescription').textContent = isRegister ? 'Create your account to start learning with peers.' : 'Welcome back. Please sign in to continue.';
        get('submitButton').textContent = isRegister ? 'Create account' : 'Sign in as ' + selected[0];
        get('studentRegister').style.display = role === 'student' ? '' : 'none';
        get('peerEmail').value = restore && typeof oldEmail === 'string' ? oldEmail : (isRegister ? '' : (defaultEmails[role] || ''));
        get('peerPassword').value = '';
        if (get('peerConfirmation')) get('peerConfirmation').value = '';
        get('showPassword').checked = false;
        togglePassword(false);
        if (!isRegister) {
            const url = new URL(window.location.href);
            url.searchParams.set('role', role);
            window.history.replaceState({}, '', url);
            const action = new URL(originalAction, window.location.href);
            action.searchParams.set('role', role);
            form.action = action.toString();
        }
        if (!modal.open) {
            previousOverflow = document.body.style.overflow;
            modal.showModal();
            (get('peerName') || get('peerEmail')).focus({ preventScroll: true });
        }
        document.body.style.overflow = 'hidden';
    }

    root.querySelectorAll('[data-peer-role]').forEach(button => {
        button.addEventListener('click', () => openLoginModal(button.dataset.peerRole));
    });
    modal.querySelectorAll('[data-peer-close]').forEach(button => {
        button.addEventListener('click', () => modal.close());
    });
    get('showPassword').addEventListener('change', event => togglePassword(event.target.checked));
    modal.addEventListener('close', () => {
        document.body.style.overflow = previousOverflow;
        if (isRegister) {
            window.location.href = loginUrl;
        } else {
            const url = new URL(window.location.href);
            url.searchParams.delete('role');
            window.history.replaceState({}, '', url);
        }
    });

    // Interactive role-based instructions. No credentials are requested here.
    const guide = get('peerGuide');
    const guideSteps = {
        student: [
            ['Create your account', 'Select Student, then Create an account. Enter your full name, email address and password, and confirm your password.'],
            ['Sign in as a student', 'Return to Student Login and enter your registered email and password. If your account requires verification, contact the registrar.'],
            ['Find a peer tutor', 'Use your student workspace to look for a suitable tutor and request a tutoring session.'],
            ['Check your sessions', 'Review your tutoring requests and session status, then sign out when you finish.']
        ],
        admin: [
            ['Use your assigned account', 'Choose Administrator. Use the administrator credentials issued by your institution. Public student registration does not create an administrator account.'],
            ['Sign in securely', 'Enter your assigned email and password, then select Sign in.'],
            ['Manage tutoring activities', 'Use the administrator workspace to manage tutors, tutoring requests and completed sessions.'],
            ['Review and sign out', 'Check pending requests and completed sessions before signing out of the system.']
        ],
        registrar: [
            ['Use your staff account', 'Choose Registrar and use the staff credentials assigned by your institution.'],
            ['Sign in as registrar', 'Enter your registered email and password, then select Sign in.'],
            ['Review registrations', 'Open your registrar workspace to review student registration information and enrollment records.'],
            ['Verify and sign out', 'Follow your institution’s verification procedures, review any pending records, and sign out.']
        ],
        tutor: [
            ['Use your tutor account', 'Choose Peer Tutor and use your assigned tutor credentials. Contact the administrator if you do not have an account.'],
            ['Sign in as a tutor', 'Enter your registered email and password, then select Sign in.'],
            ['Manage tutoring sessions', 'Use the tutor workspace to review requests and manage your assigned tutoring sessions.'],
            ['Guide students', 'Conduct your sessions, review available session records, and sign out when finished.']
        ]
    };
    let guideRole = 'student';
    let guideStep = 0;
    let guideOverflow = '';
    let guideTrigger = null;
    function renderGuide() {
        const steps = guideSteps[guideRole];
        get('pgRoleName').textContent = roles[guideRole][0] + ' guide';
        get('pgCount').textContent = 'Step ' + (guideStep + 1) + ' of ' + steps.length;
        get('pgStepLabel').textContent = 'STEP ' + String(guideStep + 1).padStart(2, '0');
        get('pgTitle').textContent = steps[guideStep][0];
        get('pgDescription').textContent = steps[guideStep][1];
        guide.querySelectorAll('[data-guide-role]').forEach(button => {
            button.setAttribute('aria-pressed', String(button.dataset.guideRole === guideRole));
        });
        guide.querySelectorAll('.pg-progress span').forEach((bar, index) => {
            bar.classList.toggle('active', index <= guideStep);
        });
        get('pgPrev').disabled = guideStep === 0;
        get('pgNext').textContent = guideStep === steps.length - 1 ? 'Done' : 'Next';
    }
    root.querySelectorAll('[data-peer-guide]').forEach(button => {
        button.addEventListener('click', () => {
            if (guide.open) return;
            guideTrigger = button;
            const selected = modal.open ? get('selectedRole').value : 'student';
            guideRole = Object.prototype.hasOwnProperty.call(guideSteps, selected) ? selected : 'student';
            guideStep = 0;
            renderGuide();
            guideOverflow = document.body.style.overflow;
            guide.showModal();
            document.body.style.overflow = 'hidden';
        });
    });
    guide.querySelectorAll('[data-guide-role]').forEach(button => {
        button.addEventListener('click', () => {
            guideRole = button.dataset.guideRole;
            guideStep = 0;
            renderGuide();
        });
    });
    get('pgPrev').addEventListener('click', () => {
        if (guideStep > 0) { guideStep--; renderGuide(); }
    });
    get('pgNext').addEventListener('click', () => {
        if (guideStep === guideSteps[guideRole].length - 1) guide.close();
        else { guideStep++; renderGuide(); }
    });
    get('pgClose').addEventListener('click', () => guide.close());
    guide.addEventListener('close', () => {
        document.body.style.overflow = modal.open ? 'hidden' : guideOverflow;
        if (guideTrigger && guideTrigger.isConnected) guideTrigger.focus();
    });

    if (modal.dataset.initialRole) openLoginModal(modal.dataset.initialRole, true);
})();
</script>
@endsection
