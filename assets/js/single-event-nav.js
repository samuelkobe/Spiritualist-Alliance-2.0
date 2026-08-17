(function () {
	// Only run on single event pages (Blocksy adds this body class).
	if ( ! document.body.classList.contains( 'single-event' ) ) return;

	var nav = document.querySelector( 'article .post-navigation' );
	if ( ! nav ) return;

	var article = nav.closest( 'article' );
	if ( ! article ) return;

	var clone = nav.cloneNode( true );
	clone.classList.add( 'sa-event-nav--top' );

	// Insert before the article's first child (the hero / title area).
	article.insertBefore( clone, article.firstChild );
})();
