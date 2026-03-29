<?php
session_start();
require_once __DIR__ . '/includes/init.php';
require_login();

$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';

$role = $_SESSION['user_role'];
$name = $_SESSION['user_name'] ?? 'there';
?>

<h1 class="page-title">Hello, <?php echo h($name); ?></h1>
<p class="page-lead">You are signed in as <strong><?php echo h($role); ?></strong>. Pick an action below.</p>

<div class="dashboard-grid">
    <div class="dash-card">
        <h2>Blog</h2>
        <p>Browse public posts and share the site.</p>
        <a class="btn btn--primary" href="index.php">View blog</a>
    </div>

    <?php if ($role === 'subscriber'): ?>
        <div class="dash-card">
            <h2>Your account</h2>
            <p>Subscribers can read everything on the home page. Ask an admin if you need author access.</p>
        </div>
    <?php endif; ?>

    <?php if (can_write_posts()): ?>
        <div class="dash-card">
            <h2>Write</h2>
            <p>Create a new article with title, body, category, and optional image.</p>
            <div class="btn-row">
                <a class="btn btn--primary" href="insertpost.php">New post</a>
            </div>
        </div>
        <div class="dash-card">
            <h2>Your posts</h2>
            <p>Edit or remove posts you published (admins can manage any post from the post page).</p>
            <a class="btn btn--ghost" href="index.php">Open blog</a>
        </div>
    <?php endif; ?>

    <?php if (is_admin()): ?>
        <div class="dash-card">
            <h2>Categories</h2>
            <p>Add categories authors can assign when publishing.</p>
            <a class="btn btn--primary" href="addcategory.php">Manage categories</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
