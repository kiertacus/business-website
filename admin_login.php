<?php
session_start();
require_once 'data_init.php';

// Already logged in
if (isset($_SESSION['admin_id'])) {
    header("Location: admin_dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $user = getUserByEmail($email);

    if ($user && $user['role'] === 'admin' && password_verify($password, $user['password'])) {
        $_SESSION['admin_id']   = $user['id'];
        $_SESSION['admin_name'] = $user['name'];
        header("Location: admin_dashboard.php");
        exit;
    } else {
        $error = 'Invalid credentials. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - CarDealMax</title>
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
            max-width: 400px;
        }

        .logo-wrap {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        h1 {
            text-align: center;
            font-size: 1.6rem;
            font-weight: 500;
            color: var(--black);
            margin-bottom: 0.3rem;
        }

        .subtitle {
            text-align: center;
            color: var(--muted);
            font-size: 0.9rem;
            margin-bottom: 1.75rem;
        }

        .demo-info {
            background: #f5f5f5;
            border-left: 4px solid var(--black);
            padding: 0.85rem 1rem;
            margin-bottom: 1.75rem;
            font-size: 0.85rem;
            color: var(--text);
            line-height: 1.7;
        }

        .alert-error {
            background: var(--error-bg);
            color: var(--error-color);
            border-left: 4px solid var(--error-border);
            padding: 0.85rem 1rem;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }

        .form-group {
            margin-bottom: 1.25rem;
        }

        label {
            display: block;
            font-size: 0.88rem;
            font-weight: 500;
            color: var(--text);
            margin-bottom: 0.4rem;
        }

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

        input:focus {
            outline: none;
            border-color: var(--black);
        }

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
            letter-spacing: 0.3px;
        }

        .btn-submit:hover { background: #333; }

        .links {
            text-align: center;
            margin-top: 1.5rem;
        }

        .links a {
            color: var(--black);
            text-decoration: none;
            font-size: 0.88rem;
        }

        .links a:hover { text-decoration: underline; }

        @media (max-width: 480px) {
            .card { padding: 1.75rem 1.25rem; }
            h1 { font-size: 1.4rem; }
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="logo-wrap">🔐</div>
        <h1>Admin Login</h1>
        <p class="subtitle">CarDealMax Management Portal</p>

        <?php if ($error): ?>
            <div class="alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="demo-info">
            <strong>Demo Credentials</strong><br>
            Email: <strong>admin@dealership.com</strong><br>
            Password: <strong>admin123</strong>
        </div>

        <form method="POST">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                       required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn-submit">Login to Dashboard</button>
        </form>

        <div class="links">
            <a href="index.php">← Back to Home</a>
        </div>
    </div>
</body>
</html>
