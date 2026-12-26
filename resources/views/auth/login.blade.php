@extends('layouts.app')

@section('title', 'Login Akademik — ITDS Zoom Tracker')

@section('content')
<div class="max-w-md mx-auto mt-8 bg-white rounded-2xl shadow-xl overflow-hidden border border-slate-200">
    <div class="bg-itds-blue px-6 py-6 text-center border-b-4 border-itds-gold">
        <img src="{{ asset('logo-itds.png') }}" alt="Logo ITDS" class="w-20 h-20 mx-auto mb-3 rounded-full bg-white p-1 border-2 border-itds-gold shadow-lg object-contain">
        <h2 class="text-xl font-extrabold text-white tracking-wide">PORTAL PRESENSI HYBRID</h2>
        <p class="text-itds-gold text-xs font-bold uppercase mt-1">
            ITDS Lubuk Pakam — Akademi Teknik Deli Serdang
        </p>
    </div>

    <form action="{{ route('login.process') }}" method="POST" class="p-6 space-y-5">
        @csrf

        @if($errors->any())
            <div class="bg-red-50 border-l-4 border-itds-red text-red-700 p-3 text-sm rounded">
                {{ $errors->first() }}
            </div>
        @endif

        <div>
            <label for="nomor_induk" class="block text-sm font-bold text-slate-700 mb-1">
                Nomor Induk Akademik (NIM / NIDN)
            </label>
            <input type="text" name="nomor_induk" id="nomor_induk" value="{{ old('nomor_induk') }}" required
                placeholder="Masukkan NIM Mahasiswa atau NIDN Dosen"
                class="w-full px-4 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-itds-blue focus:border-itds-blue outline-none transition text-sm font-medium">
        </div>

        <div>
            <label for="kode_kelas" class="block text-sm font-bold text-slate-700 mb-1">
                Kode Kelas Mata Kuliah
            </label>
            <input type="text" name="kode_kelas" id="kode_kelas" required
                placeholder="Masukkan Kode Kelas sesuai Mata Kuliah"
                class="w-full px-4 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-itds-blue focus:border-itds-blue outline-none transition text-sm font-semibold uppercase">
        </div>

        <button type="submit"
            class="w-full bg-itds-blue hover:bg-itds-darkBlue text-white font-extrabold py-3 rounded-lg shadow-md border-b-4 border-itds-gold transition tracking-wide">
            MASUK KE DASBOR KELAS
        </button>
    </form>
</div>
@endsection
