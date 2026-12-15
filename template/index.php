<?php
/* One page, one structure for every project. All text, photos and colours come from site.json.
   A block with no data in site.json is simply not shown. */
require __DIR__ . '/inc/core.php';
$s = site_load();

$name = g($s, 'project.name');
$full = full_name($s);
$url = base_url($s);
$loc = g($s, 'project.location');
$illus = g($s, 'images_illustrative', true) ? 'Illustrative' : '';
$title = g($s, 'seo.title', $full . ' | Prices & Floor Plans');
$desc = g($s, 'seo.description', $full . ' in ' . $loc . '. Register for prices, floor plans and launch updates.');

$facts = (array)g($s, 'facts', array());
$about = (array)g($s, 'about', array());
$highlights = (array)g($s, 'highlights', array());
$homes = (array)g($s, 'residences.items', array());
$priced = array_values(array_filter($homes, function ($h) { return !empty($h['price']); }));
$payment = (array)g($s, 'payment.steps', array());
$amen = (array)g($s, 'amenities.items', array());
$gallery = array_values(array_filter((array)g($s, 'gallery', array()), function ($x) { return has_image(g($x, 'image')); }));
$location = (array)g($s, 'location', array());
$developer = (array)g($s, 'developer', array());
$why = (array)g($s, 'why.items', array());
$faq = (array)g($s, 'faq', array());

$nav = array();
if ($about) $nav['overview'] = 'Overview';
if ($gallery) $nav['gallery'] = 'Gallery';
$nav['residences'] = 'Residences';
$nav['payment'] = 'Payment plan';
$nav['amenities'] = 'Amenities';
if ($location) $nav['location'] = 'Location';
if ($faq) $nav['faq'] = 'FAQ';

$modified = gmdate('Y-m-d', @filemtime(__DIR__ . '/site.json') ?: time());
$seoImg = seo_image($s);
$imgUrl = $seoImg ? $url . $seoImg[0] : '';
$geo = g($s, 'project.geo');
$devName = g($s, 'project.developer');
$aboutText = trim(implode(' ', array_map('strval', (array)g($about, 'text', array()))));

$project = array('@type' => 'Residence', '@id' => $url . '#project', 'name' => $full, 'url' => $url,
    'description' => $aboutText ?: $desc,
    'address' => array('@type' => 'PostalAddress', 'addressLocality' => $loc, 'addressRegion' => 'Dubai', 'addressCountry' => 'AE'),
    'containedInPlace' => array('@type' => 'Place', 'name' => $loc));
if (is_array($geo) && isset($geo['lat'], $geo['lng'])) $project['containedInPlace']['geo'] = array('@type' => 'GeoCoordinates', 'latitude' => (float)$geo['lat'], 'longitude' => (float)$geo['lng']);
if ($imgUrl) $project['image'] = $imgUrl;
$feat = array();
foreach ($amen as $a) if (g($a, 'name')) $feat[] = array('@type' => 'LocationFeatureSpecification', 'name' => g($a, 'name'), 'value' => true);
if ($feat) $project['amenityFeature'] = $feat;
$props = array();
foreach ($facts as $f) if (g($f, 'label') && g($f, 'value')) $props[] = array('@type' => 'PropertyValue', 'name' => g($f, 'label'), 'value' => g($f, 'value'));
if ($props) $project['additionalProperty'] = $props;

