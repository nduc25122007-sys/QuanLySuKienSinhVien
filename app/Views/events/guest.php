<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sự kiện - CampusConnect</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="guest-shell">
<div class="content">
    <div class="page-heading">
        <div>
            <div class="eyebrow">KHÁM PHÁ VÀ KẾT NỐI</div>
            <h1>Sự kiện nổi bật <span class="heading-spark">✦</span></h1>
        </div>
        <div class="guest-header-actions">
            <a class="btn outline" href="../about/about.php">Giới thiệu nhóm</a>
            <a class="btn primary" href="index.php?page=login">Đăng nhập</a>
        </div>
    </div>

    <?php require dirname(__DIR__) . '/partials/event_filter.php'; ?>

    <div class="event-grid">
        <?php $idx = 0; foreach ($shown as $ev): $k = $idx % 3; $num = ++$idx; $club = find($clubs, $ev['club_id'] ?? 0); $reason = closedReason($ev, $registrations); ?>
            <article class="event-card">
                <div class="event-cover cover-<?= $k ?>">
                    <span class="cover-tag"><?= e($club['name'] ?? 'CAMPUS EVENT') ?></span>
                    <div class="cover-symbol"><?= ['✦', '◎', '↗'][$k] ?></div>
                    <span class="cover-number"><?= sprintf('%02d', $num) ?></span>
                </div>
                <div class="event-body">
                    <div class="event-meta">
                        <span>◷ <?= e(date('d/m/Y', strtotime((string)$ev['date']))) ?></span>
                        <span class="status <?= $reason !== '' ? 'closed' : '' ?>"><?= e($reason !== '' ? $reason : ($ev['status'] ?? 'Đang mở')) ?></span>
                    </div>
                    <h3><?= e($ev['name']) ?></h3>
                    <p class="event-desc"><?= e($ev['description'] ?? '') ?></p>
                    <div class="event-detail">
                        <span>⌖ <?= e($ev['place']) ?></span>
                        <span>◷ <?= e($ev['time']) ?></span>
                    </div>
                    <a class="btn soft" href="index.php?page=login"><?= e($reason !== '' ? $reason : 'Đăng nhập để đăng ký') ?></a>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if (!$shown): ?>
            <div class="empty-state">Không có sự kiện phù hợp.</div>
        <?php endif; ?>
    </div>

    <footer class="page-footer">
        CampusConnect <span>•</span> Kết nối để cùng phát triển.
        <span>•</span> <a href="../about/about.php">Giới thiệu nhóm</a>
    </footer>
</div>
</body>
</html>
