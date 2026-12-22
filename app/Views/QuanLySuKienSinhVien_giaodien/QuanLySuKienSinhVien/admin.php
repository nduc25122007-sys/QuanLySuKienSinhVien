<?php
// Toàn bộ chức năng của vai trò Quản lí (được index.php gọi khi role = admin)
function find($list, $id) { foreach ($list as $x) if ((int)$x["id"] === (int)$id) return $x; return null; }
function total($regs, $eid) { return count(array_filter($regs, fn($r) => (int)$r["event_id"] === (int)$eid)); }
function done($page, $msg) { $_SESSION["flash"] = $msg; header("Location: index.php?page=" . $page); exit; }
function btn($action, $id, $label, $class = "text-btn", $ask = "") {
    $c = $ask ? ' onsubmit="return confirm(\'' . e($ask) . '\')"' : '';
    return "<form method=\"post\"$c><input type=\"hidden\" name=\"action\" value=\"$action\"><input type=\"hidden\" name=\"id\" value=\"$id\"><button class=\"$class\">$label</button></form>";
}

// Phân quyền: Admin thấy tất cả, Ban tổ chức chỉ thấy sự kiện của CLB mình
$me = find($users, $_SESSION["user"]["id"]);
$isAdmin = $me["role"] === "admin";
$myClub = (int)($me["club_id"] ?? 0);
$own = fn($ev) => $ev && ($isAdmin || (int)($ev["club_id"] ?? 0) === $myClub);
$mine = array_values(array_filter($events, $own));
$myRegs = array_filter($registrations, fn($r) => $own(find($events, $r["event_id"])));
$page = $_GET["page"] ?? "dashboard";
$titles = ["dashboard"=>"Tổng quan","events"=>"Quản lý sự kiện","event_form"=>"Thông tin sự kiện","attendance"=>"Người tham gia & điểm danh","clubs"=>"Quản lý câu lạc bộ","users"=>"Quản lý tài khoản"];
if (!isset($titles[$page])) $page = "dashboard";
$error = "";
if (!$isAdmin && in_array($page, ["clubs","users"], true)) $page = "dashboard";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? ""; $id = (int)($_POST["id"] ?? 0);
    $f = fn($k) => trim($_POST[$k] ?? "");
    // Chặn thao tác ngoài quyền
    $eventAction = in_array($action, ["toggle_event","delete_event","attendance"], true);
    if (($eventAction && !$own(find($events,$id))) || ($action === "save_event" && find($events,$id) && !$own(find($events,$id)))
        || (!$isAdmin && !$eventAction && $action !== "save_event")) done("dashboard", "Bạn không có quyền thực hiện.");
    if ($action === "save_event") {
        if (!$isAdmin) $_POST["club_id"] = $myClub;
        $item = ["id"=>$id ?: time(), "open"=>find($events,$id)["open"] ?? true, "status"=>"Sắp diễn ra",
            "club_id"=>(int)$f("club_id"), "capacity"=>max(0,(int)$f("capacity"))];
        foreach (["name","date","time","place","deadline","description"] as $k) $item[$k] = $f($k);
        if (!$item["name"] || !$item["date"] || !$item["time"] || !$item["place"] || !$item["deadline"] || !find($clubs,$item["club_id"])) $error = "Vui lòng nhập đủ các trường bắt buộc.";
        elseif ($item["deadline"] > $item["date"]) $error = "Hạn đăng ký không được sau ngày tổ chức.";
        elseif ($item["capacity"] && $item["capacity"] < total($registrations,$id)) $error = "Số chỗ nhỏ hơn số người đã đăng ký.";
        else {
            if (find($events,$id)) $events = array_map(fn($x) => (int)$x["id"] === $id ? $item : $x, $events);
            else $events[] = $item;
            saveJson("events.json", $events); done("events", "Đã lưu sự kiện.");
        }
        $page = "event_form";
    } elseif ($action === "toggle_event") {
        foreach ($events as &$x) if ((int)$x["id"] === $id) $x["open"] = !($x["open"] ?? true);
        unset($x); saveJson("events.json", $events); done("events", "Đã đổi trạng thái đăng ký.");
    } elseif ($action === "delete_event") {
        saveJson("events.json", array_values(array_filter($events, fn($x) => (int)$x["id"] !== $id)));
        saveJson("registrations.json", array_values(array_filter($registrations, fn($r) => (int)$r["event_id"] !== $id)));
        done("events", "Đã xóa sự kiện.");
    } elseif ($action === "attendance") {
        $remove = (int)($_POST["remove"] ?? 0);
        foreach ($registrations as &$r) if ((int)$r["event_id"] === $id) $r["attended"] = isset($_POST["attended"][$r["user_id"]]);
        unset($r);
        if ($remove) $registrations = array_values(array_filter($registrations, fn($r) => !((int)$r["event_id"] === $id && (int)$r["user_id"] === $remove)));
        saveJson("registrations.json", $registrations);
        done("attendance&event_id=$id", $remove ? "Đã xóa người tham gia." : "Đã lưu điểm danh.");
    } elseif ($action === "save_club") {
        $item = ["id"=>$id ?: time(), "name"=>$f("name"), "leader"=>$f("leader"), "description"=>$f("description")];
        if (!$item["name"] || !$item["leader"]) { $error = "Nhập tên câu lạc bộ và chủ nhiệm."; $page = "clubs"; }
        else {
            if (find($clubs,$id)) $clubs = array_map(fn($x) => (int)$x["id"] === $id ? $item : $x, $clubs);
            else $clubs[] = $item;
            saveJson("clubs.json", $clubs); done("clubs", "Đã lưu câu lạc bộ.");
        }
    } elseif ($action === "delete_club") {
        foreach ($events as $x) if ((int)($x["club_id"] ?? 0) === $id) done("clubs", "Không thể xóa: câu lạc bộ đang có sự kiện.");
        saveJson("clubs.json", array_values(array_filter($clubs, fn($x) => (int)$x["id"] !== $id)));
        done("clubs", "Đã xóa câu lạc bộ.");
    } elseif ($action === "set_role") {
        $role = $f("role"); $club = (int)$f("club_id");
        if (!in_array($role, ["student","organizer"], true) || ($role === "organizer" && !find($clubs,$club))) done("users", "Hãy chọn câu lạc bộ cho Ban tổ chức.");
        foreach ($users as &$u) if ((int)$u["id"] === $id && $u["role"] !== "admin") { $u["role"] = $role; $u["club_id"] = $role === "organizer" ? $club : 0; }
        unset($u); saveJson("users.json", $users); done("users", "Đã đổi vai trò.");
    } elseif ($action === "toggle_user") {
        foreach ($users as &$u) if ((int)$u["id"] === $id && $u["role"] !== "admin") $u["locked"] = empty($u["locked"]);
        unset($u); saveJson("users.json", $users); done("users", "Đã cập nhật tài khoản.");
    }
}
$q = trim($_GET["q"] ?? "");
$match = fn($text) => $q === "" || mb_stripos($text, $q, 0, "UTF-8") !== false;
$students = array_values(array_filter($users, fn($u) => $u["role"] !== "admin"));
$search = "<form method=\"get\" class=\"search\"><input type=\"hidden\" name=\"page\" value=\"$page\"><input name=\"q\" value=\"".e($q)."\" placeholder=\"Tìm theo tên...\"><button class=\"btn outline\">Tìm</button></form>";
?>
<!DOCTYPE html>
<html lang="vi"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?=$titles[$page]?> - CampusConnect</title>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css"></head><body>
<div class="app-shell">
<aside class="sidebar">
  <a class="brand side-brand" href="index.php"><span class="brand-mark">✦</span> CampusConnect</a>
  <nav class="nav">
  <div class="side-caption">KHÔNG GIAN QUẢN LÍ</div>
  <?php $icons=["dashboard"=>"◎","events"=>"▦","attendance"=>"✓","clubs"=>"✦","users"=>"♡"]; ?>
  <?php foreach (array_merge(["dashboard"=>"Tổng quan","events"=>"Sự kiện","attendance"=>"Điểm danh"], $isAdmin ? ["clubs"=>"Câu lạc bộ","users"=>"Tài khoản"] : []) as $k=>$v): ?>
    <a class="<?=$page===$k || ($k==="events" && $page==="event_form") ? "active" : ""?>" href="index.php?page=<?=$k?>"><span><?=$icons[$k]?></span> <?=$v?></a>
  <?php endforeach; ?>
  </nav>
  <div class="sidebar-bottom"><div class="help-card"><div class="help-spark">✦</div><b>Cùng tạo trải nghiệm!</b><p>Tổ chức sự kiện để kết nối sinh viên.</p></div><a class="logout" href="index.php?logout=1"><span>↪</span> Đăng xuất</a></div>
