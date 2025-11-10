<?php
// MAIN APPLICATION FILE WITH ACCOUNT CREATION - DARK COCKTAIL THEME

// Mao ni iyang WAF security
require_once 'waf.php';
require_once 'config.php';

// Session security configuration
session_set_cookie_params([
    'lifetime' => 3600,
    'path' => '/',
    'domain' => $_SERVER['HTTP_HOST'] ?? 'localhost',
    'secure' => isset($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Strict'
]);

session_start();

// AUTHENTICATION FUNCTIONS
function initializeUsers() {
    $usersFile = 'users.json';
    $defaultUsers = [];
    
    if (!file_exists($usersFile)) {
        file_put_contents($usersFile, json_encode($defaultUsers, JSON_PRETTY_PRINT));
        return $defaultUsers;
    }
    
    $usersData = json_decode(file_get_contents($usersFile), true);
    return is_array($usersData) ? $usersData : $defaultUsers;
}

function saveUsers($users) {
    $usersFile = 'users.json';
    file_put_contents($usersFile, json_encode($users, JSON_PRETTY_PRINT));
}

function handleRegistration($users) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
        $username = WAF::sanitizeInput($_POST['username'] ?? '');
        $email = WAF::sanitizeInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Validate inputs
        $usernameValidation = WAF::validateUsername($username);
        if ($usernameValidation !== true) {
            return $usernameValidation;
        }
        
        $passwordValidation = WAF::validatePassword($password);
        if ($passwordValidation !== true) {
            return $passwordValidation;
        }
        
        if ($password !== $confirm_password) {
            return "Passwords do not match";
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return "Invalid email address";
        }
        
        // Eh check lang if ang username already exists
        if (isset($users[$username])) {
            return "Username already exists";
        }
        
        // Check if email already exists
        foreach ($users as $userData) {
            if (isset($userData['email']) && $userData['email'] === $email) {
                return "Email already registered";
            }
        }
        
        // Ug new user ka create ug bag ong account
        $users[$username] = [
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'email' => $email,
            'created_at' => date('Y-m-d H:i:s'),
            'last_login' => date('Y-m-d H:i:s')
        ];
        
        saveUsers($users);
        
        // Auto-login after registration
        $_SESSION['user'] = $username;
        $_SESSION['logged_in'] = true;
        $_SESSION['login_time'] = time();
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        
        session_regenerate_id(true);
        
        header('Location: ?section=home');
        exit;
    }
    return null;
}

function handleLogin($users) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
        $username = WAF::sanitizeInput($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (isset($users[$username]) && password_verify($password, $users[$username]['password'])) {
            // Update last login
            $users[$username]['last_login'] = date('Y-m-d H:i:s');
            saveUsers($users);
            
            $_SESSION['user'] = $username;
            $_SESSION['logged_in'] = true;
            $_SESSION['login_time'] = time();
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            
            session_regenerate_id(true);
            
            header('Location: ?section=home');
            exit;
        } else {
            return "Invalid username or password";
        }
    }
    return null;
}

function handleLogout() {
    if (isset($_GET['logout'])) {
        session_destroy();
        header('Location: ?section=login');
        exit;
    }
}

function checkAuthentication() {
    $is_logged_in = isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    
    // Session timeout (1 hour)
    if ($is_logged_in && (time() - ($_SESSION['login_time'] ?? 0)) > 3600) {
        session_destroy();
        header('Location: ?section=login');
        exit;
    }
    
    // Redirect to login if not authenticated
    if (!$is_logged_in && (!isset($_GET['section']) || ($_GET['section'] !== 'login' && $_GET['section'] !== 'register'))) {
        header('Location: ?section=login');
        exit;
    }
    
    return $is_logged_in;
}

// API FUNCTIONS - IMPROVED VERSION
function fetchFromAPI($endpoint) {
    $url = COCKTAIL_API_BASE . $endpoint;
    
    // Check if we have cached data first (cache for 1 hour)
    $cache_file = 'cache/' . md5($url) . '.json';
    $cache_time = 3600;
    
    if (file_exists($cache_file) && (time() - filemtime($cache_file)) < $cache_time) {
        $cachedData = json_decode(file_get_contents($cache_file), true);
        if ($cachedData) {
            return $cachedData;
        }
    }
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_USERAGENT => 'MixologyMaster/2.2',
        CURLOPT_FAILONERROR => true,
        CURLOPT_FOLLOWLOCATION => true
    ]);
    
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($response === false) {
        error_log("cURL Error for $endpoint: $error");
        return null;
    }
    
    if ($http_code !== 200) {
        error_log("HTTP Error $http_code for $endpoint");
        return null;
    }
    
    $data = json_decode($response, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        error_log("JSON Error for $endpoint: " . json_last_error_msg());
        return null;
    }
    
    // Cache the successful response
    if (!is_dir('cache')) {
        mkdir('cache', 0755, true);
    }
    file_put_contents($cache_file, json_encode($data));
    
    return $data;
}

function getCategories() {
    $categoriesData = fetchFromAPI('list.php?c=list');
    
    if (!$categoriesData || !isset($categoriesData['drinks'])) {
        // Fallback categories
        return [
            'Ordinary Drink', 'Cocktail', 'Shake', 'Other/Unknown',
            'Cocoa', 'Shot', 'Coffee / Tea', 'Liqueur', 'Punch / Party Drink',
            'Beer', 'Soft Drink'
        ];
    }
    
    return array_column($categoriesData['drinks'], 'strCategory');
}

