<?php
require_once 'config.php';

require_guest();

$flash = get_flash_message();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $flash = [
            'message' => 'Email and password are required.',
            'type' => 'error',
        ];
    } else {
        $stmt = $conn->prepare("SELECT id, name, email, password FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user || !password_verify($password, $user['password'])) {
            $flash = [
                'message' => 'Invalid email or password.',
                'type' => 'error',
            ];
        } else {
            login_user($user);
            redirect_with_message('index.php', 'Welcome back, ' . $user['name'] . '.');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Library Management System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-card auth-copy">
            <p class="eyebrow">Library Manager</p>
            <h1>Welcome back</h1>
            <p class="muted">Log in to manage books, members, and borrowing activity from one dashboard.</p>
            <div class="auth-points">
                <span>Track inventory clearly</span>
                <span>Manage members faster</span>
                <span>Handle issue and return flow</span>
            </div>
        </section>

        <section class="auth-card auth-form-card">
            <div class="section-heading auth-heading">
                <div>
                    <p class="eyebrow">Sign In</p>
                    <h3>Access your account</h3>
                </div>
            </div>

            <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?>">
                    <?= sanitize($flash['message']) ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="form-grid">
                <label>
                    <span>Email</span>
                    <input type="email" name="email" required value="<?= isset($email) ? sanitize($email) : '' ?>">
                </label>

                <label>
                    <span>Password</span>
                    <input type="password" name="password" required>
                </label>

                <button type="submit" class="button primary auth-submit">Login</button>
            </form>

            <p class="auth-switch">New here? <a href="register.php">Create an account</a></p>
        </section>
    </main>
</body>
</html>
