<?php
/* Receives the enquiry form. Saves every lead to a CSV file outside the public folder,
   then e-mails it (site.json → leads.email), posts it to a webhook (leads.webhook)
   and/or sends it to Telegram (data/telegram.php). */
require __DIR__ . '/inc/core.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function reply($ok, $code = 200, $error = '') {
    http_response_code($code);
    echo json_encode($ok ? array('ok' => true) : array('ok' => false, 'error' => $error));
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') reply(false, 405, 'method');
$s = site_load();

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin && $origin !== 'null') {
    $oh = preg_replace('/^www\./', '', (string)parse_url($origin, PHP_URL_HOST));
    $hh = preg_replace('/^www\./', '', preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
    if (strcasecmp($oh, $hh) !== 0) reply(false, 403, 'origin');
}

$raw = file_get_contents('php://input', false, null, 0, 20000);
$isJson = stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false;
$in = $isJson ? json_decode($raw, true) : $_POST;
if (!is_array($in)) reply(false, 400, 'body');

$clean = function ($v, $max = 200) {
    if (!is_scalar($v)) return '';
    $v = str_replace(array("\u{2014}", "\u{2013}", "\u{2012}", "\u{2015}"), '-', (string)$v); // long dashes -> short hyphen
    return mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $v)), 0, $max);
};

/* Bots fill the hidden field or send instantly: answer "ok" and drop. */
if ($clean($in['website'] ?? '') !== '') reply(true);
/* The page stamps the time it was opened: a missing, future, too-fast (< 3 s) or stale (> 1 day) stamp is a bot. */
$started = (int)($in['started'] ?? 0);
if ($started <= 0 || time() - $started < 3 || time() - $started > 86400) reply(true);

$name = $clean($in['name'] ?? '', 80);
$code = preg_replace('/[^+\d]/', '', $clean($in['code'] ?? '', 6));
$local = $clean($in['phone'] ?? '', 24);
$digits = preg_replace('/\D/', '', $local);
$email = $clean($in['email'] ?? '', 120);
if (mb_strlen($name) < 2) reply(false, 422, 'name');
if (strlen($digits) < 6 || strlen($digits) > 15) reply(false, 422, 'phone');
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) reply(false, 422, 'email');
/* Link spam: any link in the name, or more than one in the comment, is dropped silently. */
$commentRaw = $clean($in['comment'] ?? ($in['message'] ?? ''), 1000);
$urlRe = '~(https?:|www\.|\w\.(?:ru|com|net|org|xyz|top|info|biz)\b)~iu';
if (preg_match($urlRe, $name) || preg_match_all($urlRe, $commentRaw) > 1) reply(true);
if (strpos($local, '+') === 0 || strpos($digits, '00') === 0) $phone = '+' . ltrim($digits, '0');
else $phone = $code . ($code ? ltrim($digits, '0') : $digits);

/* Storage folder: ~/site-leads/<domain>/ (not reachable from the web). */
$domain = preg_replace('/[^a-z0-9.\-]/', '', strtolower(g($s, 'domain', 'site')));
$pos = strpos(__DIR__, '/public_html');
$dir = $pos !== false ? substr(__DIR__, 0, $pos) . '/site-leads/' . $domain : __DIR__ . '/data';
$override = getenv('LEADS_DIR');
if ($override) $dir = rtrim($override, '/') . '/' . $domain;
if (!is_dir($dir)) @mkdir($dir, 0700, true);
if (is_dir($dir) && !is_file($dir . '/.htaccess')) @file_put_contents($dir . '/.htaccess', "Require all denied\n");

/* At most 5 leads per 10 minutes from one address. */
$ipKey = $dir . '/rate-' . substr(hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . $domain), 0, 16);
$hits = is_file($ipKey) ? array_filter(explode(',', (string)file_get_contents($ipKey)), function ($t) { return (int)$t > time() - 600; }) : array();
if (count($hits) >= 5) reply(false, 429, 'rate');
$hits[] = time();
@file_put_contents($ipKey, implode(',', $hits), LOCK_EX);

/* The same phone number twice within 10 minutes is a double click or a repeat: keep one. */
$dupKey = $dir . '/dup-' . substr(hash('sha256', $digits . $domain), 0, 16);
if (is_file($dupKey) && filemtime($dupKey) > time() - 600) reply(true);
@touch($dupKey);

