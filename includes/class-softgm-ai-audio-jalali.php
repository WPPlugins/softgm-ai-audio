<?php
/**
 * Jalali (Shamsi) Date Converter for SoftGM AI Audio.
 *
 * @package SoftGM_AI_Audio
 */

if (!defined('ABSPATH')) {
	exit;
}

class SoftGM_AI_Audio_Jalali
{
	/**
	 * Convert Gregorian date to Jalali date.
	 *
	 * @param int $gy Gregorian year.
	 * @param int $gm Gregorian month.
	 * @param int $gd Gregorian day.
	 * @return array [jy, jm, jd]
	 */
	public static function gregorian_to_jalali($gy, $gm, $gd)
	{
		$g_d_m = array(0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334);
		if ($gy > 1600) {
			$jy = 979;
			$gy -= 1600;
		} else {
			$jy = 0;
			$gy -= 621;
		}
		$gy2  = ($gm > 2) ? ($gy + 1) : $gy;
		$days = (365 * $gy) + (int) (($gy2 + 3) / 4) - (int) (($gy2 + 99) / 100) + (int) (($gy2 + 399) / 400) - 80 + $gd + $g_d_m[$gm - 1];
		$jy  += 33 * (int) ($days / 12053);
		$days %= 12053;
		$jy  += 4 * (int) ($days / 1461);
		$days %= 1461;
		if ($days > 365) {
			$jy  += (int) (($days - 1) / 365);
			$days = ($days - 1) % 365;
		}
		$jm = ($days < 186) ? 1 + (int) ($days / 31) : 7 + (int) (($days - 186) / 30);
		$jd = 1 + (($days < 186) ? ($days % 31) : (($days - 186) % 30));
		return array($jy, $jm, $jd);
	}

	/**
	 * Convert English digits to Persian digits.
	 *
	 * @param string|int $str Input string.
	 * @return string
	 */
	public static function fa_nums($str)
	{
		$en = array('0', '1', '2', '3', '4', '5', '6', '7', '8', '9');
		$fa = array('۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹');
		return str_replace($en, $fa, (string) $str);
	}

	/**
	 * Format a timestamp or date string in Jalali.
	 *
	 * @param string          $format         e.g. 'Y/m/d H:i' or 'j F Y'.
	 * @param int|string|null $timestamp      Unix timestamp or date string.
	 * @param bool            $persian_digits Whether to convert digits to Persian.
	 * @return string
	 */
	public static function format($format = 'Y/m/d H:i', $timestamp = null, $persian_digits = true)
	{
		if ($timestamp === null) {
			$timestamp = time();
		}
		if (is_string($timestamp)) {
			$timestamp = strtotime(str_replace('Z', '+00:00', $timestamp));
		}
		if (!$timestamp || $timestamp <= 0) {
			return '—';
		}

		// Apply WordPress timezone offset.
		$tz_offset = (float) get_option('gmt_offset', 3.5) * 3600;
		$ts        = $timestamp + $tz_offset;

		$gy = (int) gmdate('Y', $ts);
		$gm = (int) gmdate('m', $ts);
		$gd = (int) gmdate('d', $ts);
		list($jy, $jm, $jd) = self::gregorian_to_jalali($gy, $gm, $gd);

		$months = array(
			1  => 'فروردین',
			2  => 'اردیبهشت',
			3  => 'خرداد',
			4  => 'تیر',
			5  => 'مرداد',
			6  => 'شهریور',
			7  => 'مهر',
			8  => 'آبان',
			9  => 'آذر',
			10 => 'دی',
			11 => 'بهمن',
			12 => 'اسفند',
		);

		$h = gmdate('H', $ts);
		$i = gmdate('i', $ts);
		$s = gmdate('s', $ts);

		$replacements = array(
			'Y' => $jy,
			'y' => substr((string) $jy, -2),
			'm' => sprintf('%02d', $jm),
			'n' => $jm,
			'd' => sprintf('%02d', $jd),
			'j' => $jd,
			'F' => $months[$jm],
			'M' => $months[$jm],
			'H' => $h,
			'h' => gmdate('h', $ts),
			'i' => $i,
			's' => $s,
		);

		$out = '';
		$len = strlen($format);
		for ($k = 0; $k < $len; $k++) {
			$char = $format[$k];
			if (isset($replacements[$char])) {
				$out .= $replacements[$char];
			} else {
				$out .= $char;
			}
		}

		return $persian_digits ? self::fa_nums($out) : $out;
	}
}

