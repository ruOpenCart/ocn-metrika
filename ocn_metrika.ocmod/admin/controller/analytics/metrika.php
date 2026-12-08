<?php
namespace Opencart\Admin\Controller\Extension\OcnMetrika\Analytics;
/**
 * Class Metrika
 *
 * Yandex Metrica (Extensions > Analytics): the counter of each store with its options and
 * e-commerce, the meta tag of Yandex Webmaster.
 *
 * @package Opencart\Admin\Controller\Extension\OcnMetrika\Analytics
 */
class Metrika extends \Opencart\System\Engine\Controller {
	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language('extension/ocn_metrika/analytics/metrika');

		$this->document->setTitle($this->language->get('heading_title'));

		$token = 'user_token=' . $this->session->data['user_token'];

		$store_id = (int)($this->request->get['store_id'] ?? 0);

		$data['breadcrumbs'] = [];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', $token)
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('text_extension'),
			'href' => $this->url->link('marketplace/extension', $token . '&type=analytics')
		];

		$data['breadcrumbs'][] = [
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('extension/ocn_metrika/analytics/metrika', $token . '&store_id=' . $store_id)
		];

		$data['save'] = $this->url->link('extension/ocn_metrika/analytics/metrika.save', $token . '&store_id=' . $store_id);
		$data['back'] = $this->url->link('marketplace/extension', $token . '&type=analytics');

		// Stores: one of them without its own settings takes those of the default store.
		$this->load->model('setting/store');
		$this->load->model('setting/setting');

		$data['stores'] = [];

		$data['stores'][] = [
			'store_id' => 0,
			'name'     => $this->config->get('config_name') . strip_tags($this->language->get('text_default')),
			'href'     => $this->url->link('extension/ocn_metrika/analytics/metrika', $token . '&store_id=0')
		];

		foreach ($this->model_setting_store->getStores() as $store) {
			$data['stores'][] = [
				'store_id' => (int)$store['store_id'],
				'name'     => $store['name'],
				'href'     => $this->url->link('extension/ocn_metrika/analytics/metrika', $token . '&store_id=' . $store['store_id'])
			];
		}

		$data['store_id'] = $store_id;

		$setting = $this->model_setting_setting->getSetting('analytics_metrika', $store_id);

		$data['own'] = $store_id == 0 || $setting;

		if (!$setting) {
			$setting = $this->model_setting_setting->getSetting('analytics_metrika', 0) + $this->getDefaults();
		}

		foreach ($this->getDefaults() as $key => $value) {
			$data[$key] = $setting[$key] ?? $value;
		}

		// The counter waits for the consent while the store has a cookie policy page.
		$data['text_consent'] = sprintf($this->language->get($this->config->get('config_cookie_id') ? 'text_consent_on' : 'text_consent_off'), $this->url->link('setting/setting', $token));

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('extension/ocn_metrika/analytics/metrika', $data));
	}

	/**
	 * Save the settings of a store. The number of the counter and the code of Webmaster are
	 * taken from the pasted code as well.
	 *
	 * @return void
	 */
	public function save(): void {
		$this->load->language('extension/ocn_metrika/analytics/metrika');

		$json = [];

		if (!$this->user->hasPermission('modify', 'extension/ocn_metrika/analytics/metrika')) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		$store_id = (int)($this->request->get['store_id'] ?? 0);

		$counter = trim(html_entity_decode((string)($this->request->post['analytics_metrika_counter_id'] ?? ''), ENT_QUOTES, 'UTF-8'));

		// The whole code of the counter or its tag: ym(12345678, "init", ...) or mc.yandex.ru/watch/12345678.
		if (preg_match('/ym\(\s*(\d+)|mc\.yandex\.ru\/watch\/(\d+)/', $counter, $match)) {
			$counter = $match[1] ?: $match[2];
		}

		if ($counter !== '' && !preg_match('/^\d{1,12}$/', $counter)) {
			$json['error']['counter_id'] = $this->language->get('error_counter_id');
		} elseif ($counter === '' && !empty($this->request->post['analytics_metrika_status'])) {
			$json['error']['counter_id'] = $this->language->get('error_counter_id_required');
		}

		$verification = trim(html_entity_decode((string)($this->request->post['analytics_metrika_verification'] ?? ''), ENT_QUOTES, 'UTF-8'));

		// The meta tag as Webmaster gives it.
		if (preg_match('/content\s*=\s*["\']([^"\']*)["\']/i', $verification, $match)) {
			$verification = trim($match[1]);
		}

		if ($verification !== '' && !preg_match('/^[A-Za-z0-9_-]{1,64}$/', $verification)) {
			$json['error']['verification'] = $this->language->get('error_verification');
		}

		if (!$json) {
			$setting = [];

			foreach ($this->getDefaults() as $key => $value) {
				$setting[$key] = !empty($this->request->post[$key]) ? '1' : '0';
			}

			$setting['analytics_metrika_counter_id'] = $counter;
			$setting['analytics_metrika_verification'] = $verification;

			$this->load->model('setting/setting');

			$this->model_setting_setting->editSetting('analytics_metrika', $setting, $store_id);

			$json['success'] = $this->language->get('text_success');
			$json['analytics_metrika_counter_id'] = $counter;
			$json['analytics_metrika_verification'] = $verification;
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}

	/**
	 * Install: events and the settings by default; the counter is off until it has a number.
	 *
	 * @return void
	 */
	public function install(): void {
		if (!$this->user->hasPermission('modify', 'extension/analytics')) {
			return;
		}

		$config = $this->getPackageConfig();

		$this->load->model('setting/event');

		foreach ($config['ocn_metrika_events'] as $event) {
			$this->model_setting_event->deleteEventByCode($event['code']);
			$this->model_setting_event->addEvent($event);
		}

		$this->load->model('setting/setting');

		$this->model_setting_setting->editSetting('analytics_metrika', $config['ocn_metrika_settings']);
	}

	/**
	 * Uninstall: the events go, OpenCart deletes the settings.
	 *
	 * @return void
	 */
	public function uninstall(): void {
		if (!$this->user->hasPermission('modify', 'extension/analytics')) {
			return;
		}

		$this->load->model('setting/event');

		foreach ($this->getPackageConfig()['ocn_metrika_events'] as $event) {
			$this->model_setting_event->deleteEventByCode($event['code']);
		}
	}

	/**
	 * Settings by default.
	 *
	 * @return array<string, string>
	 */
	private function getDefaults(): array {
		return $this->getPackageConfig()['ocn_metrika_settings'];
	}

	/**
	 * Events and settings of the package.
	 *
	 * @return array<string, mixed>
	 */
	private function getPackageConfig(): array {
		$_ = [];

		require DIR_EXTENSION . 'ocn_metrika/system/config/metrika.php';

		return $_;
	}
}
