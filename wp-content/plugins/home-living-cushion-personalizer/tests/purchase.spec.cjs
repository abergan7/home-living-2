const { randomUUID } = require( 'node:crypto' );
const { expect, test } = require( '@playwright/test' );
const cases = require( './initials-cases.json' );

const productPath = '/product/washed-linen-cushion-cover/';
const otherProductPath = '/product/stoneware-dinner-plate/';
const cartPath = '/wp-json/wc/store/v1/cart';
const fieldName = 'home_living_cushion_initials';
const colorFieldName = 'home_living_cushion_initials_color';
const errorMessage = 'Enter 1–3 letters for your initials, without spaces, numbers, or symbols.';
const colorErrorMessage = 'Choose an available initials color.';
const productName = 'Washed Linen Cushion Cover';
const darkBrownPreviewColor = 'rgb(39, 29, 23)';
const ivoryPreviewColor = 'rgb(245, 239, 228)';

function initialsField( page ) {
	return page.getByLabel( 'Initials (optional)', { exact: true } );
}

function initialsColorField( page ) {
	return page.getByRole( 'combobox', { name: 'Initials color', exact: true } );
}

async function expectPreviewCentered( photo, previewText ) {
	const tolerance = 2;
	const imageBox = await photo.boundingBox();
	const textBox = await previewText.boundingBox();
	expect( Math.abs( textBox.x + textBox.width / 2 - imageBox.x - imageBox.width / 2 ) ).toBeLessThan( tolerance );
	expect( Math.abs( textBox.y + textBox.height / 2 - imageBox.y - imageBox.height / 2 ) ).toBeLessThan( tolerance );
}

async function selectColor( page, color ) {
	const radio = page.getByRole( 'radio', { name: color, exact: true } );
	if ( await radio.getAttribute( 'aria-checked' ) !== 'true' ) {
		await radio.click();
	}
	await expect( radio ).toBeChecked();
	const variation = page.locator( 'input[name="variation_id"]' );
	await expect( variation ).toHaveValue( /^[1-9]\d*$/ );
	return Number( await variation.inputValue() );
}

async function cart( page ) {
	const response = await page.request.get( cartPath );
	expect( response.ok() ).toBe( true );
	return response.json();
}

function addToCartButton( page ) {
	return page.getByRole( 'button', { name: /^(Add to cart|\d+ in cart)$/ } );
}

function trackPreviewRequests( page ) {
	let count = 0;
	page.on( 'request', ( request ) => {
		if ( new URL( request.url() ).pathname.endsWith( '/initials-preview' ) ) {
			count++;
		}
	} );
	return () => count;
}

async function openProductWithPendingInitialsPreview( page ) {
	let releasePreview;
	const holdPreview = new Promise( ( resolve ) => { releasePreview = resolve; } );
	await page.route( '**/initials-preview', async ( route ) => {
		await holdPreview;
		await route.continue();
	} );
	await page.goto( productPath );
	await selectColor( page, 'Olive' );
	await initialsField( page ).fill( 'ab' );
	await expect( page.getByText( 'Checking initials…', { exact: true } ) ).toBeVisible();
	return releasePreview;
}

async function addFromProductPage( page, color, initials, initialsColor = 'dark-brown' ) {
	await page.goto( productPath );
	await selectColor( page, color );
	await initialsField( page ).fill( initials );
	await initialsColorField( page ).selectOption( initialsColor );
	const [ response ] = await Promise.all( [
		page.waitForNavigation( { timeout: 15_000 } ),
		addToCartButton( page ).click( { timeout: 15_000 } ),
	] );
	expect( response.ok() ).toBe( true );
}

function cartLines( items ) {
	return items.map( ( item ) => ( {
		color: item.variation.find( ( attribute ) => [ 'Color', 'Glaze' ].includes( attribute.attribute ) )?.value,
		initials: item.item_data.find( ( datum ) => datum.key === 'Initials' )?.value,
		initialsColor: item.item_data.find( ( datum ) => datum.key === 'Initials color' )?.value,
		quantity: item.quantity,
	} ) );
}

async function expectOrderLines( rows ) {
	await expect( rows ).toHaveCount( 3 );
	await expect( rows.nth( 0 ) ).toContainText( 'Olive' );
	await expect( rows.nth( 0 ) ).toContainText( /Initials:\s*ČŽ/ );
	await expect( rows.nth( 0 ) ).toContainText( /Initials color:\s*Ivory/ );
	await expect( rows.nth( 1 ) ).toContainText( 'Olive' );
	await expect( rows.nth( 1 ) ).not.toContainText( 'Initials' );
	await expect( rows.nth( 2 ) ).toContainText( 'Clay' );
	await expect( rows.nth( 2 ) ).toContainText( /Initials:\s*AB/ );
	await expect( rows.nth( 2 ) ).toContainText( /Initials color:\s*Dark Brown/ );
}

