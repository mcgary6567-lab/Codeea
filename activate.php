<?php
// =====================================================================
//  Gold Scalpers - self-serve activation endpoint  (real account only)
//  -------------------------------------------------------------------
//  The thank-you page form POSTs the customer's MT5 *real* account
//  number here. It is written into licenses.txt (the file the EA reads)
//  so activation is automatic, AND full metadata (name / email / IP /
//  country / date) is written into .accounts.json so the /panel shows
//  exactly who every self-serve account belongs to.
//
//  Guardrails: digits-only validation, duplicate-skip, honeypot,
//  per-IP rate limit, private logs (dotfiles, denied by root .htaccess).
//  NOTE: this authorizes ANY submitted number (no payment check) - by
//  design per owner request. Review the panel / log and remove abuse.
// =====================================================================
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

$LICENSE_FILE = __DIR__ . '/licdata/licenses.txt';   // outside the deployed tree - see the note below
// All three of these live in licdata/ for the same reason the licence list does:
// the deploy rewrites the site root on every push, which silently wiped the
// customer metadata (email, country, date) and made the panel fall back to the
// licence-file label. licdata/ is not part of the repo and survives deploys.
// They stay dotfiles so the root .htaccess denies them over HTTP as well.
$META_FILE    = __DIR__ . '/licdata/.accounts.json';
$LOG_FILE     = __DIR__ . '/licdata/.activations.log';
$RATE_FILE    = __DIR__ . '/licdata/.activate_rate.json';
$RATE_MAX     = 8;        // max submissions per IP ...
$RATE_WINDOW  = 3600;     // ... per hour

// One-time migration: the list used to live in the deployed tree (licenses.txt at the
// site root) and every git push overwrote it. It now lives in licdata/, which is NOT in
// the repo. If licdata/ does not exist yet, seed it from the old file so nothing is lost.
if (!is_file($LICENSE_FILE) && is_file(__DIR__ . '/licenses.txt')) {
  @mkdir(dirname($LICENSE_FILE), 0755, true);
  @copy(__DIR__ . '/licenses.txt', $LICENSE_FILE);
}
// Same one-time move for the metadata, log and rate files. Whatever is still in
// the site root is carried over; anything a previous deploy already removed is
// gone and those rows simply show no email or flag.
@mkdir(dirname($META_FILE), 0755, true);
foreach (array($META_FILE => '/.accounts.json', $LOG_FILE => '/.activations.log', $RATE_FILE => '/.activate_rate.json') as $dst => $oldRel) {
  if (!is_file($dst) && is_file(__DIR__ . $oldRel)) @copy(__DIR__ . $oldRel, $dst);
}

function out($ok, $msg, $extra = array()) {
  echo json_encode(array_merge(array('success' => $ok, 'message' => $msg), $extra));
  exit;
}

// Real visitor IP, even behind Cloudflare / a reverse proxy. Falls back safely.
function client_ip() {
  foreach (array('HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR') as $k) {
    if (!empty($_SERVER[$k])) {
      $ip = trim(explode(',', $_SERVER[$k])[0]);
      if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
    }
  }
  return '0.0.0.0';
}

// Best-effort 2-letter country code from the IP. Never blocks activation:
// uses Cloudflare's free header first, then a short-timeout lookup, else ''.
function geo_cc($ip) {
  if (!empty($_SERVER['HTTP_CF_IPCOUNTRY'])) {
    $cc = strtoupper(substr($_SERVER['HTTP_CF_IPCOUNTRY'], 0, 2));
    if (ctype_alpha($cc) && $cc !== 'XX' && $cc !== 'T1') return $cc;
  }
  if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return '';
  $ctx = stream_context_create(array('http' => array('timeout' => 1.2, 'ignore_errors' => true)));
  $r = @file_get_contents('http://ip-api.com/json/' . urlencode($ip) . '?fields=countryCode', false, $ctx);
  if ($r) {
    $j = json_decode($r, true);
    if (!empty($j['countryCode']) && ctype_alpha($j['countryCode'])) return strtoupper(substr($j['countryCode'], 0, 2));
  }
  return '';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') out(false, 'Method not allowed.');

// Accept a JSON body (the form posts JSON) or normal form-encoded.
$raw = file_get_contents('php://input');
$in  = json_decode($raw, true);
if (!is_array($in)) $in = $_POST;

// Honeypot: a bot filled the hidden field -> look successful, do nothing.
if (trim((string)($in['website_url_extra'] ?? '')) !== '') out(true, 'Received.');

$name  = trim((string)($in['Name'] ?? $in['name'] ?? ''));
$email = trim((string)($in['Email'] ?? $in['email'] ?? ''));
$real  = preg_replace('/\D/', '', (string)($in['Real Account'] ?? $in['real'] ?? $in['account'] ?? ''));
// Which product the page belongs to (thank-you-advancedea = Advanced; the old /thank-you now 301s there). Same licence file,
// same EA-side check; the tag only makes the /panel and licenses.txt say which EA the customer bought.
$product = strtolower(trim((string)($in['product'] ?? '')));
if (!in_array($product, array('pro', 'advanced', 'grid'), true)) $product = '';
// Scalper Grid EA (free, /scalper-grid-thank-you) has its own list, metadata and log, so its
// accounts never unlock a Gold Scalpers EA and show on their own panel page (/panel/grid.php).
$LIST_TITLE = 'Gold Scalpers EA';
if ($product === 'grid') {
  $LICENSE_FILE = __DIR__ . '/licdata/grid-licenses.txt';
  $META_FILE    = __DIR__ . '/licdata/.grid-accounts.json';
  $LOG_FILE     = __DIR__ . '/licdata/.grid-activations.log';
  $LIST_TITLE   = 'Scalper Grid EA';
}

if (!preg_match('/^\d{5,12}$/', $real)) out(false, 'Please enter a valid MT5 account number (5-12 digits).');
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) out(false, 'Please enter a valid email address.');
// Scalper Grid EA is free: the name and email are the lead, so both are required there.
if ($product === 'grid') {
  if (mb_strlen($name) < 2) out(false, 'Please enter your name.');
  if ($email === '') out(false, 'Please enter your email address.');
}

