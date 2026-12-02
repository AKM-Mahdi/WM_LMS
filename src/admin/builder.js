/**
 * Course builder: curriculum (drag and drop), course info, pricing, image, details.
 * Native HTML5 drag and drop and a native <dialog>: no extra libraries.
 */
import { useState, useEffect, useRef } from '@wordpress/element';
import { __, sprintf, _n } from '@wordpress/i18n';
import { Slot } from '@wordpress/components';
import { api, data, mount, Icon, Grip, Pill, ProBadge, Field, Message, seconds, minutes } from './common';
import { LessonModal, typeIcon } from './lesson-modal';

const lessonMeta = ( l ) => {
	const label = data.lessonTypes[ l.type ] || l.type;
	if ( l.type === 'text' ) {
		const m = parseInt( l.duration, 10 );
		return __( 'Text lesson', 'wemisc-lms' ) + ( m ? ' · ' + sprintf( __( '%d min read', 'wemisc-lms' ), Math.round( seconds( l.duration ) / 60 ) ) : '' );
	}
	return label + ( l.duration ? ' · ' + l.duration : '' );
};

function Curriculum( { sections, setSections, courseId, beforeLeave } ) {
	const drag = useRef( null );
	const [ over, setOver ] = useState( null );
	const [ modal, setModal ] = useState( null );
	// Start with only the first chapter open; chapters added later open normally.
	const [ closed, setClosed ] = useState( () => Object.fromEntries( sections.map( ( s, i ) => [ i, i > 0 ] ) ) );
	const [ editing, setEditing ] = useState( null );
	const lessons = sections.reduce( ( n, s ) => n + s.lessons.length, 0 );

	const addSection = async () => {
		const s = await api( `courses/${ courseId }/sections`, 'POST', { title: __( 'New chapter', 'wemisc-lms' ) } );
		setSections( [ ...sections, s ], false );
		setEditing( sections.length );
	};
	const rename = ( si, title ) => setSections( sections.map( ( s, i ) => ( i === si ? { ...s, title } : s ) ) );
	const removeSection = async ( si ) => {
		const s = sections[ si ];
		const msg = s.lessons.length
			? sprintf( __( 'Delete "%1$s" and move its %2$d lessons to the trash?', 'wemisc-lms' ), s.title, s.lessons.length )
			: sprintf( __( 'Delete "%s"?', 'wemisc-lms' ), s.title );
		if ( ! window.confirm( msg ) ) {
			return;
		}
		await Promise.all( s.lessons.map( ( l ) => api( `lessons/${ l.id }`, 'DELETE' ) ) );
		setSections( sections.filter( ( x, i ) => i !== si ) );
	};
	const addLesson = async ( si, l ) => {
		const lesson = await api( `courses/${ courseId }/lessons`, 'POST', { ...l, section_id: sections[ si ].id } );
		setSections( sections.map( ( s, i ) => ( i === si ? { ...s, lessons: [ ...s.lessons, lesson ] } : s ) ), sections[ si ].id === 0 );
		setModal( null );
	};
	const removeLesson = async ( si, li ) => {
		const l = sections[ si ].lessons[ li ];
		if ( ! window.confirm( sprintf( __( 'Move "%s" to the trash?', 'wemisc-lms' ), l.title ) ) ) {
			return;
		}
		await api( `lessons/${ l.id }`, 'DELETE' );
		setSections( sections.map( ( s, i ) => ( i === si ? { ...s, lessons: s.lessons.filter( ( x, j ) => j !== li ) } : s ) ), false );
	};
	const [ edit, setEdit ] = useState( null ); // { si, li } of the lesson in the edit popup.
	const editLesson = ( si, li ) => setEdit( { si, li } );
	const saveLesson = async ( si, li, l ) => {
		const saved = await api( `lessons/${ sections[ si ].lessons[ li ].id }`, 'POST', l );
		setSections( sections.map( ( s, i ) => ( i === si ? { ...s, lessons: s.lessons.map( ( x, j ) => ( j === li ? saved : x ) ) } : s ) ), false );
		setEdit( null );
	};
	// "Edit" on the Lessons list links here with ?lesson=ID: open that lesson's popup once.
	useEffect( () => {
		const url = new URL( window.location.href );
		const id = parseInt( url.searchParams.get( 'lesson' ), 10 );
		if ( ! id ) {
			return;
		}
		sections.forEach( ( s, si ) => {
			const li = s.lessons.findIndex( ( x ) => x.id === id );
			if ( li !== -1 ) {
				setClosed( ( c ) => ( { ...c, [ si ]: false } ) );
				setEdit( { si, li } );
			}
		} );
		url.searchParams.delete( 'lesson' );
		window.history.replaceState( null, '', url );
	}, [] );

	// Drop: move a section, or move a lesson before another lesson / to a section's end.
	const drop = ( e, si, li ) => {
		e.preventDefault();
		e.stopPropagation();
		setOver( null );
		const d = drag.current;
		drag.current = null;
		if ( ! d ) {
			return;
		}
		const next = sections.map( ( s ) => ( { ...s, lessons: [ ...s.lessons ] } ) );
		if ( d.type === 'section' ) {
			const [ moved ] = next.splice( d.si, 1 );
			next.splice( si, 0, moved );
		} else {
			const [ moved ] = next[ d.si ].lessons.splice( d.li, 1 );
			let at = li === undefined ? next[ si ].lessons.length : li;
			if ( d.si === si && li !== undefined && d.li < li ) {
				at--;
			}
			next[ si ].lessons.splice( at, 0, moved );
		}
		setSections( next );
	};
	const start = ( e, d, row ) => {
		drag.current = d;
		e.dataTransfer.effectAllowed = 'move';
		e.dataTransfer.setData( 'text/plain', '' );
		const el = e.target.closest( row );
		if ( el ) {
			e.dataTransfer.setDragImage( el, 20, 20 );
		}
	};
	const overProps = ( key, si, li ) => ( {
		onDragOver: ( e ) => {
			if ( ! drag.current || ( drag.current.type === 'section' && li !== undefined ) ) {
				return;
			}
			e.preventDefault();
			e.stopPropagation();
			setOver( key );
		},
		onDragLeave: () => setOver( ( o ) => ( o === key ? null : o ) ),
		onDrop: ( e ) => drop( e, si, li ),
	} );
	const allOpen = sections.every( ( s, i ) => ! closed[ i ] );

	return (
		<section aria-labelledby="wl-curr-title" className="wl-main">
			<div className="wl-toolbar">
				<div style={ { flex: 1, minWidth: 200 } }>
					<h2 id="wl-curr-title" style={ { margin: 0, fontSize: 18, fontWeight: 600 } }>{ __( 'Curriculum', 'wemisc-lms' ) }</h2>
					<p className="wl-help" style={ { fontSize: 13, marginTop: 4 } }>
						{ sprintf( _n( '%d chapter', '%d chapters', sections.length, 'wemisc-lms' ), sections.length ) } · { sprintf( _n( '%d lesson', '%d lessons', lessons, 'wemisc-lms' ), lessons ) } · { __( 'drag to reorder', 'wemisc-lms' ) }
					</p>
				</div>
				{ sections.length > 0 && (
					<button type="button" className="wl-btn" onClick={ () => setClosed( allOpen ? Object.fromEntries( sections.map( ( s, i ) => [ i, true ] ) ) : {} ) }>
						{ allOpen ? __( 'Collapse all', 'wemisc-lms' ) : __( 'Expand all', 'wemisc-lms' ) }
					</button>
				) }
				<button type="button" className="wl-btn wl-btn-outline" onClick={ addSection }><Icon name="plus" />{ __( 'Add chapter', 'wemisc-lms' ) }</button>
			</div>

			{ ! sections.length && <div className="wl-card wl-muted">{ __( 'Start by adding a chapter, then add lessons to it.', 'wemisc-lms' ) }</div> }

			{ sections.map( ( s, si ) => {
				const open = ! closed[ si ];
				const secs = s.lessons.reduce( ( t, l ) => t + seconds( l.duration ), 0 );
				return (
					<div key={ s.id + '-' + si } className={ 'wl-section' + ( over === 's' + si ? ' is-over' : '' ) } { ...overProps( 's' + si, si ) }>
						<div className="wl-section-head">
							<span className="wl-handle" draggable onDragStart={ ( e ) => start( e, { type: 'section', si }, '.wl-section' ) } title={ __( 'Drag to reorder', 'wemisc-lms' ) }><Grip /></span>
							<button type="button" className="wl-icon-btn wl-chevron" style={ { width: 32 } } aria-expanded={ open } aria-label={ __( 'Collapse or expand chapter', 'wemisc-lms' ) } onClick={ () => setClosed( { ...closed, [ si ]: open } ) }>
								<Icon name="chevron" size={ 18 } />
							</button>
							<div className="wl-section-text">
								<div className="wl-eyebrow">{ sprintf( __( 'Chapter %d', 'wemisc-lms' ), si + 1 ) }</div>
								{ editing === si ? (
									<input
										className="wl-input"
										type="text"
										autoFocus
										value={ s.title }
										aria-label={ __( 'Chapter title', 'wemisc-lms' ) }
										onChange={ ( e ) => rename( si, e.target.value ) }
										onBlur={ () => setEditing( null ) }
										onKeyDown={ ( e ) => ( e.key === 'Enter' || e.key === 'Escape' ) && setEditing( null ) }
									/>
								) : (
									<div className="wl-section-title">{ s.title || __( '(untitled chapter)', 'wemisc-lms' ) }</div>
								) }
							</div>
							<span className="wl-help" style={ { fontSize: 13, whiteSpace: 'nowrap' } }>
								{ sprintf( _n( '%d lesson', '%d lessons', s.lessons.length, 'wemisc-lms' ), s.lessons.length ) }{ secs ? ' · ' + minutes( secs ) : '' }
							</span>
							<button type="button" className="wl-icon-btn" aria-label={ __( 'Edit chapter title', 'wemisc-lms' ) } onClick={ () => setEditing( si ) }><Icon name="pencil" /></button>
							<button type="button" className="wl-icon-btn is-danger" aria-label={ __( 'Delete chapter', 'wemisc-lms' ) } onClick={ () => removeSection( si ) }><Icon name="trash" /></button>
						</div>
						{ open && (
							<>
								{ ! s.lessons.length && <div className="wl-empty">{ __( 'No lessons yet. Add one, or drag lessons here.', 'wemisc-lms' ) }</div> }
								{ s.lessons.map( ( l, li ) => (
									<div key={ l.id } className={ 'wl-lesson' + ( over === `l${ si }-${ li }` ? ' is-over' : '' ) } { ...overProps( `l${ si }-${ li }`, si, li ) }>
										<span className="wl-handle" draggable onDragStart={ ( e ) => start( e, { type: 'lesson', si, li }, '.wl-lesson' ) } title={ __( 'Drag to reorder', 'wemisc-lms' ) }><Grip size={ 16 } /></span>
										<span className="wl-icon-box"><Icon name={ typeIcon( l.type ) } /></span>
										<div className="wl-lesson-text">
											<strong>{ l.title }</strong>
											<span>{ lessonMeta( l ) }</span>
										</div>
										{ l.preview && <Pill tone="green">{ __( 'Free preview', 'wemisc-lms' ) }</Pill> }
										<Slot name="WemiscCourseBuilderLessonActions" fillProps={ { lesson: l, beforeLeave } } />
										<button type="button" className="wl-icon-btn" aria-haspopup="dialog" onClick={ () => editLesson( si, li ) } aria-label={ __( 'Edit lesson', 'wemisc-lms' ) } title={ __( 'Edit lesson', 'wemisc-lms' ) }><Icon name="pencil" /></button>
										<button type="button" className="wl-icon-btn is-danger" onClick={ () => removeLesson( si, li ) } aria-label={ __( 'Delete lesson', 'wemisc-lms' ) } title={ __( 'Delete lesson', 'wemisc-lms' ) }><Icon name="trash" /></button>
									</div>
								) ) }
								<div className="wl-section-foot">
									<button type="button" className="wl-btn wl-btn-dashed" aria-haspopup="dialog" onClick={ () => setModal( si ) }>+ { __( 'Lesson', 'wemisc-lms' ) }</button>
								</div>
							</>
						) }
					</div>
				);
			} ) }
			{ modal !== null && (
				<LessonModal
					section={ sprintf( __( 'Chapter %1$d: %2$s', 'wemisc-lms' ), modal + 1, sections[ modal ].title ) }
					onClose={ () => setModal( null ) }
					onSave={ ( l ) => addLesson( modal, l ) }
				/>
			) }
			{ edit && (
				<LessonModal
					section={ sprintf( __( 'Chapter %1$d: %2$s', 'wemisc-lms' ), edit.si + 1, sections[ edit.si ].title ) }
					lesson={ sections[ edit.si ].lessons[ edit.li ] }
					onClose={ () => setEdit( null ) }
					onSave={ ( l ) => saveLesson( edit.si, edit.li, l ) }
				/>
			) }
		</section>
	);
}

