/**
 * Lessons list: "Edit" opens the lesson popup on this page instead of going to
 * the course builder. Without JavaScript the links still go to the builder.
 */
import { createRoot, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { api } from './common';
import { LessonModal } from './lesson-modal';

function App( { open } ) {
	const [ edit, setEdit ] = useState( null ); // { lesson, section }
	open.current = async ( id, section ) => {
		try {
			const r = await api( `lessons/${ id }` );
			setEdit( { lesson: r.lesson, section } );
		} catch ( ex ) {
			window.alert( ex.message ); // eslint-disable-line no-alert
		}
	};
	if ( ! edit ) {
		return null;
	}
	return (
		<LessonModal
			section={ edit.section }
			lesson={ edit.lesson }
			onClose={ () => setEdit( null ) }
			onSave={ async ( l ) => {
				await api( `lessons/${ edit.lesson.id }`, 'POST', l );
				// Reload so the row (and filters, paging) show the saved values.
				window.location.reload();
			} }
		/>
	);
}

const list = document.getElementById( 'the-list' );
if ( list ) {
	const el = document.createElement( 'div' );
	el.className = 'wemisc-wrap'; // The popup's field styles are scoped to the app wrapper.
	document.body.appendChild( el );
	const open = { current: null };
	createRoot( el ).render( <App open={ open } /> );

	list.addEventListener( 'click', ( e ) => {
		const a = e.target.closest( 'a[href*="page=wemisc-builder"][href*="lesson="]' );
		if ( ! a || e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0 || ! open.current ) {
			return; // New-tab clicks still go to the builder.
		}
		const id = parseInt( new URL( a.href ).searchParams.get( 'lesson' ), 10 );
		if ( ! id ) {
			return;
		}
		e.preventDefault();
		const row = a.closest( 'tr' );
		const chapter = row && row.querySelector( '.column-wemisc_section' );
		const course = row && row.querySelector( '.wl-sub' );
		const parts = [ course && course.textContent.trim(), chapter && chapter.textContent.trim() ].filter( ( t ) => t && t !== '—' );
		open.current( id, parts.join( ' · ' ) || __( 'Lesson', 'wemisc-lms' ) );
	} );
}
