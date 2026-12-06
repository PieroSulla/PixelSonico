<?php
/**
 * Plugin Name:       Game Zone – Sitio
 * Description:       Crea automáticamente el sitio de una tienda y zona gamer con estilo minimalista: Inicio, Nosotros, Servicios, Catálogo, Blog con entradas y categorías, Contacto (con WPForms si está activo), páginas legales, Libro de Reclamaciones, menú, pie de página, logo e icono. Los datos se editan en Ajustes → Game Zone.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * License:           GPL-2.0-or-later
 * Text Domain:       game-zone-sitio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GZ_VERSION', '1.0.0' );
define( 'GZ_DIR', plugin_dir_path( __FILE__ ) );
define( 'GZ_URL', plugin_dir_url( __FILE__ ) );

/* =========================================================================
 * Datos del negocio (Ajustes → Game Zone)
 * ====================================================================== */

function gz_defaults() {
	return array(
		'nombre'   => 'Pixel Sonico',
		'razon'    => '',
		'ruc'      => '20614873925',
		'tel'      => '+51 998 319 733',
		'wa'       => '51998319733',
		'email'    => 'pixel.sonico14@gmail.com',
		'dir'      => 'Av. Nicolás Ayllón 4520, Ate, Lima',
		'horario'  => 'Lunes a sábado de 9:00 a. m. a 9:00 p. m.',
		'garantia' => '15 días',
		'tarifa'   => 'Desde S/ 7 por hora',
	);
}

// Quién figura como responsable: razón social (con nombre comercial) o solo el nombre comercial.
function gz_titular( $con_comercial = true ) {
	$d = gz_datos();
	if ( $d['razon'] && $d['razon'] !== $d['nombre'] ) {
		return $con_comercial ? $d['razon'] . ' (nombre comercial ' . $d['nombre'] . ')' : $d['razon'];
	}
	return $d['nombre'];
}

// Aviso en el panel mientras falte el RUC (lo exige el Libro de Reclamaciones).
add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'manage_options' ) || gz_datos()['ruc'] ) {
			return;
		}
		echo '<div class="notice notice-warning"><p><strong>Game Zone:</strong> falta el RUC del negocio. El Libro de Reclamaciones lo exige. Complétalo en <a href="' . esc_url( admin_url( 'options-general.php?page=game-zone' ) ) . '">Ajustes → Game Zone</a>.</p></div>';
	}
);

function gz_datos() {
	$guardado = get_option( 'gz_datos', array() );
	// Si quedaron guardados los datos de ejemplo antiguos (Game Zone), se usan los actuales.
	if ( is_array( $guardado ) && isset( $guardado['tel'] ) && '+51 955 214 870' === $guardado['tel'] ) {
		delete_option( 'gz_datos' );
		$guardado = array();
	}
	return wp_parse_args( is_array( $guardado ) ? $guardado : array(), gz_defaults() );
}

/**
 * Páginas del sitio. 'menu' => aparece en el menú principal. 'desc' => descripción para buscadores.
 */
function gz_paginas() {
	return array(
		'inicio'              => array( 'titulo' => 'Inicio', 'orden' => 1, 'menu' => true, 'desc' => 'Tienda y zona gamer: alquiler de cabinas por horas, venta de consolas, videojuegos y accesorios, mantenimiento y torneos.' ),
		'nosotros'            => array( 'titulo' => 'Nosotros', 'orden' => 2, 'menu' => true, 'desc' => 'Conoce el equipo de ' . gz_datos()['nombre'] . ', nuestros valores, misión y visión.' ),
		'servicios'           => array( 'titulo' => 'Servicios', 'orden' => 3, 'menu' => true, 'desc' => 'Zona gamer por horas, venta de consolas y videojuegos, mantenimiento, torneos y membresías. Cotiza o reserva por WhatsApp.' ),
		'catalogo'            => array( 'titulo' => 'Catálogo', 'orden' => 4, 'menu' => true, 'desc' => 'Consolas, mandos, audífonos, sillas gamer, teclados y tarjetas digitales.' ),
		'blog'                => array( 'titulo' => 'Blog', 'orden' => 5, 'menu' => true, 'desc' => 'Guías, consejos y noticias para la comunidad gamer.' ),
		'contacto'            => array( 'titulo' => 'Contacto', 'orden' => 6, 'menu' => true, 'desc' => 'Escríbenos por WhatsApp, llámanos o visita ' . gz_datos()['nombre'] . '. Reserva tu cabina o consulta por un producto.' ),
		'privacidad'          => array( 'titulo' => 'Política de privacidad', 'orden' => 7, 'menu' => false, 'desc' => 'Cómo tratamos tus datos personales.' ),
		'terminos'            => array( 'titulo' => 'Términos y condiciones', 'orden' => 8, 'menu' => false, 'desc' => 'Condiciones de uso de la zona gamer, ventas y garantía.' ),
		'libro-reclamaciones' => array( 'titulo' => 'Libro de Reclamaciones', 'orden' => 9, 'menu' => false, 'desc' => 'Libro de Reclamaciones virtual conforme a la Ley N.° 29571.' ),
	);
}

/* =========================================================================
 * Al activar: crear todo el sitio
 * ====================================================================== */

register_activation_hook( __FILE__, 'gz_activar' );

function gz_activar() {
	if ( false === get_option( 'gz_datos', false ) ) {
		add_option( 'gz_datos', gz_defaults() );
	}
	gz_registrar_reclamos();
	gz_configurar_sitio( true );
}

