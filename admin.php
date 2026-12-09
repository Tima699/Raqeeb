<?php
include('db.php');
include('lang.php');

// ===== حماية الصفحة: لازم يكون أدمن مسجل دخول =====
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
$admin_id = (int) $_SESSION['admin_id'];

// القسم المفتوح حالياً
$allowed_pages = ['dashboard', 'users', 'feedback', 'admins'];
$page = $_GET['page'] ?? 'dashboard';
if (!in_array($page, $allowed_pages)) { $page = 'dashboard'; }

// دالة تنفيذ حذف بسيطة
function delete_where($conn, $table, $column, $id) {
    $st = mysqli_prepare($conn, "DELETE FROM $table WHERE $column = ?");
    mysqli_stmt_bind_param($st, "i", $id);
    mysqli_stmt_execute($st);
    mysqli_stmt_close($st);
}

// ===== 1. حذف مستخدم (مع كل بياناته) =====
if (isset($_GET['delete_user'])) {
    $uid = (int) $_GET['delete_user'];
    foreach (['vehicles', 'alerts', 'locations', 'feedback'] as $table) {
        delete_where($conn, $table, 'user_id', $uid);
    }
    delete_where($conn, 'users', 'id', $uid);
    header("Location: admin.php?page=users");
    exit();
}

// ===== 2. حذف تقييم =====
if (isset($_GET['delete_feedback'])) {
    delete_where($conn, 'feedback', 'id', (int) $_GET['delete_feedback']);
    header("Location: admin.php?page=feedback");
    exit();
}

// ===== 3. حذف أدمن (ما يقدر يحذف نفسه) =====
if (isset($_GET['delete_admin'])) {
    $aid = (int) $_GET['delete_admin'];
    if ($aid !== $admin_id) {
        delete_where($conn, 'admins', 'id', $aid);
    }
    header("Location: admin.php?page=admins");
    exit();
}

// ===== 4. إضافة أدمن جديد =====
$admin_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_admin'])) {
    $new_user  = trim($_POST['username']);
    $new_email = trim($_POST['email']);
    $new_pass  = $_POST['password'];

    $st = mysqli_prepare($conn, "SELECT id FROM admins WHERE email = ?");
    mysqli_stmt_bind_param($st, "s", $new_email);
    mysqli_stmt_execute($st);
    $exists = mysqli_num_rows(mysqli_stmt_get_result($st)) > 0;
    mysqli_stmt_close($st);

    if ($exists) {
        $admin_msg = 'exists';
    } else {
        $st = mysqli_prepare($conn, "INSERT INTO admins (username, email, password) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($st, "sss", $new_user, $new_email, $new_pass);
        mysqli_stmt_execute($st);
        mysqli_stmt_close($st);
        $admin_msg = 'added';
    }
    $page = 'admins';
}

// ===== الإحصائيات العامة (بدون أي بيانات شخصية) =====
function one_value($conn, $sql) {
    $row = mysqli_fetch_assoc(mysqli_query($conn, $sql));
    return $row['v'] ?? 0;
}
$total_users    = (int) one_value($conn, "SELECT COUNT(*) AS v FROM users");
$new_this_month = (int) one_value($conn, "SELECT COUNT(*) AS v FROM users WHERE created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')");
$active_7days   = (int) one_value($conn, "SELECT COUNT(*) AS v FROM users WHERE last_login >= NOW() - INTERVAL 7 DAY");
$total_logins   = (int) one_value($conn, "SELECT COALESCE(SUM(login_count), 0) AS v FROM users");
$total_vehicles = (int) one_value($conn, "SELECT COUNT(*) AS v FROM vehicles");
$total_feedback = (int) one_value($conn, "SELECT COUNT(*) AS v FROM feedback");
$avg_rating     = round((float) one_value($conn, "SELECT COALESCE(AVG(rating), 0) AS v FROM feedback"), 1);
$drowsy_count   = (int) one_value($conn, "SELECT COUNT(*) AS v FROM alerts WHERE type = 'نعاس'");
$danger_count   = (int) one_value($conn, "SELECT COUNT(*) AS v FROM alerts WHERE type = 'خطر'");
$alerts_total   = max(1, $drowsy_count + $danger_count);

