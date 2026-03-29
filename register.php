<?php
session_start();
require_once __DIR__ . '/includes/init.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if (isset($_POST['submit'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'subscriber';

    if (!in_array($role, ['author', 'subscriber'], true)) {
        $role = 'subscriber';
    }

    if ($name === '' || $email === '' || $password === '') {
        $error = 'All fields are required.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } else {
        $check = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        if ($check) {
            $check->bind_param('s', $email);
            $check->execute();
            $check->store_result();
            if ($check->num_rows > 0) {
                $error = 'That email is already registered.';
            }
            $check->close();
        }

        if ($error === '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
            if ($stmt) {
                $stmt->bind_param('ssss', $name, $email, $hash, $role);
                if ($stmt->execute()) {
                    $stmt->close();
                    flash_set('success', 'Account created. You can log in now.');
                    header('Location: login.php');
                    exit;
                }
                $error = 'Could not register: ' . $stmt->error;
                $stmt->close();
            } else {
                $error = 'Database error. Please try again.';
            }
        }
    }
}

$pageTitle = 'Register';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container-narrow">
    <div class="auth-card">
        <h1 class="page-title" style="margin-bottom: 0.25rem;">Register</h1>
        <p class="page-lead" style="margin-bottom: 1.25rem;">Join as a reader or request author access.</p>

        <?php if ($error !== ''): ?>
            <p class="form-error" role="alert"><?php echo h($error); ?></p>
        <?php endif; ?>

        <form class="form-stack" action="register.php" method="post" novalidate>
            <div class="form-group">
                <label for="name">Name</label>
                <input type="text" id="name" name="name" required autocomplete="name" value="<?php echo h($_POST['name'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required autocomplete="email" value="<?php echo h($_POST['email'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required autocomplete="new-password" minlength="8">
                <p class="form-hint">At least 8 characters.</p>
            </div>
            <div class="form-group">
                <label for="role">Account type</label>
                <select id="role" name="role" required>
                    <option value="subscriber" <?php echo (($_POST['role'] ?? '') === 'subscriber') ? 'selected' : ''; ?>>Subscriber — read and comment later</option>
                    <option value="author" <?php echo (($_POST['role'] ?? '') === 'author') ? 'selected' : ''; ?>>Author — write posts</option>
                </select>
            </div>
            <div class="btn-row">
                <button type="submit" name="submit" class="btn btn--primary" value="1">Register</button>
                <a class="btn btn--ghost" href="login.php">Already have an account</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