function gz_configurar_sitio( $poner_logo = false ) {
	$ids = gz_crear_paginas();

	// Ajustes → Lectura: Inicio estática y Blog como página de entradas.
	if ( ! empty( $ids['inicio'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $ids['inicio'] );
	}
	if ( ! empty( $ids['blog'] ) ) {
		update_option( 'page_for_posts', $ids['blog'] );
	}
	if ( ! empty( $ids['privacidad'] ) ) {
		update_option( 'wp_page_for_privacy_policy', $ids['privacidad'] );
	}
	update_option( 'posts_per_page', 6 );

	if ( '' === (string) get_option( 'permalink_structure' ) ) {
		global $wp_rewrite;
		$wp_rewrite->set_permalink_structure( '/%postname%/' );
	}
	flush_rewrite_rules( true );

	$d = gz_datos();
	update_option( 'blogname', $d['nombre'] );
	update_option( 'blogdescription', 'Tu zona gamer' );

	$logo         = gz_importar_imagen( 'logo-gamezone.png', 'Logo de ' . $d['nombre'] );
	$icono        = gz_importar_imagen( 'icono-gamezone.png', 'Icono de ' . $d['nombre'] );
	$logo_actual  = (int) get_theme_mod( 'custom_logo' );
	$icono_actual = (int) get_option( 'site_icon' );
	if ( $logo && ( $poner_logo || ! $logo_actual || get_post_meta( $logo_actual, '_gz_recurso', true ) ) ) {
		set_theme_mod( 'custom_logo', $logo );
	}
	if ( $icono && ( $poner_logo || ! $icono_actual || get_post_meta( $icono_actual, '_gz_recurso', true ) ) ) {
		update_option( 'site_icon', $icono );
	}

	gz_crear_entradas();
	gz_quitar_ejemplos();
	gz_crear_menu( $ids );
	gz_ajustes_astra();
	gz_crear_formulario_wpforms();
	update_option( 'gz_configurado', time() );
}

function gz_crear_paginas() {
	$ids        = array();
	$tenia_kses = has_filter( 'content_save_pre', 'wp_filter_post_kses' );
	kses_remove_filters();

	foreach ( gz_paginas() as $slug => $p ) {
		$archivo   = GZ_DIR . 'contenido/' . $slug . '.html';
		$contenido = file_exists( $archivo ) ? file_get_contents( $archivo ) : ''; // La página Blog va vacía: WordPress muestra ahí las entradas.
		$datos     = array(
			'post_title'     => $p['titulo'],
			'post_name'      => $slug,
			'post_content'   => $contenido,
			'post_excerpt'   => $p['desc'],
			'post_status'    => 'publish',
			'post_type'      => 'page',
			'menu_order'     => $p['orden'],
			'comment_status' => 'closed',
			'ping_status'    => 'closed',
		);
		$existe = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $existe ) {
			$datos['ID'] = $existe->ID; // WordPress guarda la versión anterior en Revisiones.
			$id          = wp_update_post( wp_slash( $datos ), true );
		} else {
			$id = wp_insert_post( wp_slash( $datos ), true );
		}
		if ( is_wp_error( $id ) || ! $id ) {
			continue;
		}
		if ( 'blog' !== $slug ) {
			update_post_meta( $id, '_gz_pagina', $slug );
			$meta_astra = array(
				'site-sidebar-layout'     => 'no-sidebar',
				'site-content-layout'     => 'page-builder',
				'ast-site-content-layout' => 'full-width-container',
				'site-content-style'      => 'unboxed',
				'site-sidebar-style'      => 'unboxed',
				'site-post-title'         => 'disabled',
				'ast-title-bar-display'   => 'disabled',
			);
			foreach ( $meta_astra as $k => $v ) {
				update_post_meta( $id, $k, $v );
			}
		}
		$ids[ $slug ] = (int) $id;
	}

	if ( $tenia_kses ) {
		kses_init_filters();
	}
	return $ids;
}

/* ---------- Blog: categorías y entradas ---------- */

function gz_crear_entradas() {
	$archivo = GZ_DIR . 'contenido/entradas.json';
	if ( ! file_exists( $archivo ) ) {
		return;
	}
	$data = json_decode( file_get_contents( $archivo ), true );
	if ( ! is_array( $data ) ) {
		return;
	}
	$cats = array();
	foreach ( $data['categorias'] as $slug => $nombre ) {
		$term = get_term_by( 'slug', $slug, 'category' );
		if ( ! $term ) {
			$nuevo = wp_insert_term( $nombre, 'category', array( 'slug' => $slug ) );
			$cats[ $slug ] = is_wp_error( $nuevo ) ? 0 : (int) $nuevo['term_id'];
		} else {
			$cats[ $slug ] = (int) $term->term_id;
		}
	}

	foreach ( $data['entradas'] as $e ) {
		$ya = get_posts(
			array(
				'post_type'   => 'post',
				'post_status' => 'any',
				'meta_key'    => '_gz_entrada',
				'meta_value'  => $e['slug'],
				'numberposts' => 1,
				'fields'      => 'ids',
			)
		);
		$fecha = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - ( (int) $e['dias'] * DAY_IN_SECONDS ) );
		$post  = array(
			'post_title'     => $e['titulo'],
			'post_name'      => $e['slug'],
			'post_content'   => $e['contenido'],
			'post_excerpt'   => $e['resumen'],
			'post_status'    => 'publish',
			'post_type'      => 'post',
			'post_category'  => ! empty( $cats[ $e['cat'] ] ) ? array( $cats[ $e['cat'] ] ) : array(),
			'comment_status' => 'open',
		);
		if ( $ya ) {
			$post['ID'] = $ya[0];
			$id         = wp_update_post( wp_slash( $post ) );
		} else {
			$post['post_date'] = $fecha;
			$id                = wp_insert_post( wp_slash( $post ) );
			if ( $id && ! is_wp_error( $id ) ) {
				update_post_meta( $id, '_gz_entrada', $e['slug'] );
			}
		}
		// Imagen destacada (se ve en el blog y en Inicio).
		if ( $id && ! is_wp_error( $id ) && ! empty( $e['img'] ) ) {
			$actual = (int) get_post_thumbnail_id( $id );
			if ( ! $actual || get_post_meta( $actual, '_gz_recurso', true ) ) {
				$img = gz_importar_imagen( 'img/' . $e['img'], $e['titulo'] );
				if ( $img ) {
					set_post_thumbnail( $id, $img );
				}
			}
		}
	}
}

