<?php
/**
 * Endpoint F4: Saran Modifikasi & Diferensiasi Konten (POST /actions/ai_modify.php).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/ai_endpoint_helper.php';

handle_ai_endpoint('modify', 'prompt', 5);
