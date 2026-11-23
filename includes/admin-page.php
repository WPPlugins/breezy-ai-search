<?php
/**
 * The plugin's admin page (Breezy → AI Search). Deliberately small: a three-step setup (Connect,
 * Preview, Go live) — everything else lives in the Breezy AI Search portal.
 *
 * @package BreezyAISearch
 */

namespace BreezyAISearch;

defined( 'ABSPATH' ) || exit;

/** Render the admin page. */
function render_admin_page() {
	if ( ! current_user_can( CAPABILITY ) ) {
		return;
	}
	$s = settings();
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display-only query values.
	$notice = isset( $_GET['breezy_ai_search_notice'] ) ? sanitize_key( wp_unslash( $_GET['breezy_ai_search_notice'] ) ) : '';
	$view   = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : '';
	$step   = isset( $_GET['step'] ) ? clean_step( sanitize_key( wp_unslash( $_GET['step'] ) ) ) : '';
	$open   = isset( $_GET['open'] ) ? clean_section( sanitize_key( wp_unslash( $_GET['open'] ) ) ) : '';
	$tab    = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
	// phpcs:enable WordPress.Security.NonceVerification.Recommended
	$connected = is_connected();
	if ( '' === $open ) {
		// Links from before the setup steps replaced the tabs (1.0.2 and earlier).
		if ( 'connection' === $tab ) {
			$open = 'connection';
		} elseif ( 'advanced' === $tab || ( $connected && 'manual' === $view ) ) {
			$open = 'troubleshooting';
		}
	}
	if ( '' === $step ) {
		$step = ! empty( $s['enabled'] ) ? 'golive' : 'connect';
	}
	?>
	<div class="wrap breezy-ais">
		<div class="breezy-ais-head">
			<span class="breezy-ais-logo" aria-hidden="true"></span>
			<h1><?php esc_html_e( 'Breezy AI Search', 'breezy-ai-search' ); ?></h1>
			<span class="breezy-ais-ver"><?php echo esc_html( BREEZY_AI_SEARCH_VERSION ); ?></span>
			<span class="breezy-ais-spacer"></span>
			<?php if ( $connected ) : ?>
				<?php render_portal_button( '/dashboard' ); ?>
			<?php endif; ?>
		</div>
		<hr class="wp-header-end">
		<?php
		render_notice( $notice );

		if ( $connected ) {
			render_connected( $s, $step, $open );
			render_dialogs();
		} elseif ( 'manual' === $view ) {
			render_manual();
		} else {
			render_welcome();
		}
		render_help_line( $connected );
		?>
	</div>
	<?php
}

/** One-off notices after an action. */
function render_notice( $notice ) {
	$messages = array(
		'connected'      => array( 'success', __( "You're connected. Search is ready to try. It isn't on your site until you enable it.", 'breezy-ai-search' ) ),
		'switched_on'    => array( 'success', __( 'Search is on your site. If you use a page cache, clear it so every visitor sees the change.', 'breezy-ai-search' ) ),
		'switched_off'   => array( 'info', __( 'Search is off. Visitors see your theme\'s normal search.', 'breezy-ai-search' ) ),
		'confirm_needed' => array( 'error', __( 'Tick the box to confirm your portal setup, then enable search.', 'breezy-ai-search' ) ),
		'saved'          => array( 'success', __( 'Saved.', 'breezy-ai-search' ) ),
		'disconnected'   => array( 'info', __( 'Disconnected. Your account, pages and analytics are still in the portal.', 'breezy-ai-search' ) ),
		'expired'        => array( 'error', __( 'That connection link has expired or was already used. For your security, each link works once. Please connect again.', 'breezy-ai-search' ) ),
		'invalid'        => array( 'error', __( 'We could not read the details sent back from the portal. Please connect again.', 'breezy-ai-search' ) ),
	);
	if ( ! isset( $messages[ $notice ] ) ) {
		return;
	}
	printf(
		'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
		esc_attr( $messages[ $notice ][0] ),
		esc_html( $messages[ $notice ][1] )
	);
}

