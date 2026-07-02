import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';
import metadata from '../block.json';
import edit from './edit';
import save from './save';

registerBlockType( metadata.name, {
	...metadata,
	title: __( 'Кнопка «Пожертвовать»', 'vifania' ),
	description: __(
		'Кнопка с диалогом банковских реквизитов для пожертвований.',
		'vifania'
	),
	category: 'vifania',
	edit,
	save,
} );
