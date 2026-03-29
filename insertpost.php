<?php
session_start();
require_once __DIR__ . '/includes/init.php';
require_login();

if (!can_write_posts()) {
    flash_set('error', 'You do not have permission to create posts.');
    header('Location: dashboard.php');
    exit;
}

$error = '';

$cats = [];
$res = $conn->query('SELECT id, name FROM categories ORDER BY name ASC');
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $cats[] = $row;
    }
}

if (isset($_POST['submit'])) {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $category_id = (int) ($_POST['category_id'] ?? 0);

    $upload = save_uploaded_image($_FILES['image'] ?? []);
    if ($upload === false) {
        $error = 'Image must be JPG, PNG, WebP, or GIF and under 2 MB.';
    } elseif ($title === '' || $content === '') {
        $error = 'Title and content are required.';
    } else {
        $validCat = false;
        foreach ($cats as $c) {
            if ((int) $c['id'] === $category_id) {
                $validCat = true;
                break;
            }
        }
        if (!$validCat) {
            $error = 'Choose a category. Ask an admin to add one if the list is empty.';
        } else {
            $imageName = ($upload !== null) ? $upload : '';
            $uid = (int) $_SESSION['user_id'];
            $stmt = $conn->prepare('INSERT INTO posts (title, content, author_id, category_id, image) VALUES (?, ?, ?, ?, ?)');
            if ($stmt) {
                $stmt->bind_param('ssiis', $title, $content, $uid, $category_id, $imageName);
                if ($stmt->execute()) {
                    $newId = $stmt->insert_id;
                    $stmt->close();
                    flash_set('success', 'Post published.');
                    header('Location: post.php?id=' . (int) $newId);
                    exit;
                }
                $error = 'Could not save: ' . $stmt->error;
                $stmt->close();
            } else {
                $error = 'Database error.';
            }
        }
    }
}

$pageTitle = 'New post';
require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">New post</h1>
<p class="page-lead">Draft your story, pick a category, and add an optional cover image.</p>

<?php if ($error !== ''): ?>
    <p class="form-error" role="alert"><?php echo h($error); ?></p>
<?php endif; ?>
<?php if (count($cats) === 0): ?>
    <div class="empty-state">
        <h2>No categories yet</h2>
        <p>An admin must add at least one category before you can publish.</p>
        <?php if (is_admin()): ?>
            <a class="btn btn--primary" href="addcategory.php">Add a category</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="auth-card" style="max-width: 40rem;">
        <form class="form-stack" action="insertpost.php" method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label for="title">Title</label>
                <input type="text" id="title" name="title" required value="<?php echo h($_POST['title'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="content">Content</label>
                <textarea id="content" name="content" required placeholder="Write your post..."><?php echo h($_POST['content'] ?? ''); ?></textarea>
            </div>
            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" required>
                    <?php foreach ($cats as $c): ?>
                        <option value="<?php echo (int) $c['id']; ?>" <?php echo ((int) ($_POST['category_id'] ?? 0) === (int) $c['id']) ? 'selected' : ''; ?>><?php echo h($c['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="image">Cover image (optional)</label>
                <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                <p class="form-hint">JPG, PNG, WebP, or GIF. Max 2 MB.</p>
            </div>
            <div class="btn-row">
                <button type="submit" name="submit" class="btn btn--primary" value="1">Publish</button>
                <a class="btn btn--ghost" href="dashboard.php">Cancel</a>
            </div>
        </form>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
