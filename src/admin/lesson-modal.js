/**
 * Add / edit lesson popup, shared by the course builder and the Lessons list.
 */
import { useState, useEffect, useRef } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { api, data, Icon, Modal, Field, Message } from './common';

const detect = ( url ) => {
	if ( /youtu\.?be/i.test( url ) ) {
		return 'youtube';
	}
	if ( /vimeo\.com/i.test( url ) ) {
		return 'vimeo';
	}
	return 'url';
};
export const typeIcon = ( type ) => ( type === 'video' ? 'video' : 'text' );

/**
 * Small rich text editor for text lessons (contentEditable + the browser's
 * editing commands). No library, and it works inside the native <dialog>.
 * The server cleans the HTML with wp_kses_post().
 */
const TOOLS = [
	{ cmd: 'formatBlock', arg: 'h2', label: __( 'Heading', 'wemisc-lms' ), text: 'H2' },
	{ cmd: 'formatBlock', arg: 'h3', label: __( 'Subheading', 'wemisc-lms' ), text: 'H3' },
	{ cmd: 'formatBlock', arg: 'p', label: __( 'Paragraph', 'wemisc-lms' ), text: '¶' },
	null,
	{ cmd: 'bold', label: __( 'Bold', 'wemisc-lms' ), text: 'B', style: { fontWeight: 700 } },
	{ cmd: 'italic', label: __( 'Italic', 'wemisc-lms' ), text: 'I', style: { fontStyle: 'italic', fontFamily: 'Georgia, serif' } },
	null,
	{ cmd: 'insertUnorderedList', label: __( 'Bulleted list', 'wemisc-lms' ), path: 'M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01' },
	{ cmd: 'insertOrderedList', label: __( 'Numbered list', 'wemisc-lms' ), path: 'M10 6h10M10 12h10M10 18h10M4 4v4M3 8h2M3 14h2l-2 3h2' },
	{ cmd: 'formatBlock', arg: 'blockquote', label: __( 'Quote', 'wemisc-lms' ), path: 'M7 7h4v4H8c0 2 1 3 3 3v2c-3 0-4-2-4-5zM14 7h4v4h-3c0 2 1 3 3 3v2c-3 0-4-2-4-5z' },
	{ cmd: 'createLink', label: __( 'Link', 'wemisc-lms' ), path: 'M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7' },
	{ cmd: 'removeFormat', label: __( 'Clear formatting', 'wemisc-lms' ), path: 'M4 7V5h12v2M10 5l-3 14M14 14l6 6M20 14l-6 6' },
];

function TextEditor( { id, labelId, value, onChange } ) {
	const ref = useRef();
	const [ active, setActive ] = useState( {} );
	useEffect( () => {
		if ( ref.current && ref.current.innerHTML !== value ) {
			ref.current.innerHTML = value;
		}
	}, [] );
	const refresh = () => {
		const state = {};
		TOOLS.forEach( ( t ) => {
			if ( ! t ) {
				return;
			}
			try {
				state[ t.label ] = t.cmd === 'formatBlock'
					? document.queryCommandValue( 'formatBlock' ).toLowerCase() === t.arg
					: document.queryCommandState( t.cmd );
			} catch ( e ) {}
		} );
		setActive( state );
	};
	const emit = () => onChange( ref.current.innerHTML === '<br>' ? '' : ref.current.innerHTML );
	const run = ( t ) => {
		ref.current.focus();
		document.execCommand( 'defaultParagraphSeparator', false, 'p' );
		if ( t.cmd === 'createLink' ) {
			const url = window.prompt( __( 'Link address (https://…)', 'wemisc-lms' ), 'https://' );
			if ( ! url || url === 'https://' ) {
				return;
			}
			document.execCommand( 'createLink', false, url );
		} else if ( t.cmd === 'formatBlock' ) {
			// Pressing an active block style again turns it back into a paragraph.
			const on = active[ t.label ] && t.arg !== 'p';
			document.execCommand( 'formatBlock', false, '<' + ( on ? 'p' : t.arg ) + '>' );
		} else {
			document.execCommand( t.cmd, false, null );
		}
		emit();
		refresh();
	};
	return (
		<div className="wl-editor">
			<div className="wl-editor-bar" role="toolbar" aria-label={ __( 'Formatting', 'wemisc-lms' ) } aria-controls={ id }>
				{ TOOLS.map( ( t, i ) =>
					t ? (
						<button
							key={ i }
							type="button"
							title={ t.label }
							aria-label={ t.label }
							aria-pressed={ !! active[ t.label ] }
							onMouseDown={ ( e ) => e.preventDefault() }
							onClick={ () => run( t ) }
							style={ t.style }
						>
							{ t.path ? (
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.75" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d={ t.path } /></svg>
							) : (
								t.text
							) }
						</button>
					) : (
						<span key={ i } className="wl-editor-sep" aria-hidden="true" />
					)
				) }
			</div>
			<div
				ref={ ref }
				id={ id }
				className="wl-editor-area"
				contentEditable
				suppressContentEditableWarning
				role="textbox"
				aria-multiline="true"
				aria-labelledby={ labelId }
				data-placeholder={ __( 'Write the lesson…', 'wemisc-lms' ) }
				onInput={ emit }
				onKeyUp={ refresh }
				onMouseUp={ refresh }
				onFocus={ () => document.execCommand( 'defaultParagraphSeparator', false, 'p' ) }
				onPaste={ ( e ) => {
					// Paste as plain text so Word / web styles don't come along.
					e.preventDefault();
					document.execCommand( 'insertText', false, e.clipboardData.getData( 'text/plain' ) );
				} }
			/>
		</div>
	);
}

