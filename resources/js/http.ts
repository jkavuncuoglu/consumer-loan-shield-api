import axios from 'axios';

// Enable sending cookies and CSRF token automatically with requests
axios.defaults.withCredentials = true;
axios.defaults.withXSRFToken = true;
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// Initialize CSRF cookie for SPA (Laravel Sanctum)
export async function initCsrfProtection(): Promise<void> {
    try {
        await axios.get('/sanctum/csrf-cookie', { withCredentials: true });
    } catch (e) {
        // In non-Sanctum setups this endpoint may not exist; ignore errors
        if (import.meta?.env?.DEV) {
            console.warn('CSRF cookie initialization failed or not required', e);
        }
    }
}

// Retry once on CSRF token mismatch (HTTP 419) after refreshing the cookie
axios.interceptors.response.use(
    (response) => response,
    async (error) => {
        const { response, config } = error || {};
        if (response && response.status === 419 && config && !(config as any)._retry) {
            (config as any)._retry = true;
            try {
                await axios.get('/sanctum/csrf-cookie', { withCredentials: true });
                return axios(config);
            } catch {
                // fall through to reject
            }
        }
        return Promise.reject(error);
    }
);

export default axios;
