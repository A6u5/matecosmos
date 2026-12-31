<?php
/**
 * Plugin Name: Matecosmos - Seguridad
 * Description: Endurecimiento básico de WordPress para el uso headless: sin listado público de usuarios, sin XML-RPC, sin versión visible y sin editor de archivos.
 * Version: 1.0.0
 * Author: Agustín Torres
 * Text Domain: matecosmos-seguridad
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Sin editor de plugins y temas dentro del panel (si alguien entra, no puede inyectar código).
if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
	define( 'DISALLOW_FILE_EDIT', true );
}

// XML-RPC es una puerta vieja que casi nadie necesita: se apaga.
add_filter( 'xmlrpc_enabled', '__return_false' );

// No mostrar la versión de WordPress.
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );

/**
 * La API REST no debe listar usuarios a visitantes anónimos
 * (revelaría nombres de usuario para ataques de fuerza bruta).
 */
add_filter(
	'rest_endpoints',
	function ( $endpoints ) {
		if ( is_user_logged_in() ) {
			return $endpoints;
		}

		foreach ( array_keys( $endpoints ) as $route ) {
			if ( 0 === strpos( $route, '/wp/v2/users' ) ) {
				unset( $endpoints[ $route ] );
			}
		}

		return $endpoints;
	}
);

/**
 * /?author=1 redirige al autor y muestra su nombre de usuario: se bloquea para visitantes.
 */
add_action(
	'template_redirect',
	function () {
		if ( ! is_user_logged_in() && ( is_author() || isset( $_GET['author'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	},
	1
);

// Cabeceras de seguridad básicas.
add_action(
	'send_headers',
	function () {
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		header( 'Permissions-Policy: camera=(), microphone=(), geolocation=()' );
	}
);
