<?php

namespace App\Features\SiteCheck;

use App\Databases\ContactFormTable;
use App\Features\ContactForm\ContactFormAjaxHandler;
use App\Features\GoogleServices\PageSpeedClient;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * SiteCheckEndpoint — Công cụ "Kiểm tra website miễn phí" (HUB-IDEAS-38 A1).
 *
 * REST API: POST /wp-json/laca/v1/site-check
 * - Chống SSRF: chỉ http/https, wp_http_validate_url(), chặn host nội bộ, gọi bằng wp_safe_remote_get.
 * - Rate-limit: 5 lượt/giờ/IP + 100 lượt/ngày toàn site (transient).
 * - Cache kết quả phân tích 12h theo URL chuẩn hoá (không lưu HTML).
 * - Công thức điểm tổng (0–100, trọng số tổng = 100):
 *     https (12), response_time (8), title (10), description (10), h1 (10),
 *     img_alt (8), canonical (6), robots (8), viewport (8), lang (4),
 *     og (6), favicon (4), jsonld (6).
 *   Mỗi mục đạt pass = 100% trọng số, warn = 50% trọng số, fail = 0%.
 */
class SiteCheckEndpoint
{
    public const ROUTE_NAMESPACE = 'laca/v1';
    public const ROUTE_PATH      = '/site-check';
    public const FORM_OPTION_KEY = 'laca_site_check_form_id';
    private const FORM_NAME      = 'Kiểm tra website';
    private const IP_LIMIT_MAX   = 5;
    private const IP_LIMIT_TTL   = HOUR_IN_SECONDS;
    private const LEAD_IP_MAX    = 3;
    private const LEAD_IP_TTL    = HOUR_IN_SECONDS;
    private const LEAD_PAIR_TTL  = HOUR_IN_SECONDS;
    private const SITE_DAY_MAX   = 100;
    private const CACHE_TTL      = 12 * HOUR_IN_SECONDS;

    /**
     * Trọng số cho từng tiêu chí phân tích (tổng = 100).
     *
     * @var array<string, int>
     */
    private const WEIGHTS = [
        'https'         => 12,
        'response_time' => 8,
        'title'         => 10,
        'description'   => 10,
        'h1'            => 10,
        'img_alt'       => 8,
        'canonical'     => 6,
        'robots'        => 8,
        'viewport'      => 8,
        'lang'          => 4,
        'og'            => 6,
        'favicon'       => 4,
        'jsonld'        => 6,
    ];

    public function register(): void
    {
        add_action('rest_api_init', [$this, 'registerRoutes']);
    }

    public function registerRoutes(): void
    {
        register_rest_route(self::ROUTE_NAMESPACE, self::ROUTE_PATH, [
            'methods'             => \WP_REST_Server::CREATABLE,
            'callback'            => [$this, 'handleRequest'],
            'permission_callback' => '__return_true',
            'args'                => [
                'url' => [
                    'required'          => true,
                    'type'              => 'string',
                    'sanitize_callback' => static fn($v): string => trim((string) $v),
                ],
                'email' => [
                    'required'          => false,
                    'type'              => 'string',
                    'default'           => '',
                    'sanitize_callback' => static fn($v): string => strtolower(sanitize_email(trim((string) $v))),
                ],
                'source_url' => [
                    'required'          => false,
                    'type'              => 'string',
                    'default'           => '',
                    'sanitize_callback' => 'esc_url_raw',
                ],
                'lead_only' => [
                    'required' => false,
                    'type'     => 'boolean',
                    'default'  => false,
                ],
            ],
        ]);
    }

