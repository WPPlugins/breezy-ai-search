<?php
/**
 * Admin form handlers (admin-post.php), the setup prompt, the Plugins-list link and admin assets.
 * Every handler checks the capability and its own nonce.
 *
 * @package BreezyAISearch
 */

namespace BreezyAISearch;

defined( 'ABSPATH' ) || exit;

/** Common guard for our admin-post handlers. */
function guard_action( $action ) {
	if ( ! current_user_can( CAPABILITY ) ) {
		wp_die( esc_html__( 'You do not have permission to do that.', 'breezy-ai-search' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'breezy_ai_search_' . $action );
}

/**
 * The three setup steps on the connected page.
 *
 * @return array<string, string> Slug => label.
 */
function steps() {
	return array(
		'connect' => __( 'Connect', 'breezy-ai-search' ),
		'preview' => __( 'Preview', 'breezy-ai-search' ),
		'golive'  => __( 'Go live', 'breezy-ai-search' ),
	);
}

/**
 * The fold-out sections under the steps.
 *
 * @return array<string, string> Slug => label.
 */
function sections() {
	return array(
		'connection'      => __( 'Connection details', 'breezy-ai-search' ),
		'searchbox'       => __( 'Site search box', 'breezy-ai-search' ),
		'troubleshooting' => __( 'Troubleshooting', 'breezy-ai-search' ),
	);
}

/** A step slug if it is one of ours, otherwise ''. */
function clean_step( $step ) {
	return isset( steps()[ $step ] ) ? $step : '';
}

/** A section slug if it is one of ours, otherwise ''. */
function clean_section( $section ) {
	return isset( sections()[ $section ] ) ? $section : '';
}

/**
 * Query arguments that show a view: a step, or the page with one section folded open.
 *
 * @param string $view A step or section slug.
 * @return array<string, string>
 */
function view_args( $view ) {
	if ( '' !== clean_step( $view ) ) {
		return array( 'step' => $view );
	}
	return '' !== clean_section( $view ) ? array( 'open' => $view ) : array();
}

/** URL of a step, or of the page with a section folded open (and scrolled to). */
function view_url( $view ) {
	return page_url( view_args( $view ) ) . ( '' !== clean_section( $view ) ? '#breezy-ais-' . $view : '' );
}

/** Hidden field that brings the owner back to the step or section they acted on. */
function view_field( $view ) {
	printf( '<input type="hidden" name="breezy_ai_search_view" value="%s">', esc_attr( $view ) );
}

/** Redirect back to our page (and the step or section the action came from) with an optional notice. */
function back( $notice = '' ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- allowlisted view name only; callers have checked their nonce.
	$view = isset( $_REQUEST['breezy_ai_search_view'] ) ? sanitize_key( wp_unslash( $_REQUEST['breezy_ai_search_view'] ) ) : '';
	$args = view_args( $view );
	if ( '' !== $notice ) {
		$args['breezy_ai_search_notice'] = $notice;
	}
	wp_safe_redirect( page_url( $args ) . ( isset( $args['open'] ) ? '#breezy-ais-' . $args['open'] : '' ) );
	exit;
}

/** URL for one of our admin-post actions, nonce included. */
function action_url( $action, array $args = array() ) {
	return wp_nonce_url(
		add_query_arg( array_merge( array( 'action' => 'breezy_ai_search_' . $action ), $args ), admin_url( 'admin-post.php' ) ),
		'breezy_ai_search_' . $action
	);
}

add_action(
	'admin_post_breezy_ai_search_connect',
	static function () {
		guard_action( 'connect' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked in guard_action().
		$mode = isset( $_GET['mode'] ) ? sanitize_key( wp_unslash( $_GET['mode'] ) ) : 'signup';
		start_connect( $mode );
	}
);

add_action(
	'admin_post_breezy_ai_search_manual',
	static function () {
		guard_action( 'manual' );
		// Nonce checked in guard_action(). The value is a raw HTML snippet: parsed by pattern for
		// its attribute values (each then validated), never stored or printed as-is.
		$code   = isset( $_POST['breezy_ai_search_code'] ) ? wp_unslash( $_POST['breezy_ai_search_code'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$values = parse_snippet( is_string( $code ) ? $code : '' );
		if ( is_wp_error( $values ) ) {
			set_transient( 'breezy_ai_search_manual_error_' . get_current_user_id(), $values->get_error_message(), 60 );
			wp_safe_redirect( is_connected() ? view_url( 'troubleshooting' ) : page_url( array( 'view' => 'manual' ) ) );
			exit;
		}
		save_connection( $values );
		check_ownership();
		back( 'connected' );
	}
);

add_action(
	'admin_post_breezy_ai_search_toggle',
	static function () {
		guard_action( 'toggle' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard_action().
		$on = isset( $_POST['enabled'] ) && '1' === $_POST['enabled'];
		if ( $on && ! is_connected() ) {
			back();
		}
		// Going live asks the owner to confirm their portal setup first (the tick box in step 3).
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard_action().
		if ( $on && empty( $_POST['portal_confirmed'] ) ) {
			back( 'confirm_needed' );
		}
		update_settings( array( 'enabled' => $on ) );
		back( $on ? 'switched_on' : 'switched_off' );
	}
);

add_action(
	'admin_post_breezy_ai_search_prefs',
	static function () {
		guard_action( 'prefs' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in guard_action().
		$changes = array();
		if ( isset( $_POST['has_site_search'] ) ) {
			$changes['use_site_search'] = ! empty( $_POST['use_site_search'] );
		}
		if ( isset( $_POST['has_test_copies'] ) ) {
			$changes['show_on_test_copies'] = ! empty( $_POST['show_on_test_copies'] );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		update_settings( $changes );
		back( 'saved' );
	}
);

add_action(
	'admin_post_breezy_ai_search_recheck',
	static function () {
		guard_action( 'recheck' );
		check_ownership();
		back();
	}
);

add_action(
	'admin_post_breezy_ai_search_disconnect',
	static function () {
		guard_action( 'disconnect' );
		disconnect();
		back( 'disconnected' );
	}
);

add_action(
	'admin_post_breezy_ai_search_dismiss_prompt',
	static function () {
		guard_action( 'dismiss_prompt' );
		update_user_meta( get_current_user_id(), 'breezy_ai_search_prompt_dismissed', 1 );
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}
);

/** Setup prompt: Plugins page and Dashboard only, dismissible, gone once connected. */
function setup_prompt() {
	if ( is_connected() || ! current_user_can( CAPABILITY ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'dashboard' ), true ) ) {
		return;
	}
	if ( get_user_meta( get_current_user_id(), 'breezy_ai_search_prompt_dismissed', true ) ) {
		return;
	}
	printf(
		'<div class="notice notice-info"><p><strong>%1$s</strong> %2$s &nbsp;<a class="button button-primary" href="%3$s">%4$s</a> &nbsp;<a href="%5$s">%6$s</a></p></div>',
		esc_html__( 'Breezy AI Search is installed.', 'breezy-ai-search' ),
		esc_html__( 'One more step: connect it to your account. You\'ll find it under Breezy → AI Search.', 'breezy-ai-search' ),
		esc_url( page_url() ),
		esc_html__( 'Get started', 'breezy-ai-search' ),
		esc_url( action_url( 'dismiss_prompt' ) ),
		esc_html__( 'Dismiss', 'breezy-ai-search' )
	);
}
add_action( 'admin_notices', __NAMESPACE__ . '\setup_prompt' );

/**
 * "Settings" link in the Plugins list row.
 *
 * @param string[] $links Existing links.
 * @return string[]
 */
function plugin_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( page_url() ) . '">' . esc_html__( 'Settings', 'breezy-ai-search' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( BREEZY_AI_SEARCH_FILE ), __NAMESPACE__ . '\plugin_action_links' );

/** Whether the current admin screen is our page (either URL, depending on who owns the menu). */
function is_our_screen( $hook_suffix ) {
	return in_array( $hook_suffix, array( 'toplevel_page_' . FAMILY_SLUG, FAMILY_SLUG . '_page_' . PAGE_SLUG ), true )
		&& ( 'toplevel_page_' . FAMILY_SLUG !== $hook_suffix || owns_family_menu() );
}

/**
 * Our page's assets. The widget loads here too (and nowhere else in admin) so the Preview step works.
 *
 * @param string $hook_suffix Current admin page.
 */
function enqueue_admin_assets( $hook_suffix ) {
	if ( ! is_our_screen( $hook_suffix ) ) {
		return;
	}
	wp_enqueue_style( 'breezy-ai-search-admin', BREEZY_AI_SEARCH_URL . 'assets/admin.css', array(), asset_version( 'assets/admin.css' ) );
	wp_enqueue_script( 'breezy-ai-search-admin', BREEZY_AI_SEARCH_URL . 'assets/admin.js', array(), asset_version( 'assets/admin.js' ), array( 'in_footer' => true ) );
	if ( is_connected() ) {
		register_widget_script();
		wp_enqueue_script( SCRIPT_HANDLE );
	}
}
add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\enqueue_admin_assets' );
