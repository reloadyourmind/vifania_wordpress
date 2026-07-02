import '@vifania/shared/styles/index.scss';
import { useBlockProps } from '@wordpress/block-editor';
import { AppProviders } from '@vifania/shared/utils/AppProviders';
import { DonateButton } from './components/DonateButton';

const Edit = () => {
	const blockProps = useBlockProps();

	return (
		<AppProviders>
			<div { ...blockProps }>
				<DonateButton isEditor />
			</div>
		</AppProviders>
	);
};

export default Edit;
