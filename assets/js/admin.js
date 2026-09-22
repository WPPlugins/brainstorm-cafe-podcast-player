( function () {
	'use strict';
	var strings = window.braicapo_admin_l10n || {};
	var status = document.createElement( 'p' );
	status.className = 'screen-reader-text';
	status.setAttribute( 'role', 'status' );
	var wrap = document.querySelector( '.braicapo-admin-wrap' );
	if ( wrap ) { wrap.appendChild( status ); }

	function copyText( text, button ) {
		if ( ! text || button.dataset.braicapoCopyBusy ) { return; }
		var original = button.textContent;
		button.dataset.braicapoCopyBusy = 'true';
		button.setAttribute( 'aria-busy', 'true' );
		function finish( success ) {
			var message = success ? ( strings.copied || 'Copied' ) : ( strings.copyFailed || 'Copy failed. Select and copy the text manually.' );
			status.textContent = message;
			button.textContent = message;
			window.setTimeout( function () {
				button.textContent = original;
				delete button.dataset.braicapoCopyBusy;
				button.removeAttribute( 'aria-busy' );
			}, success ? 1600 : 4000 );
		}
		function fallback() {
			var focused = document.activeElement;
			var textarea = document.createElement( 'textarea' );
			textarea.value = text;
			textarea.setAttribute( 'readonly', '' );
			textarea.style.position = 'fixed';
			textarea.style.opacity = '0';
			document.body.appendChild( textarea );
			var copied = false;
			try { textarea.select(); copied = document.execCommand( 'copy' ); }
			catch ( error ) { copied = false; }
			finally {
				textarea.remove();
				if ( focused && typeof focused.focus === 'function' ) { focused.focus( { preventScroll: true } ); }
			}
			finish( copied );
		}
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( text ).then( function () { finish( true ); }, fallback );
		} else { fallback(); }
	}

	document.querySelectorAll( '[data-braicapo-copy]' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			var source = document.querySelector( button.dataset.braicapoCopy );
			copyText( source ? source.textContent : '', button );
		} );
	} );
	document.querySelectorAll( '[data-braicapo-copy-previous]' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			var pre = button.previousElementSibling;
			copyText( pre ? pre.textContent : '', button );
		} );
	} );
}() );
