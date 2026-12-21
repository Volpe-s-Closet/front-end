<?php
/**
 * Plugin Name:       Volpe's Closet
 * Description:       Ajustes de la web de Volpe's Closet (front-end Nuxt). Incluye el «Modo simple»: una página única con los catálogos y el botón de pedido, en español, inglés e italiano.
 * Version:           1.1.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Erik Bjerke
 * Text Domain:       volpes-closet
 */

defined( 'ABSPATH' ) || exit;

define( 'VOLPES_CLOSET_SIMPLE_MODE_OPTION', 'volpes_closet_simple_mode' );
define( 'VOLPES_CLOSET_SETTINGS_PAGE', 'volpes-closet' );

/**
 * Extra languages of the website (codes match the Nuxt i18n locales).
 * Spanish is the main language and uses the top-level link fields.
 */
function volpes_closet_extra_languages() {
	return array(
		'en' => 'English (UK)',
		'it' => 'Italiano',
	);
}

function volpes_closet_link_keys() {
	return array( 'jewelry_catalog_url', 'bags_catalog_url', 'order_url' );
}

function volpes_closet_empty_links() {
	return array_fill_keys( volpes_closet_link_keys(), '' );
}

/**
 * Simple mode is off by default; the order link defaults to the client's
 * WhatsApp Business link so enabling the mode works without extra setup.
 * Links for other languages are empty by default, which means "use Spanish".
 */
function volpes_closet_simple_mode_defaults() {
	$languages = array();
	foreach ( array_keys( volpes_closet_extra_languages() ) as $code ) {
		$languages[ $code ] = volpes_closet_empty_links();
	}

	return array(
		'enabled'             => false,
		'jewelry_catalog_url' => '',
		'bags_catalog_url'    => '',
		'order_url'           => 'https://wa.me/message/LMALUJJUGJ7FE1',
		'languages'           => $languages,
	);
}

function volpes_closet_get_simple_mode() {
	$defaults = volpes_closet_simple_mode_defaults();
	$saved    = get_option( VOLPES_CLOSET_SIMPLE_MODE_OPTION, array() );
	$settings = wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );

	// Settings saved by 1.0.0 have no "languages" key; fill each language in.
	$saved_languages = is_array( $settings['languages'] ) ? $settings['languages'] : array();
	foreach ( $defaults['languages'] as $code => $empty_links ) {
		$language                        = isset( $saved_languages[ $code ] ) && is_array( $saved_languages[ $code ] ) ? $saved_languages[ $code ] : array();
		$settings['languages'][ $code ] = wp_parse_args( $language, $empty_links );
	}

	return $settings;
}

function volpes_closet_sanitize_url( $value ) {
	return esc_url_raw( trim( (string) $value ), array( 'http', 'https' ) );
}

function volpes_closet_sanitize_links( $input ) {
	$input = is_array( $input ) ? $input : array();
	$links = array();
	foreach ( volpes_closet_link_keys() as $key ) {
		$links[ $key ] = volpes_closet_sanitize_url( $input[ $key ] ?? '' );
	}

	return $links;
}

function volpes_closet_sanitize_simple_mode( $input ) {
	$input     = is_array( $input ) ? $input : array();
	$languages = array();
	foreach ( array_keys( volpes_closet_extra_languages() ) as $code ) {
		$languages[ $code ] = volpes_closet_sanitize_links( $input['languages'][ $code ] ?? array() );
	}

	return array_merge(
		array( 'enabled' => ! empty( $input['enabled'] ) ),
		volpes_closet_sanitize_links( $input ),
		array( 'languages' => $languages )
	);
}

/* -------------------------------------------------------------------------
 * Settings page: Ajustes → Volpe's Closet
 * ---------------------------------------------------------------------- */

add_action(
	'admin_init',
	function () {
		register_setting(
			VOLPES_CLOSET_SETTINGS_PAGE,
			VOLPES_CLOSET_SIMPLE_MODE_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'volpes_closet_sanitize_simple_mode',
				'default'           => volpes_closet_simple_mode_defaults(),
				'show_in_rest'      => false,
			)
		);
	}
);

