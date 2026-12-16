<?php
/**
 * Settings Page View - سافت جی‌ام صوتی‌ساز هوشمند
 *
 * @package SoftGM_AI_Audio
 */

if (!defined('ABSPATH')) {
	exit;
}

call_user_func(
	function () use ($account_details, $tickets, $paged_logs, $total_pages, $current_page, $queue_requests, $system_logs) {
		$api_key = get_option('softgm_ai_audio_api_key', '');
$engine  = get_option('softgm_ai_audio_engine', 'gemini');
$voice   = get_option('softgm_ai_audio_voice', 'Charon');

$server_engines = (isset($this) && method_exists($this, 'fetch_available_engines'))
	? $this->fetch_available_engines()
	: (isset($account_details['engines']) ? $account_details['engines'] : array());

$site_host    = (string) wp_parse_url(home_url(), PHP_URL_HOST);
$buy_api_url  = apply_filters('softgm_ai_audio_buy_api_key_url', 'https://softgm.ir/tts/get-api-key/?domain=' . rawurlencode($site_host));
$recharge_url = apply_filters('softgm_ai_audio_recharge_url', 'https://softgm.ir/tts/recharge/?domain=' . rawurlencode($site_host));
$help_url     = apply_filters('softgm_ai_audio_help_url', 'https://softgm.ir/tts/help/?domain=' . rawurlencode($site_host));

$voices_by_engine = array();
if (!empty($server_engines)) {
	foreach ($server_engines as $eng) {
		if (!empty($eng['voices'])) {
			$processed_voices = array();
			foreach ($eng['voices'] as $v_item) {
				if (is_string($v_item)) {
					$processed_voices[] = array('value' => $v_item, 'label' => $v_item);
				} elseif (is_array($v_item) && isset($v_item['value'], $v_item['label'])) {
					$processed_voices[] = $v_item;
				}
			}
			$voices_by_engine[$eng['engine_key']] = $processed_voices;
		}
	}
}

$api_base = rtrim(defined('SOFTGM_AI_AUDIO_CUSTOM_API_URL') ? SOFTGM_AI_AUDIO_CUSTOM_API_URL : SOFTGM_AI_AUDIO_DEFAULT_API_URL, '/');
?>
<div class="wrap ai-audio-admin-wrap" style="direction:rtl;max-width:1150px;margin:24px auto 0;padding:0 15px">

	<!-- Header -->
	<div class="ai-audio-header"
		style="display:flex;justify-content:space-between;align-items:center;padding:22px 28px;border-radius:12px;color:#fff;margin-bottom:24px;box-shadow:0 4px 20px rgba(0,0,0,0.15);flex-wrap:wrap;gap:14px">
		<div>
			<h1 style="color:#fff;margin:0;font-size:22px;font-weight:700;display:flex;align-items:center;gap:12px;flex-wrap:wrap">
				<img src="<?php echo esc_url(SOFTGM_AI_AUDIO_PLUGIN_URL . 'assets/images/logo.svg'); ?>" alt="<?php esc_attr_e('سافت جی‌ام', 'softgm-ai-audio'); ?>" style="width:38px;height:38px;border-radius:10px;vertical-align:middle;box-shadow:0 4px 14px rgba(124,58,237,0.35);flex-shrink:0" />
				<span><?php esc_html_e('صوتی‌ساز هوشمند سافت جی‌ام', 'softgm-ai-audio'); ?></span>
				<span style="font-size:12px;background:rgba(255,255,255,0.15);padding:3px 10px;border-radius:20px;font-weight:500;letter-spacing:0.5px"><?php esc_html_e('نسخه', 'softgm-ai-audio'); ?> <?php echo esc_html(SOFTGM_AI_AUDIO_VERSION); ?></span>
			</h1>
			<p style="margin:6px 0 0;color:#9ca3af;font-size:13px"><?php esc_html_e('تبدیل نوشته‌های سایت به نسخه صوتی | سرویس', 'softgm-ai-audio'); ?> <a
					href="https://softgm.ir/ai-audio-plugin/" target="_blank" rel="noopener noreferrer"
					style="color:#a78bfa;text-decoration:none;font-weight:bold"><?php esc_html_e('سافت جی‌ام', 'softgm-ai-audio'); ?></a></p>
		</div>
		<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
			<a href="<?php echo esc_url($help_url); ?>" target="_blank" rel="noopener noreferrer" class="button"
				style="background:rgba(255,255,255,0.12)!important;color:#fff!important;border:1px solid rgba(255,255,255,0.22)!important;height:42px;line-height:40px;padding:0 16px;font-size:13px;border-radius:8px;font-weight:600;display:inline-flex;align-items:center;gap:6px;text-decoration:none;transition:all 0.2s">
				<span class="dashicons dashicons-editor-help" style="font-size:17px;width:17px;height:17px;line-height:17px"></span>
				<span><?php esc_html_e('راهنما و مستندات ↗', 'softgm-ai-audio'); ?></span>
			</a>
			<?php if (!empty($api_key)) : ?>
				<a href="<?php echo esc_url($recharge_url); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary"
					style="background:linear-gradient(135deg,#10b981,#059669)!important;height:42px;line-height:40px;padding:0 20px;font-size:13px;border-radius:8px;font-weight:bold;text-shadow:none;cursor:pointer;border:none!important;display:inline-flex;align-items:center;gap:6px;color:#fff!important;text-decoration:none">
					<span class="dashicons dashicons-cart" style="vertical-align:middle"></span> <?php esc_html_e('خرید و شارژ اعتبار ↗', 'softgm-ai-audio'); ?>
				</a>
			<?php endif; ?>
		</div>
	</div>

	<?php if (!empty($api_key) && isset($account_details['status']) && $account_details['status'] === 'success') : ?>
		<div style="background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:22px 26px;margin-bottom:24px;box-shadow:0 2px 10px rgba(0,0,0,0.03)">
			<h3 style="margin:0 0 16px;font-size:15px;border-bottom:1px solid #f1f5f9;padding-bottom:10px;color:#1f2937;display:flex;justify-content:space-between;align-items:center;">
				<span><span class="dashicons dashicons-chart-bar" style="vertical-align:middle;margin-left:4px;color:#6366f1"></span> <?php esc_html_e('وضعیت حساب و اعتبار', 'softgm-ai-audio'); ?></span>
				<a href="<?php echo esc_url(add_query_arg('refresh_account', '1')); ?>" data-ai-refresh-balance style="font-size:12px;font-weight:normal;text-decoration:none;color:#6366f1;display:inline-flex;align-items:center;gap:4px;">
					<span class="dashicons dashicons-update" style="font-size:14px;width:14px;height:14px;"></span> <?php esc_html_e('به‌روزرسانی موجودی', 'softgm-ai-audio'); ?>
				</a>
			</h3>
			<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px">
				<div class="widget-stat-card" style="border-right:4px solid #10b981">
					<span style="font-size:11px;color:#6b7280;display:block"><?php esc_html_e('نام کاربری', 'softgm-ai-audio'); ?></span>
					<strong style="font-size:17px;color:#111827;display:block;margin-top:3px"><?php echo esc_html(wp_get_current_user()->display_name); ?></strong>
				</div>
				<div class="widget-stat-card" style="border-right:4px solid #8b5cf6">
					<span style="font-size:11px;color:#6b7280;display:block"><?php esc_html_e('موجودی حساب', 'softgm-ai-audio'); ?></span>
					<strong class="ai-audio-balance" style="font-size:24px;color:#7c3aed;display:block;margin-top:2px"><?php echo esc_html(SoftGM_AI_Audio_Admin::format_currency($account_details['balance'] ?? 0)); ?></strong>
				</div>
				<div class="widget-stat-card" style="border-right:4px solid #06b6d4">
					<span style="font-size:11px;color:#6b7280;display:block"><?php esc_html_e('تبدیل‌های موفق', 'softgm-ai-audio'); ?></span>
					<strong class="ai-audio-generations" style="font-size:17px;color:#111827;display:block;margin-top:3px">
						<?php echo esc_html(number_format_i18n((int) ($account_details['total_generations'] ?? 0))); ?> <?php esc_html_e('فایل', 'softgm-ai-audio'); ?>
					</strong>
				</div>
			</div>
		</div>
	<?php elseif (!empty($api_key) && isset($account_details['status']) && $account_details['status'] === 'error') : ?>
		<div style="background:#fef2f2;color:#991b1b;padding:12px 16px;border-radius:10px;border:1px solid #fee2e2;margin-bottom:20px;font-size:13px">
			<strong><?php esc_html_e('خطا در اتصال به سرور سافت جی‌ام:', 'softgm-ai-audio'); ?></strong> <?php echo esc_html($account_details['message'] ?? ''); ?>
		</div>
	<?php endif; ?>

	<!-- Navigation Tabs (Always accessible so local features are never locked) -->
	<div class="ai-audio-tabs-container">
		<button type="button" class="ai-audio-tab-btn active" data-tab="tab-settings"><span class="dashicons dashicons-admin-generic"></span> <?php esc_html_e('تنظیمات و اتصال', 'softgm-ai-audio'); ?></button>
		<button type="button" class="ai-audio-tab-btn" data-tab="tab-requests"><span class="dashicons dashicons-list-view"></span> <?php esc_html_e('مدیریت درخواست‌ها و صف', 'softgm-ai-audio'); ?></button>
		<button type="button" class="ai-audio-tab-btn" data-tab="tab-player"><span class="dashicons dashicons-admin-appearance"></span> <?php esc_html_e('ظاهر پلیر', 'softgm-ai-audio'); ?></button>
		<a href="<?php echo esc_url(admin_url('admin.php?page=softgm-ai-audio-analytics')); ?>" class="ai-audio-tab-btn" style="text-decoration:none;color:#475569"><span class="dashicons dashicons-chart-bar"></span> <?php esc_html_e('آمار و تحلیل ↗', 'softgm-ai-audio'); ?></a>
		<?php if (!empty($api_key)) : ?>
			<button type="button" class="ai-audio-tab-btn" data-tab="tab-payments"><span class="dashicons dashicons-money-alt"></span> <?php esc_html_e('مالی و شارژ حساب', 'softgm-ai-audio'); ?></button>
			<button type="button" class="ai-audio-tab-btn" data-tab="tab-support"><span class="dashicons dashicons-email-alt"></span> <?php esc_html_e('پشتیبانی', 'softgm-ai-audio'); ?></button>
		<?php endif; ?>
		<button type="button" class="ai-audio-tab-btn" data-tab="tab-terms"><span class="dashicons dashicons-shield"></span> <?php esc_html_e('قوانین و حریم خصوصی', 'softgm-ai-audio'); ?></button>
	</div>

	<!-- ============================================================ TAB: SETTINGS ============================================================ -->
	<div id="tab-settings" class="ai-audio-tab-content active">
		<?php if (empty($api_key)) : ?>
			<?php
			$trial_info          = $this->get_trial_status();
			$has_used_trial      = !empty($trial_info['has_used_trial']);
			$recent_sample_posts = get_posts(
				array(
					'post_type'   => array('post', 'page'),
					'post_status' => 'publish',
					'numberposts' => 10,
				)
			);
			?>
			<div style="max-width:960px;margin:20px auto;display:grid;grid-template-columns:repeat(auto-fit,minmax(400px,1fr));gap:24px;align-items:start">

				<div class="ai-audio-card" style="padding:32px 28px;background:#fff;border-radius:16px;border:1.5px solid <?php echo $has_used_trial ? '#e2e8f0' : '#8b5cf6'; ?>;box-shadow:0 10px 30px rgba(124,58,237,<?php echo $has_used_trial ? '0.04' : '0.12'; ?>);position:relative;overflow:hidden">
					<div style="position:absolute;top:0;right:0;left:0;height:5px;background:linear-gradient(90deg,#8b5cf6,#06b6d4,#10b981)"></div>
					<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:8px">
						<span style="display:inline-flex;align-items:center;gap:6px;background:<?php echo $has_used_trial ? '#fef2f2' : '#f5f3ff'; ?>;color:<?php echo $has_used_trial ? '#991b1b' : '#6d28d9'; ?>;padding:4px 12px;border-radius:20px;font-size:12px;font-weight:700">
							<span class="dashicons dashicons-<?php echo $has_used_trial ? 'info' : 'gift'; ?>" style="font-size:16px;width:16px;height:16px"></span>
							<span><?php echo $has_used_trial ? esc_html__('سهمیه تبدیل رایگان مصرف شده', 'softgm-ai-audio') : esc_html__('تبدیل رایگان نمونه (۱ صفحه)', 'softgm-ai-audio'); ?></span>
						</span>
						<span style="font-size:12px;color:#64748b;direction:ltr;font-family:monospace"><?php echo esc_html($site_host); ?></span>
					</div>

					<h3 style="margin:0 0 10px;font-size:18px;color:#1e293b;font-weight:800">
						<?php echo $has_used_trial ? esc_html__('سهمیه تبدیل رایگان این دامنه استفاده شده است', 'softgm-ai-audio') : esc_html__('آزمایش کیفیت صدا و هایلایت کلمات', 'softgm-ai-audio'); ?>
					</h3>
					<p style="color:#64748b;font-size:13.5px;line-height:1.7;margin:0 0 20px">
						<?php if ($has_used_trial) : ?>
							<?php esc_html_e('سهمیه تبدیل رایگان نمونه برای دامنه شما قبلاً استفاده شده است. برای تبدیل سایر نوشته‌ها، کلید API خود را در کادر مقابل وارد نمایید.', 'softgm-ai-audio'); ?>
						<?php else : ?>
							<?php esc_html_e('بدون نیاز به ورود کلید API، می‌توانید یک صفحه از سایت خود را تا سقف ۵,۰۰۰ کاراکتر به صورت رایگان صوتی کرده و عملکرد پلیر و هایلایت همگام را بررسی کنید.', 'softgm-ai-audio'); ?>
						<?php endif; ?>
					</p>

					<?php if (!$has_used_trial) : ?>
						<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:16px">
							<label for="ai-audio-trial-post-select" style="display:block;font-size:12.5px;font-weight:700;color:#334155;margin-bottom:8px">
								<?php esc_html_e('انتخاب نوشته جهت صوتی‌سازی نمونه:', 'softgm-ai-audio'); ?>
							</label>
							<?php if (!empty($recent_sample_posts)) : ?>
								<select id="ai-audio-trial-post-select" style="width:100%;height:40px;border-radius:8px;border:1px solid #cbd5e1;font-size:13px;padding:0 10px;margin-bottom:12px">
									<?php foreach ($recent_sample_posts as $sp) : ?>
										<option value="<?php echo esc_url(get_edit_post_link($sp->ID, 'raw')); ?>">
											<?php echo esc_html(wp_trim_words($sp->post_title, 8, '...')); ?> (<?php echo esc_html($sp->post_type === 'page' ? 'برگه' : 'نوشته'); ?>)
										</option>
									<?php endforeach; ?>
								</select>
								<button type="button" id="ai-audio-trial-go-btn" class="button"
									style="width:100%;height:42px;background:linear-gradient(135deg,#7c3aed,#4f46e5);color:#fff;border:none;border-radius:8px;font-weight:700;font-size:13.5px;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:6px">
									<span class="dashicons dashicons-edit"></span>
									<span><?php esc_html_e('ورود به ویرایشگر و تولید صدای نمونه', 'softgm-ai-audio'); ?></span>
								</button>
							<?php else : ?>
								<p style="margin:0;font-size:12px;color:#94a3b8"><?php esc_html_e('هیچ نوشته یا برگه‌ای در سایت یافت نشد. ابتدا یک نوشته منتشر کنید.', 'softgm-ai-audio'); ?></p>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</div>

				<div class="ai-audio-card" style="padding:32px 28px;text-align:center;background:#fff;border-radius:16px;box-shadow:0 4px 20px rgba(0,0,0,0.05)">
					<span class="dashicons dashicons-admin-network" style="font-size:44px;width:44px;height:44px;color:#6366f1"></span>
					<h3 style="margin:12px 0 6px;font-size:19px;color:#1e293b"><?php esc_html_e('اتصال به سرویس ابری با کلید API', 'softgm-ai-audio'); ?></h3>
					<p style="color:#64748b;font-size:13.5px;margin:0 0 20px"><?php esc_html_e('کلید API خود را وارد کنید تا تولید صوت ابری برای تمام نوشته‌ها فعال شود.', 'softgm-ai-audio'); ?></p>

					<form method="post" action="options.php">
						<?php settings_fields('softgm_ai_audio_option_group'); ?>
						<div style="margin-bottom:16px;text-align:right">
							<label for="softgm_ai_audio_api_key_init" style="display:block;font-size:12.5px;font-weight:bold;margin-bottom:8px;color:#374151"><?php esc_html_e('کلید API سافت جی‌ام', 'softgm-ai-audio'); ?></label>
							<input type="text" id="softgm_ai_audio_api_key_init" name="softgm_ai_audio_api_key" value=""
								placeholder="sk_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx" required
								style="font-family:monospace;font-size:13px;width:100%;height:40px;border-radius:8px;border:1px solid #cbd5e1;padding:0 12px" />
						</div>
						<?php submit_button(__('ذخیره و اتصال کلید API', 'softgm-ai-audio'), 'primary', 'submit', false, array('style' => 'width:100%;height:44px;font-size:14px;border-radius:8px;font-weight:bold')); ?>
					</form>

					<div style="margin-top:20px;padding-top:16px;border-top:1px dashed #e2e8f0;text-align:center">
						<p style="margin:0 0 10px;font-size:12.5px;color:#64748b;font-weight:600"><?php esc_html_e('هنوز کلید API دریافت نکرده‌اید؟', 'softgm-ai-audio'); ?></p>
						<a href="<?php echo esc_url($buy_api_url); ?>" target="_blank" rel="noopener noreferrer"
							style="display:inline-flex;align-items:center;justify-content:center;gap:8px;width:100%;height:44px;background:linear-gradient(135deg,#f5f3ff,#ede9fe);color:#6d28d9;border:1.5px solid #c4b5fd;border-radius:10px;font-weight:800;font-size:13.5px;text-decoration:none;transition:all 0.2s">
							<span class="dashicons dashicons-cart" style="font-size:18px;width:18px;height:18px"></span>
							<span><?php esc_html_e('دریافت کلید API از سافت جی‌ام ↗', 'softgm-ai-audio'); ?></span>
						</a>
					</div>
				</div>
			</div>
		<?php else : ?>
			<div style="display:grid;grid-template-columns:1.8fr 1.2fr;gap:24px">
				<div class="ai-audio-card" style="padding:28px">
					<h3 style="margin-top:0;font-size:17px;margin-bottom:18px;border-bottom:1px solid #f1f5f9;padding-bottom:12px;color:#1f2937">
						<span class="dashicons dashicons-admin-settings" style="vertical-align:middle;margin-left:4px;color:#6366f1"></span> <?php esc_html_e('پیکربندی سیستم', 'softgm-ai-audio'); ?>
					</h3>
					<form method="post" action="options.php">
						<?php settings_fields('softgm_ai_audio_option_group'); ?>
						<table class="form-table" style="width:100%;margin-top:0">
							<tr style="border-bottom:1px solid #f9fafb">
								<th scope="row" style="width:30%;padding:18px 0;font-weight:bold;font-size:13px"><?php esc_html_e('کلید API فعال', 'softgm-ai-audio'); ?></th>
								<td style="padding:18px 0;">
									<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
										<input type="password" id="ai_audio_api_key_field" name="softgm_ai_audio_api_key"
											value="<?php echo esc_attr($api_key); ?>" placeholder="sk_xxxx..." required
											style="max-width:340px;margin:0" />

										<button type="button" id="ai-audio-verify-domain-btn" class="button button-secondary"
											style="height:38px;padding:0 16px;display:inline-flex;align-items:center;gap:6px;font-weight:700;border-radius:8px;cursor:pointer;background:#f8fafc;border:1px solid #cbd5e1;color:#1e293b;box-shadow:0 1px 2px rgba(0,0,0,0.05);transition:all 0.2s">
											<span class="dashicons dashicons-shield-alt" style="font-size:16px;width:16px;height:16px;line-height:16px;color:#2563eb"></span>
											<span id="ai-audio-verify-domain-text"><?php esc_html_e('بررسی و احراز دامنه', 'softgm-ai-audio'); ?></span>
										</button>

										<span id="ai-audio-domain-badge-wrap">
											<?php
											$is_domain_verified = (int) get_option('softgm_ai_audio_domain_verified', 0);
											if (!empty($account_details['domain_unverified']) || (isset($account_details['status']) && $account_details['status'] === 'error' && isset($account_details['message']) && strpos($account_details['message'], 'احراز') !== false)) {
												$is_domain_verified = 0;
												update_option('softgm_ai_audio_domain_verified', 0);
											}
											if ($is_domain_verified) :
											?>
												<span style="font-size:12px;background:#ecfdf5;color:#047857;padding:6px 14px;border-radius:20px;border:1px solid #a7f3d0;font-weight:700;display:inline-flex;align-items:center;gap:6px">
													<span class="dashicons dashicons-yes" style="font-size:16px;width:16px;height:16px;line-height:16px"></span> <?php esc_html_e('دامنه احراز و متصل است', 'softgm-ai-audio'); ?>
												</span>
											<?php else : ?>
												<span style="font-size:12px;background:#fffbeb;color:#b45309;padding:6px 14px;border-radius:20px;border:1px solid #fde68a;font-weight:700;display:inline-flex;align-items:center;gap:6px">
													<span class="dashicons dashicons-warning" style="font-size:16px;width:16px;height:16px;line-height:16px"></span> <?php esc_html_e('در انتظار احراز با سرور', 'softgm-ai-audio'); ?>
												</span>
											<?php endif; ?>
										</span>

										<a href="<?php echo esc_url($buy_api_url); ?>" target="_blank" rel="noopener noreferrer"
											style="font-size:12px;color:#7c3aed;font-weight:700;text-decoration:none;display:inline-flex;align-items:center;gap:4px;margin-right:auto">
											<span class="dashicons dashicons-cart" style="font-size:15px;width:15px;height:15px"></span>
											<?php esc_html_e('خرید یا ارتقای کلید API ↗', 'softgm-ai-audio'); ?>
										</a>
									</div>
									<div id="ai-audio-verify-notice" style="display:none;margin-top:10px;padding:10px 14px;border-radius:8px;font-size:13px;line-height:1.6;font-weight:600;max-width:600px"></div>
								</td>
							</tr>
							<tr style="border-bottom:1px solid #f9fafb">
								<th scope="row" style="padding:18px 0;font-weight:bold;font-size:13px"><?php esc_html_e('موتور صوتی پیش‌فرض', 'softgm-ai-audio'); ?></th>
								<td style="padding:18px 0">
									<select id="ai-audio-engine-select" name="softgm_ai_audio_engine" style="max-width:380px">
										<?php if (!empty($server_engines)) : ?>
											<?php foreach ($server_engines as $eng) : ?>
												<option value="<?php echo esc_attr($eng['engine_key']); ?>" <?php selected($engine, $eng['engine_key']); ?> <?php disabled(empty($eng['is_enabled']), true); ?>>
													<?php echo esc_html($eng['engine_name']); ?>
													<?php if (empty($eng['is_enabled'])) : ?>
														— <?php echo esc_html(!empty($eng['disabled_reason']) ? $eng['disabled_reason'] : 'غیرفعال'); ?>
													<?php endif; ?>
												</option>
											<?php endforeach; ?>
										<?php else : ?>
											<option value=""><?php esc_html_e('موتورها از سرور بارگذاری نشده‌اند', 'softgm-ai-audio'); ?></option>
										<?php endif; ?>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row" style="padding:18px 0;font-weight:bold;font-size:13px"><?php esc_html_e('گوینده پیش‌فرض', 'softgm-ai-audio'); ?></th>
								<td style="padding:18px 0;display:flex;align-items:center;gap:10px;flex-wrap:wrap">
									<select id="ai-audio-voice-select" name="softgm_ai_audio_voice"
										data-current="<?php echo esc_attr($voice); ?>" style="max-width:320px;margin:0">
										<?php
										$cur_voices = isset($voices_by_engine[$engine]) ? $voices_by_engine[$engine] : array();
										foreach ($cur_voices as $cv) :
										?>
											<option value="<?php echo esc_attr($cv['value']); ?>" <?php selected($voice, $cv['value']); ?>>
												<?php echo esc_html($cv['label']); ?>
											</option>
										<?php endforeach; ?>
									</select>
									<button type="button" id="ai-audio-play-preview-btn" class="button button-secondary"
										style="height:42px;display:flex;align-items:center;gap:6px;padding:0 16px;font-weight:bold;cursor:pointer">
										<span class="preview-btn-icon">▶</span>
										<span class="preview-btn-text"><?php esc_html_e('نمونه صدا', 'softgm-ai-audio'); ?></span>
									</button>
								</td>
							</tr>
						</table>
						<div style="margin-top:22px"><?php submit_button(__('ذخیره تنظیمات', 'softgm-ai-audio'), 'primary', 'submit', false); ?></div>
					</form>
				</div>

				<!-- Info Sidebar -->
				<div style="display:flex;flex-direction:column;gap:20px">
					<div class="ai-audio-card" style="padding:22px">
						<h3 style="margin-top:0;font-size:15px;border-bottom:1px solid #f1f5f9;padding-bottom:8px;color:#1f2937">
							<span class="dashicons dashicons-info" style="vertical-align:middle;margin-left:4px;color:#6366f1"></span> <?php esc_html_e('راهنمای موتورهای صوتی', 'softgm-ai-audio'); ?>
						</h3>
						<?php if (!empty($server_engines)) : ?>
							<div style="display:flex;flex-direction:column;gap:10px;margin-top:12px">
								<?php foreach ($server_engines as $eng) : ?>
									<div style="background:#f8fafc;border-radius:8px;padding:10px 14px;border:1px solid #e2e8f0">
										<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px">
											<strong style="font-size:13px;color:#1e293b"><?php echo esc_html($eng['engine_name']); ?></strong>
											<span class="engine-badge <?php echo !empty($eng['is_enabled']) ? 'enabled' : 'disabled'; ?>">
												<?php if (!empty($eng['is_enabled'])) : ?>
													<span class="dashicons dashicons-yes" style="font-size:14px;width:14px;height:14px;vertical-align:middle"></span> <?php esc_html_e('فعال', 'softgm-ai-audio'); ?>
												<?php else : ?>
													<span class="dashicons dashicons-no-alt" style="font-size:14px;width:14px;height:14px;vertical-align:middle"></span> <?php esc_html_e('غیرفعال', 'softgm-ai-audio'); ?>
												<?php endif; ?>
											</span>
										</div>
										<?php if (empty($eng['is_enabled']) && !empty($eng['disabled_reason'])) : ?>
											<span style="font-size:11px;color:#b45309;display:block"><?php echo esc_html($eng['disabled_reason']); ?></span>
										<?php endif; ?>
									</div>
								<?php endforeach; ?>
							</div>
						<?php else : ?>
							<p style="font-size:13px;color:#64748b;margin-top:10px"><?php esc_html_e('اطلاعات موتورها از سرور بارگذاری نشده‌اند.', 'softgm-ai-audio'); ?></p>
						<?php endif; ?>
					</div>

					<div class="ai-audio-card" style="padding:22px">
						<h3 style="margin-top:0;font-size:15px;border-bottom:1px solid #f1f5f9;padding-bottom:8px;color:#1f2937">
							<span class="dashicons dashicons-money-alt" style="vertical-align:middle;margin-left:4px;color:#6366f1"></span> <?php esc_html_e('نرخ هزینه به ازای کاراکتر', 'softgm-ai-audio'); ?>
						</h3>
						<?php if (!empty($server_engines)) : ?>
							<ul style="padding-right:15px;margin:12px 0 0;font-size:13px;line-height:2;color:#4b5563">
								<?php
								foreach ($server_engines as $eng) :
									$rate          = isset($eng['price_per_char']) ? (float) $eng['price_per_char'] : null;
									$per_1char_str = $rate !== null ? SoftGM_AI_Audio_Admin::format_currency($rate) : '—';
									$per_1000_str  = $rate !== null ? SoftGM_AI_Audio_Admin::format_currency($rate * 1000) : '—';
									$per_3000_str  = $rate !== null ? SoftGM_AI_Audio_Admin::format_currency($rate * 3000) : '—';
								?>
									<li>
										<strong><?php echo esc_html($eng['engine_name']); ?>:</strong>
										<?php if ($rate !== null) : ?>
											هر کاراکتر <strong><?php echo esc_html($per_1char_str); ?></strong>
											&nbsp;—&nbsp;
											۱,۰۰۰ کاراکتر = <strong><?php echo esc_html($per_1000_str); ?></strong>
											&nbsp;|&nbsp;
											۳,۰۰۰ کاراکتر = <strong><?php echo esc_html($per_3000_str); ?></strong>
										<?php else : ?>
											<?php esc_html_e('نرخ تنظیم نشده', 'softgm-ai-audio'); ?>
										<?php endif; ?>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php else : ?>
							<p style="font-size:13px;color:#64748b;margin-top:10px"><?php esc_html_e('اطلاعات نرخ‌ها از سرور بارگذاری نشده‌اند.', 'softgm-ai-audio'); ?></p>
						<?php endif; ?>
					</div>

					<div class="ai-audio-card" style="padding:22px;border:1px solid #d1fae5;position:relative;overflow:hidden;box-shadow:0 4px 16px rgba(16,185,129,0.06)">
						<div style="position:absolute;top:0;left:0;right:0;height:3.5px;background:linear-gradient(90deg,#10b981,#059669)"></div>
						<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;border-bottom:1px solid #f0fdf4;padding-bottom:10px">
							<h3 style="margin:0;font-size:14px;font-weight:800;color:#065f46;display:flex;align-items:center;gap:6px">
								<span class="dashicons dashicons-shield-alt" style="font-size:20px;width:20px;height:20px;color:#059669;vertical-align:middle"></span>
								<?php esc_html_e('اصول امنیت و حریم خصوصی', 'softgm-ai-audio'); ?>
							</h3>
						</div>
						<ul style="padding-right:0;margin:0;list-style:none;display:flex;flex-direction:column;gap:9px;font-size:12px;color:#334155">
							<li style="display:flex;align-items:flex-start;gap:8px">
								<span class="dashicons dashicons-yes-alt" style="font-size:16px;width:16px;height:16px;color:#10b981;flex-shrink:0;margin-top:2px"></span>
								<div><strong><?php esc_html_e('احراز هویت و کنترل دسترسی:', 'softgm-ai-audio'); ?></strong> <?php esc_html_e('تمامی درخواست‌های AJAX و وب‌هوک با Nonce و توکن امنیتی اعتبارسنجی می‌شوند.', 'softgm-ai-audio'); ?></div>
							</li>
							<li style="display:flex;align-items:flex-start;gap:8px">
								<span class="dashicons dashicons-yes-alt" style="font-size:16px;width:16px;height:16px;color:#10b981;flex-shrink:0;margin-top:2px"></span>
								<div><strong><?php esc_html_e('ارتباط رمزنگاری‌شده HTTPS/TLS:', 'softgm-ai-audio'); ?></strong> <?php esc_html_e('ارتباط با سرور صوتی‌ساز با بررسی معتبر گواهی SSL انجام می‌شود.', 'softgm-ai-audio'); ?></div>
							</li>
							<li style="display:flex;align-items:flex-start;gap:8px">
								<span class="dashicons dashicons-yes-alt" style="font-size:16px;width:16px;height:16px;color:#10b981;flex-shrink:0;margin-top:2px"></span>
								<div><strong><?php esc_html_e('حفظ حریم خصوصی داده‌ها:', 'softgm-ai-audio'); ?></strong> <?php esc_html_e('اطلاعات کاربران، رمزهای عبور و دیتابیس سایت به سرور خارجی ارسال نمی‌شود.', 'softgm-ai-audio'); ?></div>
							</li>
						</ul>
					</div>
				</div>
			</div>

			<?php if (!empty($paged_logs)) : ?>
				<div class="ai-audio-card" style="padding:26px;margin-top:24px">
					<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
						<h3 style="margin:0;font-size:16px"><span class="dashicons dashicons-media-audio" style="vertical-align:middle;margin-left:4px;color:#6366f1"></span> <?php esc_html_e('آخرین تبدیل‌های صوتی', 'softgm-ai-audio'); ?></h3>
						<?php if (isset($account_details['cache_hits']) && (int) $account_details['cache_hits'] > 0) : ?>
							<span style="background:#d1fae5;color:#065f46;padding:4px 12px;border-radius:100px;font-size:11px;font-weight:bold">
								<span class="dashicons dashicons-update" style="font-size:13px;width:13px;height:13px;vertical-align:middle"></span>
								<?php echo esc_html((int) $account_details['cache_hits']); ?> بار از کش استفاده شد
							</span>
						<?php endif; ?>
					</div>
					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th style="width:15%"><?php esc_html_e('نوشته / برگه', 'softgm-ai-audio'); ?></th>
								<th style="width:14%"><?php esc_html_e('کد کوتاه', 'softgm-ai-audio'); ?></th>
								<th style="width:10%"><?php esc_html_e('موتور', 'softgm-ai-audio'); ?></th>
								<th style="width:10%"><?php esc_html_e('گوینده', 'softgm-ai-audio'); ?></th>
								<th style="width:9%"><?php esc_html_e('کاراکتر کش', 'softgm-ai-audio'); ?></th>
								<th style="width:9%"><?php esc_html_e('کاراکتر', 'softgm-ai-audio'); ?></th>
								<th style="width:10%"><?php esc_html_e('اعتبار', 'softgm-ai-audio'); ?></th>
								<th style="width:11%"><?php esc_html_e('تاریخ', 'softgm-ai-audio'); ?></th>
								<th style="width:8%"><?php esc_html_e('وضعیت', 'softgm-ai-audio'); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($paged_logs as $log) : ?>
								<?php if ($log['type'] === 'local') : ?>
									<tr>
										<td style="word-break:break-word">
											<a href="<?php echo esc_url($log['link']); ?>" target="_blank" rel="noopener noreferrer" style="font-weight:bold;text-decoration:none;color:#1e293b;font-size:12px">
												<?php echo esc_html(mb_substr($log['title'], 0, 30) . (mb_strlen($log['title']) > 30 ? '…' : '')); ?>
												<span class="dashicons dashicons-external" style="font-size:13px;width:13px;height:13px;vertical-align:middle;color:#8b5cf6"></span>
											</a>
										</td>
										<td><code style="font-size:10px;white-space:nowrap">[softgm_ai_audio id="<?php echo (int) $log['post_id']; ?>"]</code></td>
										<td><code style="font-size:11px"><?php echo esc_html($log['engine_name'] ?? $log['engine'] ?? 'edge'); ?></code></td>
										<td style="font-size:11px"><code><?php echo esc_html($log['voice']); ?></code></td>
										<td style="font-size:11px;color:#6b7280;text-align:center">—</td>
										<td style="font-size:12px;white-space:nowrap"><?php echo esc_html(number_format_i18n((int) $log['characters'])); ?></td>
										<td style="font-size:11px;color:#6b7280">—</td>
										<td style="font-size:11px;color:#6b7280;white-space:nowrap"><?php echo esc_html(SoftGM_AI_Audio_Jalali::format('Y/m/d H:i', $log['date'])); ?></td>
										<td><span style="background:#d1fae5;color:#065f46;padding:2px 6px;border-radius:100px;font-size:10px;font-weight:bold"><?php esc_html_e('موفق', 'softgm-ai-audio'); ?></span></td>
									</tr>
								<?php else : ?>
									<?php
									$is_cache         = isset($log['note']) && $log['note'] === 'cache_hit';
									$cost             = isset($log['cost_credits']) ? (float) $log['cost_credits'] : 0.0;
									$api_title        = !empty($log['post_title']) ? (string) $log['post_title'] : null;
									$api_url_lnk      = !empty($log['post_url']) ? (string) $log['post_url'] : null;
									$chars            = isset($log['characters']) ? (int) $log['characters'] : 0;
									$cfc              = isset($log['chars_from_cache']) ? (int) $log['chars_from_cache'] : 0;
									$post_id_from_url = !empty($log['post_id_resolved']) ? (int) $log['post_id_resolved'] : ($api_url_lnk ? url_to_postid($api_url_lnk) : 0);
									?>
									<tr style="<?php echo (isset($log['status']) && $log['status'] === 'failed') ? 'opacity:0.7;background:#fff5f5' : ''; ?>">
										<td style="word-break:break-word">
											<?php if ($api_title && $api_url_lnk) : ?>
												<a href="<?php echo esc_url($api_url_lnk); ?>" target="_blank" rel="noopener noreferrer" style="font-weight:bold;text-decoration:none;color:#1e293b;font-size:12px">
													<?php echo esc_html(mb_substr($api_title, 0, 30) . (mb_strlen($api_title) > 30 ? '…' : '')); ?>
													<span class="dashicons dashicons-external" style="font-size:13px;width:13px;height:13px;vertical-align:middle;color:#8b5cf6"></span>
												</a>
											<?php elseif ($api_title) : ?>
												<span style="font-weight:bold;color:#1e293b;font-size:12px"><?php echo esc_html(mb_substr($api_title, 0, 30) . (mb_strlen($api_title) > 30 ? '…' : '')); ?></span>
											<?php else : ?>
												<span style="color:#94a3b8;font-size:11px">—</span>
											<?php endif; ?>
										</td>
										<td>
											<?php if ($post_id_from_url > 0) : ?>
												<code style="font-size:10px;white-space:nowrap">[softgm_ai_audio id="<?php echo (int) $post_id_from_url; ?>"]</code>
											<?php elseif ($api_url_lnk) : ?>
												<span style="font-size:10px;color:#94a3b8" title="<?php echo esc_attr($api_url_lnk); ?>">—</span>
											<?php else : ?>
												<span style="color:#94a3b8">—</span>
											<?php endif; ?>
										</td>
										<td><code style="font-size:11px"><?php echo esc_html($log['engine_name'] ?? $log['engine'] ?? '—'); ?></code></td>
										<td style="font-size:11px"><code><?php echo esc_html($log['voice'] ?? '—'); ?></code></td>
										<td style="font-size:12px;white-space:nowrap;text-align:center">
											<?php if ($cfc > 0) : ?>
												<span style="color:#059669;font-weight:600"><?php echo esc_html(number_format_i18n($cfc)); ?></span>
											<?php else : ?>
												<span style="color:#94a3b8">—</span>
											<?php endif; ?>
										</td>
										<td style="font-size:12px;white-space:nowrap"><?php echo esc_html(number_format_i18n($chars)); ?></td>
										<td style="font-size:12px;white-space:nowrap">
											<?php if ($is_cache) : ?>
												<span style="background:#d1fae5;color:#065f46;padding:2px 5px;border-radius:4px;font-size:10px;font-weight:bold"><?php esc_html_e('رایگان (کش)', 'softgm-ai-audio'); ?></span>
											<?php else : ?>
												<span style="font-weight:600"><?php echo esc_html(SoftGM_AI_Audio_Admin::format_currency($cost)); ?></span>
											<?php endif; ?>
										</td>
										<td style="font-size:11px;color:#6b7280;white-space:nowrap"><?php echo esc_html(SoftGM_AI_Audio_Jalali::format('Y/m/d H:i', $log['created_at'] ?? '')); ?></td>
										<td>
											<?php if (isset($log['status']) && $log['status'] === 'failed') : ?>
												<span style="background:#fee2e2;color:#991b1b;padding:2px 6px;border-radius:100px;font-size:10px;font-weight:bold"><?php esc_html_e('ناموفق', 'softgm-ai-audio'); ?></span>
											<?php else : ?>
												<span style="background:#d1fae5;color:#065f46;padding:2px 6px;border-radius:100px;font-size:10px;font-weight:bold"><?php esc_html_e('موفق', 'softgm-ai-audio'); ?></span>
											<?php endif; ?>
										</td>
									</tr>
								<?php endif; ?>
							<?php endforeach; ?>
						</tbody>
					</table>

					<?php if ($total_pages > 1) : ?>
						<div style="margin-top:20px;text-align:center;">
							<?php
							$base_url = remove_query_arg('softgm_ai_audio_page');
							if ($current_page > 1) {
								echo '<a href="' . esc_url(add_query_arg('softgm_ai_audio_page', $current_page - 1, $base_url)) . '" class="button" style="margin:0 5px;">« ' . esc_html__('قبلی', 'softgm-ai-audio') . '</a>';
							}
							for ($i = 1; $i <= $total_pages; $i++) {
								if ($i === $current_page) {
									echo '<span style="display:inline-block;padding:0 10px;font-weight:bold;">' . esc_html($i) . '</span>';
								} else {
									echo '<a href="' . esc_url(add_query_arg('softgm_ai_audio_page', $i, $base_url)) . '" class="button" style="margin:0 5px;">' . esc_html($i) . '</a>';
								}
							}
							if ($current_page < $total_pages) {
								echo '<a href="' . esc_url(add_query_arg('softgm_ai_audio_page', $current_page + 1, $base_url)) . '" class="button" style="margin:0 5px;">' . esc_html__('بعدی', 'softgm-ai-audio') . ' »</a>';
							}
							?>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>

	<!-- ============================================================ TAB: REQUESTS & QUEUE ============================================================ -->
	<div id="tab-requests" class="ai-audio-tab-content">
		<?php
		$queue_requests      = !empty($queue_requests) ? $queue_requests : array();
		$system_logs         = !empty($system_logs) ? $system_logs : array();
		$total_req_count     = count($queue_requests);
		$active_req_count    = 0;
		$success_req_count   = 0;
		$attention_req_count = 0;

		foreach ($queue_requests as $qr) {
			if (in_array($qr['status'], array('queued', 'processing'), true)) {
				$active_req_count++;
			} elseif ($qr['status'] === 'completed') {
				$success_req_count++;
			} elseif (in_array($qr['status'], array('ready_server', 'failed'), true)) {
				$attention_req_count++;
			}
		}
		?>

		<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;margin-bottom:20px">
			<div>
				<h2 style="margin:0;font-size:18px;color:#1e293b;display:flex;align-items:center;gap:8px">
					<span class="dashicons dashicons-list-view" style="color:#6366f1;font-size:22px;width:22px;height:22px"></span>
					<span><?php esc_html_e('مدیریت درخواست‌ها، صف و بازیابی هوشمند', 'softgm-ai-audio'); ?></span>
				</h2>
				<p style="margin:4px 0 0;font-size:12.5px;color:#64748b"><?php esc_html_e('مشاهده وضعیت زنده تبدیل‌ها، استعلام بلادرنگ از سرور و بازیابی درخواست‌های متوقف‌شده', 'softgm-ai-audio'); ?></p>
			</div>
			<div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
				<button type="button" class="button button-primary" id="ai-sync-all-btn"
					style="background:linear-gradient(135deg,#6366f1,#4f46e5)!important;height:38px;padding:0 16px;border-radius:8px;font-weight:700;display:inline-flex;align-items:center;gap:6px;border:none!important">
					<span class="dashicons dashicons-update" style="font-size:16px;width:16px;height:16px"></span>
					<span><?php esc_html_e('همگام‌سازی کل صف با سرور', 'softgm-ai-audio'); ?></span>
				</button>
				<button type="button" class="button" id="ai-req-reload-btn"
					style="height:38px;padding:0 14px;border-radius:8px;font-weight:600;display:inline-flex;align-items:center;gap:6px">
					<span class="dashicons dashicons-image-rotate" style="font-size:16px;width:16px;height:16px"></span>
					<span><?php esc_html_e('تازه‌سازی لیست', 'softgm-ai-audio'); ?></span>
				</button>
			</div>
		</div>

		<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px;margin-bottom:22px">
			<div class="ai-audio-card" style="padding:16px 20px;border-right:4px solid #6366f1">
				<span style="font-size:11px;color:#64748b;display:block"><?php esc_html_e('کل نوشته‌های رهگیری‌شده', 'softgm-ai-audio'); ?></span>
				<strong style="font-size:22px;color:#1e293b;display:block;margin-top:2px"><?php echo esc_html(number_format_i18n($total_req_count)); ?></strong>
			</div>
			<div class="ai-audio-card" style="padding:16px 20px;border-right:4px solid #f59e0b">
				<span style="font-size:11px;color:#64748b;display:block"><?php esc_html_e('در حال پردازش / در صف', 'softgm-ai-audio'); ?></span>
				<strong style="font-size:22px;color:#d97706;display:block;margin-top:2px"><?php echo esc_html(number_format_i18n($active_req_count)); ?></strong>
			</div>
			<div class="ai-audio-card" style="padding:16px 20px;border-right:4px solid #10b981">
				<span style="font-size:11px;color:#64748b;display:block"><?php esc_html_e('تبدیل‌های تکمیل‌شده', 'softgm-ai-audio'); ?></span>
				<strong style="font-size:22px;color:#059669;display:block;margin-top:2px"><?php echo esc_html(number_format_i18n($success_req_count)); ?></strong>
			</div>
			<div class="ai-audio-card" style="padding:16px 20px;border-right:4px solid <?php echo $attention_req_count > 0 ? '#ef4444' : '#94a3b8'; ?>">
				<span style="font-size:11px;color:#64748b;display:block"><?php esc_html_e('نیازمند بازیابی یا دارای خطا', 'softgm-ai-audio'); ?></span>
				<strong style="font-size:22px;color:<?php echo $attention_req_count > 0 ? '#dc2626' : '#64748b'; ?>;display:block;margin-top:2px">
					<?php echo esc_html(number_format_i18n($attention_req_count)); ?>
				</strong>
			</div>
		</div>

		<div class="ai-audio-card" style="padding:0;overflow:hidden;margin-bottom:24px">
			<div style="padding:16px 20px;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
				<h3 style="margin:0;font-size:15px;color:#1e293b;font-weight:700"><?php esc_html_e('فهرست درخواست‌ها و وضعیت نوشته‌ها', 'softgm-ai-audio'); ?></h3>
				<input type="text" id="ai-req-filter-input" placeholder="<?php esc_attr_e('جستجو در عنوان یا شناسه...', 'softgm-ai-audio'); ?>"
					style="max-width:260px;font-size:12px;height:34px;border-radius:6px" />
			</div>
			<div style="overflow-x:auto">
				<table class="wp-list-table widefat fixed striped" id="ai-requests-table" style="border:none;border-collapse:collapse;font-size:12.5px">
					<thead>
						<tr style="background:#f8fafc">
							<th style="width:28%;padding:12px 16px;font-weight:700;color:#475569"><?php esc_html_e('نوشته', 'softgm-ai-audio'); ?></th>
							<th style="width:16%;padding:12px 12px;font-weight:700;color:#475569"><?php esc_html_e('شناسه درخواست', 'softgm-ai-audio'); ?></th>
							<th style="width:13%;padding:12px 12px;font-weight:700;color:#475569"><?php esc_html_e('موتور / صدا', 'softgm-ai-audio'); ?></th>
							<th style="width:15%;padding:12px 12px;font-weight:700;color:#475569"><?php esc_html_e('وضعیت', 'softgm-ai-audio'); ?></th>
							<th style="width:13%;padding:12px 12px;font-weight:700;color:#475569"><?php esc_html_e('آخرین به‌روزرسانی', 'softgm-ai-audio'); ?></th>
							<th style="width:15%;padding:12px 16px;font-weight:700;color:#475569;text-align:center"><?php esc_html_e('عملیات', 'softgm-ai-audio'); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if (empty($queue_requests)) : ?>
							<tr>
								<td colspan="6" style="padding:32px;text-align:center;color:#64748b"><?php esc_html_e('هنوز درخواستی ثبت نشده است.', 'softgm-ai-audio'); ?></td>
							</tr>
						<?php else : ?>
							<?php foreach ($queue_requests as $req) : ?>
								<tr class="ai-req-row" data-search="<?php echo esc_attr($req['title'] . ' ' . $req['request_id']); ?>">
									<td style="padding:12px 16px;vertical-align:middle">
										<strong style="color:#1e293b;display:block;margin-bottom:3px"><?php echo esc_html($req['title']); ?></strong>
										<div style="font-size:11px;color:#94a3b8;display:flex;gap:8px">
											<span>#<?php echo (int) $req['post_id']; ?></span>
											<?php if (!empty($req['edit_url'])) : ?>
												<a href="<?php echo esc_url($req['edit_url']); ?>" target="_blank" rel="noopener noreferrer" style="color:#6366f1;text-decoration:none"><?php esc_html_e('ویرایش نوشته ↗', 'softgm-ai-audio'); ?></a>
											<?php endif; ?>
											<?php if (!empty($req['view_url'])) : ?>
												<a href="<?php echo esc_url($req['view_url']); ?>" target="_blank" rel="noopener noreferrer" style="color:#64748b;text-decoration:none"><?php esc_html_e('مشاهده در سایت ↗', 'softgm-ai-audio'); ?></a>
											<?php endif; ?>
										</div>
										<?php if (!empty($req['last_error'])) : ?>
											<div style="margin-top:5px;font-size:11px;color:#b91c1c;background:#fef2f2;padding:4px 8px;border-radius:4px;border:1px solid #fee2e2;line-height:1.4">
												<?php echo esc_html($req['last_error']); ?>
											</div>
										<?php endif; ?>
									</td>
									<td style="padding:12px 12px;vertical-align:middle;font-family:monospace;font-size:11.5px;color:#475569">
										<?php if (!empty($req['request_id'])) : ?>
											<span title="<?php echo esc_attr($req['request_id']); ?>"><?php echo esc_html(substr($req['request_id'], 0, 10)); ?>...</span>
										<?php else : ?>
											<span style="color:#94a3b8">—</span>
										<?php endif; ?>
									</td>
									<td style="padding:12px 12px;vertical-align:middle">
										<span style="font-weight:600;color:#334155"><?php echo esc_html($req['engine']); ?></span>
										<?php if (!empty($req['voice'])) : ?>
											<span style="display:block;font-size:11px;color:#94a3b8"><?php echo esc_html($req['voice']); ?></span>
										<?php endif; ?>
									</td>
									<td style="padding:12px 12px;vertical-align:middle">
										<?php if ($req['status'] === 'ready_server') : ?>
											<span style="background:#fef3c7;color:#92400e;border:1px solid #fde68a;padding:4px 9px;border-radius:20px;font-size:11px;font-weight:700;display:inline-flex;align-items:center;gap:4px"><?php esc_html_e('آماده در سرور (نیازمند دریافت)', 'softgm-ai-audio'); ?></span>
										<?php elseif ($req['status'] === 'processing') : ?>
											<span style="background:#eff6ff;color:#1e40af;border:1px solid #bfdbfe;padding:4px 9px;border-radius:20px;font-size:11px;font-weight:700;display:inline-flex;align-items:center;gap:4px"><span class="dashicons dashicons-update ai-spin" style="font-size:13px;width:13px;height:13px"></span> <?php esc_html_e('در حال پردازش', 'softgm-ai-audio'); ?></span>
										<?php elseif ($req['status'] === 'queued') : ?>
											<span style="background:#f1f5f9;color:#475569;border:1px solid #e2e8f0;padding:4px 9px;border-radius:20px;font-size:11px;font-weight:700;display:inline-flex;align-items:center;gap:4px"><?php esc_html_e('در صف', 'softgm-ai-audio'); ?></span>
										<?php elseif ($req['status'] === 'completed') : ?>
											<span style="background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;padding:4px 9px;border-radius:20px;font-size:11px;font-weight:700;display:inline-flex;align-items:center;gap:4px"><?php esc_html_e('تکمیل شده', 'softgm-ai-audio'); ?></span>
										<?php elseif ($req['status'] === 'failed') : ?>
											<span style="background:#fef2f2;color:#991b1b;border:1px solid #fecaca;padding:4px 9px;border-radius:20px;font-size:11px;font-weight:700;display:inline-flex;align-items:center;gap:4px"><?php esc_html_e('خطا', 'softgm-ai-audio'); ?></span>
										<?php else : ?>
											<span style="color:#94a3b8;font-size:11px">—</span>
										<?php endif; ?>
									</td>
									<td style="padding:12px 12px;vertical-align:middle;font-size:11px;color:#64748b">
										<?php echo esc_html(SoftGM_AI_Audio_Jalali::format('Y/m/d H:i', $req['updated_at'])); ?>
									</td>
									<td style="padding:12px 16px;vertical-align:middle;text-align:center">
										<div style="display:flex;gap:6px;justify-content:center;flex-wrap:wrap">
											<?php if (in_array($req['status'], array('ready_server', 'processing', 'queued'), true)) : ?>
												<button type="button" class="button button-small ai-sync-single-post-btn" data-post-id="<?php echo (int) $req['post_id']; ?>"
													style="background:#6366f1!important;color:#fff!important;border:none!important;font-weight:700;border-radius:6px;padding:2px 10px">
													<span class="dashicons dashicons-update" style="font-size:12px;width:12px;height:12px;vertical-align:middle"></span> <?php esc_html_e('استعلام و بازیابی', 'softgm-ai-audio'); ?>
												</button>
												<button type="button" class="button button-small ai-reset-single-post-btn" data-post-id="<?php echo (int) $req['post_id']; ?>"
													style="color:#dc2626;border-color:#fca5a5;border-radius:6px" title="<?php esc_attr_e('باز کردن قفل و پاکسازی وضعیت گیرکرده', 'softgm-ai-audio'); ?>">
													<span class="dashicons dashicons-unlock" style="font-size:12px;width:12px;height:12px;vertical-align:middle"></span> <?php esc_html_e('ریست', 'softgm-ai-audio'); ?>
												</button>
											<?php elseif ($req['status'] === 'failed') : ?>
												<button type="button" class="button button-small ai-reset-single-post-btn" data-post-id="<?php echo (int) $req['post_id']; ?>"
													style="color:#dc2626;border-color:#fca5a5;border-radius:6px"><?php esc_html_e('ریست وضعیت', 'softgm-ai-audio'); ?></button>
											<?php elseif ($req['status'] === 'completed' && !empty($req['audio_file_url'])) : ?>
												<a href="<?php echo esc_url($req['audio_file_url']); ?>" target="_blank" rel="noopener noreferrer" class="button button-small" style="border-radius:6px">
													<span class="dashicons dashicons-controls-play" style="font-size:12px;width:12px;height:12px;vertical-align:middle"></span> <?php esc_html_e('پخش', 'softgm-ai-audio'); ?>
												</a>
											<?php endif; ?>
											<button type="button" class="button button-small ai-show-post-logs-btn" data-post-id="<?php echo (int) $req['post_id']; ?>" title="<?php esc_attr_e('مشاهده تاریخچه و لاگ‌ها', 'softgm-ai-audio'); ?>" style="border-radius:6px">
												<?php esc_html_e('لاگ‌ها', 'softgm-ai-audio'); ?>
											</button>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div class="ai-audio-card" style="padding:22px">
			<div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #f1f5f9;padding-bottom:12px;margin-bottom:16px;flex-wrap:wrap;gap:10px">
				<h3 style="margin:0;font-size:15px;color:#1e293b;display:flex;align-items:center;gap:6px">
					<span class="dashicons dashicons-editor-code" style="color:#6366f1"></span>
					<span><?php esc_html_e('لاگ رویدادهای زنده سیستم', 'softgm-ai-audio'); ?></span>
				</h3>
				<div>
					<button type="button" class="button button-small" id="ai-clear-system-logs-btn" style="color:#dc2626;border-color:#fca5a5">
						<span class="dashicons dashicons-trash" style="font-size:12px;width:12px;height:12px;vertical-align:middle"></span>
						<?php esc_html_e('پاکسازی لاگ‌های عمومی', 'softgm-ai-audio'); ?>
					</button>
				</div>
			</div>
			<?php if (empty($system_logs)) : ?>
				<p style="font-size:12px;color:#94a3b8;margin:10px 0"><?php esc_html_e('هنوز رویدادی در لاگ سیستم ثبت نشده است.', 'softgm-ai-audio'); ?></p>
			<?php else : ?>
				<div style="max-height:360px;overflow-y:auto;background:#0f172a;border-radius:10px;padding:14px;font-family:monospace;direction:ltr;text-align:left">
					<?php
					foreach ($system_logs as $sl) :
						$log_color = '#94a3b8';
						if (($sl['type'] ?? '') === 'success') {
							$log_color = '#34d399';
						} elseif (($sl['type'] ?? '') === 'error') {
							$log_color = '#f87171';
						} elseif (($sl['type'] ?? '') === 'warning') {
							$log_color = '#fbbf24';
						}
					?>
						<div style="font-size:11.5px;color:<?php echo esc_attr($log_color); ?>;margin-bottom:6px;line-height:1.5;border-bottom:1px solid #1e293b;padding-bottom:4px">
							<span style="color:#64748b">[<?php echo esc_html(SoftGM_AI_Audio_Jalali::format('Y/m/d H:i:s', $sl['time'] ?? '')); ?>]</span>
							<strong style="text-transform:uppercase">[<?php echo esc_html($sl['type'] ?? 'info'); ?>]</strong>
							<?php if (!empty($sl['post_id'])) : ?>
								<span style="color:#818cf8">[Post #<?php echo (int) $sl['post_id']; ?>: <?php echo esc_html($sl['post_title'] ?? ''); ?>]</span>
							<?php endif; ?>
							<span><?php echo esc_html($sl['message'] ?? ''); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<!-- Post Logs Modal Container -->
	<div id="ai-logs-modal" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.6);z-index:99999;align-items:center;justify-content:center;padding:20px">
		<div style="background:#fff;border-radius:12px;max-width:650px;width:100%;max-height:85vh;display:flex;flex-direction:column;box-shadow:0 20px 40px rgba(0,0,0,0.3);overflow:hidden;direction:rtl">
			<div style="padding:16px 22px;border-bottom:1px solid #e2e8f0;display:flex;justify-content:space-between;align-items:center;background:#f8fafc">
				<h3 id="ai-modal-post-title" style="margin:0;font-size:15px;color:#1e293b"><?php esc_html_e('تاریخچه و لاگ‌های نوشته', 'softgm-ai-audio'); ?></h3>
				<button type="button" class="button" id="ai-close-logs-modal-btn" style="border-radius:6px"><?php esc_html_e('بستن ✕', 'softgm-ai-audio'); ?></button>
			</div>
			<div id="ai-modal-logs-body" style="padding:20px;overflow-y:auto;max-height:60vh;font-size:12.5px">
				<div style="text-align:center;padding:20px;color:#64748b"><?php esc_html_e('در حال بارگذاری لاگ‌ها...', 'softgm-ai-audio'); ?></div>
			</div>
		</div>
	</div>

	<!-- ============================================================ TAB: PLAYER APPEARANCE ============================================================ -->
	<div id="tab-player" class="ai-audio-tab-content">
		<?php
		$pl_layout         = get_option('softgm_ai_audio_player_layout', 'floating_card');
		$pl_bar_pos        = get_option('softgm_ai_audio_player_bar_position', 'bottom');
		$pl_dark_mode      = get_option('softgm_ai_audio_player_dark_mode', 'auto');
		$pl_position       = get_option('softgm_ai_audio_player_position', 'bottom-left');
		$pl_accent         = get_option('softgm_ai_audio_player_accent_color', '#4f46e5');
		$pl_hl_color       = get_option('softgm_ai_audio_player_hl_default_color', 'indigo');
		$pl_show_cta       = get_option('softgm_ai_audio_player_show_cta', '1');
		$pl_show_brand     = get_option('softgm_ai_audio_player_show_brand', '0');
		$pl_ripple         = get_option('softgm_ai_audio_player_ripple_enabled', '1');
		$pl_intro_wave     = get_option('softgm_ai_audio_player_intro_wave', '1');
		$pl_fab_label      = get_option('softgm_ai_audio_player_fab_label', 'شنیدن متن');
		$pl_radius         = get_option('softgm_ai_audio_player_border_radius', '18');
		$pl_shadow         = get_option('softgm_ai_audio_player_shadow_intensity', 'medium');
		$badge_enabled     = get_option('softgm_ai_audio_archive_badge_enabled', '1');
		$badge_in_single   = get_option('softgm_ai_audio_badge_show_in_single', $badge_enabled);
		$badge_in_archives = get_option('softgm_ai_audio_badge_show_in_archives', $badge_enabled);
		$badge_in_sidebar  = get_option('softgm_ai_audio_badge_show_in_sidebar', $badge_enabled);
		$badge_text        = get_option('softgm_ai_audio_archive_badge_text', 'نسخه صوتی');
		$badge_pos         = get_option('softgm_ai_audio_archive_badge_position', 'top-right');
		$badge_sync        = get_option('softgm_ai_audio_archive_badge_sync_color', '1');
		$badge_color       = get_option('softgm_ai_audio_archive_badge_custom_color', '');
		$badge_title       = get_option('softgm_ai_audio_archive_badge_show_on_title', '0');

		$toggles = array(
			'softgm_ai_audio_player_ripple_enabled' => array(
				'val'   => ($pl_ripple === '1'),
				'label' => 'انیمیشن موج (ripple) دور دکمه شناور',
				'desc'  => 'موج‌های اطراف دکمه بعد از لود صدا نمایش داده می‌شوند',
			),
			'softgm_ai_audio_player_intro_wave'     => array(
				'val'   => ($pl_intro_wave === '1'),
				'label' => 'انیمیشن معرفی هنگام لود صفحه',
				'desc'  => 'یک بار موج کامل هنگام بارگذاری صفحه نمایش می‌دهد',
			),
			'softgm_ai_audio_player_show_cta'       => array(
				'val'   => ($pl_show_cta === '1'),
				'label' => 'نمایش بنر دعوت «این مقاله نسخه صوتی دارد»',
				'desc'  => 'تشویق کاربر برای شروع پخش',
			),
			'softgm_ai_audio_player_show_brand'     => array(
				'val'   => ($pl_show_brand === '1'),
				'label' => 'نمایش لینک معرفی «صدا توسط سافت جی‌ام» (اختیاری)',
				'desc'  => 'به‌صورت پیش‌فرض خاموش است؛ در صورت تمایل به حمایت از توسعه‌دهنده فعال کنید',
			),
		);
		?>
		<form method="post" action="options.php">
			<?php settings_fields('softgm_ai_audio_player_option_group'); ?>
			<input type="hidden" name="_wp_http_referer" value="<?php echo esc_url(add_query_arg('tab', 'player', remove_query_arg('settings-updated'))); ?>" />
			<div style="display:grid;grid-template-columns:1.4fr 1fr;gap:24px">
				<div style="display:flex;flex-direction:column;gap:20px">

					<div class="ai-audio-card" style="padding:24px">
						<h3 style="margin-top:0;font-size:15px;border-bottom:1px solid #f1f5f9;padding-bottom:10px;color:#1f2937">
							<span class="dashicons dashicons-layout" style="margin-left:6px;vertical-align:middle;color:#6366f1"></span>
							<?php esc_html_e('طرح و مدل پلیر (Player Layout)', 'softgm-ai-audio'); ?>
						</h3>
						<div style="display:grid;grid-template-columns:1fr;gap:12px;margin-top:12px">
							<label style="display:flex;align-items:flex-start;gap:12px;background:#f8fafc;border:2px solid <?php echo $pl_layout === 'floating_card' ? '#8b5cf6' : '#e2e8f0'; ?>;border-radius:12px;padding:14px;cursor:pointer;transition:all .2s">
								<input type="radio" name="softgm_ai_audio_player_layout" value="floating_card" <?php checked($pl_layout, 'floating_card'); ?> style="margin-top:3px;accent-color:#8b5cf6">
								<div>
									<strong style="font-size:13px;color:#1e293b;display:block"><?php esc_html_e('کارت شناور هوشمند (Floating Card - پیش‌فرض)', 'softgm-ai-audio'); ?></strong>
									<span style="font-size:11.5px;color:#64748b;line-height:1.6;display:block;margin-top:3px"><?php esc_html_e('دکمه گرد شناور (FAB) که با کلیک به کادر کنترل‌های کامل باز می‌شود.', 'softgm-ai-audio'); ?></span>
								</div>
							</label>
							<label style="display:flex;align-items:flex-start;gap:12px;background:#f8fafc;border:2px solid <?php echo $pl_layout === 'sticky_bar' ? '#8b5cf6' : '#e2e8f0'; ?>;border-radius:12px;padding:14px;cursor:pointer;transition:all .2s">
								<input type="radio" name="softgm_ai_audio_player_layout" value="sticky_bar" <?php checked($pl_layout, 'sticky_bar'); ?> style="margin-top:3px;accent-color:#8b5cf6">
								<div>
									<strong style="font-size:13px;color:#1e293b;display:block"><?php esc_html_e('نوار افقی چسبان (Sticky Bar)', 'softgm-ai-audio'); ?></strong>
									<span style="font-size:11.5px;color:#64748b;line-height:1.6;display:block;margin-top:3px"><?php esc_html_e('پلیر نواری با عرض کامل در پایین یا بالای صفحه.', 'softgm-ai-audio'); ?></span>
								</div>
							</label>
							<label style="display:flex;align-items:flex-start;gap:12px;background:#f8fafc;border:2px solid <?php echo $pl_layout === 'floating_pill' ? '#8b5cf6' : '#e2e8f0'; ?>;border-radius:12px;padding:14px;cursor:pointer;transition:all .2s">
								<input type="radio" name="softgm_ai_audio_player_layout" value="floating_pill" <?php checked($pl_layout, 'floating_pill'); ?> style="margin-top:3px;accent-color:#8b5cf6">
								<div>
									<strong style="font-size:13px;color:#1e293b;display:block"><?php esc_html_e('کپسول شناور افقی (Compact Floating Pill)', 'softgm-ai-audio'); ?></strong>
									<span style="font-size:11.5px;color:#64748b;line-height:1.6;display:block;margin-top:3px"><?php esc_html_e('پلیر فشرده و مدرن با حداقل اشغال فضای صفحه.', 'softgm-ai-audio'); ?></span>
								</div>
							</label>
						</div>

						<div id="aap-bar-position-wrap" style="margin-top:16px;padding-top:14px;border-top:1px dashed #cbd5e1;display:<?php echo $pl_layout === 'sticky_bar' ? 'block' : 'none'; ?>">
							<label style="font-size:12.5px;font-weight:600;display:block;margin-bottom:8px;color:#374151"><?php esc_html_e('موقعیت نوار چسبان روی صفحه:', 'softgm-ai-audio'); ?></label>
							<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
								<label style="display:flex;align-items:center;gap:8px;background:#fff;border:1.5px solid <?php echo $pl_bar_pos === 'bottom' ? '#8b5cf6' : '#e2e8f0'; ?>;border-radius:8px;padding:8px 12px;cursor:pointer;font-size:12px;font-weight:600;color:#374151">
									<input type="radio" name="softgm_ai_audio_player_bar_position" value="bottom" <?php checked($pl_bar_pos, 'bottom'); ?> style="accent-color:#8b5cf6">
									<?php esc_html_e('چسبان پایین صفحه (پیش‌فرض)', 'softgm-ai-audio'); ?>
								</label>
								<label style="display:flex;align-items:center;gap:8px;background:#fff;border:1.5px solid <?php echo $pl_bar_pos === 'top' ? '#8b5cf6' : '#e2e8f0'; ?>;border-radius:8px;padding:8px 12px;cursor:pointer;font-size:12px;font-weight:600;color:#374151">
									<input type="radio" name="softgm_ai_audio_player_bar_position" value="top" <?php checked($pl_bar_pos, 'top'); ?> style="accent-color:#8b5cf6">
									<?php esc_html_e('چسبان بالای صفحه', 'softgm-ai-audio'); ?>
								</label>
							</div>
						</div>
					</div>

					<div class="ai-audio-card" style="padding:24px">
						<h3 style="margin-top:0;font-size:15px;border-bottom:1px solid #f1f5f9;padding-bottom:10px;color:#1f2937">
							<span class="dashicons dashicons-visibility" style="margin-left:6px;vertical-align:middle;color:#6366f1"></span>
							<?php esc_html_e('حالت شب / تم دارک پلیر', 'softgm-ai-audio'); ?>
						</h3>
						<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px;margin-top:14px">
							<?php
							foreach (
								array(
									'auto'  => array('label' => 'هوشمند / خودکار', 'desc' => 'سازگار با تم سایت و سیستم'),
									'dark'  => array('label' => 'همیشه تیره (Dark)', 'desc' => 'دارک‌مود همیشگی'),
									'light' => array('label' => 'همیشه روشن (Light)', 'desc' => 'لایت‌مود همیشگی'),
								) as $tm_val => $tm_info
							) :
							?>
								<label style="display:flex;flex-direction:column;gap:4px;background:#f8fafc;border:2px solid <?php echo $pl_dark_mode === $tm_val ? '#8b5cf6' : '#e2e8f0'; ?>;border-radius:10px;padding:10px 12px;cursor:pointer;transition:all .2s">
									<div style="display:flex;align-items:center;gap:6px">
										<input type="radio" name="softgm_ai_audio_player_dark_mode" value="<?php echo esc_attr($tm_val); ?>" <?php checked($pl_dark_mode, $tm_val); ?> style="accent-color:#8b5cf6">
										<strong style="font-size:12px;color:#1e293b"><?php echo esc_html($tm_info['label']); ?></strong>
									</div>
									<span style="font-size:10.5px;color:#64748b;padding-right:20px"><?php echo esc_html($tm_info['desc']); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
					</div>

					<div class="ai-audio-card" id="aap-card-position-box" style="padding:24px;display:<?php echo $pl_layout === 'sticky_bar' ? 'none' : 'block'; ?>">
						<h3 style="margin-top:0;font-size:15px;border-bottom:1px solid #f1f5f9;padding-bottom:10px;color:#1f2937"><span class="dashicons dashicons-location-alt" style="margin-left:6px;vertical-align:middle;color:#6366f1"></span> <?php esc_html_e('موقعیت پلیر شناور', 'softgm-ai-audio'); ?></h3>
						<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:14px">
							<?php
							foreach (
								array(
									'bottom-left'  => 'پایین چپ (پیش‌فرض)',
									'bottom-right' => 'پایین راست',
									'top-left'     => 'بالا چپ',
									'top-right'    => 'بالا راست',
								) as $val => $label
							) :
							?>
								<label style="display:flex;align-items:center;gap:8px;background:#f8fafc;border:2px solid <?php echo $pl_position === $val ? '#8b5cf6' : '#e2e8f0'; ?>;border-radius:10px;padding:10px 14px;cursor:pointer;font-size:12px;font-weight:600;color:<?php echo $pl_position === $val ? '#5b21b6' : '#374151'; ?>;transition:all .2s">
									<input type="radio" name="softgm_ai_audio_player_position" value="<?php echo esc_attr($val); ?>" <?php checked($pl_position, $val); ?> style="accent-color:#8b5cf6">
									<?php echo esc_html($label); ?>
								</label>
							<?php endforeach; ?>
						</div>
					</div>

					<div class="ai-audio-card" style="padding:24px">
						<h3 style="margin-top:0;font-size:15px;border-bottom:1px solid #f1f5f9;padding-bottom:10px;color:#1f2937">
							<span class="dashicons dashicons-art" style="margin-left:6px;vertical-align:middle;color:#6366f1"></span>
							<?php esc_html_e('تم و رنگ‌بندی یکپارچه پلیر و هایلایت کلمات', 'softgm-ai-audio'); ?>
						</h3>
						<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px;margin:14px 0 16px">
							<?php
							$theme_palettes = array(
								'indigo'  => array('label' => 'ایندیگو (نیلی)', 'hex' => '#6366f1', 'bg' => 'rgba(99,102,241,0.24)'),
								'amber'   => array('label' => 'طلایی / کهربایی', 'hex' => '#f59e0b', 'bg' => 'rgba(245,158,11,0.32)'),
								'emerald' => array('label' => 'زمردی (سبز)', 'hex' => '#10b981', 'bg' => 'rgba(16,185,129,0.26)'),
								'rose'    => array('label' => 'سرخ / رز', 'hex' => '#f43f5e', 'bg' => 'rgba(244,63,94,0.25)'),
								'sky'     => array('label' => 'آبی آسمانی', 'hex' => '#0ea5e9', 'bg' => 'rgba(14,165,233,0.26)'),
								'purple'  => array('label' => 'بنفش رویال', 'hex' => '#8b5cf6', 'bg' => 'rgba(139,92,246,0.24)'),
							);
							foreach ($theme_palettes as $key => $info) :
								$is_active = ($pl_hl_color === $key);
							?>
								<label style="display:flex;align-items:center;gap:8px;background:#f8fafc;border:2px solid <?php echo esc_attr($is_active ? $info['hex'] : '#e2e8f0'); ?>;border-radius:10px;padding:10px 12px;cursor:pointer;transition:all .2s" class="ai-audio-theme-card">
									<input type="radio" name="softgm_ai_audio_player_hl_default_color" value="<?php echo esc_attr($key); ?>" <?php checked($pl_hl_color, $key); ?>
										data-hex="<?php echo esc_attr($info['hex']); ?>"
										style="accent-color:<?php echo esc_attr($info['hex']); ?>">
									<span style="width:20px;height:20px;border-radius:50%;background:<?php echo esc_attr($info['hex']); ?>;display:inline-block;flex-shrink:0;box-shadow:0 2px 6px <?php echo esc_attr($info['bg']); ?>"></span>
									<span style="font-size:12px;font-weight:700;color:#1e293b"><?php echo esc_html($info['label']); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
						<div style="background:#f1f5f9;border-radius:10px;padding:12px 16px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
							<div style="display:flex;align-items:center;gap:12px">
								<input type="color" name="softgm_ai_audio_player_accent_color" id="ai_audio_player_accent_color" value="<?php echo esc_attr($pl_accent); ?>"
									style="width:44px;height:44px;border:none;border-radius:8px;cursor:pointer;padding:2px;background:transparent" />
								<div>
									<strong style="font-size:12.5px;color:#1e293b;display:block"><?php esc_html_e('کد رنگ سفارشی', 'softgm-ai-audio'); ?></strong>
									<span style="font-size:11px;color:#64748b"><?php esc_html_e('تغییر همزمان رنگ پلیر و رنگ هایلایت', 'softgm-ai-audio'); ?></span>
								</div>
							</div>
							<span style="font-size:12px;color:#475569;font-family:monospace;font-weight:600" id="aap-hex-code"><?php echo esc_html($pl_accent); ?></span>
						</div>
					</div>

					<div class="ai-audio-card" style="padding:24px">
						<h3 style="margin-top:0;font-size:15px;border-bottom:1px solid #f1f5f9;padding-bottom:10px;color:#1f2937"><span class="dashicons dashicons-format-chat" style="margin-left:6px;vertical-align:middle;color:#6366f1"></span> <?php esc_html_e('متن نشان روی دکمه', 'softgm-ai-audio'); ?></h3>
						<input type="text" name="softgm_ai_audio_player_fab_label" value="<?php echo esc_attr($pl_fab_label); ?>" placeholder="شنیدن متن" style="max-width:300px;margin-top:10px" />
					</div>

					<div class="ai-audio-card" style="padding:24px">
						<h3 style="margin-top:0;font-size:15px;border-bottom:1px solid #f1f5f9;padding-bottom:10px;color:#1f2937"><span class="dashicons dashicons-forms" style="margin-left:6px;vertical-align:middle;color:#6366f1"></span> <?php esc_html_e('شکل و سایه', 'softgm-ai-audio'); ?></h3>
						<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:14px">
							<div>
								<label style="font-size:12px;font-weight:600;display:block;margin-bottom:6px;color:#374151"><?php esc_html_e('گردی گوشه‌ها (px)', 'softgm-ai-audio'); ?></label>
								<input type="range" name="softgm_ai_audio_player_border_radius" min="0" max="28" step="2"
									value="<?php echo esc_attr($pl_radius); ?>" style="width:100%;accent-color:#8b5cf6" />
								<span style="font-size:11px;color:#94a3b8"><?php esc_html_e('مقدار:', 'softgm-ai-audio'); ?> <strong id="aap-radius-preview"><?php echo esc_html($pl_radius); ?></strong>px</span>
							</div>
							<div>
								<label style="font-size:12px;font-weight:600;display:block;margin-bottom:6px;color:#374151"><?php esc_html_e('شدت سایه', 'softgm-ai-audio'); ?></label>
								<select name="softgm_ai_audio_player_shadow_intensity" style="width:100%">
									<option value="none" <?php selected($pl_shadow, 'none'); ?>><?php esc_html_e('بدون سایه', 'softgm-ai-audio'); ?></option>
									<option value="light" <?php selected($pl_shadow, 'light'); ?>><?php esc_html_e('سبک', 'softgm-ai-audio'); ?></option>
									<option value="medium" <?php selected($pl_shadow, 'medium'); ?>><?php esc_html_e('متوسط (پیش‌فرض)', 'softgm-ai-audio'); ?></option>
									<option value="heavy" <?php selected($pl_shadow, 'heavy'); ?>><?php esc_html_e('قوی', 'softgm-ai-audio'); ?></option>
								</select>
							</div>
						</div>
					</div>

					<div class="ai-audio-card" style="padding:24px">
						<div style="display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #f1f5f9;padding-bottom:12px;margin-bottom:16px">
							<h3 style="margin:0;font-size:15px;color:#1f2937">
								<span class="dashicons dashicons-tag" style="margin-left:6px;vertical-align:middle;color:#6366f1"></span>
								<?php esc_html_e('تنظیمات نشان صوتی (Audio Badge)', 'softgm-ai-audio'); ?>
							</h3>
							<label class="aap-toggle-switch">
								<input type="hidden" name="softgm_ai_audio_archive_badge_enabled" value="0">
								<input type="checkbox" name="softgm_ai_audio_archive_badge_enabled" id="ai_audio_archive_badge_enabled" value="1" <?php checked($badge_enabled, '1'); ?>>
								<span class="aap-toggle-track"></span>
								<span class="aap-toggle-thumb"></span>
							</label>
						</div>

						<div id="aap-badge-suboptions-wrap" style="transition:opacity .25s;<?php echo $badge_enabled !== '1' ? 'opacity:0.7;' : ''; ?>">
							<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:14px;margin-bottom:16px">
								<div style="display:grid;grid-template-columns:1fr;gap:10px">
									<label class="aap-check-row">
										<input type="hidden" name="softgm_ai_audio_badge_show_in_archives" value="0">
										<input type="checkbox" name="softgm_ai_audio_badge_show_in_archives" value="1" <?php checked($badge_in_archives, '1'); ?>>
										<span class="aap-check-info">
											<strong><?php esc_html_e('صفحات آرشیو، دسته‌بندی و وبلاگ', 'softgm-ai-audio'); ?></strong>
											<span><?php esc_html_e('نمایش روی تصویر یا کارت نوشته در لیست مقالات', 'softgm-ai-audio'); ?></span>
										</span>
										<span class="aap-sw" aria-hidden="true"><span class="aap-toggle-track"></span><span class="aap-toggle-thumb"></span></span>
									</label>
									<label class="aap-check-row">
										<input type="hidden" name="softgm_ai_audio_badge_show_in_single" value="0">
										<input type="checkbox" name="softgm_ai_audio_badge_show_in_single" value="1" <?php checked($badge_in_single, '1'); ?>>
										<span class="aap-check-info">
											<strong><?php esc_html_e('داخل صفحه تکی مقاله (Single Post)', 'softgm-ai-audio'); ?></strong>
											<span><?php esc_html_e('نمایش بالاتر از تیتر اصلی', 'softgm-ai-audio'); ?></span>
										</span>
										<span class="aap-sw" aria-hidden="true"><span class="aap-toggle-track"></span><span class="aap-toggle-thumb"></span></span>
									</label>
									<label class="aap-check-row">
										<input type="hidden" name="softgm_ai_audio_badge_show_in_sidebar" value="0">
										<input type="checkbox" name="softgm_ai_audio_badge_show_in_sidebar" value="1" <?php checked($badge_in_sidebar, '1'); ?>>
										<span class="aap-check-info">
											<strong><?php esc_html_e('سایدبار و ابزارک‌ها', 'softgm-ai-audio'); ?></strong>
											<span><?php esc_html_e('نمایش با قالب فشرده سازگار با بندانگشتی‌ها', 'softgm-ai-audio'); ?></span>
										</span>
										<span class="aap-sw" aria-hidden="true"><span class="aap-toggle-track"></span><span class="aap-toggle-thumb"></span></span>
									</label>
								</div>
							</div>

							<div style="margin-bottom:16px">
								<label style="font-size:12.5px;font-weight:600;display:block;margin-bottom:6px;color:#374151"><?php esc_html_e('متن نشان صوتی', 'softgm-ai-audio'); ?></label>
								<input type="text" name="softgm_ai_audio_archive_badge_text" id="ai_audio_archive_badge_text"
									value="<?php echo esc_attr($badge_text); ?>" placeholder="نسخه صوتی" style="max-width:320px;width:100%" />
							</div>

							<div style="margin-bottom:16px">
								<label style="font-size:12.5px;font-weight:600;display:block;margin-bottom:8px;color:#374151"><?php esc_html_e('موقعیت گوشه کادر مقاله', 'softgm-ai-audio'); ?></label>
								<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
									<?php
									foreach (
										array(
											'top-right'    => 'گوشه بالا راست (پیش‌فرض)',
											'top-left'     => 'گوشه بالا چپ',
											'bottom-right' => 'گوشه پایین راست',
											'bottom-left'  => 'گوشه پایین چپ',
										) as $pos_key => $pos_name
									) :
									?>
										<label style="display:flex;align-items:center;gap:8px;background:#f8fafc;border:1.5px solid <?php echo $badge_pos === $pos_key ? '#8b5cf6' : '#e2e8f0'; ?>;border-radius:8px;padding:8px 12px;cursor:pointer;font-size:12px;font-weight:600;color:#374151;transition:all .2s">
											<input type="radio" name="softgm_ai_audio_archive_badge_position" value="<?php echo esc_attr($pos_key); ?>" <?php checked($badge_pos, $pos_key); ?> style="accent-color:#8b5cf6">
											<?php echo esc_html($pos_name); ?>
										</label>
									<?php endforeach; ?>
								</div>
							</div>

							<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:14px;margin-bottom:16px">
								<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px">
									<div>
										<strong style="font-size:12.5px;color:#1e293b;display:block"><?php esc_html_e('هماهنگ‌سازی خودکار رنگ با پلیر', 'softgm-ai-audio'); ?></strong>
										<span style="font-size:11px;color:#64748b"><?php esc_html_e('رنگ نشان با رنگ تم انتخابی پلیر همگام می‌شود.', 'softgm-ai-audio'); ?></span>
									</div>
									<label class="aap-toggle-switch">
										<input type="hidden" name="softgm_ai_audio_archive_badge_sync_color" value="0">
										<input type="checkbox" name="softgm_ai_audio_archive_badge_sync_color" value="1" <?php checked($badge_sync, '1'); ?>>
										<span class="aap-toggle-track"></span>
										<span class="aap-toggle-thumb"></span>
									</label>
								</div>
								<div id="aap-badge-custom-color-wrap" style="display:<?php echo $badge_sync === '1' ? 'none' : 'flex'; ?>;align-items:center;gap:12px;margin-top:10px;padding-top:10px;border-top:1px dashed #cbd5e1">
									<input type="color" name="softgm_ai_audio_archive_badge_custom_color" id="ai_audio_archive_badge_custom_color"
										value="<?php echo esc_attr($badge_color ? $badge_color : $pl_accent); ?>"
										style="width:38px;height:38px;border:none;border-radius:6px;cursor:pointer;padding:2px;background:transparent" />
									<div>
										<span style="font-size:12px;font-weight:600;color:#334155;display:block"><?php esc_html_e('رنگ اختصاصی نشان', 'softgm-ai-audio'); ?></span>
									</div>
								</div>
							</div>

							<div style="margin-bottom:16px">
								<label class="aap-check-row">
									<input type="hidden" name="softgm_ai_audio_archive_badge_show_on_title" value="0">
									<input type="checkbox" name="softgm_ai_audio_archive_badge_show_on_title" value="1" <?php checked($badge_title, '1'); ?>>
									<span class="aap-check-info">
										<strong><?php esc_html_e('نمایش کنار عنوان مقاله', 'softgm-ai-audio'); ?></strong>
										<span><?php esc_html_e('در صورتی که نوشته تصویر شاخص نداشته باشد', 'softgm-ai-audio'); ?></span>
									</span>
									<span class="aap-sw" aria-hidden="true"><span class="aap-toggle-track"></span><span class="aap-toggle-thumb"></span></span>
								</label>
							</div>
						</div>

						<div style="background:#f1f5f9;border:1px dashed #cbd5e1;border-radius:12px;padding:16px;text-align:center">
							<div style="max-width:240px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 14px rgba(0,0,0,0.06);border:1px solid #e2e8f0;text-align:right">
								<div style="position:relative;height:110px;background:linear-gradient(135deg,#e2e8f0,#cbd5e1);display:flex;align-items:center;justify-content:center">
									<span class="dashicons dashicons-format-image" style="font-size:32px;width:32px;height:32px;color:#94a3b8"></span>
									<div id="aap-archive-badge-mock" style="position:absolute;z-index:5;display:inline-flex;align-items:center;gap:5px;padding:4px 9px;border-radius:9999px;font-size:11px;font-weight:700;color:#fff;background:<?php echo esc_attr(($badge_sync === '1' || empty($badge_color)) ? $pl_accent : $badge_color); ?>;box-shadow:0 4px 12px rgba(0,0,0,0.18);transition:all .2s;<?php echo esc_attr((strpos($badge_pos, 'top') !== false ? 'top:10px;' : 'bottom:10px;') . (strpos($badge_pos, 'right') !== false ? 'right:10px;' : 'left:10px;')); ?>">
										<span id="aap-badge-mock-text"><?php echo esc_html($badge_text); ?></span>
									</div>
								</div>
								<div style="padding:10px 12px">
									<div style="height:10px;background:#e2e8f0;border-radius:4px;width:80%;margin-bottom:6px"></div>
									<div style="height:7px;background:#f1f5f9;border-radius:4px;width:60%"></div>
								</div>
							</div>
						</div>

						<div style="margin-top:14px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:10px 12px;font-size:11.5px;color:#1e40af;line-height:1.6">
							<strong><?php esc_html_e('نکته:', 'softgm-ai-audio'); ?></strong> <?php esc_html_e('برای قرار دادن نشان در ویجت‌ها یا قالب می‌توانید از شورت‌کد', 'softgm-ai-audio'); ?> <code>[softgm_ai_audio_badge]</code> <?php esc_html_e('یا تابع PHP', 'softgm-ai-audio'); ?> <code>softgm_ai_audio_badge()</code> <?php esc_html_e('استفاده نمایید.', 'softgm-ai-audio'); ?>
						</div>
					</div>
				</div>

				<!-- Right column -->
				<div style="display:flex;flex-direction:column;gap:20px">
					<div class="ai-audio-card" style="padding:24px">
						<h3 style="margin-top:0;font-size:15px;border-bottom:1px solid #f1f5f9;padding-bottom:10px;color:#1f2937"><span class="dashicons dashicons-admin-settings" style="margin-left:6px;vertical-align:middle;color:#6366f1"></span> <?php esc_html_e('گزینه‌های نمایش', 'softgm-ai-audio'); ?></h3>
						<div style="display:flex;flex-direction:column;gap:14px;margin-top:14px">
							<?php foreach ($toggles as $opt_name => $opt) : ?>
								<div class="aap-toggle-wrap">
									<div class="aap-toggle-info">
										<strong><?php echo esc_html($opt['label']); ?></strong>
										<span><?php echo esc_html($opt['desc']); ?></span>
									</div>
									<label class="aap-toggle-switch">
										<input type="hidden" name="<?php echo esc_attr($opt_name); ?>" value="0">
										<input type="checkbox" name="<?php echo esc_attr($opt_name); ?>" value="1" <?php checked($opt['val'], true); ?>>
										<span class="aap-toggle-track"></span>
										<span class="aap-toggle-thumb"></span>
									</label>
								</div>
							<?php endforeach; ?>
						</div>
					</div>

					<div class="ai-audio-card" style="padding:24px">
						<h3 style="margin-top:0;font-size:15px;border-bottom:1px solid #f1f5f9;padding-bottom:10px;color:#1f2937"><span class="dashicons dashicons-visibility" style="margin-left:6px;vertical-align:middle;color:#6366f1"></span> <?php esc_html_e('پیش‌نمایش زنده', 'softgm-ai-audio'); ?></h3>
						<div id="aap-preview-scene" style="background:#f1f5f9;border-radius:14px;padding:20px;position:relative;min-height:120px;overflow:hidden;margin-top:12px">
							<div id="aap-preview-pos-indicator" style="position:absolute;font-size:10px;color:#94a3b8;top:8px;right:10px">
								<span class="dashicons dashicons-location-alt" style="font-size:13px;width:13px;height:13px;vertical-align:middle;color:#6366f1"></span>
								<span id="aap-pos-label-text"><?php echo esc_html($pl_position); ?></span>
							</div>
							<?php
							$pos_parts = explode('-', $pl_position);
							$fab_pos   = (($pos_parts[0] ?? 'bottom') === 'bottom' ? 'bottom:14px;top:auto;' : 'top:14px;bottom:auto;')
								. (($pos_parts[1] ?? 'left') === 'left' ? 'left:14px;right:auto;' : 'right:14px;left:auto;');
							$card_pos  = (($pos_parts[0] ?? 'bottom') === 'bottom' ? 'bottom:14px;top:auto;' : 'top:14px;bottom:auto;')
								. (($pos_parts[1] ?? 'left') === 'left' ? 'left:80px;right:auto;' : 'right:80px;left:auto;');
							$sh_map    = array(
								'none'   => 'none',
								'light'  => '0 4px 12px rgba(0,0,0,.06)',
								'medium' => '0 12px 32px rgba(0,0,0,.12)',
								'heavy'  => '0 20px 48px rgba(0,0,0,.20)',
							);
							$hl_bg_map = array(
								'indigo'  => 'rgba(99,102,241,.24)',
								'amber'   => 'rgba(245,158,11,.32)',
								'emerald' => 'rgba(16,185,129,.26)',
								'rose'    => 'rgba(244,63,94,.25)',
								'sky'     => 'rgba(14,165,233,.26)',
								'purple'  => 'rgba(139,92,246,.24)',
							);
							$hl_tx_map = array(
								'indigo'  => '#1e1b4b',
								'amber'   => '#451a03',
								'emerald' => '#022c22',
								'rose'    => '#4c0519',
								'sky'     => '#082f49',
								'purple'  => '#2e1065',
							);
							?>
							<div id="aap-preview-fab" style="width:52px;height:52px;border-radius:50%;background:<?php echo esc_attr($pl_accent); ?>;display:flex;align-items:center;justify-content:center;color:#fff;font-size:22px;box-shadow:0 4px 14px <?php echo esc_attr($pl_accent); ?>55;transition:all .2s;position:absolute;<?php echo esc_attr($fab_pos); ?>">
								<span class="dashicons dashicons-format-audio" style="font-size:24px;width:24px;height:24px;line-height:24px"></span>
							</div>
							<div id="aap-preview-card" style="background:white;border-radius:<?php echo esc_attr($pl_radius); ?>px;padding:12px 14px;width:180px;box-shadow:<?php echo esc_attr($sh_map[$pl_shadow] ?? $sh_map['medium']); ?>;transition:all .2s;position:absolute;<?php echo esc_attr($card_pos); ?>">
								<div style="height:4px;background:#f1f5f9;border-radius:4px;margin-bottom:8px;overflow:hidden">
									<div id="aap-preview-bar" style="width:40%;height:100%;border-radius:4px;background:<?php echo esc_attr($pl_accent); ?>;transition:background .2s"></div>
								</div>
								<div style="font-size:11px;color:#1e293b;line-height:1.7;direction:rtl">
									<?php esc_html_e('این یک', 'softgm-ai-audio'); ?>
									<span id="aap-preview-hl" style="border-radius:3px;padding:1px 3px;font-weight:700;background:<?php echo esc_attr($hl_bg_map[$pl_hl_color] ?? $hl_bg_map['indigo']); ?>;color:<?php echo esc_attr($hl_tx_map[$pl_hl_color] ?? $hl_tx_map['indigo']); ?>;transition:all .2s"><?php esc_html_e('متن نمونه', 'softgm-ai-audio'); ?></span>
									<?php esc_html_e('است.', 'softgm-ai-audio'); ?>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>

			<div style="margin-top:22px;padding:16px;background:#f8fafc;border-radius:10px;border:1px solid #e2e8f0;display:flex;justify-content:space-between;align-items:center">
				<p style="margin:0;font-size:12px;color:#64748b"><?php esc_html_e('بعد از ذخیره، تنظیمات بلافاصله روی همه صفحات سایت اعمال می‌شود.', 'softgm-ai-audio'); ?></p>
				<?php submit_button(__('ذخیره تنظیمات ظاهری', 'softgm-ai-audio'), 'primary', 'submit', false); ?>
			</div>
		</form>
	</div>

	<?php if (!empty($api_key)) : ?>
		<!-- ============================================================ TAB: PAYMENTS ============================================================ -->
		<div id="tab-payments" class="ai-audio-tab-content">
			<div class="ai-audio-card" style="padding:28px;margin-bottom:22px">
				<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:20px;border-bottom:1px solid #f1f5f9;padding-bottom:20px;margin-bottom:22px">
					<div>
						<h3 style="margin:0 0 6px;font-size:17px;color:#1e293b"><span class="dashicons dashicons-money-alt" style="margin-left:6px;vertical-align:middle;color:#10b981"></span> <?php esc_html_e('شارژ حساب و افزایش اعتبار', 'softgm-ai-audio'); ?></h3>
						<p style="margin:0;color:#64748b;font-size:13px"><?php esc_html_e('شارژ حساب به صورت امن از طریق وب‌سایت سافت جی‌ام انجام می‌شود.', 'softgm-ai-audio'); ?></p>
					</div>
					<div>
						<a href="<?php echo esc_url($recharge_url); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary"
							style="background:linear-gradient(135deg,#10b981,#059669)!important;height:46px;line-height:44px;padding:0 26px;font-size:14px;border-radius:10px;font-weight:bold;text-shadow:none;border:none!important;display:inline-flex;align-items:center;gap:8px;color:#fff!important;text-decoration:none;box-shadow:0 4px 14px rgba(16,185,129,0.25)">
							<span class="dashicons dashicons-cart" style="font-size:18px;width:18px;height:18px"></span>
							<?php esc_html_e('ورود به درگاه و افزایش اعتبار ↗', 'softgm-ai-audio'); ?>
						</a>
					</div>
				</div>

				<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px">
					<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:16px">
						<div style="font-size:12px;color:#64748b;margin-bottom:4px"><?php esc_html_e('موجودی فعلی حساب شما:', 'softgm-ai-audio'); ?></div>
						<div class="ai-audio-balance" style="font-size:24px;font-weight:800;color:#7c3aed"><?php echo esc_html(isset($account_details['balance']) ? SoftGM_AI_Audio_Admin::format_currency($account_details['balance']) : '$0.00'); ?></div>
					</div>
					<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:16px">
						<div style="font-size:12px;color:#64748b;margin-bottom:4px"><?php esc_html_e('دامنه متصل به این کلید:', 'softgm-ai-audio'); ?></div>
						<div style="font-size:16px;font-weight:700;color:#1e293b;font-family:monospace;direction:ltr;text-align:right"><?php echo esc_html($site_host); ?></div>
					</div>
					<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:16px">
						<div style="font-size:12px;color:#64748b;margin-bottom:4px"><?php esc_html_e('وضعیت کلید API:', 'softgm-ai-audio'); ?></div>
						<div style="font-size:14px;font-weight:700;color:#059669">
							<span class="dashicons dashicons-yes-alt" style="vertical-align:middle;font-size:18px"></span> <?php esc_html_e('فعال و آماده تبدیل', 'softgm-ai-audio'); ?>
						</div>
					</div>
				</div>
			</div>

			<?php if (!empty($account_details['payments'])) : ?>
				<div class="ai-audio-card" style="padding:24px;margin-top:20px">
					<h3 style="margin-top:0;font-size:15px;margin-bottom:14px"><span class="dashicons dashicons-list-view" style="margin-left:6px;vertical-align:middle;color:#6366f1"></span> <?php esc_html_e('سابقه تراکنش‌ها و پرداخت‌ها', 'softgm-ai-audio'); ?></h3>
					<table class="wp-list-table widefat fixed striped">
						<thead>
							<tr>
								<th><?php esc_html_e('مبلغ', 'softgm-ai-audio'); ?></th>
								<th><?php esc_html_e('کد رهگیری / شناسه', 'softgm-ai-audio'); ?></th>
								<th><?php esc_html_e('رسید', 'softgm-ai-audio'); ?></th>
								<th><?php esc_html_e('تاریخ', 'softgm-ai-audio'); ?></th>
								<th><?php esc_html_e('وضعیت', 'softgm-ai-audio'); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php
							foreach ($account_details['payments'] as $pay) :
								$sc     = $pay['status'] ?? 'pending';
								$colors = array(
									'approved' => array('#d1fae5', '#065f46', 'تایید شده'),
									'rejected' => array('#fee2e2', '#991b1b', 'رد شده'),
									'pending'  => array('#fef3c7', '#92400e', 'در انتظار'),
								);
								$c      = $colors[$sc] ?? $colors['pending'];
							?>
								<tr>
									<td style="font-weight:bold"><?php echo esc_html(number_format_i18n((float) ($pay['amount'] ?? 0))); ?> <?php esc_html_e('تومان', 'softgm-ai-audio'); ?></td>
									<td><code><?php echo esc_html(!empty($pay['reference_id']) ? $pay['reference_id'] : '—'); ?></code></td>
									<td>
										<?php if (!empty($pay['receipt_image'])) : ?>
											<a href="<?php echo esc_url($api_base . '/static/receipts/' . $pay['receipt_image']); ?>" target="_blank" rel="noopener noreferrer" style="background:#bae6fd;color:#0369a1;padding:2px 8px;border-radius:100px;font-size:10px;font-weight:bold;text-decoration:none"><?php esc_html_e('مشاهده', 'softgm-ai-audio'); ?></a>
										<?php else : ?>
											<span style="color:#94a3b8;font-size:10px">—</span>
										<?php endif; ?>
									</td>
									<td style="font-size:11px;color:#6b7280"><?php echo esc_html(SoftGM_AI_Audio_Jalali::format('Y/m/d H:i', $pay['created_at'] ?? '')); ?></td>
									<td>
										<span style="background:<?php echo esc_attr($c[0]); ?>;color:<?php echo esc_attr($c[1]); ?>;padding:2px 8px;border-radius:100px;font-size:10px;font-weight:bold"><?php echo esc_html($c[2]); ?></span>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>

		<!-- ============================================================ TAB: SUPPORT ============================================================ -->
		<div id="tab-support" class="ai-audio-tab-content">
			<div style="display:grid;grid-template-columns:1.5fr 1.2fr;gap:24px;align-items:start">
				<div class="ai-audio-card" style="padding:26px">
					<div id="wp-ticket-create-form-wrapper">
						<h3 style="margin-top:0;border-bottom:1px solid #e2e8f0;padding-bottom:10px;margin-bottom:18px;font-size:16px"><span class="dashicons dashicons-email-alt" style="margin-left:6px;vertical-align:middle;color:#6366f1"></span> <?php esc_html_e('ارسال تیکت پشتیبانی', 'softgm-ai-audio'); ?></h3>
						<form id="wp-new-ticket-form">
							<?php wp_nonce_field('softgm_ai_audio_payment_nonce', 'wp_ticket_nonce'); ?>
							<div style="margin-bottom:12px">
								<label for="wp-ticket-subject" style="display:block;font-size:12px;font-weight:bold;margin-bottom:5px;color:#374151"><?php esc_html_e('موضوع', 'softgm-ai-audio'); ?></label>
								<input type="text" id="wp-ticket-subject" placeholder="<?php esc_attr_e('مثال: سوال در مورد موتور صوتی', 'softgm-ai-audio'); ?>" required />
							</div>
							<div style="margin-bottom:15px">
								<label for="wp-ticket-message" style="display:block;font-size:12px;font-weight:bold;margin-bottom:5px;color:#374151"><?php esc_html_e('متن پیام', 'softgm-ai-audio'); ?></label>
								<textarea id="wp-ticket-message" placeholder="<?php esc_attr_e('شرح مشکل یا سوال...', 'softgm-ai-audio'); ?>" required rows="5" style="resize:vertical"></textarea>
							</div>
							<div style="margin-bottom:16px">
								<input type="file" id="wp-ticket-attachment" accept="image/png, image/jpeg, image/webp, image/gif" style="display:none" />
								<label for="wp-ticket-attachment" class="button" style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;font-size:12px;height:32px;color:#475569">
									<span class="dashicons dashicons-paperclip" style="font-size:16px;width:16px;height:16px;line-height:16px"></span>
									<span><?php esc_html_e('ضمیمه تصویر (اختیاری)', 'softgm-ai-audio'); ?></span>
								</label>
								<div id="wp-ticket-attachment-preview" class="wp-ticket-att-preview-box">
									<img src="" alt="<?php esc_attr_e('پیش‌نمایش', 'softgm-ai-audio'); ?>" />
									<span class="att-name"></span>
									<button type="button" class="att-remove" title="<?php esc_attr_e('حذف فایل', 'softgm-ai-audio'); ?>">&times;</button>
								</div>
							</div>
							<button type="submit" class="button button-primary" style="height:38px;font-weight:bold;padding:0 22px"><?php esc_html_e('ثبت و ارسال', 'softgm-ai-audio'); ?></button>
							<div id="ticket-submit-msg" style="margin-top:10px;font-size:13px;display:none"></div>
						</form>
					</div>

					<div id="wp-ticket-chat-wrapper" style="display:none">
						<div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #e2e8f0;padding-bottom:10px;margin-bottom:18px">
							<h3 id="wp-chat-subject-title" style="margin:0;font-size:15px"><?php esc_html_e('گفتگو', 'softgm-ai-audio'); ?></h3>
							<button type="button" class="button" id="wp-close-chat-btn"><?php esc_html_e('بازگشت', 'softgm-ai-audio'); ?></button>
						</div>
						<div id="wp-chat-messages-container" class="wp-chat-container-styled"></div>
						<form id="wp-chat-reply-form" style="margin-top:18px;border-top:1px solid #e2e8f0;padding-top:14px">
							<input type="hidden" id="wp-chat-ticket-id">
							<div style="margin-bottom:10px">
								<textarea id="wp-chat-reply-message" placeholder="<?php esc_attr_e('پاسخ خود را بنویسید...', 'softgm-ai-audio'); ?>" required rows="3" style="resize:vertical"></textarea>
							</div>
							<div style="margin-bottom:14px">
								<input type="file" id="wp-chat-reply-attachment" accept="image/png, image/jpeg, image/webp, image/gif" style="display:none" />
								<label for="wp-chat-reply-attachment" class="button" style="display:inline-flex;align-items:center;gap:5px;cursor:pointer;font-size:12px;height:32px;color:#475569">
									<span class="dashicons dashicons-paperclip" style="font-size:16px;width:16px;height:16px;line-height:16px"></span>
									<span><?php esc_html_e('ضمیمه تصویر (اختیاری)', 'softgm-ai-audio'); ?></span>
								</label>
								<div id="wp-chat-reply-att-preview" class="wp-ticket-att-preview-box">
									<img src="" alt="<?php esc_attr_e('پیش‌نمایش', 'softgm-ai-audio'); ?>" />
									<span class="att-name"></span>
									<button type="button" class="att-remove" title="<?php esc_attr_e('حذف فایل', 'softgm-ai-audio'); ?>">&times;</button>
								</div>
							</div>
							<button type="submit" class="button button-primary" style="height:36px;font-weight:bold"><?php esc_html_e('ارسال پاسخ', 'softgm-ai-audio'); ?></button>
							<div id="wp-chat-reply-msg" style="margin-top:8px;font-size:12px;display:none"></div>
						</form>
					</div>
				</div>

				<div class="ai-audio-card" style="padding:22px">
					<div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #f1f5f9;padding-bottom:10px;margin-bottom:12px">
						<h3 style="margin:0;font-size:15px;color:#1f2937">
							<span class="dashicons dashicons-tickets-alt" style="margin-left:6px;vertical-align:middle;color:#6366f1"></span>
							<?php esc_html_e('تیکت‌های پشتیبانی', 'softgm-ai-audio'); ?>
						</h3>
						<button type="button" id="wp-tickets-refresh-btn" class="button button-secondary" style="font-size:11px;padding:2px 10px;height:28px;line-height:26px;display:inline-flex;align-items:center;gap:4px">
							<span class="dashicons dashicons-update" id="wp-tickets-refresh-icon" style="font-size:13px;width:13px;height:13px;line-height:13px"></span>
							<span><?php esc_html_e('بروزرسانی', 'softgm-ai-audio'); ?></span>
						</button>
					</div>
					<div id="wp-tickets-list-container">
						<?php
						$valid_tickets = is_array($tickets) ? array_filter($tickets, 'is_array') : array();
						if (empty($valid_tickets)) :
						?>
							<p style="font-size:12px;color:#64748b;margin-top:14px" id="wp-tickets-empty-msg"><?php esc_html_e('تیکتی ثبت نشده است.', 'softgm-ai-audio'); ?></p>
						<?php else : ?>
							<div style="margin-top:14px" id="wp-tickets-items-wrap">
								<?php
								foreach ($valid_tickets as $t) :
									$sbg    = array(
										'answered' => array('#d1fae5', '#065f46', 'پاسخ داده شده'),
										'closed'   => array('#fee2e2', '#991b1b', 'بسته شده'),
										'open'     => array('#fef3c7', '#92400e', 'باز'),
									);
									$status = isset($t['status']) ? (string) $t['status'] : 'open';
									$s      = $sbg[$status] ?? $sbg['open'];
									$is_sys = !empty($t['is_system']);
									$subj   = isset($t['subject']) ? (string) $t['subject'] : '';
									$up_at  = isset($t['updated_at']) ? $t['updated_at'] : '';
									$t_id   = isset($t['id']) ? (int) $t['id'] : 0;
								?>
									<div class="wp-ticket-row-card" style="<?php echo $is_sys ? 'border-right:3px solid #8b5cf6;' : ''; ?>">
										<div>
											<strong style="font-size:13px;display:block;color:#1e293b">
												<?php if ($is_sys) : ?>
													<span style="color:#8b5cf6;font-size:11px"><?php esc_html_e('سیستمی', 'softgm-ai-audio'); ?></span>
												<?php endif; ?>
												<?php echo esc_html($subj); ?>
											</strong>
											<span style="font-size:10px;color:#94a3b8;display:block;margin-top:3px"><?php echo esc_html(SoftGM_AI_Audio_Jalali::format('Y/m/d H:i', $up_at)); ?></span>
										</div>
										<div style="display:flex;gap:10px;align-items:center">
											<span style="background:<?php echo esc_attr($s[0]); ?>;color:<?php echo esc_attr($s[1]); ?>;padding:2px 8px;border-radius:100px;font-size:10px;font-weight:bold"><?php echo esc_html($s[2]); ?></span>
											<button type="button" class="button button-secondary wp-open-ticket-btn" data-ticket-id="<?php echo (int) $t_id; ?>" style="font-size:11px;font-weight:700"><?php esc_html_e('مشاهده', 'softgm-ai-audio'); ?></button>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
	<?php endif; ?>

	<!-- ============================================================ TAB: TERMS & PRIVACY ============================================================ -->
	<div id="tab-terms" class="ai-audio-tab-content">
		<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:24px">
			<div class="ai-audio-card" style="padding:28px">
				<h3 style="margin-top:0;font-size:16px;margin-bottom:16px;border-bottom:1px solid #f1f5f9;padding-bottom:12px;color:#1e293b;display:flex;align-items:center;gap:8px">
					<span class="dashicons dashicons-lock" style="color:#10b981;font-size:22px;width:22px;height:22px"></span>
					<?php esc_html_e('سیاست حریم خصوصی و امنیت داده‌ها', 'softgm-ai-audio'); ?>
				</h3>
				<div style="font-size:13.5px;line-height:2;color:#334155;text-align:justify">
					<p style="margin-bottom:14px">
						<strong style="color:#0f172a"><?php esc_html_e('داده‌های ارسالی:', 'softgm-ai-audio'); ?></strong>
						<?php esc_html_e('هنگام فشردن دکمه تبدیل به صوت، تنها عنوان و متن نوشته موردنظر به همراه دامنه سایت جهت پردازش صوتی و استخراج زمان‌بندی کلمات به سرور ابری سافت جی‌ام ارسال می‌شود.', 'softgm-ai-audio'); ?>
					</p>
					<p style="margin-bottom:14px">
						<strong style="color:#0f172a"><?php esc_html_e('عدم دسترسی به اطلاعات محرمانه:', 'softgm-ai-audio'); ?></strong>
						<?php esc_html_e('این افزونه به اطلاعات شخصی کاربران سایت، ایمیل‌ها، رمزهای عبور، سفارش‌ها یا کوکی‌ها دسترسی ندارد.', 'softgm-ai-audio'); ?>
					</p>
					<p style="margin-bottom:0">
						<a href="https://softgm.ir/privacy/" target="_blank" rel="noopener noreferrer"><?php esc_html_e('مطالعه متن کامل سیاست حریم خصوصی ↗', 'softgm-ai-audio'); ?></a>
					</p>
				</div>
			</div>

			<div class="ai-audio-card" style="padding:28px">
				<h3 style="margin-top:0;font-size:16px;margin-bottom:16px;border-bottom:1px solid #f1f5f9;padding-bottom:12px;color:#1e293b;display:flex;align-items:center;gap:8px">
					<span class="dashicons dashicons-text-page" style="color:#6366f1;font-size:22px;width:22px;height:22px"></span>
					<?php esc_html_e('قوانین و شرایط استفاده', 'softgm-ai-audio'); ?>
				</h3>
				<div style="font-size:13.5px;line-height:2;color:#334155;text-align:justify">
					<p style="margin-bottom:14px">
						<strong style="color:#0f172a"><?php esc_html_e('قفل بودن کلید به دامنه:', 'softgm-ai-audio'); ?></strong>
						<?php esc_html_e('هر کلید API منحصراً بر روی دامنه ثبت‌شده فعال است تا از سوءاستفاده از اعتبار جلوگیری شود.', 'softgm-ai-audio'); ?>
					</p>
					<p style="margin-bottom:14px">
						<strong style="color:#0f172a"><?php esc_html_e('شفافیت در محاسبه اعتبار:', 'softgm-ai-audio'); ?></strong>
						<?php esc_html_e('کسر اعتبار دقیقاً بر مبنای تعداد کاراکترهای متن ارسالی و تعرفه موتور صوتی انتخابی انجام می‌شود.', 'softgm-ai-audio'); ?>
					</p>
					<p style="margin-bottom:0">
						<a href="https://softgm.ir/terms/" target="_blank" rel="noopener noreferrer"><?php esc_html_e('مطالعه متن کامل قوانین استفاده ↗', 'softgm-ai-audio'); ?></a>
					</p>
				</div>
			</div>
		</div>
	</div>

	<div style="text-align:center;margin-top:36px;padding:18px;border-top:1px solid #e2e8f0;font-size:13px;color:#64748b">
		<?php esc_html_e('طراحی و توسعه توسط', 'softgm-ai-audio'); ?> <a href="https://softgm.ir/ai-audio-plugin/" target="_blank" rel="noopener noreferrer" style="color:#8b5cf6;font-weight:bold;text-decoration:none"><?php esc_html_e('سافت جی‌ام', 'softgm-ai-audio'); ?></a>
		&nbsp;|&nbsp; <?php esc_html_e('نسخه افزونه:', 'softgm-ai-audio'); ?> <?php echo esc_html(SOFTGM_AI_AUDIO_VERSION); ?>
	</div>
</div>
<?php
	}
);
