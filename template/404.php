<?php
require __DIR__ . '/inc/core.php';
$s = site_load();
http_response_code(404);
header('Cache-Control: no-store');
?><!doctype html>
<html lang="<?= e(g($s, 'lang', 'en')) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Page not found | <?= e(full_name($s)) ?></title>
<?php head_theme($s); head_analytics($s); ?>
</head>
<body data-thanks>
<header class="header"><div class="wrap"><a class="brand" href="/"><b><?= e(g($s, 'project.name')) ?></b><?php if (g($s, 'project.by')): ?><span>by <?= e(g($s, 'project.by')) ?></span><?php endif; ?></a></div></header>
<main class="wrap page thanks">
  <p class="eyebrow">Error 404</p>
  <h1>This page does not exist.</h1>
  <p>The link may be outdated or the address mistyped. You can go back to <?= e(full_name($s)) ?> and register for prices and floor plans.</p>
  <p><a class="btn btn-line" href="/">Back to the project</a></p>
</main>
<?php site_footer($s); ?>
<script src="/assets/app.js?v=<?= asset_version('app.js') ?>" defer></script>
</body>
</html>
