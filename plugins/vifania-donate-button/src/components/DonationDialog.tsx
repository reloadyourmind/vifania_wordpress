import { Col, Row } from 'antd';
import { DataView } from '@vifania/shared/components/DataView/DataView';
import { Modal } from '@vifania/shared/components/Modal/Modal';
import { CloseOutlined } from '@ant-design/icons';
import {
	addModalRenderer,
	ModalRendererProps,
} from '@vifania/shared/utils/ModalRenderer';
import { observer } from 'mobx-react-lite';

export const DonationDialogFn = observer( ( { ...props }: ModalRendererProps ) => {
	return (
		<Modal
			title="Реквизиты для пожертвования:"
			// Use a proper React node for the close icon to avoid data-URI tag issues.
			closeIcon={<CloseOutlined />}
			footer={ false }
			width={ 800 }
			{ ...props }
		>
			<Row gutter={ [ 16, 16 ] }>
				<Col xs={ 24 }>
					<DataView
						label="Получатель платежа:"
						value="Религиозная община христиан веры евангельской «Церковь Вифания»"
					/>
				</Col>
				<Col xs={ 24 }>
					<DataView
						label="Банковские реквизиты:"
						value="р/с BY97ALFA30152765780010270000 в ЗАО «Альфа-Банк» г. Минск, ул. Сурганова, 43-47"
					/>
				</Col>
				<Col xs={ 24 }>
					<DataView
						label="Код:"
						value="ALFABY2X"
						align="horizontal"
					/>
				</Col>
				<Col xs={ 24 }>
					<DataView
						label="УНН:"
						value="100736846"
						align="horizontal"
					/>
				</Col>
				<Col xs={ 24 }>
					<DataView
						label="ОКПО:"
						value="37355726"
						align="horizontal"
					/>
				</Col>
				<Col xs={ 24 }>
					<DataView
						label="Назначение платежа:"
						value="Добровольные пожертвования для ведения уставной деятельности"
					/>
				</Col>
			</Row>
		</Modal>
	);
} );

export const DonationDialog = addModalRenderer( DonationDialogFn );
