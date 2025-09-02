import {registerBlockType} from '@wordpress/blocks';
import {__} from '@wordpress/i18n';
import { createRoot } from 'react-dom/client';
import edit from './edit';
import save from './save';

// @ts-ignore
registerBlockType( 'vifania/vifania-base', {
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
import {DonationDialog} from "./components/Dialogs/DonationDialog";
import {Button, Grid, Tooltip } from "antd";
import { DollarOutlined } from '@ant-design/icons';

window.addEventListener('DOMContentLoaded', () => {
	const isSmallScreen = window.innerWidth <= 800 // Example breakpoint
	const calendar = document.querySelector(
		'.wp-block-vifania-service-calendar'
	);
	if(calendar) {
		const root = createRoot(calendar!);
		root.render(<Calendar/>);
	}

	const donate = document.querySelector(
		'.wp-block-vifania-donate-button'
	);

	if(donate) {
		const donateBlock = createRoot(donate);
		donateBlock.render(
			<Tooltip title={isSmallScreen ? null : 'Пожертвовать'}>
				<Button
					icon={isSmallScreen ? <DollarOutlined /> : null}
					color="default"
					variant="outlined"
					onClick={() => {
						DonationDialog.render();
					}}
				>
					{isSmallScreen ? null : 'Пожертвовать'}
				</Button>
			</Tooltip>
		);
	}
});


