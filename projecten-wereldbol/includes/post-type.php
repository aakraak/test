<?php
/**
 * Berichttype "Wereldbol projecten" met een locatie-metabox.
 */

defined( 'ABSPATH' ) || exit;

const PWB_POST_TYPE = 'pwb_project';

function pwb_register_post_type() {
	register_post_type(
		PWB_POST_TYPE,
		array(
			'labels'        => array(
				'name'               => __( 'Wereldbol projecten', 'projecten-wereldbol' ),
				'singular_name'      => __( 'Wereldbol project', 'projecten-wereldbol' ),
				'menu_name'          => __( 'Wereldbol', 'projecten-wereldbol' ),
				'add_new'            => __( 'Nieuwe plek', 'projecten-wereldbol' ),
				'add_new_item'       => __( 'Nieuwe plek toevoegen', 'projecten-wereldbol' ),
				'edit_item'          => __( 'Plek bewerken', 'projecten-wereldbol' ),
				'all_items'          => __( 'Alle plekken', 'projecten-wereldbol' ),
				'search_items'       => __( 'Plekken zoeken', 'projecten-wereldbol' ),
				'not_found'          => __( 'Nog geen plekken toegevoegd.', 'projecten-wereldbol' ),
				'not_found_in_trash' => __( 'Geen plekken in de prullenbak.', 'projecten-wereldbol' ),
			),
			'public'        => false,
			'show_ui'       => true,
			'show_in_menu'  => true,
			'show_in_rest'  => false,
			'menu_icon'     => 'dashicons-admin-site-alt3',
			'menu_position' => 25,
			'supports'      => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
		)
	);
}
add_action( 'init', 'pwb_register_post_type' );

/**
 * Parseert "52.3676, 4.9041" (of met spatie/puntkomma als scheiding) naar [lat, lng].
 *
 * @return array{0: float, 1: float}|null
 */
function pwb_parse_coords( $value ) {
	if ( ! preg_match( '/^\s*(-?\d{1,2}(?:\.\d+)?)\s*[,;\s]\s*(-?\d{1,3}(?:\.\d+)?)\s*$/', (string) $value, $m ) ) {
		return null;
	}
	$lat = (float) $m[1];
	$lng = (float) $m[2];
	if ( $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 ) {
		return null;
	}
	return array( $lat, $lng );
}

/**
 * @return array{lat: ?float, lng: ?float, place: string, link: string}
 */
function pwb_get_project_meta( $post_id ) {
	$lat = get_post_meta( $post_id, '_pwb_lat', true );
	$lng = get_post_meta( $post_id, '_pwb_lng', true );
	return array(
		'lat'   => '' === $lat ? null : (float) $lat,
		'lng'   => '' === $lng ? null : (float) $lng,
		'place' => (string) get_post_meta( $post_id, '_pwb_place', true ),
		'link'  => (string) get_post_meta( $post_id, '_pwb_link', true ),
	);
}

add_action(
	'add_meta_boxes_' . PWB_POST_TYPE,
	function () {
		add_meta_box( 'pwb-location', __( 'Locatie op de wereldbol', 'projecten-wereldbol' ), 'pwb_render_meta_box', PWB_POST_TYPE, 'normal', 'high' );
	}
);

