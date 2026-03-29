<?php
session_start();
require_once __DIR__ . '/includes/init.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if (isset($_POST['submit'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter email and password.';
    } else {
        $stmt = $conn->prepare('SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            $stmt->close();

            if ($row && password_verify($password, $row['password'])) {
                $_SESSION['user_id'] = (int) $row['id'];
                $_SESSION['user_name'] = $row['name'];
                $_SESSION['user_role'] = $row['role'];
                flash_set('success', 'Welcome back, ' . $row['name'] . '!');
                header('Location: dashboard.php');
                exit;
            }
        }
        $error = 'Invalid email or password.';
    }
}

$pageTitle = 'Log in';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container-narrow">
    <div class="auth-card">
        <h1 class="page-title" style="margin-bottom: 0.25rem;">Log in</h1>
        <p class="page-lead" style="margin-bottom: 1.25rem;">Access your dashboard and writing tools.</p>

        <?php if ($error !== ''): ?>
            <p class="form-error" role="alert"><?php echo h($error); ?></p>
        <?php endif; ?>

        <form class="form-stack" action="login.php" method="post" novalidate>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required autocomplete="email" value="<?php echo h($_POST['email'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required autocomplete="current-password">
            </div>
            <div class="btn-row">
                <button type="submit" name="submit" class="btn btn--primary" value="1">Log in</button>
                <a class="btn btn--ghost" href="register.php">Create an account</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
