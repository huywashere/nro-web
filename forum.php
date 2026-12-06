<?php
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/security_lib.php';
require_once __DIR__ . '/forum_data.php';
function fh($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
$deleteCsrf = security_csrf_token('forum_delete_csrf');
$postCategories = [0 => 'Thảo luận', 1 => 'Hỏi đáp', 2 => 'Kinh nghiệm', 3 => 'Báo lỗi & Góp ý'];
$forum_admin = false;
if ($is_logged_in) {
    $admin_stmt = $conn->prepare('SELECT is_admin FROM account WHERE id = ? AND username = ? LIMIT 1');
    $admin_id = (int)($_SESSION['id'] ?? $_SESSION['user_id'] ?? 0);
    $admin_stmt->bind_param('is', $admin_id, $account_username);
    $admin_stmt->execute();
    $forum_admin = (int)($admin_stmt->get_result()->fetch_assoc()['is_admin'] ?? 0) === 1;
    $admin_stmt->close();
}
$filter = $_GET['filter'] ?? 'all';
if (!in_array($filter, ['all', 'mine', 'admin'], true)) $filter = 'all';
$posts = array_merge($pinned_posts, $unpinned_posts);
if ($filter !== 'all') {
    $posts = [];
    if ($filter === 'mine' && !$is_logged_in) {
        $total_pages = 0;
    } else {
        $where = $filter === 'mine' ? 'p.username = ?' : "(p.ghimbai = 1 OR a.is_admin = 1 OR p.username = 'admin')";
        $stmt = $conn->prepare("SELECT COUNT(*) AS n FROM posts p LEFT JOIN account a ON a.username=p.username WHERE $where");
        if ($filter === 'mine') $stmt->bind_param('s', $account_username);
        $stmt->execute();
        $total_pages = (int)ceil((int)$stmt->get_result()->fetch_assoc()['n'] / $posts_per_page);
        $stmt->close();
        $current_page = max(1, min($current_page, max(1, $total_pages)));
        $offset = ($current_page - 1) * $posts_per_page;
        $stmt = $conn->prepare("SELECT p.id,p.tieude,p.username,p.created_at,p.theloai,p.ghimbai,a.is_admin AS admin,pl.gender,pl.head FROM posts p LEFT JOIN account a ON a.username=p.username LEFT JOIN player pl ON pl.account_id=a.id WHERE $where ORDER BY p.ghimbai DESC,p.created_at DESC LIMIT $posts_per_page OFFSET $offset");
        if ($filter === 'mine') $stmt->bind_param('s', $account_username);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $row['avatar_url'] = get_post_avatar_url($row['admin'] ?? 0, $row['gender'] ?? 0, $row['head'] ?? 0, $row['ghimbai']);
            $posts[] = $row;
        }
        $stmt->close();
    }
}
$conn->close();
?>
<!doctype html>
<html lang="vi">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Diễn đàn - Chú Bé Rồng Online</title>
<link rel="icon" href="/images/favicon-32x32.png">
<link rel="stylesheet" href="/view/static/css/forum-modern.css?v=3">
<style>
.cat-badge{display:inline-block;margin-left:6px;padding:2px 7px;border-radius:4px;background:#ffebc8;border:1px solid #d98736;color:#7b3706;font-size:10px;font-weight:bold;vertical-align:middle}
.post-del-form{display:inline;margin:0}
.post-del-btn{border:0;background:transparent;color:#b91c1c;font:inherit;font-weight:bold;padding:0;cursor:pointer}
.post-del-btn:hover{text-decoration:underline}
.forum-actions{display:flex;gap:10px;flex-wrap:wrap;margin:10px 0 14px}
.forum-actions .button{flex:1;min-width:190px;margin:0;text-align:center}
</style><script defer src="/view/static/js/site-guard.js?v=1"></script></head>
<body>
<header class="topbar"><nav class="topbar-inner" aria-label="Điều hướng chính">
<a class="brand" href="/"><img src="/images/logo-tet-2026.png" alt="Chú Bé Rồng Online"></a>
<a href="/">TRANG CHỦ</a><a href="/gioi-thieu.php">GIỚI THIỆU</a><a class="selected" href="/forum.php" aria-current="page">DIỄN ĐÀN</a><a href="/choi-ngay.php">CHƠI TRÊN WEB</a><a href="/nap-tien.php">NẠP TIỀN</a><a href="/dang-nhap.php">ĐĂNG NHẬP</a><a href="https://zalo.me/g/lvulhxmnkraqeiy8jd5p" target="_blank" rel="noopener">BOX ZALO</a>
</nav></header>
<div class="page">
<div class="hero"><img src="/images/home-banner.png" alt="Thế giới Chú Bé Rồng"><img class="hero-character left" src="/images/forum-hero-left.webp" alt="" aria-hidden="true"><img class="hero-character right" src="/images/forum-hero-right.webp" alt="" aria-hidden="true"><a href="<?= $is_logged_in ? '#bai-viet' : '/dang-nhap.php' ?>"><?= $is_logged_in ? 'XEM BÀI VIẾT' : 'ĐĂNG NHẬP' ?></a></div>
<div class="columns"><main id="bai-viet">
<div class="forum-tabs"><a class="active" href="/forum.php">Diễn Đàn</a><a href="/forum.php?filter=mine">Bài của tôi</a><a href="/forum.php?filter=admin">Bài của Admin</a><a href="/bao-loi-gop-y.php">Báo lỗi &amp; Góp ý</a></div>
<div class="feed-filters"><a class="<?= $filter==='all'?'active':'' ?>" href="/forum.php">Tất cả bài đăng</a><a class="<?= $filter==='mine'?'active':'' ?>" href="/forum.php?filter=mine">Bài của tôi</a><a class="<?= $filter==='admin'?'active':'' ?>" href="/forum.php?filter=admin">Bài của Admin</a><span>Mới nhất</span></div>
<div class="forum-actions">
<a class="button orange" href="/bao-loi-gop-y.php">🐛 Báo lỗi / Góp ý</a>
<a class="button coral" href="<?= $is_logged_in ? '/dang-bai.php' : '/dang-nhap.php' ?>"><?= $is_logged_in ? '✍️ Viết bài diễn đàn' : '✍️ Đăng nhập để viết bài' ?></a>
</div>
<?php if (!$posts): ?><div class="empty"><?= $filter==='mine' && !$is_logged_in ? 'Đăng nhập để xem bài viết của bạn.' : 'Chưa có bài viết.' ?></div><?php endif; ?>
<?php foreach ($posts as $post):
$catName = $postCategories[(int)($post['theloai'] ?? 0)] ?? 'Thảo luận';
$canDelete = $is_logged_in && ($forum_admin || strcasecmp((string)$post['username'], (string)$account_username) === 0);
?><article class="post">
<?php if (!empty($post['ghimbai'])): ?><span class="pin">⚑ GHIM BỞI ADMIN</span><?php endif; ?>
<div class="post-author"><img src="<?= fh($post['avatar_url']) ?>" alt=""><div><strong><?= fh($post['username']) ?><span class="cat-badge"><?= fh($catName) ?></span></strong><small>• <?= fh(date('d/m/Y H:i', strtotime($post['created_at']))) ?></small></div></div>
<h2><a href="/bai-viet.php?id=<?= (int)$post['id'] ?>"><?= fh($post['tieude']) ?></a></h2>
<div class="post-foot"><a href="/bai-viet.php?id=<?= (int)$post['id'] ?>">♧ Thích</a><a href="/bai-viet.php?id=<?= (int)$post['id'] ?>">◯ Bình luận</a><?php if ($canDelete): ?><form class="post-del-form" method="post" action="/xoa-bai.php" onsubmit="return confirm('Xóa bài viết này?')"><input type="hidden" name="csrf" value="<?= fh($deleteCsrf) ?>"><input type="hidden" name="post_id" value="<?= (int)$post['id'] ?>"><button class="post-del-btn" type="submit">Xóa bài</button></form><?php endif; ?><a class="read" href="/bai-viet.php?id=<?= (int)$post['id'] ?>">Xem bài viết →</a></div>
</article><?php endforeach; ?>
<?php if ($total_pages > 1): ?><nav class="pagination" aria-label="Trang bài viết"><?php for ($i=1; $i<=$total_pages; $i++): ?><a class="<?= $i===$current_page?'active':'' ?>" href="?<?= http_build_query(['filter'=>$filter,'page'=>$i]) ?>"><?= $i ?></a><?php endfor; ?></nav><?php endif; ?>

</main><aside>
<section class="panel"><h3>↪ <?= $is_logged_in ? 'TÀI KHOẢN' : 'ĐĂNG NHẬP HỆ THỐNG' ?></h3>
<?php if ($is_logged_in): ?><div class="account"><img src="<?= fh($user_avatar) ?>" alt=""><div><strong><?= fh($display_player_name ?: $account_username) ?></strong><small>Số dư: <?= number_format((float)$user_vnd,0,',','.') ?> VND</small></div></div><a class="button orange" href="/dang-bai.php">✍️ Viết bài mới</a><a class="button coral" href="/nap-tien.php">Nạp tiền</a><a class="button light" href="/admin/logout.php">Đăng xuất</a>
<?php else: ?><a class="button coral" href="/dang-nhap.php">↪ Đăng nhập</a><div class="button-row"><a class="button light" href="/dang-nhap.php?tab=register">Đăng ký</a><a class="button light" href="https://zalo.me/g/lvulhxmnkraqeiy8jd5p" target="_blank" rel="noopener">Trợ giúp</a></div><?php endif; ?></section>
<section class="panel"><h3>♧ TẢI GAME ĐA NỀN TẢNG</h3><a class="button dark" href="/tai-game.php#pc">Tải phiên bản PC (Windows)</a><div class="button-row"><a class="button green" href="/tai-game.php#android">Android (APK)</a><a class="button blue" href="/tai-game.php#ios">iPhone (iOS)</a></div><a class="button orange" href="/tai-game.php#java">Java (J2ME)</a></section>
<section class="panel"><h3>HỆ THỐNG HỖ TRỢ</h3><p>Bạn gặp vấn đề hoặc muốn đóng góp ý kiến?</p><a class="button orange" href="/bao-loi-gop-y.php">🐛 Báo lỗi / Góp ý</a><a class="button coral" href="https://zalo.me/g/lvulhxmnkraqeiy8jd5p" target="_blank" rel="noopener">Chat với Admin</a></section>
<section class="panel"><h3>BẢNG XẾP HẠNG</h3><div class="button-row"><button data-ranking="sm">Sức mạnh</button><button data-ranking="nap">Top nạp</button><button data-ranking="task">Nhiệm vụ</button></div><div id="ranking-result" aria-live="polite"></div></section>
</aside></div></div>
<script>document.querySelectorAll('[data-ranking]').forEach(b=>b.addEventListener('click',async()=>{let box=document.getElementById('ranking-result');box.textContent='Đang tải...';try{let r=await fetch('/forum_rankings.php?type='+encodeURIComponent(b.dataset.ranking));if(!r.ok)throw Error();box.innerHTML=await r.text()}catch(e){box.textContent='Không tải được bảng xếp hạng.'}}));
</script>
<script src="/view/static/js/side-network.js?v=2" defer></script>
</body></html>
