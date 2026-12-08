<?php
// =====================================================================
//  Gold Scalpers panel - download leads
//  -------------------------------------------------------------------
//  Lists the emails saved by /lead.php (the free Scalper Grid EA page),
//  newest first, with a CSV export. Nothing here is estimated: one row
//  is one email that asked for the download.
// =====================================================================
require __DIR__ . '/_common.php';
panel_require_login();

$rows = array();
foreach (array($PRIVATE . '/.gs-leads', $SITE_ROOT . '/licdata') as $d) {
  $f = $d . '/leads.log';
  if (!is_readable($f)) continue;
  $fh = fopen($f, 'r');
  while (($line = fgets($fh)) !== false) {
    $r = json_decode($line, true);
    if (is_array($r) && !empty($r['email'])) $rows[] = $r;
  }
  fclose($fh);
}
usort($rows, function ($a, $b) { return ($b['t'] ?? 0) <=> ($a['t'] ?? 0); });

if (isset($_GET['csv'])) {
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="gold-scalpers-leads-' . date('Y-m-d') . '.csv"');
  $o = fopen('php://output', 'w');
  fputcsv($o, array('date_utc', 'email', 'product', 'country', 'source', 'device'));
  foreach ($rows as $r) {
    $email = (string)$r['email'];
    if (preg_match('/^[=+\-@]/', $email)) $email = "'" . $email;   // keep spreadsheets from reading it as a formula
    fputcsv($o, array(gmdate('Y-m-d H:i', (int)($r['t'] ?? 0)), $email, (string)($r['product'] ?? ''),
                      (string)($r['cc'] ?? ''), (string)($r['src'] ?? ''), !empty($r['m']) ? 'mobile' : 'desktop'));
  }
  exit;
}

$now = time(); $d1 = 0; $d7 = 0; $d30 = 0;
foreach ($rows as $r) {
  $age = $now - (int)($r['t'] ?? 0);
  if ($age <= 86400) $d1++;
  if ($age <= 7 * 86400) $d7++;
  if ($age <= 30 * 86400) $d30++;
}
$page = max(1, (int)($_GET['p'] ?? 1)); $per = 100;
$pages = max(1, (int)ceil(count($rows) / $per));
$page = min($page, $pages);
$show = array_slice($rows, ($page - 1) * $per, $per);

panel_head('Leads');
panel_tabs('leads');
?>
<div class="card">
  <div class="top"><h1 style="margin:0">Download leads</h1>
    <?php if ($rows): ?><a class="btn sm" href="/panel/leads.php?csv=1" style="text-decoration:none">Download CSV</a><?php endif; ?></div>
  <p class="muted">Emails entered on the free Scalper Grid EA page. Times are UTC.</p>
  <div class="kpis">
    <div class="k"><b><?= count($rows) ?></b><span>All leads</span></div>
    <div class="k"><b><?= $d1 ?></b><span>Last 24 hours</span></div>
    <div class="k"><b><?= $d7 ?></b><span>Last 7 days</span></div>
    <div class="k"><b><?= $d30 ?></b><span>Last 30 days</span></div>
  </div>
</div>
<div class="card">
  <?php if (!$rows): ?>
    <p class="muted">No leads yet. They appear here as soon as someone enters an email on /scalper-grid-ea.</p>
  <?php else: ?>
  <div class="scroll"><table>
    <tr><th>Date</th><th>Email</th><th>Country</th><th>Source</th><th>Device</th></tr>
    <?php foreach ($show as $r): ?>
    <tr>
      <td><?= h(gmdate('Y-m-d H:i', (int)($r['t'] ?? 0))) ?></td>
      <td><?= h($r['email']) ?></td>
      <td><?= ($r['cc'] ?? '') !== '' ? h($r['cc']) : '—' ?></td>
      <td><?= ($r['src'] ?? '') !== '' ? h($r['src']) : '—' ?></td>
      <td><?= !empty($r['m']) ? 'Mobile' : 'Desktop' ?></td>
    </tr>
    <?php endforeach; ?>
  </table></div>
  <?php if ($pages > 1): ?>
  <div class="pager">
    <?php if ($page > 1): ?><a href="?p=<?= $page - 1 ?>">Newer</a><?php endif; ?>
    <span>Page <?= $page ?> of <?= $pages ?></span>
    <?php if ($page < $pages): ?><a href="?p=<?= $page + 1 ?>">Older</a><?php endif; ?>
  </div>
  <?php endif; ?>
  <?php endif; ?>
</div>
<?php panel_foot(); ?>