</aside>
<main class="main-area">
<header class="topbar"><div class="breadcrumb"><?=$isAdmin ? "Quản trị viên" : "Ban tổ chức"?> <span>/</span> <?=$titles[$page]?></div><div class="profile"><div class="avatar"><?=e(mb_substr($me["name"],0,1,"UTF-8"))?></div><div><b><?=e($me["name"])?></b><small><?=$isAdmin?"Quản trị viên":"Ban tổ chức"?></small></div></div></header>
<div class="content">
<?php if ($message): ?><div class="alert success"><?=e($message)?></div><?php endif; ?>
<?php if ($error): ?><div class="alert error"><?=e($error)?></div><?php endif; ?>
<div class="page-heading"><div><div class="eyebrow">DÀNH CHO BAN TỔ CHỨC</div><h1><?=$titles[$page]?> <span class="heading-spark">✦</span></h1></div><?php if ($page==="events"): ?><a class="btn primary" href="index.php?page=event_form">Thêm sự kiện</a><?php endif; ?></div>

<?php if ($page==="dashboard"): $att = count(array_filter($myRegs, fn($r)=>!empty($r["attended"]))); ?>
<div class="stats-row">
<?php foreach (["Sự kiện"=>count($mine),"Lượt đăng ký"=>count($myRegs),"Đã có mặt"=>$att,"Sinh viên"=>count($students)] as $k=>$v): ?>
  <div class="stat-card"><span class="stat-icon <?=["Sự kiện"=>"lilac","Lượt đăng ký"=>"peach"][$k] ?? "mint"?>">✦</span><div><small><?=$k?></small><b><?=$v?></b></div></div>
