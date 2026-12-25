<?php
/**
 * Lumina Dental Studio - WhatsApp Confirmation & Messaging Helper
 * Supports direct WhatsApp Web / Desktop launch and automatic server-side API sending
 * (UltraMsg, Meta WhatsApp Cloud API, and Twilio).
 */

declare(strict_types=1);

require_once __DIR__ . '/storage.php';

define('WHATSAPP_SETTINGS_FILE', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'whatsapp-settings.json');

function save_whatsapp_settings_db_row(PDO $pdo, array $settings): void
{
    $json = json_encode($settings, JSON_UNESCAPED_UNICODE) ?: '{}';
    $chk = $pdo->query('SELECT 1 FROM whatsapp_settings WHERE id = 1 LIMIT 1')->fetchColumn();
    if ($chk) {
        $stmt = $pdo->prepare('UPDATE whatsapp_settings SET settings_json = :json WHERE id = 1');
    } else {
        $stmt = $pdo->prepare('INSERT INTO whatsapp_settings (id, settings_json) VALUES (1, :json)');
    }
    $stmt->execute([':json' => $json]);
}

function get_default_whatsapp_settings(): array
{
    $isRender = getenv('RENDER') !== false && trim((string) getenv('RENDER')) !== '';
    $envApiKey = trim((string) (getenv('WHATSAPP_API_KEY') ?: ''));
    $envMetaToken = trim((string) (getenv('META_ACCESS_TOKEN') ?: ''));
    $envMetaPhoneId = trim((string) (getenv('META_PHONE_NUMBER_ID') ?: ''));
    $envUltraInst = trim((string) (getenv('ULTRAMSG_INSTANCE') ?: ''));
    $envUltraTok = trim((string) (getenv('ULTRAMSG_TOKEN') ?: ''));
    $envBridge = rtrim(trim((string) (getenv('LUMINA_WA_BRIDGE_URL') ?: '')), '/');

    $defaultMode = $isRender ? 'api_key' : 'local_bridge';
    if ($envBridge !== '') {
        $defaultMode = 'local_bridge';
    } elseif ($envApiKey !== '') {
        $defaultMode = 'api_key';
    } elseif ($envMetaToken !== '' && $envMetaPhoneId !== '') {
        $defaultMode = 'meta_cloud';
    } elseif ($envUltraInst !== '' && $envUltraTok !== '') {
        $defaultMode = 'ultramsg';
    }

    return [
        'mode' => $defaultMode, // 'local_bridge' | 'api_key' | 'meta_cloud' | 'ultramsg' | 'twilio' | 'web' | 'desktop'
        'country_code' => '91',
        'bridge_url' => $envBridge !== '' ? $envBridge : 'http://127.0.0.1:3001',
        'whatsapp_api_key' => $envApiKey,
        'whatsapp_api_url' => trim((string) (getenv('WHATSAPP_API_URL') ?: '')),
        'whatsapp_phone_id' => trim((string) (getenv('WHATSAPP_PHONE_ID') ?: '')),
        'ultramsg_instance' => $envUltraInst,
        'ultramsg_token' => $envUltraTok,
        'meta_phone_number_id' => $envMetaPhoneId,
        'meta_access_token' => $envMetaToken,
        'meta_verify_token' => trim((string) (getenv('META_VERIFY_TOKEN') ?: 'lumina_wa_verify_2026')) ?: 'lumina_wa_verify_2026',
        'twilio_sid' => '',
        'twilio_token' => '',
        'twilio_from' => '',
        'user_selected' => false,
    ];
}

function normalize_country_code(string $rawCode): string
{
    $digits = preg_replace('/\D+/', '', $rawCode) ?? '';
    if ($digits === '' || strlen($digits) > 4) {
        return '91';
    }
    return $digits;
}

function is_remote_bridge_url(string $bridgeUrl): bool
{
    $host = strtolower((string) parse_url(trim($bridgeUrl), PHP_URL_HOST));
    return $host !== '' && !in_array($host, ['127.0.0.1', 'localhost', 'host.docker.internal'], true);
}

function normalize_runtime_whatsapp_settings(array $settings): array
{
    $isRender = getenv('RENDER') !== false && trim((string) getenv('RENDER')) !== '';
    $envBridge = rtrim(trim((string) (getenv('LUMINA_WA_BRIDGE_URL') ?: '')), '/');
    if ($envBridge !== '' && !is_remote_bridge_url((string) ($settings['bridge_url'] ?? ''))) {
        $settings['bridge_url'] = $envBridge;
    }

    foreach ([
        'whatsapp_api_key' => 'WHATSAPP_API_KEY',
        'whatsapp_api_url' => 'WHATSAPP_API_URL',
        'whatsapp_phone_id' => 'WHATSAPP_PHONE_ID',
        'meta_phone_number_id' => 'META_PHONE_NUMBER_ID',
        'meta_access_token' => 'META_ACCESS_TOKEN',
        'ultramsg_instance' => 'ULTRAMSG_INSTANCE',
        'ultramsg_token' => 'ULTRAMSG_TOKEN',
    ] as $key => $envName) {
        if (trim((string) ($settings[$key] ?? '')) === '') {
            $val = trim((string) (getenv($envName) ?: ''));
            if ($val !== '') {
                $settings[$key] = $val;
            }
        }
    }

    if ($isRender && empty($settings['user_selected']) && ($settings['mode'] ?? '') === 'local_bridge' && !is_remote_bridge_url((string) ($settings['bridge_url'] ?? ''))) {
        $settings['mode'] = 'api_key';
    }
    $settings['country_code'] = normalize_country_code((string) ($settings['country_code'] ?? '91'));
    return $settings;
}

function get_whatsapp_settings(): array
{
    $defaults = get_default_whatsapp_settings();
    $pdo = get_db_connection();
    if ($pdo !== null) {
        try {
            $row = $pdo->query('SELECT settings_json FROM whatsapp_settings WHERE id = 1 LIMIT 1')->fetch();
            if ($row && !empty($row['settings_json'])) {
                $decoded = json_decode((string) $row['settings_json'], true);
                if (is_array($decoded)) {
                    return normalize_runtime_whatsapp_settings(array_merge($defaults, $decoded));
                }
            } elseif (file_exists(WHATSAPP_SETTINGS_FILE)) {
                $rawFile = file_get_contents(WHATSAPP_SETTINGS_FILE);
                $decodedFile = is_string($rawFile) ? json_decode($rawFile, true) : null;
                if (is_array($decodedFile)) {
                    $merged = normalize_runtime_whatsapp_settings(array_merge($defaults, $decodedFile));
                    save_whatsapp_settings_db_row($pdo, $merged);
                    return $merged;
                }
            }
        } catch (Throwable $e) {
            // Fall through to JSON file
        }
    }

    if (!file_exists(WHATSAPP_SETTINGS_FILE)) {
        return normalize_runtime_whatsapp_settings($defaults);
    }
    $raw = file_get_contents(WHATSAPP_SETTINGS_FILE);
    if ($raw === false || trim($raw) === '') {
        return normalize_runtime_whatsapp_settings($defaults);
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return normalize_runtime_whatsapp_settings($defaults);
    }
    return normalize_runtime_whatsapp_settings(array_merge($defaults, $decoded));
}

