<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class PeerTutorController extends Controller
{
    // CHECK PEER TUTOR ACCOUNT

    private function profile(Request $request): object
    {
        abort_unless(
            $request->user()->peerly_role === 'tutor',
            403
        );

        $tutor = DB::table('peerly_tutors')
            ->where('user_id', $request->user()->id)
            ->first();

        abort_unless(
            $tutor,
            403,
            'Your tutor profile is not linked to your account.'
        );

        return $tutor;
    }

    // PEER TUTOR DASHBOARD

    public function dashboard(Request $request)
    {
        $tutor = $this->profile($request);

        $rows = DB::table('peerly_bookings as b')
            ->join('users as u', 'b.student_id', '=', 'u.id')
            ->where('b.tutor_id', $tutor->id)
            ->select(
                'b.*',
                'u.name as student_name'
            )
            ->orderBy('b.session_date')
            ->orderBy('b.session_time')
            ->get();

        return view('peerly.peer-tutor', [
            'tutor' => $tutor,
            'rows' => $rows
        ]);
    }

    // MANAGE TUTORING SESSIONS

    public function updateSession(Request $request, int $id)
    {
        $tutor = $this->profile($request);

        $data = $request->validate([
            'action' => [
                'required',
                Rule::in([
                    'accept',
                    'decline',
                    'venue',
                    'complete'
                ])
            ],

            'session_venue' => 'nullable|string|max:500',

            'attendance' => [
                'nullable',
                Rule::in(['Present', 'Absent'])
            ],

            'tutor_notes' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($tutor, $id, $data) {

            $booking = DB::table('peerly_bookings')
                ->where('id', $id)
                ->where('tutor_id', $tutor->id)
                ->lockForUpdate()
                ->first();

            abort_unless($booking, 404);

            $action = $data['action'];

            $starts = Carbon::parse(
                $booking->session_date . ' ' .
                $booking->session_time,
                'Asia/Manila'
            );

            $changes = [];

            // ACCEPT REQUEST OR UPDATE VENUE

            if (in_array($action, ['accept', 'venue'], true)) {

                $requiredStatus = $action === 'accept'
                    ? 'Pending'
                    : 'Confirmed';

                if (
                    $booking->status !== $requiredStatus ||
                    $starts->lte(now('Asia/Manila'))
                ) {
                    throw ValidationException::withMessages([
                        'action' => 'This session cannot be updated.'
                    ]);
                }

                $venue = trim(
                    $data['session_venue'] ?? ''
                );

                if ($venue === '') {
                    throw ValidationException::withMessages([
                        'session_venue' =>
                            'Please enter a meeting location or link.'
                    ]);
                }

                if (
                    $booking->session_type === 'Online' &&
                    (
                        !filter_var($venue, FILTER_VALIDATE_URL) ||
                        strtolower(
                            (string) parse_url($venue, PHP_URL_SCHEME)
                        ) !== 'https'
                    )
                ) {
                    throw ValidationException::withMessages([
                        'session_venue' =>
                            'Please enter a valid HTTPS meeting link.'
                    ]);
                }

                $changes['session_venue'] = $venue;

                if ($action === 'accept') {
                    $changes['status'] = 'Confirmed';
                }
            }

            // DECLINE REQUEST

            elseif ($action === 'decline') {

                if ($booking->status !== 'Pending') {
                    throw ValidationException::withMessages([
                        'action' =>
                            'Only pending requests can be declined.'
                    ]);
                }

                $changes['status'] = 'Cancelled';
            }

            // COMPLETE SESSION

            elseif ($action === 'complete') {

                if (
                    $booking->status !== 'Confirmed' ||
                    $starts->gt(now('Asia/Manila'))
                ) {
                    throw ValidationException::withMessages([
                        'action' =>
                            'This session cannot be completed yet.'
                    ]);
                }

                if (empty($data['attendance'])) {
                    throw ValidationException::withMessages([
                        'attendance' =>
                            'Please select student attendance.'
                    ]);
                }

                $changes = [
                    'status' => 'Completed',
                    'attendance' => $data['attendance'],
                    'tutor_notes' => $data['tutor_notes'] ?? null
                ];
            }

            // SAVE SESSION UPDATE

            DB::table('peerly_bookings')
                ->where('id', $booking->id)
                ->update($changes + [
                    'updated_at' => now()
                ]);

        }, 3);

        return redirect()
            ->route('peer-tutor.dashboard')
            ->with(
                'success',
                'Session updated successfully.'
            );
    }
}