<?php
/**
 * Dark mode for the color scheme toggle block.
 *
 * The plugin brings no colors of its own. It reads the active theme's style
 * variations (styles/*.json), picks the dark one, and turns its palette,
 * gradients, shadows and custom values into CSS variables scoped to
 * :root[data-khazaf-tools-scheme="dark"]. Themes that build their styles from
 * --wp--preset--* variables then switch as a whole.
 *
 * The visitor's choice is kept in their own browser (localStorage) and is
 * never sent to the site or anywhere else. It applies on every page of a
 * block theme whose templates show the toggle somewhere, so a page without
 * the toggle (such as a checkout with a header of its own) keeps the scheme
 * the visitor chose.
 *
 * @package khazaf-tools
 * @author Sultan <https://bysltan.com/themes>
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads the active theme's style variations that define a color palette.
 *
 * @return array[] Keyed by slug (the file name): { slug, title, data, dark }.
 */
function khazaf_tools_style_variations() {
	static $variations = null;

	if ( null !== $variations ) {
		return $variations;
	}

	$variations  = array();
	$directories = array_unique( array( get_stylesheet_directory(), get_template_directory() ) );
	$theme       = wp_get_theme();

	foreach ( $directories as $directory ) {
		$files = array_merge(
			(array) glob( $directory . '/styles/*.json' ),
			(array) glob( $directory . '/styles/*/*.json' )
		);

		foreach ( $files as $file ) {
			$slug = sanitize_key( basename( $file, '.json' ) );
			if ( isset( $variations[ $slug ] ) ) {
				continue;
			}

			$data = wp_json_file_decode( $file, array( 'associative' => true ) );
			if ( ! is_array( $data ) || empty( $data['settings']['color']['palette'] ) ) {
				continue;
			}

			$title = isset( $data['title'] ) ? (string) $data['title'] : $slug;
			// phpcs:ignore WordPress.WP.I18n.LowLevelTranslationFunction, WordPress.WP.I18n.NonSingularStringLiteralText, WordPress.WP.I18n.NonSingularStringLiteralContext, WordPress.WP.I18n.NonSingularStringLiteralDomain -- The theme's own variation titles, translated with the theme's domain and context exactly as WordPress core does in WP_Theme_JSON_Resolver.
			$title = translate_with_gettext_context( $title, 'Style variation name', $theme->get( 'TextDomain' ) );

			$variations[ $slug ] = array(
				'slug'  => $slug,
				'title' => $title,
				'data'  => $data,
				'dark'  => khazaf_tools_is_dark_color( khazaf_tools_variation_background( $data ) ),
			);
		}
	}

	return $variations;
}

/**
 * Finds the page background color a variation would give.
 *
 * @param array $data Variation data.
 * @return string Color value, or an empty string when it cannot be resolved.
 */
function khazaf_tools_variation_background( $data ) {
	// What the theme itself gives, before anything the site owner changed in the editor.
	$base       = array( 'origin' => 'base' );
	$background = $data['styles']['color']['background'] ?? wp_get_global_styles( array( 'color', 'background' ), $base );
	$palette    = khazaf_tools_flatten_palette( $data['settings']['color']['palette'] ?? array() );
	$fallback   = khazaf_tools_flatten_palette( wp_get_global_settings( array( 'color', 'palette' ), $base ) );

	if ( preg_match( '/^var(?::preset\|color\||\(--wp--preset--color--)([a-z0-9-]+)/i', (string) $background, $match ) ) {
		$slug       = strtolower( $match[1] );
		$background = $palette[ $slug ] ?? ( $fallback[ $slug ] ?? '' );
	}

	return is_string( $background ) ? $background : '';
}

/**
 * Turns a palette (a list, or lists keyed by origin) into slug => color.
 *
 * @param array $palette Palette from theme.json.
 * @return array
 */
function khazaf_tools_flatten_palette( $palette ) {
	$colors = array();

	if ( isset( $palette['theme'] ) || isset( $palette['custom'] ) || isset( $palette['default'] ) ) {
		$palette = array_merge( $palette['default'] ?? array(), $palette['theme'] ?? array(), $palette['custom'] ?? array() );
	}

	foreach ( (array) $palette as $entry ) {
		if ( isset( $entry['slug'], $entry['color'] ) ) {
			$colors[ khazaf_tools_kebab_case( $entry['slug'] ) ] = $entry['color'];
		}
	}

	return $colors;
}

/**
 * Writes a name the way WordPress writes it in a CSS variable: words in
 * lower case joined by dashes, with a dash between letters and digits
 * ("inkSoft" and "ink soft" give "ink-soft"; "ink2" gives "ink-2").
 *
 * @param string $name Slug or key from theme.json.
 * @return string
 */