function save_whatsapp_settings(array $input): bool
{
    $dir = dirname(WHATSAPP_SETTINGS_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $allowedModes = ['local_bridge', 'api_key', 'ultramsg', 'meta_cloud', 'twilio', 'web', 'desktop'];
    $mode = in_array($input['mode'] ?? 'web', $allowedModes, true) ? $input['mode'] : 'web';
    $cc = normalize_country_code((string) ($input['country_code'] ?? '91'));
    $bridgeUrl = rtrim(trim((string) ($input['bridge_url'] ?? 'http://127.0.0.1:3001')), '/');

    $clean = [
        'mode' => $mode,
        'country_code' => $cc,
        'bridge_url' => $bridgeUrl !== '' ? $bridgeUrl : 'http://127.0.0.1:3001',
        'whatsapp_api_key' => trim((string) ($input['whatsapp_api_key'] ?? '')),
        'whatsapp_api_url' => trim((string) ($input['whatsapp_api_url'] ?? '')),
        'whatsapp_phone_id' => trim((string) ($input['whatsapp_phone_id'] ?? '')),
        'ultramsg_instance' => trim((string) ($input['ultramsg_instance'] ?? '')),
        'ultramsg_token' => trim((string) ($input['ultramsg_token'] ?? '')),
        'meta_phone_number_id' => trim((string) ($input['meta_phone_number_id'] ?? '')),
        'meta_access_token' => trim((string) ($input['meta_access_token'] ?? '')),
        'meta_verify_token' => trim((string) ($input['meta_verify_token'] ?? 'lumina_wa_verify_2026')) ?: 'lumina_wa_verify_2026',
        'twilio_sid' => trim((string) ($input['twilio_sid'] ?? '')),
        'twilio_token' => trim((string) ($input['twilio_token'] ?? '')),
        'twilio_from' => trim((string) ($input['twilio_from'] ?? '')),
        'user_selected' => true,
    ];

    $dbSaved = false;
    $pdo = get_db_connection();
    if ($pdo !== null) {
        try {
            save_whatsapp_settings_db_row($pdo, $clean);
            $dbSaved = true;
        } catch (Throwable $e) {
            $dbSaved = false;
        }
    }

    $json = json_encode($clean, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    $jsonSaved = file_put_contents(WHATSAPP_SETTINGS_FILE, $json, LOCK_EX) !== false;
    return $dbSaved || $jsonSaved;
}

/**
 * Normalizes a patient phone number into digits suitable for WhatsApp.
 * Example: "09322159403" with default country code "91" -> "919322159403".
 */
function format_whatsapp_phone(string $rawPhone, string $defaultCountryCode = '91'): string
{
    $digits = preg_replace('/\D+/', '', $rawPhone) ?? '';
    $digits = ltrim($digits, '0');
    $country = normalize_country_code($defaultCountryCode);

    if ($digits === '') {
        return '';
    }

    if (strlen($digits) === 10 && $country !== '') {
        return $country . $digits;
    }

    return $digits;
}

/**
 * Resolves the target WhatsApp message language ('en', 'gu', 'hi', 'mr').
 * Priority: explicit override -> appointment's non-English preferred_lang -> active website language -> appointment's preferred_lang -> 'en'.
 */
function resolve_whatsapp_message_lang(?string $explicitLang = null, ?array $appointment = null): string
{
    $allowed = ['en', 'gu', 'hi', 'mr'];
    $explicit = strtolower(trim((string) $explicitLang));
    if ($explicit !== '' && in_array($explicit, $allowed, true)) {
        return $explicit;
    }

    $apptLang = strtolower(trim((string) ($appointment['preferred_lang'] ?? '')));
    if ($apptLang !== '' && $apptLang !== 'en' && in_array($apptLang, $allowed, true)) {
        return $apptLang;
    }

    if (function_exists('get_current_lang')) {
        $siteLang = strtolower(trim((string) get_current_lang()));
        if (in_array($siteLang, $allowed, true)) {
            return $siteLang;
        }
    }

    if ($apptLang !== '' && in_array($apptLang, $allowed, true)) {
        return $apptLang;
    }

    return 'en';
}

/**
 * Translates common appointment fields (treatment, dentist placeholder, date) for WhatsApp messages.
 */
function translate_whatsapp_service_name(string $service, string $lang): string
{
    $map = [
        'gu' => [
            'Root Canal Treatment' => 'રૂટ કેનાલ સારવાર (Root Canal Treatment)',
            'Extraction' => 'દાંત કાઢવા (Extraction)',
            'Disimpaction or Wisdom Tooth Removal' => 'અક્કલ દાઢ કાઢવી (Wisdom Tooth Removal)',
            'Composite Restoration' => 'કોમ્પોઝિટ ફિલિંગ (Composite Restoration)',
            'Braces or Aligner' => 'બ્રેસીસ અથવા અલાઇનર (Braces / Aligner)',
        ],
        'hi' => [
            'Root Canal Treatment' => 'रूट कैनाल ट्रीटमेंट (Root Canal Treatment)',
            'Extraction' => 'दांत निकालना (Extraction)',
            'Disimpaction or Wisdom Tooth Removal' => 'अक्ल दाढ़ निकालना (Wisdom Tooth Removal)',
            'Composite Restoration' => 'कंपोजिट फिलिंग (Composite Restoration)',
            'Braces or Aligner' => 'ब्रेसेस या अलाइनर (Braces / Aligner)',
        ],
        'mr' => [
            'Root Canal Treatment' => 'रूट कॅनॉल ट्रीटमेंट (Root Canal Treatment)',
            'Extraction' => 'दात काढणे (Extraction)',
            'Disimpaction or Wisdom Tooth Removal' => 'अक्कल दाढ काढणे (Wisdom Tooth Removal)',
            'Composite Restoration' => 'कंपोझिट फिलिंग (Composite Restoration)',
            'Braces or Aligner' => 'ब्रेसेस किंवा अलाइनर (Braces / Aligner)',
        ],
    ];

    return $map[$lang][$service] ?? $service;
}

function translate_whatsapp_doctor_name(string $doctor, string $lang): string
{
    if ($doctor === 'Any Available Dentist' || $doctor === 'Any Available Dentist (Fastest)') {
        $map = [
            'gu' => 'કોઈપણ ઉપલબ્ધ ડૉક્ટર',
            'hi' => 'कोई भी उपलब्ध डॉक्टर',
            'mr' => 'कोणतेही उपलब्ध डॉक्टर',
        ];
        return $map[$lang] ?? $doctor;
    }
    return $doctor;
}

function format_whatsapp_date_localized(string $rawDate, string $lang): string
{
    if ($rawDate === '' || strtotime($rawDate) === false) {
        return $rawDate;
    }

    $ts = strtotime($rawDate);
    if ($lang === 'en') {
        return date('l, M j, Y', $ts);
    }

    $days = [
        'gu' => ['Sunday' => 'રવિવાર', 'Monday' => 'સોમવાર', 'Tuesday' => 'મંગળવાર', 'Wednesday' => 'બુધવાર', 'Thursday' => 'ગુરુવાર', 'Friday' => 'શુક્રવાર', 'Saturday' => 'શનિવાર'],
        'hi' => ['Sunday' => 'रविवार', 'Monday' => 'सोमवार', 'Tuesday' => 'मंगलवार', 'Wednesday' => 'बुधवार', 'Thursday' => 'गुरुवार', 'Friday' => 'शुक्रवार', 'Saturday' => 'शनिवार'],
        'mr' => ['Sunday' => 'रविवार', 'Monday' => 'सोमवार', 'Tuesday' => 'मंगळवार', 'Wednesday' => 'बुधवार', 'Thursday' => 'गुरुवार', 'Friday' => 'शुक्रवार', 'Saturday' => 'शनिवार'],
    ];
    $months = [
        'gu' => [1 => 'જાન્યુઆરી', 2 => 'ફેબ્રુઆરી', 3 => 'માર્ચ', 4 => 'એપ્રિલ', 5 => 'મે', 6 => 'જૂન', 7 => 'જુલાઈ', 8 => 'ઓગસ્ટ', 9 => 'સપ્ટેમ્બર', 10 => 'ઓક્ટોબર', 11 => 'નવેમ્બર', 12 => 'ડિસેમ્બર'],
        'hi' => [1 => 'जनवरी', 2 => 'फ़रवरी', 3 => 'मार्च', 4 => 'अप्रैल', 5 => 'मई', 6 => 'जून', 7 => 'जुलाई', 8 => 'अगस्त', 9 => 'सितंबर', 10 => 'अक्टूबर', 11 => 'नवंबर', 12 => 'दिसंबर'],
        'mr' => [1 => 'जानेवारी', 2 => 'फेब्रुवारी', 3 => 'मार्च', 4 => 'एप्रिल', 5 => 'मे', 6 => 'जून', 7 => 'जुलै', 8 => 'ऑगस्ट', 9 => 'सप्टेंबर', 10 => 'ऑक्टोबर', 11 => 'नोव्हेंबर', 12 => 'डिसेंबर'],
    ];

    $dayEn = date('l', $ts);
    $monthNum = (int) date('n', $ts);
    $dayLocalized = $days[$lang][$dayEn] ?? $dayEn;
    $monthLocalized = $months[$lang][$monthNum] ?? date('M', $ts);

    return $dayLocalized . ', ' . date('j', $ts) . ' ' . $monthLocalized . ' ' . date('Y', $ts);
}

/**
 * Formats the confirmation message including the appointment date and time in English, Gujarati, Hindi, or Marathi.
 */
function build_confirmation_whatsapp_message(array $appointment, array $clinic, ?string $lang = null): string
{
    $resolvedLang = resolve_whatsapp_message_lang($lang, $appointment);
    $patient = trim((string) ($appointment['patient_name'] ?? 'Patient'));
    $ref = trim((string) ($appointment['reference_code'] ?? ''));
    $rawService = trim((string) ($appointment['service'] ?? 'Dental Appointment'));
    $rawDoctor = trim((string) ($appointment['doctor'] ?? 'Dentist'));
    $rawDate = trim((string) ($appointment['preferred_date'] ?? ''));
    $time = trim((string) ($appointment['preferred_time'] ?? ''));
    $addressLine = trim((string) ($clinic['address'] ?? '')) . ', ' . trim((string) ($clinic['city_state'] ?? ''));
    $addressLine = trim($addressLine, ', ');
    $clinicPhone = trim((string) ($clinic['phone'] ?? ''));

    $service = translate_whatsapp_service_name($rawService, $resolvedLang);
    $doctor = translate_whatsapp_doctor_name($rawDoctor, $resolvedLang);
    $formattedDate = format_whatsapp_date_localized($rawDate, $resolvedLang);
    $tokenNum = (int) ($appointment['token_number'] ?? 0);
    $consultFee = (int) ($appointment['consultation_fee'] ?? 0);
    $payStatus = (string) ($appointment['payment_status'] ?? 'not_required');

    if ($resolvedLang === 'gu') {
        $clinicName = 'ડૉ. કેતનનું એડવાન્સ્ડ ડેન્ટલ ક્લિનિક';
        $lines = [
            "નમસ્તે {$patient},",
            '',
            "*{$clinicName}* ખાતે તમારી એપોઇન્ટમેન્ટ *કન્ફર્મ (CONFIRMED)* થઈ ગઈ છે!",
            '',
        ];
        if ($tokenNum > 0) {
            $lines[] = "ટોકન નંબર: *#{$tokenNum}*";
        }
        if ($consultFee > 0) {
            $feeState = $payStatus === 'paid' ? 'ચૂકવેલ ✓' : ($payStatus === 'pay_at_clinic' ? 'ક્લિનિક પર ચૂકવવાપાત્ર' : 'બાકી');
            $lines[] = "કન્સલ્ટેશન ફી: ₹{$consultFee} ({$feeState})";
        }
        array_push(
            $lines,
            "સારવાર: {$service}",
            "ડૉક્ટર: {$doctor}",
            "તારીખ: {$formattedDate}",
            "સમય: {$time}",
            '',
            "ક્લિનિકનું સરનામું: {$addressLine}",
            "સમય બદલવો છે? કૉલ કરો: {$clinicPhone}.",
            '',
            'અમે તમને મળવા આતુર છીએ!'
        );
        return implode("\n", $lines);
    }

    if ($resolvedLang === 'hi') {
        $clinicName = 'डॉ. केतन का एडवांस्ड डेंटल क्लिनिक';
        $lines = [
            "नमस्ते {$patient},",
            '',
            "*{$clinicName}* में आपकी अपॉइंटमेंट *कन्फर्म (CONFIRMED)* हो गई है!",
            '',
        ];
        if ($tokenNum > 0) {
            $lines[] = "टोकन नंबर: *#{$tokenNum}*";
        }
        if ($consultFee > 0) {
            $feeState = $payStatus === 'paid' ? 'भुगतान हो गया ✓' : ($payStatus === 'pay_at_clinic' ? 'क्लिनिक पर देय' : 'बाकी');
            $lines[] = "परामर्श शुल्क: ₹{$consultFee} ({$feeState})";
        }
        array_push(
            $lines,
            "उपचार: {$service}",
            "डॉक्टर: {$doctor}",
            "तारीख: {$formattedDate}",
            "समय: {$time}",
            '',
            "क्लिनिक का पता: {$addressLine}",
            "समय बदलना चाहते हैं? कॉल करें: {$clinicPhone}।",
            '',
            'हम आपसे मिलने की प्रतीक्षा कर रहे हैं!'
        );
        return implode("\n", $lines);
    }

    if ($resolvedLang === 'mr') {
        $clinicName = 'डॉ. केतन यांचे अॅडव्हान्स्ड डेंटल क्लिनिक';
        $lines = [
            "नमस्कार {$patient},",
            '',
            "*{$clinicName}* येथे तुमची अपॉइंटमेंट *कन्फर्म (CONFIRMED)* झाली आहे!",
            '',
        ];
        if ($tokenNum > 0) {
            $lines[] = "टोकन क्रमांक: *#{$tokenNum}*";
        }
        if ($consultFee > 0) {
            $feeState = $payStatus === 'paid' ? 'भरलेले ✓' : ($payStatus === 'pay_at_clinic' ? 'क्लिनिकमध्ये भरायचे' : 'बाकी');
            $lines[] = "सल्लामसलत फी: ₹{$consultFee} ({$feeState})";
        }
        array_push(
            $lines,
            "उपचार: {$service}",
            "डॉक्टर: {$doctor}",
            "दिनांक: {$formattedDate}",
            "वेळ: {$time}",
            '',
            "क्लिनिकचा पत्ता: {$addressLine}",
            "वेळ बदलायची आहे का? कॉल करा: {$clinicPhone}.",
            '',
            'आम्ही तुमच्या भेटीची वाट पाहत आहोत!'
        );
        return implode("\n", $lines);
    }

    $lines = [
        "Hello {$patient},",
        '',
        "Your appointment at *{$clinic['name']}* is *CONFIRMED*!",
        '',
    ];
    if ($tokenNum > 0) {
        $lines[] = "Token Number: *#{$tokenNum}*";
    }
    if ($consultFee > 0) {
        $feeState = $payStatus === 'paid' ? 'Paid ✓' : ($payStatus === 'pay_at_clinic' ? 'Pay at Clinic' : 'Pending');
        $lines[] = "Consultation Fee: ₹{$consultFee} ({$feeState})";
    }
    array_push(
        $lines,
        "Treatment: {$service}",
        "Doctor: {$doctor}",
        "Date: {$formattedDate}",
        "Time: {$time}",
        '',
        "Clinic Address: {$clinic['address']}, {$clinic['city_state']}",
        "Need to reschedule? Call {$clinic['phone']}.",
        '',
        'We look forward to seeing you!'
    );
    return implode("\n", $lines);
}

/**
 * Builds a direct WhatsApp URL ('web', 'desktop', or 'wame').
 */
function build_appointment_whatsapp_url(
    array $appointment,
    array $clinic,
    string $defaultCountryCode = '91',
    string $mode = 'web',
    ?string $lang = null
): string {
    $phone = format_whatsapp_phone((string) ($appointment['phone'] ?? ''), $defaultCountryCode);
    if ($phone === '') {
        return '';
    }
    $encoded = rawurlencode(build_confirmation_whatsapp_message($appointment, $clinic, $lang));

    if ($mode === 'desktop') {
        return "whatsapp://send?phone={$phone}&text={$encoded}";
    }
    if ($mode === 'wame') {
        return "https://wa.me/{$phone}?text={$encoded}";
    }
    return "https://web.whatsapp.com/send?phone={$phone}&text={$encoded}";
}

/**
 * Formats the direct WhatsApp alert sent when a patient's live queue token number is called NOW.
 */
function build_queue_now_serving_whatsapp_message(array $appointment, array $clinic, ?string $lang = null): string
{
    $resolvedLang = resolve_whatsapp_message_lang($lang, $appointment);
    $patient = trim((string) ($appointment['patient_name'] ?? 'Patient'));
    $tokenNum = (int) ($appointment['token_number'] ?? 0);
    $doctor = translate_whatsapp_doctor_name(trim((string) ($appointment['doctor'] ?? 'Dentist')), $resolvedLang);
    $tokenLabel = $tokenNum > 0 ? "#{$tokenNum}" : '-';

    if ($resolvedLang === 'gu') {
        $clinicName = 'ડૉ. કેતનનું એડવાન્સ્ડ ડેન્ટલ ક્લિનિક';
        return implode("\n", [
            "નમસ્તે {$patient},",
            '',
            "*{$clinicName}* ખાતે *હવે તમારો નંબર આવી ગયો છે!*",
            '',
            "ટોકન નંબર: *{$tokenLabel}*",
            "ડૉક્ટર: {$doctor}",
            '',
            'કૃપા કરીને તરત જ ક્લિનિકમાં ડૉક્ટરની કેબિન / રિસેપ્શન પર આવો.',
        ]);
    }

    if ($resolvedLang === 'hi') {
        $clinicName = 'डॉ. केतन का एडवांस्ड डेंटल क्लिनिक';
        return implode("\n", [
            "नमस्ते {$patient},",
            '',
            "*{$clinicName}* में *अब आपका नंबर आ गया है!*",
            '',
            "टोकन नंबर: *{$tokenLabel}*",
            "डॉक्टर: {$doctor}",
            '',
            'कृपया तुरंत डॉक्टर के केबिन / रिसेप्शन डेस्क पर आ जाएं।',
        ]);
    }

    if ($resolvedLang === 'mr') {
        $clinicName = 'डॉ. केतन यांचे अॅडव्हान्स्ड डेंटल क्लिनिक';
        return implode("\n", [
            "नमस्कार {$patient},",
            '',
            "*{$clinicName}* येथे *आता तुमचा नंबर आला आहे!*",
            '',
            "टोकन क्रमांक: *{$tokenLabel}*",
            "डॉक्टर: {$doctor}",
            '',
            'कृपया ताबडतोब डॉक्टरांच्या केबिन / रिसेप्शनवर या.',
        ]);
    }

    return implode("\n", [
        "Hello {$patient},",
        '',
        "Your turn is *NOW* at *{$clinic['name']}*!",
        '',
        "Token Number: *{$tokenLabel}*",
        "Doctor: {$doctor}",
        '',
        "Please proceed directly to the doctor's cabin / reception desk.",
    ]);
}

/**
 * Formats the WhatsApp alert sent to the next patient in the queue when their turn is approaching.
 */
function build_queue_approaching_whatsapp_message(
    array $nextAppointment,
    array $servingAppointment,
    array $clinic,
    ?string $lang = null
): string {
    $resolvedLang = resolve_whatsapp_message_lang($lang, $nextAppointment);
    $patient = trim((string) ($nextAppointment['patient_name'] ?? 'Patient'));
    $nextToken = (int) ($nextAppointment['token_number'] ?? 0);
    $servingToken = (int) ($servingAppointment['token_number'] ?? 0);

    if ($resolvedLang === 'gu') {
        $clinicName = 'ડૉ. કેતનનું એડવાન્સ્ડ ડેન્ટલ ક્લિનિક';
        return implode("\n", [
            "નમસ્તે {$patient},",
            '',
            "*{$clinicName}* ખાતે હવે પછી *તમારો નંબર* છે!",
            '',
            "હાલમાં ચાલુ ટોકન: *#{$servingToken}*",
            "તમારો ટોકન નંબર: *#{$nextToken}*",
            '',
            'કૃપા કરીને રિસેપ્શન પાસે તૈયાર રહો.',
        ]);
    }

    if ($resolvedLang === 'hi') {
        $clinicName = 'डॉ. केतन का एडवांस्ड डेंटल क्लिनिक';
        return implode("\n", [
            "नमस्ते {$patient},",
            '',
            "*{$clinicName}* में अब अगला नंबर *आपका* है!",
            '',
            "अभी चल रहा टोकन: *#{$servingToken}*",
            "आपका टोकन नंबर: *#{$nextToken}*",
            '',
            'कृपया रिसेप्शन के पास तैयार रहें।',
        ]);
    }

    if ($resolvedLang === 'mr') {
        $clinicName = 'डॉ. केतन यांचे अॅडव्हान्स्ड डेंटल क्लिनिक';
        return implode("\n", [
            "नमस्कार {$patient},",
            '',
            "*{$clinicName}* येथे पुढचा नंबर *तुमचा* आहे!",
            '',
            "सध्या सुरू असलेला टोकन: *#{$servingToken}*",
            "तुमचा टोकन क्रमांक: *#{$nextToken}*",
            '',
            'कृपया रिसेप्शनजवळ तयार राहा.',
        ]);
    }

    return implode("\n", [
        "Hello {$patient},",
        '',
        "Your turn is *NEXT* at *{$clinic['name']}*!",
        '',
        "Now Serving: *Token #{$servingToken}*",
        "Your Token: *#{$nextToken}*",
        '',
        'Please be ready near the reception area.',
    ]);
}

function is_whatsapp_api_mode(string $mode): bool
{
    return in_array($mode, ['local_bridge', 'api_key', 'ultramsg', 'meta_cloud', 'twilio'], true);
}

/**
 * Resolves the WhatsApp bridge URL cleanly for both host (XAMPP) and Docker containers.
 */
function resolve_local_bridge_url(string $bridgeUrl = 'http://127.0.0.1:3001'): string
{
    $clean = rtrim(trim($bridgeUrl), '/');
    if ($clean === '') {
        $clean = 'http://127.0.0.1:3001';
    }

    $envBridge = getenv('LUMINA_WA_BRIDGE_URL');
    $parsed = parse_url($clean);
    $host = strtolower((string) ($parsed['host'] ?? ''));

    if (is_string($envBridge) && trim($envBridge) !== '' && in_array($host, ['127.0.0.1', 'localhost', ''], true)) {
        return rtrim(trim($envBridge), '/');
    }

    $hasLocalServer = is_file(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'whatsapp-service' . DIRECTORY_SEPARATOR . 'server.js');
    if (!$hasLocalServer && is_file('/.dockerenv') && in_array($host, ['127.0.0.1', 'localhost'], true)) {
        return preg_replace('#^(https?://)(?:127\.0\.0\.1|localhost)(?=[:/]|$)#i', '$1host.docker.internal', $clean) ?: $clean;
    }

    return $clean;
}

/**
 * Queries the local Node.js WhatsApp background service status.
 */
function get_local_bridge_status(string $bridgeUrl = 'http://127.0.0.1:3001'): array
{
    $bridgeUrl = resolve_local_bridge_url($bridgeUrl);
    if (!function_exists('curl_init')) {
        return ['running' => false, 'status' => 'no_curl', 'qrDataUrl' => '', 'phone' => '', 'lastError' => 'PHP cURL disabled'];
    }

    $isRemote = is_remote_bridge_url($bridgeUrl);
    $ch = curl_init(rtrim($bridgeUrl, '/') . '/status');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => $isRemote ? 8 : 2,
        CURLOPT_CONNECTTIMEOUT => $isRemote ? 5 : 1,
    ]);
    $resp = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err !== '' || $code !== 200 || !is_string($resp)) {
        return ['running' => false, 'status' => 'offline', 'qrDataUrl' => '', 'phone' => '', 'lastError' => $err ?: 'Service offline'];
    }

    $data = json_decode($resp, true);
    if (!is_array($data)) {
        return ['running' => false, 'status' => 'offline', 'qrDataUrl' => '', 'phone' => '', 'lastError' => 'Invalid response'];
    }

    return [
        'running' => true,
        'status' => (string) ($data['status'] ?? 'initializing'),
        'detail' => (string) ($data['detail'] ?? ''),
        'qrDataUrl' => (string) ($data['qrDataUrl'] ?? ''),
        'qrAgeSeconds' => (int) ($data['qrAgeSeconds'] ?? 0),
        'initializingSeconds' => (int) ($data['initializingSeconds'] ?? 0),
        'phone' => (string) ($data['phone'] ?? ''),
        'lastError' => (string) ($data['lastError'] ?? ''),
        'supportsPdf' => !empty($data['supportsPdf']),
        'version' => (int) ($data['version'] ?? 1),
    ];
}

