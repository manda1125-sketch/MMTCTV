<?php
/**
 * Endpoint CRUD Whitelist Anggota (F8 / F10).
 * Hanya Admin yang dapat menambah, mengubah status, mengubah role, atau menghapus anggota.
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
    json_response(['ok' => false, 'message' => 'Akses ditolak. Hanya Admin yang dapat mengubah whitelist.'], 403);
}

$csrf = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!verify_csrf($csrf)) {
    json_response(['ok' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman.'], 403);
}

$action = $_POST['action'] ?? '';
$pdo = db();

try {
    if ($action === 'add') {
        $tgIdRaw = trim((string)($_POST['telegram_user_id'] ?? ''));
        $displayName = trim((string)($_POST['display_name'] ?? ''));
        $role = trim((string)($_POST['role'] ?? 'Crew'));

        if (!preg_match('/^\d{5,15}$/', $tgIdRaw)) {
            json_response(['ok' => false, 'message' => 'Telegram User ID harus berupa 5–15 digit angka.'], 422);
        }
        if ($displayName === '' || mb_strlen($displayName) > 120) {
            json_response(['ok' => false, 'message' => 'Nama anggota wajib diisi (maksimal 120 karakter).'], 422);
        }
        $allowedRoles = ['Admin', 'Manager', 'Staf PR', 'Crew'];
        if (!in_array($role, $allowedRoles, true)) {
            json_response(['ok' => false, 'message' => 'Role tidak valid.'], 422);
        }

        $tgId = (int)$tgIdRaw;
        $check = $pdo->prepare('SELECT telegram_user_id FROM users WHERE telegram_user_id = ?');
        $check->execute([$tgId]);
        if ($check->fetch()) {
            json_response(['ok' => false, 'message' => 'Telegram User ID sudah terdaftar di whitelist.'], 409);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO users (telegram_user_id, display_name, role, is_active) VALUES (?, ?, ?, 1)'
        );
        $stmt->execute([$tgId, $displayName, $role]);

        json_response([
            'ok' => true,
            'message' => 'Anggota berhasil ditambahkan ke whitelist.',
            'user' => [
                'telegram_user_id' => $tgId,
                'display_name' => $displayName,
                'role' => $role,
                'is_active' => 1,
            ],
        ]);
    }

    if ($action === 'toggle_status') {
        $tgId = (int)($_POST['telegram_user_id'] ?? 0);
        if ($tgId <= 0) {
            json_response(['ok' => false, 'message' => 'ID anggota tidak valid.'], 422);
        }
        if ($tgId === (int)$user['telegram_user_id']) {
            json_response(['ok' => false, 'message' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.'], 422);
        }

        $stmt = $pdo->prepare('SELECT is_active FROM users WHERE telegram_user_id = ?');
        $stmt->execute([$tgId]);
        $target = $stmt->fetch();
        if (!$target) {
            json_response(['ok' => false, 'message' => 'Anggota tidak ditemukan.'], 404);
        }

        $newStatus = $target['is_active'] ? 0 : 1;
        $upd = $pdo->prepare(
            'UPDATE users SET is_active = ?, deactivated_at = ? WHERE telegram_user_id = ?'
        );
        $upd->execute([$newStatus, $newStatus ? null : date('Y-m-d H:i:s'), $tgId]);

        json_response([
            'ok' => true,
            'is_active' => $newStatus,
            'message' => $newStatus ? 'Akses bot anggota diaktifkan.' : 'Akses bot anggota dinonaktifkan segera.',
        ]);
    }

    if ($action === 'update_role') {
        $tgId = (int)($_POST['telegram_user_id'] ?? 0);
        $role = trim((string)($_POST['role'] ?? ''));
        $allowedRoles = ['Admin', 'Manager', 'Staf PR', 'Crew'];

        if ($tgId <= 0 || !in_array($role, $allowedRoles, true)) {
            json_response(['ok' => false, 'message' => 'Data role atau ID tidak valid.'], 422);
        }
        if ($tgId === (int)$user['telegram_user_id'] && $role !== 'Admin') {
            json_response(['ok' => false, 'message' => 'Tidak dapat menurunkan role akun Admin yang sedang aktif.'], 422);
        }

        $upd = $pdo->prepare('UPDATE users SET role = ? WHERE telegram_user_id = ?');
        $upd->execute([$role, $tgId]);

        json_response(['ok' => true, 'role' => $role, 'message' => 'Role anggota diperbarui.']);
    }

    if ($action === 'delete') {
        $tgId = (int)($_POST['telegram_user_id'] ?? 0);
        if ($tgId <= 0) {
            json_response(['ok' => false, 'message' => 'ID anggota tidak valid.'], 422);
        }
        if ($tgId === (int)$user['telegram_user_id']) {
            json_response(['ok' => false, 'message' => 'Tidak dapat menghapus akun yang sedang login.'], 422);
        }

        $del = $pdo->prepare('DELETE FROM users WHERE telegram_user_id = ?');
        $del->execute([$tgId]);

        json_response(['ok' => true, 'message' => 'Anggota dihapus dari whitelist.']);
    }

    json_response(['ok' => false, 'message' => 'Aksi tidak dikenali.'], 400);
} catch (Throwable $e) {
    json_response(['ok' => false, 'message' => 'Terjadi kesalahan server: ' . $e->getMessage()], 500);
}
