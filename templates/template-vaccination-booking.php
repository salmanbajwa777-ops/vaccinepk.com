<?php
/**
 * Template Name: Vaccination Booking (Category Page)
 * Description: Dedicated full-page booking form for one vaccination category
 * (child/adult/travel). The page slug decides which category renders — see
 * $slug_to_category below. Submits via AJAX to functions.php section 15
 * (vaccinepk_submit_{category}_booking_ajax), the same admin+city-staff+
 * client email pattern as the /flu page (functions.php section 14), rather
 * than the old Contact Form 7 forms (posts 30/31/33 — left in place,
 * unlinked, in case of rollback).
 */
get_header();

$slug_to_category = [
    'book-child-vaccination'  => 'child',
    'book-adult-vaccination'  => 'adult',
    'book-travel-vaccination' => 'travel',
];

$category_labels = [
    'child'  => 'Child Vaccination',
    'adult'  => 'Adult Vaccination',
    'travel' => 'Travel Vaccination',
];

$category_icons = [
    'child'  => 'heart-pulse-fill',
    'adult'  => 'person-hearts',
    'travel' => 'airplane-fill',
];

$category_subs = [
    'child'  => 'Complete immunization schedule for infants and children following WHO & EPI guidelines.',
    'adult'  => 'Essential immunizations for adults including boosters and preventive vaccines.',
    'travel' => 'Pre-travel immunizations for domestic and international destinations.',
];

$slug     = get_post_field( 'post_name', get_the_ID() );
$category = $slug_to_category[ $slug ] ?? 'child';

$cities = get_posts( [ 'post_type' => 'city', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'title', 'order' => 'ASC' ] );
$nonce  = wp_create_nonce( 'vaccination_booking_nonce' );
?>

<!-- ================= PAGE HEADER ================= -->
<section class="page-header" style="background: linear-gradient(160deg, var(--color-navy) 0%, #0e3446 55%, var(--color-navy) 100%); padding: 60px 0 40px; position: relative; overflow: hidden;">
    <div style="position: absolute; top: -50%; right: -10%; width: 500px; height: 500px; background: radial-gradient(circle, rgba(201, 162, 75, 0.14) 0%, transparent 70%); border-radius: 50%;"></div>
    <div style="position: absolute; bottom: -30%; left: -5%; width: 400px; height: 400px; background: radial-gradient(circle, rgba(107, 182, 63, 0.12) 0%, transparent 70%); border-radius: 50%;"></div>

    <div class="container" style="position: relative; z-index: 1;">
        <div class="row">
            <div class="col-lg-8 mx-auto text-center">
                <nav aria-label="breadcrumb" class="mb-3">
                    <ol class="breadcrumb justify-content-center" style="background: transparent;">
                        <li class="breadcrumb-item"><a href="<?php echo home_url(); ?>" style="color: var(--color-sub-on-blue); text-decoration: none;"><i class="bi bi-house-fill"></i> Home</a></li>
                        <li class="breadcrumb-item"><a href="<?php echo home_url( '/booking' ); ?>" style="color: var(--color-sub-on-blue); text-decoration: none;">Book Vaccination</a></li>
                        <li class="breadcrumb-item active" aria-current="page" style="color: var(--color-ivory);"><?php echo esc_html( $category_labels[ $category ] ); ?></li>
                    </ol>
                </nav>
                <div class="mb-3">
                    <i class="bi bi-<?php echo esc_attr( $category_icons[ $category ] ); ?>" style="font-size: 44px; color: var(--color-gold);"></i>
                </div>
                <h1 class="fw-bold mb-3" style="font-family: var(--font-display); font-size: 2rem; color: var(--color-ivory);"><?php echo esc_html( $category_labels[ $category ] ); ?> Booking</h1>
                <p class="mb-0" style="color: var(--color-sub-on-blue); max-width: 56ch; margin-inline: auto;"><?php echo esc_html( $category_subs[ $category ] ); ?></p>
            </div>
        </div>
    </div>
</section>

