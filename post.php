<?php
session_start();
require_once __DIR__ . '/includes/init.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id < 1) {
    flash_set('error', 'Post not found.');
    header('Location: index.php');
    exit;
}

$stmt = $conn->prepare(
    'SELECT p.id, p.title, p.content, p.image, p.created_at, p.author_id, c.name AS category_name, u.name AS author_name
     FROM posts p
     LEFT JOIN categories c ON p.category_id = c.id
     LEFT JOIN users u ON p.author_id = u.id
     WHERE p.id = ? LIMIT 1'
);
$stmt->bind_param('i', $id);
$stmt->execute();
$post = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$post) {
    flash_set('error', 'Post not found.');
    header('Location: index.php');
    exit;
}

$canEdit = !empty($_SESSION['user_id'])
    && (is_admin() || (int) $post['author_id'] === (int) $_SESSION['user_id']);

$pageTitle = $post['title'];
require_once __DIR__ . '/includes/header.php';

$date = $post['created_at'] ? date('F j, Y', strtotime($post['created_at'])) : '';
?>

<article class="article">
    <p class="article__meta">
        <?php echo h($post['category_name'] ?? 'Uncategorized'); ?>
        <?php if ($date !== ''): ?> · <?php echo h($date); ?><?php endif; ?>
        <?php if (!empty($post['author_name'])): ?> · <?php echo h($post['author_name']); ?><?php endif; ?>
    </p>
    <h1 class="article__title"><?php echo h($post['title']); ?></h1>

    <?php if (!empty($post['image'])): ?>
        <figure class="article__figure">
            <img src="image/<?php echo h($post['image']); ?>" alt="">
        </figure>
    <?php endif; ?>

    <div class="article__content">
        <?php echo nl2br(h($post['content'])); ?>
    </div>

    <?php if ($canEdit): ?>
        <div class="article__actions">
            <a class="btn btn--primary" href="updatepost.php?post_id=<?php echo (int) $post['id']; ?>">Edit post</a>
            <form class="inline-form" action="deletepost.php" method="post" onsubmit="return confirm('Delete this post permanently?');">
                <input type="hidden" name="post_id" value="<?php echo (int) $post['id']; ?>">
                <button type="submit" name="delete" class="btn btn--danger" value="1">Delete</button>
            </form>
            <a class="btn btn--ghost" href="index.php">Back to blog</a>
        </div>
    <?php else: ?>
        <div class="article__actions">
            <a class="btn btn--ghost" href="index.php">Back to blog</a>
        </div>
    <?php endif; ?>
</article>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