function getFeaturedCocktails() {
    // Use popular cocktails that are more likely to work
    $popularIds = ['11007', '11000', '11001', '17222', '17187']; // Margarita, Mojito, Old Fashioned, etc.
    $featuredCocktails = [];
    
    foreach ($popularIds as $id) {
        $cocktail = fetchFromAPI('lookup.php?i=' . $id);
        if ($cocktail && isset($cocktail['drinks'][0])) {
            $featuredCocktails[] = $cocktail['drinks'][0];
        }
        
        // Limit to 3 cocktails
        if (count($featuredCocktails) >= 3) {
            break;
        }
    }
    
    if (empty($featuredCocktails)) {
        // Ultimate fallback
        return [
            [
                'strDrink' => 'Margarita', 
                'strDrinkThumb' => 'https://www.thecocktaildb.com/images/media/drink/5noda61589575158.jpg', 
                'idDrink' => '11007',
                'strCategory' => 'Cocktail'
            ],
            [
                'strDrink' => 'Mojito', 
                'strDrinkThumb' => 'https://www.thecocktaildb.com/images/media/drink/metwgh1606770327.jpg', 
                'idDrink' => '11000',
                'strCategory' => 'Cocktail'
            ],
            [
                'strDrink' => 'Old Fashioned', 
                'strDrinkThumb' => 'https://www.thecocktaildb.com/images/media/drink/vrwquq1478252802.jpg', 
                'idDrink' => '11001',
                'strCategory' => 'Cocktail'
            ]
        ];
    }
    
    return $featuredCocktails;
}

function getCommonIngredients() {
    $ingredientsData = fetchFromAPI('list.php?i=list');
    $ingredients = [];
    
    if ($ingredientsData && isset($ingredientsData['drinks'])) {
        foreach (array_slice($ingredientsData['drinks'], 0, 20) as $ing) {
            if (isset($ing['strIngredient1'])) {
                $ingredients[] = WAF::encodeOutput($ing['strIngredient1']);
            }
        }
    }
    
    if (empty($ingredients)) {
        // Fallback ingredients
        $ingredients = ['Vodka', 'Gin', 'Rum', 'Tequila', 'Whiskey', 'Lemon Juice', 'Lime Juice', 'Sugar', 'Mint', 'Soda Water'];
    }
    
    return $ingredients;
}

// UTILITY FUNCTIONS
function initializeUserData() {
    if (!isset($_SESSION['favorites'])) {
        $_SESSION['favorites'] = [];
    }
    if (!isset($_SESSION['myIngredients'])) {
        $_SESSION['myIngredients'] = [];
    }
}

// NEW: Handle AJAX favorites requests
function handleAjaxFavorites() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
        header('Content-Type: application/json');
        
        // Verify CSRF token
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
            echo json_encode(['success' => false, 'error' => 'Invalid CSRF token']);
            exit;
        }
        
        $action = $_POST['ajax_action'] ?? '';
        $cocktailId = WAF::sanitizeInput($_POST['cocktail_id'] ?? '');
        
        if (empty($cocktailId)) {
            echo json_encode(['success' => false, 'error' => 'Missing cocktail ID']);
            exit;
        }
        
        if ($action === 'add_favorite') {
            $cocktailName = WAF::sanitizeInput($_POST['cocktail_name'] ?? '');
            $cocktailImage = WAF::sanitizeInput($_POST['cocktail_image'] ?? '');
            $cocktailCategory = WAF::sanitizeInput($_POST['cocktail_category'] ?? '');
            
            // Check if already in favorites
            $exists = false;
            foreach ($_SESSION['favorites'] as $fav) {
                if ($fav['id'] === $cocktailId) {
                    $exists = true;
                    break;
                }
            }
            
            if (!$exists) {
                $_SESSION['favorites'][] = [
                    'id' => $cocktailId,
                    'name' => $cocktailName,
                    'image' => $cocktailImage,
                    'category' => $cocktailCategory
                ];
                echo json_encode(['success' => true, 'action' => 'added', 'favorites_count' => count($_SESSION['favorites'])]);
            } else {
                echo json_encode(['success' => true, 'action' => 'already_exists', 'favorites_count' => count($_SESSION['favorites'])]);
            }
        }
        elseif ($action === 'remove_favorite') {
            $_SESSION['favorites'] = array_filter($_SESSION['favorites'], function($fav) use ($cocktailId) {
                return $fav['id'] !== $cocktailId;
            });
            echo json_encode(['success' => true, 'action' => 'removed', 'favorites_count' => count($_SESSION['favorites'])]);
        }
        else {
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
        }
        exit;
    }
}

function getCurrentSection() {
    $section = WAF::sanitizeInput($_GET['section'] ?? 'home');
    // Only allow specific sections for non-authenticated users
    if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
        $allowed_sections = ['login', 'register'];
        if (!in_array($section, $allowed_sections)) {
            $section = 'login';
        }
    }
    return $section;
}

