/**
 * Mengaktifkan Omni Search Navbar (live autocomplete + pintasan keyboard Ctrl+K / "/")
 * serta aksi "Tandai Sudah Dibaca" pada Lonceng Notifikasi secara CSP-safe.
 */
export function initOmniSearch() {
    const container = document.querySelector('[data-omni-search]');
    if (!container) return;

    const form = container.querySelector('[data-omni-form]');
    const input = container.querySelector('[data-omni-input]');
    const panel = container.querySelector('[data-omni-panel]');
    const resultsBox = container.querySelector('[data-omni-results]');
    if (!form || !input || !panel || !resultsBox) return;

    const searchUrl = form.getAttribute('action') || '/omni-search';
    let debounceTimer = null;
    let activeController = null;

    const closePanel = () => panel.classList.add('hidden');
    const openPanel = () => panel.classList.remove('hidden');

    const renderGroups = (payload) => {
        resultsBox.textContent = '';

        const groups = Array.isArray(payload?.groups) ? payload.groups : [];
        const query = String(payload?.query || '');

        if (groups.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'px-4 py-5 text-center text-xs text-slate-500';
            empty.textContent = query
                ? `Tidak ada hasil untuk "${query}". Tekan Enter untuk pencarian penuh.`
                : 'Ketik nama sekolah, NPSN, kode tiket, atau modul...';
            resultsBox.appendChild(empty);
            return;
        }

        groups.forEach((group) => {
            const header = document.createElement('div');
            header.className = 'px-3 pt-2.5 pb-1 text-[10px] font-extrabold uppercase tracking-wider text-slate-400';
            header.textContent = group.label || '';
            resultsBox.appendChild(header);

            (group.items || []).forEach((item) => {
                const link = document.createElement('a');
                link.href = item.url || '#';
                link.className = 'flex items-center justify-between gap-2.5 px-3 py-2 rounded-xl hover:bg-[#FFF9F6] transition-colors group';

                const textWrap = document.createElement('div');
                textWrap.className = 'min-w-0';

                const titleEl = document.createElement('div');
                titleEl.className = 'text-xs font-bold text-slate-900 group-hover:text-[#EA4A18] truncate';
                titleEl.textContent = item.title || '';

                const subEl = document.createElement('div');
                subEl.className = 'text-[11px] text-slate-500 truncate';
                subEl.textContent = item.subtitle || '';

                textWrap.appendChild(titleEl);
                textWrap.appendChild(subEl);

                const badge = document.createElement('span');
                badge.className = 'px-2 py-0.5 text-[10px] font-semibold bg-slate-100 text-slate-600 rounded-full shrink-0';
                badge.textContent = item.badge || '';

                link.appendChild(textWrap);
                link.appendChild(badge);
                resultsBox.appendChild(link);
            });
        });

        if (query !== '') {
            const footer = document.createElement('a');
            footer.href = `${searchUrl}?q=${encodeURIComponent(query)}`;
            footer.className = 'mt-1.5 flex items-center justify-between px-3 py-2 rounded-xl bg-slate-50 hover:bg-slate-100 text-[11px] font-bold text-[#14171F] transition-colors';
            footer.textContent = `Lihat semua hasil untuk "${query}" →`;
            resultsBox.appendChild(footer);
        }
    };

    const fetchResults = async (query) => {
        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();

        try {
            const url = `${searchUrl}?q=${encodeURIComponent(query)}`;
            const response = await fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                signal: activeController.signal,
            });
            if (!response.ok) return;
            const data = await response.json();
            renderGroups(data);
            openPanel();
        } catch (err) {
            if (err?.name !== 'AbortError') {
                closePanel();
            }
        }
    };

    input.addEventListener('focus', () => {
        fetchResults(input.value.trim());
    });

    input.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            fetchResults(input.value.trim());
        }, 200);
    });

    document.addEventListener('click', (e) => {
        if (!container.contains(e.target)) {
            closePanel();
        }
    });

    document.addEventListener('keydown', (e) => {
        const tag = document.activeElement?.tagName?.toLowerCase();
        const isEditable = tag === 'input' || tag === 'textarea' || tag === 'select' || document.activeElement?.isContentEditable;

        if ((e.key === 'k' && (e.ctrlKey || e.metaKey)) || (e.key === '/' && !isEditable)) {
            e.preventDefault();
            input.focus();
            input.select();
            return;
        }

        if (e.key === 'Escape') {
            closePanel();
        }
    });
}

export function initNotificationBell() {
    const bellRoot = document.querySelector('[data-notification-bell]');
    if (!bellRoot) return;

    const markForm = bellRoot.querySelector('[data-notification-read-form]');
    const dot = bellRoot.querySelector('[data-notification-dot]');
    const badge = bellRoot.querySelector('[data-notification-badge]');
    if (!markForm) return;

    markForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        try {
            const response = await fetch(markForm.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                markForm.submit();
                return;
            }

            if (dot) dot.classList.add('hidden');
            if (badge) {
                badge.textContent = '0 Baru';
                badge.classList.remove('bg-[#FFF2ED]', 'text-[#EA4A18]');
                badge.classList.add('bg-slate-100', 'text-slate-500');
            }
            const btn = markForm.querySelector('button[type="submit"]');
            if (btn) {
                btn.disabled = true;
                btn.textContent = 'Sudah dibaca';
                btn.classList.add('opacity-50', 'cursor-default');
            }
        } catch {
            markForm.submit();
        }
    });
}
