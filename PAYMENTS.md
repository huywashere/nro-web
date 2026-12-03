# Cấu hình nạp tiền

1. Chạy `payments.sql` trên cơ sở dữ liệu `game`.
2. Cấu hình biến môi trường của PHP/web server (không lưu khóa bí mật trong mã nguồn):

   - `PAYMENT_BASE_URL=https://ten-mien-cua-ban` (HTTPS công khai)
   - `MOMO_PARTNER_CODE`, `MOMO_ACCESS_KEY`, `MOMO_SECRET_KEY` từ tài khoản đối tác MoMo
   - `MOMO_ENV=test` để dùng môi trường thử nghiệm; chỉ đặt `production` sau khi MoMo cấp quyền vận hành
   - `BANK_NAME`, `BANK_ACCOUNT`, `BANK_HOLDER` là thông tin nhận chuyển khoản

3. Bật phần mở rộng PHP `mysqli` và `curl`. Đảm bảo MoMo truy cập được `https://ten-mien-cua-ban/momo-ipn.php`.
4. Đăng nhập người chơi tại `/nap-tien.php`; quản trị viên kiểm tra đơn ngân hàng tại `/admin/nap-tien.php`.

## Chuyển khoản tự động qua ApiPay

ApiPay hỗ trợ tạo yêu cầu chuyển khoản và gửi webhook giao dịch. Trên [my.apipay.vn](https://my.apipay.vn), kết nối tài khoản MB Bank, tạo API key ở **Tích hợp → Web App → API Keys**, lấy `publicId` của tài khoản nhận tiền và tạo webhook trỏ đến `https://ten-mien-cua-ban/apipay-webhook.php`.

Đặt các biến môi trường chỉ trên máy chủ:

- `APIPAY_ACCESS_KEY`, `APIPAY_SECRET_KEY` — API key của ApiPay
- `APIPAY_BANK_PUBLIC_ID` — `publicId` của tài khoản MB Bank đã kết nối
- `APIPAY_WEBHOOK_SECRET` — secret ký webhook, khác API secret
- `APIPAY_MODE=live` — chỉ đặt sau khi đã kiểm thử và muốn tự động cộng tiền thật

Khi đủ 4 biến ApiPay, phương thức chuyển khoản sẽ tạo yêu cầu ApiPay và hiển thị số tài khoản, nội dung chuyển khoản và link QR do ApiPay trả về. Webhook chỉ cộng số dư khi chữ ký đúng, là giao dịch tiền vào thật, đúng tài khoản nhận, mã đơn và số tiền; sự kiện `sandbox`/`liveTest` không cộng tiền. Thiếu toàn bộ cấu hình ApiPay thì phương thức ngân hàng vẫn dùng luồng đối chiếu thủ công ở trên.

Local `127.0.0.1` không nhận được webhook từ ApiPay. Để kiểm tra toàn bộ luồng, cần tên miền HTTPS công khai và webhook đã đăng ký trong dashboard. Không nhập mật khẩu ngân hàng, OTP hoặc khóa bí mật vào mã nguồn hay chat.

MoMo chỉ cộng `vnd`/`tongnap` qua IPN có chữ ký hợp lệ. Chuyển khoản ngân hàng cần đối chiếu sao kê rồi mới duyệt. Trình duyệt quay về sau thanh toán không tự cộng tiền. Mỗi đơn chỉ được cộng một lần.

Trước khi bật nạp thật: kiểm tra môi trường thử nghiệm, IPN, đơn trùng, đơn sai số tiền và việc đối chiếu sao kê. Không dùng thông tin ngân hàng hay khóa MoMo giả hoặc của người khác.

## Thông báo nạp tiền qua Telegram

Hệ thống hỗ trợ tự động gửi thông báo về Telegram Bot khi người chơi tạo đơn nạp mới, khi đơn nạp được cộng tiền (ApiPay webhook, MoMo IPN, hoặc Admin duyệt tại `/admin/nap-tien.php`), khi từ chối đơn và khi Admin chỉnh sửa `vnd`/`tongnap` tại `/admin/account.php`.

Đặt các biến môi trường trên máy chủ web (ví dụ trong Apache `SetEnv` tại `nro-env.conf`, không lưu token vào Git):

- `TELEGRAM_BOT_TOKEN` — Token bot tạo từ `@BotFather`
- `TELEGRAM_CHAT_ID` — ID người nhận hoặc ID nhóm Telegram (có thể nhập nhiều ID ngăn cách bằng dấu phẩy `,`)
- `TELEGRAM_ADMIN_CHAT_IDS` — ID cuộc trò chuyện riêng của quản trị viên được phép dùng lệnh `/tongnap`; không cấp quyền cho nhóm.
- `TELEGRAM_WEBHOOK_SECRET` — chuỗi ngẫu nhiên bảo vệ endpoint nội bộ `/telegram-bot.php` khi tác vụ `deploy/telegram-poll.ps1` chuyển lệnh từ Telegram về web.

Bot quản trị dùng `/tongnap` trong cuộc trò chuyện riêng để xem tổng các đơn `paid`. VPS chạy `deploy/telegram-poll.ps1` mỗi phút bằng Task Scheduler; cách này không cần mở webhook qua Cloudflare.
- `TELEGRAM_NOTIFY_PENDING=0` *(tùy chọn)* — đặt `0` nếu chỉ muốn nhận thông báo khi giao dịch thành công, bỏ qua thông báo lúc mới tạo đơn chờ thanh toán.

Sau khi cấu hình, vào `/admin/nap-tien.php` và bấm **Gửi thử Telegram** để xác nhận bot gửi tin thành công.
