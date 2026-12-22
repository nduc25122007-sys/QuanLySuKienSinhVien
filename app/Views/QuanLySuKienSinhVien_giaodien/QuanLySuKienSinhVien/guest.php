<!DOCTYPE html>
<html lang="vi"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sự kiện - CampusConnect</title><link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="style.css"></head><body>
<div class="content">
<div class="page-heading"><div><div class="eyebrow">KHÁM PHÁ VÀ KẾT NỐI</div><h1>Sự kiện nổi bật <span class="heading-spark">✦</span></h1></div><a class="btn primary" href="index.php?page=login">Đăng nhập</a></div>
<?php require __DIR__ . "/filter.php"; ?>
<div class="event-grid">
<?php $i=0; foreach ($shown as $ev): $k=$i++%3; ?><article class="event-card"><div class="event-cover cover-<?=$k?>"><span class="cover-tag">CAMPUS EVENT</span><div class="cover-symbol"><?=["✦","◎","↗"][$k]?></div><span class="cover-number">0<?=$i?></span></div><div class="event-body"><h3><?=e($ev["name"])?></h3><p class="event-desc"><?=e($ev["description"])?></p>
<div class="event-detail"><span><?=date("d/m/Y",strtotime($ev["date"]))?>, <?=e($ev["time"])?></span><span><?=e($ev["place"])?></span></div>
<a class="btn soft" href="index.php?page=login"><?=closedReason($ev,$registrations) ?: "Đăng nhập để đăng ký"?></a></div></article>
<?php endforeach; if (!$shown): ?><div class="empty-state">Không có sự kiện phù hợp.</div><?php endif; ?>
</div></div></body></html>
