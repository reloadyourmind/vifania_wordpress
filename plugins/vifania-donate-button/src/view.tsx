import { createRoot } from 'react-dom/client';
import { DonateButton } from './components/DonateButton';

document.addEventListener( 'DOMContentLoaded', () => {
	const containers = document.querySelectorAll(
		'.wp-block-vifania-donate-button'
	);

	containers.forEach( ( container ) => {
		const root = createRoot( container );
		root.render( <DonateButton /> );
	} );
} );
