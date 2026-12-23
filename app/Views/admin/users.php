<?php
$matchedUsers = array_values(array_filter(
    $students,
    fn(array $u): bool => $adminSearch === ''
        || mb_stripos((string)$u['name'], $adminSearch, 0, 'UTF-8') !== false
        || mb_stripos((string)$u['student_id'], $adminSearch, 0, 'UTF-8') !== false
        || mb_stripos((string)$u['email'], $adminSearch, 0, 'UTF-8') !== false
));
?>
<div class="page-heading">
    <div>
        <div class="eyebrow">DÀNH CHO QUẢN TRỊ VIÊN</div>
        <h1>Quản lý tài khoản <span class="heading-spark">✦</span></h1>
    </div>
</div>

<form method="get" class="search">
    <input type="hidden" name="page" value="users">
    <input name="q" value="<?= e($adminSearch) ?>" placeholder="Tìm theo tên, mã sinh viên hoặc email...">
    <button type="submit" class="btn outline">Tìm</button>
</form>

<div class="panel table-panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Họ tên</th>
                    <th>Mã sinh viên</th>
                    <th>Email</th>
                    <th>Trạng thái</th>
                    <th>Vai trò</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($matchedUsers as $u): ?>
                    <tr>
                        <td><b><?= e($u['name']) ?></b></td>
                        <td><?= e($u['student_id']) ?></td>
                        <td><?= e($u['email']) ?></td>
                        <td>
                            <span class="status <?= !empty($u['locked']) ? 'closed' : '' ?>">
                                <?= empty($u['locked']) ? 'Hoạt động' : 'Đã khóa' ?>
                            </span>
                        </td>
                        <td>
                            <form method="post" class="row-actions">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="set_role">
                                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                <select name="role">
                                    <option value="student" <?= ($u['role'] ?? '') === 'student' ? 'selected' : '' ?>>Thành viên</option>
                                    <option value="organizer" <?= ($u['role'] ?? '') === 'organizer' ? 'selected' : '' ?>>Ban tổ chức</option>
                                </select>
                                <select name="club_id">
                                    <option value="0">-- CLB --</option>
                                    <?php foreach ($clubs as $c): ?>
                                        <option value="<?= (int)$c['id'] ?>" <?= (int)($u['club_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="text-btn link-btn">Lưu</button>
                            </form>
                        </td>
                        <td>
                            <?= btn('toggle_user', $u['id'], empty($u['locked']) ? 'Khóa' : 'Mở khóa') ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$matchedUsers): ?>
                    <tr>
                        <td colspan="6"><div class="empty-state"><?= $students ? 'Không tìm thấy tài khoản phù hợp.' : 'Chưa có tài khoản sinh viên.' ?></div></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
