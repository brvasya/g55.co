<?php
// sitemap_creators.php

require_once __DIR__ . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'common.php';

header('Content-Type: application/xml; charset=utf-8');

$base = 'https://g55.co';

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

foreach (build_creator_clusters() as $creator) {
  $loc = $base . creator_path($creator['name']);
  echo "<url><loc>" . h($loc) . "</loc></url>\n";
}

echo "</urlset>\n";
