import { ConfigProvider } from 'antd';
import ruRU from 'antd/locale/ru_RU';
import i18n from 'i18next';
import * as React from 'react';
import { I18nextProvider, initReactI18next } from 'react-i18next';

if ( ! i18n.isInitialized ) {
	i18n.use( initReactI18next ).init( {
		lng: 'ru',
		fallbackLng: 'ru',
		resources: {
			ru: {
				translation: {
					'Component.Modal.Btn.Ok': 'OK',
					'Component.Modal.Btn.Cancel': 'Отмена',
				},
			},
		},
		interpolation: {
			escapeValue: false,
		},
	} );
}

type AppProvidersProps = {
	children: React.ReactNode;
};

export const AppProviders = ( { children }: AppProvidersProps ) => (
	<I18nextProvider i18n={ i18n }>
		<ConfigProvider locale={ ruRU }>{ children }</ConfigProvider>
	</I18nextProvider>
);
