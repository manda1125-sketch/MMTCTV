<?php
/**
 * Endpoint F3: Kerangka Script Konten (POST /actions/ai_script.php).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/ai_endpoint_helper.php';

handle_ai_endpoint('script', 'prompt', 5);
