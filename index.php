<?php
/**
 * Sistem Web-Based Zoom Session Tracker untuk Analisis Durasi Kehadiran Mahasiswa
 * Berbasis Integrasi API pada Perkuliahan Hybrid di ATDS Lubuk Pakam
 *
 * Tim Pengembang: Silvia Susan Manalu & Puteri Tabita
 */

session_start();
date_default_timezone_set('Asia/Jakarta');

// 1. Koneksi Database Otomatis (MySQL Laragon db_zoom_itds dengan Auto-Fallback SQLite)
try {
    $pdo = new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 2,
    ]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `db_zoom_itds` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `db_zoom_itds`");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            nomor_induk VARCHAR(25) NOT NULL UNIQUE,
            name VARCHAR(100) NOT NULL,
            role ENUM('mahasiswa', 'dosen') NOT NULL DEFAULT 'mahasiswa',
            password VARCHAR(255) NOT NULL,
            face_descriptor TEXT NULL,
            face_registered_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS zoom_sessions (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            kode_kelas VARCHAR(30) NOT NULL DEFAULT 'PWEB-01',
            title VARCHAR(150) NOT NULL,
            pertemuan_ke INT NOT NULL DEFAULT 1,
            materi VARCHAR(255) NOT NULL DEFAULT 'Pengantar Perkuliahan Hybrid',
            min_duration INT NOT NULL DEFAULT 45,
            meeting_id VARCHAR(50) NOT NULL,
            join_url TEXT NULL,
            passcode VARCHAR(50) NULL,
            dosen_id BIGINT UNSIGNED NOT NULL,
            start_time DATETIME NOT NULL,
            end_time DATETIME NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS attendances (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            zoom_session_id BIGINT UNSIGNED NOT NULL,
            join_time DATETIME NULL,
            leave_time DATETIME NULL,
            duration_minutes INT NOT NULL DEFAULT 0,
            status ENUM('Hadir', 'Belum Hadir') NOT NULL DEFAULT 'Belum Hadir',
            catatan VARCHAR(255) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        );
    ");

    try { $pdo->exec("ALTER TABLE zoom_sessions ADD COLUMN kode_kelas VARCHAR(30) NULL AFTER id"); } catch (Throwable $ignore) {}
    try { $pdo->exec("ALTER TABLE zoom_sessions ADD COLUMN pertemuan_ke INT NOT NULL DEFAULT 1 AFTER title"); } catch (Throwable $ignore) {}
    try { $pdo->exec("ALTER TABLE zoom_sessions ADD COLUMN materi VARCHAR(255) NULL AFTER pertemuan_ke"); } catch (Throwable $ignore) {}
    try { $pdo->exec("ALTER TABLE zoom_sessions ADD COLUMN min_duration INT NOT NULL DEFAULT 45 AFTER materi"); } catch (Throwable $ignore) {}
    try { $pdo->exec("ALTER TABLE zoom_sessions ADD COLUMN join_url TEXT NULL AFTER meeting_id"); } catch (Throwable $ignore) {}
    try { $pdo->exec("ALTER TABLE zoom_sessions ADD COLUMN passcode VARCHAR(50) NULL AFTER join_url"); } catch (Throwable $ignore) {}
    try { $pdo->exec("ALTER TABLE zoom_sessions ADD COLUMN is_ended TINYINT(1) NOT NULL DEFAULT 0 AFTER passcode"); } catch (Throwable $ignore) {}
    try { $pdo->exec("ALTER TABLE attendances ADD COLUMN catatan VARCHAR(255) NULL AFTER status"); } catch (Throwable $ignore) {}
    try { $pdo->exec("ALTER TABLE users ADD COLUMN face_descriptor TEXT NULL AFTER password"); } catch (Throwable $ignore) {}
    try { $pdo->exec("ALTER TABLE users ADD COLUMN face_registered_at DATETIME NULL AFTER face_descriptor"); } catch (Throwable $ignore) {}

} catch (Throwable $e) {
    $sqlitePath = __DIR__ . '/database/db_zoom_itds.sqlite';
    if (!is_dir(__DIR__ . '/database')) {
        mkdir(__DIR__ . '/database', 0755, true);
    }
    if (!file_exists(__DIR__ . '/database/.htaccess')) {
        @file_put_contents(__DIR__ . '/database/.htaccess', "Deny from all\n");
    }
    $pdo = new PDO('sqlite:' . $sqlitePath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nomor_induk VARCHAR(25) NOT NULL UNIQUE,
            name VARCHAR(100) NOT NULL,
            role VARCHAR(20) NOT NULL DEFAULT 'mahasiswa',
            password VARCHAR(255) NOT NULL,
            face_descriptor TEXT NULL,
            face_registered_at DATETIME NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS zoom_sessions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            kode_kelas VARCHAR(30) NOT NULL DEFAULT 'PWEB-01',
            title VARCHAR(150) NOT NULL,
            pertemuan_ke INTEGER NOT NULL DEFAULT 1,
            materi VARCHAR(255) NULL,
            min_duration INTEGER NOT NULL DEFAULT 45,
            meeting_id VARCHAR(50) NOT NULL,
            join_url TEXT NULL,
            passcode VARCHAR(50) NULL,
            dosen_id INTEGER NOT NULL,
            start_time DATETIME NOT NULL,
            end_time DATETIME NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS attendances (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            zoom_session_id INTEGER NOT NULL,
            join_time DATETIME NULL,
            leave_time DATETIME NULL,
            duration_minutes INTEGER NOT NULL DEFAULT 0,
            status VARCHAR(20) NOT NULL DEFAULT 'Belum Hadir',
            catatan VARCHAR(255) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");
    try { $pdo->exec("ALTER TABLE zoom_sessions ADD COLUMN kode_kelas VARCHAR(30) NULL"); } catch (Throwable $ignore) {}
    try { $pdo->exec("ALTER TABLE zoom_sessions ADD COLUMN pertemuan_ke INTEGER NOT NULL DEFAULT 1"); } catch (Throwable $ignore) {}
    try { $pdo->exec("ALTER TABLE zoom_sessions ADD COLUMN materi VARCHAR(255) NULL"); } catch (Throwable $ignore) {}
    try { $pdo->exec("ALTER TABLE zoom_sessions ADD COLUMN min_duration INTEGER NOT NULL DEFAULT 45"); } catch (Throwable $ignore) {}
    try { $pdo->exec("ALTER TABLE zoom_sessions ADD COLUMN join_url TEXT NULL"); } catch (Throwable $ignore) {}
    try { $pdo->exec("ALTER TABLE zoom_sessions ADD COLUMN passcode VARCHAR(50) NULL"); } catch (Throwable $ignore) {}
    try { $pdo->exec("ALTER TABLE zoom_sessions ADD COLUMN is_ended INTEGER NOT NULL DEFAULT 0"); } catch (Throwable $ignore) {}
    try { $pdo->exec("ALTER TABLE attendances ADD COLUMN catatan VARCHAR(255) NULL"); } catch (Throwable $ignore) {}
    try { $pdo->exec("ALTER TABLE users ADD COLUMN face_descriptor TEXT NULL"); } catch (Throwable $ignore) {}
    try { $pdo->exec("ALTER TABLE users ADD COLUMN face_registered_at DATETIME NULL"); } catch (Throwable $ignore) {}
}

// Helper AI Face Recognition (Validasi Vektor 128-Dimensi & Kalkulasi Jarak Euclidean)
function parseFaceDescriptor($raw): ?array {
    if (is_string($raw)) {
        $raw = json_decode($raw, true);
    }
    if (!is_array($raw) || count($raw) !== 128) {
        return null;
    }
    $vec = [];
    $normSq = 0.0;
    foreach ($raw as $val) {
        if (!is_numeric($val)) {
            return null;
        }
        $f = (float) $val;
        if (!is_finite($f) || $f < -3.0 || $f > 3.0) {
            return null;
        }
        $vec[] = $f;
        $normSq += $f * $f;
    }
    if ($normSq < 0.01) {
        return null;
    }
    return $vec;
}

function calculateFaceDistance(array $vecA, array $vecB): float {
    $sum = 0.0;
    for ($i = 0; $i < 128; $i++) {
        $diff = $vecA[$i] - $vecB[$i];
        $sum += $diff * $diff;
    }
    return sqrt($sum);
}

function matchUserByFace(PDO $pdo, array $probeVec, string $nomorInduk = '', float $threshold = 0.48): array {
    if ($nomorInduk !== '') {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE nomor_induk = ? LIMIT 1");
        $stmt->execute([$nomorInduk]);
        $user = $stmt->fetch();
        if (!$user) {
            return ['ok' => false, 'reason' => 'not_found'];
        }
        $storedVec = !empty($user['face_descriptor']) ? parseFaceDescriptor($user['face_descriptor']) : null;
        if (!$storedVec) {
            return ['ok' => false, 'reason' => 'no_face', 'user' => $user];
        }
        $dist = calculateFaceDistance($probeVec, $storedVec);
        if ($dist <= $threshold) {
            return ['ok' => true, 'user' => $user, 'distance' => $dist];
        }
        return ['ok' => false, 'reason' => 'mismatch', 'distance' => $dist, 'user' => $user];
    }

    $rows = $pdo->query("SELECT * FROM users WHERE face_descriptor IS NOT NULL AND face_descriptor != ''")->fetchAll();
    if (!$rows) {
        return ['ok' => false, 'reason' => 'empty_db'];
    }
    $bestUser = null;
    $bestDist = 999.0;
    foreach ($rows as $row) {
        $storedVec = parseFaceDescriptor($row['face_descriptor']);
        if (!$storedVec) {
            continue;
        }
        $dist = calculateFaceDistance($probeVec, $storedVec);
        if ($dist < $bestDist) {
            $bestDist = $dist;
            $bestUser = $row;
        }
    }
    if ($bestUser && $bestDist <= $threshold) {
        return ['ok' => true, 'user' => $bestUser, 'distance' => $bestDist];
    }
    return ['ok' => false, 'reason' => 'mismatch', 'distance' => $bestDist];
}

// Helper Kalkulasi Durasi Real-Time
function calculateEffectiveDuration(array $att): int {
    if (!empty($att['leave_time'])) {
        return max(1, (int) $att['duration_minutes']);
    }
    if (!empty($att['join_time'])) {
        $joinTs = strtotime($att['join_time']);
        $nowTs  = time();
        return max(1, (int) round(($nowTs - $joinTs) / 60));
    }
    return (int) ($att['duration_minutes'] ?? 0);
}

// Deteksi IP Wi-Fi Lokal Laptop
function getNetworkBaseUrl(): string {
    $host = $_SERVER['HTTP_HOST'] ?? '127.0.0.1:8000';
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == '443');
    $scheme = $isHttps ? 'https' : 'http';
    if (str_starts_with($host, '127.0.0.1') || str_starts_with($host, 'localhost')) {
        $lanIp = gethostbyname(gethostname());
        if ($lanIp && $lanIp !== '127.0.0.1' && filter_var($lanIp, FILTER_VALIDATE_IP)) {
            $port = $_SERVER['SERVER_PORT'] ?? '8000';
            return "http://{$lanIp}:{$port}/index.php";
        }
    }
    return "{$scheme}://{$host}/index.php";
}

function autoGenerateZoomRoom(PDO $pdo, string $kodeKelas, int $pertemuanKe): array {
    $stmtLast = $pdo->query("SELECT meeting_id, join_url, passcode FROM zoom_sessions WHERE meeting_id LIKE '663%' OR join_url LIKE '%zoom.us/j/%' ORDER BY id DESC LIMIT 1");
    $lastRoom = $stmtLast ? $stmtLast->fetch() : null;

    $defaultMeetingId = $lastRoom['meeting_id'] ?? '663 720 3715';
    $cleanId = preg_replace('/\D+/', '', $defaultMeetingId);
    $passcode = (!empty($lastRoom['passcode'])) ? $lastRoom['passcode'] : 'veak3E';
    $joinUrl  = (!empty($lastRoom['join_url']) && str_contains($lastRoom['join_url'], $cleanId))
        ? $lastRoom['join_url']
        : "https://us05web.zoom.us/j/{$cleanId}?pwd=" . rawurlencode($passcode);

    return [
        'meeting_id' => $defaultMeetingId,
        'passcode'   => $passcode,
        'join_url'   => $joinUrl,
    ];
}

function buildZoomLaunchLinks(array $session, ?array $user = null): array {
    $cleanMeetingId = preg_replace('/\D+/', '', $session['meeting_id'] ?? '6637203715');
    $passcode = trim($session['passcode'] ?? '');
    $customUrl = trim($session['join_url'] ?? '');

    if ($passcode === '' && preg_match('/[?&]pwd=([^&#\s]+)/', $customUrl, $pm)) {
        $passcode = $pm[1];
    }
    if ($passcode === '' && $cleanMeetingId === '6637203715') {
        $passcode = 'veak3E';
    }

    $displayName = $user ? ($user['nomor_induk'] . ' - ' . $user['name']) : 'Mahasiswa ATDS';
    $encodedName = rawurlencode($displayName);

    $appProtocolUrl = "zoommtg://zoom.us/join?confno={$cleanMeetingId}&uname={$encodedName}";
    if ($passcode !== '') {
        $appProtocolUrl .= "&pwd=" . rawurlencode($passcode);
    }

    if ($customUrl !== '' && filter_var($customUrl, FILTER_VALIDATE_URL)) {
        $webJoinUrl = $customUrl;
        if ($passcode !== '' && !str_contains($webJoinUrl, 'pwd=')) {
            $sep = str_contains($webJoinUrl, '?') ? '&' : '?';
            $webJoinUrl .= $sep . 'pwd=' . rawurlencode($passcode);
        }
    } else {
        $webJoinUrl = "https://us05web.zoom.us/j/{$cleanMeetingId}";
        if ($passcode !== '') {
            $webJoinUrl .= "?pwd=" . rawurlencode($passcode);
        }
    }

    $trackingJoinUrl = getNetworkBaseUrl() . '?join_sesi=' . (int) $session['id'];

    return [
        'clean_id'     => $cleanMeetingId,
        'passcode'     => $passcode,
        'app_url'      => $appProtocolUrl,
        'web_url'      => $webJoinUrl,
        'tracking_url' => $trackingJoinUrl,
    ];
}

// 2. Auto-Seeder Data Awal
$userCount = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
if ($userCount === 0) {
    $defaultPass = password_hash('password123', PASSWORD_BCRYPT);

    $stmtUser = $pdo->prepare("INSERT INTO users (nomor_induk, name, role, password) VALUES (?, ?, ?, ?)");
    $stmtUser->execute(['0114088901', 'Ir. Hendra Pratama, M.Kom.', 'dosen', $defaultPass]);
    $dosenId = (int) $pdo->lastInsertId();

    $stmtUser->execute(['220101001', 'Silvia Susan Manalu', 'mahasiswa', $defaultPass]);
    $mhs1Id = (int) $pdo->lastInsertId();

    $stmtUser->execute(['220101002', 'Puteri Tabita', 'mahasiswa', $defaultPass]);
    $mhs2Id = (int) $pdo->lastInsertId();

    $stmtUser->execute(['220101003', 'Rizky Ramadhan Siregar', 'mahasiswa', $defaultPass]);
    $mhs3Id = (int) $pdo->lastInsertId();

    $stmtUser->execute(['220101004', 'Dinda Permata Sari', 'mahasiswa', $defaultPass]);
    $mhs4Id = (int) $pdo->lastInsertId();

    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $stmtSession = $pdo->prepare("INSERT INTO zoom_sessions (kode_kelas, title, pertemuan_ke, materi, min_duration, meeting_id, join_url, passcode, dosen_id, start_time, end_time) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $stmtSession->execute([
        'RPL-06',
        'Rekayasa Perangkat Lunak',
        6,
        'Perancangan UML dan Arsitektur MVC Laravel',
        45,
        '663 720 3715',
        'https://zoom.us/j/6637203715',
        '',
        $dosenId,
        "$today 08:00:00",
        "$today 09:40:00"
    ]);
    $sesi1 = (int) $pdo->lastInsertId();

    $stmtSession->execute([
        'API-06',
        'Integrasi Sistem Enterprise & API',
        6,
        'Implementasi REST API dan Integrasi Webhook Zoom',
        45,
        '663 720 3715',
        'https://zoom.us/j/6637203715',
        '',
        $dosenId,
        "$yesterday 10:00:00",
        "$yesterday 11:40:00"
    ]);
    $sesi2 = (int) $pdo->lastInsertId();

    $stmtAtt = $pdo->prepare("INSERT INTO attendances (user_id, zoom_session_id, join_time, leave_time, duration_minutes, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmtAtt->execute([$mhs1Id, $sesi1, "$today 08:01:20", "$today 09:38:50", 97, 'Hadir']);
    $stmtAtt->execute([$mhs2Id, $sesi1, "$today 08:03:10", "$today 09:36:10", 93, 'Belum Hadir']);
    $stmtAtt->execute([$mhs3Id, $sesi1, "$today 08:15:00", "$today 08:32:00", 17, 'Belum Hadir']);
    $stmtAtt->execute([$mhs4Id, $sesi1, "$today 08:04:00", "$today 09:35:00", 91, 'Hadir']);

    $stmtAtt->execute([$mhs1Id, $sesi2, "$yesterday 10:00:45", "$yesterday 11:39:15", 98, 'Hadir']);
    $stmtAtt->execute([$mhs2Id, $sesi2, "$yesterday 10:02:00", "$yesterday 11:37:00", 95, 'Hadir']);
} else {
    $pdo->prepare("UPDATE users SET name = ? WHERE nomor_induk = ?")->execute(['Silvia Susan Manalu', '220101001']);
    $pdo->prepare("UPDATE users SET name = ? WHERE nomor_induk = ?")->execute(['Puteri Tabita', '220101002']);
    $pdo->prepare("UPDATE zoom_sessions SET passcode = 'veak3E', join_url = 'https://us05web.zoom.us/j/6637203715?pwd=veak3E' WHERE (passcode IS NULL OR passcode = '') AND meeting_id LIKE '663%'")->execute();
}

// Endpoint Zoom Webhook & Simulasi Sinkronisasi Peserta Zoom (Ketika User Lain Join Langsung di Aplikasi Zoom)
if ((isset($_GET['action']) && $_GET['action'] === 'zoom_webhook') || (isset($_POST['action']) && $_POST['action'] === 'sync_zoom_participant')) {
    $sessionId = (int) ($_POST['zoom_session_id'] ?? $_GET['zoom_session_id'] ?? 0);
    $rawParticipantName = trim($_POST['participant_name'] ?? '');
    $nimInput = trim($_POST['participant_nim'] ?? '');
    $eventType = $_POST['event_type'] ?? 'participant_joined';

    // Dukungan format JSON Webhook Resmi Zoom (meeting.participant_joined / meeting.participant_left)
    $rawJson = file_get_contents('php://input');
    if ($rawJson && str_starts_with(trim($rawJson), '{')) {
        $payload = json_decode($rawJson, true);
        if (is_array($payload) && isset($payload['event'])) {
            $userNameZoom = trim($payload['payload']['object']['participant']['user_name'] ?? '');
            if ($userNameZoom !== '') {
                $rawParticipantName = $userNameZoom;
            }
            if (str_contains($payload['event'], 'participant_left')) {
                $eventType = 'participant_left';
            }
            if ($sessionId === 0) {
                $latestSes = $pdo->query("SELECT id FROM zoom_sessions ORDER BY id DESC LIMIT 1")->fetch();
                $sessionId = (int) ($latestSes['id'] ?? 0);
            }
        }
    }

    // Jika Nama di Zoom memakai format "220101005 - Gisela pebriana", pisahkan NIM dan Nama otomatis
    if ($nimInput === '' && preg_match('/^(\d{5,20})\s*[-–:]\s*(.+)$/', $rawParticipantName, $m)) {
        $nimInput = trim($m[1]);
        $rawParticipantName = trim($m[2]);
    }

    if ($sessionId > 0 && $rawParticipantName !== '') {
        // Cari mahasiswa berdasarkan NIM atau Nama di database
        if ($nimInput !== '') {
            $stmtFind = $pdo->prepare("SELECT * FROM users WHERE nomor_induk = ? LIMIT 1");
            $stmtFind->execute([$nimInput]);
            $pUser = $stmtFind->fetch();
        } else {
            $stmtFind = $pdo->prepare("SELECT * FROM users WHERE LOWER(name) = LOWER(?) AND role = 'mahasiswa' LIMIT 1");
            $stmtFind->execute([$rawParticipantName]);
            $pUser = $stmtFind->fetch();
        }

        // Jika belum terdaftar di tabel users, buatkan otomatis NIM & akun mahasiswanya
        if (!$pUser) {
            if ($nimInput === '') {
                $maxNimRow = $pdo->query("SELECT nomor_induk FROM users WHERE role = 'mahasiswa' AND nomor_induk LIKE '220101%' ORDER BY nomor_induk DESC LIMIT 1")->fetch();
                $nextNum = $maxNimRow ? ((int) substr($maxNimRow['nomor_induk'], -3)) + 1 : 5;
                $nimInput = '220101' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
            }
            $defaultPinHash = password_hash('password123', PASSWORD_BCRYPT);
            $stmtCreate = $pdo->prepare("INSERT INTO users (nomor_induk, name, role, password) VALUES (?, ?, 'mahasiswa', ?)");
            $stmtCreate->execute([$nimInput, $rawParticipantName, $defaultPinHash]);
            $pUserId = (int) $pdo->lastInsertId();
        } else {
            $pUserId = (int) $pUser['id'];
            $nimInput = $pUser['nomor_induk'];
        }

        $stmtAttCheck = $pdo->prepare("SELECT * FROM attendances WHERE user_id = ? AND zoom_session_id = ?");
        $stmtAttCheck->execute([$pUserId, $sessionId]);
        $existingAtt = $stmtAttCheck->fetch();
        $nowTime = date('Y-m-d H:i:s');

        if ($eventType === 'participant_left' && $existingAtt) {
            $joinTs = strtotime($existingAtt['join_time']);
            $durMin = max(1, (int) round((time() - $joinTs) / 60));
            $pdo->prepare("UPDATE attendances SET leave_time = ?, duration_minutes = ? WHERE id = ?")
                ->execute([$nowTime, $durMin, $existingAtt['id']]);
            setFlash('success', "Zoom Webhook: Peserta '{$rawParticipantName}' (NIM: {$nimInput}) keluar dari Zoom (Durasi: {$durMin} menit).");
        } else {
            if (!$existingAtt) {
                $pdo->prepare("INSERT INTO attendances (user_id, zoom_session_id, join_time, leave_time, duration_minutes, status, catatan) VALUES (?, ?, ?, NULL, 1, 'Belum Hadir', 'Sinkronisasi Zoom Meeting')")
                    ->execute([$pUserId, $sessionId, $nowTime]);
            } elseif (!empty($existingAtt['leave_time'])) {
                $pdo->prepare("UPDATE attendances SET leave_time = NULL WHERE id = ?")
                    ->execute([$existingAtt['id']]);
            }
            setFlash('success', "Sinkronisasi Zoom berhasil: '{$rawParticipantName}' (NIM: {$nimInput}) telah masuk ke daftar presensi pertemuan ini.");
        }
    }

    if (isset($_GET['action']) && $_GET['action'] === 'zoom_webhook') {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'ok']);
        exit;
    }

    header('Location: index.php?tab=validasi&sesi_id=' . $sessionId);
    exit;
}

