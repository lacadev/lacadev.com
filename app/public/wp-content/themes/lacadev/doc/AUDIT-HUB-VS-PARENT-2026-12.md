# Báo cáo Audit Theme Hub (`lacadev` v3.2) vs Parent Theme (`lacadev-client` v3.10.2)

- **Ngày thực hiện:** 2026-12-21
- **Task:** `PARENT-FLEET-SYNC-02` (Phần 4 — chỉ audit, không sửa code)
- **Đối tượng so sánh:**
  - `H = app/public/wp-content/themes/lacadev` (Theme Hub, `Version: 3.2`)
  - `SRC = app/public/wp-content/themes/lacadev-client` (Parent Theme nguồn, `Version: 3.10.2`)
- **Tài liệu tham chiếu kiến trúc:** `CLAUDE.md` (mục Monorepo & "An toàn trên hub"), `doc/TRACKER_HUB_CLIENT_SYNC.md`.

---

## 1. Tổng quan nhanh

| Phạm vi so sánh | Tổng file ở `H` | Tổng file ở `SRC` | File trùng đường dẫn | Giống hệt | Khác nội dung |
| --- | ---: | ---: | ---: | ---: | ---: |
| `app/**/*.php` | 377 | 414 | 336 | 293 | **43** |
| `theme/functions.php` + `theme/setup/**/*.php` | 25 | 19 | 17 | 6 | **11** |
| **Tổng cộng** | **402** | **433** | **353** | **299** | **54** |

### Phân loại 54 file khác nội dung

| Loại | Ý nghĩa | `app/` | `theme/` | Tổng |
| --- | --- | ---: | ---: | ---: |
| **(A)** | Khác có chủ đích vì vai trò Hub (giữ nguyên) | 9 | 3 | **12** |
| **(B)** | Parent đã sửa lỗi / bảo mật / cải tiến mà Hub chưa có | 29 | 5 | **34** |
| **(C)** | Hub có cải tiến mà Parent chưa có | 0 | 1 | **1** |
| **(D)** | Hỗn hợp (vừa có phần chủ đích của Hub, vừa thiếu fix từ Parent) | 5 | 2 | **7** |
| **Tổng** | | **43** | **11** | **54** |

### Các thành phần bảo mật lõi đã xác nhận **GIỐNG HỆT** giữa Hub và Parent
- `app/src/Settings/Security/TrafficMonitor/**` (toàn bộ 10 file — đã có ở Hub từ commit `510cf9a9` ngày `2026-11-18`, khớp 100% với `SRC`).
- `theme/setup/security.php` (khớp 100%).
- `app/src/Helpers/Crypto.php` (AEAD `sodium_crypto_secretbox` v2 — khớp 100%).
- `app/src/Security/RequestSigner.php` (HMAC-SHA256 + chống replay — khớp 100%).
- `app/src/Helpers/ClientIp.php` (khớp 100%).

### Filter bảo mật còn thiếu trên Hub
- `laca_csp_media_src` (trong `SecurityHeaders.php`): **Chưa có ở Hub**.
- `laca_permissions_policy` (trong `SecurityHeaders.php`): **Chưa có ở Hub**.

---

## 2. Bảo mật cần ưu tiên (Loại B/D rủi ro Cao)

Các mục dưới đây đều là lỗ hổng bảo mật, lỗi hỏng đăng nhập/CSP hoặc lỗi hỏng chức năng AI đang tồn tại trên Hub (`H`) dù đã được vá ở Parent (`SRC` 3.10.2):

1. **`app/src/Settings/Security/CustomLoginManager.php` (Loại B — Rủi ro: Cao)**
   - Thiếu kiểm tra `($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'` trước khi redirect chuẩn hoá trailing slash và thiếu `userTrailingslashit($this->slug)` trong `filterLoginUrl()` → form `POST` đăng nhập tới URL thiếu `/` có thể bị redirect thành `GET`, mất `log`/`pwd` khiến đăng nhập thất bại thầm lặng.
   - Thiếu `global $error, $interim_login, $action, $user_login;` trước `require ABSPATH . 'wp-login.php'` → phát sinh Warning/lỗi biến cục bộ trên PHP 8+.
