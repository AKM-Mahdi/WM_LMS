/**
 * Shared pieces for the admin apps. Styles live in assets/css/admin.css.
 */
import { createRoot, useEffect, useRef } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import { SlotFillProvider } from '@wordpress/components';
import { PluginArea } from '@wordpress/plugins';
import { __ } from '@wordpress/i18n';

export const data = window.wemiscAdmin || {};

/** Call the plugin's REST API. */
export const api = ( path, method = 'GET', body ) =>
	apiFetch( { path: '/wemisc-lms/v1/' + path, method, data: body } );

/**
 * Mount an app. Wrapped in a SlotFillProvider + PluginArea so add-ons can
 * register Fills with registerPlugin( name, { scope: 'wemisc', render } ).
 */
export function mount( App ) {
	const el = document.getElementById( 'wemisc-app' );
	if ( el ) {
		createRoot( el ).render(
			<SlotFillProvider>
				<App />
				<PluginArea scope="wemisc" />
			</SlotFillProvider>
		);
	}
}

/** Format an ISO date. */
export const date = ( iso ) => ( iso ? new Date( iso ).toLocaleDateString( undefined, { day: 'numeric', month: 'short', year: 'numeric' } ) : '—' );

/** "Today", "Yesterday", "3 days ago", "2 weeks ago" or a date. */
export function ago( iso ) {
	if ( ! iso ) {
		return '—';
	}
	const days = Math.floor( ( Date.now() - new Date( iso ).getTime() ) / 86400000 );
	if ( days < 1 ) {
		return __( 'Today', 'wemisc-lms' );
	}
	if ( days < 2 ) {
		return __( 'Yesterday', 'wemisc-lms' );
	}
	if ( days < 7 ) {
		return days + ' ' + __( 'days ago', 'wemisc-lms' );
	}
	if ( days < 30 ) {
		const w = Math.floor( days / 7 );
		return w + ' ' + ( w === 1 ? __( 'week ago', 'wemisc-lms' ) : __( 'weeks ago', 'wemisc-lms' ) );
	}
	return date( iso );
}

/** "12:30" / "1:02:00" / "15" (minutes) to seconds. */
export function seconds( len ) {
	const parts = String( len || '' ).trim().split( ':' ).map( ( n ) => parseInt( n, 10 ) || 0 );
	if ( parts.length === 1 ) {
		return parts[ 0 ] * 60;
	}
	return parts.reduce( ( s, n ) => s * 60 + n, 0 );
}

/** Seconds to "24 min" / "1 h 5 min". */
export function minutes( secs ) {
	const m = Math.round( secs / 60 );
	return m >= 60 ? `${ Math.floor( m / 60 ) } h ${ m % 60 } min` : `${ m } min`;
}

const PATHS = {
	plus: 'M12 5v14M5 12h14',
	pencil: 'M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z',
	trash: 'M3 6h18M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6M10 11v6M14 11v6',
	chevron: 'M6 9l6 6 6-6',
	x: 'M18 6 6 18M6 6l12 12',
	video: 'M7 4l13 8-13 8z',
	text: 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M16 13H8M16 17H8',
	quiz: 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20zM9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01',
	image: 'M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2zM8.5 10a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3zM21 15l-5-5L5 21',
	search: 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM21 21l-4.4-4.4',
	users: 'M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8',
	activity: 'M22 12h-4l-3 9L9 3l-3 9H2',
	award: 'M12 14a6 6 0 1 0 0-12 6 6 0 0 0 0 12zM8.5 13 7 22l5-3 5 3-1.5-9',
	check: 'M9 11l3 3L22 4M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11',
	eye: 'M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
	mail: 'M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zM22 6l-10 7L2 6',
	arrowUp: 'M12 19V5M5 12l7-7 7 7',
	arrowDown: 'M12 5v14M19 12l-7 7-7-7',
};

/** Outlined icon (same set as the design). */
export const Icon = ( { name, size = 16 } ) => (
	<svg width={ size } height={ size } viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
		<path d={ PATHS[ name ] } />
	</svg>
);

/** Drag handle (6 dots). */
export const Grip = ( { size = 18 } ) => (
	<svg width={ size } height={ size } viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
		{ [ 6, 12, 18 ].map( ( y ) => [ 9, 15 ].map( ( x ) => <circle key={ x + '-' + y } cx={ x } cy={ y } r="1.5" /> ) ) }
	</svg>
);

