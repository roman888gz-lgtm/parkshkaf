<?php
declare(strict_types=1);

require __DIR__ . '/lib.php';

admin_send_security_headers();
admin_start_session();
$config = admin_config();
if ($config === null) {
    admin_redirect('setup.php');
}

if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    admin_start_session();
    admin_set_flash('success', 'Вы вышли из админ‑панели.');
    admin_redirect('index.php');
}

$loginError = '';
if (empty($_SESSION['admin_username'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
        if (!admin_verify_csrf()) {
            $loginError = 'Сессия устарела. Обновите страницу и повторите попытку.';
        } else {
            $username = trim((string) ($_POST['username'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $allowed = hash_equals((string) $config['username'], $username)
                && password_verify($password, (string) $config['password_hash']);
            if ($allowed) {
                session_regenerate_id(true);
                $_SESSION['admin_username'] = $config['username'];
                unset($_SESSION['login_failures']);
                admin_redirect('index.php');
            }
            $_SESSION['login_failures'] = min(5, (int) ($_SESSION['login_failures'] ?? 0) + 1);
            usleep(300000 * (int) $_SESSION['login_failures']);
            $loginError = 'Неверный логин или пароль.';
        }
    }
    ?><!doctype html>
    <html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow,noarchive"><title>Вход — ПАРКШКАФ</title>
    <style>body{margin:0;background:#f3f6f8;color:#19212b;font:16px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif}.wrap{max-width:430px;margin:12vh auto;padding:24px}.card{background:#fff;border:1px solid #dce3e8;border-radius:16px;padding:32px;box-shadow:0 12px 30px #12203312}h1{margin:0 0 6px;font-size:28px}p{color:#53606c}label{display:block;font-weight:600;margin:18px 0 6px}input{box-sizing:border-box;width:100%;padding:11px 12px;border:1px solid #aebbc5;border-radius:8px;font:inherit}button{margin-top:24px;background:#173a5e;color:#fff;border:0;border-radius:8px;padding:12px 18px;font:inherit;font-weight:700;cursor:pointer}.error{background:#fff0f0;color:#a10000;padding:12px 14px;border-radius:8px}</style>
    </head><body><main class="wrap"><section class="card"><h1>Админ‑панель</h1><p>Управление каталогом ПАРКШКАФ.</p><?php if ($loginError): ?><div class="error"><?= admin_h($loginError) ?></div><?php endif; ?>
    <form method="post" autocomplete="on"><input type="hidden" name="action" value="login"><input type="hidden" name="csrf_token" value="<?= admin_h(admin_csrf_token()) ?>"><label for="username">Логин</label><input id="username" name="username" required autocomplete="username"><label for="password">Пароль</label><input id="password" type="password" name="password" required autocomplete="current-password"><button type="submit">Войти</button></form></section></main></body></html>
    <?php
    exit;
}

if (!hash_equals((string) $config['username'], (string) $_SESSION['admin_username'])) {
    $_SESSION = [];
    session_destroy();
    admin_redirect('index.php');
}

$errors = [];
$editingIndex = null;
$editing = null;
try {
    $models = admin_read_catalog();
} catch (Throwable $exception) {
    $models = [];
    $errors[] = 'Не удалось открыть каталог: ' . $exception->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') !== 'login') {
    if (!admin_verify_csrf()) {
        $errors[] = 'Сессия устарела. Обновите страницу и повторите попытку.';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $index = filter_var($_POST['index'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

        if ($action === 'save') {
            $editingIndex = $index === false ? null : $index;
            if ($editingIndex !== null && !array_key_exists($editingIndex, $models)) {
                $errors[] = 'Товар для редактирования не найден.';
            }
            $editing = admin_model_from_request($models, $editingIndex, $errors);
            if (!$errors) {
                if ($editingIndex === null) {
                    $models[] = $editing;
                } else {
                    $models[$editingIndex] = $editing;
                }
                if (admin_write_catalog($models)) {
                    admin_set_flash('success', 'Каталог сохранён. Изменения уже видны на витрине.');
                    admin_redirect('index.php');
                }
                $errors[] = 'Не удалось сохранить каталог. Проверьте права PHP на _data/catalog.json.';
            }
        }

        if ($action === 'delete') {
            if ($index === false || !array_key_exists($index, $models)) {
                $errors[] = 'Товар для удаления не найден.';
            } else {
                array_splice($models, $index, 1);
                if (admin_write_catalog($models)) {
                    admin_set_flash('success', 'Товар удалён из каталога. Файл изображения оставлен на сервере.');
                    admin_redirect('index.php');
                }
                $errors[] = 'Не удалось сохранить каталог. Проверьте права PHP на _data/catalog.json.';
            }
        }

        if ($action === 'change_password') {
            $currentPassword = (string) ($_POST['current_password'] ?? '');
            $newPassword = (string) ($_POST['new_password'] ?? '');
            $confirmation = (string) ($_POST['password_confirmation'] ?? '');
            if (!password_verify($currentPassword, (string) $config['password_hash'])) {
                $errors[] = 'Текущий пароль указан неверно.';
            }
            if (strlen($newPassword) < 14) {
                $errors[] = 'Новый пароль должен содержать не менее 14 символов.';
            }
            if (!hash_equals($newPassword, $confirmation)) {
                $errors[] = 'Новые пароли не совпадают.';
            }
            if (!$errors) {
                if (admin_write_config((string) $config['username'], password_hash($newPassword, PASSWORD_DEFAULT))) {
                    admin_set_flash('success', 'Пароль изменён.');
                    admin_redirect('index.php');
                }
                $errors[] = 'Не удалось сохранить новый пароль. Проверьте права PHP на папку admin.';
            }
        }
    }
}

if ($editing === null && isset($_GET['edit'])) {
    $requestedIndex = filter_var($_GET['edit'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    if ($requestedIndex !== false && array_key_exists($requestedIndex, $models)) {
        $editingIndex = $requestedIndex;
        $editing = $models[$requestedIndex];
    } elseif ($_GET['edit'] === 'new') {
        $editing = [
            'name' => '', 'title' => '', 'price' => '', 'width' => '', 'height' => '', 'depth' => '',
            'shelves' => '', 'control' => 'Ручное', 'badge' => '', 'photo' => 'assets/shkaf-zakryt.jpg', 'photos' => [], 'video' => '', 'description' => '',
        ];
    }
}

$flash = admin_take_flash();
?><!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow,noarchive">
  <title>Каталог — админ‑панель ПАРКШКАФ</title>
  <style>
    :root{--ink:#17212b;--muted:#647281;--line:#dbe3e9;--navy:#173a5e;--red:#a12323;--bg:#f3f6f8;--green:#176a3a}*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:15px/1.45 system-ui,-apple-system,"Segoe UI",sans-serif}a{color:var(--navy)}.header{background:#fff;border-bottom:1px solid var(--line)}.header-in,.container{max-width:1200px;margin:auto;padding:18px 24px}.header-in{display:flex;gap:16px;align-items:center;justify-content:space-between}.brand{font-weight:800;font-size:20px}.sub{display:block;color:var(--muted);font-size:13px;font-weight:500}.actions{display:flex;gap:10px;align-items:center;flex-wrap:wrap}.button,button{display:inline-block;border:0;border-radius:8px;padding:10px 14px;background:var(--navy);color:#fff;font:inherit;font-weight:700;text-decoration:none;cursor:pointer}.button.secondary{background:#fff;color:var(--navy);border:1px solid #9aacbb}.button.danger{background:#fff1f1;color:var(--red);border:1px solid #e9b8b8}.container{padding-top:28px;padding-bottom:48px}.notice,.errors{border-radius:9px;padding:12px 15px;margin-bottom:18px}.notice.success{background:#e9f8ef;color:var(--green)}.errors{background:#fff0f0;color:#961919}.errors ul{margin:0;padding-left:20px}.card{background:#fff;border:1px solid var(--line);border-radius:14px;padding:22px;margin-bottom:22px;box-shadow:0 5px 16px #12203308}.card h1,.card h2{margin:0 0 8px}.card p{color:var(--muted)}.table-wrap{overflow:auto}table{width:100%;border-collapse:collapse;min-width:850px}th,td{padding:12px 10px;border-bottom:1px solid var(--line);text-align:left;vertical-align:top}th{font-size:12px;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}.product-image{width:64px;height:48px;object-fit:cover;border-radius:6px;background:#e9eef2}.small{font-size:13px;color:var(--muted)}.row-actions{display:flex;gap:8px;align-items:center}.inline{display:inline}.text-button{border:0;background:none;padding:0;color:var(--navy);font:inherit;font-weight:700;cursor:pointer}.text-button.danger{color:var(--red)}.form-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.field{display:flex;flex-direction:column;gap:5px}.field.full{grid-column:1/-1}label{font-weight:700;font-size:14px}input,textarea{width:100%;border:1px solid #aebbc5;border-radius:8px;padding:10px 11px;font:inherit;background:#fff}textarea{min-height:110px;resize:vertical}.hint{margin:4px 0 0;color:var(--muted);font-size:12px}.form-actions{display:flex;gap:10px;margin-top:18px;align-items:center}.topline{display:flex;justify-content:space-between;gap:16px;align-items:center;margin-bottom:18px}.credentials{margin-top:28px;padding-top:22px;border-top:1px solid var(--line)}@media(max-width:760px){.header-in,.container{padding-left:16px;padding-right:16px}.header-in,.topline{align-items:flex-start;flex-direction:column}.form-grid{grid-template-columns:1fr}.field.full{grid-column:auto}}
  </style>
</head>
<body>
<header class="header"><div class="header-in"><div class="brand">ПАРКШКАФ <span class="sub">Админ‑панель каталога</span></div><nav class="actions"><a class="button secondary" href="../catalog.html" target="_blank" rel="noopener">Открыть каталог</a><a class="button secondary" href="?password=1">Сменить пароль</a><a class="button secondary" href="?logout=1">Выйти</a></nav></div></header>
<main class="container">
  <?php if ($flash): ?><div class="notice <?= admin_h((string) $flash['type']) ?>"><?= admin_h((string) $flash['message']) ?></div><?php endif; ?>
  <?php if ($errors): ?><div class="errors"><ul><?php foreach ($errors as $error): ?><li><?= admin_h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

  <?php if ($editing !== null): ?>
    <section class="card">
      <div class="topline"><div><h1><?= $editingIndex === null ? 'Новый товар' : 'Редактирование товара' ?></h1><p>Изменения сразу обновят карточки в каталоге и страницу товара.</p></div><a class="button secondary" href="index.php">К списку</a></div>
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="action" value="save"><input type="hidden" name="csrf_token" value="<?= admin_h(admin_csrf_token()) ?>"><?php if ($editingIndex !== null): ?><input type="hidden" name="index" value="<?= $editingIndex ?>"><?php endif; ?>
        <div class="form-grid">
          <div class="field"><label for="name">Название модели *</label><input id="name" name="name" value="<?= admin_h($editing['name'] ?? '') ?>" maxlength="100" required></div>
          <div class="field"><label for="title">Заголовок страницы</label><input id="title" name="title" value="<?= admin_h($editing['title'] ?? '') ?>" maxlength="160"><span class="hint">Необязательно. По умолчанию: «Ролетный шкаф [модель]».</span></div>
          <div class="field"><label for="price">Цена *</label><input id="price" name="price" value="<?= admin_h($editing['price'] ?? '') ?>" maxlength="80" required placeholder="от 95 000 ₽"></div>
          <div class="field"><label for="width">Ширина, мм *</label><input id="width" name="width" value="<?= admin_h($editing['width'] ?? '') ?>" maxlength="30" required></div>
          <div class="field"><label for="height">Высота, мм *</label><input id="height" name="height" value="<?= admin_h($editing['height'] ?? '') ?>" maxlength="30" required></div>
          <div class="field"><label for="depth">Глубина, мм *</label><input id="depth" name="depth" value="<?= admin_h($editing['depth'] ?? '') ?>" maxlength="30" required></div>
          <div class="field"><label for="shelves">Полки</label><input id="shelves" name="shelves" value="<?= admin_h($editing['shelves'] ?? '') ?>" maxlength="80"></div>
          <div class="field"><label for="control">Управление *</label><input id="control" name="control" value="<?= admin_h($editing['control'] ?? '') ?>" maxlength="100" required></div>
          <div class="field"><label for="badge">Бейдж</label><input id="badge" name="badge" value="<?= admin_h($editing['badge'] ?? '') ?>" maxlength="60" placeholder="Например: Популярный"></div>
          <div class="field full"><label for="photo">Основное фото</label><input id="photo" name="photo" value="<?= admin_h($editing['photo'] ?? '') ?>" maxlength="200" placeholder="assets/shkaf-zakryt.jpg"><span class="hint">Показывается в карточке каталога и первым в галерее. Укажите существующий файл из assets/ или загрузите его ниже.</span></div>
          <div class="field full"><label for="photo_upload">Загрузить основное фото</label><input id="photo_upload" type="file" name="photo_upload" accept="image/jpeg,image/png,image/webp,image/gif"><span class="hint">JPG, PNG, WEBP или GIF; до 5 МБ. Файл сохранится в assets/uploads/.</span></div>
          <div class="field full"><label for="gallery_photos">Дополнительные фото</label><textarea id="gallery_photos" name="gallery_photos" maxlength="3000" placeholder="assets/uploads/photo-2.jpg&#10;assets/uploads/photo-3.jpg"><?= admin_h(implode(PHP_EOL, admin_model_extra_gallery_photos($editing))) ?></textarea><span class="hint">По одному пути на строке. Основное фото указывать здесь не нужно. Всего — до 12 фотографий, включая основную.</span></div>
          <div class="field full"><label for="gallery_upload">Загрузить дополнительные фото</label><input id="gallery_upload" type="file" name="gallery_upload[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple><span class="hint">Можно выбрать сразу несколько JPG, PNG, WEBP или GIF. До 5 МБ каждый; вместе с основным фото — до 12.</span></div>
          <div class="field full"><label for="video">Видео товара</label><input id="video" name="video" value="<?= admin_h($editing['video'] ?? '') ?>" maxlength="200" placeholder="assets/uploads/product-video.mp4"><span class="hint">Одно локально размещённое видео MP4 или WebM. Ссылка на YouTube и другие внешние сервисы не используется.</span></div>
          <div class="field full"><label for="video_upload">Загрузить видео</label><input id="video_upload" type="file" name="video_upload" accept="video/mp4,video/webm"><span class="hint">MP4 или WebM, до 50 МБ. Новый файл заменит указанное выше видео.</span><?php if (!empty($editing['video'])): ?><label class="hint"><input type="checkbox" name="remove_video" value="1"> Удалить видео из карточки</label><?php endif; ?></div>
          <div class="field full"><label for="description">Описание для страницы товара</label><textarea id="description" name="description" maxlength="1500" placeholder="Краткое описание модели и её назначения."><?= admin_h($editing['description'] ?? '') ?></textarea></div>
        </div>
        <div class="form-actions"><button type="submit">Сохранить товар</button><a class="button secondary" href="index.php">Отмена</a></div>
      </form>
    </section>
  <?php elseif (isset($_GET['password'])): ?>
    <section class="card" style="max-width:620px"><div class="topline"><div><h1>Смена пароля</h1><p>Используйте пароль длиной не менее 14 символов.</p></div><a class="button secondary" href="index.php">К каталогу</a></div>
      <form method="post"><input type="hidden" name="action" value="change_password"><input type="hidden" name="csrf_token" value="<?= admin_h(admin_csrf_token()) ?>">
        <div class="form-grid"><div class="field full"><label for="current_password">Текущий пароль</label><input id="current_password" type="password" name="current_password" required autocomplete="current-password"></div><div class="field"><label for="new_password">Новый пароль</label><input id="new_password" type="password" name="new_password" required minlength="14" autocomplete="new-password"></div><div class="field"><label for="password_confirmation">Повторите пароль</label><input id="password_confirmation" type="password" name="password_confirmation" required minlength="14" autocomplete="new-password"></div></div><div class="form-actions"><button type="submit">Сохранить пароль</button></div>
      </form>
    </section>
  <?php else: ?>
    <section class="card"><div class="topline"><div><h1>Товары каталога</h1><p>Всего товаров: <?= count($models) ?>. Публикация происходит сразу после сохранения.</p></div><a class="button" href="?edit=new">Добавить товар</a></div>
      <div class="table-wrap"><table><thead><tr><th>Фото</th><th>Модель</th><th>Цена</th><th>Размеры</th><th>Управление</th><th>Действия</th></tr></thead><tbody>
      <?php foreach ($models as $index => $model): $name = (string) ($model['name'] ?? ''); ?>
        <tr><td><img class="product-image" src="../<?= admin_h((string) ($model['photo'] ?? 'assets/shkaf-zakryt.jpg')) ?>" alt=""></td><td><strong><?= admin_h($name) ?></strong><?php if (!empty($model['badge'])): ?><div class="small"><?= admin_h((string) $model['badge']) ?></div><?php endif; ?><div class="small">Фото: <?= count(admin_model_gallery_photos($model)) ?><?= !empty($model['video']) ? ' · Видео' : '' ?></div><?php if (!empty($model['description'])): ?><div class="small"><?= admin_h(admin_excerpt((string) $model['description'])) ?></div><?php endif; ?></td><td><?= admin_h((string) ($model['price'] ?? '')) ?></td><td><?= admin_h((string) ($model['width'] ?? '')) ?> × <?= admin_h((string) ($model['height'] ?? '')) ?> × <?= admin_h((string) ($model['depth'] ?? '')) ?> мм</td><td><?= admin_h((string) ($model['control'] ?? '')) ?></td><td><div class="row-actions"><a href="?edit=<?= $index ?>">Изменить</a><a href="../product.html?m=<?= rawurlencode($name) ?>" target="_blank" rel="noopener">Страница</a><form method="post" class="inline"><input type="hidden" name="action" value="delete"><input type="hidden" name="index" value="<?= $index ?>"><input type="hidden" name="csrf_token" value="<?= admin_h(admin_csrf_token()) ?>"><button class="text-button danger" type="submit">Удалить</button></form></div></td></tr>
      <?php endforeach; ?>
      </tbody></table></div>
    </section>
    <section class="card credentials"><h2>Безопасность</h2><p>Пароль хранится на сервере только в виде криптографического хеша. Не передавайте адрес админ‑панели и учётные данные третьим лицам.</p></section>
  <?php endif; ?>
</main>
</body></html>