<?php endforeach; ?></div>
<div class="panel table-panel"><div class="table-wrap"><table><tr><th>Sự kiện</th><th>Ngày</th><th>Đăng ký</th><th>Có mặt</th></tr>
<?php foreach ($mine as $x): ?><tr><td><b><?=e($x["name"])?></b></td><td><?=date("d/m/Y",strtotime($x["date"]))?></td><td><?=total($registrations,$x["id"])?></td><td><?=count(array_filter($registrations, fn($r)=>(int)$r["event_id"]===(int)$x["id"] && !empty($r["attended"])))?></td></tr><?php endforeach; ?>
</table></div></div>

<?php elseif ($page==="events"): echo $search; ?>
<div class="event-grid">
<?php $i=0; foreach ($mine as $x): if (!$match($x["name"])) continue; $why = closedReason($x,$registrations); $k=$i++%3; ?>
<article class="event-card">
<div class="event-cover cover-<?=$k?>"><span class="cover-tag"><?=e(find($clubs,$x["club_id"] ?? 0)["name"] ?? "CAMPUS EVENT")?></span><div class="cover-symbol"><?=["✦","◎","↗"][$k]?></div><span class="cover-number">0<?=$i?></span></div>
<div class="event-body"><div class="event-meta"><span>◷ <?=date("d/m/Y",strtotime($x["date"]))?></span><span class="status"><?=$why ?: "Đang mở"?></span></div>
<h3><?=e($x["name"])?></h3><p class="event-desc"><?=e($x["description"])?></p>
<div class="event-detail"><span>⌖ <?=e($x["place"])?></span><span>♡ <?=total($registrations,$x["id"])?> / <?=($x["capacity"] ?? 0) ?: "∞"?></span></div>
<div class="row-actions"><a class="btn primary" href="index.php?page=attendance&event_id=<?=$x["id"]?>">Danh sách</a><a class="icon-btn" title="Sửa" href="index.php?page=event_form&id=<?=$x["id"]?>">✎</a><?=btn("delete_event",$x["id"],"×","icon-btn danger","Xóa sự kiện và toàn bộ đăng ký?")?><?=btn("toggle_event",$x["id"],($x["open"] ?? true) ? "Đóng đăng ký" : "Mở đăng ký")?></div>
</div></article>
<?php endforeach; if (!$i): ?><div class="empty-state">Không có sự kiện phù hợp.</div><?php endif; ?>
</div>

