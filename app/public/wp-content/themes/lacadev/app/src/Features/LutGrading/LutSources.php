<?php

namespace App\Features\LutGrading;

use WP_Error;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Curated free LUT & overlay source lists with admin "downloaded" checklist, per-source notes,
 * and custom user-added sources (`laca_lut_sources_state`, autoload = no).
 */
class LutSources
{
    public const OPTION_KEY      = 'laca_lut_sources_state';
    public const GROUP_LUT       = 'lut';
    public const GROUP_OVERLAY   = 'overlay';
    public const MAX_CUSTOM      = 30;
    public const MAX_NOTE_LENGTH = 500;

    public static function normalizeGroup(?string $group): string
    {
        return $group === self::GROUP_OVERLAY ? self::GROUP_OVERLAY : self::GROUP_LUT;
    }

    /**
     * Built-in curated LUT & overlay sources (defined inside a function so gettext runs after textdomain load).
     *
     * @return array<int, array{id: string, group: string, name: string, url: string, note_default: string, license_hint: string, warning: bool}>
     */
    public static function getDefaultSources(?string $group = null): array
    {
        $all = [
            // --- LUT sources ---
            [
                'id'           => 'createthat_ai',
                'group'        => self::GROUP_LUT,
                'name'         => 'createthat.ai',
                'url'          => 'https://createthat.ai/free-luts',
                'note_default' => __('LUT cho ảnh (portrait, film, wedding, night…), có xem trước trên ảnh.', 'laca'),
                'license_hint' => __('Miễn phí tải về (xem điều khoản từng gói trên trang).', 'laca'),
                'warning'      => false,
            ],
            [
                'id'           => 'on1_free_luts',
                'group'        => self::GROUP_LUT,
                'name'         => 'ON1 Free LUT Packs',
                'url'          => 'https://www.on1.com/free/luts/',
                'note_default' => __('10 gói × 10 LUT (Color & Mood, Cinematic, Portrait, Moody, B&W…).', 'laca'),
                'license_hint' => __('Thường cấm phát hành lại.', 'laca'),
                'warning'      => false,
            ],
            [
                'id'           => 'luttie',
                'group'        => self::GROUP_LUT,
                'name'         => 'Luttie',
                'url'          => 'https://luttie.app/luts',
                'note_default' => __('37+ LUT, có xem trước trên ảnh.', 'laca'),
                'license_hint' => __('Dùng thương mại được.', 'laca'),
                'warning'      => false,
            ],
            [
                'id'           => 'clipabay',
                'group'        => self::GROUP_LUT,
                'name'         => 'Clipabay',
                'url'          => 'https://www.clipabay.com/free-luts',
                'note_default' => __('16 LUT cinematic (Warm Film, Teal & Orange, Golden Hour…).', 'laca'),
                'license_hint' => __('CC0.', 'laca'),
                'warning'      => false,
            ],
            [
                'id'           => 'cubelut',
                'group'        => self::GROUP_LUT,
                'name'         => 'Cubelut',
                'url'          => 'https://cubelut.com',
                'note_default' => __('Cộng đồng chia sẻ (cinematic, film, portrait, travel).', 'laca'),
                'license_hint' => __('CC BY 4.0 (ghi công).', 'laca'),
                'warning'      => false,
            ],
            [
                'id'           => 'daedal',
                'group'        => self::GROUP_LUT,
                'name'         => 'DAEDAL',
                'url'          => 'https://daedal.art/luts',
                'note_default' => __('Wedding, cinematic, commercial.', 'laca'),
                'license_hint' => __('CC0.', 'laca'),
                'warning'      => false,
            ],
            [
                'id'           => 'vanpelt_studio',
                'group'        => self::GROUP_LUT,
                'name'         => 'Vanpelt Studio',
                'url'          => 'https://vanpelt.studio/free-luts',
                'note_default' => __('LUT cho footage log/flat — không hợp ảnh thường.', 'laca'),
                'license_hint' => __('Chỉ dùng cho video log/flat (cảnh báo).', 'laca'),
                'warning'      => true,
            ],
            // --- Overlay sources ---
            [
                'id'           => 'behance_retro_grain',
                'group'        => self::GROUP_OVERLAY,
                'name'         => '20 FREE Retro Film Grain Textures — Behance',
                'url'          => 'https://www.behance.net/search/projects?search=free%20film%20grain%20textures',
                'note_default' => __('Hạt phim + bụi (film grain & dust textures từ cộng đồng thiết kế).', 'laca'),
                'license_hint' => __('Kiểm tra giấy phép từng tác giả trên trang dự án.', 'laca'),
                'warning'      => false,
            ],
            [
                'id'           => 'pixel_surplus_textures',
                'group'        => self::GROUP_OVERLAY,
                'name'         => 'Pixel Surplus — Free film grain / dust textures',
                'url'          => 'https://pixelsurplus.com/collections/free-textures',
                'note_default' => __('Hạt phim + bụi (bộ sưu tập texture miễn phí, có gói 20 Free Film Grain Textures).', 'laca'),
                'license_hint' => __('Nhiều gói chỉ cho dùng, không cho phát hành lại.', 'laca'),
                'warning'      => false,
            ],
            [
                'id'           => 'spoon_graphics_dust',
                'group'        => self::GROUP_OVERLAY,
                'name'         => 'Spoon Graphics — 30 Free Film Dust Textures',
                'url'          => 'https://blog.spoongraphics.co.uk/freebies/30-free-film-dust-textures-add-dirty-effects-work',
                'note_default' => __('30 texture bụi + xước film nền đen (dùng chế độ Screen).', 'laca'),
                'license_hint' => __('Miễn phí cho dự án cá nhân & thương mại (không phát hành lại).', 'laca'),
                'warning'      => false,
            ],
            [
                'id'           => 'filtergrade_light_leaks',
                'group'        => self::GROUP_OVERLAY,
                'name'         => 'FilterGrade — FREE 35mm Film Light Leaks',
                'url'          => 'https://filtergrade.com/product-category/freebies/',
                'note_default' => __('Lọt sáng (light leak) scan từ phim 35mm.', 'laca'),
                'license_hint' => __('Kiểm tra điều khoản từng gói trên FilterGrade.', 'laca'),
                'warning'      => false,
            ],
            [
                'id'           => 'giggster_light_leaks',
                'group'        => self::GROUP_OVERLAY,
                'name'         => 'Giggster — 22 Free Light Leaks',
                'url'          => 'https://giggster.com/guide/free-light-leaks/',
                'note_default' => __('22 lớp phủ lọt sáng (light leak) độ phân giải cao.', 'laca'),
                'license_hint' => __('Tự kiểm tra điều khoản sử dụng trên trang nguồn.', 'laca'),
                'warning'      => false,
            ],
            [
                'id'           => 'createthat_overlays',
                'group'        => self::GROUP_OVERLAY,
                'name'         => 'createthat.ai — Free Overlays (film grain, dust, VHS)',
                'url'          => 'https://www.createthat.ai/free-overlays',
                'note_default' => __('Hạt phim + bụi + hiệu ứng VHS miễn phí.', 'laca'),
                'license_hint' => __('Miễn phí tải về (xem điều khoản từng gói trên trang).', 'laca'),
                'warning'      => false,
            ],
        ];

        if ($group === null) {
            return $all;
        }
        $target = self::normalizeGroup($group);
        return array_values(array_filter($all, static fn (array $item): bool => $item['group'] === $target));
    }

