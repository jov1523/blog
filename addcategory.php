<?php
session_start();
require_once __DIR__ . '/includes/init.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (!is_admin()) {
    flash_set('error', 'Only administrators can manage categories.');
    header('Location: dashboard.php');
    exit;
}

$error = '';

if (isset($_POST['submit'])) {
    $name = trim($_POST['name'] ?? '');
    if ($name === '') {
        $error = 'Enter a category name.';
    } else {
        $stmt = $conn->prepare('INSERT INTO categories (name) VALUES (?)');
        if ($stmt) {
            $stmt->bind_param('s', $name);
            if ($stmt->execute()) {
                $stmt->close();
                flash_set('success', 'Category added.');
                header('Location: addcategory.php');
                exit;
            }
            if ($conn->errno === 1062) {
                $error = 'That category already exists.';
            } else {
                $error = 'Could not add category: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $error = 'Database error.';
        }
    }
}

$list = $conn->query('SELECT name FROM categories ORDER BY name ASC');

$pageTitle = 'Categories';
require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Categories</h1>
<p class="page-lead">Authors assign these labels when they publish.</p>

<?php if ($error !== ''): ?>
    <p class="form-error" role="alert"><?php echo h($error); ?></p>
<?php endif; ?>

<div class="dashboard-grid" style="margin-bottom: 2rem;">
    <div class="auth-card" style="max-width: none;">
        <h2 class="page-title" style="font-size: 1.25rem; margin-bottom: 1rem;">Add category</h2>
        <form class="form-stack" action="addcategory.php" method="post" style="max-width: 24rem;">
            <div class="form-group">
                <label for="name">Name</label>
                <input type="text" id="name" name="name" required placeholder="e.g. Travel" value="<?php echo h($_POST['name'] ?? ''); ?>">
            </div>
            <div class="btn-row">
                <button type="submit" name="submit" class="btn btn--primary" value="1">Add category</button>
                <a class="btn btn--ghost" href="dashboard.php">Dashboard</a>
            </div>
        </form>
    </div>

    <div class="dash-card">
        <h2>Existing</h2>
        <?php if ($list && $list->num_rows > 0): ?>
            <ul style="margin: 0; padding-left: 1.25rem; color: var(--muted);">
                <?php while ($row = $list->fetch_assoc()): ?>
                    <li><?php echo h($row['name']); ?></li>
                <?php endwhile; ?>
            </ul>
        <?php else: ?>
            <p style="margin: 0; color: var(--muted);">No categories yet.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
