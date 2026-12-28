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
    $gameIndex = $i;
    $prevPage = $allGames[$i - 1] ?? null;
    $nextPage = $allGames[$i + 1] ?? null;
    break;
  }
}

if ($page === null) {
  header('Location: /', true, 302);
  exit;
}

// Center seven homepage entries on the current game, shifting at either end.
$sidebarStart = max(0, min($gameIndex - 3, count($allGames) - 7));
$sidebarGames = array_slice($allGames, $sidebarStart, 7);
array_splice($sidebarGames, $gameIndex - $sidebarStart, 1);

// Category styling and recommendations come from the game's metadata.
$cid = category_id_from_name($page['categories'][0] ?? '');
$cat = build_category_clusters()[$cid] ?? null;
if ($cat === null) {
  header('Location: /', true, 302);
  exit;
}

$pages = $cat['pages'];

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

// The original index splits the remaining category links into newer and older games.
$creatorLimit = 12;
if (count($creatorLinks) > $creatorLimit) {
  $creatorIndex = array_search($id, array_column($currentCreatorCluster, 'id'), true);
  $creatorStart = max(0, min($creatorIndex - intdiv($creatorLimit, 2), count($creatorLinks) - $creatorLimit));
  $creatorLinks = array_slice($creatorLinks, $creatorStart, $creatorLimit);
}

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
