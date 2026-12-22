<?php
/**
 * Endpoint F5: Tanya Jawab SOP berbasis dokumen aktif di database (POST /actions/ai_sop.php).
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/ai_endpoint_helper.php';

$sopContext = '';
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
    if (!empty($chunks)) {
        $parts = [];
        foreach ($chunks as $c) {
            $parts[] = sprintf('[%s · Hal. %d] %s', $c['section_title'], (int)$c['page_no'], $c['text_content']);
        }
        $sopContext = implode("\n", $parts);
    }
} catch (Throwable $e) {
    $sopContext = '';
}

handle_ai_endpoint('sop', 'prompt', 5, $sopContext);
