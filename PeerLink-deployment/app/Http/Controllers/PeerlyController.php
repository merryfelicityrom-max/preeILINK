<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PeerlyController extends Controller
{
    private function allow(Request $r, string ...$roles): void
    {
        abort_unless(in_array($r->user()->peerly_role, $roles, true), 403);
    }

    private function tutor(int $id): object
    {
        $tutor = DB::table('peerly_tutors')->find($id);
        abort_if(!$tutor, 404);
        return $tutor;
    }

    private function bookings()
    {
        return DB::table('peerly_bookings as b')
            ->join('peerly_tutors as t', 'b.tutor_id', '=', 't.id')
            ->join('users as u', 'b.student_id', '=', 'u.id')
            ->select('b.*', 't.name as tutor_name', 't.specialty', 'u.name as student_name');
    }

    public function loginForm()
    {
        return view('peerly.auth', ['register' => false]);
    }

    public function registerForm()
    {
        return view('peerly.auth', ['register' => true]);
    }

    public function login(Request $r)
    {
        $data = $r->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (!Auth::attempt($data)) {
            throw ValidationException::withMessages([
                'email' => 'The email or password is incorrect.',
            ]);
        }

        $r->session()->regenerate();
        return redirect()->route('dashboard');
    }

    public function register(Request $r)
    {
        $data = $r->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $u = new User;
        $u->name = $data['name'];
        $u->email = $data['email'];
        $u->password = Hash::make($data['password']);
        $u->peerly_role = 'student';
        $u->save();

        Auth::login($u);
        $r->session()->regenerate();
        return redirect()->route('dashboard')
            ->with('success', 'Account created. Your student registration is ready for registrar review.');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect()->route('login');
    }

    public function dashboard(Request $r)
    {
        $role = $r->user()->peerly_role;

        if ($role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if ($role === 'registrar') {
            return redirect()->route('registrar.dashboard');
        }

        // Redirect the tutor before applying the student-only permission check.
        if ($role === 'tutor') {
            return redirect()->route('peer-tutor.dashboard');
        }

        $this->allow($r, 'student');

        $rows = $this->bookings()
            ->where('b.student_id', $r->user()->id)
            ->orderByDesc('b.created_at')
            ->get();

        return view('peerly.dashboard', [
            'rows' => $rows,
            'tutors' => DB::table('peerly_tutors')->orderBy('name')->limit(3)->get(),
        ]);
    }

    public function tutors(Request $r)
    {
        $this->allow($r, 'student');

        $filters = $r->validate([
            'q' => 'nullable|string|max:100',
            'subject' => 'nullable|string|max:255',
            'level' => 'nullable|string|max:50',
        ]);

        $q = DB::table('peerly_tutors');

        if (!empty($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $q->where(fn ($w) => $w->where('name', 'like', $term)
                ->orWhere('subject', 'like', $term)
                ->orWhere('specialty', 'like', $term));
        }

        if (!empty($filters['subject'])) {
            $q->where('subject', $filters['subject']);
        }

        if (!empty($filters['level'])) {
            $q->where('level', $filters['level']);
        }

        return view('peerly.tutors', [
            'tutors' => $q->orderBy('name')->get(),
            'subjects' => DB::table('peerly_tutors')->distinct()->orderBy('subject')->pluck('subject'),
            'levels' => DB::table('peerly_tutors')->distinct()->orderBy('level')->pluck('level'),
        ]);
    }

    public function profile(Request $r, int $id)
    {
        $this->allow($r, 'student');
        return view('peerly.profile', ['tutor' => $this->tutor($id)]);
    }

    public function bookingForm(Request $r, int $id)
    {
        $this->allow($r, 'student');
        return view('peerly.book', ['tutor' => $this->tutor($id)]);
    }

    public function sessions(Request $r)
    {
        $this->allow($r, 'student');

        return view('peerly.sessions', [
            'rows' => $this->bookings()
                ->where('b.student_id', $r->user()->id)
                ->orderByDesc('b.created_at')
                ->get(),
        ]);
    }

    public function storeBooking(Request $r)
    {
        $this->allow($r, 'student');

        $data = $r->validate([
            'tutor_id' => 'required|integer|exists:peerly_tutors,id',
            'session_date' => 'required|date_format:Y-m-d|after_or_equal:'.now('Asia/Manila')->toDateString(),
            'session_time' => 'required|date_format:H:i',
            'session_type' => ['required', Rule::in(['In Person', 'Online'])],
            'learning_concerns' => 'nullable|string|max:1000',
        ]);

        if (\Carbon\Carbon::createFromFormat(
            '!Y-m-d H:i',
            $data['session_date'].' '.$data['session_time'],
            'Asia/Manila'
        )->lte(now('Asia/Manila'))) {
            throw ValidationException::withMessages([
                'session_time' => 'Choose a future date and time.',
            ]);
        }

        DB::transaction(function () use ($r, $data) {
            DB::table('peerly_tutors')->where('id', $data['tutor_id'])->lockForUpdate()->first();
            DB::table('users')->where('id', $r->user()->id)->lockForUpdate()->first();

            $existing = DB::table('peerly_bookings')
                ->where('session_date', $data['session_date'])
                ->where('session_time', $data['session_time'].':00')
                ->whereIn('status', ['Pending', 'Confirmed'])
                ->where(fn ($q) => $q->where('tutor_id', $data['tutor_id'])
                    ->orWhere('student_id', $r->user()->id))
                ->exists();

            if ($existing) {
                throw ValidationException::withMessages([
                    'session_time' => 'That time is already requested by you or reserved for this tutor. Choose another time.',
                ]);
            }

            DB::table('peerly_bookings')->insert($data + [
                'student_id' => $r->user()->id,
                'status' => 'Pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }, 3);

        return redirect()->route('sessions.index')->with('success', 'Booking request submitted.');
    }

    public function cancel(Request $r, int $id)
    {
        $this->allow($r, 'student');

        $n = DB::table('peerly_bookings')
            ->where('id', $id)
            ->where('student_id', $r->user()->id)
            ->whereIn('status', ['Pending', 'Confirmed'])
            ->update(['status' => 'Cancelled', 'updated_at' => now()]);

        abort_unless($n, 404);
        return back()->with('success', 'Session cancelled.');
    }

    public function admin(Request $r)
    {
        $this->allow($r, 'admin');

        return view('peerly.admin', [
            'rows' => $this->bookings()->orderByDesc('b.created_at')->get(),
            'tutors' => DB::table('peerly_tutors')->orderBy('name')->get(),
            'studentCount' => User::where('peerly_role', 'student')->count(),
        ]);
    }

    public function addTutor(Request $r)
    {
        $this->allow($r, 'admin');

        $data = $r->validate([
            'name' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'specialty' => 'required|string|max:255',
            'level' => ['required', Rule::in(['Freshman', 'Sophomore', 'Junior', 'Senior'])],
            'bio' => 'nullable|string|max:1000',
        ]);

        DB::table('peerly_tutors')->insert($data + [
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Tutor added.');
    }

    public function updateBooking(Request $r, int $id)
    {
        $this->allow($r, 'admin');

        $data = $r->validate([
            'status' => ['required', Rule::in(['Confirmed', 'Completed', 'Cancelled'])],
        ]);

        $from = match ($data['status']) {
            'Confirmed' => ['Pending'],
            'Completed' => ['Confirmed'],
            'Cancelled' => ['Pending', 'Confirmed'],
        };

        $n = DB::table('peerly_bookings')
            ->where('id', $id)
            ->whereIn('status', $from)
            ->update(['status' => $data['status'], 'updated_at' => now()]);

        if (!$n) {
            return back()->withErrors(['status' => 'That session no longer allows this action.']);
        }

        return back()->with('success', 'Session updated.');
    }

    public function registrar(Request $r)
    {
        $this->allow($r, 'registrar', 'admin');

        return view('peerly.registrar', [
            'students' => User::where('peerly_role', 'student')->orderBy('name')->get(),
        ]);
    }

    public function verifyStudent(Request $r, int $id)
    {
        $this->allow($r, 'registrar', 'admin');
        $student = User::where('peerly_role', 'student')->findOrFail($id);
        $student->peerly_verified_at = now();
        $student->save();

        return back()->with('success', 'Student registration verified.');
    }
}
