# Hướng Dẫn Cài Đặt & Vận Hành Theme Hub `lacadev` Lên Hosting

Tài liệu triển khai thực tế cho website hub **lacadev.com** chạy theme `lacadev` (`app/public/wp-content/themes/lacadev/`).
Các thông số, hằng số, REST route và cron hook trong tài liệu này được đối chiếu trực tiếp từ mã nguồn theme hiện tại.

---

## 1. Yêu Cầu Hosting

- [ ] **PHP**: ≥ 8.2 (khuyên dùng **PHP 8.2** hoặc **8.3**).
- [ ] **PHP Extensions bắt buộc theo mã nguồn**:
  - `sodium` — bắt buộc cho ký/xác thực Ed25519 (Theme Package), mã hoá `WebhookVault` (Discord Hub), `GscCrypto` (Google Services).
  - `curl` — gửi webhook Discord/Telegram/Zalo/Slack, gọi API AI, kiểm tra uptime dự án (`SiteHealthChecker`).
  - `mbstring` — xử lý chuỗi UTF-8 tiếng Việt (LacaSeo, Chatbot, ContentAudit).
  - `gd` hoặc `imagick` — tạo ảnh thumbnail, watermark, xử lý WebP/ImageSeo.
  - `zip` (`ZipArchive`) — đóng gói/giải nén block library & cấu hình site.
  - `openssl` — mã hoá fallback, kết nối TLS/SMTP.
  - `intl`, `mysqli` (hoặc `pdo_mysql`), `json`, `fileinfo`.
- [ ] **Database**: MariaDB ≥ 10.6 hoặc MySQL ≥ 8.0 (UTF-8 `utf8mb4`).
- [ ] **Giới hạn PHP tối thiểu**:
  - `memory_limit`: tối thiểu `256M` (khuyên dùng `512M` cho FIM scan / export PDF / AI).
  - `max_execution_time`: tối thiểu `120` giây.
  - `upload_max_filesize` & `post_max_size`: tối thiểu `64M`.
- [ ] **Web Server**: LiteSpeed Enterprise / OpenLiteSpeed (khuyên dùng) hoặc Nginx + PHP-FPM.
- [ ] **Zend OPcache**: Bắt buộc bật.
- [ ] **HTTPS**: Chứng chỉ SSL hợp lệ (TLS 1.2 / 1.3), ép chuyển hướng HTTP → HTTPS.

---

## 2. Quy Trình Cài Đặt Lần Đầu

### 2.1. Chuẩn bị & Upload mã nguồn
- [ ] Cài WordPress sạch trên hosting, tạo database UTF-8 (`utf8mb4_unicode_ci`).
- [ ] Trước khi upload theme `lacadev`, chạy build & cài dependency production ở máy local hoặc CI:
  ```bash
  cd app/public/wp-content/themes/lacadev
  composer install --no-dev --optimize-autoloader
  yarn install --frozen-lockfile
  yarn build:theme
  yarn build:blocks
  ```
- [ ] Upload thư mục `wp-content/themes/lacadev/` lên hosting. **KHÔNG upload**:
  - `node_modules/`
  - `vendor/` dev (chỉ upload `vendor/` đã chạy `--no-dev`)
  - `.git/`, `.DS_Store`, file `.env` cục bộ.
- [ ] Phân quyền file/thư mục chuẩn:
  - Thư mục: `755`
  - File: `644`
  - `wp-config.php`: `640` hoặc `600`
  - `wp-content/uploads/` và `theme-updates/` (nếu có): user web có quyền ghi (`755`).

