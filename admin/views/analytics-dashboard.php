<?php
/**
 * Analytics Dashboard View.
 *
 * @package SoftGM_AI_Audio
 */

if (!defined('ABSPATH')) {
	exit;
}
?>

<div id="tab-analytics" class="ai-audio-tab-content active" style="display:block">

<div class="aad-wrap">

	<div class="aad-note">
		<span class="dashicons dashicons-info-outline" style="vertical-align:middle;margin-left:4px;font-size:16px;width:16px;height:16px"></span>
		<?php esc_html_e('داده‌های آمار به صورت کاملاً محلی روی دیتابیس سایت شما ذخیره می‌شوند.', 'softgm-ai-audio'); ?>
	</div>

	<div class="aad-filter-bar">
		<span style="font-size:13px;font-weight:700;color:#374151"><?php esc_html_e('بازه زمانی:', 'softgm-ai-audio'); ?></span>
		<button class="aad-filter-btn" data-days="7"><?php esc_html_e('۷ روز', 'softgm-ai-audio'); ?></button>
		<button class="aad-filter-btn active" data-days="30"><?php esc_html_e('۳۰ روز', 'softgm-ai-audio'); ?></button>
		<button class="aad-filter-btn" data-days="90"><?php esc_html_e('۹۰ روز', 'softgm-ai-audio'); ?></button>
		<button class="aad-filter-btn" data-days="365"><?php esc_html_e('یک سال', 'softgm-ai-audio'); ?></button>
		<button class="aad-clear-btn" id="aad-clear-data-btn" title="<?php esc_attr_e('پاکسازی داده‌های آمار', 'softgm-ai-audio'); ?>"><span class="dashicons dashicons-trash" style="vertical-align:middle;font-size:15px;width:15px;height:15px"></span> <?php esc_html_e('پاکسازی آمار', 'softgm-ai-audio'); ?></button>
		<span id="aad-last-updated" style="margin-right:auto;font-size:11px;color:#94a3b8"></span>
	</div>

	<div class="aad-kpi-grid" id="aad-kpi-grid">
		<?php for ($softgm_ai_audio_i = 0; $softgm_ai_audio_i < 6; $softgm_ai_audio_i++) : ?>
		<div class="aad-kpi-card">
			<div class="aad-kpi-icon aad-skeleton" style="width:40px;height:40px"></div>
			<div class="aad-skeleton" style="height:28px;width:70%;margin:12px 0 6px"></div>
			<div class="aad-skeleton" style="height:12px;width:50%"></div>
		</div>
		<?php endfor; ?>
	</div>

	<div class="aad-charts-row">
		<div class="aad-chart-card">
			<div class="aad-chart-title">
				<span class="aad-title-badge" style="background:#eef2ff;color:#4f46e5"><span class="dashicons dashicons-chart-line"></span></span>
				<span><?php esc_html_e('پخش روزانه', 'softgm-ai-audio'); ?></span>
			</div>
			<div class="aad-chart-canvas-wrap">
				<canvas id="aad-daily-chart"></canvas>
			</div>
		</div>
		<div class="aad-chart-card">
			<div class="aad-chart-title">
				<span class="aad-title-badge" style="background:#f0f9ff;color:#0ea5e9"><span class="dashicons dashicons-dashboard"></span></span>
				<span><?php esc_html_e('توزیع سرعت پخش', 'softgm-ai-audio'); ?></span>
			</div>
			<div class="aad-chart-canvas-wrap">
				<canvas id="aad-speed-chart"></canvas>
			</div>
		</div>
	</div>

	<div class="aad-bottom-row">
		<div class="aad-chart-card">
			<div class="aad-chart-title">
				<span class="aad-title-badge" style="background:#faf5ff;color:#8b5cf6"><span class="dashicons dashicons-art"></span></span>
				<span><?php esc_html_e('محبوب‌ترین رنگ هایلایت', 'softgm-ai-audio'); ?></span>
			</div>
			<div class="aad-chart-canvas-wrap">
				<canvas id="aad-hl-chart"></canvas>
			</div>
		</div>
		<div class="aad-chart-card" id="aad-funnel-card">
			<div class="aad-chart-title">
				<span class="aad-title-badge" style="background:#fffbeb;color:#d97706"><span class="dashicons dashicons-filter"></span></span>
				<span><?php esc_html_e('قیف تعامل کاربر', 'softgm-ai-audio'); ?></span>
			</div>
			<div id="aad-funnel-content" style="padding-top:4px">
				<div class="aad-loading-overlay">
					<div class="aad-spinner"></div>
					<span><?php esc_html_e('در حال بارگذاری...', 'softgm-ai-audio'); ?></span>
				</div>
			</div>
		</div>
	</div>

	<div class="aad-top-table-card">
		<div class="aad-chart-title"><span class="dashicons dashicons-awards" style="vertical-align:middle;margin-left:4px;color:#10b981"></span> <?php esc_html_e('پرپخش‌ترین مقالات', 'softgm-ai-audio'); ?></div>
		<div id="aad-top-posts-wrap">
			<div class="aad-loading-overlay">
				<div class="aad-spinner"></div>
				<span><?php esc_html_e('در حال بارگذاری...', 'softgm-ai-audio'); ?></span>
			</div>
		</div>
	</div>

</div>
</div>