    /**
     * Read raw stored state option safely.
     *
     * @return array{states: array<string, array{done: bool, note: string, updated_at: int, updated_by: int}>, custom: array<int, array{id: string, group: string, name: string, url: string}>}
     */
    public static function getRawState(): array
    {
        $raw = get_option(self::OPTION_KEY, []);
        if (!is_array($raw)) {
            $raw = [];
        }

        $states    = [];
        $rawStates = isset($raw['states']) && is_array($raw['states']) ? $raw['states'] : [];
        foreach ($rawStates as $sid => $st) {
            $key = sanitize_key((string) $sid);
            if ($key === '' || !is_array($st)) {
                continue;
            }
            $states[$key] = [
                'done'       => !empty($st['done']),
                'note'       => isset($st['note']) && is_scalar($st['note']) ? (string) $st['note'] : '',
                'updated_at' => isset($st['updated_at']) ? (int) $st['updated_at'] : 0,
                'updated_by' => isset($st['updated_by']) ? (int) $st['updated_by'] : 0,
            ];
        }

        $custom    = [];
        $rawCustom = isset($raw['custom']) && is_array($raw['custom']) ? $raw['custom'] : [];
        foreach ($rawCustom as $item) {
            if (!is_array($item)) {
                continue;
            }
            $id    = isset($item['id']) && is_scalar($item['id']) ? sanitize_key((string) $item['id']) : '';
            $name  = isset($item['name']) && is_scalar($item['name']) ? sanitize_text_field((string) $item['name']) : '';
            $url   = isset($item['url']) && is_scalar($item['url']) ? self::validateHttpUrl((string) $item['url']) : '';
            $group = isset($item['group']) && is_scalar($item['group'])
                ? self::normalizeGroup((string) $item['group'])
                : self::GROUP_LUT;
            if ($id === '' || $name === '' || $url === '') {
                continue;
            }
            $custom[] = [
                'id'    => $id,
                'group' => $group,
                'name'  => $name,
                'url'   => $url,
            ];
        }

        return [
            'states' => $states,
            'custom' => $custom,
        ];
    }

