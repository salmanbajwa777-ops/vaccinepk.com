<?php
/**
 * Data for /vaccine-check. Spec: VACCINE-CHECK-SPEC.md §5 and §6.
 *
 * Dose ages, gaps and Doctor 1's recommended ages come from VaccineAPI (edited in VacAdmin).
 * WP-Cron fetches them twice a day, checks them and keeps the last good copy in an option.
 * inc/vaccine-check-doses.json lists the doses the page uses and is the fallback copy.
 * Only numbers are kept: the API answer also holds the doctor's contact details.
 */

if ( ! defined( 'ABSPATH' ) ) exit;
const VACCINEPK_CHECK_HIDDEN = true; // hidden from Google until the owner approves the page; then set to false

define( 'VACCINEPK_CHECK_API', 'https://myapi.vaccinationcentre.com/api/DoctorSchedule/1' );
define( 'VACCINEPK_CHECK_OPTION', 'vaccinepk_check_doses' );       // [ 'at' => time, 'doses' => [...] ]
define( 'VACCINEPK_CHECK_FAILED', 'vaccinepk_check_failed' );      // [ 'since' => time, 'mailed' => time ]

/** @return array key => [ [ dose ID, min age, max age, min gap, Doctor 1 age ], ... ] */
function vaccinepk_check_fallback() {
    $d = json_decode( (string) file_get_contents( get_template_directory() . '/inc/vaccine-check-doses.json' ), true );
    return is_array( $d ) ? $d : [];
}

function vaccinepk_check_doses() {
    $saved = get_option( VACCINEPK_CHECK_OPTION );
    return is_array( $saved ) && ! empty( $saved['doses'] ) ? $saved['doses'] : vaccinepk_check_fallback();
}

/** An age or gap code calculateDate() in the API understands, or a plain number of days. */
function vaccinepk_check_code_ok( $c ) {
    if ( ! is_int( $c ) || $c < 0 ) return false;
    // 401-460 and 462 = months, 3001-3020 = years, the list = special codes and day counts above 3020
    return $c <= 460 || ( $c >= 462 && $c <= 3020 ) || in_array( $c, [ 3101, 3285, 3650, 3833, 4109, 4110, 4113, 4114, 4164 ], true );
}

/**
 * Turns the API rows into the page's dose list. Returns a string (the reason) if anything looks wrong,
 * so a bad edit or a changed API never replaces a good copy.
 */
function vaccinepk_check_build( $rows ) {
    if ( ! is_array( $rows ) ) return 'no rows';
    $by = [];
    foreach ( $rows as $r ) {
        if ( isset( $r['DoseId'], $r['Dose']['Id'], $r['GapInDays'] ) ) $by[ (int) $r['DoseId'] ] = $r;
    }
    $out = [];
    foreach ( vaccinepk_check_fallback() as $key => $list ) {
        $doses = []; $off = false;
        foreach ( $list as $i => $row ) {
            $id = (int) $row[0];
            if ( empty( $by[ $id ] ) ) return "dose $id ($key) is missing";
            $r = $by[ $id ]; $d = $r['Dose'];
            // Tdap 2 and 3 are off for Doctor 1 but needed for late starters (spec 5.3, no. 2).
            $on = ( $r['IsActive'] ?? null ) !== false || ( $key === 'tdap' && $i > 0 );
            if ( ! $on ) { $off = true; continue; }
            if ( $off && $key !== 'tdap' ) return "dose $id ($key) is on but an earlier dose is off";
            $new = [ $id, $d['MinAge'] ?? null, $d['MaxAge'] ?? null, $d['MinGap'] ?? null, $r['GapInDays'] ];
            foreach ( [ 1, 2, 3, 4 ] as $n ) {
                $blank_ok = $n === 2 || $n === 3;
                if ( $new[ $n ] === null ? ! $blank_ok : ! vaccinepk_check_code_ok( $new[ $n ] ) ) return "dose $id ($key) has a wrong age or gap";
            }
            $doses[] = $new;
        }
        if ( $key === 'tdap' && $off ) $doses = [];   // Tdap 1 switched off: leave the vaccine out
        // The catch-up rules need these courses whole.
        if ( ( $key === 'pcv' && count( $doses ) !== 4 ) || ( $key === 'combo' && count( $doses ) < 4 ) ) return "$key has a dose switched off";
        if ( in_array( $key, [ 'flu', 'vita', 'typ' ], true ) && $doses && empty( $doses[0][3] ) ) return "$key has no repeat gap";
        $out[ $key ] = $doses;
    }
    return $out;
}

