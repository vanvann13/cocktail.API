// MIXOLOGY MASTER - COMPLETE JAVASCRIPT WITH DARK COCKTAIL THEME

// App state
const state = {
    myIngredients: JSON.parse(localStorage.getItem('myIngredients')) || [],
    theme: localStorage.getItem('theme') || 'dark',
    favorites: []
};

// Security configuration
const SECURITY_CONFIG = {
    sessionTimeout: 60 * 60 * 1000, // 1 hour
    maxRequestsPerMinute: 60,
    allowedOrigins: [window.location.origin],
    sanitizeRegex: /[<>{}[\]$`]/g
};

// Request tracking for rate limiting
let requestCount = 0;
let lastRequestTime = Date.now();

// INITIALIZATION

document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
    setupEventListeners();
    setupSecurity();
    startSessionTimer();
});

function initializeApp() {
    createParticles();
    createAnimatedBackground();
    
    // Check if user is logged in
    const isLoggedIn = document.body.contains(document.querySelector('.nav-container'));
    
    if (isLoggedIn) {
        setupLoggedInFeatures();
        initializeFavorites();
    } else {
        setupAuthFeatures();
    }
    
    setupTheme();
}

function setupAuthFeatures() {
    // Setup auth tab switching
    const urlParams = new URLSearchParams(window.location.search);
    const section = urlParams.get('section');
    
    if (section === 'register') {
        switchAuthTab('register');
    } else {
        switchAuthTab('login');
    }
    
    // Setup password events
    setupPasswordEvents();
}

function switchAuthTab(tab) {
    // Update tabs
    document.querySelectorAll('.auth-tab').forEach(tabElement => {
        tabElement.classList.remove('active');
    });
    
    document.querySelectorAll('.auth-card').forEach(card => {
        card.classList.remove('active');
    });
    
    // Activate selected tab
    const activeTab = document.querySelector(`.auth-tab[onclick*="${tab}"]`);
    const activeCard = document.getElementById(`${tab}-card`);
    
    if (activeTab && activeCard) {
        activeTab.classList.add('active');
        activeCard.classList.add('active');
    }
    
    // Update URL without page reload
    const newUrl = new URL(window.location);
    newUrl.searchParams.set('section', tab);
    window.history.replaceState({}, '', newUrl);
}

// Password toggle functionality
function togglePassword(passwordFieldId) {
    const passwordField = document.getElementById(passwordFieldId);
    const toggleButton = passwordField.nextElementSibling;
    const icon = toggleButton.querySelector('i');
    
    if (passwordField.type === 'password') {
        passwordField.type = 'text';
        icon.className = 'fas fa-eye-slash';
        toggleButton.setAttribute('aria-label', 'Hide password');
    } else {
        passwordField.type = 'password';
        icon.className = 'fas fa-eye';
        toggleButton.setAttribute('aria-label', 'Show password');
    }
}

// Password strength indicator
function updatePasswordStrength() {
    const password = document.getElementById('register-password').value;
    const strengthBar = document.querySelector('.strength-bar');
    
    if (!strengthBar) return;
    
    let strength = 0;
    let feedback = '';
    
    // Length check
    if (password.length >= 6) strength += 1;
    
    // Lowercase check
    if (/[a-z]/.test(password)) strength += 1;
    
    // Uppercase check
    if (/[A-Z]/.test(password)) strength += 1;
    
    // Number check
    if (/[0-9]/.test(password)) strength += 1;
    
    // Special character check
    if (/[^A-Za-z0-9]/.test(password)) strength += 1;
    
    // Update strength bar
    strengthBar.className = 'strength-bar';
    
    if (password.length === 0) {
        strengthBar.style.width = '0%';
    } else if (strength <= 2) {
        strengthBar.classList.add('strength-weak');
        feedback = 'Weak password';
    } else if (strength <= 4) {
        strengthBar.classList.add('strength-medium');
        feedback = 'Medium strength password';
    } else {
        strengthBar.classList.add('strength-strong');
        feedback = 'Strong password';
    }
}

// Password confirmation validation
function validatePasswordMatch() {
    const password = document.getElementById('register-password').value;
    const confirmPassword = document.getElementById('register-confirm-password').value;
    const confirmInput = document.getElementById('register-confirm-password');
    
    if (confirmPassword.length > 0) {
        if (password !== confirmPassword) {
            confirmInput.style.borderColor = 'var(--error)';
        } else {
            confirmInput.style.borderColor = 'var(--success)';
        }
    }
}

// Initialize password event listeners
function setupPasswordEvents() {
    const passwordInput = document.getElementById('register-password');
    const confirmPasswordInput = document.getElementById('register-confirm-password');
    
    if (passwordInput) {
        passwordInput.addEventListener('input', updatePasswordStrength);
    }
    
    if (confirmPasswordInput) {
        confirmPasswordInput.addEventListener('input', validatePasswordMatch);
    }
}

function initializeFavorites() {
    updateFavoritesBadge();
    
    if (window.location.href.includes('section=favorites')) {
        setupFavoritesPageEvents();
    }
}

function setupFavoritesPageEvents() {
    document.querySelectorAll('.share-cocktail').forEach(btn => {
        btn.addEventListener('click', function() {
            const cocktailId = this.getAttribute('data-id');
            const cocktailName = this.getAttribute('data-name');
            shareCocktail(cocktailId, cocktailName);
        });
    });
}

function setupLoggedInFeatures() {
    // Form submission
    const cocktailForm = document.getElementById('cocktailForm');
    if (cocktailForm) {
        cocktailForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const cocktailName = document.getElementById('cocktailName').value;
            if (validateInput(cocktailName)) {
                searchCocktail(cocktailName);
            }
        });
    }
    
    // Advanced search form
    const advancedSearchForm = document.getElementById('advancedSearchForm');
    if (advancedSearchForm) {
        advancedSearchForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const searchTerm = document.getElementById('advancedSearch').value;
            if (validateInput(searchTerm)) {
                searchCocktail(searchTerm, 'search-results');
            }
        });
    }
    
    // Random cocktail button
    const randomBtn = document.getElementById('randomBtn');
    if (randomBtn) {
        randomBtn.addEventListener('click', function() {
            fetchRandomCocktail();
        });
    }
    
    // Modal close buttons
    document.querySelectorAll('.close-modal').forEach(button => {
        button.addEventListener('click', function() {
            document.querySelectorAll('.modal').forEach(modal => {
                modal.classList.remove('show');
            });
        });
    });

    // Calculate button in calculator modal
    const calculateBtn = document.getElementById('calculateBtn');
    if (calculateBtn) {
        calculateBtn.addEventListener('click', function() {
            calculateCocktail();
        });
    }

    // Category search filter
    const categorySearch = document.getElementById('categorySearch');
    if (categorySearch) {
        categorySearch.addEventListener('input', function() {
            filterCategories(this.value);
        });
    }

    // Contact form
    const contactForm = document.getElementById('contactForm');
    if (contactForm) {
        contactForm.addEventListener('submit', function(e) {
            e.preventDefault();
            showToast('Thank you for your message! We\'ll get back to you soon.', 'success');
            contactForm.reset();
        });
    }

    // Setup category click events
    setupCategoryEvents();
}

function setupCategoryEvents() {
    document.querySelectorAll('.category-card').forEach(card => {
        card.addEventListener('click', function() {
            const category = this.getAttribute('data-category');
            const apiUrl = this.getAttribute('data-api-url');
            if (category && apiUrl) {
                loadCategory(category, apiUrl);
            }
        });
    });

    document.querySelectorAll('.category-item').forEach(item => {
        item.addEventListener('click', function() {
            const category = this.getAttribute('data-category');
            const apiUrl = this.getAttribute('data-api-url');
            if (category && apiUrl) {
                loadCategory(category, apiUrl);
            }
        });
    });
}

// SECURITY FUNCTIONS

function setupSecurity() {
    const originalInnerHTML = Element.prototype.innerHTML;
    Element.prototype.innerHTML = function(html) {
        if (typeof html === 'string') {
            html = sanitizeHTML(html);
        }
        return originalInnerHTML.call(this, html);
    };

    const meta = document.createElement('meta');
    meta.httpEquiv = "Content-Security-Policy";
    meta.content = "default-src 'self'; script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://fonts.googleapis.com; style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://fonts.googleapis.com; img-src 'self' data: https:; font-src 'self' https://cdnjs.cloudflare.com https://fonts.gstatic.com;";
    document.head.appendChild(meta);
    
    overrideDangerousFunctions();
}

function overrideDangerousFunctions() {
    window.originalEval = window.eval;
    window.eval = function(code) {
        console.warn('Eval usage detected and blocked for security:', code);
        return null;
    };
    
    window.originalFunction = window.Function;
    window.Function = function() {
        console.warn('Function constructor usage detected and blocked for security');
        return function() {};
    };
}

function sanitizeHTML(str) {
    const temp = document.createElement('div');
    temp.textContent = str;
    return temp.innerHTML;
}

function validateInput(input) {
    if (input.length > 100) {
        showToast('Input too long. Please shorten your search term.', 'error');
        return false;
    }
    
    const dangerousPatterns = /[<>{}[\]$`]/;
    if (dangerousPatterns.test(input)) {
        showToast('Invalid characters in input.', 'error');
        return false;
    }
    
    return true;
}

