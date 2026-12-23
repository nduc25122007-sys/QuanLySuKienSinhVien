<?php
$attendedCount = count(array_filter($myRegs, fn(array $r): bool => !empty($r['attended'])));
$stats = [
    ['Sự kiện', count($mine), 'lilac', '▦'],
    ['Lượt đăng ký', count($myRegs), 'peach', '♡'],
    ['Đã có mặt', $attendedCount, 'mint', '✓'],
    ['Sinh viên', count($students), 'lilac', '✦'],
];
?>
<div class="page-heading">
    <div>
        <div class="eyebrow">DÀNH CHO BAN TỔ CHỨC</div>
        <h1>Tổng quan <span class="heading-spark">✦</span></h1>
    </div>
</div>

<div class="stats-row four-cols">
    <?php foreach ($stats as [$label, $value, $tone, $icon]): ?>
        <div class="stat-card">
            <span class="stat-icon <?= e($tone) ?>"><?= e($icon) ?></span>
            <div>
                <small><?= e($label) ?></small>
                <b><?= (int)$value ?></b>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="panel table-panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Sự kiện</th>
                    <th>Ngày</th>
                    <th>Đăng ký</th>
                    <th>Có mặt</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($mine as $ev): ?>
                    <tr>
                        <td><b><?= e($ev['name']) ?></b></td>
                        <td><?= e(date('d/m/Y', strtotime((string)$ev['date']))) ?></td>
                        <td><?= total($registrations, $ev['id']) ?></td>
                        <td><?= totalAttended($registrations, $ev['id']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$mine): ?>
                    <tr>
                        <td colspan="4"><div class="empty-state">Chưa có sự kiện nào trong phạm vi quản lý.</div></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
