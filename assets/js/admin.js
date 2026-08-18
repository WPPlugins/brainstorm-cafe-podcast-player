( function () {
	'use strict';

	function copyText( text, button ) {
		if ( ! text ) {
			return;
		}

		function showSuccess() {
			var original = button.textContent;
			button.textContent = 'Copied';
			window.setTimeout( function () {
				button.textContent = original;
			}, 1600 );
		}

		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( text ).then( showSuccess );
			return;
		}

		var textarea = document.createElement( 'textarea' );
		textarea.value = text;
		textarea.setAttribute( 'readonly', '' );
		textarea.style.position = 'fixed';
		textarea.style.opacity = '0';
		document.body.appendChild( textarea );
		textarea.select();
		if ( document.execCommand( 'copy' ) ) {
			showSuccess();
		}
		document.body.removeChild( textarea );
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

