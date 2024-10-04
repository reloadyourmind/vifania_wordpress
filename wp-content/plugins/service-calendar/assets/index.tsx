import {registerBlockType} from '@wordpress/blocks';
import {__} from '@wordpress/i18n';
import { createRoot } from 'react-dom/client';
import edit from './edit';
import save from './save';

// @ts-ignore
registerBlockType( 'vifania/service-calendar', {
	title: __( 'Service Calendar', 'vifania' ),
	description: __(
		'An example typescript block.',
		'vifania'
	),
	category: 'widgets',
	icon: 'calendar-alt',
	supports: {
		html: true,
	},
	attributes: null,
	edit,
	save,
} );

import {Calendar} from "./components/Calendar/Calendar";

window.addEventListener('DOMContentLoaded', () => {
	const calendar = document.querySelector(
		'.wp-block-vifania-service-calendar'
	);
	const root = createRoot(calendar!); // createRoot(container!) if you use TypeScript
	root.render(<Calendar/>);
});


