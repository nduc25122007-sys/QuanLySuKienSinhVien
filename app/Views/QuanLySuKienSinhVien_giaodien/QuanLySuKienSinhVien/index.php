<?php
session_start();

function loadJson($name, $default = []) {
    $path = __DIR__ . "/data/" . $name;
    if (!file_exists($path)) {
        file_put_contents($path, json_encode($default, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    $data = json_decode(file_get_contents($path), true);
    return is_array($data) ? $data : $default;
}
function saveJson($name, $data) {
    file_put_contents(__DIR__ . "/data/" . $name, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}
function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function go($page) { header("Location: index.php?page=" . urlencode($page)); exit; }

$users = loadJson("users.json", [[
    "id"=>1, "name"=>"Quản trị viên", "student_id"=>"ADMIN",
    "email"=>"admin@gmail.com", "password"=>password_hash("admin123", PASSWORD_DEFAULT), "role"=>"admin"
]]);
$events = loadJson("events.json", [
    ["id"=>101, "name"=>"Ngày hội CLB IT", "date"=>"2026-12-25", "time"=>"08:00 - 11:00", "place"=>"Hội trường A", "description"=>"Gặp gỡ, giao lưu và khám phá các câu lạc bộ công nghệ.", "status"=>"Sắp diễn ra"],
    ["id"=>102, "name"=>"Workshop Kỹ năng mềm", "date"=>"2026-12-28", "time"=>"14:00 - 16:00", "place"=>"Phòng 101", "description"=>"Rèn luyện kỹ năng giao tiếp và làm việc nhóm.", "status"=>"Sắp diễn ra"],
    ["id"=>103, "name"=>"Gala Chào tân sinh viên", "date"=>"2027-01-05", "time"=>"18:00 - 21:00", "place"=>"Sân trường", "description"=>"Đêm giao lưu văn nghệ và kết nối sinh viên.", "status"=>"Sắp diễn ra"]
]);
$registrations = loadJson("registrations.json", []);
saveJson("users.json", $users);
saveJson("events.json", $events);
saveJson("registrations.json", $registrations);

$page = $_GET["page"] ?? "events";
$message = $_SESSION["flash"] ?? "";
unset($_SESSION["flash"]);
$error = "";

// Lý do không nhận đăng ký (chuỗi rỗng = đang mở)
function closedReason($ev, $regs) {
    date_default_timezone_set("Asia/Ho_Chi_Minh");
    if (!($ev["open"] ?? true)) return "Đã đóng";
    if (date("Y-m-d") > ($ev["deadline"] ?? $ev["date"])) return "Hết hạn";
    $n = count(array_filter($regs, fn($r) => (int)$r["event_id"] === (int)$ev["id"]));
    return !empty($ev["capacity"]) && $n >= $ev["capacity"] ? "Hết chỗ" : "";
}
$clubs = loadJson("clubs.json", [
    ["id"=>1,"name"=>"CLB Tin học","leader"=>"Chưa cập nhật","description"=>"Lập trình và công nghệ."],
    ["id"=>2,"name"=>"CLB Kỹ năng","leader"=>"Chưa cập nhật","description"=>"Rèn luyện kỹ năng mềm."]]);
// Gán CLB cho sự kiện mẫu và tạo tài khoản Ban tổ chức mẫu (chỉ chạy một lần)
foreach ($events as &$ev) if (!isset($ev["club_id"])) $ev["club_id"] = (int)$ev["id"] === 101 ? 1 : 2;
unset($ev); saveJson("events.json", $events);
if (!in_array("BTC01", array_column($users, "student_id"), true)) {
    $users[] = ["id"=>2, "name"=>"BTC CLB Tin học", "student_id"=>"BTC01", "email"=>"btc@gmail.com",
        "password"=>password_hash("btc123", PASSWORD_DEFAULT), "role"=>"organizer", "club_id"=>1];
    saveJson("users.json", $users);
}
// Cập nhật vai trò mới nhất cho phiên đăng nhập
foreach ($users as $u) if ((int)$u["id"] === (int)($_SESSION["user"]["id"] ?? 0)) $_SESSION["user"]["role"] = $u["role"];
// Tài khoản bị khóa thì đăng xuất ngay
foreach ($users as $u) if (!empty($u["locked"]) && (int)$u["id"] === (int)($_SESSION["user"]["id"] ?? 0)) unset($_SESSION["user"]);

if (isset($_GET["logout"])) {
    session_destroy();
    header("Location: index.php?page=login");
    exit;
}

if (in_array($_SESSION["user"]["role"] ?? "", ["admin","organizer"], true)) { require __DIR__ . "/admin.php"; exit; }

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";

    if ($action === "register_account") {
        $name = trim($_POST["name"] ?? "");
        $studentId = trim($_POST["student_id"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";
        $confirm = $_POST["confirm_password"] ?? "";
        if (!$name || !$studentId || !$email || !$password) {
            $error = "Vui lòng nhập đầy đủ thông tin."; $page = "register";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Email chưa đúng định dạng."; $page = "register";
        } elseif ($password !== $confirm) {
            $error = "Mật khẩu xác nhận không khớp."; $page = "register";
        } else {
            $exists = false;
            foreach ($users as $u) {
                if (strtolower($u["email"]) === strtolower($email) || strtolower($u["student_id"]) === strtolower($studentId)) $exists = true;
            }
            if ($exists) {
                $error = "Email hoặc mã sinh viên đã được sử dụng."; $page = "register";
            } else {
                $users[] = ["id"=>time(), "name"=>$name, "student_id"=>$studentId, "email"=>$email,
                    "password"=>password_hash($password, PASSWORD_DEFAULT), "role"=>"student"];
                saveJson("users.json", $users);
                $message = "Tạo tài khoản thành công. Mời bạn đăng nhập.";
                $page = "login";
            }
        }
    } elseif ($action === "login") {
        $account = trim($_POST["account"] ?? "");
        $password = $_POST["password"] ?? "";
        $found = null;
        foreach ($users as $u) {
            if (strtolower($u["email"]) === strtolower($account) || strtolower($u["student_id"]) === strtolower($account)) {
                if (password_verify($password, $u["password"])) $found = $u;
                break;
            }
        }
        if ($found && !empty($found["locked"])) {
            $error = "Tài khoản đã bị khóa."; $page = "login";
        } elseif ($found) {
            $_SESSION["user"] = ["id"=>$found["id"], "name"=>$found["name"], "student_id"=>$found["student_id"],
                "email"=>$found["email"], "role"=>$found["role"]];
            go("events");
        } else {
            $error = "Tài khoản hoặc mật khẩu chưa chính xác."; $page = "login";
        }
    } elseif ($action === "save_event" && ($_SESSION["user"]["role"] ?? "") === "admin") {
        $id = (int)($_POST["event_id"] ?? 0);
        $item = ["id"=>$id ?: time(), "name"=>trim($_POST["name"] ?? ""), "date"=>$_POST["date"] ?? "",
            "time"=>trim($_POST["time"] ?? ""), "place"=>trim($_POST["place"] ?? ""),
            "description"=>trim($_POST["description"] ?? ""), "status"=>"Sắp diễn ra"];
        if ($item["name"] && $item["date"] && $item["time"] && $item["place"]) {
            if ($id) {
                foreach ($events as &$ev) if ((int)$ev["id"] === $id) $ev = $item;
                unset($ev);
                $_SESSION["flash"] = "Đã cập nhật sự kiện.";
            } else {
                $events[] = $item;
                $_SESSION["flash"] = "Đã thêm sự kiện mới.";
            }
            saveJson("events.json", $events);
            go("events");
        } else { $error = "Hãy nhập đủ tên, ngày, thời gian và địa điểm."; $page = "event_form"; }
    } elseif ($action === "delete_event" && ($_SESSION["user"]["role"] ?? "") === "admin") {
        $id = (int)($_POST["event_id"] ?? 0);
        $events = array_values(array_filter($events, fn($ev) => (int)$ev["id"] !== $id));
        $registrations = array_values(array_filter($registrations, fn($r) => (int)$r["event_id"] !== $id));
        saveJson("events.json", $events); saveJson("registrations.json", $registrations);
        $_SESSION["flash"] = "Đã xóa sự kiện."; go("events");
    } elseif ($action === "join_event" && isset($_SESSION["user"])) {
        $eventId = (int)($_POST["event_id"] ?? 0);
        $already = false;
        foreach ($registrations as $r) if ((int)$r["event_id"] === $eventId && (int)$r["user_id"] === (int)$_SESSION["user"]["id"]) $already = true;
        $open = false;
        foreach ($events as $ev) if ((int)$ev["id"] === $eventId) $open = closedReason($ev, $registrations) === "";
        if (!$open) $_SESSION["flash"] = "Sự kiện không còn nhận đăng ký.";
        elseif (!$already) {
            $registrations[] = ["event_id"=>$eventId, "user_id"=>$_SESSION["user"]["id"], "attended"=>false];
            saveJson("registrations.json", $registrations);
            $_SESSION["flash"] = "Đăng ký tham gia thành công!";
        } else $_SESSION["flash"] = "Bạn đã đăng ký sự kiện này rồi.";
        go("my_events");
    } elseif ($action === "cancel_registration" && isset($_SESSION["user"])) {
        $eventId = (int)($_POST["event_id"] ?? 0);
        date_default_timezone_set("Asia/Ho_Chi_Minh");
        foreach ($events as $ev) if ((int)$ev["id"] === $eventId && date("Y-m-d") > ($ev["deadline"] ?? $ev["date"])) { $_SESSION["flash"] = "Đã quá hạn hủy đăng ký."; go("my_events"); }
        $registrations = array_values(array_filter($registrations, fn($r) => !((int)$r["event_id"] === $eventId && (int)$r["user_id"] === (int)$_SESSION["user"]["id"] && empty($r["attended"]))));
        saveJson("registrations.json", $registrations);
        $_SESSION["flash"] = "Đã hủy đăng ký (chỉ áp dụng trước khi điểm danh)."; go("my_events");
    } elseif ($action === "attendance" && ($_SESSION["user"]["role"] ?? "") === "admin") {
        $eventId = (int)($_POST["event_id"] ?? 0);
        foreach ($registrations as &$r) if ((int)$r["event_id"] === $eventId) $r["attended"] = isset($_POST["attended"][$r["user_id"]]);
        unset($r);
        saveJson("registrations.json", $registrations);
        $_SESSION["flash"] = "Đã cập nhật điểm danh."; go("attendance");
    }
}

$isLoggedIn = isset($_SESSION["user"]);
$user = $_SESSION["user"] ?? null;
$isAdmin = ($user["role"] ?? "") === "admin";
if (!$isLoggedIn && $page === "events") { require __DIR__ . "/guest.php"; exit; }
if (!$isLoggedIn && !in_array($page, ["login", "register"], true)) go("login");

$selectedEvent = null;
if ($page === "event_form") {
    $editId = (int)($_GET["id"] ?? 0);
    foreach ($events as $ev) if ((int)$ev["id"] === $editId) $selectedEvent = $ev;
}
$selectedAttendanceId = (int)($_GET["event_id"] ?? ($events[0]["id"] ?? 0));
$selectedAttendanceEvent = null;
foreach ($events as $ev) if ((int)$ev["id"] === $selectedAttendanceId) $selectedAttendanceEvent = $ev;

function registered($registrations, $eventId, $userId) {
    foreach ($registrations as $r) if ((int)$r["event_id"] === (int)$eventId && (int)$r["user_id"] === (int)$userId) return true;
    return false;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CampusConnect - Quản lý sự kiện sinh viên</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>
<?php if (!$isLoggedIn): ?>
    <main class="auth-layout">
        <section class="auth-intro">
            <div class="brand"><span class="brand-mark">✦</span> CampusConnect</div>
            <div class="intro-copy">
                <span class="eyebrow">KẾT NỐI • TRẢI NGHIỆM • PHÁT TRIỂN</span>
                <h1>Mỗi sự kiện<br>là một hành trình<br><em>đáng nhớ.</em></h1>
                <p>Không gian kết nối sinh viên, khám phá câu lạc bộ và cùng nhau tạo nên những trải nghiệm mới.</p>
                <div class="intro-pills"><span>✦ Sự kiện</span><span>◎ Câu lạc bộ</span><span>↗ Cộng đồng</span></div>
            </div>
            <div class="decor decor-one"></div><div class="decor decor-two"></div>
            <div class="auth-foot">CAMPUSCONNECT · STUDENT COMMUNITY</div>
        </section>
        <section class="auth-panel">
            <div class="auth-card">
                <div class="mobile-brand">✦ CampusConnect</div>
                <?php if ($page === "register"): ?>
                    <div class="form-icon">＋</div><div class="eyebrow center">BẮT ĐẦU KẾT NỐI</div>
                    <h2>Tạo tài khoản</h2><p class="muted center">Tham gia cộng đồng sinh viên ngay hôm nay.</p>
                    <?php if ($error): ?><div class="alert error"><?=e($error)?></div><?php endif; ?>
                    <form method="post" class="form-stack">
                        <input type="hidden" name="action" value="register_account">
                        <label>Họ và tên<input name="name" placeholder="Nguyễn Văn A" required></label>
                        <label>Mã sinh viên<input name="student_id" placeholder="225000000" required></label>
                        <label>Email<input type="email" name="email" placeholder="ban@email.com" required></label>
                        <div class="two-fields">
                            <label>Mật khẩu<input type="password" name="password" placeholder="••••••••" required></label>
                            <label>Nhập lại<input type="password" name="confirm_password" placeholder="••••••••" required></label>
                        </div>
                        <button class="btn primary full">Tạo tài khoản <span>→</span></button>
                    </form>
                    <p class="switch-auth">Đã có tài khoản? <a href="index.php?page=login">Đăng nhập</a></p>
                <?php else: ?>
                    <div class="form-icon">✦</div><div class="eyebrow center">CHÀO MỪNG BẠN TRỞ LẠI</div>
                    <h2>Đăng nhập</h2><p class="muted center">Đăng nhập để không bỏ lỡ hoạt động thú vị.</p>
                    <?php if ($message): ?><div class="alert success"><?=e($message)?></div><?php endif; ?>
                    <?php if ($error): ?><div class="alert error"><?=e($error)?></div><?php endif; ?>
                    <form method="post" class="form-stack">
                        <input type="hidden" name="action" value="login">
                        <label>Email hoặc mã sinh viên<input name="account" autocomplete="off" required></label>
                        <label>Mật khẩu<input type="password" name="password" autocomplete="new-password" required></label>
                        <button class="btn primary full">Đăng nhập <span>→</span></button>
                    </form>
                    <p class="switch-auth">Chưa có tài khoản? <a href="index.php?page=register">Đăng ký ngay</a></p>
                <?php endif; ?>
            </div>
            <div class="auth-copyright">© 2026 CampusConnect · Dành cho cộng đồng sinh viên</div>
        </section>
    </main>
<?php else: ?>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand side-brand" href="index.php?page=events"><span class="brand-mark">✦</span> CampusConnect</a>
        <div class="side-caption">KHÔNG GIAN CỦA BẠN</div>
        <nav class="nav">
            <a class="<?= $page==='events' || $page==='event_form' ? 'active':'' ?>" href="index.php?page=events"><span>▦</span> Sự kiện</a>
            <a class="<?= $page==='my_events' ? 'active':'' ?>" href="index.php?page=my_events"><span>♡</span> Sự kiện của tôi</a>
            <?php if ($isAdmin): ?><a class="<?= $page==='attendance' ? 'active':'' ?>" href="index.php?page=attendance"><span>✓</span> Điểm danh</a><?php endif; ?>
        </nav>
        <div class="sidebar-bottom">
            <div class="help-card"><div class="help-spark">✦</div><b>Cùng tạo trải nghiệm!</b><p>Tham gia sự kiện để kết nối và phát triển.</p></div>
            <a class="logout" href="index.php?logout=1"><span>↪</span> Đăng xuất</a>
        </div>
    </aside>
    <main class="main-area">
        <header class="topbar"><div class="breadcrumb">Không gian sinh viên <span>/</span> <?= $page==='events'?'Sự kiện':($page==='my_events'?'Sự kiện của tôi':($page==='attendance'?'Điểm danh':'Thêm sự kiện')) ?></div>
            <div class="profile"><div class="avatar"><?=e(mb_substr($user["name"],0,1,"UTF-8"))?></div><div><b><?=e($user["name"])?></b><small><?=$isAdmin?'Quản trị viên':'Thành viên'?></small></div></div>
        </header>
        <div class="content">
            <?php if ($message): ?><div class="alert success"><?=e($message)?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert error"><?=e($error)?></div><?php endif; ?>

            <?php if ($page === "events"): ?>
                <div class="page-heading"><div><div class="eyebrow">KHÁM PHÁ VÀ KẾT NỐI</div><h1>Sự kiện nổi bật <span class="heading-spark">✦</span></h1><p class="muted">Tìm hoạt động phù hợp và tạo nên những kỷ niệm đáng nhớ.</p></div>
                <?php if ($isAdmin): ?><a class="btn primary" href="index.php?page=event_form">＋ Thêm sự kiện</a><?php endif; ?></div>
                <div class="stats-row"><div class="stat-card"><span class="stat-icon lilac">▦</span><div><small>Tổng sự kiện</small><b><?=count($events)?></b></div></div><div class="stat-card"><span class="stat-icon peach">♡</span><div><small>Đăng ký của bạn</small><b><?=count(array_filter($registrations, fn($r)=>(int)$r["user_id"]===(int)$user["id"]))?></b></div></div><div class="stat-card"><span class="stat-icon mint">✦</span><div><small>Cộng đồng</small><b><?=count($users)?></b></div></div></div>
                <div class="section-title"><h2>Tất cả sự kiện</h2><span class="muted"><?=count($events)?> hoạt động</span></div>
                <?php require __DIR__ . "/filter.php"; ?>
                <div class="event-grid">
                <?php foreach ($shown as $i=>$ev): $joined=registered($registrations,$ev["id"],$user["id"]); ?>
                    <article class="event-card">
                        <div class="event-cover cover-<?=$i%3?>"><span class="cover-tag">CAMPUS EVENT</span><div class="cover-symbol"><?=$i%3===0?'✦':($i%3===1?'◎':'↗')?></div><span class="cover-number">0<?=($i+1)?></span></div>
                        <div class="event-body"><div class="event-meta"><span>◷ <?=e(date("d/m/Y", strtotime($ev["date"])))?></span><span class="status"><?=e($ev["status"])?></span></div>
                            <h3><?=e($ev["name"])?></h3><p class="event-desc"><?=e($ev["description"])?></p>
                            <div class="event-detail"><span>⌖ <?=e($ev["place"])?></span><span>◷ <?=e($ev["time"])?></span></div>
                            <div class="event-actions">
                                <?php if ($joined): ?><button class="btn soft" disabled>✓ Đã đăng ký</button>
                                <?php elseif ($why = closedReason($ev,$registrations)): ?><button class="btn soft" disabled><?=$why?></button>
                                <?php else: ?><form method="post"><input type="hidden" name="action" value="join_event"><input type="hidden" name="event_id" value="<?=$ev["id"]?>"><button class="btn primary">Đăng ký tham gia →</button></form><?php endif; ?>
                                <?php if ($isAdmin): ?><a class="icon-btn" title="Sửa" href="index.php?page=event_form&id=<?=$ev["id"]?>">✎</a><form method="post" onsubmit="return confirm('Bạn chắc chắn muốn xóa sự kiện này?')"><input type="hidden" name="action" value="delete_event"><input type="hidden" name="event_id" value="<?=$ev["id"]?>"><button class="icon-btn danger" title="Xóa">×</button></form><?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
                <?php if (!$shown): ?><div class="empty-state">Chưa có sự kiện nào. Hãy quay lại sau nhé!</div><?php endif; ?>
                </div>

            <?php elseif ($page === "event_form" && $isAdmin): ?>
                <div class="page-heading"><div><div class="eyebrow">DÀNH CHO BAN TỔ CHỨC</div><h1><?=$selectedEvent?'Cập nhật sự kiện':'Tạo sự kiện mới'?></h1><p class="muted">Điền thông tin để chia sẻ hoạt động với cộng đồng sinh viên.</p></div><a class="btn outline" href="index.php?page=events">← Quay lại</a></div>
                <div class="panel form-panel"><form method="post" class="form-stack">
                    <input type="hidden" name="action" value="save_event"><input type="hidden" name="event_id" value="<?=e($selectedEvent["id"]??0)?>">
                    <label>Tên sự kiện<input name="name" value="<?=e($selectedEvent["name"]??"")?>" placeholder="Ví dụ: Ngày hội câu lạc bộ" required></label>
                    <div class="two-fields"><label>Ngày tổ chức<input type="date" name="date" value="<?=e($selectedEvent["date"]??"")?>" required></label><label>Thời gian<input name="time" value="<?=e($selectedEvent["time"]??"")?>" placeholder="08:00 - 11:00" required></label></div>
                    <label>Địa điểm<input name="place" value="<?=e($selectedEvent["place"]??"")?>" placeholder="Hội trường A" required></label>
                    <label>Mô tả<textarea name="description" rows="4" placeholder="Giới thiệu ngắn về sự kiện..."><?=e($selectedEvent["description"]??"")?></textarea></label>
                    <div class="form-actions"><a class="btn outline" href="index.php?page=events">Hủy</a><button class="btn primary">Lưu sự kiện →</button></div>
                </form></div>

            <?php elseif ($page === "my_events"): ?>
                <div class="page-heading"><div><div class="eyebrow">LỊCH HOẠT ĐỘNG CỦA BẠN</div><h1>Sự kiện của tôi</h1><p class="muted">Theo dõi những sự kiện bạn đã đăng ký tham gia.</p></div></div>
                <div class="panel table-panel"><div class="table-wrap"><table><thead><tr><th>Sự kiện</th><th>Ngày tổ chức</th><th>Địa điểm</th><th>Trạng thái</th><th></th></tr></thead><tbody>
                <?php $mine=array_values(array_filter($registrations,fn($r)=>(int)$r["user_id"]===(int)$user["id"])); foreach($mine as $r): $ev=null; foreach($events as $x)if((int)$x["id"]===(int)$r["event_id"])$ev=$x; if(!$ev)continue; ?>
                    <tr><td><b><?=e($ev["name"])?></b><small><?=e($ev["time"])?></small></td><td><?=e(date("d/m/Y",strtotime($ev["date"])))?></td><td><?=e($ev["place"])?></td><td><span class="status <?=$r["attended"]?'done':''?>"><?=$r["attended"]?'Đã điểm danh':'Đã đăng ký'?></span></td><td><?php if(empty($r["attended"])): ?><form method="post"><input type="hidden" name="action" value="cancel_registration"><input type="hidden" name="event_id" value="<?=$ev["id"]?>"><button class="text-btn">Hủy đăng ký</button></form><?php endif; ?></td></tr>
                <?php endforeach; if(!$mine): ?><tr><td colspan="5"><div class="empty-state">Bạn chưa đăng ký sự kiện nào. <a href="index.php?page=events">Khám phá sự kiện →</a></div></td></tr><?php endif; ?>
                </tbody></table></div></div>

            <?php elseif ($page === "attendance" && $isAdmin): ?>
                <div class="page-heading"><div><div class="eyebrow">BAN TỔ CHỨC</div><h1>Quản lý điểm danh</h1><p class="muted">Theo dõi danh sách và cập nhật tình trạng tham gia.</p></div></div>
                <div class="panel attendance-panel"><form method="get" class="filter-row"><input type="hidden" name="page" value="attendance"><label>Chọn sự kiện<select name="event_id" onchange="this.form.submit()"><?php foreach($events as $ev): ?><option value="<?=$ev["id"]?>" <?=$selectedAttendanceId===(int)$ev["id"]?'selected':''?>><?=e($ev["name"])?></option><?php endforeach; ?></select></label></form>
                <?php if($selectedAttendanceEvent): ?><form method="post"><input type="hidden" name="action" value="attendance"><input type="hidden" name="event_id" value="<?=$selectedAttendanceId?>"><div class="table-wrap"><table><thead><tr><th>Thành viên</th><th>Mã sinh viên</th><th>Email</th><th>Điểm danh</th></tr></thead><tbody>
                <?php $count=0; foreach($registrations as $r): if((int)$r["event_id"]!==$selectedAttendanceId)continue; $member=null;foreach($users as $u)if((int)$u["id"]===(int)$r["user_id"])$member=$u;if(!$member)continue;$count++; ?>
                    <tr><td><b><?=e($member["name"])?></b></td><td><?=e($member["student_id"])?></td><td><?=e($member["email"])?></td><td><label class="check-label"><input type="checkbox" name="attended[<?=$member["id"]?>]" value="1" <?=$r["attended"]?'checked':''?>> Có mặt</label></td></tr>
                <?php endforeach; if(!$count): ?><tr><td colspan="4"><div class="empty-state">Chưa có sinh viên đăng ký sự kiện này.</div></td></tr><?php endif; ?>
                </tbody></table></div><div class="form-actions"><span class="muted"><?=$count?> sinh viên đăng ký</span><button class="btn primary">Lưu điểm danh ✓</button></div></form><?php else: ?><div class="empty-state">Chưa có sự kiện để điểm danh.</div><?php endif; ?></div>
            <?php else: ?>
                <div class="empty-state">Bạn không có quyền truy cập trang này. <a href="index.php?page=events">Quay lại</a></div>
            <?php endif; ?>
            <footer class="page-footer">CampusConnect <span>•</span> Kết nối để cùng phát triển.</footer>
        </div>
    </main>
</div>
<?php endif; ?>
</body></html>
