<?php
/**
 * SERVICE — view helpers, image upload handling, query strings and pagination.
 */

const UPLOAD_MAX_BYTES  = 5 * 1024 * 1024; // 5 MB per image

/* =========================================================
   View helpers
   ========================================================= */

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Escape $text and wrap keyword matches in <mark>. Safe against HTML entities. */
function highlight($text, $keyword) {
    $safe = e($text);
    $keyword = trim((string) $keyword);
    if ($keyword === '') return $safe;

    $pattern = '/(&[a-z0-9#]+;)|(' . preg_quote(e($keyword), '/') . ')/iu';
    $out = @preg_replace_callback($pattern, function ($m) {
        return (isset($m[2]) && $m[2] !== '') ? '<mark>' . $m[2] . '</mark>' : $m[0];
    }, $safe);

    return $out === null ? $safe : $out;
}

function excerpt($text, $length = 120) {
    $text = trim(preg_replace('/\s+/', ' ', (string) $text));
    if ($text === '') return 'No description has been added for this record yet.';
    return mb_strimwidth($text, 0, $length, '…');
}

function creatorInitials($name) {
    $parts = preg_split('/\s+/', trim((string) $name));
    $letters = '';
    foreach ($parts as $p) {
        if ($p === '') continue;
        $letters .= mb_strtoupper(mb_substr($p, 0, 1));
        if (mb_strlen($letters) >= 2) break;
    }
    return $letters !== '' ? $letters : 'AV';
}

/** Badge markup for a digital availability status. */
function digitalAvailabilityBadge($status) {
    $map = [
        'Digital Copy Available'      => 'badge-available',
        'Digital Copy Unavailable'    => 'badge-unavailable',
        'Access Information Required' => 'badge-info-required',
    ];
    $class = $map[$status] ?? 'badge-info-required';
    return '<span class="badge ' . $class . '"><span class="badge-dot" aria-hidden="true"></span>' . e($status) . '</span>';
}

/* =========================================================
   Images (samples in images, admin uploads in uploads)
   ========================================================= */

function uploadDirPath() {
    return __DIR__ . '/../uploads/';
}

/**
 * Public URL (relative) of a record image. Looks in uploads first,
 * then images, and finally falls back to the placeholder.
 * $prefix is kept for compatibility (all pages now live in the project root).
 */
function archiveImagePath($image, $prefix = '') {
    $image = basename((string) $image);
    if ($image !== '') {
        if (is_file(uploadDirPath() . $image)) {
            return $prefix . 'uploads/' . rawurlencode($image);
        }
        if (is_file(__DIR__ . '/../images/' . $image)) {
            return $prefix . 'images/' . rawurlencode($image);
        }
    }
    return $prefix . 'images/sample-placeholder.svg';
}

/** True when the record has a real (non-placeholder) image file. */
function archiveHasImage($image) {
    $image = basename((string) $image);
    if ($image === '') return false;
    return is_file(uploadDirPath() . $image) || is_file(__DIR__ . '/../images/' . $image);
}

/** True when the image was uploaded by an admin (as opposed to a bundled sample). */
function isUploadedImage($image) {
    return (bool) preg_match('/^arc_[a-f0-9]{16}\.(jpg|png|webp|gif)$/', (string) $image);
}

/**
 * Validate and store an uploaded image from $_FILES[$fileKey].
 * Returns ['name' => stored filename|null, 'error' => message|null].
 * name = null and error = null means "no file was sent".
 */
function processImageUpload($fileKey) {
    if (empty($_FILES[$fileKey]) || !is_array($_FILES[$fileKey])) {
        return ['name' => null, 'error' => null];
    }
    $f = $_FILES[$fileKey];

    if ($f['error'] === UPLOAD_ERR_NO_FILE) {
        return ['name' => null, 'error' => null];
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        $tooBig = ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE);
        return ['name' => null, 'error' => $tooBig
            ? 'The image is larger than the server upload limit. Please choose a file under 5 MB.'
            : 'The image could not be uploaded (error code ' . (int) $f['error'] . '). Please try again.'];
    }
    if ($f['size'] > UPLOAD_MAX_BYTES) {
        return ['name' => null, 'error' => 'The image is too large. Please choose a file under 5 MB.'];
    }
    if (!is_uploaded_file($f['tmp_name'])) {
        return ['name' => null, 'error' => 'The image upload could not be verified. Please try again.'];
    }

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $info = @getimagesize($f['tmp_name']);
    if ($info === false || !isset($allowed[$info['mime']])) {
        return ['name' => null, 'error' => 'Only JPG, PNG, WebP or GIF images are allowed.'];
    }

    $dir = uploadDirPath();
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        return ['name' => null, 'error' => 'The upload folder (uploads) is missing and could not be created.'];
    }

    $name = 'arc_' . bin2hex(random_bytes(8)) . '.' . $allowed[$info['mime']];
    if (!@move_uploaded_file($f['tmp_name'], $dir . $name)) {
        return ['name' => null, 'error' => 'The image could not be saved. Please check that uploads is writable.'];
    }

    return ['name' => $name, 'error' => null];
}

/** Delete an admin-uploaded image. Bundled sample images are never touched. */
function deleteUploadedImage($image) {
    if (isUploadedImage($image)) {
        $path = uploadDirPath() . $image;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

/* =========================================================
   Query strings + pagination
   ========================================================= */

function buildQuery(array $params) {
    $clean = [];
    foreach ($params as $k => $v) {
        if ($v !== '' && $v !== null && $v !== false) {
            $clean[$k] = $v;
        }
    }
    return $clean ? '?' . http_build_query($clean) : '';
}

/** Render numbered pagination. $params are the other query parameters to keep. */
function renderPagination($page, $pages, array $params) {
    if ($pages <= 1) return '';

    $link = function ($p) use ($params) {
        $q = $params;
        $q['page'] = $p > 1 ? $p : '';
        $qs = buildQuery($q);
        return $qs === '' ? '?' : $qs;
    };

    $show = [1, $pages];
    for ($i = $page - 1; $i <= $page + 1; $i++) {
        if ($i > 1 && $i < $pages) $show[] = $i;
    }
    $show = array_values(array_unique($show));
    sort($show);

    $html = '<nav class="pagination" aria-label="Pagination">';
    if ($page > 1) {
        $html .= '<a class="page-link page-arrow" href="' . e($link($page - 1)) . '" aria-label="Previous page">&larr; Prev</a>';
    }
    $prev = 0;
    foreach ($show as $p) {
        if ($p - $prev > 1) {
            $html .= '<span class="page-gap" aria-hidden="true">…</span>';
        }
        if ($p === (int) $page) {
            $html .= '<span class="page-link is-current" aria-current="page">' . $p . '</span>';
        } else {
            $html .= '<a class="page-link" href="' . e($link($p)) . '">' . $p . '</a>';
        }
        $prev = $p;
    }
    if ($page < $pages) {
        $html .= '<a class="page-link page-arrow" href="' . e($link($page + 1)) . '" aria-label="Next page">Next &rarr;</a>';
    }
    $html .= '</nav>';
    return $html;
}

