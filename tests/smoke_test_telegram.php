<?php
/**
 * Smoke test lokal untuk integrasi Telegram Bot + Gemini AI (CoPlan MMTCTV).
 * Jalankan: D:\xampp\php\php.exe tests\smoke_test_telegram.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/telegram_service.php';

echo "=== Smoke Test Telegram Bot (CoPlan MMTCTV) ===\n";

$hasBotToken = get_telegram_bot_token() !== '';
$hasSecret = get_telegram_webhook_secret() !== '';
$hasGemini = get_gemini_api_key() !== '';

echo "[1] TELEGRAM_BOT_TOKEN   : " . ($hasBotToken ? "TERDETEKSI (disembunyikan)" : "BELUM DIISI") . "\n";
echo "[2] TELEGRAM_WEBHOOK_SEC : " . ($hasSecret ? "TERDETEKSI (disembunyikan)" : "BELUM DIISI") . "\n";
echo "[3] GEMINI_API_KEY       : " . ($hasGemini ? "TERDETEKSI (disembunyikan)" : "BELUM DIISI") . "\n";

// Test hak akses role
$crewSop = telegram_can_access_feature('Crew', 'sop');
$crewIdea = telegram_can_access_feature('Crew', 'idea');
$prIdea = telegram_can_access_feature('Staf PR', 'idea');
echo "[4] Hak Akses Role       : Crew->sop=" . ($crewSop ? 'OK' : 'FAIL')
    . ", Crew->idea=" . (!$crewIdea ? 'DITOLAK(OK)' : 'FAIL')
    . ", StafPR->idea=" . ($prIdea ? 'OK' : 'FAIL') . "\n";

// Test pemecahan pesan > 4096 karakter
$longText = str_repeat("Ini adalah baris pengujian untuk pemecahan pesan Telegram.\n", 100);
$parts = telegram_split_message($longText, 4000);
echo "[5] Split Pesan Panjang  : " . count($parts) . " bagian (maks " . max(array_map('mb_strlen', $parts)) . " karakter)\n";

// Test panggilan Gemini untuk telegram_chat
$aiRes = ai_generate('telegram_chat', 'Halo, jelaskan singkat tugas CoPlan MMTCTV.');
if ($aiRes['ok']) {
    echo "[6] Gemini telegram_chat : OK ({$aiRes['latency_ms']} ms)\n";
} else {
    echo "[6] Gemini telegram_chat : GAGAL (HTTP {$aiRes['http_code']}) - {$aiRes['message']}\n";
}

echo "\nCatatan: Pengujian webhook HTTPS publik memerlukan URL HTTPS aktif (mis. ngrok) dan token BotFather.\n";
echo "=== Selesai ===\n";
