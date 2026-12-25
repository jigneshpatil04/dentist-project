<?php
/**
 * Lumina Dental Studio - Storage Configuration
 * Uses MySQL (XAMPP default: root / empty password / lumina_dental) when available,
 * and gracefully falls back to JSON file storage in /data so forms always work out-of-the-box.
 */

declare(strict_types=1);

if (function_exists('date_default_timezone_set')) {
    date_default_timezone_set('Asia/Kolkata');
}

$prodConfigFile = __DIR__ . DIRECTORY_SEPARATOR . 'production.php';
if (is_file($prodConfigFile)) {
    require_once $prodConfigFile;
}

$razorpayConfigFile = __DIR__ . DIRECTORY_SEPARATOR . 'razorpay.php';
if (is_file($razorpayConfigFile)) {
    require_once $razorpayConfigFile;
}

if (!defined('DB_HOST')) {
    define('DB_HOST', getenv('LUMINA_DB_HOST') ?: '127.0.0.1');
}
if (!defined('DB_PORT')) {
    $envPort = getenv('LUMINA_DB_PORT');
    define('DB_PORT', $envPort !== false && trim($envPort) !== '' ? trim($envPort) : '');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', getenv('LUMINA_DB_NAME') ?: 'lumina_dental');
}
if (!defined('DB_USER')) {
    define('DB_USER', getenv('LUMINA_DB_USER') ?: 'root');
}
if (!defined('DB_PASS')) {
    $envPass = getenv('LUMINA_DB_PASS');
    define('DB_PASS', $envPass !== false ? $envPass : '');
}
define('DATA_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data');

/**
 * Ensures all application tables exist inside the connected MySQL or PostgreSQL database.
 */