function refresh_local_bridge_qr(string $bridgeUrl = 'http://127.0.0.1:3001', bool $resetAuth = true): array
{
    $bridgeUrl = resolve_local_bridge_url($bridgeUrl);
    $payload = json_encode(['resetAuth' => $resetAuth]);
    [$code, $resp, $err] = whatsapp_http_post($bridgeUrl . '/refresh-qr', $payload, ['Content-Type: application/json']);
    if ($err !== '' || $code !== 200) {
        return ['ok' => false, 'detail' => $err ?: "HTTP {$code}"];
    }
    return ['ok' => true];
}

function logout_local_bridge(string $bridgeUrl = 'http://127.0.0.1:3001'): array
{
    $bridgeUrl = resolve_local_bridge_url($bridgeUrl);
    [$code, $resp, $err] = whatsapp_http_post($bridgeUrl . '/logout', '{}', ['Content-Type: application/json']);
    if ($err !== '' || $code !== 200) {
        return ['ok' => false, 'detail' => $err ?: "HTTP {$code}"];
    }
    return ['ok' => true];
}

function find_node_executable(): string
{
    $candidates = [
        'C:\\Program Files\\nodejs\\node.exe',
        'C:\\Program Files (x86)\\nodejs\\node.exe',
    ];
    foreach ($candidates as $path) {
        if (is_file($path)) {
            return $path;
        }
    }
    if (stripos(PHP_OS_FAMILY, 'Windows') !== false) {
        $found = @shell_exec('where node 2>NUL');
        if (is_string($found) && trim($found) !== '') {
            $first = trim(strtok($found, "\r\n"));
            if ($first !== '' && is_file($first)) {
                return $first;
            }
        }
    } else {
        $found = @shell_exec('command -v node 2>/dev/null');
        if (is_string($found) && trim($found) !== '') {
            return trim($found);
        }
    }
    return '';
}

