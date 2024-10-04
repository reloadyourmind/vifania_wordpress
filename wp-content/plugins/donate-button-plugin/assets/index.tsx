import {registerBlockType} from '@wordpress/blocks';
import {__} from '@wordpress/i18n';
import {Button} from 'antd';
import {DonationDialog} from './components/Dialogs/DonationDialog';
import { createRoot } from 'react-dom/client';

import edit from './edit';
import save from './save';

// @ts-ignore
registerBlockType('vifania/donate-button', {
	title: __('Donation button', 'vifania'),
	description: __(
		'Donation button block.',
		'vifania'
	),
	category: 'widgets',
	icon: 'money-alt',
	supports: {
		html: true,
	},
	attributes: null,
	edit,
	save,
});


window.addEventListener('DOMContentLoaded', () => {
	const button = document.querySelector(
		'.wp-block-interactive-block-donate-button'
	);
	const root = createRoot(button!); // createRoot(container!) if you use TypeScript
	root.render(
		<Button
			type="default"
			style={{ borderColor: "#008dd2", borderWidth: "2px", borderRadius: "30px", color: "#008dd2" }}
			onClick={() => {
				DonationDialog.render();
			}}
		>
			Пожертвовать
		</Button>
	);
});
