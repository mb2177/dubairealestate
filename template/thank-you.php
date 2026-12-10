<?php
require __DIR__ . '/inc/core.php';
$s = site_load();
?><!doctype html>
<html lang="<?= e(g($s, 'lang', 'en')) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title>Thank you | <?= e(full_name($s)) ?></title>
<?php head_theme($s); head_analytics($s); ?>
</head>
<body data-thanks>
<header class="header"><div class="wrap"><a class="brand" href="/"><b><?= e(g($s, 'project.name')) ?></b><?php if (g($s, 'project.by')): ?><span>by <?= e(g($s, 'project.by')) ?></span><?php endif; ?></a></div></header>
<main class="wrap page thanks">
  <p class="eyebrow">Request received</p>
  <h1>Thank you. We have your details.</h1>
  <p>Our team will contact you about <?= e(full_name($s)) ?> and send the information as it is released.</p>
  <p><a class="btn btn-line" href="/">Back to the project</a></p>
</main>
<?php site_footer($s); ?>
<script src="/assets/app.js?v=<?= asset_version('app.js') ?>" defer></script>
</body>
</html>
