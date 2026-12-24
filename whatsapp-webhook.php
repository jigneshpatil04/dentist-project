<?php
/**
 * Meta WhatsApp Cloud API Webhook Endpoint
 * Receives incoming patient rating replies (1-5 stars + optional comment)
 * and saves them directly into data/feedback.json.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/storage.php';
require_once __DIR__ . '/config/whatsapp.php';
require_once __DIR__ . '/config/google-reviews.php';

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

// 2. Incoming WhatsApp Cloud API Events (POST)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    exit;
}

$raw = file_get_contents('php://input');
$payload = is_string($raw) ? json_decode($raw, true) : null;
if (!is_array($payload)) {
    http_response_code(200);
    header('Content-Type: application/json');
    echo json_encode(['ok' => true]);
    exit;
}

function parse_whatsapp_feedback_reply(string $text): ?array
{
    $clean = trim($text);
    if ($clean === '' || mb_strlen($clean) > 250) {
        return null;
    }

    if (preg_match('/^\s*([1-5])(?:\s*\/\s*5|\s*(?:stars?|[*]))?(?:\s*[-:.,]?\s*(.*))?$/is', $clean, $m)) {
        return ['rating' => (int) $m[1], 'comment' => trim((string) ($m[2] ?? ''))];
    }

    if (preg_match('/^\s*(?:rating|rate|star)\s*[:=-]?\s*([1-5])(?:\s*[-:.,]?\s*(.*))?$/is', $clean, $m)) {
        return ['rating' => (int) $m[1], 'comment' => trim((string) ($m[2] ?? ''))];
    }

    return null;
}

$pendingFile = DATA_DIR . DIRECTORY_SEPARATOR . 'feedback-pending.json';
$pending = [];
if (is_file($pendingFile)) {
    $pRaw = file_get_contents($pendingFile);
    $pDec = is_string($pRaw) ? json_decode($pRaw, true) : null;
    if (is_array($pDec)) {
        $pending = $pDec;
    }
}

$pendingChanged = false;
foreach ((array) ($payload['entry'] ?? []) as $entry) {
    foreach ((array) ($entry['changes'] ?? []) as $change) {
        $value = (array) ($change['value'] ?? []);
        $messages = (array) ($value['messages'] ?? []);
        foreach ($messages as $msg) {
            if (($msg['type'] ?? '') !== 'text') {
                continue;
            }
            $fromDigits = preg_replace('/\D+/', '', (string) ($msg['from'] ?? '')) ?? '';
            $bodyText = (string) ($msg['text']['body'] ?? '');
            $parsed = parse_whatsapp_feedback_reply($bodyText);
            if ($fromDigits === '' || $parsed === null) {
                continue;
            }

            $last10 = substr($fromDigits, -10);
            $matchIdx = null;
            foreach ($pending as $idx => $pItem) {
                if (!is_array($pItem)) {
                    continue;
                }
                if (($pItem['last10'] ?? '') === $last10 || ($pItem['phone'] ?? '') === $fromDigits) {
                    $matchIdx = $idx;
                    break;
                }
            }

            $target = $matchIdx !== null ? $pending[$matchIdx] : [
                'reference_code' => '',
                'patient_name' => 'Patient',
                'phone' => $fromDigits,
                'doctor' => 'Dr.Ketan Chudhari',
                'category_name' => 'Dental Visit',
            ];

            save_patient_feedback([
                'reference_code' => (string) ($target['reference_code'] ?? ''),
                'patient_name' => (string) ($target['patient_name'] ?? 'Patient'),
                'phone' => $fromDigits,
                'doctor' => (string) ($target['doctor'] ?? 'Dr.Ketan Chudhari'),
                'category_name' => (string) ($target['category_name'] ?? ''),
                'rating' => $parsed['rating'],
                'comment' => $parsed['comment'],
                'source' => 'whatsapp',
            ]);

            if ($matchIdx !== null) {
                array_splice($pending, $matchIdx, 1);
                $pendingChanged = true;
            }

            if (($settings['mode'] ?? '') === 'meta_cloud') {
                $patientName = (string) ($target['patient_name'] ?? 'Patient');
                $googleReviewUrl = get_google_maps_write_review_url();
                $thanks = "Thank you, {$patientName}! We received your *{$parsed['rating']}/5* rating at *Dr. Ketan's Advanced Dental Clinic*.";
                if ($googleReviewUrl !== '') {
                    $thanks .= "\n\nPlease tap below to post your rating directly on *Google Maps* as well (takes 10 seconds):\n{$googleReviewUrl}";
                }
                $thanks .= "\n\nWishing you a healthy smile!";
                send_whatsapp_via_api($fromDigits, $thanks, $settings);
            }
        }
    }
}

if ($pendingChanged) {
    ensure_data_dir();
    file_put_contents($pendingFile, json_encode(array_values($pending), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

header('Content-Type: application/json');
echo json_encode(['ok' => true]);
