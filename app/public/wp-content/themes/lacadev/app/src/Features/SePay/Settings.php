<?php

namespace App\Features\SePay;

/**
 * Quản lý cài đặt SePay lưu tại option `laca_sepay_settings` (autoload = no).
 */
final class Settings
{
    public const OPTION = 'laca_sepay_settings';
    public const GATEWAY_ID = 'laca_sepay';
    public const AUTH_HMAC = 'hmac';
    public const AUTH_APIKEY = 'apikey';
    public const CTX_WEBHOOK = 'webhook';
    public const CTX_API_TOKEN = 'api_token';

    /**
     * Danh sách ngân hàng phổ biến tại Việt Nam theo short_name của VietQR.
     *
     * @return array<string,string>
     */
    public static function banks(): array
    {
        return [
            'Vietcombank'  => 'Vietcombank — Ngân hàng TMCP Ngoại thương Việt Nam',
            'MBBank'       => 'MBBank — Ngân hàng TMCP Quân đội',
            'Techcombank'  => 'Techcombank — Ngân hàng TMCP Kỹ thương Việt Nam',
            'ACB'          => 'ACB — Ngân hàng TMCP Á Châu',
            'BIDV'         => 'BIDV — Ngân hàng TMCP Đầu tư và Phát triển Việt Nam',
            'VietinBank'   => 'VietinBank — Ngân hàng TMCP Công thương Việt Nam',
            'TPBank'       => 'TPBank — Ngân hàng TMCP Tiên Phong',
            'VPBank'       => 'VPBank — Ngân hàng TMCP Việt Nam Thịnh Vượng',
            'Sacombank'    => 'Sacombank — Ngân hàng TMCP Sài Gòn Thương Tín',
            'HDBank'       => 'HDBank — Ngân hàng TMCP Phát triển TP.HCM',
            'VIB'          => 'VIB — Ngân hàng TMCP Quốc tế Việt Nam',
            'OCB'          => 'OCB — Ngân hàng TMCP Phương Đông',
            'MSB'          => 'MSB — Ngân hàng TMCP Hàng Hải Việt Nam',
            'SHB'          => 'SHB — Ngân hàng TMCP Sài Gòn - Hà Nội',
            'Agribank'     => 'Agribank — Ngân hàng Nông nghiệp và Phát triển Nông thôn',
            'KienLongBank' => 'KienLongBank — Ngân hàng TMCP Kiên Long',
        ];
    }

    /**
     * @return array{
     *     bank:string,
     *     account_number:string,
     *     account_holder:string,
     *     va_number:string,
     *     auth_mode:string,
     *     webhook_secret_enc:string,
     *     api_token_enc:string,
     *     order_prefix:string,
     *     project_prefix:string,
     *     test_mode:bool
     * }
     */
    public static function defaults(): array
    {
        return [
            'bank'               => '',
            'account_number'     => '',
            'account_holder'     => '',
            'va_number'          => '',
            'auth_mode'          => self::AUTH_HMAC,
            'webhook_secret_enc' => '',
            'api_token_enc'      => '',
            'order_prefix'       => 'DH',
            'project_prefix'     => 'DA',
            'test_mode'          => false,
        ];
    }

    /**
     * @return array<string,mixed>
     */
    public static function all(): array
    {
        $stored = get_option(self::OPTION, []);
        if (!is_array($stored)) {
            $stored = [];
        }

        return array_merge(self::defaults(), $stored);
    }

    /**
     * Lưu cấu hình với autoload = no.
     *
     * @param array<string,mixed> $settings
     */
    public static function save(array $settings): bool
    {
        $clean = array_merge(self::defaults(), $settings);

        return update_option(self::OPTION, $clean, false);
    }

    public static function getBank(): string
    {
        $bank = (string) self::all()['bank'];
        $banks = self::banks();

        return isset($banks[$bank]) ? $bank : '';
    }

    public static function getBankLabel(): string
    {
        $bank = self::getBank();
        $banks = self::banks();

        return $bank !== '' ? ($banks[$bank] ?? $bank) : '';
    }

    public static function getBankShortLabel(): string
    {
        return self::getBank();
    }