/**
 * Stops an outdated WhatsApp bridge process when it lacks PDF/auto-recovery support.
 */
function stop_stale_local_bridge(string $bridgeUrl = 'http://127.0.0.1:3001'): void
{
    $bridgeUrl = resolve_local_bridge_url($bridgeUrl);
    if (is_remote_bridge_url($bridgeUrl)) {
        return;
    }
    whatsapp_http_post($bridgeUrl . '/shutdown', '{}', ['Content-Type: application/json']);
    if (stripos(PHP_OS_FAMILY, 'Windows') !== false) {
        @exec('wmic process where "name=\'node.exe\' and commandline like \'%whatsapp-service%\'" call terminate >NUL 2>&1');
        @exec('powershell -NoProfile -Command "Get-CimInstance Win32_Process | Where-Object { $_.CommandLine -like \'*whatsapp-service*\' } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }" >NUL 2>&1');
    } else {
        @exec('pkill -f "whatsapp-service/server.js" >/dev/null 2>&1');
    }
    usleep(800000);
}

/**
 * Ensures the local WhatsApp QR scanner service is running, starting it in the background if needed.
 */
function ensure_local_bridge_running(string $bridgeUrl = 'http://127.0.0.1:3001'): array
{
    $bridgeUrl = resolve_local_bridge_url($bridgeUrl);
    $status = get_local_bridge_status($bridgeUrl);
    if ($status['running']) {
        if (!empty($status['supportsPdf']) && (int) ($status['version'] ?? 1) >= 8) {
            return $status;
        }
        // An older server.js instance is holding port 3001
        stop_stale_local_bridge($bridgeUrl);
        $status = get_local_bridge_status($bridgeUrl);
        if ($status['running']) {
            if (!empty($status['supportsPdf']) && (int) ($status['version'] ?? 1) >= 8) {
                return $status;
            }
            $status['staleService'] = true;
            return $status;
        }
    }

    if (is_remote_bridge_url($bridgeUrl)) {
        $status['startError'] = "Cannot reach your PC WhatsApp Tunnel ({$bridgeUrl}). Run whatsapp-service\\start-tunnel.bat on your PC and click Retry Scanner.";
        return $status;
    }

    $serviceDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'whatsapp-service';
    $serverScript = $serviceDir . DIRECTORY_SEPARATOR . 'server.js';
    $nodeBin = find_node_executable();

    if ($nodeBin === '' || !is_file($serverScript)) {
        if (getenv('RENDER') !== false && trim((string) getenv('RENDER')) !== '') {
            $status['startError'] = 'Local PC QR Scanner is only available on local XAMPP/PC. Switch "WhatsApp Sending Mode" above to Meta WhatsApp Cloud API or Manual WhatsApp Web Tab (No API) and click Save WhatsApp Settings.';
        } elseif (is_file('/.dockerenv')) {
            $status['startError'] = 'WhatsApp scanner bridge is not running on your Windows PC. Run whatsapp-service\\start-whatsapp.bat on your PC and click Retry Scanner, or switch mode above.';
        } else {
            $status['startError'] = 'Node.js or whatsapp-service/server.js was not found.';
        }
        return $status;
    }

    $lockFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'whatsapp-bridge-start.lock';
    $recentlyStarted = is_file($lockFile) && (time() - (int) @filemtime($lockFile)) < 10;

    if (!$recentlyStarted) {
        $dataDir = dirname($lockFile);
        if (!is_dir($dataDir)) {
            @mkdir($dataDir, 0775, true);
        }
        @file_put_contents($lockFile, (string) time());

        if (stripos(PHP_OS_FAMILY, 'Windows') !== false) {
            $launched = false;
            if (class_exists('COM')) {
                try {
                    $shell = new COM('WScript.Shell');
                    $cmd = 'cmd /c ""' . $nodeBin . '" "' . $serverScript . '" > NUL 2>&1 < NUL"';
                    $shell->Run($cmd, 0, false);
                    $launched = true;
                } catch (Throwable $e) {
                    $launched = false;
                }
            }
            if (!$launched) {
                $psRaw = sprintf(
                    "Start-Process -FilePath '%s' -ArgumentList '\"%s\"' -WorkingDirectory '%s' -WindowStyle Hidden",
                    str_replace("'", "''", $nodeBin),
                    str_replace("'", "''", $serverScript),
                    str_replace("'", "''", $serviceDir)
                );
                $utf16 = function_exists('mb_convert_encoding')
                    ? mb_convert_encoding($psRaw, 'UTF-16LE', 'UTF-8')
                    : (function_exists('iconv') ? @iconv('UTF-8', 'UTF-16LE', $psRaw) : false);
                if (is_string($utf16) && $utf16 !== '') {
                    @exec('powershell -NoProfile -NonInteractive -ExecutionPolicy Bypass -EncodedCommand ' . base64_encode($utf16) . ' >NUL 2>&1');
                    $launched = true;
                }
            }
            if (!$launched) {
                $cmd = 'start "" /B "' . $nodeBin . '" "' . $serverScript . '" > NUL 2>&1 < NUL';
                $handle = @popen($cmd, 'r');
                if (is_resource($handle)) {
                    @pclose($handle);
                }
            }
        } else {
            $logFile = $serviceDir . DIRECTORY_SEPARATOR . 'service.log';
            $cmd = 'nohup ' . escapeshellarg($nodeBin) . ' ' . escapeshellarg($serverScript)
                . ' >> ' . escapeshellarg($logFile) . ' 2>&1 </dev/null &';
            @exec($cmd);
        }

        // Brief wait right after launching to catch fast HTTP bind without blocking subsequent polls
        for ($i = 0; $i < 2; $i++) {
            usleep(350000);
            $status = get_local_bridge_status($bridgeUrl);
            if ($status['running']) {
                return $status;
            }
        }
    }

    $status['starting'] = true;
    $status['detail'] = 'Starting WhatsApp background service...';
    return $status;
}

