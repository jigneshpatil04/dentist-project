<?php
require_once __DIR__ . '/includes/session.php';
start_clinic_session();
require_once __DIR__ . '/config/i18n.php';
$siteLang = init_site_language();
$supportedLanguages = get_supported_languages();
require_once __DIR__ . '/config/storage.php';
require_once __DIR__ . '/config/clinic-data.php';
require_once __DIR__ . '/config/whatsapp.php';
require_once __DIR__ . '/config/google-reviews.php';
require_once __DIR__ . '/config/prescriptions.php';
require_once __DIR__ . '/config/pdf-prescription.php';

if (!defined('ADMIN_USER')) {
    define('ADMIN_USER', getenv('LUMINA_ADMIN_USER') ?: 'admin');
}
if (!defined('ADMIN_PASS')) {
    define('ADMIN_PASS', getenv('LUMINA_ADMIN_PASS') ?: 'ketan');
}

if (isset($_GET['logout'])) {
    unset($_SESSION['lumina_admin']);
    header('Location: admin.php');
    exit;
}

$loginError = '';
if (isset($_POST['action']) && $_POST['action'] === 'login') {
    $user = trim((string) ($_POST['username'] ?? ''));
    $pass = (string) ($_POST['password'] ?? '');
    if ($user === ADMIN_USER && hash_equals(ADMIN_PASS, $pass)) {
        $_SESSION['lumina_admin'] = true;
        header('Location: admin.php');
        exit;
    }
    $loginError = 'Invalid username or passcode.';
}

$isLoggedIn = !empty($_SESSION['lumina_admin']);
$clinic = get_clinic_info();
$timeSlots = get_time_slots();

$waSettings = get_whatsapp_settings();
$countryCode = (string) ($waSettings['country_code'] ?? '91');
$waMode = (string) ($waSettings['mode'] ?? 'local_bridge');
$bridgeUrl = (string) ($waSettings['bridge_url'] ?? 'http://127.0.0.1:3001');

if ($isLoggedIn && isset($_GET['wa_refresh']) && $_GET['wa_refresh'] === '1') {
    session_write_close();
    header('Content-Type: application/json; charset=UTF-8');
    if ($waMode !== 'local_bridge') {
        echo json_encode(['ok' => false, 'detail' => 'Local QR scanner is only active in Local Bridge mode.']);
        exit;
    }
    $st = ensure_local_bridge_running($bridgeUrl);
    if (!empty($st['running'])) {
        echo json_encode(refresh_local_bridge_qr($bridgeUrl, true));
    } else {
        echo json_encode(['ok' => false, 'starting' => !empty($st['starting']), 'detail' => $st['startError'] ?? 'Scanner is starting...']);
    }
    exit;
}

if ($isLoggedIn && isset($_GET['wa_logout']) && $_GET['wa_logout'] === '1') {
    session_write_close();
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(logout_local_bridge($bridgeUrl));
    exit;
}

if ($isLoggedIn && isset($_GET['wa_status']) && $_GET['wa_status'] === '1') {
    session_write_close();
    header('Content-Type: application/json; charset=UTF-8');
    if ($waMode !== 'local_bridge') {
        echo json_encode(['running' => false, 'status' => 'api_mode', 'mode' => $waMode]);
        exit;
    }
    echo json_encode(ensure_local_bridge_running($bridgeUrl));
    exit;
}

if ($isLoggedIn && isset($_GET['wa_feedback']) && $_GET['wa_feedback'] === '1') {
    session_write_close();
    header('Content-Type: application/json; charset=UTF-8');
    $fb = get_patient_feedback();
    $sum = 0;
    foreach ($fb as $item) {
        $sum += (int) ($item['rating'] ?? 5);
    }
    echo json_encode([
        'items' => $fb,
        'count' => count($fb),
        'avg' => count($fb) > 0 ? round($sum / count($fb), 1) : 0,
    ]);
    exit;
}

$bridgeStatus = ($isLoggedIn && $waMode === 'local_bridge') ? ensure_local_bridge_running($bridgeUrl) : null;
$rxCategories = get_dental_prescription_categories();

$allowedAdminPages = ['dashboard', 'appointments', 'scanner', 'categories', 'feedback', 'inquiries'];
$requestedPage = strtolower(trim((string) ($_GET['page'] ?? 'dashboard')));
$currentAdminPage = in_array($requestedPage, $allowedAdminPages, true) ? $requestedPage : 'dashboard';
$initialFilter = trim((string) ($_GET['filter'] ?? 'all'));
if (!in_array($initialFilter, ['all', 'Pending', 'Confirmed', 'Completed'], true)) {
    $initialFilter = 'all';
}
$initialQuery = trim((string) ($_GET['q'] ?? ''));

$resolveReturnUrl = static function (string $fallback = 'appointments') use ($allowedAdminPages): string {
    $rp = strtolower(trim((string) ($_POST['return_page'] ?? $fallback)));
    if (!in_array($rp, $allowedAdminPages, true)) {
        $rp = $fallback;
    }
    return 'admin.php?page=' . $rp;
};

