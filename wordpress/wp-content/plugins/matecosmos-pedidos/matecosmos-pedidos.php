<?php
/**
 * Plugin Name: Matecosmos - API de pedidos
 * Description: Endpoints REST protegidos por token para que el backend (Laravel) cree pedidos en WooCommerce y registre su pago.
 * Version: 1.3.0
 * Author: Agustín Torres
 * Requires Plugins: woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registra:
 *  - POST /wp-json/matecosmos/v1/orders              (crear pedido)
 *  - POST /wp-json/matecosmos/v1/orders/{id}/payment (registrar resultado del pago)
 *  - GET  /wp-json/matecosmos/v1/stock               (stock de productos, para el panel)
 *  - POST /wp-json/matecosmos/v1/orders/{id}/shipping (agrega el costo de envío al pedido)
 */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'matecosmos/v1',
			'/orders',
			array(
				'methods'             => 'POST',
				'callback'            => 'matecosmos_create_order',
				'permission_callback' => 'matecosmos_check_token',
			)
		);

		register_rest_route(
			'matecosmos/v1',
			'/orders/(?P<id>\d+)/payment',
			array(
				'methods'             => 'POST',
				'callback'            => 'matecosmos_register_payment',
				'permission_callback' => 'matecosmos_check_token',
			)
		);

		register_rest_route(
			'matecosmos/v1',
			'/orders/(?P<id>\d+)/shipping',
			array(
				'methods'             => 'POST',
				'callback'            => 'matecosmos_set_shipping',
				'permission_callback' => 'matecosmos_check_token',
			)
		);

		register_rest_route(
			'matecosmos/v1',
			'/stock',
			array(
				'methods'             => 'GET',
				'callback'            => 'matecosmos_get_stock',
				'permission_callback' => 'matecosmos_check_token',
			)
		);
	}
);

/**
 * Verifica el token secreto compartido con Laravel (cabecera X-Matecosmos-Token).
 */
function matecosmos_check_token( WP_REST_Request $request ) {
	$expected = (string) getenv( 'MATECOSMOS_API_TOKEN' );
	$received = (string) $request->get_header( 'X-Matecosmos-Token' );

	if ( '' === $expected ) {
		return new WP_Error(
			'matecosmos_no_token',
			'El token no está configurado en el servidor.',
			array( 'status' => 500 )
		);
	}

	if ( ! hash_equals( $expected, $received ) ) {
		return new WP_Error(
			'matecosmos_forbidden',
			'Token inválido.',
			array( 'status' => 401 )
		);
	}

	return true;
}

/**
 * Crea un pedido en WooCommerce a partir de los productos y datos del cliente.
 * Los precios salen siempre de WooCommerce: nunca se confía en los que envía el cliente.
 */
function matecosmos_create_order( WP_REST_Request $request ) {
	$params   = (array) $request->get_json_params();
	$items    = isset( $params['items'] ) && is_array( $params['items'] ) ? $params['items'] : array();
	$customer = isset( $params['customer'] ) && is_array( $params['customer'] ) ? $params['customer'] : array();

	if ( empty( $items ) ) {
		return new WP_Error( 'matecosmos_empty', 'El pedido no tiene productos.', array( 'status' => 422 ) );
	}

	$order = wc_create_order( array( 'created_via' => 'matecosmos-api' ) );

	if ( is_wp_error( $order ) ) {
		return $order;
	}

	foreach ( $items as $item ) {
		$product_id = absint( $item['product_id'] ?? 0 );
		$quantity   = max( 1, absint( $item['quantity'] ?? 1 ) );
		$product    = $product_id ? wc_get_product( $product_id ) : false;

		if ( ! $product || ! $product->is_purchasable() ) {
			$order->delete( true );
			return new WP_Error(
				'matecosmos_bad_product',
				'Producto inválido: ' . $product_id,
				array( 'status' => 422 )
			);
		}

		if ( $product->is_type( 'variable' ) ) {
			$order->delete( true );
			return new WP_Error(
				'matecosmos_variant_required',
				'Elegí una variante de «' . $product->get_name() . '».',
				array( 'status' => 422 )
			);
		}

		if ( ! $product->is_in_stock() || ( $product->managing_stock() && ! $product->has_enough_stock( $quantity ) ) ) {
			$order->delete( true );
			return new WP_Error(
				'matecosmos_no_stock',
				'No hay stock suficiente de «' . $product->get_name() . '».',
				array( 'status' => 422 )
			);
		}

		$order->add_product( $product, $quantity );
	}

	$address = array(
		'first_name' => sanitize_text_field( $customer['first_name'] ?? '' ),
		'last_name'  => sanitize_text_field( $customer['last_name'] ?? '' ),
		'email'      => sanitize_email( $customer['email'] ?? '' ),
		'phone'      => sanitize_text_field( $customer['phone'] ?? '' ),
		'address_1'  => sanitize_text_field( $customer['address_1'] ?? '' ),
		'city'       => sanitize_text_field( $customer['city'] ?? '' ),
		'state'      => sanitize_text_field( $customer['state'] ?? '' ),
		'postcode'   => sanitize_text_field( $customer['postcode'] ?? '' ),
		'country'    => 'AR',
	);

	$order->set_address( $address, 'billing' );
	$order->set_address( $address, 'shipping' );
	$order->calculate_totals();
	$order->set_status( 'pending' );
	$order->save();
	$order->add_order_note( 'Pedido creado desde la tienda Matecosmos (Next.js + Laravel).' );

	$lines = array();
	foreach ( $order->get_items() as $line ) {
		$lines[] = array(
			'name'     => $line->get_name(),
			'quantity' => $line->get_quantity(),
			'total'    => (float) $line->get_total(),
		);
	}

	$response = rest_ensure_response(
		array(
			'id'       => $order->get_id(),
			'status'   => $order->get_status(),
			'total'    => (float) $order->get_total(),
			'currency' => $order->get_currency(),
			'items'    => $lines,
		)
	);
	$response->set_status( 201 );

	return $response;
}

