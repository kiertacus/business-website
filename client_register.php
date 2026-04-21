<?php
session_start();
require_once 'data_init.php';

// Already logged in
if (isset($_SESSION['client_id'])) {
    header("Location: client_dashboard.php");
    exit;
}

$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name             = trim($_POST['name'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($name))                                        $errors[] = 'Full name is required.';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
    if (strlen($password) < 6)                               $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm_password)                     $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $newUser = addUser($name, $email, $password, 'client');
        if ($newUser === false) {
            $errors[] = 'An account with this email already exists.';
        } else {
            // Auto-login
            $_SESSION['client_id']    = $newUser['id'];
            $_SESSION['client_name']  = $newUser['name'];
            $_SESSION['client_email'] = $newUser['email'];
            header("Location: client_dashboard.php");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - CarDealMax</title>
    <style>
        :root {
            --bg:           #efefef;
            --white:        #ffffff;
            --black:        #000000;
            --text:         #1a1a1a;
            --muted:        #666666;
            --border:       #dddddd;
            --shadow:       0 4px 12px rgba(0,0,0,0.1);
            --error-bg:     #fff0f0;
            --error-color:  #721c24;
            --error-border: #721c24;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Helvetica Neue', sans-serif;
            background: var(--bg);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .card {
            background: var(--white);
            padding: 2.5rem 2rem;
            box-shadow: var(--shadow);
            width: 100%;
            max-width: 440px;
        }

        .logo-wrap { text-align: center; font-size: 2.5rem; margin-bottom: 1rem; }

        h1 { text-align: center; font-size: 1.6rem; font-weight: 500; color: var(--black); margin-bottom: 0.3rem; }
        .subtitle { text-align: center; color: var(--muted); font-size: 0.9rem; margin-bottom: 1.75rem; }

        .alert-error {
            background: var(--error-bg);
            color: var(--error-color);
            border-left: 4px solid var(--error-border);
            padding: 0.85rem 1rem;
            margin-bottom: 1.5rem;
            font-size: 0.88rem;
        }

        .alert-error ul { list-style: none; }
        .alert-error li { padding: 0.2rem 0; }
        .alert-error li::before { content: '• '; }

        .form-group { margin-bottom: 1.25rem; }

        label { display: block; font-size: 0.88rem; font-weight: 500; color: var(--text); margin-bottom: 0.4rem; }

        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border);
            font-size: 0.95rem;
            font-family: inherit;
            color: var(--text);
            background: var(--white);
            transition: border-color 0.2s;
        }

        input:focus { outline: none; border-color: var(--black); }

        .btn-submit {
            width: 100%;
            padding: 12px;
            background: var(--black);
            color: var(--white);
            border: none;
            font-size: 0.95rem;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-submit:hover { background: #333; }

        .links { text-align: center; margin-top: 1.5rem; font-size: 0.88rem; }
        .links a { color: var(--black); text-decoration: none; }
        .links a:hover { text-decoration: underline; }

        @media (max-width: 480px) {
            .card { padding: 1.75rem 1.25rem; }
            h1 { font-size: 1.4rem; }
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="logo-wrap">✨</div>
        <h1>Create Account</h1>
        <p class="subtitle">Join CarDealMax Today</p>

        <?php if (!empty($errors)): ?>
            <div class="alert-error">
                <ul>
                    <?php foreach ($errors as $e): ?>
                        <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name"
                       value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                       required autofocus>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                       required>
            </div>
            <div class="form-group">
                <label for="password">Password <span style="color:var(--muted);font-weight:400;">(min. 6 characters)</span></label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            <button type="submit" class="btn-submit">Create Account</button>
        </form>

        <div class="links">
            Already have an account? <a href="client_login.php">Login here</a> &nbsp;|&nbsp; <a href="index.php">Back to Home</a>
        </div>
    </div>
</body>
</html>
