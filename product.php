<?php
require __DIR__ . '/_catalog.php';

// Совместимость со старой ссылкой админки: product.php?m=<имя> -> 301 на чистый адрес
if (isset($_GET['m']) && !isset($_GET['slug'])) {
    $m = pk_find_by_name($_GET['m']);
    if ($m) {
        header('Location: ' . PK_SITE . '/catalog/' . $m['slug'] . '.html', true, 301);
        exit;
    }
    header('Location: ' . PK_SITE . '/catalog.html', true, 301);
    exit;
}

$slug = isset($_GET['slug']) ? preg_replace('/[^a-z0-9-]/', '', $_GET['slug']) : '';
$model = $slug !== '' ? pk_find_by_slug($slug) : null;

if (!$model) {
    http_response_code(404);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="UTF-8"><title>Модель не найдена — ПАРКШКАФ</title>';
    echo '<meta name="robots" content="noindex"><link rel="stylesheet" href="/styles.css"><link rel="stylesheet" href="/assets/tailwind.css"></head><body class="bg-white">';
    pk_header();
    echo '<section class="pt-32 pb-20 text-center max-w-2xl mx-auto px-4"><h1 class="text-3xl font-bold mb-4">Модель не найдена</h1>'
       . '<p class="text-[#5b6470] mb-6">Возможно, она снята с производства. Посмотрите актуальный каталог.</p>'
       . '<a href="/catalog.html" class="btn-accent inline-flex px-5 py-3 rounded-lg font-semibold">В каталог</a></section>';
    pk_footer();
    echo '</body></html>';
    exit;
}

$name    = $model['name'];
$slug    = $model['slug'];
$url     = PK_SITE . '/catalog/' . $slug . '.html';
$isSt    = pk_is_stellazh($model);
$w       = isset($model['width']) ? $model['width'] : '';
$hgt     = isset($model['height']) ? $model['height'] : '';
$depth   = isset($model['depth']) ? $model['depth'] : '';
$shelves = isset($model['shelves']) ? $model['shelves'] : '';
$control = isset($model['control']) ? $model['control'] : '';
$price   = isset($model['price']) ? $model['price'] : '';
$priceNum= pk_price_num($price);
$photo   = isset($model['photo']) && $model['photo'] !== '' ? $model['photo'] : 'assets/shkaf-otkryt.jpg';
$badge   = isset($model['badge']) ? $model['badge'] : '';
$descr   = isset($model['description']) && trim($model['description']) !== ''
    ? $model['description']
    : ($isSt
        ? ('Металлический стеллаж ' . $name . ' для машиноместа в паркинге. Полки под шины, инструмент и сезонные вещи.')
        : ('Ролетный шкаф ' . $name . ' под ключ для машиноместа в паркинге. Стальная ролета с замком, изготовление точно под ваш размер.'));

$sizeStr = trim($w . '×' . $hgt . ($depth !== '' ? '×' . $depth : '')) . ' мм';
if ($isSt) {
    $title = 'Металлический стеллаж ' . $name . ' ' . $sizeStr . ' для паркинга — ' . $price . ' | ПАРКШКАФ';
} else {
    $title = 'Ролетный шкаф ' . $name . ' ' . $sizeStr . ' в паркинг — цена ' . $price . ' с монтажом | ПАРКШКАФ';
}
$metaDesc = mb_substr($descr . ' Цена ' . $price . ' с монтажом в Москве и МО. Бесплатный замер, гарантия 2 года.', 0, 300, 'UTF-8');

// Характеристики
$specs = array();
$specs[] = array('Размер (Ш×В)', trim($w . ' × ' . $hgt) . ' мм');
if ($depth !== '') $specs[] = array('Глубина', $depth . ' мм');
if (!$isSt) $specs[] = array('Профиль', 'Алюминий 77 мм');
if ($control !== '') $specs[] = array($isSt ? 'Тип' : 'Управление', $control);
if ($shelves !== '') $specs[] = array('Полки', $shelves);
$specs[] = array('Цвет', 'Серый / белый (RAL по выбору)');
$specs[] = array('Страна', 'Россия');
$specs[] = array('Гарантия', '2 года');

// Похожие модели (до 3 других)
$related = array();
foreach (pk_load_models() as $rm) {
    if ($rm['slug'] !== $slug) $related[] = $rm;
    if (count($related) >= 3) break;
}