/** Not connected yet. */
function render_welcome() {
	?>
	<div class="breezy-ais-card breezy-ais-hero">
		<h2><?php esc_html_e( 'Add AI search to your site', 'breezy-ai-search' ); ?></h2>
		<p class="breezy-ais-lede"><?php esc_html_e( 'Visitors ask questions in their own words and get instant answers from your content, with links to the right pages.', 'breezy-ai-search' ); ?></p>
		<ol class="breezy-ais-steps">
			<li><strong><?php esc_html_e( 'Start your free trial', 'breezy-ai-search' ); ?></strong> <?php esc_html_e( 'on the Breezy AI Search portal.', 'breezy-ai-search' ); ?></li>
			<li>
				<strong><?php esc_html_e( 'We read your pages.', 'breezy-ai-search' ); ?></strong>
				<?php
				/* translators: %s: this site's address. */
				printf( esc_html__( '%s is filled in for you.', 'breezy-ai-search' ), esc_html( site_host() ) );
				?>
			</li>
			<li><strong><?php esc_html_e( 'Finish in WordPress', 'breezy-ai-search' ); ?></strong> <?php esc_html_e( 'to preview it, then go live.', 'breezy-ai-search' ); ?></li>
		</ol>
		<p class="breezy-ais-ctas">
			<a class="button button-primary button-hero" href="<?php echo esc_url( action_url( 'connect', array( 'mode' => 'signup' ) ) ); ?>"><?php esc_html_e( 'Start free trial', 'breezy-ai-search' ); ?></a>
			<a class="button button-hero" href="<?php echo esc_url( action_url( 'connect', array( 'mode' => 'signin' ) ) ); ?>"><?php esc_html_e( 'I already have an account', 'breezy-ai-search' ); ?></a>
		</p>
		<p class="breezy-ais-ok">&#10003; <?php esc_html_e( 'No credit card needed', 'breezy-ai-search' ); ?></p>
		<p class="breezy-ais-alt">
			<?php esc_html_e( 'Have the code from the portal already?', 'breezy-ai-search' ); ?>
			<a href="<?php echo esc_url( page_url( array( 'view' => 'manual' ) ) ); ?>"><?php esc_html_e( 'Enter your code manually', 'breezy-ai-search' ); ?></a>
		</p>
	</div>
	<p class="description breezy-ais-narrow">
		<?php esc_html_e( 'We only send your site address to the portal to set up your account. To confirm you own this site, we add a small verification tag to your homepage. It\'s invisible to visitors.', 'breezy-ai-search' ); ?>
	</p>
	<?php
}

/** Paste-the-code fallback, before connecting. */
function render_manual() {
	?>
	<div class="breezy-ais-card">
		<h2><?php esc_html_e( 'Enter your code manually', 'breezy-ai-search' ); ?></h2>
		<p><?php esc_html_e( 'In the portal, open Configuration → Installation, copy the code, and paste it here. Useful for staging sites, local copies, or agencies.', 'breezy-ai-search' ); ?></p>
		<?php render_code_form( page_url() ); ?>
		<p class="description"><?php esc_html_e( 'We only keep the values from the code, never the code itself, and always add the script the recommended way (end of the page, one tag). Saving connects the plugin; search stays off until you enable it.', 'breezy-ai-search' ); ?></p>
	</div>
	<?php
}

/**
 * The paste-a-code form, shared by the first-time screen and Troubleshooting.
 *
 * @param string $back_url Where "Back" goes; empty for no Back link.
 */
function render_code_form( $back_url = '' ) {
	$error_key = 'breezy_ai_search_manual_error_' . get_current_user_id();
	$error     = get_transient( $error_key );
	delete_transient( $error_key );
	?>
	<?php if ( is_string( $error ) && '' !== $error ) : ?>
		<div class="notice notice-error inline"><p><?php echo esc_html( $error ); ?></p></div>
	<?php endif; ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="breezy_ai_search_manual">
		<?php wp_nonce_field( 'breezy_ai_search_manual' ); ?>
		<label for="breezy-ais-code" class="screen-reader-text"><?php esc_html_e( 'Your code', 'breezy-ai-search' ); ?></label>
		<textarea id="breezy-ais-code" name="breezy_ai_search_code" rows="7" class="large-text code" spellcheck="false"></textarea>
		<p>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Save', 'breezy-ai-search' ); ?></button>
			<?php if ( '' !== $back_url ) : ?>
				<a class="button-link" href="<?php echo esc_url( $back_url ); ?>"><?php esc_html_e( 'Back', 'breezy-ai-search' ); ?></a>
			<?php endif; ?>
		</p>
	</form>
	<?php
}

/**
 * "Manage in portal" button. Opens the portal in a new tab.
 *
 * @param string $path Portal path to open.
 */
function render_portal_button( $path ) {
	?>
	<a class="button button-primary breezy-ais-portal-cta" href="<?php echo esc_url( portal_url( $path ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Manage in portal', 'breezy-ai-search' ); ?>&nbsp;&#8599;</a>
	<?php
}

/**
 * A highlighted pointer to the portal: heading, a line of text and the "Manage in portal" button.
 *
 * @param string $title Heading.
 * @param string $text  Supporting line.
 * @param string $path  Portal path the button opens.
 */
function render_portal_callout( $title, $text, $path ) {
	?>
	<div class="breezy-ais-callout">
		<div>
			<h3><?php echo esc_html( $title ); ?></h3>
			<p><?php echo esc_html( $text ); ?></p>
		</div>
		<?php render_portal_button( $path ); ?>
	</div>
	<?php
}

/** Whether search is held back here because this is a test copy of the site. */
function paused_on_test_copy( array $s ) {
	return is_test_copy() && empty( $s['show_on_test_copies'] );
}

/**
 * Connected: a status line, the three setup steps, then the fold-out sections.
 *
 * @param array<string, mixed> $s    Settings.
 * @param string               $step Current step.
 * @param string               $open Section to show folded open, or ''.
 */