2. **`app/src/Features/ContactForm/ContactFormAjaxHandler.php` (Loại B — Rủi ro: Cao)**
   - Thiếu ô bẫy bot honeypot (`laca_cf_website`) và thiếu giới hạn tần suất theo IP băm SHA-256 (`5 lần / 10 phút / IP`) → form liên hệ trên Hub dễ bị bot spam/flood DB và đốt quota SMTP.
3. **`app/src/Features/LacaSeo/Modules/ImageSeo/ThumbnailOverlay.php` (Loại B — Rủi ro: Cao)**
   - So sánh secret bằng `$secret !== self::getSecret(...)` thay vì `hash_equals()` (nguy cơ timing attack).
   - Không có cache ảnh GD trên đĩa → crawler/bot gọi lặp có thể gây quá tải CPU (DoS nhẹ).
   - Thiếu hỗ trợ `webp` và sai đường dẫn `$themeImgDir` (dùng `get_template_directory()` thay vì `dirname(get_template_directory())`).
4. **`app/src/Settings/LacaTools/Security.php` (Loại B — Rủi ro: Cao)**
   - `disableRestApi()` chặn toàn bộ REST API với người dùng chưa đăng nhập, chưa có `isPublicThemeRoute()` + filter `laca_rest_public_routes`. Nếu admin bật tuỳ chọn chặn REST API trên Hub, không chỉ route theme (`/laca/v1/chatbot`, `/laca/v1/view`, `/laca/v1/nonce`) mà cả các endpoint nhận báo cáo từ fleet (`/laca/v1/tracker/log`, `/lacadev/v1/blocks-catalog`…) có nguy cơ bị trả `401`.
5. **`app/src/Features/FrontendChatbot/FrontendChatbotHandler.php` (Loại B — Rủi ro: Cao nếu bật chatbot)**
   - Đọc thẳng `$_SERVER['HTTP_X_FORWARDED_FOR']` cho rate limit thay vì `ClientIp::get()` → attacker chỉ cần đổi header là vượt rate limit và đốt quota API AI.
   - Câu query SQL chưa có điều kiện `post_password = ''` → có thể hút nội dung bài viết đặt mật khẩu vào prompt AI.
   - Chưa có giới hạn câu gọi AI/ngày (`dailyCapReached()`).
6. **`app/src/Settings/LacaTools/AITranslationHandler.php` (Loại B — Rủi ro: Cao về vận hành)**
   - Vẫn gọi endpoint cũ `v1/models/gemini-1.5-flash` (đã ngừng hỗ trợ), chưa chuyển sang `v1beta` với chuỗi fallback (`ai_gemini_model` → `gemini-flash-latest` → `gemini-2.5-flash`). Tính năng dịch AI / chatbot dùng Gemini trên Hub sẽ lỗi.
7. **`app/src/Features/ExitIntentPopup.php` (Loại D — Rủi ro: Cao khi bật CSP)**
   - Inline `<script>` thiếu `nonce="' . esc_attr(LACA_CSP_NONCE) . '"` nên bị chính sách CSP (`theme/setup/security.php`) chặn thực thi hoàn toàn. (Cùng vấn đề ở `MaintenanceModeManager.php`, mức TB vì chỉ ảnh hưởng nút admin bar.)

*(Ngoài ra có 2 lỗi bảo mật/ổn định mức **TB** nên gộp vá cùng đợt: `SecurityManager.php` đọc sai option `laca_enable_2fa` thay vì `laca_2fa_master_enabled` làm báo sai trạng thái 2FA tổng; và `SvgUploadGuard.php` thiếu nullable `?array $mimes` gây `TypeError` trên PHP 8+.)*

---

## 3. Bảng chi tiết 54 file khác nhau (đọc trực tiếp từ `diff -u`)

### 3.1. 43 file trong `app/`

