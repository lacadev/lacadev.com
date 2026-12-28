# lacadev

Site hub quản lý dự án — theme `lacadev` chạy CPT `project`, CRM/dashboard `LacaProjectsHub`, và nhận báo cáo từ các site khách (spoke) như `lacadev-client`.

## Trước khi đụng vào tracker / cảnh báo / đồng bộ với site khách

Đọc `app/public/wp-content/themes/lacadev/doc/TRACKER_HUB_CLIENT_SYNC.md` trước — file này ghi lại toàn bộ kiến trúc kết nối 2 chiều với site khách (tracker log, remote-update, block sync), các thay đổi đã làm theo từng giai đoạn (P0/P1/P2), và hướng dẫn test. Không cần re-explore code từ đầu.

Trạng thái hiện tại: cả 3 giai đoạn (P0 nối cảnh báo real-time + field `ssl_expiry`; P1/P2 là thay đổi phía site khách) đều đã xong. Chỉ còn thao tác cấu hình + test thủ công (xem hướng dẫn test trong file trên).

Các class liên quan chính: `App\Settings\LacaTools\ProjectNotificationHandler` (fan-out Email/Zalo/Telegram/Slack, tự refresh token Zalo, ghi log kênh thất bại, cron health-check), `App\Settings\LacaTools\TrackerEndpointHandler` (nhận `/laca/v1/tracker/log`), `App\Features\ProjectManagement\LacaProjectsHub` (dashboard CRM), `App\Settings\LacaTools\ClientPortalEndpoint` (Client Portal, có hiện trạng thanh toán).

## Trước khi đụng vào thông báo Zalo/Email/Telegram/Slack, cron health-check, hoặc thanh toán trên Client Portal

Đọc `app/public/wp-content/themes/lacadev/doc/NOTIFICATION_RELIABILITY_AND_BILLING.md` trước — ghi lại chi tiết 4 fix P1: ghi log khi gửi thông báo thất bại, tự động refresh token Zalo OA, tự phát hiện cron trễ, và hiện trạng thái thanh toán trên Client Portal — kèm hướng dẫn cấu hình/test từng phần. Trạng thái: cả 4 đã xong.

## Trước khi đụng vào Media Offload / Cloudflare R2

Đọc `doc/MEDIA-OFFLOAD-R2-GUIDE.md` (có bản giống nhau ở cả `app/public/wp-content/themes/lacadev-client/doc/MEDIA-OFFLOAD-R2-GUIDE.md` và `app/public/wp-content/themes/lacadev/doc/MEDIA-OFFLOAD-R2-GUIDE.md`) trước — tài liệu ghi rõ 5 hằng số `LACA_R2_*` trong `wp-config.php`, cơ chế `_laca_offload`, hạn mức 9.5GB, lệnh `wp laca-media` và cách xử lý sự cố.

## Parent theme `lacadev-client` & phát hành (Monorepo)

- Từ bản `3.10.0`, nguồn parent theme `lacadev-client` và child toolchain `lacadev-client-child` nằm trực tiếp trong repo `lacadev/lacadev.com` tại `app/public/wp-content/themes/lacadev-client/` và `app/public/wp-content/themes/lacadev-client-child/`. Không còn dùng repo/site `clients.lacadev.com`.
- **Phát hành bản cập nhật parent theme**: tăng `Version` trong `lacadev-client/theme/style.css`, bổ sung mục `## [<ver>]` vào `lacadev-client/CHANGELOG.md`, commit, sau đó tạo và push tag `lacadev-client-v<ver>`. Workflow `.github/workflows/publish-theme-updates.yml` sẽ tự build, ký Ed25519 (`LACA_RELEASE_SIGNING_KEY`) và upload lên `/public_html/theme-updates/` của `lacadev.com`.
- **Deploy hub (`deploy.yml`)**: loại trừ `wp-content/themes/lacadev-client/**` và `wp-content/themes/lacadev-client-child/**` khỏi FTP và FileWatch manifest; tự build thư viện block và đẩy sang `wp-content/laca-block-library/` (kèm `.htaccess` chặn truy cập trực tiếp HTTP) để `LocalBlockCatalog` phục vụ site khách mà không cần `clients.lacadev.com`. Lưu ý: `paths-ignore` bỏ qua `lacadev-client/**` nên đổi block trong `lacadev-client/block-gutenberg/` sẽ không tự trigger deploy hub (chấp nhận được vì các block SEO của parent không bật `laca.catalog`).
- **An toàn trên hub**: `themes/lacadev/app/helpers/carbon_fields.php` chỉ nạp `lacadev-client-child/theme/setup/theme-options.php` khi `get_stylesheet()` thực sự là child này; `themes/lacadev/app/hooks.php` không boot `ThemeUpdater` cho `lacadev-client/theme` trên hub và lọc gỡ slug này khỏi `site_transient_update_themes`.