// JSON-LD
$productLd = array(
    '@context' => 'https://schema.org', '@type' => 'Product',
    'name' => $name, 'sku' => $name, 'mpn' => $name,
    'brand' => array('@type' => 'Brand', 'name' => 'ПАРКШКАФ'),
    'image' => PK_SITE . '/' . $photo,
    'description' => $metaDesc, 'url' => $url,
);
if ($priceNum !== '') {
    $productLd['offers'] = array(
        '@type' => 'Offer', 'url' => $url, 'priceCurrency' => 'RUB',
        'price' => $priceNum, 'availability' => 'https://schema.org/InStock',
        'seller' => array('@type' => 'Organization', 'name' => 'ПАРКШКАФ'),
    );
}
$breadcrumbLd = array(
    '@context' => 'https://schema.org', '@type' => 'BreadcrumbList',
    'itemListElement' => array(
        array('@type' => 'ListItem', 'position' => 1, 'name' => 'Главная', 'item' => PK_SITE . '/'),
        array('@type' => 'ListItem', 'position' => 2, 'name' => 'Каталог', 'item' => PK_SITE . '/catalog.html'),
        array('@type' => 'ListItem', 'position' => 3, 'name' => $name, 'item' => $url),
    ),
);
$localLd = array(
    '@context' => 'https://schema.org', '@type' => 'LocalBusiness', 'name' => 'ПАРКШКАФ',
    'url' => PK_SITE . '/', 'telephone' => '+7 (499) 964-56-69', 'email' => 'master@parkshkaf.ru',
    'address' => array('@type' => 'PostalAddress', 'postalCode' => '141013', 'addressRegion' => 'Московская область',
        'addressLocality' => 'Мытищи', 'streetAddress' => 'ул. Стрелковая, д. 17', 'addressCountry' => 'RU'),
    'areaServed' => 'Москва и Московская область',
);
$jf = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

header('Content-Type: text/html; charset=UTF-8');
?><!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title><?= pk_h($title) ?></title>
<meta name="description" content="<?= pk_h($metaDesc) ?>"/>
<link rel="canonical" href="<?= $url ?>"/>
<meta property="og:locale" content="ru_RU"/>
<meta property="og:type" content="product"/>
<meta property="og:site_name" content="ПАРКШКАФ"/>
<meta property="og:title" content="<?= pk_h($title) ?>"/>
<meta property="og:description" content="<?= pk_h($metaDesc) ?>"/>
<meta property="og:url" content="<?= $url ?>"/>
<meta property="og:image" content="<?= PK_SITE . '/' . pk_h($photo) ?>"/>
<meta name="twitter:card" content="summary_large_image"/>
<link rel="icon" href="/favicon.svg" type="image/svg+xml"/>
<link rel="stylesheet" href="/styles.css"/>
<link rel="stylesheet" href="/assets/tailwind.css"/>
<script type="application/ld+json"><?= json_encode($productLd, $jf) ?></script>
<script type="application/ld+json"><?= json_encode($breadcrumbLd, $jf) ?></script>
<script type="application/ld+json"><?= json_encode($localLd, $jf) ?></script>
</head>
<body class="bg-white text-[#1a1f29]">
<?php pk_header('catalog'); ?>
<section class="pt-24 pb-2 bg-white"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
<nav class="text-xs text-gray-400 flex items-center gap-2">
<a href="/index.html" class="hover:text-[#1B3A5B]">Главная</a><span>/</span>
<a href="/catalog.html" class="hover:text-[#1B3A5B]">Каталог</a><span>/</span>
<span class="text-[#1B3A5B] font-medium"><?= pk_h($name) ?></span>
</nav></div></section>

