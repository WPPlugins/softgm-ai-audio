<?php
/**
 * SoftGM AI Audio Frontend Renderer, Player, Schema & Archive Badges.
 *
 * @package SoftGM_AI_Audio
 */

if (!defined('ABSPATH')) {
	exit;
}

class SoftGM_AI_Audio_Frontend
{
	/**
	 * Post IDs with audio detected during this request.
	 *
	 * @var array
	 */
	private static $audio_posts_detected = array();

	/**
	 * Track whether player was already injected on the current request.
	 *
	 * @var bool
	 */
	private static $player_injected = false;

	/**
	 * Flag indicating we are currently inside get_the_post_thumbnail().
	 * Replaces debug_backtrace() for WordPress.org compliance.
	 *
	 * @var bool
	 */
	private $in_post_thumbnail = false;

	/**
	 * Active audio URL for footer rendering.
	 *
	 * @var string
	 */
	private $audio_url = '';

	/**
	 * Active audio chunks array for footer rendering.
	 *
	 * @var array|null
	 */
	private $chunks = null;

	/**
	 * Safely register a filter so unexpected runtime exceptions never break page rendering.
	 *
	 * @param string $tag           Filter hook name.
	 * @param string $method        Method name on $this.
	 * @param int    $priority      Hook priority.
	 * @param int    $accepted_args Number of accepted arguments.
	 */
	private function add_safe_filter($tag, $method, $priority = 10, $accepted_args = 1)
	{
		add_filter(
			$tag,
			function () use ($method) {
				$args = func_get_args();
				try {
					return call_user_func_array(array($this, $method), $args);
				} catch (\Throwable $e) {
					return isset($args[0]) ? $args[0] : '';
				}
			},
			$priority,
			$accepted_args
		);
	}

