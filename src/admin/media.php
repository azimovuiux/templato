<?php
/**
 * Uploads (AJAX from admin.js) and the Markdown preview.
 * Files are checked by their real type (finfo), get random names and go to public/uploads/YYYY/MM.
 */
declare(strict_types=1);

const UPLOAD_TYPES = [
    'image' => ['image/webp' => 'webp', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/avif' => 'avif'],
    'video' => ['video/mp4' => 'mp4', 'video/webm' => 'webm'],
];

/** Saves a local file (uploaded or extracted from an import ZIP). Returns [path, error]. */
function store_media_file(string $tmp, string $originalName, string $kind, bool $isUpload = true): array
{
    $limitMb = (int)config($kind === 'video' ? 'max_video_mb' : 'max_image_mb', $kind === 'video' ? 60 : 8);
    if (filesize($tmp) > $limitMb * 1024 * 1024) return [null, "Fayl juda katta. Chegara: {$limitMb} MB."];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: '';
    $ext = UPLOAD_TYPES[$kind][$mime] ?? null;
    if (!$ext) return [null, $kind === 'video' ? 'Faqat MP4 yoki WebM video.' : 'Faqat WebP, JPG, PNG, GIF yoki AVIF rasm.'];
    if ($kind === 'image' && $mime !== 'image/avif' && @getimagesize($tmp) === false) return [null, 'Rasm buzilgan.'];

    $base = strtolower(pathinfo($originalName, PATHINFO_FILENAME));
    $base = substr(trim(preg_replace('/[^a-z0-9]+/', '-', $base), '-') ?: $kind, 0, 40);
    $dir = '/uploads/' . date('Y/m');
    if (!is_dir(PUB . $dir) && !@mkdir(PUB . $dir, 0755, true)) return [null, 'uploads papkasiga yozib bo\'lmadi. Ruxsatlarni tekshiring.'];
    $name = $base . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    $ok = $isUpload ? move_uploaded_file($tmp, PUB . $dir . '/' . $name) : copy($tmp, PUB . $dir . '/' . $name);
    if (!$ok) return [null, 'Faylni saqlab bo\'lmadi.'];
    @chmod(PUB . $dir . '/' . $name, 0644);
    return [$dir . '/' . $name, null];
}

function upload_error_message(int $code): string
{
    return in_array($code, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
        ? 'Fayl serverning yuklash chegarasidan katta. Plesk → PHP Settings da upload_max_filesize va post_max_size ni oshiring.'
        : 'Fayl yuklanmadi.';
}

function admin_upload(): never
{
    if (!is_post()) json_response(405, ['error' => 'POST kerak']);
    // A POST larger than post_max_size arrives with empty $_POST and $_FILES
    if (empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) json_response(413, ['error' => upload_error_message(UPLOAD_ERR_INI_SIZE)]);
    $kind = ($_POST['kind'] ?? '') === 'video' ? 'video' : 'image';
    $file = $_FILES['file'] ?? null;
    if (!$file || !is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        json_response(400, ['error' => upload_error_message((int)($file['error'] ?? UPLOAD_ERR_NO_FILE))]);
    }
    [$path, $error] = store_media_file($file['tmp_name'], (string)$file['name'], $kind);
    if ($error) json_response(400, ['error' => $error]);
    json_response(200, ['path' => $path]);
}

function admin_preview(): never
{
    if (!is_post()) json_response(405, ['error' => 'POST kerak']);
    json_response(200, ['html' => markdown((string)($_POST['body'] ?? ''))]);
}

/** Upload limit the server actually accepts, in MB (for hints in the UI) */
function server_upload_limit_mb(): int
{
    $toMb = function (string $v): float {
        $n = (float)$v;
        return match (strtolower(substr(trim($v), -1))) { 'g' => $n * 1024, 'm' => $n, 'k' => $n / 1024, default => $n / 1048576 };
    };
    return (int)floor(min($toMb((string)ini_get('upload_max_filesize')), $toMb((string)ini_get('post_max_size'))));
}
