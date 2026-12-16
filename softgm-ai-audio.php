<?php
/**
 * Plugin Name:       SoftGM AI Audio
 * Plugin URI:        https://softgm.ir/ai-audio-plugin/
 * Description:       Convert articles and website pages into studio-quality audio with interactive real-time word highlighting, Elementor & WooCommerce support, and SEO audio schema.
 * Version:           2.8.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            SoftGM
 * Author URI:        https://softgm.ir
 * Text Domain:       softgm-ai-audio
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */

if (!defined('ABSPATH')) {
	exit;
}

// Global constants.
define('SOFTGM_AI_AUDIO_VERSION', '2.8.0');
define('SOFTGM_AI_AUDIO_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('SOFTGM_AI_AUDIO_PLUGIN_URL', plugin_dir_url(__FILE__));
define('SOFTGM_AI_AUDIO_DEFAULT_API_URL', 'https://tts.softgm.ir');

require_once SOFTGM_AI_AUDIO_PLUGIN_DIR . 'includes/class-softgm-ai-audio-jalali.php';
require_once SOFTGM_AI_AUDIO_PLUGIN_DIR . 'includes/class-softgm-ai-audio-api.php';
require_once SOFTGM_AI_AUDIO_PLUGIN_DIR . 'includes/class-softgm-ai-audio-analytics.php';
require_once SOFTGM_AI_AUDIO_PLUGIN_DIR . 'admin/class-softgm-ai-audio-admin.php';
require_once SOFTGM_AI_AUDIO_PLUGIN_DIR . 'frontend/class-softgm-ai-audio-frontend.php';

/**
 * Activation hook: register webhook endpoint, flush rewrite rules, and create analytics table.
 */
register_activation_hook(__FILE__, 'softgm_ai_audio_activate_plugin');
function softgm_ai_audio_activate_plugin()
{
	$api = new SoftGM_AI_Audio_API();
	$api->register_webhook_endpoint();
	flush_rewrite_rules();
	update_option('softgm_ai_audio_rewrite_version', SOFTGM_AI_AUDIO_VERSION);
	SoftGM_AI_Audio_Analytics::create_tables();
}

/**
 * Deactivation hook: clear scheduled cron and flush rewrite rules.
 */
register_deactivation_hook(__FILE__, 'softgm_ai_audio_deactivate_plugin');
function softgm_ai_audio_deactivate_plugin()
{
	wp_clear_scheduled_hook('softgm_ai_audio_check_pending_requests');
	flush_rewrite_rules();
	delete_option('softgm_ai_audio_rewrite_version');
}

/**
 * Flush rewrite rules and verify DB schema once after plugin version updates.
 */
add_action('init', 'softgm_ai_audio_maybe_flush_rewrite', 20);
function softgm_ai_audio_maybe_flush_rewrite()
{
	$saved_version = get_option('softgm_ai_audio_rewrite_version', '');
	if ($saved_version !== SOFTGM_AI_AUDIO_VERSION) {
		flush_rewrite_rules();
		update_option('softgm_ai_audio_rewrite_version', SOFTGM_AI_AUDIO_VERSION);
		SoftGM_AI_Audio_Analytics::create_tables();
	}
}

/**
 * Adds Settings and Documentation action links on the Plugins list page.
 *
 * @param array $links Existing plugin action links.
 * @return array Modified action links.
 */
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'softgm_ai_audio_settings_action_link');
function softgm_ai_audio_settings_action_link($links)
{
	$settings_url  = admin_url('admin.php?page=softgm-ai-audio-settings');
	$settings_link = '<a href="' . esc_url($settings_url) . '" style="font-weight:bold;">' . esc_html__('تنظیمات و پیشخوان', 'softgm-ai-audio') . '</a>';
	$help_url      = apply_filters('softgm_ai_audio_help_url', 'https://softgm.ir/tts/help/');
	$help_link     = '<a href="' . esc_url($help_url) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('راهنما و مستندات', 'softgm-ai-audio') . '</a>';
	array_unshift($links, $settings_link, $help_link);
	return $links;
}

/**
 * Initializes the plugin components.
 */
function softgm_ai_audio_run()
{
	$api_handler = new SoftGM_AI_Audio_API();

	if (is_admin()) {
		$plugin_admin = new SoftGM_AI_Audio_Admin($api_handler);
		$plugin_admin->init();
	}

	$plugin_frontend = new SoftGM_AI_Audio_Frontend();
	$plugin_frontend->init();
}

softgm_ai_audio_run();

/**
 * Global helper function to output or return the audio badge for a post in templates.
 *
 * @param int    $post_id Post ID (defaults to current post).
 * @param string $layout  'overlay' or 'inline'.
 * @param bool   $echo    Whether to echo or return the HTML.
 * @return string HTML badge markup.
 */
if (!function_exists('softgm_ai_audio_badge')) {
	function softgm_ai_audio_badge($post_id = 0, $layout = 'overlay', $echo = true)
	{
		$html = class_exists('SoftGM_AI_Audio_Frontend') ? SoftGM_AI_Audio_Frontend::get_badge_html($post_id, $layout) : '';
		if ($echo) {
			echo wp_kses_post($html);
		}
		return $html;
	}
}