// Envía a la papelera la entrada y la página de ejemplo de WordPress si nunca se editaron.
function gz_quitar_ejemplos() {
	foreach ( array( array( 'post', 'hello-world' ), array( 'post', 'hola-mundo' ), array( 'page', 'sample-page' ), array( 'page', 'pagina-ejemplo' ) ) as $par ) {
		$p = get_page_by_path( $par[1], OBJECT, $par[0] );
		if ( $p && 'publish' === $p->post_status && $p->post_modified === $p->post_date ) {
			wp_trash_post( $p->ID );
		}
	}
}

function gz_importar_imagen( $archivo, $titulo ) {
	$ya = get_posts(
		array(
			'post_type'   => 'attachment',
			'post_status' => 'inherit',
			'meta_key'    => '_gz_recurso',
			'meta_value'  => $archivo,
			'numberposts' => 1,
			'fields'      => 'ids',
		)
	);
	if ( $ya ) {
		return (int) $ya[0];
	}
	$ruta = GZ_DIR . 'assets/' . $archivo;
	if ( ! file_exists( $ruta ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	$subida = wp_upload_bits( basename( $archivo ), null, file_get_contents( $ruta ) );
	if ( ! empty( $subida['error'] ) ) {
		return 0;
	}
	$tipo = wp_check_filetype( $subida['file'] );
	$id   = wp_insert_attachment(
		array(
			'post_mime_type' => $tipo['type'],
			'post_title'     => $titulo,
			'post_status'    => 'inherit',
		),
		$subida['file']
	);
	if ( is_wp_error( $id ) || ! $id ) {
		return 0;
	}
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $subida['file'] ) );
	update_post_meta( $id, '_gz_recurso', $archivo );
	update_post_meta( $id, '_wp_attachment_image_alt', $titulo );
	return (int) $id;
}

/* ---------- Menú principal ---------- */

function gz_crear_menu( $ids ) {
	$nombre  = 'Menú Game Zone';
	$menu    = wp_get_nav_menu_object( $nombre );
	$menu_id = $menu ? (int) $menu->term_id : wp_create_nav_menu( $nombre );
	if ( is_wp_error( $menu_id ) || ! $menu_id ) {
		return;
	}
	foreach ( (array) wp_get_nav_menu_items( $menu_id ) as $item ) {
		wp_delete_post( $item->ID, true );
	}
	$pos = 1;
	foreach ( gz_paginas() as $slug => $p ) {
		if ( empty( $p['menu'] ) || empty( $ids[ $slug ] ) ) {
			continue;
		}
		wp_update_nav_menu_item(
			$menu_id,
			0,
			array(
				'menu-item-title'     => $p['titulo'],
				'menu-item-object'    => 'page',
				'menu-item-object-id' => $ids[ $slug ],
				'menu-item-type'      => 'post_type',
				'menu-item-status'    => 'publish',
				'menu-item-position'  => $pos++,
			)
		);
	}
	$ubicaciones = get_theme_mod( 'nav_menu_locations', array() );
	$registradas = get_registered_nav_menus();
	foreach ( array( 'primary', 'mobile_menu', 'menu-1', 'top', 'main' ) as $loc ) {
		if ( isset( $registradas[ $loc ] ) ) {
			$ubicaciones[ $loc ] = $menu_id;
		}
	}
	if ( empty( $ubicaciones ) ) {
		$ubicaciones[ $registradas ? key( $registradas ) : 'primary' ] = $menu_id;
	}
	set_theme_mod( 'nav_menu_locations', $ubicaciones );
}

function gz_ajustes_astra() {
	if ( 'astra' !== get_template() ) {
		return;
	}
	$a = get_option( 'astra-settings', array() );
	if ( ! is_array( $a ) ) {
		$a = array();
	}
	$a['display-site-tagline-responsive']  = array( 'desktop' => 0, 'tablet' => 0, 'mobile' => 0 );
	$a['ast-header-responsive-logo-width'] = array( 'desktop' => 44, 'tablet' => 40, 'mobile' => 38 );
	$a['blog-post-structure']              = array( 'title-meta', 'excerpt', 'read-more' );
	update_option( 'astra-settings', $a );
}

/* =========================================================================
 * WPForms: formulario de contacto.
 * Si WPForms está activo, la página Contacto usa su formulario.
 * Si no, usa el formulario que abre WhatsApp.
 * ====================================================================== */

add_action( 'admin_init', 'gz_crear_formulario_wpforms' );