function pwb_render_meta_box( $post ) {
	$meta   = pwb_get_project_meta( $post->ID );
	$coords = null === $meta['lat'] ? '' : $meta['lat'] . ', ' . $meta['lng'];
	wp_nonce_field( 'pwb_save_location', 'pwb_nonce' );
	?>
	<div class="pwb-admin">
		<div class="pwb-admin__fields">
			<p>
				<label for="pwb_coords"><strong><?php esc_html_e( 'Coördinaten (breedtegraad, lengtegraad)', 'projecten-wereldbol' ); ?></strong></label><br>
				<input type="text" id="pwb_coords" name="pwb_coords" class="widefat" value="<?php echo esc_attr( $coords ); ?>" placeholder="52.3676, 4.9041" autocomplete="off">
				<span class="pwb-admin__error" hidden><?php esc_html_e( 'Deze coördinaten worden niet herkend. Gebruik het formaat 52.3676, 4.9041.', 'projecten-wereldbol' ); ?></span>
			</p>
			<p class="description">
				<?php esc_html_e( 'Klik op de wereldbol hiernaast om de plek aan te wijzen, of plak coördinaten uit Google Maps (rechtsklik op de plek en klik op de coördinaten om ze te kopiëren).', 'projecten-wereldbol' ); ?>
			</p>
			<p>
				<label for="pwb_place"><strong><?php esc_html_e( 'Plaatsnaam (optioneel)', 'projecten-wereldbol' ); ?></strong></label><br>
				<input type="text" id="pwb_place" name="pwb_place" class="widefat" value="<?php echo esc_attr( $meta['place'] ); ?>" placeholder="<?php esc_attr_e( 'Amsterdam, Nederland', 'projecten-wereldbol' ); ?>">
			</p>
			<p>
				<label for="pwb_link"><strong><?php esc_html_e( 'Link naar project (optioneel)', 'projecten-wereldbol' ); ?></strong></label><br>
				<input type="url" id="pwb_link" name="pwb_link" class="widefat" value="<?php echo esc_attr( $meta['link'] ); ?>" placeholder="https://">
			</p>
			<p class="description">
				<?php esc_html_e( 'De titel en tekst van dit bericht verschijnen naast de wereldbol als een bezoeker op het puntje klikt. Een uitgelichte afbeelding wordt er ook bij getoond.', 'projecten-wereldbol' ); ?>
			</p>
		</div>
		<div class="pwb-admin__globe">
			<?php
			// Voorvertoning die ook als "kiezer" werkt: klikken zet de coördinaten.
			echo pwb_render_globe( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in de renderfunctie.
				array(
					'picker'      => '#pwb_coords',
					'style'       => 'filled',
					'show_panel'  => false,
					'autorotate'  => false,
					'show_labels' => false,
					'start_lng'   => null === $meta['lng'] ? 5 : $meta['lng'],
					'tilt'        => null === $meta['lat'] ? 30 : max( -60, min( 60, $meta['lat'] ) ),
				),
				array(
					array(
						'id'    => $post->ID,
						'title' => get_the_title( $post ),
						'lat'   => $meta['lat'],
						'lng'   => $meta['lng'],
					),
				)
			);
			?>
		</div>
	</div>
	<?php
}

add_action(
	'save_post_' . PWB_POST_TYPE,
	function ( $post_id ) {
		if ( ! isset( $_POST['pwb_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['pwb_nonce'] ), 'pwb_save_location' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$raw = isset( $_POST['pwb_coords'] ) ? sanitize_text_field( wp_unslash( $_POST['pwb_coords'] ) ) : '';
		if ( '' === trim( $raw ) ) {
			delete_post_meta( $post_id, '_pwb_lat' );
			delete_post_meta( $post_id, '_pwb_lng' );
		} else {
			$coords = pwb_parse_coords( $raw );
			// Ongeldige invoer: bestaande coördinaten behouden.
			if ( $coords ) {
				update_post_meta( $post_id, '_pwb_lat', $coords[0] );
				update_post_meta( $post_id, '_pwb_lng', $coords[1] );
			}
		}

		update_post_meta( $post_id, '_pwb_place', isset( $_POST['pwb_place'] ) ? sanitize_text_field( wp_unslash( $_POST['pwb_place'] ) ) : '' );
		update_post_meta( $post_id, '_pwb_link', isset( $_POST['pwb_link'] ) ? esc_url_raw( wp_unslash( $_POST['pwb_link'] ) ) : '' );
	}
);

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || PWB_POST_TYPE !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		pwb_enqueue_assets();
		wp_add_inline_style(
			'pwb-globe',
			'.pwb-admin{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,320px);gap:24px;align-items:start}'
			. '.pwb-admin__error{color:#b32d2e;display:block;margin-top:4px}'
			. '.pwb-admin__globe .pwb{--pwb-ocean:#1d2b45;--pwb-land:#8fa3c4;--pwb-graticule:rgba(255,255,255,.08)}'
			. '@media (max-width:900px){.pwb-admin{grid-template-columns:1fr}}'
		);
	}
);

/*
 * Kolom met de locatie in het overzicht, zodat direct zichtbaar is welke plekken nog geen coördinaten hebben.
 */
add_filter(
	'manage_' . PWB_POST_TYPE . '_posts_columns',
	function ( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['pwb_location'] = __( 'Locatie', 'projecten-wereldbol' );
			}
		}
		return $new;
	}
);

add_action(
	'manage_' . PWB_POST_TYPE . '_posts_custom_column',
	function ( $column, $post_id ) {
		if ( 'pwb_location' !== $column ) {
			return;
		}
		$meta = pwb_get_project_meta( $post_id );
		if ( null === $meta['lat'] ) {
			echo '<span style="color:#b32d2e">' . esc_html__( 'Geen coördinaten – niet zichtbaar op de wereldbol', 'projecten-wereldbol' ) . '</span>';
			return;
		}
		if ( $meta['place'] ) {
			echo esc_html( $meta['place'] ) . '<br>';
		}
		echo '<code>' . esc_html( $meta['lat'] . ', ' . $meta['lng'] ) . '</code>';
	},
	10,
	2
);
