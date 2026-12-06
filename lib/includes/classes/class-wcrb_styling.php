<?php
/**
 * The file contains the functions related to Shortcode Pages
 *
 * Help setup pages to they can be used in notifications and other items
 *
 * @package computer-repair-shop
 * @version 3.7947
 */

defined( 'ABSPATH' ) || exit;

class WCRB_STYLING {
	private $TABID = "wcrb_styling";

	function __construct() {
        add_action( 'wc_rb_settings_tab_menu_item', array( $this, 'add_wcrb_stylings_menu' ), 10, 2 );
        add_action( 'wc_rb_settings_tab_body', array( $this, 'add_wcrb_styling_body' ), 10, 2 );
		add_action( 'wp_ajax_wcrb_submit_styling_settings', array( $this, 'wcrb_submit_styling_settings' ) );

		// Seed the front-end palette from the legacy options once (see the method).
		self::maybe_seed_frontend_palette();

		add_action( 'admin_head', array( $this, 'wcrb_enque_admin_custom_styles' ) );
		add_action( 'wp_head', array( $this, 'wcrb_enque_front_custom_styles' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'wcrb_enqueue_styling_admin_assets' ) );
    }

	/**
	 * Colour fields shown in the Styling section.
	 *
	 * These are the front-end dashboard colours, stored as `wcrb_<key>_color`.
	 * The wp-admin side has its own two options (`wcrb_primary_color` /
	 * `wcrb_secondary_color`, read through BACKEND_PREFIX), so changing a dashboard
	 * colour never restyles the admin screens.
	 *
	 * @return array<string, array{label:string, default:string, help:string}>
	 */
	public static function color_fields() {
		return array(
			'primary'        => array(
				'label'   => esc_html__( 'Primary Color', 'computer-repair-shop' ),
				'default' => '#063e70',
				'help'    => esc_html__( 'Buttons, links, active states and focus rings.', 'computer-repair-shop' ),
			),
			'secondary'      => array(
				'label'   => esc_html__( 'Secondary Color', 'computer-repair-shop' ),
				'default' => '#fd6742',
				'help'    => esc_html__( 'Accent for badges, highlights and the active menu marker.', 'computer-repair-shop' ),
			),
			'sidebar'        => array(
				'label'   => esc_html__( 'Sidebar Background', 'computer-repair-shop' ),
				'default' => '#172338',
				'help'    => esc_html__( 'Background of the dashboard navigation panel.', 'computer-repair-shop' ),
			),
			'sidebar_text'   => array(
				'label'   => esc_html__( 'Sidebar Text', 'computer-repair-shop' ),
				'default' => '#d5dbe4',
				'help'    => esc_html__( 'Navigation labels. Keep good contrast with the sidebar background.', 'computer-repair-shop' ),
			),
			'page_background' => array(
				'label'   => esc_html__( 'Page Background', 'computer-repair-shop' ),
				'default' => '#f4f7fb',
				'help'    => esc_html__( 'The canvas behind cards and tables.', 'computer-repair-shop' ),
			),
			'card_background' => array(
				'label'   => esc_html__( 'Card Background', 'computer-repair-shop' ),
				'default' => '#ffffff',
				'help'    => esc_html__( 'Cards, panels and modal surfaces.', 'computer-repair-shop' ),
			),
			'heading_text'   => array(
				'label'   => esc_html__( 'Heading Text', 'computer-repair-shop' ),
				'default' => '#172338',
				'help'    => esc_html__( 'Titles and card headings.', 'computer-repair-shop' ),
			),
			'body_text'      => array(
				'label'   => esc_html__( 'Body Text', 'computer-repair-shop' ),
				'default' => '#475569',
				'help'    => esc_html__( 'Regular text. Muted text is derived from it automatically.', 'computer-repair-shop' ),
			),
			'border'         => array(
				'label'   => esc_html__( 'Border Color', 'computer-repair-shop' ),
				'default' => '#e4eaf2',
				'help'    => esc_html__( 'Card edges, table rules and dividers.', 'computer-repair-shop' ),
			),
			'dark_background' => array(
				'label'   => esc_html__( 'Dark Mode Background', 'computer-repair-shop' ),
				'default' => '#16181d',
				'help'    => esc_html__( 'Dark-mode canvas behind cards.', 'computer-repair-shop' ),
			),
			'dark_surface'   => array(
				'label'   => esc_html__( 'Dark Mode Card', 'computer-repair-shop' ),
				'default' => '#212429',
				'help'    => esc_html__( 'Cards and panels in dark mode.', 'computer-repair-shop' ),
			),
			'print_header'   => array(
				'label'   => esc_html__( 'Print Header Color', 'computer-repair-shop' ),
				'default' => '#063e70',
				'help'    => esc_html__( 'Heading bands in the printed work orders, tickets and reports.', 'computer-repair-shop' ),
			),
		);
	}

	/**
	 * One-click starting points for the colour pickers.
	 *
	 * @return array<string, array{label:string, primary:string, secondary:string, sidebar:string}>
	 */
	public static function palette_presets() {
		return array(
			'default' => array(
				'label'     => esc_html__( 'RepairBuddy', 'computer-repair-shop' ),
				'primary'   => '#063e70',
				'secondary' => '#fd6742',
				'sidebar'   => '#172338',
			),
			'ocean'   => array(
				'label'     => esc_html__( 'Ocean', 'computer-repair-shop' ),
				'primary'   => '#0f766e',
				'secondary' => '#f59e0b',
				'sidebar'   => '#0b2d33',
			),
			'grape'   => array(
				'label'     => esc_html__( 'Grape', 'computer-repair-shop' ),
				'primary'   => '#6d28d9',
				'secondary' => '#ec4899',
				'sidebar'   => '#221b3a',
			),
			'forest'  => array(
				'label'     => esc_html__( 'Forest', 'computer-repair-shop' ),
				'primary'   => '#166534',
				'secondary' => '#ca8a04',
				'sidebar'   => '#14261b',
			),
			'graphite' => array(
				'label'     => esc_html__( 'Graphite', 'computer-repair-shop' ),
				'primary'   => '#374151',
				'secondary' => '#ef4444',
				'sidebar'   => '#111827',
			),
		);
	}

