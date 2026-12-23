<div class="page-heading">
    <div>
        <div class="eyebrow">LỊCH HOẠT ĐỘNG CỦA BẠN</div>
        <h1>Sự kiện của tôi</h1>
        <p class="muted">Theo dõi những sự kiện bạn đã đăng ký tham gia.</p>
    </div>
</div>

<div class="panel table-panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Sự kiện</th>
                    <th>Ngày tổ chức</th>
                    <th>Địa điểm</th>
                    <th>Trạng thái</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php
                $myRegs = array_values(array_filter(
                    $registrations,
                    fn(array $r): bool => (int)$r['user_id'] === (int)$user['id']
                ));
                $rendered = 0;
                foreach ($myRegs as $r):
                    $ev = find($events, $r['event_id']);
                    if (!$ev) {
                        continue;
                    }
                    $rendered++;
                    $deadline = (string)($ev['deadline'] ?? $ev['date'] ?? '');
                    $pastDeadline = $deadline !== '' && date('Y-m-d') > $deadline;
                ?>
                    <tr>
                        <td>
                            <b><?= e($ev['name']) ?></b>
                            <small><?= e($ev['time']) ?></small>
                        </td>
                        <td><?= e(date('d/m/Y', strtotime((string)$ev['date']))) ?></td>
                        <td><?= e($ev['place']) ?></td>
                        <td>
                            <span class="status <?= !empty($r['attended']) ? 'done' : '' ?>">
                                <?= !empty($r['attended']) ? 'Đã điểm danh' : 'Đã đăng ký' ?>
                            </span>
                        </td>
                        <td>
                            <?php if (empty($r['attended']) && !$pastDeadline): ?>
                                <form method="post" onsubmit="return confirm('Bạn muốn hủy đăng ký sự kiện này?')">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="cancel_registration">
                                    <input type="hidden" name="event_id" value="<?= (int)$ev['id'] ?>">
                                    <button type="submit" class="text-btn">Hủy đăng ký</button>
                                </form>
                            <?php elseif (empty($r['attended']) && $pastDeadline): ?>
                                <small class="muted">Đã quá hạn hủy</small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($rendered === 0): ?>
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">
                                Bạn chưa đăng ký sự kiện nào. <a href="index.php?page=events">Khám phá sự kiện →</a>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