test( 'validates initials, centers the preview on each photo, and clears it immediately', async ( { page } ) => {
	await page.goto( productPath );
	const field = initialsField( page );
	const initialsColor = initialsColorField( page );
	const preview = page.locator( '.wc-block-product-gallery-large-image > .hlcp-preview' );
	const previewText = preview.locator( 'span' );
	const photo = page.getByRole( 'list', { name: 'Product gallery', exact: true } ).getByRole( 'img' );
	await selectColor( page, 'Oat' );

	for ( const { input, expected } of cases ) {
		await field.fill( input );
		if ( expected === null ) {
			await expect( field ).toHaveAttribute( 'aria-invalid', 'true' );
			await expect( page.getByText( errorMessage, { exact: true } ) ).toBeVisible();
			await expect( preview ).toBeHidden();
		} else {
			await expect( field ).not.toHaveAttribute( 'aria-invalid' );
			await expect( preview ).toHaveText( expected );
		}
	}
	await addToCartButton( page ).click();
	expect( ( await cart( page ) ).items ).toHaveLength( 0 );

	await field.fill( 'AB' );
	await expect( initialsColor ).toHaveValue( 'dark-brown' );
	await expect( previewText ).toHaveCSS( 'color', darkBrownPreviewColor );
	await field.press( 'Tab' );
	await expect( initialsColor ).toBeFocused();
	await initialsColor.press( 'End' );
	await initialsColor.press( 'Tab' );
	await expect( initialsColor ).toHaveValue( 'ivory' );
	await expect( previewText ).toHaveCSS( 'color', ivoryPreviewColor );
	for ( const color of [ 'Oat', 'Dusty Lilac', 'Clay', 'Olive', 'Oat' ] ) {
		await selectColor( page, color );
		await expect( photo ).toHaveAccessibleName( color === 'Oat'
			? 'Washed Linen Cushion Cover on a plain light background'
			: `Washed linen cushion cover in ${ color }` );
		await expect.poll( () => photo.evaluate( ( img ) => img.complete && img.naturalWidth > 0 ) ).toBe( true );
		await expect( field ).toHaveValue( 'AB' );
		await expect( initialsColor ).toHaveValue( 'ivory' );
		await expect( preview ).toHaveText( 'AB' );
		await expect( previewText ).toHaveCSS( 'color', ivoryPreviewColor );
		await expectPreviewCentered( photo, previewText );
	}

	await field.clear();
	await expect( preview ).toBeHidden();
	await expect( preview ).toBeEmpty();
	expect( await page.evaluate( () => document.documentElement.scrollWidth <= window.innerWidth ) ).toBe( true );
} );

test( 'refreshes validity and the preview when the browser restores the field or commits input', async ( { page } ) => {
	const previewRequestCount = trackPreviewRequests( page );
	await page.goto( productPath );
	const field = initialsField( page );
	const preview = page.locator( '.wc-block-product-gallery-large-image > .hlcp-preview' );
	const error = page.getByText( errorMessage, { exact: true } );
	await expect( preview ).toBeAttached();

	await field.evaluate( ( input ) => {
		input.value = ' čž ';
		window.dispatchEvent( new PageTransitionEvent( 'pageshow', { persisted: true } ) );
	} );
	await expect( preview ).toHaveText( 'ČŽ' );
	await expect( preview ).toBeVisible();
	const previewText = preview.locator( 'span' );
	await expect( previewText ).toHaveCSS( 'color', darkBrownPreviewColor );
	expect( previewRequestCount() ).toBe( 1 );
	await initialsColorField( page ).evaluate( ( select ) => {
		select.value = 'ivory';
		window.dispatchEvent( new PageTransitionEvent( 'pageshow', { persisted: true } ) );
	} );
	await expect( field ).toHaveValue( ' čž ' );
	await expect( preview ).toHaveText( 'ČŽ' );
	await expect( previewText ).toHaveCSS( 'color', ivoryPreviewColor );
	expect( previewRequestCount() ).toBe( 1 );

	await field.evaluate( ( input ) => {
		input.value = 'A1';
		input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
	} );
	await expect( field ).toHaveAttribute( 'aria-invalid', 'true' );
	await expect( field ).toHaveJSProperty( 'validationMessage', errorMessage );
	await expect( error ).toBeVisible();
	await expect( preview ).toBeHidden();

	await field.evaluate( ( input ) => {
		input.value = 'é';
		input.dispatchEvent( new CompositionEvent( 'compositionend', { bubbles: true, data: 'é' } ) );
	} );
	await expect( field ).not.toHaveAttribute( 'aria-invalid' );
	await expect( field ).toHaveJSProperty( 'validationMessage', '' );
	await expect( error ).toBeHidden();
	await expect( preview ).toHaveText( 'É' );
	await expect( preview ).toBeVisible();
} );