$ld = array('@context' => 'https://schema.org', '@graph' => array(
    array('@type' => 'WebSite', '@id' => $url . '#website', 'url' => $url, 'name' => $full, 'inLanguage' => g($s, 'lang', 'en')),
    array('@type' => 'WebPage', '@id' => $url . '#page', 'url' => $url, 'name' => $title, 'description' => $desc, 'inLanguage' => g($s, 'lang', 'en'),
        'isPartOf' => array('@id' => $url . '#website'), 'about' => array('@id' => $url . '#project'),
        'breadcrumb' => array('@id' => $url . '#breadcrumb'), 'dateModified' => $modified,
        'speakable' => array('@type' => 'SpeakableSpecification', 'cssSelector' => array('h1', '.hero p', '#faq details')),
        'potentialAction' => array('@type' => 'ReadAction', 'target' => array($url))),
    array('@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => array(
        array('@type' => 'ListItem', 'position' => 1, 'name' => $full, 'item' => $url))),
    $project,
));
if ($imgUrl) $ld['@graph'][1]['primaryImageOfPage'] = array('@type' => 'ImageObject', 'url' => $imgUrl, 'width' => $seoImg[1], 'height' => $seoImg[2]);
if ($devName) {
    $ld['@graph'][] = array('@type' => 'Organization', '@id' => $url . '#developer', 'name' => $devName, 'description' => trim(implode(' ', array_map('strval', (array)g($developer, 'text', array())))) ?: $devName . ' is the developer of ' . $full . '.');
    $ld['@graph'][1]['mentions'] = array(array('@id' => $url . '#developer'));
}
if ($homes) {
    $items = array(); $pos = 0;
    foreach ($homes as $h) {
        if (!g($h, 'name')) continue;
        $it = array('@type' => 'SingleFamilyResidence', 'name' => g($h, 'name'));
        if ($b = seo_number(g($h, 'name'), '/(\d+)-Bedroom/i')) $it['numberOfBedrooms'] = $b;
        if ($a = seo_number(g($h, 'size'), '/([\d,]+)\s*sq\s*ft/i')) $it['floorSize'] = array('@type' => 'QuantitativeValue', 'value' => $a, 'unitCode' => 'FTK', 'unitText' => 'sq ft');
        if (g($h, 'price')) $it['description'] = g($h, 'price') . ($a ? ', built-up area ' . g($h, 'size') : '');
        $items[] = array('@type' => 'ListItem', 'position' => ++$pos, 'item' => $it);
    }
    if ($items) $ld['@graph'][] = array('@type' => 'ItemList', '@id' => $url . '#homes', 'name' => 'Home types at ' . $full, 'itemListElement' => $items);
}
if ($faq) {
    $ld['@graph'][] = array('@type' => 'FAQPage', '@id' => $url . '#faq', 'inLanguage' => g($s, 'lang', 'en'), 'mainEntity' => array_map(function ($f) {
        return array('@type' => 'Question', 'name' => g($f, 'q'), 'acceptedAnswer' => array('@type' => 'Answer', 'text' => g($f, 'a')));
    }, $faq));
}
$og = g($s, 'hero.image');
$cta = g($s, 'cta', 'Get prices & floor plans');
$n = 0;
$bg = function () use (&$n) { return (++$n % 2) ? '' : ' alt'; };
?><!doctype html>
<html lang="<?= e(g($s, 'lang', 'en')) ?>" dir="<?= e(g($s, 'dir', 'ltr')) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<?php head_seo($s, $title, $desc); ?>
<?php preload_hero($s); ?>
<link rel="icon" href="data:image/svg+xml,<?= rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="10" fill="' . theme($s)['accent'] . '"/><text x="32" y="43" font-size="32" font-family="Georgia,serif" text-anchor="middle" fill="' . theme($s)['on_accent'] . '">' . e(mb_substr($name, 0, 1) === 'T' && stripos($name, 'The ') === 0 ? mb_substr($name, 4, 1) : mb_substr($name, 0, 1)) . '</text></svg>') ?>">
<?php head_theme($s); head_analytics($s); ?>
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<p class="topbar"><?= e(g($s, 'project.status', 'Coming soon')) ?><span>Independent project guide</span></p>
<header class="header">
  <div class="wrap">
    <a class="brand" href="/"><b><?= e($name) ?></b><?php if (g($s, 'project.by')): ?><span>by <?= e(g($s, 'project.by')) ?></span><?php endif; ?></a>
    <nav class="nav" id="nav"><?php foreach ($nav as $id => $label): ?><a href="#<?= $id ?>"><?= e($label) ?></a><?php endforeach; ?></nav>
    <button class="btn btn-line header-cta" type="button" data-open-form="Prices" data-location="header">Register interest</button>
    <button class="menu-btn" type="button" aria-controls="nav" aria-expanded="false" aria-label="Menu"><i></i><i></i></button>
  </div>
