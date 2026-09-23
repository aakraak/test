<?php
/**
 * Bricks-element "Projecten wereldbol".
 */

defined( 'ABSPATH' ) || exit;

class Pwb_Bricks_Element_Globe extends \Bricks\Element {
	public $category = 'general';
	public $name     = 'pwb-globe';
	public $icon     = 'ti-world';
	public $scripts  = array( 'pwbInit' );

	public function get_label() {
		return esc_html__( 'Projecten wereldbol', 'projecten-wereldbol' );
	}

	public function get_keywords() {
		return array( 'wereldbol', 'globe', 'kaart', 'map', 'projecten' );
	}

	public function set_control_groups() {
		$this->control_groups['projects'] = array(
			'title' => esc_html__( 'Projecten', 'projecten-wereldbol' ),
			'tab'   => 'content',
		);
		$this->control_groups['globe']    = array(
			'title' => esc_html__( 'Wereldbol', 'projecten-wereldbol' ),
			'tab'   => 'content',
		);
		$this->control_groups['motion']   = array(
			'title' => esc_html__( 'Draaien', 'projecten-wereldbol' ),
			'tab'   => 'content',
		);
		$this->control_groups['panel']    = array(
			'title' => esc_html__( 'Tekstpaneel', 'projecten-wereldbol' ),
			'tab'   => 'content',
		);
		$this->control_groups['typo']     = array(
			'title' => esc_html__( 'Typografie paneel', 'projecten-wereldbol' ),
			'tab'   => 'content',
		);
	}

