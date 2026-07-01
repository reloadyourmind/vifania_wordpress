import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';
import metadata from '../block.json';
import edit from './edit';
import save from './save';

registerBlockType( metadata.name, {
	...metadata,
	title: __( 'Donate Button', 'vifania' ),
	description: __(
		'Button that opens donation details dialog.',
		'vifania'
	),
	edit,
	save,
} );
