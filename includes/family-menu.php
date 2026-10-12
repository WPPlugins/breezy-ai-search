<?php
/**
 * Breezy family placement in the WordPress admin: one shared "Breezy" side-menu item and one
 * shared "Breezy" toolbar item. Premium plugins sit first (star + faint tint), then a divider,
 * then Breezy's free tools.
 *
 * Rules shared by every Breezy plugin (Agent/Shared/kb-project/plugin-wordpress/standards.md):
 * attach under the `breezy` item if it exists, otherwise create it; never a duplicate; style only
 * our own items. The free Breezy plugin needs no change for any of this.
 *
 * @package BreezyAISearch
 */

namespace BreezyAISearch;

defined( 'ABSPATH' ) || exit;

const FAMILY_SLUG = 'breezy';

/** Whether this plugin created the shared "Breezy" menu (i.e. the Breezy plugin isn't active). */
function owns_family_menu() {
	return ! empty( $GLOBALS['breezy_ai_search_owns_family_menu'] );
}

/** Admin menu label with the premium star. */
function premium_label( $text ) {
	return esc_html( $text )
		. ' <span class="dashicons dashicons-star-filled breezy-ais-star" aria-hidden="true"></span>'
		. '<span class="screen-reader-text">' . esc_html__( 'Premium', 'breezy-ai-search' ) . '</span>';
}

/**
 * Register our page under the shared Breezy menu. Runs after the Breezy plugin (default priority),
 * so its menu already exists when it is active.
 */
function register_family_menu() {
	global $admin_page_hooks;

	if ( empty( $admin_page_hooks[ FAMILY_SLUG ] ) ) {
		$GLOBALS['breezy_ai_search_owns_family_menu'] = true;
		add_menu_page(
			__( 'Breezy', 'breezy-ai-search' ),
			__( 'Breezy', 'breezy-ai-search' ),
			CAPABILITY,
			FAMILY_SLUG,
			__NAMESPACE__ . '\render_admin_page',
			'none' // Drawn in family-menu.css, so it follows the admin colour scheme like Breezy's own.
		);
	}

	// Position 1, not 0: Breezy hides its own first (duplicate) sub-item with CSS, which would
	// hide ours too if we took that slot.
	add_submenu_page(
		FAMILY_SLUG,
		__( 'Breezy AI Search', 'breezy-ai-search' ),
		premium_label( __( 'AI Search', 'breezy-ai-search' ) ),
		CAPABILITY,
		PAGE_SLUG,
		__NAMESPACE__ . '\render_admin_page',
		1
	);

	if ( owns_family_menu() ) {
		remove_submenu_page( FAMILY_SLUG, FAMILY_SLUG ); // Drop the automatic duplicate.
	}
}
add_action( 'admin_menu', __NAMESPACE__ . '\register_family_menu', 20 );

/**
 * Mark the admin page when we draw the shared menu's icon ourselves (the Breezy plugin isn't active).
 *
 * @param string $classes Space-separated body classes.
 * @return string
 */
function family_body_class( $classes ) {
	return owns_family_menu() ? $classes . ' breezy-ais-owns-menu' : $classes;
}
add_filter( 'admin_body_class', __NAMESPACE__ . '\family_body_class' );

/**
 * When we own the menu, the parent "Breezy" link opens our page — highlight our sub-item there.
 *
 * @param string|null $submenu_file Current submenu file.
 * @return string|null
 */
function highlight_submenu( $submenu_file ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only menu highlight.
	$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
	return ( owns_family_menu() && FAMILY_SLUG === $page ) ? PAGE_SLUG : $submenu_file;
}
add_filter( 'submenu_file', __NAMESPACE__ . '\highlight_submenu' );

/**
 * Shared toolbar item. Priority 90 — before the Breezy plugin's 100 — so our premium group exists
 * first and Breezy's free tools (ungrouped) land in the default group below it.
 *
 * @param \WP_Admin_Bar $bar Toolbar.
 */
function register_family_toolbar( $bar ) {
	if ( ! current_user_can( CAPABILITY ) ) {
		return;
	}
	if ( ! $bar->get_node( FAMILY_SLUG ) ) {
		$bar->add_node(
			array(
				'id'    => FAMILY_SLUG,
				'title' => '<span class="ab-icon breezy-ais-ab-icon" aria-hidden="true"></span><span class="ab-label">' . esc_html__( 'Breezy', 'breezy-ai-search' ) . '</span>',
				'href'  => page_url(),
			)
		);
	}
	$bar->add_group(
		array(
			'parent' => FAMILY_SLUG,
			'id'     => 'breezy-premium',
			'meta'   => array( 'class' => 'breezy-premium' ),
		)
	);
	$bar->add_node(
		array(
			'parent' => 'breezy-premium',
			'id'     => 'breezy-ai-search',
			'title'  => premium_label( __( 'AI Search', 'breezy-ai-search' ) ),
			'href'   => page_url(),
		)
	);
}
add_action( 'admin_bar_menu', __NAMESPACE__ . '\register_family_toolbar', 90 );

/** Menu/toolbar styles (star, tint, divider, toolbar icon), wherever the menu or toolbar shows. */
function enqueue_family_styles() {
	if ( ! current_user_can( CAPABILITY ) ) {
		return;
	}
	if ( ! is_admin() && ! is_admin_bar_showing() ) {
		return;
	}
	wp_enqueue_style( 'breezy-ai-search-family', BREEZY_AI_SEARCH_URL . 'assets/family-menu.css', array( 'dashicons' ), asset_version( 'assets/family-menu.css' ) );
}
add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\enqueue_family_styles' );
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_family_styles' );
