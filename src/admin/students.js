/**
 * Students: stats, filter tabs, search, course filter, enrol dialog, detail view.
 */
import { useState, useEffect } from '@wordpress/element';
import { __, sprintf, _n } from '@wordpress/i18n';
import { Slot } from '@wordpress/components';
import { api, data, mount, date, ago, Icon, Pill, Progress, PageHead, Stat, Message, Modal, Field, Loading, initials, avatarColor } from './common';

const STATUS = {
	active: [ 'blue', __( 'Active', 'wemisc-lms' ) ],
	completed: [ 'green', __( 'Completed', 'wemisc-lms' ) ],
	inactive: [ 'gray', __( 'Inactive', 'wemisc-lms' ) ],
};
const ENROL_STATUS = {
	active: [ 'blue', __( 'Learning', 'wemisc-lms' ) ],
	completed: [ 'green', __( 'Completed', 'wemisc-lms' ) ],
	cancelled: [ 'gray', __( 'Unenrolled', 'wemisc-lms' ) ],
};

const Avatar = ( { id, name } ) => (
	<span className="wl-avatar" style={ { background: avatarColor( id ) + '1A', color: avatarColor( id ) } }>{ initials( name ) }</span>
);

const CourseSelect = ( { id, value, onChange, first } ) => (
	<select id={ id } className="wl-select" value={ value } onChange={ ( e ) => onChange( parseInt( e.target.value, 10 ) ) }>
		<option value={ 0 }>{ first }</option>
		{ data.courses.map( ( c ) => <option key={ c.id } value={ c.id }>{ c.title }</option> ) }
	</select>
);

function EnrolModal( { onClose, onDone, user } ) {
	const [ who, setWho ] = useState( user ? String( user.id ) : '' );
	const [ course, setCourse ] = useState( 0 );
	const [ err, setErr ] = useState( '' );
	const [ busy, setBusy ] = useState( false );
	const submit = async ( e ) => {
		e.preventDefault();
		setBusy( true );
		setErr( '' );
		try {
			await api( 'enrolments', 'POST', { user: who, course } );
			onDone();
		} catch ( ex ) {
			setErr( ex.message );
			setBusy( false );
		}
	};
	return (
		<Modal
			title={ __( 'Enrol student', 'wemisc-lms' ) }
			subtitle={ user ? user.name : __( 'Give an existing user access to a course.', 'wemisc-lms' ) }
			onClose={ onClose }
			footer={
				<>
					<button type="button" className="wl-btn" onClick={ onClose }>{ __( 'Cancel', 'wemisc-lms' ) }</button>
					<button type="submit" form="wl-enrol-form" className="wl-btn wl-btn-primary" disabled={ busy || ! who || ! course }>{ __( 'Enrol', 'wemisc-lms' ) }</button>
				</>
			}
		>
			<form id="wl-enrol-form" onSubmit={ submit } style={ { display: 'contents' } }>
				{ err && <Message>{ err }</Message> }
				{ ! user && (
					<Field label={ __( 'Email or username', 'wemisc-lms' ) } htmlFor="wl-who" help={ __( 'The person needs a user account on this site.', 'wemisc-lms' ) }>
						<input id="wl-who" className="wl-input" type="text" autoFocus value={ who } onChange={ ( e ) => setWho( e.target.value ) } />
					</Field>
				) }
				<Field label={ __( 'Course', 'wemisc-lms' ) } htmlFor="wl-enrol-course">
					<CourseSelect id="wl-enrol-course" value={ course } onChange={ setCourse } first={ __( 'Choose a course…', 'wemisc-lms' ) } />
				</Field>
			</form>
		</Modal>
	);
}