function gz_crear_formulario_wpforms() {
	if ( ! function_exists( 'wpforms' ) ) {
		return;
	}
	$id = (int) get_option( 'gz_wpforms_id' );
	if ( $id && 'wpforms' === get_post_type( $id ) ) {
		return;
	}
	$campos = array(
		array( 'type' => 'name', 'label' => 'Nombre', 'format' => 'simple' ),
		array( 'type' => 'email', 'label' => 'Correo electrónico' ),
		array(
			'type'    => 'select',
			'label'   => '¿Qué te interesa?',
			'choices' => array(
				'1' => array( 'label' => 'Reservar la zona gamer' ),
				'2' => array( 'label' => 'Comprar un producto' ),
				'3' => array( 'label' => 'Soporte técnico' ),
				'4' => array( 'label' => 'Torneos y eventos' ),
				'5' => array( 'label' => 'Otro' ),
			),
		),
		array( 'type' => 'textarea', 'label' => 'Cuéntanos más' ),
	);
	$fields = array();
	foreach ( $campos as $i => $f ) {
		$fields[ (string) $i ] = array_merge( array( 'id' => (string) $i, 'required' => '1', 'size' => 'large' ), $f );
	}
	$data = array(
		'fields'   => $fields,
		'field_id' => count( $fields ),
		'settings' => array(
			'form_title'             => 'Formulario de contacto',
			'form_desc'              => '',
			'submit_text'            => 'Enviar mensaje',
			'submit_text_processing' => 'Enviando...',
			'notification_enable'    => '1',
			'notifications'          => array(
				'1' => array(
					'notification_name' => 'Notificación por defecto',
					'email'             => gz_datos()['email'],
					'subject'           => 'Nuevo mensaje desde la web',
					'sender_name'       => get_bloginfo( 'name' ),
					'sender_address'    => '{admin_email}',
					'replyto'           => '{field_id="1"}',
					'message'           => '{all_fields}',
				),
			),
			'confirmations'          => array(
				'1' => array(
					'name'           => 'Confirmación por defecto',
					'type'           => 'message',
					'message'        => '<p>¡Gracias! Recibimos tu mensaje y te responderemos pronto.</p>',
					'message_scroll' => '1',
				),
			),
			'antispam_v3'            => '1',
		),
		'meta'     => array( 'template' => 'simple-contact-form-template' ),
	);
	$id = wp_insert_post(
		array(
			'post_title'   => 'Formulario de contacto',
			'post_status'  => 'publish',
			'post_type'    => 'wpforms',
			'post_content' => wp_slash( wp_json_encode( $data ) ),
		)
	);
	if ( $id && ! is_wp_error( $id ) ) {
		$data['id'] = $id;
		wp_update_post( array( 'ID' => $id, 'post_content' => wp_slash( wp_json_encode( $data ) ) ) );
		update_option( 'gz_wpforms_id', $id );
	}
}

function gz_formulario_wpforms_html() {
	$id = (int) get_option( 'gz_wpforms_id' );
	if ( ! $id || ! function_exists( 'wpforms' ) || 'wpforms' !== get_post_type( $id ) ) {
		return '';
	}
	return '<div class="gz-wpforms">' . do_shortcode( '[wpforms id="' . $id . '" title="false"]' ) . '</div>';
}

/* =========================================================================
 * Libro de Reclamaciones (formulario propio, se guarda en el panel)
 * ====================================================================== */

add_action( 'init', 'gz_registrar_reclamos' );