function formatCategoryData($categories) {
    $colors = ['#8B4513', '#D2691E', '#CD853F', '#A0522D', '#8B7355', '#C19A6B', '#D2B48C', '#DEB887', '#F4A460', '#BC8F8F', '#C0C0C0'];
    $icons = ['fas fa-crown', 'fas fa-wine-bottle', 'fas fa-whiskey-glass', 'fas fa-glass-water', 'fas fa-bolt', 'fas fa-mug-hot', 'fas fa-blender', 'fas fa-martini-glass', 'fas fa-glass-whiskey', 'fas fa-umbrella-beach', 'fas fa-leaf'];
    
    $formattedCategories = [];
    foreach ($categories as $index => $categoryName) {
        $formattedCategories[] = [
            "name" => WAF::encodeOutput($categoryName),
            "icon" => $icons[$index % count($icons)],
            "search" => WAF::encodeOutput($categoryName),
            "count" => "?",
            "type" => "category",
            "color" => $colors[$index % count($colors)],
            "api_url" => COCKTAIL_API_BASE . 'filter.php?c=' . urlencode($categoryName)
        ];
    }
    
    return $formattedCategories;
}

// MAIN APPLICATION LOGIC
// Create cache directory if it doesn't exist
if (!is_dir('cache')) {
    mkdir('cache', 0755, true);
}

$users = initializeUsers();
$login_error = handleLogin($users);
$register_error = handleRegistration($users);
handleLogout();
$is_logged_in = checkAuthentication();

if ($is_logged_in) {
    initializeUserData();
    handleAjaxFavorites(); // Handle AJAX requests first
    
    $categories = formatCategoryData(getCategories());
    $featuredCocktails = getFeaturedCocktails();
    $commonIngredients = getCommonIngredients();
    $alphabet = range('A', 'Z');
}