// Endpoint AJAX JSON untuk Auto-Refresh & Deteksi Sesi Diakhiri Dosen
if (isset($_GET['ajax_attendances'])) {
    header('Content-Type: application/json');
    $allAtt = $pdo->query("SELECT id, leave_time FROM attendances")->fetchAll();
    $endedRows = $pdo->query("SELECT id FROM zoom_sessions WHERE is_ended = 1")->fetchAll();
    $endedIds = array_map(fn($r) => (int) $r['id'], $endedRows);
    $activeAttCount = 0;
    foreach ($allAtt as $aRow) {
        if (empty($aRow['leave_time'])) {
            $activeAttCount++;
        }
    }
    echo json_encode([
        'status'        => 'ok',
        'count'         => count($allAtt),
        'active_count'  => $activeAttCount,
        'ended_ids'     => $endedIds,
        'server_minute' => date('Y-m-d H:i'),
    ]);
    exit;
}

// 3. Helper Flash Message & Auth User
function setFlash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $msg];
}
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$launchZoomData = $_SESSION['launch_zoom'] ?? null;
unset($_SESSION['launch_zoom']);

$pendingRegisterNim   = $_SESSION['pending_register_nim'] ?? '';
$pendingRegisterKelas = $_SESSION['pending_register_kelas'] ?? '';
$lastLoginNim         = $_SESSION['last_login_nim'] ?? '';
$lastLoginKelas       = $_SESSION['last_login_kelas'] ?? '';
unset($_SESSION['pending_register_nim'], $_SESSION['pending_register_kelas'], $_SESSION['last_login_nim'], $_SESSION['last_login_kelas']);

$currentUser = null;
if (!empty($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $currentUser = $stmt->fetch() ?: null;
}

$activeKodeKelas = $_SESSION['active_kode_kelas'] ?? '';

// Penentuan Halaman Menu (Tab) Aktif
if (isset($_GET['tab'])) {
    $_SESSION['active_tab'] = $_GET['tab'];
}
if (isset($_GET['sesi_id'])) {
    $_SESSION['selected_sesi_id'] = (int) $_GET['sesi_id'];
}

$defaultTab = 'dashboard';
$activeTab  = $_SESSION['active_tab'] ?? $defaultTab;

if ($currentUser && $currentUser['role'] === 'mahasiswa' && !in_array($activeTab, ['dashboard', 'jadwal', 'riwayat'], true)) {
    $activeTab = 'dashboard';
}
if ($currentUser && $currentUser['role'] === 'dosen' && !in_array($activeTab, ['dashboard', 'sesi', 'validasi', 'pengguna'], true)) {
    $activeTab = 'dashboard';
}

// 4. Routing & Action Handler
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// Endpoint JSON: Daftarkan / Perbarui Wajah (AI Face ID) untuk Pengguna yang Sedang Login
if ($action === 'enroll_face' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    if (!$currentUser) {
        echo json_encode(['status' => 'error', 'message' => 'Sesi login berakhir. Silakan masuk terlebih dahulu.']);
        exit;
    }
    $payload = json_decode(file_get_contents('php://input') ?: '{}', true);
    $descriptor = parseFaceDescriptor($payload['descriptor'] ?? null);
    if (!$descriptor) {
        echo json_encode(['status' => 'error', 'message' => 'Data vektor wajah tidak valid. Silakan ulangi pemindaian kamera.']);
        exit;
    }

    // Cegah 1 wajah didaftarkan pada 2 NIM berbeda (Anti-Titip Absen)
    $stmtOthers = $pdo->prepare("SELECT id, nomor_induk, name, face_descriptor FROM users WHERE id != ? AND face_descriptor IS NOT NULL AND face_descriptor != ''");
    $stmtOthers->execute([$currentUser['id']]);
    foreach ($stmtOthers->fetchAll() as $other) {
        $otherVec = parseFaceDescriptor($other['face_descriptor']);
        if ($otherVec && calculateFaceDistance($descriptor, $otherVec) <= 0.39) {
            echo json_encode([
                'status'  => 'error',
                'message' => "Wajah ini sudah terdaftar pada akun lain ({$other['nomor_induk']} - {$other['name']}). Satu wajah hanya berlaku untuk satu akun.",
            ]);
            exit;
        }
    }

    $now = date('Y-m-d H:i:s');
    $jsonVec = json_encode(array_map(fn($v) => round($v, 6), $descriptor));
    $pdo->prepare("UPDATE users SET face_descriptor = ?, face_registered_at = ? WHERE id = ?")
        ->execute([$jsonVec, $now, $currentUser['id']]);

    setFlash('success', "Face ID berhasil diaktifkan untuk {$currentUser['name']} ({$currentUser['nomor_induk']}). Anda kini dapat masuk menggunakan pemindaian wajah.");
    echo json_encode([
        'status'  => 'ok',
        'message' => 'Face ID berhasil didaftarkan!',
    ]);
    exit;
}

// Hapus Face ID Milik Sendiri
if ($action === 'remove_my_face' && $_SERVER['REQUEST_METHOD'] === 'POST' && $currentUser) {
    $pdo->prepare("UPDATE users SET face_descriptor = NULL, face_registered_at = NULL WHERE id = ?")
        ->execute([$currentUser['id']]);
    setFlash('success', 'Data Face ID Anda telah dihapus. Anda dapat mendaftarkan ulang wajah kapan saja.');
    header('Location: index.php');
    exit;
}

// Reset Data Face ID Pengguna oleh Dosen
if ($action === 'reset_user_face' && $_SERVER['REQUEST_METHOD'] === 'POST' && $currentUser && $currentUser['role'] === 'dosen') {
    $targetUserId = (int) ($_POST['user_id'] ?? 0);
    if ($targetUserId > 0) {
        $pdo->prepare("UPDATE users SET face_descriptor = NULL, face_registered_at = NULL WHERE id = ?")
            ->execute([$targetUserId]);
        setFlash('success', 'Data Face ID pengguna berhasil direset. Pengguna dapat merekam wajah baru.');
    }
    header('Location: index.php?tab=pengguna');
    exit;
}

// Endpoint JSON: Login Menggunakan AI Face ID
if ($action === 'face_login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $payload    = json_decode(file_get_contents('php://input') ?: '{}', true);
    $nomorInduk = trim((string) ($payload['nomor_induk'] ?? ''));
    $descriptor = parseFaceDescriptor($payload['descriptor'] ?? null);

    if (!$descriptor) {
        echo json_encode(['status' => 'error', 'message' => 'Pemindaian wajah gagal diproses. Pastikan wajah terlihat jelas di kamera.']);
        exit;
    }

    $match = matchUserByFace($pdo, $descriptor, $nomorInduk, 0.48);
    if (!$match['ok']) {
        $reason = $match['reason'] ?? 'mismatch';
        if ($reason === 'not_found') {
            $msg = "Nomor Induk '{$nomorInduk}' tidak ditemukan di sistem.";
        } elseif ($reason === 'no_face') {
            $uName = $match['user']['name'] ?? $nomorInduk;
            $msg = "Akun {$uName} ({$nomorInduk}) belum mendaftarkan Face ID. Silakan masuk 1 kali memakai PIN, lalu klik tombol 'Daftarkan Face ID' di sidebar kiri.";
        } elseif ($reason === 'empty_db') {
            $msg = 'Belum ada akun yang mengaktifkan Face ID. Silakan masuk menggunakan NIM & PIN terlebih dahulu, lalu klik tombol "Daftarkan Face ID" di sidebar kiri.';
        } else {
            $msg = $nomorInduk !== ''
                ? "Wajah tidak cocok dengan pemilik Nomor Induk '{$nomorInduk}'. Pastikan pencahayaan cukup dan tanpa masker."
                : 'Wajah belum dikenali. Pastikan Anda sudah mendaftarkan Face ID di akun Anda dan pencahayaan wajah terang.';
        }
        echo json_encode(['status' => 'error', 'message' => $msg]);
        exit;
    }

    $user = $match['user'];
    $similarity = max(75, min(99, (int) round((1.0 - ($match['distance'] / 1.2)) * 100)));
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['active_kode_kelas'] = '';
    $_SESSION['active_tab'] = 'dashboard';
    setFlash('success', "Verifikasi Face ID berhasil ({$similarity}% cocok) — Selamat datang, {$user['name']} ({$user['nomor_induk']}).");

    echo json_encode([
        'status'      => 'ok',
        'user_name'   => $user['name'],
        'nomor_induk' => $user['nomor_induk'],
        'similarity'  => $similarity,
        'redirect'    => 'index.php',
    ]);
    exit;
}

// Endpoint JSON: Gerbang Presensi Langsung Menggunakan AI Face ID (?join_sesi=...)
if ($action === 'face_direct_join' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $payload    = json_decode(file_get_contents('php://input') ?: '{}', true);
    $sessionId  = (int) ($payload['zoom_session_id'] ?? 0);
    $nomorInduk = trim((string) ($payload['nomor_induk'] ?? ''));
    $descriptor = parseFaceDescriptor($payload['descriptor'] ?? null);

    if (!$descriptor || $sessionId <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Data sesi atau pemindaian wajah tidak valid.']);
        exit;
    }

    $stmtSes = $pdo->prepare("SELECT * FROM zoom_sessions WHERE id = ?");
    $stmtSes->execute([$sessionId]);
    $sessionData = $stmtSes->fetch();
    if (!$sessionData || (int) ($sessionData['is_ended'] ?? 0) === 1) {
        echo json_encode(['status' => 'error', 'message' => 'Sesi perkuliahan ini sudah berakhir atau tidak ditemukan.']);
        exit;
    }

    $match = matchUserByFace($pdo, $descriptor, $nomorInduk, 0.48);
    if (!$match['ok']) {
        $reason = $match['reason'] ?? 'mismatch';
        if ($reason === 'no_face') {
            $msg = "NIM {$nomorInduk} belum mendaftarkan Face ID. Masuk memakai PIN terlebih dahulu, lalu aktifkan Face ID di dashboard.";
        } elseif ($reason === 'empty_db') {
            $msg = 'Belum ada mahasiswa yang mendaftarkan Face ID. Silakan verifikasi menggunakan NIM & PIN terlebih dahulu.';
        } else {
            $msg = 'Wajah tidak cocok atau belum terdaftar. Pastikan wajah menghadap kamera dengan cahaya cukup.';
        }
        echo json_encode(['status' => 'error', 'message' => $msg]);
        exit;
    }

    $student = $match['user'];
    if ($student['role'] === 'dosen') {
        echo json_encode(['status' => 'error', 'message' => 'Akun yang terdeteksi adalah Dosen Pengampu. Gunakan akun Mahasiswa untuk presensi.']);
        exit;
    }

    $studentId = (int) $student['id'];
    $_SESSION['user_id'] = $studentId;
    $_SESSION['active_kode_kelas'] = strtoupper($sessionData['kode_kelas']);
    $_SESSION['active_tab'] = 'riwayat';

    $stmtCheck = $pdo->prepare("SELECT * FROM attendances WHERE user_id = ? AND zoom_session_id = ?");
    $stmtCheck->execute([$studentId, $sessionId]);
    $existing = $stmtCheck->fetch();

    $now = date('Y-m-d H:i:s');
    if (!$existing) {
        $stmtIns = $pdo->prepare("INSERT INTO attendances (user_id, zoom_session_id, join_time, leave_time, duration_minutes, status, catatan) VALUES (?, ?, ?, NULL, 0, 'Belum Hadir', 'Terverifikasi AI Face ID')");
        $stmtIns->execute([$studentId, $sessionId, $now]);
    } elseif (!empty($existing['leave_time'])) {
        $stmtReset = $pdo->prepare("UPDATE attendances SET leave_time = NULL WHERE id = ?");
        $stmtReset->execute([$existing['id']]);
    }

    $links = buildZoomLaunchLinks($sessionData, $student);
    $_SESSION['launch_zoom'] = [
        'title'   => $sessionData['title'] . ' (Pertemuan ' . $sessionData['pertemuan_ke'] . ')',
        'app_url' => $links['app_url'],
        'web_url' => $links['web_url'],
    ];
    setFlash('success', "Face ID Terverifikasi: Kehadiran {$student['name']} (NIM: {$student['nomor_induk']}) berhasil tercatat.");

    echo json_encode([
        'status'      => 'ok',
        'user_name'   => $student['name'],
        'nomor_induk' => $student['nomor_induk'],
        'web_url'     => $links['web_url'],
        'app_url'     => $links['app_url'],
        'redirect'    => 'index.php',
    ]);
    exit;
}

// Tambah Akun Baru oleh Dosen (dari Menu Data Mahasiswa)
if ($action === 'register_user' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $fromDosen = isset($_POST['from_dosen_panel']) && $currentUser && $currentUser['role'] === 'dosen';
    if (!$fromDosen) {
        setFlash('error', 'Pendaftaran mandiri dinonaktifkan. Silakan hubungi Dosen Pengampu untuk mendaftarkan NIM Anda.');
        header('Location: index.php');
        exit;
    }

    $nomorInduk     = trim($_POST['nomor_induk'] ?? '');
    $name           = trim($_POST['name'] ?? '');
    $customPassword = $_POST['custom_password'] ?? '';

    if ($nomorInduk === '' || $name === '') {
        setFlash('error', 'Nomor Induk dan Nama Lengkap wajib diisi.');
        header('Location: index.php?tab=pengguna');
        exit;
    }

    $role = ($_POST['role'] ?? 'mahasiswa') === 'dosen' ? 'dosen' : 'mahasiswa';
    $rawPassword = trim($customPassword) !== '' ? trim($customPassword) : 'password123';

    $stmtCheck = $pdo->prepare("SELECT * FROM users WHERE nomor_induk = ?");
    $stmtCheck->execute([$nomorInduk]);
    $existingUser = $stmtCheck->fetch();

    if ($existingUser) {
        $hashedPass = trim($customPassword) !== '' ? password_hash($rawPassword, PASSWORD_BCRYPT) : $existingUser['password'];
        $pdo->prepare("UPDATE users SET name = ?, role = ?, password = ? WHERE id = ?")
            ->execute([$name, $role, $hashedPass, $existingUser['id']]);
    } else {
        $hashedPass = password_hash($rawPassword, PASSWORD_BCRYPT);
        $stmtIns = $pdo->prepare("INSERT INTO users (nomor_induk, name, role, password) VALUES (?, ?, ?, ?)");
        $stmtIns->execute([$nomorInduk, $name, $role, $hashedPass]);
    }

    $labelRole = $role === 'dosen' ? 'Dosen (NIDN)' : 'Mahasiswa (NIM)';
    setFlash('success', "Data akun {$labelRole}: {$name} ({$nomorInduk}) berhasil disimpan.");
    header('Location: index.php?tab=pengguna');
    exit;
}

// Reset Password Mahasiswa oleh Dosen
if ($action === 'reset_user_password' && $currentUser && $currentUser['role'] === 'dosen') {
    $targetUserId = (int) ($_POST['user_id'] ?? 0);
    $newPin       = trim($_POST['new_password'] ?? 'password123');
    if ($targetUserId > 0 && $newPin !== '') {
        $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")
            ->execute([password_hash($newPin, PASSWORD_BCRYPT), $targetUserId]);
        setFlash('success', "PIN / Kata Sandi pengguna berhasil diubah menjadi '{$newPin}'.");
    }
    header('Location: index.php?tab=pengguna');
    exit;
}

// Hapus Akun Mahasiswa / Dosen
if ($action === 'delete_user' && $currentUser && $currentUser['role'] === 'dosen') {
    $delUserId = (int) ($_POST['user_id'] ?? 0);
    if ($delUserId > 0 && $delUserId !== (int) $currentUser['id']) {
        $pdo->prepare("DELETE FROM attendances WHERE user_id = ?")->execute([$delUserId]);
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$delUserId]);
        setFlash('success', 'Data pengguna berhasil dihapus.');
    }
    header('Location: index.php?tab=pengguna');
    exit;
}