	/**
	 * Resolve one colour option to a safe hex value.
	 *
	 * Defaults to the front-end dashboard palette. Pass BACKEND_PREFIX for the
	 * wp-admin colours, which keep the legacy option names (`wcrb_primary_color`,
	 * `wcrb_secondary_color`) so sites that configured them before this screen was
	 * extended keep them. A leading-underscore variant of a front-end option is also
	 * accepted as a fallback: some installs ended up with `_wcrb_primary_color`, and
	 * silently resetting a shop's brand colour would be far worse than a lookup.
	 *
	 * @param string $key    Field key from color_fields().
	 * @param string $prefix Option prefix; see FRONTEND_PREFIX / BACKEND_PREFIX.
	 * @return string
	 */
	public static function get_color( $key, $prefix = self::FRONTEND_PREFIX ) {
		$fields  = self::color_fields();
		$default = isset( $fields[ $key ] ) ? $fields[ $key ]['default'] : '#000000';

		$candidates = array( $prefix . $key . '_color' );
		if ( self::FRONTEND_PREFIX === $prefix ) {
			// Legacy variant used by older front-end installs.
			$candidates[] = '_wcrb_' . $key . '_color';
		}

		foreach ( $candidates as $option ) {
			$value = sanitize_hex_color( get_option( $option ) );
			if ( ! empty( $value ) ) {
				return $value;
			}
		}

		return $default;
	}

	/**
	 * Read a colour exactly as stored, with no default applied.
	 *
	 * `get_color()` falls back to the RepairBuddy default, which is right for
	 * rendering but wrong for deciding whether a site has configured a colour.
	 *
	 * @param string $key    Field key from color_fields().
	 * @param string $prefix Option prefix.
	 * @return string Saved hex, or '' when nothing valid is stored.
	 */
	public static function get_saved_color( $key, $prefix = self::FRONTEND_PREFIX ) {
		$value = sanitize_hex_color( get_option( $prefix . $key . '_color' ) );
		return empty( $value ) ? '' : $value;
	}

	/**
	 * Option prefix for the front-end dashboard palette.
	 *
	 * Must stay distinct from BACKEND_PREFIX: the palette and the admin colours are
	 * two independent settings, and an overlapping name would let one overwrite the
	 * other (`wcrb_primary_color` already belongs to the admin side).
	 */
	const FRONTEND_PREFIX = 'wcrb_frontend_';

	/**
	 * Option prefix mapping the wp-admin colours onto the legacy option names
	 * `wcrb_primary_color` / `wcrb_secondary_color`, which existing sites already
	 * have. Only the Primary/Secondary keys exist on that side.
	 */
	const BACKEND_PREFIX = 'wcrb_';

	/** Option flag recording that the front-end palette has been seeded. */
	const MIGRATION_FLAG = 'wcrb_frontend_palette_seeded';

	/**
	 * Give existing sites their front-end colours on first run.
	 *
	 * Before the palette got its own options, the dashboard read the same two options
	 * the admin side used (`wcrb_primary_color`, `wcrb_secondary_color`). Now that the
	 * two are independent, copy those old values across once so a site that already
	 * styled its dashboard keeps looking the same — and so setting the dashboard to a
	 * RepairBuddy preset no longer alters the admin colours.
	 *
	 * Runs once (guarded by MIGRATION_FLAG) and never overwrites a dashboard colour
	 * the site has already saved.
	 */
	public static function maybe_seed_frontend_palette() {
		if ( get_option( self::MIGRATION_FLAG ) ) {
			return;
		}

		foreach ( array( 'primary', 'secondary' ) as $key ) {
			if ( '' !== self::get_saved_color( $key, self::FRONTEND_PREFIX ) ) {
				continue;
			}
			$legacy = self::get_saved_color( $key, self::BACKEND_PREFIX );
			if ( '' !== $legacy ) {
				update_option( self::FRONTEND_PREFIX . $key . '_color', $legacy );
			}
		}

		update_option( self::MIGRATION_FLAG, 1 );
	}

	/**
	 * Every front-end colour, ready for the stylesheet.
	 *
	 * Front-end only: the admin side reads `wcrb_primary_color` /
	 * `wcrb_secondary_color` directly (see wcrb_enque_admin_custom_styles()), so the
	 * two setups stay independent.
	 *
	 * @return array<string, string>
	 */
	public static function get_palette() {
		$palette = array();
		foreach ( array_keys( self::color_fields() ) as $key ) {
			$palette[ $key ] = self::get_color( $key, self::FRONTEND_PREFIX );
		}
		return $palette;
	}

	/**
	 * Mix a hex colour towards another one.
	 *
	 * @param string $hex     #rrggbb.
	 * @param string $towards #rrggbb target.
	 * @param float  $amount  0 = keep, 1 = fully the target.
	 * @return string
	 */
	public static function mix_color( $hex, $towards, $amount ) {
		$hex     = sanitize_hex_color( $hex );
		$towards = sanitize_hex_color( $towards );
		if ( empty( $hex ) || empty( $towards ) ) {
			return $hex ? $hex : $towards;
		}

		$from = array(
			hexdec( substr( $hex, 1, 2 ) ),
			hexdec( substr( $hex, 3, 2 ) ),
			hexdec( substr( $hex, 5, 2 ) ),
		);
		$to = array(
			hexdec( substr( $towards, 1, 2 ) ),
			hexdec( substr( $towards, 3, 2 ) ),
			hexdec( substr( $towards, 5, 2 ) ),
		);

		$out = array();
		for ( $i = 0; $i < 3; $i++ ) {
			$out[ $i ] = (int) round( $from[ $i ] + ( $to[ $i ] - $from[ $i ] ) * max( 0, min( 1, $amount ) ) );
		}

		return sprintf( '#%02x%02x%02x', $out[0], $out[1], $out[2] );
	}

	/**
	 * Relative luminance, used to decide whether text on a colour should be dark or
	 * light. Keeps custom palettes readable instead of hard-coding white labels.
	 *
	 * @param string $hex #rrggbb.
	 * @return float 0 (black) .. 1 (white).
	 */
	public static function luminance( $hex ) {
		$hex = sanitize_hex_color( $hex );
		if ( empty( $hex ) ) {
			return 0.0;
		}

		$channels = array(
			hexdec( substr( $hex, 1, 2 ) ) / 255,
			hexdec( substr( $hex, 3, 2 ) ) / 255,
			hexdec( substr( $hex, 5, 2 ) ) / 255,
		);
		foreach ( $channels as $i => $channel ) {
			$channels[ $i ] = ( $channel <= 0.03928 ) ? $channel / 12.92 : pow( ( $channel + 0.055 ) / 1.055, 2.4 );
		}

		return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
	}