    public function handleRequest(\WP_REST_Request $request): \WP_REST_Response
    {
        // Verify nonce (X-WP-Nonce header or body `nonce` param)
        $nonce = (string) ($request->get_header('X-WP-Nonce') ?: $request->get_param('nonce'));
        $validNonce = wp_verify_nonce($nonce, 'wp_rest') || wp_verify_nonce($nonce, 'laca_site_check_nonce');
        if (!$validNonce) {
            return new \WP_REST_Response([
                'success' => false,
                'code'    => 'invalid_nonce',
                'message' => __('Phiên làm việc đã hết hạn, vui lòng tải lại trang và thử lại.', 'laca'),
            ], 403);
        }

        $rawUrl   = trim((string) $request->get_param('url'));
        $email    = strtolower(sanitize_email(trim((string) $request->get_param('email'))));
        $source   = esc_url_raw((string) $request->get_param('source_url'));
        $leadOnly = (bool) $request->get_param('lead_only');

        $validated = $this->validateTargetUrl($rawUrl);
        if (is_wp_error($validated)) {
            return new \WP_REST_Response([
                'success' => false,
                'code'    => $validated->get_error_code(),
                'message' => $validated->get_error_message(),
            ], 422);
        }

        // Branch: save lead only ("Gửi kết quả cho tôi")
        if ($leadOnly) {
            if ($email === '' || !is_email($email)) {
                return new \WP_REST_Response([
                    'success' => false,
                    'code'    => 'invalid_email',
                    'message' => __('Vui lòng nhập địa chỉ email hợp lệ.', 'laca'),
                ], 422);
            }

            // Require an existing cached check result for this exact URL; never trust client score.
            $cached = $this->getCachedResult($validated);
            if ($cached === null) {
                return new \WP_REST_Response([
                    'success' => false,
                    'code'    => 'check_required',
                    'message' => __('Hãy chạy kiểm tra trước khi gửi kết quả về email.', 'laca'),
                ], 422);
            }

            $leadRateErr = $this->checkAndIncrementLeadRateLimit($email, $validated);
            if (is_wp_error($leadRateErr)) {
                return new \WP_REST_Response([
                    'success' => false,
                    'code'    => $leadRateErr->get_error_code(),
                    'message' => $leadRateErr->get_error_message(),
                ], 429);
            }

            $score = max(0, min(100, (int) ($cached['score'] ?? 0)));
            $submissionId = $this->saveLead($validated, $score, $email, $source);
            $this->trySendSummaryEmail($email, $validated, $score);

            return new \WP_REST_Response([
                'success'       => true,
                'submission_id' => $submissionId,
                'message'       => __('Đã ghi nhận email. Cảm ơn bạn đã dùng công cụ kiểm tra!', 'laca'),
            ], 200);
        }

        // If main request also asks to save lead & send email, check lead rate-limit first
        if ($email !== '' && is_email($email)) {
            $leadRateErr = $this->checkAndIncrementLeadRateLimit($email, $validated);
            if (is_wp_error($leadRateErr)) {
                return new \WP_REST_Response([
                    'success' => false,
                    'code'    => $leadRateErr->get_error_code(),
                    'message' => $leadRateErr->get_error_message(),
                ], 429);
            }
        }

        // Rate-limit: 5/hour/IP + 100/day site-wide
        $rateErr = $this->checkAndIncrementRateLimit();
        if (is_wp_error($rateErr)) {
            return new \WP_REST_Response([
                'success' => false,
                'code'    => $rateErr->get_error_code(),
                'message' => $rateErr->get_error_message(),
            ], 429);
        }

        $result = $this->analyzeUrl($validated);
        if (is_wp_error($result)) {
            $statusCode = $result->get_error_code() === 'timeout' ? 504 : 502;
            return new \WP_REST_Response([
                'success' => false,
                'code'    => $result->get_error_code(),
                'message' => $result->get_error_message(),
            ], $statusCode);
        }

        $submissionId = 0;
        if ($email !== '' && is_email($email)) {
            $submissionId = $this->saveLead($validated, (int) $result['score'], $email, $source);
            $this->trySendSummaryEmail($email, $validated, (int) $result['score']);
        }

        $result['submission_id'] = $submissionId;

        return new \WP_REST_Response([
            'success' => true,
            'data'    => $result,
        ], 200);
    }

    /**
     * Validate URL strictly against SSRF (only public http/https URLs).
     *
     * @return string|\WP_Error Normalized URL or error.
     */
    public function validateTargetUrl(string $rawUrl): string|\WP_Error
    {
        $url = trim($rawUrl);
        if ($url === '') {
            return new \WP_Error('invalid_url', __('Vui lòng nhập địa chỉ website cần kiểm tra.', 'laca'));
        }

        if (!preg_match('#^https?://#i', $url)) {
            $url = 'https://' . $url;
        }

        $parts = wp_parse_url($url);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return new \WP_Error('invalid_url', __('Địa chỉ URL không hợp lệ. Ví dụ: https://tenmien.com', 'laca'));
        }

        $scheme = strtolower((string) $parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return new \WP_Error('invalid_scheme', __('Chỉ hỗ trợ giao thức http hoặc https.', 'laca'));
        }