function render_connected( array $s, $step, $open ) {
	if ( domain_changed() ) {
		?>
		<div class="notice notice-warning">
			<p>
				<?php
				printf(
					/* translators: 1: current site address, 2: connected site address. */
					esc_html__( 'Your site address has changed. WordPress now uses %1$s, but search is connected to %2$s, so searches on this address will be refused.', 'breezy-ai-search' ),
					'<strong>' . esc_html( site_host() ) . '</strong>',
					'<strong>' . esc_html( $s['connected_host'] ) . '</strong>'
				);
				?>
				&nbsp;<a class="button button-primary" href="<?php echo esc_url( action_url( 'connect', array( 'mode' => 'signin' ) ) ); ?>"><?php esc_html_e( 'Reconnect', 'breezy-ai-search' ); ?></a>
			</p>
		</div>
		<?php
	}
	?>
	<div class="breezy-ais-card breezy-ais-statusbar">
		<?php if ( paused_on_test_copy( $s ) ) : ?>
			<?php render_status( 'off', __( 'Search is paused on this test copy', 'breezy-ai-search' ), __( 'It\'s still on for your live site.', 'breezy-ai-search' ), true ); ?>
		<?php elseif ( ! empty( $s['enabled'] ) ) : ?>
			<?php /* translators: %s: connected site address. */ ?>
			<?php render_status( 'on', sprintf( __( 'Connected to %s', 'breezy-ai-search' ), connected_label() ), __( 'Search is on your site', 'breezy-ai-search' ) ); ?>
		<?php else : ?>
			<?php /* translators: %s: connected site address. */ ?>
			<?php render_status( 'off', sprintf( __( 'Connected to %s', 'breezy-ai-search' ), connected_label() ), __( 'Search is off on your site', 'breezy-ai-search' ) ); ?>
		<?php endif; ?>
	</div>

	<nav class="nav-tab-wrapper breezy-ais-tabs" aria-label="<?php esc_attr_e( 'Breezy AI Search setup steps', 'breezy-ai-search' ); ?>">
		<?php $number = 0; ?>
		<?php foreach ( steps() as $slug => $label ) : ?>
			<?php ++$number; ?>
			<a class="nav-tab<?php echo $slug === $step ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( view_url( $slug ) ); ?>"<?php echo $slug === $step ? ' aria-current="step"' : ''; ?>><span class="breezy-ais-tabnum"><?php echo esc_html( $number ); ?>.</span> <?php echo esc_html( $label ); ?></a>
		<?php endforeach; ?>
	</nav>
	<div class="breezy-ais-card breezy-ais-tabpanel breezy-ais-wizard">
		<?php
		if ( 'preview' === $step ) {
			render_step_preview( $s );
		} elseif ( 'golive' === $step ) {
			if ( ! empty( $s['enabled'] ) ) {
				render_step_live( $s );
			} else {
				render_step_golive( $s );
			}
		} else {
			render_step_connect( $s );
		}
		?>
	</div>

	<div class="breezy-ais-secondary">
		<?php
		render_section_connection( $s, 'connection' === $open );
		render_section_searchbox( $s, 'searchbox' === $open );
		render_section_troubleshooting( $s, 'troubleshooting' === $open );
		?>
	</div>
	<?php
}

/**
 * The small caption above a step's heading ("Step 1 of 3").
 *
 * @param int $number Step number, 1 to 3.
 */
function render_step_caption( $number ) {
	?>
	<div class="breezy-ais-stepcaption">
		<?php
		/* translators: 1: this step's number, 2: number of steps. */
		printf( esc_html__( 'Step %1$d of %2$d', 'breezy-ai-search' ), (int) $number, count( steps() ) );
		?>
	</div>
	<?php
}

/**
 * Back / Continue links under a step.
 *
 * @param string $back       Step the Back link goes to, or '' for none.
 * @param string $next       Step the Continue button goes to.
 * @param string $next_label Label of the Continue button.
 */
function render_wizard_foot( $back, $next, $next_label ) {
	?>
	<div class="breezy-ais-wizardfoot">
		<?php if ( '' !== $back ) : ?>
			<a class="button" href="<?php echo esc_url( view_url( $back ) ); ?>">&larr; <?php esc_html_e( 'Back', 'breezy-ai-search' ); ?></a>
		<?php else : ?>
			<span></span>
		<?php endif; ?>
		<a class="button button-primary" href="<?php echo esc_url( view_url( $next ) ); ?>"><?php echo esc_html( $next_label ); ?> &rarr;</a>
	</div>
	<?php
}

/** Step 1, Connect: the connection is in place; point the owner at the portal to set search up. */
function render_step_connect( array $s ) {
	$site_name = trim( wp_strip_all_tags( (string) get_bloginfo( 'name' ) ) );
	$ownership = 'verified' === $s['ownership']
		? __( 'Website ownership verified', 'breezy-ai-search' )
		: __( 'Website ownership not verified yet', 'breezy-ai-search' );
	render_step_caption( 1 );
	?>
	<h2><?php esc_html_e( 'Your website is connected', 'breezy-ai-search' ); ?></h2>
	<p class="breezy-ais-muted"><?php esc_html_e( 'Choose how search appears in the Breezy portal, then return here to preview it and go live.', 'breezy-ai-search' ); ?></p>

	<div class="breezy-ais-conncard">
		<span class="breezy-ais-okmark" aria-hidden="true">&#10003;</span>
		<div>
			<strong>
				<?php
				/* translators: %s: the site's name, or its address when it has no name. */
				printf( esc_html__( '%s is connected', 'breezy-ai-search' ), esc_html( '' !== $site_name ? $site_name : connected_label() ) );
				?>
			</strong>
			<p>
				<?php echo esc_html( connected_label() ); ?> &middot; <?php echo esc_html( $ownership ); ?>
				<?php if ( 'verified' !== $s['ownership'] ) : ?>
					&middot; <a href="<?php echo esc_url( view_url( 'connection' ) ); ?>"><?php esc_html_e( 'Details', 'breezy-ai-search' ); ?></a>
				<?php endif; ?>
			</p>
		</div>
		<span class="breezy-ais-pill"><?php esc_html_e( 'Connected', 'breezy-ai-search' ); ?></span>
	</div>

	<?php
	render_portal_callout(
		__( 'Set up and manage your search in Breezy', 'breezy-ai-search' ),
		__( 'Choose a search button or placement, customise its appearance and manage searchable pages. Publish your configuration in the portal when you\'re ready.', 'breezy-ai-search' ),
		'/search/widget'
	);
	?>
	<div class="breezy-ais-info"><?php esc_html_e( 'Already configured search? Continue to preview. Search stays off on your website until you enable it in step 3.', 'breezy-ai-search' ); ?></div>
	<?php
	render_wizard_foot( '', 'preview', __( 'Continue to preview', 'breezy-ai-search' ) );
}

