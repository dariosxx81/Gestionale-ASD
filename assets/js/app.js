// ============================================================
// app.js — Gestionale ASD Etnabikeland
// ============================================================

document.addEventListener('DOMContentLoaded', () => {

    // ------------------------------------
    // Sidebar toggle (mobile)
    // ------------------------------------
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('mainContent');
    const toggleBtn = document.getElementById('sidebarToggle');

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', (e) => {
            e.stopPropagation(); // Avoid triggering document click
            if (window.innerWidth <= 768) {
                sidebar.classList.toggle('open');
            } else {
                sidebar.classList.toggle('collapsed');
                if (mainContent) mainContent.classList.toggle('expanded');
            }
        });

        // Chiudi sidebar su mobile se si clicca fuori
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 768 && sidebar.classList.contains('open')) {
                if (!sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
                    sidebar.classList.remove('open');
                }
            }
        });
    }

    // ------------------------------------
    // Auto-chiudi alert dopo 5s
    // ------------------------------------
    document.querySelectorAll('.alert.alert-success').forEach(el => {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(el);
            if (bsAlert) bsAlert.close();
        }, 5000);
    });

    // ------------------------------------
    // Formatta input importo (auto-decimali)
    // ------------------------------------
    document.querySelectorAll('input[name^="importo_"]').forEach(input => {
        input.addEventListener('blur', () => {
            let v = parseFloat(input.value.replace(',', '.'));
            if (!isNaN(v)) input.value = v.toFixed(2);
        });
        // Highlight se non zero
        input.addEventListener('input', () => {
            const v = parseFloat(input.value);
            input.classList.toggle('bg-success-subtle', v > 0);
            input.classList.toggle('bg-danger-subtle', v < 0);
        });
    });

    // ------------------------------------
    // Conferma azioni pericolose
    // ------------------------------------
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', e => {
            if (!confirm(el.dataset.confirm)) e.preventDefault();
        });
    });

    // ------------------------------------
    // Tooltip Bootstrap
    // ------------------------------------
    document.querySelectorAll('[title]').forEach(el => {
        new bootstrap.Tooltip(el, { trigger: 'hover' });
    });

    // ------------------------------------
    // Ricerca live in tabella (se presente)
    // ------------------------------------
    const searchInput = document.getElementById('liveSearch');
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            const q = searchInput.value.toLowerCase();
            document.querySelectorAll('tbody tr').forEach(tr => {
                tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        });
    }

});

// Utilità globale: formatta Euro
function formatEuro(val) {
    return '€ ' + parseFloat(val).toLocaleString('it-IT', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}
