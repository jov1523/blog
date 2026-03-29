<?php
session_start();
require_once __DIR__ . '/includes/init.php';
require_login();

if (!can_write_posts()) {
    flash_set('error', 'You do not have permission to edit posts.');
    header('Location: dashboard.php');
    exit;
}

$post_id = isset($_GET['post_id']) ? (int) $_GET['post_id'] : 0;
if ($post_id < 1) {
    flash_set('error', 'Invalid post.');
    header('Location: index.php');
    exit;
}

$stmt = $conn->prepare('SELECT id, title, content, category_id, image, author_id FROM posts WHERE id = ? LIMIT 1');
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
    flash_set('error', 'You can only edit your own posts.');
    header('Location: post.php?id=' . $post_id);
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

$titleVal = $post['title'];
$contentVal = $post['content'];
$categoryVal = (int) $post['category_id'];

if (isset($_POST['submit'])) {
    $titleVal = trim($_POST['title'] ?? '');
    $contentVal = trim($_POST['content'] ?? '');
    $category_id = (int) ($_POST['category_id'] ?? 0);
    $categoryVal = $category_id;

    $upload = save_uploaded_image($_FILES['image'] ?? []);
    if ($upload === false) {
        $error = 'Image must be JPG, PNG, WebP, or GIF and under 2 MB.';
    } elseif ($titleVal === '' || $contentVal === '') {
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
            $error = 'Choose a valid category.';
        } else {
            $imageName = $post['image'];
            if ($upload !== null) {
                $imageName = $upload;
                if (!empty($post['image'])) {
                    $old = __DIR__ . '/image/' . $post['image'];
                    if (is_file($old)) {
                        @unlink($old);
                    }
                }
            }

            $stmt2 = $conn->prepare('UPDATE posts SET title = ?, content = ?, category_id = ?, image = ? WHERE id = ?');
            if ($stmt2) {
                $stmt2->bind_param('ssisi', $titleVal, $contentVal, $category_id, $imageName, $post_id);
                if ($stmt2->execute()) {
                    $stmt2->close();
                    flash_set('success', 'Post updated.');
                    header('Location: post.php?id=' . $post_id);
                    exit;
                }
                $error = 'Could not update: ' . $stmt2->error;
                $stmt2->close();
            } else {
                $error = 'Database error.';
            }
        }
    }
}

$pageTitle = 'Edit post';
require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Edit post</h1>
<p class="page-lead">Update the story, category, or replace the cover image.</p>

<?php if ($error !== ''): ?>
    <p class="form-error" role="alert"><?php echo h($error); ?></p>
<?php endif; ?>

<?php if (count($cats) === 0): ?>
    <div class="empty-state">
        <h2>No categories</h2>
        <p>Add a category before saving.</p>
        <?php if (is_admin()): ?>
            <a class="btn btn--primary" href="addcategory.php">Add category</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="auth-card" style="max-width: 40rem;">
        <?php if (!empty($post['image'])): ?>
            <p class="form-hint" style="margin-top: 0;">Current image:</p>
            <figure class="article__figure" style="max-width: 20rem; margin-bottom: 1.25rem;">
                <img src="image/<?php echo h($post['image']); ?>" alt="">
            </figure>
        <?php endif; ?>
        <form class="form-stack" action="updatepost.php?post_id=<?php echo (int) $post_id; ?>" method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label for="title">Title</label>
                <input type="text" id="title" name="title" required value="<?php echo h($titleVal); ?>">
            </div>
            <div class="form-group">
                <label for="content">Content</label>
                <textarea id="content" name="content" required><?php echo h($contentVal); ?></textarea>
            </div>
            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" required>
                    <?php foreach ($cats as $c): ?>
                        <option value="<?php echo (int) $c['id']; ?>" <?php echo ((int) $categoryVal === (int) $c['id']) ? 'selected' : ''; ?>><?php echo h($c['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="image">New cover image (optional)</label>
                <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                <p class="form-hint">Leave empty to keep the current image.</p>
            </div>
            <div class="btn-row">
                <button type="submit" name="submit" class="btn btn--primary" value="1">Save changes</button>
                <a class="btn btn--ghost" href="post.php?id=<?php echo (int) $post_id; ?>">Cancel</a>
            </div>
        </form>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
