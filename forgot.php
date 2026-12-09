<?php
include('db.php');
include('lang.php');

// المرحلة الحالية: email ← question ← done
$step  = 'email';
$error = '';

// حد أقصى للمحاولات الخاطئة (حماية من التخمين)
$_SESSION['reset_tries'] = $_SESSION['reset_tries'] ?? 0;

// زر "البدء من جديد"
if (isset($_GET['restart'])) {
    unset($_SESSION['reset_uid'], $_SESSION['reset_q']);
}

// لو المستخدم كتب إيميله وفيه سؤال، ننتقل لمرحلة السؤال
if (isset($_SESSION['reset_uid'])) {
    $step = 'question';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if ($_SESSION['reset_tries'] >= 5) {
        $error = t('too_many');
    }

    // ===== المرحلة 1: التحقق من الإيميل =====
    elseif (isset($_POST['check_email'])) {
        $email = trim($_POST['email']);
        $st = mysqli_prepare($conn, "SELECT id, security_question FROM users WHERE email = ?");
        mysqli_stmt_bind_param($st, "s", $email);
        mysqli_stmt_execute($st);
        $u = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

        if (!$u) {
            $error = t('email_not_found');
        } elseif (empty($u['security_question'])) {
            $error = t('no_question');
        } else {
            $_SESSION['reset_uid'] = (int) $u['id'];
            $_SESSION['reset_q']   = $u['security_question'];
            $step = 'question';
        }
    }

    // ===== المرحلة 2: التحقق من الجواب وتغيير كلمة المرور =====
    elseif (isset($_POST['reset_password']) && isset($_SESSION['reset_uid'])) {
        $uid     = (int) $_SESSION['reset_uid'];
        $answer  = mb_strtolower(trim($_POST['security_answer']));
        $pass1   = $_POST['new_password'];
        $pass2   = $_POST['confirm_password'];

        $st = mysqli_prepare($conn, "SELECT security_answer FROM users WHERE id = ?");
        mysqli_stmt_bind_param($st, "i", $uid);
        mysqli_stmt_execute($st);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st));

        if (!$row || !password_verify($answer, $row['security_answer'])) {
            $_SESSION['reset_tries']++;
            $error = t('wrong_answer');
        } elseif (strlen($pass1) < 6) {
            $error = t('pass_short');
        } elseif ($pass1 !== $pass2) {
            $error = t('pass_mismatch');
        } else {
            $hashed = password_hash($pass1, PASSWORD_BCRYPT);
            $st = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");
            mysqli_stmt_bind_param($st, "si", $hashed, $uid);
            mysqli_stmt_execute($st);

            unset($_SESSION['reset_uid'], $_SESSION['reset_q']);
            $_SESSION['reset_tries'] = 0;
            $step = 'done';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $dir ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('forgot_title') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;900&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Cairo', sans-serif;
            background-color: #050a1a;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
            padding: 30px 15px;
        }
        .lang-switch {
            position: absolute; top: 25px; inset-inline-end: 30px;
            color: #4ea8ff; text-decoration: none; font-weight: 700;
            border: 1px solid #4ea8ff; padding: 6px 18px; border-radius: 50px; transition: 0.3s;
        }
        .lang-switch:hover { background: #4ea8ff; color: #050a1a; }
        .box {
            background: rgba(255, 255, 255, 0.05);
            padding: 40px;
            border-radius: 25px;
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            width: 100%;
            max-width: 420px;
            text-align: center;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.6);
        }
        .icon { font-size: 2.6rem; margin-bottom: 8px; }
        h2 { color: #4ea8ff; font-weight: 900; font-size: 1.6rem; margin-bottom: 6px; }
        .sub { color: #aaa; font-size: 0.9rem; margin-bottom: 28px; }
        form { display: flex; flex-direction: column; gap: 14px; }
        input {
            width: 100%; padding: 14px 18px; border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.1); background: rgba(255, 255, 255, 0.07);
            color: white; font-family: 'Cairo', sans-serif; outline: none; transition: 0.3s;
        }
        input:focus { border-color: #4ea8ff; background: rgba(255, 255, 255, 0.12); }
        .question {
            background: rgba(78,168,255,0.08); border: 1px solid rgba(78,168,255,0.2);
            border-radius: 12px; padding: 12px 14px; text-align: start;
        }
        .question small { display: block; color: #4ea8ff; font-size: 0.75rem; font-weight: 700; margin-bottom: 4px; }
        .question div { font-weight: 700; font-size: 0.95rem; }
        button {
            width: 100%; padding: 14px; border-radius: 50px; border: none;
            background: linear-gradient(45deg, #4ea8ff, #3a8ee6); color: #050a1a;
            font-weight: 900; font-size: 1.05rem; cursor: pointer; transition: 0.3s;
            font-family: 'Cairo', sans-serif; margin-top: 6px;
        }
        button:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(78, 168, 255, 0.4); }
        .error {
            background: rgba(255,78,78,0.1); border: 1px solid rgba(255,78,78,0.25); color: #ff6b6b;
            border-radius: 10px; padding: 10px; margin-bottom: 16px; font-size: 0.85rem;
        }
        .success {
            background: rgba(34,197,94,0.1); border: 1px solid rgba(34,197,94,0.25); color: #22c55e;
            border-radius: 12px; padding: 16px; margin-bottom: 20px; font-size: 0.95rem; font-weight: 700;
        }
        .links { margin-top: 24px; padding-top: 18px; border-top: 1px solid rgba(255,255,255,0.05); font-size: 0.85rem; }
        .links a { color: #4ea8ff; text-decoration: none; font-weight: 700; display: block; margin-bottom: 8px; }
        .links a.muted { color: #666; font-weight: 400; font-size: 0.8rem; }
        .steps { display: flex; justify-content: center; gap: 8px; margin-bottom: 22px; }
        .steps span { width: 34px; height: 5px; border-radius: 5px; background: rgba(255,255,255,0.1); }
        .steps span.on { background: #4ea8ff; }
    </style>
</head>
<body>

    <a href="<?= lang_url() ?>" class="lang-switch"><?= t('switch_lang') ?></a>

    <div class="box">
        <div class="icon"><?= $step === 'done' ? '✅' : '🔐' ?></div>
        <h2><?= t('forgot_head') ?></h2>

        <!-- مؤشر المراحل -->
        <div class="steps">
            <span class="on"></span>
            <span class="<?= $step !== 'email' ? 'on' : '' ?>"></span>
            <span class="<?= $step === 'done' ? 'on' : '' ?>"></span>
        </div>

        <?php if ($error): ?>
            <div class="error">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($step === 'email'): ?>
            <!-- المرحلة 1: الإيميل -->
            <p class="sub"><?= t('forgot_sub') ?></p>
            <form method="POST">
                <input type="email" name="email" placeholder="<?= t('email') ?>" required>
                <button type="submit" name="check_email"><?= t('next') ?></button>
            </form>

        <?php elseif ($step === 'question'): ?>
            <!-- المرحلة 2: سؤال الأمان + كلمة مرور جديدة -->
            <p class="sub"><?= t('forgot_sub') ?></p>
            <form method="POST">
                <div class="question">
                    <small><?= t('security_q') ?></small>
                    <div><?= t($_SESSION['reset_q']) ?></div>
                </div>
                <input type="text" name="security_answer" placeholder="<?= t('security_a_ph') ?>" required>
                <input type="password" name="new_password" placeholder="<?= t('new_password') ?>" minlength="6" required>
                <input type="password" name="confirm_password" placeholder="<?= t('confirm_password') ?>" minlength="6" required>
                <button type="submit" name="reset_password"><?= t('reset_btn') ?></button>
            </form>

        <?php else: ?>
            <!-- المرحلة 3: تم -->
            <div class="success"><?= t('reset_success') ?></div>
            <form action="login.php"><button type="submit"><?= t('login_btn') ?></button></form>
        <?php endif; ?>

        <div class="links">
            <?php if ($step === 'question'): ?>
                <a href="?restart=1" class="muted">↻ <?= t('email') ?></a>
            <?php endif; ?>
            <a href="login.php"><?= t('back_login') ?></a>
        </div>
    </div>

</body>
</html>
