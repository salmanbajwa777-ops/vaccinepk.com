<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="Professional vaccination services for children and adults. Safe, convenient, and WHO-compliant immunization at your doorstep.">
<?php wp_head(); ?>
</head>
<?php
$site_settings = pods( 'site_contact_settings' );

$phone     = $site_settings->field( 'phone_number' );
$whatsapp  = $site_settings->field( 'whatsapp_number' );
$email     = $site_settings->field( 'email_address' );
$address   = $site_settings->field( 'address' );
$facebook  = $site_settings->field( 'facebook_url' );
$instagram = $site_settings->field( 'instagram_url' );

// Links used when no "primary" menu is set. Shared by the desktop and the phone menu.
$menu_fallback = function( $args ) {
    echo '<ul class="' . esc_attr( $args['menu_class'] ) . '">
        <li><a href="' . home_url() . '">Home</a></li>
        <li><a href="' . home_url('/vaccines') . '">Vaccines</a></li>
        <li><a href="' . home_url('/diseases') . '">Diseases</a></li>
        <li><a href="' . home_url('/vaccination-schedule') . '">Schedules</a></li>
        <li><a href="' . home_url('/knowledge-centre') . '">Knowledge Centre</a></li>
        <li><a href="' . home_url('/travel-vaccines') . '">Travel</a></li>
        <li><a href="' . home_url('/cities') . '">Cities</a></li>
        <li><a href="' . home_url('/pricing') . '">Prices</a></li>
        <li><a href="' . home_url('/about') . '">About</a></li>
    </ul>';
};
?>

<body <?php body_class(); ?>>

<header class="bg-white sticky-top" id="mainHeader">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center py-3">
            
            <div class="site-brand-link">
                <div class="site-logo">
                    <?php
                    if ( has_custom_logo() ) {
                        the_custom_logo();
                    }
                    ?>
                </div>
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="site-title">Vaccine.Pk</a>
            </div>


            
            <!-- Desktop Navigation -->
            <nav class="d-none d-lg-block">
                <?php
                wp_nav_menu([
                    'theme_location' => 'primary',
                    'container' => false,
                    'menu_class' => 'nav align-items-center',
                    'fallback_cb' => $menu_fallback,
                ]);
                ?>
            </nav>
            
            <!-- CTA Buttons with Search -->
            <div class="d-flex align-items-center gap-3">
                <!--<a href="tel:<?php echo esc_attr($phone); ?>" class="d-none d-md-inline-block text-decoration-none" style="color: #da7215; font-weight: 600;">-->
                <!--    <i class="bi bi-telephone-fill"></i> <?php echo esc_html($phone); ?>    -->
                <!--</a>-->
                
                <!-- Search Button -->
                <button type="button" class="btn btn-outline-primary" id="searchToggleBtn" aria-label="Search">
                    <i class="bi bi-search"></i>
                </button>

                <a href="<?php echo esc_url( site_url( '/booking' ) ); ?>" class="btn btn-primary">
                    Book<span class="d-none d-sm-inline">&nbsp;Vaccination</span>
                </a>

                <!-- Menu button: phones and tablets only -->
                <button type="button" class="menu-toggle d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#mobileMenu" aria-controls="mobileMenu" aria-label="Open menu">
                    <i class="bi bi-list"></i>
                </button>
            </div>
            
        </div>

        <!-- Search Dropdown -->
        <div id="searchDropdown" class="search-dropdown" style="display: none;">
            <div class="search-container">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="bi bi-search text-muted"></i>
                    </span>
                    <input 
                        style="padding-left: 10px !important"
                        type="text" 
                        class="form-control border-start-0 ps-0" 
                        id="vaccineSearchInput" 
                        placeholder="Search vaccines, diseases, or brands..."
                        autocomplete="off"
                    >
                    <button type="button" class="btn-close ms-2" id="searchCloseBtn" aria-label="Close"></button>
                </div>
                
                <!-- Search Results -->
                <div id="searchResults" class="search-results mt-3"></div>
                
                <!-- Loading Spinner -->
                <div id="searchLoading" class="text-center py-3" style="display: none;">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<!-- Phone and tablet menu: same links as the desktop menu. Kept outside <header>,
     whose backdrop-filter would trap a fixed panel inside it. -->
<div class="offcanvas offcanvas-end mobile-menu" tabindex="-1" id="mobileMenu" aria-labelledby="mobileMenuTitle">
    <div class="offcanvas-header">
        <p class="offcanvas-title" id="mobileMenuTitle">Menu</p>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close menu"></button>
    </div>
    <nav class="offcanvas-body" aria-labelledby="mobileMenuTitle">
        <?php
        wp_nav_menu([
            'theme_location' => 'primary',
            'container' => false,
            'menu_class' => 'mobile-menu-list',
            'fallback_cb' => $menu_fallback,
        ]);
        ?>
    </nav>
</div>

<!-- Search Styles -->
<style>
.search-dropdown {
    background: white;
    border-top: 1px solid var(--color-sand);
    padding: 20px 0;
    box-shadow: 0 8px 24px -10px rgba(0,0,0,0.25);
    animation: slideDown 0.3s ease-out;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.search-container {
    max-width: 800px;
    margin: 0 auto;
}

#vaccineSearchInput {
    font-size: 16px;
    padding: 12px;
    border: 1px solid var(--color-sand);
}

#vaccineSearchInput:focus {
    border-color: var(--color-blue);
    box-shadow: 0 0 0 0.2rem rgba(0,108,168, 0.18);
    outline: none;
}

.search-results {
    max-height: 400px;
    overflow-y: auto;
}

/* Shared .search-result-item / .no-results / .contact-btn styles now live in
   assets/css/main.css since header + homepage search share the same result
   markup (rendered by assets/js/main.js). */

header.scrolled {
    box-shadow: 0 4px 20px -6px rgba(0,0,0,0.28);
}
</style>

<!-- Search + header scroll JS - shared render logic lives in assets/js/main.js -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchDropdown  = document.getElementById('searchDropdown');
    const searchToggleBtn = document.getElementById('searchToggleBtn');
    const searchCloseBtn  = document.getElementById('searchCloseBtn');
    const searchInput     = document.getElementById('vaccineSearchInput');
    const searchResults   = document.getElementById('searchResults');

    if (typeof vaccinationCentreInitSearch === 'function') {
        vaccinationCentreInitSearch(
            { input: 'vaccineSearchInput', results: 'searchResults', loading: 'searchLoading' },
            { phone: '<?php echo esc_js($phone); ?>', whatsapp: '<?php echo esc_js($whatsapp); ?>' }
        );
    }

    function closeSearch() {
        searchDropdown.style.display = 'none';
        searchInput.value = '';
        searchResults.innerHTML = '';
    }

    searchToggleBtn.addEventListener('click', function() {
        if (searchDropdown.style.display === 'none') {
            searchDropdown.style.display = 'block';
            searchInput.focus();
        } else {
            closeSearch();
        }
    });

    searchCloseBtn.addEventListener('click', closeSearch);

    document.addEventListener('keyup', function(e) {
        if (e.key === 'Escape' && searchDropdown.style.display === 'block') {
            closeSearch();
        }
    });
});

// Header scroll effect
window.addEventListener('scroll', function() {
    const header = document.getElementById('mainHeader');
    if (window.scrollY > 50) {
        header.classList.add('scrolled');
    } else {
        header.classList.remove('scrolled');
    }
});
</script>
