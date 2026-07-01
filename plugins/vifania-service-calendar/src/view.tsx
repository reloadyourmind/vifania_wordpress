import { createRoot } from 'react-dom/client';
import { Calendar } from './components/Calendar/Calendar';

document.addEventListener( 'DOMContentLoaded', () => {
	const containers = document.querySelectorAll(
		'.wp-block-vifania-service-calendar'
	);

	containers.forEach( ( container ) => {
		const root = createRoot( container );
		root.render( <Calendar /> );
	} );
} );
