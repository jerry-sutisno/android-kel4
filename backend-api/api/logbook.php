<?php
require_once '../config/database.php';

$user = getAuthenticatedUser($pdo);
$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

// 1. READ LIST & SEARCH/FILTER (GET /api/logbook.php?q=...&status=...)
if ($method === 'GET' && !$id) {
    $q = trim($_GET['q'] ?? '');
    $status = trim($_GET['status'] ?? '');
    $sort = ($_GET['sort'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';

    $sql = "SELECT l.*, m.nama AS nama_mahasiswa, m.nim_nip, mt.nama AS nama_mentor
            FROM logbook_kegiatan l
            JOIN users m ON l.mahasiswa_id = m.id
            LEFT JOIN users mt ON l.mentor_id = mt.id
            WHERE 1=1";
    $params = [];

    // Jika mahasiswa, tampilkan logbook miliknya saja
    if ($user['role'] === 'mahasiswa') {
        $sql .= " AND l.mahasiswa_id = ?";
        $params[] = $user['id'];
    }
    if (!empty($q)) {
        $sql .= " AND (l.judul_aktivitas LIKE ? OR l.deskripsi_pekerjaan LIKE ? OR m.nama LIKE ?)";
        $params[] = "%$q%";
        $params[] = "%$q%";
        $params[] = "%$q%";
    }
    if (!empty($status) && $status !== 'semua') {
        $sql .= " AND l.status_validasi = ?";
        $params[] = $status;
    }

    $sql .= " ORDER BY l.tanggal_kegiatan $sort, l.id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    // Hitung total jam magang sebagai meta analitik
    $totalJam = array_sum(array_column($rows, 'durasi_jam'));
    sendResponse(200, true, "Data logbook berhasil diambil", $rows, null, [
        "total_records" => count($rows),
        "total_jam_magang" => $totalJam
    ]);
}

// 2. READ DETAIL (GET /api/logbook.php?id=1)
if ($method === 'GET' && $id) {
    $stmt = $pdo->prepare("SELECT l.*, m.nama AS nama_mahasiswa FROM logbook_kegiatan l JOIN users m ON l.mahasiswa_id = m.id WHERE l.id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) sendResponse(404, false, "Data logbook tidak ditemukan");
    sendResponse(200, true, "Detail logbook ditemukan", $row);
}

// 3. CREATE LOGBOOK (POST /api/logbook.php)
if ($method === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);
    $tanggal = trim($input['tanggal_kegiatan'] ?? '');
    $judul = trim($input['judul_aktivitas'] ?? '');
    $deskripsi = trim($input['deskripsi_pekerjaan'] ?? '');
    $kategori = trim($input['kategori_kompetensi'] ?? '');
    $durasi = (int)($input['durasi_jam'] ?? 0);

    // Validasi Server-Side Ketat (Anti-Manipulasi)
    $errors = [];
    if (empty($tanggal)) {
        $errors['tanggal_kegiatan'] = "Tanggal kegiatan wajib diisi";
    } elseif ($tanggal > date('Y-m-d')) {
        $errors['tanggal_kegiatan'] = "Tanggal logbook tidak boleh melebihi hari ini (future date ditolak)";
    }
    if (strlen($judul) < 5) $errors['judul_aktivitas'] = "Judul aktivitas minimal 5 karakter";
    if (empty($deskripsi)) $errors['deskripsi_pekerjaan'] = "Deskripsi pekerjaan wajib diisi";
    if (empty($kategori)) $errors['kategori_kompetensi'] = "Kategori kompetensi wajib dipilih";
    if ($durasi < 1 || $durasi > 12) $errors['durasi_jam'] = "Durasi jam magang harus antara 1 sampai 12 jam";

    if (!empty($errors)) sendResponse(422, false, "Validasi data gagal", null, $errors);

    $stmt = $pdo->prepare("INSERT INTO logbook_kegiatan (mahasiswa_id, mentor_id, tanggal_kegiatan, judul_aktivitas, deskripsi_pekerjaan, kategori_kompetensi, durasi_jam) VALUES (?, 2, ?, ?, ?, ?, ?)");
    $stmt->execute([$user['id'], $tanggal, $judul, $deskripsi, $kategori, $durasi]);

    sendResponse(201, true, "Logbook berhasil ditambahkan", ["id" => $pdo->lastInsertId()]);
}

// 4. UPDATE / VERIFIKASI BERJENJANG (PUT /api/logbook.php?id=1)
if ($method === 'PUT' && $id) {
    $stmtCheck = $pdo->prepare("SELECT * FROM logbook_kegiatan WHERE id = ?");
    $stmtCheck->execute([$id]);
    $existing = $stmtCheck->fetch();
    if (!$existing) sendResponse(404, false, "Logbook tidak ditemukan");

    $input = json_decode(file_get_contents("php://input"), true);

    // Jika Mahasiswa mengedit logbook miliknya
    if ($user['role'] === 'mahasiswa') {
        if ($existing['status_validasi'] === 'terverifikasi_dosen') {
            sendResponse(403, false, "Logbook yang sudah terverifikasi dosen terkunci dan tidak dapat diubah");
        }
        $judul = trim($input['judul_aktivitas'] ?? $existing['judul_aktivitas']);
        $deskripsi = trim($input['deskripsi_pekerjaan'] ?? $existing['deskripsi_pekerjaan']);
        $durasi = (int)($input['durasi_jam'] ?? $existing['durasi_jam']);

        if ($durasi < 1 || $durasi > 12) {
            sendResponse(422, false, "Validasi gagal", null, ["durasi_jam" => "Durasi harus 1-12 jam"]);
        }

        $upd = $pdo->prepare("UPDATE logbook_kegiatan SET judul_aktivitas = ?, deskripsi_pekerjaan = ?, durasi_jam = ?, status_validasi = 'pending' WHERE id = ?");
        $upd->execute([$judul, $deskripsi, $durasi, $id]);
        sendResponse(200, true, "Logbook berhasil diperbarui");
    }

    // Jika Mentor atau Dosen melakukan Verifikasi Berjenjang
    if (in_array($user['role'], ['mentor', 'dosen'])) {
        $statusBaru = $input['status_validasi'] ?? '';
        $catatan = trim($input['catatan_reviewer'] ?? '');
        $allowed = ['disetujui_mentor', 'revisi', 'terverifikasi_dosen'];

        if (!in_array($statusBaru, $allowed)) {
            sendResponse(422, false, "Status verifikasi tidak valid", null, ["status_validasi" => "Pilih disetujui_mentor, revisi, atau terverifikasi_dosen"]);
        }

        $upd = $pdo->prepare("UPDATE logbook_kegiatan SET status_validasi = ?, catatan_reviewer = ? WHERE id = ?");
        $upd->execute([$statusBaru, $catatan, $id]);
        sendResponse(200, true, "Status verifikasi logbook berhasil diperbarui menjadi $statusBaru");
    }
}

// 5. DELETE LOGBOOK (DELETE /api/logbook.php?id=1)
if ($method === 'DELETE' && $id) {
    $stmtCheck = $pdo->prepare("SELECT * FROM logbook_kegiatan WHERE id = ?");
    $stmtCheck->execute([$id]);
    $existing = $stmtCheck->fetch();
    if (!$existing) sendResponse(404, false, "Logbook tidak ditemukan");

    if ($existing['status_validasi'] === 'terverifikasi_dosen') {
        sendResponse(403, false, "Logbook terverifikasi dosen tidak dapat dihapus");
    }

    $del = $pdo->prepare("DELETE FROM logbook_kegiatan WHERE id = ?");
    $del->execute([$id]);
    sendResponse(200, true, "Logbook berhasil dihapus");
}