| # | File | Dòng diff | Loại | Tóm tắt khác biệt | Rủi ro | Đề xuất |
| ---: | --- | ---: | :---: | --- | :---: | --- |
| 1 | `app/helpers/carbon_fields.php` | 8 | (A) | Hub guard chỉ nạp `lacadev-client-child/theme/setup/theme-options.php` khi `get_stylesheet()` là child này. | Thấp | Giữ nguyên (an toàn monorepo) |
| 2 | `app/helpers/functions.php` | 32 | (A) | Parent thêm helper `lacaParentAsset()` cho kiến trúc parent+child; Hub chạy 1 theme độc lập. | Thấp | Giữ nguyên |
| 3 | `app/helpers/template_tags.php` | 9 | (B) | Parent hỗ trợ Polylang (`pll_get_post`) cho Page nội dung Archive CPT; Hub chưa có. | Thấp | Port khi Hub cần đa ngôn ngữ CPT archive |
| 4 | `app/hooks.php` | 121 | (D) | Hub chủ động chặn `ThemeUpdater`/`LacaDevTrackerClient` & boot CRM/PM (`LacaProjectsHub`, `ProjectNotificationHandler`, `MobileStickyCta`); thiếu đăng ký `SubmissionRetention` & `ConfigGuidePage`. | Thấp | Giữ toàn bộ guard Hub; bổ sung `SubmissionRetention` |
| 5 | `app/src/Abstracts/AbstractPostType.php` | 2 | (B) | Chỉ khác comment tên file SCSS (`_admin-custom.scss` vs `_admin-column-style.scss`). | Thấp | Đồng bộ khi tiện |
| 6 | `app/src/Cli/Sync/FilePuller.php` | 2 | (B) | Hub vẫn ghi đường dẫn repo cũ `~/Documents/wordpress/lacadev-client` thay vì đường dẫn monorepo. | Thấp | Cập nhật câu cảnh báo |
| 7 | `app/src/Databases/ContactFormTable.php` | 37 | (B) | Hub thiếu `markAllReadEverywhere()` và `purgeOlderThan()` (xoá submission cũ theo lô chuẩn `prepare()`). | Thấp | Port cùng `SubmissionRetention` |
| 8 | `app/src/Features/ContactForm/ContactFormAjaxHandler.php` | 49 | (B) | Hub thiếu honeypot `laca_cf_website` và rate limit theo IP băm SHA-256 (5 lần/10 phút). | **Cao** | **Ưu tiên port** |
| 9 | `app/src/Features/ContactForm/ContactFormManager.php` | 12 | (B) | Hub thiếu form cấu hình `SubmissionRetention`, tự `markAllRead()` khi mở submissions và sửa comment AI. | Thấp | Port cùng `SubmissionRetention` |
| 10 | `app/src/Features/DiscordHub/Monitors/CronHealthMonitor.php` | 15 | (A) | Hub phát cảnh báo cron trễ qua `NotificationBus::emit(EVENT_CRON_LATE)` thay vì gửi thẳng Discord. | Thấp | Giữ nguyên |
| 11 | `app/src/Features/DynamicCPT/DynamicCptAdminPage.php` | 13 | (B) | Hub thiếu fix redirect về đúng form CPT vừa lưu (`edit => $saved_index`), thiếu hint Polylang & `.laca-page-intro`. | Thấp | Port fix redirect |
| 12 | `app/src/Features/ExitIntentPopup.php` | 15 | (D) | Hub giữ URL menu `admin.php` (đúng Laca Admin), nhưng thiếu `LACA_CSP_NONCE` trên inline `<script>`. | **Cao** | **Bổ sung `LACA_CSP_NONCE`**, giữ URL `admin.php` |
| 13 | `app/src/Features/FrontendChatbot/FrontendChatbotHandler.php` | 891 | (B) | Hub là bản chatbot cũ: rate limit tin `X-Forwarded-For`, không lọc `post_password = ''`, thiếu daily cap, cache, FAQ, Lead, Live Chat, Polylang, i18n JS. | **Cao** | **Vá bảo mật ngay** (hoặc nâng cấp đồng bộ) |
| 14 | `app/src/Features/GoogleServices/EntityStats.php` | 1 | (B) | Parent thêm filter `laca_entity_stats_post_types`. | Thấp | Port khi tiện |
| 15 | `app/src/Features/GoogleServices/GoogleServices.php` | 10 | (A) | Parent dùng `lacaParentAsset()`; Hub nạp trực tiếp `dist/` của Hub. | Thấp | Giữ nguyên |
| 16 | `app/src/Features/LacaSeo/Admin/AdminPage.php` | 83 | (D) | Hub nạp asset từ `dist/` riêng (A); thiếu sắp xếp nav theo luồng thiết lập, nút Cài đặt công cụ và gettext `__()` (B). | Thấp | Port phần nav + i18n, giữ cách nạp asset |
| 17 | `app/src/Features/LacaSeo/Admin/ListScreens/PostList.php` | 48 | (B) | Parent gộp 3 cột SEO thành 1 cột gọn kèm nút "Sửa SEO" mở Quick Edit. | Thấp | Port để đồng nhất UX |
| 18 | `app/src/Features/LacaSeo/Admin/Metabox/PostMetabox.php` | 17 | (A) | Parent dùng `lacaParentAsset()`; Hub nạp trực tiếp `dist/` của Hub. | Thấp | Giữ nguyên |
| 19 | `app/src/Features/LacaSeo/Admin/Metabox/TermMetabox.php` | 17 | (A) | Parent dùng `lacaParentAsset()`; Hub nạp trực tiếp `dist/` của Hub. | Thấp | Giữ nguyên |
| 20 | `app/src/Features/LacaSeo/Admin/views/general.php` | 38 | (B) | Hub dùng chuỗi cứng chưa i18n, chưa gọi `SuperUser::check()`, chưa ẩn tab trùng `redirections`/`404-monitor`. | Thấp | Port cùng UI Laca SEO |
| 21 | `app/src/Features/LacaSeo/Modules/ImageSeo/ThumbnailOverlay.php` | 48 | (B) | Hub so sánh secret bằng `!==` (thay vì `hash_equals()`), sai path `$themeImgDir`, thiếu WebP, không cache GD. | **Cao** | **Ưu tiên port** |
| 22 | `app/src/Features/Performance/CacheCompat.php` | 1 | (B) | Chỉ khác 1 dòng trống cuối file. | Thấp | Bỏ qua |
| 23 | `app/src/Helpers/ThemeOptionsCache.php` | 11 | (B) | Hub thiếu fallback sang `carbon_get_theme_option()` khi snapshot thiếu khoá theo hậu tố ngôn ngữ. | TB | Port fix fallback |
| 24 | `app/src/PostTypes/Concerns/BlockSyncSender.php` | 1049 | (A) | Bản Hub là bản chính thức đầy đủ (`LocalBlockCatalog`, HMAC, approve/reject/rollback, 409 conflict, `SiteHealthChecker`); bản ở Parent là code cũ không dùng. | Thấp | Giữ nguyên bản Hub |
| 25 | `app/src/PostTypes/Concerns/HasEncryption.php` | 4 | (A) | Hub mã hoá thêm 4 key của Project (`_laca_key_tracker/catalog/remote/portal`). | Thấp | Giữ nguyên |
| 26 | `app/src/Settings/AdminSettings.php` | 189 | (D) | Hub giữ cấu hình Block Catalog nội bộ + `laca_allow_legacy_auth` (A); chưa tách `SuperUserVisibility` (vẫn dùng raw SQL `pre_user_query`), chưa tách trang SMTP/Login/AI (`ai_gemini_model`, Kira AI) (B). | TB | Giữ phần Hub; port `SuperUserVisibility` + tách/bổ sung ô `ai_gemini_model` |
| 27 | `app/src/Settings/EmailLog/EmailLogManager.php` | 10 | (D) | Hub dùng `admin.php` đúng menu Laca Admin (A); khác markup `.laca-page-intro` (B). | Thấp | Giữ `admin.php` |
| 28 | `app/src/Settings/LacaAdmin/GoogleServicesPage.php` | 27 | (A) | Parent dùng `lacaParentAsset()`; Hub nạp trực tiếp `dist/` của Hub. | Thấp | Giữ nguyên |
| 29 | `app/src/Settings/LacaAdmin/LacaAdminMenuOrganizer.php` | 104 | (B) | Parent tái cấu trúc 7 nhóm menu theo tác vụ, thêm `laca-guide`/`laca-smtp`/`laca-login-page`/`laca-ai` và i18n `__()`. | Thấp | Port đồng bộ nếu tách trang `AdminSettings` |
| 30 | `app/src/Settings/LacaAdmin/LacaAdminTabBar.php` | 31 | (B) | Parent tách tab `email`, thêm `laca-block-catalog-source` vào nhóm `sync` và `laca-post-audio` vào `marketing`. | Thấp | Port phần `email` & `sync` nếu tách trang |
| 31 | `app/src/Settings/LacaAdmin/LacaDashboard.php` | 10 | (B) | Parent thêm hook `laca_dashboard_after_hero` và trỏ KPI email sang `laca-smtp`. | Thấp | Port cùng `ReleaseChecklist` |
| 32 | `app/src/Settings/LacaAdmin/ReleaseChecklist.php` | 21 | (B) | Parent chuyển Checklist sang `laca-dashboard` (trong khung hero) thay vì `all_admin_notices` ở `laca-admin`. | Thấp | Port cùng `LacaDashboard` |
| 33 | `app/src/Settings/LacaTools/AITranslationHandler.php` | 387 | (B) | Hub còn gọi `v1/models/gemini-1.5-flash` (đã ngừng), thiếu `v1beta` fallback, Kira AI, `setJsonMode()`, `setTemperature()`, `getLastUsage()`. | **Cao** | **Ưu tiên port** |
| 34 | `app/src/Settings/LacaTools/AITranslationParser.php` | 2 | (B) | Hub thiếu `'months'` trong `$nonTranslatableKeys` (fix 3.10.2). | Thấp | Port 1 dòng cùng `AITranslationHandler` |
| 35 | `app/src/Settings/LacaTools/Management/ConfigPage.php` | 52 | (B) | Hub gắn class `laca-checkbox` lên `<label>` thay vì `<input>` (lỗi hiển thị checkbox). | Thấp | Port fix markup |
| 36 | `app/src/Settings/LacaTools/Management/SiteConfig/ConfigRegistry.php` | 2 | (B) | Parent đăng ký thêm `carbon_fields_container_ai_api_key` vào `SECTION_THEME_OPTIONS`. | Thấp | Port nếu tách trang `laca-ai` |
| 37 | `app/src/Settings/LacaTools/Security.php` | 33 | (B) | Hub thiếu `isPublicThemeRoute()` trong `disableRestApi()` → bật chặn REST có thể chặn luôn endpoint công khai & endpoint Hub nhận từ fleet. | **Cao** | **Ưu tiên port + whitelist route Hub** |
| 38 | `app/src/Settings/LoginLog/LoginLogManager.php` | 8 | (B) | Khác markup tiêu đề & `.laca-page-intro`. | Thấp | Port khi đồng bộ UI |
| 39 | `app/src/Settings/MaintenanceModeManager.php` | 30 | (B) | Hub thiếu `LACA_CSP_NONCE` cho inline `<script>` ở admin bar và còn gắn inline style vào `admin_head`. | TB | Port `LACA_CSP_NONCE` |
| 40 | `app/src/Settings/Security/CustomLoginManager.php` | 10 | (B) | Hub thiếu guard `GET` cho redirect trailing slash, thiếu `global` biến `wp-login.php`, và thiếu `userTrailingslashit()` trong `filterLoginUrl()`. | **Cao** | **Ưu tiên port ngay** |
| 41 | `app/src/Settings/Security/SecurityHeaders.php` | 27 | (B) | Hub thiếu filter `laca_csp_media_src` và `laca_permissions_policy`. | Thấp | Port để đồng bộ header filters |
| 42 | `app/src/Settings/Security/SecurityManager.php` | 2 | (B) | Hub đọc sai option `laca_enable_2fa` thay vì `laca_2fa_master_enabled` ở tab Đăng nhập. | TB | **Port fix 1 dòng** |
| 43 | `app/src/Settings/Security/SvgUploadGuard.php` | 4 | (B) | Tham số `$mimes` chưa nullable (`?array $mimes`) → có thể gây `TypeError` trên PHP 8+. | TB | **Port fix 1 dòng** |

