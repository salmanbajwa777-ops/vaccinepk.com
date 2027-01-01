<?php
/**
 * Booking form vaccine finder + old vaccine card photos.
 * Spec: VACCINE-PICKER-SPEC.md (locked v1, 2026-12-24).
 *
 * - vaccinepk_finder_catalogue(): every published vaccine with its in-stock brands and
 *   aliases, embedded in the booking page as JSON; the browser searches it (no request per key).
 * - vaccinepk_booking_vaccines_from_post(): rebuilds the chosen vaccines from IDs (never
 *   trusts names/prices from the browser) into the same "Vaccine - Brand, ..." text as before.
 * - Card photos: checked before the booking row is written, saved after it, into a folder
 *   that refuses direct web access; rows in wp_booking_cards; admins view them through
 *   admin-post.php?action=vaccinepk_card; attached to admin + city-staff emails.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'VACCINEPK_FINDER_CACHE', 'vaccinepk_finder_catalogue_v1' );
define( 'VACCINEPK_CARD_MAX_FILES', 3 );
define( 'VACCINEPK_CARD_MAX_BYTES', 5 * 1024 * 1024 );
define( 'VACCINEPK_VAC_MAX_ITEMS', 10 );

/* --------------------------------------------------------------------------
   1. Catalogue
   -------------------------------------------------------------------------- */

/**
 * @return array[] [ { id, n: name, c: [child|adult|travel], age, a: [[alias, kind label]], b: [[brand_id, name, maker, price]] } ]
 */
function vaccinepk_finder_catalogue() {
    $cached = get_transient( VACCINEPK_FINDER_CACHE );
    if ( is_array( $cached ) ) return $cached;

    $cat_map = [ 'child-vaccines' => 'child', 'adult-vaccines' => 'adult', 'travel-vaccines' => 'travel' ];
    $kinds   = function_exists( 'vaccinepk_alias_kind_labels' ) ? vaccinepk_alias_kind_labels() : [];
    $kinds['misspelling'] = 'Close spelling';
    $kinds['generic']     = 'Also called';
    $kinds['abbreviation'] = 'Short for';

    $out = [];
    try {
        $vaccines = get_posts( [ 'post_type' => 'vaccine', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ] );
        if ( ! $vaccines ) return [];

        // Brands in stock, grouped by parent vaccine (same rule as vaccinepk_render_vaccine_picker).
        $brands_by_vaccine = [];
        foreach ( get_posts( [ 'post_type' => 'brand', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ] ) as $b ) {
            $a = get_post_meta( $b->ID, 'availability', true );
            if ( ! ( $a === '1' || strtolower( (string) $a ) === 'yes' || $a === true ) ) continue;
            if ( ! function_exists( 'pods' ) ) continue;
            $related = pods( 'brand', $b->ID )->field( 'parent_vaccine' );
            if ( ! is_array( $related ) || empty( $related ) ) continue;
            $first = reset( $related );
            $vid   = is_array( $first ) ? (int) ( $first['ID'] ?? 0 ) : (int) $first;
            if ( ! $vid ) continue;
            $brands_by_vaccine[ $vid ][] = [
                (int) $b->ID,
                $b->post_title,
                (string) get_post_meta( $b->ID, 'manufacturer_name', true ),
                (int) round( (float) get_post_meta( $b->ID, 'price', true ) ),
            ];
        }

        $aliases_by_vaccine = [];
        if ( function_exists( 'vaccinepk_alias_rows' ) ) {
            foreach ( vaccinepk_alias_rows() as $row ) {
                $aliases_by_vaccine[ $row['vaccine_id'] ][] = [ $row['alias'], $kinds[ $row['kind'] ] ?? 'Also called' ];
            }
        }

        foreach ( $vaccines as $v ) {
            $cats = [];
            foreach ( wp_get_post_terms( $v->ID, 'vaccine_category', [ 'fields' => 'slugs' ] ) as $slug ) {
                if ( isset( $cat_map[ $slug ] ) ) $cats[] = $cat_map[ $slug ];
            }
            if ( ! $cats ) continue; // flu-only and uncategorised vaccines are not booked on these pages
            $out[] = [
                'id'  => (int) $v->ID,
                'n'   => $v->post_title,
                'c'   => array_values( array_unique( $cats ) ),
                'age' => (string) get_post_meta( $v->ID, '_vaccine_age_range', true ),
                'a'   => $aliases_by_vaccine[ $v->ID ] ?? [],
                'b'   => $brands_by_vaccine[ $v->ID ] ?? [],
            ];
        }
    } catch ( \Throwable $e ) {
        return []; // don't cache a failure
    }

    set_transient( VACCINEPK_FINDER_CACHE, $out, 12 * HOUR_IN_SECONDS );
    return $out;
}

