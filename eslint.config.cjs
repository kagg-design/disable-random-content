// noinspection JSUnresolvedReference

const globals = require( 'globals' );
const wordpress = require( '@wordpress/eslint-plugin' );
const reactAndJsxConfigs = new Set( [
	...wordpress.configs.react,
	...wordpress.configs[ 'jsx-a11y' ],
] );

module.exports = [
	{
		ignores: [ 'vendor/' ],
	},
	...wordpress.configs[ 'recommended-with-formatting' ].filter(
		( config ) => ! reactAndJsxConfigs.has( config ),
	),
	{
		files: [ 'assets/js/**/*.js' ],
		languageOptions: {
			ecmaVersion: 2022,
			sourceType: 'script',
			globals: globals.browser,
		},
	},
];
