<form method="get" class="search">
    <input type="hidden" name="page" value="events">
    <input name="q" value="<?= e($fq) ?>" placeholder="Tìm theo tên...">
    <select name="club">
        <option value="0">Tất cả CLB</option>
        <?php foreach ($clubs as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= $fc === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <label><input type="checkbox" name="open" value="1" <?= $fo ? 'checked' : '' ?>> Đang mở</label>
    <button type="submit" class="btn outline">Lọc</button>
</form>
