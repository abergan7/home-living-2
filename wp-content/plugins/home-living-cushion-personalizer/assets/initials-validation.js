export async function requestInitialsPreview( endpoint, initials, signal ) {
	const response = await fetch( endpoint, {
		method: 'POST',
		headers: { 'Content-Type': 'application/json' },
		body: JSON.stringify( { initials } ),
		signal,
	} );

	if ( ! response.ok ) {
		throw new Error( 'Initials preview request failed.' );
	}

	const { initials: normalized } = await response.json();
	if ( normalized !== null && typeof normalized !== 'string' ) {
		throw new Error( 'Invalid initials preview response.' );
	}

	return normalized;
}
