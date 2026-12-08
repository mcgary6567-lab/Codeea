<?php
// =====================================================================
//  Gold Scalpers - free download sign-up (Scalper Grid EA page)
//  -------------------------------------------------------------------
//  The page POSTs {email}. The email is saved as one JSON line in a
//  private file (see _lead_common.php) and the reply carries a signed,
//  7-day download link for /dl.php. Read the list in /panel/leads.php.
//  Guardrails: email validation, honeypot, per-visitor rate limit. No
//  IP address is stored, only a salted hash used for the rate limit.
// =====================================================================
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
require __DIR__ . '/_lead_common.php';

$PRODUCT     = 'scalper-grid-ea';
$RATE_MAX    = 6;       // sign-ups per visitor ...
$RATE_WINDOW = 3600;    // ... per hour

function out($ok, $msg, $extra = array()) {
  echo json_encode(array_merge(array('ok' => $ok, 'message' => $msg), $extra));
  exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); out(false, 'Method not allowed.'); }

$raw = (string)file_get_contents('php://input', false, null, 0, 4096);
$in  = json_decode($raw, true);
if (!is_array($in)) $in = $_POST;

// Honeypot: a bot filled the hidden field -> look successful, save nothing.
if (trim((string)($in['website'] ?? '')) !== '') out(true, 'Received.');

$email = strtolower(trim((string)($in['email'] ?? '')));
if ($email === '' || strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL))
  out(false, 'Please enter a valid email address.');

$dir    = lead_dir();
$secret = lead_secret();
$now    = time();

// ---- rate limit (hash of the IP, never the IP itself) ----
$who      = substr(hash('sha256', lead_client_ip() . '|' . $secret), 0, 16);
$rateFile = $dir . '/lead-rate.log';
$rate     = is_file($rateFile) ? json_decode((string)@file_get_contents($rateFile), true) : array();
if (!is_array($rate)) $rate = array();
foreach ($rate as $k => $times) {
  $times = array_values(array_filter((array)$times, function ($t) use ($now, $RATE_WINDOW) { return $t > $now - $RATE_WINDOW; }));
  if ($times) $rate[$k] = $times; else unset($rate[$k]);
}
if (count($rate[$who] ?? array()) >= $RATE_MAX) { http_response_code(429); out(false, 'Too many tries. Please try again in an hour.'); }
$rate[$who][] = $now;
@file_put_contents($rateFile, json_encode($rate), LOCK_EX);

// ---- save (one row per email and product) ----
$file  = $dir . '/leads.log';
$known = false;
if (is_readable($file)) {
  $needle = json_encode($email);
  $fh = fopen($file, 'r');
  while (($line = fgets($fh)) !== false) {
    if (strpos($line, '"email":' . $needle) !== false && strpos($line, '"product":"' . $PRODUCT . '"') !== false) { $known = true; break; }
  }
  fclose($fh);
}
if (!$known) {
  $clip = function ($v, $n) { return mb_substr(preg_replace('/[\x00-\x1F]/', '', (string)$v), 0, $n); };
  $cc = strtoupper(substr((string)($_SERVER['HTTP_CF_IPCOUNTRY'] ?? ''), 0, 2));
  $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
  $row = array(
    't'       => $now,
    'email'   => $email,
    'product' => $PRODUCT,
    'cc'      => ctype_alpha($cc) ? $cc : '',
    'src'     => $clip($in['src'] ?? '', 60),      // utm_source / ref of the visit
    'page'    => $clip($in['page'] ?? '', 120),
    'm'       => preg_match('/Mobi|Android|iPhone|iPad/i', $ua) ? 1 : 0,
  );
  if (@file_put_contents($file, json_encode($row, JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND | LOCK_EX) === false)
    out(false, 'Could not save right now. Please try again.');
  @chmod($file, 0600);
}

out(true, 'Your download is ready.', array('url' => '/dl.php?t=' . lead_token($PRODUCT)));