        $host = strtolower(trim((string) $parts['host'], '[]'));
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal') || str_ends_with($host, '.localhost')) {
            return new \WP_Error('blocked_host', __('Không thể kiểm tra địa chỉ nội bộ hoặc máy chủ cục bộ.', 'laca'));
        }

        // Block direct private/loopback/reserved IP literals
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return new \WP_Error('blocked_host', __('Không thể kiểm tra địa chỉ IP nội bộ hoặc vòng lặp.', 'laca'));
            }
        }

        $validated = wp_http_validate_url($url);
        if ($validated === false) {
            return new \WP_Error('blocked_host', __('Địa chỉ URL không hợp lệ hoặc bị chặn vì lý do bảo mật.', 'laca'));
        }

        return $validated;
    }

    /**
     * Enforce 5 req/hour/IP and 100 req/day site-wide rate limits via transients.
     */
    public function checkAndIncrementRateLimit(?string $overrideIp = null): bool|\WP_Error
    {
        $ip     = $overrideIp !== null ? $overrideIp : ContactFormAjaxHandler::getClientIp();
        $ipHash = substr(hash('sha256', $ip !== '' ? $ip : 'unknown'), 0, 24);
        $ipKey  = 'laca_sc_ip_' . $ipHash;
        $now    = time();

        $ipState = get_transient($ipKey);
        if (!is_array($ipState) || empty($ipState['expires']) || (int) $ipState['expires'] <= $now) {
            $ipState = ['count' => 0, 'expires' => $now + self::IP_LIMIT_TTL];
        }
        if ((int) $ipState['count'] >= self::IP_LIMIT_MAX) {
            return new \WP_Error(
                'rate_limit_ip',
                __('Bạn đã kiểm tra quá 5 lần trong giờ này. Vui lòng quay lại sau ít phút.', 'laca')
            );
        }

        $dayKey   = 'laca_sc_day_' . gmdate('Ymd');
        $dayCount = (int) get_transient($dayKey);
        if ($dayCount >= self::SITE_DAY_MAX) {
            return new \WP_Error(
                'rate_limit_site',
                __('Công cụ đã đạt giới hạn lượt kiểm tra hôm nay. Vui lòng thử lại vào ngày mai.', 'laca')
            );
        }

        $ipState['count'] = (int) $ipState['count'] + 1;
        set_transient($ipKey, $ipState, max(1, (int) $ipState['expires'] - $now));
        set_transient($dayKey, $dayCount + 1, DAY_IN_SECONDS);

        return true;
    }

    /**
     * Retrieve cached check result for a normalized URL (or null if not checked recently).
     *
     * @return array<string, mixed>|null
     */
    public function getCachedResult(string $url): ?array
    {
        $normalized = strtolower(trim($url));
        $candidates = array_unique([
            $normalized,
            rtrim($normalized, '/'),
            rtrim($normalized, '/') . '/',
        ]);
        foreach ($candidates as $cand) {
            $cached = get_transient('laca_sc_res_' . md5($cand));
            if (is_array($cached) && isset($cached['score'])) {
                return $cached;
            }
        }
        return null;
    }

    /**
     * Separate rate limit for saving leads / sending summary emails:
     * - 3 times/hour/IP
     * - 1 time/hour per (email, URL) pair
     */
    public function checkAndIncrementLeadRateLimit(string $email, string $url, ?string $overrideIp = null): bool|\WP_Error
    {
        $ip     = $overrideIp !== null ? $overrideIp : ContactFormAjaxHandler::getClientIp();
        $ipHash = substr(hash('sha256', $ip !== '' ? $ip : 'unknown'), 0, 24);
        $ipKey  = 'laca_sc_lead_ip_' . $ipHash;
        $now    = time();

        $ipState = get_transient($ipKey);
        if (!is_array($ipState) || empty($ipState['expires']) || (int) $ipState['expires'] <= $now) {
            $ipState = ['count' => 0, 'expires' => $now + self::LEAD_IP_TTL];
        }
        if ((int) $ipState['count'] >= self::LEAD_IP_MAX) {
            return new \WP_Error(
                'lead_rate_limit_ip',
                __('Bạn đã gửi kết quả quá 3 lần trong giờ này. Vui lòng thử lại sau ít phút.', 'laca')
            );
        }

        $pairNorm = strtolower(trim($email)) . '|' . rtrim(strtolower(trim($url)), '/');
        $pairKey  = 'laca_sc_lead_pair_' . substr(hash('sha256', $pairNorm), 0, 24);
        if (get_transient($pairKey) !== false) {
            return new \WP_Error(
                'lead_rate_limit_pair',
                __('Kết quả cho địa chỉ này đã được gửi tới email của bạn trong giờ qua.', 'laca')
            );
        }

        $ipState['count'] = (int) $ipState['count'] + 1;
        set_transient($ipKey, $ipState, max(1, (int) $ipState['expires'] - $now));
        set_transient($pairKey, 1, self::LEAD_PAIR_TTL);

        return true;
    }

    /**
     * Fetch and analyze target URL (cached 12h; raw HTML is never persisted).
     *
     * @return array<string, mixed>|\WP_Error
     */
    public function analyzeUrl(string $url, bool $bypassCache = false): array|\WP_Error
    {
        $cacheKey = 'laca_sc_res_' . md5(strtolower($url));
        if (!$bypassCache) {
            $cached = get_transient($cacheKey);
            if (is_array($cached)) {
                $cached['cached'] = true;
                return $cached;
            }
        }

        $startTime = microtime(true);
        $response  = wp_safe_remote_get($url, [
            'timeout'             => 10,
            'redirection'         => 3,
            'limit_response_size' => 2 * 1024 * 1024,
            'user-agent'          => 'LacaSiteCheck/1.0',
            'headers'             => [
                'Accept' => 'text/html,application/xhtml+xml;q=0.9,*/*;q=0.8',
            ],
        ]);
        $elapsedMs = (int) round((microtime(true) - $startTime) * 1000);

        if (is_wp_error($response)) {
            $errMsg = $response->get_error_message();
            if (stripos($errMsg, 'timed out') !== false || stripos($errMsg, 'timeout') !== false) {
                return new \WP_Error(
                    'timeout',
                    __('Trang đích phản hồi quá lâu (hơn 10 giây). Hãy kiểm tra lại máy chủ hoặc thử lại sau.', 'laca')
                );
            }
            return new \WP_Error(
                'fetch_failed',
                __('Không thể kết nối tới trang này (có thể trang đang chặn bot hoặc không phản hồi).', 'laca')
            );
        }

        $httpCode = (int) wp_remote_retrieve_response_code($response);
        if ($httpCode >= 400 || $httpCode === 0) {
            return new \WP_Error(
                'http_blocked',
                /* translators: %d: HTTP status code */
                sprintf(__('Trang trả về mã lỗi HTTP %d — có thể đang chặn truy cập tự động hoặc đường dẫn không tồn tại.', 'laca'), $httpCode)
            );
        }

        $html     = (string) wp_remote_retrieve_body($response);
        $htmlSize = strlen($html);

        // Determine final URL after redirects
        $finalUrl = $url;
        $httpObj  = $response['http_response'] ?? null;
        if (is_object($httpObj) && method_exists($httpObj, 'get_response_object')) {
            $reqObj = $httpObj->get_response_object();
            if (is_object($reqObj) && !empty($reqObj->url)) {
                $finalUrl = (string) $reqObj->url;
            }
        }

        $httpsRedirectOk = $this->checkHttpRedirectToHttps($url, $finalUrl);
        $checks          = $this->parseHtmlChecks($html, $finalUrl, $elapsedMs, $htmlSize, $httpsRedirectOk);
        $score           = $this->computeWeightedScore($checks);
        $pagespeed       = $this->fetchPageSpeedSummary($finalUrl);

        // Sort checks: fail -> warn -> pass
        $orderMap = ['fail' => 0, 'warn' => 1, 'pass' => 2];
        usort($checks, static function (array $a, array $b) use ($orderMap): int {
            return ($orderMap[$a['status']] ?? 9) <=> ($orderMap[$b['status']] ?? 9);
        });

        $payload = [
            'url'            => $url,
            'final_url'      => $finalUrl,
            'http_code'      => $httpCode,
            'response_ms'    => $elapsedMs,
            'html_kb'        => round($htmlSize / 1024, 1),
            'score'          => $score,
            'checks'         => $checks,
            'pagespeed'      => $pagespeed,
            'checked_at'     => current_time('mysql'),
            'cached'         => false,
        ];

        set_transient($cacheKey, $payload, self::CACHE_TTL);
        return $payload;
    }

    private function checkHttpRedirectToHttps(string $inputUrl, string $finalUrl): ?bool
    {
        if (stripos($inputUrl, 'http://') === 0) {
            return stripos($finalUrl, 'https://') === 0;
        }
        $httpVersion = preg_replace('#^https://#i', 'http://', $finalUrl);
        if (!is_string($httpVersion) || $httpVersion === $finalUrl) {
            return null;
        }
        $probe = wp_safe_remote_head($httpVersion, [
            'timeout'     => 5,
            'redirection' => 0,
            'user-agent'  => 'LacaSiteCheck/1.0',
        ]);
        if (is_wp_error($probe)) {
            return null;
        }
        $code = (int) wp_remote_retrieve_response_code($probe);
        $loc  = (string) wp_remote_retrieve_header($probe, 'location');
        if ($code >= 300 && $code < 400 && stripos($loc, 'https://') === 0) {
            return true;
        }
        return false;
    }

    /**
     * Parse HTML with DOMDocument (libxml warnings suppressed) and return structured check list.
     *
     * @return array<int, array{key: string, status: string, label: string, detail: string, fix: string}>
     */
    private function parseHtmlChecks(string $html, string $finalUrl, int $elapsedMs, int $htmlSize, ?bool $httpRedirect): array
    {
        $checks = [];

        // 1. HTTPS & SSL
        $isHttps = stripos($finalUrl, 'https://') === 0;
        if ($isHttps && $httpRedirect !== false) {
            $checks[] = [
                'key'    => 'https',
                'status' => 'pass',
                'label'  => __('HTTPS và chứng chỉ SSL', 'laca'),
                'detail' => $httpRedirect === true
                    ? __('Trang chạy HTTPS và tự chuyển hướng từ HTTP sang HTTPS.', 'laca')
                    : __('Trang đang sử dụng kết nối bảo mật HTTPS.', 'laca'),
                'fix'    => __('Duy trì gia hạn chứng chỉ SSL tự động và bật HSTS nếu phù hợp.', 'laca'),
            ];
        } elseif ($isHttps && $httpRedirect === false) {
            $checks[] = [
                'key'    => 'https',
                'status' => 'warn',
                'label'  => __('HTTPS và chứng chỉ SSL', 'laca'),
                'detail' => __('Trang có HTTPS nhưng bản HTTP chưa tự chuyển hướng 301 sang HTTPS.', 'laca'),
                'fix'    => __('Cấu hình chuyển hướng 301 toàn bộ lưu lượng HTTP sang HTTPS trên máy chủ hoặc Cloudflare.', 'laca'),
            ];
        } else {
            $checks[] = [
                'key'    => 'https',
                'status' => 'fail',
                'label'  => __('HTTPS và chứng chỉ SSL', 'laca'),
                'detail' => __('Trang chưa dùng HTTPS nên trình duyệt có thể cảnh báo không bảo mật.', 'laca'),
                'fix'    => __('Cài đặt chứng chỉ SSL (Let\'s Encrypt miễn phí) và chuyển hướng toàn bộ URL sang HTTPS.', 'laca'),
            ];
        }

        // 2. Response time & HTML size
        $htmlKb = round($htmlSize / 1024, 1);
        if ($elapsedMs <= 800 && $htmlKb <= 200) {
            $rtStatus = 'pass';
        } elseif ($elapsedMs <= 2000 && $htmlKb <= 500) {
            $rtStatus = 'warn';
        } else {
            $rtStatus = 'fail';
        }
        $checks[] = [
            'key'    => 'response_time',
            'status' => $rtStatus,
            'label'  => __('Thời gian phản hồi & dung lượng HTML', 'laca'),
            /* translators: 1: response time in ms, 2: HTML size in KB */
            'detail' => sprintf(__('Máy chủ phản hồi trong %1$d ms, dung lượng HTML %2$s KB.', 'laca'), $elapsedMs, (string) $htmlKb),
            'fix'    => __('Bật page cache, nén Gzip/Brotli và dọn mã inline thừa để phản hồi dưới 800 ms và HTML dưới 200 KB.', 'laca'),
        ];

        $prevErrors = libxml_use_internal_errors(true);
        $dom        = new \DOMDocument();
        $loaded     = $html !== '' && $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErrors);

        $xpath = $loaded ? new \DOMXPath($dom) : null;

        // 3. <title> (30–60 chars)
        $titleText = '';
        if ($xpath) {
            $titleNodes = $xpath->query('//title');
            if ($titleNodes && $titleNodes->length > 0) {
                $titleText = trim(preg_replace('/\s+/u', ' ', (string) $titleNodes->item(0)?->textContent));
            }
        }
        $titleLen = mb_strlen($titleText, 'UTF-8');
        if ($titleLen >= 30 && $titleLen <= 60) {
            $checks[] = [
                'key'    => 'title',
                'status' => 'pass',
                'label'  => __('Thẻ tiêu đề (<title>)', 'laca'),
                /* translators: 1: length, 2: title text */
                'detail' => sprintf(__('Độ dài hợp lý (%1$d ký tự): "%2$s".', 'laca'), $titleLen, mb_substr($titleText, 0, 80, 'UTF-8')),
                'fix'    => __('Giữ tiêu đề ngắn gọn 30–60 ký tự, chứa từ khoá chính ở đầu câu.', 'laca'),
            ];
        } elseif ($titleLen > 0) {
            $checks[] = [
                'key'    => 'title',
                'status' => 'warn',
                'label'  => __('Thẻ tiêu đề (<title>)', 'laca'),
                /* translators: 1: length, 2: title text */
                'detail' => sprintf(__('Hiện có %1$d ký tự (nên nằm trong khoảng 30–60 ký tự): "%2$s".', 'laca'), $titleLen, mb_substr($titleText, 0, 80, 'UTF-8')),
                'fix'    => __('Chỉnh lại thẻ <title> trong khoảng 30–60 ký tự để không bị cắt trên kết quả tìm kiếm Google.', 'laca'),
            ];
        } else {
            $checks[] = [
                'key'    => 'title',
                'status' => 'fail',
                'label'  => __('Thẻ tiêu đề (<title>)', 'laca'),
                'detail' => __('Không tìm thấy thẻ <title> trong trang.', 'laca'),
                'fix'    => __('Thêm thẻ <title> duy nhất mô tả rõ nội dung trang (30–60 ký tự).', 'laca'),
            ];
        }

        // 4. Meta description (70–160 chars)
        $descText = $xpath ? $this->firstMetaContent($xpath, '//meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="description"]/@content') : '';
        $descLen  = mb_strlen($descText, 'UTF-8');
        if ($descLen >= 70 && $descLen <= 160) {
            $checks[] = [
                'key'    => 'description',
                'status' => 'pass',
                'label'  => __('Thẻ mô tả (meta description)', 'laca'),
                /* translators: %d: description character length */
                'detail' => sprintf(__('Độ dài chuẩn SEO (%d ký tự).', 'laca'), $descLen),
                'fix'    => __('Giữ mô tả súc tích 70–160 ký tự, nêu rõ giá trị chính của trang.', 'laca'),
            ];
        } elseif ($descLen > 0) {
            $checks[] = [
                'key'    => 'description',
                'status' => 'warn',
                'label'  => __('Thẻ mô tả (meta description)', 'laca'),
                /* translators: %d: description character length */
                'detail' => sprintf(__('Độ dài hiện tại %d ký tự (khuyến nghị 70–160 ký tự).', 'laca'), $descLen),
                'fix'    => __('Viết lại meta description trong khoảng 70–160 ký tự để hiển thị trọn vẹn trên Google.', 'laca'),
            ];
        } else {
            $checks[] = [
                'key'    => 'description',
                'status' => 'fail',
                'label'  => __('Thẻ mô tả (meta description)', 'laca'),
                'detail' => __('Trang chưa có thẻ meta description.', 'laca'),
                'fix'    => __('Bổ sung thẻ <meta name="description"> dài 70–160 ký tự tóm tắt nội dung trang.', 'laca'),
            ];
        }

        // 5. Exactly 1 <h1>
        $h1Count = 0;
        if ($xpath) {
            $h1Nodes = $xpath->query('//h1');
            $h1Count = $h1Nodes ? $h1Nodes->length : 0;
        }
        if ($h1Count === 1) {
            $checks[] = [
                'key'    => 'h1',
                'status' => 'pass',
                'label'  => __('Tiêu đề chính (<h1>)', 'laca'),
                'detail' => __('Trang có đúng 1 thẻ <h1> rõ ràng.', 'laca'),
                'fix'    => __('Giữ nguyên cấu trúc 1 thẻ <h1> duy nhất trên mỗi trang.', 'laca'),
            ];
        } elseif ($h1Count > 1) {
            $checks[] = [
                'key'    => 'h1',
                'status' => 'warn',
                'label'  => __('Tiêu đề chính (<h1>)', 'laca'),
                /* translators: %d: number of H1 tags */
                'detail' => sprintf(__('Phát hiện %d thẻ <h1> trên cùng một trang.', 'laca'), $h1Count),
                'fix'    => __('Chỉ giữ 1 thẻ <h1> cho tiêu đề chính của trang, chuyển các tiêu đề phụ sang <h2>/<h3>.', 'laca'),
            ];
        } else {
            $checks[] = [
                'key'    => 'h1',
                'status' => 'fail',
                'label'  => __('Tiêu đề chính (<h1>)', 'laca'),
                'detail' => __('Trang không có thẻ <h1> nào.', 'laca'),
                'fix'    => __('Thêm đúng 1 thẻ <h1> mô tả chủ đề chính ngay phần đầu trang.', 'laca'),
            ];
        }

        // 6. Image alt ratio
        $imgTotal   = 0;
        $imgMissing = 0;
        if ($xpath) {
            $imgs = $xpath->query('//img');
            if ($imgs) {
                foreach ($imgs as $img) {
                    if (!$img instanceof \DOMElement) {
                        continue;
                    }
                    $imgTotal++;
                    if (!$img->hasAttribute('alt') || (trim($img->getAttribute('alt')) === '' && $img->getAttribute('aria-hidden') !== 'true' && $img->getAttribute('role') !== 'presentation')) {
                        $imgMissing++;
                    }
                }
            }
        }
        if ($imgTotal === 0 || $imgMissing === 0) {
            $checks[] = [
                'key'    => 'img_alt',
                'status' => 'pass',
                'label'  => __('Thuộc tính alt cho hình ảnh', 'laca'),
                /* translators: %d: total images */
                'detail' => sprintf(__('Tất cả %d ảnh đều có mô tả alt hợp lệ.', 'laca'), $imgTotal),
                'fix'    => __('Tiếp tục điền mô tả ngắn gọn cho ảnh nội dung, để alt="" kèm aria-hidden="true" cho ảnh trang trí.', 'laca'),
            ];
        } else {
            $ratio = (int) round(($imgMissing / $imgTotal) * 100);
            $checks[] = [
                'key'    => 'img_alt',
                'status' => $ratio > 40 ? 'fail' : 'warn',
                'label'  => __('Thuộc tính alt cho hình ảnh', 'laca'),
                /* translators: 1: missing alt count, 2: total images, 3: percentage */
                'detail' => sprintf(__('Có %1$d/%2$d ảnh (%3$d%%) thiếu thuộc tính alt.', 'laca'), $imgMissing, $imgTotal, $ratio),
                'fix'    => __('Bổ sung thuộc tính alt mô tả nội dung ảnh để hỗ trợ SEO hình ảnh và trình đọc màn hình.', 'laca'),
            ];
        }

        // 7. Canonical
        $canonical = $xpath ? $this->firstMetaContent($xpath, '//link[translate(@rel,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="canonical"]/@href') : '';
        $checks[]  = [
            'key'    => 'canonical',
            'status' => $canonical !== '' ? 'pass' : 'warn',
            'label'  => __('Thẻ canonical', 'laca'),
            'detail' => $canonical !== ''
                /* translators: %s: canonical URL */
                ? sprintf(__('Đã khai báo canonical: %s', 'laca'), $canonical)
                : __('Chưa có thẻ <link rel="canonical">.', 'laca'),
            'fix'    => __('Thêm thẻ canonical trỏ về URL gốc của trang để tránh trùng lặp nội dung trên công cụ tìm kiếm.', 'laca'),
        ];

        // 8. Meta robots noindex
        $robots    = strtolower($xpath ? $this->firstMetaContent($xpath, '//meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="robots"]/@content') : '');
        $isNoindex = str_contains($robots, 'noindex');
        $checks[]  = [
            'key'    => 'robots',
            'status' => $isNoindex ? 'fail' : 'pass',
            'label'  => __('Trạng thái lập chỉ mục (robots)', 'laca'),
            'detail' => $isNoindex
                /* translators: %s: meta robots content */
                ? sprintf(__('Trang đang gắn "%s" — Google sẽ không lập chỉ mục trang này.', 'laca'), $robots)
                : __('Trang cho phép công cụ tìm kiếm lập chỉ mục bình thường.', 'laca'),
            'fix'    => __('Gỡ thẻ noindex nếu đây là trang công khai cần xuất hiện trên Google.', 'laca'),
        ];

        // 9. Viewport
        $viewport = $xpath ? $this->firstMetaContent($xpath, '//meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="viewport"]/@content') : '';
        $checks[] = [
            'key'    => 'viewport',
            'status' => ($viewport !== '' && stripos($viewport, 'width=device-width') !== false) ? 'pass' : 'fail',
            'label'  => __('Thẻ viewport di động', 'laca'),
            'detail' => $viewport !== ''
                ? __('Đã có thẻ viewport tương thích màn hình điện thoại.', 'laca')
                : __('Thiếu thẻ <meta name="viewport">.', 'laca'),
            'fix'    => __('Thêm <meta name="viewport" content="width=device-width, initial-scale=1"> vào <head>.', 'laca'),
        ];

        // 10. <html lang="...">
        $htmlLang = '';
        if ($xpath) {
            $langAttr = $xpath->query('//html/@lang');
            if ($langAttr && $langAttr->length > 0) {
                $htmlLang = trim((string) $langAttr->item(0)?->nodeValue);
            }
        }
        $checks[] = [
            'key'    => 'lang',
            'status' => $htmlLang !== '' ? 'pass' : 'warn',
            'label'  => __('Ngôn ngữ tài liệu (html lang)', 'laca'),
            'detail' => $htmlLang !== ''
                /* translators: %s: html lang attribute */
                ? sprintf(__('Đã khai báo lang="%s".', 'laca'), $htmlLang)
                : __('Thẻ <html> chưa khai báo thuộc tính lang.', 'laca'),
            'fix'    => __('Khai báo lang="vi" hoặc ngôn ngữ tương ứng trên thẻ <html>.', 'laca'),
        ];

        // 11. Open Graph
        $ogTitle = $xpath ? $this->firstMetaContent($xpath, '//meta[translate(@property,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="og:title"]/@content') : '';
        $ogImage = $xpath ? $this->firstMetaContent($xpath, '//meta[translate(@property,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="og:image"]/@content') : '';
        if ($ogTitle !== '' && $ogImage !== '') {
            $ogStatus = 'pass';
            $ogDetail = __('Đã có đủ og:title và og:image khi chia sẻ mạng xã hội.', 'laca');
        } elseif ($ogTitle !== '' || $ogImage !== '') {
            $ogStatus = 'warn';
            $ogDetail = __('Thiếu một trong hai thẻ og:title hoặc og:image.', 'laca');
        } else {
            $ogStatus = 'fail';
            $ogDetail = __('Chưa có thẻ Open Graph (og:title, og:image).', 'laca');
        }
        $checks[] = [
            'key'    => 'og',
            'status' => $ogStatus,
            'label'  => __('Thẻ chia sẻ Open Graph', 'laca'),
            'detail' => $ogDetail,
            'fix'    => __('Bổ sung og:title, og:description và ảnh og:image tỉ lệ 1200×630px để link chia sẻ hiển thị đẹp.', 'laca'),
        ];

        // 12. Favicon
        $favicon  = $xpath ? $this->firstMetaContent($xpath, '//link[contains(translate(@rel,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz"),"icon")]/@href') : '';
        $checks[] = [
            'key'    => 'favicon',
            'status' => $favicon !== '' ? 'pass' : 'warn',
            'label'  => __('Biểu tượng tab trình duyệt (Favicon)', 'laca'),
            'detail' => $favicon !== ''
                ? __('Đã khai báo biểu tượng favicon trong mã HTML.', 'laca')
                : __('Chưa thấy thẻ <link rel="icon"> trong <head>.', 'laca'),
            'fix'    => __('Thêm favicon PNG/SVG kích thước chuẩn (32×32, 180×180) để nhận diện rõ trên tab trình duyệt và Google.', 'laca'),
        ];

        // 13. JSON-LD
        $jsonLdCount = 0;
        if ($xpath) {
            $scripts = $xpath->query('//script[translate(@type,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="application/ld+json"]');
            if ($scripts) {
                foreach ($scripts as $sc) {
                    $decoded = json_decode(trim((string) $sc->textContent), true);
                    if (is_array($decoded)) {
                        $jsonLdCount++;
                    }
                }
            }
        }
        $checks[] = [
            'key'    => 'jsonld',
            'status' => $jsonLdCount > 0 ? 'pass' : 'warn',
            'label'  => __('Dữ liệu có cấu trúc (JSON-LD Schema)', 'laca'),
            'detail' => $jsonLdCount > 0
                /* translators: %d: number of valid JSON-LD scripts */
                ? sprintf(__('Tìm thấy %d khối JSON-LD hợp lệ.', 'laca'), $jsonLdCount)
                : __('Chưa có dữ liệu có cấu trúc JSON-LD.', 'laca'),
            'fix'    => __('Thêm Schema JSON-LD (WebSite, Organization/Person, Article, Service) để Google hiểu rõ thực thể của trang.', 'laca'),
        ];

        return $checks;
    }

    private function firstMetaContent(\DOMXPath $xpath, string $query): string
    {
        $nodes = $xpath->query($query);
        if ($nodes && $nodes->length > 0) {
            return trim((string) $nodes->item(0)?->nodeValue);
        }
        return '';
    }

    /**
     * Compute weighted 0-100 score from checks.
     *
     * @param array<int, array{key: string, status: string, label: string, detail: string, fix: string}> $checks
     */
    private function computeWeightedScore(array $checks): int
    {
        $earned = 0.0;
        $total  = 0.0;
        foreach ($checks as $item) {
            $w = (float) (self::WEIGHTS[$item['key']] ?? 0);
            if ($w <= 0) {
                continue;
            }
            $total += $w;
            if ($item['status'] === 'pass') {
                $earned += $w;
            } elseif ($item['status'] === 'warn') {
                $earned += $w * 0.5;
            }
        }
        if ($total <= 0) {
            return 0;
        }
        return (int) round(($earned / $total) * 100);
    }

    /**
     * Optional PageSpeed Insights summary when API key is configured.
     *
     * @return array<string, mixed>
     */
    private function fetchPageSpeedSummary(string $url): array
    {
        if (!class_exists(PageSpeedClient::class) || !PageSpeedClient::hasApiKey()) {
            return [
                'available' => false,
                'message'   => __('Chưa đo được tốc độ (chưa cấu hình PageSpeed API key).', 'laca'),
            ];
        }

        $psi = PageSpeedClient::run($url, 'mobile');
        if (is_wp_error($psi)) {
            return [
                'available' => false,
                'message'   => __('Chưa đo được tốc độ lúc này.', 'laca'),
            ];
        }

        $lab = is_array($psi['lab'] ?? null) ? $psi['lab'] : [];
        $metrics = is_array($lab['metrics'] ?? null) ? $lab['metrics'] : [];
        $field = is_array($psi['field']['metrics'] ?? null) ? $psi['field']['metrics'] : [];

        return [
            'available' => true,
            'scores'    => [
                'performance' => isset($lab['score']) ? (int) $lab['score'] : null,
            ],
            'vitals'    => [
                'lcp' => (string) ($metrics['lcp']['displayValue'] ?? ($field['lcp']['value'] ?? '')),
                'cls' => (string) ($metrics['cls']['displayValue'] ?? ($field['cls']['value'] ?? '')),
                'inp' => (string) ($field['inp']['value'] ?? ($metrics['tbt']['displayValue'] ?? '')),
            ],
        ];
    }

    private function saveLead(string $checkedUrl, int $score, string $email, string $sourceUrl): int
    {
        try {
            ContactFormTable::install();
            $form = $this->ensureLeadForm();
            if ($form === null || empty($form['id'])) {
                return 0;
            }
            $formId    = (int) $form['id'];
            $ip        = ContactFormAjaxHandler::getClientIp();
            $userAgent = isset($_SERVER['HTTP_USER_AGENT']) && is_scalar($_SERVER['HTTP_USER_AGENT'])
                ? sanitize_text_field(wp_unslash((string) $_SERVER['HTTP_USER_AGENT']))
                : '';

            $data = [
                'url'        => $checkedUrl,
                'score'      => (string) $score . '/100',
                'email'      => $email,
                'source_url' => $sourceUrl,
            ];

            $submissionId = ContactFormTable::insertSubmission($formId, $data, $ip, $userAgent);
            if ($submissionId > 0) {
                $fields = json_decode((string) ($form['fields'] ?? '[]'), true) ?: [];
                do_action('laca_contact_form_submitted', $form, $fields, $data, $submissionId, false);
            }
            return $submissionId;
        } catch (\Throwable $e) {
            error_log('[SiteCheckEndpoint] ' . $e->getMessage());
            return 0;
        }
    }

    private function trySendSummaryEmail(string $email, string $checkedUrl, int $score): void
    {
        try {
            /* translators: %s: site name */
            $subject = sprintf(__('[%s] Kết quả kiểm tra website', 'laca'), get_bloginfo('name'));
            /* translators: 1: checked URL, 2: score */
            $body = sprintf(__("Xin chào,\n\nKết quả kiểm tra nhanh cho %1\$s đạt %2\$d/100 điểm.\nNếu cần tư vấn xử lý chi tiết các mục cần cải thiện, bạn có thể trả lời trực tiếp email này.\n", 'laca'), $checkedUrl, $score);
            wp_mail($email, $subject, $body);
        } catch (\Throwable $e) {
            error_log('[SiteCheckEndpoint::mail] ' . $e->getMessage());
        }
    }

    public function ensureLeadForm(): ?array
    {
        $savedId = (int) get_option(self::FORM_OPTION_KEY, 0);
        if ($savedId > 0) {
            $existing = ContactFormTable::getForm($savedId);
            if ($existing !== null) {
                return $existing;
            }
        }

        global $wpdb;
        $formsTable = ContactFormTable::getFormsTable();
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $found = $wpdb->get_row(
            $wpdb->prepare("SELECT id FROM {$formsTable} WHERE name = %s ORDER BY id ASC LIMIT 1", self::FORM_NAME),
            ARRAY_A
        );
        if ($found && !empty($found['id'])) {
            $id = (int) $found['id'];
            update_option(self::FORM_OPTION_KEY, $id, false);
            return ContactFormTable::getForm($id);
        }

        $payload = [
            'name'                   => self::FORM_NAME,
            'fields'                 => [
                ['type' => 'url',   'name' => 'url',        'label' => __('Website kiểm tra', 'laca'), 'required' => true],
                ['type' => 'text',  'name' => 'score',      'label' => __('Điểm tổng', 'laca'),        'required' => false],
                ['type' => 'email', 'name' => 'email',      'label' => __('Email', 'laca'),            'required' => false],
                ['type' => 'text',  'name' => 'source_url', 'label' => __('Trang nguồn', 'laca'),      'required' => false],
            ],
            'notify_email'           => '',
            'email_admin_subject'    => __('Lượt kiểm tra website mới [$url]', 'laca'),
            'email_admin_body'       => '$all_fields',
            'email_customer_subject' => '',
            'email_customer_body'    => '',
            'is_active'              => 1,
        ];

        $newId = ContactFormTable::insertForm($payload);
        if ($newId > 0) {
            update_option(self::FORM_OPTION_KEY, $newId, false);
            return ContactFormTable::getForm($newId);
        }

        return null;
    }
}
