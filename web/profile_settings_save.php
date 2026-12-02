<?php
require_once __DIR__ . '/include/connect.php';
require_once __DIR__ . '/include/function.php';
require_once __DIR__ . '/include/user_profile_helpers.php';

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) {
    echo json_encode(array('ok' => 0, 'message' => 'Session expired.'));
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$avatar_type = isset($_POST['avatar_type']) ? strtolower(trim((string) $_POST['avatar_type'])) : 'initial';

if ($avatar_type === 'image' && empty($_FILES['avatar_image']['tmp_name'])) {
    $profile = ew_user_profile_get($conn, $user_id);
    $has_img = trim((string) ($profile['avatar_image'] ?? '')) !== '';
    if (!$has_img) {
        echo json_encode(array('ok' => 0, 'message' => 'Choose an image to upload.'));
        exit;
    }
    echo json_encode(array(
        'ok' => 1,
        'message' => 'Profile photo saved.',
        'profile' => array(
            'avatar_type' => 'image',
            'avatar_initials' => $profile['avatar_initials'] ?? '',
            'avatar_color' => $profile['avatar_color'] ?? '#06416F',
            'avatar_image' => $profile['avatar_image'] ?? '',
        ),
        'avatar_html' => ew_user_avatar_html($profile),
    ));
    exit;
}

if ($avatar_type === 'image' && !empty($_FILES['avatar_image']['tmp_name'])) {
    $up = ew_user_avatar_store_upload($conn, $user_id, $_FILES['avatar_image']);
    if (!$up['ok']) {
        echo json_encode(array('ok' => 0, 'message' => $up['message'] ?? 'Upload failed.'));
        exit;
    }
    $profile = ew_user_profile_get($conn, $user_id);
    echo json_encode(array(
        'ok' => 1,
        'message' => 'Profile photo saved.',
        'profile' => array(
            'avatar_type' => 'image',
            'avatar_initials' => $profile['avatar_initials'] ?? '',
            'avatar_color' => $profile['avatar_color'] ?? '#06416F',
            'avatar_image' => $profile['avatar_image'] ?? '',
        ),
        'avatar_html' => ew_user_avatar_html($profile),
    ));
    exit;
}

$initials = $_POST['avatar_initials'] ?? '';
$color = $_POST['avatar_color'] ?? '#06416F';
$ok = ew_user_avatar_save($conn, $user_id, 'initial', $initials, $color, true);
$profile = ew_user_profile_get($conn, $user_id);

echo json_encode(array(
    'ok' => $ok ? 1 : 0,
    'message' => $ok ? 'Avatar updated successfully.' : 'Could not save avatar.',
    'profile' => array(
        'avatar_type' => 'initial',
        'avatar_initials' => $profile['avatar_initials'] ?? '',
        'avatar_color' => $profile['avatar_color'] ?? '#06416F',
        'avatar_image' => '',
    ),
    'avatar_html' => ew_user_avatar_html($profile),
));