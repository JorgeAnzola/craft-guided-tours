/**
 * Guided Tours - JavaScript
 * 
 * Handles tour initialization, page detection, and Driver.js integration
 */

(function() {
    'use strict';

    // Wait for Driver.js to load - check for both possible exports
    const Driver = window.driver?.js?.driver || window.driver;
    
    if (typeof Driver === 'undefined') {
        console.warn('Driver.js not loaded. Guided Tours disabled.');
        return;
    }

    const GuidedToursManager = {
        config: null,
        driverInstance: null,
        currentTour: null,

        /**
         * Initialize the tours manager
         */
        init: function() {
            this.config = window.GuidedTours || {};
            
            if (!this.config.baseUrl) {
                console.warn('Guided Tours config not found.');
                // Clear any pending tours to prevent loops
                sessionStorage.removeItem('startTour');
                return;
            }

            // Check for auto-start tour
            if (this.config.autoStartTour) {
                this.checkAutoStart();
            }

            // Check for page-specific tour
            this.checkPageTour();

            // Add click handlers for tour cards on index page
            this.bindTourCards();

            // Add floating help button
            this.addFloatingButton();
        },

        /**
         * Create Driver.js instance with Craft styling
         */
        createDriver: function() {
            const self = this;
            return Driver({
                showProgress: true,
                animate: true,
                allowClose: true,
                overlayColor: 'rgba(0, 0, 0, 0.75)',
                stagePadding: 8,
                stageRadius: 8,
                popoverClass: 'craft-guided-tour-popover',
                showProgress: true,
                progressText: '{{current}} of {{total}}',
                nextBtnText: this.config.translations?.next || 'Next',
                prevBtnText: this.config.translations?.previous || 'Previous',
                doneBtnText: this.config.translations?.done || 'Done',
                onCloseClick: function() {
                    // User clicked X button - mark complete and destroy
                    if (self.currentTour) {
                        self.markTourComplete(self.currentTour);
                    }
                    self.driverInstance.destroy();
                },
                onDestroyed: function() {
                    // Mark complete when tour ends (user finished all steps)
                    if (self.currentTour) {
                        self.markTourComplete(self.currentTour);
                        self.currentTour = null;
                    }
                    self.driverInstance = null;
                }
            });
        },

        /**
         * Start a tour by ID
         */
        startTour: function(tourId) {
            fetch(`${this.config.baseUrl}/api/tour/${tourId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.tour) {
                        this.runTour(data.tour);
                    } else {
                        console.error('Failed to load tour:', tourId);
                    }
                })
                .catch(error => {
                    console.error('Error loading tour:', error);
                });
        },

        /**
         * Run a tour with the given definition
         */
        runTour: function(tour) {
            this.currentTour = tour.id;
            
            // Check if tour has a specific page requirement
            if (tour.page && !this.isCurrentPage(tour.page)) {
                // Store tour to start after navigation
                sessionStorage.setItem('startTour', tour.id);
                try {
                    // Redirect to the tour's required page
                    const targetPage = tour.page.replace('*', '');
                    window.location.href = `/admin/${targetPage}`;
                } catch (error) {
                    console.error('Error redirecting for tour:', error);
                    sessionStorage.removeItem('startTour');
                    Craft.cp.displayError('Cannot navigate to the tour page.');
                }
                return;
            }
            
            // Filter steps to only include elements that exist on the page
            const validSteps = tour.steps.filter(step => {
                const element = document.querySelector(step.element);
                return element !== null;
            });

            if (validSteps.length === 0) {
                console.warn('No valid steps found for tour:', tour.id);
                sessionStorage.removeItem('startTour');
                Craft.cp.displayNotice('This tour is not available on the current page.');
                return;
            }

            this.driverInstance = this.createDriver();
            this.driverInstance.setSteps(validSteps);
            this.driverInstance.drive();
        },

        /**
         * Mark tour as complete
         */
        markTourComplete: function(tourId) {
            const csrfTokenName = Craft.csrfTokenName;
            const csrfTokenValue = Craft.csrfTokenValue;
            
            // Build form data with CSRF token
            const formData = new FormData();
            formData.append(csrfTokenName, csrfTokenValue);
            formData.append('tourId', tourId);
            
            fetch(`${this.config.baseUrl}/complete`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update local completed list
                    if (!this.config.completedTours.includes(tourId)) {
                        this.config.completedTours.push(tourId);
                    }
                    // Update UI if on tours index page
                    this.updateCompletedUI(tourId);
                }
            })
            .catch(error => {
                console.error('Error marking tour complete:', error);
            });
        },

        /**
         * Update UI when tour is completed
         */
        updateCompletedUI: function(tourId) {
            const card = document.querySelector(`[data-tour-id="${tourId}"]`);
            if (card) {
                card.classList.add('completed');
            }
        },

        /**
         * Check if auto-start tour should run
         */
        checkAutoStart: function() {
            const tourId = this.config.autoStartTour;
            
            // Only auto-start on dashboard
            if (this.config.currentPage !== 'dashboard') {
                return;
            }

            // Don't auto-start if already completed
            if (this.config.completedTours.includes(tourId)) {
                return;
            }

            // Wait for page to fully load
            setTimeout(() => {
                this.startTour(tourId);
            }, 1000);
        },

        /**
         * Check for page-specific tour
         */
        checkPageTour: function() {
            // This could be expanded to auto-start page-specific tours
            // For now, users start tours manually from the floating button
        },

        /**
         * Bind click handlers to tour cards
         */
        bindTourCards: function() {
            document.querySelectorAll('.tour-card[data-tour-id]').forEach(card => {
                card.addEventListener('click', (e) => {
                    // Don't trigger if clicking reset link
                    if (e.target.classList.contains('tour-reset-link')) {
                        return;
                    }
                    
                    const tourId = card.dataset.tourId;
                    const tourPage = card.dataset.tourPage;
                    
                    // If tour has a specific page, redirect there first
                    if (tourPage && !this.isCurrentPage(tourPage)) {
                        // Store tour to start after navigation
                        sessionStorage.setItem('startTour', tourId);
                        window.location.href = `/admin/${tourPage.replace('*', '')}`;
                    } else {
                        this.startTour(tourId);
                    }
                });
            });

            // Check if we should start a tour from navigation
            const pendingTour = sessionStorage.getItem('startTour');
            if (pendingTour) {
                // Clear immediately to prevent loops
                sessionStorage.removeItem('startTour');
                
                // Check if page loaded successfully (not a 403 or error)
                if (document.body && !document.querySelector('.error')) {
                    setTimeout(() => {
                        this.startTour(pendingTour);
                    }, 500);
                } else {
                    console.warn('Cannot start tour - page error detected');
                    Craft.cp.displayError('Cannot start tour on this page. You may not have permission to access it.');
                }
            }
        },

        /**
         * Check if current page matches a pattern
         */
        isCurrentPage: function(pattern) {
            const current = this.config.currentPage;
            const regex = new RegExp('^' + pattern.replace('*', '.*') + '$');
            return regex.test(current);
        },

        /**
         * Add floating help button
         */
        addFloatingButton: function() {
            // Don't show on the tours index page
            if (this.config.currentPage === 'guided-tours') {
                return;
            }

            // Find available tour for current page
            const availableTour = this.getAvailableTourForPage();
            
            if (!availableTour) {
                return;
            }

            const button = document.createElement('button');
            button.className = 'guided-tours-trigger';
            button.setAttribute('data-tooltip', 'Start Tour');
            button.innerHTML = `
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
            `;
            
            button.addEventListener('click', () => {
                this.startTour(availableTour);
            });

            document.body.appendChild(button);
        },

        /**
         * Get available tour for current page
         */
        getAvailableTourForPage: function() {
            const pageTours = {
                'dashboard': 'welcome',
                'entries': 'entries-list',
                'assets': 'assets',
                'users': 'users',
                'categories': 'categories',
                'globals': 'globals',
            };

            // Check for exact match first
            if (pageTours[this.config.currentPage]) {
                return pageTours[this.config.currentPage];
            }

            // Check for partial match (e.g., entries/blog/123)
            for (const [page, tourId] of Object.entries(pageTours)) {
                if (this.config.currentPage.startsWith(page)) {
                    // Special case for entry editor
                    if (page === 'entries' && this.config.currentPage.includes('/')) {
                        const parts = this.config.currentPage.split('/');
                        if (parts.length >= 3) {
                            return 'entry-editor';
                        }
                    }
                    return tourId;
                }
            }

            return null;
        }
    };

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => GuidedToursManager.init());
    } else {
        GuidedToursManager.init();
    }

    // Expose globally for manual triggering
    window.GuidedToursManager = GuidedToursManager;
})();