if ($isLoggedIn && isset($_POST['action']) && $_POST['action'] === 'send_prescription_pdf') {
    $ref = trim((string) ($_POST['reference_code'] ?? ''));
    $appt = $ref !== '' ? get_appointment_by_reference($ref) : null;

    if ($appt !== null) {
        $catId = trim((string) ($_POST['category_id'] ?? 'root_canal'));
        $cat = $rxCategories[$catId] ?? reset($rxCategories);
        $doctorName = trim((string) ($_POST['doctor'] ?? '')) ?: 'Dr.Ketan Chudhari';
        $toothNotes = trim((string) ($_POST['tooth_notes'] ?? ''));
        $followUpDate = trim((string) ($_POST['follow_up_date'] ?? '')) ?: date('Y-m-d');
        $instructions = trim((string) ($_POST['instructions'] ?? ''));
        $sendMode = trim((string) ($_POST['send_mode'] ?? 'whatsapp'));
        $markCompleted = isset($_POST['mark_completed']) && $_POST['mark_completed'] === '1';

        $selectedMap = (array) ($_POST['med_selected'] ?? []);
        $names = (array) ($_POST['med_name'] ?? []);
        $dosages = (array) ($_POST['med_dosage'] ?? []);
        $timings = (array) ($_POST['med_timing'] ?? []);
        $durations = (array) ($_POST['med_duration'] ?? []);
        $medNotes = (array) ($_POST['med_notes'] ?? []);

        $medicines = [];
        foreach ($names as $idx => $rawName) {
            $mName = trim((string) $rawName);
            if ($mName === '' || empty($selectedMap[$idx])) {
                continue;
            }
            $medicines[] = [
                'name' => $mName,
                'dosage' => trim((string) ($dosages[$idx] ?? '1 Tablet')),
                'timing' => trim((string) ($timings[$idx] ?? 'After Meal')),
                'duration' => trim((string) ($durations[$idx] ?? '5 Days')),
                'notes' => trim((string) ($medNotes[$idx] ?? '')),
            ];
        }

        if ($markCompleted && ($appt['status'] ?? '') !== 'Completed') {
            update_appointment_details($ref, 'Completed');
            $appt['status'] = 'Completed';
        }

        $waPhone = format_whatsapp_phone((string) ($appt['phone'] ?? ''), $countryCode);
        $rxId = 'RX-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

        $rxLang = normalize_appointment_lang((string) ($_POST['preferred_lang'] ?? resolve_whatsapp_message_lang(null, $appt)));
        $rxData = [
            'rx_id' => $rxId,
            'reference_code' => $ref,
            'date' => date('Y-m-d'),
            'patient_name' => (string) ($appt['patient_name'] ?? 'Patient'),
            'phone' => (string) ($appt['phone'] ?? ''),
            'phone_display' => $waPhone !== '' ? '+' . $waPhone : (string) ($appt['phone'] ?? ''),
            'doctor' => $doctorName,
            'category_id' => $cat['id'],
            'category_name' => $cat['name'],
            'status' => (string) ($appt['status'] ?? 'Completed'),
            'preferred_lang' => $rxLang,
            'tooth_notes' => $toothNotes,
            'follow_up_date' => $followUpDate,
            'medicines' => $medicines,
            'instructions' => $instructions !== '' ? $instructions : (string) ($cat['care_advice'] ?? ''),
        ];

        $pdfRes = generate_prescription_pdf($rxData, $clinic);
        $waRes = null;

        if ($pdfRes['ok']) {
            if ($sendMode === 'whatsapp') {
                $caption = build_prescription_whatsapp_caption($rxData, $clinic, $rxLang);
                $feedbackOptions = [
                    'delay_ms' => 2000,
                    'message' => build_feedback_whatsapp_message($rxData, $clinic, $rxLang),
                    'meta' => [
                        'reference_code' => $ref,
                        'patient_name' => $rxData['patient_name'],
                        'phone' => $waPhone,
                        'doctor' => $rxData['doctor'],
                        'category_name' => $rxData['category_name'],
                    ],
                ];
                $waRes = send_whatsapp_prescription_pdf($waPhone, $caption, $pdfRes['path'], $pdfRes['filename'], $waSettings, $feedbackOptions);
            }

            save_prescription_record([
                ...$rxData,
                'pdf_filename' => $pdfRes['filename'],
                'pdf_path' => $pdfRes['path'],
                'whatsapp_sent' => ($waRes !== null && !empty($waRes['ok'])),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        $_SESSION['last_prescription_result'] = [
            'reference_code' => $ref,
            'rx_id' => $rxId,
            'patient_name' => $rxData['patient_name'],
            'phone_formatted' => $waPhone,
            'category_name' => $rxData['category_name'],
            'medicine_count' => count($medicines),
            'pdf_ok' => $pdfRes['ok'],
            'pdf_detail' => $pdfRes['detail'] ?? '',
            'pdf_url' => 'prescription.php?ref=' . rawurlencode($ref),
            'send_mode' => $sendMode,
            'wa_result' => $waRes,
        ];
    }

    header('Location: ' . $resolveReturnUrl('appointments'));
    exit;
}

if ($isLoggedIn && isset($_POST['action']) && $_POST['action'] === 'resend_rx_pdf') {
    $ref = trim((string) ($_POST['reference_code'] ?? ''));
    $savedRx = $ref !== '' ? get_prescription_by_reference($ref) : null;
    $rxPdfPath = (string) ($savedRx['pdf_path'] ?? '');
    if ($savedRx !== null && ($rxPdfPath === '' || !is_file($rxPdfPath)) && !empty($savedRx['pdf_filename'])) {
        $portable = PRESCRIPTIONS_DIR . DIRECTORY_SEPARATOR . basename((string) $savedRx['pdf_filename']);
        if (is_file($portable)) {
            $rxPdfPath = $portable;
        }
    }
    if ($savedRx !== null && $rxPdfPath !== '' && is_file($rxPdfPath)) {
        $apptForRx = $ref !== '' ? get_appointment_by_reference($ref) : null;
        $rxLang = resolve_whatsapp_message_lang(null, $apptForRx !== null ? array_merge($savedRx, $apptForRx) : $savedRx);
        $waPhone = format_whatsapp_phone((string) ($savedRx['phone'] ?? ''), $countryCode);
        $caption = build_prescription_whatsapp_caption($savedRx, $clinic, $rxLang);
        $feedbackOptions = [
            'delay_ms' => 2000,
            'message' => build_feedback_whatsapp_message($savedRx, $clinic, $rxLang),
            'meta' => [
                'reference_code' => $ref,
                'patient_name' => (string) ($savedRx['patient_name'] ?? 'Patient'),
                'phone' => $waPhone,
                'doctor' => (string) ($savedRx['doctor'] ?? 'Dr.Ketan Chudhari'),
                'category_name' => (string) ($savedRx['category_name'] ?? ''),
            ],
        ];
        $waRes = send_whatsapp_prescription_pdf(
            $waPhone,
            $caption,
            $rxPdfPath,
            (string) $savedRx['pdf_filename'],
            $waSettings,
            $feedbackOptions
        );
        if (!empty($waRes['ok'])) {
            $savedRx['whatsapp_sent'] = true;
            save_prescription_record($savedRx);
        }
        $_SESSION['last_prescription_result'] = [
            'reference_code' => $ref,
            'rx_id' => (string) ($savedRx['rx_id'] ?? ''),
            'patient_name' => (string) ($savedRx['patient_name'] ?? ''),
            'phone_formatted' => $waPhone,
            'category_name' => (string) ($savedRx['category_name'] ?? ''),
            'medicine_count' => count((array) ($savedRx['medicines'] ?? [])),
            'pdf_ok' => true,
            'pdf_detail' => '',
            'pdf_url' => 'prescription.php?ref=' . rawurlencode($ref),
            'send_mode' => 'whatsapp',
            'wa_result' => $waRes,
        ];
    }
    header('Location: ' . $resolveReturnUrl('appointments'));
    exit;
}

if ($isLoggedIn && isset($_POST['action']) && $_POST['action'] === 'update_rx_category') {
    $catId = trim((string) ($_POST['category_id'] ?? ''));
    $catName = trim((string) ($_POST['category_name'] ?? ''));
    $careAdvice = trim((string) ($_POST['care_advice'] ?? ''));

    $selectedMap = (array) ($_POST['cat_med_selected'] ?? []);
    $names = (array) ($_POST['cat_med_name'] ?? []);
    $dosages = (array) ($_POST['cat_med_dosage'] ?? []);
    $timings = (array) ($_POST['cat_med_timing'] ?? []);
    $durations = (array) ($_POST['cat_med_duration'] ?? []);
    $medNotes = (array) ($_POST['cat_med_notes'] ?? []);

    $medicines = [];
    foreach ($names as $idx => $rawName) {
        $mName = trim((string) $rawName);
        if ($mName === '') {
            continue;
        }
        $medicines[] = [
            'name' => $mName,
            'dosage' => trim((string) ($dosages[$idx] ?? '1 Tablet')),
            'timing' => trim((string) ($timings[$idx] ?? 'Morning & Night (After Meal)')),
            'duration' => trim((string) ($durations[$idx] ?? '5 Days')),
            'notes' => trim((string) ($medNotes[$idx] ?? '')),
            'selected' => !empty($selectedMap[$idx]),
        ];
    }

    $saved = save_dental_prescription_category($catId, [
        'name' => $catName,
        'care_advice' => $careAdvice,
        'medicines' => $medicines,
    ]);

    $_SESSION['last_category_result'] = [
        'ok' => $saved,
        'message' => $saved
            ? "Updated \"{$catName}\" with " . count($medicines) . " preset medicine" . (count($medicines) === 1 ? '' : 's') . '.'
            : 'Could not update treatment category. Please enter a valid category name.',
    ];

    header('Location: ' . $resolveReturnUrl('categories'));
    exit;
}

if ($isLoggedIn && isset($_POST['action']) && $_POST['action'] === 'save_wa_settings') {
    $ok = save_whatsapp_settings([
        'mode' => (string) ($_POST['wa_mode'] ?? 'web'),
        'country_code' => (string) ($_POST['country_code'] ?? '91'),
        'bridge_url' => (string) ($_POST['bridge_url'] ?? 'http://127.0.0.1:3001'),
        'whatsapp_api_key' => (string) ($_POST['whatsapp_api_key'] ?? ''),
        'whatsapp_api_url' => (string) ($_POST['whatsapp_api_url'] ?? ''),
        'whatsapp_phone_id' => (string) ($_POST['whatsapp_phone_id'] ?? ''),
        'meta_phone_number_id' => (string) ($_POST['meta_phone_number_id'] ?? ''),
        'meta_access_token' => (string) ($_POST['meta_access_token'] ?? ''),
        'meta_verify_token' => (string) ($_POST['meta_verify_token'] ?? 'lumina_wa_verify_2026'),
        'ultramsg_instance' => (string) ($_POST['ultramsg_instance'] ?? ''),
        'ultramsg_token' => (string) ($_POST['ultramsg_token'] ?? ''),
        'twilio_sid' => (string) ($_POST['twilio_sid'] ?? ''),
        'twilio_token' => (string) ($_POST['twilio_token'] ?? ''),
        'twilio_from' => (string) ($_POST['twilio_from'] ?? ''),
    ]);
    $_SESSION['last_wa_settings_result'] = [
        'ok' => $ok,
        'message' => $ok
            ? 'WhatsApp settings saved. Active provider: ' . (string) ($_POST['wa_mode'] ?? 'web') . '.'
            : 'Could not save WhatsApp settings. Ensure data/ directory is writable.',
    ];
    header('Location: ' . $resolveReturnUrl('scanner'));
    exit;
}

if ($isLoggedIn && isset($_POST['action']) && $_POST['action'] === 'test_wa_message') {
    $testRawPhone = trim((string) ($_POST['test_phone'] ?? ''));
    $testPhone = format_whatsapp_phone($testRawPhone, $countryCode);
    $testMsg = "Test message from *{$clinic['name']}* — WhatsApp integration is working!";
    $res = is_whatsapp_api_mode($waMode)
        ? send_whatsapp_via_api($testPhone, $testMsg, $waSettings)
        : ['ok' => false, 'provider' => $waMode, 'detail' => 'Select WhatsApp API Key, Meta Cloud API, UltraMsg, Twilio, or Local Bridge to send automatic messages.'];
    $_SESSION['last_wa_settings_result'] = [
        'ok' => !empty($res['ok']),
        'message' => ($res['provider'] ?? 'WhatsApp') . ': ' . ($res['detail'] ?? ''),
    ];
    header('Location: ' . $resolveReturnUrl('scanner'));
    exit;
}

if ($isLoggedIn && isset($_POST['action']) && $_POST['action'] === 'save_and_sync_google_reviews') {
    $savedSettings = save_google_reviews_settings([
        'api_key' => (string) ($_POST['google_api_key'] ?? ''),
        'place_id' => (string) ($_POST['google_place_id'] ?? ''),
        'search_query' => (string) ($_POST['google_search_query'] ?? ''),
        'maps_url' => (string) ($_POST['google_maps_url'] ?? ''),
    ]);
    $syncRes = sync_google_maps_reviews();
    $_SESSION['last_google_sync_result'] = [
        'ok' => !empty($syncRes['ok']),
        'message' => !empty($syncRes['ok'])
            ? (string) $syncRes['detail']
            : (($savedSettings ? 'Google settings saved. ' : '') . (string) ($syncRes['detail'] ?? 'Sync failed.')),
    ];
    header('Location: ' . $resolveReturnUrl('feedback'));
    exit;
}

if ($isLoggedIn && isset($_POST['action']) && $_POST['action'] === 'add_google_review') {
    $reviewer = trim((string) ($_POST['google_reviewer_name'] ?? ''));
    $rating = max(1, min(5, (int) ($_POST['google_review_rating'] ?? 5)));
    $comment = trim((string) ($_POST['google_review_comment'] ?? ''));
    if ($reviewer !== '' && $comment !== '') {
        save_patient_feedback([
            'reference_code' => 'GMAPS-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4)),
            'patient_name' => $reviewer,
            'phone' => '',
            'doctor' => $clinic['name'],
            'category_name' => 'Google Maps Review',
            'rating' => $rating,
            'comment' => $comment,
            'source' => 'google_maps',
        ]);
        $_SESSION['last_google_sync_result'] = [
            'ok' => true,
            'message' => "Added Google Maps review from {$reviewer} ({$rating}/5) — it now appears on your homepage Reviews section.",
        ];
    } else {
        $_SESSION['last_google_sync_result'] = [
            'ok' => false,
            'message' => 'Please enter both the Google reviewer name and review text.',
        ];
    }
    header('Location: ' . $resolveReturnUrl('feedback'));
    exit;
}

if ($isLoggedIn && isset($_POST['action']) && $_POST['action'] === 'send_google_review_invite') {
    $invPatient = trim((string) ($_POST['patient_name'] ?? 'Patient')) ?: 'Patient';
    $invRating = max(1, min(5, (int) ($_POST['rating'] ?? 5)));
    $invPhone = format_whatsapp_phone((string) ($_POST['phone'] ?? ''), $countryCode);
    $googleReviewUrl = get_google_maps_write_review_url();
    if ($invPhone !== '' && $googleReviewUrl !== '') {
        $inviteText = "Hello {$invPatient},\n\nThank you for your *{$invRating}/5* feedback at *{$clinic['name']}*!\n\nPlease tap this 1-step link to share your review directly on *Google Maps* too:\n{$googleReviewUrl}\n\nThank you for supporting our clinic!";
        $sendRes = null;
        if (is_whatsapp_api_mode($waMode)) {
            $sendRes = send_whatsapp_via_api($invPhone, $inviteText, $waSettings);
        } else {
            $localBridge = get_local_bridge_status($bridgeUrl);
            if (!empty($localBridge['running']) && ($localBridge['status'] ?? '') === 'ready') {
                $sendRes = send_whatsapp_via_api($invPhone, $inviteText, array_merge($waSettings, ['mode' => 'local_bridge']));
            }
        }
        $_SESSION['last_google_sync_result'] = [
            'ok' => ($sendRes !== null && !empty($sendRes['ok'])),
            'message' => ($sendRes !== null && !empty($sendRes['ok']))
                ? "Google Maps review invitation sent on WhatsApp to {$invPatient} (+{$invPhone})."
                : ('Could not auto-send on WhatsApp (' . (string) ($sendRes['detail'] ?? 'Connect WhatsApp Scanner or Cloud API first') . ').'),
        ];
    } else {
        $_SESSION['last_google_sync_result'] = [
            'ok' => false,
            'message' => 'No valid WhatsApp phone number found for this patient review.',
        ];
    }
    header('Location: ' . $resolveReturnUrl('feedback'));
    exit;
}

if ($isLoggedIn && isset($_POST['action']) && $_POST['action'] === 'delete_feedback') {
    $fbId = trim((string) ($_POST['feedback_id'] ?? ''));
    $deleted = $fbId !== '' ? delete_patient_feedback($fbId) : false;
    $_SESSION['last_delete_result'] = [
        'ok' => $deleted,
        'message' => $deleted
            ? 'Patient feedback deleted from Staff Portal and homepage.'
            : 'Could not find that feedback record to delete.',
    ];
    header('Location: ' . $resolveReturnUrl('feedback'));
    exit;
}

if ($isLoggedIn && isset($_POST['action']) && $_POST['action'] === 'delete_appointment') {
    $ref = trim((string) ($_POST['reference_code'] ?? ''));
    $deleted = $ref !== '' ? delete_appointment($ref) : false;
    $_SESSION['last_delete_result'] = [
        'ok' => $deleted,
        'message' => $deleted
            ? "Appointment {$ref} has been deleted."
            : 'Could not find that appointment to delete.',
    ];
    header('Location: ' . $resolveReturnUrl('appointments'));
    exit;
}

if ($isLoggedIn && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $ref = trim((string) ($_POST['reference_code'] ?? ''));
    $newStatus = trim((string) ($_POST['status'] ?? ''));
    $newDate = trim((string) ($_POST['preferred_date'] ?? ''));
    $newTime = trim((string) ($_POST['preferred_time'] ?? ''));
    $postedLang = trim((string) ($_POST['preferred_lang'] ?? ''));
    $defaultRowLang = trim((string) ($_POST['default_row_lang'] ?? ''));
    $langToPersist = ($postedLang !== '' && $postedLang !== $defaultRowLang)
        ? normalize_appointment_lang($postedLang)
        : null;

    if (isset($_POST['quick_confirm']) && $_POST['quick_confirm'] === '1') {
        $newStatus = 'Confirmed';
    }
    $isResendWhatsapp = isset($_POST['resend_whatsapp']) && $_POST['resend_whatsapp'] === '1';
    if ($isResendWhatsapp) {
        $newStatus = 'Confirmed';
    }

    $updated = update_appointment_details($ref, $newStatus, $newDate, $newTime, $langToPersist);
    if ($updated && $newStatus === 'Completed') {
        $completedAppt = get_appointment_by_reference($ref);
        if ($completedAppt !== null) {
            $_SESSION['last_completed_prompt'] = [
                'reference_code' => $completedAppt['reference_code'],
                'patient_name' => $completedAppt['patient_name'],
                'service' => $completedAppt['service'],
            ];
        }
    } elseif ($updated && $newStatus === 'Confirmed') {
        $confirmedAppt = get_appointment_by_reference($ref);
        if ($confirmedAppt !== null) {
            $msgLang = $postedLang !== ''
                ? normalize_appointment_lang($postedLang)
                : resolve_whatsapp_message_lang(null, $confirmedAppt);
            $waPhone = format_whatsapp_phone((string) $confirmedAppt['phone'], $countryCode);
            $waMessage = build_confirmation_whatsapp_message($confirmedAppt, $clinic, $msgLang);
            $apiResult = null;
            if (is_whatsapp_api_mode($waMode)) {
                $apiResult = send_whatsapp_via_api($waPhone, $waMessage, $waSettings);
            } else {
                // Even if mode was left on 'web', check if local bridge is already connected on PC; otherwise prompt to set API Key
                $localBridge = get_local_bridge_status($bridgeUrl);
                if (!empty($localBridge['running']) && ($localBridge['status'] ?? '') === 'ready') {
                    $apiResult = send_whatsapp_via_api($waPhone, $waMessage, array_merge($waSettings, ['mode' => 'local_bridge']));
                } elseif ($isResendWhatsapp) {
                    $apiResult = [
                        'ok' => false,
                        'provider' => 'Background WhatsApp',
                        'detail' => 'To send WhatsApp messages in the background without opening a tab, enter your WhatsApp API Key / Meta Cloud API / UltraMsg credentials in WhatsApp Setup.',
                    ];
                }
            }

            $_SESSION['last_confirmed_whatsapp'] = [
                'reference_code' => $confirmedAppt['reference_code'],
                'patient_name' => $confirmedAppt['patient_name'],
                'phone_formatted' => $waPhone,
                'preferred_date' => $confirmedAppt['preferred_date'],
                'preferred_time' => $confirmedAppt['preferred_time'],
                'lang' => $msgLang,
                'message' => $waMessage,
                'web_url' => build_appointment_whatsapp_url($confirmedAppt, $clinic, $countryCode, 'web', $msgLang),
                'desktop_url' => build_appointment_whatsapp_url($confirmedAppt, $clinic, $countryCode, 'desktop', $msgLang),
                'api_result' => $apiResult,
            ];
        }
    }
    header('Location: ' . $resolveReturnUrl('appointments'));
    exit;
}

$lastConfirmedWhatsapp = $_SESSION['last_confirmed_whatsapp'] ?? null;
unset($_SESSION['last_confirmed_whatsapp']);
$lastPrescriptionResult = $_SESSION['last_prescription_result'] ?? null;
unset($_SESSION['last_prescription_result']);
$lastCompletedPrompt = $_SESSION['last_completed_prompt'] ?? null;
unset($_SESSION['last_completed_prompt']);
$lastCategoryResult = $_SESSION['last_category_result'] ?? null;
unset($_SESSION['last_category_result']);
$lastDeleteResult = $_SESSION['last_delete_result'] ?? null;
unset($_SESSION['last_delete_result']);
$lastWaSettingsResult = $_SESSION['last_wa_settings_result'] ?? null;
unset($_SESSION['last_wa_settings_result']);
$lastGoogleSyncResult = $_SESSION['last_google_sync_result'] ?? null;
unset($_SESSION['last_google_sync_result']);

$appointments = $isLoggedIn ? get_appointments() : [];
$messages = $isLoggedIn ? get_contact_messages() : [];
$googleSettings = get_google_reviews_settings();
$reviewBundle = $isLoggedIn ? get_combined_clinic_reviews(false) : ['google' => ['reviews' => [], 'rating' => 0, 'user_ratings_total' => 0, 'synced_at' => '', 'place_id' => ''], 'reviews' => []];
$googlePlace = $reviewBundle['google'];
$feedbackList = $reviewBundle['reviews'];
$avgFeedbackRating = 0.0;
if (!empty($feedbackList)) {
    $sumRating = 0;
    foreach ($feedbackList as $fbItem) {
        $sumRating += (int) ($fbItem['rating'] ?? 5);
    }
    $avgFeedbackRating = round($sumRating / count($feedbackList), 1);
}
$savedPrescriptions = $isLoggedIn ? get_saved_prescriptions() : [];
$rxByRef = [];
foreach ($savedPrescriptions as $rxItem) {
    if (!empty($rxItem['reference_code'])) {
        $rxByRef[$rxItem['reference_code']] = $rxItem;
    }
}
$driver = get_storage_driver();

$counts = ['Total' => count($appointments), 'Pending' => 0, 'Confirmed' => 0, 'Completed' => 0];
foreach ($appointments as $a) {
    $st = $a['status'] ?? 'Pending';
    if (isset($counts[$st])) {
        $counts[$st]++;
    }
}

$modeLabels = [
    'local_bridge' => 'Background Auto-Send (Local WhatsApp)',
    'api_key' => 'Background Auto-Send (WhatsApp API Key)',
    'ultramsg' => 'Background Auto-Send (UltraMsg API)',
    'meta_cloud' => 'Background Auto-Send (Meta Cloud API)',
    'twilio' => 'Background Auto-Send (Twilio API)',
    'web' => 'Manual WhatsApp Web Tab',
    'desktop' => 'Manual WhatsApp Desktop App',
];

$isWaConfigured = match ($waMode) {
    'local_bridge' => ($bridgeStatus !== null && ($bridgeStatus['status'] ?? '') === 'ready'),
    'api_key' => (trim((string) ($waSettings['whatsapp_api_key'] ?? '')) !== '' && (trim((string) ($waSettings['whatsapp_api_url'] ?? '')) !== '' || trim((string) ($waSettings['whatsapp_phone_id'] ?? '')) !== '')),
    'meta_cloud' => (trim((string) ($waSettings['meta_phone_number_id'] ?? '')) !== '' && trim((string) ($waSettings['meta_access_token'] ?? '')) !== ''),
    'ultramsg' => (trim((string) ($waSettings['ultramsg_instance'] ?? '')) !== '' && trim((string) ($waSettings['ultramsg_token'] ?? '')) !== ''),
    'twilio' => (trim((string) ($waSettings['twilio_sid'] ?? '')) !== '' && trim((string) ($waSettings['twilio_token'] ?? '')) !== '' && trim((string) ($waSettings['twilio_from'] ?? '')) !== ''),
    default => true,
};
$waBadgeText = match ($waMode) {
    'local_bridge' => $isWaConfigured
        ? ('WhatsApp: Connected ' . (!empty($bridgeStatus['phone']) ? '(+' . $bridgeStatus['phone'] . ')' : '✓'))
        : 'WhatsApp: Scan QR to Connect',
    'api_key' => $isWaConfigured ? 'WhatsApp: API Key ✓' : 'WhatsApp: Enter API Key',
    'meta_cloud' => $isWaConfigured ? 'WhatsApp: Meta Cloud API ✓' : 'WhatsApp: Configure Meta API',
    'ultramsg' => $isWaConfigured ? 'WhatsApp: UltraMsg API ✓' : 'WhatsApp: Configure UltraMsg',
    'twilio' => $isWaConfigured ? 'WhatsApp: Twilio API ✓' : 'WhatsApp: Configure Twilio',
    'desktop' => 'WhatsApp: Desktop Link',
    default => 'WhatsApp: Web Link',
};

$pageTitle = 'Staff Reception Portal';
$activePage = 'admin';
require_once __DIR__ . '/includes/header.php';
?>

<section class="admin-section" data-wa-mode="<?= h($waMode) ?>">
  <div class="container">
    <?php if (!$isLoggedIn): ?>
      <div class="admin-login-wrap">
        <span class="eyebrow" style="margin-bottom:0.5rem;">Clinic Operations</span>
        <h1 style="margin:0 0 0.35rem; font-size:1.75rem;"><?= h(t('Staff Reception Portal')) ?></h1>
        <p style="margin:0 0 1.25rem; font-size:0.9rem;">Sign in with your staff credentials to manage appointments, send WhatsApp updates, and issue digital prescription PDFs.</p>
        <?php if ($loginError !== ''): ?>
          <div class="alert alert-error"><?= h($loginError) ?></div>
        <?php endif; ?>
        <form method="POST" action="admin.php">
          <input type="hidden" name="action" value="login" />
          <div class="form-field" style="margin-bottom:1rem;">
            <label for="username"><?= h(t('Username')) ?></label>
            <input class="form-control" type="text" id="username" name="username" required value="admin" />
          </div>
          <div class="form-field" style="margin-bottom:1.25rem;">
            <label for="password"><?= h(t('Passcode')) ?></label>
            <input class="form-control" type="password" id="password" name="password" required placeholder="Enter passcode" />
          </div>
          <button type="submit" class="btn btn-primary btn-full"><?= h(t('Access Reception Dashboard')) ?></button>
        </form>
      </div>
    <?php else: ?>
      <div class="admin-shell">
        <aside class="admin-sidebar" aria-label="Admin Navigation">
          <div class="admin-sidebar-profile">
            <span class="admin-sidebar-crest" aria-hidden="true">KC</span>
            <div>
              <strong>Dr.Ketan Chudhari</strong>
              <small><?= h(t('Staff Reception Portal')) ?></small>
            </div>
          </div>

          <nav class="admin-sidebar-nav" id="adminSidebarNav">
            <a href="admin.php?page=dashboard" class="admin-nav-link <?= $currentAdminPage === 'dashboard' ? 'is-active' : '' ?>">
              <span><?= h(t('Dashboard')) ?></span>
            </a>
            <a href="admin.php?page=appointments" class="admin-nav-link <?= $currentAdminPage === 'appointments' ? 'is-active' : '' ?>">
              <span><?= h(t('Appointments')) ?></span>
              <span class="admin-nav-count"><?= $counts['Total'] ?></span>
            </a>
            <a href="admin.php?page=scanner" class="admin-nav-link <?= $currentAdminPage === 'scanner' ? 'is-active' : '' ?>">
              <span><?= h(t('WhatsApp Scanner')) ?></span>
            </a>
            <a href="admin.php?page=categories" class="admin-nav-link <?= $currentAdminPage === 'categories' ? 'is-active' : '' ?>">
              <span><?= h(t('Treatment Categories')) ?></span>
              <span class="admin-nav-count"><?= count($rxCategories) ?></span>
            </a>
            <a href="admin.php?page=feedback" class="admin-nav-link <?= $currentAdminPage === 'feedback' ? 'is-active' : '' ?>">
              <span><?= h(t('Patient Feedback')) ?></span>
              <span id="feedbackNavCount" class="admin-nav-count"><?= count($feedbackList) ?></span>
            </a>
            <a href="admin.php?page=inquiries" class="admin-nav-link <?= $currentAdminPage === 'inquiries' ? 'is-active' : '' ?>">
              <span><?= h(t('Contact Inquiries')) ?></span>
              <span class="admin-nav-count"><?= count($messages) ?></span>
            </a>
            <a href="book.php" class="admin-nav-link">
              <span><?= h(t('+ New Booking')) ?></span>
            </a>
          </nav>

          <div class="admin-sidebar-footer">
            <span class="tag" style="justify-content:center;">Storage: <?= strtoupper($driver) ?></span>
            <?php if ($isWaConfigured): ?>
              <a href="admin.php?page=scanner" id="waSidebarBadge" class="tag" style="background:#e6f6ec; color:#156e3a; justify-content:center;">
                <?= h($waMode === 'local_bridge' ? 'WhatsApp Connected' : ($modeLabels[$waMode] ?? 'WhatsApp Ready')) ?>
              </a>
            <?php else: ?>
              <a href="admin.php?page=scanner" id="waSidebarBadge" class="tag" style="background:var(--warning-soft); color:var(--warning); justify-content:center;">
                <?= h($waMode === 'local_bridge' ? 'WhatsApp: Scan QR' : 'WhatsApp: Setup Needed') ?>
              </a>
            <?php endif; ?>
            <a href="admin.php?logout=1" class="btn btn-outline btn-sm btn-full"><?= h(t('Sign Out')) ?></a>
          </div>
        </aside>

        <?php
          $sectionMeta = [
            'dashboard' => ['title' => t('Dashboard'), 'desc' => 'Clinic overview with quick links to appointments, WhatsApp scanner, categories, and feedback.'],
            'appointments' => ['title' => t('Appointment Requests'), 'desc' => 'Confirm bookings, update visit schedules, and send digital medicine PDFs directly on WhatsApp.'],
            'scanner' => ['title' => t('WhatsApp Setup & Connection'), 'desc' => 'Configure Meta WhatsApp Cloud API for live web hosting or link the local QR scanner on XAMPP.'],
            'categories' => ['title' => t('Treatment Categories & Preset Medicines'), 'desc' => 'Pre-configured dental categories, medicines, and care instructions used in Rx PDFs.'],
            'feedback' => ['title' => t('Patient Feedback & Ratings'), 'desc' => 'Ratings collected automatically on WhatsApp 2 seconds after sending a prescription PDF.'],
            'inquiries' => ['title' => t('Contact Inquiries'), 'desc' => 'Messages submitted by patients from the website contact page.'],
          ];
          $activeMeta = $sectionMeta[$currentAdminPage];
        ?>

        <div class="admin-main">
          <div id="adminOverview" class="admin-header-card">
            <div>
              <span class="eyebrow">Clinic Operations · Dr.Ketan Chudhari</span>
              <h1><?= h($activeMeta['title']) ?></h1>
              <p><?= h($activeMeta['desc']) ?></p>
            </div>
            <div class="admin-header-actions">
              <?php if ($currentAdminPage !== 'dashboard'): ?>
                <a href="admin.php?page=dashboard" class="btn btn-outline btn-sm">← <?= h(t('Dashboard')) ?></a>
              <?php endif; ?>
              <?php if ($isWaConfigured): ?>
                <a href="admin.php?page=scanner" id="waTopBadge" class="tag" style="background:#e6f6ec; color:#156e3a;">
                  <?= h($waBadgeText) ?>
                </a>
              <?php else: ?>
                <a href="admin.php?page=scanner" id="waTopBadge" class="tag" style="background:var(--warning-soft); color:var(--warning);">
                  <?= h($waBadgeText) ?>
                </a>
              <?php endif; ?>
            </div>
          </div>

      <?php if ($currentAdminPage === 'dashboard'): ?>
        <div class="admin-stats-grid admin-stats-grid-4" style="margin-bottom:1.5rem;">
          <a href="admin.php?page=appointments" class="admin-stat-card admin-stat-link">
            <span><?= h(t('Total Bookings')) ?></span>
            <strong><?= $counts['Total'] ?></strong>
            <small>View all appointments →</small>
          </a>
          <a href="admin.php?page=appointments&filter=Pending" class="admin-stat-card is-warning admin-stat-link">
            <span><?= h(t('Pending Review')) ?></span>
            <strong><?= $counts['Pending'] ?></strong>
            <small>Open pending queue →</small>
          </a>
          <a href="admin.php?page=appointments&filter=Confirmed" class="admin-stat-card is-success admin-stat-link">
            <span><?= h(t('Confirmed Visits')) ?></span>
            <strong><?= $counts['Confirmed'] ?></strong>
            <small>View confirmed visits →</small>
          </a>
          <a href="admin.php?page=appointments&filter=Completed" class="admin-stat-card is-accent admin-stat-link">
            <span><?= h(t('Completed')) ?></span>
            <strong><?= $counts['Completed'] ?></strong>
            <small><?= count($savedPrescriptions) ?> Rx PDF<?= count($savedPrescriptions) === 1 ? '' : 's' ?> issued →</small>
          </a>
        </div>

        <div class="admin-connect-grid" style="margin-bottom:1.75rem;">
          <div class="admin-connect-card">
            <div>
              <span class="eyebrow" style="margin-bottom:0.4rem;">WhatsApp Setup</span>
              <h3><?= h($modeLabels[$waMode] ?? 'WhatsApp Messaging') ?></h3>
              <?php if ($isWaConfigured): ?>
                <p style="color:var(--success); font-weight:600;">✓ Active &amp; ready — confirmations, Rx PDFs &amp; feedback active.</p>
              <?php else: ?>
                <p>Configure Meta WhatsApp Cloud API (for live web hosting) or scan the local QR code.</p>
              <?php endif; ?>
            </div>
            <a href="admin.php?page=scanner" class="btn btn-outline btn-sm">Open WhatsApp Setup →</a>
          </div>

          <div class="admin-connect-card">
            <div>
              <span class="eyebrow" style="margin-bottom:0.4rem;">Rx Prescriptions</span>
              <h3><?= h(t('Treatment Categories')) ?> (<?= count($rxCategories) ?>)</h3>
              <p>Root Canal, Extraction, Disimpaction, Composite Restoration &amp; Braces/Aligner presets.</p>
            </div>
            <a href="admin.php?page=categories" class="btn btn-outline btn-sm">View Medicines →</a>
          </div>

          <div class="admin-connect-card">
            <div>
              <span class="eyebrow" style="margin-bottom:0.4rem;">2s Post-Rx Ratings</span>
              <h3><?= h(t('Patient Feedback')) ?> (<?= count($feedbackList) ?>)</h3>
              <p><?= !empty($feedbackList) ? 'Average score: ★ ' . h((string) $avgFeedbackRating) . ' / 5 from patient WhatsApp replies.' : 'Waiting for patient WhatsApp ratings.' ?></p>
            </div>
            <a href="admin.php?page=feedback" class="btn btn-outline btn-sm">Open Feedback →</a>
          </div>

          <div class="admin-connect-card">
            <div>
              <span class="eyebrow" style="margin-bottom:0.4rem;">Website Inbox</span>
              <h3><?= h(t('Contact Inquiries')) ?> (<?= count($messages) ?>)</h3>
              <p><?= !empty($messages) ? 'Latest from ' . h((string) ($messages[0]['full_name'] ?? 'Patient')) : 'No new website inquiries yet.' ?></p>
            </div>
            <a href="admin.php?page=inquiries" class="btn btn-outline btn-sm">Open Inquiries →</a>
          </div>
        </div>

        <div class="admin-panel-card">
          <div class="admin-panel-toolbar">
            <div class="admin-panel-title">
              <h2>Recent Appointments</h2>
              <span class="tag"><?= min(4, count($appointments)) ?> of <?= count($appointments) ?></span>
            </div>
            <a href="admin.php?page=appointments" class="btn btn-primary btn-sm">Manage All Appointments →</a>
          </div>
          <?php if ($driver === 'json' && getenv('RENDER') !== false && trim((string) getenv('RENDER')) !== ''): ?>
          <div class="alert" style="margin:0 1.4rem 1rem; background:var(--warning-soft); border:1px solid #ead8aa; color:#6b4d12; font-size:0.88rem;">
            <strong>Render Free Storage Notice:</strong> Appointments are currently saved in temporary container JSON (`Storage: JSON`), which resets when Render sleeps or redeploys. Add a free <strong>Render PostgreSQL</strong> database (`DATABASE_URL` in Render Environment) so all appointments stay saved permanently.
          </div>
        <?php endif; ?>

        <div class="admin-table-scroll">
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Ref</th>
                  <th>Patient</th>
                  <th>Treatment</th>
                  <th>Schedule</th>
                  <th>Status</th>
                  <th>Quick Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($appointments)): ?>
                  <tr>
                    <td colspan="6" style="text-align:center; padding:2rem; color:var(--muted);">No appointments yet. <a href="book.php" style="color:var(--primary); text-decoration:underline;">Create a booking</a>.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach (array_slice($appointments, 0, 4) as $appt): ?>
                    <?php
                      $ref = (string) ($appt['reference_code'] ?? '');
                      $waPhone = format_whatsapp_phone((string) ($appt['phone'] ?? ''), $countryCode);
                      $savedRx = $rxByRef[$ref] ?? null;
                      $defaultCatId = $savedRx['category_id'] ?? match_prescription_category_for_service((string) ($appt['service'] ?? ''));
                    ?>
                    <tr
                      data-appt-row
                      data-ref="<?= h($ref) ?>"
                      data-patient="<?= h((string) $appt['patient_name']) ?>"
                      data-phone="<?= h($waPhone) ?>"
                      data-service="<?= h((string) $appt['service']) ?>"
                      data-doctor="<?= h((string) $appt['doctor']) ?>"
                      data-status="<?= h((string) ($appt['status'] ?? 'Pending')) ?>"
                      data-default-cat="<?= h($defaultCatId) ?>"
                    >
                      <td><span class="admin-ref-code"><?= h($ref) ?></span></td>
                      <td><strong><?= h($appt['patient_name']) ?></strong><br /><small style="color:var(--muted);"><?= h($appt['phone']) ?></small></td>
                      <td><strong><?= h($appt['service']) ?></strong><br /><small style="color:var(--muted);"><?= h($appt['doctor']) ?></small></td>
                      <td><?= h($appt['preferred_date']) ?><br /><small style="color:var(--muted);"><?= h($appt['preferred_time']) ?></small></td>
                      <td><span class="status-badge status-<?= h($appt['status']) ?>"><?= h(t((string) $appt['status'])) ?></span></td>
                      <td>
                        <div class="admin-action-row">
                          <button type="button" class="btn btn-sm js-open-rx-modal" style="background:#0F3D3E; color:#ffffff; border-color:#0F3D3E;">
                            <?= $savedRx !== null ? 'Rx PDF ✓' : 'Rx PDF' ?>
                          </button>
                          <a href="admin.php?page=appointments&q=<?= h(rawurlencode($ref)) ?>" class="btn btn-outline btn-sm">Open →</a>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($currentAdminPage === 'scanner'): ?>
        <?php if ($lastWaSettingsResult !== null): ?>
          <div class="alert <?= !empty($lastWaSettingsResult['ok']) ? 'alert-success' : 'alert-error' ?>">
            <strong><?= !empty($lastWaSettingsResult['ok']) ? '✓ WhatsApp Updated' : '! Notice' ?></strong> —
            <?= h((string) ($lastWaSettingsResult['message'] ?? '')) ?>
          </div>
        <?php endif; ?>

        <?php
          $scheme = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (int) ($_SERVER['SERVER_PORT'] ?? 80) === 443) ? 'https' : 'http';
          $host = trim((string) ($_SERVER['HTTP_HOST'] ?? 'yourdomain.com')) ?: 'yourdomain.com';
          $scriptDir = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
          $webhookUrl = $scheme . '://' . $host . $scriptDir . '/whatsapp-webhook.php';
        ?>

        <!-- Live Hosting & WhatsApp Cloud API Settings -->
        <div class="admin-panel-card" style="margin-bottom:1.5rem;">
          <div class="admin-panel-toolbar">
            <div class="admin-panel-title">
              <h2>WhatsApp Provider Settings (Live Hosting &amp; Local)</h2>
            </div>
            <span class="tag"><?= h($modeLabels[$waMode] ?? $waMode) ?></span>
          </div>

          <form method="POST" action="admin.php" autocomplete="off" style="padding:1.25rem 1.4rem; display:grid; gap:1rem;">
            <input type="hidden" name="action" value="save_wa_settings" />
            <input type="hidden" name="return_page" value="scanner" />

            <div class="form-grid">
              <div class="form-field">
                <label for="waModeSelect">WhatsApp Sending Mode</label>
                <select id="waModeSelect" name="wa_mode" class="form-control">
                  <option value="api_key" <?= $waMode === 'api_key' ? 'selected' : '' ?>>Option 2: 24/7 Cloud Sending via WhatsApp API Key (Recommended for Live Hosting)</option>
                  <option value="meta_cloud" <?= $waMode === 'meta_cloud' ? 'selected' : '' ?>>Option 2B: Meta WhatsApp Cloud API (Official Free Tier)</option>
                  <option value="ultramsg" <?= $waMode === 'ultramsg' ? 'selected' : '' ?>>Option 2C: UltraMsg Cloud QR API</option>
                  <option value="twilio" <?= $waMode === 'twilio' ? 'selected' : '' ?>>Option 2D: Twilio WhatsApp API</option>
                  <option value="local_bridge" <?= $waMode === 'local_bridge' ? 'selected' : '' ?>>Option 1: WhatsApp QR Scanner Bridge (Local PC / Tunnel)</option>
                  <option value="web" <?= $waMode === 'web' ? 'selected' : '' ?>>Manual WhatsApp Web Link (No API)</option>
                </select>
              </div>

              <div class="form-field">
                <label for="waCountryCode">Default Country Code</label>
                <input type="text" id="waCountryCode" name="country_code" class="form-control" value="<?= h($countryCode) ?>" placeholder="91" maxlength="4" pattern="[0-9]{1,4}" title="Enter 1 to 4 digit country code, e.g. 91" />
              </div>
            </div>

            <details id="waSectionTunnel" <?= $waMode === 'local_bridge' ? 'open' : '' ?> style="padding:1rem 1.15rem; border-radius:12px; background:var(--bg); border:1px solid var(--border);">
              <summary style="cursor:pointer; font-size:0.9rem; font-weight:600; color:var(--primary);">Option 1: PC WhatsApp Tunnel URL (For Local PC QR Scanner)</summary>
              <div style="display:grid; gap:0.75rem; margin-top:0.85rem;">
                <p style="margin:0; font-size:0.84rem; color:var(--muted);">
                  On your clinic PC, double-click <code>whatsapp-service\start-tunnel.bat</code>, copy the <code>https://....trycloudflare.com</code> URL it prints, select <strong>Option 1: WhatsApp QR Scanner Bridge</strong> above, paste it below, and click Save. (Keep <code>http://127.0.0.1:3001</code> when using XAMPP locally.)
                </p>
                <div class="form-field">
                  <label for="bridgeUrlInput">PC WhatsApp Bridge / Tunnel URL</label>
                  <input type="url" id="bridgeUrlInput" name="bridge_url" class="form-control" value="<?= h($bridgeUrl) ?>" placeholder="https://xxxx.trycloudflare.com or http://127.0.0.1:3001" autocomplete="off" />
                </div>
              </div>
            </details>

            <details id="waSectionApiKey" <?= $waMode === 'api_key' ? 'open' : '' ?> style="padding:1rem 1.15rem; border-radius:12px; background:var(--bg); border:1px solid var(--border);">
              <summary style="cursor:pointer; font-size:0.9rem; font-weight:600; color:var(--primary);">Option 2: 24/7 Cloud Background Sending — WhatsApp API Key</summary>
              <div style="display:grid; gap:0.85rem; margin-top:0.85rem;">
                <p style="margin:0; font-size:0.84rem; color:var(--muted);">
                  Sends appointment confirmations and prescription PDFs <strong>24/7 in the background</strong> even when your PC is off. Paste your <strong>WhatsApp API Key</strong> and either your <strong>API Endpoint URL</strong> or <strong>Phone Number ID</strong> (Meta), then click Save.
                </p>
                <div class="form-grid">
                  <div class="form-field full">
                    <label for="whatsappApiKey">WhatsApp API Key</label>
                    <input type="password" id="whatsappApiKey" name="whatsapp_api_key" class="form-control" value="<?= h((string) ($waSettings['whatsapp_api_key'] ?? '')) ?>" placeholder="Paste your WhatsApp API key..." autocomplete="new-password" data-lpignore="true" />
                  </div>
                  <div class="form-field">
                    <label for="whatsappApiUrl">WhatsApp API Endpoint URL (REST Provider)</label>
                    <input type="url" id="whatsappApiUrl" name="whatsapp_api_url" class="form-control" value="<?= h((string) ($waSettings['whatsapp_api_url'] ?? '')) ?>" placeholder="https://api.your-provider.com/send" autocomplete="off" />
                  </div>
                  <div class="form-field">
                    <label for="whatsappPhoneId">Phone Number ID (Only if using Meta Cloud Key)</label>
                    <input type="text" id="whatsappPhoneId" name="whatsapp_phone_id" class="form-control" value="<?= h((string) ($waSettings['whatsapp_phone_id'] ?? '')) ?>" placeholder="e.g. 412345678901234" autocomplete="off" data-lpignore="true" />
                  </div>
                </div>
              </div>
            </details>

            <details id="waSectionMeta" <?= $waMode === 'meta_cloud' ? 'open' : '' ?> style="padding:1rem 1.15rem; border-radius:12px; background:var(--bg); border:1px solid var(--border);">
              <summary style="cursor:pointer; font-size:0.9rem; font-weight:600; color:var(--primary);">Option 2B: Meta WhatsApp Cloud API Credentials (Official Free Tier + Feedback Webhook)</summary>
              <div style="display:grid; gap:0.85rem; margin-top:0.85rem;">
                <p style="margin:0; font-size:0.84rem; color:var(--muted);">
                  Get your Phone Number ID and Permanent Access Token from <strong>Meta for Developers → WhatsApp → API Setup</strong>. Sends confirmations, Rx PDFs, and receives feedback automatically on any host.
                </p>
                <div class="form-grid">
                  <div class="form-field">
                    <label for="metaPhoneId">Meta Phone Number ID</label>
                    <input type="text" id="metaPhoneId" name="meta_phone_number_id" class="form-control" value="<?= h((string) ($waSettings['meta_phone_number_id'] ?? '')) ?>" placeholder="e.g. 412345678901234" autocomplete="off" data-lpignore="true" />
                  </div>
                  <div class="form-field">
                    <label for="metaVerifyToken">Webhook Verify Token (for Feedback Replies)</label>
                    <input type="text" id="metaVerifyToken" name="meta_verify_token" class="form-control" value="<?= h((string) ($waSettings['meta_verify_token'] ?? 'lumina_wa_verify_2026')) ?>" autocomplete="off" />
                  </div>
                  <div class="form-field full">
                    <label for="metaAccessToken">Meta Permanent Access Token</label>
                    <input type="password" id="metaAccessToken" name="meta_access_token" class="form-control" value="<?= h((string) ($waSettings['meta_access_token'] ?? '')) ?>" placeholder="EAA..." autocomplete="new-password" data-lpignore="true" />
                  </div>
                </div>
                <div style="font-size:0.82rem; color:var(--muted);">
                  <strong>Webhook Callback URL (paste in Meta App → WhatsApp → Configuration):</strong>
                  <code style="display:inline-block; margin-top:0.25rem; word-break:break-all;"><?= h($webhookUrl) ?></code>
                </div>
              </div>
            </details>

            <details id="waSectionAlt" <?= in_array($waMode, ['ultramsg', 'twilio'], true) ? 'open' : '' ?>>
              <summary style="cursor:pointer; font-size:0.88rem; font-weight:600; color:var(--primary);">Option 2C / 2D: UltraMsg &amp; Twilio Credentials</summary>
              <div class="form-grid" style="margin-top:0.85rem;">
                <div class="form-field">
                  <label for="ultramsgInstance">UltraMsg Instance ID</label>
                  <input type="text" id="ultramsgInstance" name="ultramsg_instance" class="form-control" value="<?= h((string) ($waSettings['ultramsg_instance'] ?? '')) ?>" autocomplete="off" />
                </div>
                <div class="form-field">
                  <label for="ultramsgToken">UltraMsg Token</label>
                  <input type="password" id="ultramsgToken" name="ultramsg_token" class="form-control" value="<?= h((string) ($waSettings['ultramsg_token'] ?? '')) ?>" autocomplete="new-password" data-lpignore="true" />
                </div>
                <div class="form-field">
                  <label for="twilioSid">Twilio Account SID</label>
                  <input type="text" id="twilioSid" name="twilio_sid" class="form-control" value="<?= h((string) ($waSettings['twilio_sid'] ?? '')) ?>" autocomplete="off" />
                </div>
                <div class="form-field">
                  <label for="twilioToken">Twilio Auth Token</label>
                  <input type="password" id="twilioToken" name="twilio_token" class="form-control" value="<?= h((string) ($waSettings['twilio_token'] ?? '')) ?>" autocomplete="new-password" data-lpignore="true" />
                </div>
                <div class="form-field">
                  <label for="twilioFrom">Twilio WhatsApp From</label>
                  <input type="text" id="twilioFrom" name="twilio_from" class="form-control" value="<?= h((string) ($waSettings['twilio_from'] ?? '')) ?>" placeholder="+14155238886" autocomplete="off" />
                </div>
              </div>
            </details>

            <div style="display:flex; flex-wrap:wrap; justify-content:flex-end; gap:0.65rem;">
              <button type="submit" class="btn btn-primary btn-sm">Save WhatsApp Settings</button>
            </div>
          </form>

          <form method="POST" action="admin.php" style="padding:0 1.4rem 1.25rem; display:flex; flex-wrap:wrap; gap:0.6rem; align-items:center; border-top:1px solid var(--border); padding-top:1rem;">
            <input type="hidden" name="action" value="test_wa_message" />
            <input type="hidden" name="return_page" value="scanner" />
            <label for="testWaPhone" style="font-size:0.86rem; font-weight:600;">Test Active Provider:</label>
            <input type="tel" id="testWaPhone" name="test_phone" class="form-control" style="max-width:240px;" placeholder="Enter phone e.g. 9322159403" required />
            <button type="submit" class="btn btn-outline btn-sm">Send Test WhatsApp</button>
          </form>
        </div>

        <?php if ($waMode === 'local_bridge'): ?>
        <!-- WhatsApp QR Scanner -->
        <div id="waScannerPanel" class="admin-scanner-card" style="margin-bottom:1.5rem;">
          <div class="admin-scanner-head">
            <div>
              <h2><?= h(t('Connect WhatsApp Account')) ?></h2>
              <p>Scan once with WhatsApp on your phone to send confirmations &amp; prescription PDFs automatically.</p>
            </div>
            <a href="admin.php?page=appointments" class="btn btn-outline btn-sm">Go to Appointments →</a>
          </div>

          <div id="waLiveStatusBox" style="padding:1.15rem; border-radius:12px; background:var(--bg); border:1px solid var(--border); display:flex; flex-wrap:wrap; align-items:center; gap:1.5rem;">
          <?php if ($bridgeStatus !== null && $bridgeStatus['status'] === 'ready'): ?>
            <div style="flex:1; min-width:240px; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:1rem;">
              <div style="color:var(--success); font-weight:600;">
                ✓ Clinic WhatsApp connected<?= $bridgeStatus['phone'] ? ' (+' . h($bridgeStatus['phone']) . ')' : '' ?>. Appointment confirmations and prescription PDFs are sent automatically.
              </div>
              <button type="button" id="waLogoutBtn" class="btn btn-outline btn-sm">Disconnect / Switch Account</button>
            </div>
          <?php elseif ($bridgeStatus !== null && $bridgeStatus['running'] && $bridgeStatus['qrDataUrl'] !== ''): ?>
            <img id="waLiveQrImg" src="<?= h($bridgeStatus['qrDataUrl']) ?>" alt="Scan WhatsApp QR Code" style="width:240px; height:240px; padding:12px; background:#ffffff; border:1px solid var(--border); border-radius:12px;" />
            <div style="flex:1; min-width:220px;">
              <strong style="display:block; margin-bottom:0.45rem;">Scan with WhatsApp → Linked Devices</strong>
              <ol style="margin:0 0 0.85rem; padding-left:1.2rem; font-size:0.9rem; color:var(--muted); line-height:1.6;">
                <li>Open <strong>WhatsApp</strong> on your phone</li>
                <li>Tap <strong>Menu (⋮)</strong> or <strong>Settings</strong> → <strong>Linked Devices</strong></li>
                <li>Tap <strong>Link a Device</strong> and point your camera at this QR code</li>
              </ol>
              <button type="button" id="waRefreshQrBtn" class="btn btn-outline btn-sm">Refresh QR Code</button>
            </div>
          <?php elseif ($bridgeStatus !== null && !empty($bridgeStatus['startError'])): ?>
            <div style="flex:1; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:0.75rem;">
              <span style="color:var(--danger); font-size:0.92rem;">
                <?= h((string) $bridgeStatus['startError']) ?>
              </span>
              <button type="button" id="waRefreshQrBtn" class="btn btn-outline btn-sm">Retry Scanner</button>
            </div>
          <?php else: ?>
            <div style="width:240px; height:240px; border-radius:12px; background:#ffffff; border:1px dashed var(--border); display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center; padding:1rem; color:var(--muted); font-size:0.88rem;">
              <div class="wa-spinner" style="width:32px; height:32px; border:3px solid var(--border); border-top-color:var(--primary); border-radius:50%; animation:spin 0.9s linear infinite; margin-bottom:0.75rem;"></div>
              <strong>Loading QR Scanner...</strong>
              <span style="margin-top:0.25rem; font-size:0.8rem;">Preparing WhatsApp Web link</span>
            </div>
            <div style="flex:1; min-width:220px;">
              <strong style="display:block; margin-bottom:0.45rem;">Starting WhatsApp QR Scanner</strong>
              <p style="margin:0 0 0.85rem; font-size:0.9rem; color:var(--muted);">Generating a fresh QR code automatically. This usually takes 3–8 seconds.</p>
              <button type="button" id="waRefreshQrBtn" class="btn btn-outline btn-sm">Generate Fresh QR</button>
            </div>
          <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>
      <?php endif; ?>

      <?php if ($lastPrescriptionResult !== null): ?>
        <?php
          $rxWa = $lastPrescriptionResult['wa_result'] ?? null;
          $rxOk = !empty($lastPrescriptionResult['pdf_ok']) && ($rxWa === null || !empty($rxWa['ok']));
        ?>
        <div class="alert <?= $rxOk ? 'alert-success' : 'alert-error' ?>" style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:1rem;">
          <div style="flex:1; min-width:260px;">
            <strong>Digital Prescription PDF (<?= h($lastPrescriptionResult['rx_id']) ?>)</strong> —
            <?= h($lastPrescriptionResult['patient_name']) ?> · <?= h($lastPrescriptionResult['category_name']) ?>
            (<?= (int) $lastPrescriptionResult['medicine_count'] ?> medicine<?= (int) $lastPrescriptionResult['medicine_count'] === 1 ? '' : 's' ?>)
            <?php if ($rxWa !== null): ?>
              <div style="margin-top:0.35rem; font-weight:600;">
                <?= !empty($rxWa['ok']) ? '✓' : '!' ?> <?= h($rxWa['provider']) ?>: <?= h($rxWa['detail']) ?>
              </div>
            <?php elseif (!empty($lastPrescriptionResult['pdf_ok'])): ?>
              <div style="margin-top:0.35rem; font-weight:600;">
                ✓ Prescription PDF generated and saved. You can preview or forward it to WhatsApp (+<?= h($lastPrescriptionResult['phone_formatted']) ?>).
              </div>
            <?php else: ?>
              <div style="margin-top:0.35rem; font-weight:600;">
                ! <?= h((string) ($lastPrescriptionResult['pdf_detail'] ?? 'Failed to generate PDF.')) ?>
              </div>
            <?php endif; ?>
          </div>
          <div style="display:flex; flex-wrap:wrap; gap:0.5rem;">
            <?php if (!empty($lastPrescriptionResult['pdf_ok'])): ?>
              <a href="<?= h($lastPrescriptionResult['pdf_url']) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">
                View / Download PDF
              </a>
              <?php if ($rxWa === null || empty($rxWa['ok'])): ?>
                <form method="POST" action="admin.php" style="display:inline;">
                  <input type="hidden" name="action" value="resend_rx_pdf" />
                  <input type="hidden" name="return_page" value="<?= h($currentAdminPage) ?>" />
                  <input type="hidden" name="reference_code" value="<?= h($lastPrescriptionResult['reference_code']) ?>" />
                  <button type="submit" class="btn btn-primary btn-sm">Send PDF to WhatsApp</button>
                </form>
              <?php else: ?>
                <a href="admin.php?page=feedback" class="btn btn-outline btn-sm">View Feedback →</a>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($lastCompletedPrompt !== null): ?>
        <div class="alert alert-success" style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:1rem;">
          <div>
            <strong>Treatment Completed (<?= h($lastCompletedPrompt['reference_code']) ?>)</strong> —
            <?= h($lastCompletedPrompt['patient_name']) ?> (<?= h($lastCompletedPrompt['service']) ?>). Create their digital medicine prescription PDF and send directly on WhatsApp.
          </div>
          <button
            type="button"
            class="btn btn-primary btn-sm js-open-rx-by-ref"
            data-ref="<?= h($lastCompletedPrompt['reference_code']) ?>"
          >
            Create &amp; Send Rx PDF
          </button>
        </div>
      <?php endif; ?>

      <?php if ($lastConfirmedWhatsapp !== null): ?>
        <?php $apiRes = $lastConfirmedWhatsapp['api_result'] ?? null; ?>
        <div class="alert <?= ($apiRes !== null && !$apiRes['ok']) ? 'alert-error' : 'alert-success' ?>" style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:1rem;">
          <div style="flex:1; min-width:260px;">
            <strong>Appointment Confirmed (<?= h($lastConfirmedWhatsapp['reference_code']) ?>)</strong> —
            <?= h($lastConfirmedWhatsapp['patient_name']) ?> is confirmed for
            <strong><?= h($lastConfirmedWhatsapp['preferred_date']) ?> at <?= h($lastConfirmedWhatsapp['preferred_time']) ?></strong>
            (WhatsApp: +<?= h($lastConfirmedWhatsapp['phone_formatted']) ?> · <?= h($supportedLanguages[$lastConfirmedWhatsapp['lang'] ?? 'en'] ?? 'English') ?>).

            <?php if ($apiRes !== null): ?>
              <div style="margin-top:0.35rem; font-weight:600;">
                <?= $apiRes['ok'] ? '✓' : '!' ?> <?= h($apiRes['provider']) ?>: <?= h($apiRes['detail']) ?>
              </div>
            <?php endif; ?>

            <details style="margin-top:0.45rem; font-size:0.84rem;">
              <summary style="cursor:pointer; font-weight:600;">Preview WhatsApp message</summary>
              <pre style="white-space:pre-wrap; margin:0.5rem 0 0; padding:0.75rem; background:#ffffff; border-radius:8px; border:1px solid #cce3d8; color:var(--ink); font-family:inherit;"><?= h($lastConfirmedWhatsapp['message']) ?></pre>
            </details>
          </div>
          <div style="display:flex; flex-wrap:wrap; gap:0.5rem;">
            <?php if ($apiRes === null || !$apiRes['ok']): ?>
              <a href="admin.php?page=scanner" class="btn btn-primary btn-sm">
                Configure WhatsApp Setup
              </a>
              <?php if (!empty($lastConfirmedWhatsapp['web_url'])): ?>
                <a href="<?= h($lastConfirmedWhatsapp['web_url']) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">
                  Manual Fallback: WhatsApp Web
                </a>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($lastCategoryResult !== null): ?>
        <div class="alert <?= !empty($lastCategoryResult['ok']) ? 'alert-success' : 'alert-error' ?>">
          <strong><?= !empty($lastCategoryResult['ok']) ? '✓ Category Updated' : '! Update Failed' ?></strong> —
          <?= h((string) ($lastCategoryResult['message'] ?? '')) ?>
        </div>
      <?php endif; ?>

      <?php if ($lastDeleteResult !== null): ?>
        <div class="alert <?= !empty($lastDeleteResult['ok']) ? 'alert-success' : 'alert-error' ?>">
          <strong><?= !empty($lastDeleteResult['ok']) ? '✓ Appointment Deleted' : '! Delete Failed' ?></strong> —
          <?= h((string) ($lastDeleteResult['message'] ?? '')) ?>
        </div>
      <?php endif; ?>

      <?php if ($currentAdminPage === 'appointments'): ?>
      <div id="appointmentsPanel" class="admin-panel-card">
        <div class="admin-panel-toolbar">
          <div class="admin-panel-title">
            <h2><?= h(t('Appointment Requests')) ?></h2>
            <span class="tag"><?= count($appointments) ?></span>
          </div>
          <div class="admin-toolbar-controls">
            <div class="admin-filter-pills" id="adminStatusFilters" data-initial-filter="<?= h($initialFilter) ?>">
              <button type="button" class="admin-filter-pill <?= $initialFilter === 'all' ? 'is-active' : '' ?>" data-status-filter="all"><?= h(t('All')) ?> (<?= $counts['Total'] ?>)</button>
              <button type="button" class="admin-filter-pill <?= $initialFilter === 'Pending' ? 'is-active' : '' ?>" data-status-filter="Pending"><?= h(t('Pending')) ?> (<?= $counts['Pending'] ?>)</button>
              <button type="button" class="admin-filter-pill <?= $initialFilter === 'Confirmed' ? 'is-active' : '' ?>" data-status-filter="Confirmed"><?= h(t('Confirmed')) ?> (<?= $counts['Confirmed'] ?>)</button>
              <button type="button" class="admin-filter-pill <?= $initialFilter === 'Completed' ? 'is-active' : '' ?>" data-status-filter="Completed"><?= h(t('Completed')) ?> (<?= $counts['Completed'] ?>)</button>
            </div>
            <input
              type="search"
              id="adminApptSearch"
              class="admin-search-input"
              value="<?= h($initialQuery) ?>"
              placeholder="Search patient, phone, ref..."
              aria-label="Search appointments"
            />
          </div>
        </div>

        <?php if ($driver === 'json' && getenv('RENDER') !== false && trim((string) getenv('RENDER')) !== ''): ?>
          <div class="alert" style="margin:0 1.4rem 1rem; background:var(--warning-soft); border:1px solid #ead8aa; color:#6b4d12; font-size:0.88rem;">
            <strong>Render Free Storage Notice:</strong> Appointments are currently saved in temporary container JSON (`Storage: JSON`), which resets when Render sleeps or redeploys. Add a free <strong>Render PostgreSQL</strong> database (`DATABASE_URL` in Render Environment) so all appointments stay saved permanently.
          </div>
        <?php endif; ?>

        <div class="admin-table-scroll">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Ref</th>
                <th>Patient</th>
                <th>Treatment &amp; Doctor</th>
                <th>Schedule</th>
                <th>Status</th>
                <th>Actions &amp; Rx PDF</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($appointments)): ?>
                <tr>
                  <td colspan="6" style="text-align:center; padding:2.5rem; color:var(--muted);">
                    No appointments yet. <a href="book.php" style="color:var(--primary); text-decoration:underline;">Create a test booking</a> to see it appear here.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($appointments as $appt): ?>
                  <?php
                    $ref = (string) ($appt['reference_code'] ?? '');
                    $cleanRefId = preg_replace('/[^A-Za-z0-9_-]/', '', $ref);
                    $formId = 'appt-form-' . $cleanRefId;
                    $deleteFormId = 'appt-delete-' . $cleanRefId;
                    $waPhone = format_whatsapp_phone((string) ($appt['phone'] ?? ''), $countryCode);
                    $apptLang = normalize_appointment_lang((string) ($appt['preferred_lang'] ?? ''));
                    $rowSelectedLang = $apptLang !== 'en' ? $apptLang : $siteLang;
                    $waUrl = build_appointment_whatsapp_url($appt, $clinic, $countryCode, $waMode === 'desktop' ? 'desktop' : 'web', $rowSelectedLang);
                    $currentSlot = (string) ($appt['preferred_time'] ?? '');
                    $slotChoices = in_array($currentSlot, $timeSlots, true) || $currentSlot === ''
                        ? $timeSlots
                        : array_merge([$currentSlot], $timeSlots);
                    $savedRx = $rxByRef[$ref] ?? null;
                    $defaultCatId = $savedRx['category_id'] ?? match_prescription_category_for_service((string) ($appt['service'] ?? ''));
                    $nameParts = preg_split('/\s+/', trim((string) ($appt['patient_name'] ?? 'P'))) ?: ['P'];
                    $initials = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));
                  ?>
                  <tr
                    data-appt-row
                    data-ref="<?= h($ref) ?>"
                    data-patient="<?= h((string) $appt['patient_name']) ?>"
                    data-phone="<?= h($waPhone) ?>"
                    data-service="<?= h((string) $appt['service']) ?>"
                    data-doctor="<?= h((string) $appt['doctor']) ?>"
                    data-status="<?= h((string) ($appt['status'] ?? 'Pending')) ?>"
                    data-lang="<?= h($rowSelectedLang) ?>"
                    data-default-cat="<?= h($defaultCatId) ?>"
                    data-clinic-name="<?= h($clinic['name']) ?>"
                    data-clinic-address="<?= h($clinic['address'] . ', ' . $clinic['city_state']) ?>"
                    data-clinic-phone="<?= h($clinic['phone']) ?>"
                  >
                    <td><span class="admin-ref-code"><?= h($ref) ?></span></td>
                    <td>
                      <div class="admin-patient-cell">
                        <span class="admin-avatar" aria-hidden="true"><?= h($initials) ?></span>
                        <div>
                          <strong><?= h($appt['patient_name']) ?></strong><br />
                          <small><?= h($appt['phone']) ?> · <?= h($appt['email']) ?></small><br />
                          <small style="color:var(--muted);"><?= h($appt['visit_type']) ?><?= !empty($appt['gender']) ? ' · ' . h(t((string) $appt['gender'])) : '' ?></small>
                        </div>
                      </div>
                    </td>
                    <td>
                      <strong><?= h($appt['service']) ?></strong><br />
                      <small style="color:var(--muted);"><?= h($appt['doctor']) ?></small>
                      <?php if (!empty($appt['notes'])): ?>
                        <br /><small style="color:var(--muted);">Note: <?= h($appt['notes']) ?></small>
                      <?php endif; ?>
                    </td>
                    <td>
                      <div style="display:grid; gap:0.4rem; width:148px;">
                        <input
                          type="date"
                          name="preferred_date"
                          form="<?= h($formId) ?>"
                          value="<?= h((string) $appt['preferred_date']) ?>"
                          class="form-control js-appt-date"
                        />
                        <select
                          name="preferred_time"
                          form="<?= h($formId) ?>"
                          class="form-control js-appt-time"
                        >
                          <?php foreach ($slotChoices as $slot): ?>
                            <option value="<?= h($slot) ?>" <?= $currentSlot === $slot ? 'selected' : '' ?>><?= h($slot) ?></option>
                          <?php endforeach; ?>
                        </select>
                      </div>
                    </td>
                    <td><span class="status-badge status-<?= h($appt['status']) ?>"><?= h(t((string) $appt['status'])) ?></span></td>
                    <td>
                      <form id="<?= h($formId) ?>" method="POST" action="admin.php" class="js-appt-form admin-action-stack">
                        <input type="hidden" name="action" value="update_status" />
                        <input type="hidden" name="return_page" value="<?= h($currentAdminPage) ?>" />
                        <input type="hidden" name="reference_code" value="<?= h($ref) ?>" />
                        <input type="hidden" name="default_row_lang" value="<?= h($rowSelectedLang) ?>" />
                        <div class="admin-action-row-status">
                          <select name="status" class="form-control js-appt-status">
                            <?php foreach (['Pending', 'Confirmed', 'Completed', 'Cancelled'] as $st): ?>
                              <option value="<?= h($st) ?>" <?= ($appt['status'] ?? '') === $st ? 'selected' : '' ?>><?= h(t($st)) ?></option>
                            <?php endforeach; ?>
                          </select>
                          <select name="preferred_lang" class="form-control js-appt-lang" title="<?= h(t('WhatsApp Language')) ?>" style="width:auto; min-width:86px; padding-left:0.45rem; padding-right:0.45rem;">
                            <?php foreach ($supportedLanguages as $lCode => $lLabel): ?>
                              <option value="<?= h($lCode) ?>" <?= $rowSelectedLang === $lCode ? 'selected' : '' ?>><?= h($lLabel) ?></option>
                            <?php endforeach; ?>
                          </select>
                          <button type="submit" class="btn btn-primary btn-sm"><?= h(t('Save')) ?></button>
                        </div>

                        <div class="admin-action-row">
                          <?php if (($appt['status'] ?? '') !== 'Confirmed' && ($appt['status'] ?? '') !== 'Completed' && $waPhone !== ''): ?>
                            <button
                              type="submit"
                              name="quick_confirm"
                              value="1"
                              class="btn btn-sm js-confirm-wa-btn"
                              style="background:#1a8f4c; color:#ffffff; border-color:#1a8f4c;"
                              title="Confirm appointment and send WhatsApp message in background"
                            >
                              <?= h(t('Confirm')) ?>
                            </button>
                          <?php elseif (($appt['status'] ?? '') === 'Confirmed' && $waPhone !== ''): ?>
                            <button
                              type="submit"
                              name="resend_whatsapp"
                              value="1"
                              class="btn btn-sm"
                              style="background:#e6f6ec; color:#156e3a; border-color:#9ed8b6;"
                              title="Send updated date & time to patient WhatsApp in background"
                            >
                              <?= h(t('WhatsApp')) ?>
                            </button>
                          <?php endif; ?>

                          <button
                            type="button"
                            class="btn btn-sm js-open-rx-modal"
                            style="<?= ($appt['status'] ?? '') === 'Completed'
                              ? 'background:#0F3D3E; color:#ffffff; border-color:#0F3D3E;'
                              : 'background:#f4efe6; color:#0F3D3E; border-color:#d4cbb8;' ?>"
                            title="Select treatment category & medicines, generate PDF, and send on WhatsApp"
                          >
                            <?php if ($savedRx !== null): ?>
                              <span><?= h(t('Rx PDF')) ?></span><span aria-hidden="true">✓</span>
                            <?php else: ?>
                              <span><?= h(t('Rx PDF')) ?></span>
                            <?php endif; ?>
                          </button>

                          <?php
                            $rowPdfPath = (string) ($savedRx['pdf_path'] ?? '');
                            if ($savedRx !== null && ($rowPdfPath === '' || !is_file($rowPdfPath)) && !empty($savedRx['pdf_filename'])) {
                                $portableRowPdf = PRESCRIPTIONS_DIR . DIRECTORY_SEPARATOR . basename((string) $savedRx['pdf_filename']);
                                if (is_file($portableRowPdf)) {
                                    $rowPdfPath = $portableRowPdf;
                                }
                            }
                          ?>
                          <?php if ($savedRx !== null && $rowPdfPath !== '' && is_file($rowPdfPath)): ?>
                            <a
                              href="prescription.php?ref=<?= h(rawurlencode($ref)) ?>"
                              target="_blank"
                              rel="noopener"
                              class="btn btn-outline btn-sm"
                              title="Open generated prescription PDF"
                            >
                              <?= h(t('View PDF')) ?>
                            </a>
                          <?php endif; ?>

                          <button
                            type="submit"
                            form="<?= h($deleteFormId) ?>"
                            class="btn btn-sm"
                            style="background:var(--danger-soft); color:var(--danger); border-color:#ecc2c2;"
                            title="Delete this appointment"
                            onclick="return confirm('Delete appointment <?= h(addslashes($ref)) ?> for <?= h(addslashes((string) $appt['patient_name'])) ?>?');"
                          >
                            <?= h(t('Delete')) ?>
                          </button>
                        </div>
                      </form>
                      <form id="<?= h($deleteFormId) ?>" method="POST" action="admin.php" style="display:none;">
                        <input type="hidden" name="action" value="delete_appointment" />
                        <input type="hidden" name="return_page" value="<?= h($currentAdminPage) ?>" />
                        <input type="hidden" name="reference_code" value="<?= h($ref) ?>" />
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($currentAdminPage === 'categories'): ?>
      <div id="categoriesPanel" class="admin-panel-card">
        <div class="admin-panel-toolbar">
          <div class="admin-panel-title">
            <h2><?= h(t('Treatment Categories & Preset Medicines')) ?></h2>
            <span class="tag"><?= count($rxCategories) ?></span>
          </div>
          <a href="admin.php?page=appointments" class="btn btn-primary btn-sm">Open Appointments to Send Rx →</a>
        </div>
        <div class="admin-categories-detailed">
          <?php foreach ($rxCategories as $cat): ?>
            <article class="admin-cat-detail-card">
              <div class="admin-cat-detail-head">
                <div style="flex:1; min-width:240px;">
                  <h3><?= h($cat['name']) ?></h3>
                  <p><?= h($cat['care_advice']) ?></p>
                </div>
                <div style="display:flex; align-items:center; gap:0.55rem; flex-shrink:0;">
                  <span class="tag"><?= count($cat['medicines']) ?> preset medicines</span>
                  <button
                    type="button"
                    class="btn btn-outline btn-sm js-edit-category-btn"
                    data-cat-id="<?= h($cat['id']) ?>"
                  >
                    ✎ Edit
                  </button>
                </div>
              </div>
              <ul class="admin-cat-med-list">
                <?php foreach ($cat['medicines'] as $m): ?>
                  <li>
                    <strong><?= h($m['name']) ?></strong>
                    <span><?= h($m['dosage']) ?> · <?= h($m['timing']) ?> · <?= h($m['duration']) ?></span>
                  </li>
                <?php endforeach; ?>
              </ul>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($currentAdminPage === 'feedback'): ?>
      <div class="admin-panel-card" style="margin-bottom:1.25rem;">
        <div class="admin-panel-toolbar" style="margin-bottom:0.85rem;">
          <div class="admin-panel-title">
            <h2>Google Maps Reviews Sync (<?= h($clinic['name']) ?>)</h2>
            <?php if (!empty($googlePlace['rating']) && !empty($googlePlace['user_ratings_total'])): ?>
              <span class="tag" style="background:#e6f4ea; color:#137333;">
                G ★ <?= h(number_format((float) $googlePlace['rating'], 1)) ?> / 5 (<?= number_format((int) $googlePlace['user_ratings_total']) ?> Google Reviews)
              </span>
            <?php endif; ?>
          </div>
          <a href="<?= h(get_google_maps_clinic_url($googleSettings, $googlePlace)) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Open Google Maps →</a>
        </div>

        <?php if ($lastGoogleSyncResult !== null): ?>
          <div class="alert <?= !empty($lastGoogleSyncResult['ok']) ? 'alert-success' : 'alert-error' ?>" style="margin-bottom:1rem;">
            <?= !empty($lastGoogleSyncResult['ok']) ? '✓' : '!' ?> <?= h((string) ($lastGoogleSyncResult['message'] ?? '')) ?>
          </div>
        <?php endif; ?>

        <form method="POST" action="admin.php" class="form-grid" style="margin-bottom:1.25rem;">
          <input type="hidden" name="action" value="save_and_sync_google_reviews" />
          <input type="hidden" name="return_page" value="feedback" />

          <div class="form-field">
            <label for="google_api_key">Google Places API Key (Auto-Fetch Live Google Maps Reviews)</label>
            <input type="password" id="google_api_key" name="google_api_key" class="form-control" value="<?= h((string) ($googleSettings['api_key'] ?? '')) ?>" placeholder="Paste Google Cloud Places API key..." autocomplete="off" />
          </div>

          <div class="form-field">
            <label for="google_place_id">Google Place ID (Optional — Auto-Detected if Blank)</label>
            <input type="text" id="google_place_id" name="google_place_id" class="form-control" value="<?= h((string) ($googleSettings['place_id'] ?? '')) ?>" placeholder="e.g. ChIJ... (leave empty to auto-find clinic)" />
          </div>

          <div class="form-field">
            <label for="google_search_query">Clinic Search Query on Google Maps</label>
            <input type="text" id="google_search_query" name="google_search_query" class="form-control" value="<?= h((string) ($googleSettings['search_query'] ?? '')) ?>" />
          </div>

          <div class="form-field">
            <label for="google_maps_url">Google Maps Listing URL</label>
            <input type="url" id="google_maps_url" name="google_maps_url" class="form-control" value="<?= h((string) ($googleSettings['maps_url'] ?? '')) ?>" />
          </div>

          <div class="form-field full" style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:0.75rem;">
            <small style="color:var(--muted);">
              <?= !empty($googlePlace['synced_at']) ? 'Last synced from Google: ' . h((string) $googlePlace['synced_at']) : 'Enter a Google Places API Key to pull live reviews directly from Google Maps, or add reviews manually below.' ?>
            </small>
            <button type="submit" class="btn btn-primary btn-sm">Save &amp; Sync Google Maps Reviews</button>
          </div>
        </form>

        <details style="background:var(--bg); border:1px solid var(--border); border-radius:var(--radius-sm); padding:0.85rem 1rem;">
          <summary style="cursor:pointer; font-weight:700; color:var(--primary); font-size:0.92rem;">+ Add / Import a Google Maps Review Manually (No API Key Needed)</summary>
          <form method="POST" action="admin.php" class="form-grid" style="margin-top:0.9rem;">
            <input type="hidden" name="action" value="add_google_review" />
            <input type="hidden" name="return_page" value="feedback" />
            <div class="form-field">
              <label for="google_reviewer_name">Reviewer Name *</label>
              <input type="text" id="google_reviewer_name" name="google_reviewer_name" class="form-control" required placeholder="e.g. Rajesh Patel" />
            </div>
            <div class="form-field">
              <label for="google_review_rating">Google Star Rating *</label>
              <select id="google_review_rating" name="google_review_rating" class="form-control">
                <option value="5">5 Stars (★★★★★)</option>
                <option value="4">4 Stars (★★★★☆)</option>
                <option value="3">3 Stars (★★★☆☆)</option>
                <option value="2">2 Stars (★★☆☆☆)</option>
                <option value="1">1 Star (★☆☆☆☆)</option>
              </select>
            </div>
            <div class="form-field full">
              <label for="google_review_comment">Review Text from Google Maps *</label>
              <textarea id="google_review_comment" name="google_review_comment" rows="2" class="form-control" required placeholder="Paste the patient's review from your Google Maps listing..."></textarea>
            </div>
            <div class="form-field full" style="display:flex; justify-content:flex-end;">
              <button type="submit" class="btn btn-primary btn-sm">Add Google Review to Website</button>
            </div>
          </form>
        </details>
      </div>

      <div id="feedbackPanel" class="admin-panel-card">
        <div class="admin-panel-toolbar">
          <div class="admin-panel-title">
            <h2><?= h(t('Patient Feedback & Ratings')) ?></h2>
            <span id="feedbackPanelCount" class="tag"><?= count($feedbackList) ?></span>
            <span id="feedbackAvgTag" class="tag" style="background:var(--gold-soft); color:var(--warning); <?= empty($feedbackList) ? 'display:none;' : '' ?>">★ <?= h((string) $avgFeedbackRating) ?> / 5</span>
          </div>
          <a href="admin.php?page=appointments" class="btn btn-outline btn-sm">View Appointments →</a>
        </div>
        <div id="feedbackPanelBody">
        <?php if (empty($feedbackList)): ?>
          <div style="text-align:center; padding:2.25rem; color:var(--muted);"><?= h(t('No patient feedback received yet.')) ?></div>
        <?php else: ?>
          <div class="admin-inquiries-grid">
            <?php foreach ($feedbackList as $fb): ?>
              <?php
                $r = max(1, min(5, (int) ($fb['rating'] ?? 5)));
                $fbSource = (string) ($fb['source'] ?? 'whatsapp');
                $isGoogleFb = ($fbSource === 'google_maps');
                $isApiCachedGoogle = str_starts_with((string) ($fb['id'] ?? ''), 'gm_');
              ?>
              <article class="admin-inquiry-card">
                <div class="admin-inquiry-top">
                  <div>
                    <strong><?= h((string) ($fb['patient_name'] ?? 'Patient')) ?></strong><br />
                    <small style="color:var(--muted);">
                      <?= !empty($fb['reference_code']) ? h((string) $fb['reference_code']) . ' · ' : '' ?>
                      <?= !empty($fb['category_name']) ? h((string) $fb['category_name']) : ($isGoogleFb ? 'Google Maps Review' : '') ?>
                    </small>
                  </div>
                  <div style="display:flex; align-items:center; gap:0.45rem; flex-shrink:0;">
                    <span class="tag" style="background:<?= $isGoogleFb ? '#e8f0fe' : 'var(--gold-soft)' ?>; color:<?= $isGoogleFb ? '#1967d2' : 'var(--warning)' ?>;">
                      <?= $isGoogleFb ? 'G ' : '' ?><?= str_repeat('★', $r) . str_repeat('☆', 5 - $r) ?> (<?= $r ?>/5)
                    </span>
                    <?php if (!$isApiCachedGoogle): ?>
                      <form method="POST" action="admin.php" style="display:inline;" onsubmit="return confirm('Delete this rating/review from <?= h(addslashes((string) ($fb['patient_name'] ?? 'Patient'))) ?>? It will also be removed from the homepage.');">
                        <input type="hidden" name="action" value="delete_feedback" />
                        <input type="hidden" name="return_page" value="feedback" />
                        <input type="hidden" name="feedback_id" value="<?= h((string) ($fb['id'] ?? '')) ?>" />
                        <button type="submit" class="btn btn-sm" style="background:var(--danger-soft); color:var(--danger); border:1px solid #ecc2c2; padding:0.25rem 0.65rem; font-size:0.76rem; border-radius:999px;" title="Delete rating and review">
                          Delete
                        </button>
                      </form>
                    <?php endif; ?>
                  </div>
                </div>
                <?php if (!empty($fb['comment'])): ?>
                  <p><?= h((string) $fb['comment']) ?></p>
                <?php endif; ?>
                <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:0.5rem; margin-top:0.75rem;">
                  <small style="color:var(--muted);">
                    <?= $isGoogleFb ? 'Via Google Maps' : 'Via WhatsApp' ?> ·
                    <?= h((string) ($fb['relative_time'] ?? $fb['created_at'] ?? '')) ?>
                  </small>
                  <div style="display:flex; flex-wrap:wrap; gap:0.45rem;">
                    <?php if (!$isGoogleFb && !empty($fb['phone'])): ?>
                      <form method="POST" action="admin.php" style="display:inline;">
                        <input type="hidden" name="action" value="send_google_review_invite" />
                        <input type="hidden" name="return_page" value="feedback" />
                        <input type="hidden" name="patient_name" value="<?= h((string) ($fb['patient_name'] ?? 'Patient')) ?>" />
                        <input type="hidden" name="rating" value="<?= $r ?>" />
                        <input type="hidden" name="phone" value="<?= h((string) ($fb['phone'] ?? '')) ?>" />
                        <button type="submit" class="btn btn-outline btn-sm" title="Send 1-tap Google Maps review link on WhatsApp">
                          Send Google Maps Link
                        </button>
                      </form>
                    <?php endif; ?>
                    <?php if (!empty($fb['reference_code']) && !str_starts_with((string) $fb['reference_code'], 'GMAPS-')): ?>
                      <a href="admin.php?page=appointments&q=<?= h(rawurlencode((string) $fb['reference_code'])) ?>" class="btn btn-outline btn-sm">Open Appointment →</a>
                    <?php endif; ?>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>

      <?php if ($currentAdminPage === 'inquiries'): ?>
      <div id="inquiriesPanel" class="admin-panel-card">
        <div class="admin-panel-toolbar">
          <div class="admin-panel-title">
            <h2><?= h(t('Contact Inquiries')) ?></h2>
            <span class="tag"><?= count($messages) ?></span>
          </div>
          <a href="book.php" class="btn btn-primary btn-sm">+ Book Appointment →</a>
        </div>
        <?php if (empty($messages)): ?>
          <div style="text-align:center; padding:2.25rem; color:var(--muted);">No contact messages yet.</div>
        <?php else: ?>
          <div class="admin-inquiries-grid">
            <?php foreach ($messages as $msg): ?>
              <article class="admin-inquiry-card">
                <div class="admin-inquiry-top">
                  <div>
                    <strong><?= h($msg['full_name']) ?></strong><br />
                    <small style="color:var(--muted);"><?= h($msg['email']) ?><?= $msg['phone'] ? ' · ' . h($msg['phone']) : '' ?></small>
                  </div>
                  <span class="tag"><?= h($msg['subject']) ?></span>
                </div>
                <p><?= h($msg['message']) ?></p>
                <small style="display:block; margin-top:0.65rem; color:var(--muted);"><?= h($msg['created_at']) ?></small>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
      <?php endif; ?>
        </div><!-- /.admin-main -->
      </div><!-- /.admin-shell -->

      <!-- Digital Prescription PDF Composer Modal -->
      <div id="rxModal" class="rx-modal-backdrop" hidden>
        <div class="rx-modal-card" role="dialog" aria-modal="true" aria-labelledby="rxModalTitle">
          <div class="rx-modal-header">
            <div>
              <span class="eyebrow" style="margin-bottom:0.2rem;">Paperless Dental Prescription</span>
              <h2 id="rxModalTitle" style="margin:0; font-size:1.3rem;"><?= h(t('Digital Prescription PDF & WhatsApp Send')) ?></h2>
              <p id="rxPatientSubtitle" style="margin:0.25rem 0 0; font-size:0.88rem; color:var(--muted);"></p>
            </div>
            <button type="button" id="rxCloseBtn" class="btn btn-outline btn-sm" aria-label="Close modal">✕ Close</button>
          </div>

          <form method="POST" action="admin.php" id="rxForm">
            <input type="hidden" name="action" value="send_prescription_pdf" />
            <input type="hidden" name="return_page" value="<?= h($currentAdminPage) ?>" />
            <input type="hidden" name="reference_code" id="rxRefInput" value="" />

            <div class="form-grid" style="margin-bottom:1.1rem;">
              <div class="form-field">
                <label for="rxCategorySelect"><?= h(t('Treatment Category (Auto-loads Preset Medicines)')) ?></label>
                <select id="rxCategorySelect" name="category_id" class="form-control">
                  <?php foreach ($rxCategories as $catId => $cat): ?>
                    <option value="<?= h($catId) ?>"><?= h($cat['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <div class="form-field">
                <label for="rxDoctorInput"><?= h(t('Attending Doctor')) ?></label>
                <input type="text" id="rxDoctorInput" name="doctor" class="form-control" value="Dr.Ketan Chudhari" required />
              </div>

              <div class="form-field">
                <label for="rxToothNotes"><?= h(t('Tooth / Procedure Details (Optional)')) ?></label>
                <input type="text" id="rxToothNotes" name="tooth_notes" class="form-control" placeholder="e.g. Tooth #36 - Root Canal completed" />
              </div>

              <div class="form-field">
                <label for="rxFollowUpDate"><?= h(t('Next Follow-Up Date')) ?></label>
                <input type="date" id="rxFollowUpDate" name="follow_up_date" class="form-control" value="<?= h(date('Y-m-d')) ?>" />
              </div>

              <div class="form-field">
                <label for="rxLangSelect"><?= h(t('WhatsApp Language')) ?></label>
                <select id="rxLangSelect" name="preferred_lang" class="form-control">
                  <?php foreach ($supportedLanguages as $lCode => $lLabel): ?>
                    <option value="<?= h($lCode) ?>" <?= $siteLang === $lCode ? 'selected' : '' ?>><?= h($lLabel) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:0.5rem; margin-bottom:0.6rem;">
              <strong style="color:var(--primary); font-size:0.95rem;"><?= h(t('Select Medicines for PDF Prescription')) ?></strong>
              <button type="button" id="rxAddMedBtn" class="btn btn-outline btn-sm"><?= h(t('+ Add Custom Medicine')) ?></button>
            </div>

            <div id="rxMedicinesList" class="rx-medicines-list"></div>

            <div class="form-field" style="margin-top:1rem;">
              <label for="rxInstructions"><?= h(t('Post-Treatment Care & Advice (Printed on PDF)')) ?></label>
              <textarea id="rxInstructions" name="instructions" rows="3" class="form-control"></textarea>
            </div>

            <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:1rem; margin-top:1.15rem; padding-top:1rem; border-top:1px solid var(--border);">
              <label style="display:flex; align-items:center; gap:0.5rem; font-size:0.9rem; font-weight:600; cursor:pointer;">
                <input type="checkbox" name="mark_completed" id="rxMarkCompleted" value="1" checked />
                <?= h(t('Mark appointment as Completed')) ?>
              </label>

              <div style="display:flex; flex-wrap:wrap; gap:0.6rem;">
                <button type="submit" name="send_mode" value="preview" class="btn btn-outline btn-sm">
                  <?= h(t('Save & Preview PDF')) ?>
                </button>
                <button type="submit" name="send_mode" value="whatsapp" class="btn btn-primary btn-sm" style="background:#1a8f4c; border-color:#1a8f4c;">
                  <?= h(t('Generate PDF & Send to WhatsApp')) ?>
                </button>
              </div>
            </div>
          </form>
        </div>
      </div>

      <!-- Edit Treatment Category & Preset Medicines Modal -->
      <div id="catEditModal" class="rx-modal-backdrop" hidden>
        <div class="rx-modal-card" role="dialog" aria-modal="true" aria-labelledby="catEditModalTitle">
          <div class="rx-modal-header">
            <div>
              <span class="eyebrow" style="margin-bottom:0.2rem;">Treatment Category Preset</span>
              <h2 id="catEditModalTitle" style="margin:0; font-size:1.3rem;">Edit Category &amp; Preset Medicines</h2>
              <p id="catEditSubtitle" style="margin:0.25rem 0 0; font-size:0.88rem; color:var(--muted);"></p>
            </div>
            <button type="button" id="catEditCloseBtn" class="btn btn-outline btn-sm" aria-label="Close modal">✕ Close</button>
          </div>

          <form method="POST" action="admin.php" id="catEditForm">
            <input type="hidden" name="action" value="update_rx_category" />
            <input type="hidden" name="return_page" value="categories" />
            <input type="hidden" name="category_id" id="catEditIdInput" value="" />

            <div class="form-field" style="margin-bottom:1rem;">
              <label for="catEditNameInput">Category Name *</label>
              <input type="text" id="catEditNameInput" name="category_name" class="form-control" required />
            </div>

            <div class="form-field" style="margin-bottom:1.1rem;">
              <label for="catEditAdviceInput">Post-Treatment Care &amp; Advice</label>
              <textarea id="catEditAdviceInput" name="care_advice" rows="3" class="form-control"></textarea>
            </div>

            <div style="display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:0.5rem; margin-bottom:0.6rem;">
              <strong style="color:var(--primary); font-size:0.95rem;">Preset Medicines (Check box to pre-select in Rx PDF)</strong>
              <button type="button" id="catAddMedBtn" class="btn btn-outline btn-sm">+ Add Medicine</button>
            </div>

            <div id="catMedicinesList" class="rx-medicines-list"></div>

            <div style="display:flex; flex-wrap:wrap; justify-content:flex-end; gap:0.6rem; margin-top:1.15rem; padding-top:1rem; border-top:1px solid var(--border);">
              <button type="button" id="catEditCancelBtn" class="btn btn-outline btn-sm">Cancel</button>
              <button type="submit" class="btn btn-primary btn-sm">Save Changes</button>
            </div>
          </form>
        </div>
      </div>

      <script>
        window.LUMINA_RX_CATEGORIES = <?= json_encode($rxCategories, JSON_UNESCAPED_UNICODE) ?>;
        window.LUMINA_SAVED_RX = <?= json_encode($rxByRef, JSON_UNESCAPED_UNICODE) ?>;
      </script>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
