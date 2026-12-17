<?php
namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PeerlyCreateStaff extends Command {
    protected $signature = 'peerly:staff {role : admin or registrar}';
    protected $description = 'Create a Peerly staff account securely';
    public function handle(): int {
        $role = $this->argument('role');
        if (!in_array($role, ['admin', 'registrar'], true)) {
            $this->error('Role must be admin or registrar.'); return self::FAILURE;
        }
        $data = ['name' => $this->ask('Full name'), 'email' => $this->ask('Email address'), 'password' => $this->secret('Password (minimum 8 characters)'), 'password_confirmation' => $this->secret('Confirm password')];
        $v = Validator::make($data, ['name'=>'required|string|max:255','email'=>['required','email','max:255',Rule::unique('users','email')],'password'=>'required|string|min:8|confirmed']);
        if ($v->fails()) { foreach ($v->errors()->all() as $error) $this->error($error); return self::FAILURE; }
        $user = new User; $user->name = $data['name']; $user->email = $data['email']; $user->password = Hash::make($data['password']); $user->peerly_role = $role; $user->save();
        $this->info(ucfirst($role).' account created. Sign in using the email and password you entered.');
        return self::SUCCESS;
    }
}
