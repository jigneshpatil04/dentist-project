<?php
/**
 * Google Maps & Google Places Reviews Integration
 * Fetches, caches, and displays live Google Maps reviews for Dr. Ketan's Advanced Dental Clinic
 * alongside verified WhatsApp patient feedback.
 */

declare(strict_types=1);

require_once __DIR__ . '/storage.php';
require_once __DIR__ . '/clinic-data.php';

define('GOOGLE_REVIEWS_SETTINGS_FILE', DATA_DIR . DIRECTORY_SEPARATOR . 'google-reviews-settings.json');
define('GOOGLE_REVIEWS_CACHE_FILE', DATA_DIR . DIRECTORY_SEPARATOR . 'google-reviews-cache.json');
define('GOOGLE_REVIEWS_CACHE_TTL_SECONDS', 21600); // 6 hours

function get_default_google_reviews_settings(): array
{
    $clinic = get_clinic_info();
    $defaultQuery = $clinic['name'] . ', ' . $clinic['address'] . ', ' . $clinic['city_state'];
    $defaultMapsUrl = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($defaultQuery);

    return [
        'api_key' => trim((string) (getenv('GOOGLE_PLACES_API_KEY') ?: '')),
        'place_id' => trim((string) (getenv('GOOGLE_PLACE_ID') ?: '')),
        'search_query' => trim((string) (getenv('GOOGLE_MAPS_QUERY') ?: "Dr. Ketan's Advanced Dental Clinic, Dindoli, Surat, Gujarat")),
        'maps_url' => trim((string) (getenv('GOOGLE_MAPS_URL') ?: $defaultMapsUrl)),
    ];
}

function read_google_store_row(int $rowId, string $fallbackFile): array
{
    $pdo = get_db_connection();
    if ($pdo !== null) {
        try {
            $stmt = $pdo->prepare('SELECT payload_json FROM google_reviews_store WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $rowId]);
            $raw = $stmt->fetchColumn();
            if (is_string($raw) && trim($raw) !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        } catch (Throwable $e) {
            // Fall through to JSON file
        }
    }

    if (is_file($fallbackFile)) {
        $raw = @file_get_contents($fallbackFile);
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
    }

    return [];
}

function write_google_store_row(int $rowId, array $payload, string $fallbackFile): bool
{
    ensure_data_dir();
    $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '{}';
    $fileOk = @file_put_contents($fallbackFile, $json, LOCK_EX) !== false;

    $dbOk = false;
    $pdo = get_db_connection();
    if ($pdo !== null) {
        try {
            $chk = $pdo->prepare('SELECT 1 FROM google_reviews_store WHERE id = :id LIMIT 1');
            $chk->execute([':id' => $rowId]);
            if ($chk->fetchColumn()) {
                $stmt = $pdo->prepare('UPDATE google_reviews_store SET payload_json = :json WHERE id = :id');
            } else {
                $stmt = $pdo->prepare('INSERT INTO google_reviews_store (id, payload_json) VALUES (:id, :json)');
            }
            $dbOk = $stmt->execute([':id' => $rowId, ':json' => json_encode($payload, JSON_UNESCAPED_UNICODE) ?: '{}']);
        } catch (Throwable $e) {
            $dbOk = false;
        }
    }

    return $dbOk || $fileOk;
}

function get_google_reviews_settings(): array
{
    $defaults = get_default_google_reviews_settings();
    $stored = read_google_store_row(1, GOOGLE_REVIEWS_SETTINGS_FILE);
    $merged = array_merge($defaults, $stored);

    foreach ($defaults as $k => $v) {
        if (trim((string) ($merged[$k] ?? '')) === '' && $v !== '') {
            $merged[$k] = $v;
        }
    }

    return $merged;
}

function save_google_reviews_settings(array $input): bool
{
    $current = get_google_reviews_settings();
    $defaults = get_default_google_reviews_settings();

    $clean = [
        'api_key' => trim((string) ($input['api_key'] ?? $current['api_key'])),
        'place_id' => trim((string) ($input['place_id'] ?? $current['place_id'])),
        'search_query' => trim((string) ($input['search_query'] ?? $current['search_query'])) ?: $defaults['search_query'],
        'maps_url' => trim((string) ($input['maps_url'] ?? $current['maps_url'])) ?: $defaults['maps_url'],
    ];

    return write_google_store_row(1, $clean, GOOGLE_REVIEWS_SETTINGS_FILE);
}

function get_google_maps_clinic_url(?array $settings = null, ?array $cache = null): string
{
    $cfg = $settings ?? get_google_reviews_settings();
    $cached = $cache ?? get_google_reviews_cache(false);

    $cachedUrl = trim((string) ($cached['maps_url'] ?? ''));
    if ($cachedUrl !== '') {
        return $cachedUrl;
    }

    $cfgUrl = trim((string) ($cfg['maps_url'] ?? ''));
    if ($cfgUrl !== '') {
        return $cfgUrl;
    }

    return get_default_google_reviews_settings()['maps_url'];
}

function get_google_maps_write_review_url(?array $settings = null, ?array $cache = null): string
{
    $cfg = $settings ?? get_google_reviews_settings();
    $cached = $cache ?? get_google_reviews_cache(false);
    $placeId = trim((string) ($cached['place_id'] ?? $cfg['place_id'] ?? ''));

    if ($placeId !== '') {
        return 'https://search.google.com/local/writereview?placeid=' . rawurlencode($placeId);
    }

    return get_google_maps_clinic_url($cfg, $cached);
}

function get_google_maps_embed_url(?array $settings = null): string
{
    $cfg = $settings ?? get_google_reviews_settings();
    $clinic = get_clinic_info();
    $query = trim((string) ($cfg['search_query'] ?? ''));
    if ($query === '') {
        $query = $clinic['name'] . ', ' . $clinic['address'] . ', ' . $clinic['city_state'];
    }

    return 'https://maps.google.com/maps?q=' . rawurlencode($query) . '&t=&z=16&ie=UTF8&iwloc=&output=embed';
}

function google_http_request(string $url, string $method = 'GET', ?string $body = null, array $headers = []): array
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 6);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        if (strtoupper($method) === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body ?? '');
        }
        if (!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = (string) curl_error($ch);
        curl_close($ch);
        return [$code, is_string($resp) ? $resp : '', $err];
    }

    $ctx = stream_context_create([
        'http' => [
            'method' => strtoupper($method),
            'header' => implode("\r\n", $headers),
            'content' => $body ?? '',
            'timeout' => 6,
            'ignore_errors' => true,
        ],
    ]);
    $resp = @file_get_contents($url, false, $ctx);
    $code = 0;
    if (isset($http_response_header[0]) && preg_match('/HTTP\/\S+\s+(\d+)/', $http_response_header[0], $m)) {
        $code = (int) $m[1];
    }
    return [$code, is_string($resp) ? $resp : '', $resp === false ? 'HTTP request failed' : ''];
}