</header>

<main id="main">
<section class="hero">
  <?= media(g($s, 'hero.image'), g($s, 'hero.alt', $full), 'hero-media', true, g($s, 'hero.label', $illus), g($s, 'hero.position')) ?>
  <div class="wrap hero-grid">
    <div class="hero-copy">
      <p class="eyebrow"><?= e(g($s, 'hero.eyebrow', $loc)) ?></p>
      <h1><?= e($name) ?><?php if (g($s, 'project.by')): ?> <span>by <?= e(g($s, 'project.by')) ?></span><?php endif; ?></h1>
      <p class="lead"><?= e(g($s, 'hero.subtitle')) ?></p>
      <?php if (g($s, 'hero.chips')): ?><ul class="chips"><?php foreach ((array)g($s, 'hero.chips') as $c): ?><li><?= e($c) ?></li><?php endforeach; ?></ul><?php endif; ?>
      <div class="hero-actions">
        <button class="btn btn-solid" type="button" data-open-form="Prices" data-location="hero"><?= e($cta) ?></button>
        <button class="btn btn-line" type="button" data-open-form="Brochure" data-location="hero">Request brochure</button>
      </div>
    </div>
    <div class="hero-form card">
      <?= lead_form($s, 'form-hero', 'hero_form', g($s, 'form.title', 'Register your interest'), g($s, 'form.note', 'Prices, floor plans and the payment plan, sent as they are released.')) ?>
    </div>
  </div>
</section>

<?php if ($facts): ?>
<section class="facts">
  <div class="wrap">
    <dl><?php foreach ($facts as $f): ?><div><dt><?= icon(icon_for($f)) ?><?= e(g($f, 'label')) ?></dt><dd><?= e(g($f, 'value')) ?></dd></div><?php endforeach; ?></dl>
    <?php if (g($s, 'facts_note')): ?><p class="fine"><?= e(g($s, 'facts_note')) ?></p><?php endif; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($about): ?>
<section class="section<?= $bg() ?>" id="overview">
  <div class="wrap split">
    <div class="reveal">
      <p class="eyebrow">The project</p>
      <h2><?= e(g($about, 'title')) ?></h2>
      <?php foreach ((array)g($about, 'text', array()) as $p): ?><p><?= e($p) ?></p><?php endforeach; ?>
      <?php if ($highlights): ?><ul class="marks"><?php foreach ($highlights as $h): ?><li><?= icon(icon_for($h, null, 'check')) ?><span><?= e($h) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
    </div>
    <div class="reveal">
      <?php if (has_image(g($about, 'image'))) echo media(g($about, 'image'), g($about, 'alt', $full), 'tall', false, g($about, 'label', $illus), g($about, 'position'), '(max-width:1000px) 100vw, 580px'); ?>
      <?php if (g($about, 'table')): ?>
      <table class="glance<?= has_image(g($about, 'image')) ? '' : ' glance-card card' ?>"><caption>At a glance</caption><tbody>
        <?php foreach ((array)g($about, 'table') as $row): ?><tr><th scope="row"><?= e($row[0]) ?></th><td><?= e($row[1]) ?></td></tr><?php endforeach; ?>
      </tbody></table>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($gallery): $total = count($gallery); ?>
