// ============================================================
// EMS Main JavaScript
// ============================================================

document.addEventListener('DOMContentLoaded', () => {
    // ── Theme Management ──
    const themeToggle = document.getElementById('themeToggle');
    const getTheme = () => localStorage.getItem('theme') || 'light';
    const setTheme = (theme) => {
        document.documentElement.setAttribute('data-theme', theme);
        localStorage.setItem('theme', theme);
        const icon = themeToggle ? themeToggle.querySelector('i') : null;
        if (icon) {
            if (theme === 'dark') {
                icon.className = 'fas fa-sun';
            } else {
                icon.className = 'fas fa-moon';
            }
        }
    };
    
    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            const nextTheme = getTheme() === 'dark' ? 'light' : 'dark';
            setTheme(nextTheme);
        });
    }
    setTheme(getTheme());

    // ── Mobile Sidebar Toggle ──
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.querySelector('.ems-sidebar');
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', () => {
            sidebar.classList.toggle('show');
        });
    }

    // ── Live System Clock ──
    const systemClock = document.getElementById('systemClock');
    if (systemClock) {
        setInterval(() => {
            const now = new Date();
            systemClock.textContent = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        }, 1000);
    }
});

// ── Toast System ──
function showToast(message, type = 'success') {
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast`;
    
    let iconClass = 'fa-check-circle text-success';
    if (type === 'error' || type === 'danger') iconClass = 'fa-exclamation-circle text-danger';
    if (type === 'warning') iconClass = 'fa-exclamation-triangle text-warning';
    if (type === 'info') iconClass = 'fa-info-circle text-info';

    toast.innerHTML = `
        <i class="fas ${iconClass}" style="font-size: 20px;"></i>
        <div style="flex: 1; font-size: 14px; font-weight: 500;">${message}</div>
        <button onclick="this.parentElement.remove()" style="background:none; border:none; color:var(--text-muted); cursor:pointer;">
            <i class="fas fa-times"></i>
        </button>
    `;

    container.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(-20px)';
        setTimeout(() => toast.remove(), 300);
    }, 4000);
}

// ── AJAX Request Wrapper ──
async function ajaxRequest(url, data = {}, method = 'POST') {
    try {
        const csrfTokenElement = document.querySelector('meta[name="csrf-token"]');
        const headers = {};
        if (csrfTokenElement) {
            headers['X-CSRF-TOKEN'] = csrfTokenElement.getAttribute('content');
        }

        let body = null;
        const isGetOrHead = method.toUpperCase() === 'GET' || method.toUpperCase() === 'HEAD';

        if (!isGetOrHead) {
            if (data instanceof FormData) {
                body = data;
                if (csrfTokenElement) {
                    body.append('csrf_token', csrfTokenElement.getAttribute('content'));
                }
            } else {
                headers['Content-Type'] = 'application/x-www-form-urlencoded';
                const params = new URLSearchParams();
                for (const key in data) {
                    params.append(key, data[key]);
                }
                if (csrfTokenElement) {
                    params.append('csrf_token', csrfTokenElement.getAttribute('content'));
                }
                body = params.toString();
            }
        }

        const fetchOptions = {
            method: method,
            headers: headers
        };

        if (!isGetOrHead) {
            fetchOptions.body = body;
        }

        const response = await fetch(url, fetchOptions);

        if (!response.ok) {
            const errText = await response.text();
            throw new Error(errText || 'Network response error');
        }

        return await response.json();
    } catch (error) {
        console.error('AJAX request failed:', error);
        showToast(error.message || 'An error occurred.', 'error');
        return { success: false, message: error.message };
    }
}
