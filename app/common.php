<?php

function h(string $s): string {
  return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function game_path(string $id): string {
  return '/game.php?id=' . rawurlencode($id);
}

function creator_path(string $creator): string {
  return '/?by=' . rawurlencode($creator);
}

function read_json(string $path): array {
  static $cache = [];

  if (isset($cache[$path])) {
    return $cache[$path];
  }

  $raw = file_get_contents($path);
  if ($raw === false) {
    http_response_code(500);
    exit;
  }

  $data = json_decode($raw, true);
  if (!is_array($data)) {
    http_response_code(500);
    exit;
  }

  $cache[$path] = $data;
  return $data;
}

function category_id_from_name(string $name): string {
  $id = strtolower(trim($name));
  $id = preg_replace('/[^a-z0-9]+/i', '-', $id);
  return trim((string)$id, '-');
}

function compare_games_by_published(array $a, array $b): int {
  return strcmp($b['published'], $a['published'])
      ?: strcmp($a['id'], $b['id']);
}

function load_all_games(): array {
  static $games = null;

  if ($games !== null) {
    return $games;
  }

  $games = [];
  $dir = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'games';
  $paths = glob($dir . DIRECTORY_SEPARATOR . '*.json');

  if ($paths === false) {
    return $games;
  }

  sort($paths, SORT_STRING);

  foreach ($paths as $path) {
    $data = read_json($path);
    $pages = $data['pages'] ?? [];

    if (!is_array($pages)) {
      continue;
    }

    foreach ($pages as $page) {
      if (!is_array($page)) {
        continue;
      }

      $id = trim((string)($page['id'] ?? ''));
      if ($id === '') {
        continue;
      }

      $games[] = $page;
    }
  }

  usort($games, 'compare_games_by_published');
  return $games;
}

function build_category_clusters(): array {
  static $clusters = null;

  if ($clusters !== null) {
    return $clusters;
  }

  $clusters = [];

  foreach (load_all_games() as $page) {
    $categories = $page['categories'] ?? [];

    if (!is_array($categories)) {
      continue;
    }

    foreach ($categories as $category) {
      $name = trim((string)$category);
      if ($name === '') {
        continue;
      }

      $id = category_id_from_name($name);
      if ($id === '') {
        continue;
      }

      if (!isset($clusters[$id])) {
        $clusters[$id] = [
          'id' => $id,
          'name' => $name,
          'pages' => [],
        ];
      }

      $clusters[$id]['pages'][] = $page;
    }
  }

  return $clusters;
}

function build_creator_clusters(): array {
  static $clusters = null;
  if ($clusters !== null) return $clusters;

  $clusters = [];

  foreach (load_all_games() as $page) {
    $name = trim((string)($page['creator'] ?? ''));
    if ($name === '') continue;

    $key = strtolower($name);
    $clusters[$key]['name'] ??= $name;
    $clusters[$key]['pages'][] = $page;
  }

  return $clusters;
}

function load_site_index(): array {
  static $index = null;

  if ($index !== null) {
    return $index;
  }

  $categories = [];

  foreach (build_category_clusters() as $cluster) {
    $categories[] = [
      'id' => $cluster['id'],
      'name' => $cluster['name'],
    ];
  }

  $index = [
    'site' => [
      'title' => 'Free Online Games',
      'description' => 'Play free online games on G55.CO. Browse 26 categories, from puzzles to racing, or find the next game in your favorite series. No downloads needed.',
    ],
    'categories' => $categories,
  ];

  return $index;
}

function load_category_pages(string $cid): array {
  if ($cid === '' || !preg_match('/^[a-z0-9_-]+$/i', $cid)) {
    http_response_code(400);
    exit;
  }

  $clusters = build_category_clusters();
  return [$cid, $clusters[$cid]['pages'] ?? []];
}

function sort_categories_alpha(array $cats): array {
  usort($cats, fn($a, $b) => strcasecmp($a['name'], $b['name']));
  return $cats;
}

function get_categories_sorted(array $index): array {
  return sort_categories_alpha($index['categories']);
}

function clean_slug($s): string {
  return preg_replace('/[^a-z0-9_-]/i', '', (string)$s);
}

function series_cluster_key(string $title): string {
  // Distinguish literal hyphens from word separators in full-title URLs.
  return strtr(strtolower($title), ['~' => '~~', '-' => '~-', ' ' => '-']);
}

function series_path(string $creator, string $key): string {
  return creator_path($creator) . '&t=' . rawurlencode($key);
}

function group_creator_titles(array $pages): array {
  $titles = [];
  $entries = [];

  foreach ($pages as $page) {
    $base = trim(preg_replace('/\s+/u', ' ', $page['title']));
    if ($base === '') continue;

    // An unnumbered original and an explicit 1 are the same installment.
    $number = 1;
    if (preg_match('/^(.+) ([1-9][0-9]?)$/', $base, $match)) {
      $base = $match[1];
      $number = (int)$match[2];
    }

    $name = strtolower($base);
    $titles[$name][$number] = $base;
    $entries[] = [$name, $number, $page];
  }

  // Only attach subtitles to an original or established series by this creator.
  $groups = [];
  foreach ($entries as [$name, $number, $page]) {
    $base = $titles[$name][$number];
    if (count($titles[$name]) === 1
        && preg_match('/^(.+?) ([1-9][0-9]?)( ?[:.–—-] ?| )(\p{L}.*)$/u', $name, $match)) {
      $known = $titles[$match[1]] ?? [];
      $quantity = $match[3] === ' ' && preg_match('/^(?:cars?|players?|differences?|diffs?)\b/', $match[4]);
      if (!$quantity && (isset($known[1]) || count($known) >= 2)) {
        $name = $match[1];
        $number = (int)$match[2];
        $base = $known[min(array_keys($known))];
      }
    }

    $groups[$name]['titles'][$number] = $base;
    $groups[$name]['pages'][] = $page;
  }

  return $groups;
}

function build_game_series_clusters(?array $creators = null): array {
  $clusters = [];

  // Creator groups span all categories and inherit the site's publication order.
  foreach ($creators ?? build_creator_clusters() as $creator) {
    if (count($creator['pages']) < 2) continue;

    foreach (group_creator_titles($creator['pages']) as $group) {
      $titles = $group['titles'];
      if (count($titles) < 2) continue;

      $title = $titles[min(array_keys($titles))];
      $key = series_cluster_key($title);
      $url = series_path($creator['name'], $key);

      // Categories control where a series is linked, never which games belong to it.
      $categories = [];
      foreach ($group['pages'] as $page) {
        foreach ($page['categories'] ?? [] as $category) {
          $categories[category_id_from_name($category)] = true;
        }
      }

      $clusters[$url] = [
        'key' => $key,
        'title' => $title,
        'creator' => $creator['name'],
        'url' => $url,
        'categories' => $categories,
        'pages' => $group['pages'],
      ];
    }
  }

  $counts = array_count_values(array_column($clusters, 'key'));
  foreach ($clusters as $url => $cluster) {
    $clusters[$url]['byline'] = $counts[$cluster['key']] > 1 ? ' by ' . $cluster['creator'] : '';
  }

  uasort($clusters, fn($a, $b) => strcasecmp($a['title'], $b['title'])
    ?: strcasecmp($a['creator'], $b['creator']));
  return $clusters;
}

function category_game_series(string $cid): array {
  return array_filter(build_game_series_clusters(), fn($s) => isset($s['categories'][$cid]));
}

function find_game_cluster_for_page(array $clusters, string $pageId): array {
  foreach ($clusters as $cluster) {
    foreach ($cluster['pages'] as $page) {
      if ($page['id'] === $pageId) return $cluster;
    }
  }

  return [];
}

function cluster_neighbor_links(array $cluster, string $pageId, int $limit): array {
    $links = array_values(array_filter(
        $cluster,
        fn($page) => ($page['id'] ?? '') !== $pageId
    ));

    if (count($links) <= $limit) {
        return $links;
    }

    // The original index splits the remaining links into newer and older games.
    $index = array_search($pageId, array_column($cluster, 'id'), true);
    $start = max(0, min($index - intdiv($limit, 2), count($links) - $limit));
    return array_slice($links, $start, $limit);
}
