/**
 * Statistiques - Configuration des graphiques avancés
 */
document.addEventListener('DOMContentLoaded', function() {
    // Configuration globale Chart.js
    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.color = '#64748b';
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.legend.labels.pointStyleWidth = 10;
    Chart.defaults.plugins.legend.labels.padding = 16;

    // Gestion des périodes
    const periodTabs = document.querySelectorAll('.filter-tab');
    periodTabs.forEach(tab => {
        tab.addEventListener('click', function() {
            periodTabs.forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            const days = this.dataset.days;
            if (days) {
                const url = new URL(window.location.href);
                url.searchParams.set('period', days);
                window.location.href = url.toString();
            }
        });
    });

    // Export fonctionnalité (placeholder)
    const exportBtn = document.querySelector('.btn-outline .fa-download');
    if (exportBtn) {
        exportBtn.closest('button').addEventListener('click', function() {
            showToast('Export en cours de préparation...', 'info');
            setTimeout(() => showToast('Rapport exporté avec succès !', 'success'), 1500);
        });
    }
});