<!-- ================= BOOKING FORM ================= -->
<section class="py-5" style="background: var(--color-ivory);">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div id="vb-form-wrap">
                    <form class="wpcf7-form" id="vbBookingForm">
                        <input type="hidden" name="action" value="submit_<?php echo esc_attr( $category ); ?>_booking">
                        <input type="hidden" name="nonce" value="<?php echo esc_attr( $nonce ); ?>">

                        <?php /* Patient type: switching opens that type's own booking page; the
                                 finder script carries name, phone, email, vaccines and card photos over. */ ?>
                        <div class="vb-sec">Who is the vaccine for?*</div>
                        <div class="vb-choices vb-ptype mb-3" id="vbType">
                            <?php foreach ( [ 'child' => 'Child', 'adult' => 'Adult', 'travel' => 'Travel' ] as $t_key => $t_label ) : ?>
                                <input type="radio" name="vb_type" id="vbType_<?php echo esc_attr( $t_key ); ?>" value="<?php echo esc_attr( $t_key ); ?>" data-url="<?php echo esc_url( home_url( '/book-' . $t_key . '-vaccination/' ) ); ?>"<?php checked( $category, $t_key ); ?>><label for="vbType_<?php echo esc_attr( $t_key ); ?>"><?php echo esc_html( $t_label ); ?></label>
                            <?php endforeach; ?>
                        </div>

                        <?php if ( $category === 'child' ) : ?>
                            <div class="vb-sec">Child</div>
                            <div class="row">
                                <div class="col-12 mb-3">
                                    <label>Child's Name*</label>
                                    <input type="text" name="child_name" class="form-control" placeholder="Enter child's name" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Gender*</label>
                                    <div class="vb-choices vb-gender">
                                        <input type="radio" name="gender" id="vbGenderM" value="Male" required><label for="vbGenderM">Male</label>
                                        <input type="radio" name="gender" id="vbGenderF" value="Female"><label for="vbGenderF">Female</label>
                                        <input type="radio" name="gender" id="vbGenderO" value="Other"><label for="vbGenderO">Other</label>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Child's Date of Birth*</label>
                                    <input type="date" name="child_dob" class="form-control" max="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" required>
                                </div>
                            </div>

                            <div class="vb-sec">Parent</div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label>Parent Name*</label>
                                    <input type="text" name="parent_name" class="form-control" placeholder="Enter full name" autocomplete="name" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Phone Number*</label>
                                    <input type="tel" name="phone" class="form-control" placeholder="03XX XXXXXXX" inputmode="tel" autocomplete="tel" required>
                                </div>
                                <div class="col-12 mb-3">
                                    <label>Email Address*</label>
                                    <input type="email" name="email" class="form-control" placeholder="your@email.com" autocomplete="email" required>
                                </div>
                            </div>

                            <div class="vb-sec">City*</div>
                            <div class="vb-choices vb-cities mb-3">
                                <?php foreach ( $cities as $i => $city ) : $cid = 'vbCity' . (int) $city->ID; ?>
                                    <input type="radio" name="city_id" id="<?php echo esc_attr( $cid ); ?>" value="<?php echo esc_attr( $city->ID ); ?>"<?php echo $i === 0 ? ' required' : ''; ?>><label for="<?php echo esc_attr( $cid ); ?>"><?php echo esc_html( $city->post_title ); ?></label>
                                <?php endforeach; ?>
                            </div>

                            <div class="vb-sec">Vaccines*</div>
                            <div class="mb-4">
                                <?php echo vaccinepk_render_vaccine_finder( 'child' ); ?>
                            </div>

                            <div class="vb-sec">Visit</div>
                            <div class="vb-choices vb-two mb-3">
                                <?php /* value stays "Home Service": the server and the site-wide address script key off it */ ?>
                                <input type="radio" name="location" id="vbLocClinic" value="Clinic Visit" required><label for="vbLocClinic">Clinic Visit</label>
                                <input type="radio" name="location" id="vbLocHome" value="Home Service"><label for="vbLocHome">Home Visit</label>
                            </div>
                            <div class="home-address-wrap mb-3" id="vbHomeAddress">
                                <label>Home Address*</label>
                                <textarea name="home_address" class="address-box form-control" rows="3" placeholder="House, Street, Area..."></textarea>
                                <p class="home-address-hint">🏠 Our staff will visit this address.</p>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label>Preferred Appointment Date <span class="vb-opt">(optional)</span></label>
                                    <input type="date" name="appointment_date" class="form-control" data-native="1" min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Preferred Time Slot*</label>
                                    <?php echo vaccinepk_render_time_slot_select(); ?>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label>Additional Notes <span class="vb-opt">(optional)</span></label>
                                <textarea name="notes" class="form-control" rows="4" placeholder="Any allergies, medical conditions, or special requirements..."></textarea>
                            </div>

                        <?php elseif ( $category === 'adult' ) : ?>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label>Patient's Full Name*</label>
                                    <input type="text" name="full_name" class="form-control" placeholder="Enter your full name" autocomplete="name" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Father / Husband Name*</label>
                                    <input type="text" name="f_h_name" class="form-control" placeholder="Enter your father/husband name" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Phone Number*</label>
                                    <input type="tel" name="phone" class="form-control" placeholder="03XX XXXXXXX" inputmode="tel" autocomplete="tel" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Gender*</label>
                                    <select name="gender" class="form-control" required>
                                        <option value="">Select</option>
                                        <option>Male</option><option>Female</option><option>Other</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label>Email Address*</label>
                                    <input type="email" name="email" class="form-control" placeholder="your@email.com" autocomplete="email" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Age*</label>
                                    <input type="number" name="age" min="18" max="100" class="form-control" placeholder="18" required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label>Preferred Appointment Date*</label>
                                    <input type="date" name="appointment_date" class="form-control" data-native="1" min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>City*</label>
                                    <select name="city_id" class="form-control" required>
                                        <option value="">Select city</option>
                                        <?php foreach ( $cities as $city ) : ?>
                                            <option value="<?php echo esc_attr( $city->ID ); ?>"><?php echo esc_html( $city->post_title ); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="vb-sec">Vaccines*</div>
                            <div class="mb-4">
                                <?php echo vaccinepk_render_vaccine_finder( 'adult' ); ?>
                            </div>
                            <div class="mb-3">
                                <label>Do you have any chronic health conditions?</label>
                                <?php echo vaccinepk_render_yes_no_radio( 'health_condition', 'No', 'Yes (please specify in notes)' ); ?>
                            </div>
                            <div class="mb-3">
                                <label>Are you currently taking any medications?</label>
                                <?php echo vaccinepk_render_yes_no_radio( 'medications', 'No', 'Yes (please specify in notes)' ); ?>
                            </div>
                            <div class="mb-3">
                                <label>Preferred Location*</label>
                                <?php echo vaccinepk_render_location_radio(); ?>
                            </div>
                            <div class="home-address-wrap mb-3">
                                <label>Delivery Address <span style="color:#ef4444;">*</span></label>
                                <textarea name="home_address" class="address-box form-control" rows="3" placeholder="House, Street, City..."></textarea>
                                <p class="home-address-hint">📍 Our staff will provide services at this address.</p>
                            </div>
                            <div class="mb-3">
                                <label>Preferred Time Slot*</label>
                                <?php echo vaccinepk_render_time_slot_select(); ?>
                            </div>
                            <div class="mb-3">
                                <label>Additional Notes</label>
                                <textarea name="notes" class="form-control" rows="4" placeholder="Medical conditions, allergies, medications, or special requirements..."></textarea>
                            </div>

                        <?php else : /* travel */ ?>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label>Traveller's Full Name (as per passport/NIC)*</label>
                                    <input type="text" name="full_name" class="form-control" placeholder="Enter your full name" autocomplete="name" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Father / Husband Name*</label>
                                    <input type="text" name="f_h_name" class="form-control" placeholder="Enter your father/husband name" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Phone Number*</label>
                                    <input type="tel" name="phone" class="form-control" placeholder="03XX XXXXXXX" inputmode="tel" autocomplete="tel" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Gender*</label>
                                    <select name="gender" class="form-control" required>
                                        <option value="">Select</option>
                                        <option>Male</option><option>Female</option><option>Other</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label>Email Address*</label>
                                    <input type="email" name="email" class="form-control" placeholder="your@email.com" autocomplete="email" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Date of Birth*</label>
                                    <input type="date" name="dob" class="form-control" required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label>Passport/NIC Number*</label>
                                    <input type="text" name="passport" class="form-control" placeholder="Enter passport/NIC number" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Destination Country*</label>
                                    <input type="text" name="destination" class="form-control" placeholder="e.g., Saudi Arabia, UK, USA" required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label>Travel Date*</label>
                                    <input type="date" name="travel_date" class="form-control" data-native="1" min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Preferred Appointment Date*</label>
                                    <input type="date" name="appointment_date" class="form-control" data-native="1" min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" required>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label>Purpose of Travel*</label>
                                    <select name="travel_purpose" class="form-control" required>
                                        <option value="">Select</option>
                                        <option>Tourism</option><option>Business</option><option>Hajj/Umrah</option>
                                        <option>Education</option><option>Work/Employment</option><option>Other</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>City*</label>
                                    <select name="city_id" class="form-control" required>
                                        <option value="">Select city</option>
                                        <?php foreach ( $cities as $city ) : ?>
                                            <option value="<?php echo esc_attr( $city->ID ); ?>"><?php echo esc_html( $city->post_title ); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="vb-sec">Vaccines*</div>
                            <div class="mb-4">
                                <div class="alert alert-info small mb-3">
                                    <i class="bi bi-info-circle"></i> Different countries require different vaccines. Add all that apply to your destination.
                                </div>
                                <?php echo vaccinepk_render_vaccine_finder( 'travel' ); ?>
                            </div>
                            <div class="mb-3">
                                <label>Do you need a Vaccination Certificate?*</label>
                                <?php echo vaccinepk_render_yes_no_radio( 'certificate', 'Yes - International Certificate', 'No' ); ?>
                            </div>
                            <div class="mb-3">
                                <label>Any previous travel vaccines?</label>
                                <?php echo vaccinepk_render_yes_no_radio( 'previous_vaccines', 'Yes (please specify in notes)', 'No' ); ?>
                            </div>
                            <div class="mb-3">
                                <label>Preferred Location*</label>
                                <?php echo vaccinepk_render_location_radio(); ?>
                            </div>
                            <div class="home-address-wrap mb-3">
                                <label>Delivery Address <span style="color:#ef4444;">*</span></label>
                                <textarea name="home_address" class="address-box form-control" rows="3" placeholder="House, Street, City..."></textarea>
                                <p class="home-address-hint">📍 Our staff will provide services at this address.</p>
                            </div>
                            <div class="mb-3">
                                <label>Preferred Time Slot*</label>
                                <?php echo vaccinepk_render_time_slot_select(); ?>
                            </div>
                            <div class="mb-3">
                                <label>Additional Notes</label>
                                <textarea name="notes" class="form-control" rows="4" placeholder="Medical conditions, allergies, previous vaccinations, or special requirements..."></textarea>
                            </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="d-flex align-items-start gap-2">
                                <input type="checkbox" required style="margin-top:4px;">
                                <span>I agree to the <a href="<?php echo esc_url( home_url( '/terms' ) ); ?>" target="_blank" rel="noopener">terms and conditions</a> and <a href="<?php echo esc_url( home_url( '/privacy-policy' ) ); ?>" target="_blank" rel="noopener">privacy policy</a>*</span>
                            </label>
                        </div>
                        <div class="wpcf7-response-output" id="vbFormMsg" style="display:none;"></div>
                        <div class="vb-bar">
                            <div class="vb-sum" id="vfSum">No vaccine added yet</div>
                            <button type="submit" class="vb-book">Book now</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Styles: same field/scrollbar/select treatment already proven on the booking modal -->
<style>
#vb-form-wrap .wpcf7-form {
    background: white;
    padding: 32px;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
}

#vb-form-wrap .wpcf7-form p {
    margin-bottom: 20px;
}

#vb-form-wrap .wpcf7-form label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #16232b;
}

#vb-form-wrap .wpcf7-form input[type="text"],
#vb-form-wrap .wpcf7-form input[type="email"],
#vb-form-wrap .wpcf7-form input[type="tel"],
#vb-form-wrap .wpcf7-form input[type="date"],
#vb-form-wrap .wpcf7-form input[type="number"],
#vb-form-wrap .wpcf7-form textarea,
#vb-form-wrap .wpcf7-form select {
    width: 100%;
    height: 48px;
    padding: 12px 15px;
    border: 2px solid #e7e0d3;
    border-radius: 8px;
    font-size: 15px;
    line-height: 1.4;
    font-family: inherit;
    box-sizing: border-box;
    -webkit-appearance: none;
    appearance: none;
    background-color: #fff;
    transition: all 0.3s;
}

#vb-form-wrap .wpcf7-form select {
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath fill='%2316232b' d='M4 6l4 4 4-4z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 15px center;
    padding-right: 40px;
}

#vb-form-wrap .wpcf7-form textarea {
    height: auto;
    min-height: 100px;
}

#vb-form-wrap .wpcf7-form input[type="date"]::-webkit-calendar-picker-indicator {
    filter: invert(0.4);
    cursor: pointer;
}

