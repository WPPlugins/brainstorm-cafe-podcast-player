( function () {
	'use strict';
	var root = document.querySelector( '[data-braicapo-builder]' );
	if ( ! root ) { return; }
	var strings = window.braicapo_builder_l10n || {};
	var form = root.querySelector( 'form' );
	var frame = root.querySelector( 'iframe' );
	var status = root.querySelector( '[data-braicapo-builder-status]' );
	var shortcode = root.querySelector( '[data-braicapo-builder-shortcode]' );
	var copy = root.querySelector( '[data-braicapo-builder-copy]' );
	var episode = form.elements.episode;
	var timer;
	var sequence = 0;
	var controller = null;
	var previousFeed = form.elements.feed.value;

	function visibility() {
		var single = form.elements.display.value === 'single';
		root.querySelector( '[data-braicapo-builder-episode]' ).hidden = ! single;
		episode.disabled = ! single;
		var custom = root.querySelector( '[data-braicapo-custom-colors]' ).checked;
		root.querySelector( '[data-braicapo-builder-colors]' ).hidden = ! custom;
		form.elements.accent.disabled = ! custom;
		form.elements.background.disabled = ! custom;
		if ( single && ! episode.value && episode.options.length > 1 ) { episode.selectedIndex = 1; }
	}

	function update() {
		window.clearTimeout( timer );
		visibility();
		var request = ++sequence;
		if ( controller ) { controller.abort(); }
		copy.disabled = true;
		shortcode.value = '';
		if ( ! form.checkValidity() ) { frame.removeAttribute( 'aria-busy' ); status.textContent = strings.invalid; return; }
		controller = typeof AbortController === 'function' ? new AbortController() : null;
		var thisController = controller;
		var timeout = window.setTimeout( function () {
			if ( request !== sequence ) { return; }
			++sequence;
			if ( thisController ) { thisController.abort(); }
			frame.removeAttribute( 'aria-busy' );
			status.textContent = strings.failed;
		}, 20000 );
		var body = new URLSearchParams();
		body.set( 'action', 'braicapo_builder_preview' );
		body.set( 'nonce', strings.nonce );
		new FormData( form ).forEach( function ( value, key ) { body.set( 'options[' + key + ']', value ); } );
		status.textContent = strings.loading;
		frame.setAttribute( 'aria-busy', 'true' );
		fetch( strings.url, { method: 'POST', credentials: 'same-origin', body: body, signal: thisController ? thisController.signal : undefined } ).then( function ( response ) {
			return response.json();
		} ).then( function ( result ) {
			if ( request !== sequence ) { return; }
			if ( ! result.success || ! result.data || typeof result.data.document !== 'string' ) { throw new Error( result.data && result.data.message || strings.failed ); }
			var selected = episode.value;
			episode.textContent = '';
			episode.add( new Option( strings.chooseEpisode, '' ) );
			result.data.episodes.forEach( function ( item ) { episode.add( new Option( item.title, item.id ) ); } );
			episode.value = selected;
			if ( form.elements.display.value === 'single' && ! episode.value && episode.options.length > 1 ) {
				episode.selectedIndex = 1;
				update();
				return;
			}
			frame.srcdoc = result.data.document;
			shortcode.value = result.data.shortcode;
			copy.disabled = false;
			status.textContent = strings.ready;
		} ).catch( function ( error ) {
			if ( request === sequence ) { status.textContent = error.message || strings.failed; }
		} ).finally( function () {
			window.clearTimeout( timeout );
			if ( request === sequence ) { frame.removeAttribute( 'aria-busy' ); }
		} );
	}

	form.addEventListener( 'input', function () {
		if ( previousFeed !== form.elements.feed.value ) { previousFeed = form.elements.feed.value; episode.value = ''; }
		visibility();
		copy.disabled = true;
		shortcode.value = '';
		// Invalidate in-flight responses immediately, including during the debounce interval.
		++sequence;
		if ( controller ) { controller.abort(); }
		status.textContent = strings.loading;
		window.clearTimeout( timer );
		timer = window.setTimeout( update, 500 );
	} );
	form.addEventListener( 'submit', function ( event ) { event.preventDefault(); update(); } );
	copy.addEventListener( 'click', function () {
		var text = shortcode.value;
		if ( ! text || copy.disabled ) { return; }
		function fallback() {
			shortcode.focus(); shortcode.select();
			var success = false;
			try { success = document.execCommand( 'copy' ); } catch ( error ) { /* Manual selection remains available. */ }
			status.textContent = success ? strings.copied : strings.copyFailed;
			if ( success ) { copy.focus(); }
		}
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( text ).then( function () { status.textContent = strings.copied; }, fallback );
		} else { fallback(); }
	} );
	update();
}() );
