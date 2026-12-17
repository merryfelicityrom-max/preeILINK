<?php

use App\Http\Controllers\PeerlyController as Peerly;
use App\Http\Controllers\PeerTutorController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PeerLink - Peer Tutoring Management System
|--------------------------------------------------------------------------
*/

// HOME PAGE

Route::get('/', function () {
    return redirect()->route('dashboard');
});

// LOGIN AND REGISTRATION

Route::middleware('guest')->group(function () {

    Route::get('/login', [Peerly::class, 'loginForm'])
        ->name('login');

    Route::post('/login', [Peerly::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.submit');

    Route::get('/register', [Peerly::class, 'registerForm'])
        ->name('register');

    Route::post('/register', [Peerly::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('register.submit');

});

// AUTHENTICATED USERS

Route::middleware('auth')->group(function () {

    // LOGOUT

    Route::post('/logout', [Peerly::class, 'logout'])
        ->name('logout');

    // DASHBOARD

    Route::get('/dashboard', [Peerly::class, 'dashboard'])
        ->name('dashboard');

    // ======================================
    // STUDENT MODULE
    // ======================================

    Route::get('/find-tutors', [Peerly::class, 'tutors'])
        ->name('find.tutors');

    Route::get('/tutor-profile/{id}', [Peerly::class, 'profile'])
        ->whereNumber('id')
        ->name('tutor.profile');

    Route::get('/book-session/{id}', [Peerly::class, 'bookingForm'])
        ->whereNumber('id')
        ->name('sessions.create');

    Route::get('/my-sessions', [Peerly::class, 'sessions'])
        ->name('sessions.index');

    Route::post('/my-sessions', [Peerly::class, 'storeBooking'])
        ->name('sessions.store');

    Route::patch('/my-sessions/{id}/cancel', [Peerly::class, 'cancel'])
        ->whereNumber('id')
        ->name('sessions.cancel');

    // ======================================
    // PEER TUTOR MODULE
    // ======================================

    Route::get('/peer-tutor', [
        PeerTutorController::class, 'dashboard'
    ])->name('peer-tutor.dashboard');

    Route::patch('/peer-tutor/sessions/{id}', [
        PeerTutorController::class, 'updateSession'
    ])->whereNumber('id')
      ->name('peer-tutor.sessions.update');

    // ======================================
    // ADMINISTRATOR MODULE
    // ======================================

    Route::get('/admin', [Peerly::class, 'admin'])
        ->name('admin.dashboard');

    Route::post('/admin/tutors', [Peerly::class, 'addTutor'])
        ->name('admin.tutors.store');

    Route::patch('/admin/bookings/{id}', [Peerly::class, 'updateBooking'])
        ->whereNumber('id')
        ->name('admin.bookings.update');

    // ======================================
    // REGISTRAR MODULE
    // ======================================

    Route::get('/registrar', [Peerly::class, 'registrar'])
        ->name('registrar.dashboard');

    Route::patch('/registrar/students/{id}', [Peerly::class, 'verifyStudent'])
        ->whereNumber('id')
        ->name('registrar.students.verify');

});