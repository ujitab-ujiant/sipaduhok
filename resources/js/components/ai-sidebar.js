(() => {
document.addEventListener('DOMContentLoaded', function() {
// Petunjuk tingkat kesulitan & estimasi waktu kini dikelola Alpine di components/ai-sidebar.blade.php.

document.addEventListener('click', function(event) {
    if (!event.target.closest('[data-close-ai-sidebar]')) {
        return;
    }

    if (typeof window.closeAiSidebar === 'function') {
        window.closeAiSidebar();
    }
});
// ==============================
// SIDEBAR RESIZE FUNCTIONALITY
// ==============================

(function() {
    const sidebar = document.getElementById('aiQuestionSidebar');
    const resizeHandle = document.getElementById('aiSidebarResizeHandle');

    if (!sidebar || !resizeHandle) return;

    let isResizing = false;
    let startX = 0;
    let startWidth = 0;
    let resizeRafId = null;
    let pendingWidth = null;
    const isDesktop = () => window.innerWidth >= 768;

    const clearMobileInlineStyles = () => {
        if (!isDesktop()) {
            sidebar.style.width = '';
            sidebar.style.right = '';
        }
    };

    // Load saved width from localStorage (desktop only)
    const savedWidth = localStorage.getItem('aiSidebarWidth');
    if (savedWidth) {
        const width = parseInt(savedWidth);
        // Validate width is within bounds
        if (width >= 350 && width <= 800) {
            if (isDesktop()) {
                sidebar.style.width = width + 'px';
                // Update hidden position as well
                sidebar.style.right = '-' + width + 'px';
            }
        } else {
            // Invalid width, clear localStorage
            localStorage.removeItem('aiSidebarWidth');
        }
    }

    window.addEventListener('resize', clearMobileInlineStyles, { passive: true });

    // Start resize
    resizeHandle.addEventListener('mousedown', function(e) {
        if (!isDesktop()) return;
        isResizing = true;
        startX = e.clientX;
        startWidth = sidebar.offsetWidth;
        sidebar.classList.add('resizing');

        // Prevent text selection during drag
        document.body.style.userSelect = 'none';
        document.body.style.cursor = 'ew-resize';

        e.preventDefault();
    });

    // Perform resize (rAF-throttled)
    document.addEventListener('mousemove', function(e) {
        if (!isResizing || !isDesktop()) return;

        // Calculate new width (drag left = larger, drag right = smaller)
        const deltaX = startX - e.clientX;
        let newWidth = startWidth + deltaX;

        // Enforce min/max constraints
        const minWidth = 350;
        const maxWidth = 800;
        pendingWidth = Math.max(minWidth, Math.min(maxWidth, newWidth));

        if (resizeRafId !== null) return;
        resizeRafId = window.requestAnimationFrame(() => {
            resizeRafId = null;
            if (!isResizing || pendingWidth === null || !isDesktop()) return;
            sidebar.style.width = pendingWidth + 'px';
            if (!sidebar.classList.contains('active')) {
                sidebar.style.right = '-' + pendingWidth + 'px';
            }
        });
    });

    // End resize
    document.addEventListener('mouseup', function() {
        if (isResizing) {
            isResizing = false;
            sidebar.classList.remove('resizing');

            // Restore cursor and text selection
            document.body.style.userSelect = '';
            document.body.style.cursor = '';

            if (resizeRafId !== null) {
                window.cancelAnimationFrame(resizeRafId);
                resizeRafId = null;
            }

            // Save width to localStorage
            const currentWidth = sidebar.offsetWidth;
            if (isDesktop()) {
                localStorage.setItem('aiSidebarWidth', currentWidth);
                // Update hidden position for next open
                if (!sidebar.classList.contains('active')) {
                    sidebar.style.right = '-' + currentWidth + 'px';
                }
            }
        }
    });

    // CRITICAL FIX: Wait for ai-question-generator.js to load before overriding (bounded retries)
    let retryCount = 0;
    function initializeResizeOverrides() {
        // Check if window.openAiSidebar is defined (from ai-question-generator.js)
        if (typeof window.openAiSidebar !== 'function') {
            if (++retryCount > 40) return;
            setTimeout(initializeResizeOverrides, 50);
            return;
        }

        // Store original functions
        const originalOpen = window.openAiSidebar;
        const originalClose = window.closeAiSidebar;

        // Override openAiSidebar to respect custom width on desktop only
        window.openAiSidebar = function() {
            if (isDesktop()) {
                const savedWidth = localStorage.getItem('aiSidebarWidth');
                if (savedWidth) {
                    sidebar.style.width = savedWidth + 'px';
                }
            } else {
                sidebar.style.width = '';
            }

            // CRITICAL FIX: Reset inline right style to allow CSS transition to work
            sidebar.style.right = '';

            // Call original open function to add 'active' class
            if (originalOpen) originalOpen();
        };

        // Override closeAiSidebar - DO NOT manipulate right position during close
        window.closeAiSidebar = function() {
            // Call original close function first (removes 'active' class, triggers CSS transition)
            if (originalClose) originalClose();

            // After closing animation completes, update hidden position for next open (desktop only)
            setTimeout(() => {
                if (isDesktop()) {
                    const currentWidth = sidebar.offsetWidth;
                    sidebar.style.right = '-' + currentWidth + 'px';
                } else {
                    sidebar.style.width = '';
                    sidebar.style.right = '';
                }
            }, 300); // Wait for CSS transition to finish (0.3s)
        };
    }

    // Start initialization (will retry until ai-question-generator.js loads)
    initializeResizeOverrides();
})();
});
})();
