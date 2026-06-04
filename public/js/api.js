/**
 * HTTP AJAX Fetch API Client (enforces CSRF and JSON validation)
 */
const API = {
    
    async request(url, method = 'GET', data = null, isMultipart = false) {
        const options = {
            method: method,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        };

        // Enforce CSRF header protection for modifying operations
        if (method !== 'GET') {
            options.headers['X-CSRF-Token'] = window.CONFIG.csrfToken;
        }

        if (data) {
            if (isMultipart) {
                // Let browser handle boundaries
                options.body = data;
            } else {
                options.headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify(data);
            }
        }

        try {
            const response = await fetch(`${window.CONFIG.baseUrl}${url}`, options);
            const result = await response.json();
            
            if (!response.ok) {
                throw new Error(result.error || result.message || 'API request failed.');
            }
            return result;
        } catch (err) {
            console.error(`API Error [${method} ${url}]:`, err);
            throw err;
        }
    },

    get(url) {
        return this.request(url, 'GET');
    },

    post(url, data, isMultipart = false) {
        return this.request(url, 'POST', data, isMultipart);
    }
};
