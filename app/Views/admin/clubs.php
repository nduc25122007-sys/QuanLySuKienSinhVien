<?php
$clubForm = $clubFormData;
$isEditingClub = (int)($clubForm['id'] ?? 0) > 0 && find($clubs, $clubForm['id']) !== null;
?>
<div class="page-heading">
    <div>
        <div class="eyebrow">DÀNH CHO QUẢN TRỊ VIÊN</div>
        <h1>Quản lý câu lạc bộ <span class="heading-spark">✦</span></h1>
    </div>
</div>

<div class="panel form-panel">
    <form method="post" class="form-stack">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save_club">
        <input type="hidden" name="id" value="<?= $isEditingClub ? (int)$clubForm['id'] : 0 ?>">

        <div class="two-fields">
            <label>
                Tên câu lạc bộ *
                <input
                    name="name"
                    value="<?= e($clubForm['name'] ?? '') ?>"
                    class="<?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                    required
                >
                <?php if (isset($errors['name'])): ?>
                    <small class="field-error"><?= e($errors['name']) ?></small>
                <?php endif; ?>
            </label>
            <label>
                Chủ nhiệm *
                <input
                    name="leader"
                    value="<?= e($clubForm['leader'] ?? '') ?>"
                    class="<?= isset($errors['leader']) ? 'is-invalid' : '' ?>"
                    required
                >
                <?php if (isset($errors['leader'])): ?>
                    <small class="field-error"><?= e($errors['leader']) ?></small>
                <?php endif; ?>
            </label>
        </div>

        <label>
            Mô tả
            <input
                name="description"
                value="<?= e($clubForm['description'] ?? '') ?>"
                class="<?= isset($errors['description']) ? 'is-invalid' : '' ?>"
            >
            <?php if (isset($errors['description'])): ?>
                <small class="field-error"><?= e($errors['description']) ?></small>
            <?php endif; ?>
        </label>

        <div class="form-actions">
            <a class="btn outline" href="index.php?page=clubs">Làm mới</a>
            <button type="submit" class="btn primary"><?= $isEditingClub ? 'Cập nhật' : 'Thêm câu lạc bộ' ?></button>
        </div>
    </form>
</div>

<div class="panel table-panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Câu lạc bộ</th>
                    <th>Chủ nhiệm</th>
                    <th>Số sự kiện</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clubs as $c): ?>
                    <tr>
                        <td>
                            <b><?= e($c['name']) ?></b>
                            <small><?= e($c['description'] ?? '') ?></small>
                        </td>
                        <td><?= e($c['leader']) ?></td>
                        <td><?= count(array_filter($events, fn(array $ev): bool => (int)($ev['club_id'] ?? 0) === (int)$c['id'])) ?></td>
                        <td>
                            <div class="row-actions">
                                <a href="index.php?page=clubs&amp;id=<?= (int)$c['id'] ?>">Sửa</a>
                                <?= btn('delete_club', $c['id'], 'Xóa', 'text-btn', 'Xóa câu lạc bộ này?') ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$clubs): ?>
                    <tr>
                        <td colspan="4"><div class="empty-state">Chưa có câu lạc bộ nào.</div></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
