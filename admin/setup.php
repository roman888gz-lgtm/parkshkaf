<?php
declare(strict_types=1);

require __DIR__ . '/lib.php';

// SHA-256 от одноразового токена настройки. Сам токен не хранится в репозитории.
const SETUP_TOKEN_HASH = '1a47263333053bee53c9b11371f20b5f9b4590c38bc1542508ab0b5f8ed88cd0';

admin_send_security_headers();
admin_start_session();

if (is_file(ADMIN_CONFIG_FILE) || is_file(ADMIN_SETUP_LOCK_FILE)) {
    http_response_code(403);
    exit('Настройка уже завершена.');
}

if (isset($_GET['token'])) {
    $token = (string) $_GET['token'];
    if (!hash_equals(SETUP_TOKEN_HASH, hash('sha256', $token))) {
        http_response_code(404);
        exit('Страница не найдена.');
    }
    $_SESSION['setup_authorized'] = true;
    admin_redirect('setup.php');
}

if (empty($_SESSION['setup_authorized'])) {
    http_response_code(404);
    exit('Страница не найдена.');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf()) {
        $errors[] = 'Сессия устарела. Обновите страницу и повторите попытку.';
    } else {
        $username = trim((string) ($_POST['username'] ?? 'admin'));
        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['password_confirmation'] ?? '');

        if (!preg_match('/^[A-Za-z0-9._-]{3,64}$/', $username)) {
            $errors[] = 'Логин: 3–64 символа, только латиница, цифры, точка, дефис или подчёркивание.';
        }
        if (strlen($password) < 14) {
            $errors[] = 'Пароль должен содержать не менее 14 символов.';
        }
        if (!hash_equals($password, $confirmation)) {
            $errors[] = 'Пароли не совпадают.';
        }

        if (!$errors) {
            if (!admin_write_config($username, password_hash($password, PASSWORD_DEFAULT))) {
                $errors[] = 'Не удалось сохранить настройки. Проверьте права доступа к папке admin.';
            } else {
                @file_put_contents(ADMIN_SETUP_LOCK_FILE, date(DATE_ATOM));
                unset($_SESSION['setup_authorized']);
                admin_set_flash('success', 'Администратор создан. Войдите с новым паролем.');
                admin_redirect('index.php');
            }
        }
    }
}
?><!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow,noarchive">
  <title>Первичная настройка — ПАРКШКАФ</title>
  <style>
    body{margin:0;background:#f3f6f8;color:#19212b;font:16px/1.5 system-ui,-apple-system,"Segoe UI",sans-serif}.wrap{max-width:520px;margin:7vh auto;padding:24px}.card{background:#fff;border:1px solid #dce3e8;border-radius:16px;padding:32px;box-shadow:0 12px 30px #12203312}h1{margin:0 0 8px;font-size:28px}p{color:#53606c}.note{background:#fff5dc;border-left:4px solid #d88a00;padding:12px 14px;border-radius:6px;font-size:14px}label{display:block;font-weight:600;margin:18px 0 6px}input{box-sizing:border-box;width:100%;padding:11px 12px;border:1px solid #aebbc5;border-radius:8px;font:inherit}button{margin-top:24px;background:#173a5e;color:#fff;border:0;border-radius:8px;padding:12px 18px;font:inherit;font-weight:700;cursor:pointer}.error{background:#fff0f0;color:#a10000;padding:12px 14px;border-radius:8px}.error ul{margin:0;padding-left:20px}
  </style>
</head>
<body><main class="wrap"><section class="card">
  <h1>Первичная настройка</h1>
  <p>Создайте логин и пароль для админ‑панели каталога.</p>
  <p class="note">Сохраните пароль в менеджере паролей. Одноразовая ссылка настройки станет недействительна после сохранения.</p>
  <?php if ($errors): ?><div class="error"><ul><?php foreach ($errors as $error): ?><li><?= admin_h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <form method="post" autocomplete="off">
    <input type="hidden" name="csrf_token" value="<?= admin_h(admin_csrf_token()) ?>">
    <label for="username">Логин</label><input id="username" name="username" value="<?= admin_h((string) ($_POST['username'] ?? 'admin')) ?>" required maxlength="64" autocomplete="username">
    <label for="password">Пароль</label><input id="password" type="password" name="password" required minlength="14" autocomplete="new-password">
    <label for="password_confirmation">Повторите пароль</label><input id="password_confirmation" type="password" name="password_confirmation" required minlength="14" autocomplete="new-password">
    <button type="submit">Создать администратора</button>
  </form>
</section></main></body>
</html>
