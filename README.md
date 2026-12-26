# Sistem Web-Based Zoom Session Tracker (ITDS Lubuk Pakam)

**Judul Proyek Akhir:**
> *Rancang Bangun Sistem Web-Based Zoom Session Tracker untuk Analisis Durasi Kehadiran Mahasiswa Berbasis Integrasi API pada Perkuliahan Hybrid di ITDS Lubuk Pakam*

**Tim Pengembang:** Silvia Susan Manalu & Puteri Tabita

---

## Struktur Folder Lengkap Proyek
Seluruh struktur arsitektur MVC Laravel telah tersedia di dalam folder ini:
- `app/Http/Controllers/` — Berisi `AuthController.php` dan `DashboardController.php`
- `app/Models/` — Berisi `User.php`, `ZoomSession.php`, dan `Attendance.php`
- `database/migrations/` — Berisi 3 file migrasi tabel (`users`, `zoom_sessions`, `attendances`)
- `database/seeders/` — Berisi `DatabaseSeeder.php` (data awal Dosen & Mahasiswa)
- `database/db_zoom_itds.sql` — File SQL siap impor ke HeidiSQL / phpMyAdmin Laragon
- `resources/views/` — Berisi Blade Template (`layouts/app.blade.php`, `auth/login.blade.php`, `dashboard/mahasiswa.blade.php`, `dashboard/dosen.blade.php`)
- `routes/web.php` — Definisi rute autentikasi, dasbor mahasiswa, dan validasi dosen
- `index.php` & `artisan` — Entry point aplikasi yang dapat langsung dijalankan dari VS Code maupun Laragon

---

## Cara Menjalankan Proyek dari Awal (Step-by-Step)

### Cara 1: Menjalankan Langsung dari Terminal VS Code (Paling Cepat)
1. Di **VS Code** yang sedang membuka folder `itds-zoom-tracker` ini, tekan **`Ctrl + ` `** (atau klik menu **Terminal -> New Terminal** di bagian atas).
2. *(Opsional)* Jika muncul pita biru **"Restricted Mode"** di bagian atas VS Code, klik tombol **"Manage"** lalu klik **"Trust"** agar terminal VS Code aktif.
3. Ketik perintah berikut di Terminal VS Code untuk menyiapkan database & data awal:
   ```bash
   php artisan migrate:fresh --seed
   ```
4. Jalankan server aplikasi dengan perintah:
   ```bash
   php artisan serve
   ```
5. Buka browser (Chrome/Edge) dan kunjungi:
   **http://127.0.0.1:8000**

---

### Cara 2: Menjalankan Melalui Laragon (`C:\laragon\www`)
1. Salin (*Copy*) seluruh folder **`itds-zoom-tracker`** ini ke dalam folder **`C:\laragon\www\itds-zoom-tracker`**.
2. Buka aplikasi **Laragon**, lalu klik tombol **Start All** (agar Apache & MySQL menyala).
3. Buka browser dan akses:
   **http://localhost/itds-zoom-tracker** atau **http://itds-zoom-tracker.test**
   *(Database `db_zoom_itds` beserta tabel dan akun Dosen/Mahasiswa akan otomatis dibuat di MySQL Laragon saat halaman pertama kali dibuka!)*

---

## Akun Login Pengujian
| Peran | Nomor Induk (`NIM` / `NIDN`) | Nama Pengguna | Password |
| :--- | :--- | :--- | :--- |
| **Dosen Pengampu** | `0114088901` | Ir. Hendra Pratama, M.Kom. | `password123` |
| **Mahasiswa 1** | `220101001` | Silvia Susan Manalu | `password123` |
| **Mahasiswa 2** | `220101002` | Puteri Tabita | `password123` |
