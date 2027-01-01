<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// Vaccine alias search: brand / generic / abbreviation lookup + misses log + admin page.
require_once get_template_directory() . '/inc/vaccine-alias-search.php';
// Booking form vaccine finder + old vaccine card photos (VACCINE-PICKER-SPEC.md).
require_once get_template_directory() . '/inc/booking-vaccine-finder.php';

// Visit/travel fees (Settings > Visit fees) and the /pricing calculator
require_once get_template_directory() . '/inc/visit-fee.php';
require_once get_template_directory() . '/inc/pricing-calculator.php';
// Vaccine check (VACCINE-CHECK-SPEC.md): dose ages and gaps from VacAdmin
require_once get_template_directory() . '/inc/vaccine-check.php';

/* ==========================================================================
   1. ENQUEUE STYLES & SCRIPTS
   ========================================================================== */
function vaccination_centre_assets() {

    wp_enqueue_style( 'google-fonts',
        'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Saira:wght@500;600;700;800&family=Ubuntu:wght@400;500;700&display=swap',
        [], null );

    wp_enqueue_style( 'bootstrap',
        'https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css',
        [], '5.3.2' );

    wp_enqueue_style( 'bootstrap-icons',
        'https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css',
        [], '1.11.3' );

    wp_enqueue_style( 'babymedics-main',
        get_template_directory_uri() . '/assets/css/main.css',
        [ 'bootstrap', 'bootstrap-icons', 'google-fonts' ],
        filemtime( get_template_directory() . '/assets/css/main.css' ) );

    wp_enqueue_script( 'bootstrap-js',
        'https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js',
        [], '5.3.2', true );

    if ( file_exists( get_template_directory() . '/assets/js/main.js' ) ) {
        wp_enqueue_script( 'babymedics-main-js',
            get_template_directory_uri() . '/assets/js/main.js',
            [ 'bootstrap-js' ],
            filemtime( get_template_directory() . '/assets/js/main.js' ),
            true );
    }

    // AJAX vars available globally in JS
    wp_localize_script( 'bootstrap-js', 'vaccination_ajax', [
        'ajax_url' => admin_url( 'admin-ajax.php' ),
        'nonce'    => wp_create_nonce( 'vaccination_booking_nonce' ),
    ] );
}
add_action( 'wp_enqueue_scripts', 'vaccination_centre_assets' );


/* ==========================================================================
   2. AJAX: LOAD BOOKING FORM (called from template-booking.php JS)
   ========================================================================== */
function load_booking_form_ajax() {

    check_ajax_referer( 'vaccination_booking_nonce', 'nonce' );

    $category = isset( $_POST['category'] ) ? sanitize_text_field( $_POST['category'] ) : '';

    $form_titles = [
        'child'  => 'Child Vaccine Booking',
        'adult'  => 'Adult Vaccine Booking',
        'flu'    => 'Flu Vaccine Booking',
        'travel' => 'Travel Vaccine Booking',
    ];

    if ( ! array_key_exists( $category, $form_titles ) ) {
        echo '<div class="alert alert-warning">Invalid category.</div>';
        wp_die();
    }

    if ( ! function_exists( 'wpcf7_contact_form' ) ) {
        echo '<div class="alert alert-danger">Contact Form 7 plugin is not active.</div>';
        wp_die();
    }

    // Find form by title
    $query = new WP_Query( [
        'post_type'      => 'wpcf7_contact_form',
        'post_status'    => 'publish',
        'title'          => $form_titles[ $category ],
        'posts_per_page' => 1,
    ] );

    $form_id = null;

    if ( $query->have_posts() ) {
        $form_id = $query->posts[0]->ID;
    } else {
        // Fallback: partial title match
        $all = get_posts( [ 'post_type' => 'wpcf7_contact_form', 'post_status' => 'publish', 'numberposts' => -1 ] );
        foreach ( $all as $f ) {
            if ( stripos( $f->post_title, $form_titles[ $category ] ) !== false ) {
                $form_id = $f->ID;
                break;
            }
        }
    }

    if ( ! $form_id ) {
        // Show available forms to help debug
        $all   = get_posts( [ 'post_type' => 'wpcf7_contact_form', 'post_status' => 'publish', 'numberposts' => -1 ] );
        $list  = implode( ', ', array_map( fn( $f ) => '"' . $f->post_title . '" (ID:' . $f->ID . ')', $all ) );
        echo '<div class="alert alert-warning"><strong>Form not found.</strong><br>Looking for: <em>' . esc_html( $form_titles[ $category ] ) . '</em><br>Available: ' . esc_html( $list ) . '</div>';
        wp_die();
    }

    $cf7 = wpcf7_contact_form( $form_id );
    if ( $cf7 ) {
        echo $cf7->form_html();
    } else {
        echo '<div class="alert alert-danger">Could not load form.</div>';
    }

    wp_die();
}
add_action( 'wp_ajax_load_booking_form',        'load_booking_form_ajax' );
add_action( 'wp_ajax_nopriv_load_booking_form', 'load_booking_form_ajax' );


/* ==========================================================================
   3. AJAX: SITE-WIDE SEARCH (vaccines, diseases, brands, cities, articles)
      Used by both the header search dropdown and the homepage hero search box.
      Response shape: { results: [ { type, title, url, meta: {...} }, ... ] }
   ========================================================================== */
function vaccine_search_ajax() {

    check_ajax_referer( 'vaccination_booking_nonce', 'nonce' );

    global $wpdb;

    $query = isset( $_POST['query'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['query'] ) ) ) : '';
    $qlen  = function_exists( 'mb_strlen' ) ? mb_strlen( $query ) : strlen( $query );
    if ( $qlen < 2 ) {
        wp_send_json_error( [ 'message' => 'Query too short' ] );
        return;
    }

    vaccinepk_record_chip_search( $query );

    $results   = [];
    $seen_urls = [];
    $multi     = null;

    // ---- Alias matches first (brand / generic / abbreviation / EPI name). Fail-safe. ----
    try {
        $match = vaccinepk_alias_match( $query );
        foreach ( vaccinepk_alias_result_items( $query, $match ) as $item ) {
            $results[] = $item;
            $seen_urls[ $item['url'] ] = true;
        }
        if ( $match['multi'] >= 2 ) {
            $multi = [ 'term' => $query, 'count' => (int) $match['multi'] ];
        }
    } catch ( \Throwable $e ) {
        $results = []; $seen_urls = []; $multi = null;
    }

    // Two characters: alias exact matches only (spec §4.4).
    if ( $qlen < 3 ) {
        wp_send_json_success( [ 'results' => $results, 'multi' => $multi ] );
        return;
    }

    $like = esc_sql( $wpdb->esc_like( $query ) );

    // ---- Vaccines (Pods) — match title, disease name, or brand ----
    $vaccines = pods( 'vaccine', [
        'limit'   => 8,
        'where'   => "
            post_title LIKE '%{$like}%' OR
            disease_name.meta_value LIKE '%{$like}%' OR
            vaccine_brand.meta_value LIKE '%{$like}%'
        ",
        'orderby' => 'post_title ASC',
    ] );

    if ( $vaccines->total() > 0 ) {
        while ( $vaccines->fetch() ) {
            $results[] = [
                'type'  => 'vaccine',
                'title' => $vaccines->field( 'post_title' ),
                'url'   => get_permalink( $vaccines->id() ),
                'meta'  => [
                    'disease'      => $vaccines->field( 'disease_name' ),
                    'brand'        => $vaccines->field( 'vaccine_brand' ),
                    'availability' => $vaccines->field( 'availability' ),
                    'price'        => $vaccines->field( 'price' ),
                ],
            ];
        }
    }

    // ---- Diseases ----
    $diseases = get_posts( [
        'post_type'      => 'disease',
        'post_status'    => 'publish',
        's'              => $query,
        'posts_per_page' => 5,
    ] );
    foreach ( $diseases as $d ) {
        $results[] = [
            'type'  => 'disease',
            'title' => $d->post_title,
            'url'   => get_permalink( $d->ID ),
            'meta'  => [],
        ];
    }

    // ---- Vaccine Brands ----
    $brands = get_posts( [
        'post_type'      => 'brand',
        'post_status'    => 'publish',
        's'              => $query,
        'posts_per_page' => 5,
    ] );
    foreach ( $brands as $b ) {
        $results[] = [
            'type'  => 'brand',
            'title' => $b->post_title,
            'url'   => vaccination_centre_brand_link( $b->ID ),
            'meta'  => [
                'disease' => get_post_meta( $b->ID, 'disease', true ),
            ],
        ];
    }

    // ---- Cities ----
    $cities = get_posts( [
        'post_type'      => 'city',
        'post_status'    => 'publish',
        's'              => $query,
        'posts_per_page' => 5,
    ] );
    foreach ( $cities as $c ) {
        $results[] = [
            'type'  => 'city',
            'title' => $c->post_title,
            'url'   => get_permalink( $c->ID ),
            'meta'  => [],
        ];
    }

    // ---- Articles (WP posts / Knowledge Centre) ----
    $articles = get_posts( [
        'post_type'      => 'post',
        'post_status'    => 'publish',
        's'              => $query,
        'posts_per_page' => 5,
    ] );
    foreach ( $articles as $a ) {
        $results[] = [
            'type'  => 'article',
            'title' => $a->post_title,
            'url'   => get_permalink( $a->ID ),
            'meta'  => [],
        ];
    }

    // Drop repeats (an alias hit and the title search can return the same vaccine page).
    $unique = [];
    foreach ( $results as $r ) {
        $u = isset( $r['url'] ) ? (string) $r['url'] : '';
        if ( $u !== '' && isset( $seen_urls[ $u ] ) && empty( $r['meta']['matched'] ) ) continue;
        $seen_urls[ $u ] = true;
        $unique[] = $r;
    }
    $results = $unique;

    if ( ! $results ) {
        vaccinepk_log_search_miss( $query );
    }

    wp_send_json_success( [ 'results' => $results, 'multi' => $multi ] );
}
add_action( 'wp_ajax_vaccine_search',        'vaccine_search_ajax' );
add_action( 'wp_ajax_nopriv_vaccine_search', 'vaccine_search_ajax' );


/* ==========================================================================
   4. HOMEPAGE SEARCH CHIPS — ranked by real search/click volume
      Table: {$wpdb->prefix}chip_search_events (see sql/2026-07-10-chip-search-stats.sql)
      One row per search/click event so ranking can use a genuine rolling 7-day
      window — old spikes age out on their own instead of camping on #1 forever.
      Falls back to the original static list if the table doesn't exist yet,
      so this never breaks the homepage on a site where the migration hasn't run.
   ========================================================================== */

define( 'VACCINEPK_STATIC_CHIPS', [ 'HPV', 'Flu', 'Typhoid', 'MMR', 'Chickenpox', 'Rabies', 'RSV', 'Travel Vaccines', 'Pregnancy', 'Adults' ] );

function vaccinepk_chip_events_table_exists() {
    global $wpdb;
    static $exists = null;
    if ( $exists === null ) {
        $table  = $wpdb->prefix . 'chip_search_events';
        $exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table;
    }
    return $exists;
}

/**
 * Log one search/click event for a chip term. Unrelated free-text searches
 * still call this (see vaccine_search_ajax()) — it's fine for the events table
 * to accumulate any typed term, since ranking only ever reads the top N anyway.
 */
function vaccinepk_record_chip_search( $term ) {
    if ( ! vaccinepk_chip_events_table_exists() ) return;

    global $wpdb;
    $table    = $wpdb->prefix . 'chip_search_events';
    $term     = trim( $term );
    $term_key = strtolower( $term );
    if ( $term_key === '' ) return;

    $wpdb->insert(
        $table,
        [ 'term' => $term, 'term_key' => $term_key, 'searched_at' => current_time( 'mysql' ) ],
        [ '%s', '%s', '%s' ]
    );
}

/**
 * Chip click is a stronger, unambiguous signal than a typed query (no partial-match
 * guessing needed), so it's tracked separately via its own AJAX action.
 */
function vaccinepk_track_chip_click_ajax() {
    check_ajax_referer( 'vaccination_booking_nonce', 'nonce' );
    $term = isset( $_POST['term'] ) ? sanitize_text_field( $_POST['term'] ) : '';
    vaccinepk_record_chip_search( $term );
    wp_send_json_success();
}
add_action( 'wp_ajax_track_chip_click',        'vaccinepk_track_chip_click_ajax' );
add_action( 'wp_ajax_nopriv_track_chip_click', 'vaccinepk_track_chip_click_ajax' );

/**
 * Returns up to $limit chips ranked by rolling 7-day search/click volume, each as:
 * [ 'term' => string, 'rank' => int, 'is_top' => bool, 'trending' => bool ]
 * 'trending' flags any non-#1 term whose 7-day count beats its prior 7-day count
 * (days 8–14 ago) — a real week-over-week rise, not just recent activity.
 */
