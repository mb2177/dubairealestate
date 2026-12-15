<?php
/* Plain-text summary for AI assistants (llms.txt format), built from site.json. */
require __DIR__ . '/inc/core.php';
$s = site_load();
header('Content-Type: text/plain; charset=utf-8');
$url = base_url($s);
$full = full_name($s);
$list = function ($x) { return array_values(array_filter((array)$x, 'strlen')); };

echo '# ' . $full . "\n\n";
echo '> ' . g($s, 'seo.description', $full . ' in ' . g($s, 'project.location') . '.') . "\n\n";
echo disclaimer_text($s) . "\n\n";

echo "## Key facts\n\n";
$seen = array();
$fact = function ($label, $value) use (&$seen) {
    $k = mb_strtolower(trim($label));
    if ($value === '' || isset($seen[$k])) return;
    $seen[$k] = true;
    echo '- ' . $label . ': ' . $value . "\n";
};
$fact('Project', $full);
if (g($s, 'project.developer')) $fact('Developer', g($s, 'project.developer') . (g($s, 'project.partner') ? ' with ' . g($s, 'project.partner') : ''));
$fact('Location', g($s, 'project.location') . ', United Arab Emirates');
foreach ((array)g($s, 'facts', array()) as $f) $fact(g($f, 'label'), g($f, 'value'));
foreach ((array)g($s, 'about.table', array()) as $r) if (isset($r[0], $r[1])) $fact($r[0], $r[1]);
if (g($s, 'facts_note')) echo "\nNote: " . g($s, 'facts_note') . "\n";

$about = $list(g($s, 'about.text', array()));
if ($about) { echo "\n## About\n\n" . implode("\n\n", $about) . "\n"; }
$hl = $list(g($s, 'highlights', array()));
if ($hl) { echo "\n## Highlights\n\n"; foreach ($hl as $h) echo '- ' . $h . "\n"; }

$homes = (array)g($s, 'residences.items', array());
if ($homes) {
    echo "\n## Home types and prices\n\n";
    foreach ($homes as $h) {
        $bits = array_filter(array(g($h, 'price'), g($h, 'size') ? 'built-up ' . g($h, 'size') : '', g($h, 'plot') ? 'plot ' . g($h, 'plot') : '', g($h, 'units') ? g($h, 'units') . ' homes' : ''), 'strlen');
        echo '- ' . g($h, 'name') . ': ' . implode(', ', $bits) . "\n";
    }
    if (g($s, 'residences.note')) echo "\n" . g($s, 'residences.note') . "\n";
}
$pay = (array)g($s, 'payment.steps', array());
if ($pay) {
    echo "\n## Payment plan\n\n" . g($s, 'payment.title') . "\n\n";
    foreach ($pay as $p) echo '- ' . g($p, 'percent') . ' ' . g($p, 'label') . (g($p, 'note') ? ' (' . g($p, 'note') . ')' : '') . "\n";
    if (g($s, 'payment.note')) echo "\n" . g($s, 'payment.note') . "\n";
}
$am = (array)g($s, 'amenities.items', array());
if ($am) { echo "\n## Amenities\n\n"; foreach ($am as $a) echo '- ' . g($a, 'name') . ': ' . g($a, 'text') . "\n"; if (g($s, 'amenities.note')) echo "\n" . g($s, 'amenities.note') . "\n"; }
if (g($s, 'location.text')) {
    echo "\n## Location\n\n" . g($s, 'location.text') . "\n";
    foreach ((array)g($s, 'location.points', array()) as $p) echo '- ' . g($p, 'name') . (g($p, 'time') ? ': ' . g($p, 'time') : '') . "\n";
}
$dev = $list(g($s, 'developer.text', array()));
if ($dev) echo "\n## Developer\n\n" . implode("\n\n", $dev) . "\n";
$why = (array)g($s, 'why.items', array());
if ($why) { echo "\n## Buying in Dubai: good to know\n\n"; foreach ($why as $w) echo '- ' . g($w, 'title') . ': ' . g($w, 'text') . "\n"; }

echo "\n## Frequently asked questions\n";
foreach ((array)g($s, 'faq', array()) as $f) echo "\n### " . g($f, 'q') . "\n" . g($f, 'a') . "\n";

echo "\n## Links\n\n";
echo '- [' . $full . '](' . $url . "): the project page\n";
echo '- [Register for prices and floor plans](' . $url . "#register): the only way to enquire\n";
echo '- [Privacy and cookies](' . $url . "privacy)\n";
echo '- [Sitemap](' . $url . "sitemap.xml)\n";
echo "\nLast updated: " . gmdate('Y-m-d', @filemtime(__DIR__ . '/site.json') ?: time()) . "\n";
echo "Enquiries: only through the form at " . $url . "#register\n";
