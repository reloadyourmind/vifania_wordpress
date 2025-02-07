const path = require("path");
const defaultConfig = require("@wordpress/scripts/config/webpack.config");

module.exports = {
	...defaultConfig,
	entry: "./assets/index.tsx",
	module: {
		...defaultConfig.module,
		rules: [
			{
				test: /\.(js|ts)x?$/,
				exclude: /node_modules/,
				use: [
					{
						loader: "babel-loader",
						options: {
							presets: [
								'@babel/preset-env',
								'@babel/preset-react',
								'@babel/preset-typescript'
							],
							plugins: [
								'@babel/plugin-proposal-nullish-coalescing-operator',
								'@babel/plugin-proposal-optional-chaining'
							]
						}
					}
				]
			},
			{
				test: /\.css$/,
				exclude: /node_modules/,
				use: ["style-loader", "css-loader"]
			},
			{
				test: /\.svg$/i,
				loader: 'svg-react-loader'
			},
		],
	},

	resolve: {
		...defaultConfig.resolve,
		extensions: [".tsx",".ts",".js",".jsx"],
	},
	output: {
		...defaultConfig.output,
		filename: "vifania-base.js",
		path: path.resolve(__dirname, "build"),
	},
};