test( 'waits for initials validation and submits the item once', async ( { page } ) => {
	const releasePreview = await openProductWithPendingInitialsPreview( page );
	await addToCartButton( page ).click();
	await addToCartButton( page ).click();
	expect( ( await cart( page ) ).items ).toHaveLength( 0 );

	const navigation = page.waitForNavigation();
	releasePreview();
	await navigation;
	expect( cartLines( ( await cart( page ) ).items ) ).toEqual( [
		{ color: 'Olive', initials: 'AB', initialsColor: 'Dark Brown', quantity: 1 },
	] );
} );

test( 'reuses pending initials validation after a new click with a different color', async ( { page } ) => {
	const previewRequestCount = trackPreviewRequests( page );
	const releasePreview = await openProductWithPendingInitialsPreview( page );
	await addToCartButton( page ).click();
	await initialsColorField( page ).selectOption( 'ivory' );
	await addToCartButton( page ).click();
	await addToCartButton( page ).click();

	const navigation = page.waitForNavigation();
	releasePreview();
	await navigation;
	expect( previewRequestCount() ).toBe( 1 );
	expect( cartLines( ( await cart( page ) ).items ) ).toEqual( [
		{ color: 'Olive', initials: 'AB', initialsColor: 'Ivory', quantity: 1 },
	] );
} );

for ( const { option, change, expected } of [
	{
		option: 'initials color',
		change: ( page ) => initialsColorField( page ).selectOption( 'ivory' ),
		expected: { initialsColor: 'Ivory' },
	},
	{
		option: 'variation',
		change: ( page ) => selectColor( page, 'Clay' ),
		expected: { color: 'Clay' },
	},
	{
		option: 'quantity',
		change: ( page ) => page.getByRole( 'button', { name: /Increase quantity/ } ).click(),
		expected: { quantity: 2 },
	},
	{
		option: 'quantity without an input event',
		change: ( page ) => page.locator( 'input[name="quantity"]' ).evaluate( ( input ) => { input.value = '2'; } ),
		expected: { quantity: 2 },
	},
] ) {
	test( 'cancels a pending add when the ' + option + ' changes', async ( { page } ) => {
		const submissions = [];
		page.on( 'request', ( request ) => {
			if ( request.method() === 'POST' && request.isNavigationRequest() ) {
				submissions.push( request );
			}
		} );

		const releasePreview = await openProductWithPendingInitialsPreview( page );
		await addToCartButton( page ).click();
		await change( page );
		releasePreview();

		await expect( page.locator( '.wc-block-product-gallery-large-image > .hlcp-preview' ) ).toHaveText( 'AB' );
		expect( ( await cart( page ) ).items ).toHaveLength( 0 );
		expect( submissions ).toHaveLength( 0 );

		await Promise.all( [ page.waitForNavigation(), addToCartButton( page ).click() ] );
		expect( submissions ).toHaveLength( 1 );
		expect( cartLines( ( await cart( page ) ).items ) ).toEqual( [
			{ color: 'Olive', initials: 'AB', initialsColor: 'Dark Brown', quantity: 1, ...expected },
		] );
	} );
}

test( 'explains when the preview is unavailable and still adds valid initials', async ( { page } ) => {
	await page.route( '**/initials-preview', ( route ) => route.fulfill( { status: 503 } ) );
	await page.goto( productPath );
	await selectColor( page, 'Olive' );
	const field = initialsField( page );
	await field.fill( ' čž ' );
	await expect( page.getByText( 'The initials preview is unavailable.', { exact: false } ) ).toBeVisible();
	await expect( field ).not.toHaveAttribute( 'aria-invalid' );
	await Promise.all( [ page.waitForNavigation(), addToCartButton( page ).click() ] );
	expect( cartLines( ( await cart( page ) ).items ) ).toEqual( [
		{ color: 'Olive', initials: 'ČŽ', initialsColor: 'Dark Brown', quantity: 1 },
	] );
} );

