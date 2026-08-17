(function () {
	if (!window.IntersectionObserver) return;

	// Only run if Blocksy's reveal is active — confirmed by at least one card
	// on the page already having the data-reveal attribute.
	if (!document.querySelector('[data-reveal]')) return;

	var io = new IntersectionObserver(
		function (entries) {
			entries
				.filter(function (e) { return e.isIntersecting; })
				.forEach(function (e) {
					e.target.dataset.reveal = 'yes';
					io.unobserve(e.target);
				});
		},
		{ threshold: 0.15 }
	);

	document.querySelectorAll('.sa-service-group-heading[data-reveal]').forEach(function (el) {
		io.observe(el);
	});
})();
