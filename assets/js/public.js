/**
 * Progressive enhancement PJAX (fetch + pushState) for PNTP Executivo archives.
 *
 * @package PNTP_Executivo
 */
(function () {
	'use strict';

	var activeController = null;
	var progressBar = null;
	var progressTimer = null;
	var debounceTimer = null;
	var requestSeq = 0;

	function getBar() {
		if (!progressBar) {
			progressBar = document.createElement('div');
			progressBar.className = 'wk-pntpe-progress-bar';
			progressBar.setAttribute('aria-hidden', 'true');
			document.body.appendChild(progressBar);
		}
		return progressBar;
	}

	function startBar(seq) {
		var bar = getBar();
		window.clearTimeout(progressTimer);
		bar.style.width = '20%';
		bar.classList.add('is-active');
		progressTimer = window.setTimeout(function () {
			if (seq === requestSeq && bar.classList.contains('is-active')) {
				bar.style.width = '75%';
			}
		}, 120);
	}

	function endBar(seq) {
		if (!progressBar || seq !== requestSeq) {
			return;
		}
		window.clearTimeout(progressTimer);
		progressBar.style.width = '100%';
		progressTimer = window.setTimeout(function () {
			if (seq !== requestSeq) {
				return;
			}
			progressBar.classList.remove('is-active');
			progressBar.style.width = '0';
		}, 180);
	}

	function findRoot(doc) {
		return doc.querySelector('[data-pntpe-region="archive"]');
	}

	function buildFormUrl(form) {
		var url = new URL(form.getAttribute('action') || window.location.pathname, window.location.origin);
		var fd = new window.FormData(form);
		url.search = '';
		fd.forEach(function (val, key) {
			url.searchParams.append(key, String(val));
		});
		return url.toString();
	}

	function swapExecutivo(urlStr, pushHistory, focusName, expectedVal) {
		var root = findRoot(document);
		if (!root || typeof window.fetch !== 'function' || typeof window.DOMParser !== 'function') {
			window.location.href = urlStr;
			return;
		}
		window.clearTimeout(debounceTimer);
		debounceTimer = null;
		if (activeController && typeof activeController.abort === 'function') {
			activeController.abort();
		}
		activeController = typeof window.AbortController === 'function' ? new window.AbortController() : null;

		var seq = ++requestSeq;
		root.classList.add('wk-pntpe-is-loading');
		startBar(seq);

		var opts = { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } };
		if (activeController) {
			opts.signal = activeController.signal;
		}

		window.fetch(urlStr, opts)
			.then(function (r) {
				if (!r.ok) {
					throw new Error('HTTP ' + r.status);
				}
				return r.text();
			})
			.then(function (html) {
				if (seq !== requestSeq) {
					return;
				}
				if (focusName && typeof expectedVal === 'string') {
					var live = root.querySelector('[name="' + focusName.replace(/"/g, '\\"') + '"]');
					if (live && live.value !== expectedVal) {
						root.classList.remove('wk-pntpe-is-loading');
						endBar(seq);
						return;
					}
				}
				var doc = new window.DOMParser().parseFromString(html, 'text/html');
				var next = findRoot(doc);
				if (!next) {
					window.location.href = urlStr;
					return;
				}
				root.innerHTML = next.innerHTML;
				root.classList.remove('wk-pntpe-is-loading');
				if (doc.title) {
					document.title = doc.title;
				}
				if (pushHistory && window.history && typeof window.history.pushState === 'function') {
					window.history.pushState({ pntpePjax: true }, '', urlStr);
				}
				if (focusName) {
					var inp = root.querySelector('[name="' + focusName.replace(/"/g, '\\"') + '"]');
					if (inp) {
						inp.focus();
						if (typeof inp.setSelectionRange === 'function' && inp.value) {
							inp.setSelectionRange(inp.value.length, inp.value.length);
						}
					}
				}
				endBar(seq);
			})
			.catch(function (err) {
				if (err && err.name === 'AbortError') {
					return;
				}
				if (seq !== requestSeq) {
					return;
				}
				root.classList.remove('wk-pntpe-is-loading');
				endBar(seq);
				window.location.href = urlStr;
			});
	}

	document.addEventListener('click', function (e) {
		if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
			return;
		}
		var link = e.target.closest('a[href]');
		if (!link || link.target === '_blank' || link.hasAttribute('data-no-pjax')) {
			return;
		}
		var root = findRoot(document);
		if (!root || !root.contains(link)) {
			return;
		}
		if (!link.closest('.pntp-tabs, .pntp-pagination, .pntp-filters, .wk-pntpe-tabs, .wk-pntpe-pagination, .wk-pntpe-filters')) {
			return;
		}
		e.preventDefault();
		swapExecutivo(link.href, true, null, null);
	});

	document.addEventListener('submit', function (e) {
		var form = e.target;
		if (!form || !form.classList || (!form.classList.contains('pntp-filters') && !form.classList.contains('wk-pntpe-filters'))) {
			return;
		}
		var root = findRoot(document);
		if (!root || !root.contains(form)) {
			return;
		}
		e.preventDefault();
		swapExecutivo(buildFormUrl(form), true, null, null);
	});

	document.addEventListener('input', function (e) {
		var input = e.target;
		if (!input || input.tagName !== 'INPUT' || !input.closest('.pntp-filters, .wk-pntpe-filters')) {
			return;
		}
		var form = input.closest('form');
		var root = findRoot(document);
		if (!form || !root || !root.contains(form)) {
			return;
		}
		var name = input.getAttribute('name') || '';
		var val = input.value;
		requestSeq++;
		if (activeController && typeof activeController.abort === 'function') {
			activeController.abort();
		}
		window.clearTimeout(debounceTimer);
		debounceTimer = window.setTimeout(function () {
			swapExecutivo(buildFormUrl(form), true, name, val);
		}, 300);
	});

	window.addEventListener('popstate', function () {
		if (findRoot(document)) {
			swapExecutivo(window.location.href, false, null, null);
		}
	});
})();