function startSessionTimer() {
    setInterval(() => {
        const lastActivity = localStorage.getItem('lastActivity');
        const now = Date.now();
        
        if (lastActivity && (now - parseInt(lastActivity)) > SECURITY_CONFIG.sessionTimeout) {
            showToast('Session expired. Please log in again.', 'error');
            setTimeout(() => {
                window.location.href = '?logout=true';
            }, 2000);
        }
    }, 60000);
    
    setInterval(() => {
        localStorage.setItem('lastActivity', Date.now().toString());
    }, 30000);
}

function checkRateLimit() {
    const now = Date.now();
    if (now - lastRequestTime > 60000) {
        requestCount = 0;
        lastRequestTime = now;
    }
    
    requestCount++;
    
    if (requestCount > SECURITY_CONFIG.maxRequestsPerMinute) {
        showToast('Too many requests. Please wait a moment.', 'error');
        return false;
    }
    
    return true;
}

function secureFetch(url, options = {}) {
    if (!checkRateLimit()) {
        return Promise.reject(new Error('Rate limit exceeded'));
    }
    
    try {
        const urlObj = new URL(url);
        if (!urlObj.protocol.startsWith('http')) {
            throw new Error('Invalid protocol');
        }
    } catch (e) {
        console.error('Invalid URL:', url);
        return Promise.reject(new Error('Invalid URL'));
    }
    
    return fetch(url, {
        ...options,
        credentials: 'same-origin'
    });
}

// VISUAL EFFECTS

