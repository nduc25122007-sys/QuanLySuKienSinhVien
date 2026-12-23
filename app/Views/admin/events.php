<?php
$matchedEvents = array_values(array_filter(
    $mine,
    fn(array $ev): bool => $adminSearch === ''
        || mb_stripos((string)$ev['name'], $adminSearch, 0, 'UTF-8') !== false
        || mb_stripos((string)$ev['place'], $adminSearch, 0, 'UTF-8') !== false
));
?>
<div class="page-heading">
    <div>
        <div class="eyebrow">DÀNH CHO BAN TỔ CHỨC</div>
        <h1>Quản lý sự kiện <span class="heading-spark">✦</span></h1>
    </div>
    <a class="btn primary" href="index.php?page=event_form">＋ Thêm sự kiện</a>
</div>

<form method="get" class="search">
    <input type="hidden" name="page" value="events">
    <input name="q" value="<?= e($adminSearch) ?>" placeholder="Tìm theo tên hoặc địa điểm...">
    <button type="submit" class="btn outline">Tìm</button>
</form>

<div class="event-grid">
    <?php $idx = 0; foreach ($matchedEvents as $ev): $k = $idx % 3; $num = ++$idx; $why = closedReason($ev, $registrations); $club = find($clubs, $ev['club_id'] ?? 0); ?>
        <article class="event-card">
            <div class="event-cover cover-<?= $k ?>">
                <span class="cover-tag"><?= e($club['name'] ?? 'CAMPUS EVENT') ?></span>
                <div class="cover-symbol"><?= ['✦', '◎', '↗'][$k] ?></div>
                <span class="cover-number"><?= sprintf('%02d', $num) ?></span>
            </div>
            <div class="event-body">
                <div class="event-meta">
                    <span>◷ <?= e(date('d/m/Y', strtotime((string)$ev['date']))) ?></span>
                    <span class="status <?= $why !== '' ? 'closed' : '' ?>"><?= e($why !== '' ? $why : 'Đang mở') ?></span>
                </div>
                <h3><?= e($ev['name']) ?></h3>
                <p class="event-desc"><?= e($ev['description'] ?? '') ?></p>
                <div class="event-detail">
                    <span>⌖ <?= e($ev['place']) ?></span>
                    <span>♡ <?= total($registrations, $ev['id']) ?> / <?= ((int)($ev['capacity'] ?? 0) > 0) ? (int)$ev['capacity'] : '∞' ?></span>
                </div>
                <div class="row-actions">
                    <a class="btn primary" href="index.php?page=attendance&amp;event_id=<?= (int)$ev['id'] ?>">Danh sách</a>
                    <a class="icon-btn" title="Sửa" href="index.php?page=event_form&amp;id=<?= (int)$ev['id'] ?>">✎</a>
                    <?= btn('delete_event', $ev['id'], '×', 'icon-btn danger', 'Xóa sự kiện và toàn bộ đăng ký?', 'Xóa') ?>
                    <?= btn('toggle_event', $ev['id'], ($ev['open'] ?? true) ? 'Đóng đăng ký' : 'Mở đăng ký') ?>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
    <?php if (!$matchedEvents): ?>
        <div class="empty-state">Không có sự kiện phù hợp.</div>
    <?php endif; ?>
</div>
