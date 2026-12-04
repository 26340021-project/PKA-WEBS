<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateHrdAdmin extends Command
{
    protected $signature = 'hrd:create-admin';

    protected $description = 'Create an HRD administrator account securely';

    public function handle(): int
    {
        $name = $this->ask('Nama admin HRD');
        $email = $this->ask('Email admin HRD', config('careers.hrd_email'));
        $password = $this->secret('Kata sandi (minimal 12 karakter, huruf besar/kecil, angka, dan simbol)');
        $confirmation = $this->secret('Ulangi kata sandi');

        if ($password !== $confirmation) {
            $this->error('Konfirmasi kata sandi tidak cocok.');

            return self::FAILURE;
        }

        $validator = Validator::make(
            compact('name', 'email', 'password'),
            [
                'name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
        ])->forceFill(['role' => 'hrd'])->save();

        $this->info('Akun admin HRD berhasil dibuat. Simpan kata sandi dengan aman.');

        return self::SUCCESS;
    }
}