<section class="section<?= $bg() ?>" id="gallery">
  <div class="wrap">
    <p class="eyebrow">Gallery</p>
    <h2><?= e(g($s, 'gallery_title', 'See ' . $name)) ?></h2>
    <div class="gallery gallery-<?= min($total, 9) ?>">
      <?php foreach ($gallery as $x): $v = variants(g($x, 'image')); $big = $v ? end($v) : g($x, 'image'); ?>
      <button type="button" class="shot" data-full="/<?= e($big) ?>" data-caption="<?= e(g($x, 'caption')) ?>" aria-label="Enlarge: <?= e(g($x, 'caption', g($x, 'alt', $full))) ?>">
        <?= media(g($x, 'image'), g($x, 'alt', $full), 'fill', false, g($x, 'label', $illus), g($x, 'position'), '(max-width:640px) 85vw, 580px') ?>
        <?php if (g($x, 'caption')): ?><span class="shot-cap"><?= e(g($x, 'caption')) ?></span><?php endif; ?>
      </button>
      <?php endforeach; ?>
    </div>
    <div class="gallery-foot">
      <p class="fine"><?= e(g($s, 'gallery_note', 'Tap a picture to enlarge it.')) ?></p>
      <button class="btn btn-line" type="button" data-open-form="Brochure" data-location="gallery">Get the full brochure</button>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section<?= $bg() ?>" id="residences">
  <div class="wrap">
    <p class="eyebrow">Residences</p>
    <h2><?= e(g($s, 'residences.title', 'Choose your home')) ?></h2>
    <?php if (g($s, 'residences.intro')): ?><p class="intro"><?= e(g($s, 'residences.intro')) ?></p><?php endif; ?>
    <?php if ($homes): ?>
    <div class="cards">
      <?php foreach ($homes as $h): ?>
      <article class="card home reveal">
        <?= media(g($h, 'image'), g($h, 'name') . ', ' . $full, 'wide', false, g($h, 'label', $illus), '', '(max-width:700px) 100vw, 400px') ?>
        <div class="home-body">
          <h3><?= e(g($h, 'name')) ?></h3>
          <p class="price"><?= e(g($h, 'price', 'Price on release')) ?></p>
          <dl>
            <?php if (g($h, 'size')): ?><div><dt>Built-up area</dt><dd><?= e(g($h, 'size')) ?></dd></div><?php endif; ?>
            <?php if (g($h, 'plot')): ?><div><dt>Plot</dt><dd><?= e(g($h, 'plot')) ?></dd></div><?php endif; ?>
            <?php if (g($h, 'units')): ?><div><dt>Homes of this type</dt><dd><?= e(g($h, 'units')) ?></dd></div><?php endif; ?>
          </dl>
          <button class="btn btn-line btn-block" type="button" data-open-form="Floor plan" data-home="<?= e(g($h, 'name')) ?>" data-location="home_card">Get the floor plan</button>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <?php if (g($s, 'residences.note')): ?><p class="fine"><?= e(g($s, 'residences.note')) ?></p><?php endif; ?>
    <?php endif; ?>

    <div class="gates">
      <?php foreach (array(
          array('Prices', 'Price list', $priced ? 'Current prices and available homes.' : 'Starting prices as soon as the developer releases them.', 'Get the price list'),
          array('Floor plans', 'Floor plans', 'Layouts and sizes for each home type.', 'Get floor plans'),
          array('Brochure', 'Brochure', 'The full project presentation.', 'Request brochure'),
      ) as $gate): ?>
      <div class="gate card reveal">
        <span class="badge"><?= icon(icon_for($gate[1], null, 'file-text')) ?></span>
        <h3><?= e($gate[1]) ?></h3>
        <p><?= e($gate[2]) ?></p>
        <button class="btn btn-solid btn-block" type="button" data-open-form="<?= e($gate[0]) ?>" data-location="gate"><?= e($gate[3]) ?></button>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section<?= $bg() ?>" id="payment">
  <div class="wrap">
    <p class="eyebrow">Payment plan</p>
    <?php if ($payment): ?>
    <h2><?= e(g($s, 'payment.title', 'Pay in stages')) ?></h2>
    <ol class="plan">
      <?php foreach (array_values($payment) as $i => $p): ?><li class="reveal"><?= icon(g($p, 'icon', array('wallet', 'hard-hat', 'key-round', 'calendar-clock')[min($i, 3)])) ?><b><?= e(g($p, 'percent')) ?></b><span><?= e(g($p, 'label')) ?></span><?php if (g($p, 'note')): ?><small><?= e(g($p, 'note')) ?></small><?php endif; ?></li><?php endforeach; ?>
    </ol>
    <?php if (g($s, 'payment.note')): ?><p class="fine"><?= e(g($s, 'payment.note')) ?></p><?php endif; ?>
    <?php else: ?>
    <h2>Announced at launch</h2>
    <p class="intro">The down payment, instalments and handover terms are published by the developer at launch. Register and we send them to you first.</p>
    <?php endif; ?>
    <button class="btn btn-solid" type="button" data-open-form="Payment plan" data-location="payment">Get the full payment plan</button>
  </div>