<section class="py-8 bg-white"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
<div class="grid lg:grid-cols-2 gap-10 lg:gap-14">
<div>
<div class="gallery-main roller-wrap shadow-lg mb-3" style="aspect-ratio:4/3;">
<img id="main-img" src="/<?= pk_h($photo) ?>" alt="<?= pk_h($name) ?> для машиноместа в паркинге"/>
<div class="roller-shutter"></div><div class="roller-handle"></div>
</div>
<div class="grid grid-cols-4 gap-3" id="thumbs">
<div class="thumb active h-20" data-src="/assets/shkaf-otkryt.jpg"><img src="/assets/shkaf-otkryt.jpg" alt="Открытый шкаф"/></div>
<div class="thumb h-20" data-src="/assets/shkaf-zakryt.jpg"><img src="/assets/shkaf-zakryt.jpg" alt="Закрытый шкаф"/></div>
<div class="thumb h-20" data-src="/assets/shkaf-parking.jpg"><img src="/assets/shkaf-parking.jpg" alt="Шкаф в паркинге"/></div>
<div class="thumb h-20" data-src="/assets/stellazh.jpg"><img src="/assets/stellazh.jpg" alt="Стеллаж внутри"/></div>
</div>
<p class="text-xs text-gray-400 mt-3">Реальные фото с установленных объектов в паркинге</p>
</div>
<div>
<div class="flex items-center gap-2 mb-3">
<?php if ($control !== ''): ?><span class="badge-steel badge"><?= pk_h($control) ?></span><?php endif; ?>
<?php if ($badge !== ''): ?><span class="badge"><?= pk_h($badge) ?></span><?php endif; ?>
</div>
<h1 class="text-3xl sm:text-4xl font-bold text-[#1a1f29] mb-2"><?= pk_h($isSt ? $name : ('Ролетный шкаф ' . $name)) ?></h1>
<p class="text-[#5b6470] mb-6 leading-relaxed"><?= pk_h($descr) ?></p>
<div class="flex items-end gap-3 mb-2">
<span class="text-4xl font-extrabold text-[#1B3A5B]"><?= pk_h($price) ?></span>
<span class="text-sm text-gray-400 mb-1"><?= $isSt ? 'с доставкой и сборкой' : 'под ключ, с монтажом' ?></span>
</div>
<p class="text-xs text-gray-400 mb-6 leading-relaxed">Цена предварительная и зависит от размеров и комплектации. Точная стоимость фиксируется в смете и договоре после бесплатного замера.</p>
<div class="bg-[#f4f6f8] rounded-xl p-5 mb-6">
<h2 class="text-sm font-bold text-[#1a1f29] mb-3 uppercase tracking-wide">Характеристики</h2>
<div class="text-sm divide-y divide-gray-200">
<?php foreach ($specs as $s): ?>
<div class="flex justify-between py-2"><span class="text-[#5b6470]"><?= pk_h($s[0]) ?></span><span class="font-semibold"><?= pk_h($s[1]) ?></span></div>
<?php endforeach; ?>
</div></div>
<div class="flex flex-col sm:flex-row gap-3 mb-4">
<a href="tel:+74999645669" class="btn-steel inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-lg font-semibold text-sm flex-1">Позвонить</a>
<a href="https://wa.me/74999645669" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-lg font-semibold text-sm flex-1 border-2 border-[#1B3A5B] text-[#1B3A5B] hover:bg-[#1B3A5B] hover:text-white transition-colors">WhatsApp</a>
<a href="#zayavka" class="btn-accent inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-lg font-semibold text-sm flex-1">Рассчитать цену</a>
</div>
<p class="text-xs text-gray-400">Замер бесплатно · перезвоним в течение 30 минут</p>
<?php if ($related): ?>
<p class="text-xs text-gray-400 mt-3">Похожие модели:
<?php foreach ($related as $rm): ?><a href="/catalog/<?= $rm['slug'] ?>.html" class="hover:text-[#1B3A5B]"><?= pk_h($rm['name']) ?></a> <?php endforeach; ?>
· <a href="/catalog.html" class="hover:text-[#1B3A5B]">весь каталог</a></p>
<?php endif; ?>
</div>
</div>
</div></section>

<section class="py-16 bg-[#f4f6f8]"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
<div class="text-center max-w-2xl mx-auto mb-12"><div class="badge mb-3">Зачем это вам</div>
<h2 class="text-2xl sm:text-3xl font-bold text-[#1a1f29] mb-3">Знакомые проблемы — и как шкаф их закрывает</h2></div>
<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
<div class="pain-card p-6"><h3 class="font-bold mb-2">Квартира захламлена</h3><p class="text-sm text-[#5b6470]">Коляска, лыжи, инструмент занимают балкон. Вынесите сезонные вещи в шкаф и верните пространство.</p></div>
<div class="pain-card p-6"><h3 class="font-bold mb-2">Шины негде хранить</h3><p class="text-sm text-[#5b6470]">Сезонная резина катается в багажнике или сдаётся на платное хранение. В шкафу колёса рядом с машиной.</p></div>
<div class="pain-card p-6"><h3 class="font-bold mb-2">Вещи в открытом доступе</h3><p class="text-sm text-[#5b6470]">Стальная ролета с замком закрывает имущество от посторонних и от пыли.</p></div>
</div></div></section>

<section id="zayavka" class="cta-section py-16"><div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
<h2 class="text-2xl sm:text-3xl font-bold text-white mb-3">Рассчитать стоимость под ваше место</h2>
<p class="text-blue-100 mb-8">Оставьте телефон — приедем на бесплатный замер и пришлём точную цену с монтажом.</p>
<div class="bg-white rounded-2xl p-7 shadow-xl text-left">
<form name="lead-product" method="POST" data-form class="grid sm:grid-cols-2 gap-4" data-endpoint="/send.php">
<input type="text" class="form-input" placeholder="Ваше имя" required/>
<input type="tel" class="form-input" placeholder="+7 (___) ___-__-__" required/>
<input type="text" class="form-input sm:col-span-2" placeholder="Модель или размеры" data-model-field value="<?= pk_h($name) ?>"/>
<div class="consent-row sm:col-span-2"><input type="checkbox" data-consent required id="consent-product"/>
<label for="consent-product">Я согласен(на) на обработку <a href="/privacy.html" target="_blank">персональных данных</a> и принимаю условия <a href="/consent.html" target="_blank">согласия</a>.</label></div>
<button type="submit" class="btn-accent sm:col-span-2 py-3.5 rounded-lg font-semibold">Получить расчёт и бесплатный замер</button>
<div data-success class="hidden sm:col-span-2 text-center py-3 text-green-600 font-semibold bg-green-50 rounded-lg border border-green-200">Спасибо! Заявка принята, мы перезвоним в ближайшее время.</div>
</form></div></div></section>
<?php pk_footer(); ?>
<script src="/main.js"></script>
</body>
</html>
