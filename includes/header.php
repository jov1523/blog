<?php
if (!isset($pageTitle)) {
    $pageTitle = 'Blogpost';
}
$flash = flash_take();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo h($pageTitle); ?> · Blogpost</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <a class="skip-link" href="#main">Skip to content</a>
    <header class="site-header">
        <div class="site-header__inner">
            <a class="logo" href="index.php">Blogpost</a>
            <button type="button" class="nav-toggle" aria-expanded="false" aria-controls="site-nav" id="navToggle">Menu</button>
            <nav class="site-nav" id="site-nav" aria-label="Main">
                <a href="index.php">Home</a>
                <?php if (!empty($_SESSION['user_id'])): ?>
                    <a href="dashboard.php">Dashboard</a>
                    <?php if (can_write_posts()): ?>
                        <a href="insertpost.php">New post</a>
                    <?php endif; ?>
                    <?php if (is_admin()): ?>
                        <a href="addcategory.php">Categories</a>
                    <?php endif; ?>
                    <a href="logout.php" class="nav-muted">Log out</a>
                <?php else: ?>
                    <a href="login.php">Log in</a>
                    <a href="register.php" class="nav-accent">Register</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <?php if ($flash): ?>
        <div class="flash flash--<?php echo h($flash['type']); ?>" role="status"><?php echo h($flash['message']); ?></div>
    <?php endif; ?>
    <main id="main" class="main">
