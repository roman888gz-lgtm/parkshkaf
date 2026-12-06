<?php
require __DIR__ . '/_catalog.php';
$models = pk_load_models();
$url = PK_SITE . '/catalog.html';
$jf = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

$itemList = array('@context' => 'https://schema.org', '@type' => 'ItemList', 'itemListElement' => array());
$pos = 1;
foreach ($models as $m) {
    $itemList['itemListElement'][] = array(
        '@type' => 'ListItem', 'position' => $pos++,
        'name' => $m['name'], 'url' => PK_SITE . '/catalog/' . $m['slug'] . '.html',
    );
}
header('Content-Type: text/html; charset=UTF-8');
?><!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Каталог ролетных шкафов в паркинг — цены и размеры | ПАРКШКАФ</title>
<meta name="description" content="Каталог ролетных шкафов для машиномест в паркинге: размеры, комплектация и цены под ключ с монтажом в Москве и МО. Изготовление точно под ваше место."/>
<link rel="canonical" href="<?= $url ?>"/>
<meta property="og:locale" content="ru_RU"/>
<meta property="og:type" content="website"/>
<meta property="og:site_name" content="ПАРКШКАФ"/>
<meta property="og:title" content="Каталог ролетных шкафов в паркинг — ПАРКШКАФ"/>
<meta property="og:description" content="Ролетные шкафы для машиномест: размеры, цены, комплектации. Бесплатный замер."/>
<meta property="og:url" content="<?= $url ?>"/>
<meta property="og:image" content="<?= PK_SITE ?>/assets/shkaf-parking.jpg"/>
<meta name="twitter:card" content="summary_large_image"/>
<link rel="icon" href="/favicon.svg" type="image/svg+xml"/>
<link rel="stylesheet" href="/styles.css"/>
<link rel="stylesheet" href="/assets/tailwind.css"/>
<script type="application/ld+json"><?= json_encode($itemList, $jf) ?></script>
</head>
<body class="bg-white text-[#1a1f29]">
<?php pk_header('catalog'); ?>
<section class="pt-24 pb-2 bg-white"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
<nav class="text-xs text-gray-400 flex items-center gap-2"><a href="/index.html" class="hover:text-[#1B3A5B]">Главная</a><span>/</span><span class="text-[#1B3A5B] font-medium">Каталог</span></nav>
</div></section>

<section class="py-8 bg-white"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
<div class="badge mb-3">Каталог продукции</div>
<h1 class="text-3xl sm:text-4xl font-bold text-[#1a1f29] mb-3">Ролетные шкафы в паркинг</h1>
<p class="text-[#5b6470] mb-8 max-w-2xl">Все модели изготавливаются под ваши точные размеры. Цены указаны «от» и являются предварительными — итоговая стоимость фиксируется в смете после бесплатного замера.</p>

<?php if (!$models): ?>
<div class="bg-[#f4f6f8] rounded-xl p-8 text-center text-[#5b6470]">Каталог обновляется. Оставьте заявку — пришлём актуальный прайс. <a href="/contacts.html" class="text-[#1B3A5B] font-semibold">Связаться</a></div>
<?php else: ?>
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
<?php foreach ($models as $m):
    $ph = isset($m['photo']) && $m['photo'] !== '' ? $m['photo'] : 'assets/shkaf-zakryt.jpg';
    $isSt = pk_is_stellazh($m);
    $ttl = $isSt ? $m['name'] : ('Ролетный шкаф ' . $m['name']);
?>
<a href="/catalog/<?= $m['slug'] ?>.html" class="group block bg-white rounded-xl border border-gray-200 overflow-hidden hover:shadow-lg transition-shadow">
<img src="/<?= pk_h($ph) ?>" alt="<?= pk_h($ttl) ?> для машиноместа в паркинге" class="w-full h-48 object-cover"/>
<div class="p-5">
<?php if (!empty($m['badge'])): ?><div class="badge-steel badge mb-2"><?= pk_h($m['badge']) ?></div><?php endif; ?>
<h2 class="font-bold text-[#1a1f29] mb-1 group-hover:text-[#1B3A5B] transition-colors"><?= pk_h($m['name']) ?></h2>
<div class="text-sm text-[#5b6470] space-y-0.5 mb-3">
<div>Размер: <?= pk_h(trim(($m['width'] ?? '') . ' × ' . ($m['height'] ?? ''))) ?> мм</div>
<?php if (!empty($m['depth'])): ?><div>Глубина: <?= pk_h($m['depth']) ?> мм</div><?php endif; ?>
<?php if (!empty($m['control'])): ?><div><?= pk_h($m['control']) ?></div><?php endif; ?>
</div>
<div class="flex items-center justify-between">
<span class="text-lg font-extrabold text-[#1B3A5B]"><?= pk_h($m['price'] ?? '') ?></span>
<span class="text-sm text-[#FF6A1A] font-semibold">Подробнее →</span>
</div>
</div>
</a>
<?php endforeach; ?>
</div>
<?php endif; ?>

<div class="mt-10 bg-[#f4f6f8] rounded-xl p-6 sm:p-8">
<div class="grid lg:grid-cols-2 gap-6 lg:gap-10 items-center">
  <div>
    <p class="text-[#1a1f29] font-semibold mb-1">Нестандартный размер — не проблема</p>
    <p class="text-[#5b6470] text-sm mb-4">Изготавливаем шкафы под любой проём. Оставьте номер — перезвоним в течение 30 минут, подберём комплектацию и назовём цену.</p>
    <a href="tel:+74999645669" class="inline-flex items-center gap-2 text-[#1B3A5B] font-bold text-lg">+7 (499) 964-56-69</a>
    <p class="text-xs text-gray-400 mt-1">Пн–Пт 9:00–19:00, Сб 10:00–16:00</p>
  </div>
  <form name="lead-catalog" method="POST" data-form class="space-y-3">
    <input type="text" class="form-input" placeholder="Ваше имя" required/>
    <input type="tel" class="form-input" placeholder="+7 (___) ___-__-__" required/>
    <div class="consent-row">
      <input type="checkbox" data-consent required id="consent-catalog"/>
      <label for="consent-catalog">Я согласен(на) на обработку <a href="/privacy.html" target="_blank">персональных данных</a> и принимаю условия <a href="/consent.html" target="_blank">согласия</a>.</label>
    </div>
    <button type="submit" class="btn-accent w-full py-3 rounded-lg font-semibold text-sm cursor-pointer">Получить расчёт</button>
    <div data-success class="hidden text-center py-2 text-green-700 font-semibold text-sm bg-green-50 rounded-lg border border-green-200">Спасибо! Заявка принята, перезвоним в течение 30 минут.</div>
  </form>
</div>
</div>
</div></section>
<?php pk_footer(); ?>
<script src="/main.js"></script>
</body>
</html>
