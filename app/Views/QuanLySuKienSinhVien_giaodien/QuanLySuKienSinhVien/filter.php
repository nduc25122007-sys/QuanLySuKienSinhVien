<?php
// Bộ lọc sự kiện dùng chung cho khách và thành viên
$fq = trim($_GET["q"] ?? ""); $fc = (int)($_GET["club"] ?? 0); $fo = !empty($_GET["open"]);
$shown = array_filter($events, fn($ev) => ($fq === "" || mb_stripos($ev["name"], $fq, 0, "UTF-8") !== false)
    && (!$fc || (int)($ev["club_id"] ?? 0) === $fc) && (!$fo || closedReason($ev, $registrations) === ""));
?>
<form method="get" class="search"><input type="hidden" name="page" value="events">
<input name="q" value="<?=e($fq)?>" placeholder="Tìm theo tên...">
<select name="club"><option value="0">Tất cả CLB</option><?php foreach ($clubs as $c): ?><option value="<?=$c["id"]?>" <?=$fc===(int)$c["id"]?"selected":""?>><?=e($c["name"])?></option><?php endforeach; ?></select>
<label><input type="checkbox" name="open" value="1" <?=$fo?"checked":""?>> Đang mở</label>
<button class="btn outline">Lọc</button></form>