function createParticles() {
    const particlesContainer = document.getElementById('particles');
    if (!particlesContainer) return;
    
    const particleCount = 30;
    
    for (let i = 0; i < particleCount; i++) {
        const particle = document.createElement('div');
        particle.classList.add('particle');
        
        const size = Math.random() * 60 + 10;
        const posX = Math.random() * 100;
        const duration = Math.random() * 20 + 10;
        const delay = Math.random() * 5;
        
        particle.style.width = `${size}px`;
        particle.style.height = `${size}px`;
        particle.style.left = `${posX}%`;
        particle.style.animationDuration = `${duration}s`;
        particle.style.animationDelay = `${delay}s`;
        
        particlesContainer.appendChild(particle);
    }
}

function createAnimatedBackground() {
    const animatedBg = document.querySelector('.animated-bg');
    if (!animatedBg) return;
    
    console.log('Animated background initialized');
}

function setupTheme() {
    document.documentElement.setAttribute('data-theme', state.theme);
    
    const themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
        const icon = themeToggle.querySelector('i');
        icon.className = state.theme === 'light' ? 'fas fa-sun' : 'fas fa-moon';
        
        themeToggle.addEventListener('click', function() {
            state.theme = state.theme === 'light' ? 'dark' : 'light';
            document.documentElement.setAttribute('data-theme', state.theme);
            localStorage.setItem('theme', state.theme);
            
            const icon = this.querySelector('i');
            icon.className = state.theme === 'light' ? 'fas fa-moon' : 'fas fa-sun';
            
            showToast(`Switched to ${state.theme} mode`, 'success');
        });
    }
}

// EVENT LISTENERS

function setupEventListeners() {
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('modal')) {
            e.target.classList.remove('show');
        }
    });

    document.addEventListener('click', function(e) {
        if (e.target.closest('.favorite-btn') && !e.target.closest('.remove-favorite-fav')) {
            const button = e.target.closest('.favorite-btn');
            const id = button.getAttribute('data-id');
            const name = button.getAttribute('data-name');
            const image = button.getAttribute('data-image');
            const category = button.getAttribute('data-category');
            
            if (id && name) {
                toggleFavorite(id, name, image, category, button);
            }
        }

        if (e.target.closest('.remove-favorite-fav')) {
            const button = e.target.closest('.remove-favorite-fav');
            const id = button.getAttribute('data-id');
            const name = button.getAttribute('data-name');
            const image = button.getAttribute('data-image');
            const category = button.getAttribute('data-category');
            
            removeFavoriteFromFavorites(id, name, image, category, button);
        }

        if (e.target.closest('.view-cocktail-btn')) {
            const button = e.target.closest('.view-cocktail-btn');
            const id = button.getAttribute('data-id');
            if (id) {
                viewCocktail(id);
            }
        }
    });

    document.addEventListener('click', function(e) {
        if (e.target.closest('#openChecklistFromBar')) {
            openIngredientChecklist();
        }
    });
}

// FAVORITES SYSTEM

function toggleFavorite(id, name, image, category, button) {
    const isCurrentlyFavorite = button.classList.contains('active');
    
    if (isCurrentlyFavorite) {
        removeFavoriteFromServer(id, button);
    } else {
        addFavoriteToServer(id, name, image, category, button);
    }
}

function addFavoriteToServer(id, name, image, category, button) {
    const formData = new FormData();
    formData.append('ajax_action', 'add_favorite');
    formData.append('cocktail_id', id);
    formData.append('cocktail_name', name);
    formData.append('cocktail_image', image);
    formData.append('cocktail_category', category);
    formData.append('csrf_token', getCSRFToken());
    
    showToast('Adding to favorites...', 'info');
    
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            button.classList.add('active', 'heart-beat');
            setTimeout(() => {
                button.classList.remove('heart-beat');
            }, 600);
            
            showToast('❤️ Added to favorites!', 'success');
            updateFavoritesBadge(data.favorites_count);
            updateFavoriteButton(button, true);
        } else {
            showToast('Failed to add to favorites: ' + data.error, 'error');
        }
    })
    .catch(error => {
        console.error('Error adding favorite:', error);
        showToast('Failed to add to favorites', 'error');
    });
}

function removeFavoriteFromServer(id, button) {
    const formData = new FormData();
    formData.append('ajax_action', 'remove_favorite');
    formData.append('cocktail_id', id);
    formData.append('csrf_token', getCSRFToken());
    
    showToast('Removing from favorites...', 'info');
    
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            button.classList.remove('active');
            button.classList.add('heart-fade');
            setTimeout(() => {
                button.classList.remove('heart-fade');
            }, 600);
            
            showToast('Removed from favorites', 'success');
            updateFavoritesBadge(data.favorites_count);
            updateFavoriteButton(button, false);
        } else {
            showToast('Failed to remove from favorites: ' + data.error, 'error');
        }
    })
    .catch(error => {
        console.error('Error removing favorite:', error);
        showToast('Failed to remove from favorites', 'error');
    });
}

