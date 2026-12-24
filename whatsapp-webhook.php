<?php
/**
 * Meta WhatsApp Cloud API Webhook Verification Endpoint
 */

declare(strict_types=1);

require_once __DIR__ . '/config/storage.php';
require_once __DIR__ . '/config/whatsapp.php';

$settings = get_whatsapp_settings();

// 1. Meta Webhook Verification (GET)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    $mode = (string) ($_GET['hub_mode'] ?? $_GET['hub.mode'] ?? '');
    $token = (string) ($_GET['hub_verify_token'] ?? $_GET['hub.verify_token'] ?? '');
    $challenge = (string) ($_GET['hub_challenge'] ?? $_GET['hub.challenge'] ?? '');
    $expected = (string) ($settings['meta_verify_token'] ?? 'lumina_wa_verify_2026');

    if ($mode === 'subscribe' && $expected !== '' && hash_equals($expected, $token)) {
        header('Content-Type: text/plain; charset=UTF-8');
        echo $challenge;
        exit;
    }

    http_response_code(403);
    exit('Invalid verify token.');
}

// 2. Incoming Webhook Events (POST)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    exit;
}

header('Content-Type: application/json');
echo json_encode(['ok' => true]);
