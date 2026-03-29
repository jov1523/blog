<?php
session_start();
require_once __DIR__ . '/includes/init.php';

$sql = 'SELECT p.id, p.title, p.content, p.image, p.created_at, c.name AS category_name, u.name AS author_name
        FROM posts p
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN users u ON p.author_id = u.id
        ORDER BY p.created_at DESC, p.id DESC';
$result = $conn->query($sql);

$pageTitle = 'Home';
require_once __DIR__ . '/includes/header.php';
?>

<div class="hero">
    <h1>Stories &amp; ideas</h1>
    <p>Fresh posts from our writers. No account needed to read.</p>
</div>

<?php if (!$result): ?>
    <p class="form-error">Could not load posts.</p>
<?php elseif ($result->num_rows === 0): ?>
    <div class="empty-state">
        <h2>No posts yet</h2>
        <p>When authors publish, they will show up here.</p>
        <?php if (can_write_posts()): ?>
            <p><a class="btn btn--primary" href="insertpost.php">Write the first post</a></p>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="post-grid">
        <?php while ($row = $result->fetch_assoc()): ?>
            <article class="card">
                <?php if (!empty($row['image'])): ?>
                    <div class="card__media">
                        <a href="post.php?id=<?php echo (int) $row['id']; ?>">
                            <img src="image/<?php echo h($row['image']); ?>" alt="" loading="lazy">
                        </a>
                    </div>
                <?php endif; ?>
                <div class="card__body">
                    <span class="card__meta"><?php echo h($row['category_name'] ?? 'Uncategorized'); ?></span>
                    <h2 class="card__title">
                        <a href="post.php?id=<?php echo (int) $row['id']; ?>"><?php echo h($row['title']); ?></a>
                    </h2>
                    <p class="card__excerpt"><?php echo h(post_excerpt($row['content'])); ?></p>
                    <a class="card__link" href="post.php?id=<?php echo (int) $row['id']; ?>">Read more</a>
                </div>
            </article>
        <?php endwhile; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