function removeFavoriteFromFavorites(id, name, image, category, button) {
    const formData = new FormData();
    formData.append('ajax_action', 'remove_favorite');
    formData.append('cocktail_id', id);
    formData.append('csrf_token', getCSRFToken());
    
    showToast('Removing from favorites...', 'info');
    
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const favoriteCard = document.querySelector(`.favorite-cocktail[data-id="${id}"]`);
            if (favoriteCard) {
                favoriteCard.style.transform = 'scale(0.8)';
                favoriteCard.style.opacity = '0';
                setTimeout(() => {
                    favoriteCard.remove();
                    
                    const remainingFavorites = document.querySelectorAll('.favorite-cocktail');
                    if (remainingFavorites.length === 0) {
                        setTimeout(() => {
                            window.location.reload();
                        }, 500);
                    }
                }, 300);
            }
            
            showToast('Removed from favorites', 'success');
            updateFavoritesBadge(data.favorites_count);
        } else {
            showToast('Failed to remove from favorites: ' + data.error, 'error');
        }
    })
    .catch(error => {
        console.error('Error removing favorite:', error);
        showToast('Failed to remove from favorites', 'error');
    });
}

function clearAllFavorites() {
    if (!confirm('Are you sure you want to remove all cocktails from your favorites?')) {
        return;
    }
    
    showToast('Clearing all favorites...', 'info');
    
    const favoriteCards = document.querySelectorAll('.favorite-cocktail');
    let removedCount = 0;
    
    favoriteCards.forEach(card => {
        const id = card.getAttribute('data-id');
        const formData = new FormData();
        formData.append('ajax_action', 'remove_favorite');
        formData.append('cocktail_id', id);
        formData.append('csrf_token', getCSRFToken());
        
        fetch(window.location.href, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            removedCount++;
            
            card.style.transform = 'scale(0.8)';
            card.style.opacity = '0';
            setTimeout(() => {
                card.remove();
            }, 300);
            
            if (removedCount === favoriteCards.length) {
                showToast('All favorites cleared!', 'success');
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            }
        })
        .catch(error => {
            console.error('Error clearing favorites:', error);
        });
    });
    
    updateFavoritesBadge(0);
}

function updateFavoriteButton(button, isFavorite) {
    const icon = button.querySelector('i');
    if (icon) {
        if (isFavorite) {
            button.classList.add('active');
            icon.className = 'fas fa-heart';
            button.setAttribute('title', 'Remove from favorites');
        } else {
            button.classList.remove('active');
            icon.className = 'fas fa-heart';
            button.setAttribute('title', 'Add to favorites');
        }
    }
}

function updateFavoritesBadge(count = null) {
    const favoritesBadge = document.getElementById('favorites-badge');
    if (favoritesBadge) {
        if (count !== null) {
            favoritesBadge.textContent = count;
        }
        
        if (parseInt(favoritesBadge.textContent) === 0) {
            favoritesBadge.style.display = 'none';
        } else {
            favoritesBadge.style.display = 'flex';
        }
    }
}

function getCSRFToken() {
    const csrfInput = document.querySelector('input[name="csrf_token"]');
    return csrfInput ? csrfInput.value : '';
}

function shareCocktail(cocktailId, cocktailName) {
    const shareUrl = `${window.location.origin}${window.location.pathname}?section=search&cocktail=${cocktailId}`;
    
    if (navigator.share) {
        navigator.share({
            title: `Check out ${cocktailName} cocktail`,
            text: `I found this amazing cocktail: ${cocktailName}`,
            url: shareUrl
        })
        .then(() => showToast('Cocktail shared successfully!', 'success'))
        .catch(error => {
            console.log('Sharing cancelled or failed:', error);
            copyToClipboard(shareUrl);
        });
    } else {
        copyToClipboard(shareUrl);
    }
}

function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showToast('Link copied to clipboard!', 'success');
    }).catch(err => {
        console.error('Failed to copy: ', err);
        showToast('Failed to copy link', 'error');
    });
}

// SEARCH & COCKTAIL FUNCTIONS

function filterCategories(searchTerm) {
    const categories = document.querySelectorAll('.category-card');
    const searchLower = searchTerm.toLowerCase();
    
    categories.forEach(category => {
        const categoryName = category.querySelector('.category-name').textContent.toLowerCase();
        if (categoryName.includes(searchLower)) {
            category.style.display = 'block';
        } else {
            category.style.display = 'none';
        }
    });
}

function searchByCategory(category, apiUrl, resultsContainerId = 'results') {
    if (!checkRateLimit()) return;
    
    const resultsContainer = document.getElementById(resultsContainerId);
    if (!resultsContainer) return;
    
    resultsContainer.innerHTML = `
        <div class="loading glass-morphism">
            <div class="loader"></div>
            <p>Loading ${category} drinks...</p>
        </div>
    `;

    setTimeout(() => {
        resultsContainer.scrollIntoView({ 
            behavior: 'smooth', 
            block: 'start'
        });
    }, 100);

    secureFetch(apiUrl, {})
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data && data.drinks && data.drinks.length > 0) {
                const limitedDrinks = data.drinks.slice(0, 12);
                
                const detailPromises = limitedDrinks.map(drink => {
                    return secureFetch(`https://www.thecocktaildb.com/api/json/v1/1/lookup.php?i=${drink.idDrink}`, {})
                        .then(response => {
                            if (!response.ok) {
                                throw new Error(`HTTP error! status: ${response.status}`);
                            }
                            return response.json();
                        })
                        .then(detailData => {
                            return detailData.drinks ? detailData.drinks[0] : drink;
                        })
                        .catch(error => {
                            console.warn(`Could not fetch details for ${drink.idDrink}:`, error);
                            return drink;
                        });
                });
                
                Promise.allSettled(detailPromises)
                    .then(results => {
                        const successfulDrinks = results
                            .filter(result => result.status === 'fulfilled' && result.value)
                            .map(result => result.value);
                        
                        if (successfulDrinks.length > 0) {
                            displayCocktails(successfulDrinks, false, resultsContainerId);
                        } else {
                            displayBasicCocktails(limitedDrinks, resultsContainerId);
                        }
                        
                        setTimeout(() => {
                            resultsContainer.scrollIntoView({ 
                                behavior: 'smooth', 
                                block: 'start'
                            });
                        }, 500);
                    })
                    .catch(error => {
                        console.error('Error processing drink details:', error);
                        displayBasicCocktails(limitedDrinks, resultsContainerId);
                    });
            } else {
                showError(`No ${category} cocktails found. Try another category.`, false, resultsContainerId);
            }
        })
        .catch(error => {
            console.error('Error fetching category data:', error);
            showError('Failed to load cocktails. Please check your connection and try again.', false, resultsContainerId);
        });
}