### 2.2. Kích hoạt & Cấu hình bắt buộc trong wp-admin
- [ ] Vào **Giao diện → Giao diện** kích hoạt theme **LacaDev** (`lacadev`). Khi kích hoạt, `DbVersionManager` tự tạo các bảng tùy chỉnh (`wp_laca_project_logs`, `wp_laca_project_alerts`, `wp_laca_contact_submissions`, bảng email log, login log, uptime log, traffic monitor).
- [ ] Vào **Cài đặt → Đường dẫn tĩnh (Permalinks)** chọn `/%postname%/` và bấm **Lưu thay đổi** để flush rewrite rules (bắt buộc cho CPT `project`, Client Portal và REST `/wp-json/laca/v1/*`).
- [ ] Vào **Laca Admin** cấu hình lần lượt:
  - **Cài đặt chung / Thương hiệu**: logo sáng/tối, màu thương hiệu, thông tin liên hệ.
  - **SMTP**: cấu hình máy chủ gửi mail và gửi thử 1 email kiểm tra.
  - **Bảo mật → Trang đăng nhập**: đặt slug đăng nhập ẩn (`laca_login_slug`) và bật `laca_enable_custom_login` (ghi nhớ slug trước khi lưu).
  - **AI & API Key**: nhập key Gemini/OpenAI nếu dùng AI Translation / Chatbot / AI Chat.
  - **Bảo trì / Giám sát**: bật Discord Hub, thiết lập kênh webhook (nếu dùng).
- [ ] Khi thêm dự án khách mới trong **Quản lý dự án (LacaProjectsHub)**: tạo các key kết nối (Tracker Key / Block Catalog Key / Remote Update Key) trên hub và dán sang site khách (`lacadev-client`).

---

## 3. Cấu Hình `wp-config.php` Khuyến Nghị

Thêm khối sau vào `wp-config.php` (trước dòng `/* That's all, stop editing! Happy publishing. */`):

- [ ] Cấu hình chuẩn production:

```php
// 1. Tắt debug hiển thị ra frontend; chỉ ghi log khi cần chẩn đoán
define('WP_DEBUG', false);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);

// 2. Chặn chỉnh sửa file theme/plugin trực tiếp trong wp-admin
define('DISALLOW_FILE_EDIT', true);

// 3. Giới hạn revision và chu kỳ autosave (phải đặt ở wp-config, không đặt ở init)
define('WP_POST_REVISIONS', 3);
define('AUTOSAVE_INTERVAL', 120);

// 4. Bộ nhớ cho PHP/WordPress
define('WP_MEMORY_LIMIT', '256M');
define('WP_MAX_MEMORY_LIMIT', '512M');

// 5. Tắt WP-Cron giả (chuyển sang System Cron thật ở Mục 4)
define('DISABLE_WP_CRON', true);

// 6. Ép HTTPS cho toàn bộ khu vực quản trị và đăng nhập
define('FORCE_SSL_ADMIN', true);

// 7. Bật khi sử dụng LiteSpeed Cache / Redis Object Cache
// define('WP_CACHE', true);
```

### Các hằng số riêng mà theme hub `lacadev` đọc từ `wp-config.php`

| Hằng số | Kiểu | Chức năng |
| --- | --- | --- |
| `LACA_CRYPTO_KEY` | `string` | Khoá mã hoá cố định cho `WebhookVault` / `GscCrypto` (nên đặt chuỗi ngẫu nhiên ≥ 32 byte để không phụ thuộc salt WP). |
| `LACA_BLOCK_LIBRARY_DIR` | `string` | Đường dẫn tuyệt đối tới thư mục chứa thư viện block (`laca-block-library`) nếu đặt ngoài vị trí mặc định. |
| `LACA_GITHUB_REPO` | `string` | Tên repo GitHub dạng `owner/repo` để sinh link gợi ý workflow `pull-production.yml` trong cảnh báo FIM. |
| `LACA_PROD_URL` | `string` | URL production chuẩn khi đồng bộ prod ↔ local (`SyncConfig`). |
| `LACA_TM_DISABLE` | `bool` | Đặt `true` để tắt khẩn cấp module Traffic Monitor. |
| `LACA_SECURITY_BYPASS` | `bool` | Đặt `true` để tạm gỡ các lớp chặn bảo mật của theme khi cần cứu hộ khẩn cấp (luôn gỡ sau khi xử lý xong). |
| `LACA_SEO_FORCE_FRONTEND` | `bool` | Ép LacaSeo xuất meta frontend kể cả khi có plugin SEO khác. |