function vaccinepk_check_refresh() {
    $res  = wp_remote_get( VACCINEPK_CHECK_API, [ 'timeout' => 20 ] );
    $body = ! is_wp_error( $res ) && wp_remote_retrieve_response_code( $res ) === 200 ? json_decode( wp_remote_retrieve_body( $res ), true ) : null;
    $new  = is_array( $body ) ? vaccinepk_check_build( $body['ResponseData'] ?? null ) : 'the API did not answer';

    if ( is_array( $new ) ) {
        delete_option( VACCINEPK_CHECK_FAILED );
        $changed = $new != vaccinepk_check_doses();
        update_option( VACCINEPK_CHECK_OPTION, [ 'at' => time(), 'doses' => $new ], false );
        if ( $changed ) do_action( 'litespeed_purge_all' ); // the values are in the page's HTML
        return true;
    }

    // Keep the last good copy. Tell the site admin after a day of failures, then once a week.
    $f = get_option( VACCINEPK_CHECK_FAILED );
    if ( ! is_array( $f ) ) $f = [ 'since' => time(), 'mailed' => 0 ];
    if ( time() - $f['since'] > DAY_IN_SECONDS && time() - $f['mailed'] > WEEK_IN_SECONDS ) {
        $f['mailed'] = time();
        wp_mail( get_option( 'admin_email' ), 'Vaccine check: ages not updating',
            "The vaccine check page can't read new ages from VacAdmin.\n\nReason: $new\nSince: " . wp_date( 'j M Y, g:i a', $f['since'] ) . "\n\nThe page still works with the last good values." );
    }
    update_option( VACCINEPK_CHECK_FAILED, $f, false );
    return $new;
}
add_action( 'vaccinepk_check_refresh_event', 'vaccinepk_check_refresh' );
add_action( 'init', function () {
    if ( ! wp_next_scheduled( 'vaccinepk_check_refresh_event' ) ) wp_schedule_event( time(), 'twicedaily', 'vaccinepk_check_refresh_event' );
} );

/**
 * Website vaccine and brand for each vaccine (spec §7). No entry = not sold on the website, sent as typed text.
 * A vaccine that has left the catalogue also falls back to text.
 */
function vaccinepk_check_booking_map() {
    $map = [
        'combo' => [ 117, 335 ], 'rota' => [ 57, 165 ], 'pcv'  => [ 58, 159 ],  'men'  => [ 121, 271 ],
        'typ'   => [ 55, 169 ],  'cp'   => [ 237, 180 ], 'chol' => [ 296, 273 ], 'hepa' => [ 123, 177 ],
        'mmr'   => [ 238, 151 ], 'tdap' => [ 298, 272 ], 'flu'  => [ 120, 330 ],
        'bcg'   => [ 53, 0 ],    'opv0' => [ 56, 0 ],    'hepb0' => [ 54, 0 ],
    ];
    $cat = vaccinepk_finder_catalogue_by_id();
    return array_filter( $map, function ( $m ) use ( $cat ) { return isset( $cat[ $m[0] ] ); } );
}

/** Prints a theme script inline, so page-speed plugins can't reorder it (same as vaccinepk_search_js). */
function vaccinepk_check_js( $file ) {
    echo "<script>\n";
    readfile( get_template_directory() . '/assets/js/' . $file );
    echo "</script>\n";
}

/** Vaccine names for the emails. Same names as in vaccine-check-engine.js (the test compares them). */
function vaccinepk_check_names() {
    return [
        'bcg' => 'BCG', 'opv0' => 'Polio drops at birth', 'hepb0' => 'Hepatitis B at birth', 'combo' => '6-in-1', 'pcv' => 'Pneumococcal',
        'rota' => 'Rotavirus', 'flu' => 'Flu', 'vita' => 'Vitamin A', 'mr' => 'Measles-Rubella (MR)', 'typ' => 'Typhoid',
        'men' => 'Meningococcal (ACWY)', 'cp' => 'Chickenpox', 'chol' => 'Cholera', 'hepa' => 'Hepatitis A', 'mmr' => 'MMR', 'tdap' => 'Tdap', 'hpv' => 'HPV',
    ];
}

/**
 * The check result posted with a child booking, as HTML for the staff and customer emails.
 * Only codes, small numbers and dates are accepted, never text, so the form can't be used to email someone else's words.
 */