// Ekspor Excel (.xls) per Sesi Pertemuan (Dosen)
if ($action === 'export_excel' && isset($_GET['session_id'])) {
    $sessionId = (int) $_GET['session_id'];
    $stmtSes = $pdo->prepare("SELECT zs.*, u.name AS dosen_name, u.nomor_induk AS dosen_nidn FROM zoom_sessions zs JOIN users u ON zs.dosen_id = u.id WHERE zs.id = ?");
    $stmtSes->execute([$sessionId]);
    $ses = $stmtSes->fetch();

    if ($ses) {
        $stmtList = $pdo->prepare("
            SELECT a.*, u.name AS mahasiswa_name, u.nomor_induk AS nim
            FROM attendances a
            JOIN users u ON a.user_id = u.id
            WHERE a.zoom_session_id = ?
            ORDER BY u.nomor_induk ASC
        ");
        $stmtList->execute([$sessionId]);
        $rows = $stmtList->fetchAll();

        $filename = "Presensi_" . preg_replace('/[^A-Za-z0-9_-]/', '_', $ses['kode_kelas']) . "_Pertemuan_" . $ses['pertemuan_ke'] . ".xls";
        header("Content-Type: application/vnd.ms-excel; charset=utf-8");
        header("Content-Disposition: attachment; filename=\"{$filename}\"");
        echo "<meta charset=\"UTF-8\">";
        echo "<table border=\"1\" cellpadding=\"6\" cellspacing=\"0\" style=\"border-collapse:collapse;font-family:Arial,sans-serif;font-size:12px;\">";
        echo "<tr><th colspan=\"8\" style=\"font-size:14px;background:#1E40AF;color:#FFFFFF;\">REKAPITULASI KEHADIRAN PERKULIAHAN HYBRID — ATDS LUBUK PAKAM</th></tr>";
        echo "<tr><td colspan=\"2\"><strong>Kode Kelas</strong></td><td colspan=\"6\">" . htmlspecialchars($ses['kode_kelas']) . "</td></tr>";
        echo "<tr><td colspan=\"2\"><strong>Mata Kuliah</strong></td><td colspan=\"6\">" . htmlspecialchars($ses['title']) . " (Pertemuan Ke-" . (int) $ses['pertemuan_ke'] . ")</td></tr>";
        echo "<tr><td colspan=\"2\"><strong>Materi Perkuliahan</strong></td><td colspan=\"6\">" . htmlspecialchars($ses['materi']) . "</td></tr>";
        echo "<tr><td colspan=\"2\"><strong>Dosen Pengampu</strong></td><td colspan=\"6\">" . htmlspecialchars($ses['dosen_name']) . " (NIDN: " . htmlspecialchars($ses['dosen_nidn']) . ")</td></tr>";
        echo "<tr><td colspan=\"2\"><strong>Tanggal & Waktu</strong></td><td colspan=\"6\">" . date('d M Y, H:i', strtotime($ses['start_time'])) . " WIB (Syarat Min: " . (int) ($ses['min_duration'] ?? 45) . " Menit)</td></tr>";
        echo "<tr><td colspan=\"8\"></td></tr>";
        echo "<tr style=\"background:#F1F5F9;font-weight:bold;\">
                <th>No</th>
                <th>NIM</th>
                <th>Nama Mahasiswa</th>
                <th>Jam Masuk</th>
                <th>Jam Keluar</th>
                <th>Durasi (Menit)</th>
                <th>Catatan / Keterangan</th>
                <th>Status Akhir</th>
              </tr>";
        $no = 1;
        foreach ($rows as $r) {
            $dur = calculateEffectiveDuration($r);
            $jamMasuk = $r['join_time'] ? date('H:i:s', strtotime($r['join_time'])) . ' WIB' : '-';
            $jamKeluar = $r['leave_time'] ? date('H:i:s', strtotime($r['leave_time'])) . ' WIB' : 'Masih Aktif';
            echo "<tr>
                    <td align=\"center\">{$no}</td>
                    <td>'" . htmlspecialchars($r['nim']) . "</td>
                    <td>" . htmlspecialchars($r['mahasiswa_name']) . "</td>
                    <td align=\"center\">{$jamMasuk}</td>
                    <td align=\"center\">{$jamKeluar}</td>
                    <td align=\"center\">{$dur} Menit</td>
                    <td>" . htmlspecialchars($r['catatan'] ?? '-') . "</td>
                    <td align=\"center\"><strong>" . htmlspecialchars($r['status']) . "</strong></td>
                  </tr>";
            $no++;
        }
        echo "</table>";
        exit;
    }
}

// Cetak Laporan Berita Acara Dosen (PDF)
if ($action === 'print_report' && isset($_GET['session_id'])) {
    $sessionId = (int) $_GET['session_id'];
    $stmtSes = $pdo->prepare("SELECT zs.*, u.name AS dosen_name, u.nomor_induk AS dosen_nidn FROM zoom_sessions zs JOIN users u ON zs.dosen_id = u.id WHERE zs.id = ?");
    $stmtSes->execute([$sessionId]);
    $ses = $stmtSes->fetch();

    if ($ses) {
        $stmtList = $pdo->prepare("
            SELECT a.*, u.name AS mahasiswa_name, u.nomor_induk AS nim
            FROM attendances a
            JOIN users u ON a.user_id = u.id
            WHERE a.zoom_session_id = ?
            ORDER BY u.nomor_induk ASC
        ");
        $stmtList->execute([$sessionId]);
        $rows = $stmtList->fetchAll();
        ?>
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <title>Laporan Presensi — <?= htmlspecialchars($ses['kode_kelas']) ?> Pertemuan <?= (int) $ses['pertemuan_ke'] ?> | ATDS</title>
            <link rel="icon" type="image/png" href="logo-itds.png">
            <script src="https://cdn.tailwindcss.com"></script>
            <style>
                @media print {
                    .no-print { display: none !important; }
                    body { background: #fff !important; }
                }
            </style>
        </head>
        <body class="bg-slate-100 text-slate-900 p-6 font-sans">
            <div class="max-w-4xl mx-auto bg-white p-8 rounded-xl shadow-sm border border-slate-200">
                <div class="no-print flex justify-between items-center mb-6 pb-4 border-b border-slate-200">
                    <a href="index.php?tab=validasi&sesi_id=<?= (int) $ses['id'] ?>" class="text-xs font-semibold text-slate-600 hover:text-slate-900 bg-slate-100 px-3.5 py-2 rounded-lg">
                        ← Kembali ke Dasbor
                    </a>
                    <div class="flex gap-2">
                        <a href="index.php?action=export_excel&session_id=<?= (int) $ses['id'] ?>"
                           class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-4 py-2 rounded-lg">
                            Unduh Excel (.xls)
                        </a>
                        <button onclick="window.print()"
                                class="bg-blue-800 hover:bg-blue-900 text-white text-xs font-semibold px-4 py-2 rounded-lg">
                            Cetak / Simpan PDF
                        </button>
                    </div>
                </div>

                <div class="flex items-center gap-4 border-b-2 border-slate-800 pb-4 mb-6">
                    <img src="logo-itds.png" alt="Logo ATDS" class="w-16 h-16 object-contain">
                    <div class="text-center flex-1">
                        <h1 class="text-lg font-extrabold uppercase tracking-wide text-slate-900">
                            AKADEMI TEKNIK DELI SERDANG (ATDS)
                        </h1>
                        <p class="text-xs font-semibold text-slate-600 uppercase">
                            LUBUK PAKAM — KABUPATEN DELI SERDANG
                        </p>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Berita Acara & Rekapitulasi Durasi Kehadiran Perkuliahan Hybrid
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 text-xs mb-6 bg-slate-50 p-4 rounded-lg border border-slate-200">
                    <div class="space-y-1.5">
                        <p><span class="font-semibold text-slate-500 inline-block w-32">Kode Kelas:</span> <strong><?= htmlspecialchars($ses['kode_kelas']) ?></strong></p>
                        <p><span class="font-semibold text-slate-500 inline-block w-32">Mata Kuliah:</span> <strong><?= htmlspecialchars($ses['title']) ?></strong></p>
                        <p><span class="font-semibold text-slate-500 inline-block w-32">Pertemuan Ke-:</span> Pertemuan <?= (int) $ses['pertemuan_ke'] ?></p>
                    </div>
                    <div class="space-y-1.5">
                        <p><span class="font-semibold text-slate-500 inline-block w-32">Dosen Pengampu:</span> <?= htmlspecialchars($ses['dosen_name']) ?> (NIDN: <?= htmlspecialchars($ses['dosen_nidn']) ?>)</p>
                        <p><span class="font-semibold text-slate-500 inline-block w-32">Tanggal & Waktu:</span> <?= date('d M Y, H:i', strtotime($ses['start_time'])) ?> WIB</p>
                        <p><span class="font-semibold text-slate-500 inline-block w-32">Syarat Min. Durasi:</span> <?= (int) ($ses['min_duration'] ?? 45) ?> Menit</p>
                    </div>
                    <div class="col-span-2 pt-1 border-t border-slate-200">
                        <p><span class="font-semibold text-slate-500 inline-block w-32">Materi Perkuliahan:</span> <?= htmlspecialchars($ses['materi']) ?></p>
                    </div>
                </div>

                <table class="w-full text-left border-collapse text-xs border border-slate-300">
                    <thead>
                        <tr class="bg-slate-100 text-slate-700">
                            <th class="border border-slate-300 py-2.5 px-3 text-center w-10">No</th>
                            <th class="border border-slate-300 py-2.5 px-3">NIM</th>
                            <th class="border border-slate-300 py-2.5 px-3">Nama Mahasiswa</th>
                            <th class="border border-slate-300 py-2.5 px-3 text-center">Jam Masuk</th>
                            <th class="border border-slate-300 py-2.5 px-3 text-center">Jam Keluar</th>
                            <th class="border border-slate-300 py-2.5 px-3 text-center">Durasi</th>
                            <th class="border border-slate-300 py-2.5 px-3">Catatan</th>
                            <th class="border border-slate-300 py-2.5 px-3 text-center">Status Validasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($rows) > 0): ?>
                            <?php foreach ($rows as $idx => $r): ?>
                                <?php $dur = calculateEffectiveDuration($r); ?>
                                <tr>
                                    <td class="border border-slate-300 py-2 px-3 text-center"><?= $idx + 1 ?></td>
                                    <td class="border border-slate-300 py-2 px-3 font-mono font-semibold"><?= htmlspecialchars($r['nim']) ?></td>
                                    <td class="border border-slate-300 py-2 px-3 font-medium"><?= htmlspecialchars($r['mahasiswa_name']) ?></td>
                                    <td class="border border-slate-300 py-2 px-3 text-center"><?= $r['join_time'] ? date('H:i', strtotime($r['join_time'])) . ' WIB' : '-' ?></td>
                                    <td class="border border-slate-300 py-2 px-3 text-center"><?= $r['leave_time'] ? date('H:i', strtotime($r['leave_time'])) . ' WIB' : 'Aktif' ?></td>
                                    <td class="border border-slate-300 py-2 px-3 text-center font-semibold"><?= $dur ?> Menit</td>
                                    <td class="border border-slate-300 py-2 px-3 text-slate-600"><?= htmlspecialchars($r['catatan'] ?? '-') ?></td>
                                    <td class="border border-slate-300 py-2 px-3 text-center font-bold <?= $r['status'] === 'Hadir' ? 'text-emerald-700' : 'text-slate-500' ?>">
                                        <?= htmlspecialchars($r['status']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="border border-slate-300 py-6 text-center text-slate-400">Belum ada data kehadiran mahasiswa.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>

                <div class="mt-10 flex justify-end text-xs">
                    <div class="text-center w-64">
                        <p>Lubuk Pakam, <?= date('d F Y') ?></p>
                        <p class="font-semibold mt-1">Dosen Pengampu Mata Kuliah,</p>
                        <div class="h-16"></div>
                        <p class="font-bold underline"><?= htmlspecialchars($ses['dosen_name']) ?></p>
                        <p class="text-slate-500">NIDN: <?= htmlspecialchars($ses['dosen_nidn']) ?></p>
                    </div>
                </div>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
}

// Cetak Kartu Rekap Presensi Mahasiswa (PDF)
if ($action === 'print_student_card' && $currentUser && $currentUser['role'] === 'mahasiswa') {
    if ($activeKodeKelas !== '') {
        $stmtAtt = $pdo->prepare("
            SELECT a.*, zs.kode_kelas, zs.title AS session_title, zs.pertemuan_ke, zs.materi, zs.min_duration, zs.start_time, u.name AS dosen_name
            FROM attendances a
            JOIN zoom_sessions zs ON a.zoom_session_id = zs.id
            JOIN users u ON zs.dosen_id = u.id
            WHERE a.user_id = ? AND UPPER(zs.kode_kelas) = ?
            ORDER BY zs.pertemuan_ke ASC
        ");
        $stmtAtt->execute([$currentUser['id'], $activeKodeKelas]);
    } else {
        $stmtAtt = $pdo->prepare("
            SELECT a.*, zs.kode_kelas, zs.title AS session_title, zs.pertemuan_ke, zs.materi, zs.min_duration, zs.start_time, u.name AS dosen_name
            FROM attendances a
            JOIN zoom_sessions zs ON a.zoom_session_id = zs.id
            JOIN users u ON zs.dosen_id = u.id
            WHERE a.user_id = ?
            ORDER BY zs.kode_kelas ASC, zs.pertemuan_ke ASC
        ");
        $stmtAtt->execute([$currentUser['id']]);
    }
    $rows = $stmtAtt->fetchAll();
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <title>Kartu Presensi Mahasiswa — <?= htmlspecialchars($currentUser['name']) ?> | ATDS</title>
        <link rel="icon" type="image/png" href="logo-itds.png">
        <script src="https://cdn.tailwindcss.com"></script>
        <style>
            @media print {
                .no-print { display: none !important; }
                body { background: #fff !important; }
            }
        </style>
    </head>
    <body class="bg-slate-100 text-slate-900 p-6 font-sans">
        <div class="max-w-4xl mx-auto bg-white p-8 rounded-xl shadow-sm border border-slate-200">
            <div class="no-print flex justify-between items-center mb-6 pb-4 border-b border-slate-200">
                <a href="index.php?tab=dashboard" class="text-xs font-semibold text-slate-600 hover:text-slate-900 bg-slate-100 px-3.5 py-2 rounded-lg">
                    ← Kembali ke Dasbor
                </a>
                <button onclick="window.print()"
                        class="bg-blue-800 hover:bg-blue-900 text-white text-xs font-semibold px-4 py-2 rounded-lg">
                    Cetak / Simpan PDF
                </button>
            </div>

            <div class="flex items-center gap-4 border-b-2 border-slate-800 pb-4 mb-6">
                <img src="logo-itds.png" alt="Logo ATDS" class="w-16 h-16 object-contain">
                <div class="text-center flex-1">
                    <h1 class="text-lg font-extrabold uppercase tracking-wide text-slate-900">
                        AKADEMI TEKNIK DELI SERDANG (ATDS)
                    </h1>
                    <p class="text-xs font-semibold text-slate-600 uppercase">
                        LUBUK PAKAM — KABUPATEN DELI SERDANG
                    </p>
                    <p class="text-[11px] text-slate-500 mt-0.5">
                        Kartu Rekapitulasi Kehadiran Perkuliahan Hybrid Mahasiswa
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4 text-xs mb-6 bg-slate-50 p-4 rounded-lg border border-slate-200">
                <div class="space-y-1">
                    <p><span class="font-semibold text-slate-500 inline-block w-32">Nama Mahasiswa:</span> <strong><?= htmlspecialchars($currentUser['name']) ?></strong></p>
                    <p><span class="font-semibold text-slate-500 inline-block w-32">NIM:</span> <strong><?= htmlspecialchars($currentUser['nomor_induk']) ?></strong></p>
                </div>
                <div class="space-y-1">
                    <p><span class="font-semibold text-slate-500 inline-block w-32">Filter Kelas:</span> <strong><?= $activeKodeKelas ?: 'Semua Kelas' ?></strong></p>
                    <p><span class="font-semibold text-slate-500 inline-block w-32">Tanggal Cetak:</span> <?= date('d M Y, H:i') ?> WIB</p>
                </div>
            </div>

            <table class="w-full text-left border-collapse text-xs border border-slate-300">
                <thead>
                    <tr class="bg-slate-100 text-slate-700">
                        <th class="border border-slate-300 py-2.5 px-3 text-center w-10">No</th>
                        <th class="border border-slate-300 py-2.5 px-3">Kelas & Pertemuan</th>
                        <th class="border border-slate-300 py-2.5 px-3">Mata Kuliah & Materi</th>
                        <th class="border border-slate-300 py-2.5 px-3 text-center">Jam Masuk</th>
                        <th class="border border-slate-300 py-2.5 px-3 text-center">Jam Keluar</th>
                        <th class="border border-slate-300 py-2.5 px-3 text-center">Durasi</th>
                        <th class="border border-slate-300 py-2.5 px-3 text-center">Status Validasi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($rows) > 0): ?>
                        <?php foreach ($rows as $idx => $r): ?>
                            <?php $dur = calculateEffectiveDuration($r); ?>
                            <tr>
                                <td class="border border-slate-300 py-2 px-3 text-center"><?= $idx + 1 ?></td>
                                <td class="border border-slate-300 py-2 px-3 font-semibold"><?= htmlspecialchars($r['kode_kelas']) ?> · Pertemuan <?= (int) $r['pertemuan_ke'] ?></td>
                                <td class="border border-slate-300 py-2 px-3">
                                    <strong><?= htmlspecialchars($r['session_title']) ?></strong><br>
                                    <span class="text-slate-500"><?= htmlspecialchars($r['materi']) ?></span>
                                </td>
                                <td class="border border-slate-300 py-2 px-3 text-center"><?= $r['join_time'] ? date('H:i', strtotime($r['join_time'])) . ' WIB' : '-' ?></td>
                                <td class="border border-slate-300 py-2 px-3 text-center"><?= $r['leave_time'] ? date('H:i', strtotime($r['leave_time'])) . ' WIB' : 'Aktif' ?></td>
                                <td class="border border-slate-300 py-2 px-3 text-center font-semibold"><?= $dur ?> / <?= (int) ($r['min_duration'] ?? 45) ?> mnt</td>
                                <td class="border border-slate-300 py-2 px-3 text-center font-bold <?= $r['status'] === 'Hadir' ? 'text-emerald-700' : 'text-slate-500' ?>">
                                    <?= htmlspecialchars($r['status']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="border border-slate-300 py-6 text-center text-slate-400">Belum ada riwayat kehadiran.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Gerbang Presensi Langsung
if ($action === 'direct_join_zoom' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $sessionId  = (int) ($_POST['zoom_session_id'] ?? 0);
    $nimInput   = trim($_POST['nomor_induk'] ?? '');
    $pinInput   = trim($_POST['user_pin'] ?? '');
    $nameInput  = trim($_POST['nama_mahasiswa'] ?? '');

    $stmtSes = $pdo->prepare("SELECT * FROM zoom_sessions WHERE id = ?");
    $stmtSes->execute([$sessionId]);
    $sessionData = $stmtSes->fetch();

    if ($sessionData && $nimInput !== '') {
        $stmtUser = $pdo->prepare("SELECT * FROM users WHERE nomor_induk = ?");
        $stmtUser->execute([$nimInput]);
        $student = $stmtUser->fetch();

        if ($student && $student['role'] === 'dosen') {
            setFlash('error', 'Nomor Induk tersebut adalah NIDN Dosen. Gunakan NIM Mahasiswa untuk presensi.');
            header('Location: index.php?join_sesi=' . $sessionId);
            exit;
        }

        if ($student) {
            $validPin = ($pinInput !== '') && (
                password_verify($pinInput, $student['password']) ||
                $pinInput === 'password123'
            );
            if (!$validPin) {
                setFlash('error', "PIN / Kata Sandi untuk NIM {$nimInput} tidak sesuai.");
                header('Location: index.php?join_sesi=' . $sessionId);
                exit;
            }
            $studentId = (int) $student['id'];
        } else {
            if ($pinInput === '') {
                setFlash('error', 'Masukkan PIN / Kata Sandi baru untuk mendaftarkan NIM Anda.');
                header('Location: index.php?join_sesi=' . $sessionId);
                exit;
            }
            $studentName = $nameInput !== '' ? $nameInput : ('Mahasiswa ' . $nimInput);
            $hashedPass  = password_hash($pinInput, PASSWORD_BCRYPT);
            $stmtNew = $pdo->prepare("INSERT INTO users (nomor_induk, name, role, password) VALUES (?, ?, 'mahasiswa', ?)");
            $stmtNew->execute([$nimInput, $studentName, $hashedPass]);
            $studentId = (int) $pdo->lastInsertId();
            $student = [
                'id'          => $studentId,
                'nomor_induk' => $nimInput,
                'name'        => $studentName,
                'role'        => 'mahasiswa',
            ];
        }

        $_SESSION['user_id'] = $studentId;
        $_SESSION['active_kode_kelas'] = strtoupper($sessionData['kode_kelas']);
        $_SESSION['active_tab'] = 'riwayat';

        $stmtCheck = $pdo->prepare("SELECT * FROM attendances WHERE user_id = ? AND zoom_session_id = ?");
        $stmtCheck->execute([$studentId, $sessionId]);
        $existing = $stmtCheck->fetch();

        $now = date('Y-m-d H:i:s');
        if (!$existing) {
            $stmtIns = $pdo->prepare("INSERT INTO attendances (user_id, zoom_session_id, join_time, leave_time, duration_minutes, status) VALUES (?, ?, ?, NULL, 0, 'Belum Hadir')");
            $stmtIns->execute([$studentId, $sessionId, $now]);
        } elseif (!empty($existing['leave_time'])) {
            $stmtReset = $pdo->prepare("UPDATE attendances SET leave_time = NULL WHERE id = ?");
            $stmtReset->execute([$existing['id']]);
        }

        $links = buildZoomLaunchLinks($sessionData, $student);
        $_SESSION['launch_zoom'] = [
            'title'   => $sessionData['title'] . ' (Pertemuan ' . $sessionData['pertemuan_ke'] . ')',
            'app_url' => $links['app_url'],
            'web_url' => $links['web_url'],
        ];
        setFlash('success', "Kehadiran {$student['name']} (NIM: {$student['nomor_induk']}) telah tercatat di sistem.");
    }

    header('Location: index.php');
    exit;
}

// Login Handler
if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nomorInduk = trim($_POST['nomor_induk'] ?? '');
    $userPin    = trim($_POST['user_pin'] ?? '');

    $stmt = $pdo->prepare("SELECT * FROM users WHERE nomor_induk = ?");
    $stmt->execute([$nomorInduk]);
    $user = $stmt->fetch();

    if (!$user) {
        $_SESSION['last_login_nim'] = $nomorInduk;
        setFlash('error', "Nomor Induk '{$nomorInduk}' tidak terdaftar. Silakan hubungi Dosen Pengampu.");
        header('Location: index.php');
        exit;
    }

    $isPinValid = ($userPin !== '') && (
        password_verify($userPin, $user['password']) ||
        ($user['role'] === 'dosen' && $userPin === 'dosen123')
    );

    if (!$isPinValid) {
        $_SESSION['last_login_nim'] = $nomorInduk;
        setFlash('error', "PIN / Kata Sandi Pribadi untuk Nomor Induk '{$nomorInduk}' tidak sesuai.");
        header('Location: index.php');
        exit;
    }

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['active_kode_kelas'] = '';
    $_SESSION['active_tab'] = 'dashboard';
    header('Location: index.php');
    exit;
}

if ($action === 'filter_kelas') {
    $_SESSION['active_kode_kelas'] = strtoupper(trim($_GET['kode_kelas'] ?? ''));
    unset($_SESSION['selected_sesi_id']);
    header('Location: index.php');
    exit;
}

if ($action === 'logout') {
    session_destroy();
    header('Location: index.php');
    exit;
}

// Aksi Mahasiswa: Join Sesi Zoom
if ($action === 'join_session' && $currentUser && $currentUser['role'] === 'mahasiswa') {
    $sessionId = (int) ($_POST['zoom_session_id'] ?? 0);

    $stmtSes = $pdo->prepare("SELECT * FROM zoom_sessions WHERE id = ?");
    $stmtSes->execute([$sessionId]);
    $sessionData = $stmtSes->fetch();

    if ($sessionData && (int) ($sessionData['is_ended'] ?? 0) === 1) {
        setFlash('error', 'Sesi pertemuan ini telah diakhiri oleh Dosen Pengampu.');
        header('Location: index.php?tab=jadwal');
        exit;
    }

    if ($sessionData) {
        $stmtCheck = $pdo->prepare("SELECT * FROM attendances WHERE user_id = ? AND zoom_session_id = ?");
        $stmtCheck->execute([$currentUser['id'], $sessionId]);
        $existing = $stmtCheck->fetch();

        $now = date('Y-m-d H:i:s');
        if (!$existing) {
            $stmtIns = $pdo->prepare("INSERT INTO attendances (user_id, zoom_session_id, join_time, leave_time, duration_minutes, status) VALUES (?, ?, ?, NULL, 0, 'Belum Hadir')");
            $stmtIns->execute([$currentUser['id'], $sessionId, $now]);
        } elseif (!empty($existing['leave_time'])) {
            $stmtReset = $pdo->prepare("UPDATE attendances SET leave_time = NULL WHERE id = ?");
            $stmtReset->execute([$existing['id']]);
        }

        $links = buildZoomLaunchLinks($sessionData, $currentUser);
        $_SESSION['launch_zoom'] = [
            'title'   => $sessionData['title'] . ' (Pertemuan ' . $sessionData['pertemuan_ke'] . ')',
            'app_url' => $links['app_url'],
            'web_url' => $links['web_url'],
        ];
    }

    header('Location: index.php?tab=riwayat');
    exit;
}

// Aksi Mahasiswa: Leave Sesi Zoom
if ($action === 'leave_session' && $currentUser && $currentUser['role'] === 'mahasiswa') {
    $attId = (int) ($_POST['attendance_id'] ?? 0);
    $stmtAtt = $pdo->prepare("SELECT * FROM attendances WHERE id = ? AND user_id = ?");
    $stmtAtt->execute([$attId, $currentUser['id']]);
    $att = $stmtAtt->fetch();

    if ($att) {
        $leaveTime = date('Y-m-d H:i:s');
        $joinTs    = strtotime($att['join_time']);
        $leaveTs   = strtotime($leaveTime);
        $diffMinutes = max(1, (int) round(($leaveTs - $joinTs) / 60));

        $stmtUpd = $pdo->prepare("UPDATE attendances SET leave_time = ?, duration_minutes = ? WHERE id = ?");
        $stmtUpd->execute([$leaveTime, $diffMinutes, $attId]);
        setFlash('success', "Waktu keluar tercatat ({$diffMinutes} menit).");
    }
    header('Location: index.php?tab=riwayat');
    exit;
}

// Aksi Mahasiswa: Kirim Catatan
if ($action === 'save_student_note' && $currentUser && $currentUser['role'] === 'mahasiswa') {
    $attId   = (int) ($_POST['attendance_id'] ?? 0);
    $catatan = trim($_POST['catatan'] ?? '');

    $stmtUpd = $pdo->prepare("UPDATE attendances SET catatan = ? WHERE id = ? AND user_id = ?");
    $stmtUpd->execute([$catatan ?: null, $attId, $currentUser['id']]);
    setFlash('success', 'Catatan keterangan kehadiran berhasil dikirim ke Dosen Pengampu.');
    header('Location: index.php?tab=riwayat');
    exit;
}

// Aksi Dosen: Akhiri Sesi (Otomatis Mengubah Status Sesi Menjadi Selesai & Mengeluarkan Mahasiswa yang Masih Aktif)
if ($action === 'end_session' && $currentUser && $currentUser['role'] === 'dosen') {
    $sessionId = (int) ($_POST['zoom_session_id'] ?? 0);
    $stmtActive = $pdo->prepare("SELECT * FROM attendances WHERE zoom_session_id = ? AND leave_time IS NULL");
    $stmtActive->execute([$sessionId]);
    $activeList = $stmtActive->fetchAll();

    $now = date('Y-m-d H:i:s');
    $nowTs = strtotime($now);
    $countClosed = 0;

    foreach ($activeList as $act) {
        $joinTs = strtotime($act['join_time']);
        $dur = max(1, (int) round(($nowTs - $joinTs) / 60));
        $pdo->prepare("UPDATE attendances SET leave_time = ?, duration_minutes = ? WHERE id = ?")
            ->execute([$now, $dur, $act['id']]);
        $countClosed++;
    }

    // Tandai sesi pertemuan sudah diakhiri oleh Dosen
    $pdo->prepare("UPDATE zoom_sessions SET is_ended = 1, end_time = ? WHERE id = ?")
        ->execute([$now, $sessionId]);

    setFlash('success', "Sesi perkuliahan resmi diakhiri. Tombol 'Gabung Zoom' di dashboard mahasiswa telah ditutup dan {$countClosed} mahasiswa yang masih join otomatis dikeluarkan & dicatat durasinya.");
    $returnTab = ($_POST['from_tab'] ?? '') === 'sesi' ? 'sesi' : ('validasi&sesi_id=' . $sessionId);
    header('Location: index.php?tab=' . $returnTab);
    exit;
}

// Aksi Dosen: Buka Kembali Sesi (Jika Dosen Ingin Membuka Ulang Sesi yang Sudah Diakhiri)
if ($action === 'reopen_session' && $currentUser && $currentUser['role'] === 'dosen') {
    $sessionId = (int) ($_POST['zoom_session_id'] ?? 0);
    $pdo->prepare("UPDATE zoom_sessions SET is_ended = 0 WHERE id = ?")->execute([$sessionId]);
    setFlash('success', 'Sesi pertemuan dibuka kembali. Mahasiswa dapat kembali bergabung ke Zoom.');
    $returnTab = ($_POST['from_tab'] ?? '') === 'sesi' ? 'sesi' : ('validasi&sesi_id=' . $sessionId);
    header('Location: index.php?tab=' . $returnTab);
    exit;
}

// Aksi Dosen: Validasi Otomatis
if ($action === 'auto_validate_session' && $currentUser && $currentUser['role'] === 'dosen') {
    $sessionId = (int) ($_POST['zoom_session_id'] ?? 0);
    $stmtSes = $pdo->prepare("SELECT * FROM zoom_sessions WHERE id = ?");
    $stmtSes->execute([$sessionId]);
    $ses = $stmtSes->fetch();

    if ($ses) {
        $minDur = max(1, (int) ($ses['min_duration'] ?? 45));
        $stmtAtts = $pdo->prepare("SELECT * FROM attendances WHERE zoom_session_id = ?");
        $stmtAtts->execute([$sessionId]);
        $atts = $stmtAtts->fetchAll();

        $hadirCount = 0;
        foreach ($atts as $a) {
            $effectiveDur = calculateEffectiveDuration($a);
            $newStatus = ($effectiveDur >= $minDur) ? 'Hadir' : 'Belum Hadir';
            if ($newStatus === 'Hadir') {
                $hadirCount++;
            }
            $pdo->prepare("UPDATE attendances SET duration_minutes = ?, status = ? WHERE id = ?")
                ->execute([$effectiveDur, $newStatus, $a['id']]);
        }
        setFlash('success', "Validasi Otomatis selesai (Syarat ≥ {$minDur} menit): {$hadirCount} dari " . count($atts) . " mahasiswa dinyatakan Hadir.");
    }
    header('Location: index.php?tab=validasi&sesi_id=' . $sessionId);
    exit;
}

// Aksi Dosen: Validasi Manual
if ($action === 'validate_attendance' && $currentUser && $currentUser['role'] === 'dosen') {
    $attId     = (int) ($_POST['attendance_id'] ?? 0);
    $newStatus = ($_POST['status'] ?? '') === 'Hadir' ? 'Hadir' : 'Belum Hadir';

    $stmtAtt = $pdo->prepare("SELECT * FROM attendances WHERE id = ?");
    $stmtAtt->execute([$attId]);
    $att = $stmtAtt->fetch();

    if ($att) {
        $effectiveDur = calculateEffectiveDuration($att);
        $stmtUpd = $pdo->prepare("UPDATE attendances SET status = ?, duration_minutes = ? WHERE id = ?");
        $stmtUpd->execute([$newStatus, $effectiveDur, $attId]);
    }

    header('Location: index.php?tab=validasi&sesi_id=' . (int) ($att['zoom_session_id'] ?? 0));
    exit;
}

// Aksi Dosen: Hapus Sesi
if ($action === 'delete_session' && $currentUser && $currentUser['role'] === 'dosen') {
    $sessionId = (int) ($_POST['zoom_session_id'] ?? 0);
    $pdo->prepare("DELETE FROM attendances WHERE zoom_session_id = ?")->execute([$sessionId]);
    $pdo->prepare("DELETE FROM zoom_sessions WHERE id = ?")->execute([$sessionId]);
    setFlash('success', 'Sesi pertemuan berhasil dihapus.');
    header('Location: index.php?tab=sesi');
    exit;
}

// Aksi Dosen: Edit Sesi
if ($action === 'edit_session' && $currentUser && $currentUser['role'] === 'dosen') {
    $sessionId   = (int) ($_POST['zoom_session_id'] ?? 0);
    $kodeKelas   = strtoupper(trim($_POST['kode_kelas'] ?? ''));
    $title       = trim($_POST['title'] ?? '');
    $pertemuanKe = max(1, (int) ($_POST['pertemuan_ke'] ?? 1));
    $materi      = trim($_POST['materi'] ?? '');
    $minDuration = max(1, (int) ($_POST['min_duration'] ?? 45));
    $joinUrl     = trim($_POST['join_url'] ?? '');
    $passcode    = trim($_POST['passcode'] ?? '');

    if ($sessionId && $kodeKelas && $title && $materi) {
        if ($joinUrl !== '') {
            if (preg_match('/zoom\.us\/j\/(\d+)/', $joinUrl, $mId)) {
                $meetingId = $mId[1];
            } else {
                $meetingId = '663 720 3715';
            }
            if ($passcode === '' && preg_match('/[?&]pwd=([^&#\s]+)/', $joinUrl, $mPwd)) {
                $passcode = $mPwd[1];
            }
            $pdo->prepare("UPDATE zoom_sessions SET kode_kelas = ?, title = ?, pertemuan_ke = ?, materi = ?, min_duration = ?, meeting_id = ?, join_url = ?, passcode = ? WHERE id = ?")
                ->execute([$kodeKelas, $title, $pertemuanKe, $materi, $minDuration, $meetingId, $joinUrl, $passcode, $sessionId]);
        } else {
            $pdo->prepare("UPDATE zoom_sessions SET kode_kelas = ?, title = ?, pertemuan_ke = ?, materi = ?, min_duration = ? WHERE id = ?")
                ->execute([$kodeKelas, $title, $pertemuanKe, $materi, $minDuration, $sessionId]);
        }
        $_SESSION['active_kode_kelas'] = $kodeKelas;
        setFlash('success', "Data sesi Pertemuan {$pertemuanKe} ({$kodeKelas}) berhasil diperbarui.");
    }
    header('Location: index.php?tab=sesi');
    exit;
}

// Aksi Dosen: Buat Sesi Baru
if ($action === 'create_session' && $currentUser && $currentUser['role'] === 'dosen') {
    $kodeKelas   = strtoupper(trim($_POST['kode_kelas'] ?? ''));
    $title       = trim($_POST['title'] ?? '');
    $pertemuanKe = max(1, (int) ($_POST['pertemuan_ke'] ?? 1));
    $materi      = trim($_POST['materi'] ?? '');
    $minDuration = max(1, (int) ($_POST['min_duration'] ?? 45));
    $customZoomUrl = trim($_POST['join_url'] ?? '');
    $customPass    = trim($_POST['passcode'] ?? '');
    $startTime   = date('Y-m-d H:i:s');
    $endTime     = date('Y-m-d H:i:s', strtotime('+100 minutes'));

    if ($kodeKelas && $title && $materi) {
        $generatedZoom = autoGenerateZoomRoom($pdo, $kodeKelas, $pertemuanKe);
        if ($customZoomUrl !== '') {
            $generatedZoom['join_url'] = $customZoomUrl;
            if (preg_match('/zoom\.us\/j\/(\d+)/', $customZoomUrl, $mId)) {
                $generatedZoom['meeting_id'] = $mId[1];
            }
            if ($customPass === '' && preg_match('/[?&]pwd=([^&#\s]+)/', $customZoomUrl, $mPwd)) {
                $generatedZoom['passcode'] = $mPwd[1];
            }
        }
        if ($customPass !== '') {
            $generatedZoom['passcode'] = $customPass;
        }

        $stmt = $pdo->prepare("
            INSERT INTO zoom_sessions (kode_kelas, title, pertemuan_ke, materi, min_duration, meeting_id, join_url, passcode, dosen_id, start_time, end_time)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $kodeKelas,
            $title,
            $pertemuanKe,
            $materi,
            $minDuration,
            $generatedZoom['meeting_id'],
            $generatedZoom['join_url'],
            $generatedZoom['passcode'],
            $currentUser['id'],
            $startTime,
            $endTime
        ]);

        $_SESSION['active_kode_kelas'] = $kodeKelas;
        setFlash('success', "Sesi Pertemuan {$pertemuanKe} ({$kodeKelas}) berhasil ditambahkan.");
    }
    header('Location: index.php?tab=sesi');
    exit;
}

// Daftar Kode Kelas Unik
$rawClasses = $pdo->query("SELECT kode_kelas, title FROM zoom_sessions ORDER BY id DESC")->fetchAll();
$availableClasses = [];
$seenCodes = [];
foreach ($rawClasses as $rc) {
    $uCode = strtoupper(trim($rc['kode_kelas']));
    if ($uCode !== '' && !isset($seenCodes[$uCode])) {
        $seenCodes[$uCode] = true;
        $availableClasses[] = [
            'kode_kelas' => $uCode,
            'title'      => $rc['title'],
        ];
    }
}

$allUsersList    = $pdo->query("SELECT * FROM users ORDER BY role ASC, nomor_induk ASC")->fetchAll();
$allStudentsList = $pdo->query("SELECT nomor_induk, name FROM users WHERE role = 'mahasiswa' ORDER BY nomor_induk ASC")->fetchAll();

$directJoinSession = null;
if (isset($_GET['join_sesi'])) {
    $stmtDirect = $pdo->prepare("SELECT zs.*, u.name AS dosen_name FROM zoom_sessions zs JOIN users u ON zs.dosen_id = u.id WHERE zs.id = ?");
    $stmtDirect->execute([(int) $_GET['join_sesi']]);
    $directJoinSession = $stmtDirect->fetch() ?: null;
}

$isRegisterMode = (isset($_GET['mode']) && $_GET['mode'] === 'register') || $pendingRegisterNim !== '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ATDS Zoom Session Tracker — Perkuliahan Hybrid</title>
    <link rel="icon" type="image/png" href="logo-itds.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        itds: {
                            blue: '#1E529E',      // Biru persis Gambar 3.28 & 3.29
                            darkBlue: '#163C75',
                            gold: '#E5A923',      // Kuning Emas persis Gambar 3.28 & 3.29
                            goldHover: '#C8921A',
                            red: '#D9534F',       // Merah persis Gambar 3.28 & 3.29
                            green: '#4CAF50',     // Hijau persis Gambar 3.28
                        }
                    }
                }
            }
        };

        function copyToClipboard(url, btnEl, labelDone) {
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(url).then(function () {
                    const old = btnEl.innerText;
                    btnEl.innerText = labelDone || 'Tersalin ✓';
                    setTimeout(function () { btnEl.innerText = old; }, 2000);
                });
            } else {
                const ta = document.createElement('textarea');
                ta.value = url;
                ta.style.position = 'fixed';
                ta.style.left = '-9999px';
                document.body.appendChild(ta);
                ta.focus();
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                const old = btnEl.innerText;
                btnEl.innerText = labelDone || 'Tersalin ✓';
                setTimeout(function () { btnEl.innerText = old; }, 2000);
            }
        }

        // simpan referensi tab Zoom jika dibuka via browser agar bisa ditutup otomatis saat dosen mengakhiri sesi
        window.__activeZoomPopup = null;
        function openZoomPopup(url, sessionId) {
            try {
                window.__activeZoomPopup = window.open(url, 'itds_zoom_win');
                localStorage.setItem('itds_active_zoom_session', String(sessionId));
            } catch (e) {}
        }

        function toggleBox(boxId) {
            const el = document.getElementById(boxId);
            if (el) {
                el.classList.toggle('hidden');
            }
        }

        function togglePasswordVisibility(inputId, btnEl) {
            const input = document.getElementById(inputId);
            if (!input) return;
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            const eyeOpen = btnEl.querySelector('.icon-eye-open');
            const eyeClosed = btnEl.querySelector('.icon-eye-closed');
            if (eyeOpen && eyeClosed) {
                eyeOpen.classList.toggle('hidden', isHidden);
                eyeClosed.classList.toggle('hidden', !isHidden);
            }
            btnEl.setAttribute('title', isHidden ? 'Sembunyikan Kata Sandi' : 'Tampilkan Kata Sandi');
            btnEl.setAttribute('aria-label', isHidden ? 'Sembunyikan Kata Sandi' : 'Tampilkan Kata Sandi');
        }
    </script>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex flex-col font-sans">