/**
 * Performs an HTTP POST request using cURL and returns [httpCode, body, error].
 */
function whatsapp_http_post(string $url, $body, array $headers = [], ?string $basicAuth = null): array
{
    if (!function_exists('curl_init')) {
        return [0, '', 'PHP cURL extension is not enabled.'];
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_HTTPHEADER => $headers,
    ]);
    if ($basicAuth !== null) {
        curl_setopt($ch, CURLOPT_USERPWD, $basicAuth);
    }

    $response = curl_exec($ch);
    $curlErr = curl_error($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [$httpCode, is_string($response) ? $response : '', $curlErr];
}

/**
 * Automatically sends a WhatsApp message via the configured API provider.
 * Returns ['ok' => bool, 'provider' => string, 'detail' => string].
 */
function send_whatsapp_via_api(string $formattedPhone, string $message, array $settings): array
{
    $mode = $settings['mode'] ?? 'web';
    if ($formattedPhone === '') {
        return ['ok' => false, 'provider' => $mode, 'detail' => 'Patient phone number is empty or invalid.'];
    }

    if ($mode === 'local_bridge') {
        $bridgeUrl = resolve_local_bridge_url((string) ($settings['bridge_url'] ?? 'http://127.0.0.1:3001'));
        $bridgeStatus = ensure_local_bridge_running($bridgeUrl);
        $payload = json_encode([
            'phone' => $formattedPhone,
            'message' => $message,
        ]);
        [$code, $resp, $err] = whatsapp_http_post($bridgeUrl . '/send', $payload, ['Content-Type: application/json']);
        if ($err !== '') {
            $detail = empty($bridgeStatus['running']) && is_file('/.dockerenv')
                ? "WhatsApp background service is not reachable from Docker ({$bridgeUrl}). Start whatsapp-service on your PC (run whatsapp-service\\start-whatsapp.bat) and try again."
                : 'WhatsApp account is not connected yet. Scan the QR code in the Staff Portal to connect.';
            return [
                'ok' => false,
                'provider' => 'WhatsApp Scanner',
                'detail' => $detail,
            ];
        }
        $data = json_decode($resp, true);
        if ($code >= 200 && $code < 300 && !empty($data['ok'])) {
            return [
                'ok' => true,
                'provider' => 'WhatsApp',
                'detail' => (string) ($data['detail'] ?? "Message sent automatically to +{$formattedPhone}."),
            ];
        }
        return [
            'ok' => false,
            'provider' => 'WhatsApp Scanner',
            'detail' => (string) ($data['detail'] ?? "HTTP {$code}: {$resp}"),
        ];
    }

    if ($mode === 'api_key') {
        $apiKey = trim((string) ($settings['whatsapp_api_key'] ?? ''));
        if ($apiKey === '') {
            $apiKey = trim((string) (getenv('WHATSAPP_API_KEY') ?: ''));
        }
        $apiUrl = trim((string) ($settings['whatsapp_api_url'] ?? ''));
        if ($apiUrl === '') {
            $apiUrl = trim((string) (getenv('WHATSAPP_API_URL') ?: ''));
        }
        $phoneId = trim((string) ($settings['whatsapp_phone_id'] ?? ''));
        if ($phoneId === '') {
            $phoneId = trim((string) (getenv('WHATSAPP_PHONE_ID') ?: ''));
        }

        if ($apiKey === '') {
            return ['ok' => false, 'provider' => 'WhatsApp API Key', 'detail' => 'Please enter your WhatsApp API Key in WhatsApp Settings.'];
        }

        if ($apiUrl !== '') {
            $payload = json_encode([
                'to' => '+' . $formattedPhone,
                'phone' => $formattedPhone,
                'number' => $formattedPhone,
                'message' => $message,
                'text' => $message,
            ]);
            [$code, $resp, $err] = whatsapp_http_post($apiUrl, $payload, [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey,
                'x-api-key: ' . $apiKey,
            ]);
            if ($err !== '') {
                return ['ok' => false, 'provider' => 'WhatsApp API Key', 'detail' => $err];
            }
            $data = json_decode($resp, true);
            if ($code >= 200 && $code < 300) {
                return ['ok' => true, 'provider' => 'WhatsApp API Key', 'detail' => "Message forwarded to +{$formattedPhone} via WhatsApp API."];
            }
            return ['ok' => false, 'provider' => 'WhatsApp API Key', 'detail' => (string) ($data['message'] ?? $data['error'] ?? "HTTP {$code}: {$resp}")];
        }

        if ($phoneId !== '') {
            $metaSettings = array_merge($settings, [
                'meta_phone_number_id' => $phoneId,
                'meta_access_token' => $apiKey,
                'mode' => 'meta_cloud',
            ]);
            return send_whatsapp_via_api($formattedPhone, $message, $metaSettings);
        }

        return ['ok' => false, 'provider' => 'WhatsApp API Key', 'detail' => 'Please enter either your WhatsApp API Endpoint URL or Meta Phone Number ID alongside your API Key.'];
    }

    if ($mode === 'ultramsg') {
        $instance = $settings['ultramsg_instance'] ?? '';
        $token = $settings['ultramsg_token'] ?? '';
        if ($instance === '' || $token === '') {
            return ['ok' => false, 'provider' => 'UltraMsg', 'detail' => 'UltraMsg Instance ID and Token are required in WhatsApp Settings.'];
        }
        $url = 'https://api.ultramsg.com/' . rawurlencode($instance) . '/messages/chat';
        $payload = http_build_query([
            'token' => $token,
            'to' => '+' . $formattedPhone,
            'body' => $message,
        ]);
        [$code, $resp, $err] = whatsapp_http_post($url, $payload, ['Content-Type: application/x-www-form-urlencoded']);
        if ($err !== '') {
            return ['ok' => false, 'provider' => 'UltraMsg', 'detail' => $err];
        }
        $data = json_decode($resp, true);
        if ($code >= 200 && $code < 300 && !empty($data['sent']) && ($data['sent'] === 'true' || $data['sent'] === true)) {
            return ['ok' => true, 'provider' => 'UltraMsg', 'detail' => 'Delivered automatically via UltraMsg.'];
        }
        return ['ok' => false, 'provider' => 'UltraMsg', 'detail' => $data['error'] ?? ("HTTP {$code}: " . $resp)];
    }

    if ($mode === 'meta_cloud') {
        $phoneId = $settings['meta_phone_number_id'] ?? '';
        $token = $settings['meta_access_token'] ?? '';
        if ($phoneId === '' || $token === '') {
            return ['ok' => false, 'provider' => 'Meta Cloud API', 'detail' => 'Meta Phone Number ID and Access Token are required in WhatsApp Settings.'];
        }
        $url = 'https://graph.facebook.com/v20.0/' . rawurlencode($phoneId) . '/messages';
        $payload = json_encode([
            'messaging_product' => 'whatsapp',
            'to' => $formattedPhone,
            'type' => 'text',
            'text' => ['body' => $message],
        ]);
        [$code, $resp, $err] = whatsapp_http_post($url, $payload, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token,
        ]);
        if ($err !== '') {
            return ['ok' => false, 'provider' => 'Meta Cloud API', 'detail' => $err];
        }
        $data = json_decode($resp, true);
        if ($code >= 200 && $code < 300 && !empty($data['messages'][0]['id'])) {
            return ['ok' => true, 'provider' => 'Meta Cloud API', 'detail' => 'Sent automatically (ID: ' . $data['messages'][0]['id'] . ').'];
        }
        return ['ok' => false, 'provider' => 'Meta Cloud API', 'detail' => $data['error']['message'] ?? ("HTTP {$code}: " . $resp)];
    }

    if ($mode === 'twilio') {
        $sid = $settings['twilio_sid'] ?? '';
        $token = $settings['twilio_token'] ?? '';
        $from = $settings['twilio_from'] ?? '';
        if ($sid === '' || $token === '' || $from === '') {
            return ['ok' => false, 'provider' => 'Twilio', 'detail' => 'Twilio SID, Auth Token, and WhatsApp From number are required in WhatsApp Settings.'];
        }
        $url = 'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($sid) . '/Messages.json';
        $fromAddr = str_starts_with($from, 'whatsapp:') ? $from : 'whatsapp:' . $from;
        $payload = http_build_query([
            'From' => $fromAddr,
            'To' => 'whatsapp:+' . $formattedPhone,
            'Body' => $message,
        ]);
        [$code, $resp, $err] = whatsapp_http_post($url, $payload, ['Content-Type: application/x-www-form-urlencoded'], $sid . ':' . $token);
        if ($err !== '') {
            return ['ok' => false, 'provider' => 'Twilio', 'detail' => $err];
        }
        $data = json_decode($resp, true);
        if ($code >= 200 && $code < 300 && !empty($data['sid'])) {
            return ['ok' => true, 'provider' => 'Twilio', 'detail' => 'Sent automatically (SID: ' . $data['sid'] . ').'];
        }
        return ['ok' => false, 'provider' => 'Twilio', 'detail' => $data['message'] ?? ("HTTP {$code}: " . $resp)];
    }

    return ['ok' => false, 'provider' => $mode, 'detail' => 'Automatic API mode is not active.'];
}

