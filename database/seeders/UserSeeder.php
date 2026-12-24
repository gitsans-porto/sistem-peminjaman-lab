<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole     = Role::where('nama_role', 'Admin')->first();
        $aslabRole     = Role::where('nama_role', 'Asisten Lab')->first();
        $mahasiswaRole = Role::where('nama_role', 'Mahasiswa')->first();
        $ketingRole    = Role::where('nama_role', 'Ketua Tingkat')->first();

        $mahasiswa = User::updateOrCreate(
            ['email' => 'mahasiswa@gmail.com'],
            [
                'nim_nip'       => '531424001',
                'name'          => 'Mahasiswa',
                'password'      => Hash::make('password'),
                'no_wa'         => '081234567891',
                'kelas_jurusan' => 'SI-A',
                'angkatan'      => '2024',
                'keting'        => false,
            ]
        );
        $mahasiswa->roles()->sync([$mahasiswaRole->id]);

        $keting = User::updateOrCreate(
            ['email' => 'keting@gmail.com'],
            [
                'nim_nip'       => '531424002',
                'name'          => 'Ketua Tingkat',
                'password'      => Hash::make('password'),
                'no_wa'         => '081234567892',
                'kelas_jurusan' => 'SI-A',
                'angkatan'      => '2024',
                'keting'        => true,
            ]
        );
        $keting->roles()->sync([$mahasiswaRole->id, $ketingRole->id]);

        $aslab = User::updateOrCreate(
            ['email' => 'aslab@gmail.com'],
            [
                'nim_nip'       => '531424003',
                'name'          => 'Asisten Lab',
                'password'      => Hash::make('password'),
                'no_wa'         => '081234567893',
                'kelas_jurusan' => 'SI-A',
                'angkatan'      => '2024',
                'keting'        => false,
            ]
        );
        $aslab->roles()->sync([$aslabRole->id, $mahasiswaRole->id]);

        $admin = User::updateOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'nim_nip'       => '531424004',
                'name'          => 'Admin',
                'password'      => Hash::make('password'),
                'no_wa'         => '081234567894',
                'kelas_jurusan' => 'SI-A',
                'angkatan'      => '2024',
                'keting'        => false,
            ]
        );
        $admin->roles()->sync([$adminRole->id, $aslabRole->id, $mahasiswaRole->id]);

        $kelasJadwalTetap = [
            ['PTI-A', '2023'], ['PTI-A', '2024'], ['PTI-A', '2025'], ['PTI-A', '2026'],
            ['PTI-B', '2023'], ['PTI-B', '2024'], ['PTI-B', '2025'], ['PTI-B', '2026'],
            ['PTI-C', '2023'], ['PTI-C', '2024'], ['PTI-C', '2025'], ['PTI-C', '2026'],
            ['PTI-D', '2024'], ['PTI-D', '2025'], ['PTI-D', '2026'],
            ['PTI-E', '2024'], ['PTI-E', '2025'], ['PTI-E', '2026'],
            ['SI-A', '2024'], ['SI-A', '2025'], ['SI-A', '2026'],
            ['SI-B', '2024'], ['SI-B', '2025'], ['SI-B', '2026'],
            ['SI-C', '2024'], ['SI-C', '2025'], ['SI-C', '2026'],
            ['SI-D', '2024'], ['SI-D', '2025'], ['SI-D', '2026'],
            ['SI-E', '2024'], ['SI-E', '2025'], ['SI-E', '2026'],
        ];

        $defaultPassword = Hash::make('password');

        foreach ($kelasJadwalTetap as $index => [$kelas, $angkatan]) {
            $kodeUrut = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
            $tahunSingkat = substr($angkatan, -2);

            $akunKelas = User::updateOrCreate(
                ['email' => "{$kelas}{$tahunSingkat}@gmail.com"],
                [
                    'nim_nip'       => "5314241{$kodeUrut}",
                    'name'          => "Mahasiswa {$kelas} {$angkatan}",
                    'password'      => $defaultPassword,
                    'no_wa'         => '081234568' . str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                    'kelas_jurusan' => $kelas,
                    'angkatan'      => $angkatan,
                    'keting'        => false,
                ]
            );
            $akunKelas->roles()->sync([$mahasiswaRole->id]);
        }
    }
}