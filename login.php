<?php
include('db.php');
include('lang.php');

// دالة تتحقق من كلمة المرور (تدعم المشفرة والقديمة العادية)
function check_password($input, $stored) {
    return password_verify($input, $stored) || $input === $stored;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    // 1. البحث في جدول المدراء (admins)
    $st = mysqli_prepare($conn, "SELECT * FROM admins WHERE email = ?");
    mysqli_stmt_bind_param($st, "s", $email);
    mysqli_stmt_execute($st);
    $admin_data = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

    // 2. البحث في جدول المستخدمين (users)
    $st = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ?");
    mysqli_stmt_bind_param($st, "s", $email);
    mysqli_stmt_execute($st);
    $user_data = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

    if ($admin_data && check_password($password, $admin_data['password'])) {
        $_SESSION['admin_id'] = $admin_data['id'];
        $_SESSION['username'] = $admin_data['username'];

        echo "<script>alert(" . json_encode(t('welcome_admin'), JSON_UNESCAPED_UNICODE) . "); window.location.href='admin.php';</script>";
    }
    elseif ($user_data && check_password($password, $user_data['password'])) {
        $_SESSION['user_id'] = $user_data['id'];
        $_SESSION['username'] = $user_data['username'];

        // تسجيل مرة استخدام جديدة (للإحصائيات)
        $uid = (int) $user_data['id'];
        mysqli_query($conn, "UPDATE users SET last_login = NOW(), login_count = login_count + 1 WHERE id = $uid");

        echo "<script>alert(" . json_encode(t('login_success'), JSON_UNESCAPED_UNICODE) . "); window.location.href='user.php';</script>";
    }
    else {
        echo "<script>alert(" . json_encode(t('login_error'), JSON_UNESCAPED_UNICODE) . ");</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $dir ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('login_title') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;900&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Cairo', sans-serif;
            background-color: #050a1a;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
            overflow: hidden;
        }

        /* زر تغيير اللغة */
        .lang-switch {
            position: absolute;
            top: 25px;
            inset-inline-end: 30px;
            color: #4ea8ff;
            text-decoration: none;
            font-weight: 700;
            border: 1px solid #4ea8ff;
            padding: 6px 18px;
            border-radius: 50px;
            transition: 0.3s;
        }
        .lang-switch:hover { background: #4ea8ff; color: #050a1a; }

        .login-container {
            background: rgba(255, 255, 255, 0.05);
            padding: 45px;
            border-radius: 25px;
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            width: 100%;
            max-width: 420px;
            text-align: center;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.6);
        }

        .logo-text {
            color: #4ea8ff;
            font-size: 2.5rem;
            font-weight: 900;
            margin-bottom: 10px;
            text-shadow: 0 0 20px rgba(78, 168, 255, 0.3);
        }

        p { color: #aaa; margin-bottom: 35px; font-size: 0.95rem; }

        form { display: flex; flex-direction: column; gap: 15px; }

        input {
            width: 100%;
            padding: 15px 20px;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(255, 255, 255, 0.07);
            color: white;
            font-family: 'Cairo', sans-serif;
            outline: none;
            transition: 0.3s ease;
        }

        input:focus {
            border-color: #4ea8ff;
            background: rgba(255, 255, 255, 0.12);
            box-shadow: 0 0 15px rgba(78, 168, 255, 0.2);
        }

        button {
            width: 100%;
            padding: 14px;
            border-radius: 50px;
            border: none;
            background: linear-gradient(45deg, #4ea8ff, #3a8ee6);
            color: #050a1a;
            font-weight: 900;
            font-size: 1.1rem;
            cursor: pointer;
            transition: 0.4s;
            margin-top: 15px;
        }

        button:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(78, 168, 255, 0.5);
        }

        .forgot-link {
            align-self: flex-end;
            color: #4ea8ff;
            text-decoration: none;
            font-size: 0.82rem;
            font-weight: 600;
            margin-top: -5px;
        }
        .forgot-link:hover { text-decoration: underline; }

        .footer-links {
            margin-top: 30px;
            font-size: 0.9rem;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
        }

        .footer-links a {
            color: #4ea8ff;
            text-decoration: none;
            font-weight: 700;
        }

        .back-home {
            display: block;
            margin-top: 15px;
            color: #666 !important;
            font-size: 0.8rem;
        }
    </style>
</head>
<body>

    <!-- زر تغيير اللغة -->
    <a href="<?= lang_url() ?>" class="lang-switch"><?= t('switch_lang') ?></a>

    <div class="login-container">
        <h2 class="logo-text"><?= t('brand') ?></h2>
        <p><?= t('login_sub') ?></p>

        <form method="POST" action="">
            <input type="email" name="email" placeholder="<?= t('email') ?>" required>
            <input type="password" name="password" placeholder="<?= t('password') ?>" required>
            <a href="forgot.php" class="forgot-link"><?= t('forgot_link') ?></a>
            <button type="submit"><?= t('login_btn') ?></button>
        </form>

        <div class="footer-links">
            <div><?= t('no_account') ?> <a href="signup.php"><?= t('signup_now') ?></a></div>
            <a href="index.php" class="back-home"><?= t('back_home') ?></a>
        </div>
    </div>

</body>
</html>