	public function set_controls() {
		$d = pwb_default_settings();

		// Projecten.
		$this->controls['ids'] = array(
			'tab'         => 'content',
			'group'       => 'projects',
			'label'       => esc_html__( 'Toon alleen deze plekken', 'projecten-wereldbol' ),
			'type'        => 'select',
			'options'     => bricks_is_builder() ? $this->get_project_options() : array(),
			'multiple'    => true,
			'searchable'  => true,
			'clearable'   => true,
			'placeholder' => esc_html__( 'Alle plekken', 'projecten-wereldbol' ),
			'description' => esc_html__( 'Plekken beheer je in het WordPress-menu "Wereldbol".', 'projecten-wereldbol' ),
		);

		// Wereldbol.
		$this->controls['style']       = array(
			'tab'       => 'content',
			'group'     => 'globe',
			'label'     => esc_html__( 'Stijl', 'projecten-wereldbol' ),
			'type'      => 'select',
			'options'   => array(
				'dots'   => esc_html__( 'Stippen', 'projecten-wereldbol' ),
				'filled' => esc_html__( 'Gevuld land', 'projecten-wereldbol' ),
			),
			'default'   => $d['style'],
			'clearable' => false,
		);
		$this->controls['globe_width'] = array(
			'tab'         => 'content',
			'group'       => 'globe',
			'label'       => esc_html__( 'Breedte wereldbol (%)', 'projecten-wereldbol' ),
			'type'        => 'number',
			'min'         => 20,
			'max'         => 80,
			'default'     => $d['globe_width'],
			'description' => esc_html__( 'Aandeel van de breedte naast het tekstpaneel. Op mobiel staan ze onder elkaar.', 'projecten-wereldbol' ),
		);
		$colors = array(
			'color_ocean'     => esc_html__( 'Zee', 'projecten-wereldbol' ),
			'color_land'      => esc_html__( 'Land', 'projecten-wereldbol' ),
			'color_graticule' => esc_html__( 'Lengte-/breedtegraden', 'projecten-wereldbol' ),
			'color_outline'   => esc_html__( 'Rand', 'projecten-wereldbol' ),
			'color_glow'      => esc_html__( 'Gloed', 'projecten-wereldbol' ),
			'color_marker'    => esc_html__( 'Puntje', 'projecten-wereldbol' ),
			'color_active'    => esc_html__( 'Puntje (actief)', 'projecten-wereldbol' ),
		);
		foreach ( $colors as $key => $label ) {
			$this->controls[ $key ] = array(
				'tab'     => 'content',
				'group'   => 'globe',
				'label'   => $label,
				'type'    => 'color',
				'default' => array( 'rgb' => $d[ $key ] ),
			);
		}
		$this->controls['graticule'] = array(
			'tab'     => 'content',
			'group'   => 'globe',
			'label'   => esc_html__( 'Lengte-/breedtegraden tonen', 'projecten-wereldbol' ),
			'type'    => 'checkbox',
			'default' => true,
		);
		$this->controls['shading']   = array(
			'tab'     => 'content',
			'group'   => 'globe',
			'label'   => esc_html__( 'Diepte (schaduw)', 'projecten-wereldbol' ),
			'type'    => 'checkbox',
			'default' => true,
		);
		$this->controls['show_labels'] = array(
			'tab'     => 'content',
			'group'   => 'globe',
			'label'   => esc_html__( 'Projectnaam tonen bij hover', 'projecten-wereldbol' ),
			'type'    => 'checkbox',
			'default' => true,
		);

		// Draaien.
		$this->controls['autorotate']      = array(
			'tab'     => 'content',
			'group'   => 'motion',
			'label'   => esc_html__( 'Automatisch draaien', 'projecten-wereldbol' ),
			'type'    => 'checkbox',
			'default' => true,
		);
		$this->controls['speed']           = array(
			'tab'         => 'content',
			'group'       => 'motion',
			'label'       => esc_html__( 'Snelheid (graden per seconde)', 'projecten-wereldbol' ),
			'type'        => 'number',
			'min'         => -60,
			'max'         => 60,
			'step'        => 0.5,
			'default'     => $d['speed'],
			'description' => esc_html__( 'Negatief = andere kant op.', 'projecten-wereldbol' ),
		);
		$this->controls['resume_delay']    = array(
			'tab'     => 'content',
			'group'   => 'motion',
			'label'   => esc_html__( 'Weer draaien na loslaten (seconden)', 'projecten-wereldbol' ),
			'type'    => 'number',
			'min'     => 0,
			'max'     => 30,
			'step'    => 0.5,
			'default' => $d['resume_delay'],
		);
		$this->controls['start_lng']       = array(
			'tab'         => 'content',
			'group'       => 'motion',
			'label'       => esc_html__( 'Startpositie (lengtegraad)', 'projecten-wereldbol' ),
			'type'        => 'number',
			'min'         => -180,
			'max'         => 180,
			'default'     => $d['start_lng'],
			'description' => esc_html__( '5 = Nederland vooraan.', 'projecten-wereldbol' ),
		);
		$this->controls['tilt']            = array(
			'tab'     => 'content',
			'group'   => 'motion',
			'label'   => esc_html__( 'Kanteling (breedtegraad)', 'projecten-wereldbol' ),
			'type'    => 'number',
			'min'     => -60,
			'max'     => 60,
			'default' => $d['tilt'],
		);
		$this->controls['center_on_click'] = array(
			'tab'     => 'content',
			'group'   => 'motion',
			'label'   => esc_html__( 'Draai naar project bij klikken', 'projecten-wereldbol' ),
			'type'    => 'checkbox',
			'default' => true,
		);
		$this->controls['pause_when_open'] = array(
			'tab'     => 'content',
			'group'   => 'motion',
			'label'   => esc_html__( 'Stilstaan zolang een project open is', 'projecten-wereldbol' ),
			'type'    => 'checkbox',
			'default' => true,
		);

		// Tekstpaneel.
		$this->controls['panel_position'] = array(
			'tab'       => 'content',
			'group'     => 'panel',
			'label'     => esc_html__( 'Paneel', 'projecten-wereldbol' ),
			'type'      => 'select',
			'options'   => array(
				'right' => esc_html__( 'Rechts van de wereldbol', 'projecten-wereldbol' ),
				'left'  => esc_html__( 'Links van de wereldbol', 'projecten-wereldbol' ),
			),
			'default'   => 'right',
			'clearable' => false,
		);
		$this->controls['intro_title']    = array(
			'tab'   => 'content',
			'group' => 'panel',
			'label' => esc_html__( 'Introtitel (voordat er iets is aangeklikt)', 'projecten-wereldbol' ),
			'type'  => 'text',
		);
		$this->controls['intro_text']     = array(
			'tab'   => 'content',
			'group' => 'panel',
			'label' => esc_html__( 'Introtekst', 'projecten-wereldbol' ),
			'type'  => 'textarea',
		);
		$this->controls['hint']           = array(
			'tab'     => 'content',
			'group'   => 'panel',
			'label'   => esc_html__( 'Hinttekst', 'projecten-wereldbol' ),
			'type'    => 'text',
			'default' => $d['hint'],
		);
		$this->controls['heading_tag']    = array(
			'tab'       => 'content',
			'group'     => 'panel',
			'label'     => esc_html__( 'HTML-tag titel', 'projecten-wereldbol' ),
			'type'      => 'select',
			'options'   => array(
				'h2'  => 'h2',
				'h3'  => 'h3',
				'h4'  => 'h4',
				'h5'  => 'h5',
				'div' => 'div',
			),
			'default'   => 'h3',
			'clearable' => false,
		);
		$this->controls['link_text']      = array(
			'tab'     => 'content',
			'group'   => 'panel',
			'label'   => esc_html__( 'Linktekst', 'projecten-wereldbol' ),
			'type'    => 'text',
			'default' => $d['link_text'],
		);
		$this->controls['show_image']     = array(
			'tab'     => 'content',
			'group'   => 'panel',
			'label'   => esc_html__( 'Uitgelichte afbeelding tonen', 'projecten-wereldbol' ),
			'type'    => 'checkbox',
			'default' => true,
		);
		$this->controls['show_nav']       = array(
			'tab'     => 'content',
			'group'   => 'panel',
			'label'   => esc_html__( 'Vorige/volgende-knoppen', 'projecten-wereldbol' ),
			'type'    => 'checkbox',
			'default' => true,
		);
		$this->controls['panel_background'] = array(
			'tab'   => 'content',
			'group' => 'panel',
			'label' => esc_html__( 'Achtergrond paneel', 'projecten-wereldbol' ),
			'type'  => 'color',
			'css'   => array(
				array(
					'property' => 'background-color',
					'selector' => '.pwb__panel',
				),
			),
		);
		$this->controls['panel_padding']  = array(
			'tab'   => 'content',
			'group' => 'panel',
			'label' => esc_html__( 'Padding paneel', 'projecten-wereldbol' ),
			'type'  => 'spacing',
			'css'   => array(
				array(
					'property' => 'padding',
					'selector' => '.pwb__panel',
				),
			),
		);
		$this->controls['panel_border']   = array(
			'tab'   => 'content',
			'group' => 'panel',
			'label' => esc_html__( 'Rand paneel', 'projecten-wereldbol' ),
			'type'  => 'border',
			'css'   => array(
				array(
					'property' => 'border',
					'selector' => '.pwb__panel',
				),
			),
		);

		// Typografie (Bricks-native, dus live aanpasbaar in de builder).
		$typography = array(
			'typo_place' => array( esc_html__( 'Plaatsnaam', 'projecten-wereldbol' ), '.pwb__place' ),
			'typo_title' => array( esc_html__( 'Titel', 'projecten-wereldbol' ), '.pwb__title, .pwb__intro-title' ),
			'typo_text'  => array( esc_html__( 'Tekst', 'projecten-wereldbol' ), '.pwb__text, .pwb__intro-text, .pwb__hint' ),
			'typo_link'  => array( esc_html__( 'Link', 'projecten-wereldbol' ), '.pwb__link' ),
			'typo_label' => array( esc_html__( 'Label bij puntje', 'projecten-wereldbol' ), '.pwb__label' ),
		);
		foreach ( $typography as $key => $item ) {
			$this->controls[ $key ] = array(
				'tab'   => 'content',
				'group' => 'typo',
				'label' => $item[0],
				'type'  => 'typography',
				'css'   => array(
					array(
						'property' => 'font',
						'selector' => $item[1],
					),
				),
			);
		}
	}

