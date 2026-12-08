<?php
namespace Opencart\Catalog\Model\Extension\OcnMetrika\Analytics;
/**
 * Class Metrika
 *
 * Brand and category of products for the e-commerce of Yandex Metrica.
 *
 * @package Opencart\Catalog\Model\Extension\OcnMetrika\Analytics
 */
class Metrika extends \Opencart\System\Engine\Model {
	/**
	 * Brand and category of each product. The category is the deepest enabled category of the
	 * product in the store, as names from the top joined by " / ", at most five levels (the
	 * last ones).
	 *
	 * @param array<int, int> $product_ids
	 *
	 * @return array<int, array{brand: string, category: string}>
	 */
	public function getProducts(array $product_ids): array {
		$product_ids = array_unique(array_filter(array_map('intval', $product_ids)));

		if (!$product_ids) {
			return [];
		}

		$products = [];

		foreach ($product_ids as $product_id) {
			$products[$product_id] = ['brand' => '', 'category' => ''];
		}

		$in = implode(',', $product_ids);

		$query = $this->db->query("SELECT `p`.`product_id`, `m`.`name` FROM `" . DB_PREFIX . "product` `p` JOIN `" . DB_PREFIX . "manufacturer` `m` ON (`m`.`manufacturer_id` = `p`.`manufacturer_id`) WHERE `p`.`product_id` IN (" . $in . ")");

		foreach ($query->rows as $row) {
			$products[(int)$row['product_id']]['brand'] = html_entity_decode((string)$row['name'], ENT_QUOTES, 'UTF-8');
		}

		// Each category of the products with its depth and the names of its path.
		$query = $this->db->query("SELECT `p2c`.`product_id`, `p2c`.`category_id`, MAX(`cp`.`level`) AS `level`, GROUP_CONCAT(`cd`.`name` ORDER BY `cp`.`level` SEPARATOR '\n') AS `names` FROM `" . DB_PREFIX . "product_to_category` `p2c` JOIN `" . DB_PREFIX . "category` `c` ON (`c`.`category_id` = `p2c`.`category_id` AND `c`.`status` = '1') JOIN `" . DB_PREFIX . "category_to_store` `c2s` ON (`c2s`.`category_id` = `p2c`.`category_id` AND `c2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "') JOIN `" . DB_PREFIX . "category_path` `cp` ON (`cp`.`category_id` = `p2c`.`category_id`) JOIN `" . DB_PREFIX . "category_description` `cd` ON (`cd`.`category_id` = `cp`.`path_id` AND `cd`.`language_id` = '" . (int)$this->config->get('config_language_id') . "') WHERE `p2c`.`product_id` IN (" . $in . ") GROUP BY `p2c`.`product_id`, `p2c`.`category_id` ORDER BY `level` DESC, `p2c`.`category_id` ASC");

		$done = [];

		foreach ($query->rows as $row) {
			$product_id = (int)$row['product_id'];

			if (isset($done[$product_id])) {
				continue;
			}

			$done[$product_id] = true;

			$names = array_slice(explode("\n", html_entity_decode((string)$row['names'], ENT_QUOTES, 'UTF-8')), -5);

			$products[$product_id]['category'] = implode(' / ', $names);
		}

		return $products;
	}
}