$att = isset($in['attribution']) && is_array($in['attribution']) ? $in['attribution'] : array();
$row = array(
    'date' => gmdate('Y-m-d H:i') . ' UTC',
    'project' => full_name($s),
    'name' => $name,
    'phone' => $phone,
    'email' => $email,
    'home_type' => $clean($in['unit'] ?? ($in['home_type'] ?? '')),
    'interest' => $clean($in['interest'] ?? ''),
    'message' => $clean($in['comment'] ?? ($in['message'] ?? ''), 1000),
    'form' => $clean($in['location'] ?? ''),
);
foreach (array('utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'gbraid', 'wbraid', 'fbclid', 'ttclid', 'referrer', 'landing') as $k) {
    $row[$k] = $clean($att[$k] ?? '');
}

$saved = false;
$csv = $dir . '/leads.csv';
$fh = is_dir($dir) ? @fopen($csv, 'a') : false;
if ($fh) {
    flock($fh, LOCK_EX);
    if (filesize($csv) === 0) { fwrite($fh, "\xEF\xBB\xBF"); fputcsv($fh, array_keys($row), ',', '"', ''); }
    /* A cell starting with = + - @ would run as a formula in Excel. */
    $cells = $row;
    /* Phone as "(+971) 50 123 4567" so Excel keeps it as text. */
    if (preg_match('/^\+(\d{1,3})[\s\-]+(.+)$/', $local, $m)) $cells['phone'] = '(+' . $m[1] . ') ' . $m[2];
    elseif ($code !== '' && strpos($phone, $code) === 0) $cells['phone'] = '(' . $code . ') ' . substr($phone, strlen($code));
    $safe = array_map(function ($v) { return preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v; }, array_values($cells));
    $saved = fputcsv($fh, $safe, ',', '"', '') !== false;
    flock($fh, LOCK_UN);
    fclose($fh);
}

$sent = false;
$to = g($s, 'leads.email');
if ($to && filter_var($to, FILTER_VALIDATE_EMAIL)) {
    $body = '';
    foreach ($row as $k => $v) if ($v !== '') $body .= $k . ': ' . $v . "\r\n";
    $from = 'no-reply@' . $domain;
    $headers = array('From: ' . $from, 'Content-Type: text/plain; charset=UTF-8', 'MIME-Version: 1.0');
    if ($email) $headers[] = 'Reply-To: ' . $email;
    $subject = '=?UTF-8?B?' . base64_encode('Новая заявка: ' . full_name($s) . ' - ' . $name) . '?=';
    $sent = @mail($to, $subject, $body, implode("\r\n", $headers), '-f' . $from);
}

$hook = g($s, 'leads.webhook');
if ($hook && strpos($hook, 'https://') === 0 && function_exists('curl_init')) {
    $ch = curl_init($hook);
    curl_setopt_array($ch, array(CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($row, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER => array('Content-Type: application/json'), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6));
    curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($status >= 200 && $status < 300) $sent = true;
}

/* Telegram: токен и chat_id лежат в data/telegram.php этой же папки (из интернета закрыта).
   Формат файла: <?php return array('token' => '...', 'chat_id' => '...'); */
$tgFile = __DIR__ . '/data/telegram.php';
$tg = is_file($tgFile) ? include $tgFile : array();
$token = is_array($tg) ? trim((string)($tg['token'] ?? '')) : '';
/* chat_id may hold one id or several: '111, 222' or array('111', '222'). Every listed admin gets the lead. */
$chatRaw = is_array($tg) ? ($tg['chat_ids'] ?? ($tg['chat_id'] ?? '')) : '';
$chats = array_values(array_unique(array_filter(array_map('trim', is_array($chatRaw) ? $chatRaw : explode(',', (string)$chatRaw)), function ($c) { return preg_match('/^-?\d{5,15}$/', $c); })));
if ($token !== '' && $chats && function_exists('curl_init')) {
    $h = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_HTML5, 'UTF-8'); };
    $line = function ($icon, $label, $v) use ($h) { return $v === '' ? '' : $icon . ' <b>' . $label . ':</b> ' . $h($v) . "\n"; };
    $dubai = gmdate('d.m.Y H:i', time() + 4 * 3600);
    $text = "🔔 <b>Новая заявка</b>\n"
          . '🏢 <b>' . $h(full_name($s)) . "</b>\n"
          . '🌐 ' . $h($domain) . "\n\n"
          . $line('👤', 'Имя', $row['name'])
          . $line('📞', 'Телефон', $row['phone'])
          . $line('✉️', 'Email', $row['email'])
          . $line('🏠', 'Тип жилья', $row['home_type'])
          . $line('🎯', 'Интерес', $row['interest'])
          . $line('💬', 'Комментарий', $row['message'])
          . $line('📍', 'Форма', $row['form']);
    $src = array();
    foreach (array('utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content') as $k) if ($row[$k] !== '') $src[] = substr($k, 4) . ': ' . $row[$k];
    if ($row['gclid'] !== '') $src[] = 'gclid';
    if ($row['fbclid'] !== '') $src[] = 'fbclid';
    if ($row['referrer'] !== '') $src[] = 'referrer: ' . $row['referrer'];
    if ($src) $text .= "\n📊 <b>Источник</b>\n" . $h(implode("\n", $src)) . "\n";
    $text .= "\n🕒 " . $dubai . ' (Дубай)';
    foreach ($chats as $chat) {
        $ch = curl_init('https://api.telegram.org/bot' . $token . '/sendMessage');
        curl_setopt_array($ch, array(CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6,
            CURLOPT_POSTFIELDS => http_build_query(array('chat_id' => $chat, 'text' => mb_substr($text, 0, 4000), 'parse_mode' => 'HTML', 'disable_web_page_preview' => 'true'))));
        curl_exec($ch);
        if ((int)curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200) $sent = true;
        curl_close($ch);
    }
}

if (!$saved && !$sent) { error_log('lead lost: cannot write ' . $dir . ' and no mail/webhook/telegram'); reply(false, 500, 'storage'); }

/* Without JavaScript the browser submits the form itself: send it to the thank-you page. */
if (!$isJson) { header('Location: /thank-you', true, 303); exit; }
reply(true);