> **Lưu ý:** **KHÔNG** tự khai báo `LACA_CSP_NONCE` trong `wp-config.php` — theme tự sinh nonce ngẫu nhiên cho từng request trong `SecurityHeaders.php` (đặt cố định sẽ làm lộ/đoán được CSP nonce). Tương tự, `LACADEV_HUB_SCHEMA_VERSION` (hiện `1.3.2`) do `app/hooks.php` tự quản lý nội bộ, không cần khai báo trong `wp-config.php`.

---

## 4. Cron Thật (System Cron)

- [ ] Sau khi đặt `define('DISABLE_WP_CRON', true);`, tạo Cron Job trên cPanel / DirectAdmin / crontab Linux chạy mỗi 5 phút:

```bash
# Cách 1: gọi qua HTTP (phù hợp shared hosting, chạy đúng phiên bản PHP web)
*/5 * * * * wget -q -O - "https://lacadev.com/wp-cron.php?doing_wp_cron" >/dev/null 2>&1

# Cách 2: gọi trực tiếp PHP CLI (nhanh hơn, không tốn worker HTTP — chỉnh đúng đường dẫn PHP & webroot)
*/5 * * * * /usr/local/bin/php /home/<user>/public_html/wp-cron.php >/dev/null 2>&1
```

### Bảng toàn bộ Cron Hook theme hub `lacadev` đăng ký

| Cron Hook | Tần suất mặc định | Chức năng |
| --- | --- | --- |
| `laca_flush_view_counts` | `hourly` (filter `laca_view_flush_schedule`) | Xả bộ đệm lượt xem bài viết vào post meta `_gm_view_count` (thoát sớm không ghi DB nếu rỗng). |
| `laca_discord_hub_fim_scan` | `hourly` (filter `laca_fim_scan_schedule`) | Quét toàn vẹn file code (FIM) bao gồm cả `vendor/` trong `CODE_DIRS` (chỉ bỏ qua `node_modules/`, `.git/`, `.svn/`); trong `wp-content/uploads/` luôn quét file thực thi ở mọi cấp thư mục. |
| `laca_discord_hub_update_check` | `twicedaily` | Kiểm tra bản cập nhật core/plugin/theme gửi về Discord Hub. |
| `laca_discord_hub_flush` | Theo hàng đợi | Xả hàng đợi gửi thông báo Discord Hub khi có sự kiện. |
| `laca_project_logs_purge` | `daily` | Dọn log tự động (`is_auto = 1`) không thuộc danh sách giữ lại (`laca_project_log_protected_types`) cũ hơn 180 ngày (filter `laca_project_log_retention_days`) trong `wp_laca_project_logs` theo lô `LIMIT 1000`. Không bao giờ xoá log ghi tay (`is_auto = 0`). |
| `laca_project_manager_daily_cron` | `daily` | Kiểm tra hạn tên miền/hosting/thanh toán dự án và gửi thông báo. |
| `laca_uptime_check` | `hourly` | Kiểm tra uptime HTTP của các website dự án đang quản lý. |
| `laca_cf_purge_submissions` | `daily` | Dọn lịch sử gửi Form liên hệ quá thời hạn lưu trữ. |
| `laca_chatbot_log_purge` | `daily` | Dọn log hội thoại Frontend Chatbot quá hạn. |
| `laca_tm_digest` | `hourly` | Tổng hợp thống kê Traffic Monitor định kỳ. |
| `laca_tm_daily_cleanup` | `daily` | Dọn dữ liệu log cũ của Traffic Monitor. |
| `laca_tm_rdap_scan` | Định kỳ (khi bật) | Tra cứu thông tin mạng/ASN cho IP nghi vấn trong Traffic Monitor. |
| `lacadev_weekly_deep_audit` | `weekly_midnight` (Chủ nhật 00:00) | Quét kiểm tra chất lượng nội dung toàn site (ContentAuditService). |
| `laca_db_cleaner_scheduled` | Theo lịch cấu hình | Dọn rác database (revision, auto-draft, transient hết hạn) nếu bật lịch trong Database Cleaner. |
| `laca_release_checklist_dns` | Single event (khi bấm kiểm tra) | Kiểm tra bản ghi DNS (SPF/DKIM/DMARC) nền cho Laca Admin → Checklist phát hành (`ReleaseChecklist::DNS_HOOK`). |
| `laca_post_audio_generate_event` | Single event (sau khi lưu bài) | Xếp hàng tạo file audio đọc bài viết TTS (`PostAudioManager`). |
| `laca_post_audio_poll_event` | Single event (lặp lại mỗi 15–60s tới khi xong) | Kiểm tra tiến trình render audio TTS cho đến khi hoàn tất (`PostAudioManager`). |

