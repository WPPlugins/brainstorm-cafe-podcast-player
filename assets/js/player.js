( function () {
	'use strict';

	var strings = window.braicapo_player_l10n || {};
	var progressKey = 'braicapo_resume_v1';
	var progressOwners = new Map();
	var maxProgressAge = 30 * 24 * 60 * 60 * 1000;

	function readProgress() {
		try {
			var raw = window.localStorage.getItem( progressKey ) || '{}';
			if ( raw.length > 65536 ) { return {}; }
			var data = JSON.parse( raw );
			var clean = {};
			if ( ! data || Array.isArray( data ) || typeof data !== 'object' ) { return clean; }
			Object.keys( data ).sort( function ( a, b ) { return ( data[b] && data[b].updated || 0 ) - ( data[a] && data[a].updated || 0 ); } ).forEach( function ( key ) {
				var entry = data[key];
				if ( Object.keys( clean ).length < 100 && /^[a-f0-9]{32}:[a-f0-9]{12}$/.test( key ) && entry && Number.isFinite( entry.time ) && entry.time >= 5 && Number.isFinite( entry.updated ) && entry.updated <= Date.now() && Date.now() - entry.updated < maxProgressAge ) {
					clean[key] = { time: entry.time, updated: entry.updated };
				}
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
			if ( progressOwners.get( key ) !== player ) { return; }
			if ( ! /^[a-f0-9]{32}:[a-f0-9]{12}$/.test( key ) ) { return; }
			var data = readProgress();
			if ( audio.ended || audio.currentTime < 5 || ( Number.isFinite( audio.duration ) && audio.currentTime >= audio.duration - 5 ) ) {
				delete data[key];
			} else if ( Number.isFinite( audio.currentTime ) ) {
				data[key] = { time: audio.currentTime, updated: Date.now() };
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

		function updateVolume() {
			if ( ! audio ) {
				return;
			}

			var muted = audio.muted || audio.volume === 0;
			var displayedVolume = muted ? 0 : audio.volume;
			if ( volumeSlider ) {
				volumeSlider.value = String( displayedVolume );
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
			if ( audio.error ) { audio.load(); }
			if ( audio.ended ) { seekTo( 0 ); }
			var previousOwner = progressOwners.get( episodeKey() );
			if ( resumeEnabled && ! progressSuppressed && ! manualSeekPending && ( ! resumeAttempted.has( episodeKey() ) || ( previousOwner && previousOwner !== player ) ) ) {
				resumeAttempted.add( episodeKey() );
				var entry = readProgress()[episodeKey()];
				if ( entry && ! pendingSeek ) { pendingSeek = { time: entry.time, button: currentButton, resume: true }; }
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
			if ( ! sameUrl( audio.src, source ) ) {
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
				var timeout;
				var timeoutPromise = new Promise( function ( resolve, reject ) {
					timeout = window.setTimeout( function () {
						if ( controller ) { controller.abort(); }
						reject( new Error( 'Chapter request timed out.' ) );
					}, 15000 );
				} );
				var request = window.fetch( chaptersUrl, {
					credentials: 'omit',
					referrerPolicy: 'no-referrer',
					signal: controller ? controller.signal : undefined
				} ).then( function ( response ) {
					if ( ! response.ok || ( response.url && ! safeHttpUrl( response.url, true ) ) ) {
						throw new Error( 'Chapter request failed.' );
					}
					var maxBytes = 1024 * 1024;
					if ( Number( response.headers.get( 'content-length' ) ) > maxBytes ) { throw new Error( 'Chapter file is too large.' ); }
					if ( response.body && response.body.getReader && typeof TextDecoder === 'function' ) {
						var reader = response.body.getReader();
						var decoder = new TextDecoder();
						var size = 0;
						var text = '';
						function readChunk() {
							return reader.read().then( function ( chunk ) {
								if ( chunk.done ) { return JSON.parse( text + decoder.decode() ); }
								size += chunk.value.byteLength;
								if ( size > maxBytes ) { reader.cancel(); throw new Error( 'Chapter file is too large.' ); }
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
						title.textContent = String( chapter.title || ( ( strings.chapterUntitled || 'Untitled chapter' ) + ' ' + ( index + 1 ) ) );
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
					if ( controller ) { controller.abort(); }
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
				if ( resumeEnabled ) { progressOwners.set( episodeKey(), player ); }
				clearPlaybackError();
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
			audio.addEventListener( 'error', function () { pendingSeek = null; showPlaybackError(); } );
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

		applyFilters( true );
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
