<?php
/**
 * Newsletter Lead Magnet Helpers (HUB-CONTENT-44 Part D).
 *
 * Single source of truth for reading `laca_lead_magnets` from Theme Options,
 * validating keys strictly (`^[a-z0-9-]+$`), and exposing ONLY `{key, title}`
 * (never attachment IDs or URLs) to the Gutenberg editor.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('laca_get_lead_magnets')) {
    /**
     * Read all configured lead magnets from Theme Options (`laca_lead_magnets`).
     * Cached statically per request so fallback `wp_options` queries run at most once.
     *
     * @param bool $force_refresh Optional. Bypass static in-request cache.
     * @return array<int, array{key: string, title: string, file_id: int}>
     */
    function laca_get_lead_magnets(bool $force_refresh = false): array
    {
        static $cache = null;
        if (!$force_refresh && $cache !== null) {
            return $cache;
        }

        $raw = [];
        if (function_exists('carbon_get_theme_option')) {
            $val = carbon_get_theme_option('laca_lead_magnets');
            if (is_array($val)) {
                $raw = $val;
            }
        }

        // Fallback when Carbon Fields container has not booted yet (e.g. very early CLI calls).
        if (empty($raw)) {
            global $wpdb;
            $like = $wpdb->esc_like('_laca_lead_magnets|') . '%';
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $rows = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s",
                    $like
                ),
                ARRAY_A
            );
            $grouped = [];
            if (is_array($rows)) {
                foreach ($rows as $r) {
                    $opt_name = (string) ($r['option_name'] ?? '');
                    if (preg_match('/^_laca_lead_magnets\|(key|title|file)\|(\d+)\|\d+\|value$/', $opt_name, $m)) {
                        $grouped[(int) $m[2]][$m[1]] = (string) ($r['option_value'] ?? '');
                    }
                }
            }
            ksort($grouped);
            $raw = array_values($grouped);
        }

        $items = [];
        $seen  = [];
        foreach ($raw as $row) {
            if (!is_array($row)) {
                continue;
            }
            $raw_key = strtolower(trim((string) ($row['key'] ?? '')));
            if ($raw_key === '' || preg_match('/^[a-z0-9-]+$/', $raw_key) !== 1) {
                continue;
            }
            $key = sanitize_key($raw_key);
            if ($key === '' || isset($seen[$key])) {
                continue;
            }
            $title   = sanitize_text_field(trim((string) ($row['title'] ?? '')));
            $file_id = absint($row['file'] ?? 0);
            if ($title === '' || $file_id <= 0) {
                continue;
            }
            $seen[$key] = true;
            $items[]    = [
                'key'     => $key,
                'title'   => $title,
                'file_id' => $file_id,
            ];
        }

        $cache = $items;
        return $cache;
    }
}

if (!function_exists('laca_find_lead_magnet')) {
    /**
     * Strictly validate a client/attribute key and look up the matching lead magnet.
     *
     * Rejects any raw value containing characters outside `a-z0-9-` (e.g. `../x`)
     * before lookup so path traversal or dirty input can never match a valid key.
     *
     * @param string $raw_key Raw key string.
     * @return array{key: string, title: string, file_id: int}|null
     */
    function laca_find_lead_magnet(string $raw_key): ?array
    {
        $trimmed = trim($raw_key);
        if ($trimmed === '' || preg_match('/^[a-z0-9-]+$/', $trimmed) !== 1) {
            return null;
        }
        $key = sanitize_key($trimmed);
        if ($key === '' || $key !== $trimmed) {
            return null;
        }

        foreach (laca_get_lead_magnets() as $item) {
            if ($item['key'] === $key) {
                return $item;
            }
        }

        return null;
    }
}

if (!function_exists('laca_lead_magnet_editor_options')) {
    /**
     * Return safe `{key, title}` pairs for Gutenberg InspectorControl (no URLs or file IDs).
     *
     * @return array<int, array{key: string, title: string}>
     */
    function laca_lead_magnet_editor_options(): array
    {
        $out = [];
        foreach (laca_get_lead_magnets() as $item) {
            $out[] = [
                'key'   => $item['key'],
                'title' => $item['title'],
            ];
        }
        return $out;
    }
}

if (!function_exists('laca_lead_magnet_enqueue_editor_data')) {
    /**
     * Inject `window.lacaLeadMagnets` (key + title only) into the Block Editor.
     */
    function laca_lead_magnet_enqueue_editor_data(): void
    {
        $inline = 'window.lacaLeadMagnets = ' . wp_json_encode(laca_lead_magnet_editor_options()) . ';';

        if (wp_script_is('theme-editor-js-bundle', 'enqueued') || wp_script_is('theme-editor-js-bundle', 'registered')) {
            wp_add_inline_script('theme-editor-js-bundle', $inline, 'before');
        } else {
            wp_add_inline_script('wp-blocks', $inline, 'after');
        }
    }
}
add_action('enqueue_block_editor_assets', 'laca_lead_magnet_enqueue_editor_data', 20);
