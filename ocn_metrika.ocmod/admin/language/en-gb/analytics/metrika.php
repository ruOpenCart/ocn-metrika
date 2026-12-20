<?php
// Heading
$_['heading_title']                 = 'OCN: Yandex Metrica';

// Text
$_['text_extension']                = 'Extensions';
$_['text_success']                  = 'Success: You have modified Yandex Metrica!';
$_['text_edit']                     = 'Edit Yandex Metrica';
$_['text_options']                  = 'Counter';
$_['text_ecommerce']                = 'E-commerce';
$_['text_webmaster']                = 'Yandex Webmaster';
$_['text_consent_on']               = 'The store has a cookie banner (<a href="%s">System > Settings</a>, the Option tab, Cookie Policy): the counter works for those who accept cookies, from the very page where they accept, so Metrica sees where the visitor came from. Those who do not accept are not counted.';
$_['text_consent_off']              = 'The store has no cookie banner (<a href="%s">System > Settings</a>, the Option tab, Cookie Policy): the counter works for every visitor at once. Metrica sets its own cookies, asking for consent is better.';

// Entry
$_['entry_store']                   = 'Store';
$_['entry_status']                  = 'Status';
$_['entry_counter_id']              = 'Counter number';
$_['entry_clickmap']                = 'Click map';
$_['entry_track_links']             = 'Outbound links and downloads';
$_['entry_accurate_track_bounce']   = 'Accurate bounce rate';
$_['entry_webvisor']                = 'Session Replay';
$_['entry_ecommerce']               = 'Send the data';
$_['entry_verification']            = 'Verification code';

// Help
$_['help_store_inherit']            = 'This store has no settings of its own and takes those of the default store. Save to give it its own.';
$_['help_counter_id']               = 'The number from the list of counters at metrika.yandex.ru. The whole code of the counter can be pasted, the number is taken from it and the extension adds the code.';
$_['help_clickmap']                 = 'Where visitors click.';
$_['help_track_links']              = 'Clicks on links to other sites and file downloads.';
$_['help_accurate_track_bounce']    = 'A visit is not a bounce if the visitor stays on the page for more than 15 seconds.';
$_['help_webvisor']                 = 'Recordings of what visitors do on the pages. If you turn it on, name Metrica and Session Replay in the privacy policy.';
$_['help_ecommerce']                = 'Product views, adds to and removes from the cart, purchases, with the price in the currency of the customer, the brand and the category. In Metrica turn on E-commerce in the settings of the counter, container dataLayer.';
$_['help_verification']             = 'For the rights to the site in Yandex Webmaster, the meta tag method: the content of the tag &lt;meta name="yandex-verification" content="…"/&gt; or the whole tag. The tag goes on every page, without the cookie consent too: it is not a counter.';

// Error
$_['error_permission']              = 'Warning: You do not have permission to modify Yandex Metrica!';
$_['error_counter_id']              = 'The counter number has digits only!';
$_['error_counter_id_required']     = 'Enter the counter number or turn the extension off!';
$_['error_verification']            = 'The verification code has Latin letters, digits, "-" and "_"!';

$_['text_ocn_menu'] = 'Metrica';
$_['tab_general'] = 'Settings';
$_['tab_version'] = 'Version';
$_['error_store'] = 'Store not found.';
