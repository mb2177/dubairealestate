<?php
/* Shared helpers. Identical on every site: change site.json, not this file. */

function site_load() {
    $file = dirname(__DIR__) . '/site.json';
    $data = is_file($file) ? json_decode(file_get_contents($file), true) : null;
    if (!is_array($data)) {
        http_response_code(503);
        header('Retry-After: 600');
        error_log('site.json is missing or invalid: ' . json_last_error_msg());
        exit('<!doctype html><meta charset="utf-8"><title>Back shortly</title><p style="font:16px sans-serif;padding:40px">This page is being updated. Please come back shortly.</p>');
    }
    // Private settings that must not sit in the repository (for example the lead e-mail):
    // data/local.json on the server is laid over site.json, e.g. {"leads": {"email": "me@example.com"}}.
    $local = dirname(__DIR__) . '/data/local.json';
    if (is_file($local)) {
        $over = json_decode(file_get_contents($local), true);
        if (is_array($over)) $data = array_replace_recursive($data, $over);
    }
    // Long dashes pasted into site.json are shown as a plain hyphen.
    array_walk_recursive($data, function (&$v) { if (is_string($v)) $v = preg_replace('/[\x{2012}-\x{2015}]/u', '-', $v); });
    return $data;
}

function g($data, $path, $default = '') {
    foreach (explode('.', $path) as $key) {
        if (!is_array($data) || !array_key_exists($key, $data)) return $default;
        $data = $data[$key];
    }
    return ($data === null || $data === '') ? $default : $data;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_url($s) {
    return 'https://' . g($s, 'domain', 'example.com') . '/';
}

function full_name($s) {
    $by = g($s, 'project.by');
    return trim(g($s, 'project.name') . ($by ? ' by ' . $by : ''));
}

/* Colour and font presets. Any value can be overridden in site.json → theme. */
function theme($s) {
    $presets = array(
        'noir' => array('bg' => '#0c0e0f', 'alt' => '#121517', 'card' => '#171b1d', 'text' => '#f2eee5', 'muted' => '#aaa497',
            'accent' => '#c9aa6e', 'on_accent' => '#16120a', 'line' => 'rgba(242,238,229,.13)', 'scheme' => 'dark',
            'heading' => 'Cormorant Garamond', 'body' => 'Manrope', 'radius' => '2px'),
        'garden' => array('bg' => '#f7f5ee', 'alt' => '#eeece1', 'card' => '#ffffff', 'text' => '#1d2a22', 'muted' => '#5b665e',
            'accent' => '#2f5a43', 'on_accent' => '#ffffff', 'line' => 'rgba(29,42,34,.13)', 'scheme' => 'light',
            'heading' => 'Fraunces', 'body' => 'Manrope', 'radius' => '10px'),
        'coast' => array('bg' => '#f5f8f9', 'alt' => '#e8eff2', 'card' => '#ffffff', 'text' => '#0f2430', 'muted' => '#546872',
            'accent' => '#0e5a75', 'on_accent' => '#ffffff', 'line' => 'rgba(15,36,48,.12)', 'scheme' => 'light',
            'heading' => 'Playfair Display', 'body' => 'Manrope', 'radius' => '6px'),
        'stone' => array('bg' => '#faf9f7', 'alt' => '#f0eeea', 'card' => '#ffffff', 'text' => '#1b1a18', 'muted' => '#66625b',
            'accent' => '#1b1a18', 'on_accent' => '#ffffff', 'line' => 'rgba(27,26,24,.12)', 'scheme' => 'light',
            'heading' => 'Manrope', 'body' => 'Manrope', 'radius' => '4px'),
    );
    $name = g($s, 'theme.preset', 'stone');
    $t = isset($presets[$name]) ? $presets[$name] : $presets['stone'];
    foreach ((array)g($s, 'theme', array()) as $k => $v) {
        if ($k !== 'preset' && is_string($v) && $v !== '') $t[$k] = $v;
    }
    return $t;
}

function head_theme($s) {
    $t = theme($s);
    $families = array_unique(array($t['heading'], $t['body']));
    $q = array();
    foreach ($families as $f) $q[] = 'family=' . str_replace(' ', '+', $f) . ':wght@300;400;500;600;700';
    $css = '';
    foreach (array('bg', 'alt', 'card', 'text', 'muted', 'accent', 'on_accent', 'line', 'radius') as $k) {
        $css .= '--' . str_replace('_', '-', $k) . ':' . preg_replace('/[<>{};]/', '', $t[$k]) . ';';
    }
    $css .= "--f-head:'" . preg_replace('/[^A-Za-z0-9 ]/', '', $t['heading']) . "',Georgia,serif;";
    $css .= "--f-body:'" . preg_replace('/[^A-Za-z0-9 ]/', '', $t['body']) . "',system-ui,sans-serif;";
    echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
    echo '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?' . implode('&', $q) . '&display=swap">';
    echo '<meta name="theme-color" content="' . e($t['bg']) . '">';
    echo '<link rel="stylesheet" href="/assets/style.css?v=' . asset_version('style.css') . '">';
    echo '<style>:root{color-scheme:' . ($t['scheme'] === 'dark' ? 'dark' : 'light') . ';' . $css . '}</style>';
}

function asset_version($name) {
    $f = dirname(__DIR__) . '/assets/' . $name;
    return is_file($f) ? substr(md5_file($f), 0, 8) : '1';
}

/* Analytics settings are handed to app.js; nothing loads while the IDs are empty. */
function analytics_config($s) {
    $clean = function ($v) { return preg_replace('/[^A-Za-z0-9_\-]/', '', (string)$v); };
    return array(
        'gtm' => $clean(g($s, 'analytics.gtm_id')),
        'ga4' => $clean(g($s, 'analytics.ga4_id')),
        'ads' => $clean(g($s, 'analytics.google_ads_id')),
        'adsLabel' => $clean(g($s, 'analytics.google_ads_label')),
        'pixel' => $clean(g($s, 'analytics.meta_pixel_id')),
        'consentBanner' => g($s, 'analytics.consent_banner', true) !== false,
    );
}

function head_analytics($s) {
    $v = g($s, 'analytics.google_verification');
    if ($v) echo '<meta name="google-site-verification" content="' . e($v) . '">';
    echo '<script>window.SITE_ANALYTICS=' . json_encode(analytics_config($s), JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>';
}

/* ---------- SEO / AEO / GEO helpers ---------- */

/* Share image: img/og.jpg if the site has one, otherwise the hero photo. Returns [relative path, width, height] or null. */
function seo_image($s) {
    foreach (array('img/og.jpg', g($s, 'hero.image')) as $rel) {
        if (!$rel) continue;
        $f = __DIR__ . '/../' . $rel;
        if (is_file($f) && ($sz = @getimagesize($f))) return array($rel, (int)$sz[0], (int)$sz[1], $sz['mime'] ?? '');
    }
    return null;
}

function seo_locale($s) {
    $lang = g($s, 'lang', 'en');
    $map = array('en' => 'en_US', 'ru' => 'ru_RU', 'ar' => 'ar_AE', 'de' => 'de_DE', 'zh' => 'zh_CN');
    return $map[$lang] ?? $lang;
}

/* Title, description, canonical, Open Graph, Twitter card, theme colour, geo and hreflang tags. */
function head_seo($s, $title, $desc, $path = '', $index = true, $alt = '') {
    $url = base_url($s) . ltrim($path, '/');
    $lang = g($s, 'lang', 'en');
    $img = $index ? seo_image($s) : null;
    $alt = $alt ?: g($s, 'hero.alt', full_name($s));
    echo '<title>' . e($title) . "</title>\n";
    echo '<meta name="description" content="' . e($desc) . "\">\n";
    echo '<meta name="robots" content="' . ($index ? 'index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1' : 'noindex,follow') . "\">\n";
    echo '<link rel="canonical" href="' . e($url) . "\">\n";
    echo '<link rel="alternate" hreflang="' . e($lang) . '" href="' . e($url) . "\">\n";
    echo '<link rel="alternate" hreflang="x-default" href="' . e($url) . "\">\n";
    echo '<meta name="theme-color" content="' . e(theme($s)['accent']) . "\">\n";
    echo '<meta name="author" content="' . e(g($s, 'company.name', full_name($s))) . "\">\n";
    echo '<meta property="og:type" content="website">' . "\n";
    echo '<meta property="og:site_name" content="' . e(full_name($s)) . "\">\n";
    echo '<meta property="og:locale" content="' . e(seo_locale($s)) . "\">\n";
    echo '<meta property="og:url" content="' . e($url) . "\">\n";
    echo '<meta property="og:title" content="' . e($title) . "\">\n";
    echo '<meta property="og:description" content="' . e($desc) . "\">\n";
    echo '<meta name="twitter:card" content="' . ($img ? 'summary_large_image' : 'summary') . "\">\n";
    echo '<meta name="twitter:title" content="' . e($title) . "\">\n";
    echo '<meta name="twitter:description" content="' . e($desc) . "\">\n";
    if ($img) {
        $abs = base_url($s) . $img[0];
        echo '<meta property="og:image" content="' . e($abs) . "\">\n";
        echo '<meta property="og:image:secure_url" content="' . e($abs) . "\">\n";
        if ($img[3]) echo '<meta property="og:image:type" content="' . e($img[3]) . "\">\n";
        echo '<meta property="og:image:width" content="' . $img[1] . '"><meta property="og:image:height" content="' . $img[2] . "\">\n";
        echo '<meta property="og:image:alt" content="' . e($alt) . "\">\n";
        echo '<meta name="twitter:image" content="' . e($abs) . "\">\n";
        echo '<meta name="twitter:image:alt" content="' . e($alt) . "\">\n";
    }
    $geo = g($s, 'project.geo');
    if ($index && is_array($geo) && isset($geo['lat'], $geo['lng'])) {
        echo '<meta name="geo.region" content="AE-DU"><meta name="geo.placename" content="' . e(g($s, 'project.location')) . "\">\n";
        echo '<meta name="geo.position" content="' . (float)$geo['lat'] . ';' . (float)$geo['lng'] . '"><meta name="ICBM" content="' . (float)$geo['lat'] . ', ' . (float)$geo['lng'] . "\">\n";
    }
    if ($index) echo '<link rel="alternate" type="text/plain" href="' . e(base_url($s)) . 'llms.txt" title="Plain-text summary for AI assistants">' . "\n";
}

/* "2,121 sq ft" -> 2121 ; "3-Bedroom Townhouse" -> 3 */
function seo_number($text, $re) { return preg_match($re, (string)$text, $m) ? (int)str_replace(',', '', $m[1]) : 0; }

/* Preload the first screen photo (LCP) with the same srcset the <img> will use. */
function preload_hero($s) {
    $path = g($s, 'hero.image');
    if (!$path || !has_image($path)) return;
    $set = array();
    foreach (variants($path) as $w => $file) $set[] = '/' . $file . ' ' . $w . 'w';
    echo '<link rel="preload" as="image" href="/' . e($path) . '"' . (count($set) > 1 ? ' imagesrcset="' . e(implode(', ', $set)) . '" imagesizes="100vw"' : '') . ' fetchpriority="high">' . "\n";
}

/* Image if the file exists, otherwise an original abstract drawing in the site's accent colour.
   Files named like img/photo-1000.webp get the other widths (photo-600.webp ...) offered to the browser automatically. */
function media($path, $alt, $class = '', $eager = false, $label = '', $position = '', $sizes = '100vw') {
    $root = dirname(__DIR__);
    $ok = has_image($path);
    $out = '<div class="media ' . e($class) . ($ok ? '' : ' media-art') . '">';
    if ($ok) {
        $size = @getimagesize($root . '/' . $path);
        $dims = $size ? ' width="' . $size[0] . '" height="' . $size[1] . '"' : '';
        $set = array();
        foreach (variants($path) as $w => $file) $set[] = '/' . $file . ' ' . $w . 'w';
        $srcset = count($set) > 1 ? ' srcset="' . e(implode(', ', $set)) . '" sizes="' . e($sizes) . '"' : '';
        $style = preg_match('/^[0-9]{1,3}% [0-9]{1,3}%$/', (string)$position) ? ' style="object-position:' . $position . '"' : '';
        $out .= '<img src="/' . e($path) . '"' . $srcset . ' alt="' . e($alt) . '"' . $dims . $style . ($eager ? ' fetchpriority="high" decoding="async"' : ' loading="lazy" decoding="async"') . '>';
        if ($label) $out .= '<span class="media-label">' . e($label) . '</span>';
    } else {
        $out .= art();
    }
    return $out . '</div>';
}

/* All widths available for one photo, smallest first: array(600 => 'img/x-600.webp', ...). */
function variants($path) {
    if (!preg_match('#^(img/[A-Za-z0-9._\-/]+)-[0-9]{3,4}\.webp$#', (string)$path, $m)) return array();
    $root = dirname(__DIR__) . '/';
    $found = array();
    foreach ((array)glob($root . $m[1] . '-*.webp') as $f) {
        if (preg_match('/-([0-9]{3,4})\.webp$/', $f, $w) && substr($f, 0, -strlen($w[0])) === $root . $m[1]) $found[(int)$w[1]] = substr($f, strlen($root));
    }
    ksort($found);
    return $found;
}

/* Line icon by name. */
function icon($name, $class = 'ico') {
    static $set = null;
    if ($set === null) $set = require __DIR__ . '/icons.php';
    if (!isset($set[$name])) $name = 'sparkles';
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $set[$name] . '</svg>';
}

/* Picks an icon from the words in a title. An "icon" key in site.json wins over this. */
function icon_for($item, $text = null, $fallback = 'sparkles') {
    if (is_array($item) && !empty($item['icon'])) return $item['icon'];
    if ($text === null) $text = is_array($item) ? g($item, 'name', g($item, 'title', g($item, 'label'))) : $item;
    $rules = array(
        'train-front' => 'metro|train|tram', 'plane' => 'airport|dxb', 'graduation-cap' => 'school|academic|universit|nurser|education',
        'hospital' => 'hospital|health|clinic|medical', 'bike' => 'cycl|bike', 'footprints' => 'walk|trail|jog|running',
        'waves' => 'pool|swim|beach|marina|water|atlantis', 'dumbbell' => 'gym|fitness|active|recover|wellness',
        'volleyball' => 'court|sport|skate|climb', 'baby' => 'play|kids|children', 'dog' => 'dog|pet', 'users' => 'clubhouse|social|community',
        'briefcase' => 'work|office', 'shopping-bag' => 'retail|shop|dining|caf|restaurant|mall', 'trees' => 'park|green|garden|landscap|nature',
        'shield-check' => 'escrow|secur|protect', 'landmark' => 'visa', 'percent' => 'down payment', 'wallet' => 'payment|cost|fee|tax',
        'calendar-clock' => 'register|early|date', 'key-round' => 'handover|keys', 'tag' => 'price', 'layout-dashboard' => 'floor plan',
        'layers' => 'floors', 'bed-double' => 'bedroom', 'store' => 'format', 'building-2' => 'developer', 'ruler' => 'masterplan|area|size',
        'house' => 'home|villa|townhouse|phase|unit', 'map-pin' => 'address|location|district',
    );
    foreach ($rules as $icon => $re) if (preg_match('/' . $re . '/i', (string)$text)) return $icon;
    return $fallback;
}

function art() {
    $lines = '';
    for ($i = 0; $i < 16; $i++) {
        $y = 90 + $i * 34;
        $a = 60 + ($i % 5) * 14;
        $lines .= '<path d="M-20 ' . $y . ' C 160 ' . ($y - $a) . ', 330 ' . ($y + $a) . ', 520 ' . ($y - 20) . ' S 760 ' . ($y - $a) . ', 840 ' . ($y + 10) . '" opacity="' . (0.10 + $i * 0.028) . '"/>';
    }
    return '<svg viewBox="0 0 800 640" preserveAspectRatio="xMidYMid slice" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width="1.2">' . $lines . '</g></svg>';
}

function has_image($path) {
    return $path && is_string($path) && preg_match('#^img/[A-Za-z0-9._\-/]+$#', $path) && strpos($path, '..') === false && is_file(dirname(__DIR__) . '/' . $path);
}

/* A wide photo with a headline and a button, placed between sections. Nothing is shown without a photo. */
function photo_band($s, $key, $illus) {
    $b = (array)g($s, 'bands.' . $key, array());
    if (!has_image(g($b, 'image'))) return;
    echo '<section class="band">' . media(g($b, 'image'), g($b, 'alt', full_name($s)), 'band-media', false, g($b, 'label', $illus), g($b, 'position'))
        . '<div class="wrap band-copy reveal"><h2>' . e(g($b, 'title')) . '</h2>' . (g($b, 'text') ? '<p>' . e(g($b, 'text')) . '</p>' : '')
        . '<button class="btn btn-solid" type="button" data-open-form="' . e(g($b, 'interest', 'Prices')) . '" data-location="band_' . e($key) . '">' . e(g($b, 'cta', 'Get prices & floor plans')) . '</button></div></section>';
}

function lead_form($s, $id, $location, $title, $note) {
    $codes = array('+971' => 'UAE +971', '+44' => 'UK +44', '+91' => 'IN +91', '+7' => 'RU/KZ +7', '+49' => 'DE +49', '+33' => 'FR +33',
        '+966' => 'SA +966', '+974' => 'QA +974', '+965' => 'KW +965', '+968' => 'OM +968', '+973' => 'BH +973', '+1' => 'US/CA +1',
        '+86' => 'CN +86', '+90' => 'TR +90', '+92' => 'PK +92', '+20' => 'EG +20', '+961' => 'LB +961', '+962' => 'JO +962',
        '+39' => 'IT +39', '+34' => 'ES +34', '+31' => 'NL +31', '+41' => 'CH +41', '+43' => 'AT +43', '+48' => 'PL +48',
        '+380' => 'UA +380', '+972' => 'IL +972', '' => 'Other');
    $options = (array)g($s, 'form.options', array());
    ob_start(); ?>
<form class="lead-form" id="<?= e($id) ?>" action="/lead.php" method="post" data-location="<?= e($location) ?>" novalidate>
  <p class="form-title"><?= e($title) ?></p>
  <?php if ($note): ?><p class="form-note"><?= e($note) ?></p><?php endif; ?>
  <label>Full name<input name="name" autocomplete="name" required maxlength="80" placeholder="Your name"></label>
  <label for="<?= e($id) ?>-phone">Mobile number</label>
  <div class="phone-row">
    <select name="code" aria-label="Country code"><?php foreach ($codes as $v => $t): ?><option value="<?= e($v) ?>"><?= e($t) ?></option><?php endforeach; ?></select>
    <input id="<?= e($id) ?>-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel-national" required maxlength="20" placeholder="50 000 0000">
  </div>
  <label><span>Email <small>(optional)</small></span><input name="email" type="email" autocomplete="email" maxlength="120" placeholder="you@example.com"></label>
  <?php if ($options): ?>
  <label><?= e(g($s, 'form.options_label', 'Home type')) ?>
    <select name="unit"><option value="">Not sure yet</option><?php foreach ($options as $o): ?><option><?= e($o) ?></option><?php endforeach; ?></select>
  </label>
  <?php endif; ?>
  <details class="form-more"><summary>Add a message</summary><textarea name="comment" rows="3" maxlength="1000" aria-label="Message" placeholder="Budget, timing, questions"></textarea></details>
  <input type="hidden" name="interest" value="">
  <input type="hidden" name="location" value="<?= e($location) ?>">
  <input type="hidden" name="started" value="">
  <div class="hp" aria-hidden="true"><label>Leave this empty<input name="website" tabindex="-1" autocomplete="off"></label></div>
  <button class="btn btn-solid btn-block" type="submit"><?= e(g($s, 'form.button', 'Get prices & floor plans')) ?></button>
  <p class="form-status" role="status" aria-live="polite"></p>
  <p class="consent">By sending this form you agree to be contacted about <?= e(full_name($s)) ?> and accept the <a href="/privacy" target="_blank">privacy notice</a>.</p>
</form>
<?php return ob_get_clean();
}

function disclaimer_text($s) {
    $custom = g($s, 'disclaimer');
    if ($custom) return $custom;
    $dev = g($s, 'project.developer', 'the developer');
    $who = g($s, 'project.partner') ? $dev . ' or ' . g($s, 'project.partner') : $dev;
    return 'This is an independent property information website. It is not the official website of ' . $who
        . ' and is not affiliated with or endorsed by them. ' . $dev . ' is the developer of ' . g($s, 'project.name')
        . '. Images and drawings are illustrative. Prices, sizes, payment terms, amenities and dates are indicative, may change and are subject to confirmation by the developer.';
}

function site_footer($s) {
    $c = (array)g($s, 'company', array());
    $parts = array();
    if (!empty($c['name'])) $parts[] = 'Published by ' . $c['name'];
    if (!empty($c['orn'])) $parts[] = 'ORN ' . $c['orn'];
    if (!empty($c['permit'])) $parts[] = 'Permit No. ' . $c['permit'];
    ?>
<footer class="footer">
  <div class="wrap">
    <div class="footer-top">
      <a class="brand" href="/"><b><?= e(g($s, 'project.name')) ?></b><?php if (g($s, 'project.by')): ?><span>by <?= e(g($s, 'project.by')) ?></span><?php endif; ?></a>
      <?php if (!empty($c['permit_qr']) && is_file(dirname(__DIR__) . '/' . $c['permit_qr'])): ?><img class="qr" src="/<?= e($c['permit_qr']) ?>" alt="Advertising permit QR code" width="104" height="104"><?php endif; ?>
    </div>
    <?php if ($parts): ?><p class="company"><?= e(implode(' · ', $parts)) ?></p><?php endif; ?>
    <p class="legal"><?= e(disclaimer_text($s)) ?></p>
    <p class="footer-links"><a href="/privacy">Privacy &amp; cookies</a><button type="button" class="linklike" data-consent-reset>Cookie settings</button><span>© <?= date('Y') ?> <?= e(g($s, 'domain')) ?></span></p>
  </div>
</footer>
<?php
}