	/**
	 * Initialize all frontend hooks.
	 */
	public function init()
	{
		add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));

		// Standard WordPress and Elementor content filters.
		$this->add_safe_filter('the_content', 'append_player_to_content', 20, 1);
		$this->add_safe_filter('elementor/frontend/the_content', 'append_player_to_content', 99, 1);
		add_action('elementor/frontend/after_enqueue_scripts', array($this, 'enqueue_scripts'));

		// Schema.org JSON-LD in <head>.
		add_action('wp_head', array($this, 'inject_audio_schema'));

		// Shortcodes.
		add_shortcode('softgm_ai_audio', array($this, 'render_shortcode'));
		add_shortcode('softgm_ai_audio_badge', array($this, 'render_badge_shortcode'));
		add_action('softgm_ai_audio_badge', array($this, 'render_badge_action'));

		// Track thumbnail fetch context without debug_backtrace().
		add_action('begin_fetch_post_thumbnail_html', array($this, 'on_begin_fetch_thumbnail'));
		add_action('end_fetch_post_thumbnail_html', array($this, 'on_end_fetch_thumbnail'));

		// Audio badges on thumbnails and titles.
		$this->add_safe_filter('post_thumbnail_html', 'filter_post_thumbnail_badge', 20, 5);
		$this->add_safe_filter('wp_get_attachment_image', 'filter_wp_get_attachment_image', 20, 5);
		$this->add_safe_filter('the_title', 'filter_title_badge', 20, 2);

		// Footer badge data and floating player markup.
		add_action('wp_footer', array($this, 'inject_badge_footer_data'), 5);
		add_action('wp_footer', array($this, 'render_player_in_footer'), 10);
	}

	/**
	 * Marks entry into get_the_post_thumbnail().
	 */
	public function on_begin_fetch_thumbnail()
	{
		$this->in_post_thumbnail = true;
	}

	/**
	 * Marks exit from get_the_post_thumbnail().
	 */
	public function on_end_fetch_thumbnail()
	{
		$this->in_post_thumbnail = false;
	}

	/**
	 * Renders the audio player via shortcode.
	 * Usage: [softgm_ai_audio] or [softgm_ai_audio id="123"]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function render_shortcode($atts)
	{
		$atts = shortcode_atts(
			array(
				'id' => get_the_ID(),
			),
			$atts,
			'softgm_ai_audio'
		);

		$post_id = absint($atts['id']);
		if (!$post_id) {
			return '';
		}

		$hidden = get_post_meta($post_id, '_softgm_ai_audio_hidden', true);
		if ('1' === $hidden) {
			return '';
		}

		$audio_id = get_post_meta($post_id, '_softgm_ai_audio_attachment_id', true);
		$chunks   = get_post_meta($post_id, '_softgm_ai_audio_chunks', true);

		if (!$audio_id || !$chunks) {
			return '';
		}

		$audio_url = wp_get_attachment_url($audio_id);
		if (!$audio_url) {
			return '';
		}

		$this->enqueue_scripts_manually();

		self::$player_injected = true;
		$this->audio_url       = $audio_url;
		$this->chunks          = $chunks;
		return '';
	}

	/**
	 * Manually enqueues player assets when shortcode is used.
	 */
	private function enqueue_scripts_manually()
	{
		wp_enqueue_style(
			'softgm-ai-audio-player-style',
			SOFTGM_AI_AUDIO_PLUGIN_URL . 'assets/css/player.css',
			array(),
			SOFTGM_AI_AUDIO_VERSION
		);
		wp_enqueue_script(
			'softgm-ai-audio-player-script',
			SOFTGM_AI_AUDIO_PLUGIN_URL . 'assets/js/player.js',
			array(),
			SOFTGM_AI_AUDIO_VERSION,
			true
		);
		$this->inject_player_customizations();
	}

	/**
	 * Enqueue frontend scripts and styles properly via WordPress APIs.
	 */
	public function enqueue_scripts()
	{
		if ($this->should_display_player()) {
			// Zero-FOUC guard script registered in <head> properly via wp_add_inline_script.
			wp_register_script('softgm-ai-audio-fouc-guard', false, array(), SOFTGM_AI_AUDIO_VERSION, false);
			wp_enqueue_script('softgm-ai-audio-fouc-guard');
			wp_add_inline_script('softgm-ai-audio-fouc-guard', $this->get_fouc_guard_js());

			wp_enqueue_style(
				'softgm-ai-audio-player-style',
				SOFTGM_AI_AUDIO_PLUGIN_URL . 'assets/css/player.css',
				array(),
				SOFTGM_AI_AUDIO_VERSION
			);
			wp_enqueue_script(
				'softgm-ai-audio-player-script',
				SOFTGM_AI_AUDIO_PLUGIN_URL . 'assets/js/player.js',
				array(),
				SOFTGM_AI_AUDIO_VERSION,
				true
			);

			$this->inject_player_customizations();
		}

		if (self::is_badge_enabled()) {
			wp_enqueue_style(
				'softgm-ai-audio-badge-style',
				SOFTGM_AI_AUDIO_PLUGIN_URL . 'assets/css/archive-badge.css',
				array(),
				SOFTGM_AI_AUDIO_VERSION
			);
			wp_enqueue_script(
				'softgm-ai-audio-badge-script',
				SOFTGM_AI_AUDIO_PLUGIN_URL . 'assets/js/archive-badge.js',
				array(),
				SOFTGM_AI_AUDIO_VERSION,
				true
			);
			$this->inject_badge_customizations();
		}
	}

	/**
	 * Returns Zero-FOUC guard JavaScript for wp_add_inline_script.
	 *
	 * @return string
	 */
	private function get_fouc_guard_js()
	{
		return "(function(){try{var k=localStorage.getItem('ai-audio-hl-color');var p={indigo:{a:'#6366f1',a2:'#4f46e5',rgb:'99,102,241',bg:'#c7d2fe',t:'#1e1b4b',r:'rgba(199,210,254,0.45)'},amber:{a:'#f59e0b',a2:'#d97706',rgb:'245,158,11',bg:'#f6b93b',t:'#0b1a3f',r:'rgba(246,185,59,0.45)'},emerald:{a:'#10b981',a2:'#059669',rgb:'16,185,129',bg:'#34d399',t:'#064e3b',r:'rgba(52,211,153,0.45)'},rose:{a:'#f43f5e',a2:'#e11d48',rgb:'244,63,94',bg:'#fda4af',t:'#4c0519',r:'rgba(253,164,175,0.45)'},sky:{a:'#0ea5e9',a2:'#0284c7',rgb:'14,165,233',bg:'#38bdf8',t:'#082f49',r:'rgba(56,189,248,0.45)'},purple:{a:'#8b5cf6',a2:'#7c3aed',rgb:'139,92,246',bg:'#c7d2fe',t:'#1e1b4b',r:'rgba(199,210,254,0.45)'}}[k];if(p){var d=document.documentElement;d.style.setProperty('--aap-accent',p.a);d.style.setProperty('--aap-accent-2',p.a2);d.style.setProperty('--aap-accent-rgb',p.rgb);d.style.setProperty('--aap-accent-soft','rgba('+p.rgb+',0.12)');d.style.setProperty('--aap-hl-bg',p.bg);d.style.setProperty('--aap-hl-text',p.t);d.style.setProperty('--aap-hl-ring',p.r);var st=document.createElement('style');st.id='ai-audio-fouc-guard-style';st.textContent=':root, .ai-audio-floating-player, .ai-audio-fab, .ai-audio-floating-player *{--aap-accent:'+p.a+' !important;--aap-accent-2:'+p.a2+' !important;--aap-accent-rgb:'+p.rgb+' !important;--aap-accent-soft:rgba('+p.rgb+',0.12) !important;--aap-hl-bg:'+p.bg+' !important;--aap-hl-text:'+p.t+' !important;--aap-hl-ring:'+p.r+' !important;}';(document.head||document.documentElement).appendChild(st);}}catch(e){}})();";
	}

	/**
	 * Reads admin appearance settings and outputs inline CSS + JS config object.
	 */
	private function inject_player_customizations()
	{
		static $injected = false;
		if ($injected) {
			return;
		}
		$injected = true;

		$accent     = get_option('softgm_ai_audio_player_accent_color', '#4f46e5');
		$radius     = (int) get_option('softgm_ai_audio_player_border_radius', 18);
		$shadow     = get_option('softgm_ai_audio_player_shadow_intensity', 'medium');
		$show_cta   = get_option('softgm_ai_audio_player_show_cta', '1');
		$ripple     = get_option('softgm_ai_audio_player_ripple_enabled', '1');
		$intro_wave = get_option('softgm_ai_audio_player_intro_wave', '1');
		$hl_color   = get_option('softgm_ai_audio_player_hl_default_color', 'indigo');
		$position   = get_option('softgm_ai_audio_player_position', 'bottom-left');
		$fab_label  = get_option('softgm_ai_audio_player_fab_label', 'شنیدن متن');

		$layout = get_option('softgm_ai_audio_player_layout', 'floating_card');
		if (!in_array($layout, array('floating_card', 'sticky_bar', 'floating_pill'), true)) {
			$layout = 'floating_card';
		}
		$bar_pos = get_option('softgm_ai_audio_player_bar_position', 'bottom');
		if (!in_array($bar_pos, array('bottom', 'top'), true)) {
			$bar_pos = 'bottom';
		}
		$dark_mode = get_option('softgm_ai_audio_player_dark_mode', 'auto');
		if (!in_array($dark_mode, array('auto', 'dark', 'light'), true)) {
			$dark_mode = 'auto';
		}

		$palette_map = array(
			'indigo'  => array('accent' => '#6366f1', 'accent2' => '#4f46e5', 'rgb' => '99,102,241', 'bg' => '#c7d2fe', 'text' => '#1e1b4b', 'ring' => 'rgba(199,210,254,0.45)'),
			'amber'   => array('accent' => '#f59e0b', 'accent2' => '#d97706', 'rgb' => '245,158,11', 'bg' => '#f6b93b', 'text' => '#0b1a3f', 'ring' => 'rgba(246,185,59,0.45)'),
			'emerald' => array('accent' => '#10b981', 'accent2' => '#059669', 'rgb' => '16,185,129', 'bg' => '#34d399', 'text' => '#064e3b', 'ring' => 'rgba(52,211,153,0.45)'),
			'rose'    => array('accent' => '#f43f5e', 'accent2' => '#e11d48', 'rgb' => '244,63,94', 'bg' => '#fda4af', 'text' => '#4c0519', 'ring' => 'rgba(253,164,175,0.45)'),
			'sky'     => array('accent' => '#0ea5e9', 'accent2' => '#0284c7', 'rgb' => '14,165,233', 'bg' => '#38bdf8', 'text' => '#082f49', 'ring' => 'rgba(56,189,248,0.45)'),
			'purple'  => array('accent' => '#8b5cf6', 'accent2' => '#7c3aed', 'rgb' => '139,92,246', 'bg' => '#c7d2fe', 'text' => '#1e1b4b', 'ring' => 'rgba(199,210,254,0.45)'),
		);

		$radius   = max(0, min(28, $radius));
		$hl_color = in_array($hl_color, array('indigo', 'amber', 'emerald', 'rose', 'sky', 'purple'), true) ? $hl_color : 'indigo';
		$position = in_array($position, array('bottom-left', 'bottom-right', 'top-left', 'top-right'), true) ? $position : 'bottom-left';

		if (isset($palette_map[$hl_color])) {
			$p             = $palette_map[$hl_color];
			$theme_accent  = $p['accent'];
			$theme_accent2 = $p['accent2'];
			$theme_rgb     = $p['rgb'];
			$theme_hl_bg   = $p['bg'];
			$theme_hl_text = $p['text'];
			$theme_hl_ring = $p['ring'];
		} else {
			$theme_accent = preg_match('/^#[0-9a-fA-F]{6}$/', $accent) ? $accent : '#6366f1';
			list($r, $g, $b) = sscanf($theme_accent, '#%02x%02x%02x');
			$theme_accent2 = $theme_accent;
			$theme_rgb     = "{$r},{$g},{$b}";
			$theme_hl_bg   = "rgba({$r},{$g},{$b},0.24)";
			$theme_hl_text = '#0f172a';
			$theme_hl_ring = "rgba({$r},{$g},{$b},0.42)";
		}

		$shadow_map = array(
			'none'   => 'none',
			'light'  => '0 8px 24px rgba(0,0,0,0.06)',
			'medium' => '0 24px 64px rgba(0,0,0,0.12), 0 4px 16px rgba(0,0,0,0.06)',
			'heavy'  => '0 32px 80px rgba(0,0,0,0.22), 0 8px 24px rgba(0,0,0,0.12)',
		);
		$shadow_val = isset($shadow_map[$shadow]) ? $shadow_map[$shadow] : $shadow_map['medium'];

		list($pos_y, $pos_x) = explode('-', $position);
		$pos_css       = "{$pos_y}:24px;{$pos_x}:24px;";
		$pos_css_reset = ($pos_y === 'bottom' ? 'top:auto;' : 'bottom:auto;') . ($pos_x === 'left' ? 'right:auto;' : 'left:auto;');

		$css = "
:root, .ai-audio-floating-player {
	--aap-accent:      {$theme_accent};
	--aap-accent-2:    {$theme_accent2};
	--aap-accent-rgb:  {$theme_rgb};
	--aap-accent-soft: rgba({$theme_rgb},0.12);
	--aap-hl-bg:       {$theme_hl_bg};
	--aap-hl-text:     {$theme_hl_text};
	--aap-hl-ring:     {$theme_hl_ring};
}
.ai-audio-floating-player {
	--aap-radius:      {$radius}px;
	--aap-shadow:      {$shadow_val};
	{$pos_css}
	{$pos_css_reset}
}";

		if ('0' === $show_cta) {
			$css .= "\n.ai-audio-cta-banner { display:none !important; }";
		}
		if ('0' === $ripple) {
			$css .= "\n.ai-audio-floating-player.audio-ready .ai-audio-fab::before,
.ai-audio-floating-player.audio-ready .ai-audio-fab::after { animation:none !important; opacity:0 !important; }";
		}

		wp_add_inline_style('softgm-ai-audio-player-style', $css);

		$js_config = wp_json_encode(
			array(
				'layout'         => $layout,
				'barPosition'    => $bar_pos,
				'darkMode'       => $dark_mode,
				'hlDefaultColor' => $hl_color,
				'fabLabel'       => $fab_label,
				'introWave'      => ($intro_wave === '1'),
				'trackNonce'     => wp_create_nonce('softgm_ai_audio_track_nonce'),
				'ajaxurl'        => admin_url('admin-ajax.php'),
			),
			JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
		);
		wp_add_inline_script('softgm-ai-audio-player-script', "window.softgmAiAudioPlayerConfig = {$js_config};", 'before');
	}

	/**
	 * Inject badge CSS variables.
	 */
	public function inject_badge_customizations()
	{
		$theme         = $this->get_resolved_badge_theme();
		$badge_accent  = $theme['accent'];
		$badge_accent2 = $theme['accent2'];
		$badge_rgb     = $theme['rgb'];

		$css = "
:root {
	--ai-audio-badge-color:   {$badge_accent};
	--ai-audio-badge-color-2: {$badge_accent2};
	--ai-audio-badge-rgb:     {$badge_rgb};
}";
		wp_add_inline_style('softgm-ai-audio-badge-style', $css);
	}

	/**
	 * Resolve active player theme palette.
	 *
	 * @return array
	 */
	public function get_resolved_player_theme()
	{
		$accent   = get_option('softgm_ai_audio_player_accent_color', '#4f46e5');
		$hl_color = get_option('softgm_ai_audio_player_hl_default_color', 'indigo');

		$palette_map = array(
			'indigo'  => array('accent' => '#6366f1', 'accent2' => '#4f46e5', 'rgb' => '99,102,241'),
			'amber'   => array('accent' => '#f59e0b', 'accent2' => '#d97706', 'rgb' => '245,158,11'),
			'emerald' => array('accent' => '#10b981', 'accent2' => '#059669', 'rgb' => '16,185,129'),
			'rose'    => array('accent' => '#f43f5e', 'accent2' => '#e11d48', 'rgb' => '244,63,94'),
			'sky'     => array('accent' => '#0ea5e9', 'accent2' => '#0284c7', 'rgb' => '14,165,233'),
			'purple'  => array('accent' => '#8b5cf6', 'accent2' => '#7c3aed', 'rgb' => '139,92,246'),
		);

		if (isset($palette_map[$hl_color])) {
			return $palette_map[$hl_color];
		}

		$theme_accent = preg_match('/^#[0-9a-fA-F]{3,6}$/', $accent) ? $accent : '#6366f1';
		$hex_clean    = ltrim($theme_accent, '#');
		if (strlen($hex_clean) === 3) {
			$hex_clean = $hex_clean[0] . $hex_clean[0] . $hex_clean[1] . $hex_clean[1] . $hex_clean[2] . $hex_clean[2];
		}
		$r = hexdec(substr($hex_clean, 0, 2));
		$g = hexdec(substr($hex_clean, 2, 2));
		$b = hexdec(substr($hex_clean, 4, 2));

		return array(
			'accent'  => $theme_accent,
			'accent2' => $theme_accent,
			'rgb'     => "{$r},{$g},{$b}",
		);
	}

	/**
	 * Resolve active audio badge theme palette.
	 *
	 * @return array
	 */
	public function get_resolved_badge_theme()
	{
		$sync         = get_option('softgm_ai_audio_archive_badge_sync_color', '1');
		$player_theme = $this->get_resolved_player_theme();

		if ('1' === $sync) {
			return $player_theme;
		}

		$custom = get_option('softgm_ai_audio_archive_badge_custom_color', '');
		if (preg_match('/^#[0-9a-fA-F]{3,6}$/', $custom)) {
			$hex_clean = ltrim($custom, '#');
			if (strlen($hex_clean) === 3) {
				$hex_clean = $hex_clean[0] . $hex_clean[0] . $hex_clean[1] . $hex_clean[1] . $hex_clean[2] . $hex_clean[2];
			}
			$r = hexdec(substr($hex_clean, 0, 2));
			$g = hexdec(substr($hex_clean, 2, 2));
			$b = hexdec(substr($hex_clean, 4, 2));
			return array(
				'accent'  => $custom,
				'accent2' => $custom,
				'rgb'     => "{$r},{$g},{$b}",
			);
		}

		return $player_theme;
	}

	/**
	 * Determines whether the player should be shown on the current page.
	 *
	 * @return bool
	 */
	private function should_display_player()
	{
		if (!is_singular() || is_front_page() || is_home()) {
			return false;
		}
		global $post;
		if (!$post || !isset($post->ID)) {
			return false;
		}

		$queried_id = get_queried_object_id();
		if ($queried_id && (int) $post->ID !== (int) $queried_id) {
			return false;
		}

		$hidden = get_post_meta($post->ID, '_softgm_ai_audio_hidden', true);
		if ('1' === $hidden) {
			return false;
		}

		$audio_id = get_post_meta($post->ID, '_softgm_ai_audio_attachment_id', true);
		$chunks   = get_post_meta($post->ID, '_softgm_ai_audio_chunks', true);
		return !empty($audio_id) && !empty($chunks);
	}

	/**
	 * Wraps post content so JS can tokenize and highlight words.
	 *
	 * @param string $content Post HTML content.
	 * @return string
	 */
	public function append_player_to_content($content)
	{
		if (self::$player_injected) {
			return $content;
		}

		if (!is_singular() || is_front_page() || is_home()) {
			return $content;
		}

		global $post;
		if (!$post || !isset($post->ID)) {
			return $content;
		}

		$queried_id = get_queried_object_id();
		if ($queried_id && (int) $post->ID !== (int) $queried_id) {
			return $content;
		}

		if (class_exists('\Elementor\Plugin')) {
			$current_doc = \Elementor\Plugin::$instance->documents->get_current();
			if ($current_doc) {
				$doc_type = $current_doc->get_type();
				if (in_array($doc_type, array('header', 'footer', 'archive', 'loop-item', 'loop', 'section', 'container', 'popup'), true)) {
					return $content;
				}
				$doc_id = $current_doc->get_main_id();
				if ($doc_id && $queried_id && (int) $doc_id !== (int) $queried_id && !in_array($doc_type, array('single', 'single-post', 'single-page', 'wp-post', 'wp-page'), true)) {
					return $content;
				}
			}
		}

		if (class_exists('\ElementorPro\Modules\ThemeBuilder\Module')) {
			$location = \ElementorPro\Modules\ThemeBuilder\Module::instance()->get_locations_manager()->get_current_location();
			if ($location && $location !== 'single') {
				return $content;
			}
		}

		if (!in_the_loop() && !doing_filter('elementor/frontend/the_content')) {
			return $content;
		}

		$audio_id = get_post_meta($post->ID, '_softgm_ai_audio_attachment_id', true);
		$chunks   = get_post_meta($post->ID, '_softgm_ai_audio_chunks', true);

		if (!$audio_id || !$chunks) {
			return $content;
		}

		$audio_url = wp_get_attachment_url($audio_id);
		if (!$audio_url) {
			return $content;
		}

		self::$player_injected = true;
		$this->audio_url       = $audio_url;
		$this->chunks          = $chunks;

		return '<div id="ai-audio-content-wrapper">' . $content . '</div>';
	}

	/**
	 * Renders the player HTML in wp_footer.
	 */
	public function render_player_in_footer()
	{
		static $rendered = false;
		if ($rendered) {
			return;
		}

		if (empty($this->audio_url) || empty($this->chunks)) {
			if ($this->should_display_player()) {
				global $post;
				if ($post && isset($post->ID)) {
					$audio_id     = get_post_meta($post->ID, '_softgm_ai_audio_attachment_id', true);
					$this->chunks = get_post_meta($post->ID, '_softgm_ai_audio_chunks', true);
					if ($audio_id) {
						$this->audio_url = wp_get_attachment_url($audio_id);
					}
				}
			}
		}

		if (!empty($this->audio_url) && !empty($this->chunks)) {
			$rendered = true;
			$this->output_player_html($this->audio_url, $this->chunks);
		}
	}

	/**
	 * Outputs the floating audio player HTML markup safely.
	 *
	 * @param string $audio_url Audio attachment URL.
	 * @param array  $chunks    Word alignment chunks.
	 */
	private function output_player_html($audio_url, $chunks)
	{
		$fab_label = get_option('softgm_ai_audio_player_fab_label', 'شنیدن متن');
		$layout    = get_option('softgm_ai_audio_player_layout', 'floating_card');
		if (!in_array($layout, array('floating_card', 'sticky_bar', 'floating_pill'), true)) {
			$layout = 'floating_card';
		}
		$bar_pos = get_option('softgm_ai_audio_player_bar_position', 'bottom');
		if (!in_array($bar_pos, array('bottom', 'top'), true)) {
			$bar_pos = 'bottom';
		}
		$dark_mode = get_option('softgm_ai_audio_player_dark_mode', 'auto');
		if (!in_array($dark_mode, array('auto', 'dark', 'light'), true)) {
			$dark_mode = 'auto';
		}

		// WordPress.org Guideline 10: Powered-by credit link is strictly opt-in (default OFF).
		$show_brand = ('1' === get_option('softgm_ai_audio_player_show_brand', '0'));

		$has_played = isset($_COOKIE['ai_audio_has_played']) && sanitize_text_field(wp_unslash($_COOKIE['ai_audio_has_played'])) === 'true';
		$post_id    = isset($GLOBALS['post']->ID) ? absint($GLOBALS['post']->ID) : 0;
		?>
		<div class="ai-audio-floating-player layout-<?php echo esc_attr($layout); ?> bar-pos-<?php echo esc_attr($bar_pos); ?> collapsed <?php echo $has_played ? 'has-played' : ''; ?>"
			id="ai-audio-player-root"
			data-layout="<?php echo esc_attr($layout); ?>"
			data-bar-pos="<?php echo esc_attr($bar_pos); ?>"
			data-theme-setting="<?php echo esc_attr($dark_mode); ?>"
			data-post-id="<?php echo esc_attr($post_id); ?>">

			<div class="ai-audio-dock" id="ai-audio-dock">
				<div class="ai-audio-bar-opener" id="ai-audio-bar-opener" role="button" tabindex="0" aria-label="<?php esc_attr_e('شنیدن نسخه صوتی مقاله', 'softgm-ai-audio'); ?>">
					<span class="ai-audio-opener-icon">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/></svg>
					</span>
					<span class="ai-audio-opener-wave" aria-hidden="true"><span class="bar"></span><span class="bar"></span><span class="bar"></span><span class="bar"></span></span>
					<span class="ai-audio-opener-text"><?php echo esc_html($fab_label); ?></span>
					<span class="ai-audio-opener-text-playing"><?php esc_html_e('در حال پخش…', 'softgm-ai-audio'); ?></span>
					<span class="ai-audio-opener-pulse"></span>
				</div>

				<button class="ai-audio-stop-fab" id="ai-audio-stop-btn" type="button" title="<?php esc_attr_e('توقف پخش', 'softgm-ai-audio'); ?>" aria-label="<?php esc_attr_e('توقف پخش', 'softgm-ai-audio'); ?>">
					<svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2.5"/></svg>
				</button>
			</div>

			<button class="ai-audio-fab" id="ai-audio-fab-btn" aria-label="<?php esc_attr_e('پخش نسخه صوتی مقاله', 'softgm-ai-audio'); ?>">
				<span class="ai-audio-fab-icon" aria-hidden="true">
					<svg class="play-svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
						<path d="M3 18v-6a9 9 0 0 1 18 0v6"></path>
						<path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"></path>
					</svg>
					<span class="ai-audio-wave-bars" aria-hidden="true">
						<span class="bar"></span><span class="bar"></span><span class="bar"></span><span class="bar"></span>
					</span>
				</span>
				<?php if (!empty($fab_label)) : ?>
					<span class="ai-audio-fab-badge" aria-hidden="true"><?php echo esc_html($fab_label); ?></span>
				<?php endif; ?>
			</button>

			<div class="ai-audio-card" role="region" aria-label="<?php esc_attr_e('پخش‌کننده صوتی مقاله', 'softgm-ai-audio'); ?>">
				<div class="ai-audio-card-header">
					<span class="ai-audio-card-title">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/></svg>
						<span class="ai-audio-title-text"><?php esc_html_e('نسخه صوتی مقاله', 'softgm-ai-audio'); ?></span>
					</span>
					<div class="ai-audio-card-actions">
						<button class="ai-audio-bar-speed-btn" id="ai-audio-bar-speed-btn" type="button" title="<?php esc_attr_e('تغییر سرعت پخش', 'softgm-ai-audio'); ?>" aria-label="<?php esc_attr_e('تغییر سرعت پخش', 'softgm-ai-audio'); ?>"><span id="ai-audio-speed-val-display">۱×</span></button>
						<button class="ai-audio-drawer-toggle" id="ai-audio-drawer-toggle-btn" type="button" title="<?php esc_attr_e('تنظیمات پخش', 'softgm-ai-audio'); ?>" aria-label="<?php esc_attr_e('تنظیمات پخش', 'softgm-ai-audio'); ?>" aria-controls="ai-audio-accordion-drawer">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
						</button>
						<button class="ai-audio-close" id="ai-audio-close-btn" aria-label="<?php esc_attr_e('بستن پخش‌کننده', 'softgm-ai-audio'); ?>" title="<?php esc_attr_e('بستن', 'softgm-ai-audio'); ?>">&times;</button>
						<button class="ai-audio-theme-toggle" id="ai-audio-theme-toggle-btn" type="button" title="<?php esc_attr_e('تغییر تم شب/روز', 'softgm-ai-audio'); ?>" aria-label="<?php esc_attr_e('تغییر تم شب/روز', 'softgm-ai-audio'); ?>">
							<svg class="sun-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>
							<svg class="moon-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
						</button>
					</div>
				</div>

				<div class="ai-audio-cta-banner" id="ai-audio-cta-banner">
					<span class="ai-audio-cta-icon">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/></svg>
					</span>
					<div class="ai-audio-cta-text">
						<strong><?php esc_html_e('این مقاله نسخه صوتی دارد', 'softgm-ai-audio'); ?></strong>
						<span><?php esc_html_e('هایلایت کلمه‌به‌کلمه حین پخش', 'softgm-ai-audio'); ?></span>
					</div>
					<button class="ai-audio-cta-play-btn" id="ai-audio-cta-play-btn" aria-label="<?php esc_attr_e('شروع پخش صوتی', 'softgm-ai-audio'); ?>">
						<?php esc_html_e('پخش', 'softgm-ai-audio'); ?>
						<svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
					</button>
				</div>

				<div class="ai-audio-card-controls">
					<button class="ai-audio-control-btn" id="ai-audio-play-pause-btn" aria-label="<?php esc_attr_e('پخش یا توقف', 'softgm-ai-audio'); ?>">
						<svg class="play-icon" width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
						<svg class="pause-icon" width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" style="display:none"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
					</button>

					<div class="ai-audio-progress-container" id="ai-audio-progress-container" role="slider" aria-label="<?php esc_attr_e('پیشرفت پخش', 'softgm-ai-audio'); ?>" tabindex="0">
						<div class="ai-audio-progress-bar">
							<div class="ai-audio-progress-fill" id="ai-audio-progress-fill"></div>
							<div class="ai-audio-progress-handle" id="ai-audio-progress-handle"></div>
						</div>
					</div>

					<div class="ai-audio-time-wrap">
						<span class="ai-audio-timer" id="ai-audio-timer" aria-live="polite">00:00</span>
						<span class="ai-audio-duration-divider" style="display:none">/</span>
						<span class="ai-audio-duration" id="ai-audio-duration" style="display:none">00:00</span>
					</div>
				</div>

				<div class="ai-audio-accordion-drawer" id="ai-audio-accordion-drawer">
					<div class="ai-audio-drawer-content">
						<div class="ai-audio-drawer-header">
							<span class="ai-audio-drawer-title">
								<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/></svg>
								<?php esc_html_e('تنظیمات پخش', 'softgm-ai-audio'); ?>
							</span>
							<button class="ai-audio-drawer-close" id="ai-audio-drawer-close-btn" type="button" aria-label="<?php esc_attr_e('بستن تنظیمات', 'softgm-ai-audio'); ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
						</div>

						<div class="ai-audio-speed-row">
							<span class="ai-audio-speed-label"><?php esc_html_e('سرعت پخش', 'softgm-ai-audio'); ?></span>
							<div class="ai-audio-speed-btns" role="group" aria-label="<?php esc_attr_e('سرعت پخش', 'softgm-ai-audio'); ?>">
								<button class="ai-audio-speed-btn" data-speed="0.75" aria-label="<?php esc_attr_e('سرعت ۰.۷۵', 'softgm-ai-audio'); ?>">۰.۷۵×</button>
								<button class="ai-audio-speed-btn active" data-speed="1" aria-label="<?php esc_attr_e('سرعت عادی', 'softgm-ai-audio'); ?>">۱×</button>
								<button class="ai-audio-speed-btn" data-speed="1.25" aria-label="<?php esc_attr_e('سرعت ۱.۲۵', 'softgm-ai-audio'); ?>">۱.۲۵×</button>
								<button class="ai-audio-speed-btn" data-speed="1.5" aria-label="<?php esc_attr_e('سرعت ۱.۵', 'softgm-ai-audio'); ?>">۱.۵×</button>
								<button class="ai-audio-speed-btn" data-speed="2" aria-label="<?php esc_attr_e('سرعت ۲', 'softgm-ai-audio'); ?>">۲×</button>
							</div>
						</div>

						<div class="ai-audio-card-settings">
							<div class="ai-audio-settings-toggles">
								<label class="ai-audio-setting-toggle">
									<input type="checkbox" id="ai-audio-highlight-toggle" checked>
									<span class="ai-audio-setting-slider"></span>
									<span class="ai-audio-setting-label"><?php esc_html_e('هایلایت', 'softgm-ai-audio'); ?></span>
								</label>
								<label class="ai-audio-setting-toggle">
									<input type="checkbox" id="ai-audio-scroll-toggle">
									<span class="ai-audio-setting-slider"></span>
									<span class="ai-audio-setting-label"><?php esc_html_e('دنبال کردن', 'softgm-ai-audio'); ?></span>
								</label>
							</div>
							<div class="ai-audio-hl-row">
								<span class="ai-audio-hl-label"><?php esc_html_e('رنگ پلیر و متن:', 'softgm-ai-audio'); ?></span>
								<div class="ai-audio-hl-colors" id="ai-audio-hl-colors" role="group" aria-label="<?php esc_attr_e('رنگ تم پلیر و هایلایت متن', 'softgm-ai-audio'); ?>">
									<button type="button" class="ai-audio-hl-swatch"        data-hl="sky"     style="background:#0ea5e9" title="<?php esc_attr_e('آبی', 'softgm-ai-audio'); ?>"    aria-label="<?php esc_attr_e('تم آبی', 'softgm-ai-audio'); ?>"></button>
									<button type="button" class="ai-audio-hl-swatch active" data-hl="rose"    style="background:#f43f5e" title="<?php esc_attr_e('یاقوتی', 'softgm-ai-audio'); ?>" aria-label="<?php esc_attr_e('تم یاقوتی', 'softgm-ai-audio'); ?>"></button>
									<button type="button" class="ai-audio-hl-swatch"        data-hl="emerald" style="background:#10b981" title="<?php esc_attr_e('سبز', 'softgm-ai-audio'); ?>"    aria-label="<?php esc_attr_e('تم سبز', 'softgm-ai-audio'); ?>"></button>
									<button type="button" class="ai-audio-hl-swatch"        data-hl="amber"   style="background:#f59e0b" title="<?php esc_attr_e('طلایی', 'softgm-ai-audio'); ?>"  aria-label="<?php esc_attr_e('تم طلایی', 'softgm-ai-audio'); ?>"></button>
									<button type="button" class="ai-audio-hl-swatch"        data-hl="indigo"  style="background:#6366f1" title="<?php esc_attr_e('بنفش', 'softgm-ai-audio'); ?>"   aria-label="<?php esc_attr_e('تم بنفش', 'softgm-ai-audio'); ?>"></button>
								</div>
							</div>
						</div>

						<?php if ($show_brand) : ?>
							<div class="ai-audio-card-brand">
								<span><?php esc_html_e('صدا توسط', 'softgm-ai-audio'); ?></span>
								<a href="https://softgm.ir/ai-audio-plugin/" target="_blank" rel="noopener noreferrer"><?php esc_html_e('سافت جی‌ام', 'softgm-ai-audio'); ?></a>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>

		<audio id="ai-audio-element" preload="metadata" style="display:none;" crossorigin="anonymous">
			<source src="<?php echo esc_url($audio_url); ?>" type="audio/mpeg">
			<?php esc_html_e('مرورگر شما از پخش صوتی پشتیبانی نمی‌کند.', 'softgm-ai-audio'); ?>
		</audio>
		<?php
		wp_print_inline_script_tag(
			wp_json_encode($chunks, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE),
			array(
				'id'   => 'ai-audio-chunks-data',
				'type' => 'application/json',
			)
		);
	}

	/**
	 * Injects Schema.org AudioObject JSON-LD for SEO.
	 */
	public function inject_audio_schema()
	{
		if (!is_singular()) {
			return;
		}

		global $post;
		if (!$post) {
			return;
		}

		$audio_id = get_post_meta($post->ID, '_softgm_ai_audio_attachment_id', true);
		if (!$audio_id) {
			return;
		}

		$audio_url = wp_get_attachment_url($audio_id);
		if (!$audio_url) {
			return;
		}

		$audio_meta    = wp_get_attachment_metadata($audio_id);
		$duration_secs = isset($audio_meta['length']) ? intval($audio_meta['length']) : null;
		$duration_iso  = null;
		if ($duration_secs) {
			$hrs          = floor($duration_secs / 3600);
			$mins         = floor(($duration_secs % 3600) / 60);
			$secs         = $duration_secs % 60;
			$duration_iso = 'PT' . ($hrs ? "{$hrs}H" : '') . ($mins ? "{$mins}M" : '') . "{$secs}S";
		}

		$thumbnail_url = get_the_post_thumbnail_url($post->ID, 'large');
		$categories    = get_the_category($post->ID);
		$keywords      = array_map(
			function ($cat) {
				return $cat->name;
			},
			is_array($categories) ? $categories : array()
		);
		$tags_arr = get_the_tags($post->ID);
		if (is_array($tags_arr)) {
			$keywords = array_merge(
				$keywords,
				array_map(
					function ($tag) {
						return $tag->name;
					},
					$tags_arr
				)
			);
		}

		$api_handler = new SoftGM_AI_Audio_API();
		$transcript  = $api_handler->extract_content_text($post);

		$author_id   = !empty($post->post_author) ? (int) $post->post_author : 0;
		$author_name = $author_id ? get_the_author_meta('display_name', $author_id) : '';
		if (empty($author_name)) {
			$author_name = get_bloginfo('name');
		}

		$author_url = $author_id ? get_author_posts_url($author_id) : '';
		if (empty($author_url)) {
			$author_url = $author_id ? get_the_author_meta('user_url', $author_id) : '';
		}
		if (empty($author_url)) {
			$author_url = get_home_url();
		}

		$schema = array(
			'@context'       => 'https://schema.org',
			'@type'          => 'AudioObject',
			'name'           => get_the_title($post->ID),
			'description'    => wp_strip_all_tags(get_the_excerpt($post->ID)),
			'contentUrl'     => $audio_url,
			'encodingFormat' => 'audio/mpeg',
			'uploadDate'     => get_the_date('c', $post->ID),
			'dateModified'   => get_the_modified_date('c', $post->ID),
			'inLanguage'     => get_bloginfo('language'),
			'author'         => array(
				'@type' => 'Person',
				'name'  => $author_name,
				'url'   => $author_url,
			),
			'publisher'      => array(
				'@type' => 'Organization',
				'name'  => get_bloginfo('name'),
				'url'   => get_home_url(),
				'logo'  => array(
					'@type'  => 'ImageObject',
					'url'    => get_site_icon_url(512),
					'width'  => 512,
					'height' => 512,
				),
			),
			'url'            => get_permalink($post->ID),
			'transcript'     => trim($transcript),
			'mainEntityOfPage' => array(
				'@type' => 'WebPage',
				'@id'   => get_permalink($post->ID),
			),
			'isPartOf'       => array(
				'@type' => 'WebSite',
				'@id'   => get_home_url() . '/#website',
				'name'  => get_bloginfo('name'),
				'url'   => get_home_url(),
			),
		);

		if ($duration_iso) {
			$schema['duration'] = $duration_iso;
		}
		if ($thumbnail_url) {
			$schema['thumbnailUrl'] = $thumbnail_url;
			$schema['image']        = $thumbnail_url;
		}
		if (!empty($keywords)) {
			$schema['keywords'] = implode(', ', array_unique($keywords));
		}

		if ($post->post_type === 'post') {
			$speakable_css = apply_filters(
				'softgm_ai_audio_speakable_css_selectors',
				array(
					'h1',
					'.entry-title',
					'.entry-content > p:first-of-type',
					'.post-content > p:first-of-type',
					'.elementor-widget-theme-post-content p:first-of-type',
				),
				$post->ID
			);

			$article_schema = array(
				'@context'         => 'https://schema.org',
				'@type'            => 'Article',
				'headline'         => get_the_title($post->ID),
				'description'      => wp_strip_all_tags(get_the_excerpt($post->ID)),
				'datePublished'    => get_the_date('c', $post->ID),
				'dateModified'     => get_the_modified_date('c', $post->ID),
				'inLanguage'       => get_bloginfo('language'),
				'author'           => $schema['author'],
				'publisher'        => $schema['publisher'],
				'url'              => get_permalink($post->ID),
				'mainEntityOfPage' => $schema['mainEntityOfPage'],
				'audio'            => array(
					'@type'          => 'AudioObject',
					'name'           => get_the_title($post->ID),
					'contentUrl'     => $audio_url,
					'encodingFormat' => 'audio/mpeg',
					'uploadDate'     => get_the_date('c', $post->ID),
					'author'         => $schema['author'],
				),
				'speakable'        => array(
					'@type'       => 'SpeakableSpecification',
					'cssSelector' => array_values(array_unique(array_filter($speakable_css))),
				),
			);

			if ($thumbnail_url) {
				$article_schema['image']                 = array('@type' => 'ImageObject', 'url' => $thumbnail_url);
				$article_schema['audio']['thumbnailUrl'] = $thumbnail_url;
			}
			if ($duration_iso) {
				$article_schema['audio']['duration'] = $duration_iso;
			}
			if (!empty($keywords)) {
				$article_schema['keywords'] = implode(', ', array_unique($keywords));
			}

			wp_print_inline_script_tag(
				wp_json_encode($article_schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
				array(
					'type' => 'application/ld+json',
					'id'   => 'softgm-ai-audio-article-schema',
				)
			);
		}

		wp_print_inline_script_tag(
			wp_json_encode($schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
			array(
				'type' => 'application/ld+json',
				'id'   => 'softgm-ai-audio-seo-schema',
			)
		);
	}

	/**
	 * Check whether a post has generated audio ready to play.
	 *
	 * @param int $post_id Post ID.
	 * @return bool
	 */
	public static function post_has_audio($post_id)
	{
		if (!$post_id) {
			return false;
		}
		$hidden = get_post_meta($post_id, '_softgm_ai_audio_hidden', true);
		if ('1' === $hidden) {
			return false;
		}
		$audio_id  = get_post_meta($post_id, '_softgm_ai_audio_attachment_id', true);
		$audio_url = get_post_meta($post_id, '_softgm_ai_audio_audio_url', true);
		$has       = (!empty($audio_id) || !empty($audio_url));
		if ($has) {
			self::$audio_posts_detected[$post_id] = true;
		}
		return $has;
	}

	/**
	 * Check whether archive badges are globally enabled.
	 *
	 * @return bool
	 */
	public static function is_badge_enabled()
	{
		$val = get_option('softgm_ai_audio_archive_badge_enabled', '1');
		if (in_array($val, array('0', 0, false, '', 'off', 'no'), true)) {
			return false;
		}
		return in_array($val, array('1', 1, true, 'yes', 'on'), true);
	}

	/**
	 * Check whether badge display is allowed in a specific context.
	 *
	 * @param string $context 'archive' | 'single' | 'sidebar'.
	 * @return bool
	 */
	public static function is_badge_allowed_in_context($context = 'archive')
	{
		if (!self::is_badge_enabled()) {
			return false;
		}
		if ($context === 'single') {
			$val = get_option('softgm_ai_audio_badge_show_in_single', '1');
			return !in_array($val, array('0', 0, false, '', 'off', 'no'), true);
		}
		if ($context === 'sidebar') {
			$val = get_option('softgm_ai_audio_badge_show_in_sidebar', '1');
			return !in_array($val, array('0', 0, false, '', 'off', 'no'), true);
		}
		$val = get_option('softgm_ai_audio_badge_show_in_archives', '1');
		return !in_array($val, array('0', 0, false, '', 'off', 'no'), true);
	}

	/**
	 * Render audio badge HTML.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $layout  Badge layout.
	 * @return string
	 */
	public function render_badge_html($post_id = 0, $layout = 'overlay')
	{
		if (!self::is_badge_enabled()) {
			return '';
		}

		if (!$post_id) {
			$post_id = get_the_ID();
		}
		if (!$post_id || !self::post_has_audio($post_id)) {
			return '';
		}

		if ($layout === 'single' && !self::is_badge_allowed_in_context('single')) {
			return '';
		}
		if (($layout === 'compact' || $layout === 'sidebar') && !self::is_badge_allowed_in_context('sidebar')) {
			return '';
		}
		if (($layout === 'overlay' || $layout === 'inline') && !is_singular() && !self::is_badge_allowed_in_context('archive')) {
			return '';
		}

		$badge_text = trim((string) get_option('softgm_ai_audio_archive_badge_text', 'نسخه صوتی'));
		if (empty($badge_text)) {
			$badge_text = 'نسخه صوتی';
		}

		$badge_pos = get_option('softgm_ai_audio_archive_badge_position', 'top-right');
		if (!in_array($badge_pos, array('top-right', 'top-left', 'bottom-right', 'bottom-left'), true)) {
			$badge_pos = 'top-right';
		}

		$classes = 'ai-audio-archive-badge ai-audio-badge-' . sanitize_html_class($badge_pos);
		if ($layout === 'inline') {
			$classes .= ' ai-audio-badge-inline';
		} elseif ($layout === 'single') {
			$classes .= ' ai-audio-badge-single';
		} elseif ($layout === 'compact' || $layout === 'sidebar') {
			$classes .= ' ai-audio-badge-sidebar ai-audio-badge-compact ai-audio-badge-mini';
		}

		ob_start();
		?>
		<span class="<?php echo esc_attr($classes); ?>" aria-label="<?php echo esc_attr($badge_text); ?>" title="<?php echo esc_attr($badge_text); ?>">
			<span class="ai-audio-badge-icon" aria-hidden="true">
				<span class="ai-audio-badge-wave">
					<span></span><span></span><span></span><span></span>
				</span>
			</span>
			<span class="ai-audio-badge-text"><?php echo esc_html($badge_text); ?></span>
		</span>
		<?php
		return trim(ob_get_clean());
	}

	/**
	 * Filter post thumbnail HTML to append audio badge.
	 */
	public function filter_post_thumbnail_badge($html, $post_id, $post_thumbnail_id, $size, $attr)
	{
		if (empty($html) || is_admin() || !self::is_badge_enabled()) {
			return $html;
		}
		if (is_singular() && (int) get_queried_object_id() === (int) $post_id) {
			return $html;
		}

		$is_sidebar = (is_singular() && (int) get_queried_object_id() !== (int) $post_id);
		if ($is_sidebar) {
			if (!self::is_badge_allowed_in_context('sidebar')) {
				return $html;
			}
			$layout = 'sidebar';
		} else {
			if (!self::is_badge_allowed_in_context('archive')) {
				return $html;
			}
			$layout = 'overlay';
		}

		if (strpos($html, 'ai-audio-archive-badge') !== false || !self::post_has_audio($post_id)) {
			return $html;
		}

		$badge_html = $this->render_badge_html($post_id, $layout);
		if (empty($badge_html)) {
			return $html;
		}

		return '<div class="ai-audio-badge-thumbnail-container">' . $html . $badge_html . '</div>';
	}

	/**
	 * Filter wp_get_attachment_image for builders calling it directly.
	 */
	public function filter_wp_get_attachment_image($html, $attachment_id, $size, $icon, $attr)
	{
		if (empty($html) || is_admin() || !self::is_badge_enabled() || $this->in_post_thumbnail) {
			return $html;
		}
		if (strpos($html, 'ai-audio-archive-badge') !== false) {
			return $html;
		}

		$post_id = get_the_ID();
		if (!$post_id || !self::post_has_audio($post_id)) {
			return $html;
		}
		if (is_singular() && (int) get_queried_object_id() === (int) $post_id) {
			return $html;
		}

		$thumb_id = (int) get_post_thumbnail_id($post_id);
		if ($thumb_id && $thumb_id !== (int) $attachment_id) {
			return $html;
		}

		$is_sidebar = (is_singular() && (int) get_queried_object_id() !== (int) $post_id);
		if ($is_sidebar) {
			if (!self::is_badge_allowed_in_context('sidebar')) {
				return $html;
			}
			$layout = 'sidebar';
		} else {
			if (!self::is_badge_allowed_in_context('archive')) {
				return $html;
			}
			$layout = 'overlay';
		}

		$badge_html = $this->render_badge_html($post_id, $layout);
		if (empty($badge_html)) {
			return $html;
		}

		return $html . $badge_html;
	}

	/**
	 * Attach badge scanner data cleanly to the enqueued footer script.
	 */
	public function inject_badge_footer_data()
	{
		if (!self::is_badge_enabled()) {
			return;
		}

		$badge_in_single   = self::is_badge_allowed_in_context('single');
		$badge_in_archives = self::is_badge_allowed_in_context('archive');
		$badge_in_sidebar  = self::is_badge_allowed_in_context('sidebar');

		global $wp_query;
		$posts_data = array();
		$seen       = array();
		$current_id = is_singular() ? (int) get_queried_object_id() : 0;

		if ($current_id && self::post_has_audio($current_id)) {
			$seen[$current_id] = true;
			$posts_data[]      = array(
				'id'         => $current_id,
				'html'       => $this->render_badge_html($current_id, 'overlay'),
				'singleHtml' => $this->render_badge_html($current_id, 'single'),
			);
		}

		if (!empty($wp_query->posts) && is_array($wp_query->posts)) {
			foreach ($wp_query->posts as $p) {
				if (!empty($p->ID) && !isset($seen[$p->ID]) && self::post_has_audio($p->ID)) {
					$seen[$p->ID] = true;
					$posts_data[] = array(
						'id'         => (int) $p->ID,
						'html'       => $this->render_badge_html($p->ID, 'overlay'),
						'singleHtml' => $this->render_badge_html($p->ID, 'single'),
					);
				}
			}
		}

		foreach (self::$audio_posts_detected as $pid => $val) {
			if (!isset($seen[$pid]) && self::post_has_audio($pid)) {
				$seen[$pid]   = true;
				$posts_data[] = array(
					'id'         => (int) $pid,
					'html'       => $this->render_badge_html($pid, 'overlay'),
					'singleHtml' => $this->render_badge_html($pid, 'single'),
				);
			}
		}

		$badge_pos     = get_option('softgm_ai_audio_archive_badge_position', 'top-right');
		$title_enabled = get_option('softgm_ai_audio_archive_badge_show_on_title', '0');

		$payload = array(
			'enabled'        => true,
			'showInSingle'   => $badge_in_single,
			'showInArchives' => $badge_in_archives,
			'showInSidebar'  => $badge_in_sidebar,
			'position'       => $badge_pos,
			'showOnTitle'    => ('1' === $title_enabled),
			'isSingular'     => is_singular(),
			'currentPostId'  => $current_id,
			'posts'          => $posts_data,
		);

		wp_add_inline_script(
			'softgm-ai-audio-badge-script',
			'window.softgmAiAudioBadgeData = ' . wp_json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';',
			'before'
		);
	}

	/**
	 * Filter archive post titles when featured image is absent.
	 */
	public function filter_title_badge($title, $id = null)
	{
		if (empty($title) || is_admin() || !in_the_loop() || !self::is_badge_enabled()) {
			return $title;
		}
		if (!self::is_badge_allowed_in_context('archive')) {
			return $title;
		}
		if ('1' !== get_option('softgm_ai_audio_archive_badge_show_on_title', '0')) {
			return $title;
		}

		if (!$id) {
			$id = get_the_ID();
		}
		if (!$id || has_post_thumbnail($id)) {
			return $title;
		}
		if (is_singular() && (int) get_queried_object_id() === (int) $id) {
			return $title;
		}
		if (!self::post_has_audio($id)) {
			return $title;
		}

		static $filtered_titles = array();
		if (isset($filtered_titles[$id])) {
			return $title;
		}
		$filtered_titles[$id] = true;

		$badge_html = $this->render_badge_html($id, 'inline');
		return $badge_html . ' ' . $title;
	}

	/**
	 * Shortcode [softgm_ai_audio_badge id="123" layout="inline|overlay"]
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function render_badge_shortcode($atts)
	{
		$atts = shortcode_atts(
			array(
				'id'     => get_the_ID(),
				'layout' => 'inline',
			),
			$atts,
			'softgm_ai_audio_badge'
		);

		$post_id = absint($atts['id']);
		if (!$post_id) {
			return '';
		}

		return $this->render_badge_html($post_id, sanitize_key($atts['layout']));
	}

	/**
	 * Template action callback: do_action('softgm_ai_audio_badge', $post_id)
	 *
	 * @param int    $post_id Post ID.
	 * @param string $layout  Badge layout.
	 */
	public function render_badge_action($post_id = 0, $layout = 'inline')
	{
		echo wp_kses_post($this->render_badge_html($post_id ? $post_id : get_the_ID(), $layout));
	}

	/**
	 * Static helper for template calls.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $layout  Badge layout.
	 * @return string
	 */
	public static function get_badge_html($post_id = 0, $layout = 'overlay')
	{
		$instance = new self();
		return $instance->render_badge_html($post_id, $layout);
	}
}

