<?php
namespace Opencart\Catalog\Controller\Extension\OcnMetrika\Analytics;
/**
 * Class Metrika
 *
 * Yandex Metrica counter with e-commerce. OpenCart loads it in common/header once the visitor
 * has accepted cookies; until then the cookie banner carries the same counter, started by the
 * button "accept" on that page, so the visit keeps its landing page and referrer.
 *
 * E-commerce goes to window.dataLayer: detail on the product page, purchase on the success
 * page, add and remove in the JSON answers of the cart (key ocn_metrika), which the counter
 * script pushes.
 *
 * @package Opencart\Catalog\Controller\Extension\OcnMetrika\Analytics
 */
class Metrika extends \Opencart\System\Engine\Controller {
	/**
	 * @var int order of the success page
	 */
	private static int $order_id = 0;

	/**
	 * @var array<int, array<string, mixed>> cart items before a change, by cart id
	 */
	private static array $cart = [];

	/**
	 * The counter, called by common/header.
	 *
	 * @param mixed $status
	 *
	 * @return string
	 */
	public function index(mixed $status = ''): string {
		if (!$this->getCounterId()) {
			return '';
		}

		return $this->getCode(false);
	}

	/**
	 * Event after the cookie banner: the counter that starts when the visitor accepts.
	 *
	 * catalog/view/common/cookie/after
	 *
	 * @param string               $route
	 * @param array<string, mixed> $data
	 * @param string               $output
	 *
	 * @return void
	 */
	public function banner(string &$route, array &$data, string &$output): void {
		if (!$this->config->get('analytics_metrika_status') || !$this->getCounterId() || $output === '') {
			return;
		}

		$this->load->model('setting/extension');

		if (!$this->model_setting_extension->getExtensionByCode('analytics', 'metrika')) {
			return;
		}

		$output .= $this->getCode(true);
	}

	/**
	 * Event after the page head: the meta tag of Yandex Webmaster. It is not a counter and goes
	 * on every page, with or without the consent.
	 *
	 * catalog/view/common/header/after
	 *
	 * @param string               $route
	 * @param array<string, mixed> $data
	 * @param string               $output
	 *
	 * @return void
	 */
	public function verification(string &$route, array &$data, string &$output): void {
		$code = (string)$this->config->get('analytics_metrika_verification');

		if ($code === '' || !preg_match('/^[A-Za-z0-9_-]+$/', $code)) {
			return;
		}

		$tag = '<meta name="yandex-verification" content="' . $code . '"/>' . "\n";

		$position = stripos($output, '</head>');

		if ($position !== false) {
			$output = substr_replace($output, $tag, $position, 0);
		}
	}

	/**
	 * Event before the success page: the order it shows, as the page forgets it at once.
	 *
	 * catalog/controller/checkout/success/before
	 *
	 * @param string            $route
	 * @param array<int, mixed> $args
	 *
	 * @return void
	 */
	public function purchase(string &$route, array &$args): void {
		if ($this->isEcommerce() && !empty($this->session->data['order_id'])) {
			self::$order_id = (int)$this->session->data['order_id'];
		}
	}

	/**
	 * Event before a change of the cart: its items as they are.
	 *
	 * catalog/controller/checkout/cart.add|edit|remove/before, common/cart.remove/before
	 *
	 * @param string            $route
	 * @param array<int, mixed> $args
	 *
	 * @return void
	 */
	public function cartBefore(string &$route, array &$args): void {
		self::$cart = $this->isEcommerce() ? $this->cart->getProducts() : [];
	}

