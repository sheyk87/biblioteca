document.addEventListener('DOMContentLoaded', () => {
    // 1. Dark/Light Theme Toggle
    const html = document.documentElement;
    const savedTheme = localStorage.getItem('unab_theme');
    if (savedTheme === 'dark' || savedTheme === 'light') {
        html.setAttribute('data-theme', savedTheme);
    }
    const themeBtn = document.getElementById('themeToggle');
    if (themeBtn) {
        themeBtn.addEventListener('click', () => {
            const next = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            html.setAttribute('data-theme', next);
            localStorage.setItem('unab_theme', next);
        });
    }

    // 2. Mobile Nav
    const navToggle = document.getElementById('navToggle');
    const navLinks = document.getElementById('navLinks');
    if (navToggle && navLinks) {
        navToggle.addEventListener('click', () => navLinks.classList.toggle('open'));
    }

    // 3. Dismiss Flash Alerts
    document.querySelectorAll('.alert-close').forEach((btn) => {
        btn.addEventListener('click', () => btn.closest('.alert')?.remove());
    });

    // 4. Community Tree Expand/Collapse
    document.querySelectorAll('.tree-toggle').forEach((btn) => {
        btn.addEventListener('click', () => {
            const node = btn.closest('.tree-node');
            if (!node) return;
            const collapsed = node.classList.toggle('collapsed');
            btn.textContent = collapsed ? '▸' : '▾';
            btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        });
    });

    // 5. Citation Tabs
    const citeBox = document.getElementById('citationText');
    document.querySelectorAll('.cite-tab').forEach((tab) => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('.cite-tab').forEach((t) => t.classList.remove('active'));
            tab.classList.add('active');
            const key = tab.getAttribute('data-cite');
            if (citeBox && key) {
                citeBox.value = citeBox.getAttribute('data-' + key) || '';
            }
        });
    });

    // 6. Copy to Clipboard buttons
    document.querySelectorAll('.copy-btn').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const targetId = btn.getAttribute('data-copy-target');
            const el = targetId ? document.getElementById(targetId) : null;
            if (!el) return;
            try {
                await navigator.clipboard.writeText(el.value);
                const old = btn.textContent;
                btn.textContent = '¡Copiado!';
                setTimeout(() => { btn.textContent = old; }, 1600);
            } catch {
                el.select();
                document.execCommand('copy');
            }
        });
    });

    // 7. OAI-PMH Explorer Live Fetch
    const oaiOut = document.getElementById('oaiXmlOutput');
    const baseMeta = document.querySelector('meta[name="base-url"]')?.getAttribute('content') || '/';
    document.querySelectorAll('.oai-test-btn').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const verb = btn.getAttribute('data-verb');
            if (!verb || !oaiOut) return;
            oaiOut.textContent = 'Consultando endpoint OAI-PMH 2.0...';
            try {
                const res = await fetch(baseMeta + 'oai?verb=' + verb);
                oaiOut.textContent = await res.text();
            } catch (err) {
                oaiOut.textContent = 'Error al consultar OAI-PMH: ' + err;
            }
        });
    });

    // 8. CSP-safe confirmation handler for destructive buttons
    document.querySelectorAll('[data-confirm]').forEach((btn) => {
        btn.addEventListener('click', (ev) => {
            const msg = btn.getAttribute('data-confirm') || '¿Confirmar acción?';
            if (!window.confirm(msg)) {
                ev.preventDefault();
            }
        });
    });

    // 9. Admin User Role Preset Quick-Checkboxes
    document.querySelectorAll('.role-preset-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const slugs = (btn.getAttribute('data-slugs') || '').split(',').filter(Boolean);
            const isAdmin = btn.getAttribute('data-admin') === '1';
            document.querySelectorAll('.user-group-chk').forEach((chk) => {
                chk.checked = slugs.includes(chk.getAttribute('data-slug') || '');
            });
            const adminChk = document.getElementById('adminUserIsAdmin');
            if (adminChk) {
                adminChk.checked = isAdmin;
            }
        });
    });

    // 10. FAQ Live Search Filter
    const faqInput = document.getElementById('faqSearchInput');
    if (faqInput) {
        faqInput.addEventListener('input', () => {
            const q = faqInput.value.trim().toLowerCase();
            document.querySelectorAll('#faqList .faq-item').forEach((item) => {
                const match = q === '' || item.textContent.toLowerCase().includes(q);
                item.style.display = match ? '' : 'none';
                if (q !== '' && match) {
                    item.setAttribute('open', 'open');
                }
            });
        });
    }
});