	private function get_project_options() {
		$options = array();
		$posts   = get_posts(
			array(
				'post_type'      => PWB_POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
		foreach ( $posts as $post ) {
			$options[ $post->ID ] = get_the_title( $post );
		}
		return $options;
	}

	/**
	 * Bricks-kleurwaarde ({hex, rgb, raw}) naar een CSS-string.
	 */
	private static function color( $value ) {
		if ( is_array( $value ) ) {
			foreach ( array( 'raw', 'rgb', 'hsl', 'hex' ) as $key ) {
				if ( ! empty( $value[ $key ] ) ) {
					return $value[ $key ];
				}
			}
			return '';
		}
		return (string) $value;
	}

	public function enqueue_scripts() {
		pwb_enqueue_assets();
	}

	public function render() {
		$s        = $this->settings;
		$defaults = pwb_default_settings();
		$settings = array();

		// Selects, getallen en teksten: leeg = standaardwaarde.
		foreach ( array( 'style', 'globe_width', 'speed', 'resume_delay', 'start_lng', 'tilt', 'panel_position', 'heading_tag' ) as $key ) {
			$settings[ $key ] = isset( $s[ $key ] ) && '' !== $s[ $key ] ? $s[ $key ] : $defaults[ $key ];
		}
		foreach ( array( 'intro_title', 'intro_text', 'hint', 'link_text' ) as $key ) {
			$settings[ $key ] = isset( $s[ $key ] ) ? $s[ $key ] : '';
		}
		// Bricks bewaart uitgevinkte checkboxes niet: afwezig = uit.
		foreach ( array( 'graticule', 'shading', 'show_labels', 'autorotate', 'center_on_click', 'pause_when_open', 'show_image', 'show_nav' ) as $key ) {
			$settings[ $key ] = ! empty( $s[ $key ] );
		}
		foreach ( array( 'color_ocean', 'color_land', 'color_graticule', 'color_outline', 'color_glow', 'color_marker', 'color_active' ) as $key ) {
			$color            = isset( $s[ $key ] ) ? self::color( $s[ $key ] ) : '';
			$settings[ $key ] = '' !== $color ? $color : $defaults[ $key ];
		}
		$settings['ids'] = isset( $s['ids'] ) ? (array) $s['ids'] : array();

		$html = pwb_render_globe( $settings );

		if ( false === strpos( $html, 'data-pwb-marker' ) && bricks_is_builder_call() ) {
			$html .= '<p style="opacity:.6;font-size:13px;">' . esc_html__( 'Nog geen plekken met coördinaten. Voeg ze toe via het WordPress-menu "Wereldbol".', 'projecten-wereldbol' ) . '</p>';
		}

		echo "<div {$this->render_attributes( '_root' )}>" . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
