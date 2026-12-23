<?php
$selectedEventId = (int)($_GET['event_id'] ?? ($mine[0]['id'] ?? 0));
if (!find($mine, $selectedEventId)) {
    $selectedEventId = (int)($mine[0]['id'] ?? 0);
}
?>
<div class="page-heading">
    <div>
        <div class="eyebrow">DÀNH CHO BAN TỔ CHỨC</div>
        <h1>Người tham gia &amp; điểm danh <span class="heading-spark">✦</span></h1>
    </div>
</div>

<div class="panel attendance-panel">
    <?php if (!$mine): ?>
        <div class="empty-state">Chưa có sự kiện nào để điểm danh.</div>
    <?php else: ?>
        <form method="get" class="filter-row">
            <input type="hidden" name="page" value="attendance">
            <label>
                Chọn sự kiện
                <select name="event_id" onchange="this.form.submit()">
                    <?php foreach ($mine as $ev): ?>
                        <option value="<?= (int)$ev['id'] ?>" <?= $selectedEventId === (int)$ev['id'] ? 'selected' : '' ?>><?= e($ev['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </form>

        <form method="post">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="attendance">
            <input type="hidden" name="id" value="<?= $selectedEventId ?>">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Họ tên</th>
                            <th>Mã sinh viên</th>
                            <th>Email</th>
                            <th>Điểm danh</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $count = 0; foreach ($registrations as $r):
                            if ((int)$r['event_id'] !== $selectedEventId) { continue; }
                            $member = find($users, $r['user_id']);
                            if (!$member) { continue; }
                            $count++;
                        ?>
                            <tr>
                                <td><b><?= e($member['name']) ?></b></td>
                                <td><?= e($member['student_id']) ?></td>
                                <td><?= e($member['email']) ?></td>
                                <td>
                                    <label class="check-label">
                                        <input type="checkbox" name="attended[<?= (int)$member['id'] ?>]" value="1" <?= !empty($r['attended']) ? 'checked' : '' ?>>
                                        Có mặt
                                    </label>
                                </td>
                                <td>
                                    <button type="submit" class="text-btn" name="remove" value="<?= (int)$member['id'] ?>" onclick="return confirm('Xóa sinh viên này khỏi danh sách đăng ký?')">Xóa</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($count === 0): ?>
                            <tr>
                                <td colspan="5"><div class="empty-state">Chưa có sinh viên đăng ký sự kiện này.</div></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="form-actions">
                <span class="muted"><?= $count ?> người đăng ký</span>
                <button type="submit" class="btn primary">Lưu điểm danh ✓</button>
            </div>
        </form>
    <?php endif; ?>
</div>
