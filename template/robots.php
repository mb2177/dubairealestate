<?php
require __DIR__ . '/inc/core.php';
$s = site_load();
header('Content-Type: text/plain; charset=utf-8');
echo "User-agent: *\nAllow: /\nDisallow: /lead.php\nDisallow: /thank-you\n\nSitemap: " . base_url($s) . "sitemap.xml\n";
