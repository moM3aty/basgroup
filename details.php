<?php
require_once __DIR__ . '/db.php';

$id = $_GET['id'] ?? 'scrap';
$stmt = $pdo->prepare("SELECT * FROM articles WHERE id = ?");
$stmt->execute([$id]);
$data = $stmt->fetch();

$sideList = [];
if ($data && !empty($data['side_list'])) {
    $sideList = array_map('trim', explode(',', $data['side_list']));
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?= $data ? htmlspecialchars($data['title']) : 'المقال غير موجود' ?> | شركة بأس 2026</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;700;900&display=swap" rel="stylesheet">
    <style>
        :root { --gold: #FFD700; --dark: #000000; --white: #ffffff; --text: #222222; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Cairo', sans-serif; }
        body { background-color: var(--white); color: var(--text); overflow-x: hidden; line-height: 1.8; }
        .details-header { background: var(--dark); padding: 15px 5%; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 1000; border-bottom: 4px solid var(--gold); box-shadow: 0 5px 20px rgba(0,0,0,0.2); }
        .brand-side { display: flex; align-items: center; gap: 15px; }
        .brand-side h2 { color: var(--gold); font-weight: 900; font-size: 1.5rem; letter-spacing: 1px; }
        .nav-side .btn-back { text-decoration: none; background: var(--gold); color: var(--dark); padding: 10px 25px; border-radius: 12px; font-weight: 900; display: flex; align-items: center; gap: 10px; transition: 0.3s; border: 2px solid var(--gold); }
        .nav-side .btn-back:hover { background: transparent; color: var(--gold); }
        .hero-banner { height: 550px; width: 100%; position: relative; background: var(--dark); overflow: hidden; }
        .hero-banner img { width: 100%; height: 100%; object-fit: cover; opacity: 0.6; animation: zoomImg 20s infinite alternate; }
        @keyframes zoomImg { from { transform: scale(1); } to { transform: scale(1.2); } }
        .hero-content { position: absolute; top: 0; left: 0; width: 100%; height: 100%; display: flex; flex-direction: column; justify-content: center; align-items: center; text-align: center; padding: 0 10%; background: linear-gradient(to top, rgba(0,0,0,0.9), transparent); }
        .hero-content h1 { font-size: 4rem; color: var(--gold); font-weight: 900; line-height: 1.2; text-shadow: 0 5px 15px rgba(0,0,0,0.5); margin-bottom: 20px; transform: translateY(30px); opacity: 0; animation: fadeInUp 1s forwards 0.5s; }
        @keyframes fadeInUp { to { transform: translateY(0); opacity: 1; } }
        .content-wrapper { max-width: 1300px; margin: 80px auto; padding: 0 5%; display: grid; grid-template-columns: 2fr 1fr; gap: 60px; }
        .article-body { text-align: justify; }
        .article-body h2 { font-size: 2.5rem; font-weight: 900; color: var(--dark); margin: 40px 0 25px; padding-right: 20px; border-right: 10px solid var(--gold); background: #fdfdfd; }
        .article-body p { font-size: 1.35rem; color: #444; margin-bottom: 30px; }
        .promo-box { background: #fff9e6; border: 2px dashed var(--gold); padding: 30px; border-radius: 20px; margin: 40px 0; }
        .promo-box h4 { font-weight: 900; font-size: 1.5rem; margin-bottom: 15px; color: var(--dark); }
        .sidebar { position: sticky; top: 120px; height: fit-content; }
        .side-card { background: var(--dark); color: var(--white); padding: 40px; border-radius: 30px; box-shadow: 0 20px 40px rgba(0,0,0,0.15); margin-bottom: 30px; position: relative; overflow: hidden; }
        .side-card::before { content: ''; position: absolute; top: -50%; left: -50%; width: 200%; height: 200%; background: radial-gradient(circle, rgba(255,215,0,0.1) 0%, transparent 70%); }
        .side-card h3 { color: var(--gold); font-weight: 900; font-size: 1.8rem; margin-bottom: 20px; position: relative; }
        .side-card ul { list-style: none; position: relative; }
        .side-card ul li { margin-bottom: 15px; display: flex; align-items: center; gap: 10px; font-weight: 700; }
        .side-card ul li i { color: var(--gold); }
        .wa-sticky { background: #25D366; color: #fff; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 15px; padding: 25px; border-radius: 20px; font-weight: 900; font-size: 1.4rem; transition: 0.3s; box-shadow: 0 15px 30px rgba(37, 211, 102, 0.3); }
        .wa-sticky:hover { transform: scale(1.05); }
        .footer-details { background: #f4f4f4; padding: 60px 5%; text-align: center; border-top: 1px solid #ddd; }
        .footer-details p { font-weight: 900; color: #888; font-size: 1.1rem; }
        @media (max-width: 1024px) {
            .content-wrapper { grid-template-columns: 1fr; }
            .hero-content h1 { font-size: 2.5rem; }
            .hero-banner { height: 400px; }
            .sidebar { position: relative; top: 0; }
        }
        @media (max-width: 480px) {
            .details-header { padding: 15px 3%; }
            .brand-side h2 { font-size: 1.1rem; }
            .nav-side .btn-back { padding: 8px 15px; font-size: 0.8rem; }
            .article-body h2 { font-size: 1.8rem; }
            .article-body p { font-size: 1.15rem; }
        }
    </style>
</head>
<body>
    <nav class="details-header">
        <div class="brand-side">
            <h2>شركة بأس للنقل البري</h2>
        </div>
        <div class="nav-side">
            <a href="index.php" class="btn-back"><i class="fas fa-arrow-right"></i> الرئيسية</a>
        </div>
    </nav>

    <?php if ($data): ?>
        <section class="hero-banner">
            <img src="<?= htmlspecialchars($data['img']) ?>" alt="<?= htmlspecialchars($data['title']) ?>">
            <div class="hero-content">
                <h1><?= htmlspecialchars($data['title']) ?></h1>
            </div>
        </section>
        <main class="content-wrapper">
            <article class="article-body">
                <?= $data['content'] ?>
            </article>
            <aside class="sidebar">
                <div class="side-card">
                    <h3><?= htmlspecialchars($data['side_title']) ?></h3>
                    <ul>
                        <?php foreach ($sideList as $item): ?>
                            <li><i class="fas fa-check-circle"></i> <?= htmlspecialchars($item) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <a href="https://wa.me/966594368198" class="wa-sticky">
                    تحدث مع خبيرنا الآن <i class="fab fa-whatsapp"></i>
                </a>
            </aside>
        </main>
    <?php else: ?>
        <div style="text-align: center; padding: 100px 20px;">
            <h2>المقال المطلوب غير موجود</h2>
            <p><a href="index.php" style="color: var(--gold); font-weight: 900;">العودة للصفحة الرئيسية</a></p>
        </div>
    <?php endif; ?>

    <footer class="footer-details">
        <p>© 2026 شركة بأس للنقل البري - جميع الحقوق محفوظة لعملاق اللوجستيات</p>
    </footer>
</body>
</html>