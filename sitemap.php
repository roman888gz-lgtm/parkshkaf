<?php
require __DIR__ . '/_catalog.php';
header('Content-Type: application/xml; charset=UTF-8');
$today = date('Y-m-d');
$out = array();
function pk_url(&$out, $loc, $today, $pr, $cf) {
    $out[] = '  <url><loc>' . $loc . '</loc><lastmod>' . $today . '</lastmod><changefreq>' . $cf . '</changefreq><priority>' . $pr . '</priority></url>';
}
pk_url($out, PK_SITE . '/', $today, '1.0', 'weekly');
pk_url($out, PK_SITE . '/catalog.html', $today, '0.9', 'weekly');
pk_url($out, PK_SITE . '/about.html', $today, '0.6', 'monthly');
pk_url($out, PK_SITE . '/delivery.html', $today, '0.7', 'monthly');
pk_url($out, PK_SITE . '/works.html', $today, '0.8', 'weekly');
pk_url($out, PK_SITE . '/parking-zhk-simvol.html', $today, '0.7', 'monthly');
pk_url($out, PK_SITE . '/contacts.html', $today, '0.7', 'monthly');
foreach (pk_load_models() as $m) {
    pk_url($out, PK_SITE . '/catalog/' . $m['slug'] . '.html', $today, '0.8', 'monthly');
}
// Статьи блога
pk_url($out, PK_SITE . '/articles/', $today, '0.7', 'weekly');
$adir = __DIR__ . '/articles';
if (is_dir($adir)) {
    foreach (glob($adir . '/*.html') as $f) {
        $base = basename($f);
        if ($base === 'index.html') continue;
        pk_url($out, PK_SITE . '/articles/' . $base, $today, '0.7', 'monthly');
    }
}
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
echo implode("\n", $out) . "\n";
echo '</urlset>' . "\n";
