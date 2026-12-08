<?php
// =====================================================================
//  Shared by /lead.php (saves an email, hands out a download link) and
//  /dl.php (checks the link, streams the file). Functions only: opening
//  this file in a browser prints nothing.
//  Data lives ABOVE public_html in .gs-leads/ so a deploy never touches
//  it and it is never served. Fallback: licdata/ with .log names, which
//  the root .htaccess denies over HTTP.
// =====================================================================
function lead_dir() {
  $d = dirname(__DIR__) . '/.gs-leads';
  if (is_dir($d) || @mkdir($d, 0750, true)) return $d;
  $d = __DIR__ . '/licdata';
  @mkdir($d, 0755, true);
  return $d;
}
// Random key made on first use. It never leaves the server and is not in git.
function lead_secret() {
  $f = lead_dir() . '/lead-secret.log';
  $s = is_file($f) ? trim((string)@file_get_contents($f)) : '';
  if (strlen($s) < 32) {
    $s = bin2hex(random_bytes(24));
    @file_put_contents($f, $s, LOCK_EX);
    @chmod($f, 0600);
  }
  return $s;
}
// Download link token: "<expiry>.<signature>", valid for 7 days.
function lead_token($product) {
  $exp = time() + 7 * 86400;
  return $exp . '.' . substr(hash_hmac('sha256', $product . '|' . $exp, lead_secret()), 0, 32);
}
function lead_token_ok($product, $tok) {
  if (!preg_match('/^(\d{10})\.([a-f0-9]{32})$/', (string)$tok, $m)) return false;
  if ((int)$m[1] < time()) return false;
  return hash_equals(substr(hash_hmac('sha256', $product . '|' . $m[1], lead_secret()), 0, 32), $m[2]);
}
function lead_client_ip() {
  foreach (array('HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR') as $k) {
    if (!empty($_SERVER[$k])) {
      $ip = trim(explode(',', $_SERVER[$k])[0]);
      if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
    }
  }
  return '0.0.0.0';
}
