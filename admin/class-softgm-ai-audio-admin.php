<?php
/**
 * SoftGM AI Audio Admin Controller.
 *
 * @package SoftGM_AI_Audio
 */

if (!defined('ABSPATH')) {
	exit;
}

class SoftGM_AI_Audio_Admin
{
	private $api_handler;
	private static $cached_account_details = null;
	private static $cached_tickets         = null;

	/**
	 * Format currency amount in USD or cents.
	 *
	 * @param float|int|string|null $amount Numeric amount.
	 * @return string
	 */
	public static function format_currency($amount)
	{
		if ($amount === null || $amount === '') {
			return '$0.00';
		}
		$amount = (float) $amount;
		if ($amount <= 0) {
			return '$0.00';
		}
		if ($amount >= 1.0) {
			return '$' . number_format($amount, 2) . ' دلار';
		} elseif ($amount >= 0.01) {
			$cents = round($amount * 100, 2);
			return $cents . ' سنت ($' . number_format($amount, 3) . ')';
		} else {
			$cents = round($amount * 100, 3);
			return $cents . ' سنت ($' . number_format($amount, 4) . ')';
		}
	}

	/**
	 * Constructor.
	 *
	 * @param SoftGM_AI_Audio_API $api_handler API handler instance.
	 */
	public function __construct($api_handler)
	{
		$this->api_handler = $api_handler;
	}

