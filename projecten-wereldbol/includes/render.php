<?php
/**
 * Opbouw van de wereldbol-HTML. Gedeeld door het Bricks-element, de shortcode en de admin-voorvertoning.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Standaardinstellingen. Het Bricks-element en de shortcode vullen deze aan.
 */
function pwb_default_settings() {
	return array(
		'style'           => 'dots',   // dots | filled
		'ids'             => array(),  // leeg = alle gepubliceerde plekken
		'color_ocean'     => '#0d1b33',
		'color_land'      => '#6f93c9',
		'color_graticule' => 'rgba(255,255,255,0.06)',
		'color_outline'   => 'rgba(126,166,224,0.35)',
		'color_glow'      => 'rgba(80,140,255,0.35)',
		'color_marker'    => '#ff6b3d',
		'color_active'    => '#ffffff',
		'graticule'       => true,
		'shading'         => true,
		'autorotate'      => true,
		'speed'           => 6,        // graden per seconde, negatief = andere kant op
		'resume_delay'    => 1.5,      // seconden na loslaten voordat hij weer gaat draaien
		'start_lng'       => 5,        // lengtegraad die bij het laden vooraan staat
		'tilt'            => 20,       // breedtegraad die bij het laden in het midden staat
		'center_on_click' => true,
		'pause_when_open' => true,
		'show_panel'      => true,
		'panel_position'  => 'right',  // right | left
		'globe_width'     => 55,       // % van de breedte (op desktop)
		'show_labels'     => true,
		'show_image'      => true,
		'show_nav'        => true,
		'heading_tag'     => 'h3',
		'intro_title'     => '',
		'intro_text'      => '',
		'hint'            => __( 'Klik op een punt op de wereldbol om het project te bekijken.', 'projecten-wereldbol' ),
		'link_text'       => __( 'Bekijk project', 'projecten-wereldbol' ),
		'picker'          => '',       // alleen admin: selector van het coördinatenveld
	);
}

/**
 * Haalt de plekken op die coördinaten hebben.
 *
 * @param int[] $ids Optioneel: alleen deze berichten, in deze volgorde.
 */
function pwb_get_projects( $ids = array() ) {
	$args = array(
		'post_type'      => PWB_POST_TYPE,
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => array(
			'menu_order' => 'ASC',
			'title'      => 'ASC',
		),
		'no_found_rows'  => true,
	);
	$ids  = array_filter( array_map( 'absint', (array) $ids ) );
	if ( $ids ) {
		$args['post__in'] = $ids;
		$args['orderby']  = 'post__in';
	}

	$projects = array();
	foreach ( get_posts( $args ) as $post ) {
		$meta = pwb_get_project_meta( $post->ID );
		if ( null === $meta['lat'] || null === $meta['lng'] ) {
			continue;
		}
		$content = $post->post_content;
		$content = has_blocks( $content ) ? do_blocks( $content ) : wpautop( $content );

		$projects[] = array(
			'id'      => $post->ID,
			'title'   => get_the_title( $post ),
			'lat'     => $meta['lat'],
			'lng'     => $meta['lng'],
			'place'   => $meta['place'],
			'link'    => $meta['link'],
			'content' => do_shortcode( shortcode_unautop( $content ) ),
			'image'   => get_the_post_thumbnail( $post, 'medium_large', array( 'class' => 'pwb__image', 'loading' => 'lazy' ) ),
		);
	}

	return apply_filters( 'pwb_projects', $projects, $ids );
}

/**
 * Geeft de HTML van een wereldbol terug.
 *
 * @param array      $settings Zie pwb_default_settings().
 * @param array|null $projects Optioneel; standaard worden ze opgehaald met pwb_get_projects().
 */
