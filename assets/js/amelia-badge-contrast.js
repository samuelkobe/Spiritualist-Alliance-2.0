(function () {
	/**
	 * Given a CSS background value like "rgb(195, 217, 255)" or "rgba(...)",
	 * return a perceived-brightness value between 0 (black) and 1 (white).
	 * Uses the standard WCAG relative-luminance approximation.
	 */
	function luminanceFromBg(bg) {
		var m = bg.match(/\d+/g);
		if (!m || m.length < 3) return null;
		var r = parseInt(m[0]) / 255;
		var g = parseInt(m[1]) / 255;
		var b = parseInt(m[2]) / 255;
		return 0.299 * r + 0.587 * g + 0.114 * b;
	}

	function applyContrast(badge) {
		var bg = window.getComputedStyle(badge).backgroundColor;
		var lum = luminanceFromBg(bg);
		if (lum === null) return;
		// Light background → dark text; dark background → keep white
		badge.style.color = lum > 0.5 ? '#322b63' : '#ffffff';
	}

	function applyContrastToAll(root) {
		root.querySelectorAll('.am-eli__organizer-badge').forEach(applyContrast);
	}

	// Watch for Amelia injecting badges into the DOM
	var observer = new MutationObserver(function (mutations) {
		mutations.forEach(function (mutation) {
			mutation.addedNodes.forEach(function (node) {
				if (node.nodeType !== 1) return;
				if (node.classList && node.classList.contains('am-eli__organizer-badge')) {
					applyContrast(node);
				} else if (node.querySelector) {
					applyContrastToAll(node);
				}
			});
		});
	});

	document.addEventListener('DOMContentLoaded', function () {
		observer.observe(document.body, { childList: true, subtree: true });
	});
})();
