<?php
/**
 * Visit and travel fees, in one place. Spec: PRICING-CALCULATOR-SPEC.md §4.
 * Edited at wp-admin > Settings > Visit fees. Used by the pricing calculator,
 * the booking form's bottom bar and the MMR page.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/** @return int[] one (1 person), few (2-4), many (5-6), travel (average per traveller). 7+ is confirmed by phone. */
function vaccinepk_visit_fees() {
    $fees  = [ 'one' => 1800, 'few' => 2000, 'many' => 3000, 'travel' => 2500 ];
    $saved = get_option( 'vaccinepk_visit_fees' );
    if ( is_array( $saved ) ) {
        foreach ( $fees as $k => $v ) {
            if ( ! empty( $saved[ $k ] ) ) $fees[ $k ] = absint( $saved[ $k ] );
        }
    }
    return $fees;
}

function vaccinepk_visit_fees_sanitize( $in ) {
    $out = vaccinepk_visit_fees();
    foreach ( $out as $k => $v ) {
        $n = is_array( $in ) && isset( $in[ $k ] ) ? (int) $in[ $k ] : 0;
        if ( $n >= 100 && $n <= 100000 ) $out[ $k ] = $n; // blank, negative or a typo keeps the old fee
    }
    return $out;
}

add_action( 'admin_init', function () {
    register_setting( 'vaccinepk_visit_fees', 'vaccinepk_visit_fees', [ 'sanitize_callback' => 'vaccinepk_visit_fees_sanitize' ] );
} );
add_action( 'admin_menu', function () {
    add_options_page( 'Visit fees', 'Visit fees', 'manage_options', 'vaccinepk-visit-fees', 'vaccinepk_visit_fees_page' );
} );

// Pages show the fee in their HTML, so cached copies must go when it changes.
function vaccinepk_visit_fees_purge() { do_action( 'litespeed_purge_all' ); }
add_action( 'add_option_vaccinepk_visit_fees', 'vaccinepk_visit_fees_purge', 10, 0 );
add_action( 'update_option_vaccinepk_visit_fees', 'vaccinepk_visit_fees_purge', 10, 0 );

function vaccinepk_visit_fees_page() {
    if ( ! current_user_can( 'manage_options' ) ) return;
    $rows = [
        'one'    => [ '1 person', 'Also the service charge on the MMR page.' ],
        'few'    => [ '2 to 4 people', 'One fee for the whole visit.' ],
        'many'   => [ '5 to 6 people', 'One fee for the whole visit. 7 or more shows "We\'ll confirm by phone".' ],
        'travel' => [ 'Travel, per traveller', 'Average. Shown as "about", confirmed by phone.' ],
    ];
    $fees = vaccinepk_visit_fees();
    echo '<div class="wrap"><h1>Visit fees</h1><form method="post" action="options.php">';
    settings_fields( 'vaccinepk_visit_fees' );
    echo '<table class="form-table" role="presentation">';
    foreach ( $rows as $k => $r ) {
        printf(
            '<tr><th scope="row"><label for="vf_%1$s">%2$s</label></th><td>Rs <input type="number" min="100" max="100000" required id="vf_%1$s" name="vaccinepk_visit_fees[%1$s]" value="%3$d" class="small-text" style="width:100px"><p class="description">%4$s</p></td></tr>',
            esc_attr( $k ), esc_html( $r[0] ), (int) $fees[ $k ], esc_html( $r[1] )
        );
    }
    echo '</table>';
    submit_button( 'Save fees' );
    echo '</form></div>';
}
