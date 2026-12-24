<?php

namespace App\Features\SePay;

/**
 * REST endpoint kiểm tra trạng thái thanh toán đơn hàng: GET /laca/v1/sepay/order-status.
 *
 * Yêu cầu `order_id` + `key` khớp `order_key` của đơn hàng (hash_equals).
 * Sai hoặc không phải cổng SePay trả về 404 để không tiết lộ sự tồn tại của đơn.
 */
final class OrderStatusController
{
    public const NAMESPACE = 'laca/v1';
    public const ROUTE = '/sepay/order-status';

    public function registerRoutes(): void
    {
        register_rest_route(
            self::NAMESPACE,
            self::ROUTE,
            [
                'methods'             => \WP_REST_Server::READABLE,
                'callback'            => [$this, 'handle'],
                // WHY: Endpoint phục vụ polling trên trang cảm ơn (kể cả khách không đăng nhập),
                // xác thực bằng `order_key` qua hash_equals() trong callback và trả 404 nếu sai.
                'permission_callback' => '__return_true',
                'args'                => [
                    'order_id' => [
                        'required'          => true,
                        'sanitize_callback' => 'absint',
                    ],
                    'key' => [
                        'required'          => true,
                        'sanitize_callback' => 'sanitize_text_field',
                    ],
                ],
            ]
        );
    }

    public function handle(\WP_REST_Request $request): \WP_REST_Response
    {
        nocache_headers();

        $orderId = absint($request->get_param('order_id'));
        $key = sanitize_text_field((string) $request->get_param('key'));

        if ($orderId <= 0 || $key === '' || !function_exists('wc_get_order')) {
            return $this->notFound();
        }

        $order = wc_get_order($orderId);
        if (!$order instanceof \WC_Order) {
            return $this->notFound();
        }

        $orderKey = (string) $order->get_order_key();
        if ($orderKey === '' || !hash_equals($orderKey, $key)) {
            return $this->notFound();
        }

        if ($order->get_payment_method() !== Settings::GATEWAY_ID) {
            return $this->notFound();
        }

        $total = (int) round((float) $order->get_total());
        $paid = max(0, (int) $order->get_meta(PaymentMatcher::META_PAID, true));
        $wcStatus = $order->get_status();

        if ($order->is_paid() || in_array($wcStatus, ['processing', 'completed'], true)) {
            $status = 'paid';
            if ($paid < $total) {
                $paid = $total;
            }
        } elseif ($paid > 0 && $paid < $total) {
            $status = 'underpaid';
        } else {
            $status = 'pending';
        }

        $response = new \WP_REST_Response(
            [
                'status' => $status,
                'paid'   => $paid,
                'total'  => $total,
            ],
            200
        );
        $response->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');

        return $response;
    }

    private function notFound(): \WP_REST_Response
    {
        $response = new \WP_REST_Response(['code' => 'not_found'], 404);
        $response->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');

        return $response;
    }
}
