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

if (isset($_GET['by'])) {
  $key = is_string($_GET['by']) ? strtolower(trim($_GET['by'])) : '';
  $creator = build_creator_clusters()[$key] ?? null;
  if ($creator === null) {
    header('Location: /', true, 302);
    exit;
  }

  $displayPages = $creator['pages'];
  $listingPath = creator_path($creator['name']);
  $listingTitle = $creator['name'] . (count($displayPages) === 1 ? ' Game' : ' Games');
  $desc = 'Play free online games by ' . $creator['name'] . '.';
} elseif (isset($_GET['c'])) {
  $activeSeriesKey = '';
  $activeSeriesTitle = '';
  $cid = clean_slug($_GET['c']);
  if ($cid === '' || !isset($catMap[$cid])) {
    header('Location: /', true, 302);
    exit;
  }

  $cat = $catMap[$cid];
  list(, $pages) = load_category_pages($cid);

  $seriesClusters = build_game_series_clusters($pages);
  $seriesCategories = build_game_series_categories($seriesClusters, $cid);
  $displayPages = $pages;

  if (isset($_GET['t'])) {
    if (!is_string($_GET['t'])) {
      header('Location: /?c=' . rawurlencode($cid), true, 302);
      exit;
    }

    $activeSeriesCluster = find_game_cluster_for_series_key($seriesClusters, $_GET['t']);

    if (!$activeSeriesCluster) {
      header('Location: /?c=' . rawurlencode($cid), true, 302);
      exit;
    }

    $activeSeriesKey = series_cluster_key($activeSeriesCluster);
    $activeSeriesTitle = series_cluster_title($activeSeriesCluster);
    $displayPages = $activeSeriesCluster;
  }

  $headingName = $activeSeriesTitle !== ''
    ? series_heading_name($activeSeriesTitle, $cat['name'])
    : $cat['name'];

  $listingPath = '/?c=' . rawurlencode($cid);
  if ($activeSeriesKey !== '') $listingPath .= '&t=' . rawurlencode($activeSeriesKey);
  $visibleName = $activeSeriesTitle !== '' ? $activeSeriesTitle : $headingName;
  $listingTitle = $visibleName . ' Games';
  $desc = 'Play free ' . $headingName . ' games online on G55.CO.';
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
