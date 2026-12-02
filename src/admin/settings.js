/**
 * Settings: General, Pages, Course player, Access, Emails, Advanced.
 * Add-ons add tabs with the wemisc_settings_tabs PHP filter and render
 * their fields into the Slot "WemiscSettings.<tab>".
 */
import { useState, useEffect } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { Slot } from '@wordpress/components';
import { api, mount, PageHead, Field, Message, Loading, Icon, ProBadge } from './common';

const Section = ( { title, desc, children } ) => (
	<section className="wl-set">
		<div className="wl-set-intro">
			<h2>{ title }</h2>
			{ desc && <p>{ desc }</p> }
		</div>
		<div className="wl-set-body">{ children }</div>
	</section>
);

/**
 * Pro features tab: what Pro adds, with a link to get it. Nothing here is
 * locked code; the features themselves ship only in Wemisc LMS Pro.
 */
const PRO = [
	{
		icon: 'quiz',
		tone: 'indigo',
		title: __( 'Quizzes', 'wemisc-lms' ),
		desc: __( 'Test what students learned after each lesson.', 'wemisc-lms' ),
		points: [
			__( 'Single choice, multiple choice and true / false', 'wemisc-lms' ),
			__( 'Pass mark, explanations and retakes', 'wemisc-lms' ),
			__( 'Question bank, timer and random questions', 'wemisc-lms' ),
			__( 'Pass the quiz to unlock the next lesson', 'wemisc-lms' ),
		],
	},
	{
		icon: 'award',
		tone: 'amber',
		title: __( 'Certificates', 'wemisc-lms' ),
		desc: __( 'Give students a certificate when they finish a course.', 'wemisc-lms' ),
		points: [
			__( 'Drag-and-drop certificate builder', 'wemisc-lms' ),
			__( 'Your logo, signature and colours', 'wemisc-lms' ),
			__( 'PDF download on completion', 'wemisc-lms' ),
			__( 'Verification page with QR code and certificate ID', 'wemisc-lms' ),
		],
	},
	{
		icon: 'activity',
		tone: 'teal',
		title: __( 'Reports', 'wemisc-lms' ),
		desc: __( 'See how your courses sell and how students learn.', 'wemisc-lms' ),
		points: [
			__( 'Enrolments, completions and active students', 'wemisc-lms' ),
			__( 'Revenue and completion rate by course', 'wemisc-lms' ),
			__( 'Quiz analytics: hardest questions', 'wemisc-lms' ),
			__( 'Custom date ranges and CSV export', 'wemisc-lms' ),
		],
	},
];

const ProFeatures = ( { url } ) => (
	<div className="wl-pro-grid">
		{ PRO.map( ( f ) => (
			<div className="wl-card wl-card-p20 wl-pro-card" key={ f.title }>
				<div className="wl-stat-top">
					<span className={ 'wl-stat-icon wl-tone-' + f.tone }><Icon name={ f.icon } size={ 18 } /></span>
					<h2 style={ { fontSize: 16 } }>{ f.title }</h2>
					<ProBadge />
				</div>
				<p className="wl-muted" style={ { margin: 0, fontSize: 14 } }>{ f.desc }</p>
				<ul className="wl-pro-list">
					{ f.points.map( ( p ) => <li key={ p }>{ p }</li> ) }
				</ul>
				<a className="wl-btn wl-btn-primary" href={ url } target="_blank" rel="noreferrer">{ __( 'Unlock with Pro', 'wemisc-lms' ) }</a>
			</div>
		) ) }
	</div>
);

