const assert = require( 'node:assert/strict' );
const { readFile } = require( 'node:fs/promises' );
const { resolve } = require( 'node:path' );
const { test } = require( 'node:test' );

test( 'uses the server preview result and preserves the exact input', async ( t ) => {
	const source = await readFile( resolve( __dirname, '../assets/initials-validation.js' ) );
	const { requestInitialsPreview } = await import( `data:text/javascript;base64,${ source.toString( 'base64' ) }` );
	const signal = new AbortController().signal;
	const endpoint = 'https://shop.example.test/wp-json/home-living-cushion-personalizer/v1/initials-preview';
	const fetch = t.mock.method( globalThis, 'fetch' );

	fetch.mock.mockImplementationOnce( async () => Response.json( { initials: 'ČŽ' } ) );
	assert.equal( await requestInitialsPreview( endpoint, ' čž ', signal ), 'ČŽ' );
	assert.deepEqual( fetch.mock.calls[ 0 ].arguments, [ endpoint, {
		method: 'POST',
		headers: { 'Content-Type': 'application/json' },
		body: JSON.stringify( { initials: ' čž ' } ),
		signal,
	} ] );

	fetch.mock.mockImplementationOnce( async () => Response.json( { initials: null } ) );
	assert.equal( await requestInitialsPreview( endpoint, 'Ᲊ', signal ), null );

	fetch.mock.mockImplementationOnce( async () => new Response( null, { status: 503 } ) );
	await assert.rejects( requestInitialsPreview( endpoint, 'AB', signal ) );

	fetch.mock.mockImplementationOnce( async () => Response.json( {} ) );
	await assert.rejects( requestInitialsPreview( endpoint, 'AB', signal ) );
} );