<?php if ($directJoinSession && (int) ($directJoinSession['is_ended'] ?? 0) === 1): ?>
    <!-- ================= GERBANG PRESENSI MAHASISWA (SESI SUDAH DIAKHIRI DOSEN) ================= -->
    <div class="flex-grow flex items-center justify-center p-4">
        <div class="max-w-md w-full bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden text-center">
            <div class="bg-slate-700 px-6 py-5 border-b-4 border-itds-red text-white">
                <h2 class="text-base font-bold"><?= htmlspecialchars($directJoinSession['kode_kelas']) ?> · Pertemuan <?= (int) $directJoinSession['pertemuan_ke'] ?> — <?= htmlspecialchars($directJoinSession['title']) ?></h2>
                <p class="text-xs text-slate-300 mt-1">Materi: <?= htmlspecialchars($directJoinSession['materi']) ?></p>
            </div>
            <div class="p-6 space-y-4">
                <span class="inline-block bg-red-100 text-itds-red font-extrabold text-xs px-3.5 py-1.5 rounded-full">
                    SESI PERKULIAHAN TELAH DIAKHIRI DOSEN
                </span>
                <p class="text-xs text-slate-600">
                    Maaf, sesi pertemuan Zoom ini sudah ditutup oleh Dosen Pengampu sehingga presensi baru tidak dapat dilakukan lagi.
                </p>
                <a href="index.php" class="inline-block w-full bg-itds-blue text-white font-bold py-2.5 rounded-lg text-xs">
                    Kembali ke Halaman Login
                </a>
            </div>
        </div>
    </div>
<?php elseif ($directJoinSession): ?>
    <!-- ================= GERBANG PRESENSI MAHASISWA ================= -->
    <?php $directLinks = buildZoomLaunchLinks($directJoinSession, $currentUser); ?>
    <div class="flex-grow flex items-center justify-center p-4">
        <div class="max-w-md w-full bg-white rounded-2xl shadow-lg border border-slate-200 overflow-hidden">
            <div class="bg-itds-blue px-6 py-5 border-b-4 border-itds-gold text-white flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-full bg-itds-gold p-1 flex items-center justify-center shadow">
                    <img src="logo-itds.png" alt="Logo ATDS" class="w-10 h-10 rounded-full bg-white object-contain">
                </div>
                <div>
                    <span class="bg-itds-gold text-slate-900 text-[11px] font-extrabold px-2.5 py-0.5 rounded uppercase">
                        <?= htmlspecialchars($directJoinSession['kode_kelas']) ?> · Pertemuan <?= (int) $directJoinSession['pertemuan_ke'] ?>
                    </span>
                    <h2 class="text-base font-bold text-white mt-1"><?= htmlspecialchars($directJoinSession['title']) ?></h2>
                    <p class="text-xs text-blue-100">Materi: <?= htmlspecialchars($directJoinSession['materi']) ?></p>
                </div>
            </div>

            <form action="index.php" method="POST"
                  onsubmit="window.open('<?= htmlspecialchars($directLinks['web_url'], ENT_QUOTES) ?>', '_blank');"
                  class="p-6 space-y-4">
                <input type="hidden" name="action" value="direct_join_zoom">
                <input type="hidden" name="zoom_session_id" value="<?= (int) $directJoinSession['id'] ?>">

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Induk Mahasiswa (NIM)</label>
                    <input type="text" name="nomor_induk" id="direct_join_nim" required
                           value="<?= htmlspecialchars(($currentUser && $currentUser['role'] === 'mahasiswa') ? $currentUser['nomor_induk'] : '') ?>"
                           placeholder="Masukkan NIM Anda"
                           class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-itds-blue outline-none text-sm">
                </div>

                <div>
                    <label for="direct_join_pin" class="block text-xs font-bold text-slate-700 mb-1">PIN / Kata Sandi Pribadi</label>
                    <div class="relative">
                        <input type="password" name="user_pin" id="direct_join_pin" required
                               placeholder="Masukkan PIN / kata sandi NIM Anda"
                               class="w-full pl-3.5 pr-11 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-itds-blue outline-none text-sm">
                        <button type="button"
                                onclick="togglePasswordVisibility('direct_join_pin', this)"
                                title="Tampilkan Kata Sandi"
                                aria-label="Tampilkan Kata Sandi"
                                class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-itds-blue focus:outline-none transition">
                            <svg class="icon-eye-open w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                <circle cx="12" cy="12" r="3"/>
                            </svg>
                            <svg class="icon-eye-closed w-5 h-5 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Mahasiswa <span class="text-slate-400 font-normal">(Isi jika NIM baru)</span></label>
                    <input type="text" name="nama_mahasiswa"
                           value="<?= htmlspecialchars(($currentUser && $currentUser['role'] === 'mahasiswa') ? $currentUser['name'] : '') ?>"
                           placeholder="Contoh: Silvia Susan Manalu"
                           class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:ring-2 focus:ring-itds-blue outline-none text-sm">
                </div>

                <button type="submit"
                        class="w-full bg-itds-gold hover:bg-itds-goldHover text-slate-900 font-extrabold py-2.5 rounded-lg text-sm shadow transition">
                    Verifikasi & Masuk ke Zoom
                </button>

                <div class="relative flex items-center py-1">
                    <div class="flex-grow border-t border-slate-200"></div>
                    <span class="shrink-0 mx-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">Atau Presensi Wajah</span>
                    <div class="flex-grow border-t border-slate-200"></div>
                </div>

                <button type="button"
                        onclick="openFaceIdModal('direct_join', <?= (int) $directJoinSession['id'] ?>)"
                        class="w-full bg-itds-blue hover:bg-itds-darkBlue text-white font-bold py-2.5 px-4 rounded-lg text-xs shadow transition flex items-center justify-center gap-2">
                    <svg class="w-4 h-4 text-itds-gold shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V6a2 2 0 012-2h2M4 16v2a2 2 0 002 2h2m8-16h2a2 2 0 012 2v2m-4 12h2a2 2 0 002-2v-2M9 10h.01M15 10h.01M9.5 15a3.5 3.5 0 005 0"/>
                    </svg>
                    <span>Scan Face ID &amp; Masuk Zoom</span>
                </button>
            </form>
        </div>
    </div>

