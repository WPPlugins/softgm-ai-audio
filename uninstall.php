<?php
/**
 * Uninstall handler for SoftGM AI Audio.
 * Removes plugin options, scheduled hooks, and the local analytics table on full uninstall.
 *
 * @package SoftGM_AI_Audio
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
	exit;
}

// Clear scheduled cron hooks.
wp_clear_scheduled_hook('softgm_ai_audio_check_pending_requests');

// Delete plugin options.
$softgm_ai_audio_options = array(
	'softgm_ai_audio_api_key',
	'softgm_ai_audio_api_url',
	'softgm_ai_audio_domain_verified',
	'softgm_ai_audio_engine',
	'softgm_ai_audio_voice',
	'softgm_ai_audio_webhook_secret',
	'softgm_ai_audio_rewrite_version',
	'softgm_ai_audio_system_logs',
	'softgm_ai_audio_analytics_table_version',
	'softgm_ai_audio_player_layout',
	'softgm_ai_audio_player_bar_position',
	'softgm_ai_audio_player_dark_mode',
	'softgm_ai_audio_player_position',
	'softgm_ai_audio_player_accent_color',
	'softgm_ai_audio_player_hl_default_color',
	'softgm_ai_audio_player_show_cta',
	'softgm_ai_audio_player_show_brand',
	'softgm_ai_audio_player_ripple_enabled',
	'softgm_ai_audio_player_intro_wave',
	'softgm_ai_audio_player_fab_label',
	'softgm_ai_audio_player_border_radius',
	'softgm_ai_audio_player_shadow_intensity',
	'softgm_ai_audio_archive_badge_enabled',
	'softgm_ai_audio_badge_show_in_single',
	'softgm_ai_audio_badge_show_in_archives',
	'softgm_ai_audio_badge_show_in_sidebar',
	'softgm_ai_audio_archive_badge_text',
	'softgm_ai_audio_archive_badge_position',
	'softgm_ai_audio_archive_badge_sync_color',
	'softgm_ai_audio_archive_badge_custom_color',
	'softgm_ai_audio_archive_badge_show_on_title',
);

foreach ($softgm_ai_audio_options as $softgm_ai_audio_opt) {
	delete_option($softgm_ai_audio_opt);
}

// Delete cached engine transient.
delete_transient('softgm_ai_audio_server_engines_v3');

// Drop custom analytics table.
global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
$wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $wpdb->prefix . 'softgm_ai_audio_events'));