function vaccinepk_check_email( $form_dob, $form_gender ) {
    $none = [ 'staff' => '', 'customer' => '' ];
    $raw  = isset( $_POST['vaccine_check'] ) && is_string( $_POST['vaccine_check'] ) ? wp_unslash( $_POST['vaccine_check'] ) : '';
    if ( $raw === '' || strlen( $raw ) > 8000 ) return $none;
    $c = json_decode( $raw, true );
    if ( ! is_array( $c ) || ! is_array( $c['a'] ?? null ) || ! is_array( $c['r'] ?? null ) || count( $c['r'] ) > 60 ) return $none;

    $names = vaccinepk_check_names();
    $date  = function ( $s ) { // "2025-11-20" to "20 Nov 2025", anything else to ''
        return is_string( $s ) && preg_match( '/^(\d{4})-(\d\d)-(\d\d)$/D', $s, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] )
            ? gmdate( 'j M Y', gmmktime( 0, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1] ) ) : '';
    };
    $int   = function ( $n ) { return is_int( $n ) && $n >= 0 && $n <= 9 ? $n : 0; };
    $born  = $date( $c['dob'] ?? null );
    $girl  = ( $c['g'] ?? '' ) === 'Female';
    if ( ! $born ) return $none;

    $rows = [];
    foreach ( $c['r'] as $r ) {
        if ( ! is_array( $r ) || count( $r ) !== 6 || ! is_string( $r[0] ?? null ) || ! is_string( $r[1] ?? null ) || ! isset( $names[ $r[1] ] ) ) continue;
        list( $group, $key, $no, $of, $when, $about ) = array_values( $r );
        $no    = $int( $no ); $of = $int( $of ); $when = $date( $when );
        $five  = $key === 'combo' && $no === 5;
        $label = $five ? 'DTaP booster (5 years)' : $names[ $key ] . ( $of > 1 ? ', dose ' . $no . ' of ' . ( $key === 'combo' ? 4 : $of ) : '' );
        switch ( $group ) {
            case 'overdue': $label .= $when ? ' (since ' . $when . ')' : ''; break;
            case 'due':     break;
            case 'coming':  $label .= $when ? ': ' . ( $about ? 'about ' : '' ) . $when : ': date to confirm'; break;
            case 'unsure':  $label .= $about ? ': 1 dose given, may need 1 more depending on the brand and age' : ': not sure, check the card'; break;
            case 'ask':     $label .= ': not given at birth, doctor to advise'; break;
            case 'late':    $label .= $when ? ': too old to start (limit was ' . $when . ')' : ': too old to start'; break;
            default:        continue 2;
        }
        $rows[ $group ][] = $label;
    }
    $list = function ( $title, $items ) {
        return $items ? '<p><strong>' . esc_html( $title ) . '</strong></p><ul><li>' . implode( '</li><li>', array_map( 'esc_html', $items ) ) . '</li></ul>' : '';
    };
    $get   = function ( $g ) use ( $rows ) { return $rows[ $g ] ?? []; };
    $doubt = array_merge( $get( 'unsure' ), $get( 'ask' ) );
    $next  = $get( 'overdue' ) || $get( 'due' ) ? 'Coming up, if the vaccines above are given today' : 'Coming up';

    $said = [];
    foreach ( $names as $key => $name ) {
        $a = $c['a'][ $key ] ?? null;
        if ( ! is_array( $a ) || count( $a ) !== 3 ) continue;
        list( $n, $last, $epi ) = array_values( $a );
        $last = $date( $last );
        if ( $n === 'had' ) $t = 'had the disease';
        elseif ( $n === 'unsure' ) $t = 'not sure';
        elseif ( ! is_int( $n ) || $n < 0 || $n > 9 ) continue;
        elseif ( in_array( $key, [ 'flu', 'vita', 'typ' ], true ) ) $t = $n ? 'yes, recent dose' : 'no recent dose';
        else $t = $n === 1 ? '1 dose' : $n . ' doses';
        if ( is_int( $n ) && $n > 0 && ! in_array( $key, [ 'bcg', 'opv0', 'hepb0', 'hpv' ], true ) )
            $t .= $last ? ', last ' . ( $epi ? 'about ' . $last . ' (usual EPI date, not from the card)' : $last ) : ', date not known';
        $said[] = $name . ': ' . $t;
    }
    if ( ! $rows && ! $said ) return $none;

    $same  = $c['dob'] === $form_dob && ( $girl ? 'Female' : 'Male' ) === $form_gender;
    $staff = '<hr><p><strong>Vaccine check result</strong> (worked out from the parent\'s answers, not checked by a doctor)</p>'
        . ( $same ? '' : '<p style="color:#c62828;">The check was done for a ' . ( $girl ? 'girl' : 'boy' ) . ' born ' . esc_html( $born ) . '. The booking form says something else, so this result may not fit this child.</p>' )
        . $list( 'Overdue', $get( 'overdue' ) ) . $list( 'Due now', $get( 'due' ) ) . $list( $next, $get( 'coming' ) )
        . $list( 'Needs checking', $doubt ) . $list( 'Too old for', $get( 'late' ) ) . $list( 'Parent\'s answers', $said );
    $customer = $same && $rows
        ? '<hr><p><strong>Your vaccine check result</strong></p>' . $list( 'Overdue', $get( 'overdue' ) ) . $list( 'Due now', $get( 'due' ) )
            . $list( $next, $get( 'coming' ) ) . $list( 'Our doctor will check these with you', $doubt )
            . '<p>This is based on the answers you gave. Our doctor confirms every vaccine before it\'s given, and dates may change. Please bring the vaccine card.</p>'
        : '';
    return [ 'staff' => $staff, 'customer' => $customer ];
}

/** Leaves the page out of the sitemap while it is hidden from search engines. */
add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $post_type ) {
    if ( VACCINEPK_CHECK_HIDDEN && $post_type === 'page' && ( $p = get_page_by_path( 'vaccine-check' ) ) )
        $args['post__not_in'] = array_merge( $args['post__not_in'] ?? [], [ $p->ID ] );
    return $args;
}, 10, 2 );
