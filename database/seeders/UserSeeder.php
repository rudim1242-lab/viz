<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed data pengguna awal untuk seluruh role Viz3D:
     * S1 Pemilik, S2 Admin, S3 Desainer (Internal & Freelance), dan S4 Klien.
     */
    public function run(): void
    {
        $daftarUser = [
            [
                'name'                => 'Pemilik Viz3D',
                'username'            => 'pemilik',
                'email'               => 'pemilik@viz3d.id',
                'no_whatsapp'         => '081234567801',
                'level'               => 'pemilik',
                'tipe_desainer'       => null,
                'spesialisasi'        => null,
                'status_ketersediaan' => 'Tersedia',
                'status_akun'         => 'Aktif',
                'komisi_persen'       => null,
                'sampel_portofolio'   => null,
                'password'            => Hash::make('password'),
            ],
            [
                'name'                => 'Admin Viz3D',
                'username'            => 'admin',
                'email'               => 'admin@viz3d.id',
                'no_whatsapp'         => '081234567802',
                'level'               => 'admin',
                'tipe_desainer'       => null,
                'spesialisasi'        => null,
                'status_ketersediaan' => 'Tersedia',
                'status_akun'         => 'Aktif',
                'komisi_persen'       => null,
                'sampel_portofolio'   => null,
                'password'            => Hash::make('password'),
            ],
            [
                'name'                => 'Raka Pratama',
                'username'            => 'desainer',
                'email'               => 'raka@viz3d.id',
                'no_whatsapp'         => '081234567803',
                'level'               => 'desainer',
                'tipe_desainer'       => 'internal',
                'spesialisasi'        => 'Desain Grafis, 3D Modelling',
                'status_ketersediaan' => 'Tersedia',
                'status_akun'         => 'Aktif',
                'komisi_persen'       => 80,
                'sampel_portofolio'   => json_encode([
                    'assets/images/Dontwsteyourtime.png',
                    'assets/images/ruang_dapur.png',
                    'assets/3D/udin_man.glb',
                ]),
                'password'            => Hash::make('password'),
            ],
            [
                'name'                => 'Nadia Putri',
                'username'            => 'nadia_freelance',
                'email'               => 'nadia@viz3d.id',
                'no_whatsapp'         => '081234567804',
                'level'               => 'desainer',
                'tipe_desainer'       => 'freelance',
                'spesialisasi'        => 'Desain Grafis',
                'status_ketersediaan' => 'Tersedia',
                'status_akun'         => 'Menunggu Verifikasi Admin',
                'komisi_persen'       => null,
                'sampel_portofolio'   => json_encode([
                    'assets/images/ripa_ahay.png',
                    'assets/images/ver ripa ahay.png',
                    'assets/images/UDIN.png',
                ]),
                'password'            => Hash::make('password'),
            ],
            [
                'name'                => 'Andi Wijaya',
                'username'            => 'klien1',
                'email'               => 'klien1@viz3d.id',
                'no_whatsapp'         => '081234567805',
                'level'               => 'klien',
                'tipe_desainer'       => null,
                'spesialisasi'        => null,
                'status_ketersediaan' => 'Tersedia',
                'status_akun'         => 'Aktif',
                'komisi_persen'       => null,
                'sampel_portofolio'   => null,
                'password'            => Hash::make('password'),
            ],
        ];

        foreach ($daftarUser as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                $data
            );
        }
    }
}
