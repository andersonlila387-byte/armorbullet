<?php
/**
 * Announcements — shown as a dismissible popup on the public landing page,
 * and (later) reusable for the customer-panel notification feed. Table
 * created in database/migrate_admin_system.sql, image/link columns added in
 * database/migrate_promo_codes.sql.
 */
declare(strict_types=1);

require_once __DIR__ . '/db.php';

const AB_ANNOUNCEMENT_UPLOAD_DIR = 'uploads/announcements';
const AB_ANNOUNCEMENT_MAX_BYTES = 3 * 1024 * 1024; // 3 MB
const AB_ANNOUNCEMENT_ALLOWED_TYPES = [
    IMAGETYPE_JPEG => 'jpg',
    IMAGETYPE_PNG => 'png',
    IMAGETYPE_WEBP => 'webp',
    IMAGETYPE_GIF => 'gif',
];

/** @return list<array<string,mixed>> */
function ab_announcements_list(int $limit = 100): array
{
    try {
        return ab_db()->query('SELECT * FROM announcements ORDER BY id DESC LIMIT ' . max(1, min(500, $limit)))->fetchAll() ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

/** The single most recent published announcement, for the landing-page popup. */
function ab_announcement_active(): ?array
{
    try {
        $stmt = ab_db()->query(
            "SELECT * FROM announcements WHERE status = 'published' AND audience IN ('all')
             ORDER BY published_at DESC, id DESC LIMIT 1"
        );
        $row = $stmt->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        return null;
    }
}

function ab_announcement_create(array $data): ?int
{
    try {
        ab_db()->prepare(
            'INSERT INTO announcements (title, body, image_url, link_url, link_label, audience, status, published_at, created_by)
             VALUES (?,?,?,?,?,?,?,?,?)'
        )->execute([
            $data['title'],
            $data['body'] ?? '',
            $data['image_url'] ?? null,
            $data['link_url'] ?? null,
            $data['link_label'] ?? null,
            $data['audience'] ?? 'all',
            $data['status'] ?? 'draft',
            ($data['status'] ?? 'draft') === 'published' ? date('Y-m-d H:i:s') : null,
            $data['created_by'] ?? null,
        ]);
        return (int) ab_db()->lastInsertId();
    } catch (Throwable $e) {
        error_log('ab_announcement_create: ' . $e->getMessage());
        return null;
    }
}

function ab_announcement_set_status(int $id, string $status): bool
{
    if (!in_array($status, ['draft', 'published'], true)) {
        return false;
    }
    try {
        ab_db()->prepare(
            "UPDATE announcements SET status = ?, published_at = IF(? = 'published', NOW(), published_at) WHERE id = ?"
        )->execute([$status, $status, $id]);
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function ab_announcement_delete(int $id): bool
{
    try {
        $row = ab_db()->prepare('SELECT image_url FROM announcements WHERE id = ?');
        $row->execute([$id]);
        $imageUrl = (string) ($row->fetchColumn() ?: '');
        ab_db()->prepare('DELETE FROM announcements WHERE id = ?')->execute([$id]);
        if ($imageUrl !== '') {
            ab_announcement_delete_image_file($imageUrl);
        }
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function ab_announcement_delete_image_file(string $imageUrl): void
{
    $filename = basename(parse_url($imageUrl, PHP_URL_PATH) ?: '');
    if ($filename === '') {
        return;
    }
    $path = dirname(__DIR__) . '/' . AB_ANNOUNCEMENT_UPLOAD_DIR . '/' . $filename;
    $real = realpath($path);
    $realDir = realpath(dirname(__DIR__) . '/' . AB_ANNOUNCEMENT_UPLOAD_DIR);
    if ($real && $realDir && str_starts_with($real, $realDir) && is_file($real)) {
        @unlink($real);
    }
}

/**
 * Validate + store an uploaded image. Never trusts the client-provided
 * extension/MIME — re-derives the real type from the file's own bytes via
 * getimagesize(), and writes it back out through GD (strips any payload
 * hidden past the image data, e.g. a polyglot GIF/PHP file).
 *
 * @return array{ok:bool,url?:string,error?:string}
 */
function ab_announcement_upload_image(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Upload failed.'];
    }
    if ((int) ($file['size'] ?? 0) > AB_ANNOUNCEMENT_MAX_BYTES) {
        return ['ok' => false, 'error' => 'Image is too large (max 3 MB).'];
    }
    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => 'Invalid upload.'];
    }

    $info = @getimagesize($tmp);
    if ($info === false || !isset(AB_ANNOUNCEMENT_ALLOWED_TYPES[$info[2]])) {
        return ['ok' => false, 'error' => 'File is not a supported image (jpg, png, webp, gif).'];
    }
    $ext = AB_ANNOUNCEMENT_ALLOWED_TYPES[$info[2]];

    $dir = dirname(__DIR__) . '/' . AB_ANNOUNCEMENT_UPLOAD_DIR;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        return ['ok' => false, 'error' => 'Could not create upload directory.'];
    }

    // Re-encode through GD so only genuine pixel data ever reaches disk.
    $image = match ($info[2]) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp),
        IMAGETYPE_PNG => @imagecreatefrompng($tmp),
        IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : false,
        IMAGETYPE_GIF => @imagecreatefromgif($tmp),
        default => false,
    };
    if ($image === false) {
        return ['ok' => false, 'error' => 'Could not read image data.'];
    }

    $filename = bin2hex(random_bytes(12)) . '.' . $ext;
    $dest = $dir . '/' . $filename;
    $saved = match ($info[2]) {
        IMAGETYPE_JPEG => imagejpeg($image, $dest, 85),
        IMAGETYPE_PNG => imagepng($image, $dest, 6),
        IMAGETYPE_WEBP => function_exists('imagewebp') ? imagewebp($image, $dest, 85) : false,
        IMAGETYPE_GIF => imagegif($image, $dest),
        default => false,
    };
    imagedestroy($image);

    if (!$saved) {
        return ['ok' => false, 'error' => 'Could not save image.'];
    }

    $url = rtrim(function_exists('ab_base_path') ? ab_base_path() : '', '/') . '/' . AB_ANNOUNCEMENT_UPLOAD_DIR . '/' . $filename;
    return ['ok' => true, 'url' => $url];
}