/**
 * Tidy the editor's HTML before saving: browsers nest lists in <p> and leave
 * empty paragraphs; also use <strong>/<em> rather than <b>/<i>.
 */
const cleanHtml = ( html ) => {
	const div = document.createElement( 'div' );
	div.innerHTML = html;
	div.querySelectorAll( 'p' ).forEach( ( p ) => {
		if ( p.querySelector( 'ul, ol, blockquote, h2, h3, p' ) ) {
			p.replaceWith( ...p.childNodes );
		}
	} );
	div.querySelectorAll( 'b, i' ).forEach( ( el ) => {
		const to = document.createElement( el.tagName === 'B' ? 'strong' : 'em' );
		to.append( ...el.childNodes );
		el.replaceWith( to );
	} );
	// Wrap loose text / inline tags at the top level (e.g. the first line typed) in a <p>.
	let para = null;
	[ ...div.childNodes ].forEach( ( n ) => {
		const block = n.nodeType === 1 && /^(P|H1|H2|H3|H4|H5|H6|UL|OL|BLOCKQUOTE|DIV|FIGURE)$/.test( n.tagName );
		if ( block ) {
			para = null;
			return;
		}
		if ( ! para ) {
			para = document.createElement( 'p' );
			n.before( para );
		}
		para.append( n );
	} );
	div.querySelectorAll( 'p, h2, h3, li, blockquote' ).forEach( ( el ) => {
		if ( ! el.textContent.trim() && ! el.querySelector( 'img' ) ) {
			el.remove();
		}
	} );
	return div.innerHTML.trim();
};

const words = ( html ) => {
	const div = document.createElement( 'div' );
	div.innerHTML = html;
	return ( div.textContent.match( /\S+/g ) || [] ).length;
};

/**
 * Add / edit lesson popup. With `lesson` it edits that lesson: the fields are
 * filled in and the content is loaded. Content written in the block editor
 * (images, embeds, other blocks) is never edited here, so it is kept as it is.
 */
