<?php
include('db.php');
include('lang.php');
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$user_id = (int) $_SESSION['user_id'];

// بيانات المستخدم
$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$user_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

// آخر موقع
$stmt2 = mysqli_prepare($conn, "SELECT latitude, longitude FROM locations WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
mysqli_stmt_bind_param($stmt2, "i", $user_id);
mysqli_stmt_execute($stmt2);
$loc_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt2));
mysqli_stmt_close($stmt2);
$lat = $loc_data['latitude'] ?? '24.7136';
$lng = $loc_data['longitude'] ?? '46.6753';

// عدد التنبيهات
$stmt3 = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM alerts WHERE user_id = ?");
mysqli_stmt_bind_param($stmt3, "i", $user_id);
mysqli_stmt_execute($stmt3);
$alerts_count = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt3));
mysqli_stmt_close($stmt3);

// جلب التنبيهات
$filter = $_GET['filter'] ?? 'all';
if ($filter !== 'all') {
    $stmt4 = mysqli_prepare($conn, "SELECT * FROM alerts WHERE user_id = ? AND type = ? ORDER BY created_at DESC");
    mysqli_stmt_bind_param($stmt4, "is", $user_id, $filter);
} else {
    $stmt4 = mysqli_prepare($conn, "SELECT * FROM alerts WHERE user_id = ? ORDER BY created_at DESC");
    mysqli_stmt_bind_param($stmt4, "i", $user_id);
}
mysqli_stmt_execute($stmt4);
$alerts_result = mysqli_stmt_get_result($stmt4);

// حذف مركبة
if (isset($_GET['delete_vehicle'])) {
    $vid = (int) $_GET['delete_vehicle'];
    $dstmt = mysqli_prepare($conn, "DELETE FROM vehicles WHERE id = ? AND user_id = ?");
    mysqli_stmt_bind_param($dstmt, "ii", $vid, $user_id);
    mysqli_stmt_execute($dstmt);
    mysqli_stmt_close($dstmt);
    header("Location: user.php");
    exit();
}
$vehicle_msg = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register_vehicle'])) {
    $plate  = trim($_POST['plate']);
    $type   = trim($_POST['car_type']);
    if ($type === 'other' && !empty($_POST['other_car_type'])) {
        $type = trim($_POST['other_car_type']);
    }
    $model  = trim($_POST['model']);
    $size   = trim($_POST['size']);
    $year   = (int)$_POST['year'];
    $color  = trim($_POST['color']);
    // حفظ في جدول vehicles
    $vstmt = mysqli_prepare($conn, "INSERT INTO vehicles (user_id, plate, car_type, model, size, year, color) VALUES (?,?,?,?,?,?,?)");
    if ($vstmt) {
        mysqli_stmt_bind_param($vstmt, "issssss", $user_id, $plate, $type, $model, $size, $year, $color);
        mysqli_stmt_execute($vstmt);
        mysqli_stmt_close($vstmt);
        $vehicle_msg = 'success';
    }
}

// جلب المركبات
$vehicles_result = mysqli_query($conn, "SELECT * FROM vehicles WHERE user_id = '$user_id' ORDER BY id DESC");

// الإعدادات - حفظ
$settings_msg = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_settings'])) {
    $new_username = trim($_POST['new_username']);
    $new_email    = trim($_POST['new_email']);
    $new_pass     = $_POST['new_password'];
    if (!empty($new_pass)) {
        $hashed = password_hash($new_pass, PASSWORD_BCRYPT);
        $sstmt = mysqli_prepare($conn, "UPDATE users SET username=?, email=?, password=? WHERE id=?");
        mysqli_stmt_bind_param($sstmt, "sssi", $new_username, $new_email, $hashed, $user_id);
    } else {
        $sstmt = mysqli_prepare($conn, "UPDATE users SET username=?, email=? WHERE id=?");
        mysqli_stmt_bind_param($sstmt, "ssi", $new_username, $new_email, $user_id);
    }
    mysqli_stmt_execute($sstmt);
    mysqli_stmt_close($sstmt);
    $_SESSION['username'] = $new_username;
    $settings_msg = 'success';
    // تحديث بيانات المستخدم
    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $user_data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

// التقييم والاقتراحات - حفظ
$feedback_msg = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_feedback'])) {
    $rating  = (int) $_POST['rating'];
    $message = trim($_POST['feedback_message'] ?? '');
    if ($rating >= 1 && $rating <= 5) {
        $fstmt = mysqli_prepare($conn, "INSERT INTO feedback (user_id, rating, message) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($fstmt, "iis", $user_id, $rating, $message);
        mysqli_stmt_execute($fstmt);
        mysqli_stmt_close($fstmt);
        $feedback_msg = 'success';
    }
}

