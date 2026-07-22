<?php
// Общая библиотека каталога parkshkaf.ru. Читает данные из _data/catalog.json
// (тот же файл, который редактирует админка). Не хранит данные сама.

const PK_SITE = 'https://parkshkaf.ru';
const PK_CATALOG_FILE = __DIR__ . '/_data/catalog.json';

// Транслитерация названия модели в адрес: ПШ-2018А -> psh-2018a
function pk_slug($name) {
    $map = array(
        'а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'e','ж'=>'zh',
        'з'=>'z','и'=>'i','й'=>'y','к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o',
        'п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u','ф'=>'f','х'=>'h','ц'=>'c',
        'ч'=>'ch','ш'=>'sh','щ'=>'shch','ъ'=>'','ы'=>'y','ь'=>'','э'=>'e',
        'ю'=>'yu','я'=>'ya'
    );
    $name = mb_strtolower(trim($name), 'UTF-8');
    $out = '';
    $len = mb_strlen($name, 'UTF-8');
    for ($i = 0; $i < $len; $i++) {
        $ch = mb_substr($name, $i, 1, 'UTF-8');
        if (isset($map[$ch])) {
            $out .= $map[$ch];
        } elseif (preg_match('/[a-z0-9]/', $ch)) {
            $out .= $ch;
        } else {
            $out .= '-';
        }
    }
    $out = preg_replace('/-+/', '-', $out);
    return trim($out, '-');
}

