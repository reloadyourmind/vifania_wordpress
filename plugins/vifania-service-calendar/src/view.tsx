import '@vifania/shared/styles/index.scss';
import { AppProviders } from '@vifania/shared/utils/AppProviders';
import domReady from '@wordpress/dom-ready';
import { createRoot } from 'react-dom/client';
import { Calendar } from './components/Calendar/Calendar';

domReady( () => {
	document
		.querySelectorAll( '.wp-block-vifania-service-calendar' )
		.forEach( ( container ) => {
			if ( container.hasAttribute( 'data-vifania-hydrated' ) ) {
				return;
			}

			container.setAttribute( 'data-vifania-hydrated', 'true' );
			const root = createRoot( container );
			root.render(
				<AppProviders>
					<Calendar />
				</AppProviders>
			);
		} );
} );