#vb-form-wrap .wpcf7-form input[type="text"]:focus,
#vb-form-wrap .wpcf7-form input[type="email"]:focus,
#vb-form-wrap .wpcf7-form input[type="tel"]:focus,
#vb-form-wrap .wpcf7-form input[type="date"]:focus,
#vb-form-wrap .wpcf7-form input[type="number"]:focus,
#vb-form-wrap .wpcf7-form textarea:focus,
#vb-form-wrap .wpcf7-form select:focus {
    border-color: #0b5c87;
    outline: none;
    box-shadow: 0 0 0 3px rgba(11, 92, 135, 0.1);
}

#vb-form-wrap .wpcf7-form input[type="submit"] {
    width: 100%;
    background: #0a2a38;
    color: white;
    border: none;
    padding: 15px 40px;
    border-radius: 50px;
    font-weight: 700;
    font-size: 16px;
    cursor: pointer;
    transition: all 0.3s;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

#vb-form-wrap .wpcf7-form input[type="submit"]:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(11, 92, 135, 0.3);
}

#vb-form-wrap .wpcf7-form input[type="submit"]:disabled {
    opacity: 0.6;
    cursor: default;
    transform: none;
    box-shadow: none;
}

#vb-form-wrap .wpcf7-response-output {
    margin: 20px 0 0 0;
    padding: 15px;
    border-radius: 8px;
    border: 2px solid;
}

#vb-form-wrap .wpcf7-response-output.is-success {
    border-color: #10b981;
    background-color: #d1fae5;
    color: #065f46;
}

#vb-form-wrap .wpcf7-response-output.is-error {
    border-color: #ef4444;
    background-color: #fee2e2;
    color: #991b1b;
}

@media (max-width: 576px) {
    #vb-form-wrap .wpcf7-form {
        padding: 18px;
    }
}

/* ================= Child form: sections + one-click choice buttons ================= */
#vb-form-wrap .vb-sec { font-size: 12px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #0b5c87; margin: 26px 0 14px; padding-bottom: 8px; border-bottom: 1px solid #e7e0d3; }
#vb-form-wrap .wpcf7-form input[name="nonce"] + .vb-sec { margin-top: 0; }
#vb-form-wrap .vb-opt { font-weight: 400; color: #8a959a; font-size: 13px; }
#vb-form-wrap .vb-choices { display: flex; flex-wrap: wrap; gap: 10px; }
#vb-form-wrap .vb-choices input[type="radio"] { position: absolute; opacity: 0; width: 1px; height: 1px; pointer-events: none; }
#vb-form-wrap .wpcf7-form .vb-choices label { display: inline-flex; align-items: center; justify-content: center; min-height: 48px; padding: 10px 22px; margin: 0; border: 2px solid #e7e0d3; border-radius: 10px; background: #fff; font-weight: 600; font-size: 15px; cursor: pointer; transition: .15s; user-select: none; }
#vb-form-wrap .wpcf7-form .vb-choices label:hover { border-color: #0b5c87; background: #eaf2f6; }
#vb-form-wrap .vb-choices input[type="radio"]:checked + label { border-color: #0b5c87 !important; background: #0b5c87 !important; color: #fff; box-shadow: 0 3px 14px rgba(11,92,135,.25); }
#vb-form-wrap .vb-choices input[type="radio"]:focus-visible + label { outline: 3px solid rgba(11,92,135,.35); outline-offset: 2px; }
#vb-form-wrap .vb-gender label { flex: 1; min-width: 90px; }
#vb-form-wrap .vb-two { display: grid; grid-template-columns: 1fr 1fr; }
#vb-form-wrap .vb-two label { width: 100%; }
@media (max-width: 600px) {
    #vb-form-wrap .vb-cities { display: grid; grid-template-columns: 1fr 1fr; }
    #vb-form-wrap .vb-cities label { width: 100%; }
}

/* Vaccine picker cards: the generic "#vb-form-wrap label {display:block}" rule above
   out-ranks the picker's own flex layout, which stacked checkbox/radio over its text and
   dropped the price onto its own line. Restore the intended row layout. */
#vb-form-wrap .wpcf7-form label.dv-label,
#vb-form-wrap .wpcf7-form label.dv-brand-label { display: flex; margin-bottom: 0; font-weight: inherit; }

