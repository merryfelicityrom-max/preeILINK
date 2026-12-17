<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class PeerlyProvisionAccounts extends Command
{
    protected $signature = 'peerly:provision';
    protected $description = 'Provision initial staff and linked tutor accounts from private deployment variables';

    public function handle(): int
    {
        $accounts = [];
        foreach (['admin', 'registrar', 'tutor'] as $role) {
            $prefix = 'PEERLINK_'.strtoupper($role).'_';
            $email = trim((string) env($prefix.'EMAIL', ''));
            $password = (string) env($prefix.'PASSWORD', '');
            if ($email === '' && $password === '') {
                continue;
            }
            $name = trim((string) env($prefix.'NAME', match ($role) {
                'admin' => 'Administrator',
                'registrar' => 'Registrar',
                'tutor' => 'Peer Tutor',
            }));
            $data = compact('name', 'email', 'password');
            $validator = Validator::make($data, [
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255',
                'password' => 'required|string|min:12|max:72',
            ]);
            if ($validator->fails()) {
                $this->error('Check the '.$role.' name, email and password (12–72 characters).');
                return self::FAILURE;
            }
            $accounts[$role] = $data;
        }

        if (count(array_unique(array_map(fn ($a) => strtolower($a['email']), $accounts))) !== count($accounts)) {
            $this->error('Use a different email address for each staff role.');
            return self::FAILURE;
        }

        if (!$accounts) {
            $this->info('No initial account variables supplied; leaving accounts unchanged.');
            return self::SUCCESS;
        }

        try {
            DB::transaction(function () use ($accounts) {
                foreach ($accounts as $role => $data) {
                    $user = User::where('email', $data['email'])->lockForUpdate()->first();
                    if ($user && $user->peerly_role !== $role) {
                        throw new \DomainException('A configured email already belongs to a different role. Choose a different email.');
                    }
                    if (!$user) {
                        $user = new User;
                        $user->name = $data['name'];
                        $user->email = $data['email'];
                        $user->password = Hash::make($data['password']);
                        $user->peerly_role = $role;
                        $user->save();
                    }

                    if ($role === 'tutor' && !DB::table('peerly_tutors')->where('user_id', $user->id)->exists()) {
                        DB::table('peerly_tutors')->insert([
                            'user_id' => $user->id,
                            'name' => $user->name,
                            'subject' => 'Mathematics',
                            'specialty' => 'General Mathematics',
                            'level' => 'Senior',
                            'bio' => null,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }, 3);
        } catch (\DomainException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $this->info('Initial accounts are ready. Existing passwords have not been reset.');
        return self::SUCCESS;
    }
}
