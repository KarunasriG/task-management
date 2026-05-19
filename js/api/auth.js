const getBaseUrl = () => {
    const path = window.location.pathname;
    if (path.includes('/pages/')) {
        return '../backend/index.php';
    }
    return 'backend/index.php';
};

const BASE_URL = getBaseUrl();

async function apiRequest(endpoint, method = 'GET', data = null) {
    const url = `${BASE_URL}?path=${endpoint}`;
    const token = localStorage.getItem('token');
    
    const headers = {
        "Content-Type": "application/json",
    };

    if (token) {
        headers["Authorization"] = `Bearer ${token}`;
    }

    const options = {
        method,
        headers
    };

    if (data) {
        options.body = JSON.stringify(data);
    }

    try {
        const response = await fetch(url, options);
        
        // Handle 401/403 errors centrally
        if (response.status === 401) {
            localStorage.removeItem('token');
            localStorage.removeItem('user');
            window.location.href = 'pages/login.html';
            return;
        }

        const result = await response.json();
        return result;
    } catch (error) {
        console.error("API Request Error:", error);
        return { success: false, message: "Server error occurred" };
    }
}

const authAPI = {
    login: (data) => apiRequest('auth/login', 'POST', data),
    register: (data) => apiRequest('auth/register', 'POST', data),
    logout: () => apiRequest('auth/logout', 'POST'),
    getUsers: () => apiRequest('auth/users', 'GET'),
    switchRole: (role) => apiRequest('auth/switch-role', 'POST', { role })
};
