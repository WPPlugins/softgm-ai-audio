<?php
/**
 * SoftGM AI Audio API & Webhook Handler.
 *
 * @package SoftGM_AI_Audio
 */

if (!defined('ABSPATH')) {
	exit;
}

class SoftGM_AI_Audio_API
{
	/**
	 * Maximum character limit for a single TTS API request.
	 */
	const MAX_TTS_CHAR_LIMIT = 4000;

	public function __construct()
	{
		// Cron event to check pending requests.
		add_action('softgm_ai_audio_check_pending_requests', array($this, 'check_pending_requests'));

		// Register custom cron interval.
		add_filter('cron_schedules', array($this, 'add_fifteen_second_cron_interval'));

		// Register webhook endpoint and REST route.
		add_action('init', array($this, 'register_webhook_endpoint'));
		add_action('init', array($this, 'check_query_webhook_request'));
		add_action('parse_request', array($this, 'handle_webhook_request'));
		add_filter('query_vars', array($this, 'add_webhook_query_var'));
		add_action('rest_api_init', array($this, 'register_rest_routes'));
	}

	/**
	 * Get the configured API endpoint URL.
	 *
	 * @return string
	 */
	public function get_api_url()
	{
		$url = defined('SOFTGM_AI_AUDIO_CUSTOM_API_URL') ? SOFTGM_AI_AUDIO_CUSTOM_API_URL : SOFTGM_AI_AUDIO_DEFAULT_API_URL;
		return rtrim($url, '/');
	}

	/**
	 * Get or generate a persistent secret token for webhook verification.
	 *
	 * @return string
	 */
	public static function get_webhook_secret()
	{
		$secret = get_option('softgm_ai_audio_webhook_secret');
		if (empty($secret)) {
			$secret = wp_generate_password(32, false, false);
			update_option('softgm_ai_audio_webhook_secret', $secret, false);
		}
		return $secret;
	}

	/**
	 * Build the authenticated webhook callback URL.
	 *
	 * @return string
	 */
	public static function get_webhook_url()
	{
		return add_query_arg(
			array(
				'softgm_ai_audio_webhook' => '1',
				'softgm_ai_audio_token'   => self::get_webhook_secret(),
			),
			home_url('/')
		);
	}

	/**
	 * Flush cached account balance transient.
	 */
	public static function flush_account_cache()
	{
		$key = get_option('softgm_ai_audio_api_key', '');
		if (!empty($key)) {
			delete_transient('softgm_ai_audio_acct_' . md5($key));
		}
	}

	/**
	 * Log an event for auditing, debugging, and recovery.
	 *
	 * @param int    $post_id Post ID (or 0 for global).
	 * @param string $type    'info', 'success', 'warning', 'error'.
	 * @param string $message Event message.
	 * @param array  $data    Optional metadata.
	 */
	public static function log_event($post_id, $type, $message, $data = array())
	{
		$time_str = current_time('mysql');
		$entry    = array(
			'time'       => $time_str,
			'post_id'    => absint($post_id),
			'post_title' => $post_id ? get_the_title($post_id) : 'سیستم',
			'type'       => sanitize_key($type),
			'message'    => sanitize_text_field($message),
			'data'       => is_array($data) ? $data : array('detail' => sanitize_text_field((string) $data)),
		);

		if ($post_id > 0) {
			$post_logs = get_post_meta($post_id, '_softgm_ai_audio_events_log', true);
			if (!is_array($post_logs)) {
				$post_logs = array();
			}
			array_unshift($post_logs, $entry);
			if (count($post_logs) > 30) {
				$post_logs = array_slice($post_logs, 0, 30);
			}
			update_post_meta($post_id, '_softgm_ai_audio_events_log', $post_logs);
		}

		$system_logs = get_option('softgm_ai_audio_system_logs', array());
		if (!is_array($system_logs)) {
			$system_logs = array();
		}
		array_unshift($system_logs, $entry);
		if (count($system_logs) > 100) {
			$system_logs = array_slice($system_logs, 0, 100);
		}
		update_option('softgm_ai_audio_system_logs', $system_logs, false);
	}

	/**
	 * Validate that a download or callback URL points to an authorized SoftGM endpoint.
	 * Protects against SSRF and unauthorized remote file downloads.
	 *
	 * @param string $url The URL to validate.
	 * @return bool True if valid, false otherwise.
	 */
	public function is_valid_download_url($url)
	{
		if (empty($url) || !is_string($url)) {
			return false;
		}

		// Relative path on configured API host is allowed.
		if (strpos($url, '/') === 0 && strpos($url, '//') !== 0) {
			return true;
		}

		if (!filter_var($url, FILTER_VALIDATE_URL)) {
			return false;
		}

		$parsed = wp_parse_url($url);
		if (empty($parsed['scheme']) || !in_array(strtolower($parsed['scheme']), array('http', 'https'), true)) {
			return false;
		}

		$host = strtolower($parsed['host'] ?? '');
		if (empty($host)) {
			return false;
		}

		$api_host      = strtolower((string) wp_parse_url($this->get_api_url(), PHP_URL_HOST));
		$allowed_hosts = array_unique(
			array_filter(
				array(
					'tts.softgm.ir',
					'softgm.ir',
					$api_host,
				)
			)
		);

		return in_array($host, $allowed_hosts, true);
	}

