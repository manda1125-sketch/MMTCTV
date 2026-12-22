<?php
/**
 * Service AI terpusat untuk Google Gemini API (server-side only).
 */

declare(strict_types=1);

/**
 * Memuat variabel dari file .env di root proyek tanpa menimpa env yang sudah ada.
 */
function load_env_file(string $envPath): void
{
    if (!is_file($envPath) || !is_readable($envPath)) {
        return;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $pos = strpos($trimmed, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $pos));
        $val = trim(substr($trimmed, $pos + 1));
        $val = trim($val, "\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv("$key=$val");
            $_ENV[$key] = $val;
        }
    }
}

/**
 * Mengambil GEMINI_API_KEY hanya dari environment / .env.
 */
function get_gemini_api_key(): string
{
    load_env_file(__DIR__ . '/../.env');
    $key = getenv('GEMINI_API_KEY');
    if ($key === false || trim($key) === '' || trim($key) === 'isi_key_di_sini') {
        return '';
    }
    return trim($key);
}

/**
 * Memanggil Google Gemini API secara terpusat dengan timeout, retry backoff, dan error handling ramah pengguna.
 *
 * @return array{ok: bool, text?: string, latency_ms: int, message?: string, http_code?: int}
 */
function ai_generate(string $feature, string $userPrompt, string $extraContext = ''): array
{
    $config = require __DIR__ . '/../config/ai.php';
    $start = microtime(true);

    $apiKey = get_gemini_api_key();
    if ($apiKey === '') {
        return [
            'ok' => false,
            'latency_ms' => 0,
            'http_code' => 500,
            'message' => 'Konfigurasi AI belum siap: GEMINI_API_KEY belum diisi di file .env.',
        ];
    }

    $systemPrompt = $config['system_prompts'][$feature] ?? '';
    if ($systemPrompt === '') {
        return [
            'ok' => false,
            'latency_ms' => 0,
            'http_code' => 400,
            'message' => 'Fitur AI tidak dikenali.',
        ];
    }

    $fullPrompt = $extraContext !== ''
        ? "Konteks:\n" . $extraContext . "\n\nPermintaan Pengguna:\n" . $userPrompt
        : $userPrompt;

    $url = sprintf(
        '%s/%s:generateContent?key=%s',
        rtrim($config['api_base'], '/'),
        rawurlencode($config['model']),
        rawurlencode($apiKey)
    );

    $payload = json_encode([
        'system_instruction' => [
            'parts' => [['text' => $systemPrompt]],
        ],
        'contents' => [
            [
                'role' => 'user',
                'parts' => [['text' => $fullPrompt]],
            ],
        ],
        'generationConfig' => $config['generation_config'],
    ], JSON_UNESCAPED_UNICODE);

    $maxRetries = (int)$config['max_retries'];
    $backoffMs = (int)$config['retry_backoff_ms'];
    $timeoutSec = (int)$config['timeout_seconds'];

    $lastError = 'Terjadi kesalahan saat menghubungi layanan AI.';
    $lastHttpCode = 502;

    for ($attempt = 0; $attempt <= $maxRetries; $attempt++) {
        if ($attempt > 0) {
            usleep($backoffMs * (2 ** ($attempt - 1)) * 1000);
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeoutSec,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);

        $rawResponse = curl_exec($ch);
        $curlErrNo = curl_errno($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $latencyMs = (int)round((microtime(true) - $start) * 1000);

        if ($curlErrNo !== 0) {
            $lastHttpCode = 504;
            $lastError = $curlErrNo === CURLE_OPERATION_TIMEDOUT
                ? 'Permintaan ke AI melebihi batas waktu. Silakan coba lagi.'
                : 'Gagal terhubung ke layanan AI. Periksa koneksi internet server.';
            continue;
        }

        $decoded = is_string($rawResponse) ? json_decode($rawResponse, true) : null;

        if ($httpCode >= 200 && $httpCode < 300) {
            $text = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? '';
            $text = trim((string)$text);
            if ($text === '') {
                return [
                    'ok' => false,
                    'latency_ms' => $latencyMs,
                    'http_code' => 502,
                    'message' => 'AI mengembalikan respons kosong. Silakan ubah atau perjelas input Anda.',
                ];
            }

            return [
                'ok' => true,
                'text' => $text,
                'latency_ms' => $latencyMs,
            ];
        }

        $lastHttpCode = $httpCode;
        if ($httpCode === 400 || $httpCode === 401 || $httpCode === 403) {
            return [
                'ok' => false,
                'latency_ms' => $latencyMs,
                'http_code' => 401,
                'message' => 'API key Gemini tidak valid atau tidak memiliki izin akses.',
            ];
        }

        if ($httpCode === 429) {
            $lastError = 'Batas penggunaan atau kuota Gemini API tercapai. Silakan coba beberapa saat lagi.';
            continue;
        }

        if ($httpCode >= 500) {
            $lastError = 'Layanan Gemini AI sedang mengalami gangguan sementara. Silakan coba lagi.';
            continue;
        }

        return [
            'ok' => false,
            'latency_ms' => $latencyMs,
            'http_code' => $httpCode,
            'message' => 'Permintaan AI gagal diproses (kode ' . $httpCode . ').',
        ];
    }

    return [
        'ok' => false,
        'latency_ms' => (int)round((microtime(true) - $start) * 1000),
        'http_code' => $lastHttpCode,
        'message' => $lastError,
    ];
}
