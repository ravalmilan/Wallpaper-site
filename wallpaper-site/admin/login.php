<?php
session_start();
include("../includes/db.php");

$error = "";
$email = "";

// Agar already login hai
if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = "Email and password are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        $stmt = $conn->prepare("SELECT id, username, email, password FROM admins WHERE email = ? LIMIT 1");

        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $admin = $result->fetch_assoc();

                if (password_verify($password, $admin['password'])) {
                    session_regenerate_id(true);

                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_username'] = $admin['username'];

                    header("Location: dashboard.php");
                    exit;
                } else {
                    $error = "Incorrect email or password.";
                }
            } else {
                $error = "Incorrect email or password.";
            }

            $stmt->close();
        } else {
            $error = "Something went wrong. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background:
                radial-gradient(circle at top left, #1e1b4b 0%, transparent 30%),
                radial-gradient(circle at bottom right, #312e81 0%, transparent 30%),
                #0b0b0f;
            color: #fff;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-wrap {
            width: 100%;
            max-width: 430px;
        }

        .login-card {
            background: rgba(24, 24, 27, 0.95);
            border: 1px solid #27272a;
            border-radius: 22px;
            padding: 32px 28px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35);
        }

        .brand {
            text-align: center;
            margin-bottom: 28px;
        }

        .brand h1 {
            margin: 0 0 8px;
            font-size: 30px;
        }

        .brand p {
            margin: 0;
            color: #a1a1aa;
            font-size: 14px;
            line-height: 1.6;
        }

        .message {
            padding: 12px 14px;
            border-radius: 12px;
            margin-bottom: 18px;
            font-size: 14px;
        }

        .message.error {
            background: #451a1a;
            border: 1px solid #7f1d1d;
            color: #fecaca;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            color: #d4d4d8;
            margin-bottom: 8px;
        }

        .input-wrap {
            position: relative;
        }

        .form-control {
            width: 100%;
            padding: 13px 14px;
            border-radius: 12px;
            border: 1px solid #2f2f35;
            background: #111114;
            color: #fff;
            outline: none;
            font-size: 14px;
        }

        .form-control:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
        }

        .password-field {
            padding-right: 92px;
        }

        .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: #a5b4fc;
            cursor: pointer;
            font-size: 13px;
            padding: 6px 8px;
        }

        .toggle-password:hover {
            color: #c7d2fe;
        }

        .helper-text {
            color: #8b8b95;
            font-size: 12px;
            margin-top: 6px;
        }

        .login-btn {
            width: 100%;
            background: linear-gradient(135deg, #4f46e5, #6366f1);
            color: #fff;
            border: none;
            padding: 14px 18px;
            border-radius: 12px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 700;
            transition: 0.2s ease;
        }

        .login-btn:hover {
            transform: translateY(-1px);
            opacity: 0.96;
        }

        .footer-note {
            text-align: center;
            margin-top: 18px;
            color: #71717a;
            font-size: 12px;
        }

        @media (max-width: 480px) {
            .login-card {
                padding: 24px 18px;
                border-radius: 18px;
            }

            .brand h1 {
                font-size: 26px;
            }
        }
    </style>
</head>
<body>

    <div class="login-wrap">
        <div class="login-card">
            <div class="brand">
                <h1>Admin Login</h1>
                <p>Sign in to manage wallpapers, categories, SEO details, and website content.</p>
            </div>

            <?php if (!empty($error)) : ?>
                <div class="message error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="" novalidate>
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <div class="input-wrap">
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            placeholder="Enter admin email"
                            value="<?php echo htmlspecialchars($email); ?>"
                            required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrap">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control password-field"
                            placeholder="Enter password"
                            required>
                        <button type="button" class="toggle-password" onclick="togglePassword()">Show</button>
                    </div>
                    <div class="helper-text">Use your admin credentials to access the dashboard.</div>
                </div>

                <button type="submit" class="login-btn">Login to Dashboard</button>
            </form>

            <div class="footer-note">
                Protected admin access
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleBtn = document.querySelector('.toggle-password');

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleBtn.textContent = 'Hide';
            } else {
                passwordInput.type = 'password';
                toggleBtn.textContent = 'Show';
            }
        }
    </script>
</body>
</html>