test( 'shows the current initials on the enlarged photo for the selected color', async ( { page } ) => {
	await page.goto( productPath );
	const field = initialsField( page );
	const initialsColor = initialsColorField( page );
	const gallery = page.getByRole( 'list', { name: 'Product gallery', exact: true } );
	const dialog = page.getByRole( 'dialog', { name: 'Product Gallery', exact: true } );

	for ( const { color, initials, expected, initialsColorId, expectedColor } of [
		{ color: 'Olive', initials: 'ab', expected: 'AB', initialsColorId: 'ivory', expectedColor: ivoryPreviewColor },
		{ color: 'Clay', initials: 'čž', expected: 'ČŽ', expectedColor: ivoryPreviewColor },
		{ color: 'Clay', initials: 'čž', expected: 'ČŽ', initialsColorId: 'dark-brown', expectedColor: darkBrownPreviewColor },
		{ color: 'Clay', initials: '', expected: '' },
		{ color: 'Clay', initials: '123', expected: '' },
	] ) {
		await field.fill( initials );
		if ( initialsColorId ) {
			await initialsColor.selectOption( initialsColorId );
		}
		await selectColor( page, color );
		const photoName = `Washed linen cushion cover in ${ color }`;
		await gallery.getByRole( 'img', { name: photoName, exact: true } ).click();
		const photo = dialog.getByRole( 'img', { name: photoName, exact: true } );
		await expect( photo ).toBeVisible();
		const preview = dialog.locator( '.hlcp-preview' ).filter( { visible: true } );
		if ( expected ) {
			const previewText = preview.locator( 'span' );
			await expect( preview ).toHaveText( expected );
			await expect( previewText ).toHaveCSS( 'color', expectedColor );
			await expectPreviewCentered( photo, previewText );
		} else {
			await expect( preview ).toHaveCount( 0 );
		}
		await dialog.getByRole( 'button', { name: 'Close dialog' } ).click();
		await expect( dialog ).toBeHidden();
	}
} );

test( 'rejects direct WooCommerce form and Store API adds without changing the cart', async ( { page }, testInfo ) => {
	test.skip( testInfo.project.name === 'mobile', 'The HTTP endpoints are shared across viewports.' );
	await addFromProductPage( page, 'Olive', 'ab' );
	const before = cartLines( ( await cart( page ) ).items );
	expect( before ).toEqual( [ { color: 'Olive', initials: 'AB', initialsColor: 'Dark Brown', quantity: 1 } ] );

	await page.goto( productPath );
	await selectColor( page, 'Olive' );
	const form = await initialsField( page ).evaluate( ( input ) => Object.fromEntries( new FormData( input.form ) ) );
	delete form[ colorFieldName ];
	const nonce = ( await page.request.get( cartPath ) ).headers().nonce;
	expect( nonce ).toBeTruthy();
	const addViaStoreApi = ( data ) => page.request.post( `${ cartPath }/add-item`, {
		headers: { Nonce: nonce },
		data: { id: Number( form.variation_id ), quantity: 1, ...data },
	} );

	for ( const { input } of cases.filter( ( { expected } ) => expected === null ) ) {
		const legacy = await page.request.post( productPath, { form: { ...form, [ fieldName ]: input } } );
		expect( await legacy.text() ).toContain( errorMessage );
		const api = await addViaStoreApi( { [ fieldName ]: input } );
		expect( api.status() ).toBe( 400 );
		expect( ( await api.json() ).code ).toBe( 'home_living_invalid_initials' );
		expect( cartLines( ( await cart( page ) ).items ) ).toEqual( before );
	}

	for ( const color of [ 'blue', '', 'Ivory', [ 'ivory' ] ] ) {
		const colorKey = Array.isArray( color ) ? `${ colorFieldName }[]` : colorFieldName;
		const legacy = await page.request.post( productPath, {
			form: { ...form, [ fieldName ]: 'AB', [ colorKey ]: String( color ) },
		} );
		expect( await legacy.text() ).toContain( colorErrorMessage );
	}

	for ( const color of [ 'blue', '', 'Ivory', [ 'ivory' ], 0, false, null ] ) {
		const api = await addViaStoreApi( { [ fieldName ]: 'AB', [ colorFieldName ]: color } );
		expect( api.status() ).toBe( 400 );
		expect( ( await api.json() ).code ).toBe( 'home_living_invalid_initials_color' );
	}
	expect( cartLines( ( await cart( page ) ).items ) ).toEqual( before );

	const defaultResponse = await addViaStoreApi( { [ fieldName ]: ' ab ' } );
	expect( defaultResponse.status() ).toBe( 201 );
	expect( cartLines( ( await defaultResponse.json() ).items ) ).toEqual( [
		{ color: 'Olive', initials: 'AB', initialsColor: 'Dark Brown', quantity: 2 },
	] );

	const ivoryResponse = await addViaStoreApi( { [ fieldName ]: 'ab', [ colorFieldName ]: 'ivory' } );
	expect( ivoryResponse.status() ).toBe( 201 );
	const blankResponse = await addViaStoreApi( { [ fieldName ]: ' ', [ colorFieldName ]: null } );
	expect( blankResponse.status() ).toBe( 201 );
	expect( cartLines( ( await blankResponse.json() ).items ) ).toEqual( [
		{ color: 'Olive', initials: 'AB', initialsColor: 'Dark Brown', quantity: 2 },
		{ color: 'Olive', initials: 'AB', initialsColor: 'Ivory', quantity: 1 },
		{ color: 'Olive', initials: undefined, initialsColor: undefined, quantity: 1 },
	] );
} );

