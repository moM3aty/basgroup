<?php
session_start();
require_once __DIR__ . '/db.php';

$uploadDir = __DIR__ . '/uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// تسجيل الخروج
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['admin_logged']);
    header('Location: admin.php');
    exit;
}

// تسجيل الدخول
$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === 'admin' && $password === 'admin123') {
        $_SESSION['admin_logged'] = true;
        header('Location: admin.php');
        exit;
    } else {
        $loginError = 'اسم المستخدم أو كلمة المرور غير صحيحة!';
    }
}

$isLoggedIn = isset($_SESSION['admin_logged']) && $_SESSION['admin_logged'] === true;

// حذف مقال
if ($isLoggedIn && isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $delId = $_GET['id'];
    $stmt = $pdo->prepare("DELETE FROM articles WHERE id = ?");
    $stmt->execute([$delId]);
    header('Location: admin.php');
    exit;
}

// إضافة / تعديل مقال مع رفع الصورة Choose File
if ($isLoggedIn && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_article'])) {
    $originalKey = trim($_POST['original_key'] ?? '');
    $articleId = trim($_POST['article_id'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $date = trim($_POST['date'] ?? '');
    $shortDesc = trim($_POST['short_desc'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $sideTitle = trim($_POST['side_title'] ?? '');
    $sideList = trim($_POST['side_list'] ?? '');

    $imagePath = 'images/logo.png';
    if ($originalKey) {
        $stmt = $pdo->prepare("SELECT img FROM articles WHERE id = ?");
        $stmt->execute([$originalKey]);
        $row = $stmt->fetch();
        if ($row) {
            $imagePath = $row['img'];
        }
    }

    // رفع الملف من الجهاز Choose File
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['image']['tmp_name'];
        $fileName = $_FILES['image']['name'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (in_array($ext, $allowed)) {
            $newFileName = time() . '_' . uniqid() . '.' . $ext;
            $destPath = $uploadDir . $newFileName;
            if (move_uploaded_file($fileTmpPath, $destPath)) {
                $imagePath = 'uploads/' . $newFileName;
            }
        }
    }

    if ($originalKey) {
        // تحديث مقال موجود
        $stmt = $pdo->prepare("UPDATE articles SET id = ?, title = ?, date = ?, img = ?, short_desc = ?, content = ?, side_title = ?, side_list = ? WHERE id = ?");
        $stmt->execute([$articleId, $title, $date, $imagePath, $shortDesc, $content, $sideTitle, $sideList, $originalKey]);
    } else {
        // إضافة مقال جديد
        $stmt = $pdo->prepare("INSERT INTO articles (id, title, date, img, short_desc, content, side_title, side_list) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$articleId, $title, $date, $imagePath, $shortDesc, $content, $sideTitle, $sideList]);
    }

    header('Location: admin.php');
    exit;
}

// جلب المقال المراد تعديله
$editData = null;
if ($isLoggedIn && isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM articles WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $editData = $stmt->fetch();
}

// جلب جميع المقالات للجدول
$articles = [];
if ($isLoggedIn) {
    $stmt = $pdo->query("SELECT * FROM articles ORDER BY created_at DESC");
    $articles = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم الفاخرة | شركة بأس للنقل البري</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        :root {
            --gold: #FFD700;
            --gold-hover: #ffe033;
            --gold-glow: rgba(255, 215, 0, 0.25);
            --bg-dark: #070707;
            --panel-bg: rgba(18, 18, 18, 0.75);
            --card-border: rgba(255, 215, 0, 0.15);
            --text-main: #ffffff;
            --text-muted: #999999;
            --danger: #ff4d4d;
            --info: #3399ff;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Cairo', sans-serif; }
        body { background: var(--bg-dark); color: var(--text-main); min-height: 100vh; overflow-x: hidden; }

        /* ================= LOGIN SCREEN ================= */
        .login-wrapper {
            display: flex; justify-content: center; align-items: center; min-height: 100vh;
            background: radial-gradient(circle at center, rgba(255, 215, 0, 0.08) 0%, rgba(0,0,0,0.98) 70%);
            position: relative; overflow: hidden;
        }
        .login-wrapper::before {
            content: ''; position: absolute; width: 300px; height: 300px;
            background: var(--gold); border-radius: 50%; filter: blur(150px); opacity: 0.15;
            top: 20%; right: 20%; animation: floatGlow 10s infinite alternate;
        }
        @keyframes floatGlow { from { transform: translate(0,0); } to { transform: translate(-50px, 50px); } }

        .login-card {
            background: var(--panel-bg); backdrop-filter: blur(25px); border: 1px solid var(--card-border);
            padding: 50px 40px; border-radius: 30px; width: 100%; max-width: 440px; text-align: center;
            box-shadow: 0 30px 60px rgba(0,0,0,0.7); position: relative; z-index: 10;
        }
        .login-card .brand-icon {
            width: 70px; height: 70px; background: rgba(255, 215, 0, 0.1); border: 2px solid var(--gold);
            border-radius: 20px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;
            font-size: 2rem; color: var(--gold); box-shadow: 0 0 20px var(--gold-glow);
        }
        .login-card h2 { font-size: 2rem; font-weight: 900; color: #fff; margin-bottom: 5px; }
        .login-card p { color: var(--text-muted); font-size: 0.9rem; margin-bottom: 30px; }

        /* ================= LAYOUT ================= */
        .admin-layout { display: flex; min-height: 100vh; }

        /* Sidebar */
        .sidebar {
            width: 280px; background: rgba(10, 10, 10, 0.95); border-left: 1px solid var(--card-border);
            padding: 30px 20px; display: flex; flex-direction: column; justify-content: space-between;
            position: fixed; height: 100vh; right: 0; top: 0; z-index: 100; backdrop-filter: blur(20px);
        }
        .sidebar-brand { display: flex; align-items: center; gap: 15px; margin-bottom: 40px; padding: 0 10px; }
        .sidebar-brand i { font-size: 2.2rem; color: var(--gold); }
        .sidebar-brand div h3 { font-size: 1.3rem; font-weight: 900; color: var(--gold); line-height: 1; }
        .sidebar-brand div span { font-size: 0.75rem; color: var(--text-muted); font-weight: 700; letter-spacing: 1px; }

        .menu-list { list-style: none; display: flex; flex-direction: column; gap: 10px; }
        .menu-item a {
            text-decoration: none; color: var(--text-muted); padding: 14px 18px; border-radius: 16px;
            font-weight: 700; font-size: 0.95rem; display: flex; align-items: center; gap: 15px; transition: 0.3s;
        }
        .menu-item a:hover, .menu-item.active a {
            background: rgba(255, 215, 0, 0.1); color: var(--gold); border-right: 4px solid var(--gold);
        }

        .user-profile {
            background: rgba(255, 255, 255, 0.03); border: 1px solid var(--card-border);
            padding: 15px; border-radius: 20px; display: flex; align-items: center; justify-content: space-between;
        }
        .user-info { display: flex; align-items: center; gap: 12px; }
        .avatar { width: 42px; height: 42px; background: var(--gold); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #000; font-weight: 900; }
        .user-details h5 { font-size: 0.95rem; font-weight: 800; color: #fff; }
        .user-details span { font-size: 0.75rem; color: var(--text-muted); }
        .btn-logout-icon { color: var(--danger); font-size: 1.2rem; text-decoration: none; transition: 0.3s; }
        .btn-logout-icon:hover { transform: scale(1.15); }

        /* Main Content */
        .main-content { margin-right: 280px; flex: 1; padding: 40px; }
        
        .top-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 35px; }
        .page-title h1 { font-size: 2rem; font-weight: 900; color: #fff; }
        .page-title p { color: var(--text-muted); font-size: 0.9rem; }

        /* Stats Cards */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 40px; }
        .stat-card {
            background: var(--panel-bg); border: 1px solid var(--card-border); border-radius: 24px;
            padding: 25px; backdrop-filter: blur(15px); display: flex; align-items: center; gap: 20px;
            transition: 0.3s;
        }
        .stat-card:hover { transform: translateY(-5px); border-color: var(--gold); box-shadow: 0 15px 30px rgba(0,0,0,0.5); }
        .stat-icon {
            width: 60px; height: 60px; background: rgba(255, 215, 0, 0.1); border-radius: 18px;
            display: flex; align-items: center; justify-content: center; font-size: 1.8rem; color: var(--gold);
        }
        .stat-data h3 { font-size: 1.8rem; font-weight: 900; color: #fff; line-height: 1; margin-bottom: 5px; }
        .stat-data p { color: var(--text-muted); font-size: 0.85rem; font-weight: 700; }

        /* Form & Cards */
        .content-card {
            background: var(--panel-bg); border: 1px solid var(--card-border); border-radius: 28px;
            padding: 35px; backdrop-filter: blur(20px); margin-bottom: 40px; box-shadow: 0 20px 40px rgba(0,0,0,0.3);
            transition: all 0.4s ease;
        }
        .card-header-custom { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; border-bottom: 1px solid rgba(255,255,255,0.05); padding-bottom: 15px; }
        .card-header-custom h3 { font-size: 1.4rem; font-weight: 900; color: var(--gold); display: flex; align-items: center; gap: 10px; }

        /* Form Controls */
        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; }
        .full-width { grid-column: span 2; }
        .form-group { text-align: right; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 700; color: #ddd; font-size: 0.9rem; }
        .form-control {
            width: 100%; background: rgba(0,0,0,0.6); border: 1px solid rgba(255,255,255,0.1); padding: 14px 18px;
            border-radius: 14px; color: #fff; font-size: 0.95rem; outline: none; transition: 0.3s;
        }
        .form-control:focus { border-color: var(--gold); box-shadow: 0 0 15px var(--gold-glow); }
        textarea.form-control { resize: vertical; min-height: 130px; }

        /* File Upload Dropzone Style */
        .file-upload-box {
            border: 2px dashed rgba(255, 215, 0, 0.3); background: rgba(0,0,0,0.3); border-radius: 16px;
            padding: 25px; text-align: center; cursor: pointer; transition: 0.3s; position: relative;
        }
        .file-upload-box:hover { border-color: var(--gold); background: rgba(255, 215, 0, 0.05); }
        .file-upload-box i { font-size: 2.2rem; color: var(--gold); margin-bottom: 10px; display: block; }
        .file-upload-box input[type="file"] { position: absolute; top: 0; left: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; }
        .preview-img { max-width: 150px; max-height: 100px; border-radius: 12px; border: 1px solid var(--gold); margin-top: 15px; }

        /* Buttons */
        .btn-gold {
            background: var(--gold); color: #000; border: none; padding: 14px 30px; border-radius: 14px;
            font-weight: 900; font-size: 1rem; cursor: pointer; transition: 0.3s; text-decoration: none;
            display: inline-flex; align-items: center; justify-content: center; gap: 10px;
        }
        .btn-gold:hover { background: var(--gold-hover); box-shadow: 0 0 25px var(--gold-glow); transform: translateY(-2px); }
        .btn-secondary { background: rgba(255,255,255,0.1); color: #fff; margin-right: 10px; }
        .btn-secondary:hover { background: rgba(255,255,255,0.2); }
        .btn-close-form { background: rgba(255, 77, 77, 0.15); color: var(--danger); border: 1px solid rgba(255, 77, 77, 0.3); padding: 8px 16px; border-radius: 10px; font-weight: 800; cursor: pointer; transition: 0.3s; }
        .btn-close-form:hover { background: var(--danger); color: #fff; }

        /* Table */
        .table-responsive { overflow-x: auto; }
        .custom-table { width: 100%; border-collapse: separate; border-spacing: 0 10px; text-align: right; }
        .custom-table th { padding: 15px 20px; color: var(--gold); font-weight: 900; font-size: 0.9rem; text-transform: uppercase; }
        .custom-table tbody tr { background: rgba(0, 0, 0, 0.4); border-radius: 16px; transition: 0.3s; }
        .custom-table tbody tr:hover { transform: scale(1); background: rgba(255, 215, 0, 0.04); }
        .custom-table td { padding: 18px 20px; color: #ddd; vertical-align: middle; border-top: 1px solid rgba(255,255,255,0.03); border-bottom: 1px solid rgba(255,255,255,0.03); }
        .custom-table td:first-child { border-radius: 0 16px 16px 0; }
        .custom-table td:last-child { border-radius: 16px 0 0 16px; }

        .article-thumb { width: 65px; height: 50px; object-fit: cover; border-radius: 12px; border: 1px solid var(--card-border); }
        .badge-id { background: rgba(255, 215, 0, 0.1); color: var(--gold); padding: 5px 12px; border-radius: 8px; font-weight: 700; font-size: 0.8rem; border: 1px solid var(--card-border); }

        .btn-action { width: 36px; height: 36px; border-radius: 10px; border: none; display: inline-flex; align-items: center; justify-content: center; color: #fff; text-decoration: none; transition: 0.3s; margin-left: 5px; }
        .btn-edit { background: rgba(51, 153, 255, 0.2); color: var(--info); border: 1px solid rgba(51, 153, 255, 0.3); }
        .btn-edit:hover { background: var(--info); color: #fff; }
        .btn-delete { background: rgba(255, 77, 77, 0.2); color: var(--danger); border: 1px solid rgba(255, 77, 77, 0.3); }
        .btn-delete:hover { background: var(--danger); color: #fff; }

        @media (max-width: 1024px) {
            .sidebar { width: 90px; padding: 20px 10px; }
            .sidebar-brand div, .menu-item span, .user-details { display: none; }
            .main-content { margin-right: 90px; padding: 20px; }
            .form-grid { grid-template-columns: 1fr; }
            .full-width { grid-column: span 1; }
        }
    </style>
</head>
<body>

<?php if (!$isLoggedIn): ?>
    <div class="login-wrapper">
        <div class="login-card">
            <div class="brand-icon"><i class="fas fa-truck-moving"></i></div>
            <h2>شركة بأس للنقل</h2>
            <p>سجل الدخول لوحدة إدارة محتوى المدونة</p>
            <form method="POST">
                <input type="hidden" name="login" value="1">
                <div class="form-group" style="margin-bottom: 15px;">
                    <label>اسم المستخدم</label>
                    <input type="text" name="username" class="form-control" placeholder="أدخل اسم المستخدم" required>
                </div>
                <div class="form-group" style="margin-bottom: 25px;">
                    <label>كلمة المرور</label>
                    <input type="password" name="password" class="form-control" placeholder="أدخل كلمة المرور" required>
                </div>
                <button type="submit" class="btn-gold" style="width: 100%;"><i class="fas fa-sign-in-alt"></i> تسجيل الدخول</button>
                <?php if ($loginError): ?>
                    <div style="color: var(--danger); font-size: 0.85rem; margin-top: 15px; font-weight: 700;"><?= htmlspecialchars($loginError) ?></div>
                <?php endif; ?>
            </form>
        </div>
    </div>
<?php else: ?>
    <div class="admin-layout">
        <aside class="sidebar">
            <div>
                <div class="sidebar-brand">
                    <i class="fas fa-truck-moving"></i>
                    <div>
                        <h3>شركة بأس</h3>
                        <span>لوحة التحكم 2026</span>
                    </div>
                </div>
                <ul class="menu-list">
                    <li class="menu-item active">
                        <a href="admin.php"><i class="fas fa-newspaper"></i> <span>إدارة المقالات</span></a>
                    </li>
                    <li class="menu-item">
                        <a href="index.php" target="_blank"><i class="fas fa-external-link-alt"></i> <span>عرض الموقع</span></a>
                    </li>
                </ul>
            </div>

            <div class="user-profile">
                <div class="user-info">
                    <div class="avatar">A</div>
                    <div class="user-details">
                        <h5>المدير العام</h5>
                        <span>admin@baas.sa</span>
                    </div>
                </div>
                <a href="admin.php?action=logout" class="btn-logout-icon" title="تسجيل الخروج"><i class="fas fa-power-off"></i></a>
            </div>
        </aside>

        <main class="main-content">
            <div class="top-header">
                <div class="page-title">
                    <h1>إدارة المدونة والمقالات</h1>
                    <p>أهلاً بك، يمكنك إضافة وتعديل وحذف المقالات بسهولة من هنا.</p>
                </div>
                <button type="button" class="btn-gold" onclick="openAddForm()"><i class="fas fa-plus"></i> إضافة مقال جديد</button>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
                    <div class="stat-data">
                        <h3><?= count($articles) ?></h3>
                        <p>إجمالي المقالات المنشورة</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-database"></i></div>
                    <div class="stat-data">
                        <h3 style="color: #25D366; font-size: 1.2rem;">متصل (MySQL)</h3>
                        <p>حالة قاعدة البيانات</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-clock"></i></div>
                    <div class="stat-data">
                        <h3><?= !empty($articles) ? htmlspecialchars($articles[0]['date']) : 'لا يوجد' ?></h3>
                        <p>أحدث تاريخ نشر</p>
                    </div>
                </div>
            </div>

            <div class="content-card" id="editor-section" style="display: <?= $editData ? 'block' : 'none' ?>;">
                <div class="card-header-custom">
                    <h3>
                        <i class="fas <?= $editData ? 'fa-edit' : 'fa-pen-nib' ?>"></i>
                        <?= $editData ? 'تعديل مقال: ' . htmlspecialchars($editData['title']) : 'إضافة مقال جديد' ?>
                    </h3>
                    <button type="button" class="btn-close-form" onclick="hideForm()"><i class="fas fa-times"></i> إغلاق النموذج</button>
                </div>

                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="save_article" value="1">
                    <input type="hidden" name="original_key" value="<?= $editData ? htmlspecialchars($editData['id']) : '' ?>">

                    <div class="form-grid">
                        <div class="form-group">
                            <label>معرف المقال (ID فريد بالإنجليزية مثلاً: scrap, transport)</label>
                            <input type="text" name="article_id" class="form-control" value="<?= $editData ? htmlspecialchars($editData['id']) : '' ?>" placeholder="مثال: Heavy-equipment" required>
                        </div>

                        <div class="form-group">
                            <label>عنوان المقال الرئيسي</label>
                            <input type="text" name="title" class="form-control" value="<?= $editData ? htmlspecialchars($editData['title']) : '' ?>" placeholder="أدخل عنوان المقال" required>
                        </div>

                        <div class="form-group">
                            <label>تاريخ النشر</label>
                            <input type="text" name="date" class="form-control" value="<?= $editData ? htmlspecialchars($editData['date']) : '15 أغسطس 2026' ?>" required>
                        </div>

                        <div class="form-group">
                            <label>عنوان القائمة الجانبية (Side Title)</label>
                            <input type="text" name="side_title" class="form-control" value="<?= $editData ? htmlspecialchars($editData['side_title']) : '' ?>" placeholder="مثال: مميزات الخدمة" required>
                        </div>

                        <div class="form-group full-width">
                            <label>صورة المقال الرئيسية (Choose File من جهازك)</label>
                            <div class="file-upload-box">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <p style="font-weight: 700; color: #ddd; margin-bottom: 5px;">اضغط هنا لاختيار صورة المقال من جهازك</p>
                                <span style="font-size: 0.75rem; color: var(--text-muted);">يدعم صيغ JPG, PNG, WEBP</span>
                                <input type="file" name="image" accept="image/*" id="imgInput">
                            </div>
                            <?php if ($editData && !empty($editData['img'])): ?>
                                <div style="margin-top: 10px; text-align: center;">
                                    <span style="font-size: 0.8rem; color: var(--text-muted);">الصورة الحالية المستخدمة:</span><br>
                                    <img src="<?= htmlspecialchars($editData['img']) ?>" class="preview-img">
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group full-width">
                            <label>الوصف المختصر (يظهر في كارت المدونة بالرئيسية)</label>
                            <textarea name="short_desc" class="form-control" placeholder="اكتب نبذة مختصرة تجذب القارئ..." required><?= $editData ? htmlspecialchars($editData['short_desc']) : '' ?></textarea>
                        </div>

                        <div class="form-group full-width">
                            <label>المحتوى التفصيلي للمقال (يقبل وسوم HTML مثل h2, p, div)</label>
                            <textarea name="content" class="form-control" style="min-height: 220px;" placeholder="اكتب المحتوى الكامل للمقال هنا..." required><?= $editData ? htmlspecialchars($editData['content']) : '' ?></textarea>
                        </div>

                        <div class="form-group full-width">
                            <label>نقاط القائمة الجانبية (افصل بين كل نقطة بألفصلة ',')</label>
                            <input type="text" name="side_list" class="form-control" value="<?= $editData ? htmlspecialchars($editData['side_list']) : '' ?>" placeholder="مثال: وزن رقمي دقيق, دفع نقدي فوري, إخلاء سريع" required>
                        </div>
                    </div>

                    <div style="margin-top: 30px; display: flex; align-items: center; gap: 15px;">
                        <button type="submit" class="btn-gold"><i class="fas fa-save"></i> حفظ المقال في قاعدة البيانات</button>
                        <button type="button" class="btn-gold btn-secondary" onclick="hideForm()"><i class="fas fa-times"></i> إغلاق النموذج</button>
                    </div>
                </form>
            </div>

            <div class="content-card">
                <div class="card-header-custom">
                    <h3><i class="fas fa-list-ul"></i> المقالات المنشورة بجدول البيانات</h3>
                </div>

                <div class="table-responsive">
                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>الصورة</th>
                                <th>العنوان الرئيسي</th>
                                <th>تاريخ النشر</th>
                                <th>المعرف (ID)</th>
                                <th>الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($articles)): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 30px; color: var(--text-muted);">لا توجد مقالات مسجلة حالياً بقاعدة البيانات.</td>
                                </tr>
                            <?php endif; ?>

                            <?php foreach ($articles as $item): ?>
                                <tr>
                                    <td><img src="<?= htmlspecialchars($item['img']) ?>" class="article-thumb"></td>
                                    <td><strong style="color: #fff; font-size: 1rem;"><?= htmlspecialchars($item['title']) ?></strong></td>
                                    <td><?= htmlspecialchars($item['date']) ?></td>
                                    <td><span class="badge-id"><?= htmlspecialchars($item['id']) ?></span></td>
                                    <td>
                                        <a href="admin.php?action=edit&id=<?= urlencode($item['id']) ?>#editor-section" class="btn-action btn-edit" title="تعديل المقال"><i class="fas fa-edit"></i></a>
                                        <a href="admin.php?action=delete&id=<?= urlencode($item['id']) ?>" class="btn-action btn-delete" onclick="return confirm('هل أنت تأكد من رغبتك في حذف هذا المقال نهائياً؟')" title="حذف المقال"><i class="fas fa-trash-alt"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script>
        function openAddForm() {
            const formSection = document.getElementById('editor-section');
            formSection.style.display = 'block';
            formSection.scrollIntoView({ behavior: 'smooth' });
        }

        function hideForm() {
            const formSection = document.getElementById('editor-section');
            formSection.style.display = 'none';
        }
    </script>
<?php endif; ?>

</body>
</html>