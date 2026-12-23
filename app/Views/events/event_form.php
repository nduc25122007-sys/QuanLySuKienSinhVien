<?php
$editing = $eventFormData;
$isEditing = (int)($editing['id'] ?? 0) > 0 && find($events, $editing['id']) !== null;
$selectedClubId = (int)($editing['club_id'] ?? ($isAdmin ? 0 : $myClub));
?>
<div class="page-heading">
    <div>
        <div class="eyebrow">DÀNH CHO BAN TỔ CHỨC</div>
        <h1><?= $isEditing ? 'Cập nhật sự kiện' : 'Tạo sự kiện mới' ?> <span class="heading-spark">✦</span></h1>
        <p class="muted">Điền đầy đủ thông tin để chia sẻ hoạt động với cộng đồng sinh viên.</p>
    </div>
    <a class="btn outline" href="index.php?page=events">← Quay lại</a>
</div>

<div class="panel form-panel">
    <form method="post" class="form-stack">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save_event">
        <input type="hidden" name="id" value="<?= $isEditing ? (int)$editing['id'] : 0 ?>">

        <label>
            Tên sự kiện *
            <input
                name="name"
                value="<?= e($editing['name'] ?? '') ?>"
                placeholder="Ví dụ: Ngày hội câu lạc bộ"
                class="<?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                required
            >
            <?php if (isset($errors['name'])): ?>
                <small class="field-error"><?= e($errors['name']) ?></small>
            <?php endif; ?>
        </label>

        <label>
            Câu lạc bộ tổ chức *
            <select name="club_id" class="<?= isset($errors['club_id']) ? 'is-invalid' : '' ?>" required>
                <option value="">-- Chọn câu lạc bộ --</option>
                <?php foreach ($clubs as $c): ?>
                    <?php if (!$isAdmin && (int)$c['id'] !== $myClub) { continue; } ?>
                    <option value="<?= (int)$c['id'] ?>" <?= $selectedClubId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['club_id'])): ?>
                <small class="field-error"><?= e($errors['club_id']) ?></small>
            <?php endif; ?>
        </label>

        <div class="two-fields">
            <label>
                Ngày tổ chức *
                <input
                    type="date"
                    name="date"
                    value="<?= e($editing['date'] ?? '') ?>"
                    class="<?= isset($errors['date']) ? 'is-invalid' : '' ?>"
                    required
                >
                <?php if (isset($errors['date'])): ?>
                    <small class="field-error"><?= e($errors['date']) ?></small>
                <?php endif; ?>
            </label>
            <label>
                Thời gian *
                <input
                    name="time"
                    value="<?= e($editing['time'] ?? '') ?>"
                    placeholder="08:00 - 11:00"
                    class="<?= isset($errors['time']) ? 'is-invalid' : '' ?>"
                    required
                >
                <?php if (isset($errors['time'])): ?>
                    <small class="field-error"><?= e($errors['time']) ?></small>
                <?php endif; ?>
            </label>
        </div>

        <div class="two-fields">
            <label>
                Hạn đăng ký *
                <input
                    type="date"
                    name="deadline"
                    value="<?= e($editing['deadline'] ?? ($editing['date'] ?? '')) ?>"
                    class="<?= isset($errors['deadline']) ? 'is-invalid' : '' ?>"
                    required
                >
                <?php if (isset($errors['deadline'])): ?>
                    <small class="field-error"><?= e($errors['deadline']) ?></small>
                <?php endif; ?>
            </label>
            <label>
                Số chỗ (0 = không giới hạn)
                <input
                    type="number"
                    min="0"
                    name="capacity"
                    value="<?= e($editing['capacity'] ?? 0) ?>"
                    class="<?= isset($errors['capacity']) ? 'is-invalid' : '' ?>"
                >
                <?php if (isset($errors['capacity'])): ?>
                    <small class="field-error"><?= e($errors['capacity']) ?></small>
                <?php endif; ?>
            </label>
        </div>

        <label>
            Địa điểm *
            <input
                name="place"
                value="<?= e($editing['place'] ?? '') ?>"
                placeholder="Hội trường A"
                class="<?= isset($errors['place']) ? 'is-invalid' : '' ?>"
                required
            >
            <?php if (isset($errors['place'])): ?>
                <small class="field-error"><?= e($errors['place']) ?></small>
            <?php endif; ?>
        </label>

        <label>
            Mô tả
            <textarea
                name="description"
                rows="4"
                placeholder="Giới thiệu ngắn về sự kiện..."
                class="<?= isset($errors['description']) ? 'is-invalid' : '' ?>"
            ><?= e($editing['description'] ?? '') ?></textarea>
            <?php if (isset($errors['description'])): ?>
                <small class="field-error"><?= e($errors['description']) ?></small>
            <?php endif; ?>
        </label>

        <div class="form-actions">
            <a class="btn outline" href="index.php?page=events">Hủy</a>
            <button type="submit" class="btn primary">Lưu sự kiện →</button>
        </div>
    </form>
</div>
