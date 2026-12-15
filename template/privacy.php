<?php
require __DIR__ . '/inc/core.php';
$s = site_load();
$who = g($s, 'company.name', 'the publisher of this website');
$dev = g($s, 'project.developer', 'the developer');
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<?php head_seo($s, 'Privacy & cookies | ' . full_name($s), 'How ' . full_name($s) . ' handles the details you send through the enquiry form, and which cookies and analytics it uses.', 'privacy'); ?>
<?php head_theme($s); ?>
</head>
<body>
<header class="header"><div class="wrap"><a class="brand" href="/"><b><?= e(g($s, 'project.name')) ?></b><?php if (g($s, 'project.by')): ?><span>by <?= e(g($s, 'project.by')) ?></span><?php endif; ?></a></div></header>
<main class="wrap page">
  <h1>Privacy &amp; cookies</h1>
  <p>This website is run by <?= e($who) ?>. It is not the website of <?= e($dev) ?>.</p>
  <h2>What we collect</h2>
  <p>What you type into the enquiry form: name, mobile number and, if you add them, email, home type and message. With it we record how you reached the site (advertising campaign parameters, referring page, landing page) and the time of the request. Our server keeps ordinary technical logs, including IP addresses.</p>
  <h2>Why and on what basis</h2>
  <p>To answer your request, send information about <?= e(full_name($s)) ?> and contact you by phone, messaging apps or email about it, based on your consent and your request. To protect the form against abuse and to see which advertising works, based on our legitimate interest.</p>
  <h2>Who receives it</h2>
  <p>Our sales team, our hosting and email providers, and, where needed to arrange a purchase you ask for, the developer or an authorised sales partner. We do not sell your details.</p>
  <h2>How long we keep it</h2>
  <p>Up to 24 months after our last contact with you, unless the law requires longer or you ask us to delete it earlier.</p>
  <h2>Cookies and measurement</h2>
  <p>The site stores your campaign parameters and your cookie choice in your browser. Analytics and advertising tools (Google, Meta) are used only if enabled, and where we ask for consent they set cookies only after you accept. The map is provided by Google Maps and fonts by Google Fonts, which receive your IP address when they load.</p>
  <h2>Your rights</h2>
  <p>You can ask for a copy of your details, correction or deletion, or withdraw consent at any time: send the <a href="/#register">enquiry form</a> with your request in the message field.</p>
  <p class="fine">Last updated: <?= e(g($s, 'privacy_updated', date('F Y'))) ?></p>
</main>
<?php site_footer($s); ?>
</body>
</html>