	/**
	 * Readable text colour for a filled (brand) surface.
	 *
	 * @param string $hex #rrggbb background.
	 * @return string
	 */
	public static function contrast_text( $hex ) {
		return ( self::luminance( $hex ) > 0.55 ) ? '#111827' : '#ffffff';
	}

	/**
	 * CSS custom properties for the saved palette.
	 *
	 * Returns the light values, plus (optionally) the dark-mode swaps. The token names
	 * match css/style.css, which is the single place that defines the defaults.
	 *
	 * @param string $scope 'light' (default) or 'dark'.
	 * @return string
	 */
	public static function palette_css_vars( $scope = 'light' ) {
		$p        = self::get_palette();
		$muted    = self::mix_color( $p['body_text'], $p['page_background'], 0.35 );
		$on_brand = self::contrast_text( $p['primary'] );

		if ( 'dark' === $scope ) {
			return implode( ';', array(
				'--wcrb-page-bg:' . $p['dark_background'],
				'--wcrb-surface:' . $p['dark_surface'],
				'--wcrb-surface-2:' . self::mix_color( $p['dark_surface'], '#ffffff', 0.06 ),
				'--wcrb-surface-3:' . self::mix_color( $p['dark_surface'], '#ffffff', 0.12 ),
				'--wcrb-border:' . self::mix_color( $p['dark_surface'], '#ffffff', 0.12 ),
				'--wcrb-border-strong:' . self::mix_color( $p['dark_surface'], '#ffffff', 0.2 ),
				'--wcrb-ink:' . self::mix_color( $p['dark_surface'], '#ffffff', 0.9 ),
				'--wcrb-ink-soft:' . self::mix_color( $p['dark_surface'], '#ffffff', 0.72 ),
				'--wcrb-ink-muted:' . self::mix_color( $p['dark_surface'], '#ffffff', 0.55 ),
				'--wcrb-sidebar-bg:' . self::mix_color( $p['dark_background'], '#000000', 0.3 ),
				'--wcrb-topbar-bg:' . $p['dark_surface'],
			) ) . ';';
		}

		return implode( ';', array(
			'--wcrb-brand:' . $p['primary'],
			'--wcrb-on-brand:' . $on_brand,
			'--wcrb-brand-accent:' . $p['secondary'],
			'--wcrb-page-bg:' . $p['page_background'],
			'--wcrb-surface:' . $p['card_background'],
			'--wcrb-surface-2:' . self::mix_color( $p['card_background'], $p['border'], 0.35 ),
			'--wcrb-surface-3:' . self::mix_color( $p['card_background'], $p['border'], 0.75 ),
			'--wcrb-border:' . $p['border'],
			'--wcrb-border-strong:' . self::mix_color( $p['border'], $p['heading_text'], 0.18 ),
			'--wcrb-ink:' . $p['heading_text'],
			'--wcrb-ink-soft:' . $p['body_text'],
			'--wcrb-ink-muted:' . $muted,
			'--wcrb-sidebar-bg:' . $p['sidebar'],
			'--wcrb-sidebar-ink:' . $p['sidebar_text'],
			'--wcrb-topbar-bg:' . $p['card_background'],
			'--wcrb-print-header:' . $p['print_header'],
		) ) . ';';
	}

	/**
	 * rgba() string for a hex colour, for translucent tints (focus rings, badge
	 * backgrounds). Returns '' for an invalid colour so the rule is simply skipped.
	 *
	 * @param string $hex   #rrggbb.
	 * @param float  $alpha 0..1.
	 * @return string
	 */
	public static function border_alpha( $hex, $alpha = 0.2 ) {
		$hex = sanitize_hex_color( $hex );
		if ( empty( $hex ) ) {
			return '';
		}

		$alpha = max( 0, min( 1, (float) $alpha ) );
		return 'rgba('
			. hexdec( substr( $hex, 1, 2 ) ) . ','
			. hexdec( substr( $hex, 3, 2 ) ) . ','
			. hexdec( substr( $hex, 5, 2 ) ) . ','
			. rtrim( rtrim( number_format( $alpha, 3, '.', '' ), '0' ), '.' ) . ')';
	}

	/**
	 * Is the current admin request the plugin's own settings screen?
	 *
	 * The screen is registered as `?page=wc-computer-rep-shop-handle`. Depending on the
	 * context WordPress reports it as `toplevel_page_<slug>` (screen id/base) while
	 * `$_GET['page']` always carries the bare slug, so both are accepted.
	 */
	private function is_plugin_settings_screen() {
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
		if ( 'wc-computer-rep-shop-handle' === $page ) {
			return true;
		}

		$screen = get_current_screen();
		if ( ! $screen ) {
			return false;
		}

		return in_array(
			$screen->id,
			array( 'toplevel_page_wc-computer-rep-shop-handle', 'wc-computer-rep-shop-handle' ),
			true
		);
	}

