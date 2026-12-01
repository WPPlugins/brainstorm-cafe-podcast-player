( function () {
	'use strict';

	var strings = window.braicapo_player_l10n || {};
	var progressKey = 'braicapo_resume_v1';
	var progressOwners = new Map();
	var mediaOwner = null;
	var mediaSession = null;
	var handledHash = null;
	try { mediaSession = navigator.mediaSession || null; } catch ( error ) { /* Optional browser capability. */ }
	var mediaActions = [ 'play', 'pause', 'stop', 'seekbackward', 'seekforward', 'seekto' ];
	function releaseMedia() {
		if ( ! mediaSession || ! mediaOwner ) { return; }
		mediaOwner = null;
		try { mediaSession.metadata = null; mediaSession.playbackState = 'none'; } catch ( error ) { /* Optional metadata. */ }
		mediaActions.forEach( function ( action ) { try { mediaSession.setActionHandler( action, null ); } catch ( error ) { /* Unsupported action. */ } } );
		try { if ( mediaSession.setPositionState ) { mediaSession.setPositionState(); } } catch ( error ) { /* Optional position. */ }
	}
	window.addEventListener( 'hashchange', function () {
		handledHash = null;
		document.querySelectorAll( '[data-braicapo-player]' ).forEach( function ( player ) { player.dispatchEvent( new Event( 'braicapo:shared-link' ) ); } );
	} );
	var maxProgressAge = 30 * 24 * 60 * 60 * 1000;

	function readProgress() {
		try {
			var raw = window.localStorage.getItem( progressKey ) || '{}';
			if ( raw.length > 65536 ) { return {}; }
			var data = JSON.parse( raw );
			var clean = {};
			if ( ! data || Array.isArray( data ) || typeof data !== 'object' ) { return clean; }
			var now = Date.now();
			// Validate before sorting: malformed JSON values must never be coerced as numbers.
			Object.keys( data ).filter( function ( key ) {
				var entry = data[key];
				return /^[a-f0-9]{32}:[a-f0-9]{12}$/.test( key ) && entry && Number.isFinite( entry.time ) && entry.time >= 5 && Number.isFinite( entry.updated ) && entry.updated <= now && now - entry.updated < maxProgressAge;
			} ).sort( function ( a, b ) { return data[b].updated - data[a].updated; } ).slice( 0, 100 ).forEach( function ( key ) {
				clean[key] = { time: data[key].time, updated: data[key].updated };
			} );
			return clean;
		} catch ( error ) { return {}; }
	}

	function writeProgress( data ) {
		try {
			var keys = Object.keys( data ).sort( function ( a, b ) { return data[b].updated - data[a].updated; } );
			keys.slice( 100 ).forEach( function ( key ) { delete data[key]; } );
			if ( Object.keys( data ).length ) { window.localStorage.setItem( progressKey, JSON.stringify( data ) ); }
			else { window.localStorage.removeItem( progressKey ); }
			return true;
		} catch ( error ) { return false; /* Playback must work when storage is blocked or full. */ }
	}

	function normalizeSearch( value ) {
		var text = value.toLocaleLowerCase();
		return typeof text.normalize === 'function' ? text.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ) : text;
	}

	function sameUrl( first, second ) {
		try {
			return new URL( first, document.baseURI ).href === new URL( second, document.baseURI ).href;
		} catch ( error ) {
			return first === second;
		}
	}

	function safeHttpUrl( value, httpsOnly ) {
		try {
			var url = new URL( value );
			var allowed = 'https:' === url.protocol || ( ! httpsOnly && 'http:' === url.protocol );
			return allowed && ! url.username && ! url.password ? url.href : '';
		} catch ( error ) {
			return '';
		}
	}

	function formatTime( value ) {
		var totalSeconds = Number.isFinite( value ) ? Math.max( 0, Math.floor( value ) ) : 0;
		var hours = Math.floor( totalSeconds / 3600 );
		var minutes = Math.floor( ( totalSeconds % 3600 ) / 60 );
		var seconds = totalSeconds % 60;

		if ( hours ) {
			return hours + ':' + String( minutes ).padStart( 2, '0' ) + ':' + String( seconds ).padStart( 2, '0' );
		}

		return minutes + ':' + String( seconds ).padStart( 2, '0' );
	}

	function initPlayer( player ) {
		if ( player.dataset.braicapoInitialized || player.closest( '.braicapo-podcast-description, .braicapo-episode-description' ) ) {
			return;
		}

		player.dataset.braicapoInitialized = 'true';
		player.classList.add( 'braicapo-is-enhanced' );

		function playerNodes( selector ) {
			return Array.prototype.filter.call( player.querySelectorAll( selector ), function ( node ) {
				return node.closest( '[data-braicapo-player]' ) === player && ! node.closest( '.braicapo-podcast-description, .braicapo-episode-description' );
			} );
		}
		function playerNode( selector ) { return playerNodes( selector )[0] || null; }

		// Keep publisher tables readable and keyboard-scrollable in narrow layouts.
		player.querySelectorAll( '.braicapo-podcast-description table, .braicapo-episode-description table' ).forEach( function ( table ) {
			if ( table.closest( '[data-braicapo-player]' ) !== player ) { return; }
			var scroll = document.createElement( 'div' );
			scroll.className = 'braicapo-table-scroll';
			scroll.tabIndex = 0;
			scroll.setAttribute( 'role', 'region' );
			scroll.setAttribute( 'aria-label', strings.scrollableTable || 'Scrollable show notes table' );
			table.parentNode.insertBefore( scroll, table );
			scroll.appendChild( table );
		} );

		var audio = playerNode( 'audio[data-braicapo-audio]' );
		var nowTitle = playerNode( '[data-braicapo-now-title]' );
		var nowState = playerNode( '.braicapo-now-playing > span' );
		var customControls = playerNode( '[data-braicapo-custom-controls]' );
		var mainPlay = playerNode( '[data-braicapo-main-play]' );
		var progress = playerNode( '[data-braicapo-progress]' );
		var currentTime = playerNode( '[data-braicapo-current-time]' );
		var durationTime = playerNode( '[data-braicapo-duration]' );
		var muteButton = playerNode( '[data-braicapo-mute]' );
		var volumeSlider = playerNode( '[data-braicapo-volume]' );
		var speedControl = playerNode( '[data-braicapo-speed]' );
		var playButtons = Array.prototype.slice.call( playerNodes( 'button.braicapo-play-button[data-braicapo-play]' ) );
		var chapterResources = Array.prototype.slice.call( playerNodes( 'details.braicapo-chapters-resource[data-braicapo-chapters]' ) );
		var currentButton = null;
		var skipButtons = Array.prototype.slice.call( playerNodes( '[data-braicapo-skip]' ) );
		var feedback = playerNode( '[data-braicapo-feedback]' );
		var playbackStatus = playerNode( '[data-braicapo-playback-status]' );
		var openAudio = playerNode( '[data-braicapo-open-audio]' );
		var resumeEnabled = player.dataset.braicapoResume === 'true';
		var feedId = player.dataset.braicapoFeedId || '';
		var resumeAttempted = new Set();
		var pendingSeek = null;
		var playAttempt = 0;
		var lastSave = 0;
		var hasPlaybackError = false;
		var didPlay = false;
		var progressSuppressed = false;
		var manualSeekPending = false;
		var clearProgress = playerNode( '[data-braicapo-clear-progress]' );
		var resumeNote = playerNode( '[data-braicapo-resume-note]' );
		if ( resumeNote && resumeEnabled ) { resumeNote.hidden = false; }

		// A narrow block column needs the same treatment as a small viewport.
		// Avoid CSS containment here because it would trap the fixed sticky bar.
		function updateLayout() {
			player.classList.toggle( 'braicapo-is-narrow', player.clientWidth < 620 );
			if ( customControls ) {
				customControls.classList.toggle( 'braicapo-controls-narrow', customControls.clientWidth < 520 );
			}
		}
		updateLayout();
		if ( typeof ResizeObserver === 'function' ) {
			var layoutObserver = new ResizeObserver( updateLayout );
			layoutObserver.observe( player );
			if ( customControls ) { layoutObserver.observe( customControls ); }
		} else {
			window.addEventListener( 'resize', updateLayout );
		}

		function episodeKey() {
			return currentButton ? feedId + ':' + currentButton.dataset.braicapoEpisodeId : '';
		}

		function saveProgress() {
			if ( ! resumeEnabled || ! audio || ! currentButton || ! didPlay || progressSuppressed || pendingSeek || audio.readyState < 1 ) { return; }
			var key = episodeKey();
			var owner = progressOwners.get( key );
			if ( ! owner || owner.player !== player ) { return; }
			if ( ! /^[a-f0-9]{32}:[a-f0-9]{12}$/.test( key ) ) { return; }
			var data = readProgress();
			if ( audio.ended || audio.currentTime < 5 || ( Number.isFinite( audio.duration ) && audio.currentTime >= audio.duration - 5 ) ) {
				delete data[key];
				owner.reset = true;
			} else if ( Number.isFinite( audio.currentTime ) ) {
				data[key] = { time: audio.currentTime, updated: Date.now() };
				owner.reset = false;
			}
			writeProgress( data );
			lastSave = Date.now();
		}

		function showPlaybackError() {
			hasPlaybackError = true;
			if ( feedback && playbackStatus ) {
				feedback.hidden = false;
				playbackStatus.textContent = strings.playbackError || 'Audio could not be played. Try again or open the audio file.';
			}
			updateButtons();
		}

		function clearPlaybackError() {
			hasPlaybackError = false;
			if ( feedback ) { feedback.hidden = true; }
			if ( playbackStatus ) { playbackStatus.textContent = ''; }
		}

		function seekTo( value ) {
			if ( ! audio || audio.readyState < 1 || ! Number.isFinite( value ) ) { return false; }
			var target = Math.max( 0, value );
			if ( Number.isFinite( audio.duration ) ) { target = Math.min( target, audio.duration ); }
			try { audio.currentTime = target; } catch ( error ) { return false; }
			updateProgress();
			return true;
		}

		function applyPendingSeek() {
			if ( ! pendingSeek || pendingSeek.button !== currentButton || ! audio || audio.readyState < 1 ) { return; }
			var target = pendingSeek.time;
			if ( pendingSeek.resume && Number.isFinite( audio.duration ) && target >= audio.duration - 5 ) { target = 0; }
			if ( seekTo( target ) ) { pendingSeek = null; }
		}

		player.addEventListener( 'braicapo:clear-progress', function () {
			progressSuppressed = true;
			if ( pendingSeek && pendingSeek.resume ) { pendingSeek = null; }
		} );
		if ( clearProgress ) {
			clearProgress.addEventListener( 'click', function () {
				if ( ! resumeEnabled ) { return; }
				var data = readProgress();
				Object.keys( data ).forEach( function ( key ) { if ( key.indexOf( feedId + ':' ) === 0 ) { delete data[key]; } } );
				var cleared = writeProgress( data );
				// Clear pending restores in every embed of this podcast as well.
				document.querySelectorAll( '[data-braicapo-player]' ).forEach( function ( otherPlayer ) {
					if ( otherPlayer.dataset.braicapoFeedId === feedId ) { otherPlayer.dispatchEvent( new Event( 'braicapo:clear-progress' ) ); }
				} );
				var status = playerNode( '[data-braicapo-resume-status]' );
				if ( status ) { status.textContent = cleared ? ( strings.resumeCleared || 'Saved progress for this podcast was cleared.' ) : ( strings.resumeClearFailed || 'Saved progress could not be cleared. Clear this website’s browser data instead.' ); }
			} );
		}
		var lastVolume = audio && audio.volume ? audio.volume : 1;

		if ( audio && customControls ) {
			audio.removeAttribute( 'controls' );
			audio.setAttribute( 'aria-hidden', 'true' );
			audio.setAttribute( 'tabindex', '-1' );
		}

		if ( audio ) {
			currentButton = playButtons.find( function ( button ) {
				return sameUrl( audio.currentSrc || audio.src, button.dataset.audioUrl || '' );
			} ) || null;
		}

		function updateButtons() {
			updateMedia();
			var isPlaying = audio && ! audio.paused && ! audio.ended && ! hasPlaybackError;
			if ( nowState ) {
				nowState.textContent = isPlaying ? ( strings.nowPlaying || 'Now playing:' ) : ( audio && audio.ended ? ( strings.finished || 'Finished' ) : ( didPlay ? ( strings.paused || 'Paused' ) : ( strings.ready || 'Ready to play' ) ) );
			}

			playButtons.forEach( function ( button ) {
				var active = button === currentButton;
				var buttonPlaying = active && isPlaying;
				var label = button.querySelector( '[data-braicapo-play-label]' );

				button.classList.toggle( 'is-active', active );
				button.classList.toggle( 'is-playing', buttonPlaying );
				button.setAttribute( 'aria-pressed', buttonPlaying ? 'true' : 'false' );
				if ( label ) {
					label.textContent = buttonPlaying ? ( strings.pause || 'Pause episode' ) : ( strings.play || 'Play episode' );
				}
			} );

			if ( mainPlay ) {
				mainPlay.classList.toggle( 'is-playing', isPlaying );
				mainPlay.setAttribute( 'aria-pressed', isPlaying ? 'true' : 'false' );
				mainPlay.setAttribute( 'aria-label', isPlaying ? ( strings.pauseCurrent || 'Pause current episode' ) : ( strings.playCurrent || 'Play current episode' ) );
			}
		}

		function updateProgress() {
			updateMedia();
			if ( ! audio ) {
				return;
			}

			var duration = Number.isFinite( audio.duration ) && audio.duration > 0 ? audio.duration : 0;
			var elapsed = Number.isFinite( audio.currentTime ) ? Math.max( 0, audio.currentTime ) : 0;
			var percent = duration ? Math.min( 100, ( elapsed / duration ) * 100 ) : 0;

			skipButtons.forEach( function ( button ) { button.disabled = ! duration; } );
			if ( progress ) {
				progress.max = duration ? String( duration ) : '0';
				progress.value = String( duration ? Math.min( elapsed, duration ) : 0 );
				progress.disabled = ! duration;
				progress.style.setProperty( '--braicapo-progress-position', percent + '%' );
				progress.setAttribute( 'aria-valuetext', formatTime( elapsed ) + ( duration ? ' / ' + formatTime( duration ) : '' ) );
			}
			if ( currentTime ) {
				currentTime.textContent = formatTime( elapsed );
			}
			if ( durationTime ) {
				durationTime.textContent = duration ? formatTime( duration ) : '–:––';
			}
		}

		function updateMedia() {
			if ( ! mediaSession || mediaOwner !== player || ! audio ) { return; }
			try { mediaSession.playbackState = audio.ended ? 'none' : ( audio.paused ? 'paused' : 'playing' ); } catch ( error ) { /* Optional state. */ }
			if ( ! mediaSession.setPositionState ) { return; }
			try {
				if ( Number.isFinite( audio.duration ) && audio.duration > 0 && Number.isFinite( audio.currentTime ) && audio.playbackRate > 0 ) {
					mediaSession.setPositionState( { duration: audio.duration, playbackRate: audio.playbackRate, position: Math.max( 0, Math.min( audio.currentTime, audio.duration ) ) } );
				} else { mediaSession.setPositionState(); }
			} catch ( error ) { /* Invalid or unsupported platform position must not interrupt playback. */ }
		}

		function deviceSeek( time ) {
			if ( ! audio || ! Number.isFinite( time ) ) { return; }
			pendingSeek = null;
			if ( seekTo( time ) ) { manualSeekPending = audio.paused; resumeAttempted.add( episodeKey() ); saveProgress(); }
			updateMedia();
		}

		function claimMedia() {
			if ( ! mediaSession ) { return; }
			if ( player.dataset.braicapoMediaControls !== 'true' ) { releaseMedia(); return; }
			mediaOwner = player;
			try {
				if ( typeof window.MediaMetadata === 'function' ) {
					var cover = safeHttpUrl( currentButton.dataset.braicapoEpisodeImage || player.dataset.braicapoPodcastImage || '', false );
					mediaSession.metadata = new window.MediaMetadata( { title: currentButton.dataset.episodeTitle || '', artist: player.dataset.braicapoPodcastTitle || '', album: player.dataset.braicapoPodcastTitle || '', artwork: cover ? [ { src: cover } ] : [] } );
				}
			} catch ( error ) { /* Metadata support varies by browser. */ }
			var handlers = {
				play: playAudio,
				pause: function () { audio.pause(); },
				stop: function () { audio.pause(); deviceSeek( 0 ); },
				seekbackward: function ( details ) { var offset = details && Number.isFinite( details.seekOffset ) && details.seekOffset > 0 ? details.seekOffset : 15; deviceSeek( audio.currentTime - offset ); },
				seekforward: function ( details ) { var offset = details && Number.isFinite( details.seekOffset ) && details.seekOffset > 0 ? details.seekOffset : 30; deviceSeek( audio.currentTime + offset ); },
				seekto: function ( details ) { if ( details ) { deviceSeek( details.seekTime ); } }
			};
			mediaActions.forEach( function ( action ) {
				try { mediaSession.setActionHandler( action, function ( details ) { if ( mediaOwner === player ) { handlers[action]( details ); } } ); } catch ( error ) { /* Unsupported action. */ }
			} );
			updateMedia();
		}

		function updateVolume() {
			if ( ! audio ) {
				return;
			}

			var muted = audio.muted || audio.volume === 0;
			var displayedVolume = muted ? 0 : audio.volume;
			if ( volumeSlider ) {
				volumeSlider.value = String( displayedVolume );
				volumeSlider.setAttribute( 'aria-valuetext', Math.round( displayedVolume * 100 ) + '%' );
				volumeSlider.style.setProperty( '--braicapo-volume-position', ( displayedVolume * 100 ) + '%' );
			}
			if ( muteButton ) {
				muteButton.classList.toggle( 'is-muted', muted );
				muteButton.setAttribute( 'aria-pressed', muted ? 'true' : 'false' );
				muteButton.setAttribute( 'aria-label', muted ? ( strings.unmute || 'Unmute audio' ) : ( strings.mute || 'Mute audio' ) );
			}
		}

		function playAudio() {
			if ( ! audio || ! currentButton || ! safeHttpUrl( currentButton.dataset.audioUrl, false ) ) { return; }
			// Save the active embed before a duplicate takes over its saved position.
			document.querySelectorAll( '[data-braicapo-player]' ).forEach( function ( otherPlayer ) {
				var otherAudio = otherPlayer.querySelector( 'audio[data-braicapo-audio]' );
				if ( otherPlayer !== player && otherAudio && ! otherAudio.paused ) {
					otherPlayer.dispatchEvent( new Event( 'braicapo:save-progress' ) );
					otherAudio.pause();
				}
			} );
			clearPlaybackError();
			var attempt = ++playAttempt;
			var button = currentButton;
			if ( audio.ended ) { seekTo( 0 ); }
			var previousOwner = progressOwners.get( episodeKey() );
			if ( resumeEnabled && ! progressSuppressed && ! manualSeekPending && ( ! resumeAttempted.has( episodeKey() ) || ( previousOwner && previousOwner.player !== player ) ) ) {
				resumeAttempted.add( episodeKey() );
				var entry = readProgress()[episodeKey()];
				if ( ! pendingSeek ) {
					if ( previousOwner && previousOwner.player !== player && previousOwner.reset ) {
						pendingSeek = { time: 0, button: currentButton, resume: true };
					} else if ( entry ) { pendingSeek = { time: entry.time, button: currentButton, resume: true }; }
				}
			}
			if ( audio.error ) {
				// Reloading clears currentTime; restore it unless a chapter or shared resume takes priority.
				if ( ! pendingSeek && Number.isFinite( audio.currentTime ) && audio.currentTime > 0 ) {
					pendingSeek = { time: audio.currentTime, button: currentButton, resume: false };
				}
				audio.load();
			}
			applyPendingSeek();
			var playPromise;
			try { playPromise = audio.play(); } catch ( error ) { showPlaybackError(); return; }
			if ( playPromise && typeof playPromise.catch === 'function' ) {
				playPromise.catch( function ( error ) {
					if ( attempt === playAttempt && button === currentButton && ( ! error || error.name !== 'AbortError' ) ) { showPlaybackError(); }
				} );
			}
		}

		function activateEpisode( button ) {
			if ( ! audio || ! button || ! button.dataset.audioUrl ) { return false; }
			var source = safeHttpUrl( button.dataset.audioUrl, false );
			if ( ! source ) { return false; }
			var changedEpisode = button !== currentButton;
			if ( changedEpisode ) {
				saveProgress();
				pendingSeek = null;
				manualSeekPending = false;
				++playAttempt;
				didPlay = false;
			}
			currentButton = button;
			if ( changedEpisode ) { resumeAttempted.delete( episodeKey() ); }
			clearPlaybackError();
			if ( changedEpisode || ! sameUrl( audio.src, source ) ) {
				audio.src = source;
				audio.load();
				if ( speedControl ) { audio.playbackRate = parseFloat( speedControl.value ) || 1; }
				updateProgress();
			}
			if ( nowTitle ) { nowTitle.textContent = button.dataset.episodeTitle || ''; }
			if ( openAudio ) { openAudio.href = source; }
			updateButtons();
			return true;
		}

		playButtons.forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				if ( ! audio ) {
					return;
				}

				if ( currentButton === button && ! audio.paused ) {
					audio.pause();
					return;
				}

				if ( activateEpisode( button ) ) {
					playAudio();
				}
			} );
		} );

		chapterResources.forEach( function ( resource ) {
			var loadButton = resource.querySelector( '[data-braicapo-load-chapters]' );
			var status = resource.querySelector( '[data-braicapo-chapters-status]' );
			var list = resource.querySelector( '[data-braicapo-chapter-list]' );

			if ( ! loadButton || ! status || ! list ) {
				return;
			}

			loadButton.addEventListener( 'click', function () {
				var chaptersUrl = safeHttpUrl( resource.dataset.chaptersUrl || '', true );
				if ( ! chaptersUrl || 'function' !== typeof window.fetch ) {
					status.textContent = strings.chaptersError || 'Chapters could not be loaded. You can still open the chapter file.';
					return;
				}

				var hadFocus = document.activeElement === loadButton;
				loadButton.disabled = true;
				status.textContent = strings.chaptersLoading || 'Loading chapters…';

				var controller = typeof AbortController === 'function' ? new AbortController() : null;
				var reader = null;
				var responseBody = null;
				var cancelled = false;
				function cancelStream( stream ) {
					if ( ! stream || typeof stream.cancel !== 'function' ) { return; }
					try {
						var cancellation = stream.cancel();
						if ( cancellation && typeof cancellation.catch === 'function' ) { cancellation.catch( function () {} ); }
					} catch ( error ) { /* A failed cancellation must not hide the recovery controls. */ }
				}
				function cancelRequest() {
					if ( cancelled ) { return; }
					cancelled = true;
					if ( controller ) { controller.abort(); }
					cancelStream( reader || responseBody );
				}
				var timeout;
				var timeoutPromise = new Promise( function ( resolve, reject ) {
					timeout = window.setTimeout( function () {
						cancelRequest();
						reject( new Error( 'Chapter request timed out.' ) );
					}, 15000 );
				} );
				var request = window.fetch( chaptersUrl, {
					credentials: 'omit',
					referrerPolicy: 'no-referrer',
					signal: controller ? controller.signal : undefined
				} ).then( function ( response ) {
					responseBody = response.body;
					if ( cancelled ) { cancelStream( responseBody ); throw new Error( 'Chapter request timed out.' ); }
					if ( ! response.ok || ( response.url && ! safeHttpUrl( response.url, true ) ) ) {
						throw new Error( 'Chapter request failed.' );
					}
					var maxBytes = 1024 * 1024;
					if ( Number( response.headers.get( 'content-length' ) ) > maxBytes ) { throw new Error( 'Chapter file is too large.' ); }
					if ( response.body && response.body.getReader && typeof TextDecoder === 'function' ) {
						reader = response.body.getReader();
						var decoder = new TextDecoder();
						var size = 0;
						var text = '';
						function readChunk() {
							return reader.read().then( function ( chunk ) {
								if ( cancelled ) { throw new Error( 'Chapter request cancelled.' ); }
								if ( chunk.done ) { return JSON.parse( text + decoder.decode() ); }
								size += chunk.value.byteLength;
								if ( size > maxBytes ) { throw new Error( 'Chapter file is too large.' ); }
								text += decoder.decode( chunk.value, { stream: true } );
								return readChunk();
							} );
						}
						return readChunk();
					}
					return response.text().then( function ( text ) {
						if ( new Blob( [ text ] ).size > maxBytes ) { throw new Error( 'Chapter file is too large.' ); }
						return JSON.parse( text );
					} );
				} );
				Promise.race( [ request, timeoutPromise ] ).then( function ( data ) {
					window.clearTimeout( timeout );
					var chapters = data && Array.isArray( data.chapters ) ? data.chapters.filter( function ( chapter ) {
						return chapter && false !== chapter.toc && ( typeof chapter.startTime === 'number' || ( typeof chapter.startTime === 'string' && chapter.startTime.trim() !== '' ) ) && Number.isFinite( Number( chapter.startTime ) ) && Number( chapter.startTime ) >= 0;
					} ).sort( function ( first, second ) {
						return Number( first.startTime ) - Number( second.startTime );
					} ).slice( 0, 250 ) : [];

					if ( ! chapters.length ) {
						throw new Error( 'No visible chapters found.' );
					}

					list.textContent = '';
					chapters.forEach( function ( chapter, index ) {
						var startTime = Math.max( 0, Number( chapter.startTime ) );
						var item = document.createElement( 'li' );
						var jumpButton = document.createElement( 'button' );
						var time = document.createElement( 'span' );
						var title = document.createElement( 'span' );

						jumpButton.type = 'button';
						jumpButton.className = 'braicapo-chapter-button';
						time.className = 'braicapo-chapter-time';
						time.textContent = formatTime( startTime );
						title.className = 'braicapo-chapter-title';
						title.textContent = typeof chapter.title === 'string' && chapter.title.trim() ? chapter.title.trim() : ( ( strings.chapterUntitled || 'Untitled chapter' ) + ' ' + ( index + 1 ) );
						jumpButton.appendChild( time );
						jumpButton.appendChild( title );
						jumpButton.addEventListener( 'click', function () {
							var episode = resource.closest( '[data-braicapo-episode]' );
							var episodeButton = episode ? episode.querySelector( '[data-braicapo-play]' ) : null;
							if ( ! audio || ! activateEpisode( episodeButton ) ) {
								return;
							}

							pendingSeek = { time: startTime, button: episodeButton, resume: false };
							manualSeekPending = audio.paused;
							resumeAttempted.add( episodeKey() );
							applyPendingSeek();
							// Start from the user gesture, even while metadata is loading.
							playAudio();
						} );

						item.appendChild( jumpButton );
						list.appendChild( item );
					} );

					list.hidden = false;
					if ( hadFocus && ( document.activeElement === loadButton || document.activeElement === document.body ) ) {
						list.querySelector( 'button' ).focus( { preventScroll: true } );
					}
					loadButton.hidden = true;
					status.textContent = strings.chaptersReady || 'Chapters ready.';
				} ).catch( function () {
					window.clearTimeout( timeout );
					cancelRequest();
					loadButton.disabled = false;
					status.textContent = strings.chaptersError || 'Chapters could not be loaded. You can still open the chapter file.';
				} );
			} );
		} );

		if ( mainPlay ) {
			mainPlay.addEventListener( 'click', function () {
				if ( ! audio ) {
					return;
				}
				if ( audio.paused || audio.ended ) {
					playAudio();
				} else {
					audio.pause();
				}
			} );
		}

		skipButtons.forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				pendingSeek = null;
				if ( audio && seekTo( audio.currentTime + Number( button.dataset.braicapoSkip ) ) ) { manualSeekPending = audio.paused; resumeAttempted.add( episodeKey() ); saveProgress(); }
			} );
		} );

		if ( progress ) {
			progress.addEventListener( 'input', function () {
				if ( audio && Number.isFinite( audio.duration ) ) {
					pendingSeek = null;
					if ( seekTo( parseFloat( progress.value ) || 0 ) ) { manualSeekPending = audio.paused; resumeAttempted.add( episodeKey() ); }
					saveProgress();
				}
			} );
		}

		if ( volumeSlider ) {
			volumeSlider.addEventListener( 'input', function () {
				if ( ! audio ) {
					return;
				}
				var value = Math.max( 0, Math.min( 1, parseFloat( volumeSlider.value ) || 0 ) );
				audio.volume = value;
				audio.muted = 0 === value;
				if ( value > 0 ) {
					lastVolume = value;
				}
				updateVolume();
			} );
		}

		if ( muteButton ) {
			muteButton.addEventListener( 'click', function () {
				if ( ! audio ) {
					return;
				}
				if ( audio.muted || 0 === audio.volume ) {
					audio.muted = false;
					if ( 0 === audio.volume ) {
						audio.volume = lastVolume || 1;
					}
				} else {
					lastVolume = audio.volume;
					audio.muted = true;
				}
				updateVolume();
			} );
		}

		if ( speedControl ) {
			speedControl.addEventListener( 'change', function () {
				if ( audio ) {
					audio.playbackRate = parseFloat( speedControl.value ) || 1;
				}
			} );
		}

		if ( audio ) {
			audio.addEventListener( 'play', function () {
				didPlay = true;
				manualSeekPending = false;
				progressSuppressed = false;
				if ( resumeEnabled ) { progressOwners.set( episodeKey(), { player: player, reset: false } ); }
				clearPlaybackError();
				claimMedia();
				player.classList.add( 'braicapo-player-has-played' );
				player.classList.remove( 'braicapo-sticky-dismissed' );
				document.querySelectorAll( '[data-braicapo-player]' ).forEach( function ( otherPlayer ) {
					if ( otherPlayer !== player ) { otherPlayer.classList.remove( 'braicapo-player-has-played' ); }
				} );
				document.querySelectorAll( 'audio[data-braicapo-audio]' ).forEach( function ( otherAudio ) {
					if ( otherAudio !== audio && ! otherAudio.paused ) {
						otherAudio.pause();
					}
				} );
				updateLayout();
				updateButtons();
			} );
			audio.addEventListener( 'pause', function () { ++playAttempt; saveProgress(); updateButtons(); } );
			audio.addEventListener( 'ended', function () {
				saveProgress();
				updateButtons();
				updateProgress();
			} );
			audio.addEventListener( 'timeupdate', function () { updateProgress(); if ( ! audio.paused && Date.now() - lastSave >= 10000 ) { saveProgress(); } } );
			audio.addEventListener( 'loadedmetadata', function () { if ( speedControl ) { audio.playbackRate = parseFloat( speedControl.value ) || 1; } applyPendingSeek(); updateProgress(); } );
			audio.addEventListener( 'durationchange', updateProgress );
			audio.addEventListener( 'emptied', updateProgress );
			audio.addEventListener( 'volumechange', updateVolume );
			audio.addEventListener( 'ratechange', updateMedia );
			audio.addEventListener( 'error', showPlaybackError );
			audio.addEventListener( 'waiting', function () { if ( nowState && ! audio.paused ) { nowState.textContent = strings.loading || 'Loading audio…'; } } );
			audio.addEventListener( 'playing', function () { clearPlaybackError(); updateButtons(); } );
			player.addEventListener( 'braicapo:save-progress', saveProgress );
		}
		updateButtons();
		updateProgress();
		updateVolume();

		var dismissSticky = playerNode( '[data-braicapo-dismiss-sticky]' );
		if ( dismissSticky ) {
			dismissSticky.addEventListener( 'click', function () {
				player.classList.add( 'braicapo-sticky-dismissed' );
				updateLayout();
				if ( mainPlay ) { mainPlay.focus( { preventScroll: true } ); }
			} );
		}

		var sharePanel = playerNode( '[data-braicapo-share-panel]' );
		if ( sharePanel ) {
			var shareInput = sharePanel.querySelector( '[data-braicapo-share-url]' );
			var shareTime = sharePanel.querySelector( '[data-braicapo-share-time]' );
			var shareStatus = sharePanel.querySelector( '[data-braicapo-share-status]' );
			var nativeShare = sharePanel.querySelector( '[data-braicapo-native-share]' );
			var sharedButton = null;
			var sharedTitle = '';
			var sharedId = '';
			var sharedTime = 0;
			function shareUrl() {
				var url = new URL( window.location.href );
				url.username = ''; url.password = '';
				// Public links must not copy WordPress preview nonces or Customizer state.
				[ 'preview', 'preview_id', 'preview_nonce', '_wpnonce', '_wp_http_referer', 'customize_changeset_uuid', 'customize_theme', 'customize_messenger_channel', 'customize_autosaved' ].forEach( function ( key ) { url.searchParams.delete( key ); } );
				url.hash = 'braicapo=' + feedId + ':' + sharedId + ( shareTime.checked ? '&t=' + sharedTime : '' );
				shareInput.value = url.href;
				shareStatus.textContent = '';
			}
			function closeShare() { sharePanel.hidden = true; if ( sharedButton ) { sharedButton.focus( { preventScroll: true } ); } }
			playerNodes( '[data-braicapo-share]' ).forEach( function ( button ) {
				button.hidden = false;
				button.addEventListener( 'click', function () {
					sharedId = button.dataset.braicapoShare;
					var target = playButtons.find( function ( item ) { return item.dataset.braicapoShareId === sharedId || item.dataset.braicapoEpisodeId === sharedId; } );
					if ( ! target ) { return; }
					sharedButton = button;
					sharedTitle = target.dataset.episodeTitle || '';
					var position = target === currentButton && audio ? ( pendingSeek && pendingSeek.button === target ? pendingSeek.time : audio.currentTime ) : 0;
					sharedTime = Number.isFinite( position ) ? Math.max( 0, Math.min( 2147483647, Math.floor( position ) ) ) : 0;
					shareTime.checked = sharedTime > 0;
					sharePanel.querySelector( '[data-braicapo-share-time-label]' ).textContent = formatTime( sharedTime );
					sharePanel.querySelector( '[data-braicapo-share-title]' ).textContent = sharedTitle;
					sharePanel.hidden = false;
					shareUrl();
					shareInput.focus(); shareInput.select();
				} );
			} );
			shareTime.addEventListener( 'change', shareUrl );
			sharePanel.querySelector( '[data-braicapo-close-share]' ).addEventListener( 'click', closeShare );
			sharePanel.addEventListener( 'keydown', function ( event ) { if ( event.key === 'Escape' ) { event.preventDefault(); closeShare(); } } );
			sharePanel.querySelector( '[data-braicapo-copy-link]' ).addEventListener( 'click', function () {
				function fallback() {
					var focused = document.activeElement;
					shareInput.focus(); shareInput.select();
					var copied = false;
					try { copied = document.execCommand( 'copy' ); } catch ( error ) { /* Manual selection remains available. */ }
					shareStatus.textContent = copied ? ( strings.shareCopied || 'Link copied.' ) : ( strings.shareFailed || 'Copy failed. Select and copy the link below.' );
					if ( copied && focused ) { focused.focus(); }
				}
				if ( navigator.clipboard && window.isSecureContext ) {
					navigator.clipboard.writeText( shareInput.value ).then( function () { shareStatus.textContent = strings.shareCopied || 'Link copied.'; }, fallback );
				} else { fallback(); }
			} );
			if ( navigator.share ) {
				nativeShare.hidden = false;
				nativeShare.addEventListener( 'click', function () {
					try { Promise.resolve( navigator.share( { title: sharedTitle, url: shareInput.value } ) ).catch( function ( error ) { if ( ! error || error.name !== 'AbortError' ) { shareStatus.textContent = strings.shareFailed || 'Copy failed. Select and copy the link below.'; } } ); }
					catch ( error ) { shareStatus.textContent = strings.shareFailed || 'Copy failed. Select and copy the link below.'; }
				} );
			}
		}

		var episodes = Array.prototype.slice.call( playerNodes( 'article.braicapo-episode[data-braicapo-episode]' ) );
		var search = playerNode( 'input[data-braicapo-search]' );
		var season = playerNode( 'select[data-braicapo-season]' );
		var loadMore = playerNode( '[data-braicapo-load-more]' );
		var noResults = playerNode( '[data-braicapo-no-results]' );
		var perPage = Math.max( 1, Math.min( 50, parseInt( player.dataset.perPage || '20', 10 ) || 20 ) );
		var visibleLimit = perPage;
		var resultsCount = playerNode( '[data-braicapo-results-count]' );
		var searchText = episodes.map( function ( episode ) { return normalizeSearch( episode.dataset.braicapoSearch || '' ); } );

		function applyFilters( resetLimit ) {
			if ( resetLimit ) {
				visibleLimit = perPage;
			}

			var query = search ? normalizeSearch( search.value.trim() ) : '';
			var selectedSeason = season ? season.value : '';
			var matched = episodes.filter( function ( episode, index ) {
				var searchable = searchText[index];
				var episodeSeason = episode.dataset.braicapoSeason || '';
				return ( ! query || searchable.indexOf( query ) !== -1 ) && ( ! selectedSeason || episodeSeason === selectedSeason );
			} );

			episodes.forEach( function ( episode ) {
				episode.hidden = true;
			} );
			matched.slice( 0, visibleLimit ).forEach( function ( episode ) {
				episode.hidden = false;
			} );

			if ( resultsCount ) {
				resultsCount.hidden = false;
				resultsCount.textContent = ( strings.results || 'Showing %1$d of %2$d episodes' ).replace( '%1$d', String( Math.min( visibleLimit, matched.length ) ) ).replace( '%2$d', String( matched.length ) );
			}
			if ( noResults ) {
				noResults.hidden = matched.length !== 0;
			}
			if ( loadMore ) {
				loadMore.hidden = matched.length <= visibleLimit;
			}
		}

		if ( search ) {
			search.addEventListener( 'input', function () {
				applyFilters( true );
			} );
		}
		if ( season ) {
			season.addEventListener( 'change', function () {
				applyFilters( true );
			} );
		}
		if ( loadMore ) {
			loadMore.addEventListener( 'click', function () {
				visibleLimit += perPage;
				applyFilters( false );
				var firstNew = episodes.filter( function ( episode ) {
					return ! episode.hidden;
				} )[ Math.max( 0, visibleLimit - perPage ) ];
				if ( firstNew ) {
					firstNew.setAttribute( 'tabindex', '-1' );
					firstNew.focus( { preventScroll: true } );
					firstNew.scrollIntoView( { behavior: window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth', block: 'nearest' } );
				}
			} );
		}

		function applySharedLink() {
			if ( player.classList.contains( 'braicapo-is-preview' ) || ! audio || handledHash === window.location.hash || window.location.hash.length > 128 ) { return; }
			var parameters = new URLSearchParams( window.location.hash.slice( 1 ) );
			var match = /^([a-f0-9]{32}):([a-f0-9]{12})$/.exec( parameters.get( 'braicapo' ) || '' );
			if ( ! match || match[1] !== feedId ) { return; }
			var target = playButtons.find( function ( button ) { return button.dataset.braicapoShareId === match[2] || button.dataset.braicapoEpisodeId === match[2]; } );
			var linkStatus = playerNode( '[data-braicapo-link-status]' );
			if ( ! target ) {
				var elsewhere = Array.prototype.some.call( document.querySelectorAll( '[data-braicapo-player]' ), function ( other ) {
					return other !== player && other.dataset.braicapoFeedId === feedId && ! other.classList.contains( 'braicapo-is-preview' ) && !! other.querySelector( 'button[data-braicapo-play][data-braicapo-share-id="' + match[2] + '"],button[data-braicapo-play][data-braicapo-episode-id="' + match[2] + '"]' );
				} );
				if ( linkStatus && ! elsewhere ) { linkStatus.hidden = false; linkStatus.textContent = strings.linkMissing || 'This shared episode is no longer included in this player.'; }
				return;
			}
			var rawTime = parameters.get( 't' ) || '0';
			var time = /^\d{1,10}$/.test( rawTime ) && Number( rawTime ) <= 2147483647 ? Number( rawTime ) : 0;
			saveProgress();
			audio.pause();
			if ( ! activateEpisode( target ) ) { return; }
			if ( mediaOwner === player ) { releaseMedia(); }
			pendingSeek = { time: time, button: target, resume: false };
			manualSeekPending = true;
			resumeAttempted.add( episodeKey() );
			applyPendingSeek();
			if ( search ) { search.value = ''; }
			if ( season ) { season.value = ''; }
			visibleLimit = Math.max( perPage, episodes.indexOf( target.closest( '[data-braicapo-episode]' ) ) + 1 );
			applyFilters( false );
			if ( linkStatus ) { linkStatus.hidden = false; linkStatus.textContent = ( strings.linkReady || 'Shared episode selected. Press Play to listen.' ) + ' ' + formatTime( time ); }
			handledHash = window.location.hash;
		}
		player.addEventListener( 'braicapo:shared-link', applySharedLink );
		applyFilters( true );
		applySharedLink();
	}

	function initAll( root ) {
		if ( root.matches && root.matches( '[data-braicapo-player]' ) ) {
			initPlayer( root );
		}
		root.querySelectorAll( '[data-braicapo-player]' ).forEach( initPlayer );
	}

	function saveAllProgress() {
		document.querySelectorAll( '[data-braicapo-player][data-braicapo-resume="true"]' ).forEach( function ( player ) {
			player.dispatchEvent( new Event( 'braicapo:save-progress' ) );
		} );
	}
	window.addEventListener( 'pagehide', saveAllProgress );
	document.addEventListener( 'visibilitychange', function () { if ( document.hidden ) { saveAllProgress(); } } );

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			initAll( document );
		} );
	} else {
		initAll( document );
	}
}() );
