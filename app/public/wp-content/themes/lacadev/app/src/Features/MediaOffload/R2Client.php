<?php

namespace App\Features\MediaOffload;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Minimal Cloudflare R2 S3-compatible HTTP client using AWS Signature Version 4
 * and WordPress `wp_remote_request()` — zero external SDKs or packages.
 *
 * Outbound requests strictly target `https://{accountId}.r2.cloudflarestorage.com/{bucket}/{key}`.
 */
class R2Client
{
    public const SERVICE = 's3';
    public const DEFAULT_REGION = 'auto';
    public const EMPTY_PAYLOAD_HASH = 'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855';
    public const REQUEST_TIMEOUT = 20;

    private string $accountId;
    private string $accessKeyId;
    private string $secretAccessKey;
    private string $bucket;
    private string $region;

    public function __construct(
        string $accountId,
        string $accessKeyId,
        string $secretAccessKey,
        string $bucket,
        string $region = self::DEFAULT_REGION
    ) {
        $this->accountId       = preg_replace('/[^a-zA-Z0-9_-]/', '', trim($accountId)) ?: '';
        $this->accessKeyId     = trim($accessKeyId);
        $this->secretAccessKey = trim($secretAccessKey);
        $this->bucket          = trim($bucket, "/ \t\n\r\0\x0B");
        $this->region          = trim($region) ?: self::DEFAULT_REGION;
    }

    /**
     * Strict Cloudflare R2 S3 endpoint host.
     */
    public function getEndpointHost(): string
    {
        return $this->accountId . '.r2.cloudflarestorage.com';
    }

    /**
     * Encode each path segment per RFC 3986 while preserving `/` separators.
     */
    public static function encodeObjectKey(string $key): string
    {
        $trimmed  = ltrim(str_replace('\\', '/', $key), '/');
        $segments = explode('/', $trimmed);
        $encoded  = array_map(static fn (string $seg): string => rawurlencode($seg), $segments);
        return implode('/', $encoded);
    }

    /**
     * Build path-style canonical URI: `/{bucket}/{encodedKey}`.
     */
    public function buildCanonicalUri(string $key): string
    {
        return '/' . rawurlencode($this->bucket) . '/' . self::encodeObjectKey($key);
    }

    /**
     * Pure AWS Signature Version 4 signing routine (testable with official AWS test vectors).
     *
     * @param string                $method       HTTP method (GET, PUT, HEAD, DELETE).
     * @param string                $host         Target Host header value.
     * @param string                $canonicalUri URI-encoded path starting with `/`.
     * @param array<string, string> $queryParams  Unencoded query parameters.
     * @param array<string, string> $headers      Request headers (must include `host`, `x-amz-content-sha256`, `x-amz-date`).
     * @param string                $payloadHash  Lowercase SHA-256 hex digest of body.
     * @param string                $amzDate      ISO-8601 basic timestamp `YYYYMMDDTHHMMSSZ`.
     * @param string                $accessKeyId  Access Key ID.
     * @param string                $secretKey    Secret Access Key.
     * @param string                $region       AWS/R2 region (`auto` for R2, `us-east-1` etc.).
     * @param string                $service      Service name (`s3`).
     * @return array{authorization: string, canonical_request: string, string_to_sign: string, signature: string, signed_headers: string}
     */
    public static function signRequest(
        string $method,
        string $host,
        string $canonicalUri,
        array $queryParams,
        array $headers,
        string $payloadHash,
        string $amzDate,
        string $accessKeyId,
        string $secretKey,
        string $region = self::DEFAULT_REGION,
        string $service = self::SERVICE
    ): array {
        $methodUpper = strtoupper($method);
        $dateStamp   = substr($amzDate, 0, 8);

        // 1. Canonical query string (RFC 3986 encoded, sorted by key then value)
        $encodedQuery = [];
        foreach ($queryParams as $qk => $qv) {
            $encodedQuery[] = [rawurlencode((string) $qk), rawurlencode((string) $qv)];
        }
        usort($encodedQuery, static function (array $a, array $b): int {
            $cmp = strcmp($a[0], $b[0]);
            return $cmp !== 0 ? $cmp : strcmp($a[1], $b[1]);
        });
        $canonicalQuery = implode(
            '&',
            array_map(static fn (array $pair): string => $pair[0] . '=' . $pair[1], $encodedQuery)
        );

        // 2. Canonical headers (lowercase names, trimmed + collapsed internal spaces, sorted)
        $normHeaders = [];
        foreach ($headers as $hk => $hv) {
            $lk               = strtolower(trim((string) $hk));
            $lv               = (string) preg_replace('/\s+/', ' ', trim((string) $hv));
            $normHeaders[$lk] = $lv;
        }
        if (!isset($normHeaders['host'])) {
            $normHeaders['host'] = $host;
        }
        if (!isset($normHeaders['x-amz-content-sha256'])) {
            $normHeaders['x-amz-content-sha256'] = $payloadHash;
        }
        if (!isset($normHeaders['x-amz-date'])) {
            $normHeaders['x-amz-date'] = $amzDate;
        }
        ksort($normHeaders, SORT_STRING);

        $canonicalHeaders = '';
        foreach ($normHeaders as $lk => $lv) {
            $canonicalHeaders .= $lk . ':' . $lv . "\n";
        }
        $signedHeaders = implode(';', array_keys($normHeaders));

        // 3. Canonical request
        $canonicalRequest = implode("\n", [
            $methodUpper,
            $canonicalUri,
            $canonicalQuery,
            $canonicalHeaders,
            $signedHeaders,
            $payloadHash,
        ]);

        // 4. String to sign
        $credentialScope = $dateStamp . '/' . $region . '/' . $service . '/aws4_request';
        $stringToSign    = implode("\n", [
            'AWS4-HMAC-SHA256',
            $amzDate,
            $credentialScope,
            hash('sha256', $canonicalRequest),
        ]);

        // 5. Signing key & signature
        $kDate    = hash_hmac('sha256', $dateStamp, 'AWS4' . $secretKey, true);
        $kRegion  = hash_hmac('sha256', $region, $kDate, true);
        $kService = hash_hmac('sha256', $service, $kRegion, true);
        $kSigning = hash_hmac('sha256', 'aws4_request', $kService, true);
        $signature = hash_hmac('sha256', $stringToSign, $kSigning);

        $authorization = sprintf(
            'AWS4-HMAC-SHA256 Credential=%s/%s,SignedHeaders=%s,Signature=%s',
            $accessKeyId,
            $credentialScope,
            $signedHeaders,
            $signature
        );

        return [
            'authorization'     => $authorization,
            'canonical_request' => $canonicalRequest,
            'string_to_sign'    => $stringToSign,
            'signature'         => $signature,
            'signed_headers'    => $signedHeaders,
        ];
    }

