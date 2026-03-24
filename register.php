<?php
require_once 'config.php';

require_guest();

$flash = get_flash_message();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($name === '' || $email === '' || $password === '' || $confirmPassword === '') {
        $flash = [
            'message' => 'All fields are required.',
            'type' => 'error',
        ];
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $flash = [
            'message' => 'Please enter a valid email address.',
            'type' => 'error',
        ];
    } elseif (strlen($password) < 6) {
        $flash = [
            'message' => 'Password must be at least 6 characters long.',
            'type' => 'error',
        ];
    } elseif ($password !== $confirmPassword) {
        $flash = [
            'message' => 'Passwords do not match.',
            'type' => 'error',
        ];
    } else {
        $checkStmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $checkStmt->bind_param('s', $email);
        $checkStmt->execute();
        $existingUser = $checkStmt->get_result()->fetch_assoc();
        $checkStmt->close();

        if ($existingUser) {
            $flash = [
                'message' => 'An account with this email already exists.',
                'type' => 'error',
            ];
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
            $stmt->bind_param('sss', $name, $email, $hashedPassword);
            $stmt->execute();
            $userId = $stmt->insert_id;
            $stmt->close();

            login_user([
                'id' => $userId,
                'name' => $name,
                'email' => $email,
            ]);

            redirect_with_message('index.php', 'Account created successfully.');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Library Management System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
    <main class="auth-shell">
        <section class="auth-card auth-copy">
            <p class="eyebrow">Library Manager</p>
            <h1>Create your account</h1>
            <p class="muted">Set up an admin account to start managing the library dashboard securely.</p>
            <div class="auth-points">
                <span>Private admin access</span>
                <span>Simple daily workflow</span>
                <span>Clean library dashboard</span>
            </div>
        </section>

        <section class="auth-card auth-form-card">
            <div class="section-heading auth-heading">
                <div>
                    <p class="eyebrow">Register</p>
                    <h3>Open a new account</h3>
                </div>
            </div>

            <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] ?>">
                    <?= sanitize($flash['message']) ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="form-grid">
                <label>
                    <span>Full Name</span>
                    <input type="text" name="name" required value="<?= isset($name) ? sanitize($name) : '' ?>">
                </label>

                <label>
                    <span>Email</span>
                    <input type="email" name="email" required value="<?= isset($email) ? sanitize($email) : '' ?>">
                </label>

                <label>
                    <span>Password</span>
                    <input type="password" name="password" required>
                </label>

                <label>
                    <span>Confirm Password</span>
                    <input type="password" name="confirm_password" required>
                </label>

                <button type="submit" class="button primary auth-submit">Register</button>
            </form>

            <p class="auth-switch">Already have an account? <a href="login.php">Login</a></p>
        </section>
    </main>
</body>
</html>