function khazaf_tools_kebab_case( $name ) {
	$name = preg_replace( '/([a-z0-9])([A-Z])/', '$1-$2', (string) $name );
	$name = preg_replace( '/([A-Za-z])([0-9])/', '$1-$2', $name );
	$name = preg_replace( '/([0-9])([A-Za-z])/', '$1-$2', $name );
	$name = preg_replace( '/[^A-Za-z0-9]+/', '-', $name );

	return strtolower( trim( $name, '-' ) );
}

/**
 * A value fit for a CSS declaration. Variation files belong to the theme,
 * but what they say goes into a style element, so anything that could close
 * the declaration or the element is refused.
 *
 * @param mixed $value Value from a style variation.
 * @return string Empty when the value cannot be used.
 */
function khazaf_tools_css_value( $value ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}

	$value = trim( (string) $value );

	return preg_match( '/[<>{};]/', $value ) ? '' : $value;
}

/**
 * Whether a hex color is dark (relative luminance below 0.2).
 *
 * @param string $color Color value.
 * @return bool
 */
function khazaf_tools_is_dark_color( $color ) {
	if ( ! preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', trim( $color ), $match ) ) {
		return false;
	}

	$hex = $match[1];
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}

	$channels = array();
	foreach ( str_split( $hex, 2 ) as $part ) {
		$value      = hexdec( $part ) / 255;
		$channels[] = $value <= 0.03928 ? $value / 12.92 : pow( ( $value + 0.055 ) / 1.055, 2.4 );
	}

	return ( 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2] ) < 0.2;
}

/**
 * Whether the site already shows a dark page background.
 *
 * @return bool
 */
function khazaf_tools_site_is_dark() {
	$background = (string) wp_get_global_styles( array( 'color', 'background' ) );
	$palette    = khazaf_tools_flatten_palette( wp_get_global_settings( array( 'color', 'palette' ) ) );

	if ( preg_match( '/^var(?::preset\|color\||\(--wp--preset--color--)([a-z0-9-]+)/i', $background, $match ) ) {
		$background = $palette[ strtolower( $match[1] ) ] ?? '';
	}

	return khazaf_tools_is_dark_color( $background );
}

/**
 * Picks the dark variation: the one the block names when its background is
 * dark, else one named “dark”, else the first variation with a dark
 * background. A light variation named in the block is passed over, so the
 * toggle never switches to a light scheme.
 *
 * @param string $slug Variation chosen in the block, or empty for automatic.
 * @return array|null
 */
function khazaf_tools_dark_variation( $slug = '' ) {
	$variations = khazaf_tools_style_variations();
	$slug       = sanitize_key( $slug );

	if ( $slug && isset( $variations[ $slug ] ) && $variations[ $slug ]['dark'] ) {
		return $variations[ $slug ];
	}

	if ( isset( $variations['dark'] ) ) {
		return $variations['dark'];
	}

	foreach ( $variations as $variation ) {
		if ( $variation['dark'] ) {
			return $variation;
		}
	}

	return null;
}

/**
 * Flattens the "custom" section of a variation into CSS variable names:
 * { "radius": { "sm": "4px" } } gives "radius--sm" => "4px".
 *
 * @param array  $values Nested values.
 * @param string $prefix Name built so far.
 * @return array
 */
function khazaf_tools_flatten_custom( $values, $prefix = '' ) {
	$flat = array();

	foreach ( (array) $values as $key => $value ) {
		$name = $prefix . khazaf_tools_kebab_case( $key );

		if ( is_array( $value ) ) {
			$flat += khazaf_tools_flatten_custom( $value, $name . '--' );
		} else {
			$flat[ $name ] = $value;
		}
	}

	return $flat;
}

/**
 * CSS variables for the dark scheme: the variation's colors, gradients,
 * shadows and custom values, under the names WordPress gives them.
 *
 * @param array $variation A variation from khazaf_tools_style_variations().
 * @return string
 */
