<?php

namespace App\Features\SePay;

/**
 * Mã hoá secret SePay (Webhook Secret, API Token) trước khi lưu wp_options.
 *
 * Dùng AES-256-GCM (có xác thực) cùng mẫu với App\Features\DiscordHub\WebhookVault,
 * nhưng dùng nhãn khoá và AAD riêng cho SePay ('laca-sepay|secrets|v1').
 */
final class SecretVault
{
    private const CIPHER = 'aes-256-gcm';
    private const PREFIX = 'v1:';
    private const IV_LENGTH = 12;
    private const TAG_LENGTH = 16;
    private const PLACEHOLDER = 'put your unique phrase here';
    private const KEY_LABEL = 'laca-sepay|secrets|v1';

    public static function isAvailable(): bool
    {
        return function_exists('openssl_encrypt')
            && in_array(self::CIPHER, openssl_get_cipher_methods(), true)
            && null !== self::key();
    }

    /**
     * @param string $context Ngữ cảnh gắn vào AAD (vd 'webhook', 'api_token') để chống hoán đổi ciphertext.
     */
    public static function encrypt(string $plain, string $context): ?string
    {
        $key = self::key();
        if (null === $key || '' === $plain) {
            return null;
        }

        $iv = random_bytes(self::IV_LENGTH);
        $tag = '';
        $cipher = openssl_encrypt(
            $plain,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            self::aad($context),
            self::TAG_LENGTH
        );

        return false === $cipher ? null : self::PREFIX . base64_encode($iv . $tag . $cipher);
    }

    /**
     * @return string|null null nếu sai khoá, dữ liệu bị sửa hoặc sai ngữ cảnh.
     */
    public static function decrypt(string $blob, string $context): ?string
    {
        $key = self::key();
        if (null === $key || !str_starts_with($blob, self::PREFIX)) {
            return null;
        }

        $raw = base64_decode(substr($blob, strlen(self::PREFIX)), true);
        if (false === $raw || strlen($raw) <= self::IV_LENGTH + self::TAG_LENGTH) {
            return null;
        }

        $plain = openssl_decrypt(
            substr($raw, self::IV_LENGTH + self::TAG_LENGTH),
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            substr($raw, 0, self::IV_LENGTH),
            substr($raw, self::IV_LENGTH, self::TAG_LENGTH),
            self::aad($context)
        );

        return false === $plain ? null : $plain;
    }

    /**
     * Trả về 4 ký tự cuối để hiển thị nhận diện trong trang cài đặt (không lộ toàn bộ secret).
     */
    public static function last4(string $plain): string
    {
        $len = strlen($plain);
        if ($len <= 4) {
            return '';
        }

        return substr($plain, -4);
    }

    private static function key(): ?string
    {
        $parts = [];
        foreach (['AUTH_KEY', 'SECURE_AUTH_KEY'] as $name) {
            if (defined($name) && is_string(constant($name)) && '' !== constant($name) && self::PLACEHOLDER !== constant($name)) {
                $parts[] = constant($name);
            }
        }

        return $parts ? hash_hmac('sha256', self::KEY_LABEL, implode('|', $parts), true) : null;
    }

    private static function aad(string $context): string
    {
        return self::KEY_LABEL . ':' . $context;
    }
}