add_action(
	'admin_menu',
	function () {
		add_options_page(
			__( "Volpe's Closet", 'volpes-closet' ),
			__( "Volpe's Closet", 'volpes-closet' ),
			'manage_options',
			VOLPES_CLOSET_SETTINGS_PAGE,
			'volpes_closet_render_settings_page'
		);
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		$url = admin_url( 'options-general.php?page=' . VOLPES_CLOSET_SETTINGS_PAGE );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Ajustes', 'volpes-closet' ) . '</a>' );

		return $links;
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'settings_page_' . VOLPES_CLOSET_SETTINGS_PAGE !== $hook ) {
			return;
		}

		// Media library picker (with upload) for the catalog PDFs.
		wp_enqueue_media();
		wp_add_inline_script( 'media-editor', volpes_closet_media_picker_script() );
	}
);

function volpes_closet_media_picker_script() {
	return <<<'JS'
document.addEventListener('click', function (event) {
	var button = event.target.closest('[data-volpes-media-target]');
	if (!button) return;
	event.preventDefault();

	var input = document.getElementById(button.getAttribute('data-volpes-media-target'));
	var frame = wp.media({
		title: button.getAttribute('data-volpes-media-title'),
		button: { text: button.getAttribute('data-volpes-media-button') },
		library: { type: 'application/pdf' },
		multiple: false
	});

	frame.on('select', function () {
		var attachment = frame.state().get('selection').first().toJSON();
		input.value = attachment.url;
	});

	frame.open();
});
JS;
}

/**
 * @param string $language Empty for Spanish (main language), otherwise a code from volpes_closet_extra_languages().
 */
function volpes_closet_render_url_field( $language, $key, $label, $description, $with_media_picker ) {
	$settings = volpes_closet_get_simple_mode();
	$option   = VOLPES_CLOSET_SIMPLE_MODE_OPTION;

	if ( '' === $language ) {
		$id    = 'volpes-closet-' . str_replace( '_', '-', $key );
		$name  = $option . '[' . $key . ']';
		$value = $settings[ $key ];
		$title = $label;
	} else {
		$id    = 'volpes-closet-' . $language . '-' . str_replace( '_', '-', $key );
		$name  = $option . '[languages][' . $language . '][' . $key . ']';
		$value = $settings['languages'][ $language ][ $key ];
		$title = $label . ' — ' . volpes_closet_extra_languages()[ $language ];
	}
	?>
	<tr>
		<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
		<td>
			<input type="url" class="regular-text code" id="<?php echo esc_attr( $id ); ?>"
				name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>"
				placeholder="<?php echo esc_attr( '' === $language ? 'https://' : __( 'Vacío: se usa el de español', 'volpes-closet' ) ); ?>">
			<?php if ( $with_media_picker ) : ?>
				<button type="button" class="button"
					data-volpes-media-target="<?php echo esc_attr( $id ); ?>"
					data-volpes-media-title="<?php echo esc_attr( $title ); ?>"
					data-volpes-media-button="<?php esc_attr_e( 'Usar este archivo', 'volpes-closet' ); ?>">
					<?php esc_html_e( 'Subir o elegir PDF', 'volpes-closet' ); ?>
				</button>
			<?php endif; ?>
			<?php if ( $description ) : ?>
				<p class="description"><?php echo esc_html( $description ); ?></p>
			<?php endif; ?>
		</td>
	</tr>
	<?php
}