function khazaf_tools_dark_scheme_css( $variation ) {
	$settings  = $variation['data']['settings'];
	$variables = array();
	$presets   = array(
		'color'    => array( $settings['color']['palette'] ?? array(), 'color' ),
		'gradient' => array( $settings['color']['gradients'] ?? array(), 'gradient' ),
		'shadow'   => array( $settings['shadow']['presets'] ?? array(), 'shadow' ),
	);

	foreach ( $presets as $type => $preset ) {
		list( $entries, $key ) = $preset;

		foreach ( (array) $entries as $entry ) {
			if ( isset( $entry['slug'], $entry[ $key ] ) ) {
				$variables[ '--wp--preset--' . $type . '--' . khazaf_tools_kebab_case( $entry['slug'] ) ] = $entry[ $key ];
			}
		}
	}

	foreach ( khazaf_tools_flatten_custom( $settings['custom'] ?? array() ) as $name => $value ) {
		$variables[ '--wp--custom--' . $name ] = $value;
	}

	$css = '';
	foreach ( $variables as $name => $value ) {
		$value = khazaf_tools_css_value( $value );
		if ( '' !== $value ) {
			$css .= $name . ':' . $value . ';';
		}
	}

	if ( '' === $css ) {
		return '';
	}

	return ':root[data-khazaf-tools-scheme="dark"]{color-scheme:dark;' . $css . '}';
}

/**
 * Adds the dark scheme variables to the page once per variation.
 *
 * Block themes render the template before the head is printed, so the CSS
 * joins the shared stylesheet in the head. When a block renders later (in a
 * classic theme), the shared stylesheet is already out: the CSS goes on a
 * handle of its own, which WordPress prints with the late styles in the
 * footer.
 *
 * On a page with no block of the plugin, the shared stylesheet is not
 * printed at all, so the CSS goes on a handle of its own there too.
 *
 * @param array $variation  A variation from khazaf_tools_style_variations().
 * @param bool  $own_handle Whether to use a handle of its own rather than the shared stylesheet.
 * @return string|false Empty string when queued, or false when there is nothing to switch to.
 */
function khazaf_tools_enqueue_dark_scheme( $variation, $own_handle = false ) {
	static $done = array();

	if ( isset( $done[ $variation['slug'] ] ) ) {
		return $done[ $variation['slug'] ] ? '' : false;
	}

	$css                        = khazaf_tools_dark_scheme_css( $variation );
	$done[ $variation['slug'] ] = '' !== $css;

	if ( '' === $css ) {
		return false;
	}

	$handle = 'khazaf-tools-common';
	if ( $own_handle || wp_style_is( $handle, 'done' ) ) {
		$handle = 'khazaf-tools-dark-scheme-' . sanitize_key( $variation['slug'] );
		wp_register_style( $handle, false, array(), KHAZAF_TOOLS_VERSION );
		wp_enqueue_style( $handle );
	}

	wp_add_inline_style( $handle, $css );

	return '';
}

/**
 * Remembers that a toggle is on the page, so the head script can apply the
 * saved choice before the first paint. Block themes render the template
 * before wp_head, so the flag is set in time there.
 *
 * @param bool|null $follow_system Whether the toggle follows the device setting; null to read.
 * @return array|null { follow: bool } once a toggle rendered.
 */
function khazaf_tools_color_scheme_page( $follow_system = null ) {
	static $page = null;

	if ( null !== $follow_system && null === $page ) {
		$page = array( 'follow' => (bool) $follow_system );
	}

	return $page;
}

/**
 * The name of the transient that remembers the site's toggle.
 */
const KHAZAF_TOOLS_SITE_TOGGLE = 'khazaf_tools_site_toggle';

/**
 * Finds a Dark Mode Toggle block in parsed blocks, following the patterns
 * and synced patterns they use.
 *
 * @param array $blocks Blocks from parse_blocks().
 * @param int   $depth  How deep the search is, to stop at a pattern that uses itself.
 * @return array|null The block's attributes, or null when there is none.
 */
function khazaf_tools_find_toggle( $blocks, $depth = 0 ) {
	if ( $depth > 10 ) {
		return null;
	}

	foreach ( (array) $blocks as $block ) {
		$name = $block['blockName'] ?? '';

		if ( 'khazaf-tools/color-scheme-toggle' === $name ) {
			return is_array( $block['attrs'] ?? null ) ? $block['attrs'] : array();
		}

		$inner = $block['innerBlocks'] ?? array();

		if ( 'core/pattern' === $name && ! empty( $block['attrs']['slug'] ) ) {
			$pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( (string) $block['attrs']['slug'] );
			$inner   = $pattern ? parse_blocks( (string) ( $pattern['content'] ?? '' ) ) : array();
		} elseif ( 'core/block' === $name && ! empty( $block['attrs']['ref'] ) ) {
			$synced = get_post( (int) $block['attrs']['ref'] );
			$inner  = $synced && 'wp_block' === $synced->post_type && 'publish' === $synced->post_status ? parse_blocks( $synced->post_content ) : array();
		}

		$found = khazaf_tools_find_toggle( $inner, $depth + 1 );
		if ( null !== $found ) {
			return $found;
		}
	}

	return null;
}

