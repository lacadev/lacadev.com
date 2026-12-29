<?php
/**
 * Content Block Patterns (HUB-CONTENT-44 Part E).
 *
 * Registers category `laca-content` ("Laca – mẫu bài") and 4 editorial patterns:
 * - `laca/trip-report`
 * - `laca/one-minute-place`
 * - `laca/pillar-article`
 * - `laca/service-sections`
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('laca_pattern_block_comment')) {
    /**
     * Build a valid self-closing Gutenberg dynamic block comment.
     *
     * @param string               $block_name Full block name, e.g. `lacadev/tip-box-block`.
     * @param array<string, mixed> $attrs      Block attributes.
     */
    function laca_pattern_block_comment(string $block_name, array $attrs = []): string
    {
        if (empty($attrs)) {
            return '<!-- wp:' . $block_name . ' /-->';
        }
        $json = wp_json_encode($attrs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return '<!-- wp:' . $block_name . ' ' . (is_string($json) ? $json : '{}') . ' /-->';
    }
}

if (!function_exists('laca_pattern_heading')) {
    /**
     * Build a valid core/heading H2 block.
     */
    function laca_pattern_heading(string $text): string
    {
        return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html($text) . "</h2>\n<!-- /wp:heading -->";
    }
}

if (!function_exists('laca_pattern_paragraph')) {
    /**
     * Build a valid core/paragraph block.
     */
    function laca_pattern_paragraph(string $text): string
    {
        return "<!-- wp:paragraph -->\n<p>" . esc_html($text) . "</p>\n<!-- /wp:paragraph -->";
    }
}