test( 'groups cart lines by variation, initials and initials color and retains them on reload', async ( { page } ) => {
	await page.goto( productPath );
	await selectColor( page, 'Olive' );
	const form = await initialsField( page ).evaluate( ( input, colorName ) => {
		const fields = new FormData( input.form );
		fields.delete( colorName );
		return Object.fromEntries( fields );
	}, colorFieldName );
	const response = await page.request.post( productPath, { form: { ...form, [ fieldName ]: 'ab' } } );
	expect( response.ok() ).toBe( true );
	const defaultLineKey = ( await cart( page ) ).items[ 0 ].key;
	await addFromProductPage( page, 'Olive', 'AB' );
	await addFromProductPage( page, 'Olive', 'ab', 'ivory' );
	await addFromProductPage( page, 'Olive', ' AB ', 'ivory' );
	await addFromProductPage( page, 'Olive', 'CD' );
	await addFromProductPage( page, 'Olive', '', 'ivory' );
	await addFromProductPage( page, 'Olive', '   ' );
	await addFromProductPage( page, 'Clay', 'AB' );
	await page.goto( '/cart/' );
	await page.reload();
	const main = page.getByRole( 'main' );
	await expect( main.getByText( productName, { exact: true } ) ).toHaveCount( 5 );
	await expect( main.getByText( 'Initials:', { exact: true } ) ).toHaveCount( 4 );
	await expect( main.getByText( 'Initials color:', { exact: true } ) ).toHaveCount( 4 );
	await expect( main.getByText( 'Ivory', { exact: true } ) ).toHaveCount( 1 );
	await expect( main.getByText( 'Dark Brown', { exact: true } ) ).toHaveCount( 3 );
	const { items } = await cart( page );
	expect( items[ 0 ].key ).toBe( defaultLineKey );
	expect( cartLines( items ) ).toEqual( [
		{ color: 'Olive', initials: 'AB', initialsColor: 'Dark Brown', quantity: 2 },
		{ color: 'Olive', initials: 'AB', initialsColor: 'Ivory', quantity: 2 },
		{ color: 'Olive', initials: 'CD', initialsColor: 'Dark Brown', quantity: 1 },
		{ color: 'Olive', initials: undefined, initialsColor: undefined, quantity: 2 },
		{ color: 'Clay', initials: 'AB', initialsColor: 'Dark Brown', quantity: 1 },
	] );
} );

test( 'a disabled product loads no personalizer and ignores submitted initials and color', async ( { page } ) => {
	await page.goto( otherProductPath );
	await expect( initialsField( page ) ).toHaveCount( 0 );
	await expect( initialsColorField( page ) ).toHaveCount( 0 );
	await expect( page.locator( '.hlcp-preview' ) ).toHaveCount( 0 );
	await expect( page.locator( 'script[src*="home-living-cushion-personalizer"], link[href*="home-living-cushion-personalizer"]' ) ).toHaveCount( 0 );
	await selectColor( page, 'Chalk' );
	const form = await page.locator( '.wp-block-woocommerce-add-to-cart-with-options' )
		.evaluate( ( element ) => Object.fromEntries( new FormData( element ) ) );
	const response = await page.request.post( otherProductPath, {
		form: { ...form, [ fieldName ]: 'AB', [ colorFieldName ]: 'blue' },
	} );
	expect( response.ok() ).toBe( true );
	const { items } = await cart( page );
	expect( items ).toHaveLength( 1 );
	expect( items[ 0 ].id ).toBe( Number( form.variation_id ) );
	expect( items[ 0 ].item_data ).not.toContainEqual( expect.objectContaining( { key: 'Initials' } ) );
	expect( items[ 0 ].item_data ).not.toContainEqual( expect.objectContaining( { key: 'Initials color' } ) );
} );

const ordersPath = '/wp-json/wc/v3/orders';
const productsPath = '/wp-json/wc/v3/products';

