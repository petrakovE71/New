/**
 * News Aggregator - Frontend JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    // Initialize features
    initSortSelect();
    initLazyLoading();
    initAutoRefresh();
    initTooltips();
});

/**
 * Sort select functionality
 */
function initSortSelect() {
    const sortSelect = document.getElementById('sortSelect');

    if (sortSelect) {
        sortSelect.addEventListener('change', function() {
            const value = this.value;
            const [sort, order] = value.split('-');

            const url = new URL(window.location.href);
            url.searchParams.set('sort', sort);
            url.searchParams.set('order', order);

            window.location.href = url.toString();
        });
    }
}

/**
 * Lazy loading for images
 */
function initLazyLoading() {
    if ('IntersectionObserver' in window) {
        const images = document.querySelectorAll('img[loading="lazy"]');

        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src || img.src;
                    img.classList.add('loaded');
                    observer.unobserve(img);
                }
            });
        });

        images.forEach(img => imageObserver.observe(img));
    }
}

/**
 * Auto-refresh admin stats (optional)
 */
function initAutoRefresh() {
    const adminPage = document.querySelector('.admin-panel');

    if (adminPage) {
        // Auto-refresh every 30 seconds (disabled by default)
        // setInterval(() => {
        //     location.reload();
        // }, 30000);
    }
}

/**
 * Initialize Bootstrap tooltips
 */
function initTooltips() {
    const tooltipTriggerList = [].slice.call(
        document.querySelectorAll('[data-bs-toggle="tooltip"]')
    );

    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

/**
 * AJAX fetch news (example for future enhancements)
 */
async function fetchNewsAjax(page = 1) {
    try {
        const response = await fetch(`/api/news?page=${page}`);
        const data = await response.json();

        return data;
    } catch (error) {
        console.error('Error fetching news:', error);
        return null;
    }
}

/**
 * Show loading spinner
 */
function showLoading(container) {
    const spinner = document.createElement('div');
    spinner.className = 'spinner-container';
    spinner.innerHTML = `
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Загрузка...</span>
        </div>
    `;

    if (container) {
        container.innerHTML = '';
        container.appendChild(spinner);
    }
}

/**
 * Hide loading spinner
 */
function hideLoading(container) {
    const spinner = container?.querySelector('.spinner-container');
    if (spinner) {
        spinner.remove();
    }
}

/**
 * Copy text to clipboard
 */
function copyToClipboard(text) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(text).then(() => {
            showNotification('Скопировано в буфер обмена!', 'success');
        }).catch(err => {
            console.error('Failed to copy:', err);
        });
    } else {
        // Fallback for older browsers
        const textarea = document.createElement('textarea');
        textarea.value = text;
        textarea.style.position = 'fixed';
        textarea.style.opacity = '0';
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand('copy');
        document.body.removeChild(textarea);
        showNotification('Скопировано в буфер обмена!', 'success');
    }
}

/**
 * Show notification toast
 */
function showNotification(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    toast.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;

    document.body.appendChild(toast);

    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

/**
 * Format date relative to now
 */
function formatRelativeTime(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diffMs = now - date;
    const diffSec = Math.floor(diffMs / 1000);
    const diffMin = Math.floor(diffSec / 60);
    const diffHour = Math.floor(diffMin / 60);
    const diffDay = Math.floor(diffHour / 24);

    if (diffSec < 60) {
        return 'только что';
    } else if (diffMin < 60) {
        return `${diffMin} мин. назад`;
    } else if (diffHour < 24) {
        return `${diffHour} ч. назад`;
    } else if (diffDay < 7) {
        return `${diffDay} дн. назад`;
    } else {
        return date.toLocaleDateString('ru-RU');
    }
}

/**
 * Debounce function for search
 */
function debounce(func, wait) {
    let timeout;

    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };

        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

/**
 * Search with debounce (example)
 */
const searchInput = document.querySelector('input[name="q"]');
if (searchInput) {
    const debouncedSearch = debounce(function(e) {
        // Implement instant search here if needed
        console.log('Searching for:', e.target.value);
    }, 300);

    searchInput.addEventListener('input', debouncedSearch);
}

/**
 * Smooth scroll to top
 */
function scrollToTop() {
    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
}

// Add scroll to top button (optional)
window.addEventListener('scroll', function() {
    const scrollBtn = document.getElementById('scrollTopBtn');

    if (scrollBtn) {
        if (window.pageYOffset > 300) {
            scrollBtn.style.display = 'block';
        } else {
            scrollBtn.style.display = 'none';
        }
    }
});

/**
 * Export utilities for global use
 */
window.NewsApp = {
    fetchNews: fetchNewsAjax,
    showLoading,
    hideLoading,
    copyToClipboard,
    showNotification,
    formatRelativeTime,
    scrollToTop
};