function volpes_closet_render_link_fields( $language, $with_descriptions ) {
	$catalog_description = $with_descriptions
		? __( 'Enlace al PDF del catálogo. Súbelo con el botón o pega una URL. Si se deja vacío, el botón no se muestra.', 'volpes-closet' )
		: '';

	volpes_closet_render_url_field( $language, 'jewelry_catalog_url', __( 'Catálogo de joyería', 'volpes-closet' ), $catalog_description, true );
	volpes_closet_render_url_field( $language, 'bags_catalog_url', __( 'Catálogo de bolsos', 'volpes-closet' ), $catalog_description, true );
	volpes_closet_render_url_field(
		$language,
		'order_url',
		__( 'Enlace de «Haz tu pedido»', 'volpes-closet' ),
		$with_descriptions ? __( 'Por ejemplo, el enlace de WhatsApp Business. Si se deja vacío, el botón no se muestra.', 'volpes-closet' ) : '',
		false
	);
}

function volpes_closet_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$settings = volpes_closet_get_simple_mode();
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

		<form action="options.php" method="post">
			<?php settings_fields( VOLPES_CLOSET_SETTINGS_PAGE ); ?>

			<h2><?php esc_html_e( 'Modo simple', 'volpes-closet' ); ?></h2>
			<p>
				<?php esc_html_e( 'Con el modo simple activado, la web muestra solo una página con los catálogos, el botón «Haz tu pedido» y la información de entregas. La tienda completa queda oculta, pero no se borra nada: al desactivarlo vuelve a mostrarse tal cual.', 'volpes-closet' ); ?>
			</p>
			<p class="description">
				<?php esc_html_e( 'Los cambios pueden tardar hasta un minuto en verse en la web.', 'volpes-closet' ); ?>
			</p>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Estado', 'volpes-closet' ); ?></th>
					<td>
						<label for="volpes-closet-enabled">
							<input type="checkbox" id="volpes-closet-enabled"
								name="<?php echo esc_attr( VOLPES_CLOSET_SIMPLE_MODE_OPTION ); ?>[enabled]" value="1"
								<?php checked( $settings['enabled'] ); ?>>
							<?php esc_html_e( 'Activar el modo simple', 'volpes-closet' ); ?>
						</label>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Español (idioma principal)', 'volpes-closet' ); ?></h2>
			<table class="form-table" role="presentation">
				<?php volpes_closet_render_link_fields( '', true ); ?>
			</table>

			<?php foreach ( volpes_closet_extra_languages() as $code => $language_name ) : ?>
				<h2><?php echo esc_html( $language_name ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Opcional. Los campos que dejes vacíos usan el enlace en español.', 'volpes-closet' ); ?>
				</p>
				<table class="form-table" role="presentation">
					<?php volpes_closet_render_link_fields( $code, false ); ?>
				</table>
			<?php endforeach; ?>

			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * Public REST endpoint read by the Nuxt front-end:
 * GET /wp-json/volpes-closet/v1/settings
 *
 * Only exposes data that is already public on the website (on/off flag and
 * public links), so no authentication is required.
 * ---------------------------------------------------------------------- */

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'volpes-closet/v1',
			'/settings',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => '__return_true',
				'callback'            => 'volpes_closet_rest_settings',
			)
		);
	}
);

function volpes_closet_rest_links( $links ) {
	return array(
		'catalogs'  => array(
			'jewelry' => $links['jewelry_catalog_url'],
			'bags'    => $links['bags_catalog_url'],
		),
		'order_url' => $links['order_url'],
	);
}

function volpes_closet_rest_settings() {
	$settings = volpes_closet_get_simple_mode();

	$languages = array();
	foreach ( $settings['languages'] as $code => $links ) {
		$languages[ $code ] = volpes_closet_rest_links( $links );
	}

	// Top-level links are Spanish (main language) and the fallback for any
	// empty link in "languages".
	$response = rest_ensure_response(
		array(
			'simple_mode' => array_merge(
				array( 'enabled' => (bool) $settings['enabled'] ),
				volpes_closet_rest_links( $settings ),
				array( 'languages' => (object) $languages )
			),
		)
	);

	// The front-end caches this itself; keep proxies from serving stale toggles.
	$response->header( 'Cache-Control', 'no-store' );

	return $response;
}