</section>

<?php photo_band($s, 'payment', $illus); ?>

<section class="section<?= $bg() ?>" id="amenities">
  <div class="wrap">
    <p class="eyebrow">Amenities</p>
    <?php if ($amen): ?>
    <h2><?= e(g($s, 'amenities.title', 'Everyday life')) ?></h2>
    <?php if (has_image(g($s, 'amenities.image'))) echo media(g($s, 'amenities.image'), g($s, 'amenities.alt', $full), 'panorama reveal', false, g($s, 'amenities.label', $illus), g($s, 'amenities.position'), '(max-width:1200px) 100vw, 1180px'); ?>
    <div class="amen">
      <?php foreach ($amen as $a): ?><div class="tile card reveal"><span class="badge"><?= icon(icon_for($a)) ?></span><h3><?= e(g($a, 'name')) ?></h3><p><?= e(g($a, 'text')) ?></p></div><?php endforeach; ?>
    </div>
    <?php if (g($s, 'amenities.note')): ?><p class="fine"><?= e(g($s, 'amenities.note')) ?></p><?php endif; ?>
    <button class="btn btn-line after" type="button" data-open-form="Brochure" data-location="amenities">Request brochure</button>
    <?php else: ?>
    <h2>Confirmed with the launch</h2>
    <p class="intro">The full list of facilities comes with the project presentation. Register to receive it as soon as it is out.</p>
    <button class="btn btn-line" type="button" data-open-form="Brochure" data-location="amenities">Request brochure</button>
    <?php endif; ?>
  </div>
</section>

<?php if ($location): ?>
<section class="section<?= $bg() ?>" id="location">
  <div class="wrap split">
    <div class="reveal">
      <p class="eyebrow">Location</p>
      <h2><?= e(g($location, 'title')) ?></h2>
      <p><?= e(g($location, 'text')) ?></p>
      <?php if (g($location, 'points')): ?><ul class="points"><?php foreach ((array)g($location, 'points') as $p): ?><li><span><?= icon(icon_for($p, null, 'map-pin')) ?><?= e(g($p, 'name')) ?></span><?php if (g($p, 'time')): ?><b><?= e(g($p, 'time')) ?></b><?php endif; ?></li><?php endforeach; ?></ul><?php endif; ?>
      <button class="btn btn-line" type="button" data-open-form="Location" data-location="location">Get the exact location</button>
    </div>
    <div class="map reveal">
      <?php if (g($location, 'map_query')): ?><iframe title="Map: <?= e(g($location, 'map_query')) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://www.google.com/maps?q=<?= rawurlencode(g($location, 'map_query')) ?>&amp;z=<?= (int)g($location, 'zoom', 12) ?>&amp;output=embed"></iframe><?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php photo_band($s, 'location', $illus); ?>

<?php if ($developer): $devImg = has_image(g($developer, 'image')); ?>
<section class="section<?= $bg() ?>" id="developer">
  <div class="wrap <?= $devImg ? 'split' : 'narrow' ?>">
    <?php if ($devImg) echo media(g($developer, 'image'), g($developer, 'alt', g($s, 'project.developer')), 'tall reveal', false, g($developer, 'label', $illus), '', '(max-width:1000px) 100vw, 580px'); ?>
    <div class="reveal">
      <p class="eyebrow">The developer</p>
      <h2><?= e(g($developer, 'title')) ?></h2>
      <?php foreach ((array)g($developer, 'text', array()) as $p): ?><p><?= e($p) ?></p><?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if ($why): ?>
