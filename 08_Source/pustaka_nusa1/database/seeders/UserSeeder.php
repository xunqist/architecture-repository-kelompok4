<?php

namespace Database\Seeders;

use App\Models\Peran;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $peran = Peran::pluck('id_peran', 'kode_peran');

        $akun = [
            ['KEPALA', 'Kepala Perpustakaan', 'kepala@perpus.test', '081234567800'],
            ['ADMIN', 'Admin Perpustakaan', 'admin@perpus.test', '081234567801'],
            ['ADMIN', 'Nadia Puspitasari', 'nadia.puspitasari@perpus.test', '081234567802'],
            ['ADMIN', 'Rizal Firmansyah', 'rizal.firmansyah@perpus.test', '081234567803'],
        ];

        $password = $this->passwordDemo();

        foreach ($akun as [$kode, $nama, $email, $hp]) {
            User::updateOrCreate(
                ['email' => $email],
                [
                    'id_peran' => $peran[$kode],
                    'name' => $nama,
                    'no_hp' => $hp,
                    'password' => $password,
                    'aktif' => true,
                ]
            );
        }
    }

    private function passwordDemo(): string
    {
        $password = config('demo.password');

        if (! is_string($password) || $password === '') {
            throw new RuntimeException(
                'PASSWORD_DEMO belum diatur pada environment.'
            );
        }

        return $password;
    }
}