function vaccinepk_finder_flush() {
    delete_transient( VACCINEPK_FINDER_CACHE );
}
add_action( 'save_post_vaccine', 'vaccinepk_finder_flush', 10, 0 );
add_action( 'save_post_brand', 'vaccinepk_finder_flush', 10, 0 );
add_action( 'deleted_post', 'vaccinepk_finder_flush', 10, 0 );
add_action( 'set_object_terms', 'vaccinepk_finder_flush', 10, 0 );
foreach ( [ 'vaccine', 'brand', 'vaccine_alias' ] as $vaccinepk_pod ) {
    add_action( 'pods_api_post_save_pod_item_' . $vaccinepk_pod, 'vaccinepk_finder_flush', 20, 0 );
    add_action( 'pods_api_post_delete_pod_item_' . $vaccinepk_pod, 'vaccinepk_finder_flush', 20, 0 );
}
unset( $vaccinepk_pod );
// Alias admin "Clear cache" / starter loader run through admin-post; clear ours with them.
add_action( 'admin_post_vaccinepk_alias_flush', 'vaccinepk_finder_flush', 1, 0 );
add_action( 'admin_post_vaccinepk_alias_seed', 'vaccinepk_finder_flush', 1, 0 );

/** id => vaccine entry */
function vaccinepk_finder_catalogue_by_id() {
    $by = [];
    foreach ( vaccinepk_finder_catalogue() as $v ) $by[ $v['id'] ] = $v;
    return $by;
}

/** Published vaccine a brand belongs to, or 0. */
function vaccinepk_brand_vaccine_id( $brand_id ) {
    $related = function_exists( 'pods' ) ? pods( 'brand', $brand_id )->field( 'parent_vaccine' ) : null;
    if ( ! is_array( $related ) || empty( $related ) ) return 0;
    $first = reset( $related );
    $id    = is_array( $first ) ? (int) ( $first['ID'] ?? 0 ) : (int) $first;
    return $id && get_post_status( $id ) === 'publish' ? $id : 0;
}

/**
 * Where the Book button of one vaccine goes (COLOUR-RULE-SPEC.md §3). A vaccine given to one
 * group opens that group's form; otherwise /booking/ asks who it is for and passes it on.
 */
function vaccinepk_book_url( $vaccine_id, $brand_id = 0 ) {
    $by = vaccinepk_finder_catalogue_by_id();
    $v  = $by[ (int) $vaccine_id ] ?? null;
    if ( ! $v ) return home_url( '/booking/' );
    $path = count( $v['c'] ) === 1 ? '/book-' . $v['c'][0] . '-vaccination/' : '/booking/';
    return add_query_arg( 'pick', $v['id'] . ( $brand_id ? '-' . (int) $brand_id : '' ), home_url( $path ) );
}

/** The vaccine named in ?pick=ID or ?pick=ID-BRANDID: [ pick, name ], or null if it is not in our list. */
function vaccinepk_picked_vaccine() {
    $raw = $_GET['pick'] ?? '';
    if ( ! is_string( $raw ) || ! preg_match( '/^(\d{1,9})(?:-\d{1,9})?$/D', $raw, $m ) ) return null;
    $by = vaccinepk_finder_catalogue_by_id();
    return isset( $by[ (int) $m[1] ] ) ? [ 'pick' => $raw, 'name' => $by[ (int) $m[1] ]['n'] ] : null;
}

/* --------------------------------------------------------------------------
   2. Chosen vaccines from the POST
   -------------------------------------------------------------------------- */

/**
 * Reads vac[] ("v:{id}:b:{brand_id}", "v:{id}:req", "t:{typed}") and not_sure.
 * @return array { text, count, not_sure, typed: string[] }
 */