---

## 5. Page Cache (LiteSpeed Cache / Nginx FastCGI)

Theme đã sẵn sàng cho Full-Page Cache:
- Request xem trang bài viết **0 lần ghi DB**, đếm view qua beacon `POST /wp-json/laca/v1/view`, tự làm tươi nonce khi tương tác form qua `GET /wp-json/laca/v1/nonce` (`FreshNonceHandler`).
- `CacheCompat::setCacheHeaders()` tự gửi `nocache_headers()` + `litespeed_control_set_nocache` cho user đăng nhập, preview, trang đăng nhập tuỳ biến (`laca_login_slug`), Client Portal (`?key=` / `template-client-portal.php`).
- `CacheCompat::purgeAll()` tự chạy sau khi deploy (`DeployReceiver::finish()`), khi lưu Theme Options (`carbon_fields_theme_options_container_saved`) và Laca Admin (`laca_admin_settings_saved`).

### Cấu hình từng bước trong plugin LiteSpeed Cache (khuyên dùng)
- [ ] **Cache → Cache**:
  - Enable Cache: **ON**
  - Cache Logged-in Users: **OFF**
  - Cache REST API: **OFF** (hoặc loại trừ `/wp-json/`)
- [ ] **Cache → TTL**:
  - Default Public Cache TTL: **`86400`** (1 ngày)
  - Default Front Page TTL: **`3600`** (1 giờ)
- [ ] **Cache → Purge**:
  - Purge All On Upgrade: **ON**
  - Auto Purge Rules For Publish/Update: giữ mặc định (theme đã gọi `litespeed_purge_post` / `litespeed_purge_all`).
- [ ] **Cache → Excludes**:
  - **Do Not Cache URIs**: `/wp-json/`, `/wp-admin/`, `/wp-login.php`, `/<laca_login_slug>`, `/client-portal`
  - **Do Not Cache Query Strings**: `key`, `preview`, `lacadev_no_critical`
  - **Do Not Cache Cookies**: `wordpress_logged_in_`, `wp-postpass_`, `comment_author_`, `wordpress_no_cache`
- [ ] **Cache → ESI**: **OFF**.
- [ ] **Page Optimization**:
  - CSS Minify / JS Minify / CSS Combine / JS Combine / Load JS Deferred: **OFF** (theme đã minify + code-split + `defer` bằng Webpack và dùng WOFF2 subset; bật lại ở plugin dễ gây xung đột chunk động).
