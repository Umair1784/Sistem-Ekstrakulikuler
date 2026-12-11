<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DevAuthSeeder extends Seeder
{
    /**
     * Isi hash password untuk akun dummy (@example.com) yang masih berstatus !dummy-disabled
     * hanya pada lingkungan dev/testing terisolasi.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('DevAuthSeeder tidak boleh dijalankan di production.');
        }

        $plainPassword = (string) env('DEV_DUMMY_PASSWORD', '');
        if ($plainPassword === '') {
            throw new \RuntimeException('DEV_DUMMY_PASSWORD harus diisi di environment lokal/testing.');
        }

        User::query()
            ->where('email', 'like', '%@example.com')
            ->where('password', '!dummy-disabled')
            ->get()
            ->each(function (User $user) use ($plainPassword): void {
                $user->password = Hash::make($plainPassword);
                $user->save();
            });
    }
}