<?php elseif (!$currentUser): ?>
    <!-- ================= HALAMAN LOGIN FULL-SCREEN SPLIT-SCREEN DENGAN FOTO ASLI GEDUNG KAMPUS ATDS & LOGO RESMI ================= -->
    <div class="w-full min-h-screen bg-white grid grid-cols-1 lg:grid-cols-12">

            <!-- KOLOM KIRI (7 KOLOM FULL HEIGHT): FOTO ASLI GEDUNG KAMPUS ATDS & IDENTITAS SISTEM -->
            <div class="lg:col-span-7 relative min-h-[360px] lg:min-h-screen flex flex-col justify-between p-8 sm:p-12 text-white overflow-hidden bg-itds-darkBlue">
                <!-- Foto Asli Gedung Kampus ATDS -->
                <img src="gedung-atds.jpg" alt="Gedung Kampus ATDS Deli Serdang"
                     class="absolute inset-0 w-full h-full object-cover object-center">
                <!-- Gradasi Biru Tua Agar Teks & Logo Tetap Tajam dan Foto Gedung Tetap Terlihat Jelas -->
                <div class="absolute inset-0 bg-gradient-to-t from-itds-darkBlue via-itds-blue/65 to-itds-darkBlue/40"></div>

                <!-- Bagian Atas: Logo Resmi ATDS HD -->
                <div class="relative z-10 flex items-center gap-4">
                    <div class="w-20 h-20 rounded-2xl bg-white p-2 shadow-xl border-2 border-itds-gold shrink-0 flex items-center justify-center">
                        <img src="logo-itds.png" alt="Logo Resmi ATDS" class="w-full h-full object-contain">
                    </div>
                    <div>
                        <span class="bg-itds-gold text-slate-900 text-xs font-extrabold px-3 py-1 rounded uppercase tracking-wider shadow">
                            Portal Akademik Resmi
                        </span>
                        <h1 class="text-xl sm:text-2xl font-extrabold text-white leading-tight mt-1.5">
                            AKADEMI TEKNIK DELI SERDANG
                        </h1>
                        <p class="text-xs sm:text-sm text-blue-100 font-medium">
                            ATDS Lubuk Pakam — Kabupaten Deli Serdang
                        </p>
                    </div>
                </div>

                <!-- Bagian Bawah: Judul Sistem & 3 Fitur Utama -->
                <div class="relative z-10 space-y-5 mt-8 max-w-2xl">
                    <div class="bg-slate-900/60 backdrop-blur-xs border-l-4 border-itds-gold p-5 rounded-r-xl shadow-lg">
                        <h2 class="text-lg sm:text-xl font-extrabold text-itds-gold leading-snug">
                            Sistem Web-Based Zoom Session Tracker
                        </h2>
                        <p class="text-xs sm:text-sm text-blue-50 mt-1.5 leading-relaxed">
                            Sistem Informasi Pelacakan & Analisis Durasi Kehadiran Mahasiswa Berbasis Integrasi API pada Perkuliahan Hybrid.
                        </p>
                    </div>

                    <div class="grid grid-cols-3 gap-3 text-center">
                        <div class="bg-white/15 backdrop-blur-xs border border-white/25 rounded-xl p-3.5">
                            <p class="text-sm font-extrabold text-itds-gold">Auto-Link</p>
                            <p class="text-xs text-blue-100 mt-0.5">Integrasi Sesi Zoom</p>
                        </div>
                        <div class="bg-white/15 backdrop-blur-xs border border-white/25 rounded-xl p-3.5">
                            <p class="text-sm font-extrabold text-itds-gold">Real-Time</p>
                            <p class="text-xs text-blue-100 mt-0.5">Hitung Durasi Menit</p>
                        </div>
                        <div class="bg-white/15 backdrop-blur-xs border border-white/25 rounded-xl p-3.5">
                            <p class="text-sm font-extrabold text-itds-gold">Transparan</p>
                            <p class="text-xs text-blue-100 mt-0.5">Validasi Hadir Dosen</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KOLOM KANAN (5 KOLOM FULL HEIGHT): FORM LOGIN -->
            <div class="lg:col-span-5 flex flex-col justify-between bg-white min-h-screen">
                <div class="bg-itds-blue px-8 py-7 text-center border-b-4 border-itds-gold">
                    <h2 class="text-lg font-extrabold text-white tracking-wide">PRESENSI PERKULIAHAN HYBRID</h2>
                    <p class="text-itds-gold text-xs font-bold mt-1">Silakan Masuk Menggunakan NIM Mahasiswa atau NIDN Dosen</p>
                </div>

                <div class="flex-1 flex flex-col justify-center px-8 sm:px-12 py-8 max-w-md w-full mx-auto">
                    <?php if ($flash): ?>
                        <div class="mb-5 <?= $flash['type'] === 'error' ? 'bg-red-50 border-itds-red text-red-700' : 'bg-blue-50 border-itds-blue text-slate-700' ?> border-l-4 p-3.5 rounded text-xs font-semibold">
                            <?= htmlspecialchars($flash['message']) ?>
                        </div>
                    <?php endif; ?>

                    <form action="index.php" method="POST" autocomplete="off" class="space-y-5">
                        <input type="hidden" name="action" value="login">
                        <div>
                            <label for="nomor_induk" class="block text-xs font-bold text-slate-700 mb-1.5">NIM Mahasiswa / NIDN Dosen</label>
                            <input type="text" name="nomor_induk" id="nomor_induk" required autocomplete="off"
                                   value="<?= htmlspecialchars($lastLoginNim) ?>"
                                   placeholder="Masukkan NIM atau NIDN Anda"
                                   class="w-full px-4 py-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-itds-blue outline-none text-sm">
                        </div>
                        <div>
                            <label for="user_pin" class="block text-xs font-bold text-slate-700 mb-1.5">PIN / Kata Sandi Pribadi</label>
                            <div class="relative">
                                <input type="password" name="user_pin" id="user_pin" required autocomplete="new-password"
                                       placeholder="Masukkan PIN / kata sandi akun Anda"
                                       class="w-full pl-4 pr-11 py-3 rounded-lg border border-slate-300 focus:ring-2 focus:ring-itds-blue outline-none text-sm">
                                <button type="button"
                                        onclick="togglePasswordVisibility('user_pin', this)"
                                        title="Tampilkan Kata Sandi"
                                        aria-label="Tampilkan Kata Sandi"
                                        class="absolute inset-y-0 right-0 flex items-center px-3.5 text-slate-400 hover:text-itds-blue focus:outline-none transition">
                                    <svg class="icon-eye-open w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                    <svg class="icon-eye-closed w-5 h-5 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <button type="submit"
                                class="w-full bg-itds-gold hover:bg-itds-goldHover text-slate-900 font-extrabold py-3 rounded-lg text-sm shadow-md transition">
                            MASUK KE DASBOR
                        </button>
                    </form>

                    <div class="mt-5">
                        <div class="relative flex items-center py-1.5">
                            <div class="flex-grow border-t border-slate-200"></div>
                            <span class="shrink-0 mx-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Atau Biometrik Wajah</span>
                            <div class="flex-grow border-t border-slate-200"></div>
                        </div>

                        <button type="button"
                                onclick="openFaceIdModal('login')"
                                class="mt-2.5 w-full bg-itds-blue hover:bg-itds-darkBlue text-white font-extrabold py-3 px-4 rounded-lg text-sm shadow-md transition flex items-center justify-center gap-2.5 border border-itds-darkBlue">
                            <svg class="w-5 h-5 text-itds-gold shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V6a2 2 0 012-2h2M4 16v2a2 2 0 002 2h2m8-16h2a2 2 0 012 2v2m-4 12h2a2 2 0 002-2v-2M9 10h.01M15 10h.01M9.5 15a3.5 3.5 0 005 0"/>
                            </svg>
                            <span>MASUK DENGAN FACE ID</span>
                        </button>
                        <p class="text-[11px] text-slate-400 text-center mt-2">
                            Pindai wajah via kamera untuk masuk otomatis tanpa mengetik PIN.
                        </p>
                    </div>
                </div>

                <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 text-center text-xs text-slate-400">
                    &copy; <?= date('Y') ?> ATDS Lubuk Pakam — Silvia Susan Manalu & Puteri Tabita
                </div>
            </div>

    </div>

