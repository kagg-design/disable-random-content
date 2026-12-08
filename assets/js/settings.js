( () => {
	const mode = document.getElementById( 'drc-redirect-mode' );
	const archives = document.getElementById( 'drc-archive-fields' );

	if ( ! mode || ! archives ) {
		return;
	}

	const updateVisibility = () => {
		archives.hidden = mode.value !== 'selected';
	};

	mode.addEventListener( 'change', updateVisibility );
	window.addEventListener( 'pageshow', updateVisibility );
	updateVisibility();
} )();
