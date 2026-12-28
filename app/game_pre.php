<?php
require_once 'common.php';

$index = load_site_index();
$categories = get_categories_sorted($index);

$id = $_GET['id'] ?? '';
if (!is_string($id) || $id === '') {
  header('Location: /', true, 302);
  exit;
}

// Resolve the game and its neighbors in the same order as the homepage.
$allGames = load_all_games();
$page = null;
foreach ($allGames as $i => $game) {
  if ($game['id'] === $id) {
    $page = $game;
    $prevPage = $allGames[$i - 1] ?? null;
    $nextPage = $allGames[$i + 1] ?? null;
    break;
  }
}

if ($page === null) {
  header('Location: /', true, 302);
  exit;
}

// Category styling and recommendations come from the game's metadata.
$cid = category_id_from_name($page['categories'][0] ?? '');
$cat = build_category_clusters()[$cid] ?? null;
if ($cat === null) {
  header('Location: /', true, 302);
  exit;
}

$pages = $cat['pages'];
$pageIndex = -1;
foreach ($pages as $i => $candidate) {
  if ($candidate['id'] === $id) {
    $pageIndex = $i;
    break;
  }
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
$canonical = 'https://g55.co' . game_path($id);
$imageSrc = '/thumbs/' . substr($id, 0, 2) . '/' . $id . '.webp';
$iframeSrc = $page['iframe'];

$h1 = $pageTitle;

function get_nav_game_link(?array $game): array {
  if ($game === null) return [null, ''];

  return [game_path($game['id']), trim((string)$game['title'])];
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