// Экранирование для HTML
function pk_h($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// Загрузка моделей из файла админки. Пропускает записи с пустым именем.
function pk_load_models() {
    if (!is_file(PK_CATALOG_FILE)) return array();
    $json = @file_get_contents(PK_CATALOG_FILE);
    if ($json === false) return array();
    $data = json_decode($json, true);
    if (!is_array($data) || !isset($data['models']) || !is_array($data['models'])) return array();
    $models = array();
    foreach ($data['models'] as $m) {
        if (!isset($m['name']) || trim($m['name']) === '' || trim($m['name']) === 'ПШ-') continue;
        $m['slug'] = pk_slug($m['name']);
        $models[] = $m;
    }
    return $models;
}

function pk_find_by_slug($slug) {
    foreach (pk_load_models() as $m) {
        if ($m['slug'] === $slug) return $m;
    }
    return null;
}

function pk_find_by_name($name) {
    foreach (pk_load_models() as $m) {
        if ($m['name'] === $name) return $m;
    }
    return null;
}

// Тип изделия по названию: стеллаж или шкаф
function pk_is_stellazh($m) {
    return (mb_stripos($m['name'], 'СТ', 0, 'UTF-8') === 0)
        || (isset($m['control']) && mb_stripos($m['control'], 'стеллаж', 0, 'UTF-8') !== false);
}

// Числовая цена из строки "от 103 000 ₽" -> 103000
function pk_price_num($price) {
    $digits = preg_replace('/[^0-9]/', '', (string)$price);
    return $digits === '' ? '' : (string)(int)$digits;
}

function pk_header($active = '') {
    $nav = array(
        'index'   => array('/index.html', 'Главная'),
        'catalog' => array('/catalog.html', 'Каталог'),
        'about'   => array('/about.html', 'О компании'),
        'delivery'=> array('/delivery.html', 'Монтаж'),
        'articles'=> array('/articles/', 'Статьи'),
        'contacts'=> array('/contacts.html', 'Контакты'),
    );
    echo '<header class="fixed top-0 left-0 right-0 z-50 bg-white/95 backdrop-blur-sm border-b border-gray-200">'
       . '<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8"><div class="flex items-center justify-between h-16">'
       . '<a href="/index.html" class="flex items-center gap-2.5 text-[#1a1f29] font-bold text-xl tracking-tight">'
       . '<svg class="w-8 h-8 text-[#1B3A5B] flex-shrink-0" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="26" height="25" rx="2"/><path d="M3 11h26" stroke-linecap="round"/><path d="M11 11v18" stroke-linecap="round"/><path d="M15 17h9M15 21h9M15 25h6" stroke-linecap="round"/><circle cx="7" cy="7.5" r="1.3" fill="currentColor" stroke="none"/><circle cx="25" cy="7.5" r="1.3" fill="currentColor" stroke="none"/></svg> ПАРКШКАФ</a>'
       . '<nav class="hidden md:flex items-center gap-7">';
    foreach ($nav as $key => $item) {
        $cls = ($key === $active)
            ? 'text-[#1B3A5B] text-sm font-semibold'
            : 'text-gray-500 hover:text-[#1a1f29] text-sm font-medium transition-colors duration-200';
        echo '<a href="' . $item[0] . '" class="' . $cls . '">' . $item[1] . '</a>';
    }
    echo '</nav>'
       . '<a href="/contacts.html" class="btn-accent hidden sm:inline-flex items-center px-4 py-2 rounded-lg text-sm font-semibold cursor-pointer">Бесплатный замер</a>'
       . '</div></div></header>';
}

function pk_footer() {
    echo '<footer class="bg-[#102A42] border-t border-[#1B3A5B]"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">'
       . '<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">'
       . '<div><a href="/index.html" class="flex items-center gap-2 text-white font-bold text-lg mb-3"><svg class="w-6 h-6 text-[#FF6A1A]" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="26" height="25" rx="2"/><path d="M3 11h26"/><path d="M11 11v18"/><path d="M14 17h9M14 21h9M14 25h6" stroke-linecap="round"/></svg> ПАРКШКАФ</a>'
       . '<p class="text-gray-400 text-sm leading-relaxed">Ролетные шкафы для машиномест в паркинге. Производство и монтаж под ключ.</p></div>'
       . '<div><h4 class="text-white font-semibold mb-4 text-xs uppercase tracking-widest">Навигация</h4><ul class="space-y-2">'
       . '<li><a href="/index.html" class="text-gray-400 hover:text-white text-sm transition-colors">Главная</a></li>'
       . '<li><a href="/catalog.html" class="text-gray-400 hover:text-white text-sm transition-colors">Каталог</a></li>'
       . '<li><a href="/about.html" class="text-gray-400 hover:text-white text-sm transition-colors">О компании</a></li>'
       . '<li><a href="/delivery.html" class="text-gray-400 hover:text-white text-sm transition-colors">Монтаж и доставка</a></li>'
       . '<li><a href="/articles/" class="text-gray-400 hover:text-white text-sm transition-colors">Статьи</a></li>'
       . '<li><a href="/contacts.html" class="text-gray-400 hover:text-white text-sm transition-colors">Контакты</a></li>'
       . '</ul></div>'
       . '<div><h4 class="text-white font-semibold mb-4 text-xs uppercase tracking-widest">Контакты</h4><ul class="space-y-3 text-gray-400 text-sm">'
       . '<li>+7 (499) 964-56-69<br/>+7 (977) 769-46-60</li><li>master@parkshkaf.ru</li><li>Пн–Пт: 9:00–19:00<br/>Сб: 10:00–16:00</li></ul></div>'
       . '<div><h4 class="text-white font-semibold mb-4 text-xs uppercase tracking-widest">Мессенджеры</h4>'
       . '<a href="https://wa.me/74999645669" target="_blank" rel="noopener" class="inline-flex items-center gap-2.5 px-3 py-2.5 bg-[#1B3A5B] border border-[#2d5277] rounded-lg text-sm text-gray-200 hover:border-[#FF6A1A] hover:text-white transition-colors">WhatsApp</a></div>'
       . '</div>'
       . '<div class="border-t border-[#1B3A5B] mt-10 pt-6"><div class="flex flex-wrap gap-x-5 gap-y-2 mb-4">'
       . '<a href="/privacy.html" class="text-gray-400 hover:text-white text-xs">Политика обработки ПДн</a>'
       . '<a href="/consent.html" class="text-gray-400 hover:text-white text-xs">Согласие на обработку</a>'
       . '<a href="/cookie.html" class="text-gray-400 hover:text-white text-xs">Политика cookie</a>'
       . '<a href="/offer.html" class="text-gray-400 hover:text-white text-xs">Публичная оферта</a>'
       . '<a href="/returns.html" class="text-gray-400 hover:text-white text-xs">Возврат и обмен</a></div>'
       . '<p class="text-gray-500 text-xs leading-relaxed mb-1">ИП Харченко Артем Викторович · ИНН 771596385708 · ОГРНИП 324508100247102</p>'
       . '<p class="text-gray-500 text-xs leading-relaxed">Адрес: 141013, Московская область, г. Мытищи, ул. Стрелковая, д. 17 · E-mail: master@parkshkaf.ru</p>'
       . '<p class="text-gray-500 text-xs mt-4">© 2026 ПАРКШКАФ. Все права защищены.</p></div></div></footer>';
}
