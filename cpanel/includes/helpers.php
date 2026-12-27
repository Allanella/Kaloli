<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!hash_equals(csrf_token(), (string) $token)) {
        http_response_code(400);
        exit('Invalid security token. Please go back and try again.');
    }
}

function setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (db()->query('SELECT setting_key, setting_value FROM settings') as $row) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
    }
    return $cache[$key] ?? $default;
}

function money(float|int|string $amount): string
{
    return number_format((float) $amount, 0) . '/=';
}

function student_name(array $student): string
{
    return trim($student['last_name'] . ' ' . $student['first_name'] . ' ' . ($student['other_names'] ?? ''));
}

function current_year_id(): int
{
    $id = db()->query('SELECT id FROM academic_years WHERE is_current = 1 LIMIT 1')->fetchColumn();
    return (int) $id;
}

function current_term_id(): int
{
    $id = db()->query('SELECT id FROM terms WHERE is_current = 1 LIMIT 1')->fetchColumn();
    return (int) $id;
}

function grade_for(string $level, float $score): array
{
    $stmt = db()->prepare('SELECT grade, remark, points FROM grade_scales WHERE level = ? AND ? BETWEEN min_score AND max_score LIMIT 1');
    $stmt->execute([$level, $score]);
    return $stmt->fetch() ?: ['grade' => '-', 'remark' => '', 'points' => null];
}

function audit(string $action, string $details = ''): void
{
    $stmt = db()->prepare('INSERT INTO audit_log (user_id, action, details) VALUES (?, ?, ?)');
    $stmt->execute([$_SESSION['user']['id'] ?? null, $action, $details]);
}

function save_upload(array $file, string $folder, array $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'mp4']): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The file could not be uploaded.');
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) {
        throw new RuntimeException('That file type is not allowed.');
    }
    if (($file['size'] ?? 0) > 12 * 1024 * 1024) {
        throw new RuntimeException('Please upload a file smaller than 12 MB.');
    }

    $dir = dirname(__DIR__) . '/uploads/' . $folder;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $name = date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = $dir . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('The uploaded file could not be saved.');
    }

    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && function_exists('imagecreatetruecolor')) {
        compress_image($dest, $ext);
        make_thumb($dest, $dir . '/thumbs', pathinfo($name, PATHINFO_FILENAME) . '.jpg');
    }

    return 'uploads/' . $folder . '/' . $name;
}

function compress_image(string $path, string $ext): void
{
    $src = match ($ext) {
        'png' => @imagecreatefrompng($path),
        'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
        default => @imagecreatefromjpeg($path),
    };
    if (!$src) {
        return;
    }
    $width = imagesx($src);
    $height = imagesy($src);
    $max = 1400;
    if ($width > $max) {
        $newHeight = (int) round($height * ($max / $width));
        $dst = imagecreatetruecolor($max, $newHeight);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $max, $newHeight, $width, $height);
        imagedestroy($src);
        $src = $dst;
    }
    imagejpeg($src, preg_replace('/\.(png|webp)$/i', '.jpg', $path) === $path ? $path : $path, 78);
    imagedestroy($src);
}

function make_thumb(string $source, string $thumbDir, string $thumbName): void
{
    if (!is_dir($thumbDir)) {
        mkdir($thumbDir, 0755, true);
    }
    $info = @getimagesize($source);
    if (!$info) {
        return;
    }
    $src = match ($info[2]) {
        IMAGETYPE_PNG => @imagecreatefrompng($source),
        IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($source) : false,
        default => @imagecreatefromjpeg($source),
    };
    if (!$src) {
        return;
    }
    $w = imagesx($src);
    $h = imagesy($src);
    $size = 480;
    $dst = imagecreatetruecolor($size, $size);
    $scale = max($size / $w, $size / $h);
    $nw = (int) round($w * $scale);
    $nh = (int) round($h * $scale);
    imagecopyresampled($dst, $src, (int) (($size - $nw) / 2), (int) (($size - $nh) / 2), 0, 0, $nw, $nh, $w, $h);
    imagejpeg($dst, $thumbDir . '/' . $thumbName, 72);
    imagedestroy($src);
    imagedestroy($dst);
}

function next_number(string $prefix, string $table, string $column): string
{
    $year = date('Y');
    $like = $prefix . $year . '%';
    $stmt = db()->prepare("SELECT $column FROM $table WHERE $column LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$like]);
    $last = (string) $stmt->fetchColumn();
    $seq = $last ? ((int) substr($last, -4)) + 1 : 1;
    return $prefix . $year . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
}
