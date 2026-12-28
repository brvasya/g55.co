<?php

function h(string $s): string {
  return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function game_path(string $id): string {
  return '/game.php?id=' . rawurlencode($id);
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
      'description' => 'Play free online games where you can battle enemies, race cars, solve puzzles, and explore creative worlds directly in your browser.',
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

function normalize_game_series_title(string $title): string {
    $title = strtolower(trim($title));
    $title = html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $title = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $title);
    return preg_replace('/\s+/', ' ', $title);
}

function build_game_series_clusters(array $pages): array {
    $groups = [];

    foreach ($pages as $page) {
        $base = trim(preg_replace('/\s+/u', ' ', $page['title']));
        if ($base === '') {
            continue;
        }

        // The unnumbered original is installment 1. Only a final, separate 2–99 counts.
        $number = 1;
        if (preg_match('/^(.+) ([2-9]|[1-9][0-9])$/', $base, $match)) {
            $base = $match[1];
            $number = (int)$match[2];
        }

        $name = strtolower($base);
        $groups[$name]['titles'][$number] = $base;
        $groups[$name]['pages'][] = $page;
    }

    $clusters = [];
    foreach ($groups as $group) {
        $titles = $group['titles'];
        if (count($titles) < 2) {
            continue;
        }

        // Prefer the original spelling, otherwise use the earliest installment number.
        $title = $titles[min(array_keys($titles))];
        $cluster = $group['pages'];
        usort($cluster, 'compare_games_by_published');
        $cluster[0]['_series_title'] = $title;
        $clusters[] = $cluster;
    }

    return $clusters;
}

function find_game_cluster_for_page(array $clusters, string $pageId): array {
    foreach ($clusters as $cluster) {
        foreach ($cluster as $page) {
            if (($page['id'] ?? '') === $pageId) {
                return $cluster;
            }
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

function series_cluster_key(array $cluster): string {
    // Distinguish literal hyphens from word separators in full-title URLs.
    return strtr(strtolower(series_cluster_title($cluster)), ['~' => '~~', '-' => '~-', ' ' => '-']);
}

function series_cluster_title(array $cluster): string {
    return (string)($cluster[0]['_series_title'] ?? '');
}

function series_heading_name(string $title, string $category): string {
    $seriesName = trim(normalize_game_series_title($title));
    $categoryName = trim(normalize_game_series_title($category));
    if ($categoryName === $seriesName || strpos($categoryName, $seriesName . ' ') === 0) {
        return $category;
    }

    return $title . ' ' . $category;
}

function find_game_cluster_for_series_key(array $clusters, string $seriesKey): array {
    $seriesKey = strtolower(trim($seriesKey));

    if ($seriesKey === '') {
        return [];
    }

    foreach ($clusters as $cluster) {
        if (series_cluster_key($cluster) === $seriesKey) {
            return $cluster;
        }
    }

    return [];
}

function build_game_series_categories(array $clusters, string $categoryId): array {
    $categories = [];

    foreach ($clusters as $cluster) {
        $key = series_cluster_key($cluster);

        if ($key === '') {
            continue;
        }

        $categories[] = [
            'title' => series_cluster_title($cluster),
            'url' => '/?c=' . rawurlencode($categoryId) . '&t=' . rawurlencode($key),
        ];
    }

    usort($categories, fn($a, $b) => strcasecmp($a['title'], $b['title']));

    return $categories;
}

function build_creator_clusters(array $pages): array {
    $clusters = [];

    foreach ($pages as $page) {
        $creator = trim((string)($page['creator'] ?? ''));

        if ($creator === '') {
            continue;
        }

        $clusters[strtolower($creator)][] = $page;
    }

    return array_values($clusters);
}

function find_game_cluster_for_creator(array $clusters, string $creator): array {
    $creator = strtolower(trim($creator));

    if ($creator === '') {
        return [];
    }

    foreach ($clusters as $cluster) {
        if (strtolower(trim((string)($cluster[0]['creator'] ?? ''))) === $creator) {
            return $cluster;
        }
    }

    return [];
}
