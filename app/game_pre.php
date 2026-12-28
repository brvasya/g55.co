<?php
require_once 'common.php';

$index = load_site_index();
$categories = get_categories_sorted($index);

if (!isset($_GET['id'], $_GET['c'])) {
  header('Location: /', true, 302);
  exit;
}

$id = clean_slug($_GET['id']);
$cid = clean_slug($_GET['c']);

if ($id === '' || $cid === '') {
  header('Location: /', true, 302);
  exit;
}

$cat = null;
foreach ($categories as $c) {
  if ($c['id'] === $cid) {
    $cat = $c;
    break;
  }
}

if ($cat === null) {
  header('Location: /', true, 302);
  exit;
}

list(, $pages) = load_category_pages($cid);

$page = null;
$pageIndex = -1;

for ($i = 0; $i < count($pages); $i++) {
  if (($pages[$i]['id'] ?? '') === $id) {
    $page = $pages[$i];
    $pageIndex = $i;
    break;
  }
}

if ($page === null) {
  header('Location: /', true, 302);
  exit;
}

$seriesClusters = build_game_series_clusters($pages);
$seriesCategories = build_game_series_categories($seriesClusters, $cid);
$currentSeriesCluster = find_game_cluster_for_page($seriesClusters, $page['id']);
$currentSeriesTitle = '';

if ($currentSeriesCluster) {
  $currentSeriesKey = series_cluster_key($currentSeriesCluster);
  $normalizedCategoryName = normalize_game_series_title($cat['name']);
  $seriesAlreadyInCategoryName = $normalizedCategoryName === $currentSeriesKey
    || strpos($normalizedCategoryName, $currentSeriesKey . ' ') === 0;

  $currentSeriesTitle = $seriesAlreadyInCategoryName
    ? $cat['name']
    : series_cluster_title($currentSeriesCluster) . ' ' . $cat['name'];
}

$seriesLinks = cluster_links_except_current($currentSeriesCluster, $page['id']);

$creatorClusters = build_creator_clusters($pages);
$currentCreatorCluster = find_game_cluster_for_page($creatorClusters, $page['id']);
$currentCreatorTitle = $currentCreatorCluster ? trim((string)($page['creator'] ?? '')) : '';
$creatorLinks = cluster_links_except_current($currentCreatorCluster, $page['id']);

$pageTitle = $page['title'];
$title = $pageTitle . ' ▶ Play Free Online';

$desc = $page['description'] ?? '';
$metaDesc = $desc;
$canonical = 'https://g55.co/game.php?id=' . rawurlencode($id) . '&c=' . rawurlencode($cid);
$imageSrc = '/thumbs/' . substr($id, 0, 2) . '/' . $id . '.webp';
$iframeSrc = $page['iframe'];

$h1 = $pageTitle;

// Follow the full homepage order. Recommendations still use the category list.
$allGames = load_all_games();
$prevPage = null;
$nextPage = null;

foreach ($allGames as $i => $game) {
  if ($game['id'] === $id) {
    $prevPage = $allGames[$i - 1] ?? null;
    $nextPage = $allGames[$i + 1] ?? null;
    break;
  }
}

function get_nav_game_link(?array $game): array {
  if ($game === null) return [null, ''];

  $category = category_id_from_name($game['categories'][0]);
  $url = '/game.php?id=' . rawurlencode($game['id']) . '&c=' . rawurlencode($category);
  return [$url, trim((string)$game['title'])];
}

[$prevUrl, $prevTitle] = get_nav_game_link($prevPage);
[$nextUrl, $nextTitle] = get_nav_game_link($nextPage);

$similar = [];

if ($pageIndex !== -1) {
    $used = [$id => true];
    $radius = 1;
    $max = count($pages);

    while (count($similar) < 6 && (($pageIndex - $radius) >= 0 || ($pageIndex + $radius) < $max)) {
        $left = $pageIndex - $radius;
        $right = $pageIndex + $radius;

        if ($left >= 0) {
            $p = $pages[$left];
            $pid = $p['id'] ?? '';
            if ($pid !== '' && !isset($used[$pid])) {
                $similar[] = $p;
                $used[$pid] = true;
                if (count($similar) >= 6) {
                    break;
                }
            }
        }

        if ($right < $max) {
            $p = $pages[$right];
            $pid = $p['id'] ?? '';
            if ($pid !== '' && !isset($used[$pid])) {
                $similar[] = $p;
                $used[$pid] = true;
                if (count($similar) >= 6) {
                    break;
                }
            }
        }

        $radius++;
    }
}
