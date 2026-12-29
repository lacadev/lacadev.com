# Hướng dẫn cài đặt Media Offload lên Cloudflare R2 & CDN

Tài liệu này hướng dẫn từng bước từ đầu để bật tính năng **Media Offload** trên theme `lacadev-client` và `lacadev`: tự động đẩy ảnh/video lên **Cloudflare R2**, phát qua custom domain CDN (ví dụ `https://media.example.com`) và tuỳ chọn xoá bản trên hosting.

> **Nguyên tắc an toàn:** Mỗi tệp Media tự lưu vị trí của nó trong post meta `_laca_offload`. Tệp đã lên R2 sẽ phát từ CDN; tệp chưa lên R2 vẫn phát từ hosting. Bật, tắt, chạm hạn mức hay đổi cấu hình đều không làm hỏng ảnh cũ.

---

## 0. Chuẩn bị trước khi làm

1. **Tài khoản Cloudflare** (đăng ký miễn phí tại <https://dash.cloudflare.com/sign-up>).
2. **Domain của site đã trỏ DNS về Cloudflare** (chuyển nameserver về Cloudflare theo hướng dẫn: <https://developers.cloudflare.com/fundamentals/manage-domains/add-site/>).
   - Đây là **điều kiện bắt buộc** để gắn custom domain cho bucket R2.
   - Domain thử nghiệm `*.r2.dev` chỉ dùng để dev, bị giới hạn tốc độ và không nên dùng cho production.
3. **Phương thức thanh toán trên Cloudflare**: Cloudflare có thể yêu cầu gắn thẻ thanh toán để kích hoạt dịch vụ R2, kể cả khi bạn chỉ dùng hoàn toàn trong hạn mức miễn phí hàng tháng (**10 GB lưu trữ**, **1 triệu Class A**, **10 triệu Class B**, **0 phí egress**). Xem bảng giá chính thức: <https://developers.cloudflare.com/r2/pricing/>.

---

## 1. Tạo bucket R2

1. Mở trang tổng quan R2 trên Cloudflare Dashboard: <https://dash.cloudflare.com/?to=/:account/r2/overview>.
2. Chọn **Create bucket** (tài liệu chính thức: <https://developers.cloudflare.com/r2/buckets/create-buckets/>):
   - **Bucket name**: đặt tên theo website (hoặc tên chung nếu nhiều site dùng chung 1 bucket, mỗi site có `prefix` riêng).
   - **Location**: chọn **Automatic**.
   - **Default Storage Class**: chọn **Standard** *(gói miễn phí 10 GB chỉ áp dụng cho Standard)*.
3. Nhấn **Create bucket**.

---

## 2. Gắn Custom Domain `media.<domain>` cho bucket

1. Mở bucket vừa tạo → tab **Settings** → mục **Public access** → **Custom Domains** → chọn **Connect Domain**.
2. Nhập subdomain dạng `media.<domain>` (ví dụ `media.lacadev.com`).
3. Cloudflare tự tạo bản ghi DNS và cấp chứng chỉ SSL. Chờ trạng thái chuyển sang **Active** (thường 1–5 phút).
4. Xem thêm tài liệu: <https://developers.cloudflare.com/r2/buckets/public-buckets/#custom-domains>.

---

## 3. Tạo API Token R2

1. Mở trang quản lý API Token của R2: <https://dash.cloudflare.com/?to=/:account/r2/api-tokens>.
2. Nhấn **Create API Token** (tài liệu: <https://developers.cloudflare.com/r2/api/tokens/>):
   - **Permissions**: chọn **Object Read & Write**.
   - **Specify bucket(s)**: chọn **Apply to specific buckets only** và chỉ chọn đúng bucket vừa tạo.
3. Sau khi tạo xong, ghi lại ngay 3 giá trị (chỉ hiện 1 lần):
   - **Account ID** (xem trên URL Dashboard hoặc cột phải trang R2 Overview).
   - **Access Key ID**.
   - **Secret Access Key**.

---

## 4. (Tuỳ chọn) Cấu hình CORS

Chỉ cần làm nếu bạn nhúng video, font hoặc tải tệp từ `media.<domain>` bằng JavaScript/Canvas từ một domain khác.

1. Mở bucket → **Settings** → **CORS Policy** → **Add CORS policy**.
2. Tham khảo mẫu JSON chính thức tại: <https://developers.cloudflare.com/r2/buckets/cors/>.

---

## 5. (Tuỳ chọn) Tạo Cache Rule trên Cloudflare

Theme đã gửi sẵn header `Cache-Control: public, max-age=31536000, immutable` cho mọi tệp đẩy lên R2. Bạn có thể tạo thêm **Cache Rule** cho hostname `media.<domain>` để đặt Edge TTL dài tại Cloudflare Edge:

- Tài liệu hướng dẫn: <https://developers.cloudflare.com/cache/how-to/cache-rules/>.

---

## 6. Nhập thông tin kết nối Cloudflare R2

Bạn có thể cấu hình 5 thông tin kết nối R2 theo **Cách A** (nhập trực tiếp trong trang admin, khuyên dùng cho mọi site) hoặc **Cách B** (khai báo hằng số trong `wp-config.php` / mu-plugin). **Hằng số luôn có độ ưu tiên cao hơn** giá trị nhập trong trang admin.

### Cách A — Nhập trong trang admin (khuyên dùng)

1. Mở trực tiếp trang **Media Offload** trong quản trị WordPress:
   `https://<domain>/wp-admin/admin.php?page=laca-media-offload`
   *(Menu: **Laca Admin → Media Offload**).*
2. Trên trang này cũng có sẵn mục **Hướng dẫn kết nối Cloudflare R2 từng bước** kèm đầy đủ đường dẫn Cloudflare và mẫu JSON CORS khớp với tên miền hiện tại:
   - Tạo tài khoản Cloudflare: <https://dash.cloudflare.com/sign-up>
   - Đưa tên miền về Cloudflare: <https://developers.cloudflare.com/fundamentals/manage-domains/add-site/>
   - Bật R2 & bảng giá: <https://dash.cloudflare.com/?to=/:account/r2/overview> · <https://developers.cloudflare.com/r2/pricing/>
   - Tạo bucket: <https://developers.cloudflare.com/r2/buckets/create-buckets/>
   - Gắn Custom Domain `media.<domain>`: <https://developers.cloudflare.com/r2/buckets/public-buckets/#custom-domains>
   - Lấy Account ID tại R2 Overview: <https://dash.cloudflare.com/?to=/:account/r2/overview>
   - Tạo API Token (Object Read & Write, giới hạn đúng bucket, TTL Forever): <https://dash.cloudflare.com/?to=/:account/r2/api-tokens> · <https://developers.cloudflare.com/r2/api/tokens/>
   - Cấu hình CORS cho bucket: <https://developers.cloudflare.com/r2/buckets/cors/>
   - Tạo Cache Rule cho tên miền `media.<domain>`: <https://developers.cloudflare.com/cache/how-to/cache-rules/>
3. Dán 5 giá trị vào khối **Kết nối Cloudflare R2** ở đầu trang (`Account ID`, `Access Key ID`, `Secret Access Key`, `Bucket`, `Public URL`) rồi nhấn **Lưu thông tin kết nối**.
4. Nhấn **Kiểm tra kết nối**, sau đó bật **Media Offload** ở phần cài đặt bên dưới và chạy **Đẩy file cũ lên R2** (hoặc `wp laca-media push`).

> **Cơ chế mã hoá & bảo mật (chỉ ghi):**
> - Dữ liệu được lưu vào option `laca_media_offload_secret_keys` (`autoload = no`). Riêng `Secret Access Key` được mã hoá AEAD bằng `App\Helpers\Crypto::encryptTagged()` (định dạng `laca:v2:...`, khoá lấy từ hằng số `LACA_CRYPTO_KEY` nếu có, hoặc dẫn xuất HKDF từ `AUTH_KEY` + `SECURE_AUTH_SALT` trong `wp-config.php`).
> - Giao diện **chỉ ghi**: sau khi lưu, ô `Secret Access Key` luôn trống (không in thuộc tính `value`), chỉ hiển thị 4 ký tự cuối trong placeholder để đối chiếu. Để trống khi lưu lại sẽ giữ nguyên Secret hiện tại; dùng ô **Xoá khoá đã lưu** nếu muốn xoá toàn bộ option.
> - Option này nằm trong danh sách cấm xuất/nhập tuyệt đối (`ConfigRegistry::NEVER_ALLOWED_EXACT`, `ConfigExportImport::SECRET_BLOCKLIST`) kể cả khi xuất kèm secret, và được ẩn giá trị (`***`) trong `ConfigChangeLog`.
> - **Cảnh báo đổi salt:** Nếu đổi `AUTH_KEY` / `SECURE_AUTH_SALT` hoặc `LACA_CRYPTO_KEY` trong `wp-config.php` (hoặc chuyển sang site mới với bộ salt khác), hệ thống sẽ không giải mã được Secret đã lưu và hiện cảnh báo đỏ — chỉ cần nhập lại **Secret Access Key** rồi nhấn **Lưu thông tin kết nối**.

### Cách B — `wp-config.php` hoặc mu-plugin (ưu tiên cao hơn)

Phù hợp cho môi trường triển khai bằng CI/CD, hạ tầng quản lý secret theo file hoặc khi muốn khoá cấu hình không cho sửa từ giao diện admin.

Thêm 5 hằng số sau vào tệp `wp-config.php` (**phía trên** dòng `/* That's all, stop editing! Happy publishing. */`) HOẶC tạo tệp `wp-content/mu-plugins/laca-r2.php`:

```php
define('LACA_R2_ACCOUNT_ID', 'your_cloudflare_account_id');
define('LACA_R2_ACCESS_KEY_ID', 'your_r2_access_key_id');
define('LACA_R2_SECRET_ACCESS_KEY', 'your_r2_secret_access_key');
define('LACA_R2_BUCKET', 'ten-bucket');
define('LACA_R2_PUBLIC_URL', 'https://media.example.com'); // không có dấu / ở cuối
```

> **Bảo mật & ưu tiên:**
> - **Tuyệt đối không commit** `wp-config.php` hoặc `wp-content/mu-plugins/laca-r2.php` chứa khoá thật lên Git.
> - Hằng số nào được khai báo khác rỗng sẽ **tự động ghi đè** giá trị nhập trong admin (ô tương ứng trên trang cài đặt sẽ bị khoá và ghi rõ đang dùng hằng số).
> - **Cảnh báo quan trọng:** **Không xoá hoặc đổi 5 hằng số `LACA_R2_*` (hoặc xoá khoá đã lưu) khi vẫn còn tệp đã xoá bản trên hosting (`local_deleted`)** — mọi ảnh chỉ còn nằm trên R2 sẽ bị vỡ ngay lập tức. Hãy chạy **Kéo file về hosting** (`wp laca-media pull`) trước khi gỡ thông tin kết nối.

---

## 7. Bật module trong Laca Admin

1. Truy cập trang cài đặt Media Offload trong quản trị WordPress:
   `https://<domain>/wp-admin/admin.php?page=laca-media-offload`
   *(Menu: **Laca Admin → Media Offload**)*.
2. Nhấn nút **Kiểm tra kết nối**. Hệ thống sẽ thử `PUT → HEAD → DELETE` tệp `{prefix}/.laca-healthcheck.txt` để xác nhận đủ quyền đọc/ghi/xoá.
3. Kiểm tra **Prefix** (mặc định tự sinh từ tên miền, giúp nhiều site dùng chung 1 bucket mà không đè tệp), chọn nhóm tệp cần đẩy (`Ảnh`, `Video ngắn`, tuỳ chọn `PDF`).
4. Đánh dấu **Bật Media Offload** → nhấn **Lưu cài đặt**.

Từ lúc này, mọi tệp mới upload vào Media (sau khi bộ tối ưu WebP chạy ở priority 10) sẽ tự động đẩy lên R2 ở priority 20.

---

## 8. Đẩy ảnh cũ lên R2 và xác minh

1. **Qua giao diện admin**: nhấn nút **Đẩy file cũ lên R2** (chạy theo lô 20 tệp/lượt, có thể nhấn **Dừng** bất cứ lúc nào).
2. **Qua WP-CLI** (khuyên dùng cho thư viện có hàng trăm/nghìn ảnh):
   ```bash
   wp laca-media status
   wp laca-media push
   wp laca-media verify
   ```
3. Đảm bảo `wp laca-media verify` báo sạch (0 tệp thiếu hoặc lệch dung lượng) rồi kiểm tra hiển thị ngoài trang.

---

## 9. Tuỳ chọn "Xoá bản trên hosting"

- Khi bật **Xoá bản trên hosting**, theme CHỈ xoá tệp cục bộ **sau khi** gọi `HEAD` lên R2 trả về `HTTP 200` và đúng chính xác kích thước byte.
- **Cảnh báo:** Khi đã xoá bản cục bộ, bản sao duy nhất của tệp nằm trên R2. **Chỉ nên bật sau khi đã chạy `wp laca-media verify` sạch và có bản sao lưu đầy đủ.**

---

## 10. Quản lý hạn mức 10 GB miễn phí

- Cloudflare R2 **không tự chặn** khi vượt 10 GB miễn phí — phần vượt sẽ tính **$0,015/GB/tháng**.
- Theme đặt sẵn ngưỡng an toàn mặc định **`9,5 GB`** và chế độ **`Lưu tệp mới ở hosting`** (`on_quota = 'local'`):
  - Khi tổng dung lượng đẩy lên chạm 9,5 GB, tệp mới sẽ tự động lưu lại trên hosting (không phát sinh phí), ảnh cũ trên R2 vẫn chạy bình thường, đồng thời gửi 1 email + hiện thông báo cho admin (chống gửi lặp 7 ngày).
  - Nếu muốn tiếp tục đẩy lên R2 và chấp nhận phí vượt 10 GB, chuyển mục **Khi chạm hạn mức** sang **Tiếp tục đẩy lên R2** (`continue`) hoặc nâng ngưỡng `quota_gb`.
- Xem dung lượng thực tế tính phí trực tiếp tại Cloudflare Dashboard → **R2 Overview**: <https://dash.cloudflare.com/?to=/:account/r2/overview>.

---

## 11. Lưu ý khi dùng Video

- **Video dài / nặng (> 50 MB)**: theme chủ động **không đẩy** video lớn hơn 50 MB lên R2 (giữ an toàn ở hosting và hiện gợi ý trong admin). Hãy tải video lên YouTube và nhúng qua `youtube-nocookie.com`.
- **Clip ngắn minh hoạ**: nên nén H.264 hoặc WebM dưới khoảng **5 MB** rồi mới upload để R2 phục vụ nhanh và nhẹ.
- **Điều khoản dịch vụ Cloudflare**: không sử dụng cache CDN thông thường của Cloudflare để phát trực tuyến video dung lượng lớn sai mục đích — đọc điều khoản tại <https://www.cloudflare.com/service-specific-terms-application-services/>.

---

## 12. Gỡ, tắt module hoặc chuyển hosting / đổi domain

1. **Nếu chưa từng bật "Xoá bản trên hosting"**: chỉ cần bỏ chọn **Bật Media Offload** → **Lưu cài đặt**. Mọi URL sẽ quay về hosting ngay lập tức mà không cần sửa database.
2. **Nếu đã bật "Xoá bản trên hosting"**:
   - Trang cài đặt sẽ **chặn tắt** để tránh vỡ ảnh.
   - **Không xoá/đổi 5 hằng số `LACA_R2_*` trong `wp-config.php` khi còn tệp đã xoá bản local** (nếu lỡ xoá hằng số, WordPress sẽ hiện cảnh báo lỗi đỏ ở đầu trang quản trị về số tệp đang bị vỡ).
   - Chạy **Kéo file về hosting & xoá bản trên R2** (hoặc `wp laca-media pull`): hệ thống sẽ tải lại toàn bộ bản đã xoá từ `LACA_R2_PUBLIC_URL` về đúng thư mục `uploads/YYYY/MM/`, kiểm tra đúng kích thước từng tệp, sau đó tự động `DELETE` bản trên R2 (nếu lỗi xoá thì đưa vào hàng đợi `laca_media_offload_orphans` để cron dọn tiếp), trừ bộ đếm dung lượng và gỡ meta `_laca_offload`.
   - Sau khi kéo xong mới bỏ chọn **Bật Media Offload** và lưu lại.
3. **Dọn bucket R2**: sau khi kéo về xong, các đối tượng đã được tự động xoá khỏi R2 (trường hợp lỗi mạng sẽ được cron `laca_media_offload_cleanup_orphans` dọn lại). Nếu muốn xoá hẳn bucket hoặc tệp còn sót, kiểm tra trên Cloudflare Dashboard → R2.
4. **Sao lưu**: luôn sao lưu `wp-content/uploads/` (hoặc đồng bộ bucket R2 bằng `rclone`) định kỳ.
5. **Chuyển site sang domain mới**: cập nhật `LACA_R2_PUBLIC_URL` trong `wp-config.php` (gắn custom domain mới vào cùng bucket). Nếu giữ nguyên `prefix`, mọi ảnh cũ tự đổi sang domain CDN mới ngay lập tức.

---

## 13. Xử lý sự cố thường gặp

| Triệu chứng | Nguyên nhân thường gặp | Cách xử lý |
| --- | --- | --- |
| **Không giải mã được Secret** (thông báo đỏ trên trang Media Offload) | `AUTH_KEY` / `SECURE_AUTH_SALT` hoặc `LACA_CRYPTO_KEY` trong `wp-config.php` đã thay đổi (hoặc chuyển sang môi trường có salt khác) | Vào **Laca Admin → Media Offload**, nhập lại **Secret Access Key** rồi bấm **Lưu thông tin kết nối** (hoặc khai báo hằng số `LACA_R2_SECRET_ACCESS_KEY`) |
| Lỗi **HTTP 403 `SignatureDoesNotMatch`** khi test hoặc đẩy tệp | Sai `Account ID` / `Access Key ID` / `Secret Access Key`, hoặc đồng hồ hệ thống server lệch quá 15 phút | Kiểm tra lại thông tin đã nhập trong trang Media Offload hoặc 5 hằng số trong `wp-config.php` (không dư khoảng trắng); kiểm tra `date -u` trên server và bật đồng bộ NTP |
| Ảnh bị vỡ (404/ERR_NAME_NOT_RESOLVED) ngay sau khi bật | Custom domain `media.<domain>` chưa chuyển sang trạng thái **Active** trên Cloudflare, hoặc `LACA_R2_PUBLIC_URL` sai tên miền | Vào bucket R2 → **Settings → Custom Domains** chờ trạng thái **Active**; thử mở trực tiếp 1 URL ảnh trên trình duyệt |
| Video từ `media.<domain>` bị chặn phát (lỗi Console CSP) | `Content-Security-Policy` thiếu domain CDN trong `media-src` | Xác nhận module đang bật (`SecurityHeaders` tự thêm origin của `LACA_R2_PUBLIC_URL` vào `media-src`) và xoá cache trang (LiteSpeed/Cloudflare) |
| Upload mới không lên R2 nữa, vẫn lưu ở hosting | Dung lượng đã chạm ngưỡng `quota_gb` (mặc định 9,5 GB) với `on_quota = local`, hoặc video > 50 MB | Vào **Laca Admin → Media Offload** kiểm tra thanh dung lượng, nhấn **Tính lại**, hoặc nâng ngưỡng / đổi sang `continue` |
| Media Library hoặc bài viết vẫn hiện URL cũ | Object cache (Redis/Memcached) hoặc page cache chưa xoá sau khi đẩy lô | Xoá page cache và flush object cache (`wp cache flush`) |

---

## 14. Tham chiếu kỹ thuật (Hằng số, Option, WP-CLI)

### Hằng số trong `wp-config.php` hoặc mu-plugin (ưu tiên cao hơn trang admin)
| Hằng số | Bắt buộc | Mô tả |
| --- | --- | --- |
| `LACA_R2_ACCOUNT_ID` | Có* | Cloudflare Account ID (dùng làm endpoint `https://{ACCOUNT_ID}.r2.cloudflarestorage.com`) |
| `LACA_R2_ACCESS_KEY_ID` | Có* | R2 API Access Key ID |
| `LACA_R2_SECRET_ACCESS_KEY` | Có* | R2 API Secret Access Key (ưu tiên hằng số; nếu không khai báo sẽ giải mã từ option `laca_media_offload_secret_keys`) |
| `LACA_R2_BUCKET` | Có* | Tên bucket R2 |
| `LACA_R2_PUBLIC_URL` | Có* | URL custom domain công khai gắn vào bucket (ví dụ `https://media.example.com`) |

*\* Bắt buộc phải có giá trị từ hằng số **hoặc** đã nhập trong trang **Laca Admin → Media Offload**.*

### Option & Post Meta
| Khoá | Loại | Mô tả |
| --- | --- | --- |
| `laca_media_offload` | `wp_options` | Cài đặt không nhạy cảm (`enabled`, `prefix`, `types`, `delete_local`, `quota_gb`, `on_quota`) |
| `laca_media_offload_secret_keys` | `wp_options` | Thông tin kết nối R2 nhập từ admin (`autoload = no`; `secret_access_key` mã hoá `laca:v2:...` bằng `App\Helpers\Crypto`, bị chặn tuyệt đối khỏi export/import) |
| `laca_media_offload_usage` | `wp_options` | Tổng số byte đã đẩy lên R2 (cập nhật cộng/trừ, có nút Tính lại) |
| `laca_media_offload_orphans` | `wp_options` | Hàng đợi key xoá thất bại trên R2 để cron `laca_media_offload_cleanup_orphans` thử lại mỗi ngày |
| `_laca_offload` | `wp_postmeta` | Trạng thái lưu trữ của từng attachment (`provider`, `bucket`, `prefix`, `files`, `local_deleted`, `at`) |

### Lệnh WP-CLI (`wp laca-media` & `wp media regenerate`)
```bash
wp laca-media status              # Xem trạng thái cấu hình, dung lượng và số lượng tệp
wp laca-media push [--limit=50]   # Đẩy các tệp chưa offload lên R2 (tôn trọng hạn mức)
wp laca-media pull [--limit=50]   # Kéo tệp về hosting, kiểm kích thước, xoá bản trên R2 và gỡ meta _laca_offload
wp laca-media verify [--limit=50] # HEAD từng tệp trên R2, báo tệp thiếu hoặc lệch kích thước
wp media regenerate               # Được hỗ trợ kể cả khi đã xoá bản local: tự kéo file chính từ CDN, tạo lại thumbnail rồi dọn bản local nếu delete_local đang bật
```

> Lưu ý WP-CLI: chỉ riêng `wp media regenerate` mới tự kéo tệp từ CDN về hosting khi bản local đã bị xoá. Các lệnh CLI khác (như `wp post delete`, sao lưu, `wp laca-media push`) không tự tải lại bản local trừ khi mã tuỳ biến bật filter `laca_media_offload_restore_on_get_attached_file` trả về `true`.