/**
 * Fetches live Google Maps reviews for Dr. Ketan's Advanced Dental Clinic via Google Places API
 * (tries Places API New first, then falls back cleanly to Legacy Places Details API).
 */
function sync_google_maps_reviews(?array $overrideSettings = null): array
{
    $settings = $overrideSettings !== null
        ? array_merge(get_google_reviews_settings(), $overrideSettings)
        : get_google_reviews_settings();

    $apiKey = trim((string) ($settings['api_key'] ?? ''));
    $placeId = trim((string) ($settings['place_id'] ?? ''));
    $query = trim((string) ($settings['search_query'] ?? "Dr. Ketan's Advanced Dental Clinic, Dindoli, Surat, Gujarat"));

    if ($apiKey === '') {
        return [
            'ok' => false,
            'detail' => 'Google Places API Key is not configured yet. Add your key in Google Maps Settings or import reviews below.',
        ];
    }

    // Step 1: Resolve Place ID automatically if not provided
    if ($placeId === '') {
        $searchPayload = json_encode([
            'textQuery' => $query,
            'languageCode' => 'en',
        ]);
        [$sCode, $sResp, $sErr] = google_http_request(
            'https://places.googleapis.com/v1/places:searchText',
            'POST',
            $searchPayload ?: '{}',
            [
                'Content-Type: application/json',
                'X-Goog-Api-Key: ' . $apiKey,
                'X-Goog-FieldMask: places.id,places.displayName,places.formattedAddress',
            ]
        );
        if ($sCode >= 200 && $sCode < 300) {
            $sData = json_decode($sResp, true);
            $placeId = trim((string) ($sData['places'][0]['id'] ?? ''));
        }

        // Legacy Find Place fallback
        if ($placeId === '') {
            $legacyFindUrl = 'https://maps.googleapis.com/maps/api/place/findplacefromtext/json?input='
                . rawurlencode($query)
                . '&inputtype=textquery&fields=place_id,name&key='
                . rawurlencode($apiKey);
            [$lfCode, $lfResp] = google_http_request($legacyFindUrl, 'GET');
            if ($lfCode >= 200 && $lfCode < 300) {
                $lfData = json_decode($lfResp, true);
                $placeId = trim((string) ($lfData['candidates'][0]['place_id'] ?? ''));
            }
        }

        if ($placeId === '') {
            return [
                'ok' => false,
                'detail' => 'Could not auto-locate Google Place ID for "' . $query . '". Check your Google Places API key or paste the Place ID directly.',
            ];
        }
    }

    // Step 2: Fetch Place Details + Reviews via Places API (New)
    $detailsUrl = 'https://places.googleapis.com/v1/places/' . rawurlencode($placeId);
    [$dCode, $dResp, $dErr] = google_http_request(
        $detailsUrl,
        'GET',
        null,
        [
            'X-Goog-Api-Key: ' . $apiKey,
            'X-Goog-FieldMask: id,displayName,rating,userRatingCount,googleMapsUri,reviews',
        ]
    );

    $placeName = '';
    $placeRating = 0.0;
    $totalReviews = 0;
    $mapsUri = '';
    $normalizedReviews = [];
    $fetchSuccess = false;
    $errorDetail = '';

    if ($dCode >= 200 && $dCode < 300) {
        $data = json_decode($dResp, true);
        if (is_array($data) && !empty($data['id'])) {
            $fetchSuccess = true;
            $placeName = trim((string) ($data['displayName']['text'] ?? "Dr. Ketan's Advanced Dental Clinic"));
            $placeRating = (float) ($data['rating'] ?? 0);
            $totalReviews = (int) ($data['userRatingCount'] ?? 0);
            $mapsUri = trim((string) ($data['googleMapsUri'] ?? ''));

            foreach ((array) ($data['reviews'] ?? []) as $rev) {
                $author = trim((string) ($rev['authorAttribution']['displayName'] ?? 'Google Patient'));
                $text = trim((string) ($rev['originalText']['text'] ?? ($rev['text']['text'] ?? '')));
                $rating = max(1, min(5, (int) ($rev['rating'] ?? 5)));
                $relTime = trim((string) ($rev['relativePublishTimeDescription'] ?? ''));
                $pubTime = trim((string) ($rev['publishTime'] ?? ''));
                $createdAt = ($pubTime !== '' && strtotime($pubTime) !== false) ? date('Y-m-d H:i:s', strtotime($pubTime)) : date('Y-m-d H:i:s');

                $normalizedReviews[] = [
                    'id' => 'gm_' . substr(md5($author . '|' . $pubTime . '|' . $text), 0, 14),
                    'source' => 'google_maps',
                    'patient_name' => $author,
                    'rating' => $rating,
                    'comment' => $text,
                    'relative_time' => $relTime,
                    'author_photo' => trim((string) ($rev['authorAttribution']['photoUri'] ?? '')),
                    'author_url' => trim((string) ($rev['authorAttribution']['uri'] ?? '')),
                    'doctor' => $placeName,
                    'category_name' => 'Google Maps Review',
                    'created_at' => $createdAt,
                ];
            }
        }
    } else {
        $errJson = json_decode($dResp, true);
        $errorDetail = trim((string) ($errJson['error']['message'] ?? $dErr));
    }

    // Step 3: Legacy Places Details API fallback if Places API (New) wasn't enabled
    if (!$fetchSuccess) {
        $legacyUrl = 'https://maps.googleapis.com/maps/api/place/details/json?place_id='
            . rawurlencode($placeId)
            . '&fields=name,rating,user_ratings_total,url,reviews&reviews_sort=newest&key='
            . rawurlencode($apiKey);
        [$lCode, $lResp, $lErr] = google_http_request($legacyUrl, 'GET');
        if ($lCode >= 200 && $lCode < 300) {
            $lData = json_decode($lResp, true);
            if (($lData['status'] ?? '') === 'OK' && !empty($lData['result'])) {
                $res = $lData['result'];
                $fetchSuccess = true;
                $placeName = trim((string) ($res['name'] ?? "Dr. Ketan's Advanced Dental Clinic"));
                $placeRating = (float) ($res['rating'] ?? 0);
                $totalReviews = (int) ($res['user_ratings_total'] ?? 0);
                $mapsUri = trim((string) ($res['url'] ?? ''));

                foreach ((array) ($res['reviews'] ?? []) as $rev) {
                    $author = trim((string) ($rev['author_name'] ?? 'Google Patient'));
                    $text = trim((string) ($rev['text'] ?? ''));
                    $rating = max(1, min(5, (int) ($rev['rating'] ?? 5)));
                    $relTime = trim((string) ($rev['relative_time_description'] ?? ''));
                    $unix = (int) ($rev['time'] ?? 0);
                    $createdAt = $unix > 0 ? date('Y-m-d H:i:s', $unix) : date('Y-m-d H:i:s');

                    $normalizedReviews[] = [
                        'id' => 'gm_' . substr(md5($author . '|' . $unix . '|' . $text), 0, 14),
                        'source' => 'google_maps',
                        'patient_name' => $author,
                        'rating' => $rating,
                        'comment' => $text,
                        'relative_time' => $relTime,
                        'author_photo' => trim((string) ($rev['profile_photo_url'] ?? '')),
                        'author_url' => trim((string) ($rev['author_url'] ?? '')),
                        'doctor' => $placeName,
                        'category_name' => 'Google Maps Review',
                        'created_at' => $createdAt,
                    ];
                }
            } else {
                $errorDetail = trim((string) ($lData['error_message'] ?? $lData['status'] ?? $errorDetail));
            }
        } elseif ($lErr !== '') {
            $errorDetail = $lErr;
        }
    }

    if (!$fetchSuccess) {
        return [
            'ok' => false,
            'detail' => $errorDetail !== '' ? ('Google Places API error: ' . $errorDetail) : 'Failed to fetch reviews from Google Places API.',
        ];
    }

    // Persist discovered Place ID & URL cleanly back to settings
    if ($placeId !== '' && trim((string) ($settings['place_id'] ?? '')) === '') {
        $settings['place_id'] = $placeId;
        if ($mapsUri !== '') {
            $settings['maps_url'] = $mapsUri;
        }
        save_google_reviews_settings($settings);
    }

    $cachePayload = [
        'place_id' => $placeId,
        'place_name' => $placeName,
        'rating' => round($placeRating, 1),
        'user_ratings_total' => $totalReviews,
        'maps_url' => $mapsUri !== '' ? $mapsUri : get_google_maps_clinic_url($settings, []),
        'synced_at' => date('Y-m-d H:i:s'),
        'synced_ts' => time(),
        'reviews' => $normalizedReviews,
    ];
    write_google_store_row(2, $cachePayload, GOOGLE_REVIEWS_CACHE_FILE);

    return [
        'ok' => true,
        'place_id' => $placeId,
        'place_name' => $placeName,
        'rating' => $cachePayload['rating'],
        'user_ratings_total' => $totalReviews,
        'count' => count($normalizedReviews),
        'detail' => 'Synced ' . count($normalizedReviews) . ' Google Maps review(s) for ' . $placeName . ' (Rating: ' . number_format($cachePayload['rating'], 1) . ' / 5 across ' . $totalReviews . ' Google reviews).',
    ];
}

