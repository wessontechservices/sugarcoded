<?php
// Minimal WordPress stand-ins so the pure logic can run outside WordPress.
define('ABSPATH', __DIR__);
define('SCS_API_VERSION', '2026-10');
define('SCS_CACHE_TTL', 600);
$GLOBALS['scs_options'] = [];
$GLOBALS['scs_transients'] = [];
$GLOBALS['scs_transient_ttl'] = [];
$GLOBALS['scs_http'] = null;      // next wp_remote_post result
$GLOBALS['scs_http_calls'] = [];

function get_option($k, $d = false) { return $GLOBALS['scs_options'][$k] ?? $d; }
function update_option($k, $v) { $GLOBALS['scs_options'][$k] = $v; return true; }
function get_transient($k) { return $GLOBALS['scs_transients'][$k] ?? false; }
function set_transient($k, $v, $ttl = 0) { $GLOBALS['scs_transients'][$k] = $v; $GLOBALS['scs_transient_ttl'][$k] = $ttl; return true; }
function esc_html($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function esc_attr($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function esc_url($s) { return preg_match('#^https?://#i', (string) $s) ? htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8') : ''; }
function esc_html__($s, $d = '') { return esc_html($s); }
function wp_json_encode($v) { return json_encode($v); }
function is_wp_error($v) { return $v instanceof WP_Error; }
class WP_Error { public function get_error_message() { return "error"; } }
function wp_remote_post($url, $args = []) { $GLOBALS['scs_http_calls'][] = [$url, $args]; return $GLOBALS['scs_http']; }
function wp_remote_retrieve_response_code($r) { return $r['code'] ?? 0; }
function wp_remote_retrieve_body($r) { return $r['body'] ?? ''; }
function shortcode_atts($d, $a) { $a = (array) $a; $o = []; foreach ($d as $k => $v) $o[$k] = array_key_exists($k, $a) ? $a[$k] : $v; return $o; }
function add_shortcode($t, $cb) { $GLOBALS['scs_shortcodes'][$t] = $cb; }
function add_action() {}
function wp_enqueue_style() {}
function sanitize_title($s) { return strtolower(preg_replace('/[^a-zA-Z0-9_-]+/', '-', trim((string) $s))); }
function wp_remote_retrieve_header($r, $h) { return $r['headers'][$h] ?? ''; }
class WP_Error_Msg extends WP_Error { public function get_error_message() { return 'cURL error 28: timed out'; } }