/** Step 2, Preview: ask a real question; the answer opens in the search window, from the owner's own pages. */
function render_step_preview( array $s ) {
	$questions = array(
		__( 'How can I contact you?', 'breezy-ai-search' ),
		__( 'What do you offer?', 'breezy-ai-search' ),
	);
	render_step_caption( 2 );
	?>
	<h2><?php esc_html_e( 'Try your search before going live', 'breezy-ai-search' ); ?></h2>
	<p class="breezy-ais-muted"><?php esc_html_e( 'Ask a question a visitor might ask. Check that the answer helps and its sources are relevant.', 'breezy-ai-search' ); ?></p>
	<div class="breezy-ais-previewnotice"><span aria-hidden="true">&#9673;</span>&nbsp; <?php esc_html_e( 'Private preview — visitors cannot see this.', 'breezy-ai-search' ); ?></div>

	<div class="breezy-ais-searchbox">
		<h3><?php esc_html_e( 'Search this website', 'breezy-ai-search' ); ?></h3>
		<p><?php esc_html_e( 'Answers come from your own pages and open in your search window.', 'breezy-ai-search' ); ?></p>
		<form class="breezy-ais-searchrow" data-breezy-ais-preview="<?php echo esc_attr( preview_key( $s ) ); ?>">
			<label class="screen-reader-text" for="breezy-ais-query"><?php esc_html_e( 'Search question', 'breezy-ai-search' ); ?></label>
			<input type="search" id="breezy-ais-query" placeholder="<?php esc_attr_e( 'What would you like help finding?', 'breezy-ai-search' ); ?>" autocomplete="off" required>
			<button type="submit" aria-label="<?php esc_attr_e( 'Search', 'breezy-ai-search' ); ?>">&rarr;</button>
		</form>
		<div class="breezy-ais-chips">
			<?php foreach ( $questions as $question ) : ?>
				<button type="button" data-breezy-ais-ask="<?php echo esc_attr( $question ); ?>"><?php echo esc_html( $question ); ?></button>
			<?php endforeach; ?>
		</div>
		<noscript><p><?php esc_html_e( 'The preview needs JavaScript switched on in your browser.', 'breezy-ai-search' ); ?></p></noscript>
	</div>

	<div class="breezy-ais-contenthint">
		<span><?php esc_html_e( 'Need to update the pages search uses?', 'breezy-ai-search' ); ?></span>
		<a href="<?php echo esc_url( portal_url( '/search/pages' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Review pages in portal', 'breezy-ai-search' ); ?>&nbsp;&#8599;</a>
	</div>
	<?php
	render_wizard_foot( 'connect', 'golive', __( 'Continue to go live', 'breezy-ai-search' ) );
}

/**
 * Name under which this browser remembers that a preview question was tried, per connected site.
 * Only a hash goes into the page; it is never sent anywhere.
 */
function preview_key( array $s ) {
	return 'breezy-ais-tried-' . substr( md5( $s['tenant_id'] . '|' . $s['site_id'] ), 0, 12 );
}