function Detail( { id, onBack } ) {
	const [ s, setS ] = useState( null );
	const [ enrol, setEnrol ] = useState( false );
	const load = () => api( `students/${ id }` ).then( setS );
	useEffect( () => {
		load();
	}, [ id ] );
	if ( ! s ) {
		return <Loading />;
	}
	const unenrol = async ( courseId, title ) => {
		if ( window.confirm( sprintf( __( 'Remove %1$s from "%2$s"? Their progress is kept.', 'wemisc-lms' ), s.name, title ) ) ) {
			await api( 'enrolments', 'DELETE', { user: s.id, course: courseId } );
			load();
		}
	};
	return (
		<div className="wl-page">
			<div className="wl-page-head">
				<div className="wl-page-head-text">
					<div className="wl-crumb"><a href="#" onClick={ ( e ) => {
						e.preventDefault();
						onBack();
					} }>{ __( 'Students', 'wemisc-lms' ) }</a> / { s.name }</div>
					<div className="wl-person" style={ { marginTop: 8 } }>
						<img src={ s.avatar } width="56" height="56" alt="" />
						<div>
							<h1 style={ { margin: 0 } }>{ s.name }</h1>
							<p>{ s.email } · { sprintf( __( 'Joined %s', 'wemisc-lms' ), date( s.registered ) ) }</p>
						</div>
					</div>
				</div>
				<div className="wl-actions">
					<a className="wl-btn" href={ 'mailto:' + s.email }><Icon name="mail" />{ __( 'Email', 'wemisc-lms' ) }</a>
					<button type="button" className="wl-btn wl-btn-primary" onClick={ () => setEnrol( true ) }><Icon name="plus" />{ __( 'Enrol in a course', 'wemisc-lms' ) }</button>
				</div>
			</div>
			<h2 style={ { margin: 0, fontSize: 16, fontWeight: 600 } }>{ __( 'Courses', 'wemisc-lms' ) }</h2>
			<div className="wl-table-wrap"><div>
				<table className="wl-table">
					<thead><tr>
						<th scope="col">{ __( 'Course', 'wemisc-lms' ) }</th>
						<th scope="col">{ __( 'Progress', 'wemisc-lms' ) }</th>
						<th scope="col">{ __( 'Status', 'wemisc-lms' ) }</th>
						<th scope="col">{ __( 'Enrolled', 'wemisc-lms' ) }</th>
						<th scope="col"><span className="wl-sr">{ __( 'Actions', 'wemisc-lms' ) }</span></th>
					</tr></thead>
					<tbody>
						{ ! s.enrolments.length && <tr><td colSpan="5" className="wl-muted">{ __( 'Not enrolled in any course.', 'wemisc-lms' ) }</td></tr> }
						{ s.enrolments.map( ( e ) => {
							const st = ENROL_STATUS[ e.status ] || [ 'gray', e.status ];
							return (
								<tr key={ e.course_id }>
									<td><strong>{ e.course }</strong><span className="wl-sub">{ sprintf( __( '%1$d of %2$d lessons', 'wemisc-lms' ), e.progress.done, e.progress.total ) }</span></td>
									<td><Progress value={ e.progress.percent } tone={ e.progress.percent >= 100 ? 'is-good' : '' } /></td>
									<td><Pill tone={ st[ 0 ] }>{ st[ 1 ] }</Pill></td>
									<td>{ date( e.enrolled_at ) }</td>
									<td>{ e.status !== 'cancelled' && <button type="button" className="wl-btn wl-btn-sm wl-btn-danger" onClick={ () => unenrol( e.course_id, e.course ) }>{ __( 'Unenrol', 'wemisc-lms' ) }</button> }</td>
								</tr>
							);
						} ) }
					</tbody>
				</table>
			</div></div>
			<Slot name="WemiscStudentDetail" fillProps={ { student: s } } />
			{ enrol && <EnrolModal user={ s } onClose={ () => setEnrol( false ) } onDone={ () => {
				setEnrol( false );
				load();
			} } /> }
		</div>
	);
}