/**
 * Formats the short WhatsApp caption sent along with the prescription PDF document in English, Gujarati, Hindi, or Marathi.
 */
function build_prescription_whatsapp_caption(array $rxData, array $clinic, ?string $lang = null): string
{
    $resolvedLang = resolve_whatsapp_message_lang($lang, $rxData);
    $patient = trim((string) ($rxData['patient_name'] ?? 'Patient'));
    $category = trim((string) ($rxData['category_name'] ?? 'Dental Treatment'));
    $doctor = trim((string) ($rxData['doctor'] ?? 'Dentist'));
    $ref = trim((string) ($rxData['reference_code'] ?? ''));
    $followUp = trim((string) ($rxData['follow_up_date'] ?? ''));
    $clinicPhone = trim((string) ($clinic['phone'] ?? ''));

    if ($resolvedLang === 'gu') {
        $clinicName = 'ડૉ. કેતનનું એડવાન્સ્ડ ડેન્ટલ ક્લિનિક';
        $lines = [
            "નમસ્તે {$patient},",
            '',
            "*{$clinicName}* ની મુલાકાત લેવા બદલ આભાર!",
            "*{$category}* માટે તમારું *ડિજિટલ ડેન્ટલ પ્રિસ્ક્રિપ્શન (PDF)* આ સાથે જોડેલ છે (રેફરન્સ: {$ref}).",
            "ડૉક્ટર: {$doctor}",
        ];
        if ($followUp !== '') {
            $lines[] = "આગામી ફોલો-અપ: {$followUp}";
        }
        $lines[] = '';
        $lines[] = 'કૃપા કરીને તમારી દવાઓનો સમય અને સારવાર પછીની સંભાળની સૂચનાઓ જોવા માટે જોડેલ PDF ખોલો.';
        $lines[] = "કોઈ પ્રશ્ન હોય તો કૉલ કરો: {$clinicPhone}.";
        return implode("\n", $lines);
    }

    if ($resolvedLang === 'hi') {
        $clinicName = 'डॉ. केतन का एडवांस्ड डेंटल क्लिनिक';
        $lines = [
            "नमस्ते {$patient},",
            '',
            "*{$clinicName}* आने के लिए धन्यवाद!",
            "*{$category}* के लिए आपका *डिजिटल डेंटल प्रिस्क्रिप्शन (PDF)* संलग्न है (रेफ़रेंस: {$ref})।",
            "डॉक्टर: {$doctor}",
        ];
        if ($followUp !== '') {
            $lines[] = "अगला फॉलो-अप: {$followUp}";
        }
        $lines[] = '';
        $lines[] = 'कृपया अपनी दवाओं का समय और उपचार के बाद की देखभाल के निर्देश देखने के लिए संलग्न PDF खोलें।';
        $lines[] = "किसी भी प्रश्न के लिए कॉल करें: {$clinicPhone}।";
        return implode("\n", $lines);
    }

    if ($resolvedLang === 'mr') {
        $clinicName = 'डॉ. केतन यांचे अॅडव्हान्स्ड डेंटल क्लिनिक';
        $lines = [
            "नमस्कार {$patient},",
            '',
            "*{$clinicName}* ला भेट दिल्याबद्दल धन्यवाद!",
            "*{$category}* साठी तुमचे *डिजिटल डेंटल प्रिस्क्रिप्शन (PDF)* सोबत जोडले आहे (रेफरन्स: {$ref}).",
            "डॉक्टर: {$doctor}",
        ];
        if ($followUp !== '') {
            $lines[] = "पुढील फॉलो-अप: {$followUp}";
        }
        $lines[] = '';
        $lines[] = 'कृपया तुमच्या औषधांचे वेळापत्रक आणि उपचारानंतरची काळजी घेण्याच्या सूचना पाहण्यासाठी जोडलेली PDF उघडा.';
        $lines[] = "काही शंका असल्यास कॉल करा: {$clinicPhone}.";
        return implode("\n", $lines);
    }

    $lines = [
        "Hello {$patient},",
        '',
        "Thank you for visiting *{$clinic['name']}*!",
        "Attached is your *Digital Dental Prescription (PDF)* for *{$category}* (Ref: {$ref}).",
        "Prescribed by: {$doctor}",
    ];
    if ($followUp !== '') {
        $lines[] = "Next Follow-Up: {$followUp}";
    }
    $lines[] = '';
    $lines[] = 'Please open the attached PDF for your complete medicine schedule and post-treatment care instructions.';
    $lines[] = "Questions? Call {$clinic['phone']}.";

    return implode("\n", $lines);
}

/**
 * Formats the automatic post-prescription WhatsApp feedback request sent 2 seconds after the Rx PDF.
 */
