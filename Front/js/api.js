/**
 * ==========================================================
 * API Module - Centralized API Communication
 * ==========================================================
 * Wraps all Fetch API calls to the Laravel backend.
 * Handles token auth, error responses, and JSON parsing.
 */
const API = (() => {
    // Base URL for the Laravel API
    const BASE_URL = 'http://localhost:8000/api';

    /**
     * Get stored auth token from localStorage
     */
    function getToken() {
        return localStorage.getItem('auth_token');
    }

    /**
     * Build request headers with auth token
     */
    function getHeaders(isJson = true) {
        const headers = {
            'Accept': 'application/json',
        };
        if (isJson) {
            headers['Content-Type'] = 'application/json';
        }
        const token = getToken();
        if (token) {
            headers['Authorization'] = `Bearer ${token}`;
        }
        return headers;
    }

    /**
     * Core fetch wrapper with error handling
     */
    async function request(endpoint, options = {}) {
        const url = `${BASE_URL}${endpoint}`;
        const config = {
            headers: getHeaders(options.isJson !== false),
            ...options,
        };

        try {
            const response = await fetch(url, config);

            // Handle 401 - redirect to login
            if (response.status === 401) {
                localStorage.removeItem('auth_token');
                localStorage.removeItem('user');
                window.location.href = '/Front/login.html';
                return null;
            }

            const data = await response.json();

            if (!response.ok) {
                throw {
                    status: response.status,
                    message: data.message || 'An error occurred',
                    errors: data.errors || null,
                };
            }

            return data;
        } catch (error) {
            if (error.status) throw error; // Re-throw API errors
            console.error('Network error:', error);
            throw { status: 0, message: 'Network error. Please check your connection.' };
        }
    }

    /**
     * GET request
     */
    async function get(endpoint, params = {}) {
        const queryString = new URLSearchParams(params).toString();
        const url = queryString ? `${endpoint}?${queryString}` : endpoint;
        return request(url, { method: 'GET' });
    }

    /**
     * POST request
     */
    async function post(endpoint, data = {}) {
        return request(endpoint, {
            method: 'POST',
            body: JSON.stringify(data),
        });
    }

    /**
     * PUT request
     */
    async function put(endpoint, data = {}) {
        return request(endpoint, {
            method: 'PUT',
            body: JSON.stringify(data),
        });
    }

    /**
     * DELETE request
     */
    async function del(endpoint) {
        return request(endpoint, { method: 'DELETE' });
    }

    // ── Public API ───────────────────────────────────
    return { get, post, put, del, getToken, BASE_URL };
})();
