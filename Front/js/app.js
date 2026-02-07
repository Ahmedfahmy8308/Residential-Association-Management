/**
 * ==========================================================
 * App Module - Shared UI Components & Utilities
 * ==========================================================
 * Provides reusable functions for the entire application:
 * - Sidebar navigation rendering
 * - Notifications polling
 * - Alert/toast messages
 * - Modal management
 * - Table/pagination helpers
 */
const App = (() => {
    // ── Global State ─────────────────────────────────
    let notificationCount = 0;

    /**
     * Initialize the app layout (sidebar, header, notifications)
     */
    function init(pageTitle = 'Dashboard', activePage = 'dashboard') {
        if (!Auth.requireAuth()) return;

        renderSidebar(activePage);
        renderHeader(pageTitle);
        loadNotificationCount();

        // Poll for notifications every 30 seconds
        setInterval(loadNotificationCount, 30000);
    }

    /**
     * Render the sidebar navigation
     */
    function renderSidebar(activePage) {
        const user = Auth.getUser();
        const isAdmin = user && user.role === 'admin';

        const sidebar = document.getElementById('sidebar');
        if (!sidebar) return;

        sidebar.innerHTML = `
            <div class="sidebar-header">
                <div class="logo-icon">RA</div>
                <div>
                    <h2>Residential Assoc.</h2>
                    <small>Management System</small>
                </div>
            </div>
            <nav class="sidebar-nav">
                <div class="nav-section">Main</div>
                <a href="/Front/pages/dashboard.html" class="${activePage === 'dashboard' ? 'active' : ''}">
                    <span class="nav-icon">📊</span> Dashboard
                </a>
                ${isAdmin ? `
                <div class="nav-section">Management</div>
                <a href="/Front/pages/members.html" class="${activePage === 'members' ? 'active' : ''}">
                    <span class="nav-icon">👥</span> Members
                </a>
                <a href="/Front/pages/payments.html" class="${activePage === 'payments' ? 'active' : ''}">
                    <span class="nav-icon">💰</span> Payments
                </a>
                <a href="/Front/pages/subscriptions.html" class="${activePage === 'subscriptions' ? 'active' : ''}">
                    <span class="nav-icon">📋</span> Subscriptions
                </a>
                ` : ''}
                <div class="nav-section">Services</div>
                <a href="/Front/pages/maintenance.html" class="${activePage === 'maintenance' ? 'active' : ''}">
                    <span class="nav-icon">🔧</span> Maintenance
                </a>
                <a href="/Front/pages/complaints.html" class="${activePage === 'complaints' ? 'active' : ''}">
                    <span class="nav-icon">📢</span> Complaints
                </a>
                <a href="/Front/pages/notifications.html" class="${activePage === 'notifications' ? 'active' : ''}">
                    <span class="nav-icon">🔔</span> Notifications
                    <span class="badge" id="sidebar-notif-badge" style="display:none">0</span>
                </a>
                ${isAdmin ? `
                <div class="nav-section">Reports</div>
                <a href="/Front/pages/reports.html" class="${activePage === 'reports' ? 'active' : ''}">
                    <span class="nav-icon">📈</span> Reports
                </a>
                ` : ''}
                <div class="nav-section">Account</div>
                <a href="#" onclick="Auth.logout(); return false;">
                    <span class="nav-icon">🚪</span> Logout
                </a>
            </nav>
        `;
    }

    /**
     * Render the top header bar
     */
    function renderHeader(pageTitle) {
        const user = Auth.getUser();
        const header = document.getElementById('top-header');
        if (!header) return;

        const initials = user ? user.name.split(' ').map(n => n[0]).join('').substring(0, 2) : '??';

        header.innerHTML = `
            <div class="d-flex flex-center gap-2">
                <button class="hamburger" onclick="App.toggleSidebar()">☰</button>
                <h2 class="page-title">${pageTitle}</h2>
            </div>
            <div class="header-actions">
                <div style="position:relative">
                    <button class="btn-icon" onclick="App.toggleNotifications()" title="Notifications">
                        🔔
                        <span class="notification-badge" id="header-notif-badge" style="display:none">0</span>
                    </button>
                    <div class="notification-dropdown" id="notification-dropdown">
                        <div class="dropdown-header">
                            <strong>Notifications</strong>
                            <a href="#" onclick="App.markAllRead(); return false;" style="font-size:0.8rem">Mark all read</a>
                        </div>
                        <div id="notification-list">
                            <div class="loading-overlay"><div class="spinner"></div></div>
                        </div>
                    </div>
                </div>
                <div class="user-menu" onclick="Auth.logout()">
                    <div class="avatar">${initials}</div>
                    <div class="user-info">
                        <div class="user-name">${user ? user.name : 'User'}</div>
                        <div class="user-role">${user ? user.role : ''}</div>
                    </div>
                </div>
            </div>
        `;
    }

    /**
     * Toggle sidebar on mobile
     */
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        if (sidebar) sidebar.classList.toggle('open');
    }

    /**
     * Toggle notification dropdown
     */
    function toggleNotifications() {
        const dropdown = document.getElementById('notification-dropdown');
        if (!dropdown) return;

        dropdown.classList.toggle('active');
        if (dropdown.classList.contains('active')) {
            loadNotificationDropdown();
        }
    }

    /**
     * Load notification count from API
     */
    async function loadNotificationCount() {
        try {
            const response = await API.get('/notifications/unread-count');
            if (response && response.success) {
                notificationCount = response.data.count;
                updateNotificationBadges();
            }
        } catch (e) {
            // Silently fail
        }
    }

    /**
     * Update notification badges in header and sidebar
     */
    function updateNotificationBadges() {
        const headerBadge = document.getElementById('header-notif-badge');
        const sidebarBadge = document.getElementById('sidebar-notif-badge');

        [headerBadge, sidebarBadge].forEach(badge => {
            if (badge) {
                if (notificationCount > 0) {
                    badge.textContent = notificationCount > 99 ? '99+' : notificationCount;
                    badge.style.display = 'flex';
                } else {
                    badge.style.display = 'none';
                }
            }
        });
    }

    /**
     * Load notifications into the dropdown
     */
    async function loadNotificationDropdown() {
        const list = document.getElementById('notification-list');
        if (!list) return;

        try {
            const response = await API.get('/notifications', { per_page: 10 });
            if (response && response.success) {
                const notifications = response.data.data || [];

                if (notifications.length === 0) {
                    list.innerHTML = '<div class="empty-state"><p>No notifications</p></div>';
                    return;
                }

                list.innerHTML = notifications.map(n => `
                    <div class="notification-item ${n.is_read ? '' : 'unread'}" 
                         onclick="App.markNotificationRead(${n.id})">
                        <div class="notif-title">${escapeHtml(n.title)}</div>
                        <div class="notif-message">${escapeHtml(n.message).substring(0, 80)}...</div>
                        <div class="notif-time">${formatDate(n.created_at)}</div>
                    </div>
                `).join('');
            }
        } catch (e) {
            list.innerHTML = '<div class="empty-state"><p>Error loading notifications</p></div>';
        }
    }

    /**
     * Mark a single notification as read
     */
    async function markNotificationRead(id) {
        try {
            await API.put(`/notifications/${id}/read`);
            loadNotificationCount();
            loadNotificationDropdown();
        } catch (e) {
            // Silently fail
        }
    }

    /**
     * Mark all notifications as read
     */
    async function markAllRead() {
        try {
            await API.post('/notifications/read-all');
            loadNotificationCount();
            loadNotificationDropdown();
        } catch (e) {
            // Silently fail
        }
    }

    // ── Alert / Toast ────────────────────────────────

    /**
     * Show an alert message at the top of the page
     */
    function showAlert(message, type = 'success', duration = 4000) {
        const container = document.getElementById('alert-container');
        if (!container) return;

        const alert = document.createElement('div');
        alert.className = `alert alert-${type}`;
        alert.innerHTML = `<span>${message}</span>`;
        container.appendChild(alert);

        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, duration);
    }

    // ── Delete Confirmation Dialog ───────────────────

    let _deleteOverlay = null;

    /**
     * Build the delete dialog DOM (lazily — only once)
     */
    function _ensureDeleteDialog() {
        if (_deleteOverlay) return;

        _deleteOverlay = document.createElement('div');
        _deleteOverlay.className = 'delete-overlay';
        _deleteOverlay.id = 'delete-overlay';
        _deleteOverlay.innerHTML = `
            <div class="delete-dialog">
                <div class="delete-dialog-header">
                    <div class="delete-dialog-icon">🗑️</div>
                    <h3 id="delete-dialog-title">Delete Item</h3>
                </div>
                <div class="delete-dialog-body">
                    <p id="delete-dialog-message">Are you sure you want to delete this item?</p>
                    <div class="delete-item-name" id="delete-dialog-item" style="display:none"></div>
                </div>
                <div class="delete-dialog-warning">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M8 1.5a6.5 6.5 0 100 13 6.5 6.5 0 000-13zM7.25 5a.75.75 0 011.5 0v3a.75.75 0 01-1.5 0V5zM8 11.5A.75.75 0 118 10a.75.75 0 010 1.5z" fill="currentColor"/></svg>
                    <span>This action cannot be undone.</span>
                </div>
                <div class="delete-dialog-footer">
                    <button class="btn btn-delete-cancel" id="delete-dialog-cancel">Cancel</button>
                    <button class="btn btn-delete-confirm" id="delete-dialog-confirm">
                        <span class="delete-confirm-text">Delete</span>
                    </button>
                </div>
            </div>
        `;

        document.body.appendChild(_deleteOverlay);

        // Close on backdrop click
        _deleteOverlay.addEventListener('click', (e) => {
            if (e.target === _deleteOverlay) _closeDeleteDialog(false);
        });

        // Close on Escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && _deleteOverlay.classList.contains('active')) {
                _closeDeleteDialog(false);
            }
        });
    }

    let _deleteResolve = null;

    function _closeDeleteDialog(confirmed) {
        if (_deleteOverlay) _deleteOverlay.classList.remove('active');
        if (_deleteResolve) {
            _deleteResolve(confirmed);
            _deleteResolve = null;
        }
    }

    /**
     * Show a professional delete confirmation dialog.
     *
     * @param {Object} opts
     * @param {string} opts.title     — Dialog title, e.g. "Delete Member"
     * @param {string} opts.message   — Descriptive text
     * @param {string} [opts.itemName] — Name of the item being deleted (shown as a chip)
     * @param {string} [opts.confirmText] — Custom confirm button text
     * @param {Function} opts.onConfirm — Async function to execute on confirmation
     * @param {Function} [opts.onSuccess] — Called after onConfirm succeeds
     * @param {string} [opts.successMessage] — Alert msg on success
     * @param {string} [opts.errorMessage]  — Alert msg on failure
     */
    async function confirmDelete(opts) {
        _ensureDeleteDialog();

        // Populate dialog content
        const titleEl   = document.getElementById('delete-dialog-title');
        const msgEl     = document.getElementById('delete-dialog-message');
        const itemEl    = document.getElementById('delete-dialog-item');
        const cancelBtn = document.getElementById('delete-dialog-cancel');
        const confirmBtn = document.getElementById('delete-dialog-confirm');
        const confirmText = confirmBtn.querySelector('.delete-confirm-text');

        titleEl.textContent = opts.title || 'Confirm Deletion';
        msgEl.textContent = opts.message || 'Are you sure you want to delete this item?';

        if (opts.itemName) {
            itemEl.textContent = opts.itemName;
            itemEl.style.display = 'inline-block';
        } else {
            itemEl.style.display = 'none';
        }

        confirmText.textContent = opts.confirmText || 'Delete';
        confirmBtn.disabled = false;

        // Show dialog
        _deleteOverlay.classList.add('active');

        // Wait for user decision
        const confirmed = await new Promise(resolve => {
            _deleteResolve = resolve;

            // Fresh listeners (clone to remove old ones)
            const newCancel = cancelBtn.cloneNode(true);
            cancelBtn.parentNode.replaceChild(newCancel, cancelBtn);
            newCancel.addEventListener('click', () => _closeDeleteDialog(false));

            const newConfirm = confirmBtn.cloneNode(true);
            confirmBtn.parentNode.replaceChild(newConfirm, confirmBtn);
            newConfirm.addEventListener('click', () => _closeDeleteDialog(true));
        });

        if (!confirmed) return;

        // Execute the delete with loading state
        const activeConfirmBtn = document.getElementById('delete-dialog-confirm') ||
                                 _deleteOverlay.querySelector('.btn-delete-confirm');
        const activeText = activeConfirmBtn?.querySelector('.delete-confirm-text');

        if (activeConfirmBtn) {
            activeConfirmBtn.disabled = true;
            if (activeText) activeText.innerHTML = '<span class="spinner-sm"></span>Deleting...';
            _deleteOverlay.classList.add('active'); // Keep open during delete
        }

        try {
            await opts.onConfirm();
            _deleteOverlay.classList.remove('active');
            showAlert(opts.successMessage || 'Deleted successfully!', 'success');
            if (opts.onSuccess) opts.onSuccess();
        } catch (e) {
            _deleteOverlay.classList.remove('active');
            showAlert(e.message || opts.errorMessage || 'Failed to delete. Please try again.', 'danger');
        }
    }

    // ── Modal ────────────────────────────────────────

    /**
     * Open a modal by ID
     */
    function openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) modal.classList.add('active');
    }

    /**
     * Close a modal by ID
     */
    function closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) modal.classList.remove('active');
    }

    // ── Helpers ──────────────────────────────────────

    /**
     * Format date string to readable format
     */
    function formatDate(dateStr) {
        if (!dateStr) return '—';
        const date = new Date(dateStr);
        return date.toLocaleDateString('en-US', {
            year: 'numeric', month: 'short', day: 'numeric'
        });
    }

    /**
     * Format currency amount
     */
    function formatCurrency(amount) {
        return new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency: 'EGP',
        }).format(amount || 0);
    }

    /**
     * Escape HTML to prevent XSS
     */
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * Get a status badge HTML
     */
    function statusBadge(status) {
        const map = {
            active: 'success', paid: 'success', completed: 'success', resolved: 'success', closed: 'secondary',
            pending: 'warning', in_progress: 'info', under_review: 'info',
            expired: 'danger', cancelled: 'danger', failed: 'danger', rejected: 'danger',
            suspended: 'danger', inactive: 'secondary',
            open: 'warning',
            low: 'secondary', medium: 'info', high: 'warning', urgent: 'danger',
        };
        const color = map[status] || 'secondary';
        const label = status ? status.replace(/_/g, ' ') : '—';
        return `<span class="badge badge-${color}">${label}</span>`;
    }

    /**
     * Build pagination controls
     */
    function renderPagination(paginationData, loadFunction) {
        if (!paginationData || paginationData.last_page <= 1) return '';

        let html = '<div class="pagination">';

        // Previous
        html += `<button ${paginationData.current_page <= 1 ? 'disabled' : ''} 
                  onclick="${loadFunction}(${paginationData.current_page - 1})">← Prev</button>`;

        // Page numbers
        for (let i = 1; i <= paginationData.last_page; i++) {
            if (i === 1 || i === paginationData.last_page ||
                (i >= paginationData.current_page - 2 && i <= paginationData.current_page + 2)) {
                html += `<button class="${i === paginationData.current_page ? 'active' : ''}" 
                          onclick="${loadFunction}(${i})">${i}</button>`;
            } else if (i === paginationData.current_page - 3 || i === paginationData.current_page + 3) {
                html += `<button disabled>...</button>`;
            }
        }

        // Next
        html += `<button ${paginationData.current_page >= paginationData.last_page ? 'disabled' : ''} 
                  onclick="${loadFunction}(${paginationData.current_page + 1})">Next →</button>`;

        html += '</div>';
        return html;
    }

    // ── Close dropdown when clicking outside ─────────
    document.addEventListener('click', (e) => {
        const dropdown = document.getElementById('notification-dropdown');
        if (dropdown && dropdown.classList.contains('active')) {
            if (!e.target.closest('.notification-dropdown') && !e.target.closest('.btn-icon')) {
                dropdown.classList.remove('active');
            }
        }

        // Close sidebar on mobile when clicking outside
        const sidebar = document.getElementById('sidebar');
        if (sidebar && sidebar.classList.contains('open')) {
            if (!e.target.closest('.sidebar') && !e.target.closest('.hamburger')) {
                sidebar.classList.remove('open');
            }
        }
    });

    return {
        init,
        toggleSidebar,
        toggleNotifications,
        loadNotificationCount,
        markNotificationRead,
        markAllRead,
        showAlert,
        confirmDelete,
        openModal,
        closeModal,
        formatDate,
        formatCurrency,
        escapeHtml,
        statusBadge,
        renderPagination,
    };
})();