function Settings() {
	const [ s, setS ] = useState( null );
	const [ tab, setTab ] = useState( 'pages' );
	const [ saving, setSaving ] = useState( false );
	const [ notice, setNotice ] = useState( null );

	useEffect( () => {
		api( 'settings' ).then( setS ).catch( ( e ) => setNotice( { type: 'error', text: e.message } ) );
	}, [] );

	const save = async () => {
		setSaving( true );
		setNotice( null );
		try {
			setS( await api( 'settings', 'POST', s.values ) );
			setNotice( { type: 'success', text: __( 'Settings saved.', 'wemisc-lms' ) } );
		} catch ( e ) {
			setNotice( { type: 'error', text: e.message } );
		}
		setSaving( false );
	};
	const head = (
		<PageHead title={ __( 'Settings', 'wemisc-lms' ) } desc={ __( 'Control how Wemisc LMS works across your site.', 'wemisc-lms' ) }>
			<button type="button" className="wl-btn wl-btn-primary" onClick={ save } disabled={ ! s || saving }>{ saving ? __( 'Saving…', 'wemisc-lms' ) : __( 'Save changes', 'wemisc-lms' ) }</button>
		</PageHead>
	);
	if ( ! s ) {
		return <div className="wl-page">{ head }{ notice ? <Message>{ notice.text }</Message> : <Loading /> }</div>;
	}

	const v = s.values;
	const set = ( patch ) => setS( { ...s, values: { ...v, ...patch } } );
	const toggle = ( key, label, help ) => (
		<div className="wl-toggle" key={ key }>
			<div>
				<label htmlFor={ 'wl-set-' + key }>{ label }</label>
				{ help && <p>{ help }</p> }
			</div>
			<input id={ 'wl-set-' + key } type="checkbox" role="switch" checked={ !! v[ key ] } onChange={ ( e ) => set( { [ key ]: e.target.checked } ) } />
		</div>
	);
	const text = ( key, label, help, props = {} ) => (
		<Field label={ label } htmlFor={ 'wl-set-' + key } help={ help }>
			<input id={ 'wl-set-' + key } className="wl-input" type="text" value={ v[ key ] } onChange={ ( e ) => set( { [ key ]: e.target.value } ) } { ...props } />
		</Field>
	);
	const page = ( key, label, help ) => (
		<Field label={ label } htmlFor={ 'wl-set-' + key } help={ help }>
			<select id={ 'wl-set-' + key } className="wl-select" value={ v[ key ] } onChange={ ( e ) => set( { [ key ]: parseInt( e.target.value, 10 ) } ) }>
				<option value={ 0 }>—</option>
				{ s.pages.map( ( p ) => <option key={ p.id } value={ p.id }>{ p.title }</option> ) }
			</select>
		</Field>
	);
	const home = window.location.origin;

	const panels = {
		pages: (
			<>
				<Section title={ __( 'URLs', 'wemisc-lms' ) } desc={ __( 'Where courses and lessons live on your site.', 'wemisc-lms' ) }>
					<div className="wl-row">
						{ text( 'course_base', __( 'Course URL base', 'wemisc-lms' ), `${ home }/${ v.course_base }/course-name/` ) }
						{ text( 'lesson_base', __( 'Lesson URL base', 'wemisc-lms' ), `${ home }/${ v.lesson_base }/lesson-name/` ) }
					</div>
				</Section>
				<Section title={ __( 'Pages', 'wemisc-lms' ) } desc={ __( 'Pages students use. Checkout is handled by WooCommerce.', 'wemisc-lms' ) }>
					<div className="wl-row">
						{ page( 'dashboard_page', __( 'Student dashboard page', 'wemisc-lms' ), __( 'A page with the Student dashboard block or [wemisc_dashboard].', 'wemisc-lms' ) ) }
						{ page( 'courses_page', __( 'All courses page', 'wemisc-lms' ), __( 'Optional. Leave empty to use the built-in /courses/ archive.', 'wemisc-lms' ) ) }
					</div>
				</Section>
			</>
		),
		pro: <ProFeatures url={ s.proUrl } />,
		player: (
			<Section title={ __( 'Course player', 'wemisc-lms' ) } desc={ __( 'Features students see while learning.', 'wemisc-lms' ) }>
				{ toggle( 'dark_mode', __( 'Light and dark mode', 'wemisc-lms' ), __( 'Let students switch the player theme.', 'wemisc-lms' ) ) }
				{ toggle( 'pip', __( 'Picture-in-picture', 'wemisc-lms' ), __( 'Keep self-hosted videos playing in a small window. YouTube and Vimeo use their own controls.', 'wemisc-lms' ) ) }
				{ toggle( 'resume', __( 'Resume where you left off', 'wemisc-lms' ), __( 'Videos start from the last position the student watched.', 'wemisc-lms' ) ) }
				{ toggle( 'notes', __( 'Student notes', 'wemisc-lms' ), __( 'Plain-text notes saved per lesson with the video time.', 'wemisc-lms' ) ) }
			</Section>
		),
		access: (
			<Section title={ __( 'Access and progress', 'wemisc-lms' ) } desc={ __( 'Rules for moving through courses.', 'wemisc-lms' ) }>
				{ toggle( 'lessons_in_order', __( 'Lessons in order', 'wemisc-lms' ), __( 'Students must finish a lesson before the next one unlocks. Free preview lessons are always open.', 'wemisc-lms' ) ) }
			</Section>
		),
		emails: (
			<>
				<Section title={ __( 'Emails to students', 'wemisc-lms' ) } desc={ __( 'Sent automatically. Turn off any you do not want.', 'wemisc-lms' ) }>
					{ Object.entries( s.emails ).map( ( [ key, label ] ) => toggle( 'email_' + key, label ) ) }
				</Section>
				<Section title={ __( 'Sender', 'wemisc-lms' ) } desc={ __( 'Who the emails come from.', 'wemisc-lms' ) }>
					<div className="wl-row">
						{ text( 'email_from_name', __( 'From name', 'wemisc-lms' ), '', { placeholder: __( 'Site title', 'wemisc-lms' ) } ) }
						{ text( 'email_from', __( 'From address', 'wemisc-lms' ), '', { type: 'email', placeholder: __( 'WordPress default', 'wemisc-lms' ) } ) }
					</div>
				</Section>
			</>
		),
		advanced: (
			<Section title={ __( 'Data', 'wemisc-lms' ) } desc={ __( 'What happens when the plugin is deleted.', 'wemisc-lms' ) }>
				{ toggle( 'delete_data', __( 'Delete all data on uninstall', 'wemisc-lms' ), __( 'Removes courses, lessons, enrolments, progress, notes and settings when the plugin is deleted. This cannot be undone.', 'wemisc-lms' ) ) }
			</Section>
		),
	};

	return (
		<div className="wl-page">
			{ head }
			{ notice && <Message type={ notice.type } onClose={ () => setNotice( null ) }>{ notice.text }</Message> }
			<nav className="wl-tabs" role="tablist" aria-label={ __( 'Settings sections', 'wemisc-lms' ) }>
				{ Object.entries( s.tabs ).map( ( [ k, label ] ) => (
					<button type="button" role="tab" key={ k } aria-selected={ tab === k } onClick={ () => setTab( k ) }>{ label }</button>
				) ) }
			</nav>
			{ panels[ tab ] }
			<Slot name={ 'WemiscSettings.' + tab } fillProps={ { values: v, set, Section } } />
			{ tab !== 'pro' && <p className="wl-help">{ sprintf( __( 'Changes apply after you click "%s".', 'wemisc-lms' ), __( 'Save changes', 'wemisc-lms' ) ) }</p> }
		</div>
	);
}

mount( Settings );
