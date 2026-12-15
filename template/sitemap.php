<?php
require __DIR__ . '/inc/core.php';
$s = site_load();
header('Content-Type: application/xml; charset=utf-8');
$url = base_url($s);
$mod = gmdate('Y-m-d', @filemtime(__DIR__ . '/site.json') ?: time());
$lang = g($s, 'lang', 'en');
$imgs = array();
foreach (array_merge(array(array('image' => 'img/og.jpg', 'alt' => g($s, 'hero.alt')), array('image' => g($s, 'hero.image'), 'alt' => g($s, 'hero.alt'))), (array)g($s, 'gallery', array())) as $g) {
    $rel = g($g, 'image');
    if ($rel && is_file(__DIR__ . '/' . $rel) && !isset($imgs[$rel])) $imgs[$rel] = g($g, 'alt', full_name($s));
}
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
echo '<url><loc>' . e($url) . '</loc><lastmod>' . $mod . '</lastmod><changefreq>weekly</changefreq><priority>1.0</priority>';
echo '<xhtml:link rel="alternate" hreflang="' . e($lang) . '" href="' . e($url) . '"/><xhtml:link rel="alternate" hreflang="x-default" href="' . e($url) . '"/>';
foreach ($imgs as $rel => $alt) echo '<image:image><image:loc>' . e($url . $rel) . '</image:loc><image:title>' . e($alt) . '</image:title></image:image>';
echo "</url>\n";
echo '<url><loc>' . e($url) . 'privacy</loc><lastmod>' . $mod . '</lastmod><changefreq>yearly</changefreq><priority>0.2</priority></url>' . "\n";
echo '</urlset>' . "\n";
