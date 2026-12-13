/**
 * Anexa automaticamente o header CSRF do CodeIgniter em chamadas AJAX de mutação (same-origin).
 */
(function ($) {
	'use strict';

	if (typeof $ !== 'function' || typeof $.ajaxPrefilter !== 'function') {
		return;
	}

	function ehMesmaOrigem(url) {
		if (!url) {
			return true;
		}
		try {
			var parsed = new URL(url, window.location.href);
			return parsed.origin === window.location.origin;
		} catch (e) {
			return true;
		}
	}

	$.ajaxPrefilter(function (options, originalOptions, jqXHR) {
		var metodo = (options.type || options.method || 'GET').toUpperCase();
		if (metodo === 'GET' || metodo === 'HEAD' || metodo === 'OPTIONS') {
			return;
		}
		if (!ehMesmaOrigem(options.url)) {
			return;
		}

		var metaHeader = document.querySelector('meta[name="csrf-header"]');
		var metaToken = document.querySelector('meta[name="csrf-token"]');
		var headerName = (metaHeader && metaHeader.getAttribute('content')) || 'X-CSRF-TOKEN';
		var token = metaToken && metaToken.getAttribute('content');

		if (!token) {
			return;
		}

		var headers = options.headers || {};
		var jaDefinido = Object.keys(headers).some(function (k) {
			return k.toLowerCase() === headerName.toLowerCase();
		});
		if (!jaDefinido) {
			jqXHR.setRequestHeader(headerName, token);
		}
	});
})(window.jQuery);
