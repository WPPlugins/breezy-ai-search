/* Breezy AI Search — admin page behaviour: preview search, go-live confirmation, dialogs, copy, auto-save checkboxes. */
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

	// "A preview question was tried" is remembered in this browser only (it just softens the wording
	// in step 3). Storage can be blocked; then it is simply not remembered.
	function remember( key ) {
		try {
			window.localStorage.setItem( key, '1' );
		} catch ( e ) {
			// Nothing to do.
		}
	}

	function remembered( key ) {
		try {
			return '1' === window.localStorage.getItem( key );
		} catch ( e ) {
			return false;
		}
	}

	// Step 2: run the question in the real search window.
	function preview( form ) {
		var field = form.querySelector( 'input[type="search"]' );
		var query = field ? field.value.trim() : '';
		if ( ! query ) {
			if ( field ) {
				field.focus();
			}
			return;
		}
		if ( window.BreezyAISearch && typeof window.BreezyAISearch.open === 'function' ) {
			window.BreezyAISearch.open( query );
			remember( form.getAttribute( 'data-breezy-ais-preview' ) );
		} else {
			openDialog( 'notready' );
		}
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

	// Step 3: the enable button waits for the confirmation tick. Without JavaScript the box is
	// simply required, and the server checks it either way.
	function syncEnable( box ) {
		var button = box.form ? box.form.querySelector( '[data-breezy-ais-enable]' ) : null;
		if ( button ) {
			button.disabled = ! box.checked;
		}
	}

	// A link to a fold-out section (#breezy-ais-connection, …) opens it.
	function openTargetSection() {
		var id = window.location.hash.slice( 1 );
		var section = /^breezy-ais-[a-z]+$/.test( id ) ? document.getElementById( id ) : null;
		if ( section && 'DETAILS' === section.tagName ) {
			section.open = true;
		}
	}

	document.addEventListener( 'submit', function ( event ) {
		if ( event.target.matches( '[data-breezy-ais-preview]' ) ) {
			event.preventDefault();
			preview( event.target );
		}
	} );

	document.addEventListener( 'click', function ( event ) {
		var target = event.target;

		var ask = target.closest( '[data-breezy-ais-ask]' );
		if ( ask ) {
			var form = document.querySelector( '[data-breezy-ais-preview]' );
			if ( form ) {
				form.querySelector( 'input[type="search"]' ).value = ask.getAttribute( 'data-breezy-ais-ask' );
				preview( form );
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
		if ( event.target.matches( '[data-breezy-ais-confirm]' ) ) {
			syncEnable( event.target );
		} else if ( event.target.matches( '[data-breezy-ais-autosave]' ) && event.target.form ) {
			event.target.form.submit();
		}
	} );

	window.addEventListener( 'hashchange', openTargetSection );

	function ready() {
		openTargetSection();

		var box = document.querySelector( '[data-breezy-ais-confirm]' );
		if ( box ) {
			syncEnable( box );
		}

		var tried = document.querySelector( '[data-breezy-ais-tried]' );
		if ( tried && remembered( tried.getAttribute( 'data-breezy-ais-tried' ) ) ) {
			tried.textContent = tried.getAttribute( 'data-breezy-ais-tried-text' );
			var hint = document.querySelector( '[data-breezy-ais-untried]' );
			if ( hint ) {
				hint.hidden = true;
			}
		}
	}

	// A page restored from the back/forward cache keeps the tick but not the button state.
	window.addEventListener( 'pageshow', ready );
}() );
