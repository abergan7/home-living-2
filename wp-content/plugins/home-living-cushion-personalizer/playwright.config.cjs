const { defineConfig, devices } = require( '@playwright/test' );

if ( ! process.env.WP_BASE_URL ) {
	throw new Error( 'Set WP_BASE_URL to the running local WordPress Studio site.' );
}

module.exports = defineConfig( {
	testDir: './tests',
	testMatch: '**/*.spec.cjs',
	outputDir: './test-results',
	timeout: 90_000,
	use: {
		baseURL: process.env.WP_BASE_URL,
		trace: 'retain-on-failure',
	},
	projects: [
		{ name: 'desktop', use: { ...devices[ 'Desktop Chrome' ] } },
		{ name: 'mobile', use: { ...devices[ 'Pixel 7' ] } },
	],
} );
