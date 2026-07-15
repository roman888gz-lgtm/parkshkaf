<?php
declare(strict_types=1);

const ADMIN_CONFIG_FILE = __DIR__ . '/config.php';
const ADMIN_SETUP_LOCK_FILE = __DIR__ . '/setup.lock';
const ADMIN_CATALOG_FILE = __DIR__ . '/../_data/catalog.json';
const ADMIN_UPLOAD_DIR = __DIR__ . '/../assets/uploads';

function admin_is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function admin_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_name('parkshkaf_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/admin/',
        'secure' => admin_is_https(),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

function admin_send_security_headers(): void
{
    header('Cache-Control: no-store, max-age=0');
    header('Pragma: no-cache');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; form-action 'self'; base-uri 'self'; frame-ancestors 'none'");
}

function admin_h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function admin_config(): ?array
{
    if (!is_file(ADMIN_CONFIG_FILE)) {
        return null;
    }

    $config = require ADMIN_CONFIG_FILE;
    if (!is_array($config) || empty($config['username']) || empty($config['password_hash'])) {
        return null;
    }

    return $config;
}

function admin_write_config(string $username, string $passwordHash): bool
{
    $content = "<?php\ndeclare(strict_types=1);\n\nreturn " . var_export([
        'username' => $username,
        'password_hash' => $passwordHash,
    ], true) . ";\n";
    $temporary = tempnam(__DIR__, 'config-');
    if ($temporary === false) {
        return false;
    }

    try {
        if (file_put_contents($temporary, $content, LOCK_EX) === false) {
            return false;
        }
        @chmod($temporary, 0640);
        return rename($temporary, ADMIN_CONFIG_FILE);
    } finally {
        if (is_file($temporary)) {
            @unlink($temporary);
        }
    }
}

function admin_csrf_token(): string
{
    admin_start_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function admin_verify_csrf(): bool
{
    $submitted = (string) ($_POST['csrf_token'] ?? '');
    $stored = (string) ($_SESSION['csrf_token'] ?? '');
    return $submitted !== '' && $stored !== '' && hash_equals($stored, $submitted);
}

function admin_set_flash(string $type, string $message): void
{
    admin_start_session();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function admin_take_flash(): ?array
{
    admin_start_session();
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

function admin_redirect(string $location = 'index.php'): never
{
    header('Location: ' . $location, true, 303);
    exit;
}

function admin_read_catalog(): array
{
    $json = @file_get_contents(ADMIN_CATALOG_FILE);
    if ($json === false) {
        throw new RuntimeException('Не удалось прочитать каталог.');
    }

    $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    $models = $decoded['models'] ?? null;
    if (!is_array($models)) {
        throw new RuntimeException('Файл каталога имеет неверный формат.');
    }

    return array_values(array_filter($models, 'is_array'));
}

function admin_write_catalog(array $models): bool
{
    $payload = json_encode(
        ['models' => array_values($models)],
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
    ) . PHP_EOL;

    $directory = dirname(ADMIN_CATALOG_FILE);
    $temporary = tempnam($directory, 'catalog-');
    if ($temporary === false) {
        return false;
    }

    try {
        if (file_put_contents($temporary, $payload, LOCK_EX) === false) {
            return false;
        }
        @chmod($temporary, 0644);
        return rename($temporary, ADMIN_CATALOG_FILE);
    } finally {
        if (is_file($temporary)) {
            @unlink($temporary);
        }
    }
}

function admin_text(string $field, int $maxLength = 300): string
{
    $rawValue = $_POST[$field] ?? '';
    if (!is_string($rawValue)) {
        return '';
    }
    $value = trim($rawValue);
    $value = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value) ?? '';
    $value = strip_tags($value);
    return strlen($value) <= $maxLength ? $value : '';
}

function admin_photo_path(string $value): ?string
{
    $value = ltrim(trim($value), '/');
    if ($value === '') {
        return '';
    }

    return preg_match('#^assets/(?:[A-Za-z0-9][A-Za-z0-9._/-]*)$#', $value) ? $value : null;
}

function admin_handle_image_upload(array &$errors): ?string
{
    if (!isset($_FILES['photo_upload']) || ($_FILES['photo_upload']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES['photo_upload'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $errors[] = 'Не удалось загрузить изображение.';
        return null;
    }
    if (!is_uploaded_file($file['tmp_name']) || (int) $file['size'] > 5 * 1024 * 1024) {
        $errors[] = 'Изображение должно быть загружено через форму и весить не более 5 МБ.';
        return null;
    }

    $image = @getimagesize($file['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];
    $mime = is_array($image) ? ($image['mime'] ?? '') : '';
    if (!isset($extensions[$mime])) {
        $errors[] = 'Поддерживаются только JPG, PNG, WEBP и GIF.';
        return null;
    }

    if (!is_dir(ADMIN_UPLOAD_DIR) && !mkdir(ADMIN_UPLOAD_DIR, 0755, true) && !is_dir(ADMIN_UPLOAD_DIR)) {
        $errors[] = 'Не удалось создать папку для изображений.';
        return null;
    }

    try {
        $filename = 'product-' . date('Ymd-His') . '-' . bin2hex(random_bytes(5)) . '.' . $extensions[$mime];
    } catch (Throwable) {
        $errors[] = 'Не удалось подготовить имя файла изображения.';
        return null;
    }

    $target = ADMIN_UPLOAD_DIR . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        $errors[] = 'Не удалось сохранить изображение на сервере.';
        return null;
    }
    @chmod($target, 0644);
    return 'assets/uploads/' . $filename;
}

function admin_model_from_request(array $models, ?int $editingIndex, array &$errors): array
{
    $model = [
        'name' => admin_text('name', 100),
        'title' => admin_text('title', 160),
        'price' => admin_text('price', 80),
        'width' => admin_text('width', 30),
        'height' => admin_text('height', 30),
        'depth' => admin_text('depth', 30),
        'shelves' => admin_text('shelves', 80),
        'control' => admin_text('control', 100),
        'badge' => admin_text('badge', 60),
        'photo' => admin_text('photo', 200),
        'description' => admin_text('description', 1500),
    ];

    if ($model['name'] === '') {
        $errors[] = 'Укажите название модели.';
    }
    if ($model['price'] === '') {
        $errors[] = 'Укажите цену.';
    }
    if ($model['width'] === '' || $model['height'] === '' || $model['depth'] === '') {
        $errors[] = 'Укажите ширину, высоту и глубину.';
    }
    if ($model['control'] === '') {
        $errors[] = 'Укажите тип управления.';
    }

    foreach ($models as $index => $existing) {
        if ($index !== $editingIndex && isset($existing['name']) && $existing['name'] === $model['name']) {
            $errors[] = 'Модель с таким названием уже есть в каталоге.';
            break;
        }
    }

    $uploadedPath = admin_handle_image_upload($errors);
    if ($uploadedPath !== null) {
        $model['photo'] = $uploadedPath;
    }
    $photo = admin_photo_path($model['photo']);
    if ($photo === null) {
        $errors[] = 'Путь к фото должен начинаться с assets/.';
    } elseif ($photo === '') {
        $model['photo'] = 'assets/shkaf-zakryt.jpg';
    } else {
        $model['photo'] = $photo;
        if (!is_file(__DIR__ . '/../' . $photo)) {
            $errors[] = 'Указанный файл изображения не найден. Загрузите фото или проверьте путь.';
        }
    }

    return $model;
}

function admin_excerpt(string $value, int $limit = 110): string
{
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($value, 0, $limit, '…', 'UTF-8');
    }
    return strlen($value) > $limit ? substr($value, 0, $limit) . '…' : $value;
}