/** Step 3, Go live (search still off): summary, the owner's confirmation, then the enable button. */
function render_step_golive( array $s ) {
	$types = environment_labels();
	render_step_caption( 3 );
	?>
	<h2><?php esc_html_e( 'Ready to go live?', 'breezy-ai-search' ); ?></h2>
	<p class="breezy-ais-muted"><?php esc_html_e( 'Confirm your setup in the portal, then enable search on this website.', 'breezy-ai-search' ); ?></p>

	<div class="breezy-ais-summaryrow">
		<span><?php esc_html_e( 'Website', 'breezy-ai-search' ); ?></span>
		<strong><?php echo esc_html( connected_label() ); ?> &middot; <?php esc_html_e( 'Connected', 'breezy-ai-search' ); ?></strong>
	</div>
	<div class="breezy-ais-summaryrow">
		<span><?php esc_html_e( 'Search preview', 'breezy-ai-search' ); ?></span>
		<strong data-breezy-ais-tried="<?php echo esc_attr( preview_key( $s ) ); ?>" data-breezy-ais-tried-text="<?php esc_attr_e( 'Sample question tried', 'breezy-ai-search' ); ?>"><?php esc_html_e( 'Not tried yet', 'breezy-ai-search' ); ?></strong>
	</div>
	<?php if ( ! empty( $s['use_site_search'] ) ) : ?>
		<div class="breezy-ais-summaryrow">
			<span><?php esc_html_e( 'Site search box', 'breezy-ai-search' ); ?></span>
			<strong><?php esc_html_e( 'Opens Breezy AI Search', 'breezy-ai-search' ); ?></strong>
		</div>
	<?php endif; ?>

	<?php
	render_portal_callout(
		__( 'Check your portal configuration', 'breezy-ai-search' ),
		__( 'Make sure you have chosen where visitors open search and published your configuration. Manage these settings in the portal.', 'breezy-ai-search' ),
		'/search/widget'
	);
	?>

	<?php if ( paused_on_test_copy( $s ) ) : ?>
		<div class="breezy-ais-info breezy-ais-info-warn">
			<?php
			printf(
				/* translators: %s: the kind of test copy, e.g. Staging. */
				esc_html__( 'This is a test copy of your site (%s). Search stays paused here even after you enable it.', 'breezy-ai-search' ),
				esc_html( $types[ environment_type() ] ?? environment_type() )
			);
			?>
			<a href="<?php echo esc_url( view_url( 'troubleshooting' ) ); ?>"><?php esc_html_e( 'Change this', 'breezy-ai-search' ); ?></a>
		</div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="breezy_ai_search_toggle">
		<input type="hidden" name="enabled" value="1">
		<?php view_field( 'golive' ); ?>
		<?php wp_nonce_field( 'breezy_ai_search_toggle' ); ?>
		<label class="breezy-ais-confirm">
			<input type="checkbox" name="portal_confirmed" value="1" required data-breezy-ais-confirm>
			<span><?php esc_html_e( 'I have configured a way to open search and published my configuration in the portal.', 'breezy-ai-search' ); ?></span>
		</label>
		<div class="breezy-ais-info">
			<?php
			printf(
				/* translators: %s: this site's address. */
				esc_html__( 'This is your confirmation. WordPress does not check the portal configuration here. Enabling search loads it on %s; you can turn it off at any time.', 'breezy-ai-search' ),
				esc_html( site_host() )
			);
			?>
		</div>
		<p class="breezy-ais-muted" data-breezy-ais-untried><?php esc_html_e( 'We recommend trying a question in step 2 before launch.', 'breezy-ai-search' ); ?></p>
		<div class="breezy-ais-wizardfoot">
			<a class="button" href="<?php echo esc_url( view_url( 'preview' ) ); ?>">&larr; <?php esc_html_e( 'Back', 'breezy-ai-search' ); ?></a>
			<button type="submit" class="button button-primary" data-breezy-ais-enable>
				<?php
				/* translators: %s: this site's address. */
				printf( esc_html__( 'Enable search on %s', 'breezy-ai-search' ), esc_html( site_host() ) );
				?>
				&rarr;
			</button>
		</div>
	</form>
	<?php
}