function loadCategory(category, apiUrl) {
    console.log('Loading category:', category, 'from:', apiUrl);
    
    let resultsContainerId = 'results';
    if (window.location.href.includes('section=categories')) {
        resultsContainerId = 'category-results';
    }
    
    searchByCategory(category, apiUrl, resultsContainerId);
}

function searchCocktail(name, resultsContainerId = 'results') {
    if (!checkRateLimit()) return;
    
    const resultsContainer = document.getElementById(resultsContainerId);
    if (!resultsContainer) return;
    
    resultsContainer.innerHTML = `
        <div class="loading glass-morphism">
            <div class="loader"></div>
            <p>Mixing your cocktail...</p>
        </div>
    `;

    setTimeout(() => {
        resultsContainer.scrollIntoView({ 
            behavior: 'smooth', 
            block: 'start'
        });
    }, 100);

    fetchCocktailData(name, false, resultsContainerId);
}

function searchCocktailByName(name) {
    const cocktailNameInput = document.getElementById('cocktailName');
    if (cocktailNameInput) {
        cocktailNameInput.value = name;
    }
    searchCocktail(name);
}

function fetchRandomCocktail() {
    if (!checkRateLimit()) return;
    
    const resultsContainer = document.getElementById('search-results');
    if (!resultsContainer) return;
    
    resultsContainer.innerHTML = `
        <div class="loading glass-morphism">
            <div class="loader"></div>
            <p>Finding a random cocktail...</p>
        </div>
    `;

    secureFetch('https://www.thecocktaildb.com/api/json/v1/1/random.php', {})
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.drinks) {
                displayCocktails(data.drinks, false, 'search-results');
                setTimeout(() => {
                    resultsContainer.scrollIntoView({ 
                        behavior: 'smooth', 
                        block: 'start'
                    });
                }, 500);
            } else {
                showError('No random cocktail found. Please try again.', false, 'search-results');
            }
        })
        .catch(error => {
            console.error('Error fetching random cocktail:', error);
            showError('Failed to fetch random cocktail. Please try again.', false, 'search-results');
        });
}

function searchByLetter(letter) {
    if (!checkRateLimit()) return;
    
    const resultsContainer = document.getElementById('alphabet-results');
    if (!resultsContainer) return;
    
    resultsContainer.innerHTML = `
        <div class="loading glass-morphism">
            <div class="loader"></div>
            <p>Loading cocktails starting with ${letter}...</p>
        </div>
    `;

    secureFetch(`https://www.thecocktaildb.com/api/json/v1/1/search.php?f=${letter}`, {})
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.drinks) {
                displayCocktails(data.drinks.slice(0, 12), false, 'alphabet-results');
                setTimeout(() => {
                    resultsContainer.scrollIntoView({ 
                        behavior: 'smooth', 
                        block: 'start'
                    });
                }, 500);
            } else {
                showError(`No cocktails found starting with ${letter}.`, false, 'alphabet-results');
            }
        })
        .catch(error => {
            console.error('Error fetching cocktails by letter:', error);
            showError('Failed to fetch cocktails. Please try again.', false, 'alphabet-results');
        });
}

function fetchCocktailData(name, isFeatured, resultsContainerId = 'results') {
    const resultsContainer = document.getElementById(resultsContainerId);
    if (!resultsContainer) return;
    
    secureFetch(`https://www.thecocktaildb.com/api/json/v1/1/search.php?s=${encodeURIComponent(name)}`, {})
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.drinks) {
                displayCocktails(data.drinks.slice(0, 6), isFeatured, resultsContainerId);
                setTimeout(() => {
                    resultsContainer.scrollIntoView({ 
                        behavior: 'smooth', 
                        block: 'start'
                    });
                }, 500);
            } else {
                showError('No cocktails found. Try a different search term.', isFeatured, resultsContainerId);
            }
        })
        .catch(error => {
            console.error('Error fetching data:', error);
            showError('Failed to fetch cocktail data. Please try again.', isFeatured, resultsContainerId);
        });
}

// DISPLAY FUNCTIONS