    /**
     * Upload a local file to R2 via PUT.
     *
     * @return array{ok: bool, code: int, error: string}
     */
    public function putObject(
        string $key,
        string $localFilePath,
        string $contentType,
        string $cacheControl = 'public, max-age=31536000, immutable'
    ): array {
        if (!is_file($localFilePath) || !is_readable($localFilePath)) {
            return ['ok' => false, 'code' => 0, 'error' => 'Local file unreadable'];
        }

        $body = file_get_contents($localFilePath);
        if ($body === false) {
            return ['ok' => false, 'code' => 0, 'error' => 'Failed reading local file'];
        }

        return $this->putString($key, $body, $contentType, $cacheControl);
    }

    /**
     * Upload raw string content to R2 via PUT.
     *
     * @return array{ok: bool, code: int, error: string}
     */
    public function putString(
        string $key,
        string $body,
        string $contentType = 'application/octet-stream',
        string $cacheControl = 'public, max-age=31536000, immutable'
    ): array {
        $extraHeaders = [
            'Content-Type'  => $contentType !== '' ? $contentType : 'application/octet-stream',
            'Cache-Control' => $cacheControl,
        ];

        $res = $this->request('PUT', $key, $body, $extraHeaders);
        $ok  = $res['code'] >= 200 && $res['code'] < 300;
        return [
            'ok'    => $ok,
            'code'  => $res['code'],
            'error' => $ok ? '' : ($res['error'] !== '' ? $res['error'] : 'HTTP ' . $res['code']),
        ];
    }

    /**
     * Check an object on R2 via HEAD and return its Content-Length.
     *
     * @return array{ok: bool, code: int, size: int, error: string}
     */
    public function headObject(string $key): array
    {
        $res = $this->request('HEAD', $key);
        $ok  = $res['code'] === 200;
        $len = 0;
        if (isset($res['headers']['content-length'])) {
            $len = (int) $res['headers']['content-length'];
        }

        return [
            'ok'    => $ok,
            'code'  => $res['code'],
            'size'  => $len,
            'error' => $ok ? '' : ($res['error'] !== '' ? $res['error'] : 'HTTP ' . $res['code']),
        ];
    }