function get_google_reviews_cache(bool $allowAutoRefresh = false): array
{
    $cached = read_google_store_row(2, GOOGLE_REVIEWS_CACHE_FILE);
    $settings = get_google_reviews_settings();
    $apiKey = trim((string) ($settings['api_key'] ?? ''));

    if ($allowAutoRefresh && $apiKey !== '') {
        $lastSync = (int) ($cached['synced_ts'] ?? 0);
        if ($lastSync === 0 || (time() - $lastSync) >= GOOGLE_REVIEWS_CACHE_TTL_SECONDS) {
            $syncRes = sync_google_maps_reviews($settings);
            if (!empty($syncRes['ok'])) {
                $cached = read_google_store_row(2, GOOGLE_REVIEWS_CACHE_FILE);
            }
        }
    }

    return [
        'place_id' => (string) ($cached['place_id'] ?? $settings['place_id'] ?? ''),
        'place_name' => (string) ($cached['place_name'] ?? "Dr. Ketan's Advanced Dental Clinic"),
        'rating' => (float) ($cached['rating'] ?? 0),
        'user_ratings_total' => (int) ($cached['user_ratings_total'] ?? 0),
        'maps_url' => (string) ($cached['maps_url'] ?? $settings['maps_url'] ?? ''),
        'synced_at' => (string) ($cached['synced_at'] ?? ''),
        'reviews' => is_array($cached['reviews'] ?? null) ? $cached['reviews'] : [],
    ];
}