function Info( { course, update, beforeLeave } ) {
	const lines = ( arr ) => ( arr || [] ).join( '\n' );
	return (
		<section className="wl-main">
			<div className="wl-card wl-card-p20">
				<h2>{ __( 'Course info', 'wemisc-lms' ) }</h2>
				<Field label={ __( 'Description', 'wemisc-lms' ) } help={ course.has_content ? __( 'The full description is written in the block editor.', 'wemisc-lms' ) : __( 'Write the full description in the block editor: text, images and embeds.', 'wemisc-lms' ) }>
					<div>
						<button type="button" className="wl-btn" onClick={ async () => {
							await beforeLeave();
							window.location = course.edit_content;
						} }><Icon name="pencil" />{ __( 'Edit description in block editor', 'wemisc-lms' ) }</button>
					</div>
				</Field>
				<Field label={ __( 'Short description', 'wemisc-lms' ) } htmlFor="wl-excerpt" help={ __( 'Shown in course grids and search results.', 'wemisc-lms' ) }>
					<textarea id="wl-excerpt" className="wl-textarea" rows="3" value={ course.excerpt } onChange={ ( e ) => update( { excerpt: e.target.value } ) } />
				</Field>
				<Field label={ __( "What you'll learn", 'wemisc-lms' ) } htmlFor="wl-learn" help={ __( 'One point per line.', 'wemisc-lms' ) }>
					<textarea id="wl-learn" className="wl-textarea" rows="5" value={ lines( course.learn ) } onChange={ ( e ) => update( { learn: e.target.value.split( '\n' ) } ) } />
				</Field>
				<Field label={ __( 'Requirements', 'wemisc-lms' ) } htmlFor="wl-req" help={ __( 'One per line.', 'wemisc-lms' ) }>
					<textarea id="wl-req" className="wl-textarea" rows="3" value={ lines( course.requirements ) } onChange={ ( e ) => update( { requirements: e.target.value.split( '\n' ) } ) } />
				</Field>
				<Field label={ __( 'Intro video URL', 'wemisc-lms' ) } htmlFor="wl-intro" help={ __( 'YouTube, Vimeo or an MP4 link. Shown on the course page.', 'wemisc-lms' ) }>
					<input id="wl-intro" className="wl-input" type="url" placeholder="https://" value={ course.intro_video } onChange={ ( e ) => update( { intro_video: e.target.value } ) } />
				</Field>
				<Slot name="WemiscCourseBuilderInfo" fillProps={ { course, update } } />
			</div>
		</section>
	);
}

