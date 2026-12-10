<?php
require __DIR__ . '/inc/core.php';
$s = site_load();
header('Content-Type: application/xml; charset=utf-8');
$mod = gmdate('Y-m-d', filemtime(__DIR__ . '/site.json'));
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
echo '<url><loc>' . e(base_url($s)) . '</loc><lastmod>' . $mod . '</lastmod></url>';
echo '</urlset>';
