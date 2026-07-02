module.exports = {
	root: true,
	extends: [ 'plugin:@wordpress/eslint-plugin/recommended' ],
	ignorePatterns: [
		'**/node_modules/**',
		'**/build/**',
		'**/vendor/**',
	],
	overrides: [
		{
			files: [ '**/*.{ts,tsx}' ],
			parser: '@typescript-eslint/parser',
			extends: [ 'plugin:@wordpress/eslint-plugin/recommended-with-formatting' ],
			rules: {
				'import/no-unresolved': 'off',
			},
		},
	],
};
