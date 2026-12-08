<?php
// Events and default settings of the ocn_metrika extension.
// Read by admin/controller/analytics/metrika.php and by ocn/re/build.php,
// which writes the same rows into the install SQL of the Russian Edition.

// The counter itself is an analytics extension: common/header of OpenCart loads it once the
// visitor has accepted cookies (or when the store has no cookie policy page).
$_['ocn_metrika_events'] = [
	[
		'code'        => 'ocn_metrika_cookie',
		'description' => 'Yandex Metrica counter that starts on the same page when the visitor accepts cookies in the banner.',
		'trigger'     => 'catalog/view/common/cookie/after',
		'action'      => 'extension/ocn_metrika/analytics/metrika.banner',
		'status'      => 1,
		'sort_order'  => 0
	],
	[
		'code'        => 'ocn_metrika_verification',
		'description' => 'Meta tag yandex-verification of Yandex Webmaster in the page head.',
		'trigger'     => 'catalog/view/common/header/after',
		'action'      => 'extension/ocn_metrika/analytics/metrika.verification',
		'status'      => 1,
		'sort_order'  => 0
	],
	[
		'code'        => 'ocn_metrika_purchase',
		'description' => 'The order of the success page for the e-commerce purchase of Yandex Metrica.',
		'trigger'     => 'catalog/controller/checkout/success/before',
		'action'      => 'extension/ocn_metrika/analytics/metrika.purchase',
		'status'      => 1,
		'sort_order'  => 0
	]
];

// Cart changes for e-commerce add and remove: the cart before and after the action.
foreach (['checkout/cart.add', 'checkout/cart.edit', 'checkout/cart.remove', 'common/cart.remove'] as $route) {
	$code = 'ocn_metrika_' . str_replace(['/', '.'], '_', $route);

	$_['ocn_metrika_events'][] = [
		'code'        => $code . '_before',
		'description' => 'The cart before a change, for the e-commerce of Yandex Metrica.',
		'trigger'     => 'catalog/controller/' . $route . '/before',
		'action'      => 'extension/ocn_metrika/analytics/metrika.cartBefore',
		'status'      => 1,
		'sort_order'  => 0
	];

	$_['ocn_metrika_events'][] = [
		'code'        => $code . '_after',
		'description' => 'E-commerce add or remove of Yandex Metrica in the answer of a cart change.',
		'trigger'     => 'catalog/controller/' . $route . '/after',
		'action'      => 'extension/ocn_metrika/analytics/metrika.cartAfter',
		'status'      => 1,
		'sort_order'  => 0
	];
}

// status: the counter is on; counter_id: number of the counter; clickmap, track_links,
// accurate_track_bounce, webvisor: options of the counter; ecommerce: the dataLayer events;
// verification: the code of the yandex-verification meta tag, shown even with the counter off.
$_['ocn_metrika_settings'] = [
	'analytics_metrika_status'                => '0',
	'analytics_metrika_counter_id'            => '',
	'analytics_metrika_clickmap'              => '1',
	'analytics_metrika_track_links'           => '1',
	'analytics_metrika_accurate_track_bounce' => '1',
	'analytics_metrika_webvisor'              => '0',
	'analytics_metrika_ecommerce'             => '1',
	'analytics_metrika_verification'          => ''
];
