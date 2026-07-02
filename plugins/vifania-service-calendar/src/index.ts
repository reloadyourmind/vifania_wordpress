import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';
import metadata from '../block.json';
import edit from './edit';
import save from './save';

registerBlockType( metadata.name, {
	...metadata,
	title: __( 'Календарь служений', 'vifania' ),
	description: __(
		'Недельный календарь служений с событиями из Google Calendar.',
		'vifania'
	),
	category: 'vifania',
	edit,
	save,
} );