export const Pill = ( { tone = 'gray', children } ) => <span className={ 'wl-pill wl-pill-' + tone }>{ children }</span>;

export const ProBadge = () => <span className="wemisc-pro-badge">Pro</span>;

/** Progress bar with percent. */
export const Progress = ( { value, tone = '' } ) => {
	const v = Math.max( 0, Math.min( 100, Math.round( value || 0 ) ) );
	return (
		<div className={ 'wl-progress ' + tone }>
			<div role="progressbar" aria-valuenow={ v } aria-valuemin="0" aria-valuemax="100" aria-label={ __( 'Progress', 'wemisc-lms' ) }>
				<i style={ { width: v + '%' } } />
			</div>
			<span>{ v }%</span>
		</div>
	);
};

/** Page header: breadcrumb, title, description, actions. */
export const PageHead = ( { crumb, title, desc, children } ) => (
	<div className="wl-page-head">
		<div className="wl-page-head-text">
			<div className="wl-crumb">{ crumb || __( 'Wemisc LMS', 'wemisc-lms' ) + ' / ' + title }</div>
			<h1>{ title }</h1>
			{ desc && <p>{ desc }</p> }
		</div>
		{ children && <div className="wl-actions">{ children }</div> }
	</div>
);

/** Stat card. */
export const Stat = ( { icon, tone, label, value, note } ) => (
	<div className="wl-stat">
		<div className="wl-stat-top">
			<span className={ 'wl-stat-icon wl-tone-' + tone }><Icon name={ icon } size={ 18 } /></span>
			<span>{ label }</span>
		</div>
		<strong>{ value }</strong>
		{ note && <small>{ note }</small> }
	</div>
);

/** Inline message with a close button. */
export const Message = ( { type = 'error', children, onClose } ) => (
	<div className={ type === 'error' ? 'wl-error' : 'wl-success' } role={ type === 'error' ? 'alert' : 'status' }>
		<span>{ children }</span>
		{ onClose && <button type="button" onClick={ onClose } aria-label={ __( 'Dismiss', 'wemisc-lms' ) }>×</button> }
	</div>
);

export const Loading = () => <p className="wl-muted" style={ { padding: 24 } }>{ __( 'Loading…', 'wemisc-lms' ) }</p>;

/** Modal using the native <dialog> element (focus trap and Esc for free). */
export function Modal( { title, subtitle, onClose, children, footer, wide = false } ) {
	const ref = useRef();
	useEffect( () => {
		const d = ref.current;
		d.showModal();
		const cancel = ( e ) => {
			e.preventDefault();
			onClose();
		};
		d.addEventListener( 'cancel', cancel );
		return () => d.removeEventListener( 'cancel', cancel );
	}, [] );
	return (
		<dialog ref={ ref } className={ 'wl-modal' + ( wide ? ' is-wide' : '' ) } aria-labelledby="wl-modal-title" onClick={ ( e ) => e.target === ref.current && onClose() }>
			<div className="wl-modal-head">
				<div style={ { flex: 1 } }>
					<h2 id="wl-modal-title">{ title }</h2>
					{ subtitle && <p>{ subtitle }</p> }
				</div>
				<button type="button" className="wl-icon-btn" onClick={ onClose } aria-label={ __( 'Close', 'wemisc-lms' ) }><Icon name="x" size={ 18 } /></button>
			</div>
			<div className="wl-modal-body">{ children }</div>
			{ footer && <div className="wl-modal-foot">{ footer }</div> }
		</dialog>
	);
}

/** Labelled field wrapper. */
export const Field = ( { label, htmlFor, help, children, style } ) => (
	<div className="wl-field" style={ style }>
		{ label && <label className="wl-label" htmlFor={ htmlFor }>{ label }</label> }
		{ children }
		{ help && <p className="wl-help">{ help }</p> }
	</div>
);

/** Initials for avatar circles. */
export const initials = ( name ) =>
	String( name || '?' )
		.split( /\s+/ )
		.filter( Boolean )
		.slice( 0, 2 )
		.map( ( w ) => w[ 0 ].toUpperCase() )
		.join( '' );

const AVATAR = [ '#4F46E5', '#0E9384', '#C2410C', '#2563EB', '#7A5AF8', '#067647' ];
export const avatarColor = ( id ) => AVATAR[ id % AVATAR.length ];
