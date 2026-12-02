<?php
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/security_lib.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /forum.php');
    exit;
}

if (empty($_SESSION['id']) || empty($_SESSION['username'])) {
    header('Location: /dang-nhap.php');
    exit;
}

if (!security_verify_csrf('forum_delete_csrf', $_POST['csrf'] ?? null)) {
    http_response_code(403);
    exit('Phiên không hợp lệ.');
}

$accountId = (int)$_SESSION['id'];
$username = (string)$_SESSION['username'];
$postId = filter_input(INPUT_POST, 'post_id', FILTER_VALIDATE_INT);
if (!$postId || $postId < 1) {
    header('Location: /forum.php');
    exit;
}

$auth = $conn->prepare('SELECT is_admin FROM account WHERE id = ? AND username = ? LIMIT 1');
$auth->bind_param('is', $accountId, $username);
$auth->execute();
$acc = $auth->get_result()->fetch_assoc();
$auth->close();

if (!$acc) {
    http_response_code(403);
    exit('Không có quyền.');
}
$isAdmin = (int)$acc['is_admin'] === 1;

$sel = $conn->prepare('SELECT id, username FROM posts WHERE id = ? LIMIT 1');
$sel->bind_param('i', $postId);
$sel->execute();
$post = $sel->get_result()->fetch_assoc();
$sel->close();

if (!$post) {
    header('Location: /forum.php');
    exit;
}

if (!$isAdmin && strcasecmp((string)$post['username'], $username) !== 0) {
    http_response_code(403);
    exit('Bạn chỉ có thể xóa bài viết của chính mình.');
}

$delComments = $conn->prepare('DELETE FROM comments WHERE post_id = ?');
if ($delComments) {
    $delComments->bind_param('i', $postId);
    $delComments->execute();
    $delComments->close();
}

$delPost = $conn->prepare('DELETE FROM posts WHERE id = ? LIMIT 1');
$delPost->bind_param('i', $postId);
$delPost->execute();
$delPost->close();

header('Location: /forum.php', true, 303);
exit;