	/**
	 * Event after a change of the cart: what was added or removed goes into the JSON answer.
	 *
	 * catalog/controller/checkout/cart.add|edit|remove/after, common/cart.remove/after
	 *
	 * @param string            $route
	 * @param array<int, mixed> $args
	 * @param mixed             $output
	 *
	 * @return void
	 */
	public function cartAfter(string &$route, array &$args, &$output): void {
		if (!$this->isEcommerce()) {
			return;
		}

		$json = json_decode((string)$this->response->getOutput(), true);

		if (!is_array($json)) {
			return;
		}

		$before = self::$cart;
		$after = $this->cart->getProducts();

		self::$cart = [];

		$added = [];
		$removed = [];

		foreach ($after as $cart_id => $item) {
			$quantity = (int)$item['quantity'] - (int)($before[$cart_id]['quantity'] ?? 0);

			if ($quantity > 0) {
				$added[] = ['quantity' => $quantity] + $item;
			} elseif ($quantity < 0) {
				$removed[] = ['quantity' => -$quantity] + $item;
			}
		}

		foreach ($before as $cart_id => $item) {
			if (!isset($after[$cart_id])) {
				$removed[] = $item;
			}
		}

		$pushes = [];

		if ($added) {
			$pushes[] = $this->getPush('add', $this->getCartProducts($added));
		}

		if ($removed) {
			$pushes[] = $this->getPush('remove', $this->getCartProducts($removed));
		}

		if ($pushes) {
			$json['ocn_metrika'] = $pushes;

			$this->response->setOutput(json_encode($json));
		}
	}

	/**
	 * Code of the counter with the e-commerce of the page.
	 *
	 * @param bool $deferred started by the button "accept" of the cookie banner
	 *
	 * @return string
	 */
	private function getCode(bool $deferred): string {
		$options = [
			'clickmap'            => (bool)$this->config->get('analytics_metrika_clickmap'),
			'trackLinks'          => (bool)$this->config->get('analytics_metrika_track_links'),
			'accurateTrackBounce' => (bool)$this->config->get('analytics_metrika_accurate_track_bounce'),
			'webvisor'            => (bool)$this->config->get('analytics_metrika_webvisor')
		];

		$pushes = [];

		if ($this->isEcommerce()) {
			$options['ecommerce'] = 'dataLayer';

			$pushes = $this->getPagePushes();
		}

		$data['counter_id'] = $this->getCounterId();
		$data['options'] = $this->encode($options);
		$data['pushes'] = array_map([$this, 'encode'], $pushes);
		$data['ecommerce'] = $this->isEcommerce();
		$data['deferred'] = $deferred;

		return $this->load->view('extension/ocn_metrika/analytics/metrika', $data);
	}

	/**
	 * E-commerce of the page: detail of a product page, purchase of the success page.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function getPagePushes(): array {
		$pushes = [];

		$route = (string)($this->request->get['route'] ?? '');

		if ($route == 'product/product' && !empty($this->request->get['product_id'])) {
			$this->load->model('catalog/product');

			$product_info = $this->model_catalog_product->getProduct((int)$this->request->get['product_id']);

			if ($product_info) {
				$price = (float)($product_info['special'] ?: $product_info['price']);

				$pushes[] = $this->getPush('detail', $this->getProducts([[
					'product_id' => (int)$product_info['product_id'],
					'name'       => (string)$product_info['name'],
					'price'      => $this->getPrice($price, (int)$product_info['tax_class_id'])
				]]));
			}
		}

		if (self::$order_id) {
			$push = $this->getPurchase(self::$order_id);

			if ($push) {
				$pushes[] = $push;
			}
		}

		return $pushes;
	}

	/**
	 * Purchase of an order: its products with the tax at the price the order was paid in, its
	 * currency, its total as the revenue.
	 *
	 * @param int $order_id
	 *
	 * @return array<string, mixed>
	 */
	private function getPurchase(int $order_id): array {
		$this->load->model('checkout/order');

		$order_info = $this->model_checkout_order->getOrder($order_id);

		if (!$order_info) {
			return [];
		}

		$value = (float)$order_info['currency_value'] ?: 1.0;

		$products = [];

		foreach ($this->model_checkout_order->getProducts($order_id) as $product) {
			$products[] = [
				'product_id' => (int)$product['product_id'],
				'name'       => (string)$product['name'],
				'price'      => round(((float)$product['price'] + (float)$product['tax']) * $value, 2),
				'quantity'   => (int)$product['quantity']
			];
		}

		if (!$products) {
			return [];
		}

		return [
			'ecommerce' => [
				'currencyCode' => (string)$order_info['currency_code'],
				'purchase'     => [
					'actionField' => [
						'id'      => (string)$order_id,
						'revenue' => round((float)$order_info['total'] * $value, 2)
					],
					'products'    => $this->getProducts($products)
				]
			]
		];
	}