function pwb_render_globe( $settings = array(), $projects = null ) {
	pwb_enqueue_assets();

	$s        = wp_parse_args( $settings, pwb_default_settings() );
	$projects = null === $projects ? pwb_get_projects( $s['ids'] ) : $projects;
	$uid      = wp_unique_id( 'pwb-' );
	$style    = 'filled' === $s['style'] ? 'filled' : 'dots';
	$heading  = in_array( $s['heading_tag'], array( 'h2', 'h3', 'h4', 'h5', 'div' ), true ) ? $s['heading_tag'] : 'h3';

	$config = array(
		'style'         => $style,
		'dataUrl'       => PWB_URL . ( 'filled' === $style ? 'assets/data/land.json' : 'assets/data/dots.json' ),
		'autorotate'    => (bool) $s['autorotate'],
		'speed'         => (float) $s['speed'],
		'resumeDelay'   => max( 0, (float) $s['resume_delay'] ) * 1000,
		'startLng'      => (float) $s['start_lng'],
		'tilt'          => max( -60, min( 60, (float) $s['tilt'] ) ),
		'centerOnClick' => (bool) $s['center_on_click'],
		'pauseWhenOpen' => (bool) $s['pause_when_open'],
		'graticule'     => (bool) $s['graticule'],
		'shading'       => (bool) $s['shading'],
		'picker'        => (string) $s['picker'],
	);

	$vars = array(
		'--pwb-ocean'       => $s['color_ocean'],
		'--pwb-land'        => $s['color_land'],
		'--pwb-graticule'   => $s['color_graticule'],
		'--pwb-outline'     => $s['color_outline'],
		'--pwb-glow'        => $s['color_glow'],
		'--pwb-marker'      => $s['color_marker'],
		'--pwb-active'      => $s['color_active'],
		'--pwb-globe-width' => max( 20, min( 80, (float) $s['globe_width'] ) ) . '%',
	);
	$css  = '';
	foreach ( $vars as $prop => $value ) {
		$value = pwb_sanitize_css_value( $value );
		if ( '' !== $value ) {
			$css .= $prop . ':' . $value . ';';
		}
	}

	$classes = array( 'pwb', 'pwb--' . $style );
	if ( $s['show_panel'] ) {
		$classes[] = 'pwb--has-panel';
		$classes[] = 'left' === $s['panel_position'] ? 'pwb--panel-left' : 'pwb--panel-right';
	}
	if ( $s['show_labels'] ) {
		$classes[] = 'pwb--labels';
	}

	ob_start();
	?>
	<div id="<?php echo esc_attr( $uid ); ?>" class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" style="<?php echo esc_attr( $css ); ?>" data-pwb="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
		<div class="pwb__stage">
			<canvas class="pwb__canvas" aria-hidden="true"></canvas>
			<div class="pwb__markers">
				<?php foreach ( $projects as $project ) : ?>
					<button type="button" class="pwb__marker" data-pwb-marker="<?php echo esc_attr( $project['id'] ); ?>" data-lat="<?php echo esc_attr( $project['lat'] ); ?>" data-lng="<?php echo esc_attr( $project['lng'] ); ?>"<?php echo $s['show_panel'] ? ' aria-controls="' . esc_attr( $uid . '-p-' . $project['id'] ) . '" aria-expanded="false"' : ''; ?><?php echo null === $project['lat'] ? ' hidden' : ''; ?>>
						<span class="pwb__dot" aria-hidden="true"></span>
						<span class="pwb__label"><?php echo esc_html( $project['title'] ); ?></span>
					</button>
				<?php endforeach; ?>
			</div>
		</div>

		<?php if ( $s['show_panel'] ) : ?>
			<div class="pwb__panel">
				<div class="pwb__intro" data-pwb-intro>
					<?php if ( $s['intro_title'] ) : ?>
						<<?php echo esc_html( $heading ); ?> class="pwb__intro-title"><?php echo esc_html( $s['intro_title'] ); ?></<?php echo esc_html( $heading ); ?>>
					<?php endif; ?>
					<?php if ( $s['intro_text'] ) : ?>
						<div class="pwb__intro-text"><?php echo wp_kses_post( wpautop( $s['intro_text'] ) ); ?></div>
					<?php endif; ?>
					<?php if ( $s['hint'] ) : ?>
						<p class="pwb__hint"><span class="pwb__hint-dot" aria-hidden="true"></span><?php echo esc_html( $s['hint'] ); ?></p>
					<?php endif; ?>
				</div>

				<?php foreach ( $projects as $i => $project ) : ?>
					<article class="pwb__project" id="<?php echo esc_attr( $uid . '-p-' . $project['id'] ); ?>" data-pwb-project="<?php echo esc_attr( $project['id'] ); ?>" aria-labelledby="<?php echo esc_attr( $uid . '-t-' . $project['id'] ); ?>" tabindex="-1" hidden>
						<button type="button" class="pwb__close" data-pwb-close aria-label="<?php esc_attr_e( 'Sluiten', 'projecten-wereldbol' ); ?>">
							<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
						</button>
						<?php if ( $s['show_image'] && ! empty( $project['image'] ) ) : ?>
							<div class="pwb__media"><?php echo wp_kses_post( $project['image'] ); ?></div>
						<?php endif; ?>
						<?php if ( ! empty( $project['place'] ) ) : ?>
							<p class="pwb__place"><?php echo esc_html( $project['place'] ); ?></p>
						<?php endif; ?>
						<<?php echo esc_html( $heading ); ?> class="pwb__title" id="<?php echo esc_attr( $uid . '-t-' . $project['id'] ); ?>"><?php echo esc_html( $project['title'] ); ?></<?php echo esc_html( $heading ); ?>>
						<div class="pwb__text"><?php echo wp_kses_post( $project['content'] ); ?></div>
						<?php if ( ! empty( $project['link'] ) && $s['link_text'] ) : ?>
							<a class="pwb__link" href="<?php echo esc_url( $project['link'] ); ?>"><?php echo esc_html( $s['link_text'] ); ?><span aria-hidden="true"> &rarr;</span></a>
						<?php endif; ?>
						<?php if ( $s['show_nav'] && count( $projects ) > 1 ) : ?>
							<nav class="pwb__nav" aria-label="<?php esc_attr_e( 'Andere projecten', 'projecten-wereldbol' ); ?>">
								<button type="button" class="pwb__nav-btn" data-pwb-step="-1"><span aria-hidden="true">&larr; </span><?php esc_html_e( 'Vorige', 'projecten-wereldbol' ); ?></button>
								<span class="pwb__count"><?php echo esc_html( ( $i + 1 ) . ' / ' . count( $projects ) ); ?></span>
								<button type="button" class="pwb__nav-btn" data-pwb-step="1"><?php esc_html_e( 'Volgende', 'projecten-wereldbol' ); ?><span aria-hidden="true"> &rarr;</span></button>
							</nav>
						<?php endif; ?>
					</article>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Laat alleen veilige CSS-kleurwaarden door (hex, rgb(a), hsl(a), var(--...), namen).
 */
function pwb_sanitize_css_value( $value ) {
	$value = trim( (string) $value );
	return preg_match( '/^[#a-zA-Z0-9(),.%\s\-]+$/', $value ) ? $value : '';
}

/**
 * Shortcode: [projecten_wereldbol stijl="dots|filled" paneel="right|left" ids="12,15" draaien="1" snelheid="6"]
 */
add_shortcode(
	'projecten_wereldbol',
	function ( $atts ) {
		$atts = shortcode_atts(
			array(
				'stijl'    => 'dots',
				'paneel'   => 'right',
				'ids'      => '',
				'draaien'  => '1',
				'snelheid' => '6',
			),
			$atts,
			'projecten_wereldbol'
		);
		return pwb_render_globe(
			array(
				'style'          => $atts['stijl'],
				'panel_position' => $atts['paneel'],
				'ids'            => wp_parse_id_list( $atts['ids'] ),
				'autorotate'     => '0' !== $atts['draaien'],
				'speed'          => (float) $atts['snelheid'],
			)
		);
	}
);