	/**
	 * Add webhook query vars.
	 *
	 * @param array $vars Existing query vars.
	 * @return array
	 */
	public function add_webhook_query_var($vars)
	{
		$vars[] = 'softgm_ai_audio_webhook';
		$vars[] = 'softgm_ai_audio_token';
		return $vars;
	}

	/**
	 * Add custom 15 second cron interval.
	 *
	 * @param array $schedules Existing schedules.
	 * @return array
	 */
	public function add_fifteen_second_cron_interval($schedules)
	{
		$schedules['softgm_ai_audio_fifteen_seconds'] = array(
			'interval' => 15,
			'display'  => esc_html__('Every 15 Seconds', 'softgm-ai-audio'),
		);
		return $schedules;
	}

	/**
	 * Public wrapper for extracting clean post text for audio generation.
	 *
	 * @param int|WP_Post $post Post ID or object.
	 * @return string
	 */
	public function extract_content_for_generation($post)
	{
		return $this->extract_content_text($post);
	}

	/**
	 * Static helper to clean article text.
	 *
	 * @param int|WP_Post|string $content Post or raw content.
	 * @return string
	 */
	public static function clean_article_text($content)
	{
		if (is_numeric($content) || is_a($content, 'WP_Post')) {
			$instance = new self();
			return $instance->extract_content_text($content);
		}
		$text = wp_strip_all_tags((string) $content);
		$text = preg_replace('/[\r\n\t]+/', ' ', $text);
		$text = preg_replace('/\s{2,}/', ' ', $text);
		return trim($text);
	}

	/**
	 * Extracts clean, readable plain text from post, page, WooCommerce product, or Elementor content.
	 *
	 * @param int|WP_Post $post Post ID or object.
	 * @return string
	 */
	public function extract_content_text($post)
	{
		if (is_numeric($post)) {
			$post = get_post($post);
		}
		if (!$post || !is_a($post, 'WP_Post')) {
			return '';
		}

		$content          = '';
		$elementor_active = defined('ELEMENTOR_VERSION') || class_exists('\Elementor\Plugin');
		$is_elementor     = false;

		if ($elementor_active && class_exists('\Elementor\Plugin')) {
			$document = \Elementor\Plugin::$instance->documents->get($post->ID);
			if ($document && $document->is_built_with_elementor()) {
				$is_elementor      = true;
				$elementor_content = \Elementor\Plugin::$instance->frontend->get_builder_content_for_display($post->ID, false);

				if (empty($elementor_content) && is_admin()) {
					$elements_data = $document->get_elements_data();
					if (!empty($elements_data)) {
						$elementor_content = $this->render_elementor_data_to_html($elements_data);
					}
				}

				if (!empty($elementor_content)) {
					$content = $elementor_content;
				}
			}
		}

		if (!$is_elementor) {
			$content = $post->post_content;

			if ($post->post_type === 'product') {
				$short_desc = trim($post->post_excerpt);
				$full_desc  = trim($post->post_content);

				if (!empty($short_desc) && !empty($full_desc)) {
					if ($short_desc !== $full_desc) {
						$content = $short_desc . "\n\n" . $full_desc;
					}
				} elseif (!empty($short_desc)) {
					$content = $short_desc;
				}

				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce compatibility filter.
				$content = apply_filters('woocommerce_short_description', $content);
			}
		}

		if (!empty($content)) {
			$content = do_shortcode($content);
		}

		if (empty($content)) {
			return '';
		}

		$non_content_patterns = array(
			'/<script\b[^>]*>.*?<\/script>/is',
			'/<style\b[^>]*>.*?<\/style>/is',
			'/<svg\b[^>]*>.*?<\/svg>/is',
			'/<noscript\b[^>]*>.*?<\/noscript>/is',
			'/<iframe\b[^>]*>.*?<\/iframe>/is',
			'/<nav\b[^>]*>.*?<\/nav>/is',
			'/<header\b[^>]*>.*?<\/header>/is',
			'/<footer\b[^>]*>.*?<\/footer>/is',
			'/<div[^>]*class="[^"]*ai-audio-[^"]*"[^>]*>.*?<\/div>/is',
		);
		$content = preg_replace($non_content_patterns, ' ', $content);

		$content = preg_replace('/<\/(p|div|h[1-6]|li|td|th|article|section|blockquote)>/i', '. ', $content);
		$content = preg_replace('/<(br|hr)\s*\/?>/i', '. ', $content);

		$text = wp_strip_all_tags($content);
		$text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

		$text = str_replace("\xc2\xa0", ' ', $text);
		$text = str_replace("\u{200B}", '', $text);
		$text = str_replace("\u{200D}", '', $text);
		$text = str_replace("\u{FEFF}", '', $text);

		$text = preg_replace('/\.\s*\./u', '.', $text);
		$text = preg_replace('/\s+/u', ' ', $text);
		$text = trim($text);

		$title = trim(get_the_title($post->ID));
		if (!empty($title)) {
			$clean_title   = preg_replace('/[^\p{L}\p{N}]+/u', '', $title);
			$sample_length = mb_strlen($clean_title, 'UTF-8') + 20;
			$clean_start   = preg_replace('/[^\p{L}\p{N}]+/u', '', mb_substr($text, 0, $sample_length, 'UTF-8'));

			if (empty($clean_start) || mb_strpos($clean_start, $clean_title) !== 0) {
				$title_punctuated = preg_match('/[.?!؟]$/u', $title) ? $title : ($title . '.');
				$text             = $title_punctuated . ' ' . $text;
			}
		}

		return trim($text);
	}

