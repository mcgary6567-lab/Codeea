<?php
// =====================================================================
//  Gold Scalpers - gated download for the free Scalper Grid EA
//  -------------------------------------------------------------------
//  /lead.php hands out a signed link after an email is submitted. This
//  script checks the signature and streams the zip. A missing, wrong or
//  expired link goes back to the page's download form. The zip itself
//  cannot be opened by its direct URL (see the rule in .htaccess).
// =====================================================================
require __DIR__ . '/_lead_common.php';
header('X-Robots-Tag: noindex');

$file = __DIR__ . '/downloads/Scalper-Grid-EA.zip';
if (!lead_token_ok('scalper-grid-ea', $_GET['t'] ?? '') || !is_file($file)) {
  header('Location: /scalper-grid-ea#get', true, 302);
  exit;
}
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="Scalper-Grid-EA.zip"');
header('Content-Length: ' . filesize($file));
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
while (ob_get_level()) ob_end_clean();
readfile($file);