### 3.2. 11 file trong `theme/functions.php` và `theme/setup/*.php`

| # | File | Dòng diff | Loại | Tóm tắt khác biệt | Rủi ro | Đề xuất |
| ---: | --- | ---: | :---: | --- | :---: | --- |
| 44 | `theme/functions.php` | 147 | (D) | Hub khởi tạo CPT `service`/`project`/`template`, `DbVersionManager`, Material Symbols, `AssetHandles::THEME_JS` (A); thiếu `is_dir()` guard khi quét folder và vẫn đặt filter `lacadev_is_super_user` tại đây (B). | Thấp | Giữ phần riêng Hub; thêm `is_dir()` guard |
| 45 | `theme/setup/admin-ui.php` | 12 | (A) | Hub giữ `admin_footer_text` credit LacaDev (Parent bỏ trên site khách). | Thấp | Giữ nguyên |
| 46 | `theme/setup/assets.php` | 159 | (A) | Parent chuyển sang `lacaParentAsset()`; Hub nạp trực tiếp từ `dist/` của Hub. | Thấp | Giữ nguyên |
| 47 | `theme/setup/category_meta.php` | 11 | (B) | Chỉ khác HTML mô tả Carbon Fields. | Thấp | Bỏ qua |
| 48 | `theme/setup/gutenberg-blocks.php` | 922 | (D) | Hub không cần đăng ký synced blocks của child (A); nhưng bị **sai đường dẫn** `get_template_directory() . '/block-gutenberg/...'` trong `lacadev_register_rank_math_block_aliases()` (phải là `APP_DIR`) và thiếu `lacadev_get_translatable_block_attrs()` (B). | TB | **Sửa đường dẫn `APP_DIR`** cho alias Rank Math; cân nhắc port `lacadev_get_translatable_block_attrs()` |
| 49 | `theme/setup/image-optimization.php` | 14 | (B) | Hub ghi đè vô điều kiện `$attr['sizes']`, làm mất `sizes="auto"` (WP 6.7+) và `sizes` tuỳ chỉnh. | Thấp | Port fix `sizes` |
| 50 | `theme/setup/menus.php` | 35 | (B) | Parent chuẩn hoá đầy đủ `current_page_*` / `current-menu-*` về `actived-menu`. | Thấp | Port cùng `Laca_Menu_Walker.php` |
| 51 | `theme/setup/pwa.php` | 4 | (C) | Hub dùng `lacaResourceUrl('images/favicon/android-icon-192x192.png')` đúng cấu trúc; Parent dùng `get_template_directory_uri() . '/dist/images/icon-192.png'` (sai cấp thư mục `/theme/dist/...`). | Thấp | Giữ bản Hub; mở task sửa lại ở Parent |
| 52 | `theme/setup/theme-options.php` | 127 | (A) | Hub là theme đơn nên giữ container `Laca Theme` tại đây (Parent để trống vì chuyển sang child). Lưu ý tab `AI Translation` bên trong vẫn chỉ có 5 provider cũ và ghi `Gemini 1.5`. | Thấp | Giữ cấu trúc file; đồng bộ tab AI (hoặc dời sang `laca-ai`) khi nâng cấp AI |
| 53 | `theme/setup/users/auth.php` | 2 | (B) | Parent thêm `width="20" height="20" aria-hidden="true" focusable="false"` cho SVG nút Google Login. | Thấp | Port 1 dòng |
| 54 | `theme/setup/walkers/Laca_Menu_Walker.php` | 46 | (B) | Parent bổ sung đầy đủ marker `current_page_*` và kiểm tra `has-children` chuẩn hơn. | Thấp | Port cùng `menus.php` |

