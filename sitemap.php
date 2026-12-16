<?php
// sitemap.php

require_once __DIR__ . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'common.php';

header('Content-Type: application/xml; charset=utf-8');

function xml_e($s): string {
  return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

$base = 'https://g55.co';

$allPageCount = count(load_all_games());

$perSitemap = 10000;
$pageSitemaps = (int)ceil($allPageCount / $perSitemap);
if ($pageSitemaps < 1) $pageSitemaps = 1;

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

echo "<sitemap><loc>" . xml_e($base . "/sitemap_categories.php") . "</loc></sitemap>\n";

echo "<sitemap><loc>" . xml_e($base . "/sitemap_creators.php") . "</loc></sitemap>\n";

echo "<sitemap><loc>" . xml_e($base . "/sitemap_series.php") . "</loc></sitemap>\n";

for ($i = 1; $i <= $pageSitemaps; $i++) {
  echo "<sitemap><loc>" . xml_e($base . "/sitemap_games.php?n=" . $i) . "</loc></sitemap>\n";
}

echo "</sitemapindex>\n";