	/**
	 * Styles + script for the Styling section.
	 *
	 * Inline (a few lines each) so the settings tab costs no extra HTTP requests; the
	 * method only runs on the plugin's own settings screen.
	 */
	public function wcrb_enqueue_styling_admin_assets() {
		if ( ! $this->is_plugin_settings_screen() ) {
			return;
		}

		$css = '
			.wcrb-setting-help{color:#646970;font-size:12px;margin:.35rem 0 0;}
			.wcrb-color-table th{width:220px;vertical-align:top;}
			.wcrb-color-control{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;}
			.wcrb-color-control input[type="color"]{width:52px;height:38px;padding:2px;cursor:pointer;border:1px solid #c3c4c7;border-radius:4px;background:#fff;}
			.wcrb-color-control .wcrb-color-hex{width:110px;font-family:monospace;text-transform:uppercase;}
			.wcrb-color-control .wcrb-color-reset{padding:4px 10px;height:auto;line-height:1.6;}
			.wcrb-theme-presets{display:flex;flex-wrap:wrap;gap:.6rem;margin:.75rem 0 1.25rem;}
			.wcrb-theme-preset{display:flex;flex-direction:column;align-items:center;gap:.35rem;padding:.55rem .75rem;border:1px solid #c3c4c7;border-radius:6px;background:#fff;cursor:pointer;font-size:12px;color:#1d2327;}
			.wcrb-theme-preset:hover,.wcrb-theme-preset:focus{border-color:#2271b1;box-shadow:0 0 0 1px #2271b1;outline:none;}
			.wcrb-theme-preset-swatches{display:flex;border-radius:4px;overflow:hidden;}
			.wcrb-theme-preset-swatches span{display:block;width:22px;height:22px;}
			.wcrb-color-preview{display:flex;border:1px solid #dcdcde;border-radius:8px;overflow:hidden;max-width:640px;}
			.wcrb-color-preview-sidebar{display:flex;flex-direction:column;gap:4px;padding:14px 10px;width:150px;flex:0 0 auto;}
			.wcrb-color-preview-nav{padding:6px 10px;border-radius:5px;font-size:12px;}
			.wcrb-color-preview-nav-active{font-weight:600;}
			.wcrb-color-preview-main{flex:1;padding:16px;margin:10px;min-width:0;}
			.wcrb-color-preview-title{font-size:16px;font-weight:700;margin-bottom:4px;}
			.wcrb-color-preview-muted{font-size:12px;margin-bottom:12px;}
			.wcrb-color-preview-row{display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
			.wcrb-color-preview-btn{display:inline-block;padding:6px 14px;border-radius:6px;font-size:12px;font-weight:600;}
			.wcrb-color-preview-btn-outline{border:1px solid currentColor;background:transparent;}
			.wcrb-color-preview-badge{display:inline-block;padding:4px 10px;border-radius:999px;font-size:11px;font-weight:700;}
		';
		wp_register_style( 'wcrb-styling-admin', false, array(), WC_CR_SHOP_VERSION );
		wp_enqueue_style( 'wcrb-styling-admin' );
		wp_add_inline_style( 'wcrb-styling-admin', $css );

		wp_enqueue_script(
			'wcrb-styling-admin',
			WC_COMPUTER_REPAIR_DIR_URL . '/assets/admin/js/styling-settings.js',
			array(),
			WC_CR_SHOP_VERSION,
			true
		);
	}

	function add_wcrb_stylings_menu() {
        $active = '';

        $menu_output = '<li class="tabs-title' . esc_attr( $active ) . '" role="presentation">';
        $menu_output .= '<a href="#' . esc_attr( $this->TABID ) . '" role="tab" aria-controls="' . esc_attr( $this->TABID ) . '" aria-selected="true" id="' . esc_attr( $this->TABID ) . '-label">';
        $menu_output .= '<h2>' . esc_html__( 'Styling & Labels', 'computer-repair-shop' ) . '</h2>';
        $menu_output .=	'</a>';
        $menu_output .= '</li>';

        echo wp_kses_post( $menu_output );
    }
	
	function add_wcrb_styling_body() {
        $active = '';

		$is_active = wc_rs_license_state();

		$setting_body = '<div class="tabs-panel team-wrap' . esc_attr( $active ) . '" 
        id="' . esc_attr( $this->TABID ) . '" 
        role="tabpanel" 
        aria-hidden="true" 
        aria-labelledby="' . esc_attr( $this->TABID ) . '-label">';

		$setting_body .= '<div class="wc-rb-manage-devices">';
		$setting_body .= '<h2>' . esc_html__( 'Styling & Labels', 'computer-repair-shop' ) . '</h2>';
		$setting_body .= '<div class="' . esc_attr( $this->TABID ) . '"></div>';
		$setting_body .= '<form data-async data-abide class="needs-validation" novalidate method="post" data-success-class=".' . esc_attr( $this->TABID ) . '">';

		$setting_body .= '<h2>' . esc_html__( 'Labels', 'computer-repair-shop' ) . '</h2>';
		$setting_body .= '<table class="form-table border"><tbody>';
		$setting_body .= '<tr>';
		//Primary Color
		$_value = get_option( 'wcrb_delivery_date_label' );
		$_value = ( empty( $_value ) ) ? wcrb_get_label( 'delivery_date', 'first' ) : $_value;
		$setting_body .= '<td><label for="wcrb_delivery_date_label">' . sprintf( /* translators: %s: delivery date label from Settings */ esc_html__( '%s label', 'computer-repair-shop' ), wcrb_get_label( 'delivery_date', 'first' ) );
		$setting_body .= '<input type="text" value="' . esc_html( $_value ) . '" id="wcrb_delivery_date_label" class="form-control" name="wcrb_delivery_date_label" />';
		$setting_body .= '</label></td>';

		$_value = get_option( 'wcrb_pickup_date_label' );
		$_value = ( empty( $_value ) ) ? wcrb_get_label( 'pickup_date', 'first' ) : $_value;
		$setting_body .= '<td><label for="wcrb_pickup_date_label">' . sprintf( /* translators: %s: pickup date label from Settings */ esc_html__( '%s label', 'computer-repair-shop' ), wcrb_get_label( 'pickup_date', 'first' ) );
		$setting_body .= '<input type="text" value="' . esc_html( $_value ) . '" id="wcrb_pickup_date_label" class="form-control" name="wcrb_pickup_date_label" /></label>';
		$setting_body .= '</td>';

		$setting_body .= '</tr>';

		$setting_body .= '<tr>';
		$_value = get_option( 'wcrb_nextservice_date_label' );
		$_value = ( empty( $_value ) ) ? wcrb_get_label( 'nextservice_date', 'first' ) : $_value;
		$setting_body .= '<td><label for="wcrb_nextservice_date_label">' . sprintf( /* translators: %s: next service date label from Settings */ esc_html__( '%s label', 'computer-repair-shop' ), wcrb_get_label( 'nextservice_date', 'first' ) );
		$setting_body .= '<input type="text" value="' . esc_html( $_value ) . '" id="wcrb_nextservice_date_label" class="form-control" name="wcrb_nextservice_date_label" />';
		$setting_body .= '</label></td>';

		$_value = get_option( 'wcrb_casenumber_label' );
		$_value = ( empty( $_value ) ) ? wcrb_get_label( 'casenumber', 'first' ) : $_value;
		$setting_body .= '<td><label for="wcrb_casenumber_label">' . sprintf( /* translators: %s: case number label from Settings */ esc_html__( '%s label', 'computer-repair-shop' ), wcrb_get_label( 'casenumber', 'first' ) );
		$setting_body .= '<input type="text" value="' . esc_html( $_value ) . '" id="wcrb_casenumber_label" class="form-control" name="wcrb_casenumber_label" />';
		$setting_body .= '</label></td>';

		$setting_body .= '</tr>';

		$setting_body .= '</tbody></table>';

		$setting_body .= '<h2>' . esc_html__( 'Front-end Dashboard Colors', 'computer-repair-shop' ) . '</h2>';
		$setting_body .= '<p class="wcrb-setting-help">' . esc_html__( 'Pick a preset to start, then fine-tune it. Each colour is applied to the front-end dashboard and the print templates.', 'computer-repair-shop' ) . '</p>';

		// Presets: one click fills every picker in this section (still editable after).
		$setting_body .= '<div class="wcrb-theme-presets" data-wcrb-presets>';
		foreach ( self::palette_presets() as $preset_key => $preset ) {
			$setting_body .= '<button type="button" class="wcrb-theme-preset" data-wcrb-preset="' . esc_attr( $preset_key ) . '">';
			$setting_body .= '<span class="wcrb-theme-preset-swatches">';
			$setting_body .= '<span style="background-color:' . esc_attr( $preset['primary'] ) . '"></span>';
			$setting_body .= '<span style="background-color:' . esc_attr( $preset['secondary'] ) . '"></span>';
			$setting_body .= '<span style="background-color:' . esc_attr( $preset['sidebar'] ) . '"></span>';
			$setting_body .= '</span>';
			$setting_body .= '<span class="wcrb-theme-preset-name">' . esc_html( $preset['label'] ) . '</span>';
			$setting_body .= '</button>';
		}
		$setting_body .= '</div>';

		$setting_body .= '<table class="form-table border wcrb-color-table"><tbody>';
		foreach ( self::color_fields() as $field_key => $field ) {
			$value = self::get_color( $field_key, self::FRONTEND_PREFIX );

			$setting_body .= '<tr>';
			$setting_body .= '<th scope="row"><label for="wcrb_' . esc_attr( $field_key ) . '">' . esc_html( $field['label'] ) . '</label></th>';
			$setting_body .= '<td>';
			$setting_body .= '<div class="wcrb-color-control">';
			$setting_body .= '<input type="color" value="' . esc_attr( $value ) . '" id="wcrb_' . esc_attr( $field_key ) . '" class="form-control wcrb-color-input" name="wcrb_' . esc_attr( $field_key ) . '" data-wcrb-color="' . esc_attr( $field_key ) . '" />';
			$setting_body .= '<input type="text" value="' . esc_attr( $value ) . '" class="form-control wcrb-color-hex" aria-label="' . esc_attr( $field['label'] ) . '" data-wcrb-color-hex="' . esc_attr( $field_key ) . '" spellcheck="false" maxlength="7" />';
			$setting_body .= '<button type="button" class="button wcrb-color-reset" data-wcrb-color-reset="' . esc_attr( $field_key ) . '" data-default="' . esc_attr( $field['default'] ) . '">' . esc_html__( 'Reset', 'computer-repair-shop' ) . '</button>';
			$setting_body .= '</div>';
			$setting_body .= '<p class="wcrb-setting-help">' . esc_html( $field['help'] ) . '</p>';
			$setting_body .= '</td>';
			$setting_body .= '</tr>';
		}
		$setting_body .= '</tbody></table>';

		/*
		 * ------------------------------------------------------------------
		 * Backend Colors
		 * ------------------------------------------------------------------
		 * The wp-admin side (job editor, device and service screens, print pages) has
		 * always been themed from its own two options: `wcrb_primary_color` and
		 * `wcrb_secondary_color`. They are read back through the `wcrb_backend_` prefix
		 * so this section keeps showing what is actually stored for the admin, and
		 * editing it never touches the front-end palette above.
		 *
		 * The panel above is the front-end palette; these two are the admin-side
		 * colours. They are independent by design: a site can keep a legacy admin
		 * colour while switching the dashboard to a RepairBuddy preset.
		 * ------------------------------------------------------------------
		 */
		$setting_body .= '<h2>' . esc_html__( 'Backend Colors', 'computer-repair-shop' ) . '</h2>';
		$setting_body .= '<p class="wcrb-setting-help">' . esc_html__( 'Used on the WordPress admin screens (jobs, devices, services, print pages). These are saved separately from the dashboard palette above.', 'computer-repair-shop' ) . '</p>';

		$setting_body .= '<table class="form-table border wcrb-color-table wcrb-backend-color-table"><tbody>';

		// Primary Color (option: wcrb_primary_color).
		$backend_primary = self::get_color( 'primary', self::BACKEND_PREFIX );
		$setting_body .= '<tr>';
		$setting_body .= '<th scope="row"><label for="wcrb_primary_color">' . esc_html__( 'Primary Color', 'computer-repair-shop' ) . '</label></th>';
		$setting_body .= '<td>';
		$setting_body .= '<div class="wcrb-color-control">';
		$setting_body .= '<input type="color" value="' . esc_attr( $backend_primary ) . '" id="wcrb_primary_color" class="form-control wcrb-color-input" name="wcrb_primary_color" data-wcrb-color="primary_color" />';
		$setting_body .= '<input type="text" value="' . esc_attr( $backend_primary ) . '" class="form-control wcrb-color-hex" aria-label="' . esc_attr__( 'Primary Color', 'computer-repair-shop' ) . '" data-wcrb-color-hex="primary_color" spellcheck="false" maxlength="7" />';
		$setting_body .= '<button type="button" class="button wcrb-color-reset" data-wcrb-color-reset="primary_color" data-default="' . esc_attr( self::color_fields()['primary']['default'] ) . '">' . esc_html__( 'Reset', 'computer-repair-shop' ) . '</button>';
		$setting_body .= '</div>';
		$setting_body .= '<p class="wcrb-setting-help">' . esc_html__( 'Buttons, active tabs and headings in the admin.', 'computer-repair-shop' ) . '</p>';
		$setting_body .= '</td>';
		$setting_body .= '</tr>';

		// Secondary Color (option: wcrb_secondary_color).
		$backend_secondary = self::get_color( 'secondary', self::BACKEND_PREFIX );
		$setting_body .= '<tr>';
		$setting_body .= '<th scope="row"><label for="wcrb_secondary_color">' . esc_html__( 'Secondary Color', 'computer-repair-shop' ) . '</label></th>';
		$setting_body .= '<td>';
		$setting_body .= '<div class="wcrb-color-control">';
		$setting_body .= '<input type="color" value="' . esc_attr( $backend_secondary ) . '" id="wcrb_secondary_color" class="form-control wcrb-color-input" name="wcrb_secondary_color" data-wcrb-color="secondary_color" />';
		$setting_body .= '<input type="text" value="' . esc_attr( $backend_secondary ) . '" class="form-control wcrb-color-hex" aria-label="' . esc_attr__( 'Secondary Color', 'computer-repair-shop' ) . '" data-wcrb-color-hex="secondary_color" spellcheck="false" maxlength="7" />';
		$setting_body .= '<button type="button" class="button wcrb-color-reset" data-wcrb-color-reset="secondary_color" data-default="' . esc_attr( self::color_fields()['secondary']['default'] ) . '">' . esc_html__( 'Reset', 'computer-repair-shop' ) . '</button>';
		$setting_body .= '</div>';
		$setting_body .= '<p class="wcrb-setting-help">' . esc_html__( 'Highlights, badges and the active menu marker in the admin.', 'computer-repair-shop' ) . '</p>';
		$setting_body .= '</td>';
		$setting_body .= '</tr>';

		$setting_body .= '</tbody></table>';

		// Live preview: rendered with the values currently in the form.
		$setting_body .= '<h2>' . esc_html__( 'Preview', 'computer-repair-shop' ) . '</h2>';
		$setting_body .= '<div class="wcrb-color-preview" data-wcrb-preview>';
		$setting_body .= '<div class="wcrb-color-preview-sidebar" data-wcrb-preview="sidebar"><span class="wcrb-color-preview-nav wcrb-color-preview-nav-active" data-wcrb-preview="primary">' . esc_html__( 'Dashboard', 'computer-repair-shop' ) . '</span><span class="wcrb-color-preview-nav">' . esc_html__( 'Jobs', 'computer-repair-shop' ) . '</span><span class="wcrb-color-preview-nav">' . esc_html__( 'Customers', 'computer-repair-shop' ) . '</span></div>';
		$setting_body .= '<div class="wcrb-color-preview-main" data-wcrb-preview="card">';
		$setting_body .= '<div class="wcrb-color-preview-title" data-wcrb-preview="heading">' . esc_html__( 'Revenue this week', 'computer-repair-shop' ) . '</div>';
		$setting_body .= '<div class="wcrb-color-preview-muted" data-wcrb-preview="text">' . esc_html__( 'Example secondary text in the dashboard.', 'computer-repair-shop' ) . '</div>';
		$setting_body .= '<div class="wcrb-color-preview-row">';
		$setting_body .= '<span class="wcrb-color-preview-btn" data-wcrb-preview="primary">' . esc_html__( 'Button', 'computer-repair-shop' ) . '</span>';
		$setting_body .= '<span class="wcrb-color-preview-btn wcrb-color-preview-btn-outline" data-wcrb-preview="outline">' . esc_html__( 'Outline', 'computer-repair-shop' ) . '</span>';
		$setting_body .= '<span class="wcrb-color-preview-badge" data-wcrb-preview="secondary">' . esc_html__( 'New', 'computer-repair-shop' ) . '</span>';
		$setting_body .= '</div>';
		$setting_body .= '</div>';
		$setting_body .= '</div>';

		$setting_body .= '<input type="hidden" name="form_type" value="wcrb_update_settings" />';
		$setting_body .= '<input type="hidden" name="form_action" value="wcrb_submit_styling_settings" />';
		$setting_body .= wp_nonce_field( 'rbqb_nonce_styling', 'rbqb_nonce_styling_field', true, false );
		/* The page has no shared `.form-message` element, and the tab's own class is
		   set to `.wcrb_styling` (no such element either), so AJAX replies — including
		   "Settings updated!" — had nowhere to land. */
		$setting_body .= '<div class="wcrb_styling form-message"></div>';

		if ( $is_active ) {
			$setting_body .= '<button type="submit" class="button button-primary" data-type="rbssubmitdevices">' . esc_html__( 'Update Options', 'computer-repair-shop' ) . '</button>';
		} else {
			$setting_body .= wcrb_pro_required_notice();
		}
		$setting_body .= '</form>';

		$setting_body .= '</div><!-- wc rb Devices /-->';
		$setting_body .= '</div><!-- Tabs Panel /-->';

		$allowedHTML = ( function_exists( 'wc_return_allowed_tags' ) ) ? wc_return_allowed_tags() : '';
		echo wp_kses( $setting_body, $allowedHTML );
	}

	function wcrb_submit_styling_settings() {
		$message = '';
		$success = 'NO';

		if ( ! wc_rs_license_state() ) {
			$values['message'] = esc_html__( 'Activation of plugin is required to customize styling and labels.', 'computer-repair-shop' );
			$values['success'] = 'NO';
			wp_send_json( $values );
			wp_die();
		}

		if ( ! isset( $_POST['rbqb_nonce_styling_field'] ) || ! wp_verify_nonce( $_POST['rbqb_nonce_styling_field'], 'rbqb_nonce_styling' ) ) {
			$message = esc_html__( "Something is wrong with your submission!", "computer-repair-shop" );
		} else {
			$_label_inputs = array(
				'wcrb_delivery_date_label',
				'wcrb_pickup_date_label',
				'wcrb_nextservice_date_label',
				'wcrb_casenumber_label',
			);
			// Labels are free text: trimmed and stripped, never used as markup.
			foreach ( $_label_inputs as $label_key ) {
				$label_value = ( ! isset( $_POST[ $label_key ] ) ) ? '' : sanitize_text_field( wp_unslash( $_POST[ $label_key ] ) );
				update_option( $label_key, $label_value );
			}

			/*
			 * Colours: only the keys declared in color_fields() are accepted, and each
			 * value must be a #rrggbb hex. Anything else is skipped rather than stored,
			 * so a malformed value can never reach a stylesheet.
			 *
			 * The palette above posts the short names (`wcrb_primary`, `wcrb_secondary`,
			 * …) — see the `name="wcrb_<key>"` attributes in add_wcrb_styling_body() —
			 * while the option is stored as `wcrb_<key>_color`. Reading the option name
			 * straight out of $_POST meant nothing was ever saved, even though the
			 * response still said "Settings updated!". Both spellings are accepted so
			 * the handler cannot drift from the markup again.
			 *
			 * The palette and the Backend section are independent: each posts its own
			 * field names and writes its own options, so a front-end change never
			 * rewrites the admin-side colours (and the reverse).
			 */
			$posted_colors = array();
			foreach ( self::color_fields() as $field_key => $field ) {
				/*
				 * The form field keeps its short name (`wcrb_primary`, …) — the markup is
				 * unchanged — while the option it maps to is namespaced for the front end
				 * (`wcrb_frontend_primary_color`). Only the stored name is prefixed.
				 */
				$input_name   = 'wcrb_' . $field_key;
				$field_option = self::FRONTEND_PREFIX . $field_key . '_color';

				$posted = null;
				if ( isset( $_POST[ $input_name ] ) ) {
					$posted = wp_unslash( $_POST[ $input_name ] );
				} elseif ( isset( $_POST[ $field_option ] ) ) {
					$posted = wp_unslash( $_POST[ $field_option ] );
				}

				if ( null === $posted ) {
					continue;
				}

				$value = sanitize_hex_color( $posted );
				if ( empty( $value ) ) {
					continue;
				}

				$posted_colors[ $field_key ] = $value;
			}

			foreach ( $posted_colors as $field_key => $value ) {
				update_option( self::FRONTEND_PREFIX . $field_key . '_color', $value );

				// Keep an underscore-prefixed value in step too, when one exists on the site.
				$legacy_option = '_wcrb_' . $field_key . '_color';
				if ( false !== get_option( $legacy_option ) ) {
					update_option( $legacy_option, $value );
				}
			}

			/*
			 * "Backend Colors" stores the wp-admin colours in their own options
			 * (`wcrb_primary_color`, `wcrb_secondary_color`). Both sections live in one
			 * form, but these fields are read into a separate array and written to
			 * separate options, so saving the dashboard palette cannot touch them.
			 *
			 * The names are the ones pre-3.79 installs already had, so an upgraded site
			 * keeps the admin colours it configured.
			 */
			$_backend_map = array(
				'primary'   => 'wcrb_primary_color',
				'secondary' => 'wcrb_secondary_color',
			);
			foreach ( $_backend_map as $_backend_key => $_backend_option ) {
				if ( ! isset( $_POST[ $_backend_option ] ) ) {
					continue;
				}
				$_backend_value = sanitize_hex_color( wp_unslash( $_POST[ $_backend_option ] ) );
				if ( empty( $_backend_value ) ) {
					continue;
				}
				update_option( $_backend_option, $_backend_value );
			}

			$message = esc_html__( 'Settings updated!', 'computer-repair-shop' );
		}
		$values['message'] = $message;
		$values['success'] = $success;

		wp_send_json( $values );
		wp_die();
	}

	public function wcrb_enque_front_custom_styles() {
		$p         = self::get_palette();
		$on_brand  = self::contrast_text( $p['primary'] );
		$on_accent = self::contrast_text( $p['secondary'] );

		/*
		 * Extra surface tokens for components that live outside the dashboard
		 * stylesheet (e.g. the booking form on a regular page). They are harmless when
		 * the dashboard stylesheet already declares them: same names, same values.
		 */
		$extra_tokens = array(
			'--wcrb-brand-soft'         => self::border_alpha( $p['primary'], .10 ),
			'--wcrb-surface-2'          => self::mix_color( $p['card_background'], $p['border'], 0.35 ),
			'--wcrb-surface-3'          => self::mix_color( $p['card_background'], $p['border'], 0.75 ),
			'--wcrb-sidebar-ink-strong' => '#ffffff',
			'--wcrb-sidebar-hover'      => 'rgba(255, 255, 255, .08)',
			'--wcrb-sidebar-active'     => 'rgba(255, 255, 255, .14)',
		);

		?>
		<style type="text/css" id="wcrb-palette">
			/*
			 * The colour tokens live in the dashboard stylesheet (css/style.css), which
			 * owns both the light palette and the dark-mode swaps. Only the saved
			 * settings go here, so a hard-coded colour can never beat a custom palette.
			 */
			:root {
				<?php echo self::palette_css_vars( 'light' ); // phpcs:ignore WordPress.Security.EscapeOutput -- sanitized hex values. ?>
				<?php
				foreach ( $extra_tokens as $token => $value ) {
					echo esc_attr( $token ) . ':' . esc_attr( $value ) . ';';
				}
				?>
			}

			[data-bs-theme="dark"] {
				<?php echo self::palette_css_vars( 'dark' ); // phpcs:ignore WordPress.Security.EscapeOutput -- sanitized hex values. ?>
				--wcrb-brand-soft: rgba(255, 255, 255, .08);
			}

			/*
			 * Bootstrap's own variables follow the brand, so framework components
			 * (buttons, links, focus rings) match the dashboard palette too.
			 */
			:root {
				--bs-primary: <?php echo esc_attr( $p['primary'] ); ?>;
				--bs-link-color: <?php echo esc_attr( $p['primary'] ); ?>;
				--bs-link-hover-color: <?php echo esc_attr( $p['primary'] ); ?>;
				--bs-focus-ring-color: <?php echo esc_attr( self::border_alpha( $p['primary'], .25 ) ); ?>;
			}

			/* Legacy selectors the older front-end widgets have always been themed through. */
			.loader {
				border-top-color: <?php echo esc_attr( $p['secondary'] ); ?>;
			}

			.button.button-secondary,
			.wcCrJobHistoryHideShowBtn:hover,
			.wcCrJobHistoryHideShowBtn:focus,
			.wc_rb_mb_head,
			ul.dtypes_list li a.selected,
			ul.manufacture_list li a.selected,
			ul.manufacture_list li a.selected h3,
			.wcrbfd .wcrb_dashboard_section .wcrb_dan_item h3,
			.wcrbfd.computer-repair li.external-title > a:hover,
			.wcrbfd.computer-repair .tabs-title > a:hover,
			.wcrbfd.computer-repair .tabs-title > a:focus,
			.wcrbfd.computer-repair .tabs-title > a[aria-selected='true'],
			.wcrb_widget_content .accordion-title,
			.wcrb_dev_service_head .imageWrap,
			.wcrb_close {
				background-color: <?php echo esc_attr( $p['secondary'] ); ?>;
				color: <?php echo esc_attr( $on_accent ); ?>;
			}

			.button.button-primary,
			.note .typelabel,
			.wcCrJobHistoryHideShowBtn,
			.wcrbfd .wcrb_dashboard_section .wcrb_dan_item a:hover > h3,
			.wcrbfd .thebluebg,
			.wcrb_widget_title h2,
			.wcrb_widget_content .accordion-title:hover,
			.wcrb_widget_content .is-active > .accordion-title,
			h2.wc_service_booking_heading,
			.wcrb_service_thumb_price,
			.priceRangeWCRB,
			.wcrb_dev_service_head,
			.wcrb_close:hover {
				background-color: <?php echo esc_attr( $p['primary'] ); ?>;
				color: <?php echo esc_attr( $on_brand ); ?>;
			}

			.wcrbfd .wcrb_widget-12 .wcrb_title {
				color: <?php echo esc_attr( $p['primary'] ); ?>;
			}

			/*
			 * Printed documents (work order, ticket, report sheets).
			 *
			 * Scoped to actual print, not the on-screen preview: the wp-admin print
			 * screen shows the neutral grey from the base invoice stylesheet, and the
			 * front end must match it. Screen colours come from the primary/secondary
			 * palette, which should never bleed into an invoice.
			 */
			@media print {
				#invoice-box .special_head,
				#invoice-box tr.heading td,
				#invoice-box tr.heading th {
					background-color: <?php echo esc_attr( $p['print_header'] ); ?> !important;
					color: <?php echo esc_attr( self::contrast_text( $p['print_header'] ) ); ?> !important;
				}
			}
		</style>
		<?php
	}

	public function wcrb_enque_admin_custom_styles() {
		global $pagenow;

		$current_page = get_current_screen();
		$wc_the_page  = ( isset( $_GET['page'] ) ) ? sanitize_text_field( $_GET['page'] ) : "";

		if ( ( 'rep_jobs' === $current_page->post_type && ( 'post-new.php' === $pagenow || 'post.php' === $pagenow || 'edit.php' === $pagenow ) ) ||
			( 'rep_products' === $current_page->post_type && ( 'post-new.php' === $pagenow || 'post.php' === $pagenow ) ) ||
			( 'rep_services' === $current_page->post_type && ( 'post-new.php' === $pagenow || 'post.php' === $pagenow ) ) ||
			( isset( $wc_the_page ) &&
			( 'wc-computer-rep-shop-handle' === $wc_the_page ||
			'wc_computer_repair_print' === $wc_the_page ||
			'wc-computer-rep-shop-technicians' === $wc_the_page ||
			'wc-computer-rep-shop-managers' === $wc_the_page ||
			'wc-computer-rep-shop-reports' === $wc_the_page ||
			'wc-computer-rep-reports' === $wc_the_page ||
			'wc-computer-rep-shop-clients' === $wc_the_page ) ) ) {
			$wcrb_secondary_color = get_option( 'wcrb_secondary_color' );
			$wcrb_primary_color   = get_option( 'wcrb_primary_color' );
			?>
			<style type="text/css">
				<?php if ( ! empty( $wcrb_secondary_color ) ) : ?>
				.button.button-secondary,
				.wcrb_dashboard_section .wcrb_dan_item h3 {
					background-color:<?php echo esc_attr( $wcrb_secondary_color ); ?>;
				}
				.is-active>.accordion-title {
					background-color: <?php echo esc_attr( $wcrb_secondary_color ); ?>;
				}
				a.accordion-title:hover {
					background-color: <?php echo esc_attr( $wcrb_secondary_color ); ?>;	
				}
				.button.success,
				.orange-bg {
					background-color:<?php echo esc_attr( $wcrb_secondary_color ); ?> !important;
				}
				.color-orange, 
				.color-orange th,
				.color-orange td {
					color:<?php echo esc_attr( $wcrb_secondary_color ); ?> !important;
				}
				.computer-repair li.external-title > a:hover,
				.computer-repair .tabs-title > a:hover,
				.computer-repair .tabs-title > a:focus, 
				.computer-repair .tabs-title > a[aria-selected='true'] {
					background-color:<?php echo esc_attr( $wcrb_secondary_color ); ?>;
				}
				.abovezero {
					background-color: <?php echo esc_attr( $wcrb_secondary_color ); ?>;
				}
				.orange-bg {
					background-color: <?php echo esc_attr( $wcrb_secondary_color ); ?> !important;
				}
				.button.btn-secondary {
					background-color:<?php echo esc_attr( $wcrb_secondary_color ); ?>;
				}
				<?php endif; ?>
				<?php if ( ! empty( $wcrb_primary_color ) ) : ?>
				.button.button-primary,
				.wcrb_order_ID,
				.wp-core-ui .button-primary {
					background-color: <?php echo esc_attr( $wcrb_primary_color ); ?>;
					border-color: <?php echo esc_attr( $wcrb_primary_color ); ?>;
				}
				.wc-rb-panel-heading {
					background-color: <?php echo esc_attr( $wcrb_primary_color ); ?>;
				}
				.purchase_banner_wc {
					background: <?php echo esc_attr( $wcrb_primary_color ); ?>;
				}
				.isequalzero {
					background-color: <?php echo esc_attr( $wcrb_primary_color ); ?>;
				}
				.blue-bg {
					background-color: <?php echo esc_attr( $wcrb_primary_color ); ?> !important;
				}
				.blue-bg {
					background-color:<?php echo esc_attr( $wcrb_primary_color ); ?> !important;
				}
				.close-button, .close-button.medium {
					background-color: <?php echo esc_attr( $wcrb_primary_color ); ?>;
				}
				.color-blue,
				.color-blue th,
				.color-blue td {
					color:<?php echo esc_attr( $wcrb_primary_color ); ?> !important;
				}
				.thebluebg {
					background-color:<?php echo esc_attr( $wcrb_primary_color ); ?>;
				}
				.wcrb_dashboard_section .wcrb_dan_item a:hover > h3 {
					background-color:<?php echo esc_attr( $wcrb_primary_color ); ?>;
				}
				a.accordion-title {
					background-color: <?php echo esc_attr( $wcrb_primary_color ); ?>;
				}
				<?php endif; ?>
			</style>
			<?php
		}
	}
}