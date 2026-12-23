<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Create an admin account interactively';

    public function handle(): int
    {
        if (!$this->input->isInteractive()) {
            $this->error('Perintah ini hanya dapat dijalankan secara interaktif.');

            return self::FAILURE;
        }

        $name = trim((string) $this->ask('Nama lengkap'));
        $email = trim((string) $this->ask('Email'));

        $identityValidator = Validator::make(
            ['name' => $name, 'email' => $email],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'email', 'max:255'],
            ],
            [
                'name.required' => 'Nama wajib diisi.',
                'name.max' => 'Nama maksimal 255 karakter.',
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'email.max' => 'Email maksimal 255 karakter.',
            ]
        );

        if ($identityValidator->fails()) {
            $this->printValidationErrors($identityValidator);

            return self::INVALID;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->error('Email sudah digunakan. Tidak ada perubahan.');

            return self::FAILURE;
        }

        $password = $this->secret('Password (minimal 8 karakter)') ?? '';
        $passwordConfirmation = $this->secret('Ulangi password') ?? '';

        $passwordValidator = Validator::make(
            [
                'password' => $password,
                'password_confirmation' => $passwordConfirmation,
            ],
            [
                'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
            ],
            [
                'password.required' => 'Password wajib diisi.',
                'password.min' => 'Password minimal 8 karakter.',
                'password.max' => 'Password maksimal 255 karakter.',
                'password.confirmed' => 'Konfirmasi password tidak cocok.',
            ]
        );

        if ($passwordValidator->fails()) {
            $this->printValidationErrors($passwordValidator);

            return self::INVALID;
        }

        try {
            User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'role' => 'admin',
            ]);
        } catch (QueryException $exception) {
            if ($this->isDuplicateEmailError($exception)) {
                $this->error('Email sudah digunakan. Tidak ada perubahan.');

                return self::FAILURE;
            }

            $this->error('Akun admin gagal dibuat karena masalah penyimpanan.');

            return self::FAILURE;
        }

        $this->info('Akun admin berhasil dibuat.');

        return self::SUCCESS;
    }

    private function printValidationErrors(ValidatorContract $validator): void
    {
        foreach ($validator->errors()->all() as $message) {
            $this->error($message);
        }
    }

    private function isDuplicateEmailError(QueryException $exception): bool
    {
        return ($exception->errorInfo[0] ?? null) === '23000'
            && (int) ($exception->errorInfo[1] ?? 0) === 1062;
    }
}
