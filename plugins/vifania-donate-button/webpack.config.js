const path = require( 'path' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

const sharedAlias = {
	'@vifania/shared': path.resolve( __dirname, '../vifania-shared/assets' ),
};

module.exports = {
	...defaultConfig,
	entry: {
		...defaultConfig.entry(),
		view: path.resolve( __dirname, 'src/view.tsx' ),
	},
	resolve: {
		...defaultConfig.resolve,
		alias: {
			...defaultConfig.resolve?.alias,
			...sharedAlias,
		},
		extensions: [ '.ts', '.tsx', ...( defaultConfig.resolve?.extensions || [] ) ],
	},
	module: {
		...defaultConfig.module,
		rules: [
			...( defaultConfig.module?.rules || [] ),
			{
				test: /\.svg$/i,
				issuer: /\.[jt]sx?$/,
				use: [ 'svg-react-loader' ],
			},
		],
	},
};
