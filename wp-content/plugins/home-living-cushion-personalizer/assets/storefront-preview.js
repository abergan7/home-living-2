import { requestInitialsPreview } from 'home-living-cushion-personalizer/initials-validation';

function createGalleryPreview( gallery ) {
	const mainImage = gallery?.querySelector( '.wc-block-product-gallery-large-image' );
	const dialogContent = gallery?.querySelector( '.wc-block-product-gallery-dialog__content' );
	const previews = [];

	function addPreview( container, before = null ) {
		const overlay = document.createElement( 'div' );
		const text = document.createElement( 'span' );
		overlay.className = 'hlcp-preview';
		overlay.setAttribute( 'aria-hidden', 'true' );
		overlay.append( text );
		container.insertBefore( overlay, before );
		previews.push( { overlay, text } );
		return overlay;
	}

	if ( mainImage ) {
		addPreview( mainImage );
	}

	const dialogImages = Array.from( dialogContent?.querySelectorAll( ':scope > img' ) ?? [] );
	if ( dialogImages.length ) {
		dialogContent.classList.add( 'hlcp-dialog-previews' );
		const dialogPreviews = dialogImages.map( ( image ) => ( {
			image,
			overlay: addPreview( dialogContent, image ),
		} ) );

		function positionDialogPreviews() {
			for ( const { image, overlay } of dialogPreviews ) {
				overlay.style.left = `${ image.offsetLeft }px`;
				overlay.style.top = `${ image.offsetTop }px`;
				overlay.style.width = `${ image.offsetWidth }px`;
				overlay.style.height = `${ image.offsetHeight }px`;
			}
		}

		const resizeObserver = new ResizeObserver( positionDialogPreviews );
		resizeObserver.observe( dialogContent );
		const imageObserver = new MutationObserver( positionDialogPreviews );
		for ( const image of dialogImages ) {
			resizeObserver.observe( image );
			imageObserver.observe( image, { attributes: true, attributeFilter: [ 'hidden', 'style' ] } );
		}
	}

	return ( initials, color ) => {
		for ( const { overlay, text } of previews ) {
			text.textContent = initials ?? '';
			text.style.color = color;
			overlay.hidden = ! initials;
		}
	};
}

function initializeInitialsField() {
	const fields = document.querySelector( '[data-hlcp-fields]' );
	const input = fields?.querySelector( '[data-hlcp-initials]' );
	const color = fields?.querySelector( '[data-hlcp-initials-color]' );
	const error = fields?.querySelector( '[data-hlcp-initials-error]' );
	const previewUrl = fields?.dataset.hlcpPreviewUrl;
	const form = input?.form;
	if ( ! form || ! color || ! error || ! previewUrl ) {
		return;
	}

	const selector = form.querySelector( '.wp-block-woocommerce-add-to-cart-with-options-variation-selector' );
	selector?.after( fields );

	const showInitials = createGalleryPreview( document.querySelector( '.wc-block-product-gallery' ) );
	const messages = {
		pending: input.dataset.pending,
		invalid: input.dataset.error,
		unavailable: input.dataset.unavailable,
	};
	let preview = { value: '', status: 'ready' };
	let pendingAdd = null;

	function renderPersonalizationPreview() {
		const { initials, status } = preview;
		const invalid = status === 'invalid';

		input.setCustomValidity( invalid ? messages.invalid : '' );
		if ( invalid ) {
			input.setAttribute( 'aria-invalid', 'true' );
		} else {
			input.removeAttribute( 'aria-invalid' );
		}
		error.textContent = messages[ status ] ?? '';
		showInitials( initials, color.selectedOptions[ 0 ]?.dataset.hex ?? '' );
	}

	async function loadPreview( request ) {
		const { value, controller } = request;
		const timeout = setTimeout( () => controller.abort(), 5000 );
		try {
			request.initials = await requestInitialsPreview( previewUrl, value, controller.signal );
			request.status = request.initials === null ? 'invalid' : 'ready';
		} catch {
			request.status = 'unavailable';
		} finally {
			clearTimeout( timeout );
		}

		if ( preview === request && input.value === value ) {
			renderPersonalizationPreview();
		}
	}

	function updateInitials() {
		const value = input.value;
		if ( value === preview.value && preview.status !== 'unavailable' ) {
			renderPersonalizationPreview();
			return;
		}

		preview.controller?.abort();
		preview = { value, status: 'ready' };
		if ( value !== '' ) {
			preview.status = 'pending';
			preview.controller = new AbortController();
			preview.result = loadPreview( preview );
		}
		renderPersonalizationPreview();
	}

	function purchaseOptions( submitter ) {
		return JSON.stringify( Array.from( new FormData( form, submitter ) ) );
	}

	function cancelChangedAdd() {
		if ( ! pendingAdd ) {
			return;
		}

		const { submitter, options } = pendingAdd;
		if ( ( submitter && submitter.form !== form ) || purchaseOptions( submitter ) !== options ) {
			pendingAdd = null;
		}
	}

	async function submitAfterPreview( event ) {
		cancelChangedAdd();
		if ( input.value !== preview.value ) {
			updateInitials();
		}
		if ( preview.status !== 'pending' ) {
			return;
		}

		event.preventDefault();
		event.stopImmediatePropagation();
		const request = preview;
		if ( pendingAdd ) {
			return;
		}

		const submitter = event.submitter ?? undefined;
		const attempt = { submitter, options: purchaseOptions( submitter ) };
		pendingAdd = attempt;
		await request.result;

		cancelChangedAdd();
		if ( pendingAdd !== attempt ) {
			return;
		}

		pendingAdd = null;
		if ( preview === request && request.status !== 'invalid' ) {
			form.requestSubmit( submitter );
		}
	}

	input.addEventListener( 'input', updateInitials );
	input.addEventListener( 'change', updateInitials );
	input.addEventListener( 'compositionend', updateInitials );
	color.addEventListener( 'change', renderPersonalizationPreview );
	for ( const type of [ 'input', 'change', 'compositionend', 'click' ] ) {
		form.addEventListener( type, cancelChangedAdd );
	}
	form.addEventListener( 'submit', submitAfterPreview, true );
	window.addEventListener( 'pageshow', updateInitials );
	updateInitials();
}

initializeInitialsField();
