<?php
/**
 * Visitor-facing output: one deferred script tag at the end of the page, no inline JavaScript.
 *
 * @package BreezyAISearch
 */

namespace BreezyAISearch;

defined( 'ABSPATH' ) || exit;

const SCRIPT_HANDLE = 'breezy-ai-search-widget';

/** Whether this is a test copy of the site (per WordPress's own environment type). */
function is_test_copy() {
	return 'production' !== environment_type();
}

/** Whether search should load on visitor pages right now. */
function should_load_on_site() {
	$s = settings();
	return is_connected() && ! empty( $s['enabled'] ) && ( ! is_test_copy() || ! empty( $s['show_on_test_copies'] ) );
}

/**
 * Register the widget script. Footer + defer (WordPress 6.3+). No version query string: the
 * widget is served and versioned by the API.
 */
function register_widget_script() {
	wp_register_script(
		SCRIPT_HANDLE,
		widget_src(),
		array(),
		null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- versioned by the service that serves it.
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}

/** Enqueue on visitor pages. */
function enqueue_on_site() {
	if ( ! should_load_on_site() ) {
		return;
	}
	register_widget_script();
	wp_enqueue_script( SCRIPT_HANDLE );
}
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_on_site' );

/**
 * Data attributes for our tag. Everything the widget needs travels as attributes on its own tag,
 * so strict Content Security Policies keep working (no inline script).
 *
 * @param bool $for_display True for the copy shown under Troubleshooting (what visitors' pages get).
 * @return array<string, string>
 */
function widget_attributes( $for_display = false ) {
	$s        = settings();
	$on_admin = ! $for_display && is_admin();
	$attrs    = array(
		'data-breezy-ai-search-api-key'   => $s['api_key'],
		'data-breezy-ai-search-tenant-id' => $s['tenant_id'],
		'data-breezy-ai-search-api-url'   => $s['api_url'],
	);
	// The platform attribute tells the widget that WordPress decides placement, which turns off its
	// built-in floating button. "Floating button" leaves it off on visitor pages, so the widget acts
	// as a pasted embed: the placements saved in the portal, or the floating button when there are
	// none. Our admin page always sends it (needed for triggers="none" below).
	if ( $on_admin || 'floating' !== $s['placement'] ) {
		$attrs['data-breezy-ai-search-platform'] = 'wordpress';
	}
	if ( '' !== $s['site_id'] ) {
		$attrs['data-breezy-ai-search-site-id'] = $s['site_id'];
	}
	if ( $on_admin ) {
		// Our own admin page: the Preview step is the only way in. No floating button the owner saved
		// in the portal, no search-box hook, no Ctrl+K (WordPress's command palette uses it).
		$attrs['data-breezy-ai-search-triggers'] = 'none';
	}
	if ( ! $on_admin && 'searchbox' === $s['placement'] ) {
		$attrs['data-breezy-ai-search-site-search'] = 'on';
		// A search submitted the normal way (?s=…) still lands in Breezy AI Search.
		if ( ! $for_display && is_search() ) {
			$query = trim( (string) get_search_query( false ) );
			if ( '' !== $query ) {
				$attrs['data-breezy-ai-search-open-query'] = $query;
			}
		}
	}
	return $attrs;
}

/**
 * The code the plugin adds to visitor pages, laid out for reading (Troubleshooting). Built from the
 * saved values, like the real tag; it can be pasted back into "Replace with a new code".
 */
function embed_code() {
	// Text for the owner to read, shown escaped inside a read-only box; the real tag is enqueued above.
	$code = '<script src="' . esc_url( widget_src() ) . '" defer'; // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript
	foreach ( widget_attributes( true ) as $name => $value ) {
		$code .= "\n  " . $name . '="' . esc_attr( $value ) . '"';
	}
	return $code . '></script>';
}

/**
 * Add our data attributes to our script tag.
 *
 * @param string $tag    Script tag HTML.
 * @param string $handle Script handle.
 * @return string
 */
function add_widget_attributes( $tag, $handle ) {
	if ( SCRIPT_HANDLE !== $handle ) {
		return $tag;
	}
	$html = '';
	foreach ( widget_attributes() as $name => $value ) {
		$html .= ' ' . $name . '="' . esc_attr( $value ) . '"';
	}
	// Plain string insert, not preg_replace: a visitor's search query could contain "$1" or "\1",
	// which a regex replacement would treat as a backreference.
	$at = stripos( $tag, '<script' );
	return false === $at ? $tag : substr_replace( $tag, '<script' . $html, $at, strlen( '<script' ) );
}
add_filter( 'script_loader_tag', __NAMESPACE__ . '\add_widget_attributes', 10, 2 );
