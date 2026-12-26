@extends('layouts.app')

@section('title', 'Dasbor Mahasiswa — ITDS Zoom Tracker')

@section('content')
<div class="space-y-8">
    <div class="bg-gradient-to-r from-itds-blue to-itds-darkBlue rounded-xl p-6 text-white shadow-md border-l-8 border-itds-gold">
        <span class="bg-itds-gold text-slate-900 text-xs font-extrabold px-3 py-1 rounded-full uppercase">
            Dasbor Transparansi Mahasiswa
        </span>
        <h1 class="text-2xl font-bold mt-2">Selamat Datang, {{ auth()->user()->name }}</h1>
        <p class="text-sm text-blue-100">NIM: <strong class="text-itds-gold">{{ auth()->user()->nomor_induk }}</strong> | Pantau durasi kehadiran sesi Zoom perkuliahan hybrid secara transparan.</p>
    </div>

    <div class="bg-white rounded-xl shadow border border-slate-200 overflow-hidden">
        <div class="bg-itds-blue px-6 py-4 flex justify-between items-center">
            <h2 class="text-white font-bold text-base">Jadwal Sesi Perkuliahan Zoom</h2>
            <span class="text-xs bg-itds-gold text-slate-900 font-bold px-2.5 py-1 rounded">Sinkronisasi API Aktif</span>
        </div>
        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($sessions as $session)
            <div class="border border-slate-200 rounded-lg p-4 hover:border-itds-blue transition bg-slate-50/50 flex flex-col justify-between">
                <div>
                    <span class="text-xs font-bold text-itds-blue uppercase">Meeting ID: {{ $session->meeting_id }}</span>
                    <h3 class="font-bold text-slate-800 text-lg mt-1">{{ $session->title }}</h3>
                    <p class="text-xs text-slate-600 mt-1">Dosen Pengampu: <strong>{{ $session->dosen->name }}</strong></p>
                    <p class="text-xs text-slate-500 mt-1">
                        Waktu: {{ $session->start_time->format('d M Y, H:i') }} - {{ $session->end_time->format('H:i') }} WIB
                    </p>
                </div>
                <div class="mt-4">
                    <form action="{{ route('mahasiswa.join', $session->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full bg-itds-gold hover:bg-itds-goldHover text-slate-900 font-bold py-2 px-4 rounded-lg text-sm shadow transition">
                            Gabung Sesi & Catat Jam Masuk (Join)
                        </button>
                    </form>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    <div class="bg-white rounded-xl shadow border border-slate-200 overflow-hidden">
        <div class="bg-itds-blue px-6 py-4 border-b-2 border-itds-gold">
            <h2 class="text-white font-bold text-base">Riwayat & Transparansi Durasi Kehadiran Anda</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-100 text-slate-700 border-b border-slate-200 uppercase text-xs font-bold">
                        <th class="py-3.5 px-4">Mata Kuliah / Sesi</th>
                        <th class="py-3.5 px-4">Meeting ID</th>
                        <th class="py-3.5 px-4">Jam Masuk (Join)</th>
                        <th class="py-3.5 px-4">Jam Keluar (Leave)</th>
                        <th class="py-3.5 px-4 text-center">Durasi</th>
                        <th class="py-3.5 px-4 text-center">Status Validasi Dosen</th>
                        <th class="py-3.5 px-4 text-center">Aksi Sesi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($attendances as $item)
                    <tr class="hover:bg-blue-50/40 transition">
                        <td class="py-3.5 px-4 font-semibold text-slate-800">{{ $item->zoomSession->title }}</td>
                        <td class="py-3.5 px-4 font-mono text-xs text-itds-blue font-bold">{{ $item->zoomSession->meeting_id }}</td>
                        <td class="py-3.5 px-4 text-slate-600">{{ $item->join_time ? $item->join_time->format('H:i:s') . ' WIB' : '-' }}</td>
                        <td class="py-3.5 px-4 text-slate-600">{{ $item->leave_time ? $item->leave_time->format('H:i:s') . ' WIB' : 'Masih di ruang Zoom' }}</td>
                        <td class="py-3.5 px-4 text-center">
                            <span class="font-bold {{ $item->duration_minutes >= 45 ? 'text-itds-blue' : 'text-amber-600' }}">
                                {{ $item->duration_minutes }} Menit
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            @if($item->status === 'Hadir')
                                <span class="bg-emerald-100 text-emerald-800 border border-emerald-300 font-bold px-3 py-1 rounded-full text-xs">✓ Hadir</span>
                            @else
                                <span class="bg-amber-100 text-amber-800 border border-amber-300 font-bold px-3 py-1 rounded-full text-xs">⏳ Belum Hadir</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            @if(!$item->leave_time)
                            <form action="{{ route('mahasiswa.leave', $item->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white text-xs font-bold px-3 py-1.5 rounded shadow">
                                    Catat Leave
                                </button>
                            </form>
                            @else
                            <span class="text-xs text-slate-400">Sesi Selesai</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-6 text-center text-slate-500">Belum ada riwayat sesi kehadiran Zoom.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