---

## 4. Tính năng Parent có, Hub không có (78 file chỉ có trong `SRC/app/`)

| Nhóm tính năng | Số file | Hub có cần không? | Lý do |
| --- | ---: | :---: | --- |
| `Features/Shop/**` (WooCommerce automation) | 48 | **Không** | Hub (`lacadev.com`) không chạy WooCommerce bán hàng; chỉ dành cho site khách thương mại điện tử. |
| `Features/PostAudio/**` (TTS đọc bài viết) | 7 | **Tuỳ chọn (chưa cần)** | Tính năng nội dung/blog; chỉ port nếu blog `lacadev.com` muốn có trình nghe bài viết. |
| `Settings/ThemeUpdater`, `ThemeSnapshot`, `Security/ReleaseVerifier`, `Settings/ChildBuildNotice`, `Cli/LacaThemeCommand` | 5 | **Tuyệt đối không** | Vai trò client nhận update parent theme; Hub là nơi **phát hành** gói update (theo `CLAUDE.md` phải chặn `ThemeUpdater` trên Hub). |
| `Settings/BlockSyncReceiver`, `BlockCatalogProvider`, `BlockMarketplace`, `BlockAutoloader`, `Widgets/BlockSyncWidget` | 5 | **Không** | Phía client nhận block; Hub đóng vai trò gửi qua `BlockSyncSender` + `LocalBlockCatalog` + `BlockCatalogHub`. |
| `Settings/LacaDevTrackerClient` | 1 | **Tuyệt đối không** | Hub là nơi nhận tracker log (`TrackerEndpointHandler`), không tự gửi về chính mình. |
| `Features/ClientSupport/ClientSupportManager` | 1 | **Không** | Form gửi yêu cầu hỗ trợ từ site khách về Hub. |
| `Security/ClientRoleManager` | 1 | **Không** | Tạo role rút gọn cho khách hàng trên site khách; Hub là hệ thống nội bộ quản lý dự án. |
| `Settings/FakerData`, `Settings/LayoutModeMeta` | 2 | **Không** | Công cụ dev/layout riêng của bộ client. |
| `Features/ContactForm/SubmissionRetention` | 1 | **Nên có** | Tự dọn submission form liên hệ cũ (mặc định 90 ngày) giữ DB Hub gọn. |
| `Settings/SuperUser` + `Settings/Security/SuperUserVisibility` | 2 | **Nên có** | Tách logic ẩn Super User khỏi `AdminSettings.php` (bỏ raw SQL `pre_user_query` dễ bị Imunify360 báo nhầm backdoor). |
| `Settings/LacaAdmin/ConfigGuidePage` | 1 | **Tuỳ chọn** | Trang hướng dẫn cấu hình chung Laca Admin + Laca SEO; hữu ích nếu muốn đồng nhất admin UX. |
| `Features/FrontendChatbot/Chatbot{Faq,Lead,Live,Log}` | 4 | **Chỉ cần nếu bật Chatbot** | Nâng cấp đầy đủ cho chatbot (FAQ, thu lead, live chat Telegram, nhật ký + báo cáo). Nếu Hub không bật chatbot thì chỉ cần vá lỗi bảo mật ở `FrontendChatbotHandler.php`. |
| *(Đã có trên Hub)* `Settings/Security/TrafficMonitor/**` | 10 *(trùng 100%)* | **Đã có** | Đã tích hợp ở Hub qua commit `510cf9a9` (2026-11-18), mã nguồn khớp 100% với `SRC` 3.10.2. |