/* age shown inside the DOB trigger once a date is picked */
.dob-trigger .age-in { margin-left: auto; margin-right: 10px; font-size: 13px; font-weight: 600; color: #0b5c87; }

/* ================= DOB picker: trigger field ================= */
.dob-trigger{
    width: 100%; height: 48px; padding: 12px 15px; border: 2px solid #e7e0d3; border-radius: 8px;
    font-size: 15px; font-family: inherit; background: #fff; color: #16232b; cursor: pointer;
    display: flex; align-items: center; justify-content: space-between; text-align: left;
    transition: all 0.3s; font-variant-numeric: tabular-nums;
}
.dob-trigger:hover { border-color: #0b5c87; }
.dob-trigger.is-open { border-color: #0b5c87; outline: none; box-shadow: 0 0 0 3px rgba(11,92,135,.1); }
.dob-trigger .dob-trigger-ph { color: #9aa4ab; }
.dob-trigger svg { color: #0b5c87; flex-shrink: 0; margin-left: 10px; }

/* ================= DOB picker: dialog ================= */
.dob-backdrop{
    position: fixed; inset: 0; background: rgba(10,20,28,.5); backdrop-filter: blur(2px);
    display: flex; align-items: center; justify-content: center; z-index: 9999;
    opacity: 0; pointer-events: none; transition: opacity .18s; padding: 20px;
}
.dob-backdrop.open { opacity: 1; pointer-events: auto; }
.dob-dialog{
    width: 340px; max-width: 100%; background: #fff; border-radius: 20px;
    box-shadow: 0 20px 50px rgba(10,42,56,.28); overflow: hidden;
    transform: scale(.94) translateY(8px); opacity: 0;
    transition: transform .2s cubic-bezier(.2,.9,.3,1.2), opacity .18s;
}
.dob-backdrop.open .dob-dialog { transform: scale(1) translateY(0); opacity: 1; }
.dob-header{
    background: linear-gradient(155deg, #0a2a38 0%, #0e3446 100%);
    color: #fff; padding: 18px 20px 16px;
}
.dob-header-label{ font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: rgba(255,255,255,.6); margin-bottom: 6px; }
.dob-header-value{ font-size: 24px; font-weight: 700; letter-spacing: -.01em; min-height: 30px; }
.dob-header-value .placeholder{ color: rgba(255,255,255,.4); }
.dob-crumbs{ display: flex; align-items: center; flex-wrap: wrap; gap: 4px; margin-top: 10px; }
.dob-crumb{
    background: none; border: none; color: rgba(255,255,255,.55); font-size: 12.5px; font-weight: 700;
    padding: 2px 4px; cursor: pointer; border-radius: 5px; transition: color .15s, background .15s;
    font-variant-numeric: tabular-nums;
}
.dob-crumb:hover { color: #fff; background: rgba(255,255,255,.12); }
.dob-crumb.current { color: #fff; cursor: default; }
.dob-crumb.current:hover { background: none; }
.dob-crumb-sep{ color: rgba(255,255,255,.35); font-size: 11px; }
.dob-toolbar{ display: flex; align-items: center; gap: 6px; padding: 12px 10px 4px; min-height: 44px; }
.dob-nav-btn{
    width: 34px; height: 34px; border: none; border-radius: 50%; background: transparent;
    color: #16232b; display: flex; align-items: center; justify-content: center;
    cursor: pointer; transition: background .15s; flex-shrink: 0;
}
.dob-nav-btn:hover { background: #e8f1f5; }
.dob-nav-btn:disabled { opacity: .3; cursor: default; background: none; }
.dob-toolbar-title{ font-size: 15px; font-weight: 700; color: #16232b; flex: 1; text-align: center; padding-right: 34px; }
.dob-body{ position: relative; min-height: 308px; padding: 0 16px 18px; }
.dob-grid-3{ display: grid; grid-template-columns: repeat(3,1fr); gap: 8px; padding-top: 6px; }
.dob-tile{
    border: none; border-radius: 12px; background: #faf7f0; color: #16232b;
    font-size: 14px; font-weight: 700; padding: 16px 6px; cursor: pointer;
    transition: background .15s, color .15s; font-variant-numeric: tabular-nums; font-family: inherit;
}
.dob-tile:hover:not(:disabled) { background: #e8f1f5; }
.dob-tile:disabled { opacity: .35; cursor: not-allowed; }
.dob-tile .sub{ display: block; font-size: 10.5px; font-weight: 600; color: #9aa4ab; margin-top: 2px; }
.dob-tile.year.is-current-year{ box-shadow: inset 0 0 0 2px #c9a24b; }
.dob-tile.month{ padding: 18px 6px; }
.dob-cal{ padding-top: 2px; }
.dob-weekdays{ display: grid; grid-template-columns: repeat(7,1fr); margin-bottom: 4px; }
.dob-weekdays span{ text-align: center; font-size: 11px; font-weight: 700; color: #9aa4ab; padding: 6px 0; }
.dob-days{ display: grid; grid-template-columns: repeat(7,1fr); row-gap: 2px; }
.dob-day{
    aspect-ratio: 1; display: flex; align-items: center; justify-content: center;
    border: none; background: none; border-radius: 50%; font-size: 13.5px; color: #16232b;
    cursor: pointer; position: relative; font-variant-numeric: tabular-nums; font-family: inherit;
}
.dob-day:hover:not(:disabled):not(.selected) { background: #e8f1f5; }
.dob-day.outside { color: #9aa4ab; opacity: .45; }
.dob-day.today { color: #0b5c87; font-weight: 800; }
.dob-day.today::after{
    content: ""; position: absolute; bottom: 5px; left: 50%; translate: -50% 0;
    width: 4px; height: 4px; border-radius: 50%; background: #c9a24b;
}
.dob-day.selected { background: #0b5c87; color: #fff; font-weight: 700; }
.dob-day:disabled { opacity: .25; cursor: not-allowed; }
.dob-level-enter{ animation: dobLevelIn .18s ease-out; }
@keyframes dobLevelIn{ from{ opacity: 0; transform: translateX(14px); } to{ opacity: 1; transform: translateX(0); } }
.dob-footer{ display: flex; justify-content: flex-end; gap: 8px; padding: 10px 16px 16px; border-top: 1px solid #e7e0d3; }
.dob-btn{
    border: none; background: none; font-weight: 700; font-size: 13.5px; padding: 10px 16px;
    border-radius: 8px; cursor: pointer; transition: background .15s; color: #9aa4ab; font-family: inherit;
}
.dob-btn:hover { background: #e7e0d3; }
.dob-btn.primary { color: #0b5c87; }
.dob-btn.primary:disabled { opacity: .4; cursor: not-allowed; background: none; }
@media (prefers-reduced-motion: reduce) {
    .dob-dialog, .dob-backdrop, .dob-level-enter { transition: none; animation: none; }
}

/* ================= Vaccine finder + card photos + bottom bar (VACCINE-PICKER-SPEC.md) ================= */
#vb-form-wrap .vb-ptype { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); }
#vb-form-wrap .wpcf7-form .vb-ptype label { width: 100%; padding: 10px 6px; }
#vfFinder .vf-sh { display: none; }
.vf-search { position: relative; }
.vf-search svg { position: absolute; left: 14px; top: 15px; color: #8a959a; pointer-events: none; }
#vb-form-wrap .vf-search input { width: 100%; height: 50px; padding: 12px 14px 12px 44px; border: 2px solid #e7e0d3; border-radius: 10px; font: inherit; font-size: 16px; background: #fff; color: #16232b; -webkit-appearance: none; appearance: none; }
#vb-form-wrap .vf-search input:focus { border-color: #0b5c87; outline: none; box-shadow: 0 0 0 3px rgba(11,92,135,.1); }
#vfRes { display: none; border: 2px solid #0b5c87; border-top: 0; border-radius: 0 0 10px 10px; margin-top: -6px; padding-top: 6px; background: #fff; max-height: 460px; overflow-y: auto; }
#vfRes.on { display: block; }
.vf-r { padding: 12px 14px; border-top: 1px solid #e7e0d3; }
.vf-r:first-child { border-top: 0; }
.vf-r h3 { margin: 0; font-size: 16px; font-weight: 700; color: #16232b; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
.vf-why { font-size: 12px; font-weight: 600; background: #fbf3e0; color: #8a6d1f; padding: 2px 8px; border-radius: 20px; }
.vf-r p { margin: 2px 0 8px; font-size: 13px; color: #4a575e; }
.vf-opts { display: flex; flex-wrap: wrap; gap: 8px; }
.vf-opt { display: flex; gap: 10px; align-items: center; min-height: 46px; padding: 8px 12px; border: 2px solid #e7e0d3; border-radius: 10px; background: #fafafa; color: #16232b; font: inherit; font-size: 14px; font-weight: 600; cursor: pointer; text-align: left; }
.vf-opt:hover, .vf-opt:focus-visible { border-color: #0b5c87; background: #eaf2f6; outline: none; }
.vf-opt small { font-weight: 500; color: #8a959a; font-size: 13px; }
.vf-opt em { font-style: normal; color: #c9a24b; font-weight: 700; white-space: nowrap; }
.vf-opt.wait { border-style: dashed; background: #fff; }
.vf-tag { font-size: 12px; font-weight: 700; color: #8a6d1f; background: #fbf3e0; padding: 1px 8px; border-radius: 20px; }
#vfList { display: grid; gap: 10px; }
#vfList:not(:empty) { margin-top: 4px; }
.vf-item { border: 2px solid #e7e0d3; border-radius: 12px; padding: 12px 14px; display: grid; grid-template-columns: auto minmax(0, 1fr) auto; gap: 12px; align-items: center; background: #fff; }
.vf-item.typed { border-style: dashed; border-color: #c9a24b; }
.vf-n { width: 30px; height: 30px; border-radius: 50%; background: #0b5c87; color: #fff; display: grid; place-items: center; font-weight: 700; font-size: 14px; }
.vf-item b { display: block; color: #16232b; }
.vf-item span.vf-note { font-size: 14px; color: #4a575e; }
#vb-form-wrap .wpcf7-form .vf-item select { margin-top: 6px; height: 46px; }
.vf-x { border: 0; background: none; color: #c62828; font: inherit; font-size: 14px; font-weight: 600; cursor: pointer; min-height: 44px; padding: 0 6px; }
.vf-more { display: none; margin-top: 12px; min-height: 46px; padding: 10px 18px; border: 2px solid #0b5c87; border-radius: 10px; background: #fff; color: #0b5c87; font: inherit; font-weight: 700; cursor: pointer; }
#vb-form-wrap .wpcf7-form label.vf-unsure { display: flex; gap: 10px; align-items: flex-start; margin: 14px 0 0; font-weight: 500; }
.vf-unsure input { width: 20px; height: 20px; margin-top: 2px; flex: none; accent-color: #0b5c87; }
.vf-err { display: none; color: #c62828; font-size: 14px; margin-top: 8px; }
.vf-err.on { display: block; }
.vf-cam { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
#vb-form-wrap .wpcf7-form .vf-cam label { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px; min-height: 88px; margin: 0; border: 2px dashed #e7e0d3; border-radius: 12px; cursor: pointer; color: #0b5c87; text-align: center; padding: 10px; background: #fff; }
#vb-form-wrap .wpcf7-form .vf-cam label:hover { border-color: #0b5c87; background: #eaf2f6; }
.vf-cam input { position: absolute; opacity: 0; width: 1px; height: 1px; pointer-events: none; }
.vf-cam small { color: #8a959a; font-weight: 500; font-size: 13px; }
.vf-cam label:focus-within { outline: 3px solid rgba(11,92,135,.35); outline-offset: 2px; }
.vf-hint { font-size: 13px; color: #8a959a; margin: 6px 0 0; }
#vfThumbs { display: flex; flex-wrap: wrap; gap: 10px; }
#vfThumbs:not(:empty) { margin-top: 12px; }
#vfThumbs figure { margin: 0; position: relative; width: 104px; }
#vfThumbs img { width: 104px; height: 104px; object-fit: cover; border-radius: 10px; border: 1px solid #e7e0d3; display: block; }
#vfThumbs figcaption { font-size: 12px; color: #8a959a; }
#vfThumbs button { position: absolute; top: 4px; right: 4px; width: 30px; height: 30px; border-radius: 50%; border: 0; background: rgba(0,0,0,.6); color: #fff; font-size: 18px; line-height: 1; cursor: pointer; }
.vb-bar { position: sticky; bottom: 0; z-index: 20; display: flex; gap: 12px; align-items: center; background: #fff; border-top: 1px solid #e7e0d3; margin: 24px -32px -32px; padding: 12px 32px calc(12px + env(safe-area-inset-bottom)); border-radius: 0 0 16px 16px; box-shadow: 0 -6px 18px rgba(0,0,0,.06); }
.vb-sum { flex: 1; font-size: 14px; line-height: 1.3; color: #4a575e; }
.vb-sum b { display: block; font-size: 17px; color: #a8852f; }
.vb-book { flex: none; min-height: 52px; padding: 0 26px; border: 0; border-radius: 50px; background: #c9a24b; color: #0a2a38; font: inherit; font-size: 16px; font-weight: 800; cursor: pointer; }
.vb-book:disabled { opacity: .6; cursor: default; }
.vb-book:focus-visible { outline: 3px solid #0b5c87; outline-offset: 2px; }
@media (max-width: 700px) {
    #vb-form-wrap .wpcf7-form input, #vb-form-wrap .wpcf7-form select, #vb-form-wrap .wpcf7-form textarea { font-size: 16px; }
    .vf-opt { width: 100%; justify-content: space-between; min-height: 52px; font-size: 15px; }
    .vf-opt em { margin-left: auto; }
    .vf-item { grid-template-columns: auto minmax(0, 1fr); row-gap: 4px; }
    .vf-x { grid-column: 2; justify-self: start; min-height: 36px; padding: 0; }
    #vfFinder.sheet { position: fixed; inset: 0; z-index: 10000; background: #fff; padding: calc(10px + env(safe-area-inset-top)) 12px calc(12px + env(safe-area-inset-bottom)); overflow-y: auto; }
    #vfFinder.sheet .vf-sh { display: flex; align-items: center; gap: 8px; margin-bottom: 10px; }
    #vfFinder.sheet .vf-sh button { border: 0; background: none; color: #0b5c87; font: inherit; font-size: 16px; font-weight: 700; min-height: 44px; padding: 0 8px; cursor: pointer; }
    #vfFinder.sheet .vf-sh b { font-size: 17px; color: #16232b; }
    #vfFinder.sheet #vfRes { border: 0; margin: 0; max-height: none; }
    /* the floating WhatsApp + back-to-top buttons sit where the bottom bar goes */
    .floating-whatsapp, #backToTop { display: none !important; }
}
@media (max-width: 576px) {
    .vb-bar { margin: 24px -18px -18px; padding-inline: 18px; border-radius: 0 0 16px 16px; }
}
</style>

<!-- Custom date-of-birth picker: replaces the native <input type="date">
     (a raw OS/browser calendar widget) with a decade → year → month → day
     drill-down dialog matching the site's navy/gold/blue design. Finds the
     date input generically so it keeps working regardless of field name. -->
<script>
(function () {
    var MONTH_NAMES = ["January","February","March","April","May","June","July","August","September","October","November","December"];
    var MONTH_SHORT  = ["Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec"];
    var today = new Date();

    function pad(n) { return n < 10 ? '0' + n : '' + n; }

    function enhanceDateInput(nativeInput) {
        if (nativeInput.dataset.dobEnhanced) return;
        nativeInput.dataset.dobEnhanced = '1';

        var minAttr = nativeInput.getAttribute('min');
        var maxAttr = nativeInput.getAttribute('max');
        var minYear = minAttr ? parseInt(minAttr.slice(0, 4), 10) : today.getFullYear() - 110;
        var maxYear = maxAttr ? parseInt(maxAttr.slice(0, 4), 10) : today.getFullYear();
        var minDecade = Math.floor(minYear / 10) * 10;
        var maxDecade = Math.floor(maxYear / 10) * 10;

        // Hide the native input but keep it in the DOM/tab order untouched for
        // native validation and submission — the trigger button only drives its value.
        nativeInput.style.position = 'absolute';
        nativeInput.style.opacity = '0';
        nativeInput.style.width = '1px';
        nativeInput.style.height = '1px';
        nativeInput.style.pointerEvents = 'none';
        nativeInput.tabIndex = -1;

        var trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'dob-trigger';
        trigger.innerHTML = '<span class="dob-trigger-ph">dd/mm/yyyy</span>' +
            '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M3 10h18M8 2v4M16 2v4"/></svg>';
        nativeInput.insertAdjacentElement('afterend', trigger);
        var triggerText = trigger.querySelector('span');

        var backdrop = document.createElement('div');
        backdrop.className = 'dob-backdrop';
        backdrop.innerHTML =
            '<div class="dob-dialog" role="dialog" aria-modal="true" aria-label="Choose date">' +
                '<div class="dob-header">' +
                    '<div class="dob-header-label">Choose date</div>' +
                    '<div class="dob-header-value"><span class="placeholder">Select a date</span></div>' +
                    '<div class="dob-crumbs"></div>' +
                '</div>' +
                '<div class="dob-toolbar">' +
                    '<button type="button" class="dob-nav-btn" aria-label="Back"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M15 18l-6-6 6-6"/></svg></button>' +
                    '<div class="dob-toolbar-title">Select decade</div>' +
                '</div>' +
                '<div class="dob-body"></div>' +
                '<div class="dob-footer">' +
                    '<button type="button" class="dob-btn dob-cancel">Cancel</button>' +
                    '<button type="button" class="dob-btn primary dob-ok" disabled>OK</button>' +
                '</div>' +
            '</div>';
        document.body.appendChild(backdrop);

        var headerVal    = backdrop.querySelector('.dob-header-value');
        var crumbsEl      = backdrop.querySelector('.dob-crumbs');
        var toolbarTitle = backdrop.querySelector('.dob-toolbar-title');
        var backBtn      = backdrop.querySelector('.dob-nav-btn');
        var body         = backdrop.querySelector('.dob-body');
        var okBtn        = backdrop.querySelector('.dob-ok');
        var cancelBtn    = backdrop.querySelector('.dob-cancel');

        var state = { level: 'decade', decade: null, year: null, month: null, pending: null, selected: null };

        function parseExisting() {
            var v = nativeInput.value; // native input holds yyyy-mm-dd
            if (!v || !/^\d{4}-\d{2}-\d{2}$/.test(v)) return null;
            var parts = v.split('-');
            return { y: parseInt(parts[0], 10), m: parseInt(parts[1], 10) - 1, d: parseInt(parts[2], 10) };
        }

        function openDialog() {
            var existing = parseExisting();
            if (existing) {
                state.selected = existing;
                state.decade = Math.floor(existing.y / 10) * 10;
                state.year = existing.y;
                state.month = existing.m;
                state.pending = existing;
                state.level = 'day';
            } else {
                state.decade = null; state.year = null; state.month = null;
                state.pending = null;
                state.level = 'decade';
            }
            render();
            backdrop.classList.add('open');
            trigger.classList.add('is-open');
            document.addEventListener('keydown', onKeydown);
        }
        function closeDialog() {
            backdrop.classList.remove('open');
            trigger.classList.remove('is-open');
            document.removeEventListener('keydown', onKeydown);
        }
        function onKeydown(e) {
            if (e.key === 'Escape') closeDialog();
            if (e.key === 'Backspace' && state.level !== 'decade') goBack();
        }
        function goBack() {
            if (state.level === 'year') state.level = 'decade';
            else if (state.level === 'month') state.level = 'year';
            else if (state.level === 'day') state.level = 'month';
            render();
        }

        function renderHeaderValue() {
            if (state.pending) {
                var d = new Date(state.pending.y, state.pending.m, state.pending.d);
                var wd = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'][d.getDay()];
                headerVal.textContent = wd + ', ' + MONTH_SHORT[state.pending.m] + ' ' + state.pending.d + ', ' + state.pending.y;
                okBtn.disabled = false;
            } else {
                headerVal.innerHTML = '<span class="placeholder">Select a date</span>';
                okBtn.disabled = true;
            }
        }

        function renderCrumbs() {
            var parts = [];
            if (state.decade !== null) parts.push({ label: state.decade + 's', level: 'decade' });
            if (state.year !== null && (state.level === 'month' || state.level === 'day')) parts.push({ label: '' + state.year, level: 'year' });
            if (state.month !== null && state.level === 'day') parts.push({ label: MONTH_SHORT[state.month], level: 'month' });
            crumbsEl.innerHTML = '';
            parts.forEach(function (p, i) {
                if (i > 0) {
                    var sep = document.createElement('span');
                    sep.className = 'dob-crumb-sep';
                    sep.textContent = '›';
                    crumbsEl.appendChild(sep);
                }
                var isCurrent = p.level === state.level;
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'dob-crumb' + (isCurrent ? ' current' : '');
                btn.textContent = p.label;
                if (!isCurrent) btn.addEventListener('click', function () { state.level = p.level; render(); });
                crumbsEl.appendChild(btn);
            });
        }

        function renderToolbar() {
            backBtn.disabled = (state.level === 'decade');
            var titles = {
                decade: 'Select decade',
                year: 'Select year',
                month: 'Select month',
                day: state.month !== null ? MONTH_NAMES[state.month] + ' ' + state.year : 'Select day'
            };
            toolbarTitle.textContent = titles[state.level];
        }

        function mountLevel(el) {
            body.innerHTML = '';
            el.classList.add('dob-level-enter');
            body.appendChild(el);
        }

        function renderDecadeLevel() {
            var wrap = document.createElement('div');
            wrap.className = 'dob-grid-3';
            for (var dec = maxDecade; dec >= minDecade; dec -= 10) {
                var lo = Math.max(dec, minYear), hi = Math.min(dec + 9, maxYear);
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'dob-tile';
                btn.innerHTML = dec + 's<span class="sub">' + lo + '–' + hi + '</span>';
                (function (decade) {
                    btn.addEventListener('click', function () { state.decade = decade; state.level = 'year'; render(); });
                })(dec);
                wrap.appendChild(btn);
            }
            mountLevel(wrap);
        }

        function renderYearLevel() {
            var wrap = document.createElement('div');
            wrap.className = 'dob-grid-3';
            var lo = Math.max(state.decade, minYear), hi = Math.min(state.decade + 9, maxYear);
            for (var y = hi; y >= lo; y--) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'dob-tile year' + (y === today.getFullYear() ? ' is-current-year' : '');
                btn.textContent = y;
                (function (year) {
                    btn.addEventListener('click', function () { state.year = year; state.level = 'month'; render(); });
                })(y);
                wrap.appendChild(btn);
            }
            mountLevel(wrap);
        }

        function renderMonthLevel() {
            var wrap = document.createElement('div');
            wrap.className = 'dob-grid-3';
            MONTH_SHORT.forEach(function (name, i) {
                var isFuture = state.year === today.getFullYear() && i > today.getMonth();
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'dob-tile month';
                btn.textContent = name;
                btn.disabled = isFuture;
                btn.addEventListener('click', function () { state.month = i; state.level = 'day'; render(); });
                wrap.appendChild(btn);
            });
            mountLevel(wrap);
        }

        function renderDayLevel() {
            var wrap = document.createElement('div');
            wrap.className = 'dob-cal';

            var weekdays = document.createElement('div');
            weekdays.className = 'dob-weekdays';
            ['S','M','T','W','T','F','S'].forEach(function (d) {
                var s = document.createElement('span');
                s.textContent = d;
                weekdays.appendChild(s);
            });
            wrap.appendChild(weekdays);

            var grid = document.createElement('div');
            grid.className = 'dob-days';

            var y = state.year, m = state.month;
            var firstDow = new Date(y, m, 1).getDay();
            var daysInMonth = new Date(y, m + 1, 0).getDate();
            var daysInPrevMonth = new Date(y, m, 0).getDate();

            var cells = [];
            for (var i = firstDow - 1; i >= 0; i--) cells.push({ d: daysInPrevMonth - i, outside: true, dir: -1 });
            for (var d = 1; d <= daysInMonth; d++) cells.push({ d: d, outside: false });
            var trail = 1;
            while (cells.length % 7 !== 0 || cells.length < 42) {
                cells.push({ d: trail++, outside: true, dir: 1 });
                if (cells.length >= 42) break;
            }

            cells.forEach(function (cell) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'dob-day' + (cell.outside ? ' outside' : '');
                btn.textContent = cell.d;

                var cy = y, cm = m;
                if (cell.outside) {
                    cm = m + cell.dir;
                    cy = y;
                    if (cm < 0) { cm = 11; cy = y - 1; }
                    if (cm > 11) { cm = 0; cy = y + 1; }
                }

                var cellDate = new Date(cy, cm, cell.d);
                var isToday = cellDate.toDateString() === today.toDateString();
                var isSelected = state.pending && state.pending.y === cy && state.pending.m === cm && state.pending.d === cell.d;

                if (isToday) btn.classList.add('today');
                if (isSelected) btn.classList.add('selected');
                if (cy < minYear || cy > maxYear) btn.disabled = true;

                btn.addEventListener('click', function () {
                    state.pending = { y: cy, m: cm, d: cell.d };
                    if (cell.outside) {
                        state.year = cy; state.month = cm;
                        state.decade = Math.floor(cy / 10) * 10;
                        render();
                    } else {
                        renderHeaderValue();
                        renderCrumbs();
                        grid.querySelectorAll('.dob-day').forEach(function (b) { b.classList.remove('selected'); });
                        btn.classList.add('selected');
                    }
                });
                grid.appendChild(btn);
            });

            wrap.appendChild(grid);
            mountLevel(wrap);
        }

        function render() {
            renderHeaderValue();
            renderCrumbs();
            renderToolbar();
            if (state.level === 'decade') renderDecadeLevel();
            else if (state.level === 'year') renderYearLevel();
            else if (state.level === 'month') renderMonthLevel();
            else renderDayLevel();
        }

        okBtn.addEventListener('click', function () {
            if (!state.pending) return;
            state.selected = state.pending;
            var sel = state.selected;
            triggerText.textContent = pad(sel.d) + '/' + pad(sel.m + 1) + '/' + sel.y;
            triggerText.classList.remove('dob-trigger-ph');
            // Native input keeps yyyy-mm-dd so form submission/validation still works.
            nativeInput.value = sel.y + '-' + pad(sel.m + 1) + '-' + pad(sel.d);
            nativeInput.dispatchEvent(new Event('change', { bubbles: true }));
            closeDialog();
        });
        cancelBtn.addEventListener('click', closeDialog);
        backBtn.addEventListener('click', goBack);
        backdrop.addEventListener('click', function (e) { if (e.target === backdrop) closeDialog(); });
        trigger.addEventListener('click', openDialog);

        // Pre-fill the trigger if the field already had a value (e.g. browser autofill).
        var pre = parseExisting();
        if (pre) {
            triggerText.textContent = pad(pre.d) + '/' + pad(pre.m + 1) + '/' + pre.y;
            triggerText.classList.remove('dob-trigger-ph');
        }
    }

    function enhanceAll() {
        // [data-native] = keep the browser's own date input (the drill-down picker
        // is built for past dates / DOB and can't select future days).
        document.querySelectorAll('#vb-form-wrap input[type="date"]:not([data-native])').forEach(enhanceDateInput);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', enhanceAll);
    } else {
        enhanceAll();
    }
})();
</script>

<!-- Vaccine finder (VACCINE-PICKER-SPEC.md §2): searches the embedded catalogue in the
     browser, keeps the chosen list, shrinks card photos, carries everything over when the
     patient type changes. The submit script below reads it through window.vpkFinder. -->
<script>
(function () {
    var root = document.getElementById('vf');
    var form = document.getElementById('vbBookingForm');
    if (!root || !form) return;

    var $ = function (id) { return document.getElementById(id); };
    var D = JSON.parse($('vfData').textContent || '{}');
    var V = D.v || [], TYPE = D.type || 'child';
    var byId = {};
    var TYPE_LABEL = { child: 'children', adult: 'adults', travel: 'travel' };
    var CARRY = 'vpkBookCarry';
    var MAX_CARDS = 3, MAX_BYTES = 5 * 1024 * 1024;

    function key(s) { return String(s || '').toLowerCase().replace(/[^a-z0-9]/g, ''); }
    function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function pkr(n) { return 'PKR ' + Number(n || 0).toLocaleString('en-US'); }

    V.forEach(function (v) {
        byId[v.id] = v;
        var names = [[v.n, '']];
        v.a.forEach(function (a) { names.push([a[0], a[1]]); });
        v.b.forEach(function (b) { names.push([b[1], 'Brand']); });
        v._n = names.map(function (x) { return [key(x[0]), x[0], x[1]]; }).filter(function (x) { return x[0]; });
    });

    var S = { items: [], adding: false };   // items: {vid, b: brand id | 0} or {text}
    var cards = [];                          // {blob, name, url}
    var mob = window.matchMedia('(max-width: 700px)');

    function lev(a, b) {
        var prev = [], cur, i, j;
        for (j = 0; j <= b.length; j++) prev[j] = j;
        for (i = 1; i <= a.length; i++) {
            cur = [i];
            for (j = 1; j <= b.length; j++) cur[j] = Math.min(prev[j] + 1, cur[j - 1] + 1, prev[j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
            prev = cur;
        }
        return prev[b.length];
    }

    function search(q) {
        var k = key(q);
        if (k.length < 2) return [];
        var digit = /\d/.test(k), out = [];
        V.forEach(function (v) {
            var best = null;
            v._n.forEach(function (x) {
                var nk = x[0], s = 0, kind = x[2];
                if (nk === k) s = 100;
                else if (nk.indexOf(k) === 0) s = 80;
                else if (k.length >= 3 && nk.indexOf(k) > 0) s = 60;
                else if (!digit && k.length >= 5 && (Math.abs(nk.length - k.length) <= 1 && lev(k, nk) <= 1 || k.length >= 6 && lev(k, nk.slice(0, k.length)) <= 1)) { s = 40; kind = 'Close spelling'; }
                if (s && kind === '') s += 1; // the vaccine's own name wins a tie
                if (s && (!best || s > best.s)) best = { s: s, n: x[1], kind: kind };
            });
            if (best) {
                if (v.c.indexOf(TYPE) < 0) best.s -= 15;
                best.v = v;
                out.push(best);
            }
        });
        return out.sort(function (a, b) { return b.s - a.s; }).slice(0, 6);
    }

    function find(vid) { for (var i = 0; i < S.items.length; i++) if (S.items[i].vid === vid) return S.items[i]; return null; }

    function drawRes() {
        var q = $('vfQ').value.trim(), box = $('vfRes');
        if (key(q).length < 2) { box.classList.remove('on'); box.innerHTML = ''; return; }
        var hits = search(q);
        var h = hits.map(function (hit) {
            var v = hit.v;
            var why = hit.kind ? '<span class="vf-why">' + esc(hit.kind) + ': ' + esc(hit.n) + '</span>' : '';
            var other = v.c.indexOf(TYPE) < 0 ? ' · usually for ' + v.c.map(function (c) { return TYPE_LABEL[c] || c; }).join(', ') : '';
            var opts = v.b.length
                ? v.b.map(function (b) { return '<button type="button" class="vf-opt" data-v="' + v.id + '" data-b="' + b[0] + '"><span>' + esc(b[1]) + (b[2] ? ' <small>' + esc(b[2]) + '</small>' : '') + '</span>' + (b[3] ? '<em>' + pkr(b[3]) + '</em>' : '') + '</button>'; }).join('')
                : '<button type="button" class="vf-opt wait" data-v="' + v.id + '" data-b="0"><span>Request this vaccine <small>No brand in stock, we\'ll call with the price</small></span></button>';
            return '<div class="vf-r"><h3>' + esc(v.n) + ' ' + why + (find(v.id) ? '<span class="vf-tag">already added</span>' : '') + '</h3>'
                + '<p>' + (v.b.length ? v.b.length + ' brand' + (v.b.length === 1 ? '' : 's') + ' available' : 'Not in stock right now') + (v.age ? ' · ' + esc(v.age) : '') + other + '</p>'
                + '<div class="vf-opts">' + opts + '</div></div>';
        }).join('');
        h += '<div class="vf-r"><h3>' + (hits.length ? 'Not the one?' : 'No vaccine called “' + esc(q) + '”.') + '</h3><p></p>'
            + '<div class="vf-opts"><button type="button" class="vf-opt" id="vfTyped"><span>+ Add “' + esc(q) + '” as typed. We\'ll confirm it by phone</span></button></div></div>';
        box.innerHTML = h;
        box.classList.add('on');
    }

    function brandOf(it) {
        var v = byId[it.vid];
        if (!v || !it.b) return null;
        for (var i = 0; i < v.b.length; i++) if (v.b[i][0] === it.b) return v.b[i];
        return null;
    }

    function drawList() {
        $('vfList').innerHTML = S.items.map(function (it, i) {
            var n = '<div class="vf-n">' + (i + 1) + '</div>', x = '<button type="button" class="vf-x" data-rm="' + i + '">Remove</button>';
            if (!it.vid) return '<div class="vf-item typed">' + n + '<div><b>' + esc(it.text) + ' <span class="vf-tag">typed in</span></b><span class="vf-note">Not in our list. We\'ll confirm the vaccine and price.</span></div>' + x + '</div>';
            var v = byId[it.vid];
            var sel = v.b.length
                ? '<select data-ch="' + i + '" aria-label="Brand for ' + esc(v.n) + '">' + v.b.map(function (b) { return '<option value="' + b[0] + '"' + (b[0] === it.b ? ' selected' : '') + '>' + esc(b[1]) + (b[3] ? ' · ' + pkr(b[3]) : '') + '</option>'; }).join('') + '</select>'
                : '<span class="vf-note">Requested. We\'ll call with the brand and price.</span>';
            return '<div class="vf-item">' + n + '<div><b>' + esc(v.n) + '</b>' + sel + '</div>' + x + '</div>';
        }).join('');

        var has = S.items.length > 0;
        $('vfMore').style.display = has && !S.adding ? 'inline-block' : 'none';
        $('vfFinder').style.display = has && !S.adding ? 'none' : '';

        var unsure = $('vfUnsure').checked;
        $('vfCardReq').textContent = unsure ? '(required)' : '(optional)';
        $('vfCardReq').style.color = unsure ? '#c62828' : '';

        var total = 0, toConfirm = 0;
        S.items.forEach(function (it) { var b = it.vid && brandOf(it); if (b && b[3]) total += b[3]; else toConfirm++; });
        var sum = $('vfSum');
        if (sum) sum.innerHTML = has
            ? S.items.length + ' vaccine' + (S.items.length > 1 ? 's' : '') + (toConfirm ? ' · ' + toConfirm + ' to confirm' : '') + '<b>' + pkr(total) + (toConfirm ? '+' : '') + '</b>'
            : (unsure ? 'We\'ll check the card' : 'No vaccine added yet');
    }

    function openSheet() {
        if (!mob.matches || $('vfFinder').classList.contains('sheet')) return;
        $('vfFinder').classList.add('sheet');
        document.body.style.overflow = 'hidden';
    }
    function closeSheet() {
        $('vfFinder').classList.remove('sheet');
        document.body.style.overflow = '';
    }
    function startAdding() { S.adding = true; drawList(); openSheet(); $('vfQ').focus(); }

    function err(id, text) { var e = $(id); if (text) e.textContent = text; e.classList.toggle('on', !!text); }

    // ---- events ----
    $('vfQ').addEventListener('focus', openSheet);
    $('vfQ').addEventListener('input', drawRes);
    $('vfQ').addEventListener('keydown', function (e) {
        if (e.key === 'Enter') e.preventDefault(); // never submit the booking from the search box
        if (e.key === 'Escape') { $('vfQ').value = ''; drawRes(); }
    });
    $('vfBack').addEventListener('click', function () { closeSheet(); S.adding = false; $('vfQ').value = ''; drawRes(); drawList(); });
    $('vfRes').addEventListener('click', function (e) {
        var o = e.target.closest('.vf-opt');
        if (!o) return;
        if (o.id === 'vfTyped') {
            var t = $('vfQ').value.trim().slice(0, 100);
            if (t && !S.items.some(function (it) { return !it.vid && it.text.toLowerCase() === t.toLowerCase(); })) S.items.push({ text: t });
        } else {
            var vid = +o.dataset.v, b = +o.dataset.b, ex = find(vid);
            if (ex) ex.b = b; else S.items.push({ vid: vid, b: b });
        }
        if (S.items.length > 10) S.items.length = 10;
        $('vfQ').value = ''; S.adding = false;
        err('vfErr', '');
        closeSheet(); drawRes(); drawList();
        $('vfMore').focus();
    });
    $('vfList').addEventListener('click', function (e) {
        var r = e.target.getAttribute('data-rm');
        if (r === null) return;
        S.items.splice(+r, 1);
        drawList();
    });
    $('vfList').addEventListener('change', function (e) {
        var c = e.target.getAttribute('data-ch');
        if (c !== null) { S.items[+c].b = +e.target.value; drawList(); }
    });
    $('vfMore').addEventListener('click', startAdding);
    $('vfUnsure').addEventListener('change', function () { err('vfErr', ''); drawList(); });

    // ---- card photos ----
    function shrink(file) {
        return new Promise(function (res) {
            var url = URL.createObjectURL(file), img = new Image();
            img.onload = function () {
                try {
                    var w = img.naturalWidth, h = img.naturalHeight, m = Math.max(w, h), sc = m > 1600 ? 1600 / m : 1;
                    var c = document.createElement('canvas');
                    c.width = Math.round(w * sc); c.height = Math.round(h * sc);
                    c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
                    c.toBlob(function (b) { URL.revokeObjectURL(url); res(b && b.size ? b : null); }, 'image/jpeg', 0.8);
                } catch (e) { URL.revokeObjectURL(url); res(null); }
            };
            img.onerror = function () { URL.revokeObjectURL(url); res(null); };
            img.src = url;
        });
    }
    function drawThumbs() {
        $('vfThumbs').innerHTML = cards.map(function (c, i) {
            return '<figure><img src="' + c.url + '" alt="Vaccine card photo ' + (i + 1) + '"><figcaption>Photo ' + (i + 1) + '</figcaption><button type="button" data-rc="' + i + '" aria-label="Remove photo ' + (i + 1) + '">×</button></figure>';
        }).join('');
    }
    function addBlob(blob) {
        cards.push({ blob: blob, name: 'card-' + (cards.length + 1) + '.' + (blob.type === 'image/png' ? 'png' : blob.type === 'image/webp' ? 'webp' : 'jpg'), url: URL.createObjectURL(blob) });
    }
    function addFiles(list) {
        var files = Array.prototype.slice.call(list || []), msg = '';
        var chain = Promise.resolve();
        files.forEach(function (f) {
            chain = chain.then(function () {
                if (cards.length >= MAX_CARDS) { msg = 'Up to ' + MAX_CARDS + ' photos.'; return; }
                if (!/^image\//.test(f.type)) { msg = 'Please choose a photo.'; return; }
                return shrink(f).then(function (b) {
                    if (b) return addBlob(b);
                    if (/^image\/(jpeg|png|webp)$/.test(f.type) && f.size <= MAX_BYTES) return addBlob(f);
                    msg = f.size > MAX_BYTES ? 'Photo too large. Please use one under 5 MB.' : 'This photo can\'t be read. Please try a JPG.';
                });
            });
        });
        chain.then(function () { err('vfCardErr', msg); if (cards.length) err('vfErr', ''); drawThumbs(); drawList(); });
    }
    $('vfCam').addEventListener('change', function (e) { addFiles(e.target.files); e.target.value = ''; });
    $('vfGal').addEventListener('change', function (e) { addFiles(e.target.files); e.target.value = ''; });
    $('vfThumbs').addEventListener('click', function (e) {
        var r = e.target.getAttribute('data-rc');
        if (r === null) return;
        URL.revokeObjectURL(cards[+r].url);
        cards.splice(+r, 1);
        drawThumbs();
    });

    // ---- patient type: open that type's page, carrying the form over ----
    function field(name) { return form.querySelector('[name="' + name + '"]'); }
    function nameField() { return field('child_name') || field('full_name'); }
    function toDataUrl(blob) {
        return new Promise(function (res) { var r = new FileReader(); r.onload = function () { res(r.result); }; r.onerror = function () { res(null); }; r.readAsDataURL(blob); });
    }
    var typeBox = $('vbType');
    if (typeBox) typeBox.addEventListener('change', function (e) {
        var t = e.target;
        if (!t || t.name !== 'vb_type' || t.value === TYPE) return;
        var nf = nameField(), ph = field('phone'), em = field('email');
        Promise.all(cards.map(function (c) { return toDataUrl(c.blob); })).then(function (urls) {
            var data = { items: S.items, unsure: $('vfUnsure').checked, name: nf ? nf.value : '', phone: ph ? ph.value : '', email: em ? em.value : '', cards: urls.filter(Boolean) };
            try { sessionStorage.setItem(CARRY, JSON.stringify(data)); }
            catch (x) { try { data.cards = []; sessionStorage.setItem(CARRY, JSON.stringify(data)); } catch (y) {} }
            window.location.href = t.getAttribute('data-url');
        });
    });
    // back/forward cache can bring the page back with the other type ticked
    window.addEventListener('pageshow', function () { var own = $('vbType_' + TYPE); if (own) own.checked = true; });

    function restore() {
        var raw = null;
        try { raw = sessionStorage.getItem(CARRY); sessionStorage.removeItem(CARRY); } catch (x) {}
        if (!raw) return;
        var d; try { d = JSON.parse(raw); } catch (x) { return; }
        (d.items || []).forEach(function (it) {
            if (it.vid && byId[it.vid] && !find(it.vid)) S.items.push({ vid: it.vid, b: brandOf(it) ? it.b : (byId[it.vid].b.length ? byId[it.vid].b[0][0] : 0) });
            else if (!it.vid && it.text) S.items.push({ text: String(it.text).slice(0, 100) });
        });
        $('vfUnsure').checked = !!d.unsure;
        var nf = nameField(), ph = field('phone'), em = field('email');
        if (nf && !nf.value && d.name) nf.value = d.name;
        if (ph && !ph.value && d.phone) ph.value = d.phone;
        if (em && !em.value && d.email) em.value = d.email;
        (d.cards || []).slice(0, MAX_CARDS).forEach(function (u) {
            fetch(u).then(function (r) { return r.blob(); }).then(function (b) { addBlob(b); drawThumbs(); }).catch(function () {});
        });
    }

    // ---- API for the submit script ----
    window.vpkFinder = {
        check: function () {
            var unsure = $('vfUnsure').checked;
            if (unsure && !cards.length) { err('vfCardErr', 'Please upload a photo of the vaccine card so we can check what\'s due.'); return $('vfCardErr'); }
            if (!S.items.length && !unsure) { err('vfErr', 'Add at least one vaccine, or tick "Not sure" and upload the card.'); return root; }
            return null;
        },
        fill: function (fd) {
            S.items.forEach(function (it) {
                fd.append('vac[]', it.vid ? 'v:' + it.vid + (it.b ? ':b:' + it.b : ':req') : 't:' + it.text);
            });
            cards.forEach(function (c) { fd.append('card[]', c.blob, c.name); });
        },
        reset: function () {
            S.items = []; S.adding = false;
            cards.forEach(function (c) { URL.revokeObjectURL(c.url); });
            cards = [];
            $('vfQ').value = '';
            err('vfErr', ''); err('vfCardErr', '');
            drawRes(); drawThumbs(); drawList();
        }
    };

    restore();
    drawList();
    drawThumbs();
})();
</script>

<!-- AJAX submit: same pattern as /flu's fluBookingForm handler (functions.php
     wp_ajax_submit_{category}_booking) — plain FormData POST, JSON response. -->
<script>
(function () {
    var form = document.getElementById('vbBookingForm');
    if (!form) return;
    var msg = document.getElementById('vbFormMsg');

    // ---- child form only: home-address toggle, age in DOB field ----
    var homeWrap = document.getElementById('vbHomeAddress');

    function syncHomeAddress() {
        if (!homeWrap) return;
        var home = form.querySelector('input[name="location"]:checked');
        var isHome = !!home && home.value === 'Home Service';
        var ta = homeWrap.querySelector('textarea');
        homeWrap.style.display = isHome ? 'block' : 'none';
        if (isHome) { ta.setAttribute('required', 'required'); }
        else { ta.removeAttribute('required'); ta.value = ''; }
    }
    form.querySelectorAll('input[name="location"]').forEach(function (r) { r.addEventListener('change', syncHomeAddress); });

    function ageText(iso) {
        var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
        if (!m) return '';
        var now = new Date(), months = (now.getFullYear() - +m[1]) * 12 + (now.getMonth() - (+m[2] - 1));
        if (now.getDate() < +m[3]) months--;
        if (months < 0) return '';
        if (months < 1) return 'Newborn';
        if (months < 24) return months + (months === 1 ? ' month' : ' months');
        var y = Math.floor(months / 12), rem = months % 12;
        return y + (y === 1 ? ' year' : ' years') + (rem ? ' ' + rem + ' mo' : '');
    }
    function showAge() {
        var dob = form.querySelector('input[name="child_dob"]');
        var trig = dob && dob.nextElementSibling;
        if (!trig || !trig.classList.contains('dob-trigger')) return;
        var span = trig.querySelector('.age-in');
        if (!span) {
            span = document.createElement('span');
            span.className = 'age-in';
            trig.insertBefore(span, trig.querySelector('svg'));
        }
        span.textContent = ageText(dob.value);
    }
    var dobInput = form.querySelector('input[name="child_dob"]');
    if (dobInput) dobInput.addEventListener('change', showAge);

    form.addEventListener('reset', function () {
        setTimeout(function () { syncHomeAddress(); showAge(); }, 0);
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        var finder = window.vpkFinder;
        var missing = finder ? finder.check() : null;
        if (missing) {
            msg.style.display = 'none';
            missing.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        var submitBtn = form.querySelector('[type="submit"]');
        submitBtn.disabled = true;
        msg.style.display = 'none';
        msg.className = 'wpcf7-response-output';

        var formData = new FormData(form);
        if (finder) finder.fill(formData);

        fetch(vaccination_ajax.ajax_url, { method: 'POST', body: formData })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                submitBtn.disabled = false;
                msg.style.display = 'block';
                if (data.success) {
                    msg.classList.add('is-success');
                    msg.textContent = "Booking received! Our team will contact you shortly to confirm your appointment.";
                    form.reset();
                    if (finder) finder.reset();
                    msg.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    // the picker drops .dob-trigger-ph once a date is chosen, so reset by trigger instead
                    document.querySelectorAll('#vb-form-wrap .dob-trigger').forEach(function (t) {
                        var s = t.querySelector('span');
                        s.textContent = 'dd/mm/yyyy';
                        s.classList.add('dob-trigger-ph');
                    });
                } else {
                    msg.classList.add('is-error');
                    msg.textContent = (data.data && data.data.message) || 'Something went wrong. Please try again or call us.';
                }
            })
            .catch(function () {
                submitBtn.disabled = false;
                msg.style.display = 'block';
                msg.classList.add('is-error');
                msg.textContent = 'Network error — please try again or call us.';
            });
    });
})();
</script>

<?php get_footer(); ?>
