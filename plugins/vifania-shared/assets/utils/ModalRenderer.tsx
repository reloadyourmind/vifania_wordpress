import { ModalProps } from 'antd/lib/modal';
import * as React from 'react';
import { createRoot, Root } from 'react-dom/client';

export type ModalRendererProps<T = Record<string, unknown>> = Pick<
	ModalProps,
	'open' | 'afterClose' | 'destroyOnClose'
> & {
	onCancel(): void;
} & T;

type AdditionalProps<P> = Omit<P, keyof ModalRendererProps>;

const renderModal = <P extends ModalRendererProps>(
	Modal: React.ComponentType<P>,
	additionalProps: AdditionalProps<P> = {} as AdditionalProps<P>
) => {
	const appContainer = document.createElement( 'div' );
	const modalContainer = document.createElement( 'div' );
	document.body.appendChild( appContainer );
	document.body.appendChild( modalContainer );
	document.body.classList.remove( 'no-modal' );

	const root: Root = createRoot( appContainer );
	root.render(
		<ModalWrapper
			Modal={ Modal }
			container={ modalContainer }
			afterClose={ () => {
				setTimeout( () => {
					document.body.classList.add( 'no-modal' );
					removeElementsFromDom( [ modalContainer, appContainer ] );
					root.unmount();
				}, 0 );
			} }
			additionalProps={ additionalProps }
		/>
	);
};

function removeElementsFromDom< ElementType extends HTMLElement = HTMLElement >(
	elements: ElementType[]
) {
	elements.forEach( ( item ) => {
		if ( item.parentNode ) {
			item.parentNode.removeChild( item );
		}
	} );
}

const ModalWrapper = < P extends ModalRendererProps >( {
	Modal,
	afterClose,
	container,
	additionalProps,
}: {
	Modal: React.ComponentType< P >;
	afterClose(): void;
	container: HTMLElement;
	additionalProps: AdditionalProps< P >;
} ) => {
	const [ open, setOpen ] = React.useState( true );

	const closeModal = () => {
		setOpen( false );
		setTimeout( () => {
			afterClose();
		}, 0 );
	};

	return React.createElement( Modal, {
		open,
		onCancel: closeModal,
		getContainer: () => container,
		destroyOnClose: true,
		...additionalProps,
	} as P );
};

const makeModalRenderer = < P extends ModalRendererProps >(
	Modal: React.ComponentType< P >
) => {
	return ( additionalProps: AdditionalProps< P > = {} as AdditionalProps< P > ) =>
		renderModal( Modal, additionalProps );
};

export const addModalRenderer = < P extends ModalRendererProps >(
	Modal: React.ComponentType< P >
) => {
	return Object.assign( Modal, { render: makeModalRenderer( Modal ) } );
};
