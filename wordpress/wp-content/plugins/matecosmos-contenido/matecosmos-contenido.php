<?php
/**
 * Plugin Name: Matecosmos - Contenido
 * Description: Tipos de contenido propios (banners y testimonios), bloque "Consejo matero" y datos de ejemplo. El contenido se edita en WordPress y se muestra en la tienda Next.js.
 * Version: 1.0.0
 * Author: Agustín Torres
 * Text Domain: matecosmos-contenido
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MATECOSMOS_CONTENIDO_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Campos extra de cada tipo de contenido: clave => etiqueta.
 */
function matecosmos_contenido_fields() {
	return array(
		'mc_banner'      => array(
			'mc_cta_texto' => 'Texto del botón',
			'mc_cta_url'   => 'Enlace del botón (ej. /#productos)',
		),
		'mc_testimonio'  => array(
			'mc_localidad' => 'Localidad',
			'mc_puntaje'   => 'Puntaje (1 a 5)',
		),
	);
}

/**
 * Tipos de contenido propios, visibles en la API REST de WordPress.
 */
add_action(
	'init',
	function () {
		register_post_type(
			'mc_banner',
			array(
				'labels'       => array(
					'name'          => 'Banners',
					'singular_name' => 'Banner',
					'add_new_item'  => 'Agregar banner',
					'edit_item'     => 'Editar banner',
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_rest' => true,
				'rest_base'    => 'banners',
				'menu_icon'    => 'dashicons-megaphone',
				'supports'     => array( 'title', 'excerpt' ),
			)
		);

		register_post_type(
			'mc_testimonio',
			array(
				'labels'       => array(
					'name'          => 'Testimonios',
					'singular_name' => 'Testimonio',
					'add_new_item'  => 'Agregar testimonio',
					'edit_item'     => 'Editar testimonio',
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_rest' => true,
				'rest_base'    => 'testimonios',
				'menu_icon'    => 'dashicons-format-quote',
				'supports'     => array( 'title', 'editor' ),
			)
		);

		foreach ( matecosmos_contenido_fields() as $post_type => $fields ) {
			foreach ( array_keys( $fields ) as $key ) {
				register_post_meta(
					$post_type,
					$key,
					array(
						'type'              => 'string',
						'single'            => true,
						'show_in_rest'      => true,
						'sanitize_callback' => 'sanitize_text_field',
						'auth_callback'     => function () {
							return current_user_can( 'edit_posts' );
						},
					)
				);
			}
		}

		register_block_type( MATECOSMOS_CONTENIDO_DIR . 'block' );
	}
);

/**
 * Cuadro de edición con los campos extra.
 */
add_action(
	'add_meta_boxes',
	function () {
		foreach ( array_keys( matecosmos_contenido_fields() ) as $post_type ) {
			add_meta_box( 'mc_campos', 'Datos adicionales', 'matecosmos_render_meta_box', $post_type, 'normal', 'default' );
		}
	}
);

function matecosmos_render_meta_box( WP_Post $post ) {
	wp_nonce_field( 'mc_guardar_' . $post->ID, 'mc_nonce' );
	$fields = matecosmos_contenido_fields()[ $post->post_type ] ?? array();

	foreach ( $fields as $key => $label ) {
		printf(
			'<p><label for="%1$s"><strong>%2$s</strong></label><br><input type="text" class="widefat" id="%1$s" name="%1$s" value="%3$s"></p>',
			esc_attr( $key ),
			esc_html( $label ),
			esc_attr( (string) get_post_meta( $post->ID, $key, true ) )
		);
	}
}

add_action(
	'save_post',
	function ( $post_id ) {
		if ( ! isset( $_POST['mc_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mc_nonce'] ) ), 'mc_guardar_' . $post_id ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$fields = matecosmos_contenido_fields()[ get_post_type( $post_id ) ] ?? array();
		foreach ( array_keys( $fields ) as $key ) {
			if ( isset( $_POST[ $key ] ) ) {
				update_post_meta( $post_id, $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
			}
		}
	}
);

/**
 * Datos de ejemplo: se crean una sola vez al activar el plugin.
 */
register_activation_hook( __FILE__, 'matecosmos_contenido_seed' );

function matecosmos_contenido_seed() {
	if ( get_option( 'matecosmos_contenido_seeded' ) ) {
		return;
	}

	$consejo = function ( $texto ) {
		return "<!-- wp:matecosmos/consejo -->\n<div class=\"wp-block-matecosmos-consejo mc-consejo\"><strong class=\"mc-consejo__titulo\">Consejo matero</strong><p>{$texto}</p></div>\n<!-- /wp:matecosmos/consejo -->";
	};

	$parrafo = function ( $texto ) {
		return "<!-- wp:paragraph -->\n<p>{$texto}</p>\n<!-- /wp:paragraph -->";
	};

	$posts = array(
		array(
			'title'   => 'Cómo curar un mate de calabaza paso a paso',
			'excerpt' => 'Un mate nuevo necesita curarse antes del primer uso. Así se hace en casa, sin vueltas.',
			'content' => $parrafo( 'Curar el mate es prepararlo para que no tenga gusto amargo ni se pudra con el tiempo. Es un proceso simple, pero hay que tener paciencia.' )
				. $parrafo( 'Llená el mate con yerba usada y agua tibia, dejalo reposar entre 24 y 48 horas, raspá el interior con la bombilla y enjuagalo. Repetí hasta que la pulpa suelte sin esfuerzo.' )
				. $consejo( 'Secalo siempre boca abajo después de cada uso para que no se llene de humedad.' ),
		),
		array(
			'title'   => 'Termo de acero o de plástico: cuál conviene',
			'excerpt' => 'Comparamos aislación, peso y durabilidad para que elijas el termo que mejor te rinde.',
			'content' => $parrafo( 'El acero inoxidable de doble pared mantiene el agua caliente muchas horas y aguanta golpes. El plástico es más liviano y más barato, pero pierde temperatura antes.' )
				. $parrafo( 'Si lo usás todos los días y lo llevás al trabajo, el acero se amortiza rápido. Para salidas ocasionales, uno de plástico alcanza.' )
				. $consejo( 'Antes de llenarlo, enjuagalo con agua caliente: el agua se mantiene más tiempo a buena temperatura.' ),
		),
		array(
			'title'   => 'Cinco errores comunes al cebar mate',
			'excerpt' => 'Agua demasiado caliente, bombilla tapada y otros detalles que arruinan la ronda.',
			'content' => $parrafo( 'El agua nunca debería hervir: lo ideal es entre 70 y 80 grados. Si sale burbujeando, la yerba se quema y el mate queda amargo.' )
				. $parrafo( 'Otros errores frecuentes: mover la bombilla todo el tiempo, llenar el mate hasta el borde y no dejar un costado seco para que la yerba se mantenga.' )
				. $consejo( 'Inclinás el mate y cebás siempre por el mismo lado, sin mojar toda la yerba de una vez.' ),
		),
	);

	foreach ( $posts as $post ) {
		wp_insert_post(
			array(
				'post_title'   => $post['title'],
				'post_excerpt' => $post['excerpt'],
				'post_content' => $post['content'],
				'post_status'  => 'publish',
				'post_type'    => 'post',
			)
		);
	}

	$banner = wp_insert_post(
		array(
			'post_title'   => 'Termos y mates para toda la ronda',
			'post_excerpt' => 'Combos pensados para compartir. Mirá los packs de la tienda.',
			'post_status'  => 'publish',
			'post_type'    => 'mc_banner',
		)
	);
	update_post_meta( $banner, 'mc_cta_texto', 'Ver combos' );
	update_post_meta( $banner, 'mc_cta_url', '/#productos' );

	$testimonios = array(
		array( 'María', 'Rosario', '5', 'El termo mantiene el agua caliente todo el día. Llegó rápido y bien embalado.' ),
		array( 'Lucas', 'Córdoba', '5', 'El mate imperial es hermoso y quedó perfecto después de curarlo.' ),
		array( 'Camila', 'Mendoza', '4', 'Muy buena atención. El combo matero fue el regalo ideal.' ),
	);

	foreach ( $testimonios as $t ) {
		$id = wp_insert_post(
			array(
				'post_title'   => $t[0],
				'post_content' => $t[3],
				'post_status'  => 'publish',
				'post_type'    => 'mc_testimonio',
			)
		);
		update_post_meta( $id, 'mc_localidad', $t[1] );
		update_post_meta( $id, 'mc_puntaje', $t[2] );
	}

	update_option( 'matecosmos_contenido_seeded', 1 );
}