---

## 5. Đề xuất task tiếp theo (theo thứ tự ưu tiên)

### Task 1 (P0 — Bảo mật & Ổn định lõi trên Hub)
- **Mục tiêu:** Vá toàn bộ mục loại (B) rủi ro Cao và lỗi PHP 8 / 2FA trên Hub.
- **File liên quan (trong `themes/lacadev/`):**
  - `app/src/Settings/Security/CustomLoginManager.php`
  - `app/src/Features/ContactForm/ContactFormAjaxHandler.php`
  - `app/src/Features/LacaSeo/Modules/ImageSeo/ThumbnailOverlay.php`
  - `app/src/Settings/LacaTools/Security.php` *(nhớ thêm whitelist route Hub: `/laca/v1/tracker/log`, `/lacadev/v1/blocks-catalog`…)*
  - `app/src/Settings/Security/SecurityManager.php` (`laca_2fa_master_enabled`)
  - `app/src/Settings/Security/SvgUploadGuard.php` (`?array $mimes`)
  - `app/src/Features/ExitIntentPopup.php` + `app/src/Settings/MaintenanceModeManager.php` (`LACA_CSP_NONCE`)
  - `app/src/Settings/Security/SecurityHeaders.php` (`laca_csp_media_src`, `laca_permissions_policy`)
