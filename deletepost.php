<?php
session_start();
require_once __DIR__ . '/includes/init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['delete'])) {
    flash_set('error', 'Invalid delete request.');
    header('Location: index.php');
    exit;
}

$post_id = isset($_POST['post_id']) ? (int) $_POST['post_id'] : 0;
if ($post_id < 1) {
    flash_set('error', 'Invalid post.');
    header('Location: index.php');
    exit;
}

$stmt = $conn->prepare('SELECT id, author_id, image FROM posts WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $post_id);
$stmt->execute();
$post = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$post) {
    flash_set('error', 'Post not found.');
    header('Location: index.php');
    exit;
}

$isOwner = (int) $post['author_id'] === (int) $_SESSION['user_id'];
if (!is_admin() && !$isOwner) {
    flash_set('error', 'You cannot delete this post.');
    header('Location: post.php?id=' . $post_id);
    exit;
}

if (!empty($post['image'])) {
    $path = __DIR__ . '/image/' . $post['image'];
    if (is_file($path)) {
        @unlink($path);
    }
}

$del = $conn->prepare('DELETE FROM posts WHERE id = ?');
$del->bind_param('i', $post_id);
if ($del->execute()) {
    flash_set('success', 'Post deleted.');
} else {
    flash_set('error', 'Could not delete post.');
}
$del->close();

header('Location: index.php');
exit;