/**
 * Registra el resultado de un pago en un pedido existente.
 * Body JSON: { result: approved|rejected|cancelled, transaction_id, method }
 * Es idempotente: si el pedido ya está pagado, no hace nada.
 */
function matecosmos_register_payment( WP_REST_Request $request ) {
	$order = wc_get_order( absint( $request['id'] ) );

	if ( ! $order || 'matecosmos-api' !== $order->get_created_via() ) {
		return new WP_Error( 'matecosmos_not_found', 'Pedido no encontrado.', array( 'status' => 404 ) );
	}

	$params         = (array) $request->get_json_params();
	$result         = sanitize_key( $params['result'] ?? '' );
	$transaction_id = sanitize_text_field( (string) ( $params['transaction_id'] ?? '' ) );
	$method         = sanitize_text_field( (string) ( $params['method'] ?? 'Mercado Pago' ) );

	if ( ! in_array( $result, array( 'approved', 'rejected', 'cancelled' ), true ) ) {
		return new WP_Error( 'matecosmos_bad_result', 'Resultado de pago inválido.', array( 'status' => 422 ) );
	}

	if ( 'approved' === $result ) {
		if ( ! $order->is_paid() ) {
			$order->set_payment_method_title( $method );
			$order->payment_complete( $transaction_id );
			$order->add_order_note( 'Pago aprobado en ' . $method . '. ID de operación: ' . $transaction_id );
		}
	} elseif ( $order->has_status( 'pending' ) ) {
		$order->update_status( 'failed', 'Pago ' . $result . ' en ' . $method . '. ' );
	}

	return rest_ensure_response(
		array(
			'id'     => $order->get_id(),
			'status' => $order->get_status(),
		)
	);
}

/**
 * Lista el stock de cada producto vendible (productos simples y variaciones).
 */
function matecosmos_get_stock() {
	$rows     = array();
	$products = wc_get_products(
		array(
			'status' => 'publish',
			'limit'  => -1,
		)
	);

	foreach ( $products as $product ) {
		$sellable = $product->is_type( 'variable' )
			? array_filter( array_map( 'wc_get_product', $product->get_children() ) )
			: array( $product );

		foreach ( $sellable as $item ) {
			$rows[] = array(
				'id'       => $item->get_id(),
				'name'     => $item->get_name(),
				'sku'      => $item->get_sku(),
				'managed'  => (bool) $item->managing_stock(),
				'quantity' => $item->managing_stock() ? (int) $item->get_stock_quantity() : null,
				'in_stock' => $item->is_in_stock(),
			);
		}
	}

	return rest_ensure_response( array( 'data' => $rows ) );
}

/**
 * Agrega (o reemplaza) el costo de envío de un pedido pendiente y recalcula el total.
 * Body JSON: { label: "Envío a ...", total: 5500 }
 */
function matecosmos_set_shipping( WP_REST_Request $request ) {
	$order = wc_get_order( absint( $request['id'] ) );

	if ( ! $order || 'matecosmos-api' !== $order->get_created_via() ) {
		return new WP_Error( 'matecosmos_not_found', 'Pedido no encontrado.', array( 'status' => 404 ) );
	}

	if ( ! $order->has_status( 'pending' ) ) {
		return new WP_Error( 'matecosmos_not_pending', 'Solo se puede cambiar el envío de un pedido pendiente.', array( 'status' => 409 ) );
	}

	$params = (array) $request->get_json_params();
	$label  = sanitize_text_field( (string) ( $params['label'] ?? 'Envío' ) );
	$total  = isset( $params['total'] ) ? (float) $params['total'] : -1;

	if ( $total < 0 ) {
		return new WP_Error( 'matecosmos_bad_shipping', 'El costo de envío no es válido.', array( 'status' => 422 ) );
	}

	foreach ( $order->get_items( 'shipping' ) as $item_id => $item ) {
		$order->remove_item( $item_id );
	}

	$shipping = new WC_Order_Item_Shipping();
	$shipping->set_method_title( $label );
	$shipping->set_method_id( 'matecosmos_envio' );
	$shipping->set_total( $total );
	$order->add_item( $shipping );

	$order->calculate_totals();
	$order->save();
	$order->add_order_note( 'Envío agregado: ' . $label . ' (' . wc_format_decimal( $total ) . ').' );

	return rest_ensure_response(
		array(
			'id'    => $order->get_id(),
			'total' => (float) $order->get_total(),
		)
	);
}