<section class="section<?= $bg() ?>" id="why">
  <div class="wrap">
    <p class="eyebrow">For buyers and investors</p>
    <h2><?= e(g($s, 'why.title', 'Why now')) ?></h2>
    <div class="grid4"><?php foreach ($why as $w): ?><div class="tile card reveal"><span class="badge"><?= icon(icon_for($w)) ?></span><h3><?= e(g($w, 'title')) ?></h3><p><?= e(g($w, 'text')) ?></p></div><?php endforeach; ?></div>
  </div>
</section>
<?php endif; ?>

<section class="section<?= $bg() ?>" id="steps">
  <div class="wrap">
    <p class="eyebrow">How it works</p>
    <h2>Three steps, no obligation</h2>
    <ol class="steps">
      <li class="reveal"><span class="badge"><?= icon('clipboard-pen') ?></span><h3>Register</h3><p>Leave your name and number in the form.</p></li>
      <li class="reveal"><span class="badge"><?= icon('mail-check') ?></span><h3>Receive the details</h3><p>Prices, floor plans and payment terms as they are released.</p></li>
      <li class="reveal"><span class="badge"><?= icon('house') ?></span><h3>Choose your home</h3><p>Compare the options with our team and decide in your own time.</p></li>
    </ol>
  </div>
</section>

<?php if ($faq): ?>
<section class="section<?= $bg() ?>" id="faq">
  <div class="wrap narrow">
    <p class="eyebrow">FAQ</p>
    <h2>Questions about <?= e($name) ?></h2>
    <?php foreach ($faq as $f): ?><details class="faq"><summary><?= e(g($f, 'q')) ?></summary><p><?= e(g($f, 'a')) ?></p></details><?php endforeach; ?>
    <button class="btn btn-line" type="button" data-open-form="Question" data-location="faq">Ask a question</button>
  </div>
</section>
<?php endif; ?>

<section class="section final" id="register">
  <div class="wrap split">
    <div>
      <p class="eyebrow"><?= e(g($s, 'project.status', 'Coming soon')) ?></p>
      <h2><?= e(g($s, 'final.title', 'Be first to know about ' . $name)) ?></h2>
      <p><?= e(g($s, 'final.text', 'Homes at launch are allocated quickly. Register now and receive the details as soon as they are out.')) ?></p>
    </div>
    <div class="card"><?= lead_form($s, 'form-final', 'final_form', g($s, 'form.title', 'Register your interest'), '') ?></div>
  </div>
</section>
</main>

<?php site_footer($s); ?>

<div class="sticky" id="sticky"><button class="btn btn-solid btn-block" type="button" data-open-form="Prices" data-location="sticky"><?= e($cta) ?></button></div>

<dialog class="modal" id="modal" aria-label="Enquiry form">
  <button class="modal-close" type="button" aria-label="Close">×</button>
  <?= lead_form($s, 'form-modal', 'popup_form', g($s, 'form.title', 'Register your interest'), g($s, 'form.note', 'Prices, floor plans and the payment plan, sent as they are released.')) ?>
</dialog>

<?php if ($gallery): ?>
<dialog class="lightbox" id="lightbox" aria-label="Picture viewer">
  <button class="lb-close" type="button" aria-label="Close">×</button>
  <figure><img alt="" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7"><figcaption></figcaption></figure>
  <div class="lb-bar">
    <button class="lb-nav" type="button" data-step="-1" aria-label="Previous picture"><?= icon('chevron-left') ?></button>
    <button class="btn btn-solid" type="button" data-open-form="Floor plans" data-location="lightbox"><?= e($cta) ?></button>
    <button class="lb-nav" type="button" data-step="1" aria-label="Next picture"><?= icon('chevron-right') ?></button>
  </div>
</dialog>
<?php endif; ?>

<script src="/assets/app.js?v=<?= asset_version('app.js') ?>" defer></script>
</body>
</html>
