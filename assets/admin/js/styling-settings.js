/*!
 * Styling & Labels: colour presets, pickers and live preview (wp-admin).
 *
 * Loaded only on the plugin's settings screen \u2014 see WCRB_STYLING.
 */
(function () {
	'use strict';

	var root = document.querySelector('[data-wcrb-presets]');
	if (!root) {
		return;
	}

	var presets = {
		default:  { primary: '#063e70', secondary: '#fd6742', sidebar: '#172338' },
		ocean:    { primary: '#0f766e', secondary: '#f59e0b', sidebar: '#0b2d33' },
		grape:    { primary: '#6d28d9', secondary: '#ec4899', sidebar: '#221b3a' },
		forest:   { primary: '#166534', secondary: '#ca8a04', sidebar: '#14261b' },
		graphite: { primary: '#374151', secondary: '#ef4444', sidebar: '#111827' }
	};

	function normalize(value) {
		if (!value) {
			return '';
		}
		value = value.trim();
		if (value.charAt(0) !== '#') {
			value = '#' + value;
		}
		if (/^#[0-9a-fA-F]{3}$/.test(value)) {
			value = '#' + value[1] + value[1] + value[2] + value[2] + value[3] + value[3];
		}
		return /^#[0-9a-fA-F]{6}$/.test(value) ? value.toLowerCase() : '';
	}

	function picker(key) {
		return document.querySelector('[data-wcrb-color="' + key + '"]');
	}

	function hexField(key) {
		return document.querySelector('[data-wcrb-color-hex="' + key + '"]');
	}

	function setColor(key, value) {
		if (picker(key)) {
			picker(key).value = value;
		}
		if (hexField(key)) {
			hexField(key).value = value.toUpperCase();
		}
	}

	function readColor(key) {
		return normalize(hexField(key) && hexField(key).value) || (picker(key) ? picker(key).value : '');
	}

	/*
	 * The dashboard palette and the Backend Colors section are stored in different
	 * options on the server (`wcrb_<key>_color` vs `wcrb_primary_color` /
	 * `wcrb_secondary_color`), so they are deliberately NOT mirrored in the browser:
	 * changing a dashboard colour must leave the admin-side colours untouched.
	 */

	// Text on a filled colour: dark ink on light fills, white on dark ones.
	function ink(hex) {
		hex = normalize(hex) || '#ffffff';
		var lin = function (c) {
			return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
		};
		var lum = 0.2126 * lin(parseInt(hex.substr(1, 2), 16) / 255) +
			0.7152 * lin(parseInt(hex.substr(3, 2), 16) / 255) +
			0.0722 * lin(parseInt(hex.substr(5, 2), 16) / 255);
		return lum > 0.55 ? '#111827' : '#ffffff';
	}

	// Mirrors WCRB_STYLING::mix_color() so the preview matches the real output.
	function mix(a, b, amount) {
		a = normalize(a) || '#000000';
		b = normalize(b) || '#ffffff';
		var out = '#';
		for (var i = 1; i <= 5; i += 2) {
			var ca = parseInt(a.substr(i, 2), 16);
			var cb = parseInt(b.substr(i, 2), 16);
			var v = Math.round(ca + (cb - ca) * amount).toString(16);
			out += ('0' + v).slice(-2);
		}
		return out;
	}

	function refreshPreview() {
		var preview = document.querySelector('[data-wcrb-preview]');
		if (!preview) {
			return;
		}

		var p = {
			primary: readColor('primary'),
			secondary: readColor('secondary'),
			sidebar: readColor('sidebar'),
			sidebarText: readColor('sidebar_text'),
			page: readColor('page_background'),
			card: readColor('card_background'),
			heading: readColor('heading_text'),
			body: readColor('body_text'),
			border: readColor('border')
		};

		var sidebar = preview.querySelector('[data-wcrb-preview="sidebar"]');
		if (sidebar) {
			sidebar.style.background = p.sidebar;
			sidebar.style.color = p.sidebarText;
		}

		var navs = preview.querySelectorAll('.wcrb-color-preview-nav');
		for (var i = 0; i < navs.length; i++) {
			navs[i].style.color = p.sidebarText;
			if (navs[i].classList.contains('wcrb-color-preview-nav-active')) {
				navs[i].style.background = p.primary;
				navs[i].style.color = ink(p.primary);
			}
		}

		preview.style.background = p.page;

		var main = preview.querySelector('[data-wcrb-preview="card"]');
		if (main) {
			main.style.background = p.card;
			main.style.border = '1px solid ' + p.border;
			main.style.borderRadius = '8px';
		}

		var title = preview.querySelector('[data-wcrb-preview="heading"]');
		if (title) {
			title.style.color = p.heading;
		}

		var muted = preview.querySelectorAll('[data-wcrb-preview="text"]');
		for (var m = 0; m < muted.length; m++) {
			muted[m].style.color = mix(p.body, p.page, 0.35);
		}

		var btns = preview.querySelectorAll('[data-wcrb-preview="primary"]');
		for (var b = 0; b < btns.length; b++) {
			if (btns[b].classList.contains('wcrb-color-preview-nav')) {
				continue;
			}
			btns[b].style.background = p.primary;
			btns[b].style.color = ink(p.primary);
			btns[b].style.border = '0';
		}

		var outline = preview.querySelector('[data-wcrb-preview="outline"]');
		if (outline) {
			outline.style.background = 'transparent';
			outline.style.color = p.primary;
			outline.style.border = '1px solid ' + p.primary;
		}

		var badge = preview.querySelector('[data-wcrb-preview="secondary"]');
		if (badge) {
			badge.style.background = p.secondary;
			badge.style.color = ink(p.secondary);
		}
	}

	// Presets fill the three colours they define; everything else keeps its value.
	root.addEventListener('click', function (e) {
		var button = e.target.closest('[data-wcrb-preset]');
		if (!button) {
			return;
		}
		var preset = presets[button.getAttribute('data-wcrb-preset')];
		if (!preset) {
			return;
		}
		setColor('primary', preset.primary);
		setColor('secondary', preset.secondary);
		setColor('sidebar', preset.sidebar);
		setColor('print_header', preset.primary);
		refreshPreview();
	});

	// Picker <-> hex text field, both directions.
	document.addEventListener('input', function (e) {
		if (!e.target.matches) {
			return;
		}
		if (e.target.matches('[data-wcrb-color]')) {
			var key = e.target.getAttribute('data-wcrb-color');
			setColor(key, normalize(e.target.value) || e.target.value);
			refreshPreview();
		} else if (e.target.matches('[data-wcrb-color-hex]')) {
			var value = normalize(e.target.value);
			if (value) {
				setColor(e.target.getAttribute('data-wcrb-color-hex'), value);
				refreshPreview();
			}
		}
	});

	// Reset one field to its built-in default.
	document.addEventListener('click', function (e) {
		var button = e.target.closest('[data-wcrb-color-reset]');
		if (!button) {
			return;
		}
		e.preventDefault();
		setColor(button.getAttribute('data-wcrb-color-reset'), (button.getAttribute('data-default') || '#000000').toLowerCase());
		refreshPreview();
	});

	refreshPreview();
})();