    /**
     * Validate a strict http:// or https:// URL; returns normalized URL or empty string.
     */
    public static function validateHttpUrl(string $rawUrl): string
    {
        $trimmed = trim($rawUrl);
        if ($trimmed === '') {
            return '';
        }
        $lower = strtolower($trimmed);
        if (!str_starts_with($lower, 'http://') && !str_starts_with($lower, 'https://')) {
            return '';
        }
        $clean = esc_url_raw($trimmed, ['http', 'https']);
        if ($clean === '' || filter_var($clean, FILTER_VALIDATE_URL) === false) {
            return '';
        }
        $parts  = wp_parse_url($clean);
        $scheme = is_array($parts) && isset($parts['scheme']) ? strtolower((string) $parts['scheme']) : '';
        $host   = is_array($parts) && isset($parts['host']) ? (string) $parts['host'] : '';
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            return '';
        }
        return $clean;
    }

    /**
     * Combined list of default + custom sources hydrated with their saved state, optionally filtered by group.
     *
     * @return array<int, array{id: string, group: string, name: string, url: string, note_default: string, license_hint: string, warning: bool, is_custom: bool, done: bool, note: string, updated_at: int, updated_by: int}>
     */
    public static function getAllWithState(?string $group = null): array
    {
        $stored = self::getRawState();
        $states = $stored['states'];
        $rows   = [];

        foreach (self::getDefaultSources($group) as $src) {
            $st     = $states[$src['id']] ?? ['done' => false, 'note' => '', 'updated_at' => 0, 'updated_by' => 0];
            $rows[] = [
                'id'           => $src['id'],
                'group'        => $src['group'],
                'name'         => $src['name'],
                'url'          => $src['url'],
                'note_default' => $src['note_default'],
                'license_hint' => $src['license_hint'],
                'warning'      => $src['warning'],
                'is_custom'    => false,
                'done'         => $st['done'],
                'note'         => $st['note'],
                'updated_at'   => $st['updated_at'],
                'updated_by'   => $st['updated_by'],
            ];
        }

        $targetGroup = $group !== null ? self::normalizeGroup($group) : null;
        foreach ($stored['custom'] as $src) {
            if ($targetGroup !== null && $src['group'] !== $targetGroup) {
                continue;
            }
            $st     = $states[$src['id']] ?? ['done' => false, 'note' => '', 'updated_at' => 0, 'updated_by' => 0];
            $rows[] = [
                'id'           => $src['id'],
                'group'        => $src['group'],
                'name'         => $src['name'],
                'url'          => $src['url'],
                'note_default' => __('Nguồn do quản trị viên tự thêm.', 'laca'),
                'license_hint' => __('Tự kiểm tra giấy phép trên trang nguồn.', 'laca'),
                'warning'      => false,
                'is_custom'    => true,
                'done'         => $st['done'],
                'note'         => $st['note'],
                'updated_at'   => $st['updated_at'],
                'updated_by'   => $st['updated_by'],
            ];
        }

        return $rows;
    }

    /**
     * Save checked (`done`) & note values for known source IDs only (unknown IDs are silently ignored).
     * When `$group` is provided, only IDs in that group are overwritten and the other group's saved states are preserved.
     *
     * @param array<string, mixed> $submittedDone  Map of source_id => truthy
     * @param array<string, mixed> $submittedNotes Map of source_id => raw note string
     */
    public static function saveStates(array $submittedDone, array $submittedNotes, int $userId, ?string $group = null): void
    {
        $stored      = self::getRawState();
        $targetGroup = $group !== null ? self::normalizeGroup($group) : null;

        $scopeIds = [];
        $otherIds = [];

        foreach (self::getDefaultSources() as $src) {
            if ($targetGroup === null || $src['group'] === $targetGroup) {
                $scopeIds[$src['id']] = true;
            } else {
                $otherIds[$src['id']] = true;
            }
        }
        foreach ($stored['custom'] as $src) {
            if ($targetGroup === null || $src['group'] === $targetGroup) {
                $scopeIds[$src['id']] = true;
            } else {
                $otherIds[$src['id']] = true;
            }
        }

        $nextStates = [];

        // Preserve untouched states from the other group
        foreach (array_keys($otherIds) as $id) {
            if (isset($stored['states'][$id])) {
                $nextStates[$id] = $stored['states'][$id];
            }
        }

        $now = time();
        foreach (array_keys($scopeIds) as $id) {
            $prev    = $stored['states'][$id] ?? ['done' => false, 'note' => '', 'updated_at' => 0, 'updated_by' => 0];
            $done    = !empty($submittedDone[$id]);
            $rawNote = isset($submittedNotes[$id]) && is_scalar($submittedNotes[$id])
                ? (string) $submittedNotes[$id]
                : '';
            $note = mb_substr(trim(sanitize_textarea_field($rawNote)), 0, self::MAX_NOTE_LENGTH);

            $changed = ($done !== $prev['done']) || ($note !== $prev['note']);
            if (!$done && $note === '') {
                continue;
            }

            $nextStates[$id] = [
                'done'       => $done,
                'note'       => $note,
                'updated_at' => $changed ? $now : ($prev['updated_at'] > 0 ? $prev['updated_at'] : $now),
                'updated_by' => $changed ? $userId : ($prev['updated_by'] > 0 ? $prev['updated_by'] : $userId),
            ];
        }

        $payload = [
            'states' => $nextStates,
            'custom' => $stored['custom'],
        ];

        if ($payload['states'] === [] && $payload['custom'] === []) {
            delete_option(self::OPTION_KEY);
        } else {
            update_option(self::OPTION_KEY, $payload, false);
        }
    }

    /**
     * Add a custom LUT or overlay source (max 30 per group, strict http/https URL).
     *
     * @return array{id: string, group: string, name: string, url: string}|WP_Error
     */
    public static function addCustomSource(string $rawName, string $rawUrl, string $group = self::GROUP_LUT)
    {
        $normGroup  = self::normalizeGroup($group);
        $stored     = self::getRawState();
        $groupCount = 0;
        foreach ($stored['custom'] as $c) {
            if ($c['group'] === $normGroup) {
                $groupCount++;
            }
        }
        if ($groupCount >= self::MAX_CUSTOM) {
            return new WP_Error(
                'lut_source_limit',
                sprintf(
                    /* translators: %d: maximum number of custom sources per group */
                    __('Đã đạt giới hạn tối đa %d nguồn tự thêm.', 'laca'),
                    self::MAX_CUSTOM
                )
            );
        }

        $name = mb_substr(trim(sanitize_text_field($rawName)), 0, 100);
        if ($name === '') {
            return new WP_Error('lut_source_empty_name', __('Vui lòng nhập tên nguồn.', 'laca'));
        }

        $url = self::validateHttpUrl($rawUrl);
        if ($url === '') {
            return new WP_Error('lut_source_invalid_url', __('URL nguồn không hợp lệ (chỉ chấp nhận http:// hoặc https://).', 'laca'));
        }

        $entry = [
            'id'    => 'c_' . strtolower(wp_generate_password(8, false, false)),
            'group' => $normGroup,
            'name'  => $name,
            'url'   => $url,
        ];

        $stored['custom'][] = $entry;
        update_option(self::OPTION_KEY, $stored, false);

        return $entry;
    }

    /**
     * Delete a custom source by ID (cannot delete default sources).
     */
    public static function deleteCustomSource(string $id): bool
    {
        $needle = sanitize_key($id);
        if ($needle === '') {
            return false;
        }

        $stored     = self::getRawState();
        $found      = false;
        $nextCustom = [];
        foreach ($stored['custom'] as $item) {
            if ($item['id'] === $needle) {
                $found = true;
                continue;
            }
            $nextCustom[] = $item;
        }

        if (!$found) {
            return false;
        }

        unset($stored['states'][$needle]);
        $stored['custom'] = array_values($nextCustom);

        if ($stored['states'] === [] && $stored['custom'] === []) {
            delete_option(self::OPTION_KEY);
        } else {
            update_option(self::OPTION_KEY, $stored, false);
        }

        return true;
    }
}