/** Step 3 once search is on: confirmation, where to manage it, and how to pause it. */
function render_step_live( array $s ) {
	?>
	<div class="breezy-ais-stepcaption"><?php esc_html_e( 'Setup complete', 'breezy-ai-search' ); ?></div>
	<h2><?php esc_html_e( 'Search is enabled on your website', 'breezy-ai-search' ); ?></h2>
	<p><?php esc_html_e( 'Check your website to confirm visitors can open search from the placement you configured in the portal.', 'breezy-ai-search' ); ?></p>

	<div class="breezy-ais-conncard">
		<span class="breezy-ais-okmark" aria-hidden="true">&#10003;</span>
		<div>
			<strong>
				<?php
				/* translators: %s: this site's address. */
				printf( esc_html__( 'Enabled on %s', 'breezy-ai-search' ), esc_html( site_host() ) );
				?>
			</strong>
			<p><?php esc_html_e( 'Your appearance and content settings are managed in Breezy.', 'breezy-ai-search' ); ?></p>
		</div>
	</div>

	<?php if ( paused_on_test_copy( $s ) ) : ?>
		<div class="breezy-ais-info breezy-ais-info-warn">
			<?php esc_html_e( 'This is a test copy of your site, so search is paused here. It\'s still on for your live site.', 'breezy-ai-search' ); ?>
			<a href="<?php echo esc_url( view_url( 'troubleshooting' ) ); ?>"><?php esc_html_e( 'Change this', 'breezy-ai-search' ); ?></a>
		</div>
	<?php endif; ?>

	<div class="breezy-ais-actions">
		<?php render_portal_button( '/dashboard' ); ?>
		<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View your website', 'breezy-ai-search' ); ?>&nbsp;&#8599;</a>
	</div>
	<div class="breezy-ais-info"><?php esc_html_e( 'If you use a page cache, clear it and check your website as a visitor.', 'breezy-ai-search' ); ?></div>

	<div class="breezy-ais-stepsline">
		<strong><?php esc_html_e( 'Need to pause search?', 'breezy-ai-search' ); ?></strong>
		<p><?php esc_html_e( 'Your connection and configuration will be kept.', 'breezy-ai-search' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="breezy_ai_search_toggle">
			<input type="hidden" name="enabled" value="0">
			<?php view_field( 'golive' ); ?>
			<?php wp_nonce_field( 'breezy_ai_search_toggle' ); ?>
			<button type="submit" class="button"><?php esc_html_e( 'Turn search off', 'breezy-ai-search' ); ?></button>
		</form>
	</div>
	<?php
}

/** Status line with a coloured dot. */
function render_status( $state, $title, $detail, $why_link = false ) {
	?>
	<div class="breezy-ais-status">
		<span class="breezy-ais-dot is-<?php echo esc_attr( $state ); ?>" aria-hidden="true"></span>
		<div>
			<strong><?php echo esc_html( $title ); ?></strong>
			<span>
				<?php echo esc_html( $detail ); ?>
				<?php if ( $why_link ) : ?>
					<a href="<?php echo esc_url( view_url( 'troubleshooting' ) ); ?>"><?php esc_html_e( 'Why?', 'breezy-ai-search' ); ?></a>
				<?php endif; ?>
			</span>
		</div>
	</div>
	<?php
}

/**
 * WordPress's environment types, in the owner's words.
 *
 * @return array<string, string> Type => label.
 */
function environment_labels() {
	return array(
		'production'  => __( 'Live website', 'breezy-ai-search' ),
		'staging'     => __( 'Staging', 'breezy-ai-search' ),
		'development' => __( 'Development', 'breezy-ai-search' ),
		'local'       => __( 'Local', 'breezy-ai-search' ),
	);
}

/**
 * Opening tag and heading of a fold-out section.
 *
 * @param string $slug Section slug.
 * @param bool   $open Whether it starts folded open.
 */
function render_section_start( $slug, $open ) {
	printf(
		'<details class="breezy-ais-section" id="%1$s"%2$s><summary>%3$s</summary><div class="breezy-ais-card breezy-ais-section-body">',
		esc_attr( 'breezy-ais-' . $slug ),
		$open ? ' open' : '',
		esc_html( sections()[ $slug ] )
	);
}

/** Closing tags of a fold-out section. */
function render_section_end() {
	echo '</div></details>';
}

/** Connection details: what this site is connected to, ownership, and Disconnect. */
function render_section_connection( array $s, $open ) {
	$ownership = array(
		'verified'     => __( 'Verified via meta tag', 'breezy-ai-search' ),
		'not_verified' => __( 'Not verified yet', 'breezy-ai-search' ),
		'unknown'      => '' === $s['verify_token']
			? __( 'Connect through the portal to verify ownership', 'breezy-ai-search' )
			: __( 'Not checked yet', 'breezy-ai-search' ),
	);
	$types     = environment_labels();
	$type      = environment_type();
	if ( paused_on_test_copy( $s ) ) {
		$visibility = __( 'Paused on this test copy', 'breezy-ai-search' );
	} else {
		$visibility = ! empty( $s['enabled'] ) ? __( 'On', 'breezy-ai-search' ) : __( 'Off', 'breezy-ai-search' );
	}
	render_section_start( 'connection', $open );
	?>
	<dl class="breezy-ais-kv">
		<dt><?php esc_html_e( 'Website', 'breezy-ai-search' ); ?></dt>
		<dd><strong><?php echo esc_html( connected_label() ); ?></strong></dd>

		<dt><?php esc_html_e( 'Connection', 'breezy-ai-search' ); ?></dt>
		<dd>
			<span class="breezy-ais-own is-<?php echo esc_attr( $s['ownership'] ); ?>"><?php echo esc_html( $ownership[ $s['ownership'] ] ?? $ownership['unknown'] ); ?></span>
			<?php if ( 'verified' !== $s['ownership'] && '' !== $s['verify_token'] && ! site_is_private_address() ) : ?>
				· <a href="<?php echo esc_url( action_url( 'recheck', array( 'breezy_ai_search_view' => 'connection' ) ) ); ?>"><?php esc_html_e( 'Check again', 'breezy-ai-search' ); ?></a>
			<?php endif; ?>
			<?php if ( 'verified' !== $s['ownership'] ) : ?>
				<?php if ( site_is_private_address() ) : ?>
					<br><span class="breezy-ais-warn">
						<?php
						printf(
							/* translators: %s: this site's address. */
							esc_html__( "Ownership can't be verified from %s. The check loads your homepage from the internet, so local, private or password-protected addresses can't pass it. Verify on your live site instead. Search works either way.", 'breezy-ai-search' ),
							esc_html( site_host() )
						);
						?>
					</span>
				<?php elseif ( 'not_verified' === $s['ownership'] ) : ?>
					<br><span class="description"><?php esc_html_e( 'Search works either way. Verification needs your homepage to be reachable from the internet, so password-protected or private sites (for example behind a login or a firewall) can\'t be verified.', 'breezy-ai-search' ); ?></span>
				<?php endif; ?>
			<?php endif; ?>
		</dd>

		<dt><?php esc_html_e( 'Environment', 'breezy-ai-search' ); ?></dt>
		<dd><?php echo esc_html( $types[ $type ] ?? $type ); ?></dd>

		<dt><?php esc_html_e( 'Visitor visibility', 'breezy-ai-search' ); ?></dt>
		<dd><?php echo esc_html( $visibility ); ?></dd>

		<dt><?php esc_html_e( 'Site key', 'breezy-ai-search' ); ?></dt>
		<dd class="code"><?php echo esc_html( str_repeat( '•', 12 ) . substr( $s['api_key'], -4 ) ); ?></dd>
		<dt><?php esc_html_e( 'Tenant ID', 'breezy-ai-search' ); ?></dt>
		<dd class="code"><?php echo esc_html( $s['tenant_id'] ); ?></dd>
		<?php if ( '' !== $s['site_id'] ) : ?>
			<dt><?php esc_html_e( 'Site ID', 'breezy-ai-search' ); ?></dt>
			<dd class="code"><?php echo esc_html( $s['site_id'] ); ?></dd>
		<?php endif; ?>
	</dl>

	<div class="breezy-ais-row">
		<div>
			<strong><?php esc_html_e( 'Disconnect this site', 'breezy-ai-search' ); ?></strong>
			<span><?php esc_html_e( 'Search stops showing on your site. Your account, pages and analytics stay in the portal.', 'breezy-ai-search' ); ?></span>
		</div>
		<a class="button breezy-ais-danger" href="<?php echo esc_url( action_url( 'disconnect' ) ); ?>" data-breezy-ais-dialog="disconnect"><?php esc_html_e( 'Disconnect', 'breezy-ai-search' ); ?></a>
	</div>
	<?php
	render_section_end();
}

/**
 * Site search box: the one placement WordPress itself controls. Every other placement (floating
 * button, your own button) is chosen in the portal.
 */
function render_section_searchbox( array $s, $open ) {
	render_section_start( 'searchbox', $open );
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="breezy-ais-check-form">
		<input type="hidden" name="action" value="breezy_ai_search_prefs">
		<input type="hidden" name="has_site_search" value="1">
		<?php view_field( 'searchbox' ); ?>
		<?php wp_nonce_field( 'breezy_ai_search_prefs' ); ?>
		<label>
			<input type="checkbox" name="use_site_search" value="1" <?php checked( ! empty( $s['use_site_search'] ) ); ?> data-breezy-ais-autosave>
			<strong><?php esc_html_e( 'Use Breezy AI Search for my site\'s search box', 'breezy-ai-search' ); ?></strong>
		</label>
		<span class="description"><?php esc_html_e( 'Works with WordPress\'s own search form, the Search block and most themes. It takes effect while search is enabled.', 'breezy-ai-search' ); ?></span>
		<noscript><button type="submit" class="button"><?php esc_html_e( 'Save', 'breezy-ai-search' ); ?></button></noscript>
	</form>
	<p class="breezy-ais-more">
		<?php esc_html_e( 'Want a floating button, or search somewhere else on your site?', 'breezy-ai-search' ); ?>
		<a href="<?php echo esc_url( portal_url( '/search/widget' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Choose in the portal\'s Configuration', 'breezy-ai-search' ); ?>&nbsp;&#8599;</a>
	</p>
	<?php
	render_section_end();
}

/** Troubleshooting: the code on the pages, replacing it, and the test-copy setting. */
function render_section_troubleshooting( array $s, $open ) {
	render_section_start( 'troubleshooting', $open );
	?>
	<p><?php esc_html_e( 'Check your connection, searchable pages and placement. Advanced diagnostics stay in the Breezy portal.', 'breezy-ai-search' ); ?></p>

	<h3><?php esc_html_e( 'The code on your pages', 'breezy-ai-search' ); ?></h3>
	<p class="description"><?php esc_html_e( 'The plugin adds this at the end of every page while search is enabled. You don\'t need to paste it anywhere.', 'breezy-ai-search' ); ?></p>
	<label for="breezy-ais-embed" class="screen-reader-text"><?php esc_html_e( 'The code on your pages', 'breezy-ai-search' ); ?></label>
	<textarea id="breezy-ais-embed" rows="9" class="large-text code breezy-ais-embed" readonly spellcheck="false"><?php echo esc_textarea( embed_code() ); ?></textarea>
	<p>
		<button type="button" class="button" data-breezy-ais-copy="breezy-ais-embed" data-breezy-ais-copied="<?php esc_attr_e( 'Copied', 'breezy-ai-search' ); ?>"><?php esc_html_e( 'Copy code', 'breezy-ai-search' ); ?></button>
	</p>
	<p class="breezy-ais-tip"><?php esc_html_e( 'Added the Breezy AI Search code another way before, for example with WPCode? Remove it there so search doesn\'t load twice.', 'breezy-ai-search' ); ?></p>

	<h3><?php esc_html_e( 'Replace with a new code', 'breezy-ai-search' ); ?></h3>
	<p class="description"><?php esc_html_e( 'To point this site at a different account or site, copy the code from Configuration → Installation in the portal and paste it here. Search stays off until you enable it again.', 'breezy-ai-search' ); ?></p>
	<?php render_code_form(); ?>

	<?php if ( is_test_copy() ) : ?>
		<div class="breezy-ais-env">
			<h3><?php esc_html_e( 'Test copies of your site', 'breezy-ai-search' ); ?></h3>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="breezy-ais-check-form">
				<input type="hidden" name="action" value="breezy_ai_search_prefs">
				<input type="hidden" name="has_test_copies" value="1">
				<?php view_field( 'troubleshooting' ); ?>
				<?php wp_nonce_field( 'breezy_ai_search_prefs' ); ?>
				<label>
					<input type="checkbox" name="show_on_test_copies" value="1" <?php checked( ! empty( $s['show_on_test_copies'] ) ); ?> data-breezy-ais-autosave>
					<strong><?php esc_html_e( 'Also show search on test copies of my site', 'breezy-ai-search' ); ?></strong>
				</label>
				<span class="description"><?php esc_html_e( 'Test searches will count in your analytics and use AI answers from your plan.', 'breezy-ai-search' ); ?></span>
				<noscript><button type="submit" class="button"><?php esc_html_e( 'Save', 'breezy-ai-search' ); ?></button></noscript>
			</form>
			<p>
				<strong><?php esc_html_e( 'About this setting.', 'breezy-ai-search' ); ?></strong>
				<?php esc_html_e( 'WordPress has a built-in setting that labels each site as Production (your live site), Staging, Development or Local. It\'s usually set by your host or tool (for example staging sites on managed hosts, or Local by Flywheel), or in wp-config.php with WP_ENVIRONMENT_TYPE. If it isn\'t set, WordPress treats the site as Production. Breezy AI Search only reads it, and never changes it.', 'breezy-ai-search' ); ?>
			</p>
		</div>
	<?php endif; ?>
	<?php
	render_section_end();
}

/** Dialogs (opened by admin.js; without JavaScript the buttons act straight away). */
function render_dialogs() {
	render_dialog(
		'disconnect',
		__( 'Disconnect this site?', 'breezy-ai-search' ),
		array(
			__( 'Search will stop showing on your site and the verification tag is removed.', 'breezy-ai-search' ),
			__( 'Your account, pages and analytics stay safe in the portal.', 'breezy-ai-search' ),
		),
		__( 'Disconnect', 'breezy-ai-search' ),
		true
	);
	render_dialog(
		'notready',
		__( 'Search is still loading', 'breezy-ai-search' ),
		array( __( 'Try again in a moment.', 'breezy-ai-search' ) )
	);
}

/**
 * One dialog. With no confirm label it is a plain message with an OK button.
 *
 * @param string   $id            Short id.
 * @param string   $title         Heading.
 * @param string[] $paragraphs    Body text.
 * @param string   $confirm_label Label of the action button.
 * @param bool     $danger        Whether the action is destructive.
 */
function render_dialog( $id, $title, array $paragraphs, $confirm_label = '', $danger = false ) {
	$dom_id = 'breezy-ais-dialog-' . $id;
	?>
	<dialog class="breezy-ais-dialog" id="<?php echo esc_attr( $dom_id ); ?>" aria-labelledby="<?php echo esc_attr( $dom_id ); ?>-title">
		<div class="breezy-ais-dialog-body">
			<h2 id="<?php echo esc_attr( $dom_id ); ?>-title"><?php echo esc_html( $title ); ?></h2>
			<?php foreach ( $paragraphs as $paragraph ) : ?>
				<p><?php echo esc_html( $paragraph ); ?></p>
			<?php endforeach; ?>
			<div class="breezy-ais-dialog-actions">
				<?php if ( '' !== $confirm_label ) : ?>
					<button type="button" class="button" data-breezy-ais-dialog-close><?php esc_html_e( 'Cancel', 'breezy-ai-search' ); ?></button>
					<button type="button" class="button button-primary<?php echo $danger ? ' breezy-ais-danger-solid' : ''; ?>" data-breezy-ais-dialog-confirm><?php echo esc_html( $confirm_label ); ?></button>
				<?php else : ?>
					<button type="button" class="button button-primary" data-breezy-ais-dialog-close><?php esc_html_e( 'OK', 'breezy-ai-search' ); ?></button>
				<?php endif; ?>
			</div>
		</div>
	</dialog>
	<?php
}

/**
 * Footer: the pointer to the portal (once connected) and the self-serve help line.
 *
 * @param bool $connected Whether the site is connected.
 */
function render_help_line( $connected = false ) {
	?>
	<?php if ( $connected ) : ?>
		<p class="breezy-ais-help">
			<?php esc_html_e( 'Need more control?', 'breezy-ai-search' ); ?>
			<a href="<?php echo esc_url( portal_url( '/dashboard' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Manage pages, appearance and analytics in Breezy', 'breezy-ai-search' ); ?>&nbsp;&#8599;</a>
		</p>
	<?php endif; ?>
	<p class="breezy-ais-help">
		<?php esc_html_e( 'Guides and help:', 'breezy-ai-search' ); ?>
		<a href="https://www.breezyplugins.com/ai-search/" target="_blank" rel="noopener">www.breezyplugins.com/ai-search/</a>
		&nbsp;·&nbsp;
		<?php esc_html_e( 'Found a bug or have feedback? Use Feedback in the portal.', 'breezy-ai-search' ); ?>
		<?php if ( ! $connected ) : ?>
			<a href="<?php echo esc_url( portal_url( '/dashboard' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open portal', 'breezy-ai-search' ); ?>&nbsp;&#8599;</a>
		<?php endif; ?>
	</p>
	<?php
}
