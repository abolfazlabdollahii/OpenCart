<?php
namespace Opencart\Catalog\Model\Extension\Zibal\Payment;
/**
 * Class Zibal
 *
 * @package Opencart\Catalog\Model\Extension\Zibal\Payment
 */
class Zibal extends \Opencart\System\Engine\Model {
	/**
	 * @param array $address
	 *
	 * @return array
	 */
	public function getMethods(array $address = []): array {
		$this->load->language('extension/zibal/payment/zibal');

		$method_data = [];

		// بررسی فعال بودن درگاه - این مهمترین بررسی است
		if (!$this->config->get('payment_zibal_status')) {
			return $method_data;
		}

		// بررسی وجود مرچنت کد
		if (!$this->config->get('payment_zibal_pin')) {
			return $method_data;
		}

		$status = false;

		// بررسی subscription - اگر subscription داشته باشد، درگاه نمایش داده نمی‌شود
		if ($this->cart->hasSubscription()) {
			return $method_data;
		}

		// اگر آدرس پرداخت نیاز نباشد، درگاه نمایش داده می‌شود
		if (!$this->config->get('config_checkout_payment_address')) {
			$status = true;
		} 
		// اگر geo zone تنظیم نشده باشد، برای همه نمایش داده می‌شود
		elseif (!$this->config->get('payment_zibal_geo_zone_id')) {
			$status = true;
		} 
		// بررسی geo zone - فقط اگر address معتبر باشد
		elseif (!empty($address) && isset($address['country_id'])) {
			$country_id = isset($address['country_id']) ? (int)$address['country_id'] : 0;
			$zone_id = isset($address['zone_id']) ? (int)$address['zone_id'] : 0;
			
			$query = $this->db->query("SELECT * FROM `" . DB_PREFIX . "zone_to_geo_zone` WHERE `geo_zone_id` = '" . (int)$this->config->get('payment_zibal_geo_zone_id') . "' AND `country_id` = '" . $country_id . "' AND (`zone_id` = '" . $zone_id . "' OR `zone_id` = '0')");

			if ($query->num_rows) {
				$status = true;
			} else {
				$status = false;
			}
		} 
		// اگر address خالی باشد یا country_id نداشته باشد، درگاه نمایش داده می‌شود (پیش‌فرض)
		else {
			$status = true;
		}

		if ($status) {
			$option_data['zibal'] = [
				'code' => 'zibal.zibal',
				'name' => $this->language->get('heading_title')
			];

			$method_data = [
				'code'       => 'zibal',
				'name'       => $this->language->get('heading_title'),
				'option'     => $option_data,
				'sort_order' => $this->config->get('payment_zibal_sort_order')
			];
		}

		return $method_data;
	}
}
