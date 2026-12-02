/**
 * Wemisc LMS course player.
 *
 * WordPress Interactivity API module (ships with WordPress, nothing bundled).
 * The page is rendered on the server; this adds progress, notes, search,
 * tabs, the sidebar toggle, the resume prompt and video time tracking.
 * Light / dark mode is handled by the tiny script in <head>.
 */
import * as wpi from '@wordpress/interactivity';

const { store, getContext, getElement } = wpi;
// withSyncEvent exists from WP 6.8; fall back for 6.5–6.7.
const sync = wpi.withSyncEvent || ( ( fn ) => fn );

const clock = ( s ) => `${ String( Math.floor( s / 60 ) ).padStart( 2, '0' ) }:${ String( Math.floor( s % 60 ) ).padStart( 2, '0' ) }`;
const sprintf = ( str, ...args ) => {
	let i = 0;
	return str.replace( /%(\d\$)?[sd]/g, ( m, pos ) => String( args[ pos ? parseInt( pos, 10 ) - 1 : i++ ] ) ).replace( '%%', '%' );
};

// The active video: current time and seek/play functions, set by callbacks.video.
const video = { time: 0, saved: 0, seek: null, play: null, el: null, stage: null };

const { state } = store( 'wemisc/player', {
	state: {
		get percentWidth() {
			return state.percent + '%';
		},
		get progressText() {
			return sprintf( state.i18n.progress, state.doneCount, state.total, state.percent );
		},
		get q() {
			return state.search.trim().toLowerCase();
		},
		get matches() {
			return state.q ? state.titles.filter( ( t ) => t.includes( state.q ) ).length : state.titles.length;
		},
		get foundText() {
			return state.matches === 1 ? state.i18n.foundOne : sprintf( state.i18n.found, state.matches );
		},
		get noResults() {
			return !! state.q && ! state.matches;
		},
		get lesHidden() {
			return !! state.q && ! getContext().t.includes( state.q );
		},
		get secHidden() {
			return !! state.q && ! getContext().ts.some( ( t ) => t.includes( state.q ) );
		},
		get tabActive() {
			return getContext().tab === state.tab;
		},
		get atTime() {
			return sprintf( state.i18n.at, clock( state.time ) );
		},
		get hasNotes() {
			return state.notes.length > 0;
		},
		get noteCount() {
			return state.notes.length;
		},
		// Own controls for self-hosted (HTML5) video.
		get showBigPlay() {
			return state.custom && ! state.playing && ! state.inPip && ! state.menuOpen;
		},
		get timeLabel() {
			return `${ clock( state.time ) } / ${ clock( state.duration ) }`;
		},
		get seekPercent() {
			return state.duration ? `${ Math.min( 100, ( state.time / state.duration ) * 100 ) }%` : '0%';
		},
		get playLabel() {
			return state.playing ? state.i18n.pause : state.i18n.play;
		},
		get rateLabel() {
			return `${ state.rate }x`;
		},
		get rateActive() {
			return getContext().rate === state.rate;
		},
	},

	actions: {
		toggleSide() {
			state.sideOpen = ! state.sideOpen;
		},
		search( event ) {
			state.search = event.target.value;
			// Open every section while searching so matches are visible.
			if ( state.search.trim() ) {
				document.querySelectorAll( '.wl-sec' ).forEach( ( d ) => ( d.open = true ) );
			}
		},
		clearSearch() {
			state.search = '';
		},
		tab() {
			state.tab = getContext().tab;
		},
		*complete() {
			const r = yield api( `lessons/${ state.lesson }/complete` );
			if ( r ) {
				state.done = true;
				state.percent = r.percent;
				state.doneCount = r.done;
				state.total = r.total;
				if ( r.course_completed ) {
					state.message = state.i18n.courseDone;
				}
				const current = document.querySelector( '.wl-les.is-current' );
				if ( current ) {
					current.classList.add( 'is-complete' );
				}
			}
		},
		resumeVideo() {
			state.askResume = false;
			if ( video.seek ) {
				video.seek( state.resume );
			}
		},
		startOver() {
			state.askResume = false;
			if ( video.seek ) {
				video.seek( 0 );
			}
		},
		typeNote( event ) {
			state.note = event.target.value;
		},
		clearNote() {
			state.note = '';
		},
		addNote: sync( function* ( event ) {
			event.preventDefault();
			const text = state.note.trim();
			if ( ! text ) {
				return;
			}
			const notes = yield api( `lessons/${ state.lesson }/notes`, { text, time: Math.floor( video.time ) } );
			if ( notes ) {
				state.notes = notes;
				state.note = '';
			}
		} ),
		*deleteNote() {
			const { id } = getContext().item;
			state.notes = state.notes.filter( ( n ) => n.id !== id );
			yield api( `notes/${ id }`, null, 'DELETE' );
		},
		seekNote() {
			if ( video.seek ) {
				video.seek( getContext().item.time );
				window.scrollTo( { top: 0, behavior: 'smooth' } );
			}
		},
		playPause() {
			if ( video.el ) {
				state.askResume = false;
				if ( video.el.paused ) {
					video.el.play().catch( () => {} );
				} else {
					video.el.pause();
				}
			}
		},
		seek( event ) {
			if ( video.el ) {
				video.el.currentTime = parseFloat( event.target.value );
			}
		},
		toggleMenu() {
			state.menuOpen = ! state.menuOpen;
			if ( state.menuOpen ) {
				// Focus the chosen speed so keyboard users land inside the menu.
				requestAnimationFrame( () => video.stage?.querySelector( '.wl-speeds [aria-checked="true"]' )?.focus() );
			}
		},
		setRate() {
			state.rate = getContext().rate;
			state.menuOpen = false;
			if ( video.el ) {
				video.el.playbackRate = state.rate;
			}
			video.stage?.querySelector( '.wl-ctrl-menu' )?.focus();
		},
		menuKey( event ) {
			if ( event.key === 'Escape' ) {
				state.menuOpen = false;
				video.stage?.querySelector( '.wl-ctrl-menu' )?.focus();
			}
		},
		fullscreen() {
			if ( document.fullscreenElement ) {
				document.exitFullscreen().catch( () => {} );
			} else if ( video.stage?.requestFullscreen ) {
				video.stage.requestFullscreen().catch( () => {} );
			} else if ( video.el?.webkitEnterFullscreen ) {
				video.el.webkitEnterFullscreen(); // iPhone Safari.
			}
		},
		pip() {
			if ( video.el && document.pictureInPictureEnabled ) {
				( document.pictureInPictureElement ? document.exitPictureInPicture() : video.el.requestPictureInPicture() ).catch( () => {} );
			}
		},
	},

	callbacks: {
		init() {
			// Narrow screens start with the course content closed.
			if ( window.matchMedia( '(max-width: 900px)' ).matches ) {
				state.sideOpen = false;
			}
		},
		video() {
			const { ref } = getElement();
			const media = ref.querySelector( 'video, iframe' );
			if ( ! media ) {
				return;
			}
			const provider = media.dataset.provider;
			const post = ( msg ) => media.contentWindow?.postMessage( JSON.stringify( msg ), '*' );
			const tick = ( t ) => {
				video.time = t;
				const s = Math.floor( t );
				if ( s !== state.time ) {
					state.time = s;
				}
			};
			// The student pressed play: the resume prompt has done its job.
			const playing = () => {
				state.askResume = false;
			};

			if ( provider === 'html5' ) {
				video.el = media;
				video.stage = ref;
				// Swap the browser controls for ours (the browser's stay if JS fails).
				media.controls = false;
				state.custom = true;
				const meta = () => {
					state.duration = Math.floor( media.duration ) || 0;
				};
				if ( media.readyState >= 1 ) {
					meta();
				}
				media.addEventListener( 'loadedmetadata', () => {
					meta();
					if ( state.resume ) {
						media.currentTime = state.resume;
					}
				} );
				media.addEventListener( 'durationchange', meta );
				media.addEventListener( 'timeupdate', () => tick( media.currentTime ) );
				media.addEventListener( 'pause', () => {
					state.playing = false;
					savePosition();
				} );
				media.addEventListener( 'play', () => {
					state.playing = true;
					playing();
				} );
				media.addEventListener( 'click', () => {
					state.menuOpen = false;
					( media.paused ? media.play() : Promise.resolve( media.pause() ) ).catch( () => {} );
				} );
				media.addEventListener( 'enterpictureinpicture', () => ( state.inPip = true ) );
				media.addEventListener( 'leavepictureinpicture', () => ( state.inPip = false ) );
				video.seek = ( t ) => {
					media.currentTime = t;
					media.play();
				};
			} else if ( provider === 'youtube' ) {
				// YouTube iframe postMessage protocol: no API script needed.
				video.seek = ( t ) => {
					post( { event: 'command', func: 'seekTo', args: [ t, true ] } );
					post( { event: 'command', func: 'playVideo', args: [] } );
				};
			} else if ( provider === 'vimeo' ) {
				video.seek = ( t ) => {
					post( { method: 'setCurrentTime', value: t } );
					post( { method: 'play' } );
				};
			}

			// Handshake: ask the iframe to report time. Repeats until it answers,
			// because the iframe may have loaded before this script ran.
			let linked = provider === 'html5';
			const hello = () => {
				if ( provider === 'youtube' ) {
					post( { event: 'listening', id: 1, channel: 'widget' } );
				} else if ( provider === 'vimeo' ) {
					post( { method: 'addEventListener', value: 'timeupdate' } );
					post( { method: 'addEventListener', value: 'pause' } );
					post( { method: 'addEventListener', value: 'play' } );
				}
			};
			let tries = 0;
			const ping = linked ? 0 : setInterval( () => ( linked || ++tries > 15 ? clearInterval( ping ) : hello() ), 1000 );
			if ( ! linked ) {
				hello();
			}

			const onMessage = ( e ) => {
				if ( e.source !== media.contentWindow ) {
					return;
				}
				let d = e.data;
				try {
					d = typeof d === 'string' ? JSON.parse( d ) : d;
				} catch ( err ) {
					return;
				}
				linked = true;
				if ( provider === 'youtube' && d?.info ) {
					if ( typeof d.info.currentTime === 'number' ) {
						tick( d.info.currentTime );
					}
					if ( d.info.playerState === 1 ) {
						playing();
					}
				} else if ( provider === 'vimeo' ) {
					if ( d?.event === 'ready' ) {
						hello();
					} else if ( d?.event === 'timeupdate' ) {
						tick( d.data.seconds );
					} else if ( d?.event === 'play' ) {
						playing();
					} else if ( d?.event === 'pause' ) {
						savePosition();
					}
				}
			};
			window.addEventListener( 'message', onMessage );

			// Save the resume point every 15s (only if it moved) and when leaving.
			const timer = state.tracks ? setInterval( savePosition, 15000 ) : 0;
			window.addEventListener( 'pagehide', savePosition );
			return () => {
				clearInterval( timer );
				clearInterval( ping );
				window.removeEventListener( 'message', onMessage );
				window.removeEventListener( 'pagehide', savePosition );
			};
		},
	},
} );

function savePosition() {
	const t = Math.floor( video.time );
	if ( ! state.tracks || state.done || Math.abs( t - video.saved ) < 5 ) {
		return;
	}
	video.saved = t;
	api( `lessons/${ state.lesson }/position`, { position: t }, 'POST', true );
}

async function api( path, body, method = 'POST', keepalive = false ) {
	state.busy = true;
	try {
		const res = await fetch( state.api + path, {
			method,
			keepalive,
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': state.nonce },
			body: body ? JSON.stringify( body ) : undefined,
		} );
		const json = await res.json();
		if ( ! res.ok ) {
			state.message = json?.message || state.i18n.error;
			return null;
		}
		return json;
	} catch ( e ) {
		if ( ! keepalive ) {
			state.message = state.i18n.error;
		}
		return null;
	} finally {
		state.busy = false;
	}
}