if (!function_exists('laca_register_content_block_patterns')) {
    /**
     * Register `laca-content` pattern category and the 4 editorial content patterns.
     */
    function laca_register_content_block_patterns(): void
    {
        if (!function_exists('register_block_pattern') || !function_exists('register_block_pattern_category')) {
            return;
        }

        register_block_pattern_category('laca-content', [
            'label' => __('Laca – mẫu bài', 'laca'),
        ]);

        // 1. Nhật ký một chuyến đi (`laca/trip-report`)
        $trip_report_content = implode("\n\n", [
            laca_pattern_block_comment('lacadev/trip-facts-block'),
            laca_pattern_paragraph(__('[cần điền] Mở đầu ngắn gọn về lý do lên đường, thời điểm đi và cảm giác chung của chuyến đi.', 'laca')),
            laca_pattern_heading(__('Lịch trình từng ngày', 'laca')),
            laca_pattern_block_comment('lacadev/route-timeline-block', [
                'title' => __('Lịch trình từng ngày', 'laca'),
                'days'  => [
                    [
                        'label'    => __('Ngày 1', 'laca'),
                        'title'    => __('[cần điền] Điểm đi → Điểm đến', 'laca'),
                        'distance' => __('[cần điền] km', 'laca'),
                        'note'     => __('[cần điền] Ghi chú chặng đường, điểm dừng chân, tình trạng đường.', 'laca'),
                    ],
                    [
                        'label'    => __('Ngày 2', 'laca'),
                        'title'    => __('[cần điền] Chặng tiếp theo', 'laca'),
                        'distance' => __('[cần điền] km', 'laca'),
                        'note'     => __('[cần điền] Ghi chú chặng đường và trải nghiệm đáng nhớ.', 'laca'),
                    ],
                ],
            ]),
            laca_pattern_heading(__('Chi phí', 'laca')),
            laca_pattern_block_comment('lacadev/trip-cost-block', [
                'title'  => __('Chi phí thực tế', 'laca'),
                'people' => 2,
                'year'   => gmdate('Y'),
                'items'  => [
                    [
                        'group'  => 'fuel',
                        'name'   => __('[cần điền] Xăng xe / di chuyển', 'laca'),
                        'amount' => 0,
                    ],
                    [
                        'group'  => 'stay',
                        'name'   => __('[cần điền] Lưu trú', 'laca'),
                        'amount' => 0,
                    ],
                    [
                        'group'  => 'food',
                        'name'   => __('[cần điền] Ăn uống', 'laca'),
                        'amount' => 0,
                    ],
                ],
            ]),
            laca_pattern_heading(__('Mang theo gì', 'laca')),
            laca_pattern_block_comment('lacadev/gear-list-block', [
                'title'   => __('Đồ mang theo', 'laca'),
                'variant' => 'grid',
                'groups'  => [
                    [
                        'title' => __('Đồ thiết yếu', 'laca'),
                        'items' => [
                            [
                                'name'      => __('[cần điền] Tên món đồ', 'laca'),
                                'reason'    => __('[cần điền] Lý do nên mang theo trong chuyến này.', 'laca'),
                                'url'       => '',
                                'affiliate' => false,
                                'imageId'   => 0,
                                'imageUrl'  => '',
                            ],
                        ],
                    ],
                ],
            ]),
            laca_pattern_block_comment('lacadev/photo-album-block', [
                'layout' => 'mosaic',
                'title'  => __('[cần điền] Bộ ảnh chuyến đi', 'laca'),
                'images' => [],
            ]),
            laca_pattern_block_comment('lacadev/tip-box-block', [
                'title'   => __('Mẹo cho người đi sau', 'laca'),
                'content' => __('[cần điền] Những lưu ý thực tế về thời tiết, giờ xuất phát, chỗ ăn nghỉ hoặc đoạn đường cần cẩn thận.', 'laca'),
            ]),
        ]);

        register_block_pattern('laca/trip-report', [
            'title'       => __('Nhật ký một chuyến đi', 'laca'),
            'description' => __('Khung bài nhật ký hành trình đầy đủ: thông tin chuyến đi, lịch trình, chi phí, đồ mang theo, album ảnh và mẹo.', 'laca'),
            'categories'  => ['laca-content'],
            'postTypes'   => ['post'],
            'content'     => $trip_report_content,
        ]);

        // 2. Một phút một nơi (`laca/one-minute-place`)
        $one_minute_content = implode("\n\n", [
            laca_pattern_block_comment('lacadev/photo-album-block', [
                'layout' => 'strip',
                'title'  => __('[cần điền] Tên địa điểm', 'laca'),
                'images' => [],
            ]),
            laca_pattern_paragraph(__('[cần điền] Viết ngắn gọn trong tối đa 120 chữ về một khoảnh khắc hoặc chi tiết đáng nhớ nhất tại nơi này.', 'laca')),
            laca_pattern_block_comment('lacadev/trip-facts-block', [
                'hiddenFields' => ['route', 'distance', 'cost', 'difficulty'],
            ]),
        ]);

        register_block_pattern('laca/one-minute-place', [
            'title'       => __('Một phút một nơi', 'laca'),
            'description' => __('Bài ngắn đọc trong 1 phút: dải ảnh, một đoạn ngắn ≤ 120 chữ và thẻ thông tin chuyến đi rút gọn.', 'laca'),
            'categories'  => ['laca-content'],
            'postTypes'   => ['post'],
            'content'     => $one_minute_content,
        ]);

        // 3. Bài trụ cột (SEO) (`laca/pillar-article`)
        $pillar_content = implode("\n\n", [
            laca_pattern_block_comment('lacadev/seo-toc-block', [
                'title'        => __('Mục lục nội dung', 'laca'),
                'titleWrapper' => 'h2',
                'listStyle'    => 'ul',
            ]),
            laca_pattern_paragraph(__('[cần điền] Đoạn tóm tắt nhanh vấn đề bài viết giải quyết và ai nên đọc bài này.', 'laca')),
            laca_pattern_heading(__('[cần điền] Phần 1: Bối cảnh & khái niệm cốt lõi', 'laca')),
            laca_pattern_paragraph(__('[cần điền] Nội dung phân tích phần 1.', 'laca')),
            laca_pattern_heading(__('[cần điền] Phần 2: Các bước thực hiện chi tiết', 'laca')),
            laca_pattern_paragraph(__('[cần điền] Nội dung phân tích phần 2.', 'laca')),
            laca_pattern_heading(__('[cần điền] Phần 3: Lỗi thường gặp & cách tránh', 'laca')),
            laca_pattern_paragraph(__('[cần điền] Nội dung phân tích phần 3.', 'laca')),
            laca_pattern_heading(__('[cần điền] Phần 4: Kết luận & checklist áp dụng', 'laca')),
            laca_pattern_paragraph(__('[cần điền] Nội dung phân tích phần 4.', 'laca')),
            laca_pattern_block_comment('lacadev/tip-box-block', [
                'title'   => __('Ghi chú nhanh', 'laca'),
                'content' => __('[cần điền] Tóm gọn 1–2 lưu ý quan trọng nhất trước khi áp dụng.', 'laca'),
            ]),
            laca_pattern_heading(__('Đọc tiếp theo chủ đề', 'laca')),
            laca_pattern_block_comment('lacadev/post-feed-block', [
                'variant' => 'list',
                'count'   => 4,
            ]),
            laca_pattern_block_comment('lacadev/cta-band-block', [
                'title'       => __('Cần hỗ trợ triển khai cho website của bạn?', 'laca'),
                'description' => __('[cần điền] Mô tả ngắn gọn dịch vụ liên quan đến chủ đề bài viết.', 'laca'),
                'primaryText' => __('Xem dịch vụ', 'laca'),
                'primaryUrl'  => '/dich-vu/',
                'layout'      => 'stack',
            ]),
        ]);

        register_block_pattern('laca/pillar-article', [
            'title'       => __('Bài trụ cột (SEO)', 'laca'),
            'description' => __('Khung bài chuyên sâu chuẩn SEO: mục lục, tóm tắt, 4 mục H2, hộp lưu ý, bài đọc tiếp và dải CTA.', 'laca'),
            'categories'  => ['laca-content'],
            'postTypes'   => ['post', 'page'],
            'content'     => $pillar_content,
        ]);

        // 4. Các khối trang dịch vụ (`laca/service-sections`)
        $service_sections_content = implode("\n\n", [
            laca_pattern_block_comment('lacadev/pricing-block', [
                'title'       => __('Bảng giá tham khảo', 'laca'),
                'description' => __('[cần điền] Giải thích ngắn cách chọn gói phù hợp.', 'laca'),
                'plans'       => [
                    [
                        'name'       => __('Gói Cơ bản', 'laca'),
                        'summary'    => __('[cần điền] Phù hợp cho nhu cầu khởi đầu.', 'laca'),
                        'price'      => __('[cần điền]', 'laca'),
                        'features'   => __("[cần điền] Hạng mục 1\n[cần điền] Hạng mục 2\n[cần điền] Hạng mục 3", 'laca'),
                        'buttonText' => __('Trao đổi gói này', 'laca'),
                        'buttonUrl'  => '/lien-he/',
                        'featured'   => false,
                    ],
                    [
                        'name'       => __('Gói Tiêu chuẩn', 'laca'),
                        'summary'    => __('[cần điền] Lựa chọn cân bằng nhất cho đa số dự án.', 'laca'),
                        'price'      => __('[cần điền]', 'laca'),
                        'features'   => __("[cần điền] Toàn bộ gói Cơ bản\n[cần điền] Hạng mục mở rộng 1\n[cần điền] Hạng mục mở rộng 2", 'laca'),
                        'buttonText' => __('Trao đổi gói này', 'laca'),
                        'buttonUrl'  => '/lien-he/',
                        'featured'   => true,
                    ],
                    [
                        'name'       => __('Gói Nâng cao', 'laca'),
                        'summary'    => __('[cần điền] Tùy biến sâu theo bài toán riêng.', 'laca'),
                        'price'      => __('[cần điền]', 'laca'),
                        'features'   => __("[cần điền] Toàn bộ gói Tiêu chuẩn\n[cần điền] Tích hợp & tối ưu nâng cao\n[cần điền] Hỗ trợ đồng hành dài hạn", 'laca'),
                        'buttonText' => __('Trao đổi gói này', 'laca'),
                        'buttonUrl'  => '/lien-he/',
                        'featured'   => false,
                    ],
                ],
            ]),
            laca_pattern_block_comment('lacadev/process-block', [
                'title'       => __('Quy trình làm việc', 'laca'),
                'description' => __('[cần điền] Các bước phối hợp rõ ràng từ lúc trao đổi đến khi bàn giao.', 'laca'),
                'steps'       => [
                    [
                        'num'   => '01',
                        'title' => __('Khảo sát & chốt phạm vi', 'laca'),
                        'desc'  => __('[cần điền] Trao đổi mục tiêu, hiện trạng và các đầu việc cụ thể.', 'laca'),
                    ],
                    [
                        'num'   => '02',
                        'title' => __('Thiết kế & cấu trúc', 'laca'),
                        'desc'  => __('[cần điền] Dựng khung giao diện và cấu trúc dữ liệu.', 'laca'),
                    ],
                    [
                        'num'   => '03',
                        'title' => __('Triển khai & kiểm thử', 'laca'),
                        'desc'  => __('[cần điền] Lập trình, kiểm tốc độ, SEO kỹ thuật và đa thiết bị.', 'laca'),
                    ],
                    [
                        'num'   => '04',
                        'title' => __('Bàn giao & hướng dẫn', 'laca'),
                        'desc'  => __('[cần điền] Bàn giao quyền quản trị, tài liệu sử dụng và bảo hành.', 'laca'),
                    ],
                ],
            ]),
            laca_pattern_block_comment('lacadev/compare-table-block', [
                'eyebrow'    => __('So sánh nhanh', 'laca'),
                'title'      => __('[cần điền] So sánh các phương án triển khai', 'laca'),
                'options'    => [
                    [
                        'name'        => __('[cần điền] Phương án A', 'laca'),
                        'recommended' => false,
                    ],
                    [
                        'name'        => __('[cần điền] Phương án B', 'laca'),
                        'recommended' => true,
                    ],
                ],
                'rows'       => [
                    [
                        'label'  => __('[cần điền] Tiêu chí 1', 'laca'),
                        'values' => [__('[cần điền]', 'laca'), __('[cần điền]', 'laca')],
                    ],
                    [
                        'label'  => __('[cần điền] Tiêu chí 2', 'laca'),
                        'values' => [__('[cần điền]', 'laca'), __('[cần điền]', 'laca')],
                    ],
                ],
                'picksTitle' => __('Nên chọn gì khi…', 'laca'),
                'picks'      => [
                    [
                        'scenario' => __('[cần điền] Tình huống phù hợp phương án A', 'laca'),
                        'choice'   => __('[cần điền] Phương án A', 'laca'),
                    ],
                    [
                        'scenario' => __('[cần điền] Tình huống phù hợp phương án B', 'laca'),
                        'choice'   => __('[cần điền] Phương án B', 'laca'),
                    ],
                ],
            ]),
            laca_pattern_block_comment('lacadev/testimonial-block', [
                'eyebrow' => __('Khách hàng nói gì', 'laca'),
                'title'   => __('Nhận xét từ các dự án đã làm', 'laca'),
                'mode'    => 'auto',
                'layout'  => 'grid',
                'count'   => 3,
            ]),
            laca_pattern_block_comment('lacadev/cta-band-block', [
                'title'       => __('Sẵn sàng bắt đầu dự án của bạn?', 'laca'),
                'description' => __('[cần điền] Gửi yêu cầu ngắn gọn để nhận phản hồi và báo giá chi tiết.', 'laca'),
                'primaryText' => __('Gửi yêu cầu', 'laca'),
                'primaryUrl'  => '/lien-he/',
                'layout'      => 'inline',
            ]),
        ]);

        register_block_pattern('laca/service-sections', [
            'title'       => __('Các khối trang dịch vụ', 'laca'),
            'description' => __('Bộ 5 khối chuẩn cho trang dịch vụ: bảng giá 3 gói, quy trình, bảng so sánh, nhận xét và dải CTA.', 'laca'),
            'categories'  => ['laca-content'],
            'postTypes'   => ['service'],
            'content'     => $service_sections_content,
        ]);
    }
}
add_action('init', 'laca_register_content_block_patterns', 20);
