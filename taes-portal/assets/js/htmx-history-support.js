/**
 * HTMX History Support
 * Provides browser history management for HTMX-powered applications
 * 
 * This script enables the back button to work with HTMX ajax navigation
 * by tracking content changes and managing browser history states.
 */
document.addEventListener("DOMContentLoaded", function() {
    // Initialize history tracking
    window.htmxNavHistory = {
        currentIndex: 0,
        states: []
    };

    // Helper function to identify navigation targets
    function isMainContentTarget(target) {
        if (!target) return false;
        return target.matches('.taes-content-main') || 
               target.closest('.taes-content-main');
    }

    // Helper function to get active menu item
    function getActiveMenuKey() {
        const activeMenu = document.querySelector('.menu-item.active');
        if (!activeMenu) return null;
        
        // Extract key from class name (format: menu-{key})
        const classNames = activeMenu.className.split(' ');
        for (const className of classNames) {
            if (className.startsWith('menu-') && className !== 'menu-item') {
                return className.replace('menu-', '');
            }
        }
        return null;
    }

    // Helper function to activate the correct menu item
    function activateMenuItem(key) {
        if (!key) return;
        
        // Remove active class from all menu items
        document.querySelectorAll('.menu-item').forEach(item => {
            item.classList.remove('active');
        });
        
        // Add active class to the target menu item
        const menuItem = document.querySelector(`.menu-${key}`);
        if (menuItem) {
            menuItem.classList.add('active');
        }
    }
	
	// Define the missing reinitializeComponents function
    function reinitializeComponents() {
        // Re-initialize HTMX for the loaded content
        if (window.htmx) {
            window.htmx.process(document.querySelector('.taes-content-main'));
        }
        
        // Re-attach any event listeners or initialize other components
        // For example, if you have tooltips, datepickers, or other UI components
        // that need initialization, do that here
        
        // Re-initialize click handlers for navigation links
        const navLinks = document.querySelectorAll('.taes-content-main [hx-get]');
        navLinks.forEach(link => {
            // This ensures HTMX will process these links again
            if (!link.getAttribute('hx-trigger')) {
                link.setAttribute('hx-trigger', 'click');
            }
        });
    }

    // Store initial state
    function storeInitialState() {
        const mainContent = document.querySelector('.taes-content-main');
        if (!mainContent) return;
        
        const state = {
            id: 'initial-' + Date.now(),
            content: mainContent.innerHTML,
            url: window.location.href,
            title: document.title,
            menuKey: getActiveMenuKey(),
            timestamp: Date.now()
        };
        
        // Replace the current state with our enhanced version
        window.history.replaceState(state, document.title, window.location.href);
        
        // Initialize our history tracking
        window.htmxNavHistory = {
            currentIndex: 0,
            states: [state]
        };
    }
    
    // Initialize the history state
    storeInitialState();

    // Capture clicks on elements with hx-get that target the main content
    document.body.addEventListener('click', function(e) {
        // Find the element with hx-get
        const element = e.target.closest('[hx-get]');
        if (!element) return;
        
        // Check if it targets the main content
        const target = element.getAttribute('hx-target');
        if (target !== '.taes-content-main') return;
        
        // Store information about what was clicked for later use
        window.htmxLastClicked = {
            element: element,
            url: element.getAttribute('hx-get'),
            menuKey: element.closest('.menu-item') ? 
                     getActiveMenuKey() : null
        };
    }, true); // Use capture phase to catch before HTMX processes the click

    // Listen for HTMX after-swap events to update browser history
    document.body.addEventListener('htmx:afterSwap', function(e) {
        const target = e.detail.target;
        
        // Only handle swaps targeting the main content area
        if (!isMainContentTarget(target)) return;
        
        // Get information about what triggered this swap
        const triggerInfo = window.htmxLastClicked || {};
        
        // Create a new state object
        const state = {
            id: 'nav-' + Date.now(),
            content: target.innerHTML,
            url: window.location.href,
            title: document.title,
            menuKey: triggerInfo.menuKey || getActiveMenuKey(),
            timestamp: Date.now(),
            source: triggerInfo.url || 'unknown'
        };
        
        // Update page title if there's an h2 in the new content
        const h2 = target.querySelector('h2');
        if (h2) {
            const baseTitleParts = document.title.split(' - ');
            const baseTitle = baseTitleParts.length > 1 ? baseTitleParts.pop() : document.title;
            document.title = h2.textContent + ' - ' + baseTitle;
            state.title = document.title;
        }
        
        // Push the new state to browser history
        window.history.pushState(state, state.title, window.location.href);
        
        // Update our history tracking
        if (window.htmxNavHistory) {
            // If we've gone back and then navigated, truncate the forward history
            if (window.htmxNavHistory.currentIndex < window.htmxNavHistory.states.length - 1) {
                window.htmxNavHistory.states = window.htmxNavHistory.states.slice(0, window.htmxNavHistory.currentIndex + 1);
            }
            
            // Add the new state
            window.htmxNavHistory.states.push(state);
            window.htmxNavHistory.currentIndex = window.htmxNavHistory.states.length - 1;
        }
        
        // Clear the last clicked info
        window.htmxLastClicked = null;
    });

    // Handle browser back/forward buttons
    window.addEventListener('popstate', function(e) {
        if (!e.state || !e.state.content) return;
        
        // Update the content
        const mainContent = document.querySelector('.taes-content-main');
        if (mainContent) {
            mainContent.innerHTML = e.state.content;
        }
        
        // Update the page title
        if (e.state.title) {
            document.title = e.state.title;
        }
        
        // Update menu highlighting
        if (e.state.menuKey) {
            activateMenuItem(e.state.menuKey);
        }
        
        // Update our history tracking
        if (window.htmxNavHistory && e.state.id) {
            const stateIndex = window.htmxNavHistory.states.findIndex(s => s.id === e.state.id);
            if (stateIndex !== -1) {
                window.htmxNavHistory.currentIndex = stateIndex;
            }
        }
        
        // Reinitialize components
        reinitializeComponents();
    });

    // Handle click on back buttons with htmx-back-button class
    document.addEventListener("click", function(e) {
        const backButton = e.target.closest('.htmx-back-button');
        if (!backButton) return;
        
        e.preventDefault();
        window.history.back();
    });
    
    // Handle click on elements marked as "previous page" links
    document.addEventListener("click", function(e) {
        const prevLink = e.target.closest('.prev-page-link, [data-nav="prev"]');
        if (!prevLink) return;
        
        e.preventDefault();
        window.history.back();
    });

  
});





jQuery(document).ready(function ($) {
    // Function to remove the Media Library tab if it exists
    function removeMediaTab() {
        $('#menu-item-browse').remove();
    }

    // Initial run in case it's already present
    removeMediaTab();

    // Inject custom CSS
    var customCSS = `
        /* Hide media library thumbnails */
        .media-frame.mode-grid .attachments-browser .attachments {
            display: none !important;
        }
    `;
    $('<style>').text(customCSS).appendTo('head');

    // Set up a MutationObserver to watch for the media modal being added
    const observer = new MutationObserver(function (mutationsList) {
        for (const mutation of mutationsList) {
            if (mutation.type === 'childList') {
                // Run every time something is added to DOM
                removeMediaTab();
            }
        }
    });

    // Observe the body or specific media-modal container
    observer.observe(document.body, {
        childList: true,
        subtree: true
    });
});