- **Cách kiểm:** `php -l` toàn bộ file sửa; test đăng nhập qua Custom Login URL (không trailing slash); test gửi form liên hệ với honeypot & quá 5 lần/10 phút → 429; test mở trang chủ khi bật CSP (không lỗi console CSP); test `POST /wp-json/laca/v1/tracker/log` khi bật tuỳ chọn chặn REST API; kiểm tra tab Bảo mật › Đăng nhập hiển thị đúng trạng thái 2FA.

### Task 2 (P1 — Sửa AI Gemini v1beta & Vá bảo mật Chatbot trên Hub)
- **Mục tiêu:** Đưa AI trên Hub về model Gemini còn hoạt động (`v1beta` + fallback) và khoá lỗ hổng rate-limit/`post_password` của Chatbot.
- **File liên quan (trong `themes/lacadev/`):**
  - `app/src/Settings/LacaTools/AITranslationHandler.php`
  - `app/src/Settings/LacaTools/AITranslationParser.php` (`'months'`)
  - `theme/setup/theme-options.php` (bổ sung `ai_gemini_model` & Kira AI, hoặc dời sang `AdminSettings.php` trang `laca-ai`)
  - `app/src/Features/FrontendChatbot/FrontendChatbotHandler.php` (dùng `ClientIp::get()`, thêm `AND post_password = ''`, thêm daily cap; tuỳ chọn port kèm `Chatbot{Faq,Lead,Live,Log}`)