function Students() {
	const params = new URLSearchParams( window.location.search );
	const [ course, setCourse ] = useState( parseInt( params.get( 'course' ) || 0, 10 ) );
	const [ status, setStatus ] = useState( 'all' );
	const [ search, setSearch ] = useState( '' );
	const [ page, setPage ] = useState( 1 );
	const [ list, setList ] = useState( null );
	const [ open, setOpen ] = useState( 0 );
	const [ enrol, setEnrol ] = useState( false );
	const [ err, setErr ] = useState( '' );

	const load = () =>
		api( `students?search=${ encodeURIComponent( search ) }&course=${ course }&status=${ status }&page=${ page }` )
			.then( setList )
			.catch( ( e ) => setErr( e.message ) );
	useEffect( () => {
		const t = setTimeout( load, search ? 250 : 0 );
		return () => clearTimeout( t );
	}, [ search, course, status, page ] );

	if ( open ) {
		return <Detail id={ open } onBack={ () => {
			setOpen( 0 );
			load();
		} } />;
	}
	const c = list ? list.counts : {};
	const tabs = [
		[ 'all', __( 'All', 'wemisc-lms' ) ],
		[ 'active', __( 'Active', 'wemisc-lms' ) ],
		[ 'completed', __( 'Completed', 'wemisc-lms' ) ],
		[ 'inactive', __( 'Inactive', 'wemisc-lms' ) ],
	];
	const reset = ( fn ) => ( v ) => {
		fn( v );
		setPage( 1 );
	};

	return (
		<div className="wl-page">
			<PageHead title={ __( 'Students', 'wemisc-lms' ) } desc={ __( 'See who is enrolled, how far they are, and enrol students by hand.', 'wemisc-lms' ) }>
				<Slot name="WemiscStudentsActions" fillProps={ { course, search, status } } />
				<button type="button" className="wl-btn wl-btn-primary" onClick={ () => setEnrol( true ) }><Icon name="plus" />{ __( 'Enrol student', 'wemisc-lms' ) }</button>
			</PageHead>
			{ err && <Message onClose={ () => setErr( '' ) }>{ err }</Message> }
			{ list && (
				<div className="wl-stats">
					<Stat icon="users" tone="indigo" label={ __( 'Total students', 'wemisc-lms' ) } value={ c.all.toLocaleString() } note={ course ? __( 'In this course', 'wemisc-lms' ) : __( 'Across all courses', 'wemisc-lms' ) } />
					<Stat icon="activity" tone="teal" label={ __( 'Active this week', 'wemisc-lms' ) } value={ c.active.toLocaleString() } note={ __( 'Opened a lesson in the last 7 days', 'wemisc-lms' ) } />
					<Stat icon="award" tone="amber" label={ __( 'Completed a course', 'wemisc-lms' ) } value={ c.completed.toLocaleString() } note={ __( 'Finished at least one course', 'wemisc-lms' ) } />
				</div>
			) }
			<div className="wl-toolbar">
				<nav className="wl-filters" aria-label={ __( 'Filter', 'wemisc-lms' ) }>
					{ tabs.map( ( [ k, label ] ) => (
						<button key={ k } type="button" aria-pressed={ status === k } onClick={ () => reset( setStatus )( k ) }>
							{ label }{ list && <small>({ c[ k ] })</small> }
						</button>
					) ) }
				</nav>
				<div className="wl-toolbar-end">
					<div className="wl-search">
						<Icon name="search" />
						<label htmlFor="wl-student-search" className="wl-sr">{ __( 'Search by name or email', 'wemisc-lms' ) }</label>
						<input id="wl-student-search" className="wl-input" type="search" placeholder={ __( 'Search by name or email', 'wemisc-lms' ) } value={ search } onChange={ ( e ) => reset( setSearch )( e.target.value ) } />
					</div>
					<label htmlFor="wl-student-course" className="wl-sr">{ __( 'Course', 'wemisc-lms' ) }</label>
					<div style={ { width: 240 } }>
						<CourseSelect id="wl-student-course" value={ course } onChange={ reset( setCourse ) } first={ __( 'All courses', 'wemisc-lms' ) } />
					</div>
				</div>
			</div>
			{ ! list ? (
				<Loading />
			) : (
				<div className="wl-table-wrap"><div>
					<table className="wl-table" aria-label={ __( 'Students', 'wemisc-lms' ) }>
						<thead><tr>
							<th scope="col">{ __( 'Student', 'wemisc-lms' ) }</th>
							<th scope="col">{ __( 'Courses', 'wemisc-lms' ) }</th>
							<th scope="col">{ course ? __( 'Progress', 'wemisc-lms' ) : __( 'Average progress', 'wemisc-lms' ) }</th>
							<th scope="col">{ __( 'Last active', 'wemisc-lms' ) }</th>
							<th scope="col">{ __( 'Status', 'wemisc-lms' ) }</th>
							<th scope="col"><span className="wl-sr">{ __( 'Actions', 'wemisc-lms' ) }</span></th>
						</tr></thead>
						<tbody>
							{ ! list.items.length && <tr><td colSpan="6" className="wl-muted" style={ { textAlign: 'center', padding: 32 } }>{ __( 'No students found.', 'wemisc-lms' ) }</td></tr> }
							{ list.items.map( ( s ) => {
								const st = STATUS[ s.status ] || STATUS.inactive;
								return (
									<tr key={ s.id }>
										<td>
											<div className="wl-title-cell">
												<Avatar id={ s.id } name={ s.name } />
												<div><strong>{ s.name }</strong><span className="wl-sub">{ s.email }</span></div>
											</div>
										</td>
										<td>{ s.courses }</td>
										<td><Progress value={ s.progress } tone={ s.progress >= 100 ? 'is-good' : '' } /></td>
										<td>{ ago( s.last_active ) }</td>
										<td><Pill tone={ st[ 0 ] }>{ st[ 1 ] }</Pill></td>
										<td>
											<div style={ { display: 'flex' } }>
												<button type="button" className="wl-icon-btn" style={ { width: 40, height: 40 } } onClick={ () => setOpen( s.id ) } aria-label={ __( 'View student', 'wemisc-lms' ) } title={ __( 'View student', 'wemisc-lms' ) }><Icon name="eye" /></button>
												<a className="wl-icon-btn" style={ { width: 40, height: 40 } } href={ 'mailto:' + s.email } aria-label={ __( 'Email student', 'wemisc-lms' ) } title={ __( 'Email student', 'wemisc-lms' ) }><Icon name="mail" /></a>
											</div>
										</td>
									</tr>
								);
							} ) }
						</tbody>
					</table>
				</div></div>
			) }
			{ list && list.pages > 1 && (
				<div className="wl-toolbar">
					<span className="wl-help">{ sprintf( _n( '%d student', '%d students', list.total, 'wemisc-lms' ), list.total ) }</span>
					<div className="wl-toolbar-end">
						<button type="button" className="wl-btn wl-btn-sm" disabled={ page <= 1 } onClick={ () => setPage( page - 1 ) }>{ __( 'Previous', 'wemisc-lms' ) }</button>
						<span className="wl-help">{ sprintf( __( 'Page %1$d of %2$d', 'wemisc-lms' ), page, list.pages ) }</span>
						<button type="button" className="wl-btn wl-btn-sm" disabled={ page >= list.pages } onClick={ () => setPage( page + 1 ) }>{ __( 'Next', 'wemisc-lms' ) }</button>
					</div>
				</div>
			) }
			{ enrol && <EnrolModal onClose={ () => setEnrol( false ) } onDone={ () => {
				setEnrol( false );
				load();
			} } /> }
		</div>
	);
}

mount( Students );
