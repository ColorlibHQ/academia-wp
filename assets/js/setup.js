( function () {
	const finder = document.querySelector( '#ac-find' );
	if ( finder ) {
		const cards = Array.from( document.querySelectorAll( '.ac-card' ) );
		finder.addEventListener( 'input', () => {
			const term = finder.value.trim().toLowerCase();
			cards.forEach( card => {
				const text = card.dataset.starter + ' ' + card.querySelector( 'h2' ).textContent + ' ' + card.querySelector( 'p' ).textContent;
				card.hidden = ! text.toLowerCase().includes( term );
			} );
			document.querySelector( '#ac-empty' ).hidden = cards.some( card => ! card.hidden );
		} );
	}
	const form = document.querySelector( '.ac-custom' );
	if ( ! form ) return;
	const fields = form.elements;
	const preview = () => fields.preview.click();
	let pending;
	form.addEventListener( 'keydown', event => {
		if ( event.key === 'Enter' && event.target.matches( 'input' ) && ! event.isComposing ) {
			event.preventDefault();
			preview();
		}
	} );
	form.addEventListener( 'input', () => {
		clearTimeout( pending );
		fields.preview_page.disabled = fields.one_page.checked;
		if ( fields.one_page.checked ) fields.preview_page.value = 'home';
		pending = setTimeout( preview, 450 );
	} );
	form.addEventListener( 'submit', event => {
		clearTimeout( pending );
		if ( ! event.submitter ) {
			event.preventDefault();
			preview();
		}
	} );
	const mobile = form.querySelector( '.ac-mobile' );
	mobile.addEventListener( 'click', () => {
		mobile.setAttribute( 'aria-pressed', form.querySelector( 'iframe' ).classList.toggle( 'is-phone' ) );
	} );
	form.querySelector( '.ac-logo' ).addEventListener( 'click', () => {
		const chooser = wp.media( { multiple: false, library: { type: 'image' } } );
		chooser.on( 'select', () => {
			fields.logo.value = chooser.state().get( 'selection' ).first().id;
			preview();
		} );
		chooser.open();
	} );
	form.querySelector( '.ac-reset' ).addEventListener( 'click', () => {
		fields.logo.value = '0';
		preview();
	} );
	preview();
}() );
