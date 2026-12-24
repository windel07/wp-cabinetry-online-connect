const defaults = require( '@wordpress/scripts/config/eslint.config.cjs' );

// WordPress provides these packages at runtime, so they are not installed here.
module.exports = [
	...defaults,
	{
		settings: {
			'import/core-modules': [
				'@wordpress/api-fetch',
				'@wordpress/components',
				'@wordpress/compose',
				'@wordpress/element',
				'@wordpress/i18n',
			],
		},
	},
];
