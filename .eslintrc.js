module.exports = {
	root: true,
	extends: [ 'plugin:@wordpress/eslint-plugin/recommended' ],
	rules: {
		// Used by the classic JSX transform, see babel.config.js.
		'no-unused-vars': [
			'error',
			{
				varsIgnorePattern: '^(createElement|Fragment)$',
				ignoreRestSiblings: true,
			},
		],
		'@wordpress/no-unsafe-wp-apis': [
			'error',
			{
				'@wordpress/block-editor': [ '__experimentalUseBlockPreview' ],
			},
		],
	},
};