	/**
	 * Helper to extract readable text from Elementor elements data.
	 *
	 * @param array $elements Elementor tree.
	 * @return string
	 */
	private function render_elementor_data_to_html($elements)
	{
		$html = '';
		foreach ($elements as $element) {
			if (isset($element['elType']) && 'widget' === $element['elType'] && !empty($element['settings']) && is_array($element['settings'])) {
				$settings  = $element['settings'];
				$text_keys = array('title', 'editor', 'text', 'content', 'caption', 'description');
				foreach ($text_keys as $key) {
					if (!empty($settings[$key]) && is_string($settings[$key])) {
						$html .= ' ' . $settings[$key] . ' ';
					}
				}
			}

			if (!empty($element['elements']) && is_array($element['elements'])) {
				$html .= $this->render_elementor_data_to_html($element['elements']);
			}
		}
		return $html;
	}

	/**
	 * Checks all pending requests and processes completed ones via WP-Cron.
	 */
	public function check_pending_requests()
	{
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$posts_with_pending = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s",
				'_softgm_ai_audio_pending_requests'
			)
		);

		if (empty($posts_with_pending)) {
			return;
		}

		foreach ($posts_with_pending as $post_id) {
			$this->process_pending_requests_for_post(absint($post_id));
		}
	}

	/**
	 * Process pending requests for a single post.
	 * Can be called by cron, webhook, or manual sync trigger.
	 *
	 * @param int $post_id Post ID.
	 */
	public function process_pending_requests_for_post($post_id)
	{
		$post_id          = absint($post_id);
		$pending_requests = get_post_meta($post_id, '_softgm_ai_audio_pending_requests', true);
		$api_url          = get_post_meta($post_id, '_softgm_ai_audio_api_url', true);
		$api_key          = get_post_meta($post_id, '_softgm_ai_audio_api_key', true);

		if (empty($api_key)) {
			$api_key = get_option('softgm_ai_audio_api_key', '');
		}
		if (empty($api_url)) {
			$api_url = $this->get_api_url();
		}

		if (empty($pending_requests) || !is_array($pending_requests)) {
			$this->cleanup_pending_meta($post_id);
			return;
		}

		$downloaded_audio_paths = array();
		$all_chunks_data        = null;
		$all_completed          = true;
		$any_failed             = false;
		$needs_meta_update      = false;
		$is_trial_post          = get_post_meta($post_id, '_softgm_ai_audio_is_trial', true) || empty($api_key);
		$site_host              = (string) wp_parse_url(home_url(), PHP_URL_HOST);

		foreach ($pending_requests as &$request) {
			if ($request['status'] === 'queued' || $request['status'] === 'processing') {
				$status_path = ($is_trial_post || empty($api_key))
					? ('/api/tts/trial/request/' . rawurlencode($request['request_id']))
					: ('/api/tts/request/' . rawurlencode($request['request_id']));

				$status_headers = array(
					'X-WP-Domain' => $site_host,
				);
				if (!empty($api_key)) {
					$status_headers['X-API-Key'] = $api_key;
				}

				$response = wp_remote_get(
					rtrim($api_url, '/') . $status_path,
					array(
						'headers'   => $status_headers,
						'timeout'   => 20,
						'sslverify' => true,
					)
				);

				if (!is_wp_error($response)) {
					$data = json_decode(wp_remote_retrieve_body($response), true);
					if (is_array($data) && isset($data['status'])) {
						$request['status'] = sanitize_key($data['status']);
						$needs_meta_update = true;
						self::log_event($post_id, 'info', "استعلام وضعیت از سرور برای شناسه {$request['request_id']}: {$request['status']}");
						if ($request['status'] === 'completed') {
							$request['audio_url']  = isset($data['audio_url']) ? esc_url_raw($data['audio_url']) : (isset($data['result_url']) ? esc_url_raw($data['result_url']) : '');
							$request['chunks_url'] = isset($data['chunks_url']) ? esc_url_raw($data['chunks_url']) : (isset($data['audio_chunks']) ? esc_url_raw($data['audio_chunks']) : '');
						} elseif ($request['status'] === 'failed') {
							$request['error_message'] = sanitize_text_field($data['error_message'] ?? 'Unknown error');
							self::log_event($post_id, 'error', 'خطای تبدیل در سرور: ' . $request['error_message']);
						}
					}
				} else {
					self::log_event($post_id, 'warning', 'خطا در ارتباط با سرور برای استعلام وضعیت: ' . $response->get_error_message());
				}
			}

			if ($request['status'] === 'completed') {
				$raw_audio  = isset($request['audio_url']) ? $request['audio_url'] : '';
				$raw_chunks = isset($request['chunks_url']) ? $request['chunks_url'] : '';

				$audio_url  = (strpos($raw_audio, 'http') === 0) ? $raw_audio : rtrim($api_url, '/') . '/' . ltrim($raw_audio, '/');
				$chunks_url = (!empty($raw_chunks) && strpos($raw_chunks, 'http') === 0) ? $raw_chunks : (empty($raw_chunks) ? '' : rtrim($api_url, '/') . '/' . ltrim($raw_chunks, '/'));

				$temp_audio_path = wp_tempnam('softgm_ai_audio_chunk_' . $post_id . '_' . absint($request['index'] ?? 0) . '.mp3');
				self::log_event($post_id, 'info', 'شروع دانلود فایل صوتی از سرور...');

				$download_success = $this->download_chunk_audio($audio_url, $temp_audio_path, $api_key);
				if (is_wp_error($download_success)) {
					$err_msg = $download_success->get_error_message();
					update_post_meta($post_id, '_softgm_ai_audio_last_error', 'Download audio error: ' . $err_msg);
					self::log_event($post_id, 'error', 'خطا در دانلود فایل صوتی: ' . $err_msg);
					$any_failed = true;
					wp_delete_file($temp_audio_path);
				} else {
					$downloaded_audio_paths[absint($request['index'] ?? 0)] = $temp_audio_path;
					$size_str = file_exists($temp_audio_path) ? size_format(filesize($temp_audio_path)) : 'نامشخص';
					self::log_event($post_id, 'info', "فایل صوتی با موفقیت دانلود شد ({$size_str}).");
				}

				if (!empty($chunks_url)) {
					$chunks_data = $this->download_chunks_json($chunks_url, $api_key);
					if (is_wp_error($chunks_data)) {
						$c_err = $chunks_data->get_error_message();
						update_post_meta($post_id, '_softgm_ai_audio_last_error', 'Download chunks JSON error: ' . $c_err);
						self::log_event($post_id, 'warning', 'خطا در دانلود فایل زمان‌بندی JSON: ' . $c_err);
					} else {
						$all_chunks_data = $chunks_data;
						self::log_event($post_id, 'info', 'فایل زمان‌بندی کلمات (JSON) دریافت و پردازش شد.');
					}
				} else {
					update_post_meta($post_id, '_softgm_ai_audio_last_error', 'Chunks URL is empty.');
				}
			} elseif ($request['status'] === 'failed') {
				$any_failed = true;
				self::flush_account_cache();
			} else {
				$all_completed = false;
			}
		}
		unset($request);

		if ($needs_meta_update) {
			update_post_meta($post_id, '_softgm_ai_audio_pending_requests', $pending_requests);
		}

		if ($any_failed) {
			foreach ($downloaded_audio_paths as $path) {
				wp_delete_file($path);
			}
			$this->cleanup_pending_meta($post_id);
			self::log_event($post_id, 'error', 'فرآیند پردازش به دلیل بروز خطا متوقف و لغو شد.');
			return;
		}

		if (!$all_completed) {
			return;
		}

		ksort($downloaded_audio_paths);
		$final_audio_path = reset($downloaded_audio_paths);

		if ($final_audio_path && file_exists($final_audio_path)) {
			$existing_att_id = get_post_meta($post_id, '_softgm_ai_audio_attachment_id', true);
			if ($existing_att_id) {
				wp_delete_attachment((int) $existing_att_id, true);
			}

			self::log_event($post_id, 'info', 'در حال پیوست فایل صوتی به کتابخانه رسانه وردپرس...');
			$result = $this->download_and_attach_media_from_local($final_audio_path, $post_id, 'audio_' . $post_id . '.mp3');

			if (is_wp_error($result)) {
				$sideload_err = $result->get_error_message();
				update_post_meta($post_id, '_softgm_ai_audio_last_error', 'Sideload media error: ' . $sideload_err);
				self::log_event($post_id, 'error', 'خطا در پیوست رسانه وردپرس: ' . $sideload_err);
			} else {
				$post          = get_post($post_id);
				$content       = $this->extract_content_text($post);
				$custom_engine = get_post_meta($post_id, '_softgm_ai_audio_custom_engine', true);
				$custom_voice  = get_post_meta($post_id, '_softgm_ai_audio_custom_voice', true);
				$engine        = !empty($custom_engine) ? $custom_engine : get_option('softgm_ai_audio_engine', 'gemini');
				$voice         = !empty($custom_voice) ? $custom_voice : get_option('softgm_ai_audio_voice', 'Charon');

				update_post_meta($post_id, '_softgm_ai_audio_attachment_id', (int) $result);
				self::flush_account_cache();
				update_post_meta($post_id, '_softgm_ai_audio_generated_hash', md5($content));
				update_post_meta($post_id, '_softgm_ai_audio_generated_engine', $engine);
				update_post_meta($post_id, '_softgm_ai_audio_generated_voice', $voice);
				update_post_meta($post_id, '_softgm_ai_audio_generated_at', current_time('mysql'));
				if ($all_chunks_data) {
					update_post_meta($post_id, '_softgm_ai_audio_chunks', $all_chunks_data);
				}
				update_post_meta($post_id, '_softgm_ai_audio_last_error', '');
				$this->clear_post_cache($post_id);
				self::log_event($post_id, 'success', "صوت با موفقیت تولید و به نوشته متصل شد (شناسه رسانه: {$result}).");
			}
		}

		foreach ($downloaded_audio_paths as $path) {
			if (file_exists($path)) {
				wp_delete_file($path);
			}
		}
		$this->cleanup_pending_meta($post_id);
	}

	/**
	 * Cleanup pending metadata for a post.
	 *
	 * @param int $post_id Post ID.
	 */
	private function cleanup_pending_meta($post_id)
	{
		delete_post_meta($post_id, '_softgm_ai_audio_pending_requests');
		delete_post_meta($post_id, '_softgm_ai_audio_api_url');
		delete_post_meta($post_id, '_softgm_ai_audio_api_key');
		delete_post_meta($post_id, '_softgm_ai_audio_queued_hash');
		delete_post_meta($post_id, '_softgm_ai_audio_queued_engine');
		delete_post_meta($post_id, '_softgm_ai_audio_queued_voice');
	}

	/**
	 * Purge page cache for a specific post across popular caching plugins.
	 *
	 * @param int $post_id Post ID.
	 */
	public function clear_post_cache($post_id)
	{
		if (function_exists('clean_post_cache')) {
			clean_post_cache($post_id);
		}
		if (has_action('litespeed_purge_post')) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache compatibility hook.
			do_action('litespeed_purge_post', $post_id);
		}
		if (function_exists('rocket_clean_post')) {
			rocket_clean_post($post_id);
		}
		if (function_exists('w3tc_flush_post')) {
			w3tc_flush_post($post_id);
		}
		if (function_exists('wp_cache_post_change')) {
			wp_cache_post_change($post_id);
		}
	}

	/**
	 * Downloads an audio file to a temporary file path safely.
	 *
	 * @param string $url         The URL of the audio file to download.
	 * @param string $destination The local path to save the file.
	 * @param string $api_key     The API key for authentication.
	 * @return true|WP_Error
	 */
	private function download_chunk_audio($url, $destination, $api_key)
	{
		if (!$this->is_valid_download_url($url)) {
			self::log_event(0, 'error', 'تلاش برای دانلود صوت از دامنه غیرمجاز', array('url' => esc_url_raw($url)));
			return new WP_Error('invalid_url', 'Audio download URL originates from an unauthorized domain.');
		}

		$download_headers = array(
			'X-WP-Domain' => (string) wp_parse_url(home_url(), PHP_URL_HOST),
		);
		if (!empty($api_key)) {
			$download_headers['X-API-Key'] = $api_key;
		}

		$args = array(
			'timeout'   => 120,
			'stream'    => true,
			'filename'  => $destination,
			'headers'   => $download_headers,
			'sslverify' => true,
		);
		$response = wp_remote_get($url, $args);

		if (!is_wp_error($response)) {
			$response_code = wp_remote_retrieve_response_code($response);
			if ($response_code === 200 && file_exists($destination) && filesize($destination) > 0) {
				return true;
			}
			wp_delete_file($destination);
		}

		// Fallback without streaming.
		$args['stream'] = false;
		unset($args['filename']);
		$fallback_response = wp_remote_get($url, $args);

		if (is_wp_error($fallback_response)) {
			self::log_event(0, 'error', 'خطا در ارتباط شبکه برای دانلود فایل صوتی: ' . $fallback_response->get_error_message());
			return $fallback_response;
		}

		$response_code = wp_remote_retrieve_response_code($fallback_response);
		if ($response_code !== 200) {
			self::log_event(0, 'error', "خطای HTTP سرور هنگام دانلود صوت: {$response_code}");
			return new WP_Error('audio_download_failed', 'Failed to download audio chunk. HTTP Status: ' . $response_code);
		}

		$body = wp_remote_retrieve_body($fallback_response);

		require_once ABSPATH . 'wp-admin/includes/file.php';
		WP_Filesystem();
		global $wp_filesystem;

		if (!$wp_filesystem || !$wp_filesystem->put_contents($destination, $body, FS_CHMOD_FILE)) {
			self::log_event(0, 'error', 'خطای نوشتن فایل صوتی روی دیسک هاست');
			return new WP_Error('file_write_failed', 'Failed to write audio chunk to temporary file.');
		}

		return true;
	}

	/**
	 * Downloads chunks JSON data.
	 *
	 * @param string $url     The URL of the chunks JSON.
	 * @param string $api_key The API key for authentication.
	 * @return array|WP_Error
	 */
	private function download_chunks_json($url, $api_key)
	{
		if (!$this->is_valid_download_url($url)) {
			return new WP_Error('invalid_url', 'Chunks download URL originates from an unauthorized domain.');
		}

		$json_headers = array(
			'X-WP-Domain' => (string) wp_parse_url(home_url(), PHP_URL_HOST),
		);
		if (!empty($api_key)) {
			$json_headers['X-API-Key'] = $api_key;
		}

		$response = wp_remote_get(
			$url,
			array(
				'timeout'   => 60,
				'headers'   => $json_headers,
				'sslverify' => true,
			)
		);

		if (is_wp_error($response)) {
			return $response;
		}

		$response_code = wp_remote_retrieve_response_code($response);
		if ($response_code !== 200) {
			return new WP_Error('chunks_download_failed', 'Failed to download chunks JSON. HTTP Status: ' . $response_code);
		}

		$body   = wp_remote_retrieve_body($response);
		$chunks = json_decode($body, true);

		if (json_last_error() !== JSON_ERROR_NONE) {
			return new WP_Error('chunks_json_error', 'Failed to decode chunks JSON.');
		}

		return $chunks;
	}

	/**
	 * Sideloads a local audio file and attaches it to the post.
	 *
	 * @param string $file_path Local temporary path.
	 * @param int    $post_id   Post ID.
	 * @param string $filename  Desired filename.
	 * @return int|WP_Error
	 */
	private function download_and_attach_media_from_local($file_path, $post_id, $filename)
	{
		try {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';

			if (!file_exists($file_path)) {
				return new WP_Error('file_not_found', 'Local file not found for attachment.');
			}

			$file_array = array(
				'name'     => sanitize_file_name($filename),
				'tmp_name' => $file_path,
			);

			add_filter('upload_dir', array($this, 'custom_upload_dir'));
			$id = media_handle_sideload($file_array, $post_id);
			remove_filter('upload_dir', array($this, 'custom_upload_dir'));

			return $id;
		} catch (\Throwable $e) {
			remove_filter('upload_dir', array($this, 'custom_upload_dir'));
			return new WP_Error('sideload_exception', $e->getMessage());
		}
	}

	/**
	 * Custom upload directory for audio files.
	 *
	 * @param array $uploads Upload dir array.
	 * @return array
	 */
	public function custom_upload_dir($uploads)
	{
		$dir = $uploads['basedir'] . '/softgm_ai_audio';
		if (!file_exists($dir)) {
			wp_mkdir_p($dir);
		}
		$uploads['path']   = $dir;
		$uploads['url']    = $uploads['baseurl'] . '/softgm_ai_audio';
		$uploads['subdir'] = '/softgm_ai_audio';
		return $uploads;
	}

	/**
	 * Register webhook rewrite endpoint.
	 */
	public function register_webhook_endpoint()
	{
		add_rewrite_tag('%softgm_ai_audio_webhook%', '([^&]+)');
		add_rewrite_rule(
			'^softgm-ai-audio-webhook/?$',
			'index.php?softgm_ai_audio_webhook=1',
			'top'
		);
	}

	/**
	 * Register authenticated REST API route for domain verification.
	 */
	public function register_rest_routes()
	{
		register_rest_route(
			'softgm-ai-audio/v1',
			'/verify-domain',
			array(
				'methods'             => 'POST',
				'callback'            => array($this, 'rest_verify_domain'),
				'permission_callback' => array($this, 'verify_rest_permission'),
			)
		);
	}

	/**
	 * Verify that incoming REST domain verification requests carry a valid secret or active API key.
	 *
	 * @param WP_REST_Request $request REST request object.
	 * @return bool|WP_Error
	 */
	public function verify_rest_permission($request)
	{
		$stored_secret = self::get_webhook_secret();
		$stored_key    = get_option('softgm_ai_audio_api_key', '');

		$provided = $request->get_header('x_webhook_secret');
		if (empty($provided)) {
			$provided = $request->get_header('x_api_key');
		}
		if (empty($provided)) {
			$provided = $request->get_param('token');
		}
		if (empty($provided)) {
			$provided = $request->get_param('api_key');
		}

		$provided = is_string($provided) ? sanitize_text_field($provided) : '';
		if (empty($provided)) {
			return new WP_Error('rest_forbidden', 'Missing authentication credentials.', array('status' => 403));
		}

		if (!empty($stored_secret) && hash_equals($stored_secret, $provided)) {
			return true;
		}
		if (!empty($stored_key) && hash_equals($stored_key, $provided)) {
			return true;
		}

		return new WP_Error('rest_forbidden', 'Invalid authentication credentials.', array('status' => 403));
	}

	/**
	 * Authenticated REST endpoint callback for domain verification.
	 * Never overwrites stored API key and never forwards requests to arbitrary domains.
	 *
	 * @param WP_REST_Request $request REST request object.
	 * @return WP_REST_Response
	 */
	public function rest_verify_domain($request)
	{
		$params = $request->get_json_params();
		if (empty($params) || !is_array($params)) {
			$params = $request->get_params();
		}

		$domain       = sanitize_text_field($params['domain'] ?? '');
		$token_val    = sanitize_text_field($params['verify_token'] ?? '');
		$stored_key   = get_option('softgm_ai_audio_api_key', '');
		$callback_url = $this->get_api_url() . '/api/verify-domain';

		if (!empty($params['verify_callback_url'])) {
			$candidate_url = esc_url_raw($params['verify_callback_url']);
			if ($this->is_valid_download_url($candidate_url)) {
				$callback_url = $candidate_url;
			}
		}

		update_option('softgm_ai_audio_domain_verified', 1);

		if (!empty($stored_key) && !empty($callback_url)) {
			$cb_payload = array(
				'domain'          => $domain ? $domain : preg_replace('#^https?://#i', '', home_url()),
				'api_key'         => $stored_key,
				'verify_token'    => $token_val,
				'client_site_url' => home_url(),
				'plugin_version'  => SOFTGM_AI_AUDIO_VERSION,
			);

			wp_remote_post(
				$callback_url,
				array(
					'body'      => wp_json_encode($cb_payload),
					'headers'   => array(
						'Content-Type' => 'application/json',
						'X-API-Key'    => $stored_key,
					),
					'timeout'   => 15,
					'sslverify' => true,
				)
			);
		}

		self::log_event(0, 'info', 'احراز هویت دامنه از طریق REST API با موفقیت تایید شد.');

		return new WP_REST_Response(
			array(
				'status'   => 'success',
				'verified' => true,
				'message'  => 'Domain verification handshake confirmed.',
				'domain'   => $domain,
			),
			200
		);
	}

	/**
	 * Check query parameter webhook request on init hook.
	 */
	public function check_query_webhook_request()
	{
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Server-to-server webhook verified via cryptographic token/API key in handle_webhook_request().
		if (isset($_GET['softgm_ai_audio_webhook'])) {
			$this->handle_webhook_request(null);
		}
	}

	/**
	 * Handle incoming authenticated webhook requests.
	 *
	 * @param WP|null $wp WordPress environment object.
	 */
	public function handle_webhook_request($wp = null)
	{
		$is_webhook = false;
		if (isset($wp) && is_object($wp) && isset($wp->query_vars['softgm_ai_audio_webhook'])) {
			$is_webhook = true;
		} elseif (isset($_GET['softgm_ai_audio_webhook'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$is_webhook = true;
		}

		if (!$is_webhook) {
			return;
		}

		// ALWAYS validate origin credentials FIRST before processing any action.
		$stored_secret = self::get_webhook_secret();
		$api_key       = get_option('softgm_ai_audio_api_key', '');

		$provided_token = '';
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Authenticated via shared secret token or API key header.
		if (isset($_GET['softgm_ai_audio_token'])) {
			$provided_token = sanitize_text_field(wp_unslash($_GET['softgm_ai_audio_token']));
		} elseif (isset($_GET['token'])) {
			$provided_token = sanitize_text_field(wp_unslash($_GET['token']));
		} elseif (isset($wp) && is_object($wp) && isset($wp->query_vars['softgm_ai_audio_token'])) {
			$provided_token = sanitize_text_field(wp_unslash($wp->query_vars['softgm_ai_audio_token']));
		} elseif (isset($_SERVER['HTTP_X_WEBHOOK_SECRET'])) {
			$provided_token = sanitize_text_field(wp_unslash($_SERVER['HTTP_X_WEBHOOK_SECRET']));
		} elseif (isset($_SERVER['HTTP_X_API_KEY'])) {
			$provided_token = sanitize_text_field(wp_unslash($_SERVER['HTTP_X_API_KEY']));
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$is_authorized = false;
		if (!empty($provided_token)) {
			if (!empty($stored_secret) && hash_equals($stored_secret, $provided_token)) {
				$is_authorized = true;
			} elseif (!empty($api_key) && hash_equals($api_key, $provided_token)) {
				$is_authorized = true;
			}
		}

		if (!$is_authorized) {
			$remote_ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
			self::log_event(0, 'warning', 'فراخوانی ناموفق وب‌هوک: توکن امنیتی نامعتبر یا غایب است.', array('ip' => $remote_ip));
			status_header(403);
			header('Content-Type: application/json; charset=utf-8');
			echo wp_json_encode(
				array(
					'status'  => 'error',
					'message' => 'Unauthorized webhook origin: missing or invalid security token.',
				)
			);
			exit;
		}

		// Read raw JSON payload.
		$input = file_get_contents('php://input');
		$data  = !empty($input) ? json_decode($input, true) : null;

		// 1. Authenticated domain verification handshake.
		$webhook_action = isset($_SERVER['HTTP_X_WEBHOOK_ACTION']) ? sanitize_key(wp_unslash($_SERVER['HTTP_X_WEBHOOK_ACTION'])) : '';
		if ((is_array($data) && isset($data['action']) && $data['action'] === 'verify_domain') || $webhook_action === 'verify_domain') {
			$domain       = sanitize_text_field($data['domain'] ?? '');
			$token_val    = sanitize_text_field($data['verify_token'] ?? '');
			$callback_url = $this->get_api_url() . '/api/verify-domain';

			if (!empty($data['verify_callback_url'])) {
				$candidate_url = esc_url_raw($data['verify_callback_url']);
				if ($this->is_valid_download_url($candidate_url)) {
					$callback_url = $candidate_url;
				}
			}

			update_option('softgm_ai_audio_domain_verified', 1);

			if (!empty($api_key) && !empty($callback_url)) {
				$cb_payload = array(
					'domain'          => $domain ? $domain : preg_replace('#^https?://#i', '', home_url()),
					'api_key'         => $api_key,
					'verify_token'    => $token_val,
					'client_site_url' => home_url(),
					'plugin_version'  => SOFTGM_AI_AUDIO_VERSION,
				);

				wp_remote_post(
					$callback_url,
					array(
						'body'      => wp_json_encode($cb_payload),
						'headers'   => array(
							'Content-Type' => 'application/json',
							'X-API-Key'    => $api_key,
						),
						'timeout'   => 15,
						'sslverify' => true,
					)
				);
			}

			self::log_event(0, 'info', 'احراز هویت دامنه از طریق وب‌هوک با موفقیت پردازش و تایید گردید.');
			status_header(200);
			header('Content-Type: application/json; charset=utf-8');
			echo wp_json_encode(
				array(
					'status'   => 'success',
					'verified' => true,
					'message'  => 'Domain verification handshake received and confirmed.',
					'domain'   => $domain,
				)
			);
			exit;
		}

		if (!$data || !is_array($data) || !isset($data['request_id']) || !isset($data['status'])) {
			status_header(400);
			header('Content-Type: application/json; charset=utf-8');
			echo wp_json_encode(array('status' => 'error', 'message' => 'Invalid input'));
			exit;
		}

		$request_id       = sanitize_text_field($data['request_id']);
		$raw_status       = sanitize_key($data['status']);
		$allowed_statuses = array('completed', 'failed', 'processing', 'queued');
		if (!in_array($raw_status, $allowed_statuses, true)) {
			status_header(400);
			header('Content-Type: application/json; charset=utf-8');
			echo wp_json_encode(array('status' => 'error', 'message' => 'Invalid status'));
			exit;
		}

		self::log_event(0, 'info', "دریافت وب‌هوک سرور برای شناسه: {$request_id} (وضعیت: {$raw_status})");

		if ($raw_status === 'completed') {
			$raw_audio  = isset($data['audio_url']) ? $data['audio_url'] : (isset($data['result_url']) ? $data['result_url'] : '');
			$raw_chunks = isset($data['chunks_url']) ? $data['chunks_url'] : (isset($data['audio_chunks']) ? $data['audio_chunks'] : '');

			if (!empty($raw_audio) && !$this->is_valid_download_url($raw_audio)) {
				status_header(400);
				header('Content-Type: application/json; charset=utf-8');
				echo wp_json_encode(array('status' => 'error', 'message' => 'Invalid audio_url: domain not authorized.'));
				exit;
			}

			if (!empty($raw_chunks) && !$this->is_valid_download_url($raw_chunks)) {
				status_header(400);
				header('Content-Type: application/json; charset=utf-8');
				echo wp_json_encode(array('status' => 'error', 'message' => 'Invalid chunks_url: domain not authorized.'));
				exit;
			}
		}

		$status     = $raw_status;
		$found_post = null;

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$meta_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value LIKE %s",
				'_softgm_ai_audio_pending_requests',
				'%' . $wpdb->esc_like($request_id) . '%'
			)
		);

		if (!empty($meta_rows)) {
			foreach ($meta_rows as $row) {
				$pending = maybe_unserialize($row->meta_value);
				if (is_array($pending)) {
					foreach ($pending as $req) {
						if (isset($req['request_id']) && $req['request_id'] === $request_id) {
							$found_post = (int) $row->post_id;
							break 2;
						}
					}
				}
			}
		}

		if (!$found_post) {
			status_header(200);
			header('Content-Type: application/json; charset=utf-8');
			echo wp_json_encode(
				array(
					'status'  => 'success',
					'message' => 'Request not found in pending queue.',
				)
			);
			exit;
		}

		$pending_requests = get_post_meta($found_post, '_softgm_ai_audio_pending_requests', true);
		if (is_array($pending_requests)) {
			$updated = false;
			foreach ($pending_requests as &$req) {
				if (isset($req['request_id']) && $req['request_id'] === $request_id) {
					$req['status'] = $status;
					if ($status === 'completed') {
						$raw_audio         = $data['audio_url'] ?? ($data['result_url'] ?? '');
						$raw_chunks        = $data['chunks_url'] ?? ($data['audio_chunks'] ?? '');
						$req['audio_url']  = esc_url_raw($raw_audio);
						$req['chunks_url'] = esc_url_raw($raw_chunks);
					} elseif ($status === 'failed') {
						$raw_err              = $data['error_message'] ?? 'Unknown error';
						$req['error_message'] = sanitize_text_field($raw_err);
					}
					$updated = true;
				}
			}
			unset($req);
			if ($updated) {
				update_post_meta($found_post, '_softgm_ai_audio_pending_requests', $pending_requests);
			}
		}

		status_header(200);
		header('Content-Type: application/json; charset=utf-8');
		$response_body = wp_json_encode(array('status' => 'success'));
		header('Content-Length: ' . strlen($response_body));
		header('Connection: close');
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON API response.
		echo $response_body;

		if (function_exists('fastcgi_finish_request')) {
			fastcgi_finish_request();
		} else {
			if (ob_get_level() > 0) {
				ob_flush();
			}
			flush();
		}

		$this->process_pending_requests_for_post($found_post);
		exit;
	}
}