function displayCocktails(cocktails, isFeatured, containerId = 'results') {
    const container = document.getElementById(containerId);
    if (!container) return;
    
    if (!cocktails || cocktails.length === 0) {
        container.innerHTML = `
            <div class="error-message">
                <h3><i class="fas fa-exclamation-triangle"></i> No Cocktails Found</h3>
                <p>We couldn't find any cocktails matching your search. Try a different name or check your spelling.</p>
            </div>
        `;
        return;
    }

    container.innerHTML = cocktails.map(cocktail => {
        if (!cocktail) return '';
        
        const drinkName = sanitizeHTML(cocktail.strDrink || 'Unknown Cocktail');
        const category = sanitizeHTML(cocktail.strCategory || 'Cocktail');
        const instructions = sanitizeHTML(cocktail.strInstructions || 'Instructions not available.');
        const glass = sanitizeHTML(cocktail.strGlass || 'Cocktail glass');
        const alcoholic = sanitizeHTML(cocktail.strAlcoholic || 'Alcoholic');
        const image = cocktail.strDrinkThumb || 'https://www.thecocktaildb.com/images/media/drink/5noda61589575158.jpg';
        const id = cocktail.idDrink || Math.random().toString(36).substr(2, 9);
        
        const ingredients = [];
        for (let i = 1; i <= 15; i++) {
            const ingredient = cocktail[`strIngredient${i}`];
            const measure = cocktail[`strMeasure${i}`];
            
            if (ingredient && ingredient.trim() !== '') {
                ingredients.push({
                    ingredient: sanitizeHTML(ingredient),
                    measure: sanitizeHTML(measure || 'To taste')
                });
            }
        }
        
        return `
            <div class="cocktail-card">
                <div class="cocktail-image-container">
                    <img src="${image}" alt="${drinkName}" class="cocktail-image" loading="lazy"
                         onerror="this.src='https://www.thecocktaildb.com/images/media/drink/5noda61589575158.jpg'">
                    <div class="cocktail-overlay">
                        <button class="favorite-btn" 
                                data-id="${id}" 
                                data-name="${drinkName}" 
                                data-image="${image}" 
                                data-category="${category}"
                                title="Add to favorites">
                            <i class="fas fa-heart"></i>
                        </button>
                        <button class="view-recipe-btn" onclick="viewCocktail('${id}')">
                            <i class="fas fa-eye"></i>
                            Quick View
                        </button>
                    </div>
                </div>
                <div class="cocktail-info">
                    <h3 class="cocktail-name">${drinkName}</h3>
                    <span class="cocktail-category">${category}</span>
                    ${ingredients.length > 0 ? `
                    <div class="ingredients-list">
                        <h4><i class="fas fa-list-ul"></i> Ingredients:</h4>
                        ${ingredients.slice(0, 3).map(ing => `
                            <div class="ingredient">
                                <span>${ing.ingredient}</span>
                                <span class="measure">${ing.measure}</span>
                            </div>
                        `).join('')}
                        ${ingredients.length > 3 ? `<div class="more-ingredients">+${ingredients.length - 3} more ingredients</div>` : ''}
                    </div>
                    ` : ''}
                    <div class="instructions">
                        <h4><i class="fas fa-list-ol"></i> Instructions:</h4>
                        <p>${instructions.substring(0, 100)}${instructions.length > 100 ? '...' : ''}</p>
                    </div>
                    <div class="cocktail-meta">
                        <span class="meta-tag"><i class="fas fa-wine-glass-alt"></i> ${glass}</span>
                        <span class="meta-tag"><i class="fas ${(alcoholic === 'Alcoholic') ? 'fa-glass-whiskey' : 'fa-glass'}"></i> ${alcoholic}</span>
                    </div>
                    <div class="cocktail-actions">
                        <button class="tool-btn" onclick="viewCocktail('${id}')">
                            <i class="fas fa-book-open"></i>
                            Full Recipe
                        </button>
                        <button class="tool-btn secondary share-cocktail" data-id="${id}" data-name="${drinkName}">
                            <i class="fas fa-share"></i>
                            Share
                        </button>
                    </div>
                </div>
            </div>
        `;
    }).join('');
    
    setupCocktailCardEvents();
}

function setupCocktailCardEvents() {
    document.querySelectorAll('.share-cocktail').forEach(btn => {
        btn.addEventListener('click', function() {
            const cocktailId = this.getAttribute('data-id');
            const cocktailName = this.getAttribute('data-name');
            shareCocktail(cocktailId, cocktailName);
        });
    });
}

function displayBasicCocktails(cocktails, containerId = 'results') {
    const container = document.getElementById(containerId);
    if (!container) return;
    
    if (!cocktails || cocktails.length === 0) {
        container.innerHTML = `
            <div class="error-message">
                <h3><i class="fas fa-exclamation-triangle"></i> No Cocktails Found</h3>
                <p>We couldn't find any cocktails matching your search. Try a different name or check your spelling.</p>
            </div>
        `;
        return;
    }

    container.innerHTML = cocktails.map(cocktail => {
        if (!cocktail) return '';
        
        const drinkName = sanitizeHTML(cocktail.strDrink || 'Unknown Cocktail');
        const image = cocktail.strDrinkThumb || 'https://www.thecocktaildb.com/images/media/drink/5noda61589575158.jpg';
        const id = cocktail.idDrink || Math.random().toString(36).substr(2, 9);
        const category = sanitizeHTML(cocktail.strCategory || 'Cocktail');
        
        return `
            <div class="cocktail-card">
                <div class="cocktail-image-container">
                    <img src="${image}" alt="${drinkName}" class="cocktail-image" loading="lazy"
                         onerror="this.src='https://www.thecocktaildb.com/images/media/drink/5noda61589575158.jpg'">
                    <div class="cocktail-overlay">
                        <button class="favorite-btn" 
                                data-id="${id}" 
                                data-name="${drinkName}" 
                                data-image="${image}" 
                                data-category="${category}"
                                title="Add to favorites">
                            <i class="fas fa-heart"></i>
                        </button>
                        <button class="view-recipe-btn" onclick="viewCocktail('${id}')">
                            <i class="fas fa-eye"></i>
                            View Recipe
                        </button>
                    </div>
                </div>
                <div class="cocktail-info">
                    <h3 class="cocktail-name">${drinkName}</h3>
                    <span class="cocktail-category">${category}</span>
                    <div class="cocktail-actions">
                        <button class="tool-btn" onclick="viewCocktail('${id}')">
                            <i class="fas fa-book-open"></i>
                            View Full Recipe
                        </button>
                    </div>
                </div>
            </div>
        `;
    }).join('');
    
    setupCocktailCardEvents();
}

