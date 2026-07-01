import { Button, Tooltip } from 'antd';
import { DollarOutlined } from '@ant-design/icons';
import { DonationDialog } from './DonationDialog';

type DonateButtonProps = {
	isEditor?: boolean;
};

export const DonateButton = ( { isEditor = false }: DonateButtonProps ) => {
	const isSmallScreen =
		typeof window !== 'undefined' ? window.innerWidth <= 800 : false;

	const handleClick = () => {
		if ( isEditor ) {
			return;
		}

		DonationDialog.render();
	};

	return (
		<Tooltip title={ isSmallScreen ? null : 'Пожертвовать' }>
			<Button
				icon={ isSmallScreen ? <DollarOutlined /> : null }
				color="default"
				variant="outlined"
				onClick={ handleClick }
			>
				{ isSmallScreen ? null : 'Пожертвовать' }
			</Button>
		</Tooltip>
	);
};
