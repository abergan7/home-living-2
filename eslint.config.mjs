import js from '@eslint/js';
import stylistic from '@stylistic/eslint-plugin';
import { defineConfig } from 'eslint/config';
import globals from 'globals';

export default defineConfig( [
	{
		files: [ 'wp-content/plugins/home-living-cushion-personalizer/assets/**/*.js' ],
		extends: [ js.configs.recommended ],
		languageOptions: {
			globals: globals.browser,
		},
		plugins: {
			'@stylistic': stylistic,
		},
		rules: {
			eqeqeq: 'error',
			'prefer-const': 'error',
			'@stylistic/array-bracket-spacing': [ 'error', 'always' ],
			'@stylistic/computed-property-spacing': [ 'error', 'always' ],
			'@stylistic/indent': [ 'error', 'tab' ],
			'@stylistic/object-curly-spacing': [ 'error', 'always' ],
			'@stylistic/quotes': [ 'error', 'single' ],
			'@stylistic/semi': [ 'error', 'always' ],
			'@stylistic/space-in-parens': [ 'error', 'always' ],
		},
	},
] );
