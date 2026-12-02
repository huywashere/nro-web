<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once 'connect.php';
require_once __DIR__ . '/security_lib.php';
$feedbackCsrf = security_csrf_token('feedback_csrf');
$loggedUsername = trim((string)($_SESSION['username'] ?? ''));
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trang Chủ - Chú Bé Rồng Online</title>
    <link rel="icon" href="/favicon.ico?v=3" type="image/x-icon" />
    <link rel="shortcut icon" href="/favicon.ico?v=3" type="image/x-icon" />
    <link rel="apple-touch-icon" href="/favicon-32x32.png?v=3" />
    <link rel="icon" type="image/png" href="/favicon-32x32.png?v=3" sizes="32x32" />
    <meta name="keywords" content="Chú Bé Rồng Online,ngoc rong mobile, game ngoc rong, game 7 vien ngoc rong, game bay vien ngoc rong" />
    <meta name="description" content="Website chính thức của Chú Bé Rồng Online – Game Bay Vien Ngoc Rong Mobile nhập vai trực tuyến trên máy tính và điện thoại về Game 7 Viên Ngọc Rồng hấp dẫn nhất hiện nay!" />
    <meta http-equiv="refresh" content="600" />
    <meta name="robots" content="INDEX,FOLLOW" />

        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.10.5/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/view/static/css/template.css?v=1.10">
    <link rel="stylesheet" href="/view/static/css/eff.css?v=1.01">
    <link rel="stylesheet" href="/view/static/css/cherry-effect.css?v=2">
    <link rel="stylesheet" href="/view/static/css/w3.css?v=1.01">
    
    <link rel="stylesheet" href="/view/static/css/styleSheet.css?v=1.1">
    <link rel="stylesheet" href="/view/static/css/site-fixes.css?v=9">
    <script src="/view/static/js/side-network.js?v=2" defer></script>
    <script src="/view/static/js/animation.js?v7" type="text/javascript"></script>
    <style>
        .home-quick-links { display: flex; justify-content: center; gap: 10px; flex-wrap: wrap; margin: 12px auto 4px; }
        .home-quick-btn { display: inline-block; padding: 7px 14px; border-radius: 6px; background: #d64d00; color: #fff !important; font-weight: bold; font-size: 12px; text-decoration: none; border: 1px solid #9d3400; }
        .home-quick-btn.alt { background: #6b3300; border-color: #462000; }
        .home-quick-btn:hover { filter: brightness(1.08); }
        .home-fb-form { max-width: 620px; margin: 4px auto; text-align: left; }
        .home-fb-kinds { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 10px; }
        .home-fb-kind { display: flex; align-items: center; justify-content: center; gap: 6px; padding: 8px; border: 1px solid #d5883b; border-radius: 6px; background: #fff3d5; cursor: pointer; font-weight: bold; font-size: 13px; color: #4b2817; }
        .home-fb-kind input { width: auto; margin: 0; }
        .home-fb-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px; }
        .home-fb-field { margin-bottom: 10px; }
        .home-fb-field label { display: block; font-weight: bold; font-size: 12px; margin-bottom: 4px; color: #4b2817; }
        .home-fb-field input, .home-fb-field select, .home-fb-field textarea { box-sizing: border-box; width: 100%; padding: 8px 10px; border: 1px solid #b56b2e; border-radius: 5px; background: #fff8e9; font: inherit; font-size: 13px; color: #3d210f; }
        .home-fb-field textarea { min-height: 88px; resize: vertical; }
        .home-fb-submit { width: 100%; padding: 9px 14px; border: 1px solid #a83900; border-radius: 6px; background: #e85213; color: #fff; font-weight: bold; font-size: 13px; cursor: pointer; }
        .home-fb-submit:hover { background: #cf440a; }
        .home-fb-status { margin-top: 10px; padding: 9px 12px; border-radius: 6px; font-size: 13px; display: none; line-height: 1.5; }
        .home-fb-status.ok { display: block; background: #e4f8e7; color: #195d2b; border: 1px solid #9bd8a5; }
        .home-fb-status.err { display: block; background: #ffe4e4; color: #9c1f1f; border: 1px solid #efb4b4; }
        @media (max-width: 520px) { .home-fb-row, .home-fb-kinds { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="snowEffect">
        <canvas id="snowcanvas" height="100%" width="100%"></canvas>
    </div>

    <div style="position: relative;" class="body_body">
        <a href="#" id="backTop"><img id='backTopimg' src='/images/favicon-32x32.png' alt='top' /> </a>

        <div class="div-12">
            <img height=12 src="/images/18-1.png" style="vertical-align: middle;" />
            <span style="vertical-align: middle;">Dành cho người chơi trên 18 tuổi. Chơi quá 180 phút mỗi ngày sẽ hại sức khỏe.
            </span>
        </div>
        <div class="left_top"></div>
        <div class="bg_top">
            <div class="right_top"></div>
        </div>
        <div class="body-content">
            <div class="bg-content2">
                <h1 class="a">
                    <a href="/" title="game bảy viên Chú Bé Rồng Online">
                        <img height=90 src="/images/logo-tet-2026.png" alt="game bảy viên Chú Bé Rồng Online" /></a>
                </h1>
          <div id="top">
    <div class="link-more">
        <div class="h">
            <div class="bg_noel"></div>
            <div class="menu2">
                <table width="100%" cellspacing="4">
                    <tr class="menu">
                        <td id='selected'>
                            <a href="/index.php">Trang Chủ</a>
                        </td>
                        <td >
                            <a href="/gioi-thieu.php">Giới Thiệu</a>
                        </td>
                        <td>
                            <a href="/forum.php" title="Diễn Đàn">Diễn Đàn</a>
                        </td>
                        <td>
                            <a href="/nap-tien.php">Nạp Tiền</a>
                        </td>
                        <td>
                            <a href="/dang-nhap.php">Đăng Nhập</a>
                        </td>
                        <td>
                                          <a href="<?php echo htmlspecialchars($box_zalo_url ?? 'https://zalo.me/g/lvulhxmnkraqeiy8jd5p'); ?>" target="_blank">Box Zalo</a>
                        </td>
                    </tr>
                </table>
            </div>
                            <div class="bg_top_22">
                    <img src="/images/home-banner.png" width="100%" alt="Khung cảnh lễ hội Ngọc Rồng Online">
                    <img class="home-character home-character-left" src="/images/forum-hero-left.gif" alt="" aria-hidden="true">
                    <img class="home-character home-character-right" src="/images/forum-hero-right.gif" alt="" aria-hidden="true">
                </div>
            
        </div>
    </div>
</div>            <div class="download">
                <div class="bg-content text-center">
                    <script type="09944df4cd4f5d04eb164296-text/javascript">
var url;
 function openWinjar() {
        url = window
                .open(<?php echo json_encode($box_zalo_url ?? 'https://zalo.me/g/lvulhxmnkraqeiy8jd5p'); ?>, "_blank", "width=786, height=786");
    }
	function openWinjad() {
        url = window
                .open(<?php echo json_encode($box_zalo_url ?? 'https://zalo.me/g/lvulhxmnkraqeiy8jd5p'); ?>, "_blank", "width=786, height=786");
    }
</script>
<div id="columns" style="text-align:center; display:flex; justify-content:center; gap:20px; flex-wrap:wrap;">						
	<figure>
    <a href="/tai-game.php#java" title="Chưa có bản Java client"><img height="35"
             src="/images/jar.png"
             alt="CHÚ BÉ RỒNG ONLINE">
    </a>
</figure>
	
	<!-- <figure>
		<a href="/tai-game.php" title="CHÚ BÉ RỒNG ONLINE">
		<img height="35" src="/images/android.png" alt="CHÚ BÉ RỒNG ONLINE">
		</a> 
		<figcaption><span style="color:rgb(209, 9, 50);">246</span>
		<br>
		<a href="/?c=huong-dan">Hướng dẫn cài</a></figcaption>
	</figure> -->
	<figure>
	  <a href="https://github.com/huywashere/nro2-online/releases/download/v2026.12.02/Nro2-online-Android.apk" title="Tải APK Android">
		<img height="35" src="/images/play.png" alt="CHÚ BÉ RỒNG ONLINE">
		</a>
		<br> <br>
	</figure>
	
	<figure>
	  <a href="https://github.com/huywashere/nro2-online/releases/download/v2026.12.02/Nro2Launcher.exe" title="Tải Windows Launcher (tự cập nhật khi có bản mới)">
		<img height="35" src="/images/pc.png" alt="CHÚ BÉ RỒNG ONLINE">
		</a>
		<figcaption><a href="https://github.com/huywashere/nro2-online/releases/download/v2026.12.02/Nro2-online-Windows.zip" title="Tải bản Windows ZIP đầy đủ">Tải bản ZIP đầy đủ</a></figcaption>
	</figure>
	<figure>
		<a href="https://github.com/huywashere/nro2-online/releases/download/v2026.12.02/Nro2-online-iOS.ipa" title="Tải iOS IPA (cài qua Sideloadly/AltStore)">
		<img style="margin-bottom:0px" height="35" src="/images/ip.png" alt="Tải bản iOS IPA">
		</a>
		<figcaption><a href="/tai-game.php#ios">Hướng dẫn cài iOS</a></figcaption>
	</figure>
	<!-- <figure>
	  <a href="https://pay.teamobi.com/?game=nr&name=" title="CHÚ BÉ RỒNG ONLINE"><img src="/images/napngoc.png" height="35">
		</a>
		<figcaption><span style="color:rgb(209, 9, 50);"><a href="/app/index.php?for=event&do=sms&p=0&sz=15">Báo Lỗi SMS</a></span><br>
			<span style="color:rgb(209, 9, 50);"><a href="/app/index.php?for=event&do=report&p=0&sz=15">Báo Lỗi thẻ</a></span></figcaption>	
	</figure>
   -->
</div>                    <div class="home-quick-links">
                        <a class="home-quick-btn" href="#bao-loi-gop-y">🐛 Báo lỗi / Góp ý</a>
                        <a class="home-quick-btn alt" href="/dang-bai.php">✍️ Viết bài diễn đàn</a>
                    </div>
                    <div id="columns" class="text-center"> </div>
                </div>
            </div>
            <div class="bg-content" id="bao-loi-gop-y">
                <div>
                    <div class="title">
                        <h4>Báo Lỗi &amp; Góp Ý</h4>
                    </div>
                    <div class="content">
                        <p style="margin-top:0;">Gặp lỗi trong game/website hoặc có ý tưởng mới? Hãy gửi trực tiếp tại đây để Admin tiếp nhận nhanh nhất.</p>
                        <form id="homeFeedbackForm" class="home-fb-form" method="post" action="/bao-loi-gop-y.php">
                            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($feedbackCsrf, ENT_QUOTES, 'UTF-8'); ?>">
                            <div class="home-fb-kinds">
                                <label class="home-fb-kind"><input type="radio" name="kind" value="bug" checked> 🐛 Báo lỗi</label>
                                <label class="home-fb-kind"><input type="radio" name="kind" value="feedback"> 💡 Góp ý</label>
                            </div>
                            <div class="home-fb-row">
                                <div class="home-fb-field">
                                    <label for="homeFbPlatform">Nền tảng</label>
                                    <select id="homeFbPlatform" name="platform">
                                        <option value="Windows">Windows (PC)</option>
                                        <option value="Android">Android (APK)</option>
                                        <option value="iOS">iPhone / iPad (iOS)</option>
                                        <option value="Website">Website</option>
                                        <option value="Khác">Khác</option>
                                    </select>
                                </div>
                                <div class="home-fb-field">
                                    <label for="homeFbContact">Tài khoản / Tên nhân vật</label>
                                    <input id="homeFbContact" name="contact" type="text" maxlength="50" value="<?php echo htmlspecialchars($loggedUsername, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Không bắt buộc">
                                </div>
                            </div>
                            <div class="home-fb-field">
                                <label for="homeFbTitle">Tiêu đề ngắn</label>
                                <input id="homeFbTitle" name="title" type="text" minlength="5" maxlength="100" placeholder="VD: Lỗi kẹt map / Góp ý tăng tỉ lệ..." required>
                            </div>
                            <div class="home-fb-field">
                                <label for="homeFbContent">Nội dung chi tiết</label>
                                <textarea id="homeFbContent" name="content" minlength="10" maxlength="2000" placeholder="Mô tả rõ thao tác, tên NPC/map bị lỗi hoặc ý kiến đóng góp của bạn..." required></textarea>
                            </div>
                            <button id="homeFbSubmit" class="home-fb-submit" type="submit">Gửi Báo Lỗi / Góp Ý</button>
                            <div id="homeFbStatus" class="home-fb-status" role="status" aria-live="polite"></div>
                        </form>
                    </div>
                </div>
            </div>
            <div class="bg-content">
                <div>
                    <div class="title">
                        <h4>Giới Thiệu</h4>
                    </div>
                    <div class="content">
                        <p>Ngọc Rồng Online là Trò Chơi Trực Tuyến với cốt truyện xoay quanh bộ truyện tranh 7 viên Ngọc Rồng. Người chơi sẽ hóa thân thành một trong những anh hùng của 3 hành tinh: Trái Đất, Xayda, Namếc. Cùng luyện tập, tăng cường sức mạnh và kỹ năng. Đoàn kết cùng chiến đấu chống lại các thế lực hung ác. Cùng nhau tranh tài.<br>
                            Đặc điểm nổi bật:<br>
                            - Thể loại hành động, nhập vai. Trực tiếp điều khiển nhân vật hành động. Dễ chơi, dễ điều khiển nhân vật. Đồ họa sắc nét. Có phiên bản đồ họa cao cho điện thoại mạnh và phiên bản pixel cho máy cấu hình thấp.<br>
                            - Cốt truyện bám sát nguyên tác. Người chơi sẽ gặp tất cả nhân vật từ Bunma, Quy lão kame, Jacky-chun, Tàu Pảy Pảy... cho đến Fide, Pic, Poc, Xên, Broly, đội Bojack.<br>
                            - Đặc điểm nổi bật nhất: Tham gia đánh doanh trại độc nhãn. Tham gia đại hội võ thuật. Tham gia săn lùng ngọc rồng để mang lại điều ước cho bản thân.<br>
                            - Tương thích tất cả các dòng máy trên thị trường hiện nay: Máy tính PC, Điện thoại di động Nokia Java, Android, iPhone, Windows Phone, và máy tính bảng Android, iPad.</p>
                        <p class="content-p">Cơ Bản</p>
                        <p class="text-center">
                            <img alt="" src="/images/gif//gif_maphongba.gif">&nbsp;
                            <img alt="" src="/images/gif//gif_gif_Saiyain.gif">&nbsp;
                            <img alt="" src="/images/gif/gif_supber_kame.gif">&nbsp;
                        </p>

                        <p class="content-p">VIP</p>
                        <p class="text-center">
                            <img alt="" src="/images/gif//gif_maphongba_VIP.gif">&nbsp;
                            <img alt="" src="/images/gif//gif_gif_Saiyain_VIP.gif">&nbsp;
                            <img alt="" src="/images/gif/gif_supber_kame_VIP.gif">&nbsp;
                        </p>
                        <p class="text-center">
                            <a href="/?c=skill">Xem thêm</a>
                        </p>
                    </div>
                </div>
            </div>
            <div class="bg-content">
                <div>
                    <div class="title">
                        <h4>Hướng Dẫn Tân Thủ</h4>
                    </div>
                    <div class="content">
                        <p><strong>1. Đăng ký tài khoản</strong></p>

                        <p>Ngọc Rồng Online sử dụng Tài Khoản riêng, không chung với bất kỳ Trò Chơi nào khác.<br>
                            Bạn có thể <a href="/dang-nhap.php?tab=register">đăng ký tài khoản miễn phí trên website</a>.<br>
                            Hãy lưu giữ thông tin đăng nhập. Nếu quên mật khẩu, hãy <a href="/quen-mat-khau.php">gửi yêu cầu hỗ trợ</a> và cung cấp mã yêu cầu để quản trị viên xác minh tài khoản.<br>
                            Quản trị viên không bao giờ yêu cầu bạn gửi mật khẩu.</p>

                        <p><strong>2. Hướng dẫn điều khiển</strong></p>

                        <p>Đối với máy bàn phím: Dùng phím mũi tên, phím số, để điều khiển nhân vật. Phím chọn giữa để tương tác.<br>
                            Đối với máy cảm ứng: Dùng tay chạm vào màn hình cảm ứng để di chuyển. Chạm nhanh 2 lần vào 1 đối tượng để tương tác.<br>
                            Đối với PC: Dùng chuột, click chuột phải để di chuyển, click chuột trái để chọn, click đôi vào đối tượng để tương tác</p>

                        <p><strong>3. Một số thông tin căn bản</strong></p>

                        <p>- Đậu thần dùng để tăng KI và HP ngay lập tức.<br>
                            - Bạn chỉ mang theo người được 10 hạt đậu. Nếu muốn mang nhiều hơn, hãy xin từ bạn bè trong Bang.<br>
                            - Tất cả các sách kỹ năng đều có thể học miễn phí tại Quy Lão Kame, khi bạn có đủ điểm tiềm năng.<br>
                            - Bạn không thể bay, dùng kỹ năng, nếu hết KI.<br>
                            - Tấn công quái vật cùng bạn bè trong Bang sẽ mang lại nhiều điểm tiềm năng hơn đánh một mình.<br>
                            - Tập luyện với bạn bè tại khu vực thích hợp sẽ mang lại nhiều điểm tiềm năng hơn đánh quái vật.<br>
                            - Khi được nâng cấp, đậu thần sẽ phục hồi nhiều HP và KI hơn.<br>
                            - Vào trò chơi đều đặn mỗi ngày để nhận được Ngọc miễn phí.<br>
                            - Đùi gà sẽ phục hồi 100% HP, KI. Cà chua phục hồi 100% KI. Cà rốt phục hồi 100% HP.<br>
                            - Cây đậu thần kết một hạt sau một thời gian, cho dù bạn đang offline.<br>
                            - Sau 3 ngày không tham gia trò chơi, bạn sẽ bị giảm sức mạnh do lười luyện tập.<br>
                            - Bạn sẽ giảm thể lực khi đánh quái, nhưng sẽ tăng lại thể lực khi không đánh nữa.</p>
                    </div>
                </div>
            </div>
            <div class="bg-content">
                <div>
                    <div class="title">
                        <h4>Bạn nên tải phiên bản nào?</h4>
                    </div>
                    <div class="content">
                        <p>Nếu bạn dùng điện thoại Nokia cũ, có bàn phím như Nokia 6300, Nokia E72, Nokia X2, Nokia C2, Hãy tải bản JAVA</p>

                        <p>Nếu bạn dùng máy cảm ứng sử dụng Android như: Samsung Galaxy Y, HTC, LG, Sky, HKPhone. Hãy tải bản Android APK hoặc Android Playstore đều được.</p>

                        <p>Nếu bạn dùng điện thoại cảm ứng của NOKIA Lumia, hoặc các máy HTC chạy Windows Phone, hãy tải bản cho Windows Phone.</p>

                        <p>Nếu bạn dùng máy vi tính cá nhân, laptop chạy Windows XP - Windows 7, hãy tải bản PC.</p>

                        <p>Nếu bạn dùng iPhone, iPod, iPad, hãy tải bản iPhone Appstore. Nếu bạn biết chắc rằng máy mình đã jailbreak, có cài AppSync hoặc AppstoreVN, hãy cài từ bản iPhone jailbreak để tốc độ nhanh hơn.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <br>
    
<div class="bg_tree"></div>
    <div class="foot_bg"></div>
    <div class="left_b_bottom">
        <div class="right_b_bottom">
            <div class="footer">
                <div class="left_bottom"></div>
                <div class="right_bottom"></div>
            </div>
        </div>
    </div>
    <div class="copyright" style="line-height: 7px">
        <p>Giấy phép thiết lập Mạng Xã Hội trên mạng số: 374/GP-BTTTT <br><br>do Bộ Thông Tin và Truyền Thông cấp ngày: 07/08/2015</p>
        Bản Quyền thuộc về Gomobi
        - <a href="http://teamobi.com/dieukhoan.htm"><small>Điều Khoản Sử Dụng</small></a>
        <center><br><select name="forma" onchange="if (!window.__cfRLUnblockHandlers) return false; location = this.options[this.selectedIndex].value;" data-cf-modified-09944df4cd4f5d04eb164296-="">
 <option value="http://wap.teamobi.com/game/30">Avatar</option>
 <option value="http://am.teamobi.com/">Avatar Musik</option>
 <option value="http://wap.teamobi.com/game/118">Mobi Army A</option>
 <option value="http://wap.teamobi.com/game/31">Khí Phách Anh Hùng</option>
 <option value="http://ninjaschool.vn/">Ninja School Online</option>
 <option value="/">Chú Bé Rồng</option>
 <option value="http://knightageonline.com/">Knight Age Online</option>
 <option value="http://haitactihon.com/">Hải Tặc Tí Hon</option>
 <option value="http://sonthuyphantranh.com/">Sơn Thủy Phân Tranh</option>
</select></center>    </div>
</div>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js" type="09944df4cd4f5d04eb164296-text/javascript"></script>
<script src="/view/static/js/ThreeCanvas.js" type="09944df4cd4f5d04eb164296-text/javascript"></script>
<script src="/view/static/js/Snow3d.js" type="09944df4cd4f5d04eb164296-text/javascript"></script>
<script src="/view/static/js/animation.js?v7" type="09944df4cd4f5d04eb164296-text/javascript"></script>
<script type="09944df4cd4f5d04eb164296-text/javascript">
    (function($) {

        "use strict"

        $(function() {
            if ($('#backTop').length) {
                var scrollTrigger = 100, // px
                    backToTop = function() {
                        var scrollTop = $(window).scrollTop();
                        if (scrollTop > scrollTrigger) {
                            $('#backTop').addClass('show');
                        } else {
                            $('#backTop').removeClass('show');
                        }
                    };
                backToTop();
                $(window).on('scroll', function() {
                    backToTop();
                });
                $('#backTop').on('click', function(e) {
                    e.preventDefault();
                    $('html,body').animate({
                        scrollTop: 0
                    }, 700);
                });
            }

        });

    })(jQuery);
</script>
<script>
(function () {
    const form = document.getElementById('homeFeedbackForm');
    const btn = document.getElementById('homeFbSubmit');
    const statusBox = document.getElementById('homeFbStatus');
    if (!form || !btn || !statusBox) return;
    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        statusBox.className = 'home-fb-status';
        statusBox.textContent = '';
        btn.disabled = true;
        btn.textContent = 'Đang gửi...';
        try {
            const response = await fetch('/bao-loi-gop-y.php', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'fetch' },
                body: new FormData(form)
            });
            const result = await response.json();
            if (response.ok && result.status === 'success') {
                form.reset();
                statusBox.className = 'home-fb-status ok';
                statusBox.textContent = result.message || 'Đã tiếp nhận phản hồi thành công!';
            } else {
                statusBox.className = 'home-fb-status err';
                statusBox.textContent = result.message || 'Không gửi được phản hồi. Vui lòng kiểm tra lại.';
            }
        } catch (err) {
            statusBox.className = 'home-fb-status err';
            statusBox.textContent = 'Lỗi kết nối máy chủ. Vui lòng thử lại sau.';
        } finally {
            btn.disabled = false;
            btn.textContent = 'Gửi Báo Lỗi / Góp Ý';
        }
    });
})();
</script>
<script src="/cdn-cgi/scripts/7d0fa10a/cloudflare-static/rocket-loader.min.js" data-cf-settings="09944df4cd4f5d04eb164296-|49" defer></script></body>

</html>






