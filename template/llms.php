<?php
/* Short plain-text summary for AI search tools, built from site.json. */
require __DIR__ . '/inc/core.php';
$s = site_load();
header('Content-Type: text/plain; charset=utf-8');
echo '# ' . full_name($s) . "\n\n";
echo disclaimer_text($s) . "\n\n";
echo 'Website: ' . base_url($s) . "\n";
echo 'Location: ' . g($s, 'project.location') . "\n";
foreach ((array)g($s, 'facts', array()) as $f) echo g($f, 'label') . ': ' . g($f, 'value') . "\n";
foreach ((array)g($s, 'residences.items', array()) as $h) echo g($h, 'name') . ': ' . g($h, 'price', 'price on release') . "\n";
echo "\n## Questions\n";
foreach ((array)g($s, 'faq', array()) as $f) echo "\n" . g($f, 'q') . "\n" . g($f, 'a') . "\n";
echo "\nEnquiries: only through the form at " . base_url($s) . "#register\n";