- [ ] **Image Optimization**: WebP Replacement **OFF** nếu đã dùng tính năng chuyển WebP của theme.
- [ ] **Lưu ý về `TrafficTracker`**: khi bật Page Cache, các request HIT cache không chạy PHP `init` nên `TrafficTracker` chỉ ghi nhận request MISS/động (nếu cần đếm mọi lượt truy cập, dùng Google Analytics/Plausible hoặc xem mục đề xuất beacon REST).
- [ ] **Kiểm tra sau khi bật**: `curl -sI https://lacadev.com/ | grep -i x-litespeed-cache` — lần 2 phải trả `x-litespeed-cache: hit`.

---

## 6. Object Cache (Redis / LSMCD)

- [ ] Bật **Redis** (hoặc **LSMCD** trên hosting LiteSpeed) và kích hoạt Object Cache trong LiteSpeed Cache hoặc plugin Redis Object Cache.
- [ ] Lợi ích trực tiếp với mã nguồn `lacadev`:
  - `PostViewTracker` gom lượt xem và chống đếm lặp trong RAM (`wp_cache_incr` / `wp_cache_add`) thay vì ghi vào bảng `wp_options`.
  - Transient thống kê Dashboard (`laca_dashboard_content_tracker`, `laca_media_stats_cache`, `laca_project_reports_chart_data`, `laca_dashboard_project_charts`) và rate-limit bảo mật đọc từ RAM, giảm tải MySQL rõ rệt.

---

## 7. OPcache & PHP-FPM

- [ ] Cấu hình khuyến nghị trong `php.ini` / `10-opcache.ini`:

```ini
opcache.enable=1
opcache.enable_cli=0
opcache.memory_consumption=256
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=20000
opcache.validate_timestamps=1
opcache.revalidate_freq=60
opcache.save_comments=1
```

- [ ] **Bắt buộc `opcache.save_comments=1`**: Carbon Fields cần đọc docblock comment.
- [ ] **Lưu ý khi deploy bằng FTP/GitHub Actions**: giữ `opcache.validate_timestamps=1` (với `revalidate_freq=60`) để PHP tự nhận file mới sau tối đa 60 giây. Nếu đặt `validate_timestamps=0` trên VPS, bắt buộc reload PHP-FPM hoặc gọi `opcache_reset()` sau mỗi lần deploy.

---

## 8. Tối Ưu Server & `.htaccess` Mẫu (LiteSpeed / Apache)

- [ ] Bật **HTTP/2** (và **HTTP/3 / QUIC** nếu hosting LiteSpeed hỗ trợ).
- [ ] Bật nén **Brotli** (ưu tiên) và **Gzip** cho `text/html`, `text/css`, `application/javascript`, `application/json`, `image/svg+xml`, `font/ttf`, `font/woff2`.
- [ ] Tham khảo khối `.htaccess` mẫu cho cache file tĩnh (đặt ngoài khối `# BEGIN WordPress` — chỉ là mẫu tham khảo, kiểm tra trước khi áp lên hosting):

```apache
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType text/css "access plus 1 year"
    ExpiresByType application/javascript "access plus 1 year"
    ExpiresByType font/ttf "access plus 1 year"
    ExpiresByType font/woff2 "access plus 1 year"
    ExpiresByType image/webp "access plus 1 year"
    ExpiresByType image/avif "access plus 1 year"
    ExpiresByType image/svg+xml "access plus 1 year"
    ExpiresByType image/png "access plus 1 year"
    ExpiresByType image/jpeg "access plus 1 year"
</IfModule>
```

---

## 9. Bảo Mật Hosting

Tham khảo chi tiết tại [`SECURITY-HARDENING-GUIDE.md`](./SECURITY-HARDENING-GUIDE.md). Checklist tối thiểu ở tầng hosting:

- [ ] Chặn truy cập trực tiếp từ web vào thư mục gói cập nhật riêng tư `ABSPATH/theme-updates/private/` (tạo `.htaccess` với `Require all denied` hoặc `Deny from all`).
- [ ] Kiểm tra thư mục `laca-block-library/` có `.htaccess` chặn đọc trực tiếp file nguồn PHP/JSON từ bên ngoài.
- [ ] Tắt **XML-RPC** ở tầng server/WAF (ngoài việc theme đã chặn trong PHP):
  ```apache
  <Files xmlrpc.php>
      Require all denied
  </Files>
  ```