function build_feedback_whatsapp_message(array $rxData, array $clinic, ?string $lang = null): string
{
    $resolvedLang = resolve_whatsapp_message_lang($lang, $rxData);
    $patient = trim((string) ($rxData['patient_name'] ?? 'Patient'));
    $category = trim((string) ($rxData['category_name'] ?? 'Dental Treatment'));
    $doctor = trim((string) ($rxData['doctor'] ?? 'Dr.Ketan Chudhari'));

    if ($resolvedLang === 'gu') {
        $clinicName = 'ડૉ. કેતનનું એડવાન્સ્ડ ડેન્ટલ ક્લિનિક';
        return implode("\n", [
            "નમસ્તે {$patient},",
            '',
            "આશા છે કે *{$clinicName}* ખાતે *{$doctor}* સાથેની તમારી *{$category}* ની મુલાકાત સરળ અને આરામદાયક રહી હશે!",
            '',
            'કૃપા કરીને *1 થી 5* માંથી એક નંબર મોકલીને તમારો અનુભવ રેટ કરવા માટે 5 સેકન્ડ આપો:',
            '5 - ઉત્તમ (Excellent)',
            '4 - ખૂબ સારું (Very Good)',
            '3 - સારું (Good)',
            '2 - ઠીક (Fair)',
            '1 - સુધારાની જરૂર છે',
            '',
            '(તમે નંબર પછી ટૂંકી ટિપ્પણી પણ લખી શકો છો, દા.ત. "5 ખૂબ સરસ અને પીડા-રહિત સારવાર!")',
        ]);
    }

    if ($resolvedLang === 'hi') {
        $clinicName = 'डॉ. केतन का एडवांस्ड डेंटल क्लिनिक';
        return implode("\n", [
            "नमस्ते {$patient},",
            '',
            "आशा है कि *{$clinicName}* में *{$doctor}* के साथ आपकी *{$category}* की विज़िट आरामदायक और अच्छी रही होगी!",
            '',
            'कृपया *1 से 5* के बीच एक नंबर भेजकर अपना अनुभव रेट करने के लिए 5 सेकंड दें:',
            '5 - उत्कृष्ट (Excellent)',
            '4 - बहुत अच्छा (Very Good)',
            '3 - अच्छा (Good)',
            '2 - ठीक (Fair)',
            '1 - सुधार की आवश्यकता है',
            '',
            '(आप नंबर के बाद एक संक्षिप्त टिप्पणी भी लिख सकते हैं, जैसे: "5 बहुत ही सौम्य और दर्द-रहित इलाज!")',
        ]);
    }

    if ($resolvedLang === 'mr') {
        $clinicName = 'डॉ. केतन यांचे अॅडव्हान्स्ड डेंटल क्लिनिक';
        return implode("\n", [
            "नमस्कार {$patient},",
            '',
            "आम्हाला आशा आहे की *{$clinicName}* येथे *{$doctor}* यांच्यासोबतची तुमची *{$category}* ची भेट आरामदायी आणि उत्तम झाली असेल!",
            '',
            'कृपया *1 ते 5* मधील एक क्रमांक पाठवून तुमचा अनुभव रेट करण्यासाठी 5 सेकंद द्या:',
            '5 - उत्कृष्ट (Excellent)',
            '4 - खूप छान (Very Good)',
            '3 - चांगले (Good)',
            '2 - ठीक (Fair)',
            '1 - सुधारणेची आवश्यकता आहे',
            '',
            '(तुम्ही क्रमांकापुढे छोटी प्रतिक्रिया देखील लिहू शकता, उदा. "5 खूप छान आणि वेदनारहित उपचार!")',
        ]);
    }

    return implode("\n", [
        "Hello {$patient},",
        '',
        "We hope your *{$category}* visit with *{$doctor}* at *{$clinic['name']}* went smoothly!",
        '',
        'Please take 5 seconds to rate your experience by replying with a number from *1 to 5*:',
        '5 - Excellent',
        '4 - Very Good',
        '3 - Good',
        '2 - Fair',
        '1 - Needs Improvement',
        '',
        '(You can also write a short comment after the number, e.g. "5 Very gentle and painless!")',
    ]);
}

/**
 * Sends a generated Prescription PDF document directly to the patient's WhatsApp via the local bridge.
 */
function send_whatsapp_pdf_via_bridge(
    string $formattedPhone,
    string $caption,
    string $pdfPath,
    string $filename,
    array $settings,
    array $feedbackOptions = []
): array {
    if ($formattedPhone === '') {
        return ['ok' => false, 'provider' => 'WhatsApp Scanner', 'detail' => 'Patient phone number is empty or invalid.'];
    }
    if (!is_file($pdfPath)) {
        return ['ok' => false, 'provider' => 'WhatsApp Scanner', 'detail' => 'Generated PDF file could not be found.'];
    }

    $rawPdf = file_get_contents($pdfPath);
    if ($rawPdf === false) {
        return ['ok' => false, 'provider' => 'WhatsApp Scanner', 'detail' => 'Could not read generated PDF file.'];
    }

    $bridgeUrl = resolve_local_bridge_url((string) ($settings['bridge_url'] ?? 'http://127.0.0.1:3001'));
    $bridgeStatus = ensure_local_bridge_running($bridgeUrl);
    if (!empty($bridgeStatus['staleService'])) {
        return [
            'ok' => false,
            'provider' => 'WhatsApp Scanner',
            'detail' => 'An older WhatsApp service window is still running on port 3001. Please close the old WhatsApp/Node window and click Send PDF to WhatsApp again.',
        ];
    }
    if (!empty($bridgeStatus['running']) && ($bridgeStatus['status'] ?? '') === 'initializing') {
        for ($w = 0; $w < 12; $w++) {
            usleep(500000);
            $bridgeStatus = get_local_bridge_status($bridgeUrl);
            if (($bridgeStatus['status'] ?? '') === 'ready' || ($bridgeStatus['status'] ?? '') === 'qr') {
                break;
            }
        }
    }

    $body = [
        'phone' => $formattedPhone,
        'message' => $caption,
        'pdfBase64' => base64_encode($rawPdf),
        'filename' => $filename,
    ];

    $payload = json_encode($body);

    [$code, $resp, $err] = whatsapp_http_post($bridgeUrl . '/send', $payload, ['Content-Type: application/json']);
    if ($err !== '') {
        $detail = empty($bridgeStatus['running']) && is_file('/.dockerenv')
            ? "WhatsApp background service is not reachable from Docker ({$bridgeUrl}). Start whatsapp-service on your PC (run whatsapp-service\\start-whatsapp.bat) and resend the saved PDF."
            : 'WhatsApp account is not connected yet. Scan the QR code above and resend the saved PDF.';
        return [
            'ok' => false,
            'provider' => 'WhatsApp Scanner',
            'detail' => $detail,
        ];
    }

    $data = json_decode($resp, true);
    if ($code >= 200 && $code < 300 && !empty($data['ok'])) {
        return [
            'ok' => true,
            'provider' => 'WhatsApp PDF',
            'detail' => (string) ($data['detail'] ?? "Prescription PDF sent to +{$formattedPhone} on WhatsApp."),
        ];
    }

    return [
        'ok' => false,
        'provider' => 'WhatsApp Scanner',
        'detail' => (string) ($data['detail'] ?? "HTTP {$code}: {$resp}"),
    ];
}

/**
 * Registers a pending feedback request in data/feedback-pending.json for webhook matching.
 */
function register_pending_feedback_record(array $entry): void
{
    $pendingFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'feedback-pending.json';
    $dir = dirname($pendingFile);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    $list = [];
    if (is_file($pendingFile)) {
        $raw = file_get_contents($pendingFile);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($decoded)) {
            $list = $decoded;
        }
    }

    $last10 = (string) ($entry['last10'] ?? '');
    $list = array_values(array_filter(
        $list,
        static fn($item): bool => is_array($item) && ($item['last10'] ?? '') !== $last10
    ));
    array_unshift($list, [...$entry, 'sentAt' => time() * 1000]);
    file_put_contents($pendingFile, json_encode(array_slice($list, 0, 100), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

/**
 * Uploads a PDF to Meta WhatsApp Cloud API and sends it as a document message.
 */
function send_whatsapp_pdf_via_meta_cloud(
    string $formattedPhone,
    string $caption,
    string $pdfPath,
    string $filename,
    array $settings,
    array $feedbackOptions = []
): array {
    if (!function_exists('curl_init') || !class_exists('CURLFile')) {
        return ['ok' => false, 'provider' => 'Meta Cloud API', 'detail' => 'PHP cURL extension is required.'];
    }
    if ($formattedPhone === '') {
        return ['ok' => false, 'provider' => 'Meta Cloud API', 'detail' => 'Patient phone number is empty or invalid.'];
    }
    if (!is_file($pdfPath)) {
        return ['ok' => false, 'provider' => 'Meta Cloud API', 'detail' => 'Generated PDF file could not be found.'];
    }

    $phoneId = trim((string) ($settings['meta_phone_number_id'] ?? ''));
    $token = trim((string) ($settings['meta_access_token'] ?? ''));
    if ($phoneId === '' || $token === '') {
        return ['ok' => false, 'provider' => 'Meta Cloud API', 'detail' => 'Meta Phone Number ID and Access Token are required in WhatsApp Settings.'];
    }

    // 1. Upload PDF media
    $uploadUrl = 'https://graph.facebook.com/v20.0/' . rawurlencode($phoneId) . '/media';
    $ch = curl_init($uploadUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token],
        CURLOPT_POSTFIELDS => [
            'messaging_product' => 'whatsapp',
            'type' => 'application/pdf',
            'file' => new CURLFile($pdfPath, 'application/pdf', $filename),
        ],
    ]);
    $uploadResp = curl_exec($ch);
    $uploadErr = curl_error($ch);
    $uploadCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($uploadErr !== '') {
        return ['ok' => false, 'provider' => 'Meta Cloud API', 'detail' => $uploadErr];
    }
    $uploadData = is_string($uploadResp) ? json_decode($uploadResp, true) : null;
    $mediaId = (string) ($uploadData['id'] ?? '');
    if ($uploadCode < 200 || $uploadCode >= 300 || $mediaId === '') {
        $errMsg = $uploadData['error']['message'] ?? ("Media upload failed (HTTP {$uploadCode})");
        return ['ok' => false, 'provider' => 'Meta Cloud API', 'detail' => (string) $errMsg];
    }

    // 2. Send document message
    $msgUrl = 'https://graph.facebook.com/v20.0/' . rawurlencode($phoneId) . '/messages';
    $payload = json_encode([
        'messaging_product' => 'whatsapp',
        'to' => $formattedPhone,
        'type' => 'document',
        'document' => [
            'id' => $mediaId,
            'filename' => $filename,
            'caption' => $caption,
        ],
    ]);
    [$code, $resp, $err] = whatsapp_http_post($msgUrl, $payload, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $token,
    ]);
    if ($err !== '') {
        return ['ok' => false, 'provider' => 'Meta Cloud API', 'detail' => $err];
    }
    $data = json_decode($resp, true);
    if ($code < 200 || $code >= 300 || empty($data['messages'][0]['id'])) {
        return ['ok' => false, 'provider' => 'Meta Cloud API', 'detail' => (string) ($data['error']['message'] ?? "HTTP {$code}: {$resp}")];
    }

    return [
        'ok' => true,
        'provider' => 'Meta Cloud API',
        'detail' => "Prescription PDF ({$filename}) sent to +{$formattedPhone} via Meta WhatsApp Cloud API.",
    ];
}