const reorderTest = test.extend( {
	reorder: async ( { page, browser, baseURL }, use, testInfo ) => {
		testInfo.skip( testInfo.project.name === 'mobile', 'WooCommerce uses the same reorder flow across viewports.' );
		const adminUrl = process.env.WP_STUDIO_ADMIN_URL;
		expect( adminUrl, 'Set WP_STUDIO_ADMIN_URL to the local Studio auto-login URL.' ).toBeTruthy();

		const admin = await browser.newPage( { baseURL } );
		const request = admin.request;
		const fixtures = [];
		let headers;
		try {
			await admin.goto( adminUrl );
			await admin.goto( '/wp-admin/profile.php' );
			const nonce = await admin.evaluate( () => window.wpApiSettings?.nonce );
			expect( nonce ).toBeTruthy();
			headers = { 'X-WP-Nonce': nonce };

			const create = async ( path, data ) => {
				const response = await request.post( path, { headers, data } );
				expect( response.status(), await response.text() ).toBe( 201 );
				const resource = await response.json();
				fixtures.push( `${ path }/${ resource.id }?force=true` );
				return resource;
			};
			const username = 'reorder-' + randomUUID();
			const password = randomUUID();
			const customer = await create( '/wp-json/wc/v3/customers', {
				username, password, email: username + '@example.test',
			} );

			await page.goto( '/wp-login.php' );
			await page.locator( '#user_login' ).fill( username );
			await page.locator( '#user_pass' ).fill( password );
			await page.locator( '#wp-submit' ).click();
			await expect( page ).not.toHaveURL( /\/wp-login\.php/ );

			const createOrder = ( lineItems ) => create( ordersPath, {
				customer_id: customer.id, status: 'completed', line_items: lineItems,
			} );
			await use( { request, headers, create, createOrder } );
		} finally {
			try {
				for ( const url of fixtures.reverse() ) {
					try {
						const response = await request.delete( url, { headers } );
						expect.soft( response.ok(), `Could not delete reorder fixture ${ url }` ).toBe( true );
					} catch ( error ) {
						expect.soft( error, `Could not delete reorder fixture ${ url }` ).toBeUndefined();
					}
				}
			} finally {
				await admin.close();
			}
		}
	},
} );

function reorderLine( variationId, quantity, initials, colorMeta = [] ) {
	return {
		variation_id: variationId,
		quantity,
		meta_data: initials ? [ { key: 'Initials', value: initials }, ...colorMeta ] : [],
	};
}

async function createMultiAttributeProduct( { create } ) {
	const attributes = [ { name: 'Size', option: 'Large' }, { name: 'Color', option: 'Olive' } ];
	const product = await create( productsPath, {
		name: 'Reorder fixture ' + randomUUID(),
		type: 'variable',
		catalog_visibility: 'hidden',
		attributes: attributes.map( ( { name, option }, position ) => ( { name, options: [ option ], position, variation: true } ) ),
		meta_data: [ { key: '_home_living_enable_initials', value: 'yes' } ],
	} );
	const variation = await create( `${ productsPath }/${ product.id }/variations`, { attributes, regular_price: '20' } );
	return { product, variationId: variation.id };
}

async function createMultiAttributeOrder( { request, headers, createOrder }, variationId ) {
	const order = await createOrder( [ reorderLine( variationId, 2, 'AB' ), reorderLine( variationId, 3, 'AB' ) ] );
	const variationMeta = ( item ) => item.meta_data.filter( ( { key } ) => [ 'size', 'color' ].includes( key ) );
	const [ first, second ] = variationMeta( order.line_items[ 1 ] );
	const edited = await request.put( `${ ordersPath }/${ order.id }`, {
		headers,
		data: { line_items: [ { id: order.line_items[ 1 ].id, meta_data: [
			{ id: first.id, key: second.key, value: second.value },
			{ id: second.id, key: first.key, value: first.value },
		] } ] },
	} );
	expect( edited.status(), await edited.text() ).toBe( 200 );
	const editedOrder = await edited.json();
	expect( editedOrder.line_items.map( ( item ) => variationMeta( item ).map( ( { key } ) => key ) ) ).toEqual( [
		[ first.key, second.key ], [ second.key, first.key ],
	] );
	return editedOrder;
}

async function reorderFromOrder( page, orderId ) {
	await page.goto( `/my-account/view-order/${ orderId }/` );
	await page.getByRole( 'link', { name: 'Order again', exact: true } ).click();
	await expect( page ).toHaveURL( /\/cart\/$/ );
}

async function expectMultiAttributeCartQuantity( page, variationId, quantity, data ) {
	const items = ( await cart( page ) ).items.filter( ( item ) => item.id === variationId );
	const initials = data[ fieldName ];
	expect( cartLines( items ) ).toEqual( [ { color: 'Olive', initials, initialsColor: initials ? 'Dark Brown' : undefined, quantity } ] );
	return items[ 0 ].key;
}

async function expectMultiAttributeReorder( page, orderId, variationId, quantity, data ) {
	await reorderFromOrder( page, orderId );
	const reorderKey = await expectMultiAttributeCartQuantity( page, variationId, quantity, data );
	await page.reload();
	expect( await expectMultiAttributeCartQuantity( page, variationId, quantity, data ) ).toBe( reorderKey );
	return reorderKey;
}

