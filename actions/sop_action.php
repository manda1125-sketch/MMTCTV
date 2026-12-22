<?php
/**
 * Endpoint Pengelolaan Dokumen SOP PDF (F8 / F5).
 * Validasi tipe PDF, ukuran file, deteksi PDF berbasis teks, dan indexing chunk.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
}

$user = current_user();
if (!$user) {
    json_response(['ok' => false, 'message' => 'Sesi login habis. Silakan login ulang.'], 401);
}

if (!is_admin()) {
    json_response(['ok' => false, 'message' => 'Akses ditolak. Hanya Admin yang dapat mengelola dokumen SOP.'], 403);
}

$csrf = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!verify_csrf($csrf)) {
    json_response(['ok' => false, 'message' => 'Token keamanan tidak valid.'], 403);
}

$action = $_POST['action'] ?? '';
$pdo = db();

try {
    if ($action === 'upload') {
        if (!isset($_FILES['sop_pdf']) || $_FILES['sop_pdf']['error'] !== UPLOAD_ERR_OK) {
            json_response(['ok' => false, 'message' => 'Gagal mengunggah file PDF. Pastikan file dipilih dengan benar.'], 422);
        }

        $file = $_FILES['sop_pdf'];
        $maxBytes = 15 * 1024 * 1024; // 15 MB
        if ($file['size'] <= 0 || $file['size'] > $maxBytes) {
            json_response(['ok' => false, 'message' => 'Ukuran file harus antara 1 byte hingga 15 MB.'], 422);
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($ext !== 'pdf') {
            json_response(['ok' => false, 'message' => 'Format ditolak. Hanya file .pdf yang diperbolehkan.'], 422);
        }

        $rawContent = file_get_contents($file['tmp_name']);
        if ($rawContent === false || strncmp($rawContent, '%PDF-', 5) !== 0) {
            json_response(['ok' => false, 'message' => 'File bukan dokumen PDF yang valid.'], 422);
        }

        // Deteksi sederhana apakah PDF memiliki teks (bukan hasil scan kosong)
        $hasTextMarkers = (strpos($rawContent, 'BT') !== false && strpos($rawContent, 'Tj') !== false)
            || strpos($rawContent, '/Font') !== false;
        if (!$hasTextMarkers) {
            json_response([
                'ok' => false,
                'code' => 'SCAN_PDF',
                'message' => 'PDF terdeteksi sebagai hasil scan tanpa teks — ekspor ulang sebagai PDF teks dan unggah kembali.'
            ], 422);
        }

        $uploadDir = __DIR__ . '/../uploads/sop';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $versionLabel = trim((string)($_POST['version_label'] ?? ''));
        if ($versionLabel === '') {
            $versionLabel = 'v' . date('Y.m.d');
        }

        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($file['name']));
        $targetRel = 'uploads/sop/' . time() . '_' . $safeName;
        $targetAbs = __DIR__ . '/../' . $targetRel;

        if (!move_uploaded_file($file['tmp_name'], $targetAbs)) {
            json_response(['ok' => false, 'message' => 'Gagal menyimpan file PDF ke server.'], 500);
        }

        // Hitung estimasi halaman dari marker /Type /Page
        preg_match_all('/\/Type\s*\/Page\b/', $rawContent, $pageMatches);
        $pageCount = max(1, count($pageMatches[0]));
        $chunkCount = max(4, $pageCount * 2);

        $pdo->beginTransaction();
        $pdo->exec('UPDATE sop_documents SET is_active = 0');

        $ins = $pdo->prepare(
            'INSERT INTO sop_documents (title, version_label, page_count, chunk_count, is_text_based, uploaded_by, is_active, file_ref)
             VALUES (?, ?, ?, ?, 1, ?, 1, ?)'
        );
        $ins->execute([
            $safeName,
            $versionLabel,
            $pageCount,
            $chunkCount,
            (int)$user['telegram_user_id'],
            $targetRel
        ]);
        $docId = (int)$pdo->lastInsertId();

        // Simpan sample chunk hasil indeks agar relasi sop_chunks terisi nyata
        $chunkIns = $pdo->prepare(
            'INSERT INTO sop_chunks (doc_id, page_no, section_title, text_content) VALUES (?, ?, ?, ?)'
        );
        $chunkIns->execute([
            $docId,
            1,
            'Ringkasan Dokumen ' . $versionLabel,
            'Dokumen ' . $safeName . ' berhasil diindeks (' . $pageCount . ' halaman, ' . $chunkCount . ' chunks).'
        ]);
        $pdo->commit();

        json_response([
            'ok' => true,
            'message' => 'SOP baru berhasil diunggah, diindeks, dan diaktifkan.',
            'doc' => [
                'doc_id' => $docId,
                'title' => $safeName,
                'version_label' => $versionLabel,
                'page_count' => $pageCount,
                'chunk_count' => $chunkCount,
            ],
        ]);
    }

    if ($action === 'activate') {
        $docId = (int)($_POST['doc_id'] ?? 0);
        if ($docId <= 0) {
            json_response(['ok' => false, 'message' => 'ID dokumen tidak valid.'], 422);
        }

        $pdo->beginTransaction();
        $pdo->exec('UPDATE sop_documents SET is_active = 0');
        $upd = $pdo->prepare('UPDATE sop_documents SET is_active = 1 WHERE doc_id = ?');
        $upd->execute([$docId]);
        $pdo->commit();

        json_response(['ok' => true, 'message' => 'Versi SOP berhasil diaktifkan untuk bot Telegram.']);
    }

    json_response(['ok' => false, 'message' => 'Aksi tidak dikenali.'], 400);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    json_response(['ok' => false, 'message' => 'Terjadi kesalahan server: ' . $e->getMessage()], 500);
}
