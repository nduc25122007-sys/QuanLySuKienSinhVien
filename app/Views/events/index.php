<div class="page-heading">
    <div>
        <div class="eyebrow">KHÁM PHÁ VÀ KẾT NỐI</div>
        <h1>Sự kiện nổi bật <span class="heading-spark">✦</span></h1>
        <p class="muted">Tìm hoạt động phù hợp và tạo nên những kỷ niệm đáng nhớ.</p>
    </div>
</div>

<div class="stats-row">
    <div class="stat-card">
        <span class="stat-icon lilac">▦</span>
        <div><small>Tổng sự kiện</small><b><?= count($events) ?></b></div>
    </div>
    <div class="stat-card">
        <span class="stat-icon peach">♡</span>
        <div><small>Đăng ký của bạn</small><b><?= count(array_filter($registrations, fn(array $r): bool => (int)$r['user_id'] === (int)$user['id'])) ?></b></div>
    </div>
    <div class="stat-card">
        <span class="stat-icon mint">✦</span>
        <div><small>Cộng đồng</small><b><?= count($users) ?></b></div>
    </div>
</div>

<div class="section-title">
    <h2>Tất cả sự kiện</h2>
    <span class="muted"><?= count($shown) === count($events) ? count($events) . ' hoạt động' : count($shown) . ' / ' . count($events) . ' hoạt động' ?></span>
</div>

<?php require dirname(__DIR__) . '/partials/event_filter.php'; ?>

<div class="event-grid">
    <?php $idx = 0; foreach ($shown as $ev): $k = $idx % 3; $num = ++$idx; $joined = registered($registrations, $ev['id'], $user['id']); $why = closedReason($ev, $registrations); $club = find($clubs, $ev['club_id'] ?? 0); ?>
        <article class="event-card">
            <div class="event-cover cover-<?= $k ?>">
                <span class="cover-tag"><?= e($club['name'] ?? 'CAMPUS EVENT') ?></span>
                <div class="cover-symbol"><?= ['✦', '◎', '↗'][$k] ?></div>
                <span class="cover-number"><?= sprintf('%02d', $num) ?></span>
            </div>
            <div class="event-body">
                <div class="event-meta">
                    <span>◷ <?= e(date('d/m/Y', strtotime((string)$ev['date']))) ?></span>
                    <span class="status <?= $why !== '' ? 'closed' : '' ?>"><?= e($why !== '' ? $why : ($ev['status'] ?? 'Sắp diễn ra')) ?></span>
                </div>
                <h3><?= e($ev['name']) ?></h3>
                <p class="event-desc"><?= e($ev['description'] ?? '') ?></p>
                <div class="event-detail">
                    <span>⌖ <?= e($ev['place']) ?></span>
                    <span>◷ <?= e($ev['time']) ?></span>
                </div>
                <div class="event-actions">
                    <?php if ($joined): ?>
                        <button type="button" class="btn soft" disabled>✓ Đã đăng ký</button>
                    <?php elseif ($why !== ''): ?>
                        <button type="button" class="btn soft" disabled><?= e($why) ?></button>
                    <?php else: ?>
                        <form method="post">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="join_event">
                            <input type="hidden" name="event_id" value="<?= (int)$ev['id'] ?>">
                            <button type="submit" class="btn primary">Đăng ký tham gia →</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
    <?php if (!$shown): ?>
        <div class="empty-state">Không có sự kiện phù hợp.</div>
    <?php endif; ?>
</div>
