<?php
/**
 * Helper bersama untuk seluruh endpoint AI agar validasi, batas input, dan respons seragam.
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/ai_service.php';

/**
 * Menangani request endpoint AI secara standar (POST JSON/form, validasi panjang, panggil ai_generate).
 */
function handle_ai_endpoint(string $feature, string $fieldName = 'prompt', int $minChars = 5, string $extraContext = ''): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_response(['ok' => false, 'message' => 'Metode tidak diizinkan. Gunakan POST.'], 405);
    }

    $user = current_user();
    if (!$user) {
        json_response(['ok' => false, 'message' => 'Autentikasi diperlukan. Silakan login terlebih dahulu.'], 401);
    }

    $rawBody = file_get_contents('php://input');
    $jsonBody = is_string($rawBody) && $rawBody !== '' ? json_decode($rawBody, true) : null;

    $input = is_array($jsonBody)
        ? trim((string)($jsonBody[$fieldName] ?? ''))
        : trim((string)($_POST[$fieldName] ?? ''));

    $config = require __DIR__ . '/../config/ai.php';
    $maxChars = (int)$config['max_input_chars'];

    if ($input === '' || mb_strlen($input) < $minChars) {
        json_response([
            'ok' => false,
            'message' => "Input '$fieldName' minimal $minChars karakter.",
        ], 422);
    }

    if (mb_strlen($input) > $maxChars) {
        json_response([
            'ok' => false,
            'message' => "Input '$fieldName' melebihi batas maksimal $maxChars karakter.",
        ], 422);
    }

    $result = ai_generate($feature, $input, $extraContext);
    if (!$result['ok']) {
        json_response([
            'ok' => false,
            'message' => $result['message'] ?? 'Gagal memproses permintaan AI.',
            'latency_ms' => $result['latency_ms'],
        ], (int)($result['http_code'] ?? 502));
    }

    json_response([
        'ok' => true,
        'feature' => $feature,
        'result' => $result['text'],
        'latency_ms' => $result['latency_ms'],
    ]);
}
