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
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand side-brand" href="index.php?page=<?= $isManager ? 'dashboard' : 'events' ?>"><span class="brand-mark">✦</span> CampusConnect</a>
        <div class="side-caption"><?= $isManager ? 'KHÔNG GIAN QUẢN LÍ' : 'KHÔNG GIAN CỦA BẠN' ?></div>
        <nav class="nav">
            <?php if ($isManager): ?>
                <?php
                $navItems = [
                    'dashboard' => ['◎', 'Tổng quan'],
                    'events' => ['▦', 'Sự kiện'],
                    'attendance' => ['✓', 'Điểm danh'],
                ];
                if ($isAdmin) {
                    $navItems['clubs'] = ['✦', 'Câu lạc bộ'];
                    $navItems['users'] = ['♡', 'Tài khoản'];
                }
                foreach ($navItems as $key => [$icon, $label]):
                    $isActive = $page === $key || ($key === 'events' && $page === 'event_form');
                ?>
                    <a class="<?= $isActive ? 'active' : '' ?>" href="index.php?page=<?= e($key) ?>"><span><?= e($icon) ?></span> <?= e($label) ?></a>
                <?php endforeach; ?>
            <?php else: ?>
                <a class="<?= $page === 'events' ? 'active' : '' ?>" href="index.php?page=events"><span>▦</span> Sự kiện</a>
                <a class="<?= $page === 'my_events' ? 'active' : '' ?>" href="index.php?page=my_events"><span>♡</span> Sự kiện của tôi</a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-bottom">
            <div class="help-card">
                <div class="help-spark">✦</div>
                <b>Cùng tạo trải nghiệm!</b>
                <p><?= $isManager ? 'Tổ chức sự kiện để kết nối sinh viên.' : 'Tham gia sự kiện để kết nối và phát triển.' ?></p>
            </div>
            <form method="post" action="index.php" class="logout-form">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="logout">
                <button type="submit" class="logout"><span>↪</span> Đăng xuất</button>
            </form>
        </div>
    </aside>
    <main class="main-area">
        <header class="topbar">
            <div class="breadcrumb">
                <?= $isAdmin ? 'Quản trị viên' : ($isManager ? 'Ban tổ chức' : 'Không gian sinh viên') ?>
                <span>/</span>
                <?= e($pageTitle) ?>
            </div>
            <div class="profile">
                <div class="avatar"><?= e(mb_substr((string)$user['name'], 0, 1, 'UTF-8')) ?></div>
                <div>
                    <b><?= e($user['name']) ?></b>
                    <small><?= $isAdmin ? 'Quản trị viên' : ($isManager ? 'Ban tổ chức' : 'Thành viên') ?></small>
                </div>
            </div>
        </header>
        <div class="content">
            <?php if ($message !== ''): ?>
                <div class="alert <?= $messageType === 'error' ? 'error' : 'success' ?>"><?= e($message) ?></div>
            <?php endif; ?>
            <?php if (!empty($errors['general'])): ?>
                <div class="alert error"><?= e($errors['general']) ?></div>
            <?php endif; ?>

            <?php require $contentView; ?>

            <footer class="page-footer">
                CampusConnect <span>•</span> Kết nối để cùng phát triển.
                <span>•</span> <a href="../about/about.php">Giới thiệu nhóm</a>
            </footer>
        </div>
    </main>
</div>
</body>
</html>
