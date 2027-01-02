<?php
// sitemap_series.php

require_once __DIR__ . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'common.php';

header('Content-Type: application/xml; charset=utf-8');

function xml_e($s): string {
  return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

$base = 'https://g55.co';

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

foreach (build_game_series_clusters() as $series) {
  echo "<url><loc>" . xml_e($base . $series['url']) . "</loc></url>\n";
}

echo "</urlset>\n";