function viewCocktail(id) {
    window.location.href = `?section=search&cocktail=${id}`;
}

// BAR MANAGEMENT

function openIngredientChecklist() {
    const modal = document.getElementById('ingredientChecklistModal');
    const content = document.getElementById('checklist-content');
    if (!modal || !content) return;
    
    const commonIngredients = [
        "Vodka", "Gin", "Rum", "Tequila", "Whiskey", "Brandy", "Vermouth",
        "Triple Sec", "Blue Curacao", "Amaretto", "Kahlua", "Baileys",
        "Lemon Juice", "Lime Juice", "Orange Juice", "Cranberry Juice", "Pineapple Juice",
        "Simple Syrup", "Grenadine", "Bitters", "Soda Water", "Tonic Water", "Cola",
        "Mint", "Sugar", "Salt", "Ice", "Olives", "Cherries", "Lemon", "Lime",
        "Chocolate Syrup", "Coconut Cream", "Strawberries", "Blueberries", "Raspberries",
        "Jalapeno", "Basil", "Rosemary", "Thyme", "Lavender", "Ginger Beer"
    ];
    
    content.innerHTML = `
        <p style="margin-bottom: 1.5rem;">Select the ingredients you have in your home bar:</p>
        <div class="ingredients-checklist">
            ${commonIngredients.map(ingredient => {
                const isChecked = state.myIngredients.includes(ingredient);
                return `
                    <div style="display: flex; align-items: center; gap: 1rem; padding: 0.8rem 0; border-bottom: 1px solid rgba(255,255,255,0.1);">
                        <input type="checkbox" id="ing-${ingredient.replace(/\s+/g, '-')}" ${isChecked ? 'checked' : ''}>
                        <label for="ing-${ingredient.replace(/\s+/g, '-')}" style="margin: 0; font-weight: normal;">${ingredient}</label>
                    </div>
                `;
            }).join('')}
        </div>
        <div style="display: flex; gap: 1rem; margin-top: 2rem;">
            <button class="tool-btn" id="saveIngredientsBtn">Save Ingredients</button>
            <button class="tool-btn" style="background: rgba(255,255,255,0.1);" id="selectAllBtn">Select All</button>
            <button class="tool-btn" style="background: rgba(255,255,255,0.1);" id="clearAllBtn">Clear All</button>
        </div>
    `;
    
    modal.classList.add('show');
    
    document.getElementById('saveIngredientsBtn').addEventListener('click', function() {
        saveMyIngredients();
    });
    
    document.getElementById('selectAllBtn').addEventListener('click', function() {
        document.querySelectorAll('.ingredients-checklist input[type="checkbox"]').forEach(checkbox => {
            checkbox.checked = true;
        });
    });
    
    document.getElementById('clearAllBtn').addEventListener('click', function() {
        document.querySelectorAll('.ingredients-checklist input[type="checkbox"]').forEach(checkbox => {
            checkbox.checked = false;
        });
    });
}

function openCalculator() {
    const modal = document.getElementById('calculatorModal');
    if (!modal) return;
    
    modal.classList.add('show');
}

function calculateCocktail() {
    const servings = parseInt(document.getElementById('servings').value) || 1;
    const cocktailType = document.getElementById('cocktailType').value;
    
    let baseRecipe = {};
    
    switch(cocktailType) {
        case 'classic':
            baseRecipe = {
                "Spirit (Vodka/Gin/Rum)": "2 oz",
                "Liqueur": "1 oz",
                "Citrus Juice": "1 oz",
                "Simple Syrup": "0.5 oz",
                "Bitters": "2 dashes"
            };
            break;
        case 'strong':
            baseRecipe = {
                "Spirit": "2.5 oz",
                "Vermouth": "1 oz",
                "Bitters": "3 dashes"
            };
            break;
        case 'light':
            baseRecipe = {
                "Spirit": "1.5 oz",
                "Mixer": "3 oz",
                "Citrus Juice": "0.5 oz",
                "Sweetener": "0.25 oz"
            };
            break;
        case 'mocktail':
            baseRecipe = {
                "Fruit Juice": "4 oz",
                "Soda Water": "2 oz",
                "Simple Syrup": "0.5 oz",
                "Citrus Juice": "0.5 oz",
                "Garnish": "As needed"
            };
            break;
    }
    
    const resultsContainer = document.getElementById('calculator-results');
    resultsContainer.innerHTML = `
        <h4>Ingredients for ${servings} serving${servings > 1 ? 's' : ''}:</h4>
        <ul>
            ${Object.entries(baseRecipe).map(([ingredient, amount]) => {
                const baseAmount = parseFloat(amount);
                const unit = amount.replace(/[0-9.]/g, '').trim();
                const calculatedAmount = (baseAmount * servings).toFixed(1);
                return `<li>${ingredient}: <strong>${calculatedAmount} ${unit}</strong></li>`;
            }).join('')}
        </ul>
        <p style="margin-top: 1rem; font-size: 0.9rem; color: var(--text-secondary);">
            <i class="fas fa-lightbulb"></i> Tip: Adjust proportions to taste and always use fresh ingredients!
        </p>
    `;
}

