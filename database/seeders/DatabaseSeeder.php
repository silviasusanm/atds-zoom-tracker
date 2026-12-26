<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $dosenId = DB::table('users')->insertGetId([
            'nomor_induk' => '0114088901',
            'name'        => 'Ir. Hendra Pratama, M.Kom.',
            'role'        => 'dosen',
            'password'    => Hash::make('password123'),
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        $mhs1 = DB::table('users')->insertGetId([
            'nomor_induk' => '220101001',
            'name'        => 'Silvia Susan Manalu',
            'role'        => 'mahasiswa',
            'password'    => Hash::make('password123'),
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        $mhs2 = DB::table('users')->insertGetId([
            'nomor_induk' => '220101002',
            'name'        => 'Puteri Tabita',
            'role'        => 'mahasiswa',
            'password'    => Hash::make('password123'),
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        $sessionId = DB::table('zoom_sessions')->insertGetId([
            'title'      => 'Rekayasa Perangkat Lunak - Pertemuan 6 (Hybrid)',
            'meeting_id' => '892 4410 7721',
            'dosen_id'   => $dosenId,
            'start_time' => Carbon::today()->setTime(8, 0, 0),
            'end_time'   => Carbon::today()->setTime(9, 40, 0),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('attendances')->insert([
            [
                'user_id'          => $mhs1,
                'zoom_session_id'  => $sessionId,
                'join_time'        => Carbon::today()->setTime(8, 2, 15),
                'leave_time'       => Carbon::today()->setTime(9, 38, 40),
                'duration_minutes' => 96,
                'status'           => 'Hadir',
                'created_at'       => now(),
                'updated_at'       => now(),
            ],
            [
                'user_id'          => $mhs2,
                'zoom_session_id'  => $sessionId,
                'join_time'        => Carbon::today()->setTime(8, 5, 0),
                'leave_time'       => Carbon::today()->setTime(8, 20, 0),
                'duration_minutes' => 15,
                'status'           => 'Belum Hadir',
                'created_at'       => now(),
                'updated_at'       => now(),
            ],
        ]);
    }
}