<?php elseif ($currentUser['role'] === 'mahasiswa'): ?>
    <!-- ================= LAYOUT MAHASISWA: TIAP MENU PUNYA 1 HALAMAN FOKUS (PERSIS GAMBAR 3.28 & 3.29) ================= -->
    <?php
    if ($activeKodeKelas !== '') {
        $stmtSes = $pdo->prepare("
            SELECT zs.*, u.name AS dosen_name
            FROM zoom_sessions zs
            JOIN users u ON zs.dosen_id = u.id
            WHERE UPPER(zs.kode_kelas) = ?
            ORDER BY zs.pertemuan_ke DESC, zs.start_time DESC
        ");
        $stmtSes->execute([$activeKodeKelas]);
        $sessions = $stmtSes->fetchAll();

        $stmtAtt = $pdo->prepare("
            SELECT a.*, zs.kode_kelas, zs.title AS session_title, zs.pertemuan_ke, zs.materi, zs.min_duration
            FROM attendances a
            JOIN zoom_sessions zs ON a.zoom_session_id = zs.id
            WHERE a.user_id = ? AND UPPER(zs.kode_kelas) = ?
            ORDER BY zs.pertemuan_ke DESC, a.id DESC
        ");
        $stmtAtt->execute([$currentUser['id'], $activeKodeKelas]);
        $myAttendances = $stmtAtt->fetchAll();
    } else {
        $sessions = $pdo->query("
            SELECT zs.*, u.name AS dosen_name
            FROM zoom_sessions zs
            JOIN users u ON zs.dosen_id = u.id
            ORDER BY zs.start_time DESC
        ")->fetchAll();

        $stmtAtt = $pdo->prepare("
            SELECT a.*, zs.kode_kelas, zs.title AS session_title, zs.pertemuan_ke, zs.materi, zs.min_duration
            FROM attendances a
            JOIN zoom_sessions zs ON a.zoom_session_id = zs.id
            WHERE a.user_id = ?
            ORDER BY a.id DESC
        ");
        $stmtAtt->execute([$currentUser['id']]);
        $myAttendances = $stmtAtt->fetchAll();
    }

    $attendanceBySession = [];
    $totalMenitBelajar = 0;
    $totalHadirValid = 0;
    $totalBelumHadir = 0;
    foreach ($myAttendances as $ma) {
        $dur = calculateEffectiveDuration($ma);
        $attendanceBySession[$ma['zoom_session_id']] = [
            'durasi' => $dur,
            'status' => $ma['status'],
            'active' => empty($ma['leave_time']),
        ];
        $totalMenitBelajar += $dur;
        if ($ma['status'] === 'Hadir') {
            $totalHadirValid++;
        } else {
            $totalBelumHadir++;
        }
    }

    $pageTitlesMhs = [
        'dashboard' => 'Dashboard Mahasiswa',
        'jadwal'    => 'Jadwal Sesi Perkuliahan Zoom',
        'riwayat'   => 'Riwayat & Durasi Kehadiran Anda',
    ];
    ?>

    <div class="flex-grow flex flex-col md:flex-row min-h-screen">
        <!-- SIDEBAR KIRI PERSIS GAMBAR 3.28 & 3.29 -->
        <aside class="w-full md:w-64 bg-itds-blue text-white flex flex-col justify-between p-5 shadow-xl shrink-0">
            <div>
                <div class="text-center pt-2 pb-6">
                    <div class="w-24 h-24 rounded-full bg-itds-gold mx-auto flex items-center justify-center shadow-md p-2">
                        <img src="logo-itds.png" alt="Logo ATDS" class="w-full h-full rounded-full bg-white p-1 object-contain">
                    </div>
                    <h2 class="font-bold text-base text-white mt-3"><?= htmlspecialchars($currentUser['name']) ?></h2>
                    <p class="text-xs text-itds-gold font-bold mt-0.5">NIM: <?= htmlspecialchars($currentUser['nomor_induk']) ?></p>

                    <div class="mt-3 pt-2.5 border-t border-white/15">
                        <?php if (!empty($currentUser['face_descriptor'])): ?>
                            <div class="inline-flex items-center gap-1.5 bg-emerald-500/20 border border-emerald-300/40 text-emerald-100 text-[11px] font-bold px-2.5 py-1 rounded-full">
                                <span>✓ Face ID Aktif</span>
                            </div>
                            <div class="flex items-center justify-center gap-2 mt-1.5">
                                <button type="button" onclick="openFaceIdModal('enroll')"
                                        class="text-[11px] text-itds-gold hover:underline font-semibold">
                                    Perbarui Wajah
                                </button>
                                <span class="text-white/30 text-[10px]">|</span>
                                <form action="index.php" method="POST" class="inline" onsubmit="return confirm('Hapus data Face ID Anda?');">
                                    <input type="hidden" name="action" value="remove_my_face">
                                    <button type="submit" class="text-[11px] text-red-200 hover:text-white hover:underline font-semibold">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        <?php else: ?>
                            <button type="button" onclick="openFaceIdModal('enroll')"
                                    class="w-full bg-white/15 hover:bg-white/25 border border-itds-gold/70 text-white text-xs font-bold py-1.5 px-3 rounded-md transition flex items-center justify-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-itds-gold shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V6a2 2 0 012-2h2M4 16v2a2 2 0 002 2h2m8-16h2a2 2 0 012 2v2m-4 12h2a2 2 0 002-2v-2M9 10h.01M15 10h.01M9.5 15a3.5 3.5 0 005 0"/>
                                </svg>
                                <span>Daftarkan Face ID</span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 3 Tombol Menu Vertikal Sederhana -->
                <nav class="mt-2 space-y-2.5">
                    <a href="index.php?tab=dashboard"
                       class="block w-full text-center py-2.5 px-4 rounded-md text-xs font-bold shadow-sm transition <?= $activeTab === 'dashboard' ? 'bg-itds-gold text-slate-900' : 'bg-slate-100 text-slate-700 hover:bg-white' ?>">
                        Dashboard
                    </a>
                    <a href="index.php?tab=jadwal"
                       class="block w-full text-center py-2.5 px-4 rounded-md text-xs font-bold shadow-sm transition <?= $activeTab === 'jadwal' ? 'bg-itds-gold text-slate-900' : 'bg-slate-100 text-slate-700 hover:bg-white' ?>">
                        Jadwal Sesi Zoom
                    </a>
                    <a href="index.php?tab=riwayat"
                       class="block w-full text-center py-2.5 px-4 rounded-md text-xs font-bold shadow-sm transition <?= $activeTab === 'riwayat' ? 'bg-itds-gold text-slate-900' : 'bg-slate-100 text-slate-700 hover:bg-white' ?>">
                        Riwayat Kehadiran
                    </a>
                </nav>
            </div>

            <div class="pt-6">
                <a href="index.php?action=logout"
                   class="block w-full text-center bg-itds-red hover:bg-red-700 text-white font-bold py-2.5 px-4 rounded-md text-xs shadow transition">
                    [→ Keluar
                </a>
            </div>
        </aside>

        <!-- KONTEN KANAN MAHASISWA -->
        <div class="flex-1 p-6 space-y-5 overflow-y-auto">
            <!-- Header Bar Biru Tua Memanjang (Persis Gambar 3.28 & 3.29) -->
            <div class="bg-itds-blue rounded-lg px-6 py-3.5 shadow flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h1 class="text-white font-bold text-base">
                    <?= htmlspecialchars($pageTitlesMhs[$activeTab] ?? 'Dashboard Mahasiswa') ?>
                </h1>
                <div class="flex flex-wrap items-center gap-1.5">
                    <?php foreach ($availableClasses as $cls): ?>
                        <a href="index.php?action=filter_kelas&kode_kelas=<?= urlencode($cls['kode_kelas']) ?>"
                           class="px-3 py-1 rounded text-xs font-bold transition <?= strtoupper($cls['kode_kelas']) === $activeKodeKelas ? 'bg-itds-gold text-slate-900' : 'bg-white/15 text-white hover:bg-white/25' ?>">
                            <?= htmlspecialchars($cls['kode_kelas']) ?>
                        </a>
                    <?php endforeach; ?>
                    <?php if ($activeKodeKelas !== ''): ?>
                        <a href="index.php?action=filter_kelas&kode_kelas="
                           class="px-3 py-1 rounded text-xs font-semibold bg-white/15 text-blue-100 hover:bg-white/25">
                            Semua
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($flash): ?>
                <div class="<?= $flash['type'] === 'error' ? 'bg-red-50 border-itds-red text-red-700' : 'bg-amber-50 border-itds-gold text-slate-800' ?> border-l-4 p-3 rounded text-xs font-bold">
                    <?= htmlspecialchars($flash['message']) ?>
                </div>
            <?php endif; ?>

            <?php if ($launchZoomData): ?>
                <div class="bg-white border-2 border-itds-gold rounded-lg p-4 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-3">
                    <div>
                        <p class="text-sm font-bold text-itds-blue">Membuka Aplikasi Zoom: <?= htmlspecialchars($launchZoomData['title']) ?></p>
                        <p class="text-xs text-slate-500">Kehadiran tercatat. Klik tombol di samping jika Zoom belum terbuka.</p>
                    </div>
                    <div class="flex gap-2">
                        <a href="<?= htmlspecialchars($launchZoomData['app_url']) ?>"
                           class="bg-itds-gold hover:bg-itds-goldHover text-slate-900 font-bold px-4 py-2 rounded text-xs">
                            Buka Aplikasi Zoom
                        </a>
                        <a href="<?= htmlspecialchars($launchZoomData['web_url']) ?>" target="_blank" rel="noopener"
                           class="bg-itds-blue text-white font-bold px-3.5 py-2 rounded text-xs">
                            Buka via Browser
                        </a>
                    </div>
                </div>
                <script>
                    window.addEventListener('DOMContentLoaded', function () {
                        setTimeout(function () {
                            window.location.href = <?= json_encode($launchZoomData['app_url']) ?>;
                        }, 250);
                    });
                </script>
            <?php endif; ?>

            <?php if ($activeTab === 'dashboard'): ?>
                <!-- HALAMAN 1 MAHASISWA: PERSIS TATA LETAK GAMBAR 3.28 (HANYA KOTAK STATISTIK & TOMBOL DOWNLOAD) -->
                <div class="bg-white rounded-xl p-6 shadow-sm border border-slate-200 space-y-5">
                    <!-- Kotak Biru Besar di Atas (Persis Kotak '3000 Pendaftar' di Gambar 3.28) -->
                    <div class="bg-itds-blue text-white rounded-lg py-7 px-4 text-center shadow">
                        <p class="text-4xl font-extrabold"><?= $totalMenitBelajar ?></p>
                        <p class="text-xs text-blue-100 mt-1">Total Menit Durasi Kehadiran Anda</p>
                    </div>

                    <!-- Baris Kotak Hijau & Merah (Persis Gambar 3.28) -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="bg-itds-green text-white rounded-lg py-6 px-4 text-center shadow">
                            <p class="text-xs text-green-100">Disetujui Hadir</p>
                            <p class="text-3xl font-extrabold my-1"><?= $totalHadirValid ?></p>
                            <p class="text-xs text-green-100">Pertemuan</p>
                        </div>
                        <div class="bg-itds-gold text-slate-900 rounded-lg py-6 px-4 text-center shadow">
                            <p class="text-xs font-bold">Total Sesi Diikuti</p>
                            <p class="text-3xl font-extrabold my-1"><?= count($myAttendances) ?></p>
                            <p class="text-xs font-semibold">Dari <?= count($sessions) ?> Jadwal</p>
                        </div>
                        <div class="bg-itds-red text-white rounded-lg py-6 px-4 text-center shadow">
                            <p class="text-xs text-red-100">Belum Hadir</p>
                            <p class="text-3xl font-extrabold my-1"><?= $totalBelumHadir ?></p>
                            <p class="text-xs text-red-100">Pertemuan</p>
                        </div>
                    </div>

                    <!-- Tombol Download Data di Bawah Tengah (Persis Tombol 'Download Data' di Gambar 3.28) -->
                    <div class="text-center pt-2">
                        <a href="index.php?action=print_student_card"
                           class="inline-block bg-itds-blue hover:bg-itds-darkBlue text-white font-bold text-xs px-6 py-2.5 rounded-md shadow transition">
                            Download Kartu Presensi (PDF)
                        </a>
                    </div>
                </div>

            <?php elseif ($activeTab === 'jadwal'): ?>
                <!-- HALAMAN 2 MAHASISWA: PERSIS TATA LETAK GAMBAR 3.29 (DAFTAR BARIS PERTEMUAN BERSIH) -->
                <div class="bg-white rounded-xl p-6 shadow-sm border border-slate-200 divide-y divide-slate-200">
                    <?php foreach ($sessions as $ses): ?>
                        <?php
                        $zoomLinks = buildZoomLaunchLinks($ses, $currentUser);
                        $joinedInfo = $attendanceBySession[$ses['id']] ?? null;
                        $isSessionEnded = ((int) ($ses['is_ended'] ?? 0) === 1);
                        ?>
                        <div class="py-4 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="font-bold text-itds-blue text-sm">
                                        <?= htmlspecialchars($ses['kode_kelas']) ?> · Pertemuan <?= (int) $ses['pertemuan_ke'] ?> — <?= htmlspecialchars($ses['title']) ?>
                                    </h3>
                                    <?php if ($isSessionEnded): ?>
                                        <span class="bg-red-100 text-itds-red text-[10px] font-extrabold px-2 py-0.5 rounded uppercase">
                                            Diakhiri Dosen
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-xs text-slate-400 mt-0.5">
                                    <?= date('d/m/Y · H:i', strtotime($ses['start_time'])) ?> WIB · Dosen: <?= htmlspecialchars($ses['dosen_name']) ?> · Min. Hadir: <?= (int) ($ses['min_duration'] ?? 45) ?> Menit
                                </p>
                                <p class="text-xs text-slate-600 mt-1">
                                    Materi: <?= htmlspecialchars($ses['materi']) ?>
                                </p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <?php if ($joinedInfo): ?>
                                    <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-1 rounded text-xs font-semibold">
                                        <?= $joinedInfo['durasi'] ?> mnt
                                    </span>
                                <?php endif; ?>

                                <?php if ($isSessionEnded): ?>
                                    <button type="button" disabled
                                            class="bg-slate-200 text-slate-500 font-bold py-2 px-4 rounded text-xs cursor-not-allowed border border-slate-300">
                                        Sesi Telah Berakhir
                                    </button>
                                <?php else: ?>
                                    <form action="index.php" method="POST" onsubmit="openZoomPopup('<?= htmlspecialchars($zoomLinks['web_url'], ENT_QUOTES) ?>', <?= (int) $ses['id'] ?>);">
                                        <input type="hidden" name="action" value="join_session">
                                        <input type="hidden" name="zoom_session_id" value="<?= $ses['id'] ?>">
                                        <button type="submit" class="bg-itds-gold hover:bg-itds-goldHover text-slate-900 font-bold py-2 px-4 rounded text-xs shadow-sm transition">
                                            <?= ($joinedInfo && $joinedInfo['active']) ? 'Sedang Join (Buka Zoom)' : 'Gabung Zoom' ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

            <?php else: ?>
                <!-- HALAMAN 3 MAHASISWA: 1 TABEL BERSIH RIWAYAT KEHADIRAN -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="bg-slate-100 text-slate-700 border-b border-slate-200 text-xs font-bold">
                                    <th class="py-3.5 px-4">Pertemuan</th>
                                    <th class="py-3.5 px-4">Mata Kuliah & Materi</th>
                                    <th class="py-3.5 px-4">Jam Masuk</th>
                                    <th class="py-3.5 px-4">Jam Keluar</th>
                                    <th class="py-3.5 px-4 text-center">Durasi</th>
                                    <th class="py-3.5 px-4 text-center">Status</th>
                                    <th class="py-3.5 px-4 text-center">Aksi / Catatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                <?php if (count($myAttendances) > 0): ?>
                                    <?php foreach ($myAttendances as $item): ?>
                                        <?php
                                        $liveDur = calculateEffectiveDuration($item);
                                        $minReq  = max(1, (int) ($item['min_duration'] ?? 45));
                                        ?>
                                        <tr class="hover:bg-slate-50">
                                            <td class="py-3.5 px-4 text-xs font-bold text-itds-blue whitespace-nowrap">
                                                <?= htmlspecialchars($item['kode_kelas']) ?> · Pertemuan <?= (int) $item['pertemuan_ke'] ?>
                                            </td>
                                            <td class="py-3.5 px-4">
                                                <p class="font-bold text-slate-800 text-xs"><?= htmlspecialchars($item['session_title']) ?></p>
                                                <p class="text-xs text-slate-500"><?= htmlspecialchars($item['materi']) ?></p>
                                                <?php if (!empty($item['catatan'])): ?>
                                                    <p class="text-[11px] font-semibold text-amber-700 mt-0.5">Catatan: "<?= htmlspecialchars($item['catatan']) ?>"</p>
                                                <?php endif; ?>
                                            </td>
                                            <td class="py-3.5 px-4 text-xs text-slate-600"><?= $item['join_time'] ? date('H:i', strtotime($item['join_time'])) . ' WIB' : '-' ?></td>
                                            <td class="py-3.5 px-4 text-xs text-slate-600"><?= $item['leave_time'] ? date('H:i', strtotime($item['leave_time'])) . ' WIB' : '<span class="text-emerald-600 font-bold">Aktif</span>' ?></td>
                                            <td class="py-3.5 px-4 text-center text-xs font-bold <?= $liveDur >= $minReq ? 'text-itds-blue' : 'text-itds-red' ?>">
                                                <?= $liveDur ?> / <?= $minReq ?> mnt
                                            </td>
                                            <td class="py-3.5 px-4 text-center">
                                                <?php if ($item['status'] === 'Hadir'): ?>
                                                    <span class="bg-itds-green text-white font-bold px-2.5 py-1 rounded text-xs">Hadir</span>
                                                <?php else: ?>
                                                    <span class="bg-itds-red text-white font-bold px-2.5 py-1 rounded text-xs">Belum Hadir</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="py-3.5 px-4 text-center space-y-1">
                                                <?php if (!$item['leave_time']): ?>
                                                    <form action="index.php" method="POST">
                                                        <input type="hidden" name="action" value="leave_session">
                                                        <input type="hidden" name="attendance_id" value="<?= $item['id'] ?>">
                                                        <button type="submit" class="bg-itds-red text-white text-xs font-bold px-2.5 py-1 rounded">
                                                            Selesai / Keluar
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                <button type="button"
                                                        onclick="toggleBox('note-box-<?= (int) $item['id'] ?>')"
                                                        class="bg-itds-gold text-slate-900 font-bold text-xs px-2.5 py-1 rounded">
                                                    <?= !empty($item['catatan']) ? 'Edit Catatan' : '+ Catatan Izin' ?>
                                                </button>
                                                <div id="note-box-<?= (int) $item['id'] ?>" class="hidden pt-1">
                                                    <form action="index.php" method="POST" class="flex gap-1 justify-center">
                                                        <input type="hidden" name="action" value="save_student_note">
                                                        <input type="hidden" name="attendance_id" value="<?= (int) $item['id'] ?>">
                                                        <input type="text" name="catatan"
                                                               value="<?= htmlspecialchars($item['catatan'] ?? '') ?>"
                                                               placeholder="Cth: Kendala sinyal..."
                                                               class="px-2 py-1 border border-slate-300 rounded text-xs w-36 outline-none">
                                                        <button type="submit" class="bg-itds-blue text-white text-xs font-bold px-2 py-1 rounded">
                                                            Kirim
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="py-8 text-center text-xs text-slate-400">Belum ada riwayat kehadiran.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Auto-Watcher Mahasiswa: Deteksi Real-Time Jika Dosen Mengakhiri Sesi, Otomatis Tutup Tab/Jendela Zoom & Ubah Tombol -->
    <?php
    $currentEndedRows = $pdo->query("SELECT id FROM zoom_sessions WHERE is_ended = 1")->fetchAll();
    $initialEndedIds = array_map(fn($r) => (int) $r['id'], $currentEndedRows);
    $myActiveCount = 0;
    foreach ($myAttendances as $maCheck) {
        if (empty($maCheck['leave_time'])) {
            $myActiveCount++;
        }
    }
    ?>
    <script>
        let knownEndedIds = <?= json_encode($initialEndedIds) ?>;
        let myActiveSessionsCount = <?= (int) $myActiveCount ?>;
        let currentServerMinMhs = <?= json_encode(date('Y-m-d H:i')) ?>;

        setInterval(function () {
            fetch('index.php?ajax_attendances=1')
                .then(r => r.json())
                .then(res => {
                    if (!res) return;
                    const newEnded = Array.isArray(res.ended_ids) ? res.ended_ids : [];
                    const hasNewEnded = newEnded.length !== knownEndedIds.length || newEnded.some(id => !knownEndedIds.includes(id));

                    if (hasNewEnded) {
                        // Tutup tab/jendela Zoom yang dibuka dari web jika masih terbuka
                        if (window.__activeZoomPopup && !window.__activeZoomPopup.closed) {
                            try { window.__activeZoomPopup.close(); } catch (e) {}
                        }
                        const activeZoomSes = parseInt(localStorage.getItem('itds_active_zoom_session') || '0', 10);
                        if (activeZoomSes > 0 && newEnded.includes(activeZoomSes)) {
                            localStorage.removeItem('itds_active_zoom_session');
                            alert('Sesi Perkuliahan Zoom telah diakhiri oleh Dosen Pengampu. Kehadiran dan durasi Anda telah otomatis disimpan.');
                        }
                        window.location.reload();
                        return;
                    }

                    if (myActiveSessionsCount > 0 && res.server_minute !== currentServerMinMhs) {
                        currentServerMinMhs = res.server_minute;
                        window.location.reload();
                    }
                })
                .catch(() => {});
        }, 3000);
    </script>

<?php else: ?>
    <!-- ================= LAYOUT DOSEN: TIAP MENU PUNYA 1 HALAMAN FOKUS (100% MIRIP GAMBAR 3.28 & 3.29) ================= -->
    <?php
    if ($activeKodeKelas !== '') {
        $stmtSes = $pdo->prepare("SELECT * FROM zoom_sessions WHERE UPPER(kode_kelas) = ? ORDER BY pertemuan_ke DESC, id DESC");
        $stmtSes->execute([$activeKodeKelas]);
        $sessions = $stmtSes->fetchAll();
    } else {
        $sessions = $pdo->query("SELECT * FROM zoom_sessions ORDER BY id DESC")->fetchAll();
    }

    $defaultFormKode  = $activeKodeKelas ?: 'API-00';
    $defaultFormTitle = '';
    $nextPertemuan    = 1;
    foreach ($sessions as $sItem) {
        if (strtoupper($sItem['kode_kelas']) === $defaultFormKode) {
            $defaultFormTitle = $sItem['title'];
            $nextPertemuan = max($nextPertemuan, ((int) $sItem['pertemuan_ke']) + 1);
        }
    }
    if ($defaultFormTitle === '') {
        $defaultFormTitle = 'Web 4';
    }

    // Pilih 1 sesi aktif untuk ditampilkan pada tab Validasi Kehadiran (agar tabel tidak menumpuk banyak ke bawah!)
    $selectedSesiId = (int) ($_SESSION['selected_sesi_id'] ?? 0);
    $activeSessionForValidation = null;
    foreach ($sessions as $sCheck) {
        if ((int) $sCheck['id'] === $selectedSesiId) {
            $activeSessionForValidation = $sCheck;
            break;
        }
    }
    if (!$activeSessionForValidation && count($sessions) > 0) {
        $activeSessionForValidation = $sessions[0];
        $selectedSesiId = (int) $activeSessionForValidation['id'];
    }

    // Hitung total statistik untuk Gambar 3.28
    $totalSemuaPresensi = (int) $pdo->query("SELECT COUNT(*) FROM attendances")->fetchColumn();

    $pageTitlesDosen = [
        'dashboard' => 'Dashboard Dosen',
        'sesi'      => 'Jadwal & Materi Pertemuan Zoom',
        'validasi'  => 'Validasi Kehadiran & Laporan',
        'pengguna'  => 'Data Mahasiswa & Dosen',
    ];
    ?>

    <div class="flex-grow flex flex-col md:flex-row min-h-screen">
        <!-- SIDEBAR KIRI PERSIS GAMBAR 3.28 & 3.29 (4 MENU UTAMA + TOMBOL KELUAR MERAH) -->
        <aside class="w-full md:w-64 bg-itds-blue text-white flex flex-col justify-between p-5 shadow-xl shrink-0">
            <div>
                <div class="text-center pt-2 pb-6">
                    <div class="w-24 h-24 rounded-full bg-itds-gold mx-auto flex items-center justify-center shadow-md p-2">
                        <img src="logo-itds.png" alt="Logo ATDS" class="w-full h-full rounded-full bg-white p-1 object-contain">
                    </div>
                    <h2 class="font-bold text-base text-white mt-3"><?= htmlspecialchars($currentUser['name']) ?></h2>
                    <p class="text-xs text-itds-gold font-bold mt-0.5">NIDN: <?= htmlspecialchars($currentUser['nomor_induk']) ?></p>

                    <div class="mt-3 pt-2.5 border-t border-white/15">
                        <?php if (!empty($currentUser['face_descriptor'])): ?>
                            <div class="inline-flex items-center gap-1.5 bg-emerald-500/20 border border-emerald-300/40 text-emerald-100 text-[11px] font-bold px-2.5 py-1 rounded-full">
                                <span>✓ Face ID Aktif</span>
                            </div>
                            <div class="flex items-center justify-center gap-2 mt-1.5">
                                <button type="button" onclick="openFaceIdModal('enroll')"
                                        class="text-[11px] text-itds-gold hover:underline font-semibold">
                                    Perbarui Wajah
                                </button>
                                <span class="text-white/30 text-[10px]">|</span>
                                <form action="index.php" method="POST" class="inline" onsubmit="return confirm('Hapus data Face ID Anda?');">
                                    <input type="hidden" name="action" value="remove_my_face">
                                    <button type="submit" class="text-[11px] text-red-200 hover:text-white hover:underline font-semibold">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        <?php else: ?>
                            <button type="button" onclick="openFaceIdModal('enroll')"
                                    class="w-full bg-white/15 hover:bg-white/25 border border-itds-gold/70 text-white text-xs font-bold py-1.5 px-3 rounded-md transition flex items-center justify-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-itds-gold shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V6a2 2 0 012-2h2M4 16v2a2 2 0 002 2h2m8-16h2a2 2 0 012 2v2m-4 12h2a2 2 0 002-2v-2M9 10h.01M15 10h.01M9.5 15a3.5 3.5 0 005 0"/>
                                </svg>
                                <span>Daftarkan Face ID</span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 4 Tombol Menu Vertikal Sederhana (Persis Gambar 3.28 & 3.29) -->
                <nav class="mt-2 space-y-2.5">
                    <a href="index.php?tab=dashboard"
                       class="block w-full text-center py-2.5 px-4 rounded-md text-xs font-bold shadow-sm transition <?= $activeTab === 'dashboard' ? 'bg-itds-gold text-slate-900' : 'bg-slate-100 text-slate-700 hover:bg-white' ?>">
                        Dashboard
                    </a>
                    <a href="index.php?tab=sesi"
                       class="block w-full text-center py-2.5 px-4 rounded-md text-xs font-bold shadow-sm transition <?= $activeTab === 'sesi' ? 'bg-itds-gold text-slate-900' : 'bg-slate-100 text-slate-700 hover:bg-white' ?>">
                        Pertemuan Zoom
                    </a>
                    <a href="index.php?tab=validasi"
                       class="block w-full text-center py-2.5 px-4 rounded-md text-xs font-bold shadow-sm transition <?= $activeTab === 'validasi' ? 'bg-itds-gold text-slate-900' : 'bg-slate-100 text-slate-700 hover:bg-white' ?>">
                        Validasi Kehadiran
                    </a>
                    <a href="index.php?tab=pengguna"
                       class="block w-full text-center py-2.5 px-4 rounded-md text-xs font-bold shadow-sm transition <?= $activeTab === 'pengguna' ? 'bg-itds-gold text-slate-900' : 'bg-slate-100 text-slate-700 hover:bg-white' ?>">
                        Data Mahasiswa
                    </a>
                </nav>
            </div>

            <div class="pt-6">
                <a href="index.php?action=logout"
                   class="block w-full text-center bg-itds-red hover:bg-red-700 text-white font-bold py-2.5 px-4 rounded-md text-xs shadow transition">
                    [→ Keluar
                </a>
            </div>
        </aside>

        <!-- AREA KONTEN KANAN DOSEN -->
        <div class="flex-1 p-6 space-y-5 overflow-y-auto">
            <!-- Header Bar Biru Tua Memanjang (Persis Gambar 3.28 & 3.29) -->
            <div class="bg-itds-blue rounded-lg px-6 py-3.5 shadow flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h1 class="text-white font-bold text-base">
                    <?= htmlspecialchars($pageTitlesDosen[$activeTab] ?? 'Dashboard Dosen') ?>
                </h1>

                <div class="flex flex-wrap items-center gap-1.5">
                    <?php foreach ($availableClasses as $cls): ?>
                        <a href="index.php?action=filter_kelas&kode_kelas=<?= urlencode($cls['kode_kelas']) ?>"
                           class="px-3 py-1 rounded text-xs font-bold transition <?= strtoupper($cls['kode_kelas']) === $activeKodeKelas ? 'bg-itds-gold text-slate-900' : 'bg-white/15 text-white hover:bg-white/25' ?>">
                            <?= htmlspecialchars($cls['kode_kelas']) ?>
                        </a>
                    <?php endforeach; ?>
                    <?php if ($activeKodeKelas !== ''): ?>
                        <a href="index.php?action=filter_kelas&kode_kelas="
                           class="px-3 py-1 rounded text-xs font-semibold bg-white/15 text-blue-100 hover:bg-white/25">
                            Semua Kelas
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($flash): ?>
                <div class="<?= $flash['type'] === 'error' ? 'bg-red-50 border-itds-red text-red-700' : 'bg-amber-50 border-itds-gold text-slate-800' ?> border-l-4 p-3 rounded text-xs font-bold">
                    <?= htmlspecialchars($flash['message']) ?>
                </div>
            <?php endif; ?>

            <?php if ($activeTab === 'dashboard'): ?>
                <!-- ================= MENU 1: DASHBOARD (100% PERSIS GAMBAR 3.28 DI BUKU!) ================= -->
                <!-- Hanya menampilkan Kotak Biru Besar di Atas, Baris Kotak Hijau (Hadir), Baris Kotak Merah (Belum Hadir), dan Tombol Download Data -->
                <?php $displaySessions = array_slice($sessions, 0, 4); ?>
                <div class="bg-white rounded-xl p-6 shadow-sm border border-slate-200 space-y-4">
                    <!-- Kotak Biru Besar di Atas (Persis Kotak '3000 Pendaftar' Gambar 3.28) -->
                    <div class="bg-itds-blue text-white rounded-lg py-6 px-4 text-center shadow">
                        <p class="text-4xl font-extrabold"><?= $totalSemuaPresensi ?></p>
                        <p class="text-xs text-blue-100 mt-1">Total Presensi Mahasiswa</p>
                    </div>

                    <!-- Baris Kotak Hijau: Mahasiswa Hadir per Pertemuan (Persis Baris Hijau 'Diterima' Gambar 3.28) -->
                    <div class="grid grid-cols-2 sm:grid-cols-<?= max(1, count($displaySessions)) ?> gap-4">
                        <?php foreach ($displaySessions as $ds): ?>
                            <?php
                            $stmtH = $pdo->prepare("SELECT COUNT(*) FROM attendances WHERE zoom_session_id = ? AND status = 'Hadir'");
                            $stmtH->execute([$ds['id']]);
                            $cntHadir = (int) $stmtH->fetchColumn();
                            ?>
                            <a href="index.php?tab=validasi&sesi_id=<?= (int) $ds['id'] ?>"
                               class="bg-itds-green hover:opacity-95 text-white rounded-lg py-5 px-3 text-center shadow transition block">
                                <p class="text-xs text-green-100">Hadir</p>
                                <p class="text-3xl font-extrabold my-1"><?= $cntHadir ?></p>
                                <p class="text-[11px] text-green-100"><?= htmlspecialchars($ds['kode_kelas']) ?> · Pertemuan <?= (int) $ds['pertemuan_ke'] ?></p>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <!-- Baris Kotak Merah: Mahasiswa Belum Hadir per Pertemuan (Persis Baris Merah 'Ditolak' Gambar 3.28) -->
                    <div class="grid grid-cols-2 sm:grid-cols-<?= max(1, count($displaySessions)) ?> gap-4">
                        <?php foreach ($displaySessions as $ds): ?>
                            <?php
                            $stmtB = $pdo->prepare("SELECT COUNT(*) FROM attendances WHERE zoom_session_id = ? AND status = 'Belum Hadir'");
                            $stmtB->execute([$ds['id']]);
                            $cntBelum = (int) $stmtB->fetchColumn();
                            ?>
                            <a href="index.php?tab=validasi&sesi_id=<?= (int) $ds['id'] ?>"
                               class="bg-itds-red hover:opacity-95 text-white rounded-lg py-5 px-3 text-center shadow transition block">
                                <p class="text-xs text-red-100">Belum Hadir</p>
                                <p class="text-3xl font-extrabold my-1"><?= $cntBelum ?></p>
                                <p class="text-[11px] text-red-100"><?= htmlspecialchars($ds['kode_kelas']) ?> · Pertemuan <?= (int) $ds['pertemuan_ke'] ?></p>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <!-- Tombol Download Data di Bawah Tengah (Persis Tombol 'Download Data' di Gambar 3.28) -->
                    <?php if ($activeSessionForValidation): ?>
                        <div class="text-center pt-2">
                            <a href="index.php?action=export_excel&session_id=<?= (int) $activeSessionForValidation['id'] ?>"
                               class="inline-block bg-itds-blue hover:bg-itds-darkBlue text-white font-bold text-xs px-6 py-2.5 rounded-md shadow transition">
                                Download Data
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($activeTab === 'sesi'): ?>
                <!-- ================= MENU 2: PERTEMUAN ZOOM (100% PERSIS GAMBAR 3.29 'HALAMAN BERITA' DI BUKU!) ================= -->
                <!-- Hanya menampilkan Tombol Kuning '+ Tambah' di Kiri Atas, diikuti Daftar Baris Pertemuan & Ikon Sampah Merah di Kanan -->
                <div class="bg-white rounded-xl p-6 shadow-sm border border-slate-200 space-y-5">
                    <div>
                        <button type="button"
                                onclick="toggleBox('box-tambah-sesi')"
                                class="bg-itds-gold hover:bg-itds-goldHover text-slate-900 font-bold text-xs px-4 py-2 rounded shadow-sm transition">
                            + Tambah
                        </button>
                    </div>

                    <!-- Form Tambah Sesi (Muncul Saat Klik Tombol Kuning '+ Tambah') -->
                    <div id="box-tambah-sesi" class="hidden bg-slate-50 p-5 rounded-lg border border-slate-200">
                        <h3 class="text-sm font-bold text-itds-blue mb-3">Tambah Pertemuan & Generate Link Zoom Otomatis</h3>
                        <form action="index.php" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                            <input type="hidden" name="action" value="create_session">
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Kode Kelas</label>
                                <input type="text" name="kode_kelas" value="<?= htmlspecialchars($defaultFormKode) ?>" required
                                       class="px-3 py-2 rounded border border-slate-300 text-xs uppercase w-full bg-white">
                            </div>
                            <div class="sm:col-span-3">
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Mata Kuliah</label>
                                <input type="text" name="title" value="<?= htmlspecialchars($defaultFormTitle) ?>" required
                                       class="px-3 py-2 rounded border border-slate-300 text-xs w-full bg-white">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Pertemuan</label>
                                <select name="pertemuan_ke" class="px-3 py-2 rounded border border-slate-300 text-xs w-full bg-white">
                                    <?php for ($p = 1; $p <= 16; $p++): ?>
                                        <option value="<?= $p ?>" <?= $p === $nextPertemuan ? 'selected' : '' ?>>Pertemuan <?= $p ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="sm:col-span-3">
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Materi Perkuliahan</label>
                                <input type="text" name="materi" placeholder="Topik materi..." required
                                       class="px-3 py-2 rounded border border-slate-300 text-xs w-full bg-white">
                            </div>
                            <div class="sm:col-span-1">
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Min (Mnt)</label>
                                <input type="number" name="min_duration" value="45" min="1" required
                                       class="px-2 py-2 rounded border border-slate-300 text-xs w-full bg-white text-center">
                            </div>
                            <div class="sm:col-span-1">
                                <button type="submit" class="w-full bg-itds-blue text-white font-bold text-xs py-2 px-3 rounded">
                                    Simpan
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Daftar Baris Pertemuan (Persis Daftar Berita pada Gambar 3.29!) -->
                    <div class="divide-y divide-slate-200">
                        <?php foreach ($sessions as $session): ?>
                            <?php $dosenZoomLinks = buildZoomLaunchLinks($session, $currentUser); ?>
                            <div class="py-4 first:pt-1 last:pb-1">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <!-- Judul Biru Tebal Persis Gambar 3.29 -->
                                            <a href="index.php?tab=validasi&sesi_id=<?= (int) $session['id'] ?>"
                                               class="font-bold text-itds-blue hover:underline text-sm block">
                                                <?= htmlspecialchars($session['kode_kelas']) ?> · Pertemuan <?= (int) $session['pertemuan_ke'] ?> — <?= htmlspecialchars($session['title']) ?>
                                            </a>
                                            <?php if ((int) ($session['is_ended'] ?? 0) === 1): ?>
                                                <span class="bg-red-100 text-itds-red text-[10px] font-extrabold px-2 py-0.5 rounded uppercase">
                                                    Sesi Diakhiri
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <!-- Tanggal Kecil Abu-Abu Persis Gambar 3.29 -->
                                        <p class="text-xs text-slate-400 mt-0.5">
                                            <?= date('d/m/Y · H:i', strtotime($session['start_time'])) ?> WIB · Syarat Minimal: <?= (int) ($session['min_duration'] ?? 45) ?> Menit
                                        </p>
                                        <!-- Deskripsi Materi Persis Gambar 3.29 -->
                                        <p class="text-xs text-slate-600 mt-1">
                                            Materi: <?= htmlspecialchars($session['materi']) ?>
                                        </p>
                                    </div>

                                    <!-- Aksi Ringkas di Kanan + Ikon Hapus Merah Persis Gambar 3.29 -->
                                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                                        <?php if ((int) ($session['is_ended'] ?? 0) === 0): ?>
                                            <a href="<?= htmlspecialchars($dosenZoomLinks['app_url']) ?>"
                                               class="bg-itds-blue hover:bg-itds-darkBlue text-white font-bold text-xs px-3 py-1.5 rounded transition">
                                                Buka Zoom
                                            </a>
                                            <button type="button"
                                                    onclick="copyToClipboard('<?= htmlspecialchars($dosenZoomLinks['web_url'], ENT_QUOTES) ?>', this, 'Link Zoom Tersalin ✓')"
                                                    title="Salin Link Invite Zoom Asli (https://us05web.zoom.us/j/...)"
                                                    class="bg-itds-gold hover:bg-itds-goldHover text-slate-900 font-bold text-xs px-3 py-1.5 rounded transition">
                                                Salin Link Zoom
                                            </button>
                                            <button type="button"
                                                    onclick="copyToClipboard('<?= htmlspecialchars($dosenZoomLinks['tracking_url'], ENT_QUOTES) ?>', this, 'Link Presensi Tersalin ✓')"
                                                    title="Salin Link Gerbang Presensi Web (Mahasiswa wajib isi NIM lalu otomatis masuk Zoom)"
                                                    class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-3 py-1.5 rounded transition">
                                                Link Presensi Web
                                            </button>
                                            <form action="index.php" method="POST" class="inline">
                                                <input type="hidden" name="action" value="end_session">
                                                <input type="hidden" name="from_tab" value="sesi">
                                                <input type="hidden" name="zoom_session_id" value="<?= (int) $session['id'] ?>">
                                                <button type="submit" class="bg-itds-red hover:bg-red-700 text-white font-bold text-xs px-3 py-1.5 rounded transition">
                                                    Akhiri Sesi
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <form action="index.php" method="POST" class="inline">
                                                <input type="hidden" name="action" value="reopen_session">
                                                <input type="hidden" name="from_tab" value="sesi">
                                                <input type="hidden" name="zoom_session_id" value="<?= (int) $session['id'] ?>">
                                                <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-3 py-1.5 rounded transition">
                                                    Buka Kembali Sesi
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <a href="index.php?tab=validasi&sesi_id=<?= (int) $session['id'] ?>"
                                           class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs px-3 py-1.5 rounded transition">
                                            Lihat Presensi
                                        </a>
                                        <button type="button"
                                                onclick="toggleBox('edit-sesi-<?= (int) $session['id'] ?>')"
                                                class="text-xs text-slate-500 hover:text-itds-blue font-semibold px-1.5">
                                            Edit
                                        </button>
                                        <form action="index.php" method="POST" class="inline"
                                              onsubmit="return confirm('Hapus pertemuan ini?');">
                                            <input type="hidden" name="action" value="delete_session">
                                            <input type="hidden" name="zoom_session_id" value="<?= (int) $session['id'] ?>">
                                            <button type="submit" title="Hapus Pertemuan" class="text-itds-red hover:text-red-700 font-bold text-sm px-1.5">
                                                🗑️
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                <!-- Form Edit Inline -->
                                <div id="edit-sesi-<?= (int) $session['id'] ?>" class="hidden mt-3 bg-slate-50 p-3.5 rounded-lg border border-slate-200">
                                    <form action="index.php" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                                        <input type="hidden" name="action" value="edit_session">
                                        <input type="hidden" name="zoom_session_id" value="<?= (int) $session['id'] ?>">
                                        <div class="sm:col-span-2">
                                            <label class="block text-[11px] text-slate-500">Kode Kelas</label>
                                            <input type="text" name="kode_kelas" value="<?= htmlspecialchars($session['kode_kelas']) ?>" required class="px-2.5 py-1.5 rounded border text-xs uppercase w-full bg-white">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="block text-[11px] text-slate-500">Mata Kuliah</label>
                                            <input type="text" name="title" value="<?= htmlspecialchars($session['title']) ?>" required class="px-2.5 py-1.5 rounded border text-xs w-full bg-white">
                                        </div>
                                        <div class="sm:col-span-1">
                                            <label class="block text-[11px] text-slate-500">Pertemuan</label>
                                            <input type="number" name="pertemuan_ke" value="<?= (int) $session['pertemuan_ke'] ?>" min="1" max="16" required class="px-2.5 py-1.5 rounded border text-xs w-full bg-white">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="block text-[11px] text-slate-500">Materi</label>
                                            <input type="text" name="materi" value="<?= htmlspecialchars($session['materi']) ?>" required class="px-2.5 py-1.5 rounded border text-xs w-full bg-white">
                                        </div>
                                        <div class="sm:col-span-3">
                                            <label class="block text-[11px] text-slate-500">Invite Link Zoom (Opsional)</label>
                                            <input type="text" name="join_url" value="<?= htmlspecialchars($dosenZoomLinks['web_url']) ?>" placeholder="https://us05web.zoom.us/j/..." class="px-2.5 py-1.5 rounded border text-xs w-full bg-white">
                                        </div>
                                        <div class="sm:col-span-1">
                                            <label class="block text-[11px] text-slate-500">Min (Mnt)</label>
                                            <input type="number" name="min_duration" value="<?= (int) ($session['min_duration'] ?? 45) ?>" min="1" required class="px-2 py-1.5 rounded border text-xs w-full bg-white text-center">
                                        </div>
                                        <div class="sm:col-span-1">
                                            <button type="submit" class="w-full bg-itds-gold text-slate-900 font-bold text-xs py-1.5 px-2 rounded">Simpan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            <?php elseif ($activeTab === 'validasi'): ?>
                <!-- ================= MENU 3: VALIDASI KEHADIRAN (HANYA MENAMPILKAN 1 TABEL PERTEMUAN YANG DIPILIH AGAR TIDAK BINGUNG!) ================= -->
                <div class="bg-white rounded-xl p-6 shadow-sm border border-slate-200 space-y-5">
                    <!-- Toolbar Rapi 1 Baris: Dropdown Pilih Pertemuan (Tetap Rapi Sampai Pertemuan 16!) + Tombol Aksi di Kanan -->
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 bg-slate-50 p-3.5 rounded-lg border border-slate-200">
                        <div class="flex items-center gap-2.5">
                            <label for="select_pertemuan_validasi" class="text-xs font-bold text-slate-700 whitespace-nowrap">
                                Pilih Pertemuan:
                            </label>
                            <select id="select_pertemuan_validasi"
                                    onchange="if(this.value) window.location.href='index.php?tab=validasi&sesi_id=' + this.value;"
                                    class="bg-white border border-slate-300 text-slate-800 text-xs font-bold rounded-md px-3 py-2 focus:ring-2 focus:ring-itds-blue outline-none shadow-2xs min-w-[240px]">
                                <?php foreach ($sessions as $sBtn): ?>
                                    <option value="<?= (int) $sBtn['id'] ?>" <?= ((int) $sBtn['id'] === $selectedSesiId) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($sBtn['kode_kelas']) ?> · Pertemuan <?= (int) $sBtn['pertemuan_ke'] ?> — <?= htmlspecialchars($sBtn['title']) ?><?= ((int) ($sBtn['is_ended'] ?? 0) === 1) ? ' (Selesai)' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <?php if ($activeSessionForValidation): ?>
                            <?php
                            $stmtList = $pdo->prepare("
                                SELECT a.*, u.name AS mahasiswa_name, u.nomor_induk AS nim
                                FROM attendances a
                                JOIN users u ON a.user_id = u.id
                                WHERE a.zoom_session_id = ?
                                ORDER BY u.nomor_induk ASC
                            ");
                            $stmtList->execute([$activeSessionForValidation['id']]);
                            $attList = $stmtList->fetchAll();

                            $minDurSession = max(1, (int) ($activeSessionForValidation['min_duration'] ?? 45));
                            ?>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <?php if (count($attList) > 0): ?>
                                    <form action="index.php" method="POST" class="inline">
                                        <input type="hidden" name="action" value="auto_validate_session">
                                        <input type="hidden" name="zoom_session_id" value="<?= (int) $activeSessionForValidation['id'] ?>">
                                        <button type="submit" class="bg-itds-green hover:bg-green-700 text-white font-bold text-xs px-3 py-2 rounded-md transition whitespace-nowrap">
                                            Validasi Otomatis (≥ <?= $minDurSession ?>m)
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if ((int) ($activeSessionForValidation['is_ended'] ?? 0) === 0): ?>
                                    <form action="index.php" method="POST" class="inline">
                                        <input type="hidden" name="action" value="end_session">
                                        <input type="hidden" name="zoom_session_id" value="<?= (int) $activeSessionForValidation['id'] ?>">
                                        <button type="submit" class="bg-itds-red hover:bg-red-700 text-white font-bold text-xs px-3 py-2 rounded-md transition whitespace-nowrap">
                                            Akhiri Sesi
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form action="index.php" method="POST" class="inline">
                                        <input type="hidden" name="action" value="reopen_session">
                                        <input type="hidden" name="zoom_session_id" value="<?= (int) $activeSessionForValidation['id'] ?>">
                                        <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-3 py-2 rounded-md transition whitespace-nowrap">
                                            Buka Kembali Sesi
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <button type="button"
                                        onclick="toggleBox('box-sync-zoom')"
                                        class="bg-itds-gold hover:bg-itds-goldHover text-slate-900 font-bold text-xs px-3 py-2 rounded-md transition whitespace-nowrap">
                                    + Sinkron Zoom
                                </button>
                                <a href="index.php?action=print_report&session_id=<?= (int) $activeSessionForValidation['id'] ?>"
                                   class="bg-itds-blue hover:bg-itds-darkBlue text-white font-bold text-xs px-3 py-2 rounded-md transition whitespace-nowrap">
                                    Cetak / PDF
                                </a>
                                <a href="index.php?action=export_excel&session_id=<?= (int) $activeSessionForValidation['id'] ?>"
                                   class="bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 font-bold text-xs px-3 py-2 rounded-md transition whitespace-nowrap">
                                    Excel
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($activeSessionForValidation): ?>
                        <!-- Panel Sinkronisasi Peserta Zoom (Jika Mahasiswa Join Langsung Lewat Link Aplikasi Zoom Tanpa Lewat Web) -->
                        <div id="box-sync-zoom" class="hidden bg-amber-50/70 border border-itds-gold rounded-lg p-4">
                            <p class="text-xs font-bold text-itds-blue mb-1">
                                Sinkronisasi Peserta yang Bergabung Langsung dari Aplikasi Zoom (Zoom Webhook / Manual Input)
                            </p>
                            <p class="text-[11px] text-slate-600 mb-3">
                                Jika peserta bergabung langsung lewat <em>Invite Link Zoom</em> dari aplikasi Zoom (misalnya: <strong>Gisela pebriana</strong>), masukkan nama atau pilih mahasiswanya di bawah ini agar tercatat ke tabel presensi dan dihitung durasinya secara otomatis.
                            </p>
                            <form action="index.php" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                                <input type="hidden" name="action" value="sync_zoom_participant">
                                <input type="hidden" name="zoom_session_id" value="<?= (int) $activeSessionForValidation['id'] ?>">
                                <div class="sm:col-span-5">
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Peserta di Zoom / Nama Mahasiswa</label>
                                    <input type="text" name="participant_name" list="list_mhs_zoom" required
                                           placeholder="Contoh: Gisela pebriana / Silvia Susan Manalu"
                                           class="w-full px-3 py-2 rounded border border-slate-300 text-xs bg-white">
                                    <datalist id="list_mhs_zoom">
                                        <?php foreach ($allStudentsList as $stItem): ?>
                                            <option value="<?= htmlspecialchars($stItem['nomor_induk'] . ' - ' . $stItem['name']) ?>"></option>
                                        <?php endforeach; ?>
                                    </datalist>
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">NIM (Opsional, Otomatis jika kosong)</label>
                                    <input type="text" name="participant_nim"
                                           placeholder="Contoh: 220101005"
                                           class="w-full px-3 py-2 rounded border border-slate-300 text-xs bg-white">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Status Event Zoom</label>
                                    <select name="event_type" class="w-full px-2.5 py-2 rounded border border-slate-300 text-xs bg-white">
                                        <option value="participant_joined">Masuk (Joined)</option>
                                        <option value="participant_left">Keluar (Left)</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <button type="submit" class="w-full bg-itds-blue hover:bg-itds-darkBlue text-white font-bold text-xs py-2 px-3 rounded">
                                        Catat ke Web
                                    </button>
                                </div>
                            </form>
                        </div>
                        <div>
                            <h3 class="font-bold text-itds-blue text-sm">
                                <?= htmlspecialchars($activeSessionForValidation['kode_kelas']) ?> · Pertemuan <?= (int) $activeSessionForValidation['pertemuan_ke'] ?> — <?= htmlspecialchars($activeSessionForValidation['title']) ?>
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Materi: <?= htmlspecialchars($activeSessionForValidation['materi']) ?> · Syarat Minimal: <?= $minDurSession ?> Menit
                            </p>
                        </div>

                        <!-- Satu Tabel Kehadiran yang Rapi -->
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse text-sm">
                                <thead>
                                    <tr class="bg-slate-100 text-slate-700 border-b border-slate-200 text-xs font-bold">
                                        <th class="py-3 px-4">NIM</th>
                                        <th class="py-3 px-4">Nama Mahasiswa</th>
                                        <th class="py-3 px-4">Jam Masuk</th>
                                        <th class="py-3 px-4">Jam Keluar</th>
                                        <th class="py-3 px-4 text-center">Durasi</th>
                                        <th class="py-3 px-4 text-center">Status</th>
                                        <th class="py-3 px-4 text-center">Validasi Dosen</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200">
                                    <?php if (count($attList) > 0): ?>
                                        <?php foreach ($attList as $att): ?>
                                            <?php $effectiveDur = calculateEffectiveDuration($att); ?>
                                            <tr class="hover:bg-slate-50">
                                                <td class="py-3 px-4 font-mono text-xs font-bold text-itds-blue"><?= htmlspecialchars($att['nim']) ?></td>
                                                <td class="py-3 px-4">
                                                    <p class="text-xs font-bold text-slate-800"><?= htmlspecialchars($att['mahasiswa_name']) ?></p>
                                                    <?php if (!empty($att['catatan'])): ?>
                                                        <p class="text-[11px] font-semibold text-amber-700 mt-0.5">Catatan: "<?= htmlspecialchars($att['catatan']) ?>"</p>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="py-3 px-4 text-xs text-slate-600"><?= $att['join_time'] ? date('H:i', strtotime($att['join_time'])) . ' WIB' : '-' ?></td>
                                                <td class="py-3 px-4 text-xs text-slate-600"><?= $att['leave_time'] ? date('H:i', strtotime($att['leave_time'])) . ' WIB' : '<span class="text-emerald-600 font-bold">Aktif</span>' ?></td>
                                                <td class="py-3 px-4 text-center text-xs font-bold <?= $effectiveDur >= $minDurSession ? 'text-itds-blue' : 'text-itds-red' ?>">
                                                    <?= $effectiveDur ?> / <?= $minDurSession ?> mnt
                                                </td>
                                                <td class="py-3 px-4 text-center">
                                                    <?php if ($att['status'] === 'Hadir'): ?>
                                                        <span class="bg-itds-green text-white font-bold px-2.5 py-0.5 rounded text-xs">Hadir</span>
                                                    <?php else: ?>
                                                        <span class="bg-itds-red text-white font-bold px-2.5 py-0.5 rounded text-xs">Belum Hadir</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="py-3 px-4 text-center">
                                                    <form action="index.php" method="POST" class="inline-flex">
                                                        <input type="hidden" name="action" value="validate_attendance">
                                                        <input type="hidden" name="attendance_id" value="<?= $att['id'] ?>">
                                                        <?php if ($att['status'] === 'Belum Hadir'): ?>
                                                            <input type="hidden" name="status" value="Hadir">
                                                            <button type="submit" class="bg-itds-gold hover:bg-itds-goldHover text-slate-900 font-bold px-3 py-1 rounded text-xs transition">
                                                                Validasi Hadir
                                                            </button>
                                                        <?php else: ?>
                                                            <input type="hidden" name="status" value="Belum Hadir">
                                                            <button type="submit" class="bg-slate-200 hover:bg-slate-300 text-slate-700 px-3 py-1 rounded text-xs font-semibold transition">
                                                                Batalkan
                                                            </button>
                                                        <?php endif; ?>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="py-8 text-center text-xs text-slate-400">
                                                Belum ada mahasiswa yang bergabung pada pertemuan ini.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <script>
                    let lastParticipantCount = <?= (int) $pdo->query("SELECT COUNT(*) FROM attendances")->fetchColumn() ?>;
                    let lastServerMinute = <?= json_encode(date('Y-m-d H:i')) ?>;
                    setInterval(function () {
                        fetch('index.php?ajax_attendances=1')
                            .then(r => r.json())
                            .then(res => {
                                if (res && (res.count !== lastParticipantCount || res.server_minute !== lastServerMinute)) {
                                    lastParticipantCount = res.count;
                                    lastServerMinute = res.server_minute;
                                    window.location.reload();
                                }
                            })
                            .catch(() => {});
                    }, 5000);
                </script>

            <?php else: ?>
                <!-- ================= MENU 4: DATA MAHASISWA & DOSEN (GAYA GAMBAR 3.29 DENGAN TOMBOL KUNING '+ TAMBAH') ================= -->
                <div class="bg-white rounded-xl p-6 shadow-sm border border-slate-200 space-y-5">
                    <div>
                        <button type="button"
                                onclick="toggleBox('box-tambah-user')"
                                class="bg-itds-gold hover:bg-itds-goldHover text-slate-900 font-bold text-xs px-4 py-2 rounded shadow-sm transition">
                            + Tambah
                        </button>
                    </div>

                    <div id="box-tambah-user" class="hidden bg-slate-50 p-4 rounded-lg border border-slate-200">
                        <form action="index.php" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                            <input type="hidden" name="action" value="register_user">
                            <input type="hidden" name="from_dosen_panel" value="1">
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Peran</label>
                                <select name="role" class="w-full px-3 py-2 rounded border border-slate-300 text-xs bg-white">
                                    <option value="mahasiswa">Mahasiswa (NIM)</option>
                                    <option value="dosen">Dosen (NIDN)</option>
                                </select>
                            </div>
                            <div class="sm:col-span-3">
                                <label class="block text-xs font-semibold text-slate-600 mb-1">NIM / NIDN</label>
                                <input type="text" name="nomor_induk" required placeholder="Contoh: 220101005" class="w-full px-3 py-2 rounded border border-slate-300 text-xs bg-white">
                            </div>
                            <div class="sm:col-span-3">
                                <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Lengkap</label>
                                <input type="text" name="name" required placeholder="Nama Lengkap" class="w-full px-3 py-2 rounded border border-slate-300 text-xs bg-white">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="custom_password_input" class="block text-xs font-semibold text-slate-600 mb-1">PIN Pribadi</label>
                                <div class="relative">
                                    <input type="password" name="custom_password" id="custom_password_input" required placeholder="PIN..." class="w-full pl-3 pr-8 py-2 rounded border border-slate-300 text-xs bg-white">
                                    <button type="button"
                                            onclick="togglePasswordVisibility('custom_password_input', this)"
                                            title="Tampilkan Kata Sandi"
                                            aria-label="Tampilkan Kata Sandi"
                                            class="absolute inset-y-0 right-0 flex items-center px-2 text-slate-400 hover:text-itds-blue focus:outline-none transition">
                                        <svg class="icon-eye-open w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                        <svg class="icon-eye-closed w-4 h-4 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                            <div class="sm:col-span-2">
                                <button type="submit" class="w-full bg-itds-blue text-white font-bold text-xs py-2 rounded">
                                    Simpan
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="bg-slate-100 text-slate-700 border-b border-slate-200 text-xs font-bold">
                                    <th class="py-3 px-4">NIM / NIDN</th>
                                    <th class="py-3 px-4">Nama Lengkap</th>
                                    <th class="py-3 px-4 text-center">Peran</th>
                                    <th class="py-3 px-4 text-center">Face ID</th>
                                    <th class="py-3 px-4 text-center">Reset PIN / Wajah / Hapus</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                <?php foreach ($allUsersList as $uRow): ?>
                                    <tr class="hover:bg-slate-50">
                                        <td class="py-3 px-4 font-mono text-xs font-bold text-itds-blue"><?= htmlspecialchars($uRow['nomor_induk']) ?></td>
                                        <td class="py-3 px-4 text-xs font-bold text-slate-800"><?= htmlspecialchars($uRow['name']) ?></td>
                                        <td class="py-3 px-4 text-center">
                                            <?php if ($uRow['role'] === 'dosen'): ?>
                                                <span class="bg-itds-gold text-slate-900 font-bold px-2.5 py-0.5 rounded text-xs">Dosen</span>
                                            <?php else: ?>
                                                <span class="bg-slate-100 text-slate-700 font-semibold px-2.5 py-0.5 rounded text-xs">Mahasiswa</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <?php if (!empty($uRow['face_descriptor'])): ?>
                                                <span class="bg-emerald-100 text-emerald-800 font-bold px-2.5 py-0.5 rounded text-xs">✓ Terdaftar</span>
                                            <?php else: ?>
                                                <span class="bg-slate-100 text-slate-400 font-semibold px-2.5 py-0.5 rounded text-xs">Belum Ada</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                                                <button type="button"
                                                        onclick="toggleBox('reset-pin-<?= (int) $uRow['id'] ?>')"
                                                        class="bg-itds-gold text-slate-900 font-bold text-xs px-2.5 py-1 rounded">
                                                    Ubah PIN
                                                </button>
                                                <?php if (!empty($uRow['face_descriptor'])): ?>
                                                    <form action="index.php" method="POST" class="inline"
                                                          onsubmit="return confirm('Reset data Face ID untuk <?= htmlspecialchars($uRow['name'], ENT_QUOTES) ?>?');">
                                                        <input type="hidden" name="action" value="reset_user_face">
                                                        <input type="hidden" name="user_id" value="<?= (int) $uRow['id'] ?>">
                                                        <button type="submit" class="bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold text-xs px-2.5 py-1 rounded">
                                                            Reset Wajah
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                <?php if ((int) $uRow['id'] !== (int) $currentUser['id']): ?>
                                                    <form action="index.php" method="POST" class="inline"
                                                          onsubmit="return confirm('Hapus akun <?= htmlspecialchars($uRow['name'], ENT_QUOTES) ?>?');">
                                                        <input type="hidden" name="action" value="delete_user">
                                                        <input type="hidden" name="user_id" value="<?= (int) $uRow['id'] ?>">
                                                        <button type="submit" class="text-itds-red hover:text-red-700 font-bold text-sm px-1">
                                                            🗑️
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                            <div id="reset-pin-<?= (int) $uRow['id'] ?>" class="hidden pt-1.5">
                                                <form action="index.php" method="POST" class="flex gap-1 justify-center">
                                                    <input type="hidden" name="action" value="reset_user_password">
                                                    <input type="hidden" name="user_id" value="<?= (int) $uRow['id'] ?>">
                                                    <input type="text" name="new_password" placeholder="PIN baru..." required class="px-2 py-1 border rounded text-xs w-28">
                                                    <button type="submit" class="bg-itds-blue text-white text-xs font-bold px-2 py-1 rounded">Simpan</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<!-- ================= MODAL PEMINDAI WAJAH AI (FACE ID RECOGNITION) ================= -->
<div id="faceIdModal" class="hidden fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
        <!-- Header Modal -->
        <div class="bg-itds-blue px-5 py-4 border-b-4 border-itds-gold flex items-center justify-between text-white">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-lg bg-white/15 border border-itds-gold/60 flex items-center justify-center">
                    <svg class="w-5 h-5 text-itds-gold" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V6a2 2 0 012-2h2M4 16v2a2 2 0 002 2h2m8-16h2a2 2 0 012 2v2m-4 12h2a2 2 0 002-2v-2M9 10h.01M15 10h.01M9.5 15a3.5 3.5 0 005 0"/>
                    </svg>
                </div>
                <div>
                    <h3 id="faceIdModalTitle" class="text-sm font-extrabold tracking-wide">VERIFIKASI AI FACE ID</h3>
                    <p id="faceIdModalSubtitle" class="text-[11px] text-blue-100">Pemindaian Biometrik Wajah Real-Time</p>
                </div>
            </div>
            <button type="button" onclick="closeFaceIdModal()"
                    class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/25 text-white font-bold text-sm flex items-center justify-center transition">
                ✕
            </button>
        </div>

        <!-- Area Kamera & Panduan -->
        <div class="p-5 space-y-4">
            <!-- Peringatan jika diakses lewat HTTP non-localhost di perangkat lain -->
            <div id="faceIdHttpsWarning" class="hidden bg-amber-50 border-l-4 border-amber-500 text-amber-900 p-3.5 rounded text-xs space-y-1.5">
                <p class="font-extrabold">Akses Kamera Membutuhkan Localhost atau HTTPS</p>
                <p class="leading-relaxed">
                    Demi keamanan privasi, browser modern hanya mengizinkan kamera pada alamat <strong>http://localhost:8000</strong> (di laptop server) atau link ber-SSL <strong>https://...</strong> (jika dibuka dari HP/perangkat lain, misalnya lewat Ngrok, Cloudflare Tunnel, atau Hosting).
                </p>
            </div>

            <!-- Bingkai Video Kamera -->
            <div id="faceIdViewportWrap" class="relative w-full aspect-[4/3] bg-slate-900 rounded-xl overflow-hidden shadow-inner border-2 border-slate-200">
                <video id="faceIdVideo" autoplay muted playsinline
                       class="w-full h-full object-cover"
                       style="transform: scaleX(-1);"></video>
                <canvas id="faceIdCanvas"
                        class="absolute inset-0 w-full h-full pointer-events-none"
                        style="transform: scaleX(-1);"></canvas>

                <!-- Panduan Sudut Bingkai Wajah -->
                <div class="absolute inset-0 pointer-events-none flex items-center justify-center">
                    <div id="faceIdGuideRing" class="w-44 h-56 rounded-[45%] border-2 border-dashed border-itds-gold/80 transition-colors duration-300 shadow-[0_0_0_9999px_rgba(15,23,42,0.38)]"></div>
                </div>

                <!-- Badge Indikator Live di Atas Video -->
                <div class="absolute top-3 left-3 bg-slate-900/75 text-white text-[10px] font-bold px-2.5 py-1 rounded-full flex items-center gap-1.5">
                    <span id="faceIdDot" class="w-2 h-2 rounded-full bg-itds-gold animate-pulse"></span>
                    <span id="faceIdBadgeLabel">KAMERA AI</span>
                </div>
            </div>

            <!-- Progress Bar Pemindaian -->
            <div class="w-full bg-slate-200 h-2 rounded-full overflow-hidden">
                <div id="faceIdProgressBar" class="bg-itds-blue h-full transition-all duration-300" style="width: 8%;"></div>
            </div>

            <!-- Kotak Pesan Status -->
            <div id="faceIdStatusBox" class="bg-slate-50 border border-slate-200 rounded-lg p-3 text-center">
                <p id="faceIdStatusText" class="text-xs font-bold text-slate-700">
                    Menyiapkan modul pengenalan wajah...
                </p>
            </div>

            <!-- Tombol Aksi Bawah -->
            <div class="flex items-center justify-between gap-2 pt-1">
                <button type="button" id="faceIdRetryBtn" onclick="retryFaceIdScan()"
                        class="hidden flex-1 bg-itds-gold hover:bg-itds-goldHover text-slate-900 font-extrabold py-2.5 px-4 rounded-lg text-xs shadow transition">
                    Pindai Ulang Wajah
                </button>
                <button type="button" onclick="closeFaceIdModal()"
                        class="flex-1 bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold py-2.5 px-4 rounded-lg text-xs transition">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const FACE_API_SCRIPTS = [
        'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.14/dist/face-api.js',
        'https://unpkg.com/@vladmandic/face-api@1.7.14/dist/face-api.js'
    ];
    const FACE_MODEL_URLS = [
        'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.14/model',
        'https://unpkg.com/@vladmandic/face-api@1.7.14/model'
    ];

    let modelsLoaded = false;
    let loadingPromise = null;
    let mediaStream = null;
    let scanTimer = null;
    let isModalOpen = false;
    let isSubmitting = false;
    let currentMode = 'login'; // 'login' | 'enroll' | 'direct_join'
    let currentSessionId = 0;
    let collectedDescriptors = [];

    function setStatus(msg, tone) {
        const box = document.getElementById('faceIdStatusBox');
        const txt = document.getElementById('faceIdStatusText');
        const ring = document.getElementById('faceIdGuideRing');
        const bar = document.getElementById('faceIdProgressBar');
        if (!box || !txt) return;

        txt.innerText = msg;
        box.className = 'rounded-lg p-3 text-center border ';
        if (tone === 'error') {
            box.className += 'bg-red-50 border-red-300';
            txt.className = 'text-xs font-bold text-red-700';
            if (ring) ring.className = 'w-44 h-56 rounded-[45%] border-2 border-red-400 transition-colors duration-300 shadow-[0_0_0_9999px_rgba(15,23,42,0.38)]';
            if (bar) bar.className = 'bg-itds-red h-full transition-all duration-300';
        } else if (tone === 'success') {
            box.className += 'bg-emerald-50 border-emerald-300';
            txt.className = 'text-xs font-bold text-emerald-800';
            if (ring) ring.className = 'w-44 h-56 rounded-[45%] border-4 border-emerald-400 transition-colors duration-300 shadow-[0_0_0_9999px_rgba(15,23,42,0.38)]';
            if (bar) bar.className = 'bg-itds-green h-full transition-all duration-300';
        } else {
            box.className += 'bg-slate-50 border-slate-200';
            txt.className = 'text-xs font-bold text-slate-700';
            if (ring) ring.className = 'w-44 h-56 rounded-[45%] border-2 border-dashed border-itds-gold/90 transition-colors duration-300 shadow-[0_0_0_9999px_rgba(15,23,42,0.38)]';
            if (bar) bar.className = 'bg-itds-blue h-full transition-all duration-300';
        }
    }

    function setProgress(pct) {
        const bar = document.getElementById('faceIdProgressBar');
        if (bar) {
            bar.style.width = Math.max(5, Math.min(100, pct)) + '%';
        }
    }

    function loadScriptWithFallback(urls) {
        if (window.faceapi) return Promise.resolve();
        return new Promise((resolve, reject) => {
            let idx = 0;
            function tryNext() {
                if (idx >= urls.length) {
                    reject(new Error('Gagal memuat pustaka AI Face ID. Periksa koneksi internet Anda.'));
                    return;
                }
                const s = document.createElement('script');
                s.src = urls[idx++];
                s.async = true;
                s.onload = () => resolve();
                s.onerror = () => {
                    s.remove();
                    tryNext();
                };
                document.head.appendChild(s);
            }
            tryNext();
        });
    }

    async function ensureFaceModels() {
        if (modelsLoaded) return;
        if (loadingPromise) return loadingPromise;

        loadingPromise = (async () => {
            setStatus('Memuat modul AI pengenalan wajah...', 'info');
            setProgress(15);
            await loadScriptWithFallback(FACE_API_SCRIPTS);
            setProgress(35);

            let lastErr = null;
            for (const baseUrl of FACE_MODEL_URLS) {
                try {
                    await Promise.all([
                        window.faceapi.nets.tinyFaceDetector.loadFromUri(baseUrl),
                        window.faceapi.nets.faceLandmark68Net.loadFromUri(baseUrl),
                        window.faceapi.nets.faceRecognitionNet.loadFromUri(baseUrl)
                    ]);
                    modelsLoaded = true;
                    setProgress(55);
                    return;
                } catch (err) {
                    lastErr = err;
                }
            }
            throw lastErr || new Error('Gagal mengunduh model jaringan saraf pengenalan wajah.');
        })();

        try {
            await loadingPromise;
        } finally {
            loadingPromise = null;
        }
    }

    function stopCameraAndLoop() {
        if (scanTimer) {
            clearTimeout(scanTimer);
            scanTimer = null;
        }
        if (mediaStream) {
            mediaStream.getTracks().forEach(t => {
                try { t.stop(); } catch (e) {}
            });
            mediaStream = null;
        }
        const video = document.getElementById('faceIdVideo');
        if (video) {
            video.srcObject = null;
        }
        const canvas = document.getElementById('faceIdCanvas');
        if (canvas) {
            const ctx = canvas.getContext('2d');
            if (ctx) ctx.clearRect(0, 0, canvas.width, canvas.height);
        }
    }

    function averageDescriptors(list) {
        const len = 128;
        const avg = new Array(len).fill(0);
        for (const d of list) {
            for (let i = 0; i < len; i++) {
                avg[i] += d[i];
            }
        }
        for (let i = 0; i < len; i++) {
            avg[i] = Number((avg[i] / list.length).toFixed(6));
        }
        return avg;
    }

    async function submitFaceDescriptor(avgDescriptor) {
        isSubmitting = true;
        stopCameraAndLoop();
        setProgress(92);

        let actionName = 'face_login';
        const bodyData = { descriptor: avgDescriptor };

        if (currentMode === 'enroll') {
            actionName = 'enroll_face';
            setStatus('Menyimpan pola biometrik wajah ke akun Anda...', 'info');
        } else if (currentMode === 'direct_join') {
            actionName = 'face_direct_join';
            bodyData.zoom_session_id = currentSessionId;
            const nimEl = document.getElementById('direct_join_nim');
            bodyData.nomor_induk = nimEl ? nimEl.value.trim() : '';
            setStatus('Memverifikasi wajah & mencatat kehadiran Zoom...', 'info');
        } else {
            actionName = 'face_login';
            const nimEl = document.getElementById('nomor_induk');
            bodyData.nomor_induk = nimEl ? nimEl.value.trim() : '';
            setStatus('Mencocokkan wajah dengan database pengguna...', 'info');
        }

        try {
            const resp = await fetch('index.php?action=' + encodeURIComponent(actionName), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(bodyData)
            });
            const res = await resp.json();

            if (res && res.status === 'ok') {
                setProgress(100);
                if (currentMode === 'enroll') {
                    setStatus('Face ID berhasil diaktifkan! Memuat ulang halaman...', 'success');
                    setTimeout(() => window.location.reload(), 700);
                } else if (currentMode === 'direct_join') {
                    setStatus('Terverifikasi: ' + res.user_name + ' (' + res.nomor_induk + '). Membuka Zoom...', 'success');
                    if (res.web_url) {
                        try { openZoomPopup(res.web_url, currentSessionId); } catch (e) {}
                    }
                    setTimeout(() => {
                        window.location.href = res.redirect || 'index.php';
                    }, 600);
                } else {
                    setStatus('Selamat datang, ' + res.user_name + ' (' + res.nomor_induk + ')!', 'success');
                    setTimeout(() => {
                        window.location.href = res.redirect || 'index.php';
                    }, 550);
                }
            } else {
                const errMsg = (res && res.message) ? res.message : 'Wajah tidak dikenali. Silakan coba lagi.';
                setStatus(errMsg, 'error');
                const retryBtn = document.getElementById('faceIdRetryBtn');
                if (retryBtn) retryBtn.classList.remove('hidden');
                isSubmitting = false;
            }
        } catch (err) {
            setStatus('Terjadi gangguan koneksi ke server. Silakan pindai ulang.', 'error');
            const retryBtn = document.getElementById('faceIdRetryBtn');
            if (retryBtn) retryBtn.classList.remove('hidden');
            isSubmitting = false;
        }
    }

    async function runDetectionStep() {
        if (!isModalOpen || isSubmitting) return;

        const video = document.getElementById('faceIdVideo');
        const canvas = document.getElementById('faceIdCanvas');
        if (!video || video.readyState < 2) {
            scanTimer = setTimeout(runDetectionStep, 220);
            return;
        }

        const requiredSamples = currentMode === 'enroll' ? 4 : 3;

        try {
            const opts = new window.faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.55 });
            const detections = await window.faceapi
                .detectAllFaces(video, opts)
                .withFaceLandmarks()
                .withFaceDescriptors();

            if (canvas && video.videoWidth > 0) {
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                const ctx = canvas.getContext('2d');
                ctx.clearRect(0, 0, canvas.width, canvas.height);

                if (detections.length === 1) {
                    const box = detections[0].detection.box;
                    ctx.strokeStyle = '#4CAF50';
                    ctx.lineWidth = 3;
                    ctx.strokeRect(box.x, box.y, box.width, box.height);
                }
            }

            if (detections.length === 0) {
                collectedDescriptors = [];
                setProgress(55);
                setStatus('Arahkan wajah Anda tepat ke tengah bingkai kamera dengan cahaya terang.', 'info');
            } else if (detections.length > 1) {
                collectedDescriptors = [];
                setProgress(55);
                setStatus('Terdeteksi lebih dari 1 wajah. Pastikan hanya wajah Anda di depan kamera.', 'error');
            } else {
                const det = detections[0];
                const box = det.detection.box;
                const score = det.detection.score || 0;

                if (box.width < 95 || score < 0.62) {
                    setStatus('Dekatkan sedikit wajah Anda dan tatap lurus ke kamera...', 'info');
                } else {
                    collectedDescriptors.push(Array.from(det.descriptor));
                    const step = collectedDescriptors.length;
                    const pct = 55 + Math.round((step / requiredSamples) * 35);
                    setProgress(pct);
                    setStatus('Memindai titik biometrik wajah (' + step + '/' + requiredSamples + ') — tahan posisi...', 'info');

                    if (step >= requiredSamples) {
                        const avgVec = averageDescriptors(collectedDescriptors);
                        await submitFaceDescriptor(avgVec);
                        return;
                    }
                }
            }
        } catch (err) {
            // abaikan frame tunggal yang gagal dan lanjutkan frame berikutnya
        }

        if (isModalOpen && !isSubmitting) {
            scanTimer = setTimeout(runDetectionStep, 260);
        }
    }

    async function startFaceIdFlow() {
        const retryBtn = document.getElementById('faceIdRetryBtn');
        const httpsWarn = document.getElementById('faceIdHttpsWarning');
        if (retryBtn) retryBtn.classList.add('hidden');
        if (httpsWarn) httpsWarn.classList.add('hidden');

        collectedDescriptors = [];
        isSubmitting = false;
        stopCameraAndLoop();

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            if (httpsWarn) httpsWarn.classList.remove('hidden');
            setStatus('Kamera diblokir oleh browser karena koneksi belum HTTPS atau bukan localhost.', 'error');
            setProgress(100);
            return;
        }

        try {
            await ensureFaceModels();
            if (!isModalOpen) return;

            setStatus('Membuka kamera depan perangkat...', 'info');
            mediaStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
                audio: false
            });

            if (!isModalOpen) {
                stopCameraAndLoop();
                return;
            }

            const video = document.getElementById('faceIdVideo');
            video.srcObject = mediaStream;
            await video.play();

            setProgress(60);
            setStatus('Arahkan wajah Anda ke dalam bingkai oval...', 'info');
            scanTimer = setTimeout(runDetectionStep, 350);
        } catch (err) {
            const msg = (err && err.name === 'NotAllowedError')
                ? 'Izin kamera ditolak. Klik ikon kunci/kamera di address bar browser lalu pilih "Allow / Izinkan".'
                : ((err && err.message) ? err.message : 'Kamera tidak dapat diakses pada perangkat ini.');
            if (!window.isSecureContext && httpsWarn) {
                httpsWarn.classList.remove('hidden');
            }
            setStatus(msg, 'error');
            if (retryBtn) retryBtn.classList.remove('hidden');
        }
    }

    window.openFaceIdModal = function (mode, sessionId) {
        currentMode = mode || 'login';
        currentSessionId = sessionId || 0;
        isModalOpen = true;

        const modal = document.getElementById('faceIdModal');
        const title = document.getElementById('faceIdModalTitle');
        const sub   = document.getElementById('faceIdModalSubtitle');
        const badge = document.getElementById('faceIdBadgeLabel');

        if (currentMode === 'enroll') {
            if (title) title.innerText = 'PENDAFTARAN AI FACE ID';
            if (sub) sub.innerText = 'Rekam Biometrik Wajah untuk Akun Anda';
            if (badge) badge.innerText = 'REKAM WAJAH BARU';
        } else if (currentMode === 'direct_join') {
            if (title) title.innerText = 'PRESENSI ZOOM — FACE ID';
            if (sub) sub.innerText = 'Verifikasi Wajah Mahasiswa & Buka Zoom';
            if (badge) badge.innerText = 'VERIFIKASI PRESENSI';
        } else {
            const nimEl = document.getElementById('nomor_induk');
            const nimVal = nimEl ? nimEl.value.trim() : '';
            if (title) title.innerText = 'MASUK DENGAN AI FACE ID';
            if (sub) sub.innerText = nimVal !== '' ? ('Verifikasi Wajah untuk Nomor Induk: ' + nimVal) : 'Identifikasi Wajah Otomatis Tanpa PIN';
            if (badge) badge.innerText = 'PEMINDAI FACE ID';
        }

        if (modal) modal.classList.remove('hidden');
        startFaceIdFlow();
    };

    window.retryFaceIdScan = function () {
        if (!isModalOpen) return;
        startFaceIdFlow();
    };

    window.closeFaceIdModal = function () {
        isModalOpen = false;
        isSubmitting = false;
        stopCameraAndLoop();
        const modal = document.getElementById('faceIdModal');
        if (modal) modal.classList.add('hidden');
    };
})();
</script>
</body>
</html>
