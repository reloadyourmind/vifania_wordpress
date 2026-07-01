module.exports = {
	presets: [ require( '@wordpress/babel-preset-default' ) ],
	plugins: [
		[ '@babel/plugin-proposal-decorators', { version: '2023-11' } ],
	],
};
