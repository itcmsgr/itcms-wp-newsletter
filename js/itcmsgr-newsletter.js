/* ITCMS WP Newsletter: any number of forms and one popup, also on cached pages. */
(function () {
	'use strict';
	var stamps = new WeakMap(), KEY = 'itcmsgr_nl';

	/* What this browser remembers: member (has subscribed here), seen (last time the popup opened). No personal data. */
	function memory(change) {
		try {
			var m = JSON.parse(localStorage.getItem(KEY)) || {};
			if (change) { localStorage.setItem(KEY, JSON.stringify(Object.assign(m, change))); }
			return m;
		} catch (e) { return null; }
	}

	function post(form, data) {
		return fetch(form.dataset.ajax, { method: 'POST', credentials: 'same-origin', body: data }).then(function (r) {
			if (!r.ok) { throw new Error(r.status); }
			return r.json();
		});
	}
	function stamp(form) {
		var s = stamps.get(form);
		if (!s || Date.now() - s.at > 50 * 60 * 1000) {
			var d = new FormData();
			d.append('action', 'itcmsgr_nl_stamp');
			s = { at: Date.now() };
			s.ready = post(form, d).then(function (r) { s.got = Date.now(); return r.stamp; });
			s.ready.catch(function () { stamps.delete(form); });
			stamps.set(form, s);
		}
		return s;
	}
	function say(form, cls, text) {
		var p = form.querySelector('.itcmsgr-nl-response');
		p.className = 'itcmsgr-nl-response ' + cls;
		p.textContent = text;
	}
	function formOf(e) { return e.target.closest && e.target.closest('form.itcmsgr-nl-form'); }

	document.addEventListener('focusin', function (e) { var form = formOf(e); if (form) { stamp(form); } });
	document.addEventListener('submit', function (e) {
		var form = formOf(e);
		if (!form) { return; }
		e.preventDefault();
		var email = form.elements.email, agree = form.elements.agree, btn = form.querySelector('.itcmsgr-nl-submit');
		if (btn.disabled) { return; }
		email.removeAttribute('aria-invalid');
		if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
			email.setAttribute('aria-invalid', 'true');
			say(form, 'is-error', form.dataset.email);
			email.focus();
			return;
		}
		if (!agree.checked) { say(form, 'is-error', form.dataset.terms); agree.focus(); return; }
		btn.disabled = true;
		say(form, '', '');
		var s = stamp(form);
		s.ready.then(function (value) {
			// the server refuses a stamp younger than one second
			return new Promise(function (go) { setTimeout(function () { go(value); }, Math.max(0, 2100 - (Date.now() - s.got))); });
		}).then(function (value) {
			var d = new FormData(form);
			d.append('action', 'itcmsgr_nl_add_subscriber');
			d.append('mode', form.dataset.source);
			d.append('stamp', value);
			return post(form, d);
		}).then(function (r) {
			var good = r.s !== 'error';
			say(form, good ? 'is-good' : 'is-error', r.d);
			if (good) { form.classList.add('is-done'); memory({ member: 1 }); }
		}).catch(function () {
			stamps.delete(form);
			say(form, 'is-error', form.dataset.error);
		}).then(function () { btn.disabled = false; });
	});

	function popup() {
		if (document.querySelector('.itcmsgr-nl-page')) { memory({ member: 1 }); return; } // came from one of our emails
		var box = document.querySelector('dialog.itcmsgr-nl-popup'), m = memory();
		if (!box || !box.showModal || !m || m.member || (m.seen && Date.now() - m.seen < box.dataset.again * 864e5)) { return; }
		var pages = 1;
		try { pages = +(sessionStorage.getItem(KEY) || 0) + 1; sessionStorage.setItem(KEY, pages); } catch (e) { /* only by time */ }
		function open() {
			var a = document.activeElement;
			// never over somebody who is typing or over another open dialog
			if (document.hidden || document.querySelector('dialog[open], [aria-modal="true"]:not([hidden]):not([aria-hidden="true"])') || (a && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName))) { setTimeout(open, 5000); return; }
			m = memory();
			if (m.member || (m.seen && Date.now() - m.seen < box.dataset.again * 864e5)) { return; } // another tab
			memory({ seen: Date.now() });
			box.showModal();
			box.focus();
		}
		box.addEventListener('click', function (e) { if (e.target === box || e.target.closest('.itcmsgr-nl-close')) { box.close(); } });
		setTimeout(open, +box.dataset.pages && pages >= +box.dataset.pages ? 2000 : box.dataset.delay * 1000);
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', popup); } else { popup(); }
}());