    /**
     * Delete an object from R2 via DELETE.
     *
     * @return array{ok: bool, code: int, error: string}
     */
    public function deleteObject(string $key): array
    {
        $res = $this->request('DELETE', $key);
        // S3/R2 returns 204 No Content (or 200 OK); 404 means object is already gone.
        $ok  = in_array($res['code'], [200, 204, 404], true);
        return [
            'ok'    => $ok,
            'code'  => $res['code'],
            'error' => $ok ? '' : ($res['error'] !== '' ? $res['error'] : 'HTTP ' . $res['code']),
        ];
    }

    /**
     * Connection test: PUT -> HEAD -> DELETE `{prefix}/.laca-healthcheck.txt`.
     *
     * @return array{ok: bool, code: int, step: string, error: string}
     */
    public function testConnection(string $prefix): array
    {
        $cleanPrefix = trim($prefix, '/');
        $key         = ($cleanPrefix !== '' ? $cleanPrefix . '/' : '') . '.laca-healthcheck.txt';
        $payload     = 'laca-r2-healthcheck-' . gmdate('YmdHis');

        $put = $this->putString($key, $payload, 'text/plain; charset=utf-8', 'no-cache');
        if (!$put['ok']) {
            return ['ok' => false, 'code' => $put['code'], 'step' => 'PUT', 'error' => $put['error']];
        }

        $head = $this->headObject($key);
        if (!$head['ok'] || $head['size'] !== strlen($payload)) {
            $this->deleteObject($key);
            return ['ok' => false, 'code' => $head['code'], 'step' => 'HEAD', 'error' => $head['error'] ?: 'Size mismatch'];
        }

        $del = $this->deleteObject($key);
        if (!$del['ok']) {
            return ['ok' => false, 'code' => $del['code'], 'step' => 'DELETE', 'error' => $del['error']];
        }

        return ['ok' => true, 'code' => 200, 'step' => 'OK', 'error' => ''];
    }

    /**
     * Execute a signed request strictly against `https://{accountId}.r2.cloudflarestorage.com/{bucket}/{key}`.
     *
     * @param array<string, string> $extraHeaders
     * @return array{code: int, headers: array<string, string>, error: string}
     */
    private function request(string $method, string $key, string $body = '', array $extraHeaders = []): array
    {
        if ($this->accountId === '' || $this->accessKeyId === '' || $this->secretAccessKey === '' || $this->bucket === '') {
            return ['code' => 0, 'headers' => [], 'error' => 'Missing R2 credentials'];
        }

        $host         = $this->getEndpointHost();
        $canonicalUri = $this->buildCanonicalUri($key);
        $url          = 'https://' . $host . $canonicalUri;
        $amzDate      = gmdate('Ymd\THis\Z');
        $payloadHash  = $body === '' ? self::EMPTY_PAYLOAD_HASH : hash('sha256', $body);

        $headersToSign = array_merge($extraHeaders, [
            'Host'                 => $host,
            'x-amz-content-sha256' => $payloadHash,
            'x-amz-date'           => $amzDate,
        ]);

        $signed = self::signRequest(
            $method,
            $host,
            $canonicalUri,
            [],
            $headersToSign,
            $payloadHash,
            $amzDate,
            $this->accessKeyId,
            $this->secretAccessKey,
            $this->region,
            self::SERVICE
        );

        $requestHeaders = $extraHeaders;
        $requestHeaders['x-amz-content-sha256'] = $payloadHash;
        $requestHeaders['x-amz-date']           = $amzDate;
        $requestHeaders['Authorization']        = $signed['authorization'];

        $args = [
            'method'      => strtoupper($method),
            'timeout'     => self::REQUEST_TIMEOUT,
            'redirection' => 0,
            'sslverify'   => true,
            'headers'     => $requestHeaders,
        ];
        if ($body !== '') {
            $args['body'] = $body;
        }

        $response = wp_remote_request($url, $args);
        if (is_wp_error($response)) {
            return [
                'code'    => 0,
                'headers' => [],
                'error'   => $response->get_error_message(),
            ];
        }

        $code       = (int) wp_remote_retrieve_response_code($response);
        $rawHeaders = wp_remote_retrieve_headers($response);
        $normResp   = [];
        if (is_array($rawHeaders) || $rawHeaders instanceof \Traversable) {
            foreach ($rawHeaders as $rk => $rv) {
                $normResp[strtolower((string) $rk)] = is_array($rv) ? (string) reset($rv) : (string) $rv;
            }
        }

        return [
            'code'    => $code,
            'headers' => $normResp,
            'error'   => '',
        ];
    }
}