- [ ] Chặn thực thi PHP trong `wp-content/uploads/` (`.htaccess` trong `uploads/`):
  ```apache
  <FilesMatch "\.(php|phtml|phar|php[3-8]|inc|sh|cgi|pl|py)$">
      Require all denied
  </FilesMatch>
  ```
- [ ] Bật chế độ chặn REST công khai trong Laca Security nếu cần (các route `/laca/v1/chatbot`, `/laca/v1/chatbot/*`, `/laca/v1/theme-package/*`, `/laca/v1/view`, `/laca/v1/nonce` đã được whitelist sẵn).

---

## 10. Cấu Hình Riêng Cho Hub (`lacadev.com`)

- [ ] **Kho phát hành parent theme (`theme-updates/`)**:
  - Thư mục trên hosting: `/public_html/theme-updates/` (chứa `manifest.json` và thư mục `private/` chứa file `.zip` đã ký Ed25519).
  - Endpoint phục vụ client: `GET /wp-json/laca/v1/theme-package/{slug}` (`ThemePackageEndpoint.php`).
  - Workflow `.github/workflows/publish-theme-updates.yml` tự build, ký và upload khi push tag `lacadev-client-v<ver>`.
- [ ] **GitHub Actions Secrets bắt buộc trên repo `lacadev`**:
  - Cho `deploy.yml`: `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`, `LACA_DEPLOY_KEY`, `DISCORD_DEPLOY_WEBHOOK`.
  - Cho `publish-theme-updates.yml`: `LACA_RELEASE_SIGNING_KEY` (khoá bí mật Ed25519), `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`.
- [ ] **Thư viện block (`laca-block-library`)**:
  - Kiểm tra thư mục tồn tại và có quyền đọc/ghi cho user web; cấu hình `LACA_BLOCK_LIBRARY_DIR` trong `wp-config.php` nếu đặt ở đường dẫn tuỳ chỉnh.
  - Endpoint catalog: `/wp-json/laca/v1/blocks-catalog`.
- [ ] **Discord Hub & File Integrity Monitor (FIM)**:
  - Nhập Webhook Discord trong **Laca Admin → Discord Hub** (lưu mã hoá qua `WebhookVault`).
  - Lịch quét mặc định `hourly` (đổi được qua filter `laca_fim_scan_schedule`), giám sát cả `vendor/` trong `wp-content/themes|plugins|mu-plugins` và luôn quét file thực thi ở mọi cấp trong `wp-content/uploads/`.
  - **Chuyển tiếp baseline tự động (`Scope::SCOPE_VERSION = 2`)**: khi nâng cấp từ bản từng bỏ qua `vendor/`, lượt quét đầu sẽ tự ghi nhận baseline cho các file dưới `*/vendor/*` trong `CODE_DIRS` mà không gửi cảnh báo spam, đồng thời vẫn cảnh báo bình thường mọi thay đổi ngoài `vendor/` hoặc trong `uploads/`, rồi lưu option `laca_dh_fim_scope_version = 2`.
- [ ] **Kênh thông báo Zalo / Telegram / Slack / Email**:
  - Tham khảo chi tiết cơ chế retry, hạn mức và cấu hình tại [`NOTIFICATION_RELIABILITY_AND_BILLING.md`](./NOTIFICATION_RELIABILITY_AND_BILLING.md).

---

## 11. Kiểm Tra Sau Cài Đặt