// التسجيلات آخر 6 أشهر
$months_ar = ['يناير','فبراير','مارس','أبريل','مايو','يونيو','يوليو','أغسطس','سبتمبر','أكتوبر','نوفمبر','ديسمبر'];
$months_en = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
$signups = [];
for ($i = 5; $i >= 0; $i--) {
    $key = date('Y-m', strtotime("first day of -$i month"));
    $m   = (int) date('n', strtotime("first day of -$i month")) - 1;
    $signups[$key] = ['label' => ($lang === 'ar' ? $months_ar[$m] : $months_en[$m]), 'count' => 0];
}
$res = mysqli_query($conn, "SELECT DATE_FORMAT(created_at, '%Y-%m') AS m, COUNT(*) AS c FROM users WHERE created_at >= DATE_FORMAT(CURDATE() - INTERVAL 5 MONTH, '%Y-%m-01') GROUP BY m");
while ($r = mysqli_fetch_assoc($res)) {
    if (isset($signups[$r['m']])) { $signups[$r['m']]['count'] = (int) $r['c']; }
}
$max_signups = max(1, max(array_column($signups, 'count')));

// توزيع التقييمات
$rating_dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
$res = mysqli_query($conn, "SELECT rating, COUNT(*) AS c FROM feedback GROUP BY rating");
while ($r = mysqli_fetch_assoc($res)) {
    $rating_dist[(int) $r['rating']] = (int) $r['c'];
}
$max_rating = max(1, max($rating_dist));

// أكثر السيارات تسجيلاً
$top_cars = [];
$res = mysqli_query($conn, "SELECT car_type, COUNT(*) AS c FROM vehicles GROUP BY car_type ORDER BY c DESC LIMIT 5");
while ($r = mysqli_fetch_assoc($res)) { $top_cars[] = $r; }
$max_car = max(1, $top_cars[0]['c'] ?? 1);

// المستخدمين (الاسم والإيميل والتسجيل والاستخدام فقط)
$users_res = mysqli_query($conn, "SELECT id, username, email, created_at, last_login, login_count FROM users ORDER BY id DESC");

// التقييمات والاقتراحات
$feedback_filter = (int) ($_GET['stars'] ?? 0);
if ($feedback_filter >= 1 && $feedback_filter <= 5) {
    $st = mysqli_prepare($conn, "SELECT f.*, u.username FROM feedback f LEFT JOIN users u ON u.id = f.user_id WHERE f.rating = ? ORDER BY f.created_at DESC");
    mysqli_stmt_bind_param($st, "i", $feedback_filter);
    mysqli_stmt_execute($st);
    $feedback_res = mysqli_stmt_get_result($st);
} else {
    $feedback_filter = 0;
    $feedback_res = mysqli_query($conn, "SELECT f.*, u.username FROM feedback f LEFT JOIN users u ON u.id = f.user_id ORDER BY f.created_at DESC");
}

// المدراء
$admins_res = mysqli_query($conn, "SELECT * FROM admins ORDER BY id");

$page_titles = [
    'dashboard' => t('nav_dashboard'),
    'users'     => t('nav_users'),
    'feedback'  => t('nav_feedbacks'),
    'admins'    => t('nav_admins'),
];

