<?php
/**
 * Dedicated Analytics & Reports Page View.
 *
 * @package SoftGM_AI_Audio
 */

if (!defined('ABSPATH')) {
	exit;
}

$softgm_ai_audio_api_key = get_option('softgm_ai_audio_api_key', '');
?>
<div class="wrap ai-audio-admin-wrap" style="direction:rtl;max-width:1200px;margin:24px auto 0;padding:0 15px">

	<div class="ai-audio-header"
		style="display:flex;justify-content:space-between;align-items:center;padding:22px 28px;border-radius:12px;color:#fff;margin-bottom:24px;box-shadow:0 4px 20px rgba(0,0,0,0.15);flex-wrap:wrap;gap:14px;background:linear-gradient(135deg,#4f46e5,#7c3aed)">
		<div>
			<h1 style="color:#fff;margin:0;font-size:22px;font-weight:700;display:flex;align-items:center;gap:12px;flex-wrap:wrap">
				<img src="<?php echo esc_url(SOFTGM_AI_AUDIO_PLUGIN_URL . 'assets/images/logo.svg'); ?>" alt="<?php esc_attr_e('سافت جی‌ام', 'softgm-ai-audio'); ?>" style="width:38px;height:38px;border-radius:10px;vertical-align:middle;box-shadow:0 4px 14px rgba(0,0,0,0.25);flex-shrink:0" />
				<span><?php esc_html_e('داشبورد آمار و تحلیل شنوندگان', 'softgm-ai-audio'); ?></span>
				<span style="font-size:12px;background:rgba(255,255,255,0.18);padding:3px 10px;border-radius:20px;font-weight:500"><?php esc_html_e('بلادرنگ', 'softgm-ai-audio'); ?></span>
			</h1>
			<p style="margin:6px 0 0;color:#e0e7ff;font-size:13px"><?php esc_html_e('تحلیل رفتار مخاطبان، نرخ تکمیل صوت مقالات، و آمار دقیق پخش به ازای هر صفحه', 'softgm-ai-audio'); ?></p>
		</div>
		<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
			<a href="<?php echo esc_url(admin_url('admin.php?page=softgm-ai-audio-settings')); ?>" class="button"
				style="background:rgba(255,255,255,0.15)!important;color:#fff!important;border:1px solid rgba(255,255,255,0.25)!important;height:42px;line-height:40px;padding:0 18px;font-size:13px;border-radius:8px;font-weight:600;display:inline-flex;align-items:center;gap:6px;text-decoration:none;transition:all 0.2s">
				<span class="dashicons dashicons-arrow-right-alt" style="font-size:17px;width:17px;height:17px;line-height:17px"></span>
				<span><?php esc_html_e('بازگشت به پیشخوان و تنظیمات', 'softgm-ai-audio'); ?></span>
			</a>
		</div>
	</div>

	<?php if (empty($softgm_ai_audio_api_key)) : ?>
		<div style="background:#eff6ff;border:1px solid #bfdbfe;color:#1e40af;padding:12px 16px;border-radius:10px;margin-bottom:20px;font-size:13px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
			<span><?php esc_html_e('داشبورد آمار محلی فعال است. برای تولید صوت نوشته‌های بیشتر، کلید API سرویس ابری را در صفحه تنظیمات وارد کنید.', 'softgm-ai-audio'); ?></span>
			<a href="<?php echo esc_url(admin_url('admin.php?page=softgm-ai-audio-settings')); ?>" class="button button-secondary"><?php esc_html_e('تنظیمات اتصال API', 'softgm-ai-audio'); ?></a>
		</div>
	<?php endif; ?>

	<?php require_once SOFTGM_AI_AUDIO_PLUGIN_DIR . 'admin/views/analytics-dashboard.php'; ?>

	<div style="text-align:center;margin-top:36px;padding:18px;border-top:1px solid #e2e8f0;font-size:13px;color:#64748b">
		<?php esc_html_e('طراحی و توسعه توسط', 'softgm-ai-audio'); ?> <a href="https://softgm.ir/ai-audio-plugin/" target="_blank" rel="noopener noreferrer" style="color:#8b5cf6;font-weight:bold;text-decoration:none"><?php esc_html_e('سافت جی‌ام', 'softgm-ai-audio'); ?></a>
		&nbsp;|&nbsp; <?php esc_html_e('نسخه افزونه:', 'softgm-ai-audio'); ?> <?php echo esc_html(SOFTGM_AI_AUDIO_VERSION); ?>
	</div>
</div>