function vaccinepk_booking_vaccines_from_post() {
    $raw = isset( $_POST['vac'] ) && is_array( $_POST['vac'] ) ? array_slice( wp_unslash( $_POST['vac'] ), 0, VACCINEPK_VAC_MAX_ITEMS ) : [];
    $by  = vaccinepk_finder_catalogue_by_id();

    $parts = []; $typed = []; $seen = [];
    foreach ( $raw as $item ) {
        $item = (string) $item;
        if ( preg_match( '/^v:(\d+):(?:b:(\d+)|req)$/', $item, $m ) ) {
            $vid = (int) $m[1];
            if ( ! isset( $by[ $vid ] ) || isset( $seen[ $vid ] ) ) continue;
            $seen[ $vid ] = true;
            $label = 'Requested (brand TBC)';
            if ( ! empty( $m[2] ) ) {
                foreach ( $by[ $vid ]['b'] as $b ) {
                    if ( $b[0] === (int) $m[2] ) { $label = $b[1]; break; }
                }
                // brand went out of stock (or isn't this vaccine's): book it as a request
            }
            $parts[] = $by[ $vid ]['n'] . ' - ' . $label;
        } elseif ( strpos( $item, 't:' ) === 0 ) {
            $t = sanitize_text_field( substr( $item, 2 ) );
            $t = function_exists( 'mb_substr' ) ? mb_substr( $t, 0, 100 ) : substr( $t, 0, 100 );
            if ( $t === '' || isset( $seen[ 't:' . strtolower( $t ) ] ) ) continue;
            $seen[ 't:' . strtolower( $t ) ] = true;
            $parts[] = 'Typed: ' . $t;
            $typed[] = $t;
        }
    }

    $not_sure = ! empty( $_POST['not_sure'] );
    $text     = implode( ', ', $not_sure ? array_merge( $parts, [ 'Not sure - check card' ] ) : $parts );

    return [ 'text' => $text, 'count' => count( $parts ), 'not_sure' => $not_sure, 'typed' => $typed ];
}

/** Typed vaccines go to the alias admin's Search Misses list. Call after the booking is saved. */
function vaccinepk_booking_log_typed( $vac ) {
    if ( ! function_exists( 'vaccinepk_log_search_miss' ) ) return;
    foreach ( $vac['typed'] as $t ) {
        try { vaccinepk_log_search_miss( $t ); } catch ( \Throwable $e ) {}
    }
}

/**
 * The shared "vaccines or card" rule for all three handlers. Sends the JSON error itself.
 * @return array checked card files (see vaccinepk_booking_cards_check)
 */
function vaccinepk_booking_require_vaccines_or_card( $vac ) {
    $cards = vaccinepk_booking_cards_check();
    if ( is_wp_error( $cards ) ) {
        wp_send_json_error( [ 'message' => $cards->get_error_message() ] );
    }
    if ( $vac['not_sure'] && ! $cards ) {
        wp_send_json_error( [ 'message' => 'Please upload a photo of the vaccine card so we can check what is due.' ] );
    }
    if ( ! $vac['count'] && ! $vac['not_sure'] ) {
        wp_send_json_error( [ 'message' => 'Please add at least one vaccine, or tick "Not sure" and upload the vaccine card.' ] );
    }
    return $cards;
}

/* --------------------------------------------------------------------------
   3. Card photos: check, save, view
   -------------------------------------------------------------------------- */

function vaccinepk_cards_table_exists() {
    return function_exists( 'vaccinepk_booking_table_exists' ) && vaccinepk_booking_table_exists( 'booking_cards' );
}

/**
 * Validates $_FILES['card'] before anything is written.
 * @return array|WP_Error [ [ tmp, ext, size ] ]
 */