// ---- per-IP rate limit ----
$ip  = client_ip();
$now = time();
$rate = is_file($RATE_FILE) ? (json_decode((string)file_get_contents($RATE_FILE), true) ?: array()) : array();
$hits = array_values(array_filter($rate[$ip] ?? array(), function($t) use ($now, $RATE_WINDOW) { return ($now - $t) < $RATE_WINDOW; }));
if (count($hits) >= $RATE_MAX) out(false, 'Too many submissions from your connection. Please email support@goldscalpers.com.');
$hits[] = $now;
$rate[$ip] = $hits;
foreach ($rate as $k => $ts) {
  $rate[$k] = array_values(array_filter($ts, function($t) use ($now, $RATE_WINDOW) { return ($now - $t) < $RATE_WINDOW; }));
  if (!$rate[$k]) unset($rate[$k]);
}
@file_put_contents($RATE_FILE, json_encode($rate), LOCK_EX);

// ---- build a safe label for the public licence file ----
$labelName = trim(mb_substr(preg_replace('/[#\r\n]/', '', $name), 0, 40));
$label = 'web ' . date('Y-m-d') . ($product !== '' ? ' ' . $product : '') . ($labelName !== '' ? ' ' . $labelName : '');

// ---- append the account to licenses.txt (dedupe / re-enable) ----
$content = is_file($LICENSE_FILE) ? (string)file_get_contents($LICENSE_FILE) : '';
if (trim($content) === '') $content = "# " . $LIST_TITLE . " - Licence File\n\n";
$alreadyActive = (bool)preg_match('/^\s*' . preg_quote($real, '/') . '\b/m', $content);
if (!$alreadyActive) {
  $content = preg_replace('/^\s*#\s*' . preg_quote($real, '/') . '\b.*$/m', '', $content); // drop disabled dup
  $content = rtrim($content, "\r\n") . "\n" . $real . '   # ' . $label . "\n";
  if (@file_put_contents($LICENSE_FILE, $content, LOCK_EX) === false) {
    out(false, 'Could not save right now. Please email support@goldscalpers.com.');
  }
}

// ---- metadata for the /panel (name / email / IP / country / date) ----
// Non-fatal: licence already saved above; never fail activation over this.
$cc   = geo_cc($ip);
$meta = is_file($META_FILE) ? (json_decode((string)file_get_contents($META_FILE), true) ?: array()) : array();
$meta[$real] = array(
  'name'   => mb_substr($name, 0, 60),
  'email'  => mb_substr($email, 0, 80),
  'ip'     => $ip,
  'cc'     => $cc,
  'added'  => ($meta[$real]['added'] ?? date('c')),
  'source' => 'web' . ($product !== '' ? ' / ' . $product : ''),
);
@file_put_contents($META_FILE, json_encode($meta, JSON_PRETTY_PRINT), LOCK_EX);

// ---- private log for the owner ----
@file_put_contents($LOG_FILE, sprintf(
  "%s\tip=%s\tcc=%s\tname=%s\temail=%s\treal=%s\tstatus=%s\n",
  date('c'), $ip, $cc, str_replace("\t", ' ', $name), str_replace("\t", ' ', $email), $real,
  $alreadyActive ? 'already-active' : 'added'
), FILE_APPEND | LOCK_EX);

out(
  true,
  $alreadyActive
    ? 'This account is already activated - you\'re all set.'
    : 'Activated. Your EA will recognize the account within a few minutes.',
  array('account' => $real, 'already' => $alreadyActive)
);
