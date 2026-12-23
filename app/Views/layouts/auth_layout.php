<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - CampusConnect</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <main class="auth-layout">
        <section class="auth-intro">
            <a class="brand" href="index.php?page=events"><span class="brand-mark">✦</span> CampusConnect</a>
            <div class="intro-copy">
                <span class="eyebrow">KẾT NỐI • TRẢI NGHIỆM • PHÁT TRIỂN</span>
                <h1>Mỗi sự kiện<br>là một hành trình<br><em>đáng nhớ.</em></h1>
                <p>Không gian kết nối sinh viên, khám phá câu lạc bộ và cùng nhau tạo nên những trải nghiệm mới.</p>
                <div class="intro-pills"><span>✦ Sự kiện</span><span>◎ Câu lạc bộ</span><span>↗ Cộng đồng</span></div>
            </div>
            <div class="decor decor-one"></div>
            <div class="decor decor-two"></div>
            <div class="auth-foot">CAMPUSCONNECT · STUDENT COMMUNITY</div>
        </section>
        <section class="auth-panel">
            <div class="auth-card">
                <div class="mobile-brand">✦ CampusConnect</div>
                <?php require $contentView; ?>
            </div>
            <div class="auth-copyright">© 2026 CampusConnect · <a href="../about/about.php">Giới thiệu nhóm</a></div>
        </section>
    </main>
</body>
</html>
