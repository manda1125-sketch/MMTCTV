<?php
/**
 * Webhook Endpoint Telegram Bot untuk CoPlan MMTCTV.
 * Menerima update HTTPS dari Telegram Bot API, memvalidasi secret token,
 * memverifikasi anggota di database, dan memproses perintah / chat via Gemini AI.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/telegram_service.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Metode tidak diizinkan.'], 405);
}

$expectedSecret = get_telegram_webhook_secret();
$providedSecret = $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '';
if ($expectedSecret !== '' && !hash_equals($expectedSecret, $providedSecret)) {
    json_response(['ok' => false, 'message' => 'Secret token webhook tidak valid.'], 403);
}

$rawBody = file_get_contents('php://input');
$update = is_string($rawBody) ? json_decode($rawBody, true) : null;
if (!is_array($update)) {
    json_response(['ok' => false, 'message' => 'Payload JSON tidak valid.'], 400);
}

$updateId = (int)($update['update_id'] ?? 0);
$message = $update['message'] ?? null;

if (!is_array($message)) {
    json_response(['ok' => true, 'ignored' => true]);
}

$chatId = (int)($message['chat']['id'] ?? 0);
$telegramUserId = (int)($message['from']['id'] ?? 0);

if ($chatId === 0 || $telegramUserId === 0) {
    json_response(['ok' => true, 'ignored' => true]);
}

// 1. Verifikasi anggota terdaftar & aktif di tabel users
$member = telegram_verify_member($telegramUserId);
if (!$member) {
    telegram_send_message(
        $chatId,
        "Akses ditolak.\nTelegram User ID Anda ({$telegramUserId}) belum terdaftar atau sedang dinonaktifkan di whitelist UKM MMTC TV. Hubungi Kepala Divisi PR untuk aktivasi."
    );
    json_response(['ok' => true, 'verified' => false]);
}

// 2. Cek duplikat update_id, anti-spam, dan muat riwayat sesi terisolasi
$session = telegram_load_session($chatId, $telegramUserId, $updateId);
if ($session['duplicate']) {
    json_response(['ok' => true, 'duplicate' => true]);
}
if ($session['rate_limited']) {
    telegram_send_message($chatId, 'Mohon tunggu sebentar sebelum mengirim pesan berikutnya.');
    json_response(['ok' => true, 'rate_limited' => true]);
}

// 3. Validasi tipe pesan (hanya teks yang didukung)
if (!isset($message['text'])) {
    telegram_send_message(
        $chatId,
        'Maaf, bot saat ini hanya mendukung pesan teks. Silakan kirim pertanyaan atau perintah dalam bentuk teks.'
    );
    json_response(['ok' => true, 'unsupported' => true]);
}

$text = trim((string)$message['text']);
if ($text === '') {
    telegram_send_message($chatId, 'Pesan kosong tidak dapat diproses. Ketik /help untuk panduan.');
    json_response(['ok' => true, 'empty' => true]);
}

$role = (string)$member['role'];
$name = (string)$member['display_name'];
$lowerText = mb_strtolower($text);

// 4. Tangani perintah bot
if (str_starts_with($lowerText, '/start')) {
    $reply = "Halo {$name} ({$role})!\n"
        . "Selamat datang di CoPlan MMTCTV Bot.\n\n"
        . "Saya membantu anggota UKM MMTC TV untuk:\n"
        . "• Tanya jawab SOP resmi PR & Editing\n"
        . "• Generator ide konten, kerangka script, dan saran modifikasi (khusus Staf PR, Manager, Admin)\n\n"
        . "Ketik /menu untuk melihat daftar fitur atau langsung kirim pertanyaan Anda.";
    telegram_send_message($chatId, $reply);
    json_response(['ok' => true, 'command' => 'start']);
}

if (str_starts_with($lowerText, '/help')) {
    $reply = "Panduan Penggunaan CoPlan MMTCTV Bot:\n"
        . "1. Kirim pertanyaan SOP atau ide konten langsung sebagai pesan teks.\n"
        . "2. Konteks percakapan disimpan sementara selama 60 menit.\n"
        . "3. Gunakan /reset untuk menghapus konteks percakapan Anda.\n"
        . "4. Gunakan /menu untuk melihat fitur yang tersedia sesuai role Anda ({$role}).";
    telegram_send_message($chatId, $reply);
    json_response(['ok' => true, 'command' => 'help']);
}

if (str_starts_with($lowerText, '/menu')) {
    $reply = "Menu Fitur CoPlan MMTCTV ({$role}):\n"
        . "• Tanya Jawab SOP (F5) — Tersedia\n";
    if (telegram_can_access_feature($role, 'idea')) {
        $reply .= "• Generator Ide Konten (F2) — Tersedia\n"
            . "• Kerangka Script (F3) — Tersedia\n"
            . "• Saran Modifikasi (F4) — Tersedia\n";
    } else {
        $reply .= "• Fitur Ide & Script PR — Khusus Staf PR / Manager / Admin\n";
    }
    $reply .= "\nPerintah cepat: /start, /help, /menu, /reset";
    telegram_send_message($chatId, $reply);
    json_response(['ok' => true, 'command' => 'menu']);
}

if (str_starts_with($lowerText, '/reset')) {
    telegram_reset_session($chatId, $telegramUserId);
    telegram_send_message($chatId, 'Konteks percakapan Anda telah dihapus. Silakan mulai topik baru.');
    json_response(['ok' => true, 'command' => 'reset']);
}

// 5. Batasi panjang input
$aiConfig = require __DIR__ . '/../config/ai.php';
$maxChars = (int)$aiConfig['max_input_chars'];
if (mb_strlen($text) > $maxChars) {
    telegram_send_message(
        $chatId,
        "Pesan terlalu panjang (maksimal {$maxChars} karakter). Mohon ringkas pertanyaan Anda."
    );
    json_response(['ok' => true, 'too_long' => true]);
}

// 6. Tentukan fitur otomatis berdasarkan isi pesan & cek hak akses role
$isCreativeRequest = (bool)preg_match('/\b(ide|konten|script|skrip|konsep|modifikasi|caption|hook)\b/i', $lowerText);

if ($isCreativeRequest && telegram_can_access_feature($role, 'idea')) {
    $feature = 'idea';
} elseif ($role === 'Crew') {
    $feature = 'sop';
} else {
    $feature = 'telegram_chat';
}

if (!telegram_can_access_feature($role, $feature)) {
    telegram_send_message($chatId, 'Maaf, role Anda tidak memiliki akses ke fitur ini.');
    json_response(['ok' => true, 'forbidden' => true]);
}

// Ambil konteks SOP hanya jika bukan permintaan ide kreatif
$sopContext = ($feature === 'idea') ? '' : telegram_get_active_sop_context();

// Tambahkan instruksi agar pertanyaan SOP umum langsung dirangkum
$instruction = ($feature === 'idea')
    ? "Instruksi: Berikan ide konten kreatif, relevan, dan siap pakai untuk UKM MMTC TV. Jangan menolak dengan alasan tidak ada di SOP."
    : "Instruksi: Jika pengguna menanyakan SOP secara umum (misalnya 'SOP UKM MMTC TV'), langsung berikan ringkasan singkat isi dari setiap bab yang tersedia di Dokumen SOP Aktif.";

$extraContext = $instruction;
$history = $session['history'];
if (!empty($history)) {
    $histLines = [];
    foreach ($history as $h) {
        $histLines[] = ($h['role'] === 'user' ? 'User: ' : 'Bot: ') . $h['text'];
    }
    $extraContext .= "\n\nRiwayat Percakapan Sebelumnya:\n" . implode("\n", $histLines);
}
if ($sopContext !== '') {
    $extraContext .= "\n\nDokumen SOP Aktif:\n" . $sopContext;
}

// 7. Panggil service Gemini AI terpusat
$aiResult = ai_generate($feature, $text, $extraContext);
if (!$aiResult['ok']) {
    telegram_send_message(
        $chatId,
        $aiResult['message'] ?? 'Maaf, layanan AI sedang tidak tersedia. Silakan coba beberapa saat lagi.'
    );
    json_response(['ok' => false, 'message' => $aiResult['message'] ?? 'AI error'], 200);
}

$replyText = (string)$aiResult['text'];
$history[] = ['role' => 'user', 'text' => $text];
$history[] = ['role' => 'bot', 'text' => $replyText];
telegram_save_session($chatId, $telegramUserId, $updateId, $history);

telegram_send_message($chatId, $replyText);
json_response(['ok' => true, 'feature' => $feature, 'latency_ms' => $aiResult['latency_ms']]);
