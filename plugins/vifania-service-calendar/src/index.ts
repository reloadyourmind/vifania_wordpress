import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';
import metadata from '../block.json';
import edit from './edit';
import save from './save';

registerBlockType( metadata.name, {
	...metadata,
	title: __( 'Service Calendar', 'vifania' ),
	description: __(
		'Weekly service calendar with events from WordPress.',
		'vifania'
	),
	edit,
	save,
} );
