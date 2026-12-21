<?php
/**
 * Plugin Name:       Volpe's Closet
 * Description:       Ajustes de la web de Volpe's Closet (front-end Nuxt). Incluye el «Modo simple»: una página única con los catálogos y el botón de pedido.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Erik Bjerke
 * Text Domain:       volpes-closet
 */

defined( 'ABSPATH' ) || exit;

define( 'VOLPES_CLOSET_SIMPLE_MODE_OPTION', 'volpes_closet_simple_mode' );
define( 'VOLPES_CLOSET_SETTINGS_PAGE', 'volpes-closet' );

/**
 * Simple mode is off by default; the order link defaults to the client's
 * WhatsApp Business link so enabling the mode works without extra setup.
 */
function volpes_closet_simple_mode_defaults() {
	return array(
		'enabled'             => false,
		'jewelry_catalog_url' => '',
		'bags_catalog_url'    => '',
		'order_url'           => 'https://wa.me/message/LMALUJJUGJ7FE1',
	);
}

function volpes_closet_get_simple_mode() {
	$saved = get_option( VOLPES_CLOSET_SIMPLE_MODE_OPTION, array() );

	return wp_parse_args( is_array( $saved ) ? $saved : array(), volpes_closet_simple_mode_defaults() );
}

function volpes_closet_sanitize_url( $value ) {
	return esc_url_raw( trim( (string) $value ), array( 'http', 'https' ) );
}

function volpes_closet_sanitize_simple_mode( $input ) {
	$input = is_array( $input ) ? $input : array();

	return array(
		'enabled'             => ! empty( $input['enabled'] ),
		'jewelry_catalog_url' => volpes_closet_sanitize_url( $input['jewelry_catalog_url'] ?? '' ),
		'bags_catalog_url'    => volpes_closet_sanitize_url( $input['bags_catalog_url'] ?? '' ),
		'order_url'           => volpes_closet_sanitize_url( $input['order_url'] ?? '' ),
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

		// Media library picker for the catalog PDFs.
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

function volpes_closet_render_url_field( $key, $label, $description, $with_media_picker ) {
	$settings = volpes_closet_get_simple_mode();
	$id       = 'volpes-closet-' . str_replace( '_', '-', $key );
	$name     = VOLPES_CLOSET_SIMPLE_MODE_OPTION . '[' . $key . ']';
	?>
	<tr>
		<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></th>
		<td>
			<input type="url" class="regular-text code" id="<?php echo esc_attr( $id ); ?>"
				name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $settings[ $key ] ); ?>"
				placeholder="https://">
			<?php if ( $with_media_picker ) : ?>
				<button type="button" class="button"
					data-volpes-media-target="<?php echo esc_attr( $id ); ?>"
					data-volpes-media-title="<?php echo esc_attr( $label ); ?>"
					data-volpes-media-button="<?php esc_attr_e( 'Usar este archivo', 'volpes-closet' ); ?>">
					<?php esc_html_e( 'Elegir de la biblioteca', 'volpes-closet' ); ?>
				</button>
			<?php endif; ?>
			<p class="description"><?php echo esc_html( $description ); ?></p>
		</td>
	</tr>
	<?php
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
				<?php
				volpes_closet_render_url_field(
					'jewelry_catalog_url',
					__( 'Catálogo de joyería', 'volpes-closet' ),
					__( 'Enlace al PDF del catálogo. Sube el PDF a la biblioteca de medios o pega una URL. Si se deja vacío, el botón no se muestra.', 'volpes-closet' ),
					true
				);
				volpes_closet_render_url_field(
					'bags_catalog_url',
					__( 'Catálogo de bolsos', 'volpes-closet' ),
					__( 'Enlace al PDF del catálogo. Sube el PDF a la biblioteca de medios o pega una URL. Si se deja vacío, el botón no se muestra.', 'volpes-closet' ),
					true
				);
				volpes_closet_render_url_field(
					'order_url',
					__( 'Enlace de «Haz tu pedido»', 'volpes-closet' ),
					__( 'Por ejemplo, el enlace de WhatsApp Business. Si se deja vacío, el botón no se muestra.', 'volpes-closet' ),
					false
				);
				?>
			</table>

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

function volpes_closet_rest_settings() {
	$settings = volpes_closet_get_simple_mode();

	$response = rest_ensure_response(
		array(
			'simple_mode' => array(
				'enabled'   => (bool) $settings['enabled'],
				'catalogs'  => array(
					'jewelry' => $settings['jewelry_catalog_url'],
					'bags'    => $settings['bags_catalog_url'],
				),
				'order_url' => $settings['order_url'],
			),
		)
	);

	// The front-end caches this itself; keep proxies from serving stale toggles.
	$response->header( 'Cache-Control', 'no-store' );

	return $response;
}