function vaccinepk_get_ranked_chips( $limit = 7 ) {
    if ( ! vaccinepk_chip_events_table_exists() ) {
        $chips = [];
        foreach ( array_slice( VACCINEPK_STATIC_CHIPS, 0, $limit ) as $i => $term ) {
            $chips[] = [ 'term' => $term, 'rank' => $i + 1, 'is_top' => $i === 0, 'trending' => false ];
        }
        return $chips;
    }

    global $wpdb;
    $table = $wpdb->prefix . 'chip_search_events';

    $current_week = $wpdb->get_results( $wpdb->prepare(
        "SELECT term, term_key, COUNT(*) AS cnt
         FROM {$table}
         WHERE searched_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
         GROUP BY term_key
         ORDER BY cnt DESC, MAX(searched_at) DESC
         LIMIT %d",
        $limit
    ) );

    if ( ! $current_week ) {
        $chips = [];
        foreach ( array_slice( VACCINEPK_STATIC_CHIPS, 0, $limit ) as $i => $term ) {
            $chips[] = [ 'term' => $term, 'rank' => $i + 1, 'is_top' => $i === 0, 'trending' => false ];
        }
        return $chips;
    }

    $term_keys    = wp_list_pluck( $current_week, 'term_key' );
    $placeholders = implode( ', ', array_fill( 0, count( $term_keys ), '%s' ) );
    $prior_week_counts = $wpdb->get_results( $wpdb->prepare(
        "SELECT term_key, COUNT(*) AS cnt
         FROM {$table}
         WHERE searched_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
           AND searched_at <  DATE_SUB(NOW(), INTERVAL 7 DAY)
           AND term_key IN ({$placeholders})
         GROUP BY term_key",
        $term_keys
    ), OBJECT_K );

    $chips = [];
    foreach ( $current_week as $i => $row ) {
        $prior_count = isset( $prior_week_counts[ $row->term_key ] ) ? (int) $prior_week_counts[ $row->term_key ]->cnt : 0;
        $chips[] = [
            'term'     => $row->term,
            'rank'     => $i + 1,
            'is_top'   => $i === 0,
            'trending' => $i > 0 && (int) $row->cnt > $prior_count,
        ];
    }
    return $chips;
}


/* ==========================================================================
   4. CF7 CUSTOM TAG: [dynamic_vaccines category]
      Renders vaccine checkboxes + "Other Vaccine" card dynamically
   ========================================================================== */
