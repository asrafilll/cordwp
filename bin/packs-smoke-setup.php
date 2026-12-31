<?php
/**
 * Fixtures for bin/packs-smoke.mjs, run with `wp eval-file` in the wp-env dev site.
 * Prints JSON. Each part runs only when its plugin is active.
 *
 * @package Sitetwine
 */

$sitetwine_out = array();

// Polylang: two languages.
if ( function_exists( 'PLL' ) && isset( PLL()->model->languages ) ) {
	foreach ( array( 'en_US', 'fr_FR' ) as $sitetwine_locale ) {
		if ( ! PLL()->model->languages->get( substr( $sitetwine_locale, 0, 2 ) ) ) {
			PLL()->model->languages->add(
				array(
					'locale'         => $sitetwine_locale,
					'no_default_cat' => true,
				)
			);
		}
	}
	PLL()->model->clean_languages_cache();
	$sitetwine_out['languages'] = pll_languages_list();
}

// ACF: a field group for posts, stored in the database.
if ( function_exists( 'acf_import_field_group' ) && function_exists( 'acf_get_field_group' ) && ! acf_get_field_group( 'group_tp_smoke' ) ) {
	acf_import_field_group(
		array(
			'key'      => 'group_tp_smoke',
			'title'    => 'Sitetwine smoke',
			'fields'   => array(
				array(
					'key'   => 'field_tp_smoke_subtitle',
					'name'  => 'sitetwine_subtitle',
					'label' => 'Subtitle',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_tp_smoke_rating',
					'name'  => 'sitetwine_rating',
					'label' => 'Rating',
					'type'  => 'number',
					'min'   => 0,
					'max'   => 10,
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'post',
					),
				),
			),
		)
	);
}

// WooCommerce: one processing order with contact and payment data.
if ( function_exists( 'wc_create_order' ) ) {
	$sitetwine_product = new WC_Product_Simple();
	$sitetwine_product->set_props(
		array(
			'name'          => 'Smoke mug',
			'regular_price' => '9',
			'status'        => 'publish',
		)
	);
	$sitetwine_product->save();
	$sitetwine_order = wc_create_order();
	$sitetwine_order->set_billing_first_name( 'Smoke' );
	$sitetwine_order->set_billing_email( 'smoke@example.com' );
	$sitetwine_order->set_billing_phone( '+1 555 0100' );
	$sitetwine_order->set_payment_method( 'bacs' );
	$sitetwine_order->set_transaction_id( 'TX-SMOKE-SECRET' );
	$sitetwine_order->add_product( $sitetwine_product, 1 );
	$sitetwine_order->calculate_totals();
	$sitetwine_order->set_status( 'processing' );
	$sitetwine_order->save();
	$sitetwine_out['order_id'] = $sitetwine_order->get_id();
}

echo wp_json_encode( $sitetwine_out );