// تقييمات المستخدم السابقة
$fstmt = mysqli_prepare($conn, "SELECT * FROM feedback WHERE user_id = ? ORDER BY created_at DESC");
mysqli_stmt_bind_param($fstmt, "i", $user_id);
mysqli_stmt_execute($fstmt);
$my_feedback = mysqli_stmt_get_result($fstmt);
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $dir ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= t('user_title') ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;900&family=Tajawal:wght@700;900&display=swap" rel="stylesheet">
<style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Cairo',sans-serif; background:#0d1b2e; color:#e0f0ff; display:flex; height:100vh; overflow:hidden; }

        .sidebar { width:240px; min-width:240px; background:#0a1628; border-inline-end:1px solid rgba(78,168,255,0.1); display:flex; flex-direction:column; padding:24px 0; transition:all 0.3s; }
        .sidebar.collapsed { width:70px; min-width:70px; }
        .sidebar-logo { display:flex; align-items:center; gap:10px; padding:0 20px 24px; border-bottom:1px solid rgba(78,168,255,0.08); margin-bottom:16px; }
        .logo-icon { width:36px; height:36px; background:linear-gradient(135deg,#4ea8ff,#1a6fd4); border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:1rem; flex-shrink:0; box-shadow:0 4px 15px rgba(78,168,255,0.3); }
        .logo-name { font-family:'Tajawal',sans-serif; font-size:1.3rem; font-weight:900; color:#4ea8ff; white-space:nowrap; overflow:hidden; }
        .sidebar.collapsed .logo-name { display:none; }
        .nav-item { display:flex; align-items:center; gap:12px; padding:12px 20px; cursor:pointer; transition:all 0.2s; color:rgba(224,240,255,0.5); font-size:0.9rem; font-weight:600; margin:2px 10px; border-radius:10px; white-space:nowrap; text-decoration:none; }
        .nav-item:hover { background:rgba(78,168,255,0.08); color:white; }
        .nav-item.active { background:#1a6fd4; color:white; box-shadow:0 4px 15px rgba(26,111,212,0.3); }
        .nav-icon { font-size:1.1rem; flex-shrink:0; width:22px; text-align:center; }
        .sidebar.collapsed .nav-label { display:none; }
        .sidebar-footer { margin-top:auto; padding:0 10px; }
        .logout-item { display:flex; align-items:center; gap:12px; padding:12px 20px; cursor:pointer; color:#ff6b6b; font-size:0.9rem; font-weight:700; border-radius:10px; transition:0.2s; text-decoration:none; }
        .logout-item:hover { background:rgba(255,107,107,0.08); }
        .sidebar.collapsed .logout-item span { display:none; }

        .main { flex:1; display:flex; flex-direction:column; overflow:hidden; }
        .topbar { display:flex; justify-content:space-between; align-items:center; padding:16px 28px; background:#0a1628; border-bottom:1px solid rgba(78,168,255,0.08); }
        .topbar-right { display:flex; align-items:center; gap:14px; }
        .hamburger { width:36px; height:36px; background:rgba(78,168,255,0.08); border:1px solid rgba(78,168,255,0.15); border-radius:10px; display:flex; align-items:center; justify-content:center; cursor:pointer; font-size:1rem; transition:0.2s; }
        .page-title { font-family:'Tajawal',sans-serif; font-size:1.2rem; font-weight:900; }
        .topbar-left { display:flex; align-items:center; gap:12px; }
        .notif-btn { width:36px; height:36px; background:rgba(78,168,255,0.08); border:1px solid rgba(78,168,255,0.15); border-radius:10px; display:flex; align-items:center; justify-content:center; position:relative; }
        .notif-dot { position:absolute; top:6px; inset-inline-end:6px; width:8px; height:8px; background:#ff4e4e; border-radius:50%; border:2px solid #0a1628; }
        .user-pill { display:flex; align-items:center; gap:8px; background:rgba(78,168,255,0.08); border:1px solid rgba(78,168,255,0.15); border-radius:25px; padding:6px 14px; font-size:0.82rem; font-weight:700; }
        .user-avatar { width:26px; height:26px; background:#1a6fd4; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:0.75rem; font-weight:900; }

        .content { flex:1; overflow-y:auto; padding:24px 28px; }
        .page { display:none; }
        .page.active { display:block; }

        /* DASHBOARD */
        .status-row { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; margin-bottom:20px; }
        .status-card { background:#0a1628; border:1px solid rgba(78,168,255,0.1); border-radius:16px; padding:18px; display:flex; align-items:center; gap:14px; }
        .status-card-icon { width:44px; height:44px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:1.2rem; }
        .icon-blue{background:rgba(78,168,255,0.12)} .icon-green{background:rgba(34,197,94,0.12)} .icon-orange{background:rgba(251,146,60,0.12)}
        .status-card-info .label { font-size:0.72rem; color:rgba(224,240,255,0.4); margin-bottom:4px; }
        .status-card-info .value { font-weight:800; font-size:0.95rem; }
        .green{color:#22c55e}
        .map-alerts { display:grid; grid-template-columns:1fr 300px; gap:16px; }
        .map-box { background:#0a1628; border:1px solid rgba(78,168,255,0.1); border-radius:16px; overflow:hidden; }
        .box-header { padding:14px 18px; border-bottom:1px solid rgba(78,168,255,0.08); font-weight:800; font-size:0.88rem; color:#4ea8ff; display:flex; align-items:center; gap:8px; }
        iframe { width:100%; height:350px; border:none; filter:invert(90%) hue-rotate(180deg); }
        .alerts-box { background:#0a1628; border:1px solid rgba(78,168,255,0.1); border-radius:16px; padding:18px; }
        .filter-tabs { display:flex; gap:6px; margin:12px 0; }
        .tab { padding:5px 14px; border:1px solid rgba(78,168,255,0.2); border-radius:20px; font-size:0.74rem; color:rgba(255,255,255,0.5); text-decoration:none; transition:0.3s; }
        .tab.active { background:rgba(78,168,255,0.1); color:#4ea8ff; border-color:#4ea8ff; font-weight:800; }
        .alert-item { background:rgba(78,168,255,0.03); padding:12px; border-radius:10px; margin-bottom:8px; border-inline-start:3px solid #4ea8ff; }
        .alert-item strong { font-size:0.85rem; color:#4ea8ff; }
        .alert-item p { font-size:0.78rem; color:rgba(224,240,255,0.45); margin:3px 0; }
        .alert-item small { font-size:0.68rem; color:rgba(224,240,255,0.25); }
        .alerts-scroll { max-height:280px; overflow-y:auto; }
        .empty-state { text-align:center; padding:30px 0; color:rgba(224,240,255,0.3); font-size:0.82rem; }

        /* VEHICLES */
        .page-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; }
        .page-header h2 { font-family:'Tajawal',sans-serif; font-size:1.4rem; font-weight:900; }
        .btn-add { display:flex; align-items:center; gap:8px; background:#1a6fd4; color:white; border:none; padding:11px 22px; border-radius:12px; font-family:'Cairo',sans-serif; font-size:0.88rem; font-weight:700; cursor:pointer; box-shadow:0 4px 15px rgba(26,111,212,0.3); transition:0.2s; }
        .btn-add:hover { background:#1558b0; transform:translateY(-1px); }
        .empty-vehicles { display:flex; flex-direction:column; align-items:center; justify-content:center; min-height:350px; background:#0a1628; border:2px dashed rgba(78,168,255,0.15); border-radius:20px; gap:16px; }
        .btn-register { display:flex; align-items:center; gap:10px; background:#1a6fd4; color:white; border:none; padding:14px 30px; border-radius:14px; font-family:'Cairo',sans-serif; font-size:0.95rem; font-weight:800; cursor:pointer; box-shadow:0 6px 20px rgba(26,111,212,0.35); transition:0.2s; }
        .btn-register:hover { background:#1558b0; transform:translateY(-2px); }
        .vehicle-card { background:#0a1628; border:1px solid rgba(78,168,255,0.1); border-radius:16px; padding:20px; margin-bottom:12px; display:flex; align-items:center; gap:16px; }
        .vehicle-icon { width:50px; height:50px; background:rgba(78,168,255,0.1); border-radius:14px; display:flex; align-items:center; justify-content:center; font-size:1.5rem; }
        .vehicle-info .name { font-weight:800; font-size:0.95rem; margin-bottom:4px; }
        .vehicle-info .details { font-size:0.78rem; color:rgba(224,240,255,0.4); }
        .vehicle-plate { background:rgba(78,168,255,0.1); border:1px solid rgba(78,168,255,0.2); border-radius:8px; padding:6px 14px; font-weight:800; font-size:0.85rem; color:#4ea8ff; margin-inline-start:auto; }

        /* ALERTS PAGE */
        .alert-card { background:#0a1628; border:1px solid rgba(78,168,255,0.1); border-radius:14px; padding:16px 18px; margin-bottom:10px; display:flex; align-items:center; gap:14px; }
        .alert-card.danger { border-inline-start:3px solid #ff4e4e; }
        .alert-card.warning { border-inline-start:3px solid #f59e0b; }
        .alert-card.info { border-inline-start:3px solid #4ea8ff; }
        .alert-dot { width:10px; height:10px; border-radius:50%; flex-shrink:0; }
        .dot-red{background:#ff4e4e;box-shadow:0 0 8px #ff4e4e} .dot-yellow{background:#f59e0b;box-shadow:0 0 8px #f59e0b} .dot-blue{background:#4ea8ff;box-shadow:0 0 8px #4ea8ff}
        .alert-content { flex:1; }
        .alert-title { font-weight:800; font-size:0.9rem; margin-bottom:3px; }
        .alert-desc { font-size:0.78rem; color:rgba(224,240,255,0.45); }
        .alert-time { font-size:0.72rem; color:rgba(224,240,255,0.3); white-space:nowrap; }

        /* SETTINGS */
        .settings-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
        .settings-card { background:#0a1628; border:1px solid rgba(78,168,255,0.1); border-radius:16px; padding:22px; }
        .settings-card h3 { font-size:0.95rem; font-weight:800; color:#4ea8ff; margin-bottom:18px; }
        .setting-field { margin-bottom:14px; }
        .setting-label { font-size:0.75rem; color:rgba(78,168,255,0.6); font-weight:700; margin-bottom:6px; letter-spacing:0.5px; }
        .setting-input { width:100%; padding:10px 14px; background:rgba(78,168,255,0.05); border:1px solid rgba(78,168,255,0.12); border-radius:10px; color:white; font-family:'Cairo',sans-serif; font-size:0.88rem; outline:none; transition:0.2s; }
        .setting-input:focus { border-color:#4ea8ff; }
        .setting-input::placeholder { color:rgba(224,240,255,0.2); }
        .toggle-row { display:flex; justify-content:space-between; align-items:center; padding:12px 0; border-bottom:1px solid rgba(78,168,255,0.06); }
        .toggle-row:last-child { border-bottom:none; }
        .toggle-info .toggle-title { font-size:0.88rem; font-weight:700; }
        .toggle-info .toggle-sub { font-size:0.72rem; color:rgba(224,240,255,0.4); margin-top:2px; }
        .toggle { width:44px; height:24px; background:#1a6fd4; border-radius:12px; position:relative; cursor:pointer; transition:0.3s; flex-shrink:0; }
        .toggle.off { background:rgba(255,255,255,0.1); }
        .toggle::after { content:''; position:absolute; width:18px; height:18px; background:white; border-radius:50%; top:3px; inset-inline-start:3px; transition:0.3s; }
        .toggle.off::after { inset-inline-start:auto; inset-inline-end:3px; }
        .btn-save { background:#1a6fd4; color:white; border:none; padding:11px 24px; border-radius:10px; font-family:'Cairo',sans-serif; font-size:0.88rem; font-weight:800; cursor:pointer; margin-top:16px; transition:0.2s; box-shadow:0 4px 15px rgba(26,111,212,0.3); }
        .btn-save:hover { background:#1558b0; }
        .success-msg { background:rgba(34,197,94,0.1); border:1px solid rgba(34,197,94,0.2); border-radius:10px; padding:10px 16px; color:#22c55e; font-size:0.85rem; margin-bottom:14px; text-align:center; }

        /* HELP */
        .help-hero { background:#0a1628; border:1px solid rgba(78,168,255,0.1); border-radius:20px; padding:32px; text-align:center; margin-bottom:24px; }
        .help-hero h2 { font-family:'Tajawal',sans-serif; font-size:1.6rem; font-weight:900; margin-bottom:8px; }
        .help-hero p { color:rgba(224,240,255,0.5); font-size:0.9rem; }
        .faq-item { background:#0a1628; border:1px solid rgba(78,168,255,0.1); border-radius:14px; overflow:hidden; margin-bottom:10px; }
        .faq-q { padding:16px 18px; font-weight:700; font-size:0.9rem; cursor:pointer; display:flex; justify-content:space-between; align-items:center; transition:0.2s; }
        .faq-q:hover { color:#4ea8ff; }
        .faq-a { padding:0 18px 16px; font-size:0.82rem; color:rgba(224,240,255,0.5); line-height:1.7; display:none; }
        .faq-item.open .faq-a { display:block; }
        .faq-item.open .faq-q { color:#4ea8ff; }
        .contact-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:12px; margin-top:24px; }
        .contact-card { background:#0a1628; border:1px solid rgba(78,168,255,0.1); border-radius:14px; padding:20px; text-align:center; transition:0.2s; }
        .contact-card:hover { border-color:rgba(78,168,255,0.3); transform:translateY(-2px); }
        .contact-icon { font-size:1.8rem; margin-bottom:10px; }
        .contact-title { font-weight:800; font-size:0.9rem; margin-bottom:4px; }
        .contact-val { font-size:0.78rem; color:rgba(224,240,255,0.4); }

        /* MODAL */
        .modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,0.6); backdrop-filter:blur(4px); z-index:1000; display:none; align-items:center; justify-content:center; }
        .modal-overlay.open { display:flex; }
        .modal { background:#0d1b2e; border:1px solid rgba(78,168,255,0.15); border-radius:24px; padding:32px; width:100%; max-width:500px; box-shadow:0 30px 60px rgba(0,0,0,0.5); }
        .modal-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:28px; }
        .modal-title { font-family:'Tajawal',sans-serif; font-size:1.3rem; font-weight:900; }
        .modal-close { width:32px; height:32px; background:rgba(255,255,255,0.06); border:none; border-radius:8px; color:white; cursor:pointer; font-size:1rem; display:flex; align-items:center; justify-content:center; }
        .form-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:20px; }
        .form-field { display:flex; flex-direction:column; gap:6px; }
        .form-field.full { grid-column:1/-1; }
        .form-label { font-size:0.75rem; font-weight:700; color:rgba(78,168,255,0.7); letter-spacing:0.5px; }
        .form-input { padding:11px 14px; background:rgba(78,168,255,0.05); border:1px solid rgba(78,168,255,0.12); border-radius:10px; color:white; font-family:'Cairo',sans-serif; font-size:0.9rem; outline:none; transition:0.2s; }
        .form-input::placeholder { color:rgba(224,240,255,0.2); }
        .form-input:focus { border-color:#4ea8ff; }
        select.form-input option { background:#0d1b2e; }
        .color-picker { display:flex; gap:8px; flex-wrap:wrap; }
        .color-btn { width:34px; height:34px; border-radius:50%; border:3px solid transparent; cursor:pointer; transition:0.2s; position:relative; }
        .color-btn:hover,.color-btn.selected { border-color:white; transform:scale(1.15); box-shadow:0 0 10px rgba(255,255,255,0.3); }
        .color-btn.selected::after { content:'✓'; position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); color:white; font-size:0.7rem; font-weight:900; text-shadow:0 0 3px rgba(0,0,0,0.8); }
        .size-picker { display:flex; gap:10px; }
        .size-btn { flex:1; padding:12px 8px; background:rgba(78,168,255,0.05); border:1px solid rgba(78,168,255,0.12); border-radius:12px; cursor:pointer; text-align:center; transition:0.2s; color:rgba(224,240,255,0.6); font-family:'Cairo',sans-serif; }
        .size-btn:hover { border-color:rgba(78,168,255,0.3); color:white; }
        .size-btn.selected { border-color:#4ea8ff; background:rgba(78,168,255,0.12); color:#4ea8ff; }
        .custom-color-btn { background:linear-gradient(135deg,#ff6b6b,#ffd93d,#6bcb77,#4d96ff) !important; display:flex; align-items:center; justify-content:center; }
        .size-label { font-weight:700; font-size:0.8rem; display:block; }
        .modal-footer { display:flex; gap:10px; }
        .btn-submit { background:#1a6fd4; color:white; border:none; padding:12px 28px; border-radius:12px; font-family:'Cairo',sans-serif; font-size:0.9rem; font-weight:800; cursor:pointer; transition:0.2s; }
        .btn-submit:hover { background:#1558b0; }
        .btn-cancel { background:rgba(255,255,255,0.06); color:rgba(224,240,255,0.6); border:none; padding:12px 24px; border-radius:12px; font-family:'Cairo',sans-serif; font-size:0.9rem; cursor:pointer; }
    </style>
  <style>
   
    :root { 
        --accent: #4ea8ff; 
        --danger: #ff4e4e; 
        --dark-bg: #050a1a;
        --glass: rgba(255, 255, 255, 0.03);
        --glass-border: rgba(255, 255, 255, 0.05);
    }

    * { margin:0; padding:0; box-sizing:border-box; }
    
    body { 
        font-family:'Cairo',sans-serif; 
        background: var(--dark-bg); 
        color:#e0f0ff; 
        display:flex; 
        height:100vh; 
        overflow:hidden; 
    }

    /* SIDEBAR - التعديل للنمط الزجاجي */
    .sidebar { 
        width:240px; 
        min-width:240px; 
        background: var(--glass); 
        backdrop-filter: blur(10px);
        border-inline-end: 1px solid var(--glass-border); 
        display:flex; 
        flex-direction:column; 
        padding:24px 0; 
        transition:all 0.3s; 
    }
    
    /* كلمة رقيب - مطابقة للأدمن تماماً */
    .sidebar-logo { 
        display:flex; 
        align-items:center; 
        gap:10px; 
        padding:0 20px 24px; 
        border-bottom:1px solid var(--glass-border); 
        margin-bottom:16px; 
    }
    .logo-name { 
        font-family: 'Reem Kufi', sans-serif; 
        font-size: 1.8rem; 
        color: var(--accent); 
        text-shadow: 0 0 15px rgba(78, 168, 255, 0.4); 
        font-weight: 700;
    }
    .logo-icon { display: none; } /* إخفاء الأيقونة القديمة لتماشي شكل الأدمن */

    /* الأزرار والقوائم */
    .nav-item { 
        display:flex; 
        align-items:center; 
        gap:12px; 
        padding:12px 20px; 
        cursor:pointer; 
        transition:all 0.2s; 
        color:rgba(224,240,255,0.5); 
        font-size:0.9rem; 
        font-weight:600; 
        margin:2px 10px; 
        border-radius:10px; 
        text-decoration:none; 
    }
    .nav-item:hover { background: var(--glass); color: white; }
    .nav-item.active { background: var(--accent); color: var(--dark-bg); box-shadow: 0 0 15px rgba(78, 168, 255, 0.3); }

    /* TOPBAR */
    .topbar { 
        display:flex; 
        justify-content:space-between; 
        align-items:center; 
        padding:16px 28px; 
        background: var(--glass); 
        backdrop-filter: blur(10px);
        border-bottom:1px solid var(--glass-border); 
    }

    /* CARDS - تعديل كل الكروت لتصبح زجاجية */
    .status-card, .map-box, .alerts-box, .vehicle-card, .settings-card, .alert-card, .faq-item, .contact-card { 
        background: var(--glass) !important; 
        border: 1px solid var(--glass-border) !important; 
        border-radius: 16px;
    }

    /* ألوان الحالة */
    .icon-blue { background: rgba(78,168,255,0.1); color: var(--accent); }
    .icon-green { background: rgba(34,197,94,0.1); color: #2ecc71; }
    .icon-orange { background: rgba(251,146,60,0.1); color: #f39c12; }

    /* العناوين والأزرار التفاعلية */
    .box-header, .page-header h2, h3 { color: var(--accent); font-family: 'Tajawal', sans-serif; }

    .btn-add, .btn-save, .btn-submit, .btn-register {
        background: var(--accent) !important;
        color: var(--dark-bg) !important;
        font-weight: bold;
        border: none;
        border-radius: 50px; /* جعلها دائرية مثل زر "تفعيل الحساب" */
        transition: 0.3s;
    }
    .btn-add:hover { transform: scale(1.05); box-shadow: 0 0 15px var(--accent); }

    /* الجداول والمدخلات */
    .setting-input, .form-input {
        background: rgba(255,255,255,0.05) !important;
        border: 1px solid var(--glass-border) !important;
        color: white !important;
    }
    .setting-input:focus, .form-input:focus { border-color: var(--accent) !important; }

    /* تعديل الخريطة */
    iframe { filter: invert(90%) hue-rotate(180deg); border-radius: 15px; }

    /* نجوم التقييم */
    .stars { display:flex; gap:6px; }
    .stars span { font-size:2.2rem; color:rgba(255,255,255,0.15); cursor:pointer; transition:0.15s; line-height:1; }
    .stars span.on { color:#f5c518; text-shadow:0 0 12px rgba(245,197,24,0.5); }
    .stars span:hover { transform:scale(1.15); }

    /* زر تغيير اللغة */
    .lang-switch { color: var(--accent); text-decoration: none; font-size: 0.82rem; font-weight: 700; border: 1px solid var(--accent); padding: 5px 14px; border-radius: 25px; transition: 0.2s; }
    .lang-switch:hover { background: var(--accent); color: var(--dark-bg); }

    /* التنبيهات */
    .alert-item { 
        background: rgba(255,255,255,0.02); 
        border-inline-start: 3px solid var(--accent); 
        border-radius: 8px;
    }
</style>
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar" id="sidebar">
    <link href="https://fonts.googleapis.com/css2?family=Reem+Kufi:wght@700&display=swap" rel="stylesheet">

<div class="sidebar-logo">
    <div class="logo-name"><?= t('brand') ?></div>
</div>
    <a class="nav-item active" onclick="showPage('dashboard',this,<?= htmlspecialchars(json_encode(t('nav_dashboard'), JSON_UNESCAPED_UNICODE)) ?>)" href="#">
        <span class="nav-icon">🏠</span><span class="nav-label"><?= t('nav_dashboard') ?></span>
    </a>
    <a class="nav-item" onclick="showPage('vehicles',this,<?= htmlspecialchars(json_encode(t('nav_vehicles'), JSON_UNESCAPED_UNICODE)) ?>)" href="#">
        <span class="nav-icon">🚗</span><span class="nav-label"><?= t('nav_vehicles') ?></span>
    </a>
    <a class="nav-item" onclick="showPage('alerts',this,<?= htmlspecialchars(json_encode(t('nav_alerts'), JSON_UNESCAPED_UNICODE)) ?>)" href="#">
        <span class="nav-icon">🔔</span><span class="nav-label"><?= t('nav_alerts') ?></span>
    </a>
    <a class="nav-item" onclick="showPage('settings',this,<?= htmlspecialchars(json_encode(t('nav_settings'), JSON_UNESCAPED_UNICODE)) ?>)" href="#">
        <span class="nav-icon">⚙️</span><span class="nav-label"><?= t('nav_settings') ?></span>
    </a>
    <a class="nav-item" onclick="showPage('feedback',this,<?= htmlspecialchars(json_encode(t('nav_feedback'), JSON_UNESCAPED_UNICODE)) ?>)" href="#">
        <span class="nav-icon">⭐</span><span class="nav-label"><?= t('nav_feedback') ?></span>
    </a>
    <a class="nav-item" onclick="showPage('help',this,<?= htmlspecialchars(json_encode(t('nav_help'), JSON_UNESCAPED_UNICODE)) ?>)" href="#">
        <span class="nav-icon">❓</span><span class="nav-label"><?= t('nav_help') ?></span>
    </a>
    <div class="sidebar-footer">
        <a href="logout.php" class="logout-item">
            <span class="nav-icon">🚪</span><span><?= t('logout') ?></span>
        </a>
    </div>
</div>

<!-- MAIN -->
<div class="main">
    <div class="topbar">
        <div class="topbar-right">
            <div class="hamburger" onclick="toggleSidebar()">☰</div>
            <div class="page-title" id="pageTitle"><?= t('nav_dashboard') ?></div>
        </div>
        <div class="topbar-left">
            <a href="<?= lang_url() ?>" class="lang-switch"><?= t('switch_lang') ?></a>
            <div class="notif-btn">🔔<div class="notif-dot"></div></div>
            <div class="user-pill">
                <div class="user-avatar"><?= mb_substr($user_data['username'],0,1) ?></div>
                <?= htmlspecialchars($user_data['username']) ?>
            </div>
        </div>
    </div>

    <div class="content">

        <!-- DASHBOARD -->
        <div class="page active" id="dashboardPage">
            <div class="status-row">
                <div class="status-card"><div class="status-card-icon icon-green">🛡</div><div class="status-card-info"><div class="label"><?= t('driver_status') ?></div><div class="value green"><?= t('normal') ?></div></div></div>
                <div class="status-card"><div class="status-card-icon icon-blue">📷</div><div class="status-card-info"><div class="label"><?= t('camera') ?></div><div class="value green"><?= t('connected') ?></div></div></div>
                <div class="status-card"><div class="status-card-icon icon-orange">⚡</div><div class="status-card-info"><div class="label"><?= t('system_status') ?></div><div class="value" style="color:#4ea8ff"><?= t('active') ?></div></div></div>
            </div>
            <div class="map-alerts">
                <div class="map-box">
                    <div class="box-header">📍 <?= t('vehicle_location') ?></div>
                    <iframe src="https://maps.google.com/maps?q=<?= $lat ?>,<?= $lng ?>&z=15&output=embed"></iframe>
                </div>
                <div class="alerts-box">
                    <div class="box-header">🔔 <?= t('nav_alerts') ?> (<?= (int)$alerts_count['total'] ?>)</div>
                    <div class="filter-tabs">
                        <a href="?filter=all"   class="tab <?= $filter=='all'  ?'active':'' ?>"><?= t('all') ?></a>
                        <a href="?filter=نعاس" class="tab <?= $filter=='نعاس'?'active':'' ?>"><?= alert_type('نعاس') ?></a>
                        <a href="?filter=خطر"  class="tab <?= $filter=='خطر' ?'active':'' ?>"><?= alert_type('خطر') ?></a>
                    </div>
                    <div class="alerts-scroll">
                        <?php while($row = mysqli_fetch_assoc($alerts_result)): ?>
                        <div class="alert-item">
                            <strong><?= htmlspecialchars(alert_type($row['type'])) ?></strong>
                            <p><?= htmlspecialchars($row['message']) ?></p>
                            <small><?= htmlspecialchars($row['created_at']) ?></small>
                        </div>
                        <?php endwhile; ?>
                        <?php if ($alerts_count['total'] == 0): ?>
                        <div class="empty-state">✅<br><?= t('no_alerts') ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- VEHICLES -->
        <div class="page" id="vehiclesPage">
            <div class="page-header">
                <h2>🚗 <?= t('nav_vehicles') ?></h2>
                <button class="btn-add" onclick="openModal()"><?= t('register_vehicle') ?></button>
            </div>
            <?php if ($vehicle_msg == 'success'): ?>
                <div class="success-msg">✅ <?= t('vehicle_success') ?></div>
            <?php endif; ?>
            <?php
            $has_vehicles = false;
            if ($vehicles_result && mysqli_num_rows($vehicles_result) > 0):
                $has_vehicles = true;
                while($v = mysqli_fetch_assoc($vehicles_result)):
            ?>
            <div class="vehicle-card">
                <div class="vehicle-icon">🚗</div>
                <div class="vehicle-info">
                    <div class="name"><?= htmlspecialchars($v['car_type']) ?> — <?= htmlspecialchars($v['model']) ?></div>
                    <div class="details"><?= htmlspecialchars($v['size']) ?> • <?= htmlspecialchars($v['year']) ?> • <?= htmlspecialchars($v['color']) ?></div>
                </div>
                <div class="vehicle-plate"><?= htmlspecialchars($v['plate']) ?></div>
                <a href="?delete_vehicle=<?= (int)$v['id'] ?>" onclick="return confirm(<?= htmlspecialchars(json_encode(t('confirm_delete_vehicle'), JSON_UNESCAPED_UNICODE)) ?>)" style="background:rgba(255,78,78,0.08);border:1px solid rgba(255,78,78,0.2);border-radius:10px;padding:8px 12px;color:#ff6b6b;text-decoration:none;font-size:0.85rem;margin-right:8px;transition:0.2s;">🗑</a>
            </div>
            <?php endwhile; endif; ?>
            <?php if (!$has_vehicles): ?>
            <div class="empty-vehicles">
                <div style="font-size:3.5rem;opacity:0.3">🚗</div>
                <div style="font-size:1rem;color:rgba(224,240,255,0.4);font-weight:600"><?= t('no_vehicles') ?></div>
                <button class="btn-register" onclick="openModal()">🚗 <?= t('register_now') ?></button>
            </div>
            <?php endif; ?>
        </div>

        <!-- ALERTS -->
        <div class="page" id="alertsPage">
            <div class="page-header"><h2>🔔 <?= t('nav_alerts') ?></h2></div>
            <?php
            $stmt5 = mysqli_prepare($conn, "SELECT * FROM alerts WHERE user_id = ? ORDER BY created_at DESC");
            mysqli_stmt_bind_param($stmt5, "i", $user_id);
            mysqli_stmt_execute($stmt5);
            $all_alerts = mysqli_stmt_get_result($stmt5);
            $count5 = mysqli_num_rows($all_alerts);
            if ($count5 == 0): ?>
                <div class="empty-state" style="padding:60px">✅<br><br><?= t('no_alerts') ?></div>
            <?php else: while($a = mysqli_fetch_assoc($all_alerts)):
                $cls = $a['type'] == 'خطر' ? 'danger' : ($a['type'] == 'نعاس' ? 'warning' : 'info');
                $dot = $a['type'] == 'خطر' ? 'dot-red' : ($a['type'] == 'نعاس' ? 'dot-yellow' : 'dot-blue');
            ?>
            <div class="alert-card <?= $cls ?>">
                <div class="alert-dot <?= $dot ?>"></div>
                <div class="alert-content">
                    <div class="alert-title"><?= htmlspecialchars(alert_type($a['type'])) ?></div>
                    <div class="alert-desc"><?= htmlspecialchars($a['message']) ?></div>
                </div>
                <div class="alert-time"><?= htmlspecialchars($a['created_at']) ?></div>
            </div>
            <?php endwhile; endif; ?>
        </div>

        <!-- SETTINGS -->
        <div class="page" id="settingsPage">
            <div class="page-header"><h2>⚙️ <?= t('nav_settings') ?></h2></div>
            <?php if ($settings_msg == 'success'): ?>
                <div class="success-msg">✅ <?= t('settings_success') ?></div>
            <?php endif; ?>
            <div class="settings-grid">
                <div class="settings-card">
                    <h3>👤 <?= t('account_info') ?></h3>
                    <form method="POST">
                        <div class="setting-field"><div class="setting-label"><?= t('username') ?></div><input class="setting-input" type="text" name="new_username" value="<?= htmlspecialchars($user_data['username']) ?>"></div>
                        <div class="setting-field"><div class="setting-label"><?= t('email') ?></div><input class="setting-input" type="email" name="new_email" value="<?= htmlspecialchars($user_data['email']) ?>"></div>
                        <div class="setting-field"><div class="setting-label"><?= t('new_password') ?></div><input class="setting-input" type="password" name="new_password" placeholder="<?= t('new_password_ph') ?>"></div>
                        <button type="submit" name="save_settings" class="btn-save">💾 <?= t('save_changes') ?></button>
                    </form>
                </div>
                <div class="settings-card">
                    <h3>🔔 <?= t('alert_settings') ?></h3>
                    <div class="toggle-row"><div class="toggle-info"><div class="toggle-title"><?= t('drowsy_alerts') ?></div><div class="toggle-sub"><?= t('drowsy_alerts_sub') ?></div></div><div class="toggle" onclick="this.classList.toggle('off')"></div></div>
                    <div class="toggle-row"><div class="toggle-info"><div class="toggle-title"><?= t('danger_alerts') ?></div><div class="toggle-sub"><?= t('danger_alerts_sub') ?></div></div><div class="toggle" onclick="this.classList.toggle('off')"></div></div>
                    <div class="toggle-row"><div class="toggle-info"><div class="toggle-title"><?= t('location_updates') ?></div><div class="toggle-sub"><?= t('location_updates_sub') ?></div></div><div class="toggle off" onclick="this.classList.toggle('off')"></div></div>
                    <div class="toggle-row"><div class="toggle-info"><div class="toggle-title"><?= t('silent_mode') ?></div><div class="toggle-sub"><?= t('silent_mode_sub') ?></div></div><div class="toggle off" onclick="this.classList.toggle('off')"></div></div>
                </div>
            </div>
        </div>

        <!-- FEEDBACK -->
        <div class="page" id="feedbackPage">
            <div class="page-header"><h2>⭐ <?= t('nav_feedback') ?></h2></div>
            <?php if ($feedback_msg == 'success'): ?>
                <div class="success-msg">✅ <?= t('feedback_sent') ?></div>
            <?php endif; ?>
            <div class="settings-grid">
                <div class="settings-card">
                    <h3>⭐ <?= t('rate_title') ?></h3>
                    <p style="font-size:0.8rem;color:rgba(224,240,255,0.45);margin:-10px 0 18px;"><?= t('rate_sub') ?></p>
                    <form method="POST" onsubmit="return checkRating()">
                        <div class="setting-label"><?= t('your_rating') ?></div>
                        <div class="stars" id="stars">
                            <span data-v="1">★</span><span data-v="2">★</span><span data-v="3">★</span><span data-v="4">★</span><span data-v="5">★</span>
                        </div>
                        <input type="hidden" name="rating" id="ratingInput" value="0">
                        <div class="setting-field" style="margin-top:16px;">
                            <div class="setting-label"><?= t('suggestion') ?></div>
                            <textarea class="setting-input" name="feedback_message" rows="5" style="resize:vertical;" placeholder="<?= t('suggestion_ph') ?>"></textarea>
                        </div>
                        <button type="submit" name="send_feedback" class="btn-save">📨 <?= t('send') ?></button>
                    </form>
                </div>
                <div class="settings-card">
                    <h3>🗂 <?= t('my_feedbacks') ?></h3>
                    <?php if (mysqli_num_rows($my_feedback) == 0): ?>
                        <div class="empty-state"><?= t('no_feedback') ?></div>
                    <?php endif; ?>
                    <?php while ($f = mysqli_fetch_assoc($my_feedback)): ?>
                        <div class="alert-item" style="margin-bottom:10px;">
                            <strong style="color:#f5c518;letter-spacing:2px;" dir="ltr"><?= str_repeat('★', (int)$f['rating']) ?><span style="color:rgba(255,255,255,0.15)"><?= str_repeat('★', 5 - (int)$f['rating']) ?></span></strong>
                            <?php if ($f['message'] !== ''): ?><p><?= htmlspecialchars($f['message']) ?></p><?php endif; ?>
                            <small><?= htmlspecialchars($f['created_at']) ?></small>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>

        <!-- HELP -->
        <div class="page" id="helpPage">
            <div class="help-hero">
                <div style="font-size:2.5rem;margin-bottom:12px">❓</div>
                <h2><?= t('help_title') ?></h2>
                <p><?= t('help_sub') ?></p>
            </div>
            <div class="faq-item open"><div class="faq-q" onclick="toggleFaq(this)"><span><?= t('faq1_q') ?></span><span>▼</span></div><div class="faq-a"><?= t('faq1_a') ?></div></div>
            <div class="faq-item"><div class="faq-q" onclick="toggleFaq(this)"><span><?= t('faq2_q') ?></span><span>▼</span></div><div class="faq-a"><?= t('faq2_a') ?></div></div>
            <div class="faq-item"><div class="faq-q" onclick="toggleFaq(this)"><span><?= t('faq3_q') ?></span><span>▼</span></div><div class="faq-a"><?= t('faq3_a') ?></div></div>
            <div class="faq-item"><div class="faq-q" onclick="toggleFaq(this)"><span><?= t('faq4_q') ?></span><span>▼</span></div><div class="faq-a"><?= t('faq4_a') ?></div></div>
            <div class="contact-grid">
                <div class="contact-card"><div class="contact-icon">📧</div><div class="contact-title"><?= t('email') ?></div><div class="contact-val">support@raqeeb.sa</div></div>
                <div class="contact-card"><div class="contact-icon">📱</div><div class="contact-title"><?= t('whatsapp') ?></div><div class="contact-val" dir="ltr">+966 5X XXX XXXX</div></div>
                <div class="contact-card"><div class="contact-icon">🕐</div><div class="contact-title"><?= t('support_hours') ?></div><div class="contact-val"><?= t('always_available') ?></div></div>
            </div>
        </div>

    </div>
</div>

<!-- MODAL تسجيل مركبة -->
<div class="modal-overlay" id="modalOverlay">
    <div class="modal">
        <div class="modal-header"><div class="modal-title">🚗 <?= t('new_vehicle') ?></div><button class="modal-close" onclick="closeModal()">✕</button></div>
        <form method="POST">
        <div class="form-grid">
            <div class="form-field full"><div class="form-label"><?= t('plate') ?></div><input class="form-input" type="text" name="plate" placeholder="<?= t('plate_ph') ?>" required></div>
            <div class="form-field"><div class="form-label"><?= t('car_type') ?></div><select class="form-input" name="car_type" id="carTypeSelect" onchange="checkOther(this)">
                <?php
                $brands_ar = ['تويوتا','هيونداي','كيا','نيسان','فورد','شيفروليه','مرسيدس','بي إم دبليو','أودي','لكزس','جيب','لاند روفر','هوندا','مازدا','ميتسوبيشي','سوزوكي','فولكس واجن','بورش','إنفينيتي'];
                $brands_en = ['Toyota','Hyundai','Kia','Nissan','Ford','Chevrolet','Mercedes','BMW','Audi','Lexus','Jeep','Land Rover','Honda','Mazda','Mitsubishi','Suzuki','Volkswagen','Porsche','Infiniti'];
                foreach (($lang === 'ar' ? $brands_ar : $brands_en) as $b): ?>
                <option><?= $b ?></option>
                <?php endforeach; ?>
                <option value="other"><?= t('other') ?></option>
            </select>
            <input class="form-input" type="text" id="otherCarType" name="other_car_type" placeholder="<?= t('other_ph') ?>" style="display:none;margin-top:10px;">
            </div>
            <div class="form-field"><div class="form-label"><?= t('model') ?></div><input class="form-input" type="text" name="model" placeholder="<?= t('model_ph') ?>" required></div>
            <div class="form-field full">
                <div class="form-label"><?= t('car_size') ?></div>
                <div class="size-picker">
                    <div class="size-btn selected" onclick="selectSize(this,'<?= t('small') ?>')">
                        <span class="size-icon">🚗</span>
                        <span class="size-label"><?= t('small') ?></span>
                    </div>
                    <div class="size-btn" onclick="selectSize(this,'<?= t('medium') ?>')">
                        <span class="size-icon">🚙</span>
                        <span class="size-label"><?= t('medium') ?></span>
                    </div>
                    <div class="size-btn" onclick="selectSize(this,'<?= t('large') ?>')">
                        <span class="size-icon">🚐</span>
                        <span class="size-label"><?= t('large') ?></span>
                    </div>
                    <div class="size-btn" onclick="selectSize(this,'SUV')">
                        <span class="size-icon">🛻</span>
                        <span class="size-label">SUV</span>
                    </div>
                </div>
                <input type="hidden" name="size" id="sizeInput" value="<?= t('small') ?>">
            </div>
            <div class="form-field"><div class="form-label"><?= t('year') ?></div>
                <div style="display:flex;align-items:center;gap:0;background:rgba(78,168,255,0.05);border:1px solid rgba(78,168,255,0.12);border-radius:10px;overflow:hidden;">
                    <button type="button" onclick="changeYear(-1)" style="padding:11px 16px;background:rgba(78,168,255,0.1);border:none;color:#4ea8ff;font-size:1.2rem;cursor:pointer;border-left:1px solid rgba(78,168,255,0.12);">−</button>
                    <input class="form-input" type="number" name="year" id="yearInput" value="2023" min="1990" max="2026" style="border:none;border-radius:0;text-align:center;background:transparent;" required>
                    <button type="button" onclick="changeYear(1)" style="padding:11px 16px;background:rgba(78,168,255,0.1);border:none;color:#4ea8ff;font-size:1.2rem;cursor:pointer;border-right:1px solid rgba(78,168,255,0.12);">+</button>
                </div>
            </div>
            <div class="form-field full">
                <div class="form-label"><?= t('car_color') ?></div>
                <div class="color-picker">
                    <div class="color-btn selected" style="background:#1a1a1a" title="<?= t('black') ?>" onclick="selectColor(this,'<?= t('black') ?>')"></div>
                    <div class="color-btn" style="background:#f0f0f0;border-color:rgba(255,255,255,0.3)" title="<?= t('white') ?>" onclick="selectColor(this,'<?= t('white') ?>')"></div>
                    <div class="color-btn" style="background:#c0c0c0" title="<?= t('silver') ?>" onclick="selectColor(this,'<?= t('silver') ?>')"></div>
                    <div class="color-btn" style="background:#6b6b6b" title="<?= t('dark_gray') ?>" onclick="selectColor(this,'<?= t('dark_gray') ?>')"></div>
                    <div class="color-btn" style="background:#cc0000" title="<?= t('red') ?>" onclick="selectColor(this,'<?= t('red') ?>')"></div>
                    <div class="color-btn custom-color-btn" title="<?= t('custom_color') ?>" onclick="document.getElementById('customColor').click()">
                        <span style="font-size:1rem;line-height:34px;">🎨</span>
                    </div>
                    <input type="color" id="customColor" style="display:none;width:0;height:0;opacity:0;" onchange="selectCustomColor(this)">
                </div>
                <input type="hidden" name="color" id="colorInput" value="<?= t('black') ?>">
            </div>
        </div>
        <div class="modal-footer">
            <button type="submit" name="register_vehicle" class="btn-submit">✅ <?= t('submit_vehicle') ?></button>
            <button type="button" class="btn-cancel" onclick="closeModal()"><?= t('cancel') ?></button>
        </div>
        </form>
    </div>
</div>

<script>
function toggleSidebar() { document.getElementById('sidebar').classList.toggle('collapsed'); }

function showPage(page, el, title) {
    event.preventDefault();
    document.querySelectorAll('.nav-item').forEach(i => i.classList.remove('active'));
    el.classList.add('active');
    document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
    document.getElementById(page + 'Page').classList.add('active');
    document.getElementById('pageTitle').textContent = title;
}

function changeYear(val) {
    const input = document.getElementById('yearInput');
    let year = parseInt(input.value) + val;
    if (year < 1990) year = 1990;
    if (year > 2026) year = 2026;
    input.value = year;
}

function checkOther(el) {
    const otherInput = document.getElementById('otherCarType');
    if (el.value === 'other') {
        otherInput.style.display = 'block';
        otherInput.required = true;
    } else {
        otherInput.style.display = 'none';
        otherInput.required = false;
    }
}

function openModal() { document.getElementById('modalOverlay').classList.add('open'); }
function closeModal() { document.getElementById('modalOverlay').classList.remove('open'); }
function toggleFaq(el) { el.parentElement.classList.toggle('open'); }

function selectColor(el, color) {
    document.querySelectorAll('.color-btn').forEach(b => b.classList.remove('selected'));
    el.classList.add('selected');
    document.getElementById('colorInput').value = color;
}

function selectCustomColor(input) {
    const hex = input.value;
    document.querySelectorAll('.color-btn').forEach(b => b.classList.remove('selected'));
    const customBtn = document.querySelector('.custom-color-btn');
    customBtn.classList.add('selected');
    customBtn.style.background = hex;
    document.getElementById('colorInput').value = hex;
}

function selectSize(el, size) {
    document.querySelectorAll('.size-btn').forEach(b => b.classList.remove('selected'));
    el.classList.add('selected');
    document.getElementById('sizeInput').value = size;
}

// نجوم التقييم
document.querySelectorAll('#stars span').forEach(function (star) {
    star.addEventListener('click', function () {
        var v = parseInt(this.dataset.v);
        document.getElementById('ratingInput').value = v;
        document.querySelectorAll('#stars span').forEach(function (s) {
            s.classList.toggle('on', parseInt(s.dataset.v) <= v);
        });
    });
});
function checkRating() {
    if (document.getElementById('ratingInput').value == '0') {
        alert(<?= json_encode(t('choose_rating'), JSON_UNESCAPED_UNICODE) ?>);
        return false;
    }
    return true;
}

<?php if ($feedback_msg == 'success'): ?>
document.getElementById('feedbackPage').classList.add('active');
document.getElementById('dashboardPage').classList.remove('active');
document.getElementById('pageTitle').textContent = <?= json_encode(t('nav_feedback'), JSON_UNESCAPED_UNICODE) ?>;
document.querySelectorAll('.nav-item')[4].classList.add('active');
document.querySelectorAll('.nav-item')[0].classList.remove('active');
<?php endif; ?>

<?php if ($vehicle_msg == 'success'): ?>
document.getElementById('vehiclesPage').classList.add('active');
document.getElementById('dashboardPage').classList.remove('active');
document.getElementById('pageTitle').textContent = <?= json_encode(t('nav_vehicles'), JSON_UNESCAPED_UNICODE) ?>;
document.querySelectorAll('.nav-item')[1].classList.add('active');
document.querySelectorAll('.nav-item')[0].classList.remove('active');
<?php endif; ?>
</script>
</body>
</html>