/**
 * Sends a prescription PDF using the active WhatsApp provider (local_bridge, meta_cloud, ultramsg, etc.).
 */
function send_whatsapp_prescription_pdf(
    string $formattedPhone,
    string $caption,
    string $pdfPath,
    string $filename,
    array $settings,
    array $feedbackOptions = []
): array {
    $mode = (string) ($settings['mode'] ?? 'local_bridge');
    if ($mode === 'local_bridge') {
        return send_whatsapp_pdf_via_bridge($formattedPhone, $caption, $pdfPath, $filename, $settings, $feedbackOptions);
    }
    if ($mode === 'api_key') {
        $apiKey = trim((string) ($settings['whatsapp_api_key'] ?? ''));
        if ($apiKey === '') {
            $apiKey = trim((string) (getenv('WHATSAPP_API_KEY') ?: ''));
        }
        $apiUrl = trim((string) ($settings['whatsapp_api_url'] ?? ''));
        if ($apiUrl === '') {
            $apiUrl = trim((string) (getenv('WHATSAPP_API_URL') ?: ''));
        }
        $phoneId = trim((string) ($settings['whatsapp_phone_id'] ?? ''));
        if ($phoneId === '') {
            $phoneId = trim((string) (getenv('WHATSAPP_PHONE_ID') ?: ''));
        }
        if ($apiKey === '') {
            return ['ok' => false, 'provider' => 'WhatsApp API Key', 'detail' => 'Please enter your WhatsApp API Key in WhatsApp Settings.'];
        }
        if ($apiUrl === '' && $phoneId !== '') {
            $metaSettings = array_merge($settings, [
                'meta_phone_number_id' => $phoneId,
                'meta_access_token' => $apiKey,
                'mode' => 'meta_cloud',
            ]);
            return send_whatsapp_pdf_via_meta_cloud($formattedPhone, $caption, $pdfPath, $filename, $metaSettings, $feedbackOptions);
        }
        if ($apiUrl !== '') {
            $rawPdf = is_file($pdfPath) ? file_get_contents($pdfPath) : false;
            $payload = json_encode([
                'to' => '+' . $formattedPhone,
                'phone' => $formattedPhone,
                'number' => $formattedPhone,
                'message' => $caption,
                'caption' => $caption,
                'filename' => $filename,
                'document_base64' => $rawPdf !== false ? base64_encode($rawPdf) : '',
            ]);
            [$code, $resp, $err] = whatsapp_http_post($apiUrl, $payload, [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey,
                'x-api-key: ' . $apiKey,
            ]);
            if ($err !== '') {
                return ['ok' => false, 'provider' => 'WhatsApp API Key', 'detail' => $err];
            }
            $data = json_decode($resp, true);
            if ($code >= 200 && $code < 300) {
                return ['ok' => true, 'provider' => 'WhatsApp API Key', 'detail' => "Prescription PDF forwarded to +{$formattedPhone} via WhatsApp API."];
            }
            return ['ok' => false, 'provider' => 'WhatsApp API Key', 'detail' => (string) ($data['message'] ?? $data['error'] ?? "HTTP {$code}: {$resp}")];
        }
        return ['ok' => false, 'provider' => 'WhatsApp API Key', 'detail' => 'Please enter either your WhatsApp API Endpoint URL or Meta Phone Number ID alongside your API Key.'];
    }
    if ($mode === 'meta_cloud') {
        return send_whatsapp_pdf_via_meta_cloud($formattedPhone, $caption, $pdfPath, $filename, $settings, $feedbackOptions);
    }
    if ($mode === 'api_key') {
        $apiKey = trim((string) ($settings['whatsapp_api_key'] ?? ''));
        if ($apiKey === '') {
            $apiKey = trim((string) (getenv('WHATSAPP_API_KEY') ?: ''));
        }
        $apiUrl = trim((string) ($settings['whatsapp_api_url'] ?? ''));
        if ($apiUrl === '') {
            $apiUrl = trim((string) (getenv('WHATSAPP_API_URL') ?: ''));
        }
        $phoneId = trim((string) ($settings['whatsapp_phone_id'] ?? ''));
        if ($phoneId === '') {
            $phoneId = trim((string) (getenv('WHATSAPP_PHONE_ID') ?: ''));
        }

        if ($apiKey === '') {
            return ['ok' => false, 'provider' => 'WhatsApp API Key', 'detail' => 'Please enter your WhatsApp API Key in WhatsApp Settings.'];
        }

        if ($apiUrl !== '') {
            $payload = json_encode([
                'to' => '+' . $formattedPhone,
                'phone' => $formattedPhone,
                'number' => $formattedPhone,
                'message' => $message,
                'text' => $message,
            ]);
            [$code, $resp, $err] = whatsapp_http_post($apiUrl, $payload, [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey,
                'x-api-key: ' . $apiKey,
            ]);
            if ($err !== '') {
                return ['ok' => false, 'provider' => 'WhatsApp API Key', 'detail' => $err];
            }
            $data = json_decode($resp, true);
            if ($code >= 200 && $code < 300) {
                return ['ok' => true, 'provider' => 'WhatsApp API Key', 'detail' => "Message forwarded to +{$formattedPhone} via WhatsApp API."];
            }
            return ['ok' => false, 'provider' => 'WhatsApp API Key', 'detail' => (string) ($data['message'] ?? $data['error'] ?? "HTTP {$code}: {$resp}")];
        }

        if ($phoneId !== '') {
            $metaSettings = array_merge($settings, [
                'meta_phone_number_id' => $phoneId,
                'meta_access_token' => $apiKey,
                'mode' => 'meta_cloud',
            ]);
            return send_whatsapp_via_api($formattedPhone, $message, $metaSettings);
        }

        return ['ok' => false, 'provider' => 'WhatsApp API Key', 'detail' => 'Please enter either your WhatsApp API Endpoint URL or Meta Phone Number ID alongside your API Key.'];
    }

    if ($mode === 'ultramsg') {
        $instance = trim((string) ($settings['ultramsg_instance'] ?? ''));
        $token = trim((string) ($settings['ultramsg_token'] ?? ''));
        if ($instance === '' || $token === '') {
            return ['ok' => false, 'provider' => 'UltraMsg', 'detail' => 'UltraMsg Instance ID and Token are required.'];
        }
        $rawPdf = is_file($pdfPath) ? file_get_contents($pdfPath) : false;
        if ($rawPdf === false) {
            return ['ok' => false, 'provider' => 'UltraMsg', 'detail' => 'Generated PDF file could not be found.'];
        }
        $url = 'https://api.ultramsg.com/' . rawurlencode($instance) . '/messages/document';
        $payload = http_build_query([
            'token' => $token,
            'to' => '+' . $formattedPhone,
            'filename' => $filename,
            'document' => base64_encode($rawPdf),
            'caption' => $caption,
        ]);
        [$code, $resp, $err] = whatsapp_http_post($url, $payload, ['Content-Type: application/x-www-form-urlencoded']);
        if ($err !== '') {
            return ['ok' => false, 'provider' => 'UltraMsg', 'detail' => $err];
        }
        $data = json_decode($resp, true);
        if ($code >= 200 && $code < 300 && !empty($data['sent']) && ($data['sent'] === 'true' || $data['sent'] === true)) {
            return ['ok' => true, 'provider' => 'UltraMsg', 'detail' => "Prescription PDF sent via UltraMsg to +{$formattedPhone}."];
        }
        return ['ok' => false, 'provider' => 'UltraMsg', 'detail' => (string) ($data['error'] ?? "HTTP {$code}: {$resp}")];
    }
    if (is_whatsapp_api_mode($mode)) {
        return send_whatsapp_via_api($formattedPhone, $caption, $settings);
    }
    return ['ok' => false, 'provider' => 'WhatsApp', 'detail' => 'Configure Meta Cloud API or UltraMsg in WhatsApp Setup to send PDFs automatically on live hosting.'];
}