function Sidebar( { course, update } ) {
	const paid = course.price_type !== 'free';
	const lessons = course.sections.reduce( ( n, s ) => n + s.lessons.length, 0 );
	const toggleCat = ( id, on ) => update( { categories: on ? [ ...course.categories, id ] : course.categories.filter( ( c ) => c !== id ) } );
	const pickImage = () => {
		const frame = window.wp.media( { title: __( 'Course image', 'wemisc-lms' ), library: { type: 'image' }, multiple: false } );
		frame.on( 'select', () => {
			const a = frame.state().get( 'selection' ).first().toJSON();
			update( { thumbnail: { id: a.id, url: a.sizes?.medium_large?.url || a.sizes?.medium?.url || a.url } } );
		} );
		frame.open();
	};
	return (
		<aside className="wl-aside">
			<div className="wl-card">
				<h3>{ __( 'Course status', 'wemisc-lms' ) }</h3>
				<div className="wl-kv"><span>{ __( 'Status', 'wemisc-lms' ) }</span><strong>{ course.status === 'publish' ? __( 'Published', 'wemisc-lms' ) : __( 'Draft', 'wemisc-lms' ) }</strong></div>
				<div className="wl-kv"><span>{ __( 'Lessons', 'wemisc-lms' ) }</span><strong>{ lessons }</strong></div>
				<div className="wl-kv"><span>{ __( 'Enrolled', 'wemisc-lms' ) }</span><strong>{ sprintf( _n( '%d student', '%d students', course.students, 'wemisc-lms' ), course.students ) }</strong></div>
			</div>

			<div className="wl-card">
				<h3>{ __( 'Pricing', 'wemisc-lms' ) }</h3>
				<div className="wl-seg" role="radiogroup" aria-label={ __( 'Pricing model', 'wemisc-lms' ) }>
					{ Object.entries( data.priceTypes ).map( ( [ value, label ] ) => (
						<button key={ value } type="button" role="radio" aria-checked={ course.price_type === value } onClick={ () => update( { price_type: value } ) }>{ label }</button>
					) ) }
				</div>
				{ paid ? (
					<>
						{ ! data.woo && (
							<p className="wl-note wl-note-warn">
								{ __( 'Paid courses are sold through WooCommerce.', 'wemisc-lms' ) } <a href={ data.wooInstall }>{ __( 'Install WooCommerce', 'wemisc-lms' ) }</a>
							</p>
						) }
						<div className="wl-row">
							<Field label={ data.currency ? sprintf( __( 'Price (%s)', 'wemisc-lms' ), data.currency ) : __( 'Price', 'wemisc-lms' ) } htmlFor="wl-price">
								<input id="wl-price" className="wl-input" type="text" inputMode="decimal" placeholder="0.00" value={ course.price } onChange={ ( e ) => update( { price: e.target.value } ) } />
							</Field>
							<Field label={ __( 'Sale price', 'wemisc-lms' ) } htmlFor="wl-sale">
								<input id="wl-sale" className="wl-input" type="text" inputMode="decimal" placeholder={ __( 'Optional', 'wemisc-lms' ) } value={ course.sale_price } onChange={ ( e ) => update( { sale_price: e.target.value } ) } />
							</Field>
						</div>
						{ course.product_id > 0 && <p className="wl-help">{ sprintf( __( 'Linked WooCommerce product #%d', 'wemisc-lms' ), course.product_id ) }</p> }
					</>
				) : (
					<p className="wl-note">{ __( 'Anyone can enrol without paying. Students still need an account to track progress.', 'wemisc-lms' ) }</p>
				) }
				<Slot name="WemiscCourseBuilderPricing" fillProps={ { course, update } } />
			</div>

			<div className="wl-card">
				<h3>{ __( 'Course image', 'wemisc-lms' ) }</h3>
				<div className={ 'wl-image-drop' + ( course.thumbnail ? ' has-image' : '' ) }>
					{ course.thumbnail ? (
						<img src={ course.thumbnail.url } alt="" />
					) : (
						<>
							<Icon name="image" size={ 24 } />
							<button type="button" className="wl-btn wl-btn-sm" onClick={ pickImage }>{ __( 'Set course image', 'wemisc-lms' ) }</button>
							<span>{ __( '1280 × 720 recommended', 'wemisc-lms' ) }</span>
						</>
					) }
				</div>
				{ course.thumbnail && (
					<div className="wl-actions">
						<button type="button" className="wl-btn wl-btn-sm" onClick={ pickImage }>{ __( 'Replace', 'wemisc-lms' ) }</button>
						<button type="button" className="wl-btn wl-btn-sm wl-btn-danger" onClick={ () => update( { thumbnail: null } ) }>{ __( 'Remove', 'wemisc-lms' ) }</button>
					</div>
				) }
			</div>

			<div className="wl-card">
				<h3>{ __( 'Course details', 'wemisc-lms' ) }</h3>
				<Field label={ __( 'Level', 'wemisc-lms' ) } htmlFor="wl-level">
					<select id="wl-level" className="wl-select" value={ course.level } onChange={ ( e ) => update( { level: parseInt( e.target.value, 10 ) } ) }>
						<option value={ 0 }>—</option>
						{ data.levels.map( ( t ) => <option key={ t.id } value={ t.id }>{ t.name }</option> ) }
					</select>
				</Field>
				<div className="wl-field">
					<span className="wl-label">{ __( 'Categories', 'wemisc-lms' ) }</span>
					{ data.categories.length ? (
						<div className="wl-cats">
							{ data.categories.map( ( t ) => (
								<label key={ t.id } className="wl-check">
									<input type="checkbox" checked={ course.categories.includes( t.id ) } onChange={ ( e ) => toggleCat( t.id, e.target.checked ) } />
									{ ( t.parent ? '— ' : '' ) + t.name }
								</label>
							) ) }
						</div>
					) : (
						<p className="wl-help">{ __( 'No categories yet.', 'wemisc-lms' ) } <a href="edit-tags.php?taxonomy=wemisc_category&post_type=wemisc_course">{ __( 'Add one', 'wemisc-lms' ) }</a></p>
					) }
				</div>
				<label className="wl-check" style={ { opacity: 0.7, cursor: 'default' } }>
					<input type="checkbox" disabled />
					{ __( 'Issue certificate on completion', 'wemisc-lms' ) } <ProBadge />
				</label>
			</div>
			<Slot name="WemiscCourseBuilderSidebar" fillProps={ { course, update } } />
		</aside>
	);
}