async function checkMultiAttributeReorder( page, reorder ) {
	const { request, headers } = reorder;
	const { product, variationId } = await createMultiAttributeProduct( reorder );
	const personalization = { [ fieldName ]: 'AB' };
	const addClassic = async ( data ) => {
		const response = await page.request.post( product.permalink, {
			form: { 'add-to-cart': product.id, variation_id: variationId, attribute_size: 'Large', attribute_color: 'Olive', ...data },
		} );
		expect( response.ok() ).toBe( true );
	};
	const addStore = async ( data ) => {
		const session = await page.request.get( cartPath );
		const response = await page.request.post( cartPath + '/add-item', {
			headers: { Nonce: session.headers().nonce },
			data: { id: variationId, quantity: 1, ...data },
		} );
		expect( response.status(), await response.text() ).toBe( 201 );
	};

	await addClassic( personalization );
	const classicKey = await expectMultiAttributeCartQuantity( page, variationId, 1, personalization );
	await addStore( personalization );
	expect( await expectMultiAttributeCartQuantity( page, variationId, 2, personalization ) ).toBe( classicKey );

	const order = await createMultiAttributeOrder( reorder, variationId );
	const checkReorder = async ( data ) => {
		const reorderKey = await expectMultiAttributeReorder( page, order.id, variationId, 5, data );
		await addStore( data );
		expect( await expectMultiAttributeCartQuantity( page, variationId, 6, data ) ).toBe( reorderKey );
		await addClassic( data );
		expect( await expectMultiAttributeCartQuantity( page, variationId, 7, data ) ).toBe( reorderKey );
	};
	await checkReorder( personalization );

	const editedLine = order.line_items[ 1 ];
	const initials = editedLine.meta_data.find( ( { key } ) => key === 'Initials' );
	const changedInitials = await request.put( `${ ordersPath }/${ order.id }`, {
		headers,
		data: { line_items: [ { id: editedLine.id, meta_data: [ { ...initials, value: 'CD' } ] } ] },
	} );
	expect( changedInitials.status(), await changedInitials.text() ).toBe( 200 );
	expect( ( await changedInitials.json() ).line_items.map( ( item ) => item.meta_data.find( ( { key } ) => key === 'Initials' )?.value ) ).toEqual( [ 'AB', 'CD' ] );
	const disabled = await request.put( `${ productsPath }/${ product.id }`, {
		headers,
		data: { meta_data: [ { key: '_home_living_enable_initials', value: 'no' } ] },
	} );
	expect( disabled.status(), await disabled.text() ).toBe( 200 );
	await checkReorder( {} );
}

reorderTest( 'reorders disabled personalization as plain lines and keeps enabled initials', async ( { page, reorder } ) => {
	const { request, headers, createOrder } = reorder;
	await page.goto( otherProductPath );
	const chalk = await selectColor( page, 'Chalk' );
	const lilac = await selectColor( page, 'Lilac' );
	await page.goto( productPath );
	const olive = await selectColor( page, 'Olive' );

	const currentIvory = [ { key: 'Initials color', value: 'Ivory' }, { key: '_home_living_initials_color_id', value: 'ivory' } ];
	for ( const plainQuantity of [ 0, 1 ] ) {
		const lineItems = [
			reorderLine( chalk, 2, 'AB', currentIvory ),
			reorderLine( chalk, 3, 'CD' ),
			reorderLine( lilac, 1, 'EF' ),
			reorderLine( olive, 1, 'AB', currentIvory ),
			reorderLine( olive, 2, 'AB' ),
			reorderLine( olive, 1, 'JK', currentIvory ),
			reorderLine( olive, 3, 'AB', [ { key: 'Initials color', value: 'Dark Brown' } ] ),
		];
		if ( plainQuantity ) {
			lineItems.push( reorderLine( chalk, plainQuantity ) );
		}
		const order = await createOrder( lineItems );
		const editedLine = order.line_items[ 5 ];
		const label = editedLine.meta_data.find( ( meta ) => meta.key === 'Initials color' );
		const edited = await request.put( ordersPath + '/' + order.id, {
			headers,
			data: { line_items: [ { id: editedLine.id, meta_data: [ { ...label, value: 'Custom Ivory' } ] } ] },
		} );
		expect( edited.status(), await edited.text() ).toBe( 200 );

		await reorderFromOrder( page, order.id );
		await expect( page.getByText( 'The cart has been filled with the items from your previous order.' ) ).toBeVisible();
		await expect( page.getByText( /currently unavailable and could not be added/ ) ).toHaveCount( 0 );

		const expected = [
			{ color: 'Chalk', initials: undefined, initialsColor: undefined, quantity: 5 + plainQuantity },
			{ color: 'Lilac', initials: undefined, initialsColor: undefined, quantity: 1 },
			{ color: 'Olive', initials: 'AB', initialsColor: 'Ivory', quantity: 1 },
			{ color: 'Olive', initials: 'AB', initialsColor: 'Dark Brown', quantity: 5 },
			{ color: 'Olive', initials: 'JK', initialsColor: 'Custom Ivory', quantity: 1 },
		];
		const beforeReload = ( await cart( page ) ).items;
		expect( cartLines( beforeReload ) ).toEqual( expected );
		await page.reload();
		const afterReload = ( await cart( page ) ).items;
		expect( cartLines( afterReload ) ).toEqual( expected );
		expect( afterReload.map( ( item ) => item.key ) ).toEqual( beforeReload.map( ( item ) => item.key ) );

		const session = await page.request.get( cartPath );
		const added = await page.request.post( cartPath + '/add-item', {
			headers: { Nonce: session.headers().nonce },
			data: { id: chalk, quantity: 1 },
		} );
		expect( added.status(), await added.text() ).toBe( 201 );
		const items = ( await added.json() ).items;
		expected[ 0 ].quantity++;
		expect( cartLines( items ) ).toEqual( expected );
		expect( items[ 0 ].key ).toBe( beforeReload[ 0 ].key );

		await addFromProductPage( page, 'Olive', 'AB' );
		const updated = ( await cart( page ) ).items;
		expected[ 3 ].quantity++;
		expect( cartLines( updated ) ).toEqual( expected );
		expect( updated[ 3 ].key ).toBe( beforeReload[ 3 ].key );
	}
	await checkMultiAttributeReorder( page, reorder );
} );