function get_combined_clinic_reviews(bool $allowAutoRefresh = false): array
{
    $googleCache = get_google_reviews_cache($allowAutoRefresh);
    $feedbackRows = get_patient_feedback();

    $combined = [];
    $seenKeys = [];

    foreach ((array) ($googleCache['reviews'] ?? []) as $gRev) {
        $key = strtolower(trim((string) ($gRev['patient_name'] ?? ''))) . '|' . strtolower(trim((string) ($gRev['comment'] ?? '')));
        if (isset($seenKeys[$key])) {
            continue;
        }
        $seenKeys[$key] = true;
        $combined[] = $gRev;
    }

    foreach ($feedbackRows as $fb) {
        if ((string) ($fb['source'] ?? 'whatsapp') !== 'google_maps') {
            continue;
        }
        $key = strtolower(trim((string) ($fb['patient_name'] ?? ''))) . '|' . strtolower(trim((string) ($fb['comment'] ?? '')));
        if ($key !== '|' && isset($seenKeys[$key])) {
            continue;
        }
        $seenKeys[$key] = true;
        $combined[] = $fb;
    }

    usort($combined, static function (array $a, array $b): int {
        return strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? ''));
    });

    return [
        'google' => $googleCache,
        'reviews' => $combined,
    ];
}