function Builder() {
	const [ course, setCourse ] = useState( data.course );
	const [ tab, setTab ] = useState( 'curriculum' );
	const [ dirty, setDirty ] = useState( false );
	const [ saving, setSaving ] = useState( false );
	const [ error, setError ] = useState( '' );
	const [ savedAt, setSavedAt ] = useState( null );
	const version = useRef( 0 );
	const live = useRef( { course, dirty, saving } );
	live.current = { course, dirty, saving };

	const update = ( patch, markDirty = true ) => {
		version.current++;
		setCourse( ( c ) => ( { ...c, ...patch } ) );
		if ( markDirty ) {
			setDirty( true );
		}
	};

	const save = async ( status ) => {
		const c = live.current.course;
		const v = version.current;
		setSaving( true );
		setError( '' );
		try {
			const res = await api( `courses/${ c.id }`, 'POST', {
				...c,
				status: status || undefined,
				sections: c.sections.map( ( s ) => ( { id: s.id, title: s.title, lessons: s.lessons.map( ( l ) => l.id ) } ) ),
			} );
			if ( v === version.current ) {
				setCourse( res );
				setDirty( false );
			} else {
				setCourse( ( cur ) => ( { ...cur, status: res.status, view_url: res.view_url, product_id: res.product_id } ) );
			}
			setSavedAt( new Date() );
		} catch ( e ) {
			setError( e.message || __( 'Could not save.', 'wemisc-lms' ) );
		}
		setSaving( false );
	};
	const saveIfDirty = () => ( live.current.dirty && ! live.current.saving ? save() : Promise.resolve() );

	// Autosave every 30 seconds; warn before leaving with unsaved changes.
	useEffect( () => {
		const t = setInterval( saveIfDirty, 30000 );
		const warn = ( e ) => {
			if ( live.current.dirty ) {
				e.preventDefault();
				e.returnValue = '';
			}
		};
		window.addEventListener( 'beforeunload', warn );
		return () => {
			clearInterval( t );
			window.removeEventListener( 'beforeunload', warn );
		};
	}, [] );

	const switchTab = ( t ) => {
		saveIfDirty();
		setTab( t );
	};
	const beforeLeave = async () => {
		await saveIfDirty();
		setDirty( false );
	};
	const published = course.status === 'publish';
	const tabs = [ [ 'curriculum', __( 'Curriculum', 'wemisc-lms' ) ], [ 'info', __( 'Course info', 'wemisc-lms' ) ] ];

	return (
		<div className="wl-page">
			<div style={ { display: 'flex', flexDirection: 'column', gap: 12 } }>
				<div className="wl-crumb"><a href={ data.coursesUrl }>{ __( 'Courses', 'wemisc-lms' ) }</a> / { __( 'Edit course', 'wemisc-lms' ) }</div>
				<div className="wl-toolbar">
					<div style={ { flex: '999 1 420px', minWidth: 0, display: 'flex', alignItems: 'center', gap: 12 } }>
						<label htmlFor="wl-course-title" className="wl-sr">{ __( 'Course title', 'wemisc-lms' ) }</label>
						<input id="wl-course-title" className="wl-title-input" type="text" value={ course.title } placeholder={ __( 'Course title', 'wemisc-lms' ) } onChange={ ( e ) => update( { title: e.target.value } ) } />
						<Pill tone={ published ? 'green' : 'amber' }>{ published ? __( 'Published', 'wemisc-lms' ) : __( 'Draft', 'wemisc-lms' ) }</Pill>
					</div>
					<div className="wl-actions">
						<span className="wl-saved" aria-live="polite">{ saving ? __( 'Saving…', 'wemisc-lms' ) : dirty ? __( 'Unsaved changes', 'wemisc-lms' ) : savedAt ? __( 'All changes saved', 'wemisc-lms' ) : '' }</span>
						<a className="wl-btn" href={ course.view_url } target="_blank" rel="noreferrer">{ __( 'Preview', 'wemisc-lms' ) }</a>
						<button type="button" className="wl-btn" onClick={ () => save( 'draft' ) } disabled={ saving }>{ published ? __( 'Switch to draft', 'wemisc-lms' ) : __( 'Save draft', 'wemisc-lms' ) }</button>
						<button type="button" className="wl-btn wl-btn-primary" onClick={ () => save( 'publish' ) } disabled={ saving || ! course.title.trim() }>{ published ? __( 'Update', 'wemisc-lms' ) : __( 'Publish', 'wemisc-lms' ) }</button>
					</div>
				</div>
			</div>
			{ error && <Message onClose={ () => setError( '' ) }>{ error }</Message> }
			<nav className="wl-tabs" role="tablist" aria-label={ __( 'Course editor sections', 'wemisc-lms' ) }>
				{ tabs.map( ( [ k, label ] ) => (
					<button type="button" role="tab" key={ k } aria-selected={ tab === k } onClick={ () => switchTab( k ) }>{ label }</button>
				) ) }
			</nav>
			<div className="wl-layout">
				{ tab === 'curriculum' && <Curriculum courseId={ course.id } sections={ course.sections } setSections={ ( sections, markDirty = true ) => update( { sections }, markDirty ) } beforeLeave={ beforeLeave } /> }
				{ tab === 'info' && <Info course={ course } update={ update } beforeLeave={ beforeLeave } /> }
				<Sidebar course={ course } update={ update } />
			</div>
			<Slot name="WemiscCourseBuilderMain" fillProps={ { course, update, tab } } />
		</div>
	);
}

mount( Builder );