function gz_registrar_reclamos() {
	register_post_type(
		'gz_reclamo',
		array(
			'labels'          => array(
				'name'          => 'Libro de Reclamaciones',
				'singular_name' => 'Hoja de reclamación',
				'menu_name'     => 'Reclamaciones',
				'all_items'     => 'Todas las hojas',
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'menu_icon'       => 'dashicons-book-alt',
			'supports'        => array( 'title', 'editor' ),
			'capability_type' => 'post',
			'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'    => true,
		)
	);
}

function gz_libro_form_html() {
	$aviso = '';
	if ( isset( $_GET['hoja'] ) ) {
		$aviso = '<div class="gz-notice"><p><strong>Registramos tu hoja de reclamación N.° ' . esc_html( sanitize_text_field( wp_unslash( $_GET['hoja'] ) ) ) . '.</strong> Te responderemos al correo que indicaste en un plazo no mayor a 15 días hábiles.</p></div>';
	} elseif ( isset( $_GET['libro_error'] ) ) {
		$aviso = '<div class="gz-notice err"><p>Revisa los campos obligatorios y vuelve a enviar el formulario.</p></div>';
	}
	$f = function ( $name, $label, $type = 'text', $req = true, $extra = '' ) {
		$id = 'gz-l-' . $name;
		return '<div class="gz-field"><label for="' . $id . '">' . $label . ( $req ? ' *' : '' ) . '</label><input id="' . $id . '" name="' . $name . '" type="' . $type . '"' . ( $req ? ' required' : '' ) . $extra . '></div>';
	};
	return $aviso
		. '<form class="gz-libro" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">'
		. '<input type="hidden" name="action" value="gz_reclamo">' . wp_nonce_field( 'gz_reclamo', 'gz_nonce', true, false )
		. '<fieldset><legend>1. Identificación del consumidor</legend><div class="gz-row">'
		. $f( 'nombre', 'Nombre completo', 'text', true, ' autocomplete="name"' ) . $f( 'documento', 'DNI / CE', 'text', true )
		. '</div>' . $f( 'domicilio', 'Domicilio', 'text', true, ' autocomplete="street-address"' ) . '<div class="gz-row">'
		. $f( 'telefono', 'Teléfono', 'tel', true, ' autocomplete="tel"' ) . $f( 'correo', 'Correo electrónico', 'email', true, ' autocomplete="email"' )
		. '</div>' . $f( 'apoderado', 'Padre, madre o apoderado (si eres menor de edad)', 'text', false ) . '</fieldset>'
		. '<fieldset><legend>2. Identificación del bien contratado</legend><div class="gz-row">'
		. '<div class="gz-field"><label for="gz-l-bien">Tipo *</label><select id="gz-l-bien" name="bien"><option>Servicio</option><option>Producto</option></select></div>'
		. $f( 'monto', 'Monto reclamado (S/)', 'text', false, ' inputmode="decimal"' )
		. '</div><div class="gz-field"><label for="gz-l-desc">Descripción del producto o servicio *</label><input id="gz-l-desc" name="descripcion" type="text" required placeholder="Ej. Reserva de cabina gamer o compra de un mando"></div></fieldset>'
		. '<fieldset><legend>3. Detalle de la reclamación</legend>'
		. '<div class="gz-field"><label for="gz-l-tipo">Tipo *</label><select id="gz-l-tipo" name="tipo"><option>Reclamo</option><option>Queja</option></select></div>'
		. '<div class="gz-field"><label for="gz-l-det">Detalle *</label><textarea id="gz-l-det" name="detalle" required></textarea></div>'
		. '<div class="gz-field"><label for="gz-l-ped">Pedido del consumidor *</label><textarea id="gz-l-ped" name="pedido" required></textarea></div></fieldset>'
		. '<div class="gz-field"><label class="gz-check"><input type="checkbox" name="acepto" value="1" required> Declaro que los datos son verdaderos y acepto que se usen para atender mi reclamación.</label></div>'
		. '<button class="gz-btn gz-btn-primary" type="submit">Enviar hoja de reclamación</button></form>';
}

add_action( 'admin_post_nopriv_gz_reclamo', 'gz_procesar_reclamo' );
add_action( 'admin_post_gz_reclamo', 'gz_procesar_reclamo' );

function gz_procesar_reclamo() {
	$pag    = get_page_by_path( 'libro-reclamaciones', OBJECT, 'page' );
	$volver = $pag ? get_permalink( $pag ) : home_url( '/' );
	if ( ! isset( $_POST['gz_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['gz_nonce'] ) ), 'gz_reclamo' ) ) {
		wp_safe_redirect( add_query_arg( 'libro_error', 1, $volver ) );
		exit;
	}
	$campos = array( 'nombre', 'documento', 'domicilio', 'telefono', 'correo', 'apoderado', 'bien', 'monto', 'descripcion', 'tipo', 'detalle', 'pedido' );
	$v      = array();
	foreach ( $campos as $c ) {
		$raw     = isset( $_POST[ $c ] ) ? wp_unslash( $_POST[ $c ] ) : '';
		$v[ $c ] = in_array( $c, array( 'detalle', 'pedido' ), true ) ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
	}
	$v['correo'] = sanitize_email( $v['correo'] );
	foreach ( array( 'nombre', 'documento', 'domicilio', 'telefono', 'descripcion', 'detalle', 'pedido' ) as $req ) {
		if ( '' === $v[ $req ] ) {
			wp_safe_redirect( add_query_arg( 'libro_error', 1, $volver ) );
			exit;
		}
	}
	if ( ! is_email( $v['correo'] ) || empty( $_POST['acepto'] ) ) {
		wp_safe_redirect( add_query_arg( 'libro_error', 1, $volver ) );
		exit;
	}

	$n    = (int) get_option( 'gz_reclamo_n', 0 ) + 1;
	update_option( 'gz_reclamo_n', $n );
	$hoja  = sprintf( 'GZ-%s-%04d', wp_date( 'Y' ), $n );
	$d     = gz_datos();
	$fecha = wp_date( 'd/m/Y H:i' );

	$texto = "Hoja de reclamación N.° $hoja\nFecha: $fecha\n\n"
		. "PROVEEDOR\n" . gz_titular() . ( $d['ruc'] ? ' · RUC ' . $d['ruc'] : '' ) . "\n{$d['dir']}\n\n"
		. "1. CONSUMIDOR\nNombre: {$v['nombre']}\nDNI/CE: {$v['documento']}\nDomicilio: {$v['domicilio']}\nTeléfono: {$v['telefono']}\nCorreo: {$v['correo']}\n"
		. ( $v['apoderado'] ? "Padre, madre o apoderado: {$v['apoderado']}\n" : '' )
		. "\n2. BIEN CONTRATADO\nTipo: {$v['bien']}\nMonto reclamado: " . ( $v['monto'] ? 'S/ ' . $v['monto'] : '—' ) . "\nDescripción: {$v['descripcion']}\n\n"
		. "3. DETALLE\nTipo: {$v['tipo']}\nDetalle: {$v['detalle']}\nPedido: {$v['pedido']}\n";

	wp_insert_post(
		array(
			'post_type'    => 'gz_reclamo',
			'post_status'  => 'private',
			'post_title'   => $hoja . ' · ' . $v['tipo'] . ' · ' . $v['nombre'],
			'post_content' => $texto,
		)
	);
	$asunto = 'Libro de Reclamaciones – Hoja N.° ' . $hoja;
	foreach ( array_unique( array_filter( array( $d['email'], get_option( 'admin_email' ) ) ) ) as $destino ) {
		wp_mail( $destino, $asunto, $texto, array( 'Reply-To: ' . $v['correo'] ) );
	}
	wp_mail( $v['correo'], $asunto, "Hola {$v['nombre']}:\n\nRegistramos tu hoja de reclamación. Esta es tu copia.\n\n" . $texto );

	wp_safe_redirect( add_query_arg( 'hoja', rawurlencode( $hoja ), $volver ) . '#gz-libro' );
	exit;
}

/* =========================================================================
 * Mostrar las páginas: reemplazar {{datos}}
 * ====================================================================== */

add_filter( 'the_content', 'gz_reemplazar_datos', 20 );

function gz_logo_url() {
	$id  = (int) get_theme_mod( 'custom_logo' );
	$url = $id ? wp_get_attachment_image_url( $id, 'medium' ) : '';
	return $url ? $url : GZ_URL . 'assets/logo-pagina.webp';
}

function gz_url( $slug ) {
	$pag = get_page_by_path( $slug, OBJECT, 'page' );
	return $pag ? get_permalink( $pag ) : home_url( '/' );
}

function gz_ultimas_entradas_html() {
	$posts = get_posts( array( 'numberposts' => 3, 'post_status' => 'publish' ) );
	if ( ! $posts ) {
		return '<p>Pronto publicaremos guías y consejos.</p>';
	}
	$html = '<div class="gz-posts">';
	foreach ( $posts as $p ) {
		$cats = get_the_category( $p->ID );
		$cat  = $cats ? $cats[0]->name : '';
		$img  = get_the_post_thumbnail_url( $p, 'medium_large' );
		$html .= '<article class="gz-post">'
			. ( $img ? '<a class="gz-post-img" href="' . esc_url( get_permalink( $p ) ) . '" tabindex="-1" aria-hidden="true"><img loading="lazy" decoding="async" src="' . esc_url( $img ) . '" alt=""></a>' : '' )
			. ( $cat ? '<span class="gz-post-cat">' . esc_html( $cat ) . '</span>' : '' )
			. '<h3><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></h3>'
			. '<p>' . esc_html( wp_trim_words( get_the_excerpt( $p ), 24 ) ) . '</p>'
			. '<span class="gz-post-date">' . esc_html( get_the_date( 'j \d\e F, Y', $p ) ) . '</span></article>';
	}
	return $html . '</div>';
}

function gz_reemplazar_datos( $html ) {
	if ( false === strpos( $html, '{{gz_' ) && false === strpos( $html, '%7B%7Bgz_' ) && false === strpos( $html, 'gz-wa-form' ) ) {
		return $html;
	}
	// Contacto: si WPForms está activo, su formulario reemplaza al de WhatsApp.
	if ( false !== strpos( $html, '<!--gz-wa-form-->' ) ) {
		$wpf = gz_formulario_wpforms_html();
		if ( $wpf ) {
			$html = preg_replace_callback(
				'/<!--gz-wa-form-->.*?<!--\/gz-wa-form-->/s',
				function () use ( $wpf ) {
					return '<p>Déjanos tus datos y te responderemos pronto.</p>' . $wpf;
				},
				$html
			);
		}
	}
	$d    = gz_datos();
	$vals = array(
		'%7B%7Bgz_nombre%7D%7D' => rawurlencode( $d['nombre'] ),
		'{{gz_nombre}}'         => esc_html( $d['nombre'] ),
		'{{gz_razon}}'          => esc_html( $d['razon'] ? $d['razon'] : $d['nombre'] ),
		'{{gz_ruc}}'            => esc_html( $d['ruc'] ),
		'{{gz_titular}}'        => esc_html( gz_titular() ),
		'{{gz_ruc_coma}}'       => $d['ruc'] ? ', con RUC ' . esc_html( $d['ruc'] ) : '',
		'{{gz_ruc_punto}}'      => $d['ruc'] ? ' · RUC ' . esc_html( $d['ruc'] ) : '',
		'{{gz_tel_link}}'       => '+' . preg_replace( '/\D/', '', $d['wa'] ),
		'{{gz_tel}}'            => esc_html( $d['tel'] ),
		'{{gz_wa}}'             => preg_replace( '/\D/', '', $d['wa'] ),
		'{{gz_email}}'          => esc_html( $d['email'] ),
		'{{gz_dir}}'            => esc_html( $d['dir'] ),
		'{{gz_dir_url}}'        => rawurlencode( $d['dir'] ),
		'{{gz_horario}}'        => esc_html( $d['horario'] ),
		'{{gz_garantia}}'       => esc_html( $d['garantia'] ),
		'{{gz_tarifa}}'         => esc_html( $d['tarifa'] ),
		'{{gz_logo}}'           => esc_url( gz_logo_url() ),
		'{{gz_img}}'            => esc_url( GZ_URL . 'assets/img/' ),
	);
	foreach ( array_keys( gz_paginas() ) as $slug ) {
		$vals[ '{{gz_url_' . $slug . '}}' ] = esc_url( gz_url( $slug ) );
	}
	if ( false !== strpos( $html, '{{gz_blog}}' ) ) {
		$vals['{{gz_blog}}'] = gz_ultimas_entradas_html();
	}
	if ( false !== strpos( $html, '{{gz_libro_form}}' ) ) {
		$vals['{{gz_libro_form}}'] = '<div id="gz-libro">' . gz_libro_form_html() . '</div>';
	}
	return strtr( $html, $vals );
}

/* =========================================================================
 * Estilos, script, clases del body, pie de página, WhatsApp y SEO
 * ====================================================================== */

add_action( 'wp_enqueue_scripts', 'gz_recursos' );

function gz_recursos() {
	wp_enqueue_style( 'gz-fuentes', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap', array(), null );
	wp_enqueue_style( 'game-zone', GZ_URL . 'assets/gamezone.css', array(), GZ_VERSION );
	wp_enqueue_script( 'game-zone', GZ_URL . 'assets/gamezone.js', array(), GZ_VERSION, true );
	wp_add_inline_script( 'game-zone', 'window.gzDatos=' . wp_json_encode( array( 'wa' => preg_replace( '/\D/', '', gz_datos()['wa'] ), 'nombre' => gz_datos()['nombre'] ) ) . ';', 'before' );
}

add_filter( 'body_class', 'gz_clase_body' );

function gz_clase_body( $clases ) {
	if ( is_page() && get_post_meta( get_queried_object_id(), '_gz_pagina', true ) ) {
		$clases[] = 'gz-page';
	} elseif ( is_home() || is_singular( 'post' ) || is_archive() || is_search() ) {
		$clases[] = 'gz-blog';
	}
	return $clases;
}

// Pie de página del sitio. En Astra va justo antes de su pie (fuera del contenedor del contenido);
// en cualquier otro tema (incluidos los temas de bloques) se imprime con wp_footer()
// justo antes del botón flotante de WhatsApp. El aviso $hecho evita que se imprima dos veces.
add_action( 'astra_footer_before', 'gz_pie_pagina' );
add_action( 'wp_footer', 'gz_pie_pagina', 5 );

function gz_pie_pagina() {
	static $hecho = false;
	if ( $hecho || is_admin() ) {
		return;
	}
	$hecho = true;
	$d     = gz_datos();
	$wa    = 'https://wa.me/' . preg_replace( '/\D/', '', $d['wa'] ) . '?text=' . rawurlencode( 'Hola ' . $d['nombre'] . ', quisiera información sobre la zona gamer.' );
	$links = function ( $slugs ) {
		$out = '';
		foreach ( $slugs as $s ) {
			$p    = gz_paginas()[ $s ];
			$out .= '<li><a href="' . esc_url( gz_url( $s ) ) . '">' . esc_html( $p['titulo'] ) . '</a></li>';
		}
		return $out;
	};
	echo '<footer class="gz gz-full gz-foot" aria-label="Información del sitio"><div class="gz-in"><div class="gz-foot-grid">'
		. '<div><div class="gz-foot-brand"><img src="' . esc_url( gz_logo_url() ) . '" alt="" width="40" height="40">' . esc_html( $d['nombre'] ) . '</div>'
		. '<p>Tu zona gamer: cabinas por horas, consolas, videojuegos y accesorios, con soporte y torneos.</p></div>'
		. '<div><h4>Páginas</h4><ul>' . $links( array( 'inicio', 'nosotros', 'servicios', 'catalogo', 'blog', 'contacto' ) ) . '</ul></div>'
		. '<div><h4>Legal</h4><ul>' . $links( array( 'privacidad', 'terminos' ) ) . '</ul>'
		. '<a class="gz-libro-link" href="' . esc_url( gz_url( 'libro-reclamaciones' ) ) . '"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4.5h6a2 2 0 0 1 2 2V20a1.5 1.5 0 0 0-1.5-1.5H4zM20 4.5h-6a2 2 0 0 0-2 2V20a1.5 1.5 0 0 1 1.5-1.5H20z"/></svg>Libro de Reclamaciones</a></div>'
		. '<div><h4>Contacto</h4><ul><li>' . esc_html( $d['dir'] ) . '</li><li><a href="' . esc_url( $wa ) . '" target="_blank" rel="noopener">WhatsApp ' . esc_html( $d['tel'] ) . '</a></li><li><a href="tel:+' . esc_attr( preg_replace( '/\D/', '', $d['wa'] ) ) . '">Llamar ahora</a></li>'
		. '<li><a href="mailto:' . esc_attr( $d['email'] ) . '">' . esc_html( $d['email'] ) . '</a></li><li>' . esc_html( $d['horario'] ) . '</li></ul></div>'
		. '</div><div class="gz-foot-bottom"><span>© ' . esc_html( wp_date( 'Y' ) ) . ' ' . esc_html( gz_titular( false ) ) . ( $d['ruc'] ? ' · RUC ' . esc_html( $d['ruc'] ) : '' ) . '</span><span>Todos los derechos reservados.</span></div></div></footer>';
}

add_action( 'wp_footer', 'gz_boton_whatsapp' );

function gz_boton_whatsapp() {
	$d   = gz_datos();
	$wa  = preg_replace( '/\D/', '', $d['wa'] );
	$url = 'https://wa.me/' . $wa . '?text=' . rawurlencode( 'Hola ' . $d['nombre'] . ', quisiera información sobre la zona gamer.' );
	echo '<a class="gz gz-fab" href="' . esc_url( $url ) . '" target="_blank" rel="noopener" aria-label="Escribir por WhatsApp"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 5.5h14a1.5 1.5 0 0 1 1.5 1.5v9a1.5 1.5 0 0 1-1.5 1.5H10l-4.5 3.5v-3.5H5A1.5 1.5 0 0 1 3.5 16V7A1.5 1.5 0 0 1 5 5.5z"/></svg></a>';
}

// Descripción para buscadores (solo si no hay un plugin de SEO activo).
add_action( 'wp_head', 'gz_meta_descripcion', 1 );

function gz_meta_descripcion() {
	if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SURERANK_VERSION' ) || defined( 'SEOPRESS_VERSION' ) ) {
		return;
	}
	$desc = '';
	if ( is_front_page() || is_singular() ) {
		$desc = get_post_field( 'post_excerpt', get_queried_object_id() );
	} elseif ( is_home() ) {
		$desc = get_post_field( 'post_excerpt', (int) get_option( 'page_for_posts' ) );
	} elseif ( is_category() ) {
		$desc = 'Entradas de ' . single_cat_title( '', false ) . ' en el blog de ' . gz_datos()['nombre'] . '.';
	}
	if ( $desc ) {
		echo '<meta name="description" content="' . esc_attr( wp_strip_all_tags( $desc ) ) . "\">\n";
	}
}

/* =========================================================================
 * Panel: Ajustes → Game Zone
 * ====================================================================== */

add_action( 'admin_menu', 'gz_menu_admin' );
add_action( 'admin_init', 'gz_registrar_ajustes' );
add_action( 'admin_post_gz_reconstruir', 'gz_reconstruir' );
add_action( 'update_option_gz_datos', 'gz_sync_nombre', 10, 2 );
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'gz_enlace_ajustes' );

function gz_menu_admin() {
	add_options_page( 'Game Zone', 'Game Zone', 'manage_options', 'game-zone', 'gz_pantalla_ajustes' );
}

function gz_enlace_ajustes( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=game-zone' ) ) . '">Datos del negocio</a>' );
	return $links;
}

function gz_registrar_ajustes() {
	register_setting(
		'game_zone',
		'gz_datos',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'gz_limpiar_datos',
		)
	);
}

function gz_limpiar_datos( $in ) {
	$out = array();
	foreach ( gz_defaults() as $k => $v ) {
		$valor = isset( $in[ $k ] ) ? trim( sanitize_text_field( wp_unslash( $in[ $k ] ) ) ) : '';
		// Razón social y RUC son opcionales: si quedan vacíos, no se muestran.
		$out[ $k ] = ( '' !== $valor || in_array( $k, array( 'razon', 'ruc' ), true ) ) ? $valor : $v;
	}
	$out['wa']    = preg_replace( '/\D/', '', $out['wa'] );
	$out['ruc']   = preg_replace( '/\D/', '', $out['ruc'] );
	$out['email'] = sanitize_email( $out['email'] );
	return $out;
}

function gz_sync_nombre( $antes, $ahora ) {
	if ( is_array( $ahora ) && ! empty( $ahora['nombre'] ) ) {
		update_option( 'blogname', $ahora['nombre'] );
	}
}

function gz_pantalla_ajustes() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$d      = gz_datos();
	$campos = array(
		'nombre'   => array( 'Nombre comercial', 'Aparece en las páginas, en los mensajes de WhatsApp y como nombre del sitio.' ),
		'razon'    => array( 'Razón social', 'Opcional. Si la dejas vacía se usa el nombre comercial.' ),
		'ruc'      => array( 'RUC', '11 dígitos. Lo exige el Libro de Reclamaciones; mientras esté vacío no se muestra.' ),
		'tel'      => array( 'Teléfono (como se mostrará)', 'Ej. +51 987 654 321' ),
		'wa'       => array( 'Número de WhatsApp', 'Con código de país, sin + ni espacios. Ej. 51987654321' ),
		'email'    => array( 'Correo', '' ),
		'dir'      => array( 'Dirección de Game Zone', 'También se usa para el mapa de Contacto.' ),
		'horario'  => array( 'Horario', '' ),
		'garantia' => array( 'Garantía de mantenimiento', 'Ej. 15 días, 30 días. Se muestra en Servicios, Términos y el pie de página.' ),
		'tarifa'   => array( 'Tarifa de la zona gamer', 'Ej. Desde S/ 7 por hora. Se muestra en Inicio y Servicios.' ),
	);
	$wpf = (int) get_option( 'gz_wpforms_id' );
	?>
	<div class="wrap">
		<h1>Game Zone – Datos del negocio</h1>
		<?php if ( isset( $_GET['gz_ok'] ) ) : ?>
			<div class="notice notice-success is-dismissible"><p>Listo: páginas, entradas del blog, menú y ajustes configurados de nuevo.</p></div>
		<?php endif; ?>
		<p>Estos datos se muestran en todas las páginas, el pie de página y los botones de WhatsApp. Cámbialos y pulsa <strong>Guardar cambios</strong>.</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'game_zone' ); ?>
			<table class="form-table" role="presentation">
				<?php foreach ( $campos as $k => $c ) : ?>
				<tr>
					<th scope="row"><label for="gz-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $c[0] ); ?></label></th>
					<td>
						<input class="regular-text" id="gz-<?php echo esc_attr( $k ); ?>" name="gz_datos[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( $d[ $k ] ); ?>">
						<?php if ( $c[1] ) : ?><p class="description"><?php echo esc_html( $c[1] ); ?></p><?php endif; ?>
					</td>
				</tr>
				<?php endforeach; ?>
			</table>
			<?php submit_button( 'Guardar cambios' ); ?>
		</form>

		<hr>
		<h2>Formulario de contacto</h2>
		<?php if ( $wpf && function_exists( 'wpforms' ) ) : ?>
			<p>WPForms está activo. La página Contacto usa el formulario <a href="<?php echo esc_url( admin_url( 'admin.php?page=wpforms-builder&view=fields&form_id=' . $wpf ) ); ?>">Formulario de contacto</a>; los mensajes llegan a <?php echo esc_html( get_option( 'admin_email' ) ); ?> y se ven en WPForms → Entradas.</p>
		<?php else : ?>
			<p>La página Contacto usa un formulario que abre WhatsApp. Si instalas y activas <strong>WPForms</strong> (Plugins → Añadir nuevo), se crea solo un formulario de contacto y aparece en esa página.</p>
		<?php endif; ?>

		<h2>Logo</h2>
		<p>Para cambiar el logo provisional ve a <a href="<?php echo esc_url( admin_url( 'customize.php?autofocus[section]=title_tagline' ) ); ?>">Apariencia → Personalizar → Identidad del sitio</a>. El nuevo logo también aparece en la portada y en el pie de página.</p>

		<h2>Libro de Reclamaciones</h2>
		<p>Las hojas que envían los clientes se guardan en <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=gz_reclamo' ) ); ?>">Reclamaciones</a> y se envían por correo a <?php echo esc_html( $d['email'] ); ?>, con copia al cliente.</p>

		<hr>
		<h2>Restaurar el sitio</h2>
		<p>Vuelve a crear las páginas con el diseño original, las entradas del blog, el menú y la página de inicio. <em>Las páginas y entradas del plugin se reemplazan</em> (WordPress guarda la versión anterior en Revisiones). Tu logo se mantiene.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="gz_reconstruir">
			<?php wp_nonce_field( 'gz_reconstruir' ); ?>
			<?php submit_button( 'Restaurar páginas y configuración', 'secondary', 'submit', false ); ?>
		</form>
	</div>
	<?php
}

function gz_reconstruir() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Sin permisos.' );
	}
	check_admin_referer( 'gz_reconstruir' );
	gz_configurar_sitio();
	wp_safe_redirect( admin_url( 'options-general.php?page=game-zone&gz_ok=1' ) );
	exit;
}