// Core renderer shared by the CF7 tag (legacy, now-orphaned forms) and the
// native booking-page forms (functions.php section 15) — both need the exact
// same per-vaccine brand picker, so this is the one place its markup lives.
function vaccinepk_render_vaccine_picker( $category_key, $field_name ) {

    $slug_map = [
        'child'  => 'child-vaccines',
        'adult'  => 'adult-vaccines',
        'flu'    => 'flu-vaccines',
        'travel' => 'travel-vaccines',
    ];
    $tax_slug = $slug_map[ $category_key ] ?? '';
    $vaccines = [];

    if ( $tax_slug ) {
        $term = get_term_by( 'slug', $tax_slug, 'vaccine_category' );
        if ( $term && ! is_wp_error( $term ) ) {
            $wq = new WP_Query( [
                'post_type'      => 'vaccine',
                'post_status'    => 'publish',
                'posts_per_page' => -1,
                'orderby'        => 'title',
                'order'          => 'ASC',
                'tax_query'      => [ [
                    'taxonomy'         => 'vaccine_category',
                    'field'            => 'term_id',
                    'terms'            => $term->term_id,
                    'include_children' => false,
                ] ],
            ] );
            $vaccines = $wq->posts;
        }

        // Fallback: manual filter
        if ( empty( $vaccines ) ) {
            foreach ( get_posts( [ 'post_type' => 'vaccine', 'post_status' => 'publish', 'posts_per_page' => -1 ] ) as $v ) {
                $slugs = wp_get_post_terms( $v->ID, 'vaccine_category', [ 'fields' => 'slugs' ] );
                if ( in_array( $tax_slug, $slugs ) ) $vaccines[] = $v;
            }
        }
    }

    $field_name = esc_attr( $field_name );
    $uid        = 'dv_' . $field_name . '_' . uniqid();

    // ── Resolve available brands per vaccine. Every vaccine in the category
    //    stays visible — one with no *available* brand shows a waiting note
    //    instead of a brand list, rather than disappearing from the form. ──
    $all_brands = get_posts( [ 'post_type' => 'brand', 'post_status' => 'publish', 'posts_per_page' => -1 ] );

    $is_brand_available = function ( $brand_id ) {
        $a = get_post_meta( $brand_id, 'availability', true );
        return $a === '1' || strtolower( (string) $a ) === 'yes' || $a === true;
    };

    $vaccine_brand_map = [];
    foreach ( $vaccines as $vaccine ) {
        $available_brands = [];
        foreach ( $all_brands as $b ) {
            $b_pod   = pods( 'brand', $b->ID );
            $related = $b_pod->field( 'parent_vaccine' );
            if ( ! is_array( $related ) || empty( $related ) ) continue;

            $first      = reset( $related );
            $vaccine_id = is_array( $first ) ? (int) ( $first['ID'] ?? 0 ) : (int) $first;
            if ( $vaccine_id === $vaccine->ID && $is_brand_available( $b->ID ) ) {
                $available_brands[] = $b;
            }
        }
        $vaccine_brand_map[] = [ 'vaccine' => $vaccine, 'brands' => $available_brands ];
    }

    // ── CSS (injected once per page) ──────────────────────────────────────
    static $css_done = false;
    $html = '';
    if ( ! $css_done ) {
        $css_done = true;
        $html .= '<style>
        .dv-group{border:2px solid #e3e3e6;border-radius:12px;padding:14px 16px;margin-bottom:12px;background:#fff}
        .dv-group-name{font-weight:700;color:#1d1d1f;font-size:15px;display:block;margin-bottom:2px}
        .dv-group-age{font-size:11px;color:#515154;background:#e3e3e6;padding:2px 8px;border-radius:20px;display:inline-block;margin-bottom:10px}
        .dv-brand-list{display:flex;flex-direction:column;gap:8px}
        .dv-brand-item{position:relative}
        .dv-brand-item input[type="radio"]{position:absolute;opacity:0;width:0;height:0;pointer-events:none}
        .dv-brand-label{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 14px;
            border:2px solid #e3e3e6;border-radius:10px;cursor:pointer;background:#fafafa;transition:all .2s ease;user-select:none}
        .dv-brand-label:hover{border-color:#006ca8;background:#f5f5f7}
        .dv-brand-item input[type="radio"]:checked+.dv-brand-label{border-color:#1d1d1f;background:#f5f5f7}
        .dv-radio-box{width:18px;height:18px;min-width:18px;border:2px solid #d1d5db;border-radius:50%;background:#fff;
            position:relative;transition:all .2s ease}
        .dv-brand-item input[type="radio"]:checked+.dv-brand-label .dv-radio-box{border-color:#1d1d1f}
        .dv-brand-item input[type="radio"]:checked+.dv-brand-label .dv-radio-box::after{content:"";position:absolute;
            inset:3px;border-radius:50%;background:#1d1d1f}
        .dv-brand-main{display:flex;align-items:center;gap:10px;flex:1;min-width:0}
        .dv-brand-name{font-weight:600;color:#1d1d1f;font-size:14px}
        .dv-brand-mfr{font-size:12px;color:#6e6e73;display:block}
        .dv-brand-price{font-size:13px;font-weight:700;color:#1d1d1f;white-space:nowrap}
        .dv-waiting-note{font-size:12px;color:#515154;background:#f5f5f7;border:1px solid #e3e3e6;
            border-radius:8px;padding:8px 10px;margin:6px 0 0}
        .dv-hint{font-size:12px;color:#6e6e73;margin-bottom:10px;display:block}
        .dv-other-input-wrap{display:none;margin-top:10px}
        .dv-other-input-wrap input[type="text"]{width:100%;padding:12px 15px;border:2px solid #006ca8;
            border-radius:8px;font-size:14px;background:#f5f5f7;box-sizing:border-box;font-family:inherit}
        .dv-item{position:relative}
        .dv-item input[type="checkbox"]{position:absolute;opacity:0;width:0;height:0;pointer-events:none}
        .dv-label{display:flex;align-items:flex-start;gap:12px;padding:14px 16px;border:2px solid #e3e3e6;
            border-radius:12px;cursor:pointer;background:#fff;transition:all .2s ease;user-select:none}
        .dv-item input[type="checkbox"]:checked+.dv-label{border-color:#1d1d1f;background:#f5f5f7}
        .dv-checkbox-box{width:22px;height:22px;min-width:22px;border:2px solid #d1d5db;border-radius:6px;
            background:#fff;display:flex;align-items:center;justify-content:center;margin-top:1px;
            transition:all .2s ease;font-size:13px;color:transparent;font-weight:700}
        .dv-item input[type="checkbox"]:checked+.dv-label .dv-checkbox-box{background:#1d1d1f;border-color:#1d1d1f;color:#fff}
        @keyframes fadeInDown{from{opacity:0;transform:translateY(-8px)}to{opacity:1;transform:translateY(0)}}
        </style>';
    }

    if ( empty( $vaccine_brand_map ) ) {
        $html .= '<span class="wpcf7-form-control-wrap" data-name="' . $field_name . '">';
        $html .= '<p style="color:#515154;font-size:14px;">No vaccines available yet (slug: ' . esc_html( $tax_slug ) . ')</p>';
        $html .= '</span>';
        return $html;
    }

    $html .= '<span class="wpcf7-form-control-wrap" data-name="' . $field_name . '">';
    $html .= '<span class="dv-hint">&#10003; Select a brand for each vaccine you want</span>';

    foreach ( $vaccine_brand_map as $entry ) {
        $vaccine   = $entry['vaccine'];
        $brands    = $entry['brands'];
        $age_range = get_post_meta( $vaccine->ID, '_vaccine_age_range', true );
        $group_uid = esc_attr( $uid . '_v' . $vaccine->ID );

        $html .= '<div class="dv-group">';
        $html .= '<span class="dv-group-name">' . esc_html( $vaccine->post_title ) . '</span>';
        if ( $age_range ) $html .= '<span class="dv-group-age">' . esc_html( $age_range ) . '</span>';

        if ( empty( $brands ) ) {
            $request_id = esc_attr( $group_uid . '_request' );
            $request_value = esc_attr( $vaccine->post_title . ' - Requested (brand TBC)' );

            $html .= '<div class="dv-item">';
            $html .= '<input type="checkbox" name="' . $field_name . '[]" id="' . $request_id . '" value="' . $request_value . '">';
            $html .= '<label class="dv-label" for="' . $request_id . '">';
            $html .= '<span class="dv-checkbox-box">&#10003;</span>';
            $html .= '<span class="dv-info"><span class="dv-vaccine-name">Request this vaccine</span>';
            $html .= '<p class="dv-waiting-note">We\'ll get back to you soon with an update on brand availability and price for this vaccine.</p>';
            $html .= '</span></label></div>';

            $html .= '</div>'; // end dv-group
            continue;
        }

        $html .= '<div class="dv-brand-list">';

        // The radios are UI-only (name is NOT the CF7 field, so CF7 never sees
        // per-vaccine dynamic field names); JS mirrors the checked radio's
        // value into one shared hidden checkbox already inside {field}[].
        $hidden_id = esc_attr( $group_uid . '_hidden' );
        $html .= '<input type="checkbox" class="dv-hidden-choice" name="' . $field_name . '[]" id="' . $hidden_id . '" value="" style="display:none;">';

        foreach ( $brands as $brand ) {
            $b_price      = get_post_meta( $brand->ID, 'price', true );
            $b_mfr        = get_post_meta( $brand->ID, 'manufacturer_name', true );
            $b_id         = esc_attr( $group_uid . '_' . $brand->ID );
            $b_value      = esc_attr( $vaccine->post_title . ' - ' . $brand->post_title );

            $html .= '<div class="dv-brand-item">';
            $html .= '<input type="radio" class="dv-brand-radio" name="' . $group_uid . '" id="' . $b_id . '" data-hidden="' . $hidden_id . '" value="' . $b_value . '">';
            $html .= '<label class="dv-brand-label" for="' . $b_id . '">';
            $html .= '<span class="dv-brand-main"><span class="dv-radio-box"></span><span>';
            $html .= '<span class="dv-brand-name">' . esc_html( $brand->post_title ) . '</span>';
            if ( $b_mfr ) $html .= '<span class="dv-brand-mfr">' . esc_html( $b_mfr ) . '</span>';
            $html .= '</span></span>';
            if ( $b_price ) $html .= '<span class="dv-brand-price">PKR ' . number_format( (float) $b_price ) . '</span>';
            $html .= '</label></div>';
        }

        $html .= '</div>'; // end dv-brand-list
        $html .= '</div>'; // end dv-group
    }

    // ── Other Vaccine card ─────────────────────────────────────────────────
    $other_cb_id   = esc_attr( $uid . '_other' );
    $other_wrap_id = esc_attr( $uid . '_other_wrap' );

    $html .= '<div class="dv-other-wrap" style="margin-top:10px;">';
    $html .= '<div class="dv-item">';
    $html .= '<input type="checkbox" name="' . $field_name . '[]" id="' . $other_cb_id . '" value="Other" class="dv-other-trigger" data-target="' . $other_wrap_id . '">';
    $html .= '<label class="dv-label" for="' . $other_cb_id . '" style="border-style:dashed;border-color:#6e6e73;background:#fafafa;">';
    $html .= '<span class="dv-checkbox-box" style="border-color:#6e6e73;">&#10003;</span>';
    $html .= '<span class="dv-info"><span class="dv-vaccine-name" style="color:#515154;">&#43; Other Vaccine</span>';
    $html .= '<span style="font-size:12px;color:#6e6e73;display:block;">Not in the list? Specify here</span></span>';
    $html .= '</label></div>';

    $html .= '<div id="' . $other_wrap_id . '" class="dv-other-input-wrap">';
    $html .= '<input type="text" name="' . $field_name . '_other_text" placeholder="e.g. Rabies, Yellow Fever, Meningitis...">';
    $html .= '<p style="font-size:12px;color:#515154;margin-top:5px;">&#9432; Write the vaccine name — we will confirm availability</p>';
    $html .= '</div>';
    $html .= '</div>'; // end dv-other-wrap

    $html .= '</span>'; // end wpcf7-form-control-wrap
    return $html;
}

// Thin CF7 tag wrapper: kept only because the original three CF7 forms
// (posts 30/31/33) still reference [dynamic_vaccines ...] and are left in
// place, unlinked, rather than deleted. The live booking pages now call
// vaccinepk_render_vaccine_picker() directly — see section 15.
function vaccination_centre_cf7_dynamic_vaccines( $tag ) {
    $category_key = '';
    $name         = sanitize_key( $tag->name );

    foreach ( [ 'adult', 'child', 'flu', 'travel' ] as $key ) {
        if ( $name === $key || strpos( $name, $key ) !== false ) {
            $category_key = $key; break;
        }
    }
    if ( empty( $category_key ) ) {
        foreach ( array_merge( (array) $tag->options, (array) $tag->values ) as $v ) {
            if ( in_array( sanitize_key( $v ), [ 'adult', 'child', 'flu', 'travel' ] ) ) {
                $category_key = sanitize_key( $v ); break;
            }
        }
    }

    return vaccinepk_render_vaccine_picker( $category_key, $tag->name );
}

add_action( 'wpcf7_init', function () {
    if ( function_exists( 'wpcf7_add_form_tag' ) ) {
        wpcf7_add_form_tag(
            [ 'dynamic_vaccines', 'dynamic_vaccines*' ],
            'vaccination_centre_cf7_dynamic_vaccines',
            [ 'name-attr' => true ]
        );
    }
} );

// Small shared field-group renderers for the native child/adult/travel
// booking forms (template-vaccination-booking.php) — the same field
// shapes (location toggle, yes/no radio) repeat across
// all three category templates, so they're built once here.
// The .wpcf7-list-item wrapper below isn't decorative — it's what the
// existing "Home Service -> reveal address textarea" script (functions.php
// section 6, vaccinationInitForms()) keys off of via radio.closest('.wpcf7-list-item')
// to find each option's label text. Without it, that already-working
// site-wide script silently never fires for these radios.
function vaccinepk_render_location_radio() {
    return '<span class="wpcf7-form-control-wrap" data-name="location">'
        . '<span class="wpcf7-list-item"><label style="display:inline-flex;align-items:center;gap:6px;font-weight:normal;margin-right:20px;">'
        . '<input type="radio" name="location" value="Clinic Visit" checked required> Clinic Visit</label></span>'
        . '<span class="wpcf7-list-item"><label style="display:inline-flex;align-items:center;gap:6px;font-weight:normal;">'
        . '<input type="radio" name="location" value="Home Service"> Home Service</label></span>'
        . '</span>';
}

function vaccinepk_render_yes_no_radio( $field_name, $no_label, $yes_label ) {
    $field_name = esc_attr( $field_name );
    return '<span class="wpcf7-form-control-wrap" data-name="' . $field_name . '">'
        . '<label style="display:inline-flex;align-items:center;gap:6px;font-weight:normal;margin-right:20px;">'
        . '<input type="radio" name="' . $field_name . '" value="' . esc_attr( $no_label ) . '" checked> ' . esc_html( $no_label ) . '</label>'
        . '<label style="display:inline-flex;align-items:center;gap:6px;font-weight:normal;">'
        . '<input type="radio" name="' . $field_name . '" value="' . esc_attr( $yes_label ) . '"> ' . esc_html( $yes_label ) . '</label>'
        . '</span>';
}

/* ==========================================================================
   6. FRONTEND JS: Conditional fields (Home address + Other vaccine toggle)
      Runs after AJAX form injection via MutationObserver
   ========================================================================== */
add_action( 'wp_footer', function () { ?>
<style>
/* Home address conditional wrap */
.home-address-wrap{display:none;margin-top:14px;animation:fadeInDown .3s ease}
.home-address-wrap.visible{display:block}
.home-address-wrap label{display:block;font-weight:600;color:#1d1d1f;margin-bottom:8px}
.home-address-wrap .address-box{width:100%;padding:12px 15px;border:2px solid #006ca8;border-radius:8px;
    font-size:15px;font-family:inherit;resize:vertical;background:#f5f5f7;transition:all .3s;box-sizing:border-box}
.home-address-wrap .address-box:focus{outline:none;box-shadow:0 0 0 3px rgba(16,127,160,.15)}
.home-address-hint{font-size:12px;color:#515154;margin-top:5px}
/* File upload */
.wpcf7 input[type="file"]{width:100%;padding:10px 14px;border:2px dashed #d1d5db;border-radius:8px;
    background:#fafafa;cursor:pointer;font-size:14px;transition:all .3s;box-sizing:border-box}
.wpcf7 input[type="file"]:hover{border-color:#006ca8;background:#f5f5f7}
</style>

<script>
function vaccinationInitForms() {

    /* ── 1. Home Service → show address textarea ── */
    document.querySelectorAll('input[type="radio"]').forEach(function(radio) {
        if (radio.dataset.hsInit) return;
        radio.dataset.hsInit = '1';

        var listItem = radio.closest('.wpcf7-list-item');
        if (!listItem || listItem.textContent.indexOf('Home Service') === -1) return;

        var form      = radio.closest('#form-container, .wpcf7-form, form');
        var addrWrap  = form && form.querySelector('.home-address-wrap');
        if (!form || !addrWrap) return;

        var radioName = radio.name;
        form.querySelectorAll('input[name="' + radioName + '"]').forEach(function(r) {
            if (r.dataset.hsGroupInit) return;
            r.dataset.hsGroupInit = '1';
            r.addEventListener('change', function() {
                var checked = form.querySelector('input[name="' + radioName + '"]:checked');
                var label   = checked && checked.closest('.wpcf7-list-item');
                var isHome  = label && label.textContent.indexOf('Home Service') !== -1;
                var ta      = addrWrap.querySelector('textarea');
                if (isHome) {
                    addrWrap.style.display = 'block';
                    addrWrap.classList.add('visible');
                    if (ta) ta.setAttribute('required','required');
                } else {
                    addrWrap.style.display = 'none';
                    addrWrap.classList.remove('visible');
                    if (ta) { ta.removeAttribute('required'); ta.value = ''; }
                }
            });
        });
    });

    /* ── 1b. Brand radio groups → mirror choice into hidden CF7 checkbox ── */
    document.querySelectorAll('.dv-brand-radio').forEach(function(r) {
        if (r.dataset.brandInit) return;
        r.dataset.brandInit = '1';

        r.addEventListener('change', function() {
            var hidden = document.getElementById(r.getAttribute('data-hidden'));
            if (!hidden) return;
            hidden.value   = r.value;
            hidden.checked = !! r.value;
        });
    });

    /* ── 2. Other Vaccine checkbox → show text input ── */
    document.querySelectorAll('.dv-other-trigger').forEach(function(cb) {
        if (cb.dataset.otherInit) return;
        cb.dataset.otherInit = '1';

        var targetId = cb.getAttribute('data-target');
        var wrap     = targetId ? document.getElementById(targetId) : null;
        if (!wrap) return;

        cb.addEventListener('change', function() {
            var inp = wrap.querySelector('input[type="text"]');
            if (cb.checked) {
                wrap.style.display = 'block';
                wrap.style.animation = 'fadeInDown .3s ease';
                if (inp) inp.focus();
            } else {
                wrap.style.display = 'none';
                if (inp) inp.value = '';
            }
        });
    });
}

document.addEventListener('DOMContentLoaded', function() {

    // Watch form-container for AJAX-injected forms
    var fc = document.getElementById('form-container');
    if (fc) {
        new MutationObserver(function() {
            setTimeout(vaccinationInitForms, 350);
        }).observe(fc, { childList: true, subtree: true });
    }

    // Bootstrap modal shown event
    document.addEventListener('shown.bs.modal', function() {
        setTimeout(vaccinationInitForms, 400);
    });

    vaccinationInitForms();
});
</script>
<?php } );


/* ==========================================================================
   7. REGISTER VACCINES CUSTOM POST TYPE
   ========================================================================== */
function vaccination_centre_register_vaccines() {
    register_post_type( 'vaccine', [
        'label'    => __( 'Vaccines', 'vaccination-centre' ),
        'labels'   => [
            'name'          => _x( 'Vaccines', 'Post Type General Name', 'vaccination-centre' ),
            'singular_name' => _x( 'Vaccine', 'Post Type Singular Name', 'vaccination-centre' ),
            'menu_name'     => __( 'Vaccines', 'vaccination-centre' ),
            'add_new_item'  => __( 'Add New Vaccine', 'vaccination-centre' ),
            'edit_item'     => __( 'Edit Vaccine', 'vaccination-centre' ),
            'not_found'     => __( 'No vaccines found.', 'vaccination-centre' ),
        ],
        'supports'            => [ 'title', 'editor', 'thumbnail', 'custom-fields' ],
        'public'              => true,
        'show_ui'             => true,
        'show_in_menu'        => true,
        'menu_position'       => 5,
        'menu_icon'           => 'dashicons-heart',
        'has_archive'         => true,
        'publicly_queryable'  => true,
        'capability_type'     => 'post',
        'show_in_rest'        => true,
    ] );
}
add_action( 'init', 'vaccination_centre_register_vaccines' );


/* ==========================================================================
   8. REGISTER VACCINE CATEGORIES TAXONOMY
   ========================================================================== */
function vaccination_centre_register_vaccine_categories() {
    register_taxonomy( 'vaccine_category', [ 'vaccine' ], [
        'hierarchical'      => true,
        'labels'            => [
            'name'          => _x( 'Vaccine Categories', 'taxonomy general name', 'vaccination-centre' ),
            'singular_name' => _x( 'Vaccine Category', 'taxonomy singular name', 'vaccination-centre' ),
            'menu_name'     => __( 'Categories', 'vaccination-centre' ),
        ],
        'show_ui'           => true,
        'show_admin_column' => true,
        'query_var'         => true,
        'rewrite'           => [ 'slug' => 'vaccine-category' ],
        'show_in_rest'      => true,
    ] );
}
add_action( 'init', 'vaccination_centre_register_vaccine_categories' );


/* ==========================================================================
   9. VACCINE META BOXES (Price, Age Range, Doses, Interval)
   ========================================================================== */
add_action( 'add_meta_boxes', function () {
    add_meta_box( 'vaccine_details', __( 'Vaccine Details', 'vaccination-centre' ),
        'vaccination_centre_vaccine_details_callback', 'vaccine', 'normal', 'high' );
} );

function vaccination_centre_vaccine_details_callback( $post ) {
    wp_nonce_field( 'vaccine_details_nonce', 'vaccine_details_nonce_field' );
    $price     = get_post_meta( $post->ID, '_vaccine_price', true );
    $age_range = get_post_meta( $post->ID, '_vaccine_age_range', true );
    $doses     = get_post_meta( $post->ID, '_vaccine_doses', true );
    $interval  = get_post_meta( $post->ID, '_vaccine_interval', true );
    ?>
    <table class="form-table">
        <tr>
            <th><label for="vaccine_price"><?php _e( 'Price (PKR)', 'vaccination-centre' ); ?></label></th>
            <td>
                <input type="text" id="vaccine_price" name="vaccine_price" value="<?php echo esc_attr( $price ); ?>" class="regular-text">
                <p class="description"><?php _e( 'Enter vaccine price in Pakistani Rupees', 'vaccination-centre' ); ?></p>
            </td>
        </tr>
        <tr>
            <th><label for="vaccine_age_range"><?php _e( 'Age Range', 'vaccination-centre' ); ?></label></th>
            <td>
                <input type="text" id="vaccine_age_range" name="vaccine_age_range" value="<?php echo esc_attr( $age_range ); ?>" class="regular-text">
                <p class="description"><?php _e( 'e.g., Birth to 2 years, 18+ years, All ages', 'vaccination-centre' ); ?></p>
            </td>
        </tr>
        <tr>
            <th><label for="vaccine_doses"><?php _e( 'Number of Doses', 'vaccination-centre' ); ?></label></th>
            <td>
                <input type="number" id="vaccine_doses" name="vaccine_doses" value="<?php echo esc_attr( $doses ); ?>" min="1" max="10" class="small-text">
            </td>
        </tr>
        <tr>
            <th><label for="vaccine_interval"><?php _e( 'Dose Interval', 'vaccination-centre' ); ?></label></th>
            <td>
                <input type="text" id="vaccine_interval" name="vaccine_interval" value="<?php echo esc_attr( $interval ); ?>" class="regular-text">
                <p class="description"><?php _e( 'e.g., 4-6 weeks, Annual, Single dose', 'vaccination-centre' ); ?></p>
            </td>
        </tr>
    </table>
    <?php
}

add_action( 'save_post_vaccine', function ( $post_id ) {
    if ( ! isset( $_POST['vaccine_details_nonce_field'] ) ||
         ! wp_verify_nonce( $_POST['vaccine_details_nonce_field'], 'vaccine_details_nonce' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;

    $fields = [ 'vaccine_price' => '_vaccine_price', 'vaccine_age_range' => '_vaccine_age_range',
                'vaccine_interval' => '_vaccine_interval' ];
    foreach ( $fields as $post_key => $meta_key ) {
        if ( isset( $_POST[ $post_key ] ) )
            update_post_meta( $post_id, $meta_key, sanitize_text_field( $_POST[ $post_key ] ) );
    }
    if ( isset( $_POST['vaccine_doses'] ) )
        update_post_meta( $post_id, '_vaccine_doses', absint( $_POST['vaccine_doses'] ) );
} );


/* ==========================================================================
   8a. POST BYLINE (free-text author display name, independent of WP user)
   ========================================================================== */
add_action( 'add_meta_boxes', function () {
    add_meta_box( 'post_byline', __( 'Byline', 'vaccination-centre' ),
        'vaccination_centre_byline_callback', 'post', 'side', 'default' );
} );

function vaccination_centre_byline_callback( $post ) {
    wp_nonce_field( 'post_byline_nonce', 'post_byline_nonce_field' );
    $byline = get_post_meta( $post->ID, '_byline_name', true );
    ?>
    <label for="byline_name"><?php _e( 'Author Name', 'vaccination-centre' ); ?></label>
    <input type="text" id="byline_name" name="byline_name" value="<?php echo esc_attr( $byline ); ?>" class="widefat" placeholder="<?php esc_attr_e( 'e.g. Dr. Salman Bajwa', 'vaccination-centre' ); ?>">
    <p class="description"><?php _e( 'Optional. Overrides the WordPress user name shown on the front end.', 'vaccination-centre' ); ?></p>
    <?php
}

add_action( 'save_post_post', function ( $post_id ) {
    if ( ! isset( $_POST['post_byline_nonce_field'] ) ||
         ! wp_verify_nonce( $_POST['post_byline_nonce_field'], 'post_byline_nonce' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;

    if ( isset( $_POST['byline_name'] ) )
        update_post_meta( $post_id, '_byline_name', sanitize_text_field( $_POST['byline_name'] ) );
} );

function vaccination_centre_byline( $post_id = null ) {
    $post_id = $post_id ?: get_the_ID();
    $byline  = get_post_meta( $post_id, '_byline_name', true );
    return $byline ? $byline : get_the_author_meta( 'display_name', get_post_field( 'post_author', $post_id ) );
}


/* ==========================================================================
   9a. DISEASE POST TYPE — now registered via Pods (wp-admin > Pods Admin),
   not here. Pods owns registration, fields, and admin UI directly in the
   database, so there's no theme-deploy step between an edit and it going
   live. The vaccine-search code above (~line 164) and single-disease.php
   still work unmodified — WordPress treats a Pods-registered post type the
   same as a code-registered one for get_posts()/get_permalink()/etc.
   ========================================================================== */


/* ==========================================================================
   9b. REGISTER CITY CUSTOM POST TYPE
   ========================================================================== */
function vaccination_centre_register_city() {
    register_post_type( 'city', [
        'label'    => __( 'Cities', 'vaccination-centre' ),
        'labels'   => [
            'name'          => _x( 'Cities', 'Post Type General Name', 'vaccination-centre' ),
            'singular_name' => _x( 'City', 'Post Type Singular Name', 'vaccination-centre' ),
            'menu_name'     => __( 'Cities', 'vaccination-centre' ),
            'add_new_item'  => __( 'Add New City', 'vaccination-centre' ),
            'edit_item'     => __( 'Edit City', 'vaccination-centre' ),
            'not_found'     => __( 'No cities found.', 'vaccination-centre' ),
        ],
        'supports'            => [ 'title', 'editor', 'thumbnail', 'excerpt' ],
        'public'              => true,
        'show_ui'             => true,
        'show_in_menu'        => true,
        'menu_position'       => 7,
        'menu_icon'           => 'dashicons-location',
        'has_archive'         => true,
        'publicly_queryable'  => true,
        'capability_type'     => 'post',
        'show_in_rest'        => true,
        'rewrite'             => [ 'slug' => 'cities' ],
    ] );
}
add_action( 'init', 'vaccination_centre_register_city' );

add_action( 'add_meta_boxes', function () {
    add_meta_box( 'city_details', __( 'City Details', 'vaccination-centre' ),
        'vaccination_centre_city_details_callback', 'city', 'normal', 'high' );
} );

function vaccination_centre_city_details_callback( $post ) {
    wp_nonce_field( 'city_details_nonce', 'city_details_nonce_field' );
    $areas         = get_post_meta( $post->ID, 'city_areas_covered', true );
    $response_time = get_post_meta( $post->ID, 'city_response_time', true );
    $address       = get_post_meta( $post->ID, 'city_clinic_address', true );
    $staff_email   = get_post_meta( $post->ID, 'city_staff_email', true );
    ?>
    <table class="form-table">
        <tr>
            <th><label for="city_areas_covered"><?php _e( 'Areas Covered', 'vaccination-centre' ); ?></label></th>
            <td>
                <textarea id="city_areas_covered" name="city_areas_covered" rows="3" class="large-text"><?php echo esc_textarea( $areas ); ?></textarea>
                <p class="description"><?php _e( 'Comma-separated list, e.g. DHA, Gulberg, Model Town', 'vaccination-centre' ); ?></p>
            </td>
        </tr>
        <tr>
            <th><label for="city_response_time"><?php _e( 'Response Time', 'vaccination-centre' ); ?></label></th>
            <td><input type="text" id="city_response_time" name="city_response_time" value="<?php echo esc_attr( $response_time ); ?>" class="regular-text" placeholder="e.g. Same day"></td>
        </tr>
        <tr>
            <th><label for="city_clinic_address"><?php _e( 'Clinic Address (optional)', 'vaccination-centre' ); ?></label></th>
            <td><input type="text" id="city_clinic_address" name="city_clinic_address" value="<?php echo esc_attr( $address ); ?>" class="regular-text"></td>
        </tr>
        <tr>
            <th><label for="city_staff_email"><?php _e( 'Staff / PA Email', 'vaccination-centre' ); ?></label></th>
            <td>
                <input type="email" id="city_staff_email" name="city_staff_email" value="<?php echo esc_attr( $staff_email ); ?>" class="regular-text" placeholder="staff@example.com">
                <p class="description"><?php _e( 'This person is CC\'d on every booking notification for this city. Leave blank to skip.', 'vaccination-centre' ); ?></p>
            </td>
        </tr>
    </table>
    <?php
}

add_action( 'save_post_city', function ( $post_id ) {
    if ( ! isset( $_POST['city_details_nonce_field'] ) ||
         ! wp_verify_nonce( $_POST['city_details_nonce_field'], 'city_details_nonce' ) ) return;
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
    if ( ! current_user_can( 'edit_post', $post_id ) ) return;

    if ( isset( $_POST['city_areas_covered'] ) )
        update_post_meta( $post_id, 'city_areas_covered', sanitize_textarea_field( $_POST['city_areas_covered'] ) );
    if ( isset( $_POST['city_response_time'] ) )
        update_post_meta( $post_id, 'city_response_time', sanitize_text_field( $_POST['city_response_time'] ) );
    if ( isset( $_POST['city_clinic_address'] ) )
        update_post_meta( $post_id, 'city_clinic_address', sanitize_text_field( $_POST['city_clinic_address'] ) );
    if ( isset( $_POST['city_staff_email'] ) )
        update_post_meta( $post_id, 'city_staff_email', sanitize_email( $_POST['city_staff_email'] ) );
} );


/* ==========================================================================
   9c. PAKISTAN VACCINATION SCHEDULE — static stage data
       9 fixed EPI stages; not a CPT since this content rarely changes.
       Each vaccine name is matched against the `vaccine` CPT by title
       (see vaccination_centre_find_vaccine_url()) so links point to a
       real single-vaccine page when one exists.
       Only home.php's schedule strip reads this: the labels, and the #slugs
       that open the matching age on the schedule page (9d below).
   ========================================================================== */
function vaccination_centre_schedule_stages() {
    return [
        [ 'slug' => 'birth',     'label' => 'Birth',     'vaccines' => [ 'BCG', 'Hepatitis B', 'OPV' ] ],
        [ 'slug' => '6-weeks',   'label' => '6 Weeks',   'vaccines' => [ 'Pentavalent', 'OPV', 'PCV', 'Rotavirus' ] ],
        [ 'slug' => '10-weeks',  'label' => '10 Weeks',  'vaccines' => [ 'Pentavalent', 'OPV', 'PCV', 'Rotavirus' ] ],
        [ 'slug' => '14-weeks',  'label' => '14 Weeks',  'vaccines' => [ 'Pentavalent', 'OPV', 'IPV', 'PCV', 'Rotavirus' ] ],
        [ 'slug' => '6-months',  'label' => '6 Months',  'vaccines' => [ 'Flu' ] ],
        [ 'slug' => '9-months',  'label' => '9 Months',  'vaccines' => [ 'Measles' ] ],
        [ 'slug' => '12-months', 'label' => '12 Months', 'vaccines' => [ 'MMR', 'PCV Booster' ] ],
        [ 'slug' => '15-months', 'label' => '15 Months', 'vaccines' => [ 'Chickenpox' ] ],
        [ 'slug' => '18-months', 'label' => '18 Months', 'vaccines' => [ 'DPT Booster', 'OPV Booster' ] ],
    ];
}


/* ==========================================================================
   9d. VACCINATION SCHEDULE PAGE — free EPI ages and our clinic's ages
       Used by templates/template-schedule.php.
       - 'clinic': the ages shown on the vaccine pages. Change both together.
       - 'epi': the official chart, https://www.epi.gov.pk/immunization-schedule/
       Row: name, diseases, vaccine page slug ('' = no page), label, note.
       Label: an age = EPI gives the same protection free at that age,
       '' = not in EPI, any other text is printed as it is.
       The homepage strip links to the clinic #slugs: keep those in
       vaccination_centre_schedule_stages() present here.
   ========================================================================== */
function vaccinepk_immunization_schedule_data() {
    $six  = 'Diphtheria, tetanus, whooping cough, polio, Hib, hepatitis B';
    $five = 'Diphtheria, tetanus, whooping cough, Hib, hepatitis B';
    $v = function ( $name, $disease, $slug = '', $label = '', $note = '' ) {
        return [ 'name' => $name, 'disease' => $disease, 'slug' => $slug, 'label' => $label, 'note' => $note ];
    };

    return [
        'clinic' => [
            [ 'slug' => 'birth', 'label' => 'Birth', 'vaccines' => [
                $v( 'BCG', 'Tuberculosis', 'bcg', 'at birth' ),
                $v( 'Polio drops (OPV)', 'Polio', 'opv-ipv', 'at birth' ),
                $v( 'Hepatitis B', 'Hepatitis B', 'hepatitis-b', 'at birth' ),
            ] ],
            [ 'slug' => '6-weeks', 'label' => '6 weeks', 'vaccines' => [
                $v( '6-in-1, dose 1', $six, 'dtapipvhibhb', 'at 6 weeks', 'EPI gives the 5-in-1, and polio separately.' ),
                $v( 'Rotavirus, dose 1', 'Severe diarrhoea', 'rotavirus', 'at 6 weeks' ),
            ] ],
            [ 'slug' => '10-weeks', 'label' => '10 weeks', 'vaccines' => [
                $v( 'Pneumococcal, dose 1', 'Pneumonia, meningitis', 'pneumococcal', 'at 6 weeks' ),
                $v( 'Rotavirus, dose 2', 'Severe diarrhoea', 'rotavirus', 'at 10 weeks' ),
            ] ],
            [ 'slug' => '14-weeks', 'label' => '14 weeks', 'vaccines' => [
                $v( '6-in-1, dose 2', $six, 'dtapipvhibhb', 'at 10 weeks' ),
                $v( 'Pneumococcal, dose 2', 'Pneumonia, meningitis', 'pneumococcal', 'at 10 weeks' ),
            ] ],
            [ 'slug' => '18-weeks', 'label' => '18 weeks', 'vaccines' => [
                $v( '6-in-1, dose 3', $six, 'dtapipvhibhb', 'at 14 weeks' ),
                $v( 'Pneumococcal, dose 3', 'Pneumonia, meningitis', 'pneumococcal', 'at 14 weeks' ),
            ] ],
            [ 'slug' => '6-months', 'label' => '6 months', 'vaccines' => [
                $v( 'Flu, then every year', 'Influenza', 'flu-vaccine' ),
            ] ],
            [ 'slug' => '9-months', 'label' => '9 months', 'vaccines' => [
                $v( 'MR', 'Measles, rubella', '', 'at 9 months' ),
                $v( 'Typhoid', 'Typhoid', 'typhoid-tcv', 'at 9 months' ),
                $v( 'Meningitis ACWY, dose 1', 'Meningococcal disease', 'men-acyw135' ),
            ] ],
            [ 'slug' => '12-months', 'label' => '1 year', 'vaccines' => [
                $v( 'Chickenpox, dose 1', 'Chickenpox', 'chicken-pox-vaccine' ),
                $v( 'Meningitis ACWY, dose 2', 'Meningococcal disease', 'men-acyw135' ),
                $v( 'Cholera, dose 1', 'Cholera', 'cholera' ),
            ] ],
            [ 'slug' => '13-months', 'label' => '13 months', 'vaccines' => [
                $v( 'Pneumococcal booster', 'Pneumonia, meningitis', 'pneumococcal' ),
                $v( 'Hepatitis A, dose 1', 'Hepatitis A', 'hepatitis-a' ),
                $v( 'Cholera, dose 2', 'Cholera', 'cholera' ),
            ] ],
            [ 'slug' => '15-months', 'label' => '15 months', 'vaccines' => [
                $v( 'MMR, dose 1', 'Measles, mumps, rubella', 'mmr', '', 'EPI gives MR at 15 months. It does not cover mumps.' ),
            ] ],
            [ 'slug' => '18-months', 'label' => '18 months', 'vaccines' => [
                $v( '6-in-1 booster', $six, 'dtapipvhibhb' ),
            ] ],
            [ 'slug' => '19-months', 'label' => '19 months', 'vaccines' => [
                $v( 'Hepatitis A, dose 2', 'Hepatitis A', 'hepatitis-a' ),
            ] ],
            [ 'slug' => '3-years', 'label' => '3 years', 'vaccines' => [
                $v( 'MMR, dose 2', 'Measles, mumps, rubella', 'mmr' ),
                $v( 'Chickenpox, dose 2', 'Chickenpox', 'chicken-pox-vaccine' ),
            ] ],
            [ 'slug' => '5-years', 'label' => '5 years', 'vaccines' => [
                $v( 'DTaP booster', 'Diphtheria, tetanus, whooping cough' ),
            ] ],
            [ 'slug' => '9-years', 'label' => '9 years', 'vaccines' => [
                $v( 'HPV', 'Cervical and other cancers', 'hpv', 'EPI: free for girls in some provinces' ),
            ] ],
            [ 'slug' => '10-years', 'label' => '10 years', 'vaccines' => [
                $v( 'Tdap booster', 'Tetanus, diphtheria, whooping cough', 'tdap', '', '5 years after the DTaP booster.' ),
            ] ],
        ],
        'epi' => [
            [ 'slug' => 'epi-birth', 'label' => 'Birth', 'vaccines' => [
                $v( 'BCG', 'Tuberculosis', 'bcg' ),
                $v( 'Polio drops (OPV)', 'Polio', 'opv-ipv' ),
                $v( 'Hepatitis B', 'Hepatitis B', 'hepatitis-b' ),
            ] ],
            [ 'slug' => 'epi-6-weeks', 'label' => '6 weeks', 'vaccines' => [
                $v( '5-in-1, dose 1', $five, 'dtwphibhb-vaccine' ),
                $v( 'Polio drops (OPV)', 'Polio', 'opv-ipv' ),
                $v( 'Pneumococcal, dose 1', 'Pneumonia, meningitis', 'pneumococcal' ),
                $v( 'Rotavirus, dose 1', 'Severe diarrhoea', 'rotavirus' ),
            ] ],
            [ 'slug' => 'epi-10-weeks', 'label' => '10 weeks', 'vaccines' => [
                $v( '5-in-1, dose 2', $five, 'dtwphibhb-vaccine' ),
                $v( 'Polio drops (OPV)', 'Polio', 'opv-ipv' ),
                $v( 'Pneumococcal, dose 2', 'Pneumonia, meningitis', 'pneumococcal' ),
                $v( 'Rotavirus, dose 2', 'Severe diarrhoea', 'rotavirus' ),
            ] ],
            [ 'slug' => 'epi-14-weeks', 'label' => '14 weeks', 'vaccines' => [
                $v( '5-in-1, dose 3', $five, 'dtwphibhb-vaccine' ),
                $v( 'Polio drops (OPV)', 'Polio', 'opv-ipv' ),
                $v( 'Polio injection (IPV), dose 1', 'Polio', 'ipv-inactivated-polio-vaccine' ),
                $v( 'Pneumococcal, dose 3', 'Pneumonia, meningitis', 'pneumococcal' ),
            ] ],
            [ 'slug' => 'epi-9-months', 'label' => '9 months', 'vaccines' => [
                $v( 'MR, dose 1', 'Measles, rubella' ),
                $v( 'Typhoid', 'Typhoid', 'typhoid-tcv' ),
                $v( 'Polio injection (IPV), dose 2', 'Polio', 'ipv-inactivated-polio-vaccine' ),
            ] ],
            [ 'slug' => 'epi-15-months', 'label' => '15 months', 'vaccines' => [
                $v( 'MR, dose 2', 'Measles, rubella' ),
            ] ],
            [ 'slug' => 'epi-9-years', 'label' => '9 years, girls', 'vaccines' => [
                $v( 'HPV', 'Cervical cancer', 'hpv', '', 'In provinces that have added it. Ask your EPI centre.' ),
            ] ],
        ],
    ];
}

// Resolve a vaccine name (from the schedule array or any static list) to a
// real single-vaccine URL if a matching `vaccine` post exists, else null.
function vaccination_centre_find_vaccine_url( $vaccine_name ) {
    static $cache = [];
    if ( isset( $cache[ $vaccine_name ] ) ) return $cache[ $vaccine_name ];

    $posts = get_posts( [
        'post_type'      => 'vaccine',
        'post_status'    => 'publish',
        'title'          => $vaccine_name,
        'posts_per_page' => 1,
    ] );

    $cache[ $vaccine_name ] = $posts ? get_permalink( $posts[0]->ID ) : null;
    return $cache[ $vaccine_name ];
}

// A `brand` post has no single-page template of its own, so any link to one
// should instead point at its parent vaccine's page (where all of that
// vaccine's brands are listed), falling back to the pricing page for brands
// that aren't linked to a vaccine yet.
function vaccination_centre_brand_link( $brand_id ) {
    $brand_pod = pods( 'brand', $brand_id );
    $related   = $brand_pod->field( 'parent_vaccine' );

    if ( is_array( $related ) && ! empty( $related ) ) {
        $first      = reset( $related );
        $vaccine_id = is_array( $first ) ? (int) ( $first['ID'] ?? 0 ) : (int) $first;
        if ( $vaccine_id ) {
            $url = get_permalink( $vaccine_id );
            if ( $url ) return $url;
        }
    }

    return site_url( '/pricing' );
}


/* ==========================================================================
   10. THEME SETUP
   ========================================================================== */
add_action( 'after_setup_theme', function () {
    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'html5', [ 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption' ] );
    add_theme_support( 'custom-logo', [ 'height' => 100, 'width' => 400, 'flex-height' => true, 'flex-width' => true ] );
} );

add_action( 'init', function () {
    register_nav_menus( [ 'primary' => __( 'Primary Menu', 'vaccination-centre' ), 'footer' => __( 'Footer Menu', 'vaccination-centre' ) ] );
} );

add_action( 'after_setup_theme', function () {
    add_image_size( 'hero-image', 1200, 800, true );
    add_image_size( 'service-thumbnail', 400, 300, true );
    add_image_size( 'blog-thumbnail', 800, 500, true );
} );


/* ==========================================================================
   11. WIDGET AREAS
   ========================================================================== */
add_action( 'widgets_init', function () {
    $shared = [ 'before_widget' => '<div class="footer-widget mb-4">', 'after_widget' => '</div>',
                'before_title'  => '<h4 class="widget-title fw-bold mb-3">', 'after_title' => '</h4>' ];
    register_sidebar( array_merge( $shared, [ 'name' => __( 'Footer Widget Area 1', 'vaccination-centre' ), 'id' => 'footer-1', 'description' => __( 'Appears in the footer area', 'vaccination-centre' ) ] ) );
    register_sidebar( array_merge( $shared, [ 'name' => __( 'Footer Widget Area 2', 'vaccination-centre' ), 'id' => 'footer-2', 'description' => __( 'Appears in the footer area', 'vaccination-centre' ) ] ) );
} );


/* ==========================================================================
   12. MISC HELPERS
   ========================================================================== */
add_filter( 'excerpt_length',            fn() => 30 );
add_filter( 'excerpt_more',              fn() => '...' );
add_filter( 'document_title_separator',  fn() => '|' );
add_filter( 'the_generator',             fn() => '' );

// Disable emoji scripts for performance
add_action( 'init', function () {
    remove_action( 'wp_head',             'print_emoji_detection_script', 7 );
    remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
    remove_action( 'wp_print_styles',     'print_emoji_styles' );
    remove_action( 'admin_print_styles',  'print_emoji_styles' );
    remove_filter( 'the_content_feed',    'wp_staticize_emoji' );
    remove_filter( 'comment_text_rss',    'wp_staticize_emoji' );
    remove_filter( 'wp_mail',             'wp_staticize_emoji_for_email' );
} );

// Disable file editing from admin
if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) define( 'DISALLOW_FILE_EDIT', true );

// Every outgoing wp_mail() (booking notifications included) shows "Vaccine.Pk"
// as the sender name instead of WordPress's default "WordPress" — the address
// itself is untouched, only the display name.
add_filter( 'wp_mail_from_name', function () {
    return 'Vaccine.Pk';
} );

// TEMPORARY diagnostic: the flu-booking customer confirmation email was not
// arriving (admin + city-staff copies did) while no error was visible anywhere
// else. Log whatever PHPMailer/wp_mail actually reports so we can see the real
// failure instead of guessing. Remove once the cause is found.
add_action( 'wp_mail_failed', function ( $wp_error ) {
    error_log( 'FLU_MAIL_FAILED: ' . $wp_error->get_error_message() . ' | data: ' . print_r( $wp_error->get_error_data(), true ) );
} );

// Reading time helper
function vaccination_centre_reading_time() {
    return vaccination_centre_reading_time_for( get_the_ID() );
}

// Same as above but takes an explicit post ID, for use outside the loop
// (e.g. the homepage's Featured Knowledge section, which resolves posts
// by title match rather than iterating a WP_Query loop).
// Product photos fill a black tile. A square photo would be cropped by that, so it
// gets the class "sq" and is shown whole instead (main.css).
function vaccinepk_photo_class( $post_id ) {
    $src = wp_get_attachment_image_src( get_post_thumbnail_id( $post_id ), 'medium' );
    return $src && $src[2] && $src[1] / $src[2] < 1.2 ? 'sq' : '';
}

function vaccination_centre_reading_time_for( $post_id ) {
    return ceil( str_word_count( strip_tags( get_post_field( 'post_content', $post_id ) ) ) / 200 );
}

// Post views counter
function vaccination_centre_set_post_views( $post_id ) {
    $count = get_post_meta( $post_id, 'post_views_count', true );
    $count = $count === '' ? 0 : (int) $count + 1;
    update_post_meta( $post_id, 'post_views_count', $count );
}
function vaccination_centre_get_post_views( $post_id ) {
    $count = get_post_meta( $post_id, 'post_views_count', true );
    return $count === '' ? '0' : number_format_i18n( (int) $count );
}
add_action( 'wp_head', function () {
    if ( is_single() ) vaccination_centre_set_post_views( get_the_ID() );
} );

// Bootstrap Nav Walker
class vaccination_centre_Bootstrap_Nav_Walker extends Walker_Nav_Menu {
    function start_lvl( &$output, $depth = 0, $args = null ) {
        $output .= "\n" . str_repeat( "\t", $depth ) . "<ul class=\"dropdown-menu\">\n";
    }
    function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
        $classes   = (array) ( $item->classes ?? [] );
        $classes[] = 'nav-item';
        if ( $args->walker->has_children ) $classes[] = 'dropdown';
        $class_str = esc_attr( implode( ' ', array_filter( apply_filters( 'nav_menu_css_class', $classes, $item, $args ) ) ) );

        $output .= str_repeat( "\t", $depth ) . '<li class="' . $class_str . '">';

        $atts = [ 'href' => $item->url ?? '', 'class' => 'nav-link' ];
        if ( $args->walker->has_children ) { $atts['class'] .= ' dropdown-toggle'; $atts['data-bs-toggle'] = 'dropdown'; }
        $atts = apply_filters( 'nav_menu_link_attributes', $atts, $item, $args );

        $attr_str = '';
        foreach ( $atts as $k => $v ) {
            if ( $v ) $attr_str .= ' ' . $k . '="' . ( $k === 'href' ? esc_url( $v ) : esc_attr( $v ) ) . '"';
        }

        $output .= apply_filters( 'walker_nav_menu_start_el',
            $args->before . '<a' . $attr_str . '>' . $args->link_before .
            apply_filters( 'the_title', $item->title, $item->ID ) .
            $args->link_after . '</a>' . $args->after,
            $item, $depth, $args );
    }
}

// Pagination helper
function vaccination_centre_pagination() {
    global $wp_query;
    $big = 999999999;
    echo paginate_links( [
        'base'      => str_replace( $big, '%#%', esc_url( get_pagenum_link( $big ) ) ),
        'format'    => '?paged=%#%',
        'current'   => max( 1, get_query_var( 'paged' ) ),
        'total'     => $wp_query->max_num_pages,
        'prev_text' => '<i class="bi bi-arrow-left"></i> Previous',
        'next_text' => 'Next <i class="bi bi-arrow-right"></i>',
        'type'      => 'list',
    ] );
}

/* ==========================================================================
   12b. WITHDRAWN PAGES
        The RSV article is off the site until it is rewritten.
        302, not 301: the address comes back with the new article.
        Runs before redirect_canonical(), which would guess another page.
   ========================================================================== */
add_action( 'template_redirect', function () {
    $path = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
    if ( $path === 'rsv-in-infants-complete-guide-to-symptoms-prevention-and-latest-treatment-options-2024-2025' ) {
        wp_safe_redirect( home_url( '/vaccine/rsv/' ), 302 );
        exit;
    }
}, 1 );

/* ==========================================================================
   12c. OLD AND SHORT ADDRESSES
        These were linked on the site but had no page. 302 where a page of
        its own may come later. A real page with the address always wins.
   ========================================================================== */
add_action( 'template_redirect', function () {
    if ( ! is_404() ) return;
    $to = [
        'diseases'         => [ '/disease/', 301 ],
        'book-vaccination' => [ '/booking/', 301 ],
        'knowledge-centre' => [ '/blog/', 302 ],
        'vaccine-brands'   => [ '/pricing/', 302 ],
    ];
    $path = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
    if ( isset( $to[ $path ] ) ) {
        wp_safe_redirect( home_url( $to[ $path ][0] ), $to[ $path ][1] );
        exit;
    }
}, 1 );


/* ==========================================================================
   13. SCHEMA.ORG STRUCTURED DATA (MedicalOrganization / MedicalClinic)
   ========================================================================== */
add_action( 'wp_head', function () {
    $site_settings = pods( 'site_contact_settings' );
    $phone         = $site_settings->field( 'phone_number' );
    $email         = $site_settings->field( 'email_address' );
    $address       = $site_settings->field( 'address' ) ?: '2165-F, National Police Foundation, Islamabad';
    $facebook      = $site_settings->field( 'facebook_url' );
    $instagram     = $site_settings->field( 'instagram_url' );
    $tiktok        = $site_settings->field( 'tiktok_url' );
    $youtube       = $site_settings->field( 'youtube_url' );

    $same_as = array_values( array_filter( [ $facebook, $instagram, $tiktok, $youtube ] ) );

    $schema = [
        '@context'   => 'https://schema.org',
        '@type'      => 'MedicalClinic',
        'name'       => 'Vaccine.Pk',
        'url'        => home_url( '/' ),
        'address'    => [
            '@type'           => 'PostalAddress',
            'streetAddress'   => $address,
            'addressCountry'  => 'PK',
        ],
        'medicalSpecialty' => 'Vaccination / Immunization',
    ];

    if ( $phone )    $schema['telephone'] = $phone;
    if ( $email )    $schema['email']     = $email;
    if ( $same_as )  $schema['sameAs']    = $same_as;
    if ( has_custom_logo() ) {
        $logo_id = get_theme_mod( 'custom_logo' );
        $logo    = $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : '';
        if ( $logo ) $schema['logo'] = $logo;
    }

    echo "\n<script type=\"application/ld+json\">" . wp_json_encode( $schema ) . "</script>\n";
} );


/* ==========================================================================
   14. FLU BOOKING PAGE (/flu) — SUBMIT HANDLER
       Table: {$wpdb->prefix}flu_bookings (see sql/2026-08-25-flu-bookings.sql).
       Price/charge are stored as a snapshot at booking time so a later change
       to a Brand's price or the Flu Bookings Settings charge tiers can never
       silently reprice a booking that already happened.
   ========================================================================== */
function vaccinepk_flu_bookings_table_exists() {
    global $wpdb;
    static $exists = null;
    if ( $exists === null ) {
        $table  = $wpdb->prefix . 'flu_bookings';
        $exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table;
    }
    return $exists;
}

// flu_bookings_setting is a Pods "Custom Settings Page", but on this install
// it stores its field values as plain POST META on the single settings post
// (confirmed via a direct wp_postmeta dump — NOT wp_options, and NOT reliably
// readable through pods()->field() either). Reading get_post_meta() directly
// is therefore the simple, correct path: no Pods API layer to fight.
function vaccinepk_flu_setting( $field_name, $default = '' ) {
    static $settings_post_id = null;
    if ( $settings_post_id === null ) {
        $posts = get_posts( [ 'post_type' => 'flu_bookings_setting', 'post_status' => 'publish', 'posts_per_page' => 1 ] );
        $settings_post_id = $posts ? $posts[0]->ID : 0;
    }
    if ( ! $settings_post_id ) return $default;

    $value = get_post_meta( $settings_post_id, $field_name, true );
    return ( $value !== '' && $value !== null && $value !== false ) ? $value : $default;
}

// Same charge-tier rule everywhere it's used: flat base charge covers the
// base group size, then a per-person charge for every person beyond that.
function vaccinepk_flu_service_charge( $people_count ) {
    $base       = (float) vaccinepk_flu_setting( 'base_service_charge' );
    $base_group = (int) vaccinepk_flu_setting( 'base_group', 4 );
    $extra_each = (float) vaccinepk_flu_setting( 'extra_person_charges' );

    if ( $people_count <= $base_group ) return $base;
    return $base + ( $people_count - $base_group ) * $extra_each;
}

function vaccinepk_submit_flu_booking_ajax() {
    check_ajax_referer( 'vaccination_booking_nonce', 'nonce' );

    if ( ! vaccinepk_flu_bookings_table_exists() ) {
        wp_send_json_error( [ 'message' => 'Booking is temporarily unavailable. Please call or WhatsApp us instead.' ] );
    }

    $full_name    = isset( $_POST['full_name'] ) ? sanitize_text_field( $_POST['full_name'] ) : '';
    $whatsapp     = isset( $_POST['whatsapp_number'] ) ? sanitize_text_field( $_POST['whatsapp_number'] ) : '';
    $email        = isset( $_POST['email'] ) ? sanitize_email( $_POST['email'] ) : '';
    $address      = isset( $_POST['address'] ) ? sanitize_text_field( $_POST['address'] ) : '';
    $brand_id     = isset( $_POST['brand_id'] ) ? absint( $_POST['brand_id'] ) : 0;
    $city_id      = isset( $_POST['city_id'] ) ? absint( $_POST['city_id'] ) : 0;
    $people_count = isset( $_POST['people_count'] ) ? min( 30, max( 1, absint( $_POST['people_count'] ) ) ) : 1;
    $pref_date    = isset( $_POST['preferred_date'] ) ? sanitize_text_field( $_POST['preferred_date'] ) : '';
    $time_slot    = isset( $_POST['time_slot'] ) ? sanitize_text_field( $_POST['time_slot'] ) : '';
    $location     = ( isset( $_POST['location_type'] ) && $_POST['location_type'] === 'home' ) ? 'home' : 'clinic';

    if ( ! $full_name || ! $whatsapp || ! $email || ! $brand_id || ! $city_id ) {
        wp_send_json_error( [ 'message' => 'Please fill in all required fields.' ] );
    }

    $brand = get_post( $brand_id );
    $city  = get_post( $city_id );
    if ( ! $brand || $brand->post_type !== 'brand' || ! $city || $city->post_type !== 'city' ) {
        wp_send_json_error( [ 'message' => 'Invalid brand or city selected.' ] );
    }

    $brand_price     = (float) get_post_meta( $brand_id, 'price', true );
    $service_charge  = vaccinepk_flu_service_charge( $people_count );
    $total           = ( $brand_price * $people_count ) + $service_charge;

    global $wpdb;
    $wpdb->insert(
        $wpdb->prefix . 'flu_bookings',
        [
            'full_name'               => $full_name,
            'whatsapp_number'         => $whatsapp,
            'email'                   => $email,
            'city_id'                 => $city_id,
            'city_name'               => $city->post_title,
            'address'                 => $address,
            'brand_id'                => $brand_id,
            'brand_name'              => $brand->post_title,
            'people_count'            => $people_count,
            'brand_price_snapshot'    => $brand_price,
            'service_charge_snapshot' => $service_charge,
            'total_snapshot'          => $total,
            'preferred_date'          => $pref_date ?: null,
            'time_slot'               => $time_slot,
            'location_type'           => $location,
            'status'                  => 'new',
            'created_at'              => current_time( 'mysql' ),
        ],
        [ '%s', '%s', '%s', '%d', '%s', '%s', '%d', '%s', '%d', '%f', '%f', '%f', '%s', '%s', '%s', '%s', '%s' ]
    );

    // The booking row above is the source of truth — it's already saved by
    // this point. Email is best-effort on top of it, so a mail-server hiccup
    // must never look like a failed booking to the person who just paid
    // nothing and is waiting for a confirmation screen.
    vaccinepk_send_flu_booking_emails( [
        'full_name'       => $full_name,
        'whatsapp_number' => $whatsapp,
        'email'           => $email,
        'city_name'       => $city->post_title,
        'city_staff_email'=> get_post_meta( $city_id, 'city_staff_email', true ),
        'address'         => $address,
        'brand_name'      => $brand->post_title,
        'people_count'    => $people_count,
        'total'           => $total,
        'preferred_date'  => $pref_date,
        'time_slot'       => $time_slot,
        'location'        => $location,
    ] );

    wp_send_json_success( [ 'total' => $total ] );
}
add_action( 'wp_ajax_submit_flu_booking',        'vaccinepk_submit_flu_booking_ajax' );
add_action( 'wp_ajax_nopriv_submit_flu_booking', 'vaccinepk_submit_flu_booking_ajax' );

function vaccinepk_send_flu_booking_emails( $b ) {
    $admin_email = vaccinepk_flu_setting( 'admin_notification_email' );

    $location_label = $b['location'] === 'home' ? 'Home Service' : 'Clinic Visit';
    $subject_ref     = 'Flu Booking — ' . $b['full_name'] . ' (' . $b['city_name'] . ')';

    // Same digits-only -> wa.me pattern used elsewhere on the site (e.g.
    // single-vaccine.php's "Ask a Question on WhatsApp" link).
    $wa_digits = preg_replace( '/[^0-9]/', '', (string) $b['whatsapp_number'] );
    $wa_link   = $wa_digits ? 'https://wa.me/' . $wa_digits : '';

    $body = "<p><strong>New flu vaccine booking</strong></p><ul>"
        . '<li>Name: ' . esc_html( $b['full_name'] ) . '</li>'
        . '<li>WhatsApp: ' . esc_html( $b['whatsapp_number'] )
            . ( $wa_link ? ' &nbsp;<a href="' . esc_url( $wa_link ) . '">Message on WhatsApp</a>' : '' ) . '</li>'
        . '<li>Email: ' . esc_html( $b['email'] ) . '</li>'
        . '<li>City: ' . esc_html( $b['city_name'] ) . '</li>'
        . ( $b['address'] ? '<li>Address: ' . esc_html( $b['address'] ) . '</li>' : '' )
        . '<li>Brand: ' . esc_html( $b['brand_name'] ) . '</li>'
        . '<li>People: ' . esc_html( $b['people_count'] ) . '</li>'
        . '<li>Total: PKR ' . number_format( $b['total'] ) . '</li>'
        . '<li>Location: ' . esc_html( $location_label ) . '</li>'
        . '</ul>';

    $headers = [ 'Content-Type: text/html; charset=UTF-8' ];

    if ( $admin_email ) {
        wp_mail( $admin_email, $subject_ref, $body, $headers );
    }
    if ( $b['city_staff_email'] ) {
        wp_mail( $b['city_staff_email'], $subject_ref, $body, $headers );
    }

    $customer_body = "<p>Hi " . esc_html( $b['full_name'] ) . ",</p>"
        . "<p>Thanks for booking your flu vaccine with Vaccine.Pk. Here's a summary:</p><ul>"
        . '<li>Brand: ' . esc_html( $b['brand_name'] ) . '</li>'
        . '<li>People: ' . esc_html( $b['people_count'] ) . '</li>'
        . '<li>Total: PKR ' . number_format( $b['total'] ) . '</li>'
        . '<li>Location: ' . esc_html( $location_label ) . '</li>'
        . '</ul><p>We\'ll contact you on WhatsApp shortly to confirm your appointment slot.</p>';
    wp_mail( $b['email'], 'Your Flu Vaccine Booking — Vaccine.Pk', $customer_body, $headers );
}

/* ==========================================================================
   15. CHILD / ADULT / TRAVEL BOOKING PAGES — SUBMIT HANDLERS
       Tables: {$wpdb->prefix}{child,adult,travel}_bookings (see sql/2026-09-*.sql).
       Same two-tier staff notification as flu: the shared admin_notification_email
       (vaccinepk_flu_setting — the Pods post type is still named
       flu_bookings_setting, but the field is now shared across all four booking
       categories rather than duplicating a settings screen per category) plus
       the submitted city's city_staff_email, so both an address that watches
       every booking and the local team for that city get notified.
   ========================================================================== */
function vaccinepk_booking_table_exists( $suffix ) {
    global $wpdb;
    static $checked = [];
    if ( ! isset( $checked[ $suffix ] ) ) {
        $table = $wpdb->prefix . $suffix;
        $checked[ $suffix ] = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table;
    }
    return $checked[ $suffix ];
}

// [dynamic_vaccines] posts as `{field}[]` (one entry per checked vaccine/brand
// combo, e.g. "MMR - Priorix") plus a sibling `{field}_other_text` free-text
// field. Both booking rows and emails need the same flattened "vaccine list"
// string, so every handler below builds it the same way.
function vaccinepk_booking_selected_vaccines_text( $field ) {
    $items = isset( $_POST[ $field ] ) && is_array( $_POST[ $field ] )
        ? array_map( 'sanitize_text_field', wp_unslash( $_POST[ $field ] ) )
        : [];
    $other = isset( $_POST[ $field . '_other_text' ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field . '_other_text' ] ) ) : '';
    if ( $other !== '' ) {
        $items = array_map( function ( $i ) use ( $other ) { return $i === 'Other' ? 'Other: ' . $other : $i; }, $items );
    }
    return implode( ', ', $items );
}

function vaccinepk_booking_city( $city_id ) {
    $city = $city_id ? get_post( $city_id ) : null;
    if ( ! $city || $city->post_type !== 'city' ) return null;
    return $city;
}

/* -------------------- CHILD -------------------- */
function vaccinepk_submit_child_booking_ajax() {
    check_ajax_referer( 'vaccination_booking_nonce', 'nonce' );

    if ( ! vaccinepk_booking_table_exists( 'child_bookings' ) ) {
        wp_send_json_error( [ 'message' => 'Booking is temporarily unavailable. Please call or WhatsApp us instead.' ] );
    }

    // The child form asks for the father's name (required) and stores it in
    // parent_name. Adult and travel use f_h_name (father / husband), also required.
    $parent_name  = isset( $_POST['parent_name'] ) ? sanitize_text_field( wp_unslash( $_POST['parent_name'] ) ) : '';
    $phone        = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
    $gender       = isset( $_POST['gender'] ) ? sanitize_text_field( wp_unslash( $_POST['gender'] ) ) : '';
    $email        = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
    $child_name   = isset( $_POST['child_name'] ) ? sanitize_text_field( wp_unslash( $_POST['child_name'] ) ) : '';
    $child_dob    = isset( $_POST['child_dob'] ) ? sanitize_text_field( wp_unslash( $_POST['child_dob'] ) ) : '';
    $city_id      = isset( $_POST['city_id'] ) ? absint( $_POST['city_id'] ) : 0;
    $appt_date    = isset( $_POST['appointment_date'] ) ? sanitize_text_field( wp_unslash( $_POST['appointment_date'] ) ) : '';
    $time_slot    = isset( $_POST['time_slot'] ) ? sanitize_text_field( wp_unslash( $_POST['time_slot'] ) ) : '';
    $location_in  = isset( $_POST['location'] ) ? sanitize_text_field( wp_unslash( $_POST['location'] ) ) : '';
    $location     = $location_in === 'Home Service' ? 'home' : 'clinic';
    $home_address = isset( $_POST['home_address'] ) ? sanitize_text_field( wp_unslash( $_POST['home_address'] ) ) : '';
    $notes        = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '';
    $vac          = vaccinepk_booking_vaccines_from_post();

    // These were enforced only by the browser before; the server now enforces
    // the same rules so a direct POST can't create an empty/invalid booking.
    $valid_date = function ( $s ) {
        $d = DateTime::createFromFormat( '!Y-m-d', $s );
        return $d && $d->format( 'Y-m-d' ) === $s;
    };
    $today = current_time( 'Y-m-d' );

    if ( ! $child_name || ! $parent_name || ! $phone || ! $email || ! $city_id ) {
        wp_send_json_error( [ 'message' => 'Please fill in all required fields.' ] );
    }
    if ( ! in_array( $gender, [ 'Male', 'Female', 'Other' ], true ) ) {
        wp_send_json_error( [ 'message' => 'Please select the child\'s gender.' ] );
    }
    if ( ! $valid_date( $child_dob ) || $child_dob > $today ) {
        wp_send_json_error( [ 'message' => 'Please enter a valid date of birth for the child.' ] );
    }
    if ( strlen( preg_replace( '/\D/', '', $phone ) ) < 10 ) {
        wp_send_json_error( [ 'message' => 'Please enter a valid phone number.' ] );
    }
    $vaccines = $vac['text'];
    $cards_in = vaccinepk_booking_require_vaccines_or_card( $vac );
    if ( ! in_array( $location_in, [ 'Clinic Visit', 'Home Service' ], true ) ) {
        wp_send_json_error( [ 'message' => 'Please choose Clinic Visit or Home Visit.' ] );
    }
    if ( $location === 'home' && $home_address === '' ) {
        wp_send_json_error( [ 'message' => 'Please enter the home address for the visit.' ] );
    }
    if ( $appt_date !== '' && ( ! $valid_date( $appt_date ) || $appt_date < $today ) ) {
        wp_send_json_error( [ 'message' => 'Preferred appointment date cannot be in the past.' ] );
    }

    $city = vaccinepk_booking_city( $city_id );
    if ( ! $city ) {
        wp_send_json_error( [ 'message' => 'Please select a valid city.' ] );
    }

    global $wpdb;
    $inserted = $wpdb->insert(
        $wpdb->prefix . 'child_bookings',
        [
            'parent_name'      => $parent_name,
            'phone'            => $phone,
            'gender'           => $gender,
            'email'            => $email,
            'child_name'       => $child_name,
            'child_dob'        => $child_dob ?: null,
            'city_id'          => $city_id,
            'city_name'        => $city->post_title,
            'selected_vaccines'=> $vaccines,
            'appointment_date' => $appt_date ?: null,
            'time_slot'        => $time_slot,
            'location_type'    => $location,
            'home_address'     => $home_address,
            'notes'            => $notes,
            'status'           => 'new',
            'created_at'       => current_time( 'mysql' ),
        ],
        [ '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ]
    );

    $booking_id = $inserted ? (int) $wpdb->insert_id : 0;
    if ( ! $booking_id ) {
        wp_send_json_error( [ 'message' => 'Booking could not be saved. Please call or WhatsApp us instead.' ] );
    }
    $cards = vaccinepk_booking_cards_save( 'child', $booking_id, $cards_in );
    vaccinepk_booking_log_typed( $vac );

    vaccinepk_send_child_booking_emails( [
        'cards'            => $cards,
        'parent_name'      => $parent_name,
        'child_name'       => $child_name,
        'gender'           => $gender,
        'child_dob'        => $child_dob,
        'phone'            => $phone,
        'email'            => $email,
        'city_name'        => $city->post_title,
        'city_staff_email' => get_post_meta( $city_id, 'city_staff_email', true ),
        'selected_vaccines'=> $vaccines,
        'appointment_date' => $appt_date,
        'time_slot'        => $time_slot,
        'location'         => $location,
        'home_address'     => $home_address,
        'notes'            => $notes,
        'check'            => vaccinepk_check_email( $child_dob, $gender ),
    ] );

    wp_send_json_success();
}
add_action( 'wp_ajax_submit_child_booking',        'vaccinepk_submit_child_booking_ajax' );
add_action( 'wp_ajax_nopriv_submit_child_booking', 'vaccinepk_submit_child_booking_ajax' );

function vaccinepk_send_child_booking_emails( $b ) {
    $admin_email    = vaccinepk_flu_setting( 'admin_notification_email' );
    $location_label = $b['location'] === 'home' ? 'Home Service' : 'Clinic Visit';
    $subject_ref    = 'Child Booking — ' . $b['child_name'] . ' (' . $b['city_name'] . ')';

    $body = "<p><strong>New child vaccine booking</strong></p><ul>"
        . '<li>Child: ' . esc_html( $b['child_name'] ) . ' (' . esc_html( $b['gender'] ) . ', born ' . esc_html( $b['child_dob'] ) . ')</li>'
        . '<li>Father: ' . esc_html( $b['parent_name'] ) . '</li>'
        . '<li>Phone: ' . esc_html( $b['phone'] ) . '</li>'
        . '<li>Email: ' . esc_html( $b['email'] ) . '</li>'
        . '<li>City: ' . esc_html( $b['city_name'] ) . '</li>'
        . '<li>Vaccines: ' . esc_html( $b['selected_vaccines'] ) . '</li>'
        . '<li>Location: ' . esc_html( $location_label ) . '</li>'
        . ( $b['home_address'] ? '<li>Address: ' . esc_html( $b['home_address'] ) . '</li>' : '' )
        . ( $b['notes'] ? '<li>Notes: ' . nl2br( esc_html( $b['notes'] ) ) . '</li>' : '' )
        . '</ul>';

    $headers = [ 'Content-Type: text/html; charset=UTF-8' ];
    $cx      = vaccinepk_booking_cards_email( $b['cards'] ?? null );
    $body   .= $cx['staff'];

    $check   = $b['check'] ?? [ 'staff' => '', 'customer' => '' ]; // result of /vaccine-check, if they came from there
    $body   .= $check['staff'];

    if ( $admin_email ) wp_mail( $admin_email, $subject_ref, $body, $headers, $cx['attach'] );
    if ( $b['city_staff_email'] ) wp_mail( $b['city_staff_email'], $subject_ref, $body, $headers, $cx['attach'] );

    $customer_body = "<p>Hi " . esc_html( $b['parent_name'] ) . ",</p>"
        . "<p>Thanks for booking a vaccination appointment for " . esc_html( $b['child_name'] ) . " with Vaccine.Pk. Here's a summary:</p><ul>"
        . '<li>Vaccines: ' . esc_html( $b['selected_vaccines'] ) . '</li>'
        . '<li>Location: ' . esc_html( $location_label ) . '</li>'
        . '</ul>' . $cx['customer'] . '<p>Our team will contact you shortly to confirm your appointment slot.</p>' . $check['customer'];
    wp_mail( $b['email'], 'Your Child Vaccine Booking — Vaccine.Pk', $customer_body, $headers );
}

/* -------------------- ADULT -------------------- */
function vaccinepk_submit_adult_booking_ajax() {
    check_ajax_referer( 'vaccination_booking_nonce', 'nonce' );

    if ( ! vaccinepk_booking_table_exists( 'adult_bookings' ) ) {
        wp_send_json_error( [ 'message' => 'Booking is temporarily unavailable. Please call or WhatsApp us instead.' ] );
    }

    $full_name    = isset( $_POST['full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['full_name'] ) ) : '';
    $f_h_name     = isset( $_POST['f_h_name'] ) ? sanitize_text_field( wp_unslash( $_POST['f_h_name'] ) ) : '';
    $phone        = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
    $gender       = isset( $_POST['gender'] ) ? sanitize_text_field( wp_unslash( $_POST['gender'] ) ) : '';
    $email        = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
    $age          = isset( $_POST['age'] ) ? absint( $_POST['age'] ) : 0;
    $city_id      = isset( $_POST['city_id'] ) ? absint( $_POST['city_id'] ) : 0;
    $appt_date    = isset( $_POST['appointment_date'] ) ? sanitize_text_field( wp_unslash( $_POST['appointment_date'] ) ) : '';
    $time_slot    = isset( $_POST['time_slot'] ) ? sanitize_text_field( wp_unslash( $_POST['time_slot'] ) ) : '';
    $location     = ( isset( $_POST['location'] ) && $_POST['location'] === 'Home Service' ) ? 'home' : 'clinic';
    $home_address = isset( $_POST['home_address'] ) ? sanitize_text_field( wp_unslash( $_POST['home_address'] ) ) : '';
    $health_cond  = isset( $_POST['health_condition'] ) ? sanitize_text_field( wp_unslash( $_POST['health_condition'] ) ) : '';
    $medications  = isset( $_POST['medications'] ) ? sanitize_text_field( wp_unslash( $_POST['medications'] ) ) : '';
    $notes        = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '';
    $vac          = vaccinepk_booking_vaccines_from_post();

    if ( ! $full_name || ! $f_h_name || ! $phone || ! $email || ! $city_id ) {
        wp_send_json_error( [ 'message' => 'Please fill in all required fields.' ] );
    }
    $vaccines = $vac['text'];
    $cards_in = vaccinepk_booking_require_vaccines_or_card( $vac );

    $city = vaccinepk_booking_city( $city_id );
    if ( ! $city ) {
        wp_send_json_error( [ 'message' => 'Please select a valid city.' ] );
    }

    global $wpdb;
    $inserted = $wpdb->insert(
        $wpdb->prefix . 'adult_bookings',
        [
            'full_name'         => $full_name,
            'f_h_name'          => $f_h_name,
            'phone'             => $phone,
            'gender'            => $gender,
            'email'             => $email,
            'age'               => $age,
            'city_id'           => $city_id,
            'city_name'         => $city->post_title,
            'selected_vaccines' => $vaccines,
            'appointment_date'  => $appt_date ?: null,
            'time_slot'         => $time_slot,
            'location_type'     => $location,
            'home_address'      => $home_address,
            'health_condition'  => $health_cond,
            'medications'       => $medications,
            'notes'             => $notes,
            'status'            => 'new',
            'created_at'        => current_time( 'mysql' ),
        ],
        [ '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ]
    );

    $booking_id = $inserted ? (int) $wpdb->insert_id : 0;
    if ( ! $booking_id ) {
        wp_send_json_error( [ 'message' => 'Booking could not be saved. Please call or WhatsApp us instead.' ] );
    }
    $cards = vaccinepk_booking_cards_save( 'adult', $booking_id, $cards_in );
    vaccinepk_booking_log_typed( $vac );

    vaccinepk_send_adult_booking_emails( [
        'cards'            => $cards,
        'full_name'         => $full_name,
        'f_h_name'          => $f_h_name,
        'phone'             => $phone,
        'email'             => $email,
        'city_name'         => $city->post_title,
        'city_staff_email'  => get_post_meta( $city_id, 'city_staff_email', true ),
        'selected_vaccines' => $vaccines,
        'appointment_date'  => $appt_date,
        'time_slot'         => $time_slot,
        'location'          => $location,
        'home_address'      => $home_address,
        'gender'            => $gender,
        'age'               => $age,
        'notes'             => $notes,
    ] );

    wp_send_json_success();
}
add_action( 'wp_ajax_submit_adult_booking',        'vaccinepk_submit_adult_booking_ajax' );
add_action( 'wp_ajax_nopriv_submit_adult_booking', 'vaccinepk_submit_adult_booking_ajax' );

function vaccinepk_send_adult_booking_emails( $b ) {
    $admin_email    = vaccinepk_flu_setting( 'admin_notification_email' );
    $location_label = $b['location'] === 'home' ? 'Home Service' : 'Clinic Visit';
    $subject_ref    = 'Adult Booking — ' . $b['full_name'] . ' (' . $b['city_name'] . ')';

    $body = "<p><strong>New adult vaccine booking</strong></p><ul>"
        . '<li>Name: ' . esc_html( $b['full_name'] ) . '</li>'
        . '<li>Father / Husband: ' . esc_html( $b['f_h_name'] ) . '</li>'
        . ( $b['gender'] ? '<li>Gender: ' . esc_html( $b['gender'] ) . '</li>' : '' )
        . ( $b['age'] ? '<li>Age: ' . esc_html( $b['age'] ) . '</li>' : '' )
        . '<li>Phone: ' . esc_html( $b['phone'] ) . '</li>'
        . '<li>Email: ' . esc_html( $b['email'] ) . '</li>'
        . '<li>City: ' . esc_html( $b['city_name'] ) . '</li>'
        . '<li>Vaccines: ' . esc_html( $b['selected_vaccines'] ) . '</li>'
        . '<li>Location: ' . esc_html( $location_label ) . '</li>'
        . ( $b['home_address'] ? '<li>Address: ' . esc_html( $b['home_address'] ) . '</li>' : '' )
        . ( $b['notes'] ? '<li>Notes: ' . nl2br( esc_html( $b['notes'] ) ) . '</li>' : '' )
        . '</ul>';

    $headers = [ 'Content-Type: text/html; charset=UTF-8' ];
    $cx      = vaccinepk_booking_cards_email( $b['cards'] ?? null );
    $body   .= $cx['staff'];

    if ( $admin_email ) wp_mail( $admin_email, $subject_ref, $body, $headers, $cx['attach'] );
    if ( $b['city_staff_email'] ) wp_mail( $b['city_staff_email'], $subject_ref, $body, $headers, $cx['attach'] );

    $customer_body = "<p>Hi " . esc_html( $b['full_name'] ) . ",</p>"
        . "<p>Thanks for booking your vaccination appointment with Vaccine.Pk. Here's a summary:</p><ul>"
        . '<li>Vaccines: ' . esc_html( $b['selected_vaccines'] ) . '</li>'
        . '<li>Location: ' . esc_html( $location_label ) . '</li>'
        . '</ul>' . $cx['customer'] . '<p>Our team will contact you shortly to confirm your appointment slot.</p>';
    wp_mail( $b['email'], 'Your Adult Vaccine Booking — Vaccine.Pk', $customer_body, $headers );
}

/* -------------------- TRAVEL -------------------- */
function vaccinepk_submit_travel_booking_ajax() {
    check_ajax_referer( 'vaccination_booking_nonce', 'nonce' );

    if ( ! vaccinepk_booking_table_exists( 'travel_bookings' ) ) {
        wp_send_json_error( [ 'message' => 'Booking is temporarily unavailable. Please call or WhatsApp us instead.' ] );
    }

    $full_name      = isset( $_POST['full_name'] ) ? sanitize_text_field( wp_unslash( $_POST['full_name'] ) ) : '';
    $f_h_name       = isset( $_POST['f_h_name'] ) ? sanitize_text_field( wp_unslash( $_POST['f_h_name'] ) ) : '';
    $phone          = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
    $gender         = isset( $_POST['gender'] ) ? sanitize_text_field( wp_unslash( $_POST['gender'] ) ) : '';
    $email          = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
    $dob            = isset( $_POST['dob'] ) ? sanitize_text_field( wp_unslash( $_POST['dob'] ) ) : '';
    $passport       = isset( $_POST['passport'] ) ? sanitize_text_field( wp_unslash( $_POST['passport'] ) ) : '';
    $destination    = isset( $_POST['destination'] ) ? sanitize_text_field( wp_unslash( $_POST['destination'] ) ) : '';
    $travel_date    = isset( $_POST['travel_date'] ) ? sanitize_text_field( wp_unslash( $_POST['travel_date'] ) ) : '';
    $travel_purpose = isset( $_POST['travel_purpose'] ) ? sanitize_text_field( wp_unslash( $_POST['travel_purpose'] ) ) : '';
    $certificate    = isset( $_POST['certificate'] ) ? sanitize_text_field( wp_unslash( $_POST['certificate'] ) ) : '';
    $city_id        = isset( $_POST['city_id'] ) ? absint( $_POST['city_id'] ) : 0;
    $appt_date      = isset( $_POST['appointment_date'] ) ? sanitize_text_field( wp_unslash( $_POST['appointment_date'] ) ) : '';
    $time_slot      = isset( $_POST['time_slot'] ) ? sanitize_text_field( wp_unslash( $_POST['time_slot'] ) ) : '';
    $location       = ( isset( $_POST['location'] ) && $_POST['location'] === 'Home Service' ) ? 'home' : 'clinic';
    $home_address   = isset( $_POST['home_address'] ) ? sanitize_text_field( wp_unslash( $_POST['home_address'] ) ) : '';
    $prev_vaccines  = isset( $_POST['previous_vaccines'] ) ? sanitize_text_field( wp_unslash( $_POST['previous_vaccines'] ) ) : '';
    $notes          = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '';
    $vac          = vaccinepk_booking_vaccines_from_post();

    if ( ! $full_name || ! $f_h_name || ! $phone || ! $email || ! $destination || ! $city_id ) {
        wp_send_json_error( [ 'message' => 'Please fill in all required fields.' ] );
    }
    $vaccines = $vac['text'];
    $cards_in = vaccinepk_booking_require_vaccines_or_card( $vac );

    $city = vaccinepk_booking_city( $city_id );
    if ( ! $city ) {
        wp_send_json_error( [ 'message' => 'Please select a valid city.' ] );
    }

    global $wpdb;
    $inserted = $wpdb->insert(
        $wpdb->prefix . 'travel_bookings',
        [
            'full_name'         => $full_name,
            'f_h_name'          => $f_h_name,
            'phone'             => $phone,
            'gender'            => $gender,
            'email'             => $email,
            'dob'               => $dob ?: null,
            'passport'          => $passport,
            'destination'       => $destination,
            'travel_date'       => $travel_date ?: null,
            'travel_purpose'    => $travel_purpose,
            'certificate'       => $certificate,
            'city_id'           => $city_id,
            'city_name'         => $city->post_title,
            'selected_vaccines' => $vaccines,
            'appointment_date'  => $appt_date ?: null,
            'time_slot'         => $time_slot,
            'location_type'     => $location,
            'home_address'      => $home_address,
            'previous_vaccines' => $prev_vaccines,
            'notes'             => $notes,
            'status'            => 'new',
            'created_at'        => current_time( 'mysql' ),
        ],
        [ '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ]
    );

    $booking_id = $inserted ? (int) $wpdb->insert_id : 0;
    if ( ! $booking_id ) {
        wp_send_json_error( [ 'message' => 'Booking could not be saved. Please call or WhatsApp us instead.' ] );
    }
    $cards = vaccinepk_booking_cards_save( 'travel', $booking_id, $cards_in );
    vaccinepk_booking_log_typed( $vac );

    vaccinepk_send_travel_booking_emails( [
        'cards'            => $cards,
        'full_name'         => $full_name,
        'f_h_name'          => $f_h_name,
        'phone'             => $phone,
        'email'             => $email,
        'destination'       => $destination,
        'city_name'         => $city->post_title,
        'city_staff_email'  => get_post_meta( $city_id, 'city_staff_email', true ),
        'selected_vaccines' => $vaccines,
        'appointment_date'  => $appt_date,
        'time_slot'         => $time_slot,
        'location'          => $location,
        'home_address'      => $home_address,
        'gender'            => $gender,
        'dob'               => $dob,
        'travel_purpose'    => $travel_purpose,
        'notes'             => $notes,
    ] );

    wp_send_json_success();
}
add_action( 'wp_ajax_submit_travel_booking',        'vaccinepk_submit_travel_booking_ajax' );
add_action( 'wp_ajax_nopriv_submit_travel_booking', 'vaccinepk_submit_travel_booking_ajax' );

function vaccinepk_send_travel_booking_emails( $b ) {
    $admin_email    = vaccinepk_flu_setting( 'admin_notification_email' );
    $location_label = $b['location'] === 'home' ? 'Home Service' : 'Clinic Visit';
    $subject_ref    = 'Travel Booking — ' . $b['full_name'] . ' (' . $b['destination'] . ')';

    $body = "<p><strong>New travel vaccine booking</strong></p><ul>"
        . '<li>Name: ' . esc_html( $b['full_name'] ) . '</li>'
        . '<li>Father / Husband: ' . esc_html( $b['f_h_name'] ) . '</li>'
        . ( $b['gender'] ? '<li>Gender: ' . esc_html( $b['gender'] ) . '</li>' : '' )
        . ( $b['dob'] ? '<li>Date of birth: ' . esc_html( $b['dob'] ) . '</li>' : '' )
        . '<li>Phone: ' . esc_html( $b['phone'] ) . '</li>'
        . '<li>Email: ' . esc_html( $b['email'] ) . '</li>'
        . '<li>Destination: ' . esc_html( $b['destination'] ) . '</li>'
        . ( $b['travel_purpose'] ? '<li>Purpose: ' . esc_html( $b['travel_purpose'] ) . '</li>' : '' )
        . '<li>City: ' . esc_html( $b['city_name'] ) . '</li>'
        . '<li>Vaccines: ' . esc_html( $b['selected_vaccines'] ) . '</li>'
        . '<li>Location: ' . esc_html( $location_label ) . '</li>'
        . ( $b['home_address'] ? '<li>Address: ' . esc_html( $b['home_address'] ) . '</li>' : '' )
        . ( $b['notes'] ? '<li>Notes: ' . nl2br( esc_html( $b['notes'] ) ) . '</li>' : '' )
        . '</ul>';

    $headers = [ 'Content-Type: text/html; charset=UTF-8' ];
    $cx      = vaccinepk_booking_cards_email( $b['cards'] ?? null );
    $body   .= $cx['staff'];

    if ( $admin_email ) wp_mail( $admin_email, $subject_ref, $body, $headers, $cx['attach'] );
    if ( $b['city_staff_email'] ) wp_mail( $b['city_staff_email'], $subject_ref, $body, $headers, $cx['attach'] );

    $customer_body = "<p>Hi " . esc_html( $b['full_name'] ) . ",</p>"
        . "<p>Thanks for booking your travel vaccination with Vaccine.Pk. Here's a summary:</p><ul>"
        . '<li>Destination: ' . esc_html( $b['destination'] ) . '</li>'
        . '<li>Vaccines: ' . esc_html( $b['selected_vaccines'] ) . '</li>'
        . '<li>Location: ' . esc_html( $location_label ) . '</li>'
        . '</ul>' . $cx['customer'] . '<p>Our team will contact you shortly to confirm your appointment slot.</p>';
    wp_mail( $b['email'], 'Your Travel Vaccine Booking — Vaccine.Pk', $customer_body, $headers );
}
