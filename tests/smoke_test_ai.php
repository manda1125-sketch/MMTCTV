<?php
/**
 * Smoke test untuk modul AI Gemini dan endpoint fitur F2-F5.
 * Jalankan via CLI: D:\xampp\php\php.exe tests\smoke_test_ai.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/ai_service.php';

echo "=== Smoke Test Integrasi Gemini AI (CoPlan MMTCTV) ===\n";

$config = require __DIR__ . '/../config/ai.php';
echo "[1] Model dikonfigurasi: " . $config['model'] . "\n";

$hasKey = get_gemini_api_key() !== '';
echo "[2] Status GEMINI_API_KEY di .env: " . ($hasKey ? "TERDETEKSI (disembunyikan)" : "BELUM DIISI") . "\n";

$tests = [
    'idea' => [
        'prompt' => 'Buat ide konten Reels pengenalan divisi produksi MMTC TV untuk mahasiswa baru.',
        'context' => '',
    ],
    'script' => [
        'prompt' => 'Ide: Sehari menjadi switcher siaran langsung di studio MMTC TV.',
        'context' => '',
    ],
    'modify' => [
        'prompt' => 'Referensi video viral: transisi cepat 3 detik dengan teks besar di tengah layar.',
        'context' => '',
    ],
    'sop' => [
        'prompt' => 'Bagaimana format penamaan file video final?',
        'context' => '[Bab 1 · Standar Penamaan File Produksi · Hal. 3] Format penamaan file video final wajib menggunakan pola YYYYMMDD_DIVISI_JUDUL_V1.mp4.',
    ],
];

foreach ($tests as $feature => $data) {
    echo "\n[Test Fitur: $feature]\n";
    $res = ai_generate($feature, $data['prompt'], $data['context']);
    if ($res['ok']) {
        $preview = mb_substr(str_replace(["\r", "\n"], ' ', $res['text']), 0, 120);
        echo "  STATUS : OK ({$res['latency_ms']} ms)\n";
        echo "  PREVIEW: {$preview}...\n";
    } else {
        echo "  STATUS : GAGAL (HTTP {$res['http_code']}, {$res['latency_ms']} ms)\n";
        echo "  PESAN  : {$res['message']}\n";
    }
}

echo "\n=== Selesai ===\n";
