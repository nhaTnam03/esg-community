/**
 * Logic frontend Trợ lý AI ESG + MCP: gọi REST API nội bộ kèm X-WP-Nonce,
 * hiển thị liên kết/huy hiệu MCP an toàn bằng DOM API (không dùng innerHTML) và hỗ trợ Escape WCAG.
 */
(function () {
	'use strict';
	const cfg = window.esgChatbotConfig || {};
	const toggleBtn = document.getElementById('esg-ai-toggle');
	const closeBtn = document.getElementById('esg-ai-close');
	const panel = document.getElementById('esg-ai-panel');
	const form = document.getElementById('esg-ai-form');
	const input = document.getElementById('esg-ai-input');
	const sendBtn = document.getElementById('esg-ai-send');
	const logBox = document.getElementById('esg-ai-messages');
	if (!toggleBtn || !panel || !form || !input || !logBox || !cfg.restUrl) return;

	const setOpen = (open) => {
		panel.hidden = !open;
		toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
		(open ? input : toggleBtn).focus();
	};
	const safeHttpUrl = (raw) => {
		try {
			const u = new URL(String(raw || ''), window.location.origin);
			return u.protocol === 'http:' || u.protocol === 'https:' ? u.href : '';
		} catch (e) { return ''; }
	};
	const appendMsg = (text, variant, links, tools) => {
		const el = document.createElement('div');
		el.className = 'esg-ai-msg esg-ai-msg--' + variant;
		const p = document.createElement('div');
		p.textContent = text; // Dùng textContent để chống DOM XSS.
		el.appendChild(p);
		if (Array.isArray(links) && links.length > 0) {
			const nav = document.createElement('div');
			nav.className = 'esg-ai-links';
			links.forEach((item) => {
				const href = safeHttpUrl(item && item.url);
				if (!href) return;
				const a = document.createElement('a');
				a.className = 'esg-ai-link';
				a.href = href;
				a.target = '_blank';
				a.rel = 'noopener noreferrer';
				a.textContent = String(item.label || href);
				nav.appendChild(a);
			});
			if (nav.childElementCount > 0) el.appendChild(nav);
		}
		logBox.appendChild(el);
		logBox.scrollTop = logBox.scrollHeight;
		return el;
	};
	const submitPrompt = async (raw) => {
		const prompt = raw.trim().slice(0, cfg.maxLen || 500);
		if (!prompt || sendBtn.disabled) return;
		appendMsg(prompt, 'user');
		input.value = '';
		sendBtn.disabled = true;
		const typing = appendMsg('Đang tìm thông tin...', 'bot');
		try {
			const res = await fetch(cfg.restUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce || '' },
				body: JSON.stringify({ prompt }),
			});
			const data = await res.json();
			typing.remove();
			if (res.ok) {
				appendMsg(data.reply || 'Không có phản hồi.', 'bot', data.links, data.mcp_tools);
			} else {
				appendMsg(data.message || 'Không thể kết nối trợ lý.', 'err');
			}
		} catch (e) {
			typing.remove();
			appendMsg('Lỗi kết nối mạng. Vui lòng thử lại sau.', 'err');
		} finally {
			sendBtn.disabled = false;
			if (!panel.hidden) input.focus();
		}
	};

	toggleBtn.addEventListener('click', () => setOpen(panel.hidden));
	if (closeBtn) closeBtn.addEventListener('click', () => setOpen(false));
	document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !panel.hidden) setOpen(false); });
	form.addEventListener('submit', (e) => { e.preventDefault(); submitPrompt(input.value); });
	document.querySelectorAll('[data-esg-prompt]').forEach((c) => c.addEventListener('click', () => submitPrompt(c.getAttribute('data-esg-prompt') || '')));
})();
