<?php
/**
 * Service Telegram Bot API, verifikasi anggota, hak akses role, dan sesi percakapan.
 */

declare(strict_types=1);

require_once __DIR__ . '/env.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/ai_service.php';

function get_telegram_bot_token(): string
{
    load_env_file(__DIR__ . '/../.env');
    $token = getenv('TELEGRAM_BOT_TOKEN');
    if ($token === false || trim($token) === '' || trim($token) === 'isi_token_bot_di_sini') {
        return '';
    }
    return trim($token);
}

function get_telegram_webhook_secret(): string
{
    load_env_file(__DIR__ . '/../.env');
    $secret = getenv('TELEGRAM_WEBHOOK_SECRET');
    if ($secret === false || trim($secret) === '' || trim($secret) === 'isi_secret_webhook_acak_di_sini') {
        return '';
    }
    return trim($secret);
}

/**
 * Verifikasi apakah Telegram User ID terdaftar di tabel users dan berstatus aktif.
 */
function telegram_verify_member(int $telegramUserId): ?array
{
    if ($telegramUserId <= 0) {
        return null;
    }

    try {
        $pdo = db();
        $stmt = $pdo->prepare(
            'SELECT telegram_user_id, display_name, role, is_active
             FROM users
             WHERE telegram_user_id = ? AND is_active = 1
             LIMIT 1'
        );
        $stmt->execute([$telegramUserId]);
        $row = $stmt->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * Memeriksa hak akses fitur berdasarkan role anggota.
 * Crew hanya boleh mengakses Tanya Jawab SOP (F5).
 */
function telegram_can_access_feature(string $role, string $feature): bool
{
    if ($role === 'Crew') {
        return $feature === 'sop';
    }
    return in_array($role, ['Staf PR', 'Manager', 'Admin'], true);
}

/**
 * Memecah pesan panjang agar sesuai batas 4096 karakter Telegram.
 *
 * @return string[]
 */
function telegram_split_message(string $text, int $maxLen = 4000): array
{
    $text = trim($text);
    if ($text === '') {
        return [];
    }
    if (mb_strlen($text) <= $maxLen) {
        return [$text];
    }

    $chunks = [];
    while (mb_strlen($text) > $maxLen) {
        $slice = mb_substr($text, 0, $maxLen);
        $lastNewline = mb_strrpos($slice, "\n");
        if ($lastNewline !== false && $lastNewline > (int)($maxLen * 0.5)) {
            $slice = mb_substr($text, 0, $lastNewline);
        }
        $chunks[] = trim($slice);
        $text = trim(mb_substr($text, mb_strlen($slice)));
    }
    if ($text !== '') {
        $chunks[] = $text;
    }
    return $chunks;
}

/**
 * Mengirim pesan ke Telegram melalui Bot API resmi.
 */
function telegram_send_message(int $chatId, string $text): bool
{
    $token = get_telegram_bot_token();
    if ($token === '' || $chatId === 0) {
        return false;
    }

    $parts = telegram_split_message($text, 4000);
    if (empty($parts)) {
        return false;
    }

    $url = 'https://api.telegram.org/bot' . rawurlencode($token) . '/sendMessage';
    $allOk = true;

    foreach ($parts as $part) {
        $payload = json_encode([
            'chat_id' => $chatId,
            'text' => $part,
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        $resp = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($resp === false || $httpCode < 200 || $httpCode >= 300) {
            $allOk = false;
        }
    }

    return $allOk;
}

/**
 * Mengambil konteks SOP aktif dari database untuk menjawab pertanyaan SOP.
 */
function telegram_get_active_sop_context(): string
{
    try {
        $pdo = db();
        $stmt = $pdo->query(
            'SELECT c.page_no, c.section_title, c.text_content
             FROM sop_chunks c
             INNER JOIN sop_documents d ON d.doc_id = c.doc_id
             WHERE d.is_active = 1
             ORDER BY c.page_no ASC
             LIMIT 20'
        );
        $chunks = $stmt->fetchAll();
        if (empty($chunks)) {
            return '';
        }
        $lines = [];
        foreach ($chunks as $c) {
            $lines[] = sprintf('[%s · Hal. %d] %s', $c['section_title'], (int)$c['page_no'], $c['text_content']);
        }
        return implode("\n", $lines);
    } catch (Throwable $e) {
        return '';
    }
}

/**
 * Mengambil sesi percakapan berdasarkan chat_id & telegram_user_id (terisolasi per user).
 * Sekaligus mengecek duplikat update_id dan anti-spam.
 *
 * @return array{duplicate: bool, rate_limited: bool, history: array}
 */
function telegram_load_session(int $chatId, int $telegramUserId, int $updateId): array
{
    $result = ['duplicate' => false, 'rate_limited' => false, 'history' => []];
    try {
        $pdo = db();
        $stmt = $pdo->prepare(
            'SELECT telegram_user_id, last_update_id, history_json, last_message_at, expires_at
             FROM telegram_sessions
             WHERE chat_id = ?
             LIMIT 1'
        );
        $stmt->execute([$chatId]);
        $row = $stmt->fetch();

        if (!$row) {
            return $result;
        }

        if ((int)$row['telegram_user_id'] !== $telegramUserId) {
            // Isolasi: jika chat_id berpindah user, reset riwayat lama
            return $result;
        }

        if ($updateId > 0 && (int)$row['last_update_id'] >= $updateId) {
            $result['duplicate'] = true;
            return $result;
        }

        $lastMsgTs = strtotime((string)$row['last_message_at']);
        if ($lastMsgTs !== false && (time() - $lastMsgTs) < 1) {
            $result['rate_limited'] = true;
            return $result;
        }

        if (strtotime((string)$row['expires_at']) > time() && !empty($row['history_json'])) {
            $decoded = json_decode((string)$row['history_json'], true);
            if (is_array($decoded)) {
                $result['history'] = $decoded;
            }
        }
    } catch (Throwable $e) {
        // Jika tabel telegram_sessions belum diimport, tetap jalan tanpa riwayat persisten
    }

    return $result;
}

/**
 * Menyimpan riwayat percakapan sementara (maksimal 6 giliran, TTL 60 menit).
 */
function telegram_save_session(int $chatId, int $telegramUserId, int $updateId, array $history): void
{
    $trimmed = array_slice($history, -6);
    $json = json_encode($trimmed, JSON_UNESCAPED_UNICODE);

    try {
        $pdo = db();
        $stmt = $pdo->prepare(
            'INSERT INTO telegram_sessions (chat_id, telegram_user_id, last_update_id, history_json, last_message_at, expires_at)
             VALUES (?, ?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 60 MINUTE))
             ON DUPLICATE KEY UPDATE
               telegram_user_id = VALUES(telegram_user_id),
               last_update_id = VALUES(last_update_id),
               history_json = VALUES(history_json),
               last_message_at = NOW(),
               expires_at = DATE_ADD(NOW(), INTERVAL 60 MINUTE)'
        );
        $stmt->execute([$chatId, $telegramUserId, $updateId, $json]);
    } catch (Throwable $e) {
        // Abaikan jika tabel belum dibuat
    }
}

/**
 * Menghapus konteks percakapan pengguna (/reset).
 */
function telegram_reset_session(int $chatId, int $telegramUserId): void
{
    try {
        $pdo = db();
        $stmt = $pdo->prepare('DELETE FROM telegram_sessions WHERE chat_id = ? AND telegram_user_id = ?');
        $stmt->execute([$chatId, $telegramUserId]);
    } catch (Throwable $e) {
        // Abaikan jika tabel belum dibuat
    }
}
