<?php
/**
 * Helper keamanan, autentikasi, CSRF, dan utilitas umum CoPlan MMTCTV.
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Escaping output untuk mencegah XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/**
 * Menghasilkan atau mengambil CSRF token sesi saat ini.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Memverifikasi CSRF token dari request POST / header.
 */
function verify_csrf(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Mengambil data user yang sedang login dari session.
 */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/**
 * Memastikan user sudah login dan memiliki role yang diizinkan (Admin / Manager).
 */
function require_auth(): array
{
    $user = current_user();
    if (!$user) {
        header('Location: login.php');
        exit;
    }
    return $user;
}

/**
 * Memastikan user adalah Admin untuk aksi modifikasi.
 */
function is_admin(): bool
{
    $user = current_user();
    return $user !== null && ($user['role'] ?? '') === 'Admin';
}

/**
 * Mengirim respons JSON terstruktur untuk endpoint AJAX.
 */
function json_response(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
