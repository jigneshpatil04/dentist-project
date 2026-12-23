<?php
/**
 * Lumina Dental Studio - Dental Prescription Categories, Pre-set Medicines & Storage
 */

declare(strict_types=1);

require_once __DIR__ . '/storage.php';

define('PRESCRIPTIONS_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'prescriptions');
define('PRESCRIPTIONS_INDEX_FILE', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'prescriptions.json');
define('PRESCRIPTION_CATEGORIES_FILE', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'prescription-categories.json');

/**
 * Returns default dental treatment categories with pre-set medicines and post-care advice.
 */
function get_default_dental_prescription_categories(): array
{
    return [
        'root_canal' => [
            'id' => 'root_canal',
            'name' => 'Root Canal Treatment',
            'care_advice' => 'Avoid chewing hard or sticky foods on the treated tooth until the final crown is placed. Mild tenderness for 2-3 days is normal. Complete the full antibiotic course.',
            'medicines' => [
                [
                    'name' => 'Amoxicillin 500mg + Clavulanate 125mg (Augmentin 625)',
                    'dosage' => '1 Tablet',
                    'timing' => 'Morning & Night (After Meal)',
                    'duration' => '5 Days',
                    'notes' => 'Antibiotic - complete full course',
                    'selected' => true,
                ],
                [
                    'name' => 'Metronidazole 400mg (Flagyl)',
                    'dosage' => '1 Tablet',
                    'timing' => 'Morning & Night (After Meal)',
                    'duration' => '5 Days',
                    'notes' => 'Anaerobic infection control',
                    'selected' => true,
                ],
                [
                    'name' => 'Aceclofenac 100mg + Paracetamol 325mg (Zerodol-P)',
                    'dosage' => '1 Tablet',
                    'timing' => 'Morning & Night (After Meal)',
                    'duration' => '3-5 Days',
                    'notes' => 'For pain & inflammation relief',
                    'selected' => true,
                ],
                [
                    'name' => 'Pantoprazole 40mg (Pan-40)',
                    'dosage' => '1 Capsule',
                    'timing' => 'Morning (Before Breakfast)',
                    'duration' => '5 Days',
                    'notes' => 'Gastric protection',
                    'selected' => true,
                ],
                [
                    'name' => 'Chlorhexidine Gluconate 0.2% Mouthwash',
                    'dosage' => '10 ml Rinse',
                    'timing' => 'Twice Daily (After Brushing)',
                    'duration' => '7 Days',
                    'notes' => 'Swish gently for 30 sec, do not swallow',
                    'selected' => false,
                ],
            ],
        ],
        'extraction' => [
            'id' => 'extraction',
            'name' => 'Extraction',
            'care_advice' => 'Bite firmly on the gauze pad for 45 minutes. Do not spit, rinse vigorously, or drink with a straw for 24 hours. Apply an external ice pack intermittently today.',
            'medicines' => [
                [
                    'name' => 'Amoxicillin 500mg + Clavulanate 125mg (625mg)',
                    'dosage' => '1 Tablet',
                    'timing' => 'Morning & Night (After Meal)',
                    'duration' => '5 Days',
                    'notes' => 'Prevent post-extraction infection',
                    'selected' => true,
                ],
                [
                    'name' => 'Ketorolac Tromethamine 10mg (Ketorol-DT)',
                    'dosage' => '1 Tablet',
                    'timing' => 'Morning & Night / SOS (After Meal)',
                    'duration' => '3 Days',
                    'notes' => 'Fast pain relief',
                    'selected' => true,
                ],
                [
                    'name' => 'Diclofenac 50mg + Serratiopeptidase 10mg',
                    'dosage' => '1 Tablet',
                    'timing' => 'Morning & Night (After Meal)',
                    'duration' => '3 Days',
                    'notes' => 'Reduces swelling & soreness',
                    'selected' => true,
                ],
                [
                    'name' => 'Pantoprazole 40mg',
                    'dosage' => '1 Capsule',
                    'timing' => 'Morning (Before Breakfast)',
                    'duration' => '5 Days',
                    'notes' => 'Gastric protection',
                    'selected' => true,
                ],
                [
                    'name' => 'Chlorhexidine 0.2% Mouthwash',
                    'dosage' => '10 ml',
                    'timing' => 'Twice Daily (Start after 24 hours)',
                    'duration' => '7 Days',
                    'notes' => 'Gentle rinse only',
                    'selected' => true,
                ],
            ],
        ],
        'disimpaction' => [
            'id' => 'disimpaction',
            'name' => 'Disimpaction or Wisdom Tooth Removal',
            'care_advice' => 'Bite firmly on gauze for 45-60 minutes. Apply an external cold ice pack intermittently for the first 24 hours to reduce swelling. Eat soft, cool foods and avoid straws, smoking, or hot/spicy food for 48 hours.',
            'medicines' => [
                [
                    'name' => 'Amoxicillin 500mg + Clavulanate 125mg (Augmentin 625)',
                    'dosage' => '1 Tablet',
                    'timing' => 'Morning & Night (After Meal)',
                    'duration' => '5 Days',
                    'notes' => 'Post-surgical infection control',
                    'selected' => true,
                ],
                [
                    'name' => 'Metronidazole 400mg (Flagyl)',
                    'dosage' => '1 Tablet',
                    'timing' => 'Morning & Night (After Meal)',
                    'duration' => '5 Days',
                    'notes' => 'Anaerobic surgical site coverage',
                    'selected' => true,
                ],
                [
                    'name' => 'Aceclofenac 100mg + Paracetamol 325mg + Serratiopeptidase 15mg',
                    'dosage' => '1 Tablet',
                    'timing' => 'Morning & Night (After Meal)',
                    'duration' => '5 Days',
                    'notes' => 'Reduces wisdom tooth pain & jaw swelling',
                    'selected' => true,
                ],
                [
                    'name' => 'Ketorolac Tromethamine 10mg (Ketorol-DT)',
                    'dosage' => '1 Tablet',
                    'timing' => 'SOS (Only if severe pain, After Meal)',
                    'duration' => '3 Days',
                    'notes' => 'Breakthrough pain relief',
                    'selected' => false,
                ],
                [
                    'name' => 'Pantoprazole 40mg (Pan-40)',
                    'dosage' => '1 Capsule',
                    'timing' => 'Morning (Before Breakfast)',
                    'duration' => '5 Days',
                    'notes' => 'Gastric protection',
                    'selected' => true,
                ],
                [
                    'name' => 'Chlorhexidine Gluconate 0.2% Mouthwash',
                    'dosage' => '10 ml',
                    'timing' => 'Twice Daily (Start after 24 hours)',
                    'duration' => '7 Days',
                    'notes' => 'Gentle rinse only, do not spit forcefully',
                    'selected' => true,
                ],
            ],
        ],
        'composite_restoration' => [
            'id' => 'composite_restoration',
            'name' => 'Composite Restoration',
            'care_advice' => 'Wait until local numbness wears off completely before chewing to avoid biting your lip or cheek. Normal soft-to-regular foods can be resumed afterward. Contact the clinic if your bite feels high or uneven.',
            'medicines' => [
                [
                    'name' => 'Paracetamol 500mg (Dolo / Crocin)',
                    'dosage' => '1 Tablet',
                    'timing' => 'SOS (Only if mild soreness, After Meal)',
                    'duration' => '2 Days',
                    'notes' => 'Max 3 tablets per day',
                    'selected' => true,
                ],
                [
                    'name' => 'Desensitizing Toothpaste (Potassium Nitrate 5%)',
                    'dosage' => 'Pea-sized',
                    'timing' => 'Morning & Night Brushing',
                    'duration' => '14 Days',
                    'notes' => 'Settles post-restoration sensitivity',
                    'selected' => true,
                ],
            ],
        ],
        'aligners' => [
            'id' => 'aligners',
            'name' => 'Braces or Aligner',
            'care_advice' => 'For aligners: wear 20-22 hours daily and rinse with cool water. For braces: avoid hard, sticky, or crunchy foods and brush carefully around brackets after meals.',
            'medicines' => [
                [
                    'name' => 'Paracetamol 500mg',
                    'dosage' => '1 Tablet',
                    'timing' => 'SOS (First 1-2 days after adjustment/tray)',
                    'duration' => 'As needed',
                    'notes' => 'Eases initial orthodontic soreness',
                    'selected' => true,
                ],
                [
                    'name' => 'Orthodontic Relief Wax / Lip Moisturiser',
                    'dosage' => 'Topical',
                    'timing' => 'Apply if brackets or tray edges rub',
                    'duration' => 'As needed',
                    'notes' => 'External comfort care',
                    'selected' => true,
                ],
            ],
        ],
    ];
}

/**
 * Returns dental treatment categories, loading saved customizations from MySQL or JSON fallback.
 */
function get_dental_prescription_categories(): array
{
    $defaults = get_default_dental_prescription_categories();

    $customMap = null;
    $pdo = get_db_connection();
    if ($pdo !== null) {
        try {
            $rows = $pdo->query('SELECT * FROM prescription_categories')->fetchAll();
            if (empty($rows) && is_file(PRESCRIPTION_CATEGORIES_FILE)) {
                $rawFile = file_get_contents(PRESCRIPTION_CATEGORIES_FILE);
                $decodedFile = is_string($rawFile) ? json_decode($rawFile, true) : null;
                if (is_array($decodedFile) && !empty($decodedFile)) {
                    $ins = $pdo->prepare(
                        'INSERT INTO prescription_categories (category_id, name, care_advice, medicines_json)
                         VALUES (:category_id, :name, :care_advice, :medicines_json)'
                    );
                    foreach ($decodedFile as $k => $catItem) {
                        if (!is_array($catItem)) {
                            continue;
                        }
                        $cid = trim((string) ($catItem['id'] ?? $k));
                        if ($cid === '') {
                            continue;
                        }
                        try {
                            $ins->execute([
                                ':category_id' => $cid,
                                ':name' => trim((string) ($catItem['name'] ?? $cid)) ?: $cid,
                                ':care_advice' => trim((string) ($catItem['care_advice'] ?? '')),
                                ':medicines_json' => json_encode((array) ($catItem['medicines'] ?? []), JSON_UNESCAPED_UNICODE) ?: '[]',
                            ]);
                        } catch (Throwable $e) {
                            // Ignore duplicate insert
                        }
                    }
                    $rows = $pdo->query('SELECT * FROM prescription_categories')->fetchAll();
                }
            }
            if (!empty($rows)) {
                $customMap = [];
                foreach ($rows as $row) {
                    $cid = (string) ($row['category_id'] ?? '');
                    if ($cid === '') {
                        continue;
                    }
                    $meds = json_decode((string) ($row['medicines_json'] ?? '[]'), true);
                    $customMap[$cid] = [
                        'id' => $cid,
                        'name' => (string) ($row['name'] ?? $cid),
                        'care_advice' => (string) ($row['care_advice'] ?? ''),
                        'medicines' => is_array($meds) ? $meds : [],
                    ];
                }
            }
        } catch (Throwable $e) {
            $customMap = null;
        }
    }

    if ($customMap === null) {
        if (!is_file(PRESCRIPTION_CATEGORIES_FILE)) {
            return $defaults;
        }

        $raw = file_get_contents(PRESCRIPTION_CATEGORIES_FILE);
        if ($raw === false || trim($raw) === '') {
            return $defaults;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return $defaults;
        }
        $customMap = $decoded;
    }

    $merged = $defaults;
    foreach ($customMap as $catId => $custom) {
        if (!is_array($custom)) {
            continue;
        }
        $id = trim((string) ($custom['id'] ?? $catId));
        if ($id === '') {
            continue;
        }
        $base = $merged[$id] ?? ['id' => $id, 'name' => $id, 'care_advice' => '', 'medicines' => []];
        $medicines = [];
        if (isset($custom['medicines']) && is_array($custom['medicines'])) {
            foreach ($custom['medicines'] as $m) {
                if (!is_array($m)) {
                    continue;
                }
                $mName = trim((string) ($m['name'] ?? ''));
                if ($mName === '') {
                    continue;
                }
                $medicines[] = [
                    'name' => $mName,
                    'dosage' => trim((string) ($m['dosage'] ?? '1 Tablet')),
                    'timing' => trim((string) ($m['timing'] ?? 'After Meal')),
                    'duration' => trim((string) ($m['duration'] ?? '5 Days')),
                    'notes' => trim((string) ($m['notes'] ?? '')),
                    'selected' => !empty($m['selected']),
                ];
            }
        } else {
            $medicines = $base['medicines'];
        }

        $merged[$id] = [
            'id' => $id,
            'name' => trim((string) ($custom['name'] ?? $base['name'])) ?: $base['name'],
            'care_advice' => trim((string) ($custom['care_advice'] ?? $base['care_advice'])),
            'medicines' => $medicines,
        ];
    }

    return $merged;
}

/**
 * Updates and persists a dental prescription category and its preset medicines.
 */
function save_dental_prescription_category(string $catId, array $input): bool
{
    $categories = get_dental_prescription_categories();
    if (!isset($categories[$catId])) {
        return false;
    }

    $name = trim((string) ($input['name'] ?? ''));
    if ($name === '') {
        return false;
    }

    $careAdvice = trim((string) ($input['care_advice'] ?? ''));
    $medicines = [];
    foreach ((array) ($input['medicines'] ?? []) as $m) {
        if (!is_array($m)) {
            continue;
        }
        $mName = trim((string) ($m['name'] ?? ''));
        if ($mName === '') {
            continue;
        }
        $medicines[] = [
            'name' => $mName,
            'dosage' => trim((string) ($m['dosage'] ?? '1 Tablet')) ?: '1 Tablet',
            'timing' => trim((string) ($m['timing'] ?? 'Morning & Night (After Meal)')) ?: 'Morning & Night (After Meal)',
            'duration' => trim((string) ($m['duration'] ?? '5 Days')) ?: '5 Days',
            'notes' => trim((string) ($m['notes'] ?? '')),
            'selected' => !empty($m['selected']),
        ];
    }

    $categories[$catId] = [
        'id' => $catId,
        'name' => $name,
        'care_advice' => $careAdvice,
        'medicines' => $medicines,
    ];

    $pdo = get_db_connection();
    if ($pdo !== null) {
        try {
            $medJson = json_encode($medicines, JSON_UNESCAPED_UNICODE) ?: '[]';
            $chk = $pdo->prepare('SELECT 1 FROM prescription_categories WHERE category_id = :category_id LIMIT 1');
            $chk->execute([':category_id' => $catId]);
            if ($chk->fetchColumn()) {
                $stmt = $pdo->prepare(
                    'UPDATE prescription_categories
                     SET name = :name, care_advice = :care_advice, medicines_json = :medicines_json
                     WHERE category_id = :category_id'
                );
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO prescription_categories (category_id, name, care_advice, medicines_json)
                     VALUES (:category_id, :name, :care_advice, :medicines_json)'
                );
            }
            $stmt->execute([
                ':category_id' => $catId,
                ':name' => $name,
                ':care_advice' => $careAdvice,
                ':medicines_json' => $medJson,
            ]);
        } catch (Throwable $e) {
            // Keep writing JSON backup below
        }
    }

    $dir = dirname(PRESCRIPTION_CATEGORIES_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $json = json_encode($categories, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents(PRESCRIPTION_CATEGORIES_FILE, $json, LOCK_EX) !== false;
}

/**
 * Matches an appointment's service name to the closest prescription category ID.
 */
function match_prescription_category_for_service(string $serviceName): string
{
    $s = strtolower($serviceName);
    if (str_contains($s, 'disimpaction') || str_contains($s, 'wisdom') || str_contains($s, 'impaction')) {
        return 'disimpaction';
    }
    if (str_contains($s, 'extract') || str_contains($s, 'surgery')) {
        return 'extraction';
    }
    if (str_contains($s, 'composite') || str_contains($s, 'restoration') || str_contains($s, 'filling') || str_contains($s, 'crown')) {
        return 'composite_restoration';
    }
    if (str_contains($s, 'braces') || str_contains($s, 'aligner') || str_contains($s, 'invisalign') || str_contains($s, 'ortho')) {
        return 'aligners';
    }
    return 'root_canal';
}

function map_prescription_row(array $row): array
{
    $meds = json_decode((string) ($row['medicines_json'] ?? '[]'), true);
    return [
        'rx_id' => (string) ($row['rx_id'] ?? ''),
        'reference_code' => (string) ($row['reference_code'] ?? ''),
        'date' => (string) ($row['visit_date'] ?? ''),
        'patient_name' => (string) ($row['patient_name'] ?? ''),
        'phone' => (string) ($row['phone'] ?? ''),
        'phone_display' => (string) ($row['phone_display'] ?? ''),
        'doctor' => (string) ($row['doctor'] ?? ''),
        'category_id' => (string) ($row['category_id'] ?? ''),
        'category_name' => (string) ($row['category_name'] ?? ''),
        'status' => (string) ($row['status'] ?? 'Completed'),
        'tooth_notes' => (string) ($row['tooth_notes'] ?? ''),
        'follow_up_date' => (string) ($row['follow_up_date'] ?? ''),
        'medicines' => is_array($meds) ? $meds : [],
        'instructions' => (string) ($row['instructions'] ?? ''),
        'pdf_filename' => (string) ($row['pdf_filename'] ?? ''),
        'pdf_path' => (string) ($row['pdf_path'] ?? ''),
        'whatsapp_sent' => !empty($row['whatsapp_sent']),
        'created_at' => (string) ($row['created_at'] ?? ''),
    ];
}

function read_prescriptions_json_file(): array
{
    if (!is_file(PRESCRIPTIONS_INDEX_FILE)) {
        return [];
    }
    $raw = file_get_contents(PRESCRIPTIONS_INDEX_FILE);
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function upsert_prescription_db_row(PDO $pdo, array $record): void
{
    $ref = trim((string) ($record['reference_code'] ?? ''));
    $rxId = trim((string) ($record['rx_id'] ?? '')) ?: ('RX-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6)));
    $params = [
        ':rx_id' => $rxId,
        ':reference_code' => $ref,
        ':visit_date' => trim((string) ($record['date'] ?? '')),
        ':patient_name' => trim((string) ($record['patient_name'] ?? 'Patient')),
        ':phone' => trim((string) ($record['phone'] ?? '')),
        ':phone_display' => trim((string) ($record['phone_display'] ?? '')),
        ':doctor' => trim((string) ($record['doctor'] ?? '')),
        ':category_id' => trim((string) ($record['category_id'] ?? '')),
        ':category_name' => trim((string) ($record['category_name'] ?? '')),
        ':status' => trim((string) ($record['status'] ?? 'Completed')),
        ':tooth_notes' => trim((string) ($record['tooth_notes'] ?? '')),
        ':follow_up_date' => trim((string) ($record['follow_up_date'] ?? '')),
        ':medicines_json' => json_encode((array) ($record['medicines'] ?? []), JSON_UNESCAPED_UNICODE) ?: '[]',
        ':instructions' => trim((string) ($record['instructions'] ?? '')),
        ':pdf_filename' => trim((string) ($record['pdf_filename'] ?? '')),
        ':pdf_path' => trim((string) ($record['pdf_path'] ?? '')),
        ':whatsapp_sent' => !empty($record['whatsapp_sent']) ? 1 : 0,
    ];

    $chk = $pdo->prepare('SELECT 1 FROM prescriptions WHERE reference_code = :ref OR rx_id = :rx_id LIMIT 1');
    $chk->execute([':ref' => $ref, ':rx_id' => $rxId]);

    if ($chk->fetchColumn()) {
        $stmt = $pdo->prepare(
            'UPDATE prescriptions
             SET rx_id = :rx_id, visit_date = :visit_date, patient_name = :patient_name, phone = :phone,
                 phone_display = :phone_display, doctor = :doctor, category_id = :category_id, category_name = :category_name,
                 status = :status, tooth_notes = :tooth_notes, follow_up_date = :follow_up_date, medicines_json = :medicines_json,
                 instructions = :instructions, pdf_filename = :pdf_filename, pdf_path = :pdf_path, whatsapp_sent = :whatsapp_sent
             WHERE reference_code = :reference_code OR rx_id = :rx_id_where'
        );
        $params[':rx_id_where'] = $rxId;
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO prescriptions
             (rx_id, reference_code, visit_date, patient_name, phone, phone_display, doctor, category_id, category_name, status, tooth_notes, follow_up_date, medicines_json, instructions, pdf_filename, pdf_path, whatsapp_sent, created_at)
             VALUES (:rx_id, :reference_code, :visit_date, :patient_name, :phone, :phone_display, :doctor, :category_id, :category_name, :status, :tooth_notes, :follow_up_date, :medicines_json, :instructions, :pdf_filename, :pdf_path, :whatsapp_sent, :created_at)'
        );
        $params[':created_at'] = trim((string) ($record['created_at'] ?? '')) ?: date('Y-m-d H:i:s');
    }

    $stmt->execute($params);
}

function get_saved_prescriptions(): array
{
    $pdo = get_db_connection();
    if ($pdo !== null) {
        try {
            $rows = $pdo->query('SELECT * FROM prescriptions ORDER BY created_at DESC')->fetchAll();
            if (empty($rows)) {
                $jsonItems = read_prescriptions_json_file();
                foreach ($jsonItems as $item) {
                    if (is_array($item) && !empty($item['reference_code'])) {
                        upsert_prescription_db_row($pdo, $item);
                    }
                }
                if (!empty($jsonItems)) {
                    $rows = $pdo->query('SELECT * FROM prescriptions ORDER BY created_at DESC')->fetchAll();
                }
            }
            return array_map('map_prescription_row', $rows);
        } catch (Throwable $e) {
            // Fall through to JSON
        }
    }

    return read_prescriptions_json_file();
}

function get_prescription_by_reference(string $referenceCode): ?array
{
    $pdo = get_db_connection();
    if ($pdo !== null) {
        try {
            $stmt = $pdo->prepare('SELECT * FROM prescriptions WHERE reference_code = :ref LIMIT 1');
            $stmt->execute([':ref' => $referenceCode]);
            $row = $stmt->fetch();
            if ($row) {
                return map_prescription_row($row);
            }
        } catch (Throwable $e) {
            // Fall through to JSON
        }
    }

    foreach (get_saved_prescriptions() as $item) {
        if (($item['reference_code'] ?? '') === $referenceCode) {
            return $item;
        }
    }
    return null;
}

function save_prescription_record(array $record): bool
{
    $dbSaved = false;
    $pdo = get_db_connection();
    if ($pdo !== null) {
        try {
            upsert_prescription_db_row($pdo, $record);
            $dbSaved = true;
        } catch (Throwable $e) {
            $dbSaved = false;
        }
    }

    $dir = dirname(PRESCRIPTIONS_INDEX_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    $all = read_prescriptions_json_file();
    $replaced = false;
    foreach ($all as &$existing) {
        if (($existing['reference_code'] ?? '') === ($record['reference_code'] ?? '')) {
            $existing = $record;
            $replaced = true;
            break;
        }
    }
    unset($existing);

    if (!$replaced) {
        array_unshift($all, $record);
    }

    $json = json_encode(array_values($all), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    $jsonSaved = file_put_contents(PRESCRIPTIONS_INDEX_FILE, $json, LOCK_EX) !== false;
    return $dbSaved || $jsonSaved;
}