$currentSection = getCurrentSection();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo WAF::encodeOutput(APP_NAME); ?> | Premium Cocktail Experience</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="cocktail-bg-overlay"></div>
    <div class="particles" id="particles"></div>
    <div class="floating-elements">
        <div class="floating-element element-1">🍸</div>
        <div class="floating-element element-2">🍹</div>
        <div class="floating-element element-3">🥃</div>
        <div class="floating-element element-4">🍷</div>
        <div class="floating-element element-5">🍺</div>
    </div>
    
    <div class="animated-bg">
        <div class="bg-shape shape-1"></div>
        <div class="bg-shape shape-2"></div>
        <div class="bg-shape shape-3"></div>
    </div>
    
    <div class="container">
        <?php if ($is_logged_in): ?>
        <!-- Enhanced Navigation -->
        <nav class="nav-container">
            <div class="logo">
                <i class="fas fa-cocktail logo-icon"></i>
                <h1><?php echo WAF::encodeOutput(APP_NAME); ?></h1>
                <span class="version">v<?php echo WAF::encodeOutput(APP_VERSION); ?></span>
            </div>
            <div class="nav-links">
                <a class="nav-link <?php echo $currentSection === 'home' ? 'active' : ''; ?>" href="?section=home">
                    <i class="fas fa-home"></i>
                    <span>Home</span>
                </a>
                <a class="nav-link <?php echo $currentSection === 'search' ? 'active' : ''; ?>" href="?section=search">
                    <i class="fas fa-search"></i>
                    <span>Search</span>
                </a>
                <a class="nav-link <?php echo $currentSection === 'categories' ? 'active' : ''; ?>" href="?section=categories">
                    <i class="fas fa-layer-group"></i>
                    <span>Categories</span>
                </a>
                <a class="nav-link <?php echo $currentSection === 'a-z' ? 'active' : ''; ?>" href="?section=a-z">
                    <i class="fas fa-sort-alpha-down"></i>
                    <span>A-Z</span>
                </a>
                <a class="nav-link <?php echo $currentSection === 'bar' ? 'active' : ''; ?>" href="?section=bar">
                    <i class="fas fa-wine-bottle"></i>
                    <span>My Bar</span>
                </a>
                <a class="nav-link <?php echo $currentSection === 'favorites' ? 'active' : ''; ?>" href="?section=favorites">
                    <i class="fas fa-heart"></i>
                    <span>Favourites</span>
                    <?php if (!empty($_SESSION['favorites'])): ?>
                        <span class="nav-badge" id="favorites-badge"><?php echo count($_SESSION['favorites']); ?></span>
                    <?php endif; ?>
                </a>
                <a class="nav-link <?php echo $currentSection === 'contact' ? 'active' : ''; ?>" href="?section=contact">
                    <i class="fas fa-envelope"></i>
                    <span>Contact</span>
                </a>
                <a class="nav-link <?php echo $currentSection === 'about' ? 'active' : ''; ?>" href="?section=about">
                    <i class="fas fa-info-circle"></i>
                    <span>About</span>
                </a>
                <a class="nav-link" href="?logout=true">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout (<?php echo WAF::encodeOutput($_SESSION['user']); ?>)</span>
                </a>
            </div>
            <div class="nav-actions">
                <button class="theme-toggle" id="themeToggle">
                    <i class="fas fa-moon"></i>
                </button>
            </div>
        </nav>

        <!-- Home Section -->
        <section id="home" class="content-section <?php echo $currentSection === 'home' ? 'active' : ''; ?>">
            <!-- Premium Hero Section -->
            <div class="premium-hero">
                <div class="hero-content">
                    <div class="hero-text">
                        <div class="hero-badge">
                            <i class="fas fa-gem"></i>
                            Exclusive Mixology Experience
                        </div>
                        <h1 class="hero-title">
                            <span class="title-gradient">Craft Extraordinary</span>
                            <span class="title-accent">Cocktail Experiences</span>
                        </h1>
                        <p class="hero-subtitle">Discover the art of mixology with our curated collection of premium cocktails, professional techniques, and exclusive recipes</p>
                        
                        <div class="hero-stats">
                            <div class="stat">
                                <div class="stat-number">1000+</div>
                                <div class="stat-label">Premium Recipes</div>
                            </div>
                            <div class="stat">
                                <div class="stat-number"><?php echo count($categories); ?>+</div>
                                <div class="stat-label">Categories</div>
                            </div>
                            <div class="stat">
                                <div class="stat-number">24/7</div>
                                <div class="stat-label">Expert Access</div>
                            </div>
                        </div>
                        
                        <div class="hero-actions">
                            <a href="?section=search" class="cta-btn primary">
                                <i class="fas fa-sparkles"></i>
                                Explore Premium Recipes
                            </a>
                            <a href="?section=categories" class="cta-btn secondary">
                                <i class="fas fa-star"></i>
                                Featured Collections
                            </a>
                        </div>
                    </div>
                    
                    <div class="hero-visual">
                        <div class="premium-showcase">
                            <div class="showcase-main">
                                <img src="https://images.unsplash.com/photo-1551538827-9c037cb4f32a?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Premium Cocktail">
                                <div class="showcase-badge">Signature Mix</div>
                            </div>
                            <div class="showcase-items">
                                <?php foreach ($featuredCocktails as $index => $cocktail): ?>
                                <div class="showcase-item">
                                    <img src="<?php echo WAF::encodeOutput($cocktail['strDrinkThumb'] ?? ''); ?>" alt="<?php echo WAF::encodeOutput($cocktail['strDrink'] ?? ''); ?>">
                                    <div class="item-overlay">
                                        <span><?php echo WAF::encodeOutput($cocktail['strDrink'] ?? ''); ?></span>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Access Section -->
            <div class="quick-access">
                <h2 class="section-title">Master Mixology Tools</h2>
                <div class="access-grid">
                    <div class="access-card" onclick="window.location.href='?section=search'">
                        <div class="access-icon">
                            <i class="fas fa-search-plus"></i>
                        </div>
                        <h3>Advanced Search</h3>
                        <p>Discover cocktails with AI-powered recommendations and advanced filters</p>
                        <div class="access-arrow">
                            <i class="fas fa-arrow-right"></i>
                        </div>
                    </div>
                    <div class="access-card" onclick="window.location.href='?section=categories'">
                        <div class="access-icon">
                            <i class="fas fa-crown"></i>
                        </div>
                        <h3>Premium Categories</h3>
                        <p>Explore curated collections and exclusive drink categories</p>
                        <div class="access-arrow">
                            <i class="fas fa-arrow-right"></i>
                        </div>
                    </div>
                    <div class="access-card" onclick="window.location.href='?section=bar'">
                        <div class="access-icon">
                            <i class="fas fa-tools"></i>
                        </div>
                        <h3>Bar Management</h3>
                        <p>Professional tools for inventory and cocktail calculation</p>
                        <div class="access-arrow">
                            <i class="fas fa-arrow-right"></i>
                        </div>
                    </div>
                    <div class="access-card" onclick="window.location.href='?section=favorites'">
                        <div class="access-icon">
                            <i class="fas fa-heart"></i>
                        </div>
                        <h3>Personal Collection</h3>
                        <p>Save and organize your favorite premium recipes</p>
                        <div class="access-arrow">
                            <i class="fas fa-arrow-right"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Featured Categories -->
            <div class="featured-categories">
                <h2 class="section-title">Premium Categories</h2>
                <div class="categories-grid">
                    <?php 
                    $premiumCategories = array_slice($categories, 0, 6);
                    foreach ($premiumCategories as $category): 
                    ?>
                    <div class="category-item premium" 
                         data-category="<?php echo $category['search']; ?>"
                         data-type="category"
                         data-api-url="<?php echo $category['api_url']; ?>"
                         onclick="loadCategory('<?php echo $category['search']; ?>', '<?php echo $category['api_url']; ?>')">
                        <div class="category-icon" style="background: <?php echo $category['color']; ?>">
                            <i class="<?php echo $category['icon']; ?>"></i>
                        </div>
                        <h3><?php echo $category['name']; ?></h3>
                        <span class="category-count">Premium</span>
                        <div class="category-arrow">
                            <i class="fas fa-arrow-right"></i>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Quick Search -->
            <div class="quick-search-section">
                <div class="search-box premium">
                    <h3>Discover Your Signature Drink</h3>
                    <form class="search-form" id="cocktailForm" onsubmit="searchCocktail(event)">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                        <div class="search-input-group">
                            <i class="fas fa-search search-icon"></i>
                            <input type="text" id="cocktailName" class="search-input" placeholder="Search premium cocktails..." required>
                            <button type="submit" class="search-btn premium">
                                <i class="fas fa-sparkles"></i>
                                Discover
                            </button>
                        </div>
                    </form>
                    <div class="popular-searches">
                        <span>Trending: </span>
                        <a href="#" onclick="searchCocktailByName('margarita')" class="search-tag">Margarita</a>
                        <a href="#" onclick="searchCocktailByName('mojito')" class="search-tag">Mojito</a>
                        <a href="#" onclick="searchCocktailByName('old fashioned')" class="search-tag">Old Fashioned</a>
                        <a href="#" onclick="searchCocktailByName('espresso martini')" class="search-tag">Espresso Martini</a>
                    </div>
                </div>
            </div>

            <div id="results" class="results-container">
                <div class="welcome-message glass-morphism premium">
                    <i class="fas fa-glass-cheers welcome-icon floating"></i>
                    <h2>Welcome to Premium Mixology</h2>
                    <p>Begin your journey into the world of premium cocktails. Discover exclusive recipes, master professional techniques, and create unforgettable drink experiences.</p>
                    <div class="welcome-features">
                        <div class="feature">
                            <i class="fas fa-check-circle"></i>
                            <span>1000+ Premium Recipes</span>
                        </div>
                        <div class="feature">
                            <i class="fas fa-check-circle"></i>
                            <span>Expert Video Tutorials</span>
                        </div>
                        <div class="feature">
                            <i class="fas fa-check-circle"></i>
                            <span>Professional Techniques</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Categories Section -->
        <section id="categories" class="content-section <?php echo $currentSection === 'categories' ? 'active' : ''; ?>">
            <div class="section-header">
                <h2 class="section-title">All Categories</h2>
                <p class="section-subtitle">Explore cocktails by type, ingredients, and flavor profiles</p>
            </div>
            
            <div class="categories-filter">
                <input type="text" id="categorySearch" placeholder="Search categories..." class="filter-input">
            </div>
            
            <div class="categories-container" id="all-categories">
                <?php foreach ($categories as $category): ?>
                    <div class="category-card" 
                         data-category="<?php echo $category['search']; ?>"
                         data-api-url="<?php echo $category['api_url']; ?>"
                         onclick="loadCategory('<?php echo $category['search']; ?>', '<?php echo $category['api_url']; ?>')">
                        <div class="category-header">
                            <div class="category-icon" style="background: <?php echo $category['color']; ?>">
                                <i class="<?php echo $category['icon']; ?>"></i>
                            </div>
                            <div class="category-count">?</div>
                        </div>
                        <div class="category-name"><?php echo $category['name']; ?></div>
                        <div class="category-actions">
                            <button class="category-btn">
                                <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div id="category-results" class="results-container">
                <div class="welcome-message glass-morphism">
                    <i class="fas fa-layer-group welcome-icon"></i>
                    <h2>Select a Category</h2>
                    <p>Click on any category above to explore cocktails in that category. Each category contains carefully curated recipes.</p>
                </div>
            </div>
        </section>

        <!-- Search Section -->
        <section id="search" class="content-section <?php echo $currentSection === 'search' ? 'active' : ''; ?>">
            <div class="section-header">
                <h2 class="section-title">Advanced Search</h2>
                <p class="section-subtitle">Find your perfect cocktail with our advanced search tools</p>
            </div>
            
            <div class="search-box">
                <form class="search-form" id="advancedSearchForm" onsubmit="searchCocktail(event, 'search-results')">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                    <div class="search-input-group">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" id="advancedSearch" class="search-input" placeholder="Search by name, ingredient, or category..." required>
                        <button type="submit" class="search-btn">
                            <i class="fas fa-search"></i>
                            Search
                        </button>
                    </div>
                </form>
                <button class="tool-btn" id="randomBtn" onclick="fetchRandomCocktail()">
                    <i class="fas fa-random"></i>
                    Random Cocktail
                </button>
            </div>
            
            <div id="search-results" class="results-container">
                <div class="welcome-message glass-morphism">
                    <i class="fas fa-search welcome-icon"></i>
                    <h2>Discover Amazing Cocktails</h2>
                    <p>Use the search bar above to find cocktails by name, ingredient, or category. You can also try our random cocktail feature for inspiration!</p>
                </div>
            </div>
        </section>

        <!-- A-Z Section -->
        <section id="a-z" class="content-section <?php echo $currentSection === 'a-z' ? 'active' : ''; ?>">
            <div class="section-header">
                <h2 class="section-title">Cocktails A-Z</h2>
                <p class="section-subtitle">Browse cocktails alphabetically</p>
            </div>
            
            <div class="alphabet-grid">
                <?php foreach ($alphabet as $letter): ?>
                    <button class="alphabet-btn" onclick="searchByLetter('<?php echo $letter; ?>')">
                        <?php echo $letter; ?>
                    </button>
                <?php endforeach; ?>
            </div>
            
            <div id="alphabet-results" class="results-container">
                <div class="welcome-message glass-morphism">
                    <i class="fas fa-sort-alpha-down welcome-icon"></i>
                    <h2>Browse by Letter</h2>
                    <p>Click on any letter above to explore cocktails starting with that letter.</p>
                </div>
            </div>
        </section>

        <!-- Bar Section -->
        <section id="bar" class="content-section <?php echo $currentSection === 'bar' ? 'active' : ''; ?>">
            <div class="section-header">
                <h2 class="section-title">My Bar</h2>
                <p class="section-subtitle">Manage your home bar and discover what you can make</p>
            </div>
            
            <div class="bar-tools">
                <button class="tool-btn" onclick="openIngredientChecklist()">
                    <i class="fas fa-clipboard-list"></i>
                    Ingredient Checklist
                </button>
                <button class="tool-btn" onclick="openCalculator()">
                    <i class="fas fa-calculator"></i>
                    Cocktail Calculator
                </button>
                <button class="tool-btn" onclick="loadAvailableCocktails()">
                    <i class="fas fa-cocktail"></i>
                    What Can I Make?
                </button>
            </div>
            
            <div id="available-cocktails" class="results-container">
                <div class="welcome-message glass-morphism">
                    <i class="fas fa-wine-bottle welcome-icon"></i>
                    <h2>Your Home Bar</h2>
                    <p>Use the tools above to manage your ingredients and discover cocktails you can make with what you have.</p>
                </div>
            </div>
        </section>

        <!-- Favorites Section -->
        <section id="favorites" class="content-section <?php echo $currentSection === 'favorites' ? 'active' : ''; ?>">
            <div class="section-header">
                <h2 class="section-title">My Favorites</h2>
                <p class="section-subtitle">Your personal collection of favorite cocktails</p>
                
                <?php if (!empty($_SESSION['favorites'])): ?>
                <div class="favorites-stats">
                    <div class="stat-badge">
                        <i class="fas fa-cocktail"></i>
                        <span><?php echo count($_SESSION['favorites']); ?> Cocktails</span>
                    </div>
                    <button class="tool-btn clear-favorites-btn" onclick="clearAllFavorites()">
                        <i class="fas fa-trash"></i>
                        Clear All
                    </button>
                </div>
                <?php endif; ?>
            </div>

            <div id="favorites-results" class="results-container">
                <?php if (empty($_SESSION['favorites'])): ?>
                    <div class="welcome-message glass-morphism">
                        <i class="fas fa-heart welcome-icon"></i>
                        <h2>No Favorites Yet</h2>
                        <p>Start exploring cocktails and click the <i class="fas fa-heart" style="color: #8B4513;"></i> heart icon on any cocktail to add it to your favorites collection.</p>
                        <div class="welcome-actions">
                            <a href="?section=search" class="cta-btn primary">
                                <i class="fas fa-search"></i>
                                Explore Cocktails
                            </a>
                            <a href="?section=categories" class="cta-btn secondary">
                                <i class="fas fa-layer-group"></i>
                                Browse Categories
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="favorites-grid">
                        <?php foreach ($_SESSION['favorites'] as $favorite): ?>
                            <div class="cocktail-card favorite-cocktail" data-id="<?php echo WAF::encodeOutput($favorite['id']); ?>">
                                <div class="cocktail-image-container">
                                    <img src="<?php echo WAF::encodeOutput($favorite['image']); ?>" 
                                         alt="<?php echo WAF::encodeOutput($favorite['name']); ?>" 
                                         class="cocktail-image"
                                         onerror="this.src='https://www.thecocktaildb.com/images/media/drink/5noda61589575158.jpg'">
                                    <div class="cocktail-overlay">
                                        <button class="favorite-btn active remove-favorite-fav" 
                                                data-id="<?php echo WAF::encodeOutput($favorite['id']); ?>"
                                                data-name="<?php echo WAF::encodeOutput($favorite['name']); ?>"
                                                data-image="<?php echo WAF::encodeOutput($favorite['image']); ?>"
                                                data-category="<?php echo WAF::encodeOutput($favorite['category']); ?>"
                                                title="Remove from favorites">
                                            <i class="fas fa-heart"></i>
                                        </button>
                                        <button class="view-recipe-btn" onclick="viewCocktail('<?php echo WAF::encodeOutput($favorite['id']); ?>')">
                                            <i class="fas fa-eye"></i>
                                            View Recipe
                                        </button>
                                    </div>
                                </div>
                                <div class="cocktail-info">
                                    <h3 class="cocktail-name"><?php echo WAF::encodeOutput($favorite['name']); ?></h3>
                                    <span class="cocktail-category"><?php echo WAF::encodeOutput($favorite['category']); ?></span>
                                    <div class="cocktail-actions">
                                        <button class="tool-btn small" onclick="viewCocktail('<?php echo WAF::encodeOutput($favorite['id']); ?>')">
                                            <i class="fas fa-book-open"></i>
                                            Recipe
                                        </button>
                                        <button class="tool-btn small secondary share-cocktail" 
                                                data-id="<?php echo WAF::encodeOutput($favorite['id']); ?>"
                                                data-name="<?php echo WAF::encodeOutput($favorite['name']); ?>">
                                            <i class="fas fa-share"></i>
                                            Share
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Contact Section -->
        <section id="contact" class="content-section <?php echo $currentSection === 'contact' ? 'active' : ''; ?>">
            <div class="section-header">
                <h2 class="section-title">Contact Us</h2>
                <p class="section-subtitle">Get in touch with our mixology experts</p>
            </div>
            
            <div class="contact-container">
                <div class="contact-info">
                    <div class="contact-card glass-morphism">
                        <i class="fas fa-envelope contact-icon"></i>
                        <h3>Email Us</h3>
                        <p>support@mixologymaster.com</p>
                    </div>
                    <div class="contact-card glass-morphism">
                        <i class="fas fa-phone contact-icon"></i>
                        <h3>Call Us</h3>
                        <p>+1 (555) 123-4567</p>
                    </div>
                    <div class="contact-card glass-morphism">
                        <i class="fas fa-map-marker-alt contact-icon"></i>
                        <h3>Visit Us</h3>
                        <p>123 Mixology Street<br>Beverage City, BC 12345</p>
                    </div>
                </div>
                
                <div class="contact-form-container glass-morphism">
                    <h3>Send us a Message</h3>
                    <form class="contact-form" id="contactForm">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                        <div class="form-group">
                            <label for="name">Your Name</label>
                            <input type="text" id="name" name="name" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <label for="subject">Subject</label>
                            <input type="text" id="subject" name="subject" class="form-input" required>
                        </div>
                        <div class="form-group">
                            <label for="message">Message</label>
                            <textarea id="message" name="message" class="form-input" rows="5" required></textarea>
                        </div>
                        <button type="submit" class="tool-btn">
                            <i class="fas fa-paper-plane"></i>
                            Send Message
                        </button>
                    </form>
                </div>
            </div>
        </section>

        <!-- About Section -->
        <section id="about" class="content-section <?php echo $currentSection === 'about' ? 'active' : ''; ?>">
            <div class="section-header">
                <h2 class="section-title">About Mixology Master</h2>
                <p class="section-subtitle">Your ultimate cocktail companion</p>
            </div>
            
            <div class="about-content">
                <div class="about-hero glass-morphism">
                    <div class="about-text">
                        <h3>Welcome to Mixology Master</h3>
                        <p>Mixology Master is the premier platform for cocktail enthusiasts, professional bartenders, and home mixologists alike. Our mission is to make the art of mixology accessible to everyone while maintaining the highest standards of quality and expertise.</p>
                        
                        <h4>What We Offer:</h4>
                        <ul class="feature-list">
                            <li><i class="fas fa-check"></i> Extensive database of 1000+ cocktail recipes</li>
                            <li><i class="fas fa-check"></i> Professional techniques and tutorials</li>
                            <li><i class="fas fa-check"></i> Advanced search and filtering capabilities</li>
                            <li><i class="fas fa-check"></i> Personal bar management tools</li>
                            <li><i class="fas fa-check"></i> Favorite recipes collection</li>
                            <li><i class="fas fa-check"></i> Regular updates with new recipes</li>
                        </ul>
                        
                        <div class="about-stats">
                            <div class="about-stat">
                                <div class="stat-number"><?php echo count($categories); ?>+</div>
                                <div class="stat-label">Categories</div>
                            </div>
                            <div class="about-stat">
                                <div class="stat-number">1000+</div>
                                <div class="stat-label">Recipes</div>
                            </div>
                            <div class="about-stat">
                                <div class="stat-number">24/7</div>
                                <div class="stat-label">Access</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="about-features">
                    <div class="feature-card glass-morphism">
                        <i class="fas fa-database feature-icon"></i>
                        <h4>Comprehensive Database</h4>
                        <p>Access thousands of cocktail recipes from classic to contemporary, all verified by mixology experts.</p>
                    </div>
                    <div class="feature-card glass-morphism">
                        <i class="fas fa-search feature-icon"></i>
                        <h4>Smart Search</h4>
                        <p>Find exactly what you're looking for with our advanced search and filtering system.</p>
                    </div>
                    <div class="feature-card glass-morphism">
                        <i class="fas fa-tools feature-icon"></i>
                        <h4>Bar Tools</h4>
                        <p>Manage your home bar inventory and calculate proportions for multiple servings.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Footer -->
        <footer>
            <div class="footer-content">
                <div class="footer-section">
                    <div class="logo">
                        <i class="fas fa-cocktail logo-icon"></i>
                        <h3><?php echo WAF::encodeOutput(APP_NAME); ?></h3>
                    </div>
                    <p>Your ultimate guide to premium cocktail mastery. Discover, create, and enjoy extraordinary drinks.</p>
                </div>
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <a href="?section=home">Home</a>
                    <a href="?section=search">Search</a>
                    <a href="?section=categories">Categories</a>
                    <a href="?section=a-z">A-Z</a>
                </div>
                <div class="footer-section">
                    <h4>Tools</h4>
                    <a href="?section=bar">My Bar</a>
                    <a href="?section=favorites">Favorites</a>
                    <a href="#" onclick="openIngredientChecklist()">Ingredient Checklist</a>
                    <a href="#" onclick="openCalculator()">Cocktail Calculator</a>
                </div>
                <div class="footer-section">
                    <h4>Company</h4>
                    <a href="?section=about">About Us</a>
                    <a href="?section=contact">Contact</a>
                    <a href="?logout=true">Logout</a>
                </div>
            </div>
            <div class="footer-bottom">
                <p><?php echo WAF::encodeOutput(APP_NAME); ?> &copy; 2024 | Premium Cocktail Platform</p>
                <p class="api-info">Powered by TheCocktailDB API | v<?php echo WAF::encodeOutput(APP_VERSION); ?></p>
            </div>
        </footer>

        <?php else: ?>
        <!-- Login/Register Section -->
        <section id="auth" class="content-section active">
            <div class="auth-container">
                <div class="auth-tabs">
                    <button class="auth-tab <?php echo $currentSection === 'login' ? 'active' : ''; ?>" onclick="switchAuthTab('login')">
                        <i class="fas fa-sign-in-alt"></i>
                        Sign In
                    </button>
                    <button class="auth-tab <?php echo $currentSection === 'register' ? 'active' : ''; ?>" onclick="switchAuthTab('register')">
                        <i class="fas fa-user-plus"></i>
                        Create Account
                    </button>
                </div>
                
                <!-- Login Form -->
                <div class="auth-card glass-morphism <?php echo $currentSection === 'login' ? 'active' : ''; ?>" id="login-card">
                    <div class="auth-header">
                        <i class="fas fa-cocktail auth-icon"></i>
                        <h1>Welcome Back</h1>
                        <p>Sign in to your Mixology Master account</p>
                    </div>
                    
                    <form class="auth-form" method="POST">
                        <input type="hidden" name="login" value="1">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                        
                        <div class="form-group">
                            <label for="login-username">
                                <i class="fas fa-user"></i>
                                Username
                            </label>
                            <input type="text" id="login-username" name="username" class="form-input" required 
                                   placeholder="Enter your username" autocomplete="username">
                        </div>
                        
                        <div class="form-group">
                            <label for="login-password">
                                <i class="fas fa-lock"></i>
                                Password
                            </label>
                            <div class="password-input-container">
                                <input type="password" id="login-password" name="password" class="form-input password-input" required 
                                       placeholder="Enter your password" autocomplete="current-password">
                                <button type="button" class="password-toggle" onclick="togglePassword('login-password')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <?php if (isset($login_error)): ?>
                            <div class="error-message">
                                <i class="fas fa-exclamation-circle"></i>
                                <?php echo WAF::encodeOutput($login_error); ?>
                            </div>
                        <?php endif; ?>
                        
                        <button type="submit" class="auth-btn">
                            <i class="fas fa-sign-in-alt"></i>
                            Sign In
                        </button>
                    </form>
                    
                    <div class="auth-footer">
                        <p>Don't have an account? <a href="?section=register" onclick="switchAuthTab('register')">Create one here</a></p>
                    </div>
                </div>
                
                <!-- Register Form -->
                <div class="auth-card glass-morphism <?php echo $currentSection === 'register' ? 'active' : ''; ?>" id="register-card">
                    <div class="auth-header">
                        <i class="fas fa-user-plus auth-icon"></i>
                        <h1>Create Account</h1>
                        <p>Join Mixology Master today</p>
                    </div>
                    
                    <form class="auth-form" method="POST">
                        <input type="hidden" name="register" value="1">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                        
                        <div class="form-group">
                            <label for="register-username">
                                <i class="fas fa-user"></i>
                                Username
                            </label>
                            <input type="text" id="register-username" name="username" class="form-input" required 
                                   placeholder="Choose a username" autocomplete="username"
                                   minlength="3" maxlength="<?php echo MAX_USERNAME_LENGTH; ?>">
                            <small class="form-help">3-<?php echo MAX_USERNAME_LENGTH; ?> characters, letters, numbers and underscores only</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="register-email">
                                <i class="fas fa-envelope"></i>
                                Email Address
                            </label>
                            <input type="email" id="register-email" name="email" class="form-input" required 
                                   placeholder="Enter your email" autocomplete="email">
                        </div>
                        
                        <div class="form-group">
                            <label for="register-password">
                                <i class="fas fa-lock"></i>
                                Password
                            </label>
                            <div class="password-input-container">
                                <input type="password" id="register-password" name="password" class="form-input password-input" required 
                                       placeholder="Create a password" autocomplete="new-password"
                                       minlength="<?php echo MIN_PASSWORD_LENGTH; ?>">
                                <button type="button" class="password-toggle" onclick="togglePassword('register-password')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <small class="form-help">Minimum <?php echo MIN_PASSWORD_LENGTH; ?> characters with uppercase, lowercase, and number</small>
                            <div class="password-strength">
                                <div class="strength-bar"></div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="register-confirm-password">
                                <i class="fas fa-lock"></i>
                                Confirm Password
                            </label>
                            <div class="password-input-container">
                                <input type="password" id="register-confirm-password" name="confirm_password" class="form-input password-input" required 
                                       placeholder="Confirm your password" autocomplete="new-password">
                                <button type="button" class="password-toggle" onclick="togglePassword('register-confirm-password')">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <?php if (isset($register_error)): ?>
                            <div class="error-message">
                                <i class="fas fa-exclamation-circle"></i>
                                <?php echo WAF::encodeOutput($register_error); ?>
                            </div>
                        <?php endif; ?>
                        
                        <button type="submit" class="auth-btn">
                            <i class="fas fa-user-plus"></i>
                            Create Account
                        </button>
                    </form>
                    
                    <div class="auth-footer">
                        <p>Already have an account? <a href="?section=login" onclick="switchAuthTab('login')">Sign in here</a></p>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- Toast Notification -->
        <div class="toast" id="toast">
            <div class="toast-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="toast-content">
                <div class="toast-title">Success</div>
                <div class="toast-message">Operation completed successfully</div>
            </div>
        </div>

        <!-- Modals -->
        <div class="modal" id="ingredientChecklistModal">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title">My Bar Ingredients</h2>
                    <button class="close-modal">&times;</button>
                </div>
                <div id="checklist-content">
                    <!-- Checklist content will be loaded here -->
                </div>
            </div>
        </div>

        <div class="modal" id="calculatorModal">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title">Cocktail Calculator</h2>
                    <button class="close-modal">&times;</button>
                </div>
                <div id="calculator-content">
                    <div class="calculator-form">
                        <div class="form-group">
                            <label for="servings">Number of Servings</label>
                            <input type="number" id="servings" min="1" max="50" value="1" class="form-input">
                        </div>
                        <div class="form-group">
                            <label for="cocktailType">Cocktail Type</label>
                            <select id="cocktailType" class="form-input">
                                <option value="classic">Classic Cocktail</option>
                                <option value="strong">Strong Cocktail</option>
                                <option value="light">Light Cocktail</option>
                                <option value="mocktail">Mocktail</option>
                            </select>
                        </div>
                        <button class="tool-btn" id="calculateBtn">Calculate Ingredients</button>
                        <div id="calculator-results" class="calculator-results"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html>