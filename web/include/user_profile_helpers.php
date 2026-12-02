<?php

function ew_user_initials_from_name($name)
{
    $src = preg_replace('/[^A-Za-z ]/', '', (string) $name);
    $words = preg_split('/\s+/', trim($src));
    if (count($words) >= 2) {
        return strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
    }
    $compact = strtoupper(substr(preg_replace('/\s+/', '', $src), 0, 2));
    return $compact !== '' ? $compact : 'U';
}

function ew_user_profile_random_colors()
{
    return array('#485A65', '#06416F', '#0A8FB0', '#4F46E5', '#7C3AED', '#B91C1C', '#15803D', '#C2410C', '#0891B2', '#334155');
}

function ew_user_profile_ensure_schema($conn)
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $cols = array(
        'avatar_type' => "VARCHAR(10) NOT NULL DEFAULT 'initial'",
        'avatar_initials' => "VARCHAR(4) NOT NULL DEFAULT ''",
        'avatar_color' => "VARCHAR(7) NOT NULL DEFAULT '#06416F'",
        'avatar_image' => "VARCHAR(255) NOT NULL DEFAULT ''",
    );
    foreach ($cols as $col => $def) {
        $q = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE '$col'");
        if ($q && mysqli_num_rows($q) === 0) {
            mysqli_query($conn, "ALTER TABLE users ADD COLUMN `$col` $def");
        }
    }
}

/**
 * @return array<string, mixed>
 */
