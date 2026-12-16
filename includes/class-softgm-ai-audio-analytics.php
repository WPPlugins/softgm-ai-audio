<?php
/**
 * SoftGM AI Audio Analytics
 * جمع‌آوری و پردازش رویدادهای پلیر برای داشبورد آنالیتیکس
 *
 * @package SoftGM_AI_Audio
 */

if (!defined('ABSPATH')) {
	exit;
}

class SoftGM_AI_Audio_Analytics
{
	const TABLE_VERSION        = '1.0';
	const OPTION_TABLE_VERSION = 'softgm_ai_audio_analytics_table_version';
	const RETENTION_DAYS       = 90;

	/**
	 * Get full prefixed analytics table name.
	 *
	 * @return string
	 */
	public static function get_table_name()
	{
		global $wpdb;
		return $wpdb->prefix . 'softgm_ai_audio_events';
	}

	/**
	 * ساخت جدول‌های دیتابیس
	 */
	public static function create_tables()
	{
		global $wpdb;
		$table_name      = self::get_table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id          BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			post_id     BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			event_type  VARCHAR(30) NOT NULL DEFAULT '',
			event_data  TEXT NULL,
			session_id  VARCHAR(64) NOT NULL DEFAULT '',
			created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY idx_post_event (post_id, event_type),
			KEY idx_created (created_at),
			KEY idx_session (session_id)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta($sql);

		update_option(self::OPTION_TABLE_VERSION, self::TABLE_VERSION);
	}

	/**
	 * حذف جدول‌ها (فقط در uninstall.php استفاده می‌شود)
	 */
	public static function drop_tables()
	{
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		$wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', self::get_table_name()));
	}

	/**
	 * پاک کردن تمام رویدادهای جدول آنالیتیکس
	 *
	 * @return int|false
	 */
	public static function clear_all_events()
	{
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->query($wpdb->prepare('DELETE FROM %i', self::get_table_name()));
	}

