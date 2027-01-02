<?php
require_once 'common.php';

$index = load_site_index();
$site = $index['site'];
$categories = get_categories_sorted($index);

$catMap = [];
foreach ($categories as $c) {
  $catMap[$c['id']] = $c;
}

function category_pages_pagination(array $allPages, int $perPage = 60, string $pageParam = 'p'): array {
  $totalItems = count($allPages);
  $totalPages = max(1, (int) ceil($totalItems / $perPage));

  $page = 1;
  if (isset($_GET[$pageParam])) {
    $page = (int) $_GET[$pageParam];
    if ($page < 1) $page = 1;
  }
  if ($page > $totalPages) $page = $totalPages;

  $offset = ($page - 1) * $perPage;
  $items = array_slice($allPages, $offset, $perPage);

  return [
    'page' => $page,
    'per_page' => $perPage,
    'total_items' => $totalItems,
    'total_pages' => $totalPages,
    'items' => $items,
    'has_prev' => $page > 1,
    'has_next' => $page < $totalPages,
  ];
}

function listing_url(string $path, int $page): string {
  $url = 'https://g55.co' . $path;
  if ($page > 1) $url .= ($path === '/' ? '?' : '&') . 'p=' . $page;
  return $url;
}

$seriesCategories = [];
$seriesKey = is_string($_GET['t'] ?? null) ? strtolower(trim($_GET['t'])) : '';

if (isset($_GET['by'])) {
  $key = is_string($_GET['by']) ? strtolower(trim($_GET['by'])) : '';
  $creator = build_creator_clusters()[$key] ?? null;
  if ($creator === null) {
    header('Location: /', true, 302);
    exit;
  }

  $listingPath = creator_path($creator['name']);
  if (isset($_GET['t'])) {
    $clusters = build_game_series_clusters();
    $activeSeries = $clusters[series_path($creator['name'], $seriesKey)] ?? null;
    if ($activeSeries === null) {
      header('Location: ' . $listingPath, true, 302);
      exit;
    }

    $displayPages = $activeSeries['pages'];
    $listingPath = $activeSeries['url'];
    $listingTitle = $activeSeries['title'] . ' Games' . $activeSeries['byline'];
    $desc = 'Play free ' . $activeSeries['title'] . ' games by ' . $creator['name'] . ' online on G55.CO.';
    $seriesHeading = 'More Game Series by ' . $creator['name'];
    $seriesCategories = array_filter($clusters, fn($s) => $s['creator'] === $creator['name']);
    unset($seriesCategories[$listingPath]);
  } else {
    $displayPages = $creator['pages'];
    $listingTitle = (count($displayPages) === 1 ? 'Game' : 'Games') . ' by ' . $creator['name'];
    $desc = 'Play free online games by ' . $creator['name'] . '.';
    $seriesHeading = 'Game Series by ' . $creator['name'];
    $seriesCategories = build_game_series_clusters([$creator]);
  }
} elseif (isset($_GET['c'])) {
  $cid = is_string($_GET['c']) ? clean_slug($_GET['c']) : '';
  if ($cid === '' || !isset($catMap[$cid])) {
    header('Location: /', true, 302);
    exit;
  }

  $cat = $catMap[$cid];
  $listingPath = '/?c=' . rawurlencode($cid);
  $seriesHeading = $cat['name'] . ' Game Series';
  $seriesCategories = category_game_series($cid);

  // Old category URLs can refer to multiple creators. Redirect only unique matches permanently.
  if (isset($_GET['t'])) {
    $matches = array_filter($seriesCategories, fn($s) => $s['key'] === $seriesKey);
    if (count($matches) === 1) {
      header('Location: ' . reset($matches)['url'], true, 301);
    } else {
      header('Location: ' . $listingPath, true, 302);
    }
    exit;
  }

  list(, $displayPages) = load_category_pages($cid);
  $listingTitle = $cat['name'] . ' Games';
  $desc = 'Play free ' . $cat['name'] . ' games online on G55.CO.';
} else {
  $displayPages = load_all_games();
  $listingPath = '/';
  $listingTitle = $site['title'];
  $desc = $site['description'];
}

$pager = category_pages_pagination($displayPages);
$pageNum = $pager['page'];
$canonical = listing_url($listingPath, $pageNum);
$prevUrl = $pager['has_prev'] ? listing_url($listingPath, $pageNum - 1) : null;
$nextUrl = $pager['has_next'] ? listing_url($listingPath, $pageNum + 1) : null;

$gridItems = [];
foreach ($pager['items'] as $p) {
  $gridItems[] = [
    'id' => $p['id'],
    'title' => $p['title'],
    'image' => '/thumbs/' . substr($p['id'], 0, 2) . '/' . $p['id'] . '.webp',
    'category' => $cid ?? category_id_from_name($p['categories'][0]),
  ];
}

$count = $pager['total_items'];
$h1 = ($count > 0 ? number_format($count) . ' ' : '') . $listingTitle;
if ($pageNum > 1) $h1 .= ' Page ' . $pageNum;
$title = $h1 . ($listingPath === '/' ? ' ▶ Play Now' : ' ▶ Play Free Online');
$metaDesc = $desc;
