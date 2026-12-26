@extends('layouts.app')

@section('title', 'Dasbor Validasi Dosen — ITDS Zoom Tracker')

@section('content')
<div class="space-y-8">
    <div class="bg-itds-blue rounded-xl p-6 text-white shadow-md border-l-8 border-itds-gold">
        <span class="bg-itds-gold text-slate-900 text-xs font-extrabold px-3 py-1 rounded-full uppercase">
            Panel Validasi Dosen Pengampu
        </span>
        <h1 class="text-2xl font-bold mt-2">{{ auth()->user()->name }}</h1>
        <p class="text-sm text-blue-100">NIDN: <strong class="text-itds-gold">{{ auth()->user()->nomor_induk }}</strong> | Tinjau durasi keikutsertaan mahasiswa dan validasi status kehadiran akhir.</p>
    </div>

    @foreach($sessions as $session)
    <div class="bg-white rounded-xl shadow border border-slate-200 overflow-hidden">
        <div class="bg-itds-blue px-6 py-4 border-b-4 border-itds-gold flex flex-col sm:flex-row justify-between sm:items-center gap-2">
            <div>
                <h2 class="text-white font-bold text-lg">{{ $session->title }}</h2>
                <p class="text-xs text-blue-100">
                    Meeting ID: <span class="text-itds-gold font-mono font-bold">{{ $session->meeting_id }}</span> |
                    Jadwal: {{ $session->start_time->format('d M Y, H:i') }} - {{ $session->end_time->format('H:i') }} WIB
                </p>
            </div>
            <span class="bg-white/10 text-itds-gold border border-itds-gold text-xs font-bold px-3 py-1.5 rounded-lg">
                Total Partisipan: {{ $session->attendances->count() }} Mahasiswa
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="bg-slate-100 text-slate-700 border-b border-slate-200 uppercase text-xs font-bold">
                        <th class="py-3.5 px-4">NIM</th>
                        <th class="py-3.5 px-4">Nama Mahasiswa</th>
                        <th class="py-3.5 px-4">Jam Join</th>
                        <th class="py-3.5 px-4">Jam Leave</th>
                        <th class="py-3.5 px-4 text-center">Durasi Tercatat</th>
                        <th class="py-3.5 px-4 text-center">Status Saat Ini</th>
                        <th class="py-3.5 px-4 text-center">Aksi Validasi Dosen</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($session->attendances as $att)
                    <tr class="hover:bg-blue-50/40 transition">
                        <td class="py-3.5 px-4 font-mono font-bold text-itds-blue">{{ $att->mahasiswa->nomor_induk }}</td>
                        <td class="py-3.5 px-4 font-semibold text-slate-800">{{ $att->mahasiswa->name }}</td>
                        <td class="py-3.5 px-4 text-slate-600">{{ $att->join_time ? $att->join_time->format('H:i:s') : '-' }}</td>
                        <td class="py-3.5 px-4 text-slate-600">{{ $att->leave_time ? $att->leave_time->format('H:i:s') : '-' }}</td>
                        <td class="py-3.5 px-4 text-center">
                            @if($att->duration_minutes >= 45)
                                <span class="bg-blue-100 text-itds-blue font-extrabold px-2.5 py-1 rounded text-xs">
                                    {{ $att->duration_minutes }} Menit (Memenuhi)
                                </span>
                            @else
                                <span class="bg-red-100 text-red-700 font-extrabold px-2.5 py-1 rounded text-xs">
                                    {{ $att->duration_minutes }} Menit (Singkat)
                                </span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            @if($att->status === 'Hadir')
                                <span class="bg-emerald-100 text-emerald-800 border border-emerald-300 font-bold px-3 py-1 rounded-full text-xs">✓ Hadir</span>
                            @else
                                <span class="bg-amber-100 text-amber-800 border border-amber-300 font-bold px-3 py-1 rounded-full text-xs">Belum Hadir</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <form action="{{ route('dosen.validate', $att->id) }}" method="POST" class="inline-flex space-x-2">
                                @csrf
                                @method('PATCH')
                                @if($att->status === 'Belum Hadir')
                                    <input type="hidden" name="status" value="Hadir">
                                    <button type="submit" class="bg-itds-gold hover:bg-itds-goldHover text-slate-900 font-bold px-3 py-1.5 rounded-lg text-xs shadow transition">
                                        ✓ Validasi Hadir
                                    </button>
                                @else
                                    <input type="hidden" name="status" value="Belum Hadir">
                                    <button type="submit" class="bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold px-3 py-1.5 rounded-lg text-xs transition">
                                        Batalkan (Set Belum Hadir)
                                    </button>
                                @endif
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-6 text-center text-slate-500">Belum ada data log kehadiran mahasiswa pada sesi ini.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endforeach
</div>
@endsection
