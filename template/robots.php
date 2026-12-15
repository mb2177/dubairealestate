<?php
require __DIR__ . '/inc/core.php';
$s = site_load();
header('Content-Type: text/plain; charset=utf-8');
$rules = "Allow: /\nDisallow: /lead.php\nDisallow: /thank-you\nDisallow: /404.php\n";
echo "# " . full_name($s) . ": search engines and AI answer engines are welcome.\n";
echo "User-agent: *\n" . $rules . "\n";
/* Search and answer-engine crawlers named explicitly (same rules), so none of them reads "*" as a doubt. */
foreach (array('Googlebot', 'Bingbot', 'OAI-SearchBot', 'ChatGPT-User', 'GPTBot', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Perplexity-User', 'Google-Extended', 'Applebot', 'Applebot-Extended', 'DuckDuckBot', 'YandexBot', 'Amazonbot', 'Meta-ExternalAgent') as $bot) {
    echo "User-agent: $bot\n" . $rules . "\n";
}
echo "Sitemap: " . base_url($s) . "sitemap.xml\n";
echo "# AI summary: " . base_url($s) . "llms.txt\n";