reorderTest( 'reorders sold-individually variations as a single cart line', async ( { page, reorder } ) => {
	const { request, headers } = reorder;
	const { product, variationId } = await createMultiAttributeProduct( reorder );
	const order = await createMultiAttributeOrder( reorder, variationId );
	const updatedProduct = await request.put( `${ productsPath }/${ product.id }`, {
		headers,
		data: { sold_individually: true },
	} );
	expect( updatedProduct.status(), await updatedProduct.text() ).toBe( 200 );
	expect( ( await updatedProduct.json() ).sold_individually ).toBe( true );

	await expectMultiAttributeReorder( page, order.id, variationId, 1, { [ fieldName ]: 'AB' } );
} );

test( 'carries initials through checkout, order confirmation and the WooCommerce admin', async ( { page }, testInfo ) => {
	test.skip( testInfo.project.name === 'mobile', 'Place one local test order.' );
	const adminUrl = process.env.WP_STUDIO_ADMIN_URL;
	expect( adminUrl, 'Set WP_STUDIO_ADMIN_URL to the local Studio auto-login URL.' ).toBeTruthy();

	await addFromProductPage( page, 'Olive', ' čž ', 'ivory' );
	await addFromProductPage( page, 'Olive', '', 'ivory' );
	await addFromProductPage( page, 'Clay', 'ab' );
	expect( ( await cart( page ) ).items ).toHaveLength( 3 );
	await page.goto( '/checkout/' );
	await expectOrderLines( page.locator( '.wc-block-components-order-summary-item' ) );

	await page.locator( '#email' ).fill( 'cushion-test@example.test' );
	await page.locator( '#shipping-first_name' ).fill( 'Cushion' );
	await page.locator( '#shipping-last_name' ).fill( 'Test' );
	await page.locator( '#shipping-country' ).selectOption( 'US' );
	await page.locator( '#shipping-address_1' ).fill( '100 Test Avenue' );
	await page.locator( '#shipping-city' ).fill( 'Los Angeles' );
	await page.locator( '#shipping-state' ).selectOption( 'CA' );
	await page.locator( '#shipping-postcode' ).fill( '90001' );
	const phone = page.locator( '#shipping-phone' );
	if ( await phone.isVisible() ) {
		await phone.fill( '2135550100' );
	}
	await page.getByRole( 'radio', { name: 'Cash on delivery' } ).check();
	await page.getByRole( 'button', { name: 'Place order' } ).click();
	await expect( page ).toHaveURL( /\/order-received\/\d+\// );
	const orderId = new URL( page.url() ).pathname.match( /\/order-received\/(\d+)\// )[ 1 ];
	await expectOrderLines( page.locator( 'main tr.woocommerce-table__line-item' ) );

	await page.goto( adminUrl );
	await page.goto( `/wp-admin/admin.php?page=wc-orders&action=edit&id=${ orderId }` );
	if ( await page.locator( '#order_line_items' ).count() === 0 ) {
		await page.goto( `/wp-admin/post.php?post=${ orderId }&action=edit` );
	}
	await expectOrderLines( page.locator( '#order_line_items tr.item' ) );
	testInfo.annotations.push( { type: 'local order', description: orderId } );
} );
