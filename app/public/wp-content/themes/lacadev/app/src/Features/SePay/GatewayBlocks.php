<?php

namespace App\Features\SePay;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * Tích hợp cổng SePay vào WooCommerce Checkout Block.
 */
final class GatewayBlocks extends AbstractPaymentMethodType
{
    /**
     * @var string
     */
    protected $name = Settings::GATEWAY_ID;

    public function initialize(): void
    {
        $stored = get_option('woocommerce_' . Settings::GATEWAY_ID . '_settings', []);
        $this->settings = is_array($stored) ? $stored : [];
    }

    public function is_active(): bool
    {
        if (($this->settings['enabled'] ?? 'no') !== 'yes') {
            return false;
        }

        if (!Settings::isConfigured()) {
            return false;
        }

        if (!function_exists('get_woocommerce_currency') || get_woocommerce_currency() !== 'VND') {
            return false;
        }

        return true;
    }

    /**
     * @return string[]
     */
    public function get_payment_method_script_handles(): array
    {
        $themeRootDir = dirname(get_stylesheet_directory());
        $themeRootUri = dirname(get_stylesheet_directory_uri());
        $scriptPath = $themeRootDir . '/dist/sepay-blocks.js';
        $scriptUrl = $themeRootUri . '/dist/sepay-blocks.js';
        $version = file_exists($scriptPath) ? (string) filemtime($scriptPath) : '1.0.0';

        $deps = [
            'wc-blocks-registry',
            'wc-settings',
            'wp-element',
            'wp-html-entities',
            'wp-i18n',
        ];

        $assetFile = $themeRootDir . '/dist/sepay-blocks.asset.php';
        if (file_exists($assetFile)) {
            $asset = require $assetFile;
            if (is_array($asset) && !empty($asset['dependencies'])) {
                $deps = array_values(array_unique(array_merge($deps, (array) $asset['dependencies'])));
            }
            if (is_array($asset) && !empty($asset['version'])) {
                $version = (string) $asset['version'];
            }
        }

        wp_register_script(
            'laca-sepay-blocks',
            $scriptUrl,
            $deps,
            $version,
            true
        );

        return ['laca-sepay-blocks'];
    }

    /**
     * @return array<string,mixed>
     */
    public function get_payment_method_data(): array
    {
        $defaultTitle = __('Chuyển khoản / quét mã QR', 'laca');
        $defaultDesc = __('Quét mã VietQR hoặc chuyển khoản ngân hàng. Hệ thống tự động xác nhận trong 1–2 phút.', 'laca');

        return [
            'title'       => (string) $this->get_setting('title', $defaultTitle),
            'description' => (string) $this->get_setting('description', $defaultDesc),
            'supports'    => ['products'],
        ];
    }
}
