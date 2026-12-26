<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\ZoomSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DashboardController extends Controller
{
    // 1. Tampilan Dashboard Mahasiswa
    public function mahasiswaIndex()
    {
        abort_if(Auth::user()->role !== 'mahasiswa', 403, 'Akses khusus Mahasiswa.');

        $sessions = ZoomSession::with('dosen')->latest('start_time')->get();
        $attendances = Attendance::with(['zoomSession.dosen'])
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        return view('dashboard.mahasiswa', compact('sessions', 'attendances'));
    }

    // 2. Trigger Join Sesi Zoom oleh Mahasiswa + Redirect langsung ke Aplikasi Zoom
    public function recordJoin(ZoomSession $session)
    {
        Attendance::firstOrCreate(
            [
                'user_id'         => Auth::id(),
                'zoom_session_id' => $session->id,
            ],
            [
                'join_time'        => Carbon::now(),
                'duration_minutes' => 0,
                'status'           => 'Belum Hadir',
            ]
        );

        $cleanMeetingId = preg_replace('/\D+/', '', $session->meeting_id);
        $displayName = rawurlencode(Auth::user()->nomor_induk . ' - ' . Auth::user()->name);
        $zoomAppUrl = "zoommtg://zoom.us/join?confno={$cleanMeetingId}&uname={$displayName}";

        return back()
            ->with('success', 'Waktu bergabung (Join Time) berhasil dicatat! Membuka aplikasi Zoom...')
            ->with('zoom_launch_url', $zoomAppUrl);
    }

    // 3. Trigger Leave Sesi Zoom & Kalkulasi Durasi Otomatis
    public function recordLeave(Attendance $attendance)
    {
        abort_if($attendance->user_id !== Auth::id(), 403);

        $leaveTime = Carbon::now();
        $joinTime  = Carbon::parse($attendance->join_time);
        $duration  = max(1, $joinTime->diffInMinutes($leaveTime));

        $attendance->update([
            'leave_time'       => $leaveTime,
            'duration_minutes' => $duration,
        ]);

        return back()->with('success', "Waktu keluar tercatat. Total durasi kehadiran: {$duration} menit.");
    }

    // 4. Tampilan Dashboard Dosen
    public function dosenIndex()
    {
        abort_if(Auth::user()->role !== 'dosen', 403, 'Akses khusus Dosen.');

        $sessions = ZoomSession::with(['attendances.mahasiswa'])
            ->where('dosen_id', Auth::id())
            ->latest('start_time')
            ->get();

        return view('dashboard.dosen', compact('sessions'));
    }

    // 5. Aksi Validasi Dosen (Ubah Status "Belum Hadir" <-> "Hadir")
    public function validateAttendance(Request $request, Attendance $attendance)
    {
        abort_if(Auth::user()->role !== 'dosen', 403);

        $request->validate([
            'status' => 'required|in:Hadir,Belum Hadir',
        ]);

        $attendance->update([
            'status' => $request->status,
        ]);

        return back()->with(
            'success',
            "Status kehadiran {$attendance->mahasiswa->name} ({$attendance->mahasiswa->nomor_induk}) berhasil diperbarui menjadi '{$request->status}'."
        );
    }
}
