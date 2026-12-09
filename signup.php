<?php
include('db.php');
include('lang.php');

$signup_error = '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['signup_btn'])) {
    $user     = trim($_POST['username']);
    $email    = trim($_POST['email']);
    $pass     = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $question = $_POST['security_question'] ?? '';
    // الجواب يتحفظ مشفر وبحروف صغيرة عشان المقارنة تكون مرنة
    $answer   = password_hash(mb_strtolower(trim($_POST['security_answer'] ?? '')), PASSWORD_BCRYPT);

    // التأكد إن الإيميل مو مسجل قبل
    $st = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
    mysqli_stmt_bind_param($st, "s", $email);
    mysqli_stmt_execute($st);
    if (mysqli_num_rows(mysqli_stmt_get_result($st)) > 0) {
        $signup_error = t('admin_exists');
    } else {
        $st = mysqli_prepare($conn, "INSERT INTO users (username, email, password, security_question, security_answer) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($st, "sssss", $user, $email, $pass, $question, $answer);
        mysqli_stmt_execute($st);
        echo "<script>alert(" . json_encode(t('signup_success'), JSON_UNESCAPED_UNICODE) . "); window.location.href='login.php';</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $dir ?>">
<head>
    <meta charset="UTF-8">
    <title><?= t('signup_title') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;900&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Cairo', sans-serif;
            background-color: #050a1a;
            color: white;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 30px 0;
            box-sizing: border-box;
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
        .card {
            background: rgba(255, 255, 255, 0.05);
            padding: 40px;
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            width: 380px;
            text-align: center;
            backdrop-filter: blur(10px);
        }
        input {
            width: 100%;
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(255, 255, 255, 0.05);
            color: white;
            box-sizing: border-box;
            outline: none;
            font-family: 'Cairo', sans-serif;
        }
        input:focus, select:focus { border-color: #4ea8ff; }
        select {
            width: 100%;
            padding: 12px;
            margin-bottom: 10px;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(255, 255, 255, 0.05);
            color: white;
            outline: none;
            font-family: 'Cairo', sans-serif;
        }
        select option { background: #0d1b2e; }
        .sq-box { background: rgba(78,168,255,0.04); border: 1px dashed rgba(78,168,255,0.2); border-radius: 12px; padding: 12px; margin-bottom: 15px; text-align: start; }
        .sq-label { font-size: 0.8rem; font-weight: 700; color: #4ea8ff; margin-bottom: 8px; }
        .sq-hint { font-size: 0.7rem; color: #777; }
        .btn {
            width: 100%;
            padding: 12px;
            border-radius: 50px;
            border: none;
            background: #4ea8ff;
            color: #050a1a;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
            font-family: 'Cairo', sans-serif;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(78, 168, 255, 0.3);
        }
        .links-container { margin-top: 20px; font-size: 0.85rem; }
        .links-container a { color: #4ea8ff; text-decoration: none; display: block; margin-bottom: 10px; }
        .back-link { color: #666 !important; font-size: 0.75rem; }
    </style>
</head>
<body>
    <!-- زر تغيير اللغة -->
    <a href="<?= lang_url() ?>" class="lang-switch"><?= t('switch_lang') ?></a>

    <div class="card">
        <h2 style="color: #4ea8ff; font-weight: 900; margin-bottom: 10px;"><?= t('brand') ?></h2>
        <p style="color: #ccc; margin-bottom: 25px;"><?= t('signup_sub') ?></p>

        <?php if ($signup_error): ?>
            <div style="background:rgba(255,78,78,0.1);border:1px solid rgba(255,78,78,0.25);color:#ff6b6b;border-radius:10px;padding:10px;margin-bottom:15px;font-size:0.85rem;">⚠️ <?= $signup_error ?></div>
        <?php endif; ?>
        <form method="POST">
            <input type="text" name="username" placeholder="<?= t('username') ?>" required>
            <input type="email" name="email" placeholder="<?= t('email') ?>" required>
            <input type="password" name="password" placeholder="<?= t('password') ?>" minlength="6" required>

            <!-- سؤال الأمان لاستعادة كلمة المرور -->
            <div class="sq-box">
                <div class="sq-label">🔐 <?= t('security_q') ?></div>
                <select name="security_question" required>
                    <option value="" disabled selected><?= t('choose_q') ?></option>
                    <option value="sq1"><?= t('sq1') ?></option>
                    <option value="sq2"><?= t('sq2') ?></option>
                    <option value="sq3"><?= t('sq3') ?></option>
                    <option value="sq4"><?= t('sq4') ?></option>
                </select>
                <input type="text" name="security_answer" placeholder="<?= t('security_a_ph') ?>" required style="margin-bottom:6px;">
                <div class="sq-hint"><?= t('security_hint') ?></div>
            </div>

            <button type="submit" name="signup_btn" class="btn"><?= t('signup_btn') ?></button>
        </form>

        <div class="links-container">
            <a href="login.php"><?= t('have_account') ?> <strong><?= t('login_now') ?></strong></a>
            <a href="index.php" class="back-link"><?= t('back_home') ?></a>
        </div>
    </div>
</body>
</html>
