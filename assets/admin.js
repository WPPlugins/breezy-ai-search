/* Breezy AI Search — admin page behaviour: Try search, dialogs, copy, auto-save checkboxes. */
( function () {
	'use strict';
	var pending = null; // The button or link a confirmation dialog was opened for.

	function openDialog( id, trigger ) {
		var dialog = document.getElementById( 'breezy-ais-dialog-' + id );
		if ( ! dialog || typeof dialog.showModal !== 'function' ) {
			return false; // No dialog support: let the button act straight away.
		}
		pending = trigger || null;
		dialog.showModal();
		return true;
	}

	function copyFrom( button ) {
		var field = document.getElementById( button.getAttribute( 'data-breezy-ais-copy' ) );
		if ( ! field ) {
			return;
		}
		var label = button.textContent;
		var done = function () {
			button.textContent = button.getAttribute( 'data-breezy-ais-copied' ) || label;
			window.setTimeout( function () {
				button.textContent = label;
			}, 2000 );
		};
		var fallback = function () {
			field.focus();
			field.select();
			try {
				if ( document.execCommand( 'copy' ) ) {
					done();
				}
			} catch ( e ) {
				// Left selected, so the owner can copy by hand.
			}
		};
		if ( window.navigator.clipboard && window.isSecureContext ) {
			window.navigator.clipboard.writeText( field.value ).then( done, fallback );
		} else {
			fallback();
		}
	}

	document.addEventListener( 'click', function ( event ) {
		var target = event.target;

		if ( target.closest( '[data-breezy-ais-try]' ) ) {
			event.preventDefault();
			if ( window.BreezyAISearch && typeof window.BreezyAISearch.open === 'function' ) {
				window.BreezyAISearch.open();
			} else {
				openDialog( 'notready' );
			}
			return;
		}

		var copyButton = target.closest( '[data-breezy-ais-copy]' );
		if ( copyButton ) {
			copyFrom( copyButton );
			return;
		}

		var trigger = target.closest( '[data-breezy-ais-dialog]' );
		if ( trigger ) {
			if ( openDialog( trigger.getAttribute( 'data-breezy-ais-dialog' ), trigger ) ) {
				event.preventDefault();
			}
			return;
		}

		var dialog = target.closest( '.breezy-ais-dialog' );
		if ( ! dialog ) {
			return;
		}
		if ( target.closest( '[data-breezy-ais-dialog-confirm]' ) ) {
			var source = pending;
			pending = null;
			dialog.close();
			if ( source && source.form ) {
				source.form.submit();
			} else if ( source && source.href ) {
				window.location.href = source.href;
			}
		} else if ( target === dialog || target.closest( '[data-breezy-ais-dialog-close]' ) ) {
			pending = null; // A click on the backdrop lands on the dialog element itself.
			dialog.close();
		}
	} );

	document.addEventListener( 'change', function ( event ) {
		if ( event.target.matches( '[data-breezy-ais-autosave]' ) && event.target.form ) {
			event.target.form.submit();
		}
	} );
}() );