	/**
	 * Register all admin hooks and AJAX handlers.
	 */
	public function init()
	{
		add_action('admin_menu', array($this, 'add_plugin_page'));
		add_action('admin_init', array($this, 'page_init'));
		add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));

		// Admin AJAX handlers.
		add_action('wp_ajax_softgm_ai_audio_create_ticket', array($this, 'ajax_create_ticket'));
		add_action('wp_ajax_softgm_ai_audio_reply_ticket', array($this, 'ajax_reply_ticket'));
		add_action('wp_ajax_softgm_ai_audio_get_ticket', array($this, 'ajax_get_ticket'));
		add_action('wp_ajax_softgm_ai_audio_get_tickets', array($this, 'ajax_get_tickets'));
		add_action('wp_ajax_softgm_ai_audio_delete_file', array($this, 'ajax_delete_audio_file'));
		add_action('wp_ajax_softgm_ai_audio_toggle_visibility', array($this, 'ajax_toggle_audio_visibility'));
		add_action('wp_ajax_softgm_ai_audio_generate_now', array($this, 'ajax_generate_audio_now'));
		add_action('wp_ajax_softgm_ai_audio_check_cache', array($this, 'ajax_check_cache'));
		add_action('wp_ajax_softgm_ai_audio_cancel_processing', array($this, 'ajax_cancel_processing'));
		add_action('wp_ajax_softgm_ai_audio_reprocess', array($this, 'ajax_reprocess_audio'));
		add_action('wp_ajax_softgm_ai_audio_check_status', array($this, 'ajax_check_processing_status'));
		add_action('wp_ajax_softgm_ai_audio_sync_post_request', array($this, 'ajax_sync_post_request'));
		add_action('wp_ajax_softgm_ai_audio_sync_all_requests', array($this, 'ajax_sync_all_requests'));
		add_action('wp_ajax_softgm_ai_audio_reset_post_lock', array($this, 'ajax_reset_post_lock'));
		add_action('wp_ajax_softgm_ai_audio_clear_system_logs', array($this, 'ajax_clear_system_logs'));
		add_action('wp_ajax_softgm_ai_audio_get_post_logs', array($this, 'ajax_get_post_logs'));
		add_action('wp_ajax_softgm_ai_audio_clear_post_cache', array($this, 'ajax_clear_post_cache'));
		add_action('wp_ajax_softgm_ai_audio_refresh_trial_status', array($this, 'ajax_refresh_trial_status'));
		add_action('wp_ajax_softgm_ai_audio_refresh_balance', array($this, 'ajax_refresh_balance'));
		add_action('wp_ajax_softgm_ai_audio_verify_domain_action', array($this, 'ajax_verify_domain_action'));

		add_action('update_option_softgm_ai_audio_api_key', array($this, 'on_api_key_updated'), 10, 2);
		add_action('add_meta_boxes', array($this, 'add_audio_metabox'));
		add_action('save_post', array($this, 'save_audio_metabox_data'));

		// Columns & filters on post/page list tables.
		foreach (array('post', 'page') as $post_type) {
			add_filter("manage_{$post_type}_posts_columns", array($this, 'add_audio_column'));
			add_action("manage_{$post_type}_posts_custom_column", array($this, 'render_audio_column'), 10, 2);
			add_filter("views_edit-{$post_type}", array($this, 'add_audio_view'));
		}
		add_action('restrict_manage_posts', array($this, 'add_audio_dropdown_filter'));
		add_action('pre_get_posts', array($this, 'filter_posts_by_audio'));

		// Analytics AJAX handlers.
		add_action('wp_ajax_nopriv_softgm_ai_audio_track_event', array($this, 'ajax_track_event'));
		add_action('wp_ajax_softgm_ai_audio_track_event', array($this, 'ajax_track_event'));
		add_action('wp_ajax_softgm_ai_audio_get_analytics', array($this, 'ajax_get_analytics'));
		add_action('wp_ajax_softgm_ai_audio_clear_analytics', array($this, 'ajax_clear_analytics'));
	}

	/**
	 * Enqueue admin scripts and styles only on plugin pages and post editors.
	 *
	 * @param string $hook Current admin screen hook suffix.
	 */
	public function enqueue_admin_assets($hook)
	{
		if (strpos($hook, 'softgm-ai-audio-analytics') !== false) {
			wp_enqueue_style('dashicons');
			wp_enqueue_style('softgm-ai-audio-admin-settings', SOFTGM_AI_AUDIO_PLUGIN_URL . 'assets/css/admin-settings.css', array('dashicons'), SOFTGM_AI_AUDIO_VERSION);
			wp_enqueue_style('softgm-ai-audio-admin-analytics', SOFTGM_AI_AUDIO_PLUGIN_URL . 'assets/css/admin-analytics.css', array('softgm-ai-audio-admin-settings'), SOFTGM_AI_AUDIO_VERSION);

			wp_enqueue_script('softgm-ai-audio-chartjs', SOFTGM_AI_AUDIO_PLUGIN_URL . 'assets/js/chart.min.js', array(), '4.5.1', true);
			wp_enqueue_script('softgm-ai-audio-admin-analytics', SOFTGM_AI_AUDIO_PLUGIN_URL . 'assets/js/admin-analytics.js', array('softgm-ai-audio-chartjs'), SOFTGM_AI_AUDIO_VERSION, true);
			wp_localize_script(
				'softgm-ai-audio-admin-analytics',
				'softgmAiAudioAnalyticsData',
				array(
					'nonce'    => wp_create_nonce('softgm_ai_audio_analytics_nonce'),
					'ajaxurl'  => admin_url('admin-ajax.php'),
					'chartUrl' => SOFTGM_AI_AUDIO_PLUGIN_URL . 'assets/js/chart.min.js',
				)
			);
		} elseif (strpos($hook, 'softgm-ai-audio-settings') !== false) {
			wp_enqueue_style('dashicons');
			wp_enqueue_style('softgm-ai-audio-admin-settings', SOFTGM_AI_AUDIO_PLUGIN_URL . 'assets/css/admin-settings.css', array('dashicons'), SOFTGM_AI_AUDIO_VERSION);
			wp_enqueue_script('softgm-ai-audio-admin-settings', SOFTGM_AI_AUDIO_PLUGIN_URL . 'assets/js/admin-settings.js', array('jquery'), SOFTGM_AI_AUDIO_VERSION, true);
			$this->enqueue_balance_assets();

			$server_engines   = $this->fetch_available_engines();
			$voices_by_engine = array();
			if (!empty($server_engines)) {
				foreach ($server_engines as $eng) {
					if (!empty($eng['voices'])) {
						$processed_voices = array();
						foreach ($eng['voices'] as $voice) {
							if (is_string($voice)) {
								$processed_voices[] = array('value' => $voice, 'label' => $voice);
							} elseif (is_array($voice) && isset($voice['value'], $voice['label'])) {
								$processed_voices[] = $voice;
							}
						}
						$voices_by_engine[$eng['engine_key']] = $processed_voices;
					}
				}
			}

			wp_localize_script(
				'softgm-ai-audio-admin-settings',
				'softgmAiAudioSettingsData',
				array(
					'voicesByEngine' => $voices_by_engine,
					'apiBase'        => $this->get_api_url(),
					'ajaxurl'        => admin_url('admin-ajax.php'),
					'nonce'          => wp_create_nonce('softgm_ai_audio_admin_nonce'),
					'queueNonce'     => wp_create_nonce('softgm_ai_audio_payment_nonce'),
				)
			);
		} elseif ($hook === 'post.php' || $hook === 'post-new.php') {
			wp_enqueue_style('dashicons');
			wp_enqueue_style('softgm-ai-audio-admin-metabox', SOFTGM_AI_AUDIO_PLUGIN_URL . 'assets/css/admin-metabox.css', array('dashicons'), SOFTGM_AI_AUDIO_VERSION);
			wp_enqueue_script('softgm-ai-audio-admin-metabox', SOFTGM_AI_AUDIO_PLUGIN_URL . 'assets/js/admin-metabox.js', array('jquery'), SOFTGM_AI_AUDIO_VERSION, true);
			$this->enqueue_balance_assets();
		}
	}

	/**
	 * Enqueue balance refresh assets when an API key is configured.
	 */
	private function enqueue_balance_assets()
	{
		if (empty(get_option('softgm_ai_audio_api_key', ''))) {
			return;
		}
		wp_enqueue_style('softgm-ai-audio-admin-balance', SOFTGM_AI_AUDIO_PLUGIN_URL . 'assets/css/admin-balance.css', array('dashicons'), SOFTGM_AI_AUDIO_VERSION);
		wp_enqueue_script('softgm-ai-audio-admin-balance', SOFTGM_AI_AUDIO_PLUGIN_URL . 'assets/js/admin-balance.js', array(), SOFTGM_AI_AUDIO_VERSION, true);
		wp_localize_script(
			'softgm-ai-audio-admin-balance',
			'softgmAiAudioBalanceData',
			array(
				'ajaxurl' => admin_url('admin-ajax.php'),
				'nonce'   => wp_create_nonce('softgm_ai_audio_balance_nonce'),
			)
		);
	}

	/**
	 * AJAX: Fetch live account balance from server.
	 */
	public function ajax_refresh_balance()
	{
		check_ajax_referer('softgm_ai_audio_balance_nonce', 'nonce');
		if (!current_user_can('edit_posts')) {
			wp_send_json_error(array('message' => 'دسترسی غیرمجاز.'), 403);
		}

		$account = $this->fetch_account_details(true);
		if (is_array($account) && isset($account['status']) && $account['status'] === 'success') {
			wp_send_json_success(
				array(
					'balance'           => (float) ($account['balance'] ?? 0),
					'balance_formatted' => self::format_currency($account['balance'] ?? 0),
					'total_generations' => isset($account['total_generations']) ? (int) $account['total_generations'] : null,
				)
			);
		}

		$msg = (is_array($account) && !empty($account['message'])) ? $account['message'] : 'دریافت موجودی ناموفق بود.';
		if (is_array($account) && !empty($account['detail']) && is_string($account['detail'])) {
			$msg = $account['detail'];
		}
		wp_send_json_error(array('message' => $msg));
	}

	/**
	 * Add audio column to post/page list table.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public function add_audio_column($columns)
	{
		$columns['softgm_ai_audio'] = esc_html__('صوت هوشمند', 'softgm-ai-audio');
		return $columns;
	}

	/**
	 * Render audio column cell.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 */
	public function render_audio_column($column, $post_id)
	{
		if ($column === 'softgm_ai_audio') {
			$has_audio = get_post_meta($post_id, '_softgm_ai_audio_attachment_id', true);
			if ($has_audio) {
				echo '<span style="color:#059669;font-weight:bold;"><span class="dashicons dashicons-yes" style="font-size:16px;width:16px;height:16px;vertical-align:middle"></span> ' . esc_html__('دارد', 'softgm-ai-audio') . '</span>';
			} else {
				echo '<span style="color:#94a3b8;"><span class="dashicons dashicons-no-alt" style="font-size:16px;width:16px;height:16px;vertical-align:middle"></span> ' . esc_html__('ندارد', 'softgm-ai-audio') . '</span>';
			}
		}
	}

	/**
	 * Add quick views for posts with/without audio.
	 *
	 * @param array $views Existing views.
	 * @return array
	 */
	public function add_audio_view($views)
	{
		global $typenow;
		$screen = function_exists('get_current_screen') ? get_current_screen() : null;
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Standard WordPress admin list table filter query vars.
		$post_type   = !empty($typenow) ? $typenow : ($screen ? $screen->post_type : (isset($_GET['post_type']) ? sanitize_key(wp_unslash($_GET['post_type'])) : 'post'));
		$current     = isset($_GET['softgm_ai_audio_filter']) ? sanitize_key(wp_unslash($_GET['softgm_ai_audio_filter'])) : '';
		$post_status = (!empty($_GET['post_status']) && $_GET['post_status'] !== 'all') ? sanitize_key(wp_unslash($_GET['post_status'])) : 'publish';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$has_audio_count = $this->count_posts_with_audio($post_type, $post_status);
		$no_audio_count  = $this->count_posts_without_audio($post_type, $post_status);

		$views['softgm_ai_audio_has'] = sprintf(
			'<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
			esc_url(add_query_arg(array('softgm_ai_audio_filter' => 'has_audio', 'paged' => false))),
			esc_attr($current === 'has_audio' ? 'current' : ''),
			esc_html__('دارای صدا', 'softgm-ai-audio'),
			absint($has_audio_count)
		);

		$views['softgm_ai_audio_no'] = sprintf(
			'<a href="%s" class="%s">%s <span class="count">(%d)</span></a>',
			esc_url(add_query_arg(array('softgm_ai_audio_filter' => 'no_audio', 'paged' => false))),
			esc_attr($current === 'no_audio' ? 'current' : ''),
			esc_html__('بدون صدا', 'softgm-ai-audio'),
			absint($no_audio_count)
		);

		return $views;
	}

	/**
	 * Add dropdown filter to post/page list tables.
	 *
	 * @param string $post_type Post type slug.
	 */
	public function add_audio_dropdown_filter($post_type)
	{
		if (!in_array($post_type, array('post', 'page'), true)) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Standard admin list table filter dropdown.
		$selected = isset($_GET['softgm_ai_audio_filter']) ? sanitize_key(wp_unslash($_GET['softgm_ai_audio_filter'])) : '';
		?>
		<select name="softgm_ai_audio_filter" id="filter-by-softgm-ai-audio">
			<option value=""><?php esc_html_e('همه وضعیت‌های صوت هوشمند', 'softgm-ai-audio'); ?></option>
			<option value="has_audio" <?php selected($selected, 'has_audio'); ?>><?php esc_html_e('دارای صوت هوشمند', 'softgm-ai-audio'); ?></option>
			<option value="no_audio" <?php selected($selected, 'no_audio'); ?>><?php esc_html_e('بدون صوت هوشمند', 'softgm-ai-audio'); ?></option>
		</select>
		<?php
	}

	/**
	 * Count posts with audio.
	 */
	private function count_posts_with_audio($post_type = 'post', $post_status = 'publish')
	{
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT p.ID)
				 FROM {$wpdb->posts} p
				 INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
				 WHERE p.post_type = %s
				   AND p.post_status = %s
				   AND pm.meta_key = %s
				   AND pm.meta_value != ''
				   AND pm.meta_value != '0'",
				$post_type,
				$post_status,
				'_softgm_ai_audio_attachment_id'
			)
		);
	}

	/**
	 * Count posts without audio.
	 */
	private function count_posts_without_audio($post_type = 'post', $post_status = 'publish')
	{
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT p.ID)
				 FROM {$wpdb->posts} p
				 LEFT JOIN {$wpdb->postmeta} pm ON (p.ID = pm.post_id AND pm.meta_key = %s AND pm.meta_value != '' AND pm.meta_value != '0')
				 WHERE p.post_type = %s
				   AND p.post_status = %s
				   AND pm.meta_id IS NULL",
				'_softgm_ai_audio_attachment_id',
				$post_type,
				$post_status
			)
		);
	}

	/**
	 * Filter list table main query by audio presence.
	 *
	 * @param WP_Query $query Main query.
	 */
	public function filter_posts_by_audio($query)
	{
		if (!is_admin() || !$query->is_main_query()) {
			return;
		}
		$screen = function_exists('get_current_screen') ? get_current_screen() : null;
		if ($screen && !in_array($screen->post_type, array('post', 'page'), true)) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Standard admin list table filter.
		if (isset($_GET['softgm_ai_audio_filter'])) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$filter = sanitize_key(wp_unslash($_GET['softgm_ai_audio_filter']));
			if ($filter === 'has_audio') {
				$meta_query   = (array) $query->get('meta_query');
				$meta_query[] = array(
					'key'     => '_softgm_ai_audio_attachment_id',
					'value'   => array('', '0'),
					'compare' => 'NOT IN',
				);
				$query->set('meta_query', $meta_query);
			} elseif ($filter === 'no_audio') {
				$meta_query   = (array) $query->get('meta_query');
				$meta_query[] = array(
					'relation' => 'OR',
					array(
						'key'     => '_softgm_ai_audio_attachment_id',
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => '_softgm_ai_audio_attachment_id',
						'value'   => array('', '0'),
						'compare' => 'IN',
					),
				);
				$query->set('meta_query', $meta_query);
			}
		}
	}

	/**
	 * Register top-level admin menu and submenus.
	 */
	public function add_plugin_page()
	{
		add_menu_page(
			esc_html__('صوتی‌ساز سافت جی‌ام', 'softgm-ai-audio'),
			esc_html__('صوتی‌ساز سافت جی‌ام', 'softgm-ai-audio'),
			'manage_options',
			'softgm-ai-audio-settings',
			array($this, 'create_admin_page'),
			'dashicons-microphone',
			26
		);

		add_submenu_page(
			'softgm-ai-audio-settings',
			esc_html__('پیشخوان و تنظیمات | صوتی‌ساز سافت جی‌ام', 'softgm-ai-audio'),
			esc_html__('پیشخوان و تنظیمات', 'softgm-ai-audio'),
			'manage_options',
			'softgm-ai-audio-settings',
			array($this, 'create_admin_page')
		);

		add_submenu_page(
			'softgm-ai-audio-settings',
			esc_html__('آمار و تحلیل | صوتی‌ساز سافت جی‌ام', 'softgm-ai-audio'),
			esc_html__('آمار و تحلیل', 'softgm-ai-audio'),
			'manage_options',
			'softgm-ai-audio-analytics',
			array($this, 'create_analytics_page')
		);

		add_submenu_page(
			'softgm-ai-audio-settings',
			esc_html__('مدیریت درخواست‌ها و صف | صوتی‌ساز سافت جی‌ام', 'softgm-ai-audio'),
			esc_html__('مدیریت درخواست‌ها و صف', 'softgm-ai-audio'),
			'manage_options',
			'softgm-ai-audio-settings&tab=tab-requests',
			array($this, 'create_admin_page')
		);
	}

	/**
	 * Render Analytics page.
	 */
	public function create_analytics_page()
	{
		if (!current_user_can('manage_options')) {
			return;
		}
		require_once SOFTGM_AI_AUDIO_PLUGIN_DIR . 'admin/views/analytics-page.php';
	}

	/**
	 * Render main Settings page.
	 */
	public function create_admin_page()
	{
		if (!current_user_can('manage_options')) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only display/pagination query args on admin page.
		$force_acct   = !empty($_GET['refresh_account']) || !empty($_GET['refresh']);
		$active_tab   = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : '';
		$force_tix    = !empty($_GET['refresh_tix']) || in_array($active_tab, array('support', 'tab-support'), true);
		$current_page = isset($_GET['softgm_ai_audio_page']) ? max(1, absint($_GET['softgm_ai_audio_page'])) : 1;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$account_details = $this->fetch_account_details($force_acct);
		$tickets         = $this->fetch_support_tickets($force_tix);
		$local_audios    = $this->get_local_audio_history();

		$url_to_post_id = array();
		foreach ($local_audios as $la) {
			if (!empty($la['link'])) {
				$url_to_post_id[rtrim($la['link'], '/')] = $la['post_id'];
			}
		}

		if (!empty($account_details['history'])) {
			$all_logs = array();
			foreach ($account_details['history'] as $api_log) {
				$api_log['type']      = 'api';
				$api_log['timestamp'] = isset($api_log['unix_ts'])
					? (int) $api_log['unix_ts']
					: strtotime(str_replace('Z', '+00:00', $api_log['created_at'] ?? ''));

				$normalized_url              = rtrim($api_log['post_url'] ?? '', '/');
				$api_log['post_id_resolved'] = ($normalized_url && isset($url_to_post_id[$normalized_url])) ? $url_to_post_id[$normalized_url] : 0;
				$all_logs[]                  = $api_log;
			}
		} else {
			$all_logs = $local_audios;
		}

		usort(
			$all_logs,
			function ($a, $b) {
				return (int) $b['timestamp'] - (int) $a['timestamp'];
			}
		);

		$per_page    = 10;
		$total_logs  = count($all_logs);
		$total_pages = (int) ceil($total_logs / $per_page);
		$offset      = ($current_page - 1) * $per_page;
		$paged_logs  = array_slice($all_logs, $offset, $per_page);

		$queue_requests = $this->get_all_audio_requests_status();
		$system_logs    = get_option('softgm_ai_audio_system_logs', array());

		require_once SOFTGM_AI_AUDIO_PLUGIN_DIR . 'admin/views/settings-page.php';
	}

	/**
	 * Fetches recent posts that have generated audio locally.
	 *
	 * @return array
	 */
	private function get_local_audio_history()
	{
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$post_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s ORDER BY meta_id DESC LIMIT 50",
				'_softgm_ai_audio_attachment_id'
			)
		);

		if (empty($post_ids)) {
			return array();
		}

		_prime_post_caches($post_ids, false, true);
		update_meta_cache('post', $post_ids);

		$account_details = $this->fetch_account_details();
		$engine_name_map = array();
		$voice_label_map = array();
		if (!empty($account_details['engines']) && is_array($account_details['engines'])) {
			foreach ($account_details['engines'] as $eng) {
				$engine_name_map[$eng['engine_key']] = $eng['engine_name'];
				if (!empty($eng['voices'])) {
					foreach ($eng['voices'] as $v) {
						if (is_array($v) && isset($v['value'], $v['label'])) {
							$voice_label_map[$v['value']] = $v['label'];
						}
					}
				}
			}
		}

		$history = array();
		foreach ($post_ids as $pid) {
			$p = get_post($pid);
			if (!$p) {
				continue;
			}

			$voice        = get_post_meta($p->ID, '_softgm_ai_audio_generated_voice', true);
			$chunks       = get_post_meta($p->ID, '_softgm_ai_audio_chunks', true);
			$is_hidden    = get_post_meta($p->ID, '_softgm_ai_audio_hidden', true);
			$generated_at = get_post_meta($p->ID, '_softgm_ai_audio_generated_at', true);
			$engine_key   = get_post_meta($p->ID, '_softgm_ai_audio_generated_engine', true);
			if (empty($engine_key)) {
				$engine_key = 'edge';
			}

			$char_count = 0;
			if (is_array($chunks)) {
				foreach ($chunks as $c) {
					$char_count += isset($c['text']) ? mb_strlen($c['text'], 'UTF-8') : 0;
				}
			}
			if ($char_count === 0 && !empty($p->post_content)) {
				$char_count = mb_strlen(wp_strip_all_tags($p->post_content), 'UTF-8');
			}

			$date_str       = $generated_at ? $generated_at : $p->post_modified;
			$text_snippet   = !empty($p->post_excerpt)
				? mb_substr($p->post_excerpt, 0, 100)
				: mb_substr(wp_strip_all_tags($p->post_content), 0, 100);
			$engine_display = isset($engine_name_map[$engine_key]) ? $engine_name_map[$engine_key] : $engine_key;
			$voice_display  = ($voice && isset($voice_label_map[$voice])) ? $voice_label_map[$voice] : ($voice ? $voice : '---');

			$history[] = array(
				'type'         => 'local',
				'post_id'      => $p->ID,
				'title'        => get_the_title($p->ID),
				'link'         => get_permalink($p->ID),
				'voice'        => $voice_display,
				'voice_key'    => $voice,
				'characters'   => $char_count,
				'date'         => $date_str,
				'timestamp'    => strtotime($date_str),
				'hidden'       => $is_hidden,
				'engine'       => $engine_key,
				'engine_name'  => $engine_display,
				'status'       => 'success',
				'text_snippet' => $text_snippet ? $text_snippet : '—',
			);
		}

		return $history;
	}

	/**
	 * Register plugin settings with sanitization callbacks.
	 */
	public function page_init()
	{
		$string_args = array(
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
		);

		register_setting('softgm_ai_audio_option_group', 'softgm_ai_audio_api_key', $string_args);
		register_setting('softgm_ai_audio_option_group', 'softgm_ai_audio_engine', $string_args);
		register_setting('softgm_ai_audio_option_group', 'softgm_ai_audio_voice', $string_args);

		// Player appearance settings group.
		$player_opts = array(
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

		foreach ($player_opts as $p_opt) {
			register_setting('softgm_ai_audio_player_option_group', $p_opt, $string_args);
		}
	}

	/**
	 * AJAX: Create support ticket.
	 */
	public function ajax_create_ticket()
	{
		check_ajax_referer('softgm_ai_audio_payment_nonce', 'nonce');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => 'دسترسی غیرمجاز.'), 403);
		}

		$api_key = get_option('softgm_ai_audio_api_key', '');
		$subject = isset($_POST['subject']) ? sanitize_text_field(wp_unslash($_POST['subject'])) : '';
		$message = isset($_POST['message']) ? sanitize_textarea_field(wp_unslash($_POST['message'])) : '';

		if (empty($api_key) || empty($subject) || empty($message)) {
			wp_send_json_error(array('message' => 'وارد کردن موضوع و متن پیام الزامی است.'));
		}

		$payload = array(
			'subject' => $subject,
			'message' => $message,
		);
		if (!empty($_POST['attachment_base64'])) {
			$raw_b64 = sanitize_text_field(wp_unslash($_POST['attachment_base64']));
			if (strlen($raw_b64) <= 15 * 1024 * 1024) {
				$payload['attachment_base64'] = $raw_b64;
				$payload['attachment_name']   = isset($_POST['attachment_name']) ? sanitize_file_name(wp_unslash($_POST['attachment_name'])) : 'screenshot.png';
			}
		}

		$response = wp_remote_post(
			$this->get_api_url() . '/api/tts/tickets',
			array(
				'headers'   => array(
					'Content-Type' => 'application/json',
					'X-API-Key'    => $api_key,
				),
				'body'      => wp_json_encode($payload),
				'timeout'   => 25,
				'sslverify' => true,
			)
		);

		delete_transient('softgm_ai_audio_tix_' . md5($api_key));
		self::$cached_tickets = null;

		$this->send_api_json_response($response);
	}

	/**
	 * AJAX: Reply to support ticket.
	 */
	public function ajax_reply_ticket()
	{
		check_ajax_referer('softgm_ai_audio_payment_nonce', 'nonce');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => 'دسترسی غیرمجاز.'), 403);
		}

		$api_key   = get_option('softgm_ai_audio_api_key', '');
		$ticket_id = isset($_POST['ticket_id']) ? absint($_POST['ticket_id']) : 0;
		$message   = isset($_POST['message']) ? sanitize_textarea_field(wp_unslash($_POST['message'])) : '';

		if (empty($api_key) || $ticket_id <= 0 || empty($message)) {
			wp_send_json_error(array('message' => 'ورودی نامعتبر است.'));
		}

		$payload = array('message' => $message);
		if (!empty($_POST['attachment_base64'])) {
			$raw_b64 = sanitize_text_field(wp_unslash($_POST['attachment_base64']));
			if (strlen($raw_b64) <= 15 * 1024 * 1024) {
				$payload['attachment_base64'] = $raw_b64;
				$payload['attachment_name']   = isset($_POST['attachment_name']) ? sanitize_file_name(wp_unslash($_POST['attachment_name'])) : 'screenshot.png';
			}
		}

		$response = wp_remote_post(
			$this->get_api_url() . "/api/tts/tickets/{$ticket_id}/reply",
			array(
				'headers'   => array(
					'Content-Type' => 'application/json',
					'X-API-Key'    => $api_key,
				),
				'body'      => wp_json_encode($payload),
				'timeout'   => 25,
				'sslverify' => true,
			)
		);

		delete_transient('softgm_ai_audio_tix_' . md5($api_key));
		self::$cached_tickets = null;

		$this->send_api_json_response($response);
	}

	/**
	 * AJAX: Get ticket detail.
	 */
	public function ajax_get_ticket()
	{
		check_ajax_referer('softgm_ai_audio_payment_nonce', 'nonce');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => 'دسترسی غیرمجاز.'), 403);
		}

		$api_key   = get_option('softgm_ai_audio_api_key', '');
		$ticket_id = isset($_POST['ticket_id']) ? absint($_POST['ticket_id']) : 0;

		if (empty($api_key) || $ticket_id <= 0) {
			wp_send_json_error(array('message' => 'شناسه تیکت نامعتبر است.'));
		}

		$response = wp_remote_get(
			$this->get_api_url() . "/api/tts/tickets/{$ticket_id}",
			array(
				'headers'   => array('X-API-Key' => $api_key),
				'timeout'   => 15,
				'sslverify' => true,
			)
		);

		if (is_wp_error($response)) {
			wp_send_json_error(array('message' => 'خطا در بارگذاری اطلاعات'));
		}

		$data = json_decode(wp_remote_retrieve_body($response), true);
		if (is_array($data) && isset($data['ticket'])) {
			wp_send_json_success($data);
		} else {
			wp_send_json_error(array('message' => 'تیکت یافت نشد'));
		}
	}

	/**
	 * AJAX: Get tickets list.
	 */
	public function ajax_get_tickets()
	{
		check_ajax_referer('softgm_ai_audio_payment_nonce', 'nonce');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => 'دسترسی غیرمجاز.'), 403);
		}

		$force             = !empty($_POST['force']);
		$tickets           = $this->fetch_support_tickets($force);
		$formatted_tickets = array();

		if (is_array($tickets)) {
			foreach ($tickets as $t) {
				$t['updated_at_jalali'] = SoftGM_AI_Audio_Jalali::format('Y/m/d H:i', $t['updated_at'] ?? '');
				$t['created_at_jalali'] = SoftGM_AI_Audio_Jalali::format('Y/m/d H:i', $t['created_at'] ?? '');
				$formatted_tickets[]    = $t;
			}
		}

		wp_send_json_success(array('tickets' => $formatted_tickets));
	}

	/**
	 * Fetch account details from backend (cached with transients).
	 *
	 * @param bool $force Bypass cache.
	 * @return array|null
	 */
	public function fetch_account_details($force = false)
	{
		if (!$force && self::$cached_account_details !== null) {
			return self::$cached_account_details;
		}

		$api_key = get_option('softgm_ai_audio_api_key', '');
		if (empty($api_key)) {
			return null;
		}

		$transient_key = 'softgm_ai_audio_acct_' . md5($api_key);
		if (!$force) {
			$cached = get_transient($transient_key);
			if (is_array($cached)) {
				self::$cached_account_details = $cached;
				return $cached;
			}
		}

		$response = wp_remote_get(
			$this->get_api_url() . '/api/tts/key-info',
			array(
				'headers'   => array('X-API-Key' => $api_key),
				'timeout'   => 6,
				'sslverify' => true,
			)
		);

		if (is_wp_error($response)) {
			return array(
				'status'  => 'error',
				'message' => 'خطا در ارتباط با سرور: ' . $response->get_error_message(),
			);
		}

		$code = wp_remote_retrieve_response_code($response);
		$data = json_decode(wp_remote_retrieve_body($response), true);

		if ($code === 403 && is_array($data) && !empty($data['detail']) && (strpos($data['detail'], 'احراز هویت نشده') !== false || strpos($data['detail'], 'احراز') !== false)) {
			update_option('softgm_ai_audio_domain_verified', 0);
			return array(
				'status'            => 'error',
				'domain_unverified' => true,
				'message'           => $data['detail'],
			);
		}

		if (is_array($data) && !empty($data['status']) && $data['status'] === 'success') {
			update_option('softgm_ai_audio_domain_verified', 1);
			$data['fetched_at'] = time();
			set_transient($transient_key, $data, 6 * HOUR_IN_SECONDS);
			self::$cached_account_details = $data;
			return $data;
		}

		if (is_array($data)) {
			return $data;
		}

		return array('status' => 'error', 'message' => 'پاسخ نامعتبر از سرور.');
	}

	/**
	 * Reset domain verification and flush cache when API key changes.
	 */
	public function on_api_key_updated($old_value, $value)
	{
		if ($old_value !== $value) {
			update_option('softgm_ai_audio_domain_verified', 0);
			delete_transient('softgm_ai_audio_acct_' . md5((string) $old_value));
			delete_transient('softgm_ai_audio_acct_' . md5((string) $value));
		}
	}

	/**
	 * Fetch available synthesis engines and voices.
	 *
	 * @param bool $force Bypass cache.
	 * @return array
	 */
	public function fetch_available_engines($force = false)
	{
		$transient_key = 'softgm_ai_audio_server_engines_v3';
		if (!$force) {
			$cached = get_transient($transient_key);
			if (is_array($cached) && !empty($cached)) {
				return $cached;
			}
		}

		$account = $this->fetch_account_details();
		if (!empty($account['engines']) && is_array($account['engines'])) {
			set_transient($transient_key, $account['engines'], HOUR_IN_SECONDS);
			return $account['engines'];
		}

		$domain = (string) wp_parse_url(home_url(), PHP_URL_HOST);
		$resp   = wp_remote_get(
			$this->get_api_url() . '/api/tts/engines',
			array(
				'headers'   => array('X-WP-Domain' => $domain),
				'timeout'   => 5,
				'sslverify' => true,
			)
		);

		if (!is_wp_error($resp)) {
			$data = json_decode(wp_remote_retrieve_body($resp), true);
			if (is_array($data) && !empty($data)) {
				set_transient($transient_key, $data, HOUR_IN_SECONDS);
				return $data;
			}
		}

		$default_gemini_voices = array(
			array('value' => 'Charon', 'label' => 'زمستان (آقا - بم و مقتدر)'),
			array('value' => 'Aoede', 'label' => 'پاییز (خانم - رسا و گیرا)'),
			array('value' => 'Fenrir', 'label' => 'بهار (آقا - پویا و گرم)'),
			array('value' => 'Kore', 'label' => 'تابستان (خانم - ملایم و آرام)'),
			array('value' => 'Puck', 'label' => 'آفتاب (آقا - پرانرژی)'),
			array('value' => 'Zephyr', 'label' => 'زفیر (خانم - شفاف و درخشان)'),
			array('value' => 'Leda', 'label' => 'لدا (خانم - جوان و دلنشین)'),
			array('value' => 'Callirrhoe', 'label' => 'کالیرهو (خانم - آرام و روان)'),
			array('value' => 'Autonoe', 'label' => 'آتونوئه (خانم - سرزنده و شاداب)'),
			array('value' => 'Sulafat', 'label' => 'سولافات (خانم - شیوا و پرطنین)'),
			array('value' => 'Orus', 'label' => 'اوروس (آقا - محکم و گوینده)'),
			array('value' => 'Enceladus', 'label' => 'انسلادوس (آقا - گرم و پادکستی)'),
			array('value' => 'Iapetus', 'label' => 'یاپتوس (آقا - عمیق و جدی)'),
			array('value' => 'Umbriel', 'label' => 'اومبریل (آقا - بم و آرام)'),
			array('value' => 'Achird', 'label' => 'آچیرد (آقا - دوستانه و رسا)'),
		);

		return array(
			array(
				'engine_key'         => 'gemini',
				'engine_name'        => 'موتور صوتی اولترا (Gemini 3.1 Flash)',
				'engine_description' => 'کیفیت استودیویی پرچمدار',
				'is_enabled'         => 1,
				'sort_order'         => 1,
				'price_per_char'     => 0.000100,
				'voices'             => $default_gemini_voices,
			),
			array(
				'engine_key'         => 'grok',
				'engine_name'        => 'موتور صوتی حرفه‌ای (Gemini 3.8 Flash)',
				'engine_description' => 'بیان طبیعی و منعطف (۲۵٪ اقتصادی‌تر)',
				'is_enabled'         => 1,
				'sort_order'         => 2,
				'price_per_char'     => 0.000075,
				'voices'             => $default_gemini_voices,
			),
			array(
				'engine_key'         => 'edge',
				'engine_name'        => 'موتور صوتی استاندارد (Gemini 3.8 Lite)',
				'engine_description' => 'پرسرعت و فوق‌العاده اقتصادی (۵۰٪ ارزان‌تر)',
				'is_enabled'         => 1,
				'sort_order'         => 3,
				'price_per_char'     => 0.000050,
				'voices'             => $default_gemini_voices,
			),
		);
	}

	/**
	 * Fetch free sample synthesis quota status for this domain.
	 *
	 * @param bool $force Bypass cache.
	 * @return array
	 */
	public function get_trial_status($force = false)
	{
		$domain        = (string) wp_parse_url(home_url(), PHP_URL_HOST);
		$transient_key = 'softgm_ai_audio_trial_status_' . md5($domain);
		if (!$force) {
			$cached = get_transient($transient_key);
			if (is_array($cached)) {
				return $cached;
			}
		}

		$resp = wp_remote_get(
			add_query_arg('domain', $domain, $this->get_api_url() . '/api/tts/trial/status'),
			array(
				'headers'   => array('X-WP-Domain' => $domain),
				'timeout'   => 4,
				'sslverify' => true,
			)
		);

		if (!is_wp_error($resp)) {
			$data = json_decode(wp_remote_retrieve_body($resp), true);
			if (is_array($data) && isset($data['has_used_trial'])) {
				set_transient($transient_key, $data, 30);
				return $data;
			}
		}

		return array(
			'eligible'       => true,
			'has_used_trial' => false,
			'max_characters' => 5000,
		);
	}

	/**
	 * Fetch support tickets (cached).
	 *
	 * @param bool $force Bypass cache.
	 * @return array
	 */
	public function fetch_support_tickets($force = false)
	{
		if (!$force && self::$cached_tickets !== null) {
			return self::$cached_tickets;
		}

		$api_key = get_option('softgm_ai_audio_api_key', '');
		if (empty($api_key)) {
			return array();
		}

		$transient_key = 'softgm_ai_audio_tix_' . md5($api_key);
		if (!$force) {
			$cached = get_transient($transient_key);
			if (is_array($cached)) {
				self::$cached_tickets = $cached;
				return $cached;
			}
		}

		$response = wp_remote_get(
			$this->get_api_url() . '/api/tts/tickets',
			array(
				'headers'   => array('X-API-Key' => $api_key),
				'timeout'   => 12,
				'sslverify' => true,
			)
		);

		if (is_wp_error($response)) {
			return array();
		}

		$data = json_decode(wp_remote_retrieve_body($response), true);
		if (is_array($data) && !isset($data['detail']) && !isset($data['error']) && !isset($data['message'])) {
			$valid     = array_values(array_filter($data, 'is_array'));
			$cache_ttl = !empty($valid) ? 60 : 15;
			set_transient($transient_key, $valid, $cache_ttl);
			self::$cached_tickets = $valid;
			return $valid;
		}

		return array();
	}

	/**
	 * Register post/page editor metabox.
	 */
	public function add_audio_metabox()
	{
		foreach (array('post', 'page') as $screen) {
			add_meta_box(
				'softgm_ai_audio_post_settings',
				esc_html__('تنظیمات صوتی‌ساز سافت جی‌ام', 'softgm-ai-audio'),
				array($this, 'render_audio_metabox'),
				$screen,
				'side',
				'high'
			);
		}
	}

	/**
	 * Render post/page editor metabox.
	 *
	 * @param WP_Post $post Current post object.
	 */
	public function render_audio_metabox($post)
	{
		wp_nonce_field('softgm_ai_audio_metabox_nonce_action', 'softgm_ai_audio_metabox_nonce');

		$hidden        = get_post_meta($post->ID, '_softgm_ai_audio_hidden', true);
		$attachment_id = get_post_meta($post->ID, '_softgm_ai_audio_attachment_id', true);
		$custom_engine = get_post_meta($post->ID, '_softgm_ai_audio_custom_engine', true);
		$custom_voice  = get_post_meta($post->ID, '_softgm_ai_audio_custom_voice', true);
		$pending       = get_post_meta($post->ID, '_softgm_ai_audio_pending_requests', true);

		$is_processing     = false;
		$active_request_id = '';
		if (!empty($pending) && is_array($pending)) {
			foreach ($pending as $req) {
				if (isset($req['status']) && in_array($req['status'], array('queued', 'processing'), true)) {
					$is_processing     = true;
					$active_request_id = $req['request_id'] ?? '';
					break;
				}
			}
		}

		$account_details = $this->fetch_account_details();
		$server_engines  = $this->fetch_available_engines();

		$post_obj        = get_post($post->ID);
		$content_text    = $this->api_handler->extract_content_for_generation($post_obj);
		$char_count      = mb_strlen($content_text, 'UTF-8');
		$site_engine_opt = get_option('softgm_ai_audio_engine');
		$site_engine     = !empty($site_engine_opt) ? $site_engine_opt : 'gemini';
		$engine_for_cost = !empty($custom_engine) ? $custom_engine : $site_engine;
		$price_per_char  = null;
		$estimated_cost  = null;

		if (!empty($server_engines)) {
			foreach ($server_engines as $eng) {
				if ($eng['engine_key'] === $engine_for_cost) {
					$price_per_char = (float) $eng['price_per_char'];
					break;
				}
			}
			if ($price_per_char === null && isset($server_engines[0]['price_per_char'])) {
				$price_per_char = (float) $server_engines[0]['price_per_char'];
			}
			if ($price_per_char !== null) {
				$estimated_cost = round($char_count * $price_per_char, 6);
			}
		}
		if ($estimated_cost === null) {
			$estimated_cost = round($char_count * 0.0001, 6);
		}

		$voices_by_engine    = array();
		$engine_prices_array = array();
		if (!empty($server_engines)) {
			foreach ($server_engines as $eng) {
				$engine_prices_array[$eng['engine_key']] = (float) ($eng['price_per_char'] ?? 0.0001);
				if (!empty($eng['voices'])) {
					$processed_voices = array();
					foreach ($eng['voices'] as $voice) {
						if (is_string($voice)) {
							$processed_voices[] = array('value' => $voice, 'label' => $voice);
						} elseif (is_array($voice) && isset($voice['value'], $voice['label'])) {
							$processed_voices[] = $voice;
						}
					}
					$voices_by_engine[$eng['engine_key']] = $processed_voices;
				}
			}
		}

		$nonce_val      = wp_create_nonce('softgm_ai_audio_payment_nonce');
		$api_key        = get_option('softgm_ai_audio_api_key', '');
		$is_trial_mode  = empty($api_key);
		$trial_status   = $is_trial_mode ? $this->get_trial_status() : array();
		$has_used_trial = !empty($trial_status['has_used_trial']);

		wp_localize_script(
			'softgm-ai-audio-admin-metabox',
			'softgmAiAudioMetaboxData',
			array(
				'voices'            => $voices_by_engine,
				'baseApiUrl'        => $this->get_api_url(),
				'postId'            => (int) $post->ID,
				'nonce'             => $nonce_val,
				'charCount'         => (int) $char_count,
				'siteDefaultEngine' => $site_engine,
				'enginePrices'      => $engine_prices_array,
				'isProcessing'      => (bool) $is_processing,
				'isTrial'           => (bool) $is_trial_mode,
				'hasUsedTrial'      => (bool) $has_used_trial,
			)
		);
		?>
		<div class="ai-audio-metabox-wrapper" style="font-size:13px" data-post-id="<?php echo (int) $post->ID; ?>">

			<?php if ($is_trial_mode) : ?>
				<div style="background:<?php echo $has_used_trial ? '#fef2f2' : '#f5f3ff'; ?>;border:1.5px solid <?php echo $has_used_trial ? '#fecaca' : '#c4b5fd'; ?>;border-radius:10px;padding:12px;margin-bottom:12px;text-align:right">
					<div style="display:flex;align-items:center;gap:6px;font-weight:700;color:<?php echo $has_used_trial ? '#991b1b' : '#6d28d9'; ?>;font-size:13px;margin-bottom:6px">
						<span class="dashicons dashicons-<?php echo $has_used_trial ? 'lock' : 'gift'; ?>"></span>
						<span><?php echo $has_used_trial ? esc_html__('سهمیه تبدیل رایگان مصرف شده', 'softgm-ai-audio') : esc_html__('تبدیل رایگان نمونه (بدون کلید API)', 'softgm-ai-audio'); ?></span>
					</div>
					<p style="margin:0 0 6px;font-size:11.5px;color:<?php echo $has_used_trial ? '#7f1d1d' : '#5b21b6'; ?>;line-height:1.6">
						<?php if ($has_used_trial) : ?>
							<?php esc_html_e('سهمیه ۱ صفحه تبدیل رایگان برای این دامنه استفاده شده است. برای تولید صوت سایر نوشته‌ها کلید API خود را در تنظیمات وارد نمایید.', 'softgm-ai-audio'); ?>
						<?php else : ?>
							<?php esc_html_e('می‌توانید این صفحه را تا سقف ۵,۰۰۰ کاراکتر به صورت رایگان تبدیل صوتی کنید.', 'softgm-ai-audio'); ?>
						<?php endif; ?>
					</p>
					<div style="font-size:11.5px;color:#4b5563">
						<?php esc_html_e('تعداد کاراکتر:', 'softgm-ai-audio'); ?> <strong><?php echo esc_html(number_format_i18n($char_count)); ?></strong> / ۵,۰۰۰
						<?php if ($char_count > 5000) : ?>
							<span style="color:#dc2626;font-weight:bold;margin-right:4px"><?php esc_html_e('(بیشتر از سقف مجاز نمونه)', 'softgm-ai-audio'); ?></span>
						<?php endif; ?>
					</div>
					<div style="margin-top:8px;padding-top:6px;border-top:1px dashed <?php echo $has_used_trial ? '#fca5a5' : '#ddd6fe'; ?>;display:flex;justify-content:flex-end">
						<button type="button" id="ai-audio-refresh-trial-btn" data-nonce="<?php echo esc_attr($nonce_val); ?>"
							style="background:none;border:none;color:<?php echo $has_used_trial ? '#991b1b' : '#6d28d9'; ?>;font-size:11px;cursor:pointer;padding:0;text-decoration:underline;display:inline-flex;align-items:center;gap:4px">
							<span class="dashicons dashicons-update" style="font-size:13px;width:13px;height:13px"></span>
							<span><?php esc_html_e('استعلام مجدد وضعیت سهمیه', 'softgm-ai-audio'); ?></span>
						</button>
					</div>
				</div>
			<?php else : ?>
				<div class="ai-cost-box">
					<div><span class="dashicons dashicons-edit" style="font-size:14px;width:14px;height:14px;vertical-align:middle"></span> <strong><?php echo esc_html(number_format_i18n($char_count)); ?></strong> <?php esc_html_e('کاراکتر', 'softgm-ai-audio'); ?></div>
					<?php if ($estimated_cost !== null) : ?>
						<div><span class="dashicons dashicons-money-alt" style="font-size:14px;width:14px;height:14px;vertical-align:middle"></span> <?php esc_html_e('هزینه تخمینی:', 'softgm-ai-audio'); ?> <strong><?php echo esc_html(self::format_currency($estimated_cost)); ?></strong></div>
					<?php else : ?>
						<div><span class="dashicons dashicons-money-alt" style="font-size:14px;width:14px;height:14px;vertical-align:middle"></span> <?php esc_html_e('هزینه تخمینی:', 'softgm-ai-audio'); ?> <strong><?php esc_html_e('در حال محاسبه', 'softgm-ai-audio'); ?></strong></div>
					<?php endif; ?>
					<?php if (isset($account_details['balance'])) : ?>
						<div class="ai-audio-balance-line"
							data-cost="<?php echo $estimated_cost !== null ? esc_attr($estimated_cost) : ''; ?>"
							data-balance="<?php echo esc_attr((float) $account_details['balance']); ?>"
							style="color:<?php echo ($estimated_cost !== null && (float) $account_details['balance'] >= $estimated_cost) ? '#065f46' : '#991b1b'; ?>">
							<?php esc_html_e('موجودی:', 'softgm-ai-audio'); ?> <strong class="ai-audio-balance"><?php echo esc_html(self::format_currency($account_details['balance'])); ?></strong>
							<button type="button" class="ai-audio-balance-refresh" data-ai-refresh-balance title="<?php esc_attr_e('به‌روزرسانی موجودی', 'softgm-ai-audio'); ?>"><span class="dashicons dashicons-update"></span></button>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div id="ai-audio-status-box" class="ai-status-box"
				style="background:<?php echo $is_processing ? '#fef3c7' : ($attachment_id ? '#f0fdf4' : '#f1f5f9'); ?>;border:1px solid <?php echo $is_processing ? '#fde68a' : ($attachment_id ? '#bbf7d0' : '#e5e7eb'); ?>">
				<span id="ai-audio-status-text">
					<?php if ($is_processing) : ?>
						<?php echo esc_html('در حال پردازش... (شناسه: ' . substr($active_request_id, 0, 8) . '...)'); ?>
					<?php elseif ($attachment_id) : ?>
						<?php esc_html_e('صدا موجود است', 'softgm-ai-audio'); ?>
					<?php else : ?>
						<?php esc_html_e('صدایی ساخته نشده', 'softgm-ai-audio'); ?>
					<?php endif; ?>
				</span>
				<span id="ai-audio-queue-pos" style="display:block;font-size:11px;color:#6b7280;margin-top:2px"></span>
			</div>

			<?php if (!$is_processing) : ?>
				<?php if ($is_trial_mode && $has_used_trial) : ?>
					<a href="<?php echo esc_url(admin_url('admin.php?page=softgm-ai-audio-settings')); ?>" class="button ai-btn-full"
						style="text-align:center;background:#7c3aed;color:#fff;border-color:#6d28d9;font-weight:700">
						<span class="dashicons dashicons-admin-network" style="vertical-align:middle;font-size:15px;width:15px;height:15px"></span> <?php esc_html_e('اتصال کلید API', 'softgm-ai-audio'); ?>
					</a>
				<?php elseif ($is_trial_mode && $char_count > 5000) : ?>
					<button type="button" class="button ai-btn-full" disabled style="cursor:not-allowed;opacity:0.65">
						<?php esc_html_e('متن بیش از سقف نمونه رایگان (۵۰۰۰ کاراکتر)', 'softgm-ai-audio'); ?>
					</button>
				<?php else : ?>
					<button type="button" class="button ai-btn-full <?php echo $is_trial_mode ? '' : 'ai-btn-green'; ?>" id="ai-audio-generate-btn"
						data-post-id="<?php echo esc_attr($post->ID); ?>" data-nonce="<?php echo esc_attr($nonce_val); ?>"
						style="<?php echo $is_trial_mode ? 'background:linear-gradient(135deg,#7c3aed,#6366f1);color:#fff;border-color:#4f46e5;font-weight:700' : ''; ?>">
						<span class="dashicons <?php echo $is_trial_mode ? 'dashicons-gift' : 'dashicons-microphone'; ?>" style="vertical-align:middle;font-size:15px;width:15px;height:15px"></span>
						<?php echo $is_trial_mode ? esc_html__('تولید صدای نمونه (رایگان)', 'softgm-ai-audio') : esc_html__('تولید صدا همین الان', 'softgm-ai-audio'); ?>
					</button>
				<?php endif; ?>
			<?php else : ?>
				<button type="button" class="button ai-btn-full" disabled style="cursor:not-allowed;opacity:0.6">
					<?php esc_html_e('در صف پردازش...', 'softgm-ai-audio'); ?>
				</button>
				<button type="button" class="button ai-btn-full" id="ai-audio-sync-btn"
					data-post-id="<?php echo esc_attr($post->ID); ?>" data-nonce="<?php echo esc_attr($nonce_val); ?>"
					style="margin-top:5px;background:#6366f1;color:#fff;border-color:#4f46e5;font-weight:600">
					<span class="dashicons dashicons-update" style="vertical-align:middle;font-size:15px;width:15px;height:15px"></span> <?php esc_html_e('استعلام و بازیابی از سرور', 'softgm-ai-audio'); ?>
				</button>
				<button type="button" class="button ai-btn-full ai-btn-danger" id="ai-audio-cancel-btn"
					data-post-id="<?php echo esc_attr($post->ID); ?>" data-nonce="<?php echo esc_attr($nonce_val); ?>"
					style="margin-top:5px">
					<span class="dashicons dashicons-dismiss" style="vertical-align:middle;font-size:15px;width:15px;height:15px"></span> <?php esc_html_e('لغو پردازش', 'softgm-ai-audio'); ?>
				</button>
			<?php endif; ?>

			<?php $last_err = get_post_meta($post->ID, '_softgm_ai_audio_last_error', true); ?>
			<?php if (!empty($last_err)) : ?>
				<div style="background:#fef2f2;border:1px solid #fee2e2;color:#991b1b;padding:8px 10px;border-radius:6px;font-size:11px;margin-top:8px;line-height:1.5">
					<strong><?php esc_html_e('آخرین پیام/خطا:', 'softgm-ai-audio'); ?></strong><br><?php echo esc_html($last_err); ?>
				</div>
			<?php endif; ?>

			<?php if ($attachment_id) : ?>
				<div style="display:flex;flex-direction:column;gap:5px;margin-top:8px">
					<button type="button" class="button ai-btn-full ai-audio-action-btn" data-action="toggle_visibility"
						data-post-id="<?php echo esc_attr($post->ID); ?>">
						<?php if ('1' === $hidden) : ?>
							<span class="dashicons dashicons-visibility" style="vertical-align:middle;font-size:15px;width:15px;height:15px"></span> <?php esc_html_e('فعال‌سازی نمایش', 'softgm-ai-audio'); ?>
						<?php else : ?>
							<span class="dashicons dashicons-hidden" style="vertical-align:middle;font-size:15px;width:15px;height:15px"></span> <?php esc_html_e('پنهان‌سازی از سایت', 'softgm-ai-audio'); ?>
						<?php endif; ?>
					</button>
					<button type="button" class="button ai-btn-full ai-audio-action-btn ai-btn-danger" data-action="delete_file"
						data-post-id="<?php echo esc_attr($post->ID); ?>">
						<span class="dashicons dashicons-trash" style="vertical-align:middle;font-size:15px;width:15px;height:15px"></span> <?php esc_html_e('حذف فایل صوتی', 'softgm-ai-audio'); ?>
					</button>
				</div>
			<?php endif; ?>

			<div style="margin-top:8px;border-top:1px solid #e5e7eb;padding-top:8px">
				<?php if ($attachment_id || $is_processing) : ?>
					<button type="button" class="button ai-btn-full ai-btn-warning" id="ai-audio-reprocess-btn"
						data-post-id="<?php echo esc_attr($post->ID); ?>" data-nonce="<?php echo esc_attr($nonce_val); ?>">
						<span class="dashicons dashicons-update" style="vertical-align:middle;font-size:15px;width:15px;height:15px"></span> <?php esc_html_e('پردازش مجدد', 'softgm-ai-audio'); ?>
					</button>
				<?php endif; ?>
				<button type="button" class="button ai-btn-full" id="ai-audio-clear-cache-btn"
					data-post-id="<?php echo esc_attr($post->ID); ?>" data-nonce="<?php echo esc_attr($nonce_val); ?>"
					style="margin-top:6px;background:#fef2f2;color:#b91c1c;border-color:#fca5a5;font-weight:600">
					<span class="dashicons dashicons-trash" style="vertical-align:middle;font-size:15px;width:15px;height:15px"></span> <?php esc_html_e('پاکسازی کش و چانک‌های این صفحه', 'softgm-ai-audio'); ?>
				</button>
			</div>

			<hr style="border:0;border-top:1px solid #e5e7eb;margin:12px 0" />

			<div class="ai-meta-field">
				<label class="ai-meta-label" for="ai_audio_custom_engine"><?php esc_html_e('موتور صوتی این نوشته', 'softgm-ai-audio'); ?></label>
				<select name="softgm_ai_audio_custom_engine" id="ai_audio_custom_engine" class="ai-meta-select">
					<option value="" <?php selected($custom_engine, ''); ?>><?php esc_html_e('پیش‌فرض سایت', 'softgm-ai-audio'); ?></option>
					<?php if (!empty($server_engines)) : ?>
						<?php foreach ($server_engines as $eng) : ?>
							<option value="<?php echo esc_attr($eng['engine_key']); ?>" <?php selected($custom_engine, $eng['engine_key']); ?> <?php disabled(empty($eng['is_enabled']), true); ?>>
								<?php echo esc_html($eng['engine_name']); ?>
								<?php if (empty($eng['is_enabled'])) : ?>
									<?php esc_html_e(' (غیرفعال)', 'softgm-ai-audio'); ?>
								<?php endif; ?>
							</option>
						<?php endforeach; ?>
					<?php else : ?>
						<option value="" disabled><?php esc_html_e('موتورها از سرور بارگذاری نشده‌اند', 'softgm-ai-audio'); ?></option>
					<?php endif; ?>
				</select>
			</div>

			<div class="ai-meta-field">
				<label class="ai-meta-label" for="ai_audio_custom_voice"><?php esc_html_e('گوینده این نوشته', 'softgm-ai-audio'); ?></label>
				<select name="softgm_ai_audio_custom_voice" id="ai_audio_custom_voice" class="ai-meta-select"
					data-current="<?php echo esc_attr($custom_voice); ?>">
					<option value=""><?php esc_html_e('پیش‌فرض سایت', 'softgm-ai-audio'); ?></option>
				</select>
			</div>

			<button type="button" id="ai-audio-metabox-preview-btn" class="button ai-btn-full" style="margin-bottom:5px">
				<?php esc_html_e('▶ شنیدن نمونه صدا', 'softgm-ai-audio'); ?>
			</button>
		</div>
		<?php
	}

	/**
	 * Save metabox fields.
	 *
	 * @param int $post_id Post ID.
	 */
	public function save_audio_metabox_data($post_id)
	{
		if (!isset($_POST['softgm_ai_audio_metabox_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['softgm_ai_audio_metabox_nonce'])), 'softgm_ai_audio_metabox_nonce_action')) {
			return;
		}
		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}

		$post_type = isset($_POST['post_type']) ? sanitize_text_field(wp_unslash($_POST['post_type'])) : '';
		if ('page' === $post_type) {
			if (!current_user_can('edit_page', $post_id)) {
				return;
			}
		} else {
			if (!current_user_can('edit_post', $post_id)) {
				return;
			}
		}

		$engine = isset($_POST['softgm_ai_audio_custom_engine']) ? sanitize_key(wp_unslash($_POST['softgm_ai_audio_custom_engine'])) : '';
		$voice  = isset($_POST['softgm_ai_audio_custom_voice']) ? preg_replace('/[^a-zA-Z0-9\-]/', '', sanitize_text_field(wp_unslash($_POST['softgm_ai_audio_custom_voice']))) : '';

		update_post_meta($post_id, '_softgm_ai_audio_custom_engine', $engine);
		update_post_meta($post_id, '_softgm_ai_audio_custom_voice', $voice);
	}

	/**
	 * Helper to get configured API URL.
	 *
	 * @return string
	 */
	private function get_api_url()
	{
		$url = defined('SOFTGM_AI_AUDIO_CUSTOM_API_URL') ? SOFTGM_AI_AUDIO_CUSTOM_API_URL : SOFTGM_AI_AUDIO_DEFAULT_API_URL;
		return rtrim($url, '/');
	}

	/**
	 * Normalize backend HTTP response to wp_send_json_*.
	 *
	 * @param array|WP_Error $response HTTP response.
	 */
	private function send_api_json_response($response)
	{
		if (is_wp_error($response)) {
			wp_send_json_error(array('message' => 'خطا در ارتباط با سرور: ' . $response->get_error_message()));
		}

		$code = wp_remote_retrieve_response_code($response);
		$body = wp_remote_retrieve_body($response);
		$data = json_decode($body, true);

		if ($code >= 200 && $code < 300) {
			if (is_array($data)) {
				wp_send_json_success(array('message' => $data['message'] ?? 'عملیات موفق بود.', 'data' => $data));
			}
			wp_send_json_success(array('message' => 'عملیات موفق بود.'));
		}

		$msg = '';
		if (is_array($data)) {
			if (isset($data['detail'])) {
				$msg = is_array($data['detail']) ? wp_json_encode($data['detail']) : (string) $data['detail'];
			} elseif (isset($data['message'])) {
				$msg = (string) $data['message'];
			}
		}
		if (empty($msg)) {
			$msg = 'خطا در برقراری ارتباط با سرور صوتی‌ساز (کد: ' . $code . ')';
		}
		wp_send_json_error(array('message' => $msg));
	}

	/**
	 * AJAX: Delete audio attachment and clear post meta.
	 */
	public function ajax_delete_audio_file()
	{
		check_ajax_referer('softgm_ai_audio_payment_nonce', 'nonce');

		$post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
		if (!$post_id) {
			wp_send_json_error(array('message' => 'شناسه نوشته نامعتبر است.'));
		}
		if (!current_user_can('edit_post', $post_id) && !current_user_can('manage_options')) {
			wp_send_json_error(array('message' => 'دسترسی غیرمجاز.'), 403);
		}

		$audio_id = get_post_meta($post_id, '_softgm_ai_audio_attachment_id', true);
		if ($audio_id) {
			wp_delete_attachment((int) $audio_id, true);
		}

		$keys = array(
			'_softgm_ai_audio_attachment_id',
			'_softgm_ai_audio_chunks',
			'_softgm_ai_audio_generated_hash',
			'_softgm_ai_audio_generated_engine',
			'_softgm_ai_audio_generated_voice',
			'_softgm_ai_audio_queued_hash',
			'_softgm_ai_audio_queued_engine',
			'_softgm_ai_audio_queued_voice',
			'_softgm_ai_audio_pending_requests',
		);
		foreach ($keys as $k) {
			delete_post_meta($post_id, $k);
		}

		wp_send_json_success(array('message' => 'فایل صوتی با موفقیت از هاست حذف شد.'));
	}

	/**
	 * AJAX: Clear local and remote synthesis cache for a post.
	 */
	public function ajax_clear_post_cache()
	{
		try {
			if (!check_ajax_referer('softgm_ai_audio_payment_nonce', 'nonce', false) && !check_ajax_referer('softgm_ai_audio_admin_nonce', 'nonce', false)) {
				wp_send_json_error(array('message' => 'اعتبارسنجی امنیتی ناموفق بود.'), 403);
			}

			$post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
			if (!$post_id) {
				wp_send_json_error(array('message' => 'شناسه نوشته نامعتبر است.'));
			}
			if (!current_user_can('edit_post', $post_id) && !current_user_can('manage_options')) {
				wp_send_json_error(array('message' => 'دسترسی غیرمجاز.'), 403);
			}

			$post = get_post($post_id);
			if (!$post) {
				wp_send_json_error(array('message' => 'نوشته یافت نشد.'));
			}

			$audio_id = get_post_meta($post_id, '_softgm_ai_audio_attachment_id', true);
			if ($audio_id) {
				wp_delete_attachment((int) $audio_id, true);
			}

			$clean_text = $this->api_handler->extract_content_text($post);
			$this->api_handler->clear_post_cache($post_id);
			if (empty($clean_text)) {
				$clean_text = wp_strip_all_tags($post->post_title . "\n\n" . $post->post_content);
			}

			$raw_chunks   = get_post_meta($post_id, '_softgm_ai_audio_chunks', true);
			$chunk_hashes = array();
			if (is_array($raw_chunks)) {
				foreach ($raw_chunks as $ch) {
					if (is_array($ch)) {
						if (!empty($ch['hash'])) {
							$chunk_hashes[] = sanitize_text_field($ch['hash']);
						} elseif (!empty($ch['id'])) {
							$chunk_hashes[] = sanitize_text_field($ch['id']);
						}
					}
				}
			}
			foreach (array('_softgm_ai_audio_generated_hash', '_softgm_ai_audio_queued_hash') as $hk) {
				$hval = get_post_meta($post_id, $hk, true);
				if (!empty($hval)) {
					$chunk_hashes[] = sanitize_text_field($hval);
				}
			}
			$chunk_hashes = array_values(array_unique(array_filter($chunk_hashes)));

			$engine  = get_post_meta($post_id, '_softgm_ai_audio_generated_engine', true) ?: (get_post_meta($post_id, '_softgm_ai_audio_custom_engine', true) ?: get_option('softgm_ai_audio_engine', 'edge'));
			$voice   = get_post_meta($post_id, '_softgm_ai_audio_generated_voice', true) ?: (get_post_meta($post_id, '_softgm_ai_audio_custom_voice', true) ?: get_option('softgm_ai_audio_voice', ''));
			$domain  = (string) wp_parse_url(home_url(), PHP_URL_HOST);
			$api_key = get_option('softgm_ai_audio_api_key', '');

			$meta_keys = array(
				'_softgm_ai_audio_attachment_id',
				'_softgm_ai_audio_chunks',
				'_softgm_ai_audio_generated_hash',
				'_softgm_ai_audio_generated_engine',
				'_softgm_ai_audio_generated_voice',
				'_softgm_ai_audio_generated_at',
				'_softgm_ai_audio_queued_hash',
				'_softgm_ai_audio_queued_engine',
				'_softgm_ai_audio_queued_voice',
				'_softgm_ai_audio_pending_requests',
				'_softgm_ai_audio_is_trial',
				'_softgm_ai_audio_last_error',
				'_softgm_ai_audio_events_log',
			);
			foreach ($meta_keys as $mk) {
				delete_post_meta($post_id, $mk);
			}

			delete_transient('softgm_ai_audio_trial_status_' . md5($domain));

			$headers = array(
				'Content-Type' => 'application/json',
				'X-WP-Domain'  => $domain,
			);
			if (!empty($api_key)) {
				$headers['X-API-Key'] = $api_key;
			}

			$resp = wp_remote_post(
				$this->get_api_url() . '/api/tts/cache/clear-text',
				array(
					'headers'   => $headers,
					'body'      => wp_json_encode(
						array(
							'text'         => $clean_text,
							'voice'        => $voice,
							'engine'       => $engine,
							'domain'       => $domain,
							'clear_trial'  => empty($api_key),
							'chunk_hashes' => $chunk_hashes,
						)
					),
					'timeout'   => 10,
					'sslverify' => true,
				)
			);

			$server_msg = 'کش محلی و چانک‌های این صفحه با موفقیت پاکسازی شدند.';
			if (!is_wp_error($resp)) {
				$resp_body = json_decode(wp_remote_retrieve_body($resp), true);
				if (is_array($resp_body) && !empty($resp_body['message'])) {
					$server_msg = sanitize_text_field($resp_body['message']);
				}
			}

			wp_send_json_success(array('message' => $server_msg));
		} catch (\Throwable $e) {
			wp_send_json_error(array('message' => 'خطا در فرآیند پاکسازی کش: ' . $e->getMessage()));
		}
	}

	/**
	 * AJAX: Refresh sample quota status (authenticated editors/admins only).
	 */
	public function ajax_refresh_trial_status()
	{
		if (!check_ajax_referer('softgm_ai_audio_payment_nonce', 'nonce', false) && !check_ajax_referer('softgm_ai_audio_admin_nonce', 'nonce', false)) {
			wp_send_json_error(array('message' => 'اعتبارسنجی امنیتی ناموفق بود.'), 403);
		}
		if (!current_user_can('edit_posts')) {
			wp_send_json_error(array('message' => 'دسترسی غیرمجاز است.'), 403);
		}

		$domain = (string) wp_parse_url(home_url(), PHP_URL_HOST);
		delete_transient('softgm_ai_audio_trial_status_' . md5($domain));
		$status = $this->get_trial_status(true);
		wp_send_json_success($status);
	}

	/**
	 * AJAX: Direct outbound domain verification with SoftGM TTS service (SSL verified).
	 */
	public function ajax_verify_domain_action()
	{
		if (!check_ajax_referer('softgm_ai_audio_admin_nonce', 'nonce', false) && !check_ajax_referer('softgm_ai_audio_payment_nonce', 'nonce', false)) {
			wp_send_json_error(array('message' => 'اعتبارسنجی امنیتی ناموفق بود. لطفاً صفحه را تازه‌سازی کنید.'), 403);
		}
		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => 'دسترسی غیرمجاز است.'), 403);
		}

		$api_key = isset($_POST['api_key']) ? sanitize_text_field(wp_unslash($_POST['api_key'])) : get_option('softgm_ai_audio_api_key', '');
		if (empty($api_key)) {
			wp_send_json_error(array('message' => 'لطفاً ابتدا کلید API اختصاصی دامنه را وارد فرمایید.'));
		}

		update_option('softgm_ai_audio_api_key', $api_key);

		$raw_host        = (string) wp_parse_url(home_url(), PHP_URL_HOST);
		$clean_domain    = preg_replace('#^www\.#i', '', strtolower(trim($raw_host)));
		$verify_endpoint = $this->get_api_url() . '/api/verify-domain';

		$payload = array(
			'domain'          => $clean_domain,
			'api_key'         => $api_key,
			'client_site_url' => home_url(),
			'plugin_version'  => SOFTGM_AI_AUDIO_VERSION,
		);

		$response = wp_remote_post(
			$verify_endpoint,
			array(
				'body'      => wp_json_encode($payload),
				'headers'   => array(
					'Content-Type' => 'application/json',
					'X-API-Key'    => $api_key,
					'X-WP-Domain'  => $clean_domain,
				),
				'timeout'   => 15,
				'sslverify' => true,
			)
		);

		if (is_wp_error($response)) {
			update_option('softgm_ai_audio_domain_verified', 0);
			wp_send_json_error(
				array(
					'message'  => 'خطا در برقراری ارتباط با سرور سافت جی‌ام: ' . $response->get_error_message(),
					'verified' => 0,
				)
			);
		}

		$code = wp_remote_retrieve_response_code($response);
		$body = json_decode(wp_remote_retrieve_body($response), true);

		if ($code === 200 && is_array($body) && !empty($body['verified'])) {
			update_option('softgm_ai_audio_domain_verified', 1);
			wp_send_json_success(
				array(
					'message'  => 'دامنه «' . $clean_domain . '» با موفقیت در سامانه مرکزی احراز و فعال گردید.',
					'verified' => 1,
					'domain'   => $clean_domain,
				)
			);
		}

		update_option('softgm_ai_audio_domain_verified', 0);
		$err = (is_array($body) && !empty($body['detail']))
			? (string) $body['detail']
			: ((is_array($body) && !empty($body['message'])) ? (string) $body['message'] : 'احراز دامنه ناموفق بود. لطفاً بررسی فرمایید این کلید برای دامنه «' . $clean_domain . '» صادر شده باشد.');
		wp_send_json_error(
			array(
				'message'  => $err,
				'verified' => 0,
			)
		);
	}

	/**
	 * AJAX: Toggle player visibility on a specific post.
	 */
	public function ajax_toggle_audio_visibility()
	{
		check_ajax_referer('softgm_ai_audio_payment_nonce', 'nonce');

		$post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
		if (!$post_id) {
			wp_send_json_error(array('message' => 'شناسه نوشته نامعتبر است.'));
		}
		if (!current_user_can('edit_post', $post_id) && !current_user_can('manage_options')) {
			wp_send_json_error(array('message' => 'دسترسی غیرمجاز.'), 403);
		}

		$is_hidden = get_post_meta($post_id, '_softgm_ai_audio_hidden', true);
		$new_state = ('1' === $is_hidden) ? '' : '1';
		update_post_meta($post_id, '_softgm_ai_audio_hidden', $new_state);

		wp_send_json_success(
			array(
				'message' => $new_state ? 'نمایش صوت در سایت غیرفعال شد.' : 'نمایش صوت در سایت فعال شد.',
				'hidden'  => $new_state,
			)
		);
	}

	/**
	 * AJAX: Queue audio generation for a post.
	 */
	public function ajax_generate_audio_now()
	{
		check_ajax_referer('softgm_ai_audio_payment_nonce', 'nonce');

		$post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
		if (!$post_id) {
			wp_send_json_error(array('message' => 'شناسه نوشته نامعتبر است.'));
		}
		if (!current_user_can('edit_post', $post_id)) {
			wp_send_json_error(array('message' => 'دسترسی غیرمجاز.'), 403);
		}

		$post = get_post($post_id);
		if (!$post) {
			wp_send_json_error(array('message' => 'نوشته یافت نشد.'));
		}

		$api_key  = get_option('softgm_ai_audio_api_key', '');
		$is_trial = empty($api_key);

		if ($is_trial) {
			$trial_status = $this->get_trial_status();
			if (!empty($trial_status['has_used_trial'])) {
				wp_send_json_error(array('message' => 'سهمیه ۱ صفحه تبدیل رایگان برای این دامنه قبلاً استفاده شده است. لطفاً کلید API وارد نمایید.'));
			}
		}

		$pending = get_post_meta($post_id, '_softgm_ai_audio_pending_requests', true);
		if (!empty($pending) && is_array($pending)) {
			foreach ($pending as $req) {
				if (isset($req['status']) && in_array($req['status'], array('queued', 'processing'), true)) {
					wp_send_json_error(
						array(
							'message'    => 'یک پردازش در حال انجام است. لطفاً صبر کنید یا ابتدا آن را لغو کنید.',
							'request_id' => $req['request_id'] ?? '',
						)
					);
				}
			}
		}

		$content = $this->api_handler->extract_content_for_generation($post);
		if (empty($content)) {
			wp_send_json_error(array('message' => 'محتوایی برای تبدیل یافت نشد.'));
		}

		$char_count = mb_strlen($content, 'UTF-8');
		if ($is_trial && $char_count > 5000) {
			wp_send_json_error(array('message' => 'سقف مجاز تبدیل رایگان حداکثر ۵,۰۰۰ کاراکتر است (محتوای این نوشته ' . number_format_i18n($char_count) . ' کاراکتر است).'));
		}

		$custom_engine = isset($_POST['custom_engine'])
			? sanitize_key(wp_unslash($_POST['custom_engine']))
			: get_post_meta($post_id, '_softgm_ai_audio_custom_engine', true);

		$custom_voice = isset($_POST['custom_voice'])
			? preg_replace('/[^a-zA-Z0-9\-]/', '', sanitize_text_field(wp_unslash($_POST['custom_voice'])))
			: get_post_meta($post_id, '_softgm_ai_audio_custom_voice', true);

		$engine = !empty($custom_engine) ? $custom_engine : get_option('softgm_ai_audio_engine', 'gemini');
		$voice  = !empty($custom_voice) ? $custom_voice : get_option('softgm_ai_audio_voice', 'Charon');

		$api_url = $this->get_api_url();
		$engine  = sanitize_key($engine);
		$voice   = preg_replace('/[^a-zA-Z0-9\-]/', '', (string) $voice);
		if (empty($voice)) {
			$voice = ($engine === 'gemini') ? 'Charon' : (($engine === 'grok') ? 'eve' : 'fa-IR-FaridNeural');
		}

		$site_host       = (string) wp_parse_url(home_url(), PHP_URL_HOST);
		$target_endpoint = $is_trial ? ($api_url . '/api/tts/trial/synthesize') : ($api_url . '/api/tts/synthesize');
		$req_headers     = array(
			'Content-Type'     => 'application/json',
			'X-WP-Domain'      => $site_host,
			'X-Plugin-Version' => SOFTGM_AI_AUDIO_VERSION,
		);
		if (!$is_trial) {
			$req_headers['X-API-Key'] = $api_key;
		}

		$response = wp_remote_post(
			$target_endpoint,
			array(
				'headers'     => $req_headers,
				'body'        => wp_json_encode(
					array(
						'text'           => $content,
						'engine'         => $engine,
						'voice'          => $voice,
						'title'          => get_the_title($post_id),
						'subtitle'       => get_bloginfo('name'),
						'comment'        => get_permalink($post_id),
						'webhook_url'    => SoftGM_AI_Audio_API::get_webhook_url(),
						'plugin_version' => SOFTGM_AI_AUDIO_VERSION,
						'domain'         => $site_host,
						'is_trial'       => $is_trial,
					)
				),
				'method'      => 'POST',
				'data_format' => 'body',
				'timeout'     => 30,
				'sslverify'   => true,
			)
		);

		if (is_wp_error($response)) {
			$err_msg = 'خطا در ارتباط با سرور: ' . $response->get_error_message();
			update_post_meta($post_id, '_softgm_ai_audio_last_error', $err_msg);
			SoftGM_AI_Audio_API::log_event($post_id, 'error', $err_msg);
			wp_send_json_error(array('message' => $err_msg));
		}

		$data = json_decode(wp_remote_retrieve_body($response), true);
		if (is_array($data) && isset($data['status']) && $data['status'] === 'queued') {
			$pending_requests = array(
				array(
					'request_id' => sanitize_text_field($data['request_id']),
					'index'      => 0,
					'status'     => 'queued',
				),
			);
			update_post_meta($post_id, '_softgm_ai_audio_pending_requests', $pending_requests);
			update_post_meta($post_id, '_softgm_ai_audio_api_url', $api_url);
			update_post_meta($post_id, '_softgm_ai_audio_api_key', $api_key);
			update_post_meta($post_id, '_softgm_ai_audio_queued_hash', md5($content));
			update_post_meta($post_id, '_softgm_ai_audio_queued_engine', $engine);
			update_post_meta($post_id, '_softgm_ai_audio_queued_voice', $voice);
			delete_post_meta($post_id, '_softgm_ai_audio_last_error');

			if ($is_trial) {
				update_post_meta($post_id, '_softgm_ai_audio_is_trial', 1);
				delete_transient('softgm_ai_audio_trial_status_' . md5($site_host));
			}

			if (!wp_next_scheduled('softgm_ai_audio_check_pending_requests')) {
				wp_schedule_event(time(), 'softgm_ai_audio_fifteen_seconds', 'softgm_ai_audio_check_pending_requests');
			}

			$is_cached = !empty($data['is_fully_cached']);
			$msg       = $is_cached
				? 'فایل صوتی این نوشته در کش سرور موجود بود و بدون کسر هزینه بازیابی شد.'
				: 'درخواست تولید صدا در صف پردازش قرار گرفت.';

			SoftGM_AI_Audio_API::log_event($post_id, 'info', $msg . ' (شناسه: ' . sanitize_text_field($data['request_id']) . ')');

			wp_send_json_success(
				array(
					'message'    => $msg,
					'is_cached'  => $is_cached,
					'request_id' => sanitize_text_field($data['request_id']),
				)
			);
		}

		$detail = (is_array($data) && isset($data['detail'])) ? $data['detail'] : '';
		$err    = is_array($detail) ? ($detail['message'] ?? wp_json_encode($detail)) : (string) $detail;
		if (empty($err) && is_array($data) && !empty($data['message'])) {
			$err = (string) $data['message'];
		}
		if (empty($err)) {
			$err = 'خطای نامشخص از سرور (کد: ' . wp_remote_retrieve_response_code($response) . ')';
		}
		update_post_meta($post_id, '_softgm_ai_audio_last_error', $err);
		SoftGM_AI_Audio_API::log_event($post_id, 'error', 'خطا در ثبت درخواست: ' . $err);
		wp_send_json_error(array('message' => $err));
	}

	/**
	 * AJAX: Check remote server synthesis cache.
	 */
	public function ajax_check_cache()
	{
		check_ajax_referer('softgm_ai_audio_payment_nonce', 'nonce');

		$post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
		if (!$post_id) {
			wp_send_json_error(array('message' => 'شناسه نوشته نامعتبر است.'));
		}
		if (!current_user_can('edit_post', $post_id)) {
			wp_send_json_error(array('message' => 'دسترسی غیرمجاز.'), 403);
		}

		$post = get_post($post_id);
		if (!$post) {
			wp_send_json_error(array('message' => 'نوشته یافت نشد.'));
		}

		$content = $this->api_handler->extract_content_for_generation($post);
		if (empty($content)) {
			wp_send_json_error(array('message' => 'محتوایی یافت نشد.'));
		}

		$engine  = get_post_meta($post_id, '_softgm_ai_audio_custom_engine', true) ?: get_option('softgm_ai_audio_engine', 'gemini');
		$voice   = get_post_meta($post_id, '_softgm_ai_audio_custom_voice', true) ?: get_option('softgm_ai_audio_voice', 'Charon');
		$api_key = get_option('softgm_ai_audio_api_key', '');
		$api_url = $this->get_api_url();

		$response = wp_remote_post(
			$api_url . '/api/tts/check-cache',
			array(
				'headers'   => array(
					'Content-Type'     => 'application/json',
					'X-API-Key'        => $api_key,
					'X-WP-Domain'      => (string) wp_parse_url(home_url(), PHP_URL_HOST),
					'X-Plugin-Version' => SOFTGM_AI_AUDIO_VERSION,
				),
				'body'      => wp_json_encode(
					array(
						'text'   => $content,
						'voice'  => $voice,
						'engine' => $engine,
					)
				),
				'timeout'   => 15,
				'sslverify' => true,
			)
		);

		if (is_wp_error($response)) {
			wp_send_json_error(array('message' => $response->get_error_message()));
		}

		$data = json_decode(wp_remote_retrieve_body($response), true);
		if (is_array($data) && isset($data['status']) && $data['status'] === 'success') {
			wp_send_json_success($data);
		}
		$err = (is_array($data) && isset($data['detail'])) ? (string) $data['detail'] : 'خطا در بررسی کش';
		wp_send_json_error(array('message' => $err));
	}

	/**
	 * AJAX: Poll processing status for a post.
	 */
	public function ajax_check_processing_status()
	{
		check_ajax_referer('softgm_ai_audio_payment_nonce', 'nonce');

		$post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
		if (!$post_id) {
			wp_send_json_error(array('message' => 'شناسه نوشته نامعتبر است.'));
		}
		if (!current_user_can('edit_post', $post_id)) {
			wp_send_json_error(array('message' => 'دسترسی غیرمجاز.'), 403);
		}

		$pending       = get_post_meta($post_id, '_softgm_ai_audio_pending_requests', true);
		$api_url       = get_post_meta($post_id, '_softgm_ai_audio_api_url', true);
		$api_key       = get_post_meta($post_id, '_softgm_ai_audio_api_key', true);
		$attachment_id = get_post_meta($post_id, '_softgm_ai_audio_attachment_id', true);

		if ($attachment_id && (empty($pending) || !is_array($pending))) {
			wp_send_json_success(
				array(
					'state'   => 'completed',
					'message' => 'صدا آماده است. صفحه را رفرش کنید.',
				)
			);
		}

		if (!empty($pending) && is_array($pending)) {
			$active_req = null;
			foreach ($pending as $req) {
				if (isset($req['status']) && in_array($req['status'], array('queued', 'processing'), true)) {
					$active_req = $req;
					break;
				}
			}

			$is_trial_req = get_post_meta($post_id, '_softgm_ai_audio_is_trial', true) || empty($api_key);
			if ($active_req && !empty($api_url)) {
				$status_path = ($is_trial_req || empty($api_key))
					? ('/api/tts/trial/request/' . rawurlencode($active_req['request_id']))
					: ('/api/tts/request/' . rawurlencode($active_req['request_id']));

				$status_headers = array(
					'X-WP-Domain' => (string) wp_parse_url(home_url(), PHP_URL_HOST),
				);
				if (!empty($api_key)) {
					$status_headers['X-API-Key'] = $api_key;
				}

				$status_resp = wp_remote_get(
					rtrim($api_url, '/') . $status_path,
					array(
						'headers'   => $status_headers,
						'timeout'   => 10,
						'sslverify' => true,
					)
				);

				if (!is_wp_error($status_resp)) {
					$sdata = json_decode(wp_remote_retrieve_body($status_resp), true);
					if (is_array($sdata) && isset($sdata['status']) && $sdata['status'] === 'completed') {
						$this->api_handler->process_pending_requests_for_post($post_id);
						wp_send_json_success(
							array(
								'state'    => 'completed',
								'message'  => 'صدا آماده است. صفحه را رفرش کنید.',
								'position' => 0,
							)
						);
					}
					if (is_array($sdata) && isset($sdata['status']) && $sdata['status'] === 'failed') {
						delete_post_meta($post_id, '_softgm_ai_audio_pending_requests');
						delete_post_meta($post_id, '_softgm_ai_audio_api_url');
						delete_post_meta($post_id, '_softgm_ai_audio_api_key');
						wp_send_json_success(
							array(
								'state'    => 'failed',
								'message'  => 'پردازش با خطا مواجه شد.',
								'position' => 0,
							)
						);
					}
				}

				$queue_resp = wp_remote_get(
					rtrim($api_url, '/') . '/api/tts/queue/position/' . rawurlencode($active_req['request_id']),
					array(
						'headers'   => array('X-API-Key' => $api_key),
						'timeout'   => 10,
						'sslverify' => true,
					)
				);

				$position  = null;
				$queue_msg = '';
				if (!is_wp_error($queue_resp)) {
					$qdata = json_decode(wp_remote_retrieve_body($queue_resp), true);
					if (is_array($qdata) && isset($qdata['position'])) {
						$position  = (int) $qdata['position'];
						$queue_msg = isset($qdata['message']) ? sanitize_text_field($qdata['message']) : '';
					}
				}

				wp_send_json_success(
					array(
						'state'      => $active_req['status'],
						'request_id' => $active_req['request_id'],
						'position'   => $position,
						'message'    => ($position > 0) ? $queue_msg : (($position === 0) ? 'در حال پردازش...' : 'در صف پردازش...'),
					)
				);
			}
		}

		if (!$attachment_id) {
			$this->api_handler->process_pending_requests_for_post($post_id);
			$attachment_id = get_post_meta($post_id, '_softgm_ai_audio_attachment_id', true);
			if ($attachment_id) {
				wp_send_json_success(
					array(
						'state'   => 'completed',
						'message' => 'صدا آماده است. صفحه را رفرش کنید.',
					)
				);
			}
			wp_send_json_success(
				array(
					'state'   => 'checking',
					'message' => 'در حال بررسی نتیجه...',
				)
			);
		}

		wp_send_json_success(
			array(
				'state'   => 'idle',
				'message' => 'پردازش فعالی وجود ندارد.',
			)
		);
	}

	/**
	 * AJAX: Cancel active synthesis request.
	 */
	public function ajax_cancel_processing()
	{
		check_ajax_referer('softgm_ai_audio_payment_nonce', 'nonce');

		$post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
		if (!$post_id) {
			wp_send_json_error(array('message' => 'شناسه نوشته نامعتبر است.'));
		}
		if (!current_user_can('edit_post', $post_id) && !current_user_can('manage_options')) {
			wp_send_json_error(array('message' => 'دسترسی غیرمجاز.'), 403);
		}

		$pending = get_post_meta($post_id, '_softgm_ai_audio_pending_requests', true);
		$api_url = get_post_meta($post_id, '_softgm_ai_audio_api_url', true) ?: $this->get_api_url();
		$api_key = get_post_meta($post_id, '_softgm_ai_audio_api_key', true) ?: get_option('softgm_ai_audio_api_key', '');

		if (empty($pending) || !is_array($pending)) {
			wp_send_json_error(array('message' => 'پردازش فعالی برای این نوشته وجود ندارد.'));
		}

		$cancelled    = false;
		$cancel_error = '';
		foreach ($pending as $req) {
			if (isset($req['status']) && in_array($req['status'], array('queued', 'processing'), true)) {
				$cancel_resp = wp_remote_post(
					rtrim($api_url, '/') . '/api/tts/cancel/' . rawurlencode($req['request_id']),
					array(
						'headers'   => array(
							'X-API-Key'   => $api_key,
							'X-WP-Domain' => (string) wp_parse_url(home_url(), PHP_URL_HOST),
						),
						'timeout'   => 10,
						'sslverify' => true,
					)
				);

				if (is_wp_error($cancel_resp)) {
					$cancel_error = $cancel_resp->get_error_message();
				} else {
					$cancelled = true;
				}
				break;
			}
		}

		if ($cancelled) {
			foreach (array('_softgm_ai_audio_pending_requests', '_softgm_ai_audio_api_url', '_softgm_ai_audio_api_key', '_softgm_ai_audio_queued_hash', '_softgm_ai_audio_queued_engine', '_softgm_ai_audio_queued_voice', '_softgm_ai_audio_last_error') as $mk) {
				delete_post_meta($post_id, $mk);
			}
			SoftGM_AI_Audio_API::log_event($post_id, 'info', 'پردازش صوتی توسط مدیر لغو و قفل نوشته آزاد شد.');
			wp_send_json_success(array('message' => 'پردازش با موفقیت لغو شد و قفل نوشته آزاد گردید.'));
		}

		$msg = $cancel_error ? "خطا در لغو: {$cancel_error}" : 'پردازش فعالی برای لغو یافت نشد.';
		wp_send_json_error(array('message' => $msg));
	}

	/**
	 * AJAX: Reprocess audio.
	 */
	public function ajax_reprocess_audio()
	{
		check_ajax_referer('softgm_ai_audio_payment_nonce', 'nonce');

		$post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
		if (!$post_id) {
			wp_send_json_error(array('message' => 'شناسه نوشته نامعتبر است.'));
		}
		if (!current_user_can('edit_post', $post_id) && !current_user_can('manage_options')) {
			wp_send_json_error(array('message' => 'دسترسی غیرمجاز.'), 403);
		}

		$api_url        = get_post_meta($post_id, '_softgm_ai_audio_api_url', true) ?: $this->get_api_url();
		$api_key        = get_post_meta($post_id, '_softgm_ai_audio_api_key', true) ?: get_option('softgm_ai_audio_api_key', '');
		$pending        = get_post_meta($post_id, '_softgm_ai_audio_pending_requests', true);
		$old_request_id = null;

		if (!empty($pending) && is_array($pending)) {
			$first          = reset($pending);
			$old_request_id = $first['request_id'] ?? null;
		}

		if ($old_request_id) {
			$resp = wp_remote_post(
				rtrim($api_url, '/') . '/api/tts/reprocess/' . rawurlencode($old_request_id),
				array(
					'headers'   => array('X-API-Key' => $api_key),
					'timeout'   => 15,
					'sslverify' => true,
				)
			);

			if (is_wp_error($resp)) {
				wp_send_json_error(array('message' => 'خطا در ارتباط با سرور.'));
			}

			$data = json_decode(wp_remote_retrieve_body($resp), true);
			if (is_array($data) && isset($data['status']) && $data['status'] === 'queued') {
				$new_id = sanitize_text_field($data['new_request_id']);
				update_post_meta(
					$post_id,
					'_softgm_ai_audio_pending_requests',
					array(
						array(
							'request_id' => $new_id,
							'index'      => 0,
							'status'     => 'queued',
						),
					)
				);
				update_post_meta($post_id, '_softgm_ai_audio_api_url', $api_url);
				update_post_meta($post_id, '_softgm_ai_audio_api_key', $api_key);

				if (!wp_next_scheduled('softgm_ai_audio_check_pending_requests')) {
					wp_schedule_event(time(), 'softgm_ai_audio_fifteen_seconds', 'softgm_ai_audio_check_pending_requests');
				}

				wp_send_json_success(
					array(
						'message'        => 'پردازش مجدد در صف قرار گرفت. هزینه پردازش قبلی قابل بازگشت نیست.',
						'new_request_id' => $new_id,
					)
				);
			}

			$err = (is_array($data) && isset($data['detail'])) ? (string) $data['detail'] : ((is_array($data) && isset($data['message'])) ? (string) $data['message'] : 'خطا در پردازش مجدد');
			wp_send_json_error(array('message' => $err));
		}

		do_action('softgm_ai_audio_generate_now_fallback', $post_id);
		$this->ajax_generate_audio_now();
	}

	/**
	 * AJAX: Record player analytics event locally.
	 */
	public function ajax_track_event()
	{
		if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'softgm_ai_audio_track_nonce')) {
			wp_send_json_error(array('message' => 'nonce invalid'), 403);
		}

		$post_id    = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
		$event_type = isset($_POST['event_type']) ? sanitize_key(wp_unslash($_POST['event_type'])) : '';
		$event_data = isset($_POST['event_data']) ? json_decode(sanitize_text_field(wp_unslash($_POST['event_data'])), true) : array();

		if ($post_id <= 0 || empty($event_type)) {
			wp_send_json_error(array('message' => 'invalid params'));
		}

		$remote_ip  = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
		$user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'])) : '';
		$session_id = hash('sha256', $remote_ip . $user_agent . gmdate('Y-m-d'));

		if (!SoftGM_AI_Audio_Analytics::table_exists()) {
			SoftGM_AI_Audio_Analytics::create_tables();
		}

		$result = SoftGM_AI_Audio_Analytics::record_event($post_id, $event_type, is_array($event_data) ? $event_data : array(), $session_id);

		if ($result !== false) {
			wp_send_json_success();
		}
		wp_send_json_error(array('message' => 'db error'));
	}

	/**
	 * AJAX: Load analytics data for admin dashboard.
	 */
	public function ajax_get_analytics()
	{
		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => 'unauthorized'), 403);
		}
		check_ajax_referer('softgm_ai_audio_analytics_nonce', 'nonce');

		$days = isset($_POST['days']) ? max(7, min(365, absint($_POST['days']))) : 30;

		if (!SoftGM_AI_Audio_Analytics::table_exists()) {
			SoftGM_AI_Audio_Analytics::create_tables();
		}

		wp_send_json_success(
			array(
				'kpi'       => SoftGM_AI_Audio_Analytics::get_kpi_stats($days),
				'daily'     => SoftGM_AI_Audio_Analytics::get_daily_stats($days),
				'top_posts' => SoftGM_AI_Audio_Analytics::get_top_posts($days, 0),
				'speeds'    => SoftGM_AI_Audio_Analytics::get_speed_distribution($days),
				'hl_colors' => SoftGM_AI_Audio_Analytics::get_highlight_color_distribution($days),
			)
		);
	}

	/**
	 * AJAX: Clear all local analytics events.
	 */
	public function ajax_clear_analytics()
	{
		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => 'unauthorized'), 403);
		}
		check_ajax_referer('softgm_ai_audio_analytics_nonce', 'nonce');

		$deleted = SoftGM_AI_Audio_Analytics::clear_all_events();
		if ($deleted !== false) {
			wp_send_json_success(array('message' => 'همه داده‌ها پاک شد'));
		}
		wp_send_json_error(array('message' => 'خطا در پاک کردن'));
	}

	/**
	 * Retrieve all tracked audio requests for queue management tab.
	 *
	 * @return array
	 */
	public function get_all_audio_requests_status()
	{
		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$pending_post_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s ORDER BY meta_id DESC LIMIT 30",
				'_softgm_ai_audio_pending_requests'
			)
		);
		$other_post_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key IN (%s, %s) ORDER BY meta_id DESC LIMIT 40",
				'_softgm_ai_audio_attachment_id',
				'_softgm_ai_audio_last_error'
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$all_post_ids = array_unique(array_merge((array) $pending_post_ids, (array) $other_post_ids));
		if (empty($all_post_ids)) {
			return array();
		}

		_prime_post_caches($all_post_ids, false, true);
		update_meta_cache('post', $all_post_ids);
		$requests = array();

		foreach ($all_post_ids as $pid) {
			$post = get_post($pid);
			if (!$post) {
				continue;
			}

			$pending       = get_post_meta($pid, '_softgm_ai_audio_pending_requests', true);
			$attachment_id = get_post_meta($pid, '_softgm_ai_audio_attachment_id', true);
			$last_error    = get_post_meta($pid, '_softgm_ai_audio_last_error', true);
			$engine        = get_post_meta($pid, '_softgm_ai_audio_generated_engine', true) ?: (get_post_meta($pid, '_softgm_ai_audio_custom_engine', true) ?: get_option('softgm_ai_audio_engine', 'gemini'));
			$voice         = get_post_meta($pid, '_softgm_ai_audio_generated_voice', true) ?: (get_post_meta($pid, '_softgm_ai_audio_custom_voice', true) ?: get_option('softgm_ai_audio_voice', ''));
			$generated_at  = get_post_meta($pid, '_softgm_ai_audio_generated_at', true);
			$logs          = get_post_meta($pid, '_softgm_ai_audio_events_log', true);
			if (!is_array($logs)) {
				$logs = array();
			}

			$status     = 'none';
			$request_id = '';
			if (!empty($pending) && is_array($pending)) {
				$first_req  = reset($pending);
				$request_id = $first_req['request_id'] ?? '';
				$req_status = $first_req['status'] ?? 'queued';
				if ($req_status === 'completed' && !$attachment_id) {
					$status = 'ready_server';
				} elseif (in_array($req_status, array('queued', 'processing'), true)) {
					$status = $req_status;
				} elseif ($req_status === 'failed') {
					$status = 'failed';
				}
			} elseif ($attachment_id) {
				$status = 'completed';
			} elseif (!empty($last_error)) {
				$status = 'failed';
			}

			$requests[] = array(
				'post_id'        => (int) $pid,
				'title'          => $post->post_title ? $post->post_title : ('نوشته #' . $pid),
				'edit_url'       => get_edit_post_link($pid),
				'view_url'       => get_permalink($pid),
				'status'         => $status,
				'request_id'     => $request_id,
				'engine'         => $engine,
				'voice'          => $voice,
				'attachment_id'  => $attachment_id,
				'audio_file_url' => $attachment_id ? wp_get_attachment_url($attachment_id) : '',
				'last_error'     => $last_error,
				'updated_at'     => $generated_at ? $generated_at : $post->post_modified,
				'logs'           => $logs,
			);
		}

		usort(
			$requests,
			function ($a, $b) {
				$weight = array(
					'ready_server' => 1,
					'processing'   => 2,
					'queued'       => 3,
					'failed'       => 4,
					'completed'    => 5,
					'none'         => 6,
				);
				$wa = $weight[$a['status']] ?? 9;
				$wb = $weight[$b['status']] ?? 9;
				if ($wa !== $wb) {
					return $wa - $wb;
				}
				return strcmp($b['updated_at'], $a['updated_at']);
			}
		);

		return $requests;
	}

	/**
	 * AJAX: Sync single post request with server.
	 */
	public function ajax_sync_post_request()
	{
		check_ajax_referer('softgm_ai_audio_payment_nonce', 'nonce');
		$post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
		if (!$post_id || (!current_user_can('edit_post', $post_id) && !current_user_can('manage_options'))) {
			wp_send_json_error(array('message' => 'دسترسی غیرمجاز یا شناسه نوشته نامعتبر است.'), 403);
		}

		SoftGM_AI_Audio_API::log_event($post_id, 'info', 'درخواست دستی همگام‌سازی و بازیابی از سرور توسط مدیر سایت.');
		$this->api_handler->process_pending_requests_for_post($post_id);

		$attachment_id = get_post_meta($post_id, '_softgm_ai_audio_attachment_id', true);
		if ($attachment_id) {
			wp_send_json_success(array('message' => 'صوت با موفقیت از سرور دریافت و متصل شد!'));
		}

		$pending  = get_post_meta($post_id, '_softgm_ai_audio_pending_requests', true);
		$last_err = get_post_meta($post_id, '_softgm_ai_audio_last_error', true);

		if (!empty($pending) && is_array($pending)) {
			$first = reset($pending);
			$st    = $first['status'] ?? 'unknown';
			$msg   = ($st === 'processing' || $st === 'queued')
				? 'تبدیل هنوز در سرور در حال انجام است. لطفاً چند لحظه دیگر دوباره بررسی کنید.'
				: "وضعیت در سرور: {$st}";
			wp_send_json_success(array('message' => $msg));
		}

		if (!empty($last_err)) {
			wp_send_json_error(array('message' => 'خطا در بازیابی: ' . $last_err));
		}

		wp_send_json_success(array('message' => 'وضعیت نوشته بررسی شد.'));
	}

	/**
	 * AJAX: Sync all pending requests with server.
	 */
	public function ajax_sync_all_requests()
	{
		check_ajax_referer('softgm_ai_audio_payment_nonce', 'nonce');
		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => 'دسترسی غیرمجاز.'), 403);
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$pending_rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s",
				'_softgm_ai_audio_pending_requests'
			)
		);

		$synced_count    = 0;
		$completed_count = 0;

		if (!empty($pending_rows)) {
			foreach ($pending_rows as $row) {
				$pid = (int) $row->post_id;
				$this->api_handler->process_pending_requests_for_post($pid);
				$synced_count++;
				if (get_post_meta($pid, '_softgm_ai_audio_attachment_id', true)) {
					$completed_count++;
				}
			}
		}

		wp_send_json_success(
			array(
				'message' => sprintf('تعداد %d درخواست بررسی شد. %d صوت با موفقیت دریافت و تکمیل شد.', $synced_count, $completed_count),
			)
		);
	}

	/**
	 * AJAX: Reset stuck processing lock for a post.
	 */
	public function ajax_reset_post_lock()
	{
		check_ajax_referer('softgm_ai_audio_payment_nonce', 'nonce');
		$post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
		if (!$post_id || (!current_user_can('edit_post', $post_id) && !current_user_can('manage_options'))) {
			wp_send_json_error(array('message' => 'دسترسی غیرمجاز یا شناسه نوشته نامعتبر است.'), 403);
		}

		foreach (array('_softgm_ai_audio_pending_requests', '_softgm_ai_audio_api_url', '_softgm_ai_audio_api_key', '_softgm_ai_audio_queued_hash', '_softgm_ai_audio_queued_engine', '_softgm_ai_audio_queued_voice', '_softgm_ai_audio_last_error') as $mk) {
			delete_post_meta($post_id, $mk);
		}

		SoftGM_AI_Audio_API::log_event($post_id, 'info', 'قفل وضعیت پردازش نوشته توسط مدیر سایت ریست شد.');
		wp_send_json_success(array('message' => 'قفل وضعیت نوشته باز شد. اکنون می‌توانید مجدداً تبدیل را آغاز کنید.'));
	}

	/**
	 * AJAX: Clear global system logs.
	 */
	public function ajax_clear_system_logs()
	{
		check_ajax_referer('softgm_ai_audio_payment_nonce', 'nonce');
		if (!current_user_can('manage_options')) {
			wp_send_json_error(array('message' => 'دسترسی غیرمجاز.'), 403);
		}

		delete_option('softgm_ai_audio_system_logs');
		wp_send_json_success(array('message' => 'لاگ‌های سیستم با موفقیت پاکسازی شدند.'));
	}

	/**
	 * AJAX: Get detailed logs for a single post.
	 */
	public function ajax_get_post_logs()
	{
		check_ajax_referer('softgm_ai_audio_payment_nonce', 'nonce');
		$post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
		if (!$post_id || !current_user_can('edit_post', $post_id)) {
			wp_send_json_error(array('message' => 'دسترسی غیرمجاز.'), 403);
		}

		$logs     = get_post_meta($post_id, '_softgm_ai_audio_events_log', true);
		$title    = get_the_title($post_id);
		$last_err = get_post_meta($post_id, '_softgm_ai_audio_last_error', true);

		wp_send_json_success(
			array(
				'title'      => $title,
				'logs'       => is_array($logs) ? $logs : array(),
				'last_error' => $last_err,
			)
		);
	}
}

