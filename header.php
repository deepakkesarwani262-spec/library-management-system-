<?php
$flash = get_flash_message();
$user = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library Management System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="page-shell">
        <aside class="sidebar" data-sidebar>
            <div class="sidebar-inner">
                <div class="brand-row">
                    <a href="index.php" class="brand-mark" aria-label="Library Manager home">
                        <span class="brand-icon">LM</span>
                        <span>
                            <p class="eyebrow">Library</p>
                            <h1>Manager</h1>
                        </span>
                    </a>

                    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-navigation" data-nav-toggle>
                        <span></span>
                        <span></span>
                        <span></span>
                    </button>
                </div>

                <nav class="nav-links" id="primary-navigation">
                    <a href="index.php" class="<?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>" <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'aria-current="page"' : '' ?>>Dashboard</a>
                    <a href="books.php" class="<?= basename($_SERVER['PHP_SELF']) === 'books.php' ? 'active' : '' ?>" <?= basename($_SERVER['PHP_SELF']) === 'books.php' ? 'aria-current="page"' : '' ?>>Books</a>
                    <a href="members.php" class="<?= basename($_SERVER['PHP_SELF']) === 'members.php' ? 'active' : '' ?>" <?= basename($_SERVER['PHP_SELF']) === 'members.php' ? 'aria-current="page"' : '' ?>>Members</a>
                    <a href="issues.php" class="<?= basename($_SERVER['PHP_SELF']) === 'issues.php' ? 'active' : '' ?>" <?= basename($_SERVER['PHP_SELF']) === 'issues.php' ? 'aria-current="page"' : '' ?>>Issue / Return</a>
                </nav>
            </div>

        </aside>

        <main class="main-content">
            <header class="topbar">
                <div>
                    <p class="eyebrow">Admin Panel</p>
                    <h2>Library Management System</h2>
                </div>
                <div class="topbar-actions">
                    <?php if ($user): ?>
                        <div class="user-chip">
                            <strong><?= sanitize($user['name']) ?></strong>
                            <span><?= sanitize($user['email']) ?></span>
                        </div>
                    <?php endif; ?>
                    <a href="logout.php" class="button secondary topbar-button">Logout</a>
                </div>
            </header>

            <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?>">
                    <?= sanitize($flash['message']) ?>
                </div>
            <?php endif; ?>