/**
 * The toggle the site shows: the first Dark Mode Toggle block in the active
 * block theme's template parts and templates, as edited in the Site Editor.
 * Looked up once a day at most, and again whenever a template, a template
 * part or a synced pattern is saved, or the theme changes.
 *
 * @param bool $refresh Whether to look again rather than use what was found before.
 * @return array|null The block's attributes, or null when the templates show no toggle.
 */
function khazaf_tools_site_toggle( $refresh = false ) {
	static $toggle = false;

	if ( false !== $toggle && ! $refresh ) {
		return $toggle;
	}

	$theme  = get_stylesheet();
	$cached = $refresh ? false : get_transient( KHAZAF_TOOLS_SITE_TOGGLE );

	if ( is_array( $cached ) && array_key_exists( 'toggle', $cached ) && ( $cached['theme'] ?? '' ) === $theme ) {
		$toggle = $cached['toggle'];
		return $toggle;
	}

	$toggle = null;

	if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
		foreach ( array( 'wp_template_part', 'wp_template' ) as $type ) {
			foreach ( get_block_templates( array(), $type ) as $template ) {
				$toggle = khazaf_tools_find_toggle( parse_blocks( (string) $template->content ) );
				if ( null !== $toggle ) {
					break 2;
				}
			}
		}
	}

	set_transient(
		KHAZAF_TOOLS_SITE_TOGGLE,
		array(
			'theme'  => $theme,
			'toggle' => $toggle,
		),
		DAY_IN_SECONDS
	);

	return $toggle;
}

/**
 * Forgets the site's toggle when a template, a template part or a synced
 * pattern changes, so the next page looks again.
 *
 * @param int $post_id Post saved or deleted.
 * @return void
 */
function khazaf_tools_forget_site_toggle( $post_id = 0 ) {
	if ( $post_id && ! in_array( get_post_type( $post_id ), array( 'wp_template', 'wp_template_part', 'wp_block' ), true ) ) {
		return;
	}

	delete_transient( KHAZAF_TOOLS_SITE_TOGGLE );
}
add_action( 'save_post_wp_template', 'khazaf_tools_forget_site_toggle' );
add_action( 'save_post_wp_template_part', 'khazaf_tools_forget_site_toggle' );
add_action( 'save_post_wp_block', 'khazaf_tools_forget_site_toggle' );
add_action( 'before_delete_post', 'khazaf_tools_forget_site_toggle' );
add_action( 'trashed_post', 'khazaf_tools_forget_site_toggle' );
add_action( 'untrashed_post', 'khazaf_tools_forget_site_toggle' );
add_action( 'switch_theme', 'khazaf_tools_forget_site_toggle', 10, 0 );
add_action( 'upgrader_process_complete', 'khazaf_tools_forget_site_toggle', 10, 0 );

/**
 * On a page without the toggle, prepares the dark scheme of the toggle the
 * site shows elsewhere, so the visitor's choice holds on that page too.
 *
 * @return array|null { follow: bool }, or null when the site shows no toggle
 *                    or has no dark scheme to switch to.
 */
function khazaf_tools_color_scheme_site_page() {
	$toggle = khazaf_tools_site_toggle();
	if ( null === $toggle || khazaf_tools_site_is_dark() ) {
		return null;
	}

	$variation = khazaf_tools_dark_variation( (string) ( $toggle['variation'] ?? '' ) );
	if ( ! $variation || false === khazaf_tools_enqueue_dark_scheme( $variation, true ) ) {
		return null;
	}

	// The block's default follows the device setting.
	return array( 'follow' => ! array_key_exists( 'followSystem', $toggle ) || ! empty( $toggle['followSystem'] ) );
}

/**
 * Applies the saved scheme before the page paints, to avoid a flash of the
 * other scheme. Printed on pages that show the toggle, and on the other
 * pages of a site whose templates show it.
 *
 * @return void
 */
function khazaf_tools_color_scheme_head_script() {
	$page = khazaf_tools_color_scheme_page();
	if ( ! $page ) {
		$page = khazaf_tools_color_scheme_site_page();
	}
	if ( ! $page ) {
		return;
	}

	$script = sprintf(
		'(function(){try{var s=localStorage.getItem("khazaf-tools-color-scheme");if(s!=="dark"&&s!=="light"){s=%s&&window.matchMedia&&window.matchMedia("(prefers-color-scheme: dark)").matches?"dark":"";}if(s){document.documentElement.setAttribute("data-khazaf-tools-scheme",s);}}catch(e){}})();',
		$page['follow'] ? 'true' : 'false'
	);

	wp_print_inline_script_tag( $script, array( 'id' => 'khazaf-tools-color-scheme-init' ) );
}
add_action( 'wp_head', 'khazaf_tools_color_scheme_head_script', 1 );