- [ ] **Kiểm tra HTTP status & Page Cache header + TTFB**:
  ```bash
  curl -sI -w "TTFB: %{time_starttransfer}s | Total: %{time_total}s\n" https://lacadev.com/ | grep -iE "HTTP/|cache|litespeed|TTFB"
  ```
  - Mục tiêu: `HTTP/2 200`, header `x-litespeed-cache: hit` (hoặc `x-fastcgi-cache: HIT`), **TTFB < 0.2s** khi trúng cache.
- [ ] **Kiểm tra REST API công khai**:
  ```bash
  curl -s -o /dev/null -w "%{http_code}\n" https://lacadev.com/wp-json/laca/v1/nonce
  ```
  - Mục tiêu: trả `200` và không bị cache (`Cache-Control: no-store` / `no-cache`).
- [ ] **Kiểm tra Cron**:
  ```bash
  wp cron event list --fields=hook,recurrence,next_run_relative
  ```
  - Xác nhận đủ các hook `laca_*` và không có job nào quá hạn hàng giờ.
- [ ] **Kiểm tra trong wp-admin**:
  - **Công cụ → Tình trạng website (Site Health)**: không còn lỗi nghiêm trọng (HTTPS, OPcache, Cron, REST API).
  - **Laca Admin → Checklist phát hành**: rà soát toàn bộ mục ưu tiên cao.
  - Mở DevTools Console trên trang chủ, bài viết, dự án, liên hệ và wp-admin: **0 lỗi JS**, không tải `vendor-swiper.js` / `vendor-swal.js` trên trang không dùng.

### Bảng lỗi thường gặp & cách xử lý

| Triệu chứng | Nguyên nhân phổ biến | Cách khắc phục |
| --- | --- | --- |
| Form liên hệ báo lỗi Nonce / 403 sau vài giờ | Page Cache lưu HTML quá 12h hoặc cache luôn `/wp-json/laca/v1/nonce` | Loại trừ `/wp-json/laca/v1/` khỏi cache; đặt TTL Public Cache < 12h. |
| Chatbot báo 401 khi bật "Chặn REST" | Thiếu prefix `/laca/v1/chatbot/` trong whitelist REST | Cập nhật `Security.php` có `/laca/v1/chatbot/` trong `laca_rest_public_route_prefixes`. |
| Lỗi `Call to undefined function sodium_crypto_*` | Hosting chưa bật extension `sodium` | Bật PHP extension `sodium` trong cPanel → Select PHP Version. |
| Carbon Fields không hiển thị field | `opcache.save_comments=0` | Đặt `opcache.save_comments=1` trong `php.ini` và reload PHP. |
| Cron không chạy / lượt xem không cập nhật | Đã đặt `DISABLE_WP_CRON` nhưng chưa tạo System Cron | Tạo cron job 5 phút/lần gọi `wp-cron.php` (Mục 4). |
| Chunk động `vendor-swiper.js` / `vendor-swal.js` 404 | HTML cache cũ hoặc thiếu `themeData.distUrl` | Purge toàn bộ Page Cache và kiểm tra `dist/` đã upload đủ file sau `yarn build:theme`. |

---

## 12. Bảo Trì Định Kỳ

- [ ] **Hàng tuần**:
  - Xem báo cáo **Discord Hub / FIM** (xử lý ngay mọi cảnh báo file thay đổi ngoài luồng).
  - Kiểm tra log PHP (`error.log`) và **Laca Admin → Email Log / Login Log**.
  - Kiểm tra **Quản lý dự án** (uptime, hạn gia hạn tên miền/hosting khách).
- [ ] **Hàng tháng**:
  - Kiểm tra bản backup tự động (database + `wp-content/uploads/` + `theme-updates/private/`) và thử khôi phục định kỳ.
  - Cập nhật WordPress core & plugin trong môi trường staging trước khi đẩy production.
  - Rà soát dung lượng đĩa (Media thư viện, bảng `wp_laca_project_logs` tự dọn sau 180 ngày, `wp_laca_contact_submissions`, `wp_laca_tm_*`).
