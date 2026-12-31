<?php
/**
 * Plugin Name: Matecosmos - Importador de imágenes
 * Description: Asigna a cada producto de WooCommerce la imagen cuyo nombre coincide con su SKU (carpeta wp-content/matecosmos-imagenes).
 * Version: 1.0.0
 * Author: Agustín Torres
 * Requires Plugins: woocommerce
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MATECOSMOS_IMG_DIR', WP_CONTENT_DIR . '/matecosmos-imagenes' );

/**
 * Agrega la página en Herramientas > Matecosmos: imágenes.
 */
add_action(
	'admin_menu',
	function () {
		add_management_page(
			'Matecosmos: imágenes',
			'Matecosmos: imágenes',
			'manage_woocommerce',
			'matecosmos-imagenes',
			'matecosmos_render_page'
		);
	}
);

/**
 * Dibuja la página de administración.
 */
function matecosmos_render_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}

	echo '<div class="wrap"><h1>Matecosmos: importar imágenes</h1>';

	if ( isset( $_POST['matecosmos_run'] ) && check_admin_referer( 'matecosmos_run' ) ) {
		matecosmos_run_import();
	}

	echo '<p>Carpeta de imágenes: <code>' . esc_html( MATECOSMOS_IMG_DIR ) . '</code></p>';
	echo '<p>Cada archivo debe llamarse como el SKU del producto, por ejemplo <code>MC-MATE-001.jpg</code>. ';
	echo 'Los productos que ya tienen imagen se omiten.</p>';
	echo '<form method="post">';
	wp_nonce_field( 'matecosmos_run' );
	submit_button( 'Importar imágenes', 'primary', 'matecosmos_run' );
	echo '</form></div>';
}

/**
 * Recorre la carpeta y asigna cada imagen al producto con ese SKU.
 */
function matecosmos_run_import() {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$files = array();
	foreach ( array( 'jpg', 'jpeg', 'png', 'webp', 'JPG', 'JPEG', 'PNG', 'WEBP' ) as $ext ) {
		$found = glob( MATECOSMOS_IMG_DIR . '/*.' . $ext );
		if ( $found ) {
			$files = array_merge( $files, $found );
		}
	}

	if ( empty( $files ) ) {
		echo '<div class="notice notice-warning"><p>No se encontraron imágenes en la carpeta.</p></div>';
		return;
	}

	sort( $files );
	echo '<ul>';

	foreach ( $files as $path ) {
		$sku        = pathinfo( $path, PATHINFO_FILENAME );
		$product_id = wc_get_product_id_by_sku( $sku );

		if ( ! $product_id ) {
			printf( '<li>⚠️ %s: no hay un producto con ese SKU.</li>', esc_html( $sku ) );
			continue;
		}

		$product = wc_get_product( $product_id );

		if ( $product->get_image_id() ) {
			printf( '<li>⏭️ %s: ya tiene imagen, se omite.</li>', esc_html( $sku ) );
			continue;
		}

		$tmp = wp_tempnam( $path );
		copy( $path, $tmp );

		$file_array = array(
			'name'     => basename( $path ),
			'tmp_name' => $tmp,
		);

		$attachment_id = media_handle_sideload( $file_array, $product_id, $product->get_name() );

		if ( is_wp_error( $attachment_id ) ) {
			@unlink( $tmp );
			printf(
				'<li>❌ %s: %s</li>',
				esc_html( $sku ),
				esc_html( $attachment_id->get_error_message() )
			);
			continue;
		}

		$product->set_image_id( $attachment_id );
		$product->save();

		printf( '<li>✅ %s: imagen asignada a «%s».</li>', esc_html( $sku ), esc_html( $product->get_name() ) );
	}

	echo '</ul>';
}