- **Cách kiểm:** `php -l`; test gọi AI dịch thuật với Gemini API key trên local; test gửi request tới `/wp-json/laca/v1/chatbot` với header `X-Forwarded-For` giả để xác nhận rate limit vẫn tính theo `ClientIp::get()`.

### Task 3 (P2 — Tách `SuperUserVisibility`, `SubmissionRetention` & sửa bug nhỏ trên Hub)
- **Mục tiêu:** Loại bỏ raw SQL `pre_user_query` khỏi `AdminSettings.php`, thêm tự dọn submission form cũ, sửa bug đường dẫn Rank Math alias & fallback `ThemeOptionsCache`.
- **File liên quan (trong `themes/lacadev/`):**
  - Thêm mới từ `SRC`: `app/src/Settings/SuperUser.php`, `app/src/Settings/Security/SuperUserVisibility.php`, `app/src/Features/ContactForm/SubmissionRetention.php`
  - Sửa: `app/src/Settings/AdminSettings.php`, `app/hooks.php`, `app/src/Databases/ContactFormTable.php`, `app/src/Features/ContactForm/ContactFormManager.php`, `app/src/Helpers/ThemeOptionsCache.php`, `theme/setup/gutenberg-blocks.php` (sửa `get_template_directory()` → `APP_DIR` trong `lacadev_register_rank_math_block_aliases()`), `theme/setup/image-optimization.php`, `theme/setup/users/auth.php`, `app/src/Cli/Sync/FilePuller.php`, `app/src/Settings/LacaTools/Management/ConfigPage.php`.
- **Cách kiểm:** `php -l`; kiểm tra danh sách Users trên wp-admin bằng tài khoản admin thường (không thấy Super User) và tài khoản `lacadev` (vẫn thấy đủ); kiểm tra cron `laca_cf_retention_purge` và form cấu hình retention trong Contact Forms; kiểm tra `sizes="auto"` trên ảnh lazy trang chủ.

### Task 4 (P3 — Dọn ngược về Parent `lacadev-client`)
- **Mục tiêu:** Xử lý 2 điểm phát hiện ngược từ Hub sang Parent:
  1. Sửa `SRC/theme/setup/pwa.php` dùng `lacaResourceUrl('images/favicon/android-icon-192x192.png')` (hoặc đường dẫn đúng `lacaDistUrl(...)`) thay cho `get_template_directory_uri() . '/dist/images/icon-192.png'` bị sai cấp `/theme/dist/...`.
  2. (Tuỳ chọn) Gỡ file chết `SRC/app/src/PostTypes/Concerns/BlockSyncSender.php` khỏi Parent (không có CPT `project` trên client).
- **Cách kiểm:** Kiểm tra `/manifest.json` (hoặc thẻ `<link rel="apple-touch-icon">`) trên site client trả HTTP 200; `php -l` + `verify-fleet.sh`.