function vaccinepk_booking_cards_check() {
    if ( empty( $_FILES['card'] ) || ! is_array( $_FILES['card']['name'] ) ) return [];

    $f   = $_FILES['card'];
    $ok  = [];
    $ext = [ 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp' ];

    foreach ( array_keys( $f['name'] ) as $i ) {
        $err = (int) $f['error'][ $i ];
        if ( $err === UPLOAD_ERR_NO_FILE ) continue;
        if ( count( $ok ) >= VACCINEPK_CARD_MAX_FILES ) {
            return new WP_Error( 'cards', 'Please upload up to ' . VACCINEPK_CARD_MAX_FILES . ' card photos.' );
        }
        if ( $err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE || (int) $f['size'][ $i ] > VACCINEPK_CARD_MAX_BYTES ) {
            return new WP_Error( 'cards', 'A card photo is too large. Please use a photo under 5 MB.' );
        }
        if ( $err !== UPLOAD_ERR_OK || ! is_uploaded_file( $f['tmp_name'][ $i ] ) ) {
            return new WP_Error( 'cards', 'A card photo did not upload. Please try again.' );
        }
        $mime = function_exists( 'wp_get_image_mime' ) ? wp_get_image_mime( $f['tmp_name'][ $i ] ) : '';
        $info = @getimagesize( $f['tmp_name'][ $i ] );
        if ( ! $mime || ! isset( $ext[ $mime ] ) || ! $info ) {
            return new WP_Error( 'cards', 'Card photos must be JPG, PNG or WebP pictures.' );
        }
        $ok[] = [ 'tmp' => $f['tmp_name'][ $i ], 'ext' => $ext[ $mime ], 'size' => (int) $f['size'][ $i ] ];
    }
    return $ok;
}

/** Base folder; created with deny-all rules on first use. */
function vaccinepk_cards_base_dir() {
    $base = trailingslashit( wp_upload_dir( null, false )['basedir'] ) . 'vaccine-cards';
    if ( ! is_dir( $base ) ) wp_mkdir_p( $base );
    if ( ! file_exists( $base . '/.htaccess' ) ) {
        @file_put_contents( $base . '/.htaccess',
            "# Vaccine card photos: never served directly (admin-post.php?action=vaccinepk_card streams them)\n"
            . "<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n"
            . "<IfModule !mod_authz_core.c>\nOrder allow,deny\nDeny from all\n</IfModule>\n"
            . "Options -Indexes\n" );
    }
    if ( ! file_exists( $base . '/index.php' ) ) @file_put_contents( $base . '/index.php', "<?php // Silence.\n" );
    return $base;
}

/**
 * Saves checked files for a booking that already exists.
 * @return array { saved: [ [id, abs] ], failed: int }
 */
function vaccinepk_booking_cards_save( $type, $booking_id, $cards ) {
    $res = [ 'saved' => [], 'failed' => 0 ];
    if ( ! $cards ) return $res;
    if ( ! $booking_id || ! vaccinepk_cards_table_exists() ) { $res['failed'] = count( $cards ); return $res; }

    global $wpdb;
    $base = vaccinepk_cards_base_dir();
    $sub  = current_time( 'Y' ) . '/' . current_time( 'm' );
    wp_mkdir_p( $base . '/' . $sub );

    foreach ( $cards as $c ) {
        $rel = 'vaccine-cards/' . $sub . '/' . wp_generate_password( 32, false ) . '.' . $c['ext'];
        $abs = dirname( $base ) . '/' . $rel;
        if ( ! @move_uploaded_file( $c['tmp'], $abs ) ) { $res['failed']++; continue; }
        @chmod( $abs, 0640 );
        $okrow = $wpdb->insert( $wpdb->prefix . 'booking_cards', [
            'booking_type' => $type,
            'booking_id'   => (int) $booking_id,
            'file_path'    => $rel,
            'file_size'    => $c['size'],
            'created_at'   => current_time( 'mysql' ),
        ], [ '%s', '%d', '%s', '%d', '%s' ] );
        if ( ! $okrow ) { @unlink( $abs ); $res['failed']++; continue; }
        $res['saved'][] = [ 'id' => (int) $wpdb->insert_id, 'abs' => $abs ];
    }
    return $res;
}

/** Email additions. @return array { staff: html, customer: html, attach: abs paths[] } */
function vaccinepk_booking_cards_email( $cards ) {
    $out = [ 'staff' => '', 'customer' => '', 'attach' => [] ];
    if ( ! $cards || ( ! $cards['saved'] && ! $cards['failed'] ) ) return $out;

    $n = count( $cards['saved'] );
    $links = [];
    foreach ( $cards['saved'] as $i => $s ) {
        $links[] = '<a href="' . esc_url( admin_url( 'admin-post.php?action=vaccinepk_card&id=' . $s['id'] ) ) . '">Photo ' . ( $i + 1 ) . '</a>';
        $out['attach'][] = $s['abs'];
    }
    $out['staff'] = '<p><strong>Old vaccine card photos: ' . $n . '</strong>'
        . ( $n ? ' (attached; admin view: ' . implode( ', ', $links ) . ')' : '' )
        . ( $cards['failed'] ? '<br><span style="color:#c62828;">' . (int) $cards['failed'] . ' photo(s) failed to upload. Ask the client to WhatsApp the card.</span>' : '' )
        . '</p>';
    if ( $n ) $out['customer'] = '<p>Card photos received: ' . $n . '</p>';
    return $out;
}

function vaccinepk_card_view() {
    if ( ! current_user_can( 'manage_options' ) ) wp_die( 'Not allowed.', 403 );
    $id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
    global $wpdb;
    $rel = $id && vaccinepk_cards_table_exists()
        ? $wpdb->get_var( $wpdb->prepare( "SELECT file_path FROM {$wpdb->prefix}booking_cards WHERE id = %d", $id ) )
        : null;
    $root = realpath( trailingslashit( wp_upload_dir( null, false )['basedir'] ) . 'vaccine-cards' );
    $abs  = $rel ? realpath( trailingslashit( wp_upload_dir( null, false )['basedir'] ) . $rel ) : false;
    if ( ! $abs || ! $root || strpos( $abs, $root . DIRECTORY_SEPARATOR ) !== 0 || ! is_file( $abs ) ) wp_die( 'Photo not found.', 404 );

    $mime = wp_get_image_mime( $abs );
    if ( ! in_array( $mime, [ 'image/jpeg', 'image/png', 'image/webp' ], true ) ) wp_die( 'Photo not found.', 404 );
    nocache_headers();
    header( 'Content-Type: ' . $mime );
    header( 'Content-Length: ' . filesize( $abs ) );
    header( 'Content-Disposition: inline; filename="vaccine-card-' . $id . '.' . pathinfo( $abs, PATHINFO_EXTENSION ) . '"' );
    header( 'X-Content-Type-Options: nosniff' );
    readfile( $abs );
    exit;
}
add_action( 'admin_post_vaccinepk_card', 'vaccinepk_card_view' );
add_action( 'admin_post_nopriv_vaccinepk_card', function () { auth_redirect(); } );

/* --------------------------------------------------------------------------
   4. Finder markup (one per page; the template's script drives it)
   -------------------------------------------------------------------------- */

function vaccinepk_render_vaccine_finder( $category ) {
    $json = wp_json_encode( [ 'type' => $category, 'v' => vaccinepk_finder_catalogue() ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE );
    ob_start(); ?>
<div class="vf" id="vf">
    <script type="application/json" id="vfData"><?php echo $json; // phpcs:ignore -- hex-escaped JSON ?></script>
    <div id="vfFinder">
        <div class="vf-sh"><button type="button" id="vfBack">&larr; Back</button><b>Find a vaccine</b></div>
        <div class="vf-search">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" id="vfQ" enterkeyhint="search" autocomplete="off" placeholder="Search: hexa, penta, typhoid…" aria-label="Search vaccines" aria-controls="vfRes">
        </div>
        <div id="vfRes" role="listbox" aria-label="Vaccines found"></div>
    </div>
    <div id="vfList"></div>
    <p id="vfCheck" style="font-size:14px;margin:8px 0 0;" hidden>Your vaccine check result will be sent with this booking.</p>
    <button type="button" class="vf-more" id="vfMore">+ Add another vaccine</button>
    <label class="vf-unsure"><input type="checkbox" id="vfUnsure" name="not_sure" value="1"> <span>Not sure which vaccines are due? Tick this and upload the old card below. We'll tell you what's due.</span></label>
    <div class="vf-err" id="vfErr">Add at least one vaccine, or tick "Not sure" and upload the card.</div>

    <div class="vb-sec">Old vaccine card <span class="vb-opt" id="vfCardReq">(optional)</span></div>
    <div class="vf-cam">
        <label><input type="file" id="vfCam" accept="image/*" capture="environment"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>Take photo<small>Opens camera</small></label>
        <label><input type="file" id="vfGal" accept="image/jpeg,image/png,image/webp" multiple><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 17-5-5-9 8"/></svg>From gallery<small>Up to 3 photos</small></label>
    </div>
    <p class="vf-hint">Front and back is fine.</p>
    <div id="vfThumbs"></div>
    <div class="vf-err" id="vfCardErr"></div>
</div>
<?php
    return ob_get_clean();
}