function saveMyIngredients() {
    const checkboxes = document.querySelectorAll('.ingredients-checklist input[type="checkbox"]');
    state.myIngredients = [];
    
    checkboxes.forEach(checkbox => {
        if (checkbox.checked) {
            const label = document.querySelector(`label[for="${checkbox.id}"]`);
            state.myIngredients.push(label.textContent);
        }
    });
    
    localStorage.setItem('myIngredients', JSON.stringify(state.myIngredients));
    showToast('Ingredients saved successfully', 'success');
    
    const modal = document.getElementById('ingredientChecklistModal');
    if (modal) {
        modal.classList.remove('show');
    }
    
    loadAvailableCocktails();
}

function loadAvailableCocktails() {
    const container = document.getElementById('available-cocktails');
    if (!container) return;
    
    if (state.myIngredients.length === 0) {
        container.innerHTML = `
            <div class="welcome-message glass-morphism" style="grid-column: 1 / -1;">
                <i class="fas fa-wine-bottle welcome-icon"></i>
                <h2>No Ingredients Added</h2>
                <p>Add ingredients to your home bar to see which cocktails you can make.</p>
                <button class="tool-btn" style="margin-top: 1rem;" id="openChecklistFromBar">Add Ingredients</button>
            </div>
        `;
        
        const openChecklistBtn = document.getElementById('openChecklistFromBar');
        if (openChecklistBtn) {
            openChecklistBtn.addEventListener('click', function() {
                openIngredientChecklist();
            });
        }
        
        return;
    }
    
    container.innerHTML = `
        <div class="loading glass-morphism" style="grid-column: 1 / -1;">
            <div class="loader"></div>
            <p>Finding cocktails you can make...</p>
        </div>
    `;
    
    const randomCocktails = ['margarita', 'mojito', 'whiskey sour', 'martini', 'old fashioned'];
    const randomCocktail = randomCocktails[Math.floor(Math.random() * randomCocktails.length)];
    
    fetchCocktailData(randomCocktail, false, 'available-cocktails');
}

// UTILITY FUNCTIONS

function showToast(message, type = 'success') {
    let toast = document.getElementById('toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'toast';
        toast.className = 'toast';
        document.body.appendChild(toast);
    }
    
    const toastIcon = toast.querySelector('.toast-icon') || document.createElement('div');
    const toastContent = toast.querySelector('.toast-content') || document.createElement('div');
    const toastTitle = toast.querySelector('.toast-title') || document.createElement('div');
    const toastMessage = toast.querySelector('.toast-message') || document.createElement('div');
    
    toast.className = `toast ${type}`;
    toastIcon.className = 'toast-icon';
    toastContent.className = 'toast-content';
    toastTitle.className = 'toast-title';
    toastMessage.className = 'toast-message';
    
    toastTitle.textContent = type === 'success' ? 'Success' : type === 'error' ? 'Error' : 'Info';
    toastMessage.textContent = message;
    
    if (type === 'success') {
        toastIcon.innerHTML = '<i class="fas fa-check-circle"></i>';
    } else if (type === 'error') {
        toastIcon.innerHTML = '<i class="fas fa-exclamation-circle"></i>';
    } else {
        toastIcon.innerHTML = '<i class="fas fa-info-circle"></i>';
    }
    
    if (!toast.contains(toastIcon)) {
        toast.appendChild(toastIcon);
    }
    if (!toast.contains(toastContent)) {
        toastContent.appendChild(toastTitle);
        toastContent.appendChild(toastMessage);
        toast.appendChild(toastContent);
    }
    
    toast.classList.add('show');
    
    setTimeout(() => {
        toast.classList.remove('show');
    }, 3000);
}

function showError(message, isFeatured, containerId = 'results') {
    const container = document.getElementById(containerId);
    if (!container) return;
    
    container.innerHTML = `
        <div class="error-message">
            <h3><i class="fas fa-exclamation-triangle"></i> Error</h3>
            <p>${message}</p>
        </div>
    `;
}

function fetchWithTimeout(url, options = {}, timeout = 10000) {
    return Promise.race([
        secureFetch(url, options),
        new Promise((_, reject) =>
            setTimeout(() => reject(new Error('Request timeout')), timeout)
        )
    ]);
}

// GLOBAL FUNCTION EXPORTS

window.switchAuthTab = switchAuthTab;
window.togglePassword = togglePassword;
window.searchCocktail = searchCocktail;
window.searchCocktailByName = searchCocktailByName;
window.fetchRandomCocktail = fetchRandomCocktail;
window.searchByLetter = searchByLetter;
window.loadCategory = loadCategory;
window.viewCocktail = viewCocktail;
window.openIngredientChecklist = openIngredientChecklist;
window.openCalculator = openCalculator;
window.calculateCocktail = calculateCocktail;
window.loadAvailableCocktails = loadAvailableCocktails;
window.toggleFavorite = toggleFavorite;
window.removeFavoriteFromFavorites = removeFavoriteFromFavorites;
window.clearAllFavorites = clearAllFavorites;
window.shareCocktail = shareCocktail;

console.log('Mixology Master JavaScript loaded successfully!');