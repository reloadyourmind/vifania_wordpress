import '@vifania/shared/styles/index.scss';
import { useBlockProps } from '@wordpress/block-editor';
import { AppProviders } from '@vifania/shared/utils/AppProviders';
import { Calendar } from './components/Calendar/Calendar';

const Edit = () => {
	const blockProps = useBlockProps();

	return (
		<AppProviders>
			<div { ...blockProps }>
				<Calendar />
			</div>
		</AppProviders>
	);
};

export default Edit;