// رسم النجوم
function stars_html($n) {
    $n = (int) $n;
    return '<span class="gold-stars" dir="ltr">' . str_repeat('★', $n) . '<span class="off">' . str_repeat('★', 5 - $n) . '</span></span>';
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $dir ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('admin_title') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;900&family=Tajawal:wght@700;900&family=Reem+Kufi:wght@700&display=swap" rel="stylesheet">
    <style>
        :root {
            --accent: #4ea8ff;
            --danger: #ff4e4e;
            --warning: #f59e0b;
            --success: #22c55e;
            --dark-bg: #050a1a;
            --glass: rgba(255, 255, 255, 0.03);
            --glass-border: rgba(255, 255, 255, 0.06);
            --muted: rgba(224, 240, 255, 0.45);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Cairo', sans-serif; background: var(--dark-bg); color: #e0f0ff; display: flex; height: 100vh; overflow: hidden; }

        /* ===== القائمة الجانبية ===== */
        .sidebar { width: 240px; min-width: 240px; background: var(--glass); backdrop-filter: blur(10px); border-inline-end: 1px solid var(--glass-border); display: flex; flex-direction: column; padding: 24px 0; transition: all 0.3s; }
        .sidebar.collapsed { width: 70px; min-width: 70px; }
        .sidebar-logo { padding: 0 20px 20px; border-bottom: 1px solid var(--glass-border); margin-bottom: 16px; }
        .logo-name { font-family: 'Reem Kufi', sans-serif; font-size: 1.8rem; color: var(--accent); text-shadow: 0 0 15px rgba(78,168,255,0.4); white-space: nowrap; }
        .logo-badge { display: inline-block; font-size: 0.7rem; font-weight: 700; color: var(--dark-bg); background: var(--accent); padding: 1px 10px; border-radius: 20px; margin-top: 4px; }
        .sidebar.collapsed .logo-name, .sidebar.collapsed .logo-badge, .sidebar.collapsed .nav-label, .sidebar.collapsed .logout-item span:last-child { display: none; }
        .nav-item { display: flex; align-items: center; gap: 12px; padding: 12px 20px; color: rgba(224,240,255,0.5); font-size: 0.9rem; font-weight: 600; margin: 2px 10px; border-radius: 10px; text-decoration: none; white-space: nowrap; transition: 0.2s; }
        .nav-item:hover { background: rgba(78,168,255,0.08); color: white; }
        .nav-item.active { background: var(--accent); color: var(--dark-bg); box-shadow: 0 0 15px rgba(78,168,255,0.3); }
        .nav-icon { font-size: 1.1rem; width: 22px; text-align: center; flex-shrink: 0; }
        .nav-badge { margin-inline-start: auto; background: var(--danger); color: white; font-size: 0.68rem; font-weight: 800; padding: 1px 8px; border-radius: 20px; }
        .sidebar.collapsed .nav-badge { display: none; }
        .sidebar-footer { margin-top: auto; padding: 0 10px; }
        .logout-item { display: flex; align-items: center; gap: 12px; padding: 12px 20px; color: #ff6b6b; font-size: 0.9rem; font-weight: 700; border-radius: 10px; text-decoration: none; transition: 0.2s; }
        .logout-item:hover { background: rgba(255,107,107,0.08); }

        /* ===== الشريط العلوي ===== */
        .main { flex: 1; display: flex; flex-direction: column; overflow: hidden; }
        .topbar { display: flex; justify-content: space-between; align-items: center; padding: 16px 28px; background: var(--glass); backdrop-filter: blur(10px); border-bottom: 1px solid var(--glass-border); }
        .topbar-side { display: flex; align-items: center; gap: 14px; }
        .hamburger { width: 36px; height: 36px; background: rgba(78,168,255,0.08); border: 1px solid rgba(78,168,255,0.15); border-radius: 10px; display: flex; align-items: center; justify-content: center; cursor: pointer; }
        .page-title { font-family: 'Tajawal', sans-serif; font-size: 1.2rem; font-weight: 900; }
        .status-pill { font-size: 0.78rem; color: #aaa; display: flex; align-items: center; gap: 6px; }
        .status-dot { height: 9px; width: 9px; background: #2ecc71; border-radius: 50%; box-shadow: 0 0 8px #2ecc71; }
        .lang-switch { color: var(--accent); text-decoration: none; font-size: 0.82rem; font-weight: 700; border: 1px solid var(--accent); padding: 5px 14px; border-radius: 25px; transition: 0.2s; }
        .lang-switch:hover { background: var(--accent); color: var(--dark-bg); }
        .user-pill { display: flex; align-items: center; gap: 8px; background: rgba(78,168,255,0.08); border: 1px solid rgba(78,168,255,0.15); border-radius: 25px; padding: 6px 14px; font-size: 0.82rem; font-weight: 700; }
        .user-avatar { width: 26px; height: 26px; background: var(--accent); color: var(--dark-bg); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 900; }

        .content { flex: 1; overflow-y: auto; padding: 24px 28px; }

        /* ===== الكروت ===== */
        .card { background: var(--glass); border: 1px solid var(--glass-border); border-radius: 16px; }
        .card-header { padding: 14px 18px; border-bottom: 1px solid var(--glass-border); font-family: 'Tajawal', sans-serif; font-weight: 800; color: var(--accent); display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .card-header a { font-family: 'Cairo', sans-serif; font-size: 0.75rem; color: var(--muted); text-decoration: none; font-weight: 600; }
        .card-header a:hover { color: var(--accent); }
        .card-body { padding: 18px; }

        .stats-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 20px; }
        .stat-card { padding: 18px; display: flex; align-items: center; gap: 14px; }
        .stat-icon { width: 46px; height: 46px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; flex-shrink: 0; }
        .bg-blue { background: rgba(78,168,255,0.12); } .bg-green { background: rgba(34,197,94,0.12); }
        .bg-orange { background: rgba(251,146,60,0.12); } .bg-red { background: rgba(255,78,78,0.12); }
        .stat-label { font-size: 0.75rem; color: var(--muted); }
        .stat-value { font-size: 1.6rem; font-weight: 900; line-height: 1.2; }

        .dash-grid { display: grid; grid-template-columns: 1fr 340px; gap: 16px; }
        #map { height: 380px; border-radius: 0 0 16px 16px; filter: invert(90%) hue-rotate(180deg); }

        /* ===== التنبيهات ===== */
        .alert-item { background: rgba(255,255,255,0.02); padding: 11px 12px; border-radius: 10px; margin-bottom: 8px; border-inline-start: 3px solid var(--accent); }
        .alert-item.danger { border-inline-start-color: var(--danger); }
        .alert-item.warning { border-inline-start-color: var(--warning); }
        .alert-item .top { display: flex; justify-content: space-between; font-size: 0.82rem; font-weight: 800; }
        .alert-item p { font-size: 0.76rem; color: var(--muted); margin: 3px 0 0; }
        .alert-item small { font-size: 0.68rem; color: rgba(224,240,255,0.3); }

        .badge { display: inline-block; padding: 2px 10px; border-radius: 20px; font-size: 0.72rem; font-weight: 800; }
        .badge.danger { background: rgba(255,78,78,0.12); color: var(--danger); }
        .badge.warning { background: rgba(245,158,11,0.12); color: var(--warning); }
        .badge.info { background: rgba(78,168,255,0.12); color: var(--accent); }

        .filter-tabs { display: flex; gap: 6px; }
        .tab { padding: 5px 14px; border: 1px solid rgba(78,168,255,0.2); border-radius: 20px; font-size: 0.75rem; color: rgba(255,255,255,0.5); text-decoration: none; transition: 0.2s; font-family: 'Cairo', sans-serif; font-weight: 600; }
        .tab.active { background: rgba(78,168,255,0.1); color: var(--accent); border-color: var(--accent); font-weight: 800; }

        /* ===== الجداول ===== */
        .toolbar { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 16px; flex-wrap: wrap; }
        .toolbar h2 { font-family: 'Tajawal', sans-serif; font-size: 1.4rem; font-weight: 900; color: var(--accent); }
        .search-input { width: 280px; padding: 10px 14px; background: rgba(255,255,255,0.05); border: 1px solid var(--glass-border); border-radius: 10px; color: white; font-family: 'Cairo', sans-serif; outline: none; }
        .search-input:focus { border-color: var(--accent); }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: start; padding: 12px 16px; color: #777; font-size: 0.78rem; font-weight: 700; border-bottom: 1px solid var(--glass-border); }
        td { padding: 14px 16px; border-bottom: 1px solid var(--glass-border); font-size: 0.88rem; }
        tr:last-child td { border-bottom: none; }
        tbody tr:hover { background: rgba(78,168,255,0.03); }
        .muted { color: var(--muted); font-size: 0.8rem; }
        .count-pill { background: rgba(78,168,255,0.1); color: var(--accent); padding: 2px 10px; border-radius: 20px; font-weight: 800; font-size: 0.78rem; }
        .plate { background: rgba(78,168,255,0.1); border: 1px solid rgba(78,168,255,0.2); border-radius: 8px; padding: 3px 10px; font-weight: 800; color: var(--accent); font-size: 0.82rem; }
        .delete-btn { background: rgba(255,78,78,0.08); border: 1px solid rgba(255,78,78,0.2); border-radius: 8px; padding: 5px 10px; color: #ff6b6b; text-decoration: none; font-size: 0.85rem; transition: 0.2s; }
        .delete-btn:hover { background: rgba(255,78,78,0.18); }
        .empty-state { text-align: center; padding: 40px 0; color: rgba(224,240,255,0.3); font-size: 0.85rem; }

        /* ===== المدراء ===== */
        .admins-grid { display: grid; grid-template-columns: 1fr 1.3fr; gap: 16px; }
        .glass-input { width: 100%; padding: 12px 14px; margin-bottom: 14px; background: rgba(255,255,255,0.05); border: 1px solid var(--glass-border); border-radius: 10px; color: white; outline: none; font-family: 'Cairo', sans-serif; }
        .glass-input:focus { border-color: var(--accent); }
        .submit-btn { width: 100%; padding: 12px; border-radius: 50px; border: none; background: var(--accent); color: var(--dark-bg); font-weight: 800; cursor: pointer; font-family: 'Cairo', sans-serif; font-size: 0.92rem; transition: 0.2s; }
        .submit-btn:hover { box-shadow: 0 0 15px var(--accent); }
        .msg { border-radius: 10px; padding: 10px 14px; font-size: 0.85rem; margin-bottom: 14px; text-align: center; }
        .msg.ok { background: rgba(34,197,94,0.1); border: 1px solid rgba(34,197,94,0.2); color: var(--success); }
        .msg.err { background: rgba(255,78,78,0.1); border: 1px solid rgba(255,78,78,0.2); color: var(--danger); }
        .you-tag { font-size: 0.7rem; background: rgba(34,197,94,0.12); color: var(--success); padding: 1px 8px; border-radius: 20px; font-weight: 800; }

        /* ===== رسوم بيانية بسيطة ===== */
        .charts-grid { display: grid; grid-template-columns: 1.4fr 1fr; gap: 16px; margin-bottom: 16px; }
        .bar-chart { display: flex; align-items: flex-end; gap: 14px; height: 200px; padding-top: 10px; }
        .bar-col { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; height: 100%; gap: 6px; }
        .bar { width: 100%; max-width: 46px; background: linear-gradient(to top, #1a6fd4, var(--accent)); border-radius: 8px 8px 3px 3px; min-height: 4px; transition: 0.3s; }
        .bar-col:hover .bar { box-shadow: 0 0 14px rgba(78,168,255,0.5); }
        .bar-value { font-size: 0.8rem; font-weight: 800; }
        .bar-label { font-size: 0.72rem; color: var(--muted); }
        .h-row { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; font-size: 0.82rem; }
        .h-row .lbl { width: 90px; flex-shrink: 0; }
        .h-track { flex: 1; height: 10px; background: rgba(255,255,255,0.05); border-radius: 10px; overflow: hidden; }
        .h-fill { height: 100%; border-radius: 10px; background: var(--accent); }
        .h-fill.gold { background: #f5c518; } .h-fill.warn { background: var(--warning); } .h-fill.red { background: var(--danger); }
        .h-row .num { width: 44px; text-align: end; font-weight: 800; color: var(--muted); }
        .gold-stars { color: #f5c518; letter-spacing: 2px; }
        .gold-stars .off { color: rgba(255,255,255,0.15); }
        .privacy-note { display: flex; align-items: center; gap: 10px; background: rgba(34,197,94,0.06); border: 1px solid rgba(34,197,94,0.15); color: rgba(134,239,172,0.9); border-radius: 12px; padding: 10px 16px; font-size: 0.8rem; margin-bottom: 18px; }
        .three-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }
        .fb-card { padding: 16px 18px; margin-bottom: 12px; }
        .fb-top { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 6px; }
        .fb-msg { font-size: 0.88rem; line-height: 1.7; color: #e0f0ff; }
        .fb-meta { font-size: 0.72rem; color: var(--muted); margin-top: 8px; }
        .big-rating { text-align: center; padding: 10px 0 18px; }
        .big-rating .num { font-size: 3rem; font-weight: 900; line-height: 1; }
        .big-rating .gold-stars { font-size: 1.4rem; }
    </style>
</head>
<body>

<!-- ===== القائمة الجانبية ===== -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div class="logo-name"><?= t('brand') ?></div>
        <span class="logo-badge"><?= t('admin_panel') ?></span>
    </div>
    <a class="nav-item <?= $page=='dashboard'?'active':'' ?>" href="?page=dashboard"><span class="nav-icon">📊</span><span class="nav-label"><?= t('nav_dashboard') ?></span></a>
    <a class="nav-item <?= $page=='users'?'active':'' ?>" href="?page=users"><span class="nav-icon">👥</span><span class="nav-label"><?= t('nav_users') ?></span></a>
    <a class="nav-item <?= $page=='feedback'?'active':'' ?>" href="?page=feedback"><span class="nav-icon">⭐</span><span class="nav-label"><?= t('nav_feedbacks') ?></span><?php if ($total_feedback > 0): ?><span class="nav-badge" style="background:#f5c518;color:#050a1a"><?= $total_feedback ?></span><?php endif; ?></a>
    <a class="nav-item <?= $page=='admins'?'active':'' ?>" href="?page=admins"><span class="nav-icon">🛡️</span><span class="nav-label"><?= t('nav_admins') ?></span></a>
    <div class="sidebar-footer">
        <a href="logout.php" class="logout-item"><span class="nav-icon">🚪</span><span><?= t('logout') ?></span></a>
    </div>
</div>

<!-- ===== المحتوى ===== -->
<div class="main">
    <div class="topbar">
        <div class="topbar-side">
            <div class="hamburger" onclick="document.getElementById('sidebar').classList.toggle('collapsed')">☰</div>
            <div class="page-title"><?= $page_titles[$page] ?></div>
        </div>
        <div class="topbar-side">
            <span class="status-pill"><span class="status-dot"></span><?= t('system_online') ?></span>
            <a href="<?= lang_url() ?>" class="lang-switch"><?= t('switch_lang') ?></a>
            <div class="user-pill">
                <div class="user-avatar"><?= htmlspecialchars(mb_substr($_SESSION['username'] ?? 'A', 0, 1)) ?></div>
                <?= htmlspecialchars($_SESSION['username'] ?? '') ?>
            </div>
        </div>
    </div>

    <div class="content">

    <?php if ($page === 'dashboard'): ?>
        <!-- ===== الإحصائيات ===== -->
        <div class="privacy-note">🔒 <?= t('privacy_note') ?></div>

        <div class="stats-row">
            <div class="card stat-card"><div class="stat-icon bg-blue">👥</div><div><div class="stat-label"><?= t('total_users') ?></div><div class="stat-value"><?= $total_users ?></div></div></div>
            <div class="card stat-card"><div class="stat-icon bg-green">🆕</div><div><div class="stat-label"><?= t('new_this_month') ?></div><div class="stat-value"><?= $new_this_month ?></div></div></div>
            <div class="card stat-card"><div class="stat-icon bg-orange">⚡</div><div><div class="stat-label"><?= t('active_7days') ?></div><div class="stat-value"><?= $active_7days ?></div></div></div>
            <div class="card stat-card"><div class="stat-icon bg-red">📱</div><div><div class="stat-label"><?= t('total_logins') ?></div><div class="stat-value"><?= $total_logins ?></div></div></div>
        </div>

        <div class="charts-grid">
            <div class="card">
                <div class="card-header"><span>📈 <?= t('signups_chart') ?></span></div>
                <div class="card-body">
                    <div class="bar-chart">
                        <?php foreach ($signups as $s): ?>
                        <div class="bar-col">
                            <div class="bar-value"><?= $s['count'] ?></div>
                            <div class="bar" style="height: <?= round($s['count'] / $max_signups * 150) ?>px"></div>
                            <div class="bar-label"><?= $s['label'] ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><span>⭐ <?= t('avg_rating') ?></span><a href="?page=feedback"><?= t('view_all') ?></a></div>
                <div class="card-body">
                    <div class="big-rating">
                        <div class="num"><?= $avg_rating ?></div>
                        <?= stars_html(round($avg_rating)) ?>
                        <div class="muted"><?= $total_feedback ?> <?= t('reviews') ?></div>
                    </div>
                    <?php foreach ($rating_dist as $star => $c): ?>
                    <div class="h-row"><span class="lbl" dir="ltr" style="text-align:start"><?= $star ?> ★</span><div class="h-track"><div class="h-fill gold" style="width: <?= round($c / $max_rating * 100) ?>%"></div></div><span class="num"><?= $c ?></span></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="three-grid">
            <div class="card">
                <div class="card-header"><span>🔔 <?= t('alerts_ratio') ?></span><span class="muted"><?= $drowsy_count + $danger_count ?></span></div>
                <div class="card-body">
                    <div class="h-row"><span class="lbl"><?= alert_type('نعاس') ?></span><div class="h-track"><div class="h-fill warn" style="width: <?= round($drowsy_count / $alerts_total * 100) ?>%"></div></div><span class="num"><?= round($drowsy_count / $alerts_total * 100) ?>%</span></div>
                    <div class="h-row"><span class="lbl"><?= alert_type('خطر') ?></span><div class="h-track"><div class="h-fill red" style="width: <?= round($danger_count / $alerts_total * 100) ?>%"></div></div><span class="num"><?= round($danger_count / $alerts_total * 100) ?>%</span></div>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><span>🚗 <?= t('top_cars') ?></span><span class="muted"><?= $total_vehicles ?></span></div>
                <div class="card-body">
                    <?php if (empty($top_cars)): ?><div class="empty-state" style="padding:20px 0"><?= t('no_data') ?></div><?php endif; ?>
                    <?php foreach ($top_cars as $car): ?>
                    <div class="h-row"><span class="lbl"><?= htmlspecialchars($car['car_type']) ?></span><div class="h-track"><div class="h-fill" style="width: <?= round($car['c'] / $max_car * 100) ?>%"></div></div><span class="num"><?= (int)$car['c'] ?></span></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

    <?php elseif ($page === 'users'): ?>
        <!-- ===== المستخدمين ===== -->
        <div class="toolbar">
            <h2>👥 <?= t('manage_users') ?> <span class="count-pill"><?= $total_users ?></span></h2>
            <input type="text" class="search-input" id="userSearch" placeholder="<?= t('search_users') ?>" onkeyup="searchUsers()">
        </div>
        <div class="card">
            <table id="usersTable">
                <thead><tr><th>#</th><th><?= t('user') ?></th><th><?= t('email') ?></th><th><?= t('joined') ?></th><th><?= t('last_login') ?></th><th><?= t('total_logins') ?></th><th><?= t('delete') ?></th></tr></thead>
                <tbody>
                <?php if (mysqli_num_rows($users_res) == 0): ?>
                    <tr><td colspan="7"><div class="empty-state"><?= t('no_users') ?></div></td></tr>
                <?php endif; ?>
                <?php while ($u = mysqli_fetch_assoc($users_res)): ?>
                    <tr>
                        <td class="muted"><?= (int)$u['id'] ?></td>
                        <td><strong><?= htmlspecialchars($u['username']) ?></strong></td>
                        <td class="muted"><?= htmlspecialchars($u['email']) ?></td>
                        <td class="muted"><?= htmlspecialchars(substr($u['created_at'] ?? '', 0, 10)) ?></td>
                        <td class="muted"><?= $u['last_login'] ? htmlspecialchars(substr($u['last_login'], 0, 10)) : t('never') ?></td>
                        <td><span class="count-pill"><?= (int)$u['login_count'] ?></span></td>
                        <td><a href="?delete_user=<?= (int)$u['id'] ?>" class="delete-btn" onclick="return confirm(<?= htmlspecialchars(json_encode(t('confirm_delete_user'), JSON_UNESCAPED_UNICODE)) ?>)">🗑</a></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($page === 'feedback'): ?>
        <!-- ===== التقييمات والاقتراحات ===== -->
        <div class="toolbar">
            <h2>⭐ <?= t('nav_feedbacks') ?> <span class="count-pill"><?= $total_feedback ?></span></h2>
            <div class="filter-tabs">
                <a href="?page=feedback" class="tab <?= $feedback_filter==0?'active':'' ?>"><?= t('all') ?></a>
                <?php for ($n = 5; $n >= 1; $n--): ?>
                <a href="?page=feedback&stars=<?= $n ?>" class="tab <?= $feedback_filter==$n?'active':'' ?>" dir="ltr"><?= $n ?> ★</a>
                <?php endfor; ?>
            </div>
        </div>
        <?php if (mysqli_num_rows($feedback_res) == 0): ?>
            <div class="card"><div class="empty-state">⭐<br><?= t('no_feedback') ?></div></div>
        <?php endif; ?>
        <?php while ($f = mysqli_fetch_assoc($feedback_res)): ?>
            <div class="card fb-card">
                <div class="fb-top">
                    <?= stars_html($f['rating']) ?>
                    <a href="?delete_feedback=<?= (int)$f['id'] ?>" class="delete-btn" onclick="return confirm(<?= htmlspecialchars(json_encode(t('delete') . '?', JSON_UNESCAPED_UNICODE)) ?>)">🗑</a>
                </div>
                <?php if (trim($f['message']) !== ''): ?>
                    <div class="fb-msg"><?= nl2br(htmlspecialchars($f['message'])) ?></div>
                <?php endif; ?>
                <div class="fb-meta">👤 <?= htmlspecialchars($f['username'] ?? '—') ?> &nbsp;•&nbsp; 🕐 <?= htmlspecialchars($f['created_at']) ?></div>
            </div>
        <?php endwhile; ?>
    <?php elseif ($page === 'admins'): ?>
        <!-- ===== المدراء ===== -->
        <div class="toolbar"><h2>🛡️ <?= t('nav_admins') ?></h2></div>
        <div class="admins-grid">
            <div class="card">
                <div class="card-header"><span>➕ <?= t('add_admin') ?></span></div>
                <div class="card-body">
                    <?php if ($admin_msg === 'added'): ?><div class="msg ok">✅ <?= t('admin_added') ?></div><?php endif; ?>
                    <?php if ($admin_msg === 'exists'): ?><div class="msg err">⚠️ <?= t('admin_exists') ?></div><?php endif; ?>
                    <form method="POST" action="?page=admins">
                        <input type="text" name="username" placeholder="<?= t('new_admin_ph') ?>" class="glass-input" required>
                        <input type="email" name="email" placeholder="<?= t('email') ?>" class="glass-input" required>
                        <input type="password" name="password" placeholder="<?= t('password') ?>" class="glass-input" required>
                        <button type="submit" name="add_admin" class="submit-btn"><?= t('activate') ?></button>
                    </form>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><span>🛡️ <?= t('current_admins') ?></span></div>
                <table>
                    <thead><tr><th>#</th><th><?= t('user') ?></th><th><?= t('email') ?></th><th><?= t('delete') ?></th></tr></thead>
                    <tbody>
                    <?php while ($adm = mysqli_fetch_assoc($admins_res)): ?>
                        <tr>
                            <td class="muted"><?= (int)$adm['id'] ?></td>
                            <td><strong><?= htmlspecialchars($adm['username']) ?></strong> <?php if ((int)$adm['id'] === $admin_id): ?><span class="you-tag"><?= t('you') ?></span><?php endif; ?></td>
                            <td class="muted"><?= htmlspecialchars($adm['email'] ?? '—') ?></td>
                            <td>
                                <?php if ((int)$adm['id'] !== $admin_id): ?>
                                <a href="?delete_admin=<?= (int)$adm['id'] ?>" class="delete-btn" onclick="return confirm(<?= htmlspecialchars(json_encode(t('confirm_delete_admin'), JSON_UNESCAPED_UNICODE)) ?>)">🗑</a>
                                <?php else: ?><span class="muted">—</span><?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    </div>
</div>

<script>
// البحث في جدول المستخدمين
function searchUsers() {
    var q = document.getElementById('userSearch').value.toLowerCase();
    document.querySelectorAll('#usersTable tbody tr').forEach(function (row) {
        row.style.display = row.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none';
    });
}
</script>
</body>
</html>
