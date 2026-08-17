(function () {
	var cfg = window.saAmeliaGate;
	if ( ! cfg || ! cfg.memberOnlyNames || ! cfg.memberOnlyNames.length ) return;

	function handleFooter( footer ) {
		// Find the event name from the dialog that contains this footer
		var dialog = footer.closest( '.am-dialog-el, .el-dialog' );
		if ( ! dialog ) return;

		var nameEl = dialog.querySelector( '.am-ec__info-name' );
		if ( ! nameEl ) return;

		var eventName = nameEl.textContent.trim();
		if ( cfg.memberOnlyNames.indexOf( eventName ) === -1 ) return;

		var btn = footer.querySelector( '.am-button--primary' );
		if ( ! btn ) return;

		if ( cfg.isMember ) {
			// Member — hide button and show a reminder note
			btn.style.display = 'none';
			var note = document.createElement( 'p' );
			note.className = 'am-members-gate-msg';
			note.style.cssText = 'margin: 8px 0 0; font-size: 13px; text-align: center;';
			note.textContent = 'This is a members-only event. Details will be emailed to you before the event.';
			footer.appendChild( note );
		} else {
			// Non-member / logged out — hide button, show red "Members Only" label + login link
			btn.style.display = 'none';

			var msg = document.createElement( 'p' );
			msg.className = 'am-members-gate-msg';
			msg.style.cssText = 'margin: 8px 0 0; font-size: 13px; text-align: center;';
			msg.innerHTML = '<strong style="color: #fe7a7a; font-weight: 700;">Members Only</strong><br>Already a member? <a href="' + cfg.loginUrl + '">Log in</a>';
			footer.appendChild( msg );
		}
	}

	// Watch for Amelia rendering the dialog footer (Vue renders it dynamically)
	var observer = new MutationObserver( function ( mutations ) {
		mutations.forEach( function ( mutation ) {
			mutation.addedNodes.forEach( function ( node ) {
				if ( node.nodeType !== 1 ) return;
				if ( node.classList && node.classList.contains( 'am-elf__footer' ) ) {
					handleFooter( node );
				} else if ( node.querySelector ) {
					var f = node.querySelector( '.am-elf__footer' );
					if ( f ) handleFooter( f );
				}
			} );
		} );
	} );

	document.addEventListener( 'DOMContentLoaded', function () {
		observer.observe( document.body, { childList: true, subtree: true } );
	} );
} )();