function ensure_mysql_schema(PDO $pdo): void
{
    static $initialized = false;
    if ($initialized) {
        return;
    }
    $initialized = true;

    $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'pgsql') {
        $queries = [
            "CREATE TABLE IF NOT EXISTS appointments (
                id SERIAL PRIMARY KEY,
                reference_code VARCHAR(20) NOT NULL UNIQUE,
                patient_name VARCHAR(120) NOT NULL,
                phone VARCHAR(40) NOT NULL,
                email VARCHAR(160) NOT NULL,
                service VARCHAR(120) NOT NULL,
                doctor VARCHAR(120) DEFAULT 'Any Available Dentist',
                preferred_date DATE NOT NULL,
                preferred_time VARCHAR(30) NOT NULL,
                visit_type VARCHAR(30) NOT NULL DEFAULT 'New Patient',
                gender VARCHAR(20) NULL,
                preferred_lang VARCHAR(10) NOT NULL DEFAULT 'en',
                token_number INT NULL,
                token_date DATE NULL,
                queue_status VARCHAR(20) NOT NULL DEFAULT 'waiting',
                called_at TIMESTAMP NULL,
                consultation_fee INT NOT NULL DEFAULT 0,
                payment_status VARCHAR(24) NOT NULL DEFAULT 'not_required',
                payment_method VARCHAR(40) NOT NULL DEFAULT '',
                payment_ref VARCHAR(80) NOT NULL DEFAULT '',
                paid_at TIMESTAMP NULL,
                notes TEXT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'Pending',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE TABLE IF NOT EXISTS contact_messages (
                id SERIAL PRIMARY KEY,
                full_name VARCHAR(120) NOT NULL,
                email VARCHAR(160) NOT NULL,
                phone VARCHAR(40) NULL,
                subject VARCHAR(160) NOT NULL,
                message TEXT NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE TABLE IF NOT EXISTS patient_feedback (
                id VARCHAR(40) PRIMARY KEY,
                reference_code VARCHAR(20) NOT NULL DEFAULT '',
                patient_name VARCHAR(120) NOT NULL DEFAULT 'Patient',
                phone VARCHAR(40) NOT NULL DEFAULT '',
                doctor VARCHAR(120) NOT NULL DEFAULT '',
                category_name VARCHAR(120) NOT NULL DEFAULT '',
                rating SMALLINT NOT NULL DEFAULT 5,
                comment TEXT NULL,
                source VARCHAR(40) NOT NULL DEFAULT 'whatsapp',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE TABLE IF NOT EXISTS prescriptions (
                rx_id VARCHAR(32) PRIMARY KEY,
                reference_code VARCHAR(20) NOT NULL UNIQUE,
                visit_date VARCHAR(30) NOT NULL DEFAULT '',
                patient_name VARCHAR(120) NOT NULL,
                phone VARCHAR(40) NOT NULL DEFAULT '',
                phone_display VARCHAR(40) NOT NULL DEFAULT '',
                doctor VARCHAR(120) NOT NULL DEFAULT '',
                category_id VARCHAR(64) NOT NULL DEFAULT '',
                category_name VARCHAR(120) NOT NULL DEFAULT '',
                status VARCHAR(40) NOT NULL DEFAULT 'Completed',
                tooth_notes TEXT NULL,
                follow_up_date VARCHAR(30) NOT NULL DEFAULT '',
                medicines_json TEXT NOT NULL,
                instructions TEXT NULL,
                pdf_filename VARCHAR(255) NOT NULL DEFAULT '',
                pdf_path VARCHAR(255) NOT NULL DEFAULT '',
                whatsapp_sent SMALLINT NOT NULL DEFAULT 0,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE TABLE IF NOT EXISTS prescription_categories (
                category_id VARCHAR(64) PRIMARY KEY,
                name VARCHAR(120) NOT NULL,
                care_advice TEXT NULL,
                medicines_json TEXT NOT NULL,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE TABLE IF NOT EXISTS whatsapp_settings (
                id SMALLINT PRIMARY KEY DEFAULT 1,
                settings_json TEXT NOT NULL,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE TABLE IF NOT EXISTS google_reviews_store (
                id SMALLINT PRIMARY KEY,
                payload_json TEXT NOT NULL,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE TABLE IF NOT EXISTS payment_settings (
                id SMALLINT PRIMARY KEY DEFAULT 1,
                settings_json TEXT NOT NULL,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            )",
            "ALTER TABLE appointments ADD COLUMN IF NOT EXISTS preferred_lang VARCHAR(10) NOT NULL DEFAULT 'en'",
            "ALTER TABLE appointments ADD COLUMN IF NOT EXISTS token_number INT NULL",
            "ALTER TABLE appointments ADD COLUMN IF NOT EXISTS token_date DATE NULL",
            "ALTER TABLE appointments ADD COLUMN IF NOT EXISTS queue_status VARCHAR(20) NOT NULL DEFAULT 'waiting'",
            "ALTER TABLE appointments ADD COLUMN IF NOT EXISTS called_at TIMESTAMP NULL",
            "ALTER TABLE appointments ADD COLUMN IF NOT EXISTS consultation_fee INT NOT NULL DEFAULT 0",
            "ALTER TABLE appointments ADD COLUMN IF NOT EXISTS payment_status VARCHAR(24) NOT NULL DEFAULT 'not_required'",
            "ALTER TABLE appointments ADD COLUMN IF NOT EXISTS payment_method VARCHAR(40) NOT NULL DEFAULT ''",
            "ALTER TABLE appointments ADD COLUMN IF NOT EXISTS payment_ref VARCHAR(80) NOT NULL DEFAULT ''",
            "ALTER TABLE appointments ADD COLUMN IF NOT EXISTS paid_at TIMESTAMP NULL",
        ];
    } else {
        $queries = [
            "CREATE TABLE IF NOT EXISTS `appointments` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `reference_code` VARCHAR(20) NOT NULL,
                `patient_name` VARCHAR(120) NOT NULL,
                `phone` VARCHAR(40) NOT NULL,
                `email` VARCHAR(160) NOT NULL,
                `service` VARCHAR(120) NOT NULL,
                `doctor` VARCHAR(120) DEFAULT 'Any Available Dentist',
                `preferred_date` DATE NOT NULL,
                `preferred_time` VARCHAR(30) NOT NULL,
                `visit_type` ENUM('New Patient', 'Returning Patient', 'Emergency') NOT NULL DEFAULT 'New Patient',
                `gender` VARCHAR(20) NULL,
                `preferred_lang` VARCHAR(10) NOT NULL DEFAULT 'en',
                `token_number` INT UNSIGNED NULL,
                `token_date` DATE NULL,
                `queue_status` VARCHAR(20) NOT NULL DEFAULT 'waiting',
                `called_at` DATETIME NULL,
                `consultation_fee` INT UNSIGNED NOT NULL DEFAULT 0,
                `payment_status` VARCHAR(24) NOT NULL DEFAULT 'not_required',
                `payment_method` VARCHAR(40) NOT NULL DEFAULT '',
                `payment_ref` VARCHAR(80) NOT NULL DEFAULT '',
                `paid_at` DATETIME NULL,
                `notes` TEXT NULL,
                `status` ENUM('Pending', 'Confirmed', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_reference_code` (`reference_code`),
                KEY `idx_preferred_date` (`preferred_date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `contact_messages` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `full_name` VARCHAR(120) NOT NULL,
                `email` VARCHAR(160) NOT NULL,
                `phone` VARCHAR(40) NULL,
                `subject` VARCHAR(160) NOT NULL,
                `message` TEXT NOT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `patient_feedback` (
                `id` VARCHAR(40) NOT NULL,
                `reference_code` VARCHAR(20) NOT NULL DEFAULT '',
                `patient_name` VARCHAR(120) NOT NULL DEFAULT 'Patient',
                `phone` VARCHAR(40) NOT NULL DEFAULT '',
                `doctor` VARCHAR(120) NOT NULL DEFAULT '',
                `category_name` VARCHAR(120) NOT NULL DEFAULT '',
                `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
                `comment` TEXT NULL,
                `source` VARCHAR(40) NOT NULL DEFAULT 'whatsapp',
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_feedback_created` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `prescriptions` (
                `rx_id` VARCHAR(32) NOT NULL,
                `reference_code` VARCHAR(20) NOT NULL,
                `visit_date` VARCHAR(30) NOT NULL DEFAULT '',
                `patient_name` VARCHAR(120) NOT NULL,
                `phone` VARCHAR(40) NOT NULL DEFAULT '',
                `phone_display` VARCHAR(40) NOT NULL DEFAULT '',
                `doctor` VARCHAR(120) NOT NULL DEFAULT '',
                `category_id` VARCHAR(64) NOT NULL DEFAULT '',
                `category_name` VARCHAR(120) NOT NULL DEFAULT '',
                `status` VARCHAR(40) NOT NULL DEFAULT 'Completed',
                `tooth_notes` TEXT NULL,
                `follow_up_date` VARCHAR(30) NOT NULL DEFAULT '',
                `medicines_json` LONGTEXT NOT NULL,
                `instructions` TEXT NULL,
                `pdf_filename` VARCHAR(255) NOT NULL DEFAULT '',
                `pdf_path` VARCHAR(255) NOT NULL DEFAULT '',
                `whatsapp_sent` TINYINT(1) NOT NULL DEFAULT 0,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`rx_id`),
                UNIQUE KEY `uniq_rx_ref` (`reference_code`),
                KEY `idx_rx_created` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `prescription_categories` (
                `category_id` VARCHAR(64) NOT NULL,
                `name` VARCHAR(120) NOT NULL,
                `care_advice` TEXT NULL,
                `medicines_json` LONGTEXT NOT NULL,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`category_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `whatsapp_settings` (
                `id` TINYINT UNSIGNED NOT NULL DEFAULT 1,
                `settings_json` LONGTEXT NOT NULL,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `google_reviews_store` (
                `id` TINYINT UNSIGNED NOT NULL,
                `payload_json` LONGTEXT NOT NULL,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "CREATE TABLE IF NOT EXISTS `payment_settings` (
                `id` TINYINT UNSIGNED NOT NULL DEFAULT 1,
                `settings_json` LONGTEXT NOT NULL,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            "ALTER TABLE `appointments` ADD COLUMN `preferred_lang` VARCHAR(10) NOT NULL DEFAULT 'en' AFTER `gender`",
            "ALTER TABLE `appointments` ADD COLUMN `token_number` INT UNSIGNED NULL AFTER `preferred_lang`",
            "ALTER TABLE `appointments` ADD COLUMN `token_date` DATE NULL AFTER `token_number`",
            "ALTER TABLE `appointments` ADD COLUMN `queue_status` VARCHAR(20) NOT NULL DEFAULT 'waiting' AFTER `token_date`",
            "ALTER TABLE `appointments` ADD COLUMN `called_at` DATETIME NULL AFTER `queue_status`",
            "ALTER TABLE `appointments` ADD COLUMN `consultation_fee` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `called_at`",
            "ALTER TABLE `appointments` ADD COLUMN `payment_status` VARCHAR(24) NOT NULL DEFAULT 'not_required' AFTER `consultation_fee`",
            "ALTER TABLE `appointments` ADD COLUMN `payment_method` VARCHAR(40) NOT NULL DEFAULT '' AFTER `payment_status`",
            "ALTER TABLE `appointments` ADD COLUMN `payment_ref` VARCHAR(80) NOT NULL DEFAULT '' AFTER `payment_method`",
            "ALTER TABLE `appointments` ADD COLUMN `paid_at` DATETIME NULL AFTER `payment_ref`",
        ];
    }

    foreach ($queries as $sql) {
        try {
            $pdo->exec($sql);
        } catch (Throwable $e) {
            // Ignore DDL errors under restricted DB users
        }
    }
}

/**
 * Returns a PDO instance if PostgreSQL (DATABASE_URL) or MySQL is reachable, or null otherwise.
 */
function get_db_connection(): ?PDO
{
    static $checked = false;
    static $pdo = null;

    if ($checked) {
        return $pdo;
    }
    $checked = true;

    $dbUrl = getenv('DATABASE_URL');
    if (is_string($dbUrl) && trim($dbUrl) !== '') {
        $parts = parse_url(trim($dbUrl));
        if (is_array($parts) && !empty($parts['host'])) {
            $scheme = strtolower((string) ($parts['scheme'] ?? ''));
            $host = (string) $parts['host'];
            $dbName = ltrim((string) ($parts['path'] ?? ''), '/');
            $user = isset($parts['user']) ? rawurldecode((string) $parts['user']) : '';
            $pass = isset($parts['pass']) ? rawurldecode((string) $parts['pass']) : '';

            if (in_array($scheme, ['postgres', 'postgresql'], true) && extension_loaded('pdo_pgsql')) {
                try {
                    $port = (string) ($parts['port'] ?? '5432');
                    $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port, $dbName);
                    $pdo = new PDO($dsn, $user, $pass, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_TIMEOUT => 4,
                    ]);
                    ensure_mysql_schema($pdo);
                    return $pdo;
                } catch (Throwable $e) {
                    $pdo = null;
                }
            } elseif ($scheme === 'mysql' && extension_loaded('pdo_mysql')) {
                try {
                    $port = (string) ($parts['port'] ?? '3306');
                    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $dbName);
                    $pdo = new PDO($dsn, $user, $pass, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_TIMEOUT => 4,
                    ]);
                    ensure_mysql_schema($pdo);
                    return $pdo;
                } catch (Throwable $e) {
                    $pdo = null;
                }
            }
        }
    }

    if (!extension_loaded('pdo_mysql')) {
        return null;
    }

    $ports = [];
    if (DB_PORT !== '') {
        $ports[] = DB_PORT;
    } elseif (in_array(strtolower(DB_HOST), ['127.0.0.1', 'localhost'], true)) {
        $ports = ['3306', '3307'];
    } else {
        $ports = ['3306'];
    }

    foreach ($ports as $port) {
        try {
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, $port, DB_NAME);
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 2,
            ]);
            ensure_mysql_schema($pdo);
            return $pdo;
        } catch (Throwable $e) {
            $pdo = null;
        }
    }

    return null;
}

/**
 * Returns the active storage backend ('mysql', 'pgsql', or 'json').
 */
function get_storage_driver(): string
{
    $pdo = get_db_connection();
    if ($pdo === null) {
        return 'json';
    }
    $drv = strtolower((string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
    return $drv !== '' ? $drv : 'mysql';
}

function ensure_data_dir(): void
{
    if (!is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0775, true);
    }
}

function read_json_records(string $filename): array
{
    ensure_data_dir();
    $path = DATA_DIR . DIRECTORY_SEPARATOR . $filename;
    if (!file_exists($path)) {
        return [];
    }
    $raw = file_get_contents($path);
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function write_json_records(string $filename, array $records): bool
{
    ensure_data_dir();
    $path = DATA_DIR . DIRECTORY_SEPARATOR . $filename;
    $json = json_encode(array_values($records), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents($path, $json, LOCK_EX) !== false;
}

/**
 * Normalizes a preferred language code to one of 'en', 'gu', 'hi', or 'mr'.
 */
function normalize_appointment_lang(?string $lang): string
{
    $code = strtolower(trim((string) $lang));
    return in_array($code, ['en', 'gu', 'hi', 'mr'], true) ? $code : 'en';
}

/**
 * Generates a unique booking reference code (e.g., LDS-849201).
 */
function generate_reference_code(): string
{
    return 'LDS-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
}

/**
 * Returns new-patient consultation fee & clinic payment settings (DB + JSON fallback).
 */
function get_consultation_payment_settings(): array
{
    $defaults = [
        'enabled' => defined('CONSULTATION_FEE_ENABLED') ? (bool) CONSULTATION_FEE_ENABLED : true,
        'new_patient_fee' => defined('CONSULTATION_FEE_INR') ? (int) CONSULTATION_FEE_INR : 300,
        'upi_id' => (defined('CLINIC_UPI_ID') && trim((string) CLINIC_UPI_ID) !== '') ? trim((string) CLINIC_UPI_ID) : '9028614191@upi',
        'upi_name' => "Dr. Ketan's Advanced Dental Clinic",
        'razorpay_key_id' => defined('RAZORPAY_KEY_ID') ? trim((string) RAZORPAY_KEY_ID) : trim((string) (getenv('RAZORPAY_KEY_ID') ?: '')),
        'razorpay_key_secret' => defined('RAZORPAY_KEY_SECRET') ? trim((string) RAZORPAY_KEY_SECRET) : trim((string) (getenv('RAZORPAY_KEY_SECRET') ?: '')),
        'razorpay_page_url' => defined('RAZORPAY_PAGE_URL') ? trim((string) RAZORPAY_PAGE_URL) : trim((string) (getenv('RAZORPAY_PAGE_URL') ?: '')),
    ];

    // Direct code/env Razorpay constants in config/razorpay.php always take priority when set
    $resolved = $defaults;
    $pdo = get_db_connection();
    if ($pdo !== null) {
        try {
            $stmt = $pdo->query('SELECT settings_json FROM payment_settings WHERE id = 1 LIMIT 1');
            $raw = $stmt->fetchColumn();
            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $resolved = array_merge($defaults, $decoded);
                }
            }
        } catch (Throwable $e) {
            // Fall through to JSON file
        }
    } else {
        $json = read_json_records('payment-settings.json');
        if (!empty($json) && is_array($json)) {
            $resolved = array_merge($defaults, $json);
        }
    }

    if ($defaults['razorpay_key_id'] !== '') {
        $resolved['razorpay_key_id'] = $defaults['razorpay_key_id'];
    }
    if ($defaults['razorpay_key_secret'] !== '') {
        $resolved['razorpay_key_secret'] = $defaults['razorpay_key_secret'];
    }
    if ($defaults['razorpay_page_url'] !== '') {
        $resolved['razorpay_page_url'] = $defaults['razorpay_page_url'];
    }

    return $resolved;
}

/**
 * Persists new-patient consultation fee & clinic payment settings.
 */
function save_consultation_payment_settings(array $input): bool
{
    $existing = get_consultation_payment_settings();
    $fee = max(0, min(50000, (int) ($input['new_patient_fee'] ?? 300)));
    $newSecret = trim((string) ($input['razorpay_key_secret'] ?? ''));
    $rawPageUrl = trim((string) ($input['razorpay_page_url'] ?? ''));
    if ($rawPageUrl !== '' && !preg_match('#^https?://#i', $rawPageUrl)) {
        $rawPageUrl = 'https://' . ltrim($rawPageUrl, '/');
    }
    $settings = [
        'enabled' => !empty($input['enabled']),
        'new_patient_fee' => $fee,
        'upi_id' => trim((string) ($input['upi_id'] ?? '9028614191@upi')) ?: '9028614191@upi',
        'upi_name' => trim((string) ($input['upi_name'] ?? "Dr. Ketan's Advanced Dental Clinic")) ?: "Dr. Ketan's Advanced Dental Clinic",
        'razorpay_key_id' => trim((string) ($input['razorpay_key_id'] ?? '')),
        'razorpay_key_secret' => $newSecret !== '' ? $newSecret : (string) ($existing['razorpay_key_secret'] ?? ''),
        'razorpay_page_url' => $rawPageUrl,
    ];

    $jsonStr = json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    $savedDb = false;
    $pdo = get_db_connection();
    if ($pdo !== null && $jsonStr !== false) {
        try {
            $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
            $sql = $driver === 'pgsql'
                ? 'INSERT INTO payment_settings (id, settings_json) VALUES (1, :json) ON CONFLICT (id) DO UPDATE SET settings_json = EXCLUDED.settings_json, updated_at = CURRENT_TIMESTAMP'
                : 'INSERT INTO payment_settings (id, settings_json) VALUES (1, :json) ON DUPLICATE KEY UPDATE settings_json = VALUES(settings_json), updated_at = CURRENT_TIMESTAMP';
            $stmt = $pdo->prepare($sql);
            $savedDb = $stmt->execute([':json' => $jsonStr]);
        } catch (Throwable $e) {
            $savedDb = false;
        }
    }

    $savedJson = write_json_records('payment-settings.json', $settings);
    return $savedDb || $savedJson;
}

/**
 * Creates a Razorpay Order via REST API when both Key ID and Key Secret are configured.
 */
function create_razorpay_order(int $amountInr, string $receiptRef, array $paySettings): array
{
    $keyId = trim((string) ($paySettings['razorpay_key_id'] ?? ''));
    $keySecret = trim((string) ($paySettings['razorpay_key_secret'] ?? ''));
    if ($keyId === '' || $keySecret === '' || $amountInr <= 0 || !function_exists('curl_init')) {
        return ['ok' => false, 'order_id' => ''];
    }

    $payload = json_encode([
        'amount' => $amountInr * 100,
        'currency' => 'INR',
        'receipt' => substr($receiptRef, 0, 40),
        'notes' => ['reference_code' => $receiptRef],
    ]);

    $ch = curl_init('https://api.razorpay.com/v1/orders');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_USERPWD => $keyId . ':' . $keySecret,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT => 8,
    ]);
    $raw = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $decoded = is_string($raw) ? json_decode($raw, true) : null;
    if ($status >= 200 && $status < 300 && is_array($decoded) && !empty($decoded['id'])) {
        return ['ok' => true, 'order_id' => (string) $decoded['id']];
    }

    return [
        'ok' => false,
        'order_id' => '',
        'detail' => is_array($decoded) && !empty($decoded['error']['description'])
            ? (string) $decoded['error']['description']
            : 'Unable to create Razorpay order.',
    ];
}

/**
 * Verifies a Razorpay Checkout HMAC-SHA256 payment signature.
 */
function verify_razorpay_signature(string $orderId, string $paymentId, string $signature, string $keySecret): bool
{
    if ($orderId === '' || $paymentId === '' || $signature === '' || $keySecret === '') {
        return false;
    }
    $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, $keySecret);
    return hash_equals($expected, $signature);
}

/**
 * Saves a new appointment and returns the saved record.
 */
function save_appointment(array $data): array
{
    $reference = generate_reference_code();
    $visitType = trim($data['visit_type'] ?? 'New Patient');
    $paySettings = get_consultation_payment_settings();
    $consultFee = (!empty($paySettings['enabled']) && $visitType === 'New Patient' && (int) ($paySettings['new_patient_fee'] ?? 0) > 0)
        ? (int) $paySettings['new_patient_fee']
        : 0;
    $payStatus = $consultFee > 0 ? 'pending' : 'not_required';

    $record = [
        'id' => time() . random_int(10, 99),
        'reference_code' => $reference,
        'patient_name' => trim($data['patient_name']),
        'phone' => trim($data['phone']),
        'email' => trim($data['email']),
        'service' => trim($data['service']),
        'doctor' => trim($data['doctor'] ?? 'Any Available Dentist'),
        'preferred_date' => trim($data['preferred_date']),
        'preferred_time' => trim($data['preferred_time']),
        'visit_type' => $visitType,
        'gender' => trim((string) ($data['gender'] ?? '')),
        'preferred_lang' => normalize_appointment_lang($data['preferred_lang'] ?? null),
        'token_number' => null,
        'token_date' => null,
        'queue_status' => 'waiting',
        'called_at' => null,
        'consultation_fee' => $consultFee,
        'payment_status' => $payStatus,
        'payment_method' => '',
        'payment_ref' => '',
        'paid_at' => null,
        'notes' => trim($data['notes'] ?? ''),
        'status' => 'Pending',
        'created_at' => date('Y-m-d H:i:s'),
    ];

    $pdo = get_db_connection();
    if ($pdo !== null) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO appointments
                 (reference_code, patient_name, phone, email, service, doctor, preferred_date, preferred_time, visit_type, gender, preferred_lang, consultation_fee, payment_status, notes, status)
                 VALUES (:reference_code, :patient_name, :phone, :email, :service, :doctor, :preferred_date, :preferred_time, :visit_type, :gender, :preferred_lang, :consultation_fee, :payment_status, :notes, :status)'
            );
            $stmt->execute([
                ':reference_code' => $record['reference_code'],
                ':patient_name' => $record['patient_name'],
                ':phone' => $record['phone'],
                ':email' => $record['email'],
                ':service' => $record['service'],
                ':doctor' => $record['doctor'],
                ':preferred_date' => $record['preferred_date'],
                ':preferred_time' => $record['preferred_time'],
                ':visit_type' => $record['visit_type'],
                ':gender' => $record['gender'],
                ':preferred_lang' => $record['preferred_lang'],
                ':consultation_fee' => $record['consultation_fee'],
                ':payment_status' => $record['payment_status'],
                ':notes' => $record['notes'],
                ':status' => $record['status'],
            ]);
        } catch (Throwable $e) {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO appointments
                     (reference_code, patient_name, phone, email, service, doctor, preferred_date, preferred_time, visit_type, gender, notes, status)
                     VALUES (:reference_code, :patient_name, :phone, :email, :service, :doctor, :preferred_date, :preferred_time, :visit_type, :gender, :notes, :status)'
                );
                $stmt->execute([
                    ':reference_code' => $record['reference_code'],
                    ':patient_name' => $record['patient_name'],
                    ':phone' => $record['phone'],
                    ':email' => $record['email'],
                    ':service' => $record['service'],
                    ':doctor' => $record['doctor'],
                    ':preferred_date' => $record['preferred_date'],
                    ':preferred_time' => $record['preferred_time'],
                    ':visit_type' => $record['visit_type'],
                    ':gender' => $record['gender'],
                    ':notes' => $record['notes'],
                    ':status' => $record['status'],
                ]);
            } catch (Throwable $e2) {
                $stmt = $pdo->prepare(
                    'INSERT INTO appointments
                     (reference_code, patient_name, phone, email, service, doctor, preferred_date, preferred_time, visit_type, notes, status)
                     VALUES (:reference_code, :patient_name, :phone, :email, :service, :doctor, :preferred_date, :preferred_time, :visit_type, :notes, :status)'
                );
                $stmt->execute([
                    ':reference_code' => $record['reference_code'],
                    ':patient_name' => $record['patient_name'],
                    ':phone' => $record['phone'],
                    ':email' => $record['email'],
                    ':service' => $record['service'],
                    ':doctor' => $record['doctor'],
                    ':preferred_date' => $record['preferred_date'],
                    ':preferred_time' => $record['preferred_time'],
                    ':visit_type' => $record['visit_type'],
                    ':notes' => $record['notes'],
                    ':status' => $record['status'],
                ]);
            }
        }
        try {
            $record['id'] = (int) $pdo->lastInsertId();
        } catch (Throwable $e) {
            $record['id'] = (int) ($record['id'] ?? 0);
        }
        return $record;
    }

    $appointments = read_json_records('appointments.json');
    array_unshift($appointments, $record);
    write_json_records('appointments.json', $appointments);
    return $record;
}

/**
 * Retrieves all appointments sorted newest/upcoming first.
 */
function get_appointments(): array
{
    $pdo = get_db_connection();
    if ($pdo !== null) {
        $stmt = $pdo->query('SELECT * FROM appointments ORDER BY preferred_date ASC, created_at DESC');
        return $stmt->fetchAll();
    }

    return read_json_records('appointments.json');
}

/**
 * Retrieves a single appointment by its reference code.
 */
function get_appointment_by_reference(string $referenceCode): ?array
{
    $pdo = get_db_connection();
    if ($pdo !== null) {
        $stmt = $pdo->prepare('SELECT * FROM appointments WHERE reference_code = :ref LIMIT 1');
        $stmt->execute([':ref' => $referenceCode]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    foreach (read_json_records('appointments.json') as $item) {
        if (($item['reference_code'] ?? '') === $referenceCode) {
            return $item;
        }
    }
    return null;
}

/**
 * Updates an appointment's status and optionally its preferred date/time and language.
 * When status is set to 'Confirmed', assigns the next daily sequential Token Number (1, 2, 3...)
 * scoped to the appointment's visit date so each new day resets and starts from 1.
 */
function update_appointment_details(
    string $referenceCode,
    string $status,
    ?string $preferredDate = null,
    ?string $preferredTime = null,
    ?string $preferredLang = null
): bool {
    $allowed = ['Pending', 'Confirmed', 'Completed', 'Cancelled'];
    if (!in_array($status, $allowed, true)) {
        return false;
    }

    $cleanDate = ($preferredDate !== null && trim($preferredDate) !== '' && strtotime($preferredDate) !== false)
        ? date('Y-m-d', strtotime(trim($preferredDate)))
        : null;
    $cleanTime = ($preferredTime !== null && trim($preferredTime) !== '')
        ? trim($preferredTime)
        : null;
    $cleanLang = ($preferredLang !== null && trim($preferredLang) !== '')
        ? normalize_appointment_lang($preferredLang)
        : null;

    $pdo = get_db_connection();
    if ($pdo !== null) {
        $fields = ['status = :status'];
        $params = [':status' => $status, ':ref' => $referenceCode];
        if ($cleanDate !== null) {
            $fields[] = 'preferred_date = :preferred_date';
            $params[':preferred_date'] = $cleanDate;
        }
        if ($cleanTime !== null) {
            $fields[] = 'preferred_time = :preferred_time';
            $params[':preferred_time'] = $cleanTime;
        }
        $baseFields = $fields;
        $baseParams = $params;
        if ($cleanLang !== null) {
            $fields[] = 'preferred_lang = :preferred_lang';
            $params[':preferred_lang'] = $cleanLang;
        }

        if ($status === 'Confirmed') {
            try {
                $curStmt = $pdo->prepare('SELECT preferred_date, token_number, token_date FROM appointments WHERE reference_code = :ref LIMIT 1');
                $curStmt->execute([':ref' => $referenceCode]);
                $curRow = $curStmt->fetch();
                if (is_array($curRow)) {
                    $effectiveDate = $cleanDate ?? trim((string) ($curRow['preferred_date'] ?? ''));
                    if ($effectiveDate === '' || strtotime($effectiveDate) === false) {
                        $effectiveDate = date('Y-m-d');
                    } else {
                        $effectiveDate = date('Y-m-d', strtotime($effectiveDate));
                    }
                    $existingToken = (int) ($curRow['token_number'] ?? 0);
                    $existingTokenDate = trim((string) ($curRow['token_date'] ?? ''));
                    if ($existingToken > 0 && $existingTokenDate === $effectiveDate) {
                        $assignedToken = $existingToken;
                    } else {
                        $maxStmt = $pdo->prepare('SELECT COALESCE(MAX(token_number), 0) FROM appointments WHERE token_date = :tdate');
                        $maxStmt->execute([':tdate' => $effectiveDate]);
                        $assignedToken = ((int) $maxStmt->fetchColumn()) + 1;
                    }
                    $fields[] = 'token_number = :token_number';
                    $fields[] = 'token_date = :token_date';
                    $params[':token_number'] = $assignedToken;
                    $params[':token_date'] = $effectiveDate;
                }
            } catch (Throwable $e) {
                // Token columns unavailable under restricted DB permissions
            }
        } elseif ($status === 'Completed') {
            $fields[] = 'queue_status = :queue_status';
            $params[':queue_status'] = 'done';
        } elseif ($status === 'Pending' || $status === 'Cancelled') {
            $fields[] = 'queue_status = :queue_status';
            $params[':queue_status'] = 'waiting';
        }

        try {
            $sql = 'UPDATE appointments SET ' . implode(', ', $fields) . ' WHERE reference_code = :ref';
            $stmt = $pdo->prepare($sql);
            return $stmt->execute($params);
        } catch (Throwable $e) {
            $sql = 'UPDATE appointments SET ' . implode(', ', $baseFields) . ' WHERE reference_code = :ref';
            $stmt = $pdo->prepare($sql);
            return $stmt->execute($baseParams);
        }
    }

    $appointments = read_json_records('appointments.json');
    $targetIdx = null;
    foreach ($appointments as $idx => $item) {
        if (($item['reference_code'] ?? '') === $referenceCode) {
            $targetIdx = $idx;
            break;
        }
    }
    if ($targetIdx === null) {
        return false;
    }

    $item = $appointments[$targetIdx];
    $item['status'] = $status;
    if ($cleanDate !== null) {
        $item['preferred_date'] = $cleanDate;
    }
    if ($cleanTime !== null) {
        $item['preferred_time'] = $cleanTime;
    }
    if ($cleanLang !== null) {
        $item['preferred_lang'] = $cleanLang;
    }

    if ($status === 'Confirmed') {
        $effectiveDate = $cleanDate ?? trim((string) ($item['preferred_date'] ?? ''));
        if ($effectiveDate === '' || strtotime($effectiveDate) === false) {
            $effectiveDate = date('Y-m-d');
        } else {
            $effectiveDate = date('Y-m-d', strtotime($effectiveDate));
        }
        $existingToken = (int) ($item['token_number'] ?? 0);
        $existingTokenDate = trim((string) ($item['token_date'] ?? ''));
        if ($existingToken <= 0 || $existingTokenDate !== $effectiveDate) {
            $maxToken = 0;
            foreach ($appointments as $other) {
                if (($other['token_date'] ?? '') === $effectiveDate) {
                    $t = (int) ($other['token_number'] ?? 0);
                    if ($t > $maxToken) {
                        $maxToken = $t;
                    }
                }
            }
            $item['token_number'] = $maxToken + 1;
            $item['token_date'] = $effectiveDate;
        }
    } elseif ($status === 'Completed') {
        $item['queue_status'] = 'done';
    } elseif ($status === 'Pending' || $status === 'Cancelled') {
        $item['queue_status'] = 'waiting';
    }

    $appointments[$targetIdx] = $item;
    return write_json_records('appointments.json', $appointments);
}

/**
 * Updates an appointment status ('Pending', 'Confirmed', 'Completed', 'Cancelled').
 */
function update_appointment_status(string $referenceCode, string $status): bool
{
    return update_appointment_details($referenceCode, $status);
}

/**
 * Returns the live queue state for a specific date (defaults to today Y-m-d).
 * Includes confirmed/completed visits with assigned daily tokens sorted by token_number ASC.
 */
function get_live_queue_for_date(?string $date = null): array
{
    $targetDate = ($date !== null && trim($date) !== '' && strtotime($date) !== false)
        ? date('Y-m-d', strtotime(trim($date)))
        : date('Y-m-d');

    $all = get_appointments();
    $items = [];
    foreach ($all as $row) {
        $token = (int) ($row['token_number'] ?? 0);
        if ($token <= 0) {
            continue;
        }
        $rowDate = trim((string) ($row['token_date'] ?? $row['preferred_date'] ?? ''));
        if ($rowDate !== $targetDate) {
            continue;
        }
        $st = (string) ($row['status'] ?? 'Pending');
        if ($st === 'Cancelled' || $st === 'Pending') {
            continue;
        }
        $qState = trim((string) ($row['queue_status'] ?? ''));
        if ($qState === '') {
            $qState = ($st === 'Completed') ? 'done' : 'waiting';
        } elseif ($st === 'Completed' && $qState !== 'done') {
            $qState = 'done';
        }
        $row['token_number'] = $token;
        $row['token_date'] = $rowDate;
        $row['queue_status'] = $qState;
        $items[] = $row;
    }

    usort($items, static function (array $a, array $b): int {
        return ((int) $a['token_number']) <=> ((int) $b['token_number']);
    });

    $nowServing = null;
    $waitingList = [];
    $completedList = [];

    foreach ($items as $item) {
        if ($item['queue_status'] === 'serving' && $nowServing === null) {
            $nowServing = $item;
        } elseif ($item['queue_status'] === 'done') {
            $completedList[] = $item;
        } else {
            $waitingList[] = $item;
        }
    }

    $nextWaiting = $waitingList[0] ?? null;

    return [
        'date' => $targetDate,
        'now_serving' => $nowServing,
        'next_waiting' => $nextWaiting,
        'waiting_list' => $waitingList,
        'completed_list' => $completedList,
        'items' => $items,
    ];
}

/**
 * Sets a specific appointment's token as 'serving' in the live queue (marking any prior serving token as 'done')
 * and returns both the now-serving patient and the next waiting patient so WhatsApp alerts can be sent immediately.
 */
function call_queue_token(string $referenceCode): array
{
    $cleanRef = trim($referenceCode);
    if ($cleanRef === '') {
        return ['ok' => false, 'detail' => 'Missing reference code.'];
    }

    $appt = get_appointment_by_reference($cleanRef);
    if ($appt === null) {
        return ['ok' => false, 'detail' => 'Appointment not found.'];
    }

    if ((int) ($appt['token_number'] ?? 0) <= 0 || ($appt['status'] ?? '') !== 'Confirmed') {
        update_appointment_details($cleanRef, 'Confirmed');
        $appt = get_appointment_by_reference($cleanRef) ?? $appt;
    }

    $targetDate = trim((string) ($appt['token_date'] ?? $appt['preferred_date'] ?? ''));
    if ($targetDate === '' || strtotime($targetDate) === false) {
        $targetDate = date('Y-m-d');
    } else {
        $targetDate = date('Y-m-d', strtotime($targetDate));
    }

    $nowStr = date('Y-m-d H:i:s');
    $pdo = get_db_connection();
    if ($pdo !== null) {
        try {
            $doneStmt = $pdo->prepare(
                "UPDATE appointments
                 SET queue_status = 'done', status = 'Completed'
                 WHERE token_date = :tdate AND queue_status = 'serving' AND reference_code <> :ref"
            );
            $doneStmt->execute([':tdate' => $targetDate, ':ref' => $cleanRef]);

            $serveStmt = $pdo->prepare(
                "UPDATE appointments
                 SET queue_status = 'serving', status = 'Confirmed', called_at = :called
                 WHERE reference_code = :ref"
            );
            $serveStmt->execute([':called' => $nowStr, ':ref' => $cleanRef]);
        } catch (Throwable $e) {
            return ['ok' => false, 'detail' => 'Could not update queue state in database: ' . $e->getMessage()];
        }
    } else {
        $appointments = read_json_records('appointments.json');
        foreach ($appointments as &$row) {
            $rowDate = trim((string) ($row['token_date'] ?? $row['preferred_date'] ?? ''));
            if (($row['reference_code'] ?? '') === $cleanRef) {
                $row['status'] = 'Confirmed';
                $row['queue_status'] = 'serving';
                $row['called_at'] = $nowStr;
            } elseif ($rowDate === $targetDate && ($row['queue_status'] ?? '') === 'serving') {
                $row['queue_status'] = 'done';
                $row['status'] = 'Completed';
            }
        }
        unset($row);
        write_json_records('appointments.json', $appointments);
    }

    $queue = get_live_queue_for_date($targetDate);
    $serving = $queue['now_serving'] ?? get_appointment_by_reference($cleanRef);
    $servingToken = (int) ($serving['token_number'] ?? 0);
    $nextWaiting = null;
    foreach ($queue['waiting_list'] as $wItem) {
        if ((int) ($wItem['token_number'] ?? 0) > $servingToken) {
            $nextWaiting = $wItem;
            break;
        }
    }
    if ($nextWaiting === null && !empty($queue['waiting_list'])) {
        $nextWaiting = $queue['waiting_list'][0];
    }

    return [
        'ok' => true,
        'date' => $targetDate,
        'serving' => $serving,
        'next_waiting' => $nextWaiting,
        'queue' => $queue,
    ];
}

/**
 * Advances the live queue for a date to the next waiting token.
 */
function advance_live_queue(?string $date = null): array
{
    $queue = get_live_queue_for_date($date);
    $next = $queue['next_waiting'] ?? null;
    if ($next === null) {
        return ['ok' => false, 'detail' => 'No waiting patients left in today\'s queue.'];
    }
    return call_queue_token((string) $next['reference_code']);
}

/**
 * Marks a live queue appointment token as done / completed.
 */
function complete_queue_token(string $referenceCode): bool
{
    $cleanRef = trim($referenceCode);
    if ($cleanRef === '') {
        return false;
    }

    $pdo = get_db_connection();
    if ($pdo !== null) {
        try {
            $stmt = $pdo->prepare(
                "UPDATE appointments SET queue_status = 'done', status = 'Completed' WHERE reference_code = :ref"
            );
            return $stmt->execute([':ref' => $cleanRef]);
        } catch (Throwable $e) {
            return update_appointment_details($cleanRef, 'Completed');
        }
    }

    $appointments = read_json_records('appointments.json');
    $changed = false;
    foreach ($appointments as &$row) {
        if (($row['reference_code'] ?? '') === $cleanRef) {
            $row['queue_status'] = 'done';
            $row['status'] = 'Completed';
            $changed = true;
            break;
        }
    }
    unset($row);

    return $changed ? write_json_records('appointments.json', $appointments) : false;
}

/**
 * Updates consultation fee payment status, method, and receipt/UTR reference.
 */
function update_appointment_payment(
    string $referenceCode,
    string $paymentMethod,
    string $paymentStatus = 'paid',
    string $paymentRef = ''
): bool {
    $cleanRef = trim($referenceCode);
    if ($cleanRef === '') {
        return false;
    }

    $allowedStatuses = ['pending', 'paid', 'pay_at_clinic', 'not_required'];
    if (!in_array($paymentStatus, $allowedStatuses, true)) {
        $paymentStatus = 'paid';
    }

    $cleanMethod = trim($paymentMethod);
    $cleanPayRef = trim($paymentRef);
    $paidAt = ($paymentStatus === 'paid') ? date('Y-m-d H:i:s') : null;

    $pdo = get_db_connection();
    if ($pdo !== null) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE appointments
                 SET payment_status = :pstatus, payment_method = :pmethod, payment_ref = :pref, paid_at = :paid_at
                 WHERE reference_code = :ref'
            );
            return $stmt->execute([
                ':pstatus' => $paymentStatus,
                ':pmethod' => $cleanMethod,
                ':pref' => $cleanPayRef,
                ':paid_at' => $paidAt,
                ':ref' => $cleanRef,
            ]);
        } catch (Throwable $e) {
            return false;
        }
    }

    $appointments = read_json_records('appointments.json');
    $changed = false;
    foreach ($appointments as &$row) {
        if (($row['reference_code'] ?? '') === $cleanRef) {
            $row['payment_status'] = $paymentStatus;
            $row['payment_method'] = $cleanMethod;
            $row['payment_ref'] = $cleanPayRef;
            $row['paid_at'] = $paidAt;
            $changed = true;
            break;
        }
    }
    unset($row);

    return $changed ? write_json_records('appointments.json', $appointments) : false;
}

/**
 * Deletes an appointment by its reference code.
 */
function delete_appointment(string $referenceCode): bool
{
    $cleanRef = trim($referenceCode);
    if ($cleanRef === '') {
        return false;
    }

    $pdo = get_db_connection();
    if ($pdo !== null) {
        $stmt = $pdo->prepare('DELETE FROM appointments WHERE reference_code = :ref');
        $stmt->execute([':ref' => $cleanRef]);
        return $stmt->rowCount() > 0;
    }

    $appointments = read_json_records('appointments.json');
    $filtered = array_values(array_filter(
        $appointments,
        static fn(array $item): bool => ($item['reference_code'] ?? '') !== $cleanRef
    ));

    if (count($filtered) === count($appointments)) {
        return false;
    }

    return write_json_records('appointments.json', $filtered);
}

/**
 * Saves a contact inquiry message.
 */
function save_contact_message(array $data): array
{
    $record = [
        'id' => time() . random_int(10, 99),
        'full_name' => trim($data['full_name']),
        'email' => trim($data['email']),
        'phone' => trim($data['phone'] ?? ''),
        'subject' => trim($data['subject']),
        'message' => trim($data['message']),
        'created_at' => date('Y-m-d H:i:s'),
    ];

    $pdo = get_db_connection();
    if ($pdo !== null) {
        $stmt = $pdo->prepare(
            'INSERT INTO contact_messages (full_name, email, phone, subject, message)
             VALUES (:full_name, :email, :phone, :subject, :message)'
        );
        $stmt->execute([
            ':full_name' => $record['full_name'],
            ':email' => $record['email'],
            ':phone' => $record['phone'],
            ':subject' => $record['subject'],
            ':message' => $record['message'],
        ]);
        try {
            $record['id'] = (int) $pdo->lastInsertId();
        } catch (Throwable $e) {
            $record['id'] = (int) ($record['id'] ?? 0);
        }
        return $record;
    }

    $messages = read_json_records('messages.json');
    array_unshift($messages, $record);
    write_json_records('messages.json', $messages);
    return $record;
}

/**
 * Retrieves all contact messages.
 */
function get_contact_messages(): array
{
    $pdo = get_db_connection();
    if ($pdo !== null) {
        $stmt = $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC');
        return $stmt->fetchAll();
    }

    return read_json_records('messages.json');
}

/**
 * Retrieves all collected patient feedback records (newest first).
 */
function get_patient_feedback(): array
{
    $pdo = get_db_connection();
    if ($pdo !== null) {
        try {
            $stmt = $pdo->query('SELECT * FROM patient_feedback ORDER BY created_at DESC');
            $dbRows = $stmt->fetchAll();
            $existingIds = [];
            foreach ($dbRows as $r) {
                $existingIds[(string) ($r['id'] ?? '')] = true;
            }

            // Sync any new feedback written directly to data/feedback.json (e.g. by Node WhatsApp bridge)
            $jsonRows = read_json_records('feedback.json');
            $inserted = false;
            if (!empty($jsonRows)) {
                $ins = $pdo->prepare(
                    'INSERT INTO patient_feedback
                     (id, reference_code, patient_name, phone, doctor, category_name, rating, comment, source, created_at)
                     VALUES (:id, :reference_code, :patient_name, :phone, :doctor, :category_name, :rating, :comment, :source, :created_at)'
                );
                foreach ($jsonRows as $item) {
                    $itemId = trim((string) ($item['id'] ?? ''));
                    if ($itemId === '' || isset($existingIds[$itemId])) {
                        continue;
                    }
                    try {
                        $ins->execute([
                            ':id' => $itemId,
                            ':reference_code' => trim((string) ($item['reference_code'] ?? '')),
                            ':patient_name' => trim((string) ($item['patient_name'] ?? 'Patient')),
                            ':phone' => trim((string) ($item['phone'] ?? '')),
                            ':doctor' => trim((string) ($item['doctor'] ?? '')),
                            ':category_name' => trim((string) ($item['category_name'] ?? '')),
                            ':rating' => max(1, min(5, (int) ($item['rating'] ?? 5))),
                            ':comment' => trim((string) ($item['comment'] ?? '')),
                            ':source' => trim((string) ($item['source'] ?? 'whatsapp')),
                            ':created_at' => trim((string) ($item['created_at'] ?? '')) ?: date('Y-m-d H:i:s'),
                        ]);
                        $existingIds[$itemId] = true;
                        $inserted = true;
                    } catch (Throwable $e) {
                        // Ignore duplicate insert races
                    }
                }
            }

            if ($inserted) {
                $dbRows = $pdo->query('SELECT * FROM patient_feedback ORDER BY created_at DESC')->fetchAll();
            }

            return array_map(static function (array $row): array {
                $row['rating'] = (int) ($row['rating'] ?? 5);
                return $row;
            }, $dbRows);
        } catch (Throwable $e) {
            // Fall through to JSON fallback
        }
    }

    return read_json_records('feedback.json');
}

/**
 * Saves a patient feedback record into MySQL (and data/feedback.json).
 */
function save_patient_feedback(array $data): array
{
    $rating = max(1, min(5, (int) ($data['rating'] ?? 5)));
    $record = [
        'id' => time() . random_int(10, 99),
        'reference_code' => trim((string) ($data['reference_code'] ?? '')),
        'patient_name' => trim((string) ($data['patient_name'] ?? 'Patient')),
        'phone' => trim((string) ($data['phone'] ?? '')),
        'doctor' => trim((string) ($data['doctor'] ?? '')),
        'category_name' => trim((string) ($data['category_name'] ?? '')),
        'rating' => $rating,
        'comment' => trim((string) ($data['comment'] ?? '')),
        'source' => trim((string) ($data['source'] ?? 'whatsapp')),
        'created_at' => date('Y-m-d H:i:s'),
    ];

    $pdo = get_db_connection();
    if ($pdo !== null) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO patient_feedback
                 (id, reference_code, patient_name, phone, doctor, category_name, rating, comment, source, created_at)
                 VALUES (:id, :reference_code, :patient_name, :phone, :doctor, :category_name, :rating, :comment, :source, :created_at)'
            );
            $stmt->execute([
                ':id' => (string) $record['id'],
                ':reference_code' => $record['reference_code'],
                ':patient_name' => $record['patient_name'],
                ':phone' => $record['phone'],
                ':doctor' => $record['doctor'],
                ':category_name' => $record['category_name'],
                ':rating' => $record['rating'],
                ':comment' => $record['comment'],
                ':source' => $record['source'],
                ':created_at' => $record['created_at'],
            ]);
        } catch (Throwable $e) {
            // Continue and keep JSON synced
        }
    }

    $all = read_json_records('feedback.json');
    array_unshift($all, $record);
    write_json_records('feedback.json', $all);
    return $record;
}

/**
 * Deletes a patient feedback record by ID from MySQL and data/feedback.json.
 */
function delete_patient_feedback(string $feedbackId): bool
{
    $cleanId = trim($feedbackId);
    if ($cleanId === '') {
        return false;
    }

    $deletedFromDb = false;
    $pdo = get_db_connection();
    if ($pdo !== null) {
        try {
            $stmt = $pdo->prepare('DELETE FROM patient_feedback WHERE id = :id');
            $stmt->execute([':id' => $cleanId]);
            $deletedFromDb = $stmt->rowCount() > 0;
        } catch (Throwable $e) {
            $deletedFromDb = false;
        }
    }

    $all = read_json_records('feedback.json');
    $filtered = array_values(array_filter(
        $all,
        static fn(array $item): bool => (string) ($item['id'] ?? '') !== $cleanId
    ));

    $deletedFromJson = count($filtered) !== count($all);
    if ($deletedFromJson) {
        write_json_records('feedback.json', $filtered);
    }

    return $deletedFromDb || $deletedFromJson;
}