    public static function getAccountNumber(): string
    {
        return self::sanitizeAccount((string) self::all()['account_number']);
    }

    public static function getVaNumber(): string
    {
        return self::sanitizeAccount((string) self::all()['va_number']);
    }

    /**
     * Số tài khoản thực tế dùng để tạo QR và hiển thị chuyển khoản (ưu tiên VA nếu có).
     */
    public static function getEffectiveAccount(): string
    {
        $va = self::getVaNumber();

        return $va !== '' ? $va : self::getAccountNumber();
    }

    public static function getAccountHolder(): string
    {
        return self::sanitizeHolder((string) self::all()['account_holder']);
    }

    public static function getAuthMode(): string
    {
        $mode = (string) self::all()['auth_mode'];

        return in_array($mode, [self::AUTH_HMAC, self::AUTH_APIKEY], true) ? $mode : self::AUTH_HMAC;
    }

    public static function getOrderPrefix(): string
    {
        return self::sanitizePrefix((string) self::all()['order_prefix'], 'DH');
    }

    public static function getProjectPrefix(): string
    {
        $orderPrefix = self::getOrderPrefix();
        $projectPrefix = self::sanitizePrefix((string) self::all()['project_prefix'], 'DA');

        if ($projectPrefix === $orderPrefix) {
            return $orderPrefix === 'DA' ? 'PR' : 'DA';
        }

        return $projectPrefix;
    }

    public static function isTestMode(): bool
    {
        return (bool) self::all()['test_mode'];
    }

    public static function getWebhookSecret(): ?string
    {
        $enc = (string) self::all()['webhook_secret_enc'];
        if ($enc === '') {
            return null;
        }

        $plain = SecretVault::decrypt($enc, self::CTX_WEBHOOK);

        return ($plain !== null && $plain !== '') ? $plain : null;
    }

    public static function hasWebhookSecret(): bool
    {
        return self::getWebhookSecret() !== null;
    }

    /**
     * @return array{state:string,last4:string}
     */
    public static function getWebhookSecretState(): array
    {
        return self::inspectSecret((string) self::all()['webhook_secret_enc'], self::CTX_WEBHOOK);
    }

    public static function getApiToken(): ?string
    {
        $enc = (string) self::all()['api_token_enc'];
        if ($enc === '') {
            return null;
        }

        $plain = SecretVault::decrypt($enc, self::CTX_API_TOKEN);

        return ($plain !== null && $plain !== '') ? $plain : null;
    }

    /**
     * @return array{state:string,last4:string}
     */
    public static function getApiTokenState(): array
    {
        return self::inspectSecret((string) self::all()['api_token_enc'], self::CTX_API_TOKEN);
    }

    /**
     * Kiểm tra đủ cấu hình tối thiểu để nhận chuyển khoản tự động.
     */
    public static function isConfigured(): bool
    {
        return self::getBank() !== ''
            && self::getEffectiveAccount() !== ''
            && self::hasWebhookSecret();
    }

    public static function sanitizeAccount(string $value): string
    {
        return (string) preg_replace('/[^0-9A-Za-z]/', '', trim($value));
    }

    public static function sanitizeHolder(string $value): string
    {
        $clean = sanitize_text_field($value);
        $clean = remove_accents($clean);
        $clean = (string) preg_replace('/\s+/', ' ', trim($clean));

        return strtoupper($clean);
    }

    public static function isValidPrefix(string $value): bool
    {
        return (bool) preg_match('/^[A-Z]{2,5}$/', $value);
    }

    public static function sanitizePrefix(string $value, string $fallback): string
    {
        $clean = strtoupper(sanitize_text_field($value));

        return self::isValidPrefix($clean) ? $clean : $fallback;
    }

    /**
     * @return array{state:string,last4:string}
     */
    private static function inspectSecret(string $enc, string $context): array
    {
        if ($enc === '') {
            return ['state' => 'empty', 'last4' => ''];
        }

        $plain = SecretVault::decrypt($enc, $context);
        if ($plain === null || $plain === '') {
            return ['state' => 'broken', 'last4' => ''];
        }

        return ['state' => 'ok', 'last4' => SecretVault::last4($plain)];
    }
}
