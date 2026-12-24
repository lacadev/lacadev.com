<?php

namespace App\Features\SePay;

/**
 * Dựng nội dung chuyển khoản và URL ảnh VietQR theo chuẩn SePay.
 *
 * URL chuẩn: https://vietqr.app/img?acc={acc}&bank={bank}&amount={amount}&des={des}&template=compact
 */
final class QrBuilder
{
    private const BASE_URL = 'https://vietqr.app/img';

    /**
     * Dựng nội dung chuyển khoản từ mã thanh toán.
     * Ngân hàng VietinBank cá nhân bắt buộc có tiền tố SEVQR.
     */
    public static function buildTransferContent(string $code, ?string $bank = null): string
    {
        $cleanCode = trim(preg_replace('/\s+/', ' ', $code));
        $targetBank = $bank !== null ? $bank : Settings::getBank();

        if ($targetBank === 'VietinBank' && stripos($cleanCode, 'SEVQR ') !== 0 && strcasecmp($cleanCode, 'SEVQR') !== 0) {
            return 'SEVQR ' . $cleanCode;
        }

        return $cleanCode;
    }

    /**
     * Dựng mã thanh toán đơn hàng WooCommerce (vd DH123).
     */
    public static function buildOrderCode(int $orderId): string
    {
        return Settings::getOrderPrefix() . max(0, $orderId);
    }

    /**
     * Dựng mã thanh toán dự án (vd DA245).
     */
    public static function buildProjectCode(int $projectId): string
    {
        return Settings::getProjectPrefix() . max(0, $projectId);
    }

    /**
     * Dựng URL ảnh VietQR với mã hoá query đúng 1 lần theo RFC 3986 (không encode 2 lần).
     */
    public static function buildUrl(int $amount, string $content, ?string $bank = null, ?string $account = null): string
    {
        $targetBank = $bank !== null ? $bank : Settings::getBank();
        $targetAccount = $account !== null ? $account : Settings::getEffectiveAccount();

        if ($targetBank === '' || $targetAccount === '') {
            return '';
        }

        $params = [
            'acc'      => $targetAccount,
            'bank'     => $targetBank,
            'amount'   => max(0, $amount),
            'des'      => $content,
            'template' => 'compact',
        ];

        return self::BASE_URL . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }
}
