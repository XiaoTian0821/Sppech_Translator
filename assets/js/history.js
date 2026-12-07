/**
 * Translation History Frontend Logic
 * - Fetch, search, and delete translation records via Fetch API
 */
document.addEventListener('DOMContentLoaded', () => {
    const baseUrl = window.APP_BASE_URL || '/Speech_Translator';
    const languages = window.SUPPORTED_LANGUAGES || {};

    const searchInput = document.getElementById('searchInput');
    const clearSearchBtn = document.getElementById('clearSearchBtn');
    const tableBody = document.getElementById('historyTableBody');
    const historyAlert = document.getElementById('historyAlert');

    let searchTimeout = null;

    function showAlert(message, type = 'danger') {
        historyAlert.textContent = message;
        historyAlert.className = `alert alert-${type}`;
        historyAlert.classList.remove('d-none');
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function getLangName(code) {
        return (languages[code] && languages[code].name) ? languages[code].name : code.toUpperCase();
    }

    async function loadHistory(query = '') {
        try {
            const url = query
                ? `${baseUrl}/api/history.php?search=${encodeURIComponent(query)}`
                : `${baseUrl}/api/history.php`;

            const response = await fetch(url);
            const result = await response.json();

            if (!response.ok || !result.success) {
                showAlert(result.error || 'Failed to load translation history.');
                return;
            }

            renderTable(result.data);
        } catch (err) {
            showAlert('Network error while loading history.');
        }
    }

    function renderTable(records) {
        if (!records || records.length === 0) {
            tableBody.innerHTML = `
                <tr>
                    <td colspan="5" class="text-center py-4 text-muted">
                        No translation records found.
                    </td>
                </tr>`;
            return;
        }

        tableBody.innerHTML = records.map(item => `
            <tr data-id="${item.id}">
                <td class="text-nowrap">
                    <span class="badge bg-secondary">${escapeHtml(getLangName(item.source_language))}</span>
                    <i class="bi bi-arrow-right mx-1 text-muted"></i>
                    <span class="badge bg-primary">${escapeHtml(getLangName(item.target_language))}</span>
                </td>
                <td>${escapeHtml(item.original_text)}</td>
                <td>${escapeHtml(item.translated_text)}</td>
                <td class="text-muted small text-nowrap">${escapeHtml(item.created_at)}</td>
                <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger delete-btn" data-id="${item.id}" title="Delete record">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            </tr>
        `).join('');

        document.querySelectorAll('.delete-btn').forEach(btn => {
            btn.addEventListener('click', () => deleteRecord(btn.getAttribute('data-id')));
        });
    }

    async function deleteRecord(id) {
        if (!confirm('Are you sure you want to delete this translation record?')) return;

        try {
            const response = await fetch(`${baseUrl}/api/history.php`, {
                method: 'DELETE',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: Number(id) }),
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                showAlert(result.error || 'Failed to delete record.');
            } else {
                loadHistory(searchInput.value.trim());
            }
        } catch (err) {
            showAlert('Network error while deleting record.');
        }
    }

    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            loadHistory(searchInput.value.trim());
        }, 300);
    });

    clearSearchBtn.addEventListener('click', () => {
        searchInput.value = '';
        loadHistory('');
    });

    // Initial load
    loadHistory();
});
