<?php

header('Content-Type: application/json; charset=utf-8');

if (!isset($_GET['p'])) {
    http_response_code(400);
    echo json_encode([
        "ok" => false,
        "error" => "missing_parameters",
        "usage" => "gd.php?p=1"
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

$page = (int)$_GET['p'];
if ($page < 1 || $page > 500) {
    http_response_code(400);
    echo json_encode([
        "ok" => false,
        "error" => "invalid_page"
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function pick_iframe(array $item): string {
    if (!empty($item['Url']) && is_string($item['Url'])) return trim($item['Url']);

    if (!empty($item['Md5']) && is_string($item['Md5'])) {
        $md5 = trim($item['Md5']);
        if ($md5 !== '') return "https://html5.gamedistribution.com/" . $md5 . "/";
    }

    return '';
}

function pick_asset_512x384(array $item): string {
    if (empty($item['Asset']) || !is_array($item['Asset'])) return '';

    $assets = $item['Asset'];

    foreach ($assets as $a) {
        if (!is_string($a)) continue;
        if (strpos($a, '512x384') !== false) return trim($a);
    }

    foreach ($assets as $a) {
        if (is_string($a) && trim($a) !== '') return trim($a);
    }

    return '';
}

function read_json_file(string $path): array {
    if (!is_file($path)) return [null, "file_not_found"];

    $raw = @file_get_contents($path);
    if ($raw === false || $raw === '') return [null, "read_failed"];

    $json = json_decode($raw, true);
    if (!is_array($json)) return [null, "invalid_json"];

    return [$json, "ok"];
}

function extract_pages_array(array $json): array {
    if (isset($json['pages']) && is_array($json['pages'])) return $json['pages'];
    if (isset($json['items']) && is_array($json['items'])) return $json['items'];
    if (array_is_list($json)) return $json;
    return [];
}

function pages_to_id_set(array $pages): array {
    $ids = [];
    foreach ($pages as $p) {
        if (!is_array($p)) continue;
        $id = isset($p['id']) ? trim((string)$p['id']) : '';
        if ($id !== '') $ids[$id] = true;
    }
    return $ids;
}

function pick_categories(array $item): array {
    if (!isset($item['Category']) || !is_array($item['Category'])) return [];

    $categories = [];
    foreach ($item['Category'] as $category) {
        if (!is_string($category)) continue;
        $category = trim($category);
        if ($category !== '') $categories[$category] = true;
    }

    return array_keys($categories);
}

function game_shard(string $id): string {
    return strtolower(substr($id, 0, 2));
}

function game_shard_file(string $gamesDir, string $id): string {
    return rtrim($gamesDir, '/') . '/' . game_shard($id) . '.json';
}

function http_get_bytes(string $url, int $timeoutSeconds = 60, int $maxBytes = 256000000): array {
    if (!function_exists('curl_init')) return [null, "curl_missing"];

    $ch = curl_init($url);
    if ($ch === false) return [null, "curl_init_failed"];

    $data = '';
    $err = null;

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_TIMEOUT => $timeoutSeconds,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_USERAGENT => 'g55-gd-bot/1.0',
        CURLOPT_HTTPHEADER => ['Accept: image/*,*/*;q=0.8'],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_WRITEFUNCTION => function($ch, $chunk) use (&$data, &$err, $maxBytes) {
            $len = strlen($chunk);
            if (strlen($data) + $len > $maxBytes) {
                $err = "image_too_large";
                return 0;
            }
            $data .= $chunk;
            return $len;
        },
    ]);

    $ok = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

    if ($ok === false) {
        $e = curl_error($ch);
        curl_close($ch);
        return [null, $err ? $err : ("curl_error:" . $e)];
    }

    curl_close($ch);

    if ($code < 200 || $code >= 300) return [null, "http_status:" . $code];
    if ($data === '') return [null, "empty_body"];

    return [$data, "ok"];
}

function http_get_text(string $url, int $timeoutSeconds = 10, int $maxBytes = 2000000): array {
    if (!function_exists('curl_init')) return [null, "curl_missing"];

    $host = strtolower((string)parse_url($url, PHP_URL_HOST));
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    if (!in_array($scheme, ['http', 'https'], true) || $host !== 'html5.gamedistribution.com') {
        return [null, "unsupported_iframe_host"];
    }

    $ch = curl_init($url);
    if ($ch === false) return [null, "curl_init_failed"];

    $data = '';
    $err = null;

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_TIMEOUT => $timeoutSeconds,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_USERAGENT => 'g55-gd-bot/1.0',
        CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml,*/*;q=0.8'],
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_WRITEFUNCTION => function($ch, $chunk) use (&$data, &$err, $maxBytes) {
            $len = strlen($chunk);
            if (strlen($data) + $len > $maxBytes) {
                $err = "html_too_large";
                return 0;
            }
            $data .= $chunk;
            return $len;
        },
    ]);

    $ok = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);

    if ($ok === false) {
        $e = curl_error($ch);
        curl_close($ch);
        return [null, $err ? $err : ("curl_error:" . $e)];
    }

    curl_close($ch);

    if ($code < 200 || $code >= 300) return [null, "http_status:" . $code];
    if ($data === '') return [null, "empty_body"];

    return [$data, "ok"];
}

function normalize_creator_value($value): string {
    if (is_array($value)) {
        return trim((string)($value['name'] ?? ''));
    }
    return trim((string)$value);
}

function find_creator_in_json($value): string {
    if (!is_array($value)) return '';

    if (array_key_exists('creator', $value)) {
        $creator = normalize_creator_value($value['creator']);
        if ($creator !== '') return $creator;
    }

    foreach ($value as $child) {
        if (!is_array($child)) continue;
        $creator = find_creator_in_json($child);
        if ($creator !== '') return $creator;
    }

    return '';
}

function extract_creator_name(string $html): string {
    if (preg_match_all(
        '~<script\b[^>]*type=["\']application/ld\+json["\'][^>]*>(.*?)</script>~is',
        $html,
        $matches
    )) {
        foreach ($matches[1] as $jsonText) {
            $decoded = json_decode(trim($jsonText), true);
            if (!is_array($decoded)) continue;

            $creator = find_creator_in_json($decoded);
            if ($creator !== '') {
                return html_entity_decode($creator, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }
    }

    if (preg_match(
        '/["\']creator["\']\s*:\s*\{[^{}]*["\']name["\']\s*:\s*["\']([^"\']+)["\']/is',
        $html,
        $match
    )) {
        return trim(html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    return '';
}

function fetch_creator_name(string $iframe): array {
    list($html, $status) = http_get_text($iframe);
    if ($html === null) return ['', $status];

    $creator = extract_creator_name($html);
    if ($creator === '') return ['', "creator_not_found"];

    return [$creator, "ok"];
}

function image_from_bytes(string $bytes): array {
    if (!function_exists('imagecreatefromstring')) return [null, "gd_missing"];
    $im = @imagecreatefromstring($bytes);
    if ($im === false) return [null, "image_decode_failed"];
    return [$im, "ok"];
}

function resize_to_webp($srcIm, int $dstW, int $dstH, string $outPath): array {
    $srcW = imagesx($srcIm);
    $srcH = imagesy($srcIm);

    if ($srcW <= 0 || $srcH <= 0) return [false, "bad_source_dimensions"];

    $dstIm = imagecreatetruecolor($dstW, $dstH);
    if ($dstIm === false) return [false, "dst_create_failed"];

    imagealphablending($dstIm, false);
    imagesavealpha($dstIm, true);
    $transparent = imagecolorallocatealpha($dstIm, 0, 0, 0, 127);
    imagefilledrectangle($dstIm, 0, 0, $dstW, $dstH, $transparent);

    $ok = imagecopyresampled($dstIm, $srcIm, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);
    if (!$ok) {
        imagedestroy($dstIm);
        return [false, "resample_failed"];
    }

    $dir = dirname($outPath);
    if (!is_dir($dir)) {
        if (!@mkdir($dir, 0755, true) && !is_dir($dir)) {
            imagedestroy($dstIm);
            return [false, "mkdir_failed"];
        }
    }

    $saved = function_exists('imagewebp') && @imagewebp($dstIm, $outPath, 85);
    imagedestroy($dstIm);

    if (!$saved || !@filesize($outPath)) return [false, "webp_save_failed"];

    return [true, "ok"];
}

function atomic_write_json(string $path, array $data): array {
    $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    $json = str_replace("    ", "", $json);
    $json = preg_replace_callback('/"categories": \[\n((?:"(?:\\\\.|[^"\\\\])*",?\n)*)\]/', fn($m) => '"categories": [' . str_replace("\n", ' ', trim($m[1])) . ']', $json);

    if (!is_string($json)) return [false, "json_encode_failed"];

    $dir = dirname($path);
    if (!is_dir($dir)) {
        if (!@mkdir($dir, 0755, true) && !is_dir($dir)) return [false, "mkdir_failed"];
    }

    $tmp = $path . '.tmp.' . getmypid() . '.' . bin2hex(random_bytes(4));
    $ok = @file_put_contents($tmp, $json, LOCK_EX);
    if ($ok === false) return [false, "write_tmp_failed"];

    if (!@rename($tmp, $path)) {
        @unlink($tmp);
        return [false, "rename_failed"];
    }

    return [true, "ok"];
}

function append_pages_to_shard(string $shardFile, array $newPages): array {
    $dir = dirname($shardFile);
    if (!is_dir($dir)) {
        if (!@mkdir($dir, 0755, true) && !is_dir($dir)) return [false, "mkdir_failed", 0, 0];
    }

    $lockPath = $shardFile . '.lock';
    $lockFp = @fopen($lockPath, 'c+');
    if ($lockFp === false) return [false, "lock_open_failed", 0, 0];

    if (!@flock($lockFp, LOCK_EX)) {
        @fclose($lockFp);
        return [false, "lock_failed", 0, 0];
    }

    list($shardJson, $st) = read_json_file($shardFile);
    if ($st === "file_not_found") {
        $shardJson = ["pages" => []];
    } elseif (!is_array($shardJson)) {
        @flock($lockFp, LOCK_UN);
        @fclose($lockFp);
        return [false, $st, 0, 0];
    }

    $pages = extract_pages_array($shardJson);
    $existingIds = pages_to_id_set($pages);

    $filtered = [];
    foreach ($newPages as $p) {
        if (!is_array($p)) continue;
        $id = isset($p['id']) ? trim((string)$p['id']) : '';
        if ($id === '' || isset($existingIds[$id])) continue;
        $filtered[] = $p;
        $existingIds[$id] = true;
    }

    $appended = count($filtered);
    if ($appended > 0) $pages = array_merge($filtered, $pages);

    $shardJson = ["pages" => $pages];
    list($okWrite, $stWrite) = atomic_write_json($shardFile, $shardJson);

    @flock($lockFp, LOCK_UN);
    @fclose($lockFp);

    if (!$okWrite) return [false, $stWrite, $appended, count($pages)];
    return [true, "ok", $appended, count($pages)];
}

function update_creator_in_shard(string $shardFile, string $id, string $creator): array {
    $lockPath = $shardFile . '.lock';
    $lockFp = @fopen($lockPath, 'c+');
    if ($lockFp === false) return [false, "lock_open_failed"];

    if (!@flock($lockFp, LOCK_EX)) {
        @fclose($lockFp);
        return [false, "lock_failed"];
    }

    list($shardJson, $st) = read_json_file($shardFile);
    if (!is_array($shardJson)) {
        @flock($lockFp, LOCK_UN);
        @fclose($lockFp);
        return [false, $st];
    }

    $pages = extract_pages_array($shardJson);
    $found = false;
    $changed = false;

    foreach ($pages as &$page) {
        if (!is_array($page) || ($page['id'] ?? '') !== $id) continue;
        $found = true;
        if (normalize_creator_value($page['creator'] ?? '') === '') {
            $page['creator'] = $creator;
            $changed = true;
        }
        break;
    }
    unset($page);

    if (!$found) {
        @flock($lockFp, LOCK_UN);
        @fclose($lockFp);
        return [false, "game_not_found"];
    }

    if (!$changed) {
        @flock($lockFp, LOCK_UN);
        @fclose($lockFp);
        return [true, "creator_already_present"];
    }

    $shardJson = ["pages" => $pages];
    list($okWrite, $stWrite) = atomic_write_json($shardFile, $shardJson);

    @flock($lockFp, LOCK_UN);
    @fclose($lockFp);

    if (!$okWrite) return [false, $stWrite];
    return [true, "creator_updated"];
}

$sourceBase = 'https://catalog.api.gamedistribution.com/api/v2.0/rss/All/';
$sourceUrl = $sourceBase . '?categories=All&page=' . $page;

$ctx = stream_context_create([
    'http' => [
        'method' => 'GET',
        'timeout' => 20,
        'header' => "User-Agent: g55-gd-bot/1.0\r\nAccept: application/json, */*;q=0.8\r\n",
    ]
]);

$body = @file_get_contents($sourceUrl, false, $ctx);

if ($body === false || $body === '') {
    http_response_code(502);
    echo json_encode([
        "ok" => false,
        "error" => "fetch_failed",
        "source_url" => $sourceUrl
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

$data = json_decode($body, true);

if (!is_array($data)) {
    http_response_code(502);
    echo json_encode([
        "ok" => false,
        "error" => "invalid_source_json",
        "source_url" => $sourceUrl,
        "body_preview" => substr($body, 0, 500)
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

$items = [];
if (isset($data['games']) && is_array($data['games'])) {
    $items = $data['games'];
} elseif (isset($data['items']) && is_array($data['items'])) {
    $items = $data['items'];
} elseif (array_is_list($data)) {
    $items = $data;
}

$gamesDir = __DIR__ . '/games';
$cdnDir = '/var/www/webroot/cdn';
$thumbW = 170;
$thumbH = 128;

$seenIdsInRun = [];
$existingIdsByShard = [];
$existingCreatorsByShard = [];
$publishPages = [];
$created = 0;
$skippedExistingId = 0;
$skippedExistingThumb = 0;
$creatorsFetched = 0;
$creatorFetchFailed = 0;
$creatorRepairAttempts = 0;
$creatorsRepaired = 0;
$errors = 0;
$results = [];

foreach ($items as $item) {
    if (!is_array($item)) continue;

    $title = '';
    if (isset($item['Title']) && is_string($item['Title'])) {
        $title = trim($item['Title']);
    } elseif (isset($item['title']) && is_string($item['title'])) {
        $title = trim($item['title']);
    }

    if ($title === '') continue;

    $id = '';
    if (isset($item['Md5']) && is_string($item['Md5'])) {
        $id = trim($item['Md5']);
    } elseif (isset($item['md5']) && is_string($item['md5'])) {
        $id = trim($item['md5']);
    }

    if (!preg_match('/^[a-f0-9]{32}$/i', $id)) continue;
    $id = strtolower($id);

    if (isset($seenIdsInRun[$id])) continue;
    $seenIdsInRun[$id] = true;

    $shard = game_shard($id);
    $shardFile = game_shard_file($gamesDir, $id);

    if (!isset($existingIdsByShard[$shard])) {
        list($shardJson, $shardReadStatus) = read_json_file($shardFile);

        if ($shardReadStatus === "file_not_found") {
            $existingIdsByShard[$shard] = [];
            $existingCreatorsByShard[$shard] = [];
        } elseif (is_array($shardJson)) {
            $shardPages = extract_pages_array($shardJson);
            $existingIdsByShard[$shard] = pages_to_id_set($shardPages);
            $existingCreatorsByShard[$shard] = [];

            foreach ($shardPages as $existingPage) {
                if (!is_array($existingPage)) continue;
                $existingId = trim((string)($existingPage['id'] ?? ''));
                if ($existingId === '') continue;
                $existingCreatorsByShard[$shard][$existingId] = normalize_creator_value($existingPage['creator'] ?? '');
            }
        } else {
            $errors++;
            $results[] = [
                "id" => $id,
                "status" => "error",
                "error" => $shardReadStatus,
                "shard" => $shard
            ];
            continue;
        }
    }

    if (isset($existingIdsByShard[$shard][$id])) {
        $existingCreator = $existingCreatorsByShard[$shard][$id] ?? '';

        if ($existingCreator !== '') {
            $skippedExistingId++;
            continue;
        }

        $iframe = pick_iframe($item);
        if ($iframe === '') {
            $creatorFetchFailed++;
            $results[] = [
                "id" => $id,
                "status" => "creator_repair_failed",
                "error" => "missing_iframe",
                "shard" => $shard
            ];
            continue;
        }

        $creatorRepairAttempts++;
        list($creator, $creatorStatus) = fetch_creator_name($iframe);

        if ($creator === '') {
            $creatorFetchFailed++;
            $results[] = [
                "id" => $id,
                "status" => "creator_repair_failed",
                "creator_status" => $creatorStatus,
                "shard" => $shard
            ];
            continue;
        }

        $creatorsFetched++;
        list($repairOk, $repairStatus) = update_creator_in_shard($shardFile, $id, $creator);

        if ($repairOk) {
            if ($repairStatus === "creator_updated") $creatorsRepaired++;
            $existingCreatorsByShard[$shard][$id] = $creator;
        } else {
            $errors++;
        }

        $results[] = [
            "id" => $id,
            "status" => $repairOk ? $repairStatus : "creator_repair_write_failed",
            "creator" => $creator,
            "creator_status" => $creatorStatus,
            "repair_status" => $repairStatus,
            "shard" => $shard
        ];
        continue;
    }

    $iframe = pick_iframe($item);
    if ($iframe === '') continue;

    $categories = pick_categories($item);
    $outPath = rtrim($cdnDir, '/') . '/' . $id . '.webp';
    $thumbnailExists = is_file($outPath) && filesize($outPath) > 0;
    $assetUrl = pick_asset_512x384($item);

    if ($thumbnailExists) {
        $skippedExistingThumb++;
    } else {
        if ($assetUrl === '') {
            $errors++;
            $results[] = [
                "id" => $id,
                "status" => "error",
                "error" => "missing_thumb_image"
            ];
            continue;
        }

        list($bytes, $st) = http_get_bytes($assetUrl);
        if ($bytes === null) {
            $errors++;
            $results[] = [
                "id" => $id,
                "status" => "error",
                "error" => $st,
                "asset" => $assetUrl
            ];
            continue;
        }

        list($srcIm, $st2) = image_from_bytes($bytes);
        if ($srcIm === null) {
            $errors++;
            $results[] = [
                "id" => $id,
                "status" => "error",
                "error" => $st2,
                "asset" => $assetUrl
            ];
            continue;
        }

        list($okSave, $st3) = resize_to_webp($srcIm, $thumbW, $thumbH, $outPath);
        imagedestroy($srcIm);

        if (!$okSave) {
            $errors++;
            $results[] = [
                "id" => $id,
                "status" => "error",
                "error" => $st3,
                "thumb" => $outPath
            ];
            continue;
        }

        $created++;
    }

    list($creator, $creatorStatus) = fetch_creator_name($iframe);
    if ($creator !== '') {
        $creatorsFetched++;
    } else {
        $creatorFetchFailed++;
    }

    $publishPages[] = [
        "id" => $id,
        "title" => $title,
        "iframe" => $iframe,
        "categories" => $categories,
        "creator" => $creator
    ];

    $existingIdsByShard[$shard][$id] = true;

    $results[] = [
        "id" => $id,
        "status" => $thumbnailExists ? "existing_thumbnail" : "created_thumbnail",
        "thumb" => $outPath,
        "asset" => $assetUrl,
        "shard" => $shard,
        "creator" => $creator,
        "creator_status" => $creatorStatus
    ];
}

$pagesByShard = [];
foreach ($publishPages as $p) {
    $shard = game_shard($p['id']);
    $pagesByShard[$shard][] = $p;
}

$appendOk = true;
$appendedCount = 0;
$shardResults = [];

foreach ($pagesByShard as $shard => $pages) {
    $shardFile = rtrim($gamesDir, '/') . '/' . $shard . '.json';
    list($ok, $status, $appended, $total) = append_pages_to_shard($shardFile, $pages);

    if (!$ok) $appendOk = false;
    $appendedCount += $appended;

    $shardResults[$shard] = [
        "status" => $status,
        "appended" => $appended,
        "total" => $total
    ];
}

if (!$appendOk) http_response_code(502);

$appendStatus = $appendOk ? "ok" : "partial_failure";

echo json_encode([
    "ok" => $appendOk,
    "page" => $page,
    "source_url" => $sourceUrl,
    "games_dir" => $gamesDir,
    "shard_scheme" => "first_2_md5_chars",
    "shards_touched" => count($pagesByShard),
    "thumbnail_size" => [$thumbW, $thumbH],
    "cdn_dir" => $cdnDir,
    "created_thumbnails" => $created,
    "skipped_existing_id" => $skippedExistingId,
    "existing_thumbnails_reused" => $skippedExistingThumb,
    "creators_fetched" => $creatorsFetched,
    "creator_fetch_failed" => $creatorFetchFailed,
    "creator_repair_attempts" => $creatorRepairAttempts,
    "creators_repaired" => $creatorsRepaired,
    "errors" => $errors,
    "candidates_for_publishing_count" => count($publishPages),
    "append_status" => $appendStatus,
    "appended_count" => $appendedCount,
    "shards" => $shardResults,
    "pages" => $publishPages,
    "thumbnail_results" => $results
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
