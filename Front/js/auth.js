/**
 * ==========================================================
 * Auth Module - Authentication & Route Protection
 * ==========================================================
 * Manages login, logout, token storage, and page protection.
 */
const Auth = (() => {
    /**
     * Get the current user from localStorage
     */
    function getUser() {
        const user = localStorage.getItem('user');
        return user ? JSON.parse(user) : null;
    }

    /**
     * Check if user is authenticated
     */
    function isAuthenticated() {
        return !!API.getToken() && !!getUser();
    }

    /**
     * Check if user has a specific role
     */
    function hasRole(role) {
        const user = getUser();
        return user && user.role === role;
    }

    /**
     * Log in the user
     */
    async function login(email, password) {
        const response = await API.post('/login', { email, password });

        if (response && response.success) {
            // Store token and user data
            localStorage.setItem('auth_token', response.data.token);
            localStorage.setItem('user', JSON.stringify(response.data.user));
            return response.data;
        }

        throw new Error(response?.message || 'Login failed');
    }

    /**
     * Log out the user
     */
    async function logout() {
        try {
            await API.post('/logout');
        } catch (e) {
            // Continue even if API call fails
        }
        localStorage.removeItem('auth_token');
        localStorage.removeItem('user');
        window.location.href = '/Front/login.html';
    }

    /**
     * Protect a page - redirect if not authenticated
     */
    function requireAuth() {
        if (!isAuthenticated()) {
            window.location.href = '/Front/login.html';
            return false;
        }
        return true;
    }

    /**
     * Protect admin pages - redirect if not admin
     */
    function requireAdmin() {
        if (!requireAuth()) return false;
        if (!hasRole('admin')) {
            window.location.href = '/Front/pages/dashboard.html';
            return false;
        }
        return true;
    }

    /**
     * Redirect authenticated users away from login page
     */
    function redirectIfAuthenticated() {
        if (isAuthenticated()) {
            window.location.href = '/Front/pages/dashboard.html';
            return true;
        }
        return false;
    }

    return {
        getUser,
        isAuthenticated,
        hasRole,
        login,
        logout,
        requireAuth,
        requireAdmin,
        redirectIfAuthenticated,
    };
})();