	/**
	 * ثبت یک رویداد جدید
	 *
	 * @param int    $post_id    شناسه پست.
	 * @param string $event_type نوع رویداد.
	 * @param array  $data       داده‌های اضافی.
	 * @param string $session_id شناسه session ناشناس.
	 * @return int|false
	 */
	public static function record_event($post_id, $event_type, $data = array(), $session_id = '')
	{
		global $wpdb;

		$allowed_types = array('view', 'play', 'pause', 'complete', 'seek', 'speed_change', 'hl_color');
		if (!in_array($event_type, $allowed_types, true)) {
			return false;
		}

		$post_id = absint($post_id);
		if ($post_id <= 0) {
			return false;
		}

		if (wp_rand(1, 100) === 1) {
			self::cleanup_old_events();
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		return $wpdb->insert(
			self::get_table_name(),
			array(
				'post_id'    => $post_id,
				'event_type' => sanitize_key($event_type),
				'event_data' => !empty($data) ? wp_json_encode($data) : null,
				'session_id' => sanitize_text_field(substr((string) $session_id, 0, 64)),
				'created_at' => current_time('mysql'),
			),
			array('%d', '%s', '%s', '%s', '%s')
		);
	}

	/**
	 * حذف رویدادهای قدیمی‌تر از RETENTION_DAYS روز
	 */
	public static function cleanup_old_events()
	{
		global $wpdb;
		$cutoff = gmdate('Y-m-d H:i:s', time() - (self::RETENTION_DAYS * DAY_IN_SECONDS));

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				'DELETE FROM %i WHERE created_at < %s',
				self::get_table_name(),
				$cutoff
			)
		);
	}

	/**
	 * آمار KPI اصلی
	 *
	 * @param int $days تعداد روزهای اخیر.
	 * @return array
	 */
	public static function get_kpi_stats($days = 30)
	{
		global $wpdb;
		$days       = max(1, absint($days));
		$table      = self::get_table_name();
		$since      = gmdate('Y-m-d H:i:s', time() - ($days * DAY_IN_SECONDS));
		$since_prev = gmdate('Y-m-d H:i:s', time() - ($days * 2 * DAY_IN_SECONDS));

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$total_views = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE event_type = %s AND created_at >= %s',
				$table,
				'view',
				$since
			)
		);
		$total_plays = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE event_type = %s AND created_at >= %s',
				$table,
				'play',
				$since
			)
		);
		$total_completes = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE event_type = %s AND created_at >= %s',
				$table,
				'complete',
				$since
			)
		);
		$unique_sessions = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(DISTINCT session_id) FROM %i WHERE event_type = %s AND created_at >= %s',
				$table,
				'play',
				$since
			)
		);
		$unique_views = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(DISTINCT session_id) FROM %i WHERE event_type = %s AND created_at >= %s',
				$table,
				'view',
				$since
			)
		);
		$avg_duration = (float) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT AVG(CAST(JSON_UNQUOTE(JSON_EXTRACT(event_data, '$.listened_seconds')) AS DECIMAL(10,2)))
				 FROM %i WHERE event_type = %s AND created_at >= %s AND event_data IS NOT NULL",
				$table,
				'complete',
				$since
			)
		);
		$prev_plays = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE event_type = %s AND created_at >= %s AND created_at < %s',
				$table,
				'play',
				$since_prev,
				$since
			)
		);
		$prev_completes = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE event_type = %s AND created_at >= %s AND created_at < %s',
				$table,
				'complete',
				$since_prev,
				$since
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$ctr             = $unique_views > 0 ? round(($unique_sessions / $unique_views) * 100, 1) : 0;
		$completion_rate = $total_plays > 0 ? round(($total_completes / $total_plays) * 100, 1) : 0;

		$plays_change = $prev_plays > 0
			? round((($total_plays - $prev_plays) / $prev_plays) * 100, 1)
			: ($total_plays > 0 ? 100 : 0);

		$completion_change = $prev_completes > 0
			? round((($total_completes - $prev_completes) / $prev_completes) * 100, 1)
			: ($total_completes > 0 ? 100 : 0);

		return array(
			'total_views'       => $total_views,
			'total_plays'       => $total_plays,
			'total_completes'   => $total_completes,
			'unique_listeners'  => $unique_sessions,
			'unique_views'      => $unique_views,
			'ctr'               => $ctr,
			'raw_ctr'           => $total_views > 0 ? round(($total_plays / $total_views) * 100, 1) : 0,
			'completion_rate'   => $completion_rate,
			'avg_duration'      => round($avg_duration ? $avg_duration : 0),
			'plays_change'      => $plays_change,
			'completion_change' => $completion_change,
		);
	}

	/**
	 * داده‌های روزانه برای نمودار خطی
	 *
	 * @param int $days تعداد روزها.
	 * @return array
	 */
	public static function get_daily_stats($days = 30)
	{
		global $wpdb;
		$days  = max(1, absint($days));
		$since = gmdate('Y-m-d', time() - ($days * DAY_IN_SECONDS));

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT
					DATE(created_at) AS day,
					SUM(event_type = 'play') AS plays,
					SUM(event_type = 'complete') AS completes,
					SUM(event_type = 'view') AS views
				 FROM %i
				 WHERE created_at >= %s
				 GROUP BY DATE(created_at)
				 ORDER BY day ASC",
				self::get_table_name(),
				$since
			),
			ARRAY_A
		);

		$result  = array();
		$current = strtotime($since . ' UTC');
		$end     = strtotime(gmdate('Y-m-d') . ' UTC');
		$map     = array();

		if (is_array($rows)) {
			foreach ($rows as $r) {
				$map[$r['day']] = $r;
			}
		}

		while ($current <= $end) {
			$d        = gmdate('Y-m-d', $current);
			$result[] = array(
				'date'      => $d,
				'plays'     => isset($map[$d]) ? (int) $map[$d]['plays'] : 0,
				'completes' => isset($map[$d]) ? (int) $map[$d]['completes'] : 0,
				'views'     => isset($map[$d]) ? (int) $map[$d]['views'] : 0,
			);
			$current += DAY_IN_SECONDS;
		}

		return $result;
	}

	/**
	 * پرپخش‌ترین مقالات
	 *
	 * @param int $days  بازه زمانی.
	 * @param int $limit تعداد نتایج.
	 * @return array
	 */
	public static function get_top_posts($days = 30, $limit = 500)
	{
		global $wpdb;
		$days  = max(1, absint($days));
		$limit = absint($limit);
		$table = self::get_table_name();
		$since = gmdate('Y-m-d H:i:s', time() - ($days * DAY_IN_SECONDS));

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ($limit > 0) {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT
						post_id,
						SUM(event_type = 'play') AS plays,
						SUM(event_type = 'complete') AS completes,
						SUM(event_type = 'view') AS views,
						COUNT(DISTINCT CASE WHEN event_type = 'play' THEN session_id END) AS unique_listeners
					 FROM %i
					 WHERE created_at >= %s AND post_id > 0
					 GROUP BY post_id
					 ORDER BY plays DESC
					 LIMIT %d",
					$table,
					$since,
					$limit
				),
				ARRAY_A
			);
		} else {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT
						post_id,
						SUM(event_type = 'play') AS plays,
						SUM(event_type = 'complete') AS completes,
						SUM(event_type = 'view') AS views,
						COUNT(DISTINCT CASE WHEN event_type = 'play' THEN session_id END) AS unique_listeners
					 FROM %i
					 WHERE created_at >= %s AND post_id > 0
					 GROUP BY post_id
					 ORDER BY plays DESC",
					$table,
					$since
				),
				ARRAY_A
			);
		}
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$result = array();
		if (is_array($rows)) {
			foreach ($rows as $row) {
				$post_id = (int) $row['post_id'];
				$post    = get_post($post_id);
				if (!$post) {
					continue;
				}

				$plays    = (int) $row['plays'];
				$views    = (int) $row['views'];
				$complete = (int) $row['completes'];

				$result[] = array(
					'post_id'          => $post_id,
					'title'            => get_the_title($post_id),
					'url'              => get_permalink($post_id),
					'plays'            => $plays,
					'views'            => $views,
					'completes'        => $complete,
					'unique_listeners' => (int) $row['unique_listeners'],
					'ctr'              => $views > 0 ? round(($plays / $views) * 100, 1) : 0,
					'completion_rate'  => $plays > 0 ? round(($complete / $plays) * 100, 1) : 0,
				);
			}
		}

		return $result;
	}

	/**
	 * توزیع سرعت پخش
	 *
	 * @param int $days بازه زمانی.
	 * @return array
	 */
	public static function get_speed_distribution($days = 30)
	{
		global $wpdb;
		$days  = max(1, absint($days));
		$since = gmdate('Y-m-d H:i:s', time() - ($days * DAY_IN_SECONDS));

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT event_data, COUNT(*) AS cnt
				 FROM %i
				 WHERE event_type = %s AND created_at >= %s AND event_data IS NOT NULL
				 GROUP BY event_data',
				self::get_table_name(),
				'speed_change',
				$since
			),
			ARRAY_A
		);

		$speeds = array(
			'0.75' => 0,
			'1'    => 0,
			'1.25' => 0,
			'1.5'  => 0,
			'2'    => 0,
		);

		if (is_array($rows)) {
			foreach ($rows as $row) {
				$data = json_decode($row['event_data'], true);
				if (isset($data['speed'])) {
					$key = (string) $data['speed'];
					if (isset($speeds[$key])) {
						$speeds[$key] += (int) $row['cnt'];
					}
				}
			}
		}

		return $speeds;
	}

	/**
	 * توزیع رنگ هایلایت
	 *
	 * @param int $days بازه زمانی.
	 * @return array
	 */
	public static function get_highlight_color_distribution($days = 30)
	{
		global $wpdb;
		$days  = max(1, absint($days));
		$since = gmdate('Y-m-d H:i:s', time() - ($days * DAY_IN_SECONDS));

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT event_data, COUNT(*) AS cnt
				 FROM %i
				 WHERE event_type = %s AND created_at >= %s AND event_data IS NOT NULL
				 GROUP BY event_data',
				self::get_table_name(),
				'hl_color',
				$since
			),
			ARRAY_A
		);

		$colors = array(
			'indigo'  => 0,
			'amber'   => 0,
			'emerald' => 0,
			'rose'    => 0,
			'sky'     => 0,
		);

		if (is_array($rows)) {
			foreach ($rows as $row) {
				$data = json_decode($row['event_data'], true);
				if (isset($data['color']) && isset($colors[$data['color']])) {
					$colors[$data['color']] += (int) $row['cnt'];
				}
			}
		}

		return $colors;
	}

	/**
	 * آیا جدول وجود دارد؟
	 *
	 * @return bool
	 */
	public static function table_exists()
	{
		global $wpdb;
		$table = self::get_table_name();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) === $table;
	}
}
