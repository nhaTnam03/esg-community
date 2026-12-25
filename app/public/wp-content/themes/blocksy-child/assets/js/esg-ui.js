/**
 * ESG Community Child Theme - Accessible Deferred UI Behavior
 * Xu ly A11y cho modal (.esg-modal-backdrop: Escape, focus trap, focus return),
 * dieu huong ban phim chuan WAI-ARIA cho tabs ([role="tablist"]), va dong menu dropdown/drawer.
 * Khong su dung jQuery (Zero jQuery bloat), tai bang thuoc tinh defer.
 */
(function () {
	'use strict';

	var FOCUSABLE_SELECTOR = [
		'a[href]',
		'button:not([disabled])',
		'input:not([disabled]):not([type="hidden"])',
		'select:not([disabled])',
		'textarea:not([disabled])',
		'[tabindex]:not([tabindex="-1"])'
	].join(', ');

	/* ======================================================================
	 * 1. Modal Accessibility: Focus Trap, Escape Key & Focus Return
	 * ====================================================================== */
	var lastExternalTrigger = null;
	var lastModalTrigger = null;

	function getVisibleModal() {
		var modals = document.querySelectorAll('.esg-modal-backdrop');
		for (var i = modals.length - 1; i >= 0; i--) {
			if (!modals[i].hasAttribute('hidden')) {
				return modals[i];
			}
		}
		return null;
	}

	function captureExternalTrigger(event) {
		if (getVisibleModal()) {
			return;
		}
		var target = event && event.target ? event.target : document.activeElement;
		if (!target || target === document || target === document.body || target === document.documentElement) {
			return;
		}
		if (target.closest && target.closest('.esg-modal-backdrop')) {
			return;
		}
		var control = target.closest
			? (target.closest('button, [href], input, select, textarea, [tabindex]') || target)
			: target;
		lastExternalTrigger = control;
	}

	document.addEventListener('pointerdown', captureExternalTrigger, true);
	document.addEventListener('focusin', captureExternalTrigger, true);
	document.addEventListener('keydown', function (event) {
		if (event.key === 'Enter' || event.key === ' ') {
			captureExternalTrigger(event);
		}
	}, true);

	function getFocusableNodes(container) {
		var nodes = Array.prototype.slice.call(container.querySelectorAll(FOCUSABLE_SELECTOR));
		return nodes.filter(function (el) {
			return !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length);
		});
	}

	function restoreTriggerFocus() {
		var returnEl = lastModalTrigger || lastExternalTrigger;
		lastModalTrigger = null;
		if (returnEl && document.contains(returnEl) && typeof returnEl.focus === 'function') {
			try {
				returnEl.focus();
			} catch (err) {}
		}
	}

	function closeBackdropModal(modal) {
		if (!modal || modal.hasAttribute('hidden')) {
			return;
		}
		// Uu tien kich hoat nut dong co san de dong bo trang thai voi script goc
		var closeBtn = modal.querySelector('[data-esg-close-modal]');
		if (closeBtn) {
			closeBtn.click();
		}
		if (!modal.hasAttribute('hidden')) {
			modal.setAttribute('hidden', 'hidden');
			document.body.style.overflow = '';
		}
		restoreTriggerFocus();
	}

	// Theo doi thay doi thuoc tinh hidden tren .esg-modal-backdrop de bat trigger & focus
	if ('MutationObserver' in window) {
		var modalObserver = new MutationObserver(function (mutations) {
			mutations.forEach(function (mutation) {
				var target = mutation.target;
				if (!target || !target.classList || !target.classList.contains('esg-modal-backdrop')) {
					return;
				}
				if (!target.hasAttribute('hidden')) {
					if (!lastModalTrigger) {
						if (lastExternalTrigger && !target.contains(lastExternalTrigger)) {
							lastModalTrigger = lastExternalTrigger;
						} else if (document.activeElement && !target.contains(document.activeElement)) {
							lastModalTrigger = document.activeElement;
						}
					}
					var focusables = getFocusableNodes(target);
					if (focusables.length > 0 && !target.contains(document.activeElement)) {
						try {
							focusables[0].focus();
						} catch (err) {}
					}
				} else if (lastModalTrigger) {
					restoreTriggerFocus();
				}
			});
		});

		document.querySelectorAll('.esg-modal-backdrop').forEach(function (backdrop) {
			modalObserver.observe(backdrop, { attributes: true, attributeFilter: ['hidden'] });
		});
	}

	document.addEventListener('keydown', function (event) {
		var activeModal = getVisibleModal();

		// Escape dong modal va tra focus ve nut kich hoat ban dau
		if (event.key === 'Escape') {
			if (activeModal) {
				event.preventDefault();
				closeBackdropModal(activeModal);
				return;
			}

			// Dong dropdown header neu dang focus bang ban phim
			var activeDrop = document.activeElement && document.activeElement.closest
				? document.activeElement.closest('.esg-hdr-item')
				: null;
			if (activeDrop && activeDrop.querySelector('.esg-hdr-dropdown')) {
				var topLink = activeDrop.querySelector('.esg-hdr-link');
				if (topLink && document.activeElement !== topLink) {
					topLink.focus();
				} else if (document.activeElement && typeof document.activeElement.blur === 'function') {
					document.activeElement.blur();
				}
				return;
			}

			// Tra focus ve nut burger khi dong mobile drawer bang Escape
			var openDrawer = document.querySelector('[data-esg-mobile-drawer]:not([hidden])');
			if (openDrawer) {
				var toggleBtn = document.querySelector('[data-esg-mobile-toggle][aria-controls="' + openDrawer.id + '"]');
				if (toggleBtn && typeof toggleBtn.focus === 'function') {
					setTimeout(function () {
						if (openDrawer.hasAttribute('hidden')) {
							toggleBtn.focus();
						}
					}, 0);
				}
			}
			return;
		}

		// Giu vong lap Tab / Shift+Tab ben trong modal dang mo (Focus Trap)
		if (event.key === 'Tab' && activeModal) {
			var focusables = getFocusableNodes(activeModal);
			if (focusables.length === 0) {
				event.preventDefault();
				return;
			}
			var first = focusables[0];
			var last = focusables[focusables.length - 1];
			if (event.shiftKey && (document.activeElement === first || !activeModal.contains(document.activeElement))) {
				event.preventDefault();
				last.focus();
			} else if (!event.shiftKey && document.activeElement === last) {
				event.preventDefault();
				first.focus();
			}
		}
	});

	/* ======================================================================
	 * 2. WAI-ARIA Keyboard Tabs (ArrowLeft/Right/Up/Down, Home, End)
	 * ====================================================================== */
	function syncRovingTabindex(tablist, activeTab) {
		var tabs = tablist.querySelectorAll('[role="tab"]');
		tabs.forEach(function (tab) {
			var isSelected = activeTab ? tab === activeTab : tab.getAttribute('aria-selected') === 'true';
			tab.setAttribute('tabindex', isSelected ? '0' : '-1');
		});
	}

	document.querySelectorAll('[role="tablist"]').forEach(function (tablist) {
		var tabs = Array.prototype.slice.call(tablist.querySelectorAll('[role="tab"]'));
		if (tabs.length < 2) {
			return;
		}

		syncRovingTabindex(tablist, null);

		// Dong bo roving tabindex neu script khac doi aria-selected (VD: ?tab=individual)
		if ('MutationObserver' in window) {
			var tabObserver = new MutationObserver(function () {
				syncRovingTabindex(tablist, null);
			});
			tabs.forEach(function (tab) {
				tabObserver.observe(tab, { attributes: true, attributeFilter: ['aria-selected'] });
			});
		}

		tablist.addEventListener('click', function (event) {
			var clicked = event.target && event.target.closest ? event.target.closest('[role="tab"]') : null;
			if (clicked && tablist.contains(clicked)) {
				syncRovingTabindex(tablist, clicked);
			}
		});

		tablist.addEventListener('keydown', function (event) {
			var current = event.target && event.target.closest ? event.target.closest('[role="tab"]') : null;
			if (!current || !tablist.contains(current)) {
				return;
			}

			var index = tabs.indexOf(current);
			if (index === -1) {
				return;
			}

			var nextIndex = -1;
			if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
				nextIndex = (index + 1) % tabs.length;
			} else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
				nextIndex = (index - 1 + tabs.length) % tabs.length;
			} else if (event.key === 'Home') {
				nextIndex = 0;
			} else if (event.key === 'End') {
				nextIndex = tabs.length - 1;
			}

			if (nextIndex !== -1) {
				event.preventDefault();
				var targetTab = tabs[nextIndex];
				syncRovingTabindex(tablist, targetTab);
				targetTab.focus();
				targetTab.click();
			}
		});
	});

	/* ======================================================================
	 * 3. Việt hóa placeholder tìm kiếm mặc định của Blocksy
	 * ====================================================================== */
	function localizeBlocksySearchPlaceholder() {
		var inputs = document.querySelectorAll('input[type="search"], input[type="text"]');
		Array.prototype.forEach.call(inputs, function (input) {
			if (input.placeholder === 'Start typing to search') {
				input.placeholder = 'Tìm kiếm bài viết, gói ESG...';
				input.setAttribute('aria-label', 'Tìm kiếm bài viết, gói ESG');
			}
		});
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', localizeBlocksySearchPlaceholder);
	} else {
		localizeBlocksySearchPlaceholder();
	}
	document.addEventListener('focusin', localizeBlocksySearchPlaceholder);

	/* Header search */
	var headerSearches = Array.prototype.slice.call(document.querySelectorAll('[data-esg-header-search]'));
	function closeHeaderSearch(control, returnFocus) {
		var trigger = control.querySelector('[data-esg-search-toggle]');
		var panel = trigger && document.getElementById(trigger.getAttribute('aria-controls'));
		if (!panel) return;
		panel.hidden = true;
		trigger.setAttribute('aria-expanded', 'false');
		if (returnFocus) trigger.focus();
	}
	headerSearches.forEach(function (control) {
		var trigger = control.querySelector('[data-esg-search-toggle]');
		var panel = trigger && document.getElementById(trigger.getAttribute('aria-controls'));
		if (!panel) return;
		var form = panel.querySelector('form');
		var input = panel.querySelector('input[type="search"]');
		var clearBtn = panel.querySelector('[data-esg-search-clear]');
		function syncClear() {
			if (clearBtn && input) clearBtn.hidden = !input.value.trim();
		}
		trigger.addEventListener('click', function () {
			var wasOpen = !panel.hidden;
			headerSearches.forEach(function (other) { closeHeaderSearch(other, false); });
			if (!wasOpen) {
				panel.hidden = false;
				trigger.setAttribute('aria-expanded', 'true');
				if (input) {
					syncClear();
					input.focus({ preventScroll: true });
					if (input.value) input.select();
				}
			}
		});
		if (input) {
			input.addEventListener('input', syncClear);
		}
		if (clearBtn && input) {
			clearBtn.addEventListener('click', function () {
				input.value = '';
				syncClear();
				input.focus({ preventScroll: true });
			});
		}
		if (form && input) {
			form.addEventListener('submit', function (event) {
				var term = input.value.trim();
				if (!term) {
					event.preventDefault();
					input.value = '';
					syncClear();
					input.focus({ preventScroll: true });
					return;
				}
				input.value = term;
			});
		}
		panel.querySelector('[data-esg-search-close]').addEventListener('click', function () {
			closeHeaderSearch(control, true);
		});
		control.addEventListener('focusout', function (event) {
			if (event.relatedTarget && !control.contains(event.relatedTarget)) closeHeaderSearch(control, false);
		});
	});
	document.addEventListener('click', function (event) {
		headerSearches.forEach(function (control) {
			if (!control.contains(event.target)) closeHeaderSearch(control, false);
		});
	});
	document.addEventListener('keydown', function (event) {
		if (event.key !== 'Escape') return;
		headerSearches.forEach(function (control) {
			var trigger = control.querySelector('[data-esg-search-toggle]');
			if (trigger && trigger.getAttribute('aria-expanded') === 'true') closeHeaderSearch(control, true);
		});
	});
})();