	/**
	 * Products of cart items at the price the visitor sees.
	 *
	 * @param array<int, array<string, mixed>> $items
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function getCartProducts(array $items): array {
		$products = [];

		foreach ($items as $item) {
			$products[] = [
				'product_id' => (int)$item['product_id'],
				'name'       => (string)$item['name'],
				'price'      => $this->getPrice((float)$item['price'], (int)$item['tax_class_id']),
				'quantity'   => (int)$item['quantity']
			];
		}

		return $this->getProducts($products);
	}

	/**
	 * Products as Yandex Metrica takes them: id, name, price, brand, category of up to five
	 * levels, quantity.
	 *
	 * @param array<int, array<string, mixed>> $products product_id, name, price, quantity
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function getProducts(array $products): array {
		$this->load->model('extension/ocn_metrika/analytics/metrika');

		$info = $this->model_extension_ocn_metrika_analytics_metrika->getProducts(array_column($products, 'product_id'));

		$result = [];

		foreach ($products as $product) {
			$item = [
				'id'    => (string)$product['product_id'],
				'name'  => html_entity_decode((string)$product['name'], ENT_QUOTES, 'UTF-8'),
				'price' => (float)$product['price']
			];

			if (!empty($info[$product['product_id']]['brand'])) {
				$item['brand'] = $info[$product['product_id']]['brand'];
			}

			if (!empty($info[$product['product_id']]['category'])) {
				$item['category'] = $info[$product['product_id']]['category'];
			}

			if (isset($product['quantity'])) {
				$item['quantity'] = (int)$product['quantity'];
			}

			$result[] = $item;
		}

		return $result;
	}

	/**
	 * Push of an action with its products in the currency of the visitor.
	 *
	 * @param string                           $action
	 * @param array<int, array<string, mixed>> $products
	 *
	 * @return array<string, mixed>
	 */
	private function getPush(string $action, array $products): array {
		return [
			'ecommerce' => [
				'currencyCode' => $this->getCurrency(),
				$action        => ['products' => $products]
			]
		];
	}

	/**
	 * Price as the store shows it: with the tax if prices are shown with it, in the currency
	 * of the visitor.
	 *
	 * @param float $price
	 * @param int   $tax_class_id
	 *
	 * @return float
	 */
	private function getPrice(float $price, int $tax_class_id): float {
		return round((float)$this->currency->format($this->tax->calculate($price, $tax_class_id, (bool)$this->config->get('config_tax')), $this->getCurrency(), 0, false), 2);
	}

	/**
	 * @return string
	 */
	private function getCurrency(): string {
		return (string)($this->session->data['currency'] ?? $this->config->get('config_currency'));
	}

	/**
	 * @return int
	 */
	private function getCounterId(): int {
		return (int)$this->config->get('analytics_metrika_counter_id');
	}

	/**
	 * The counter is on with e-commerce.
	 *
	 * @return bool
	 */
	private function isEcommerce(): bool {
		return $this->config->get('analytics_metrika_status') && $this->config->get('analytics_metrika_ecommerce') && $this->getCounterId();
	}

	/**
	 * JSON safe inside a script element.
	 *
	 * @param mixed $value
	 *
	 * @return string
	 */
	private function encode(mixed $value): string {
		return (string)json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_PRESERVE_ZERO_FRACTION);
	}
}