export function LessonModal( { section, lesson, onClose, onSave } ) {
	const editing = !! lesson;
	const [ l, setL ] = useState(
		editing
			? { title: lesson.title, type: lesson.type || 'video', source: lesson.source || 'youtube', url: lesson.video || '', duration: lesson.duration || '', preview: !! lesson.preview, content: '' }
			: { title: '', type: 'video', source: 'youtube', url: '', duration: '', preview: false, content: '' }
	);
	const [ loaded, setLoaded ] = useState( ! editing );
	const [ blocks, setBlocks ] = useState( false );
	const [ busy, setBusy ] = useState( false );
	const [ err, setErr ] = useState( '' );
	const set = ( patch ) => setL( ( prev ) => ( { ...prev, ...patch } ) );

	useEffect( () => {
		if ( ! editing ) {
			return;
		}
		api( `lessons/${ lesson.id }` )
			.then( ( r ) => {
				setBlocks( !! r.blocks );
				set( { content: r.blocks ? '' : r.content || '' } );
				setLoaded( true );
			} )
			.catch( ( ex ) => {
				setErr( ex.message );
				setLoaded( true );
			} );
	}, [] );

	const payload = () => {
		// Text lesson with no reading time: estimate it at 200 words a minute.
		const auto = l.type === 'text' && ! l.duration.trim() && l.content ? String( Math.max( 1, Math.round( words( l.content ) / 200 ) ) ) : l.duration;
		const out = { ...l, duration: auto, content: cleanHtml( l.content ) };
		if ( l.type !== 'text' || blocks ) {
			delete out.content; // Leave stored content alone.
		}
		return out;
	};
	const save = async () => {
		setBusy( true );
		setErr( '' );
		try {
			await onSave( payload() );
			return true;
		} catch ( ex ) {
			setErr( ex.message );
			setBusy( false );
			return false;
		}
	};
	const submit = async ( e ) => {
		e.preventDefault();
		if ( l.title.trim() ) {
			await save();
		}
	};
	const video = l.type === 'video';
	return (
		<Modal
			title={ editing ? __( 'Edit lesson', 'wemisc-lms' ) : __( 'Add lesson', 'wemisc-lms' ) }
			subtitle={ editing ? section : sprintf( __( 'to %s', 'wemisc-lms' ), section ) }
			onClose={ onClose }
			wide={ ! video }
			footer={
				<>
					<button type="button" className="wl-btn" onClick={ onClose }>{ __( 'Cancel', 'wemisc-lms' ) }</button>
					<button type="submit" form="wl-lesson-form" className="wl-btn wl-btn-primary" disabled={ busy || ! loaded || ! l.title.trim() }>
						{ editing ? __( 'Save changes', 'wemisc-lms' ) : __( 'Add lesson', 'wemisc-lms' ) }
					</button>
				</>
			}
		>
			<form id="wl-lesson-form" onSubmit={ submit } style={ { display: 'contents' } }>
				{ err && <Message>{ err }</Message> }
				<Field label={ __( 'Lesson title', 'wemisc-lms' ) } htmlFor="wl-l-title">
					<input id="wl-l-title" className="wl-input" type="text" autoFocus placeholder={ __( 'e.g. Writing title tags that get clicks', 'wemisc-lms' ) } value={ l.title } onChange={ ( e ) => set( { title: e.target.value } ) } />
				</Field>
				<div className="wl-field">
					<span className="wl-label" id="wl-l-type">{ __( 'Lesson type', 'wemisc-lms' ) }</span>
					<div className="wl-seg" role="radiogroup" aria-labelledby="wl-l-type">
						{ Object.entries( data.lessonTypes ).map( ( [ value, label ] ) => (
							<button key={ value } type="button" role="radio" aria-checked={ l.type === value } onClick={ () => set( { type: value } ) }>
								<Icon name={ typeIcon( value ) } size={ 14 } />
								{ label }
							</button>
						) ) }
					</div>
				</div>
				{ video ? (
					<>
						<div className="wl-row">
							<Field label={ __( 'Video source', 'wemisc-lms' ) } htmlFor="wl-l-source">
								<select id="wl-l-source" className="wl-select" value={ l.source } onChange={ ( e ) => set( { source: e.target.value } ) }>
									<option value="youtube">YouTube</option>
									<option value="vimeo">Vimeo</option>
									<option value="url">{ __( 'Self-hosted (MP4 link)', 'wemisc-lms' ) }</option>
								</select>
							</Field>
							<Field label={ __( 'Length', 'wemisc-lms' ) } htmlFor="wl-l-dur" style={ { flex: '0 0 120px' } }>
								<input id="wl-l-dur" className="wl-input" type="text" placeholder="mm:ss" value={ l.duration } onChange={ ( e ) => set( { duration: e.target.value } ) } />
							</Field>
						</div>
						<Field label={ __( 'Video URL', 'wemisc-lms' ) } htmlFor="wl-l-url">
							<input id="wl-l-url" className="wl-input" type="url" placeholder="https://" value={ l.url } onChange={ ( e ) => set( { url: e.target.value, source: detect( e.target.value ) } ) } />
						</Field>
					</>
				) : (
					<>
						<div className="wl-field">
							<span className="wl-label" id="wl-l-content-label">{ __( 'Lesson content', 'wemisc-lms' ) }</span>
							{ ! loaded && <div className="wl-editor-loading">{ __( 'Loading…', 'wemisc-lms' ) }</div> }
							{ loaded && blocks && (
								<p className="wl-note">{ __( 'This lesson\'s content has images or other blocks, so it can\'t be edited here. It is kept as it is when you save.', 'wemisc-lms' ) }</p>
							) }
							{ loaded && ! blocks && (
								<TextEditor id="wl-l-content" labelId="wl-l-content-label" value={ l.content } onChange={ ( content ) => set( { content } ) } />
							) }
						</div>
						<Field label={ __( 'Reading time (minutes)', 'wemisc-lms' ) } htmlFor="wl-l-read" help={ __( 'Leave empty to work it out from the text.', 'wemisc-lms' ) }>
							<input id="wl-l-read" className="wl-input" type="text" inputMode="numeric" placeholder={ l.content ? String( Math.max( 1, Math.round( words( l.content ) / 200 ) ) ) : __( 'e.g. 6', 'wemisc-lms' ) } value={ l.duration } onChange={ ( e ) => set( { duration: e.target.value } ) } style={ { maxWidth: 160 } } />
						</Field>
					</>
				) }
				<label className="wl-check">
					<input type="checkbox" checked={ l.preview } onChange={ ( e ) => set( { preview: e.target.checked } ) } />
					{ __( 'Free preview (visible before purchase)', 'wemisc-lms' ) }
				</label>
			</form>
		</Modal>
	);
}

