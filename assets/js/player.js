( function () {
	'use strict';

	var strings = window.braicapo_player_l10n || {};

	function sameUrl( first, second ) {
		try {
			return new URL( first, document.baseURI ).href === new URL( second, document.baseURI ).href;
		} catch ( error ) {
			return first === second;
		}
	}

	function safeHttpUrl( value ) {
		try {
			var url = new URL( value, document.baseURI );
			return 'https:' === url.protocol || 'http:' === url.protocol ? url.href : '';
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
		if ( player.dataset.braicapoInitialized ) {
			return;
		}

		player.dataset.braicapoInitialized = 'true';
		player.classList.add( 'braicapo-is-enhanced' );

		var audio = player.querySelector( '[data-braicapo-audio]' );
		var nowTitle = player.querySelector( '[data-braicapo-now-title]' );
		var nowState = player.querySelector( '.braicapo-now-playing > span' );
		var customControls = player.querySelector( '[data-braicapo-custom-controls]' );
		var mainPlay = player.querySelector( '[data-braicapo-main-play]' );
		var progress = player.querySelector( '[data-braicapo-progress]' );
		var currentTime = player.querySelector( '[data-braicapo-current-time]' );
		var durationTime = player.querySelector( '[data-braicapo-duration]' );
		var muteButton = player.querySelector( '[data-braicapo-mute]' );
		var volumeSlider = player.querySelector( '[data-braicapo-volume]' );
		var speedControl = player.querySelector( '[data-braicapo-speed]' );
		var playButtons = Array.prototype.slice.call( player.querySelectorAll( '[data-braicapo-play]' ) );
		var chapterResources = Array.prototype.slice.call( player.querySelectorAll( '[data-braicapo-chapters]' ) );
		var currentButton = null;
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
			var isPlaying = audio && ! audio.paused && ! audio.ended;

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
			if ( ! audio ) {
				return;
			}

			if ( audio.ended ) {
				audio.currentTime = 0;
			}
			player.classList.add( 'braicapo-player-has-played' );
			player.classList.remove( 'braicapo-sticky-dismissed' );
			if ( nowState ) {
				nowState.textContent = strings.nowPlaying || 'Now playing:';
			}

			var playPromise = audio.play();
			if ( playPromise && typeof playPromise.catch === 'function' ) {
				playPromise.catch( function () {
					updateButtons();
				} );
			}
		}

		function activateEpisode( button ) {
			if ( ! audio || ! button ) {
				return false;
			}

			var source = button.dataset.audioUrl || '';
			var title = button.dataset.episodeTitle || '';
			if ( ! source ) {
				return false;
			}

			if ( ! sameUrl( audio.currentSrc || audio.src, source ) ) {
				audio.src = source;
				audio.load();
				updateProgress();
			}

			currentButton = button;
			if ( nowTitle ) {
				nowTitle.textContent = title;
			}
			if ( nowState ) {
				nowState.textContent = strings.nowPlaying || 'Now playing:';
			}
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
				var chaptersUrl = safeHttpUrl( resource.dataset.chaptersUrl || '' );
				if ( ! chaptersUrl || 'function' !== typeof window.fetch ) {
					status.textContent = strings.chaptersError || 'Chapters could not be loaded. You can still open the chapter file.';
					return;
				}

				loadButton.disabled = true;
				status.textContent = strings.chaptersLoading || 'Loading chapters…';

				window.fetch( chaptersUrl, {
					credentials: 'omit',
					referrerPolicy: 'no-referrer'
				} ).then( function ( response ) {
					if ( ! response.ok ) {
						throw new Error( 'Chapter request failed.' );
					}
					return response.json();
				} ).then( function ( data ) {
					var chapters = data && Array.isArray( data.chapters ) ? data.chapters.filter( function ( chapter ) {
						return chapter && false !== chapter.toc && Number.isFinite( Number( chapter.startTime ) );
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

							var seekAndPlay = function () {
								var targetTime = Number.isFinite( audio.duration ) && 0 < audio.duration ? Math.min( startTime, audio.duration ) : startTime;
								try {
									audio.currentTime = targetTime;
								} catch ( error ) {
									return;
								}
								updateProgress();
								playAudio();
							};
							if ( 1 <= audio.readyState ) {
								seekAndPlay();
							} else {
								audio.addEventListener( 'loadedmetadata', seekAndPlay, { once: true } );
							}
						} );

						item.appendChild( jumpButton );
						list.appendChild( item );
					} );

					list.hidden = false;
					loadButton.hidden = true;
					status.textContent = strings.chaptersReady || 'Chapters ready.';
				} ).catch( function () {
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

		if ( progress ) {
			progress.addEventListener( 'input', function () {
				if ( audio && Number.isFinite( audio.duration ) ) {
					audio.currentTime = parseFloat( progress.value ) || 0;
					updateProgress();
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
				document.querySelectorAll( '[data-braicapo-audio]' ).forEach( function ( otherAudio ) {
					if ( otherAudio !== audio && ! otherAudio.paused ) {
						otherAudio.pause();
					}
				} );
				updateButtons();
			} );
			audio.addEventListener( 'pause', updateButtons );
			audio.addEventListener( 'ended', function () {
				updateButtons();
				updateProgress();
			} );
			audio.addEventListener( 'timeupdate', updateProgress );
			audio.addEventListener( 'loadedmetadata', updateProgress );
			audio.addEventListener( 'durationchange', updateProgress );
			audio.addEventListener( 'emptied', updateProgress );
			audio.addEventListener( 'volumechange', updateVolume );
		}
		updateButtons();
		updateProgress();
		updateVolume();

		var dismissSticky = player.querySelector( '[data-braicapo-dismiss-sticky]' );
		if ( dismissSticky ) {
			dismissSticky.addEventListener( 'click', function () {
				player.classList.add( 'braicapo-sticky-dismissed' );
			} );
		}

		var episodes = Array.prototype.slice.call( player.querySelectorAll( '[data-braicapo-episode]' ) );
		var search = player.querySelector( 'input[data-braicapo-search]' );
		var season = player.querySelector( 'select[data-braicapo-season]' );
		var loadMore = player.querySelector( '[data-braicapo-load-more]' );
		var noResults = player.querySelector( '[data-braicapo-no-results]' );
		var perPage = parseInt( player.dataset.perPage || '20', 10 );
		var visibleLimit = isNaN( perPage ) ? 20 : Math.max( 1, perPage );

		function applyFilters( resetLimit ) {
			if ( resetLimit ) {
				visibleLimit = isNaN( perPage ) ? 20 : Math.max( 1, perPage );
			}

			var query = search ? search.value.trim().toLocaleLowerCase() : '';
			var selectedSeason = season ? season.value : '';
			var matched = episodes.filter( function ( episode ) {
				var searchable = ( episode.dataset.braicapoSearch || '' ).toLocaleLowerCase();
				var episodeSeason = episode.dataset.braicapoSeason || '';
				return ( ! query || searchable.indexOf( query ) !== -1 ) && ( ! selectedSeason || episodeSeason === selectedSeason );
			} );

			episodes.forEach( function ( episode ) {
				episode.hidden = true;
			} );
			matched.slice( 0, visibleLimit ).forEach( function ( episode ) {
				episode.hidden = false;
			} );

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
					firstNew.scrollIntoView( { behavior: 'smooth', block: 'nearest' } );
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

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			initAll( document );
		} );
	} else {
		initAll( document );
	}
}() );