<?php elseif ($page==="event_form"): $ev = $error ? $item : (($x = find($mine,$_GET["id"] ?? 0)) ?? []); ?>
<div class="panel form-panel"><form method="post" class="form-stack"><input type="hidden" name="action" value="save_event"><input type="hidden" name="id" value="<?=find($events,$ev["id"] ?? 0) ? $ev["id"] : 0?>">
<label>Tên sự kiện *<input name="name" required value="<?=e($ev["name"] ?? "")?>"></label>
<label>Câu lạc bộ tổ chức *<select name="club_id" required><option value="">-- Chọn --</option><?php foreach ($clubs as $c): if (!$isAdmin && (int)$c["id"] !== $myClub) continue; ?><option value="<?=$c["id"]?>" <?=($ev["club_id"] ?? 0)==$c["id"]?"selected":""?>><?=e($c["name"])?></option><?php endforeach; ?></select></label>
<div class="two-fields"><label>Ngày tổ chức *<input type="date" name="date" required value="<?=e($ev["date"] ?? "")?>"></label><label>Thời gian *<input name="time" required placeholder="08:00 - 11:00" value="<?=e($ev["time"] ?? "")?>"></label></div>
<div class="two-fields"><label>Hạn đăng ký *<input type="date" name="deadline" required value="<?=e($ev["deadline"] ?? "")?>"></label><label>Số chỗ (0 = không giới hạn)<input type="number" min="0" name="capacity" value="<?=e($ev["capacity"] ?? 0)?>"></label></div>
<label>Địa điểm *<input name="place" required value="<?=e($ev["place"] ?? "")?>"></label>
<label>Mô tả<textarea name="description" rows="3"><?=e($ev["description"] ?? "")?></textarea></label>
<div class="form-actions"><a class="btn outline" href="index.php?page=events">Hủy</a><button class="btn primary">Lưu sự kiện</button></div></form></div>

<?php elseif ($page==="attendance"): $eid = (int)($_GET["event_id"] ?? ($mine[0]["id"] ?? 0)); if (!find($mine,$eid)) $eid = (int)($mine[0]["id"] ?? 0); ?>
<div class="panel attendance-panel"><form method="get" class="filter-row"><input type="hidden" name="page" value="attendance"><label>Chọn sự kiện<select name="event_id" onchange="this.form.submit()"><?php foreach ($mine as $x): ?><option value="<?=$x["id"]?>" <?=$eid===(int)$x["id"]?"selected":""?>><?=e($x["name"])?></option><?php endforeach; ?></select></label></form>
<form method="post"><input type="hidden" name="action" value="attendance"><input type="hidden" name="id" value="<?=$eid?>">
<div class="table-wrap"><table><tr><th>Họ tên</th><th>Mã sinh viên</th><th>Email</th><th>Điểm danh</th><th></th></tr>
<?php $n=0; foreach ($registrations as $r): if ((int)$r["event_id"]!==$eid || !($m=find($users,$r["user_id"]))) continue; $n++; ?>
<tr><td><b><?=e($m["name"])?></b></td><td><?=e($m["student_id"])?></td><td><?=e($m["email"])?></td><td><label class="check-label"><input type="checkbox" name="attended[<?=$m["id"]?>]" <?=!empty($r["attended"])?"checked":""?>> Có mặt</label></td><td><button class="text-btn" name="remove" value="<?=$m["id"]?>">Xóa</button></td></tr>
<?php endforeach; if (!$n): ?><tr><td colspan="5">Chưa có sinh viên đăng ký.</td></tr><?php endif; ?></table></div>
<div class="form-actions"><span class="muted"><?=$n?> người đăng ký</span><button class="btn primary">Lưu điểm danh</button></div></form></div>

