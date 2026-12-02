/**
 * Lesson editor sidebar (inside the native block editor):
 * type, video, length, free preview and resources.
 */
import { registerPlugin } from '@wordpress/plugins';
import * as editor from '@wordpress/editor';
import * as editPost from '@wordpress/edit-post';
import { useSelect, useDispatch } from '@wordpress/data';
import { __ } from '@wordpress/i18n';
import { Button, TextControl, SelectControl, ToggleControl } from '@wordpress/components';

// PluginDocumentSettingPanel moved from edit-post to editor in WP 6.6.
const Panel = editor.PluginDocumentSettingPanel || editPost.PluginDocumentSettingPanel;
const cfg = window.wemiscLesson || {};

function LessonPanel() {
	const meta = useSelect( ( s ) => s( 'core/editor' ).getEditedPostAttribute( 'meta' ) || {} );
	const { editPost: edit } = useDispatch( 'core/editor' );
	const set = ( patch ) => edit( { meta: patch } );
	const resources = meta._wemisc_resources || [];
	const setRes = ( list ) => set( { _wemisc_resources: list } );

	const pickFile = ( i ) => {
		const frame = window.wp.media( { title: __( 'Choose a file', 'wemisc-lms' ), multiple: false } );
		frame.on( 'select', () => {
			const a = frame.state().get( 'selection' ).first().toJSON();
			setRes( resources.map( ( r, j ) => ( j === i ? { title: r.title || a.title, url: a.url } : r ) ) );
		} );
		frame.open();
	};

	return (
		<>
			<Panel name="wemisc-lesson" title={ __( 'Lesson settings', 'wemisc-lms' ) } initialOpen>
				{ cfg.builderUrl && (
					<p>
						<a href={ cfg.builderUrl }>← { cfg.course || __( 'Course builder', 'wemisc-lms' ) }</a>
					</p>
				) }
				<SelectControl
					label={ __( 'Type', 'wemisc-lms' ) }
					value={ meta._wemisc_type }
					options={ Object.entries( cfg.types || {} ).map( ( [ value, label ] ) => ( { value, label } ) ) }
					onChange={ ( v ) => set( { _wemisc_type: v } ) }
				/>
				{ meta._wemisc_type === 'video' && (
					<>
						<SelectControl
							label={ __( 'Video source', 'wemisc-lms' ) }
							value={ meta._wemisc_video_source }
							options={ [
								{ value: 'youtube', label: 'YouTube' },
								{ value: 'vimeo', label: 'Vimeo' },
								{ value: 'url', label: __( 'Self-hosted (MP4 URL)', 'wemisc-lms' ) },
							] }
							onChange={ ( v ) => set( { _wemisc_video_source: v } ) }
						/>
						<TextControl label={ __( 'Video URL', 'wemisc-lms' ) } type="url" value={ meta._wemisc_video_url } onChange={ ( v ) => set( { _wemisc_video_url: v } ) } />
					</>
				) }
				<TextControl label={ __( 'Length (mm:ss)', 'wemisc-lms' ) } value={ meta._wemisc_duration } onChange={ ( v ) => set( { _wemisc_duration: v } ) } />
				<ToggleControl label={ __( 'Free preview', 'wemisc-lms' ) } checked={ !! meta._wemisc_preview } onChange={ ( v ) => set( { _wemisc_preview: v } ) } />
			</Panel>

			<Panel name="wemisc-resources" title={ __( 'Resources', 'wemisc-lms' ) }>
				{ resources.map( ( r, i ) => (
					<div key={ i } style={ { borderBottom: '1px solid #ddd', marginBottom: 8, paddingBottom: 8 } }>
						<TextControl label={ __( 'Title', 'wemisc-lms' ) } value={ r.title } onChange={ ( title ) => setRes( resources.map( ( x, j ) => ( j === i ? { ...x, title } : x ) ) ) } />
						<TextControl label={ __( 'Link', 'wemisc-lms' ) } type="url" value={ r.url } onChange={ ( url ) => setRes( resources.map( ( x, j ) => ( j === i ? { ...x, url } : x ) ) ) } />
						<Button variant="link" onClick={ () => pickFile( i ) }>{ __( 'Choose file', 'wemisc-lms' ) }</Button>{ ' · ' }
						<Button variant="link" isDestructive onClick={ () => setRes( resources.filter( ( x, j ) => j !== i ) ) }>{ __( 'Remove', 'wemisc-lms' ) }</Button>
					</div>
				) ) }
				<Button variant="secondary" onClick={ () => setRes( [ ...resources, { title: '', url: '' } ] ) }>+ { __( 'Add resource', 'wemisc-lms' ) }</Button>
			</Panel>

		</>
	);
}

registerPlugin( 'wemisc-lesson', { render: LessonPanel } );
