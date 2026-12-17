<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PeerTutorDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local')) {
            throw new \RuntimeException('Demo accounts are for local testing only.');
        }

        DB::transaction(function () {
            $old = User::where('email', 'tutor@peerlink.test')->first();
            $new = User::where('email', 'tutor@gmail.com')->first();

            if (($old && $old->peerly_role !== 'tutor') ||
                ($new && $new->peerly_role !== 'tutor') ||
                ($old && $new && $old->id !== $new->id)) {
                throw new \RuntimeException('Email conflict. Check the existing accounts before continuing.');
            }

            $user = $old ?? $new ?? new User;

            if (!$user->exists) {
                $user->name = 'Demo Peer Tutor';
            }

            $user->email = 'tutor@gmail.com';
            $user->password = Hash::make('tutor123');
            $user->peerly_role = 'tutor';
            $user->save();

            if (!DB::table('peerly_tutors')->where('user_id', $user->id)->exists()) {
                DB::table('peerly_tutors')->insert([
                    'user_id' => $user->id,
                    'name' => $user->name,
                    'subject' => 'Mathematics',
                    'specialty' => 'General Mathematics',
                    'level' => 'Senior',
                    'bio' => 'Demo tutor for local PeerLink testing.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        $this->command->info('Demo peer tutor account is ready: tutor@gmail.com');
    }
}