function ew_user_profile_get($conn, $user_id)
{
    ew_user_profile_ensure_schema($conn);
    $user_id = (int) $user_id;
    if ($user_id <= 0) {
        return array();
    }
    $q = mysqli_query($conn, "SELECT user_id, user_name, email, contact_no, role, created_at,
        avatar_type, avatar_initials, avatar_color, avatar_image
        FROM users WHERE user_id = $user_id LIMIT 1");
    if (!$q || !($row = mysqli_fetch_assoc($q))) {
        return array();
    }
    $name = trim((string) ($row['user_name'] ?? ''));
    if ($name === '' && function_exists('get_user')) {
        $name = trim((string) get_user($conn, $user_id));
    }
    $default_init = ew_user_initials_from_name($name);
    if (trim((string) ($row['avatar_initials'] ?? '')) === '') {
        $row['avatar_initials'] = $default_init;
    }
    $type = strtolower(trim((string) ($row['avatar_type'] ?? 'initial')));
    if ($type !== 'image') {
        $type = 'initial';
    }
    $row['avatar_type'] = $type;
    $color = strtoupper(trim((string) ($row['avatar_color'] ?? '')));
    if (!preg_match('/^#[0-9A-F]{6}$/', $color)) {
        $row['avatar_color'] = '#06416F';
    } else {
        $row['avatar_color'] = $color;
    }
    $row['display_name'] = $name;
    return $row;
}

function ew_user_profile_normalize_color($color)
{
    $color = strtoupper(trim((string) $color));
    if (preg_match('/^#[0-9A-F]{6}$/', $color)) {
        return $color;
    }
    return '#06416F';
}

function ew_user_profile_normalize_initials($value, $fallback = 'U')
{
    $v = strtoupper(preg_replace('/[^A-Z]/', '', (string) $value));
    if ($v === '') {
        $v = strtoupper(preg_replace('/[^A-Z]/', '', (string) $fallback));
    }
    return substr($v, 0, 3);
}

/**
 * @param array<string, mixed> $profile
 */
function ew_user_avatar_html($profile, $extra_classes = '')
{
    $extra_classes = trim((string) $extra_classes);
    $type = strtolower((string) ($profile['avatar_type'] ?? 'initial'));
    $img = trim((string) ($profile['avatar_image'] ?? ''));
    if ($type === 'image' && $img !== '') {
        $src = htmlspecialchars($img, ENT_QUOTES, 'UTF-8');
        $cls = 'ew-acct-avatar ew-acct-avatar--photo' . ($extra_classes !== '' ? ' ' . htmlspecialchars($extra_classes, ENT_QUOTES, 'UTF-8') : '');
        return '<span class="' . $cls . '" role="img" aria-label="Profile photo"><img src="' . $src . '" alt=""></span>';
    }
    $init = ew_user_profile_normalize_initials($profile['avatar_initials'] ?? '', 'U');
    $color = ew_user_profile_normalize_color($profile['avatar_color'] ?? '#06416F');
    $cls = 'ew-acct-avatar' . ($extra_classes !== '' ? ' ' . htmlspecialchars($extra_classes, ENT_QUOTES, 'UTF-8') : '');
    return '<span class="' . $cls . '" style="background:' . htmlspecialchars($color, ENT_QUOTES, 'UTF-8') . ';" aria-hidden="true">'
        . htmlspecialchars($init) . '</span>';
}

function ew_user_avatar_upload_dir()
{
    return __DIR__ . '/../user_avatars';
}

function ew_user_avatar_save($conn, $user_id, $avatar_type, $initials, $color, $remove_image = false)
{
    ew_user_profile_ensure_schema($conn);
    $user_id = (int) $user_id;
    if ($user_id <= 0) {
        return false;
    }
    $avatar_type = ($avatar_type === 'image') ? 'image' : 'initial';
    $initials_esc = mysqli_real_escape_string($conn, ew_user_profile_normalize_initials($initials));
    $color_esc = mysqli_real_escape_string($conn, ew_user_profile_normalize_color($color));
    $image_sql = '';
    if ($remove_image || $avatar_type === 'initial') {
        $cur = ew_user_profile_get($conn, $user_id);
        $old = trim((string) ($cur['avatar_image'] ?? ''));
        if ($old !== '') {
            $path = __DIR__ . '/../' . ltrim($old, '/');
            if (is_file($path)) {
                @unlink($path);
            }
        }
        if ($avatar_type === 'initial') {
            $image_sql = ", avatar_image=''";
        }
    }
    $type_esc = mysqli_real_escape_string($conn, $avatar_type);
    $updated_at = mysqli_real_escape_string($conn, date('d-m-Y'));
    $updated_by = (int) $user_id;
    $sql = "UPDATE users SET avatar_type='$type_esc', avatar_initials='$initials_esc', avatar_color='$color_esc',
        updated_at='$updated_at', updated_by='$updated_by' $image_sql WHERE user_id='$user_id' LIMIT 1";
    return (bool) mysqli_query($conn, $sql);
}

/**
 * @return array{ok:bool,path?:string,message?:string}
 */
function ew_user_avatar_store_upload($conn, $user_id, $file)
{
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return array('ok' => false, 'message' => 'No image selected.');
    }
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        return array('ok' => false, 'message' => 'Image must be 2 MB or smaller.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = array('image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif');
    if (!isset($allowed[$mime])) {
        return array('ok' => false, 'message' => 'Use JPG, PNG, WebP or GIF.');
    }
    $dir = ew_user_avatar_upload_dir();
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $ext = $allowed[$mime];
    $basename = 'user_' . (int) $user_id . '_' . date('YmdHis') . '.' . $ext;
    $dest = $dir . '/' . $basename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return array('ok' => false, 'message' => 'Upload failed.');
    }
    $web_path = 'user_avatars/' . $basename;
    $web_esc = mysqli_real_escape_string($conn, $web_path);
    $user_id = (int) $user_id;
    $updated_at = mysqli_real_escape_string($conn, date('d-m-Y'));
    $cur = ew_user_profile_get($conn, $user_id);
    $old = trim((string) ($cur['avatar_image'] ?? ''));
    if ($old !== '' && $old !== $web_path) {
        $old_path = __DIR__ . '/../' . ltrim($old, '/');
        if (is_file($old_path)) {
            @unlink($old_path);
        }
    }
    mysqli_query($conn, "UPDATE users SET avatar_type='image', avatar_image='$web_esc', updated_at='$updated_at', updated_by='$user_id' WHERE user_id='$user_id' LIMIT 1");
    return array('ok' => true, 'path' => $web_path);
}