<?php elseif ($page==="clubs"): $c = find($clubs,$_GET["id"] ?? 0) ?? []; ?>
<div class="panel form-panel"><form method="post" class="form-stack"><input type="hidden" name="action" value="save_club"><input type="hidden" name="id" value="<?=$c["id"] ?? 0?>">
<div class="two-fields"><label>Tên câu lạc bộ *<input name="name" required value="<?=e($c["name"] ?? "")?>"></label><label>Chủ nhiệm *<input name="leader" required value="<?=e($c["leader"] ?? "")?>"></label></div>
<label>Mô tả<input name="description" value="<?=e($c["description"] ?? "")?>"></label>
<div class="form-actions"><a class="btn outline" href="index.php?page=clubs">Làm mới</a><button class="btn primary"><?=$c?"Cập nhật":"Thêm câu lạc bộ"?></button></div></form></div>
<div class="panel table-panel"><div class="table-wrap"><table><tr><th>Câu lạc bộ</th><th>Chủ nhiệm</th><th>Số sự kiện</th><th>Thao tác</th></tr>
<?php foreach ($clubs as $x): ?><tr><td><b><?=e($x["name"])?></b><small><?=e($x["description"])?></small></td><td><?=e($x["leader"])?></td><td><?=count(array_filter($events, fn($v)=>(int)($v["club_id"] ?? 0)===(int)$x["id"]))?></td><td><div class="row-actions"><a href="index.php?page=clubs&id=<?=$x["id"]?>">Sửa</a><?=btn("delete_club",$x["id"],"Xóa","text-btn","Xóa câu lạc bộ này?")?></div></td></tr><?php endforeach; ?>
</table></div></div>

<?php else: echo $search; ?>
<div class="panel table-panel"><div class="table-wrap"><table><tr><th>Họ tên</th><th>Mã sinh viên</th><th>Email</th><th>Trạng thái</th><th>Vai trò</th><th>Thao tác</th></tr>
<?php foreach ($students as $u): if (!$match($u["name"])) continue; ?><tr><td><b><?=e($u["name"])?></b></td><td><?=e($u["student_id"])?></td><td><?=e($u["email"])?></td><td><span class="status"><?=empty($u["locked"])?"Hoạt động":"Đã khóa"?></span></td><td><form method="post" class="row-actions"><input type="hidden" name="action" value="set_role"><input type="hidden" name="id" value="<?=$u["id"]?>">
<select name="role"><option value="student">Thành viên</option><option value="organizer" <?=$u["role"]==="organizer"?"selected":""?>>Ban tổ chức</option></select>
<select name="club_id"><option value="0">-- CLB --</option><?php foreach ($clubs as $c): ?><option value="<?=$c["id"]?>" <?=($u["club_id"] ?? 0)==$c["id"]?"selected":""?>><?=e($c["name"])?></option><?php endforeach; ?></select><button class="text-btn">Lưu</button></form></td><td><?=btn("toggle_user",$u["id"],empty($u["locked"])?"Khóa":"Mở khóa")?></td></tr><?php endforeach; ?>
<?php if (!$students): ?><tr><td colspan="5">Chưa có tài khoản sinh viên.</td></tr><?php endif; ?>
</table></div></div>
<?php endif; ?>
<footer class="page-footer">CampusConnect <span>•</span> Kết nối để cùng phát triển.</footer></div></main></div></body></html>
