<?php
/**
 * Template Name: MMR Campaign (/mmr-vaccine)
 *
 * Temporary landing page for the Dec 2026 MMR/mumps campaign (see MMR-LANDING-SPEC.md).
 * Single job: start a WhatsApp booking. noindex, because the blog post and /vaccine/mmr/
 * carry search. When the campaign ends, 301 this page to /vaccine/mmr/.
 */

add_filter( 'wp_robots', 'wp_robots_no_robots' ); // noindex, follow

// Campaign constants (D5): one price everywhere.
$mmr_vaccine_price = 3997;
$mmr_service_price = vaccinepk_visit_fees()['one']; // Settings > Visit fees
$mmr_total_price   = $mmr_vaccine_price + $mmr_service_price;
$mmr_hero_image_id = 412; // team photo; swap for a vial close-up when available

// City => has a clinic (true) or home visits only (false). Edit here if this changes.
$mmr_cities = [
    'Islamabad'  => true,
    'Rawalpindi' => false,
    'Lahore'     => true,
    'Faisalabad' => true,
    'Multan'     => true,
    'Sialkot'    => true,
    'Karachi'    => true,
];

$site_settings = pods( 'site_contact_settings' );
$wa_digits     = preg_replace( '/[^0-9]/', '', (string) $site_settings->field( 'whatsapp_number' ) );
if ( ! $wa_digits ) $wa_digits = '923000465544';
$wa_display    = '0' . substr( $wa_digits, -10, 3 ) . ' ' . substr( $wa_digits, -7 ); // 0300 0465544

function vaccinepk_mmr_wa( $digits, $city = '' ) {
    $text = 'MMR booking ' . ( $city ? $city . ' ' : '' ) . '(LP)';
    return 'https://wa.me/' . $digits . '?text=' . rawurlencode( $text );
}
$rs = function ( $n ) { return 'Rs ' . number_format( $n ); };

$wa_icon = '<svg class="wa-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.4 0 .5l-.4.6-.3.4c-.1.1-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.3 2.4 1.5.3.1.5.1.6-.1l.9-1.1c.2-.3.4-.2.7-.1l2 .9c.3.1.5.2.5.4.1.1.1.6-.1 1.2z"/></svg>';

get_header();
?>

<style>
.mmr-page { --wa: #25d366; }
.flu-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; font-weight: 700; font-size: 14.5px; padding: 13px 24px; border-radius: 100px; text-decoration: none; white-space: nowrap; border: none; cursor: pointer; transition: transform .15s, box-shadow .15s; }
.flu-btn-gold { background: var(--color-gold); color: var(--color-navy); }
.mmr-btn-wa { background: var(--wa); color: #fff; }
.mmr-btn-wa:hover { transform: translateY(-1px); box-shadow: 0 8px 20px rgba(37,211,102,.35); }
.mmr-btn-ghost { background: transparent; color: #fff; border: 1.5px solid rgba(255,255,255,.45); }
.wa-ico { width: 18px; height: 18px; fill: currentColor; flex: none; }

.mmr-hero { background: linear-gradient(160deg, var(--color-navy) 0%, #0e3446 55%, var(--color-navy) 100%); color: #fff; padding: 48px 0 44px; position: relative; overflow: hidden; }
.mmr-hero::before { content: ""; position: absolute; top: -50%; right: -10%; width: 500px; height: 500px; background: radial-gradient(circle, rgba(201,162,75,.14) 0%, transparent 70%); border-radius: 50%; }
.mmr-hero-grid { display: grid; grid-template-columns: 1.15fr .85fr; gap: 40px; align-items: center; position: relative; z-index: 1; }
.mmr-kicker { display: inline-flex; align-items: center; gap: 8px; background: rgba(201,162,75,.16); color: var(--color-gold); font-size: 12.5px; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; padding: 6px 12px; border-radius: 100px; margin-bottom: 14px; }
.mmr-kicker::before { content: ""; width: 7px; height: 7px; border-radius: 50%; background: var(--color-gold); }
.mmr-hero h1 { font-family: var(--font-display); font-size: 2.45rem; line-height: 1.12; font-weight: 800; color: var(--color-ivory); margin: 0 0 14px; }
.mmr-hero h1 span { color: var(--color-gold); }
.mmr-hero .lead { color: var(--color-sub-on-blue); font-size: 16px; max-width: 54ch; margin: 0 0 20px; }
.mmr-hero .lead strong { color: #fff; }
.mmr-price-chip { display: inline-flex; align-items: baseline; gap: 10px; background: rgba(255,255,255,.07); border: 1px solid rgba(255,255,255,.14); border-radius: 14px; padding: 12px 16px; margin-bottom: 22px; }
.mmr-price-chip b { white-space: nowrap; font-family: var(--font-display); font-size: 1.7rem; color: var(--color-gold); }
.mmr-price-chip small { color: var(--color-sub-on-blue); font-size: 13px; }
.mmr-cta-row { display: flex; gap: 12px; flex-wrap: wrap; }
.mmr-hero-photo { border-radius: 18px; overflow: hidden; box-shadow: 0 20px 50px rgba(0,0,0,.35); aspect-ratio: 4/3; background: #0e3446; }
.mmr-hero-photo img { width: 100%; height: 100%; object-fit: cover; display: block; }
.mmr-trust { display: flex; gap: 18px; flex-wrap: wrap; margin-top: 18px; font-size: 13px; color: var(--color-sub-on-blue); }
.mmr-trust span::before { content: "✓ "; color: var(--color-green); font-weight: 800; }

.flu-section { padding: 40px 0; }
.flu-section-label { font-size: 15px; font-weight: 800; letter-spacing: .03em; text-transform: uppercase; color: var(--color-blue); margin-bottom: 6px; }
.flu-section h2 { font-family: var(--font-display); font-weight: 700; font-size: 1.55rem; color: var(--color-ink-strong); margin: 0 0 6px; }
.flu-section .intro { color: var(--color-ink); font-size: 14.5px; margin: 0 0 22px; max-width: 62ch; }
.mmr-alt { background: #fff; border-top: 1px solid var(--color-sand); border-bottom: 1px solid var(--color-sand); }

.mmr-compare { width: 100%; border-collapse: separate; border-spacing: 0; background: #fff; border: 1px solid var(--color-sand); border-radius: 14px; overflow: hidden; font-size: 14.5px; }
.mmr-compare th, .mmr-compare td { padding: 14px 18px; text-align: left; border-bottom: 1px solid var(--color-sand); }
.mmr-compare tr:last-child td { border-bottom: none; }
.mmr-compare thead th { background: var(--color-blue-tint); color: var(--color-ink-strong); font-size: 13px; text-transform: uppercase; letter-spacing: .03em; }
.mmr-compare thead th.mmr-col { background: var(--color-navy); color: var(--color-gold); }
.mmr-compare td.mmr-col { background: var(--color-green-tint); font-weight: 600; color: var(--color-ink-strong); }
.mmr-compare tr.mmr-key td { font-weight: 700; color: var(--color-ink-strong); }
.mmr-compare tr td.yes { color: #3f8a1e; font-weight: 700; } .mmr-compare tr td.no { color: #c0392b; font-weight: 800; }
.mmr-callout { margin-top: 16px; background: var(--color-blue-tint); border-left: 4px solid var(--color-blue); border-radius: 0 10px 10px 0; padding: 12px 16px; font-size: 14px; color: var(--color-ink-strong); }

.mmr-cards { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
.mmr-card { background: var(--color-ivory); border: 1px solid var(--color-sand); border-radius: 14px; padding: 18px; }
.mmr-card h3 { font-family: var(--font-display); font-weight: 700; font-size: 1.05rem; color: var(--color-ink-strong); margin: 0 0 6px; }
.mmr-card p { font-size: 13.5px; margin: 0; }
.mmr-dose { margin-top: 18px; display: flex; gap: 10px; flex-wrap: wrap; }
.mmr-dose div { background: #fff; border: 1px dashed var(--color-blue); border-radius: 10px; padding: 10px 14px; font-size: 13.5px; color: var(--color-ink-strong); }
.mmr-warn { margin-top: 12px; font-size: 13.5px; color: #8a4b00; }

.mmr-price-wrap { display: grid; grid-template-columns: 1fr 1fr; gap: 28px; align-items: start; }
.mmr-price-box { background: #fff; border: 2px solid var(--color-gold); border-radius: 16px; overflow: hidden; }
.mmr-price-box .mmr-prow { display: flex; justify-content: space-between; gap: 16px; padding: 14px 20px; border-bottom: 1px solid var(--color-sand); font-size: 14.5px; }
.mmr-price-box .mmr-prow small { display: block; color: var(--color-label-muted); font-size: 12.5px; margin-top: 2px; }
.mmr-price-box .mmr-prow b { color: var(--color-ink-strong); white-space: nowrap; }
.mmr-price-box .total { background: var(--color-navy); color: #fff; border-bottom: none; align-items: center; }
.mmr-price-box .total b { font-family: var(--font-display); font-size: 1.6rem; color: var(--color-gold); }
.mmr-price-notes { list-style: none; padding: 0; margin: 0; }
.mmr-price-notes li { padding: 10px 0 10px 30px; position: relative; font-size: 14.5px; border-bottom: 1px solid var(--color-sand); }
.mmr-price-notes li::before { content: "✓"; position: absolute; left: 4px; color: var(--color-green); font-weight: 800; }

.mmr-cities { display: flex; flex-wrap: wrap; gap: 10px; }
.mmr-city { display: inline-flex; flex-direction: column; background: #fff; border: 1.5px solid var(--color-sand); border-radius: 12px; padding: 10px 16px; text-decoration: none; min-width: 140px; transition: border-color .15s, transform .15s; }
.mmr-city:hover { border-color: var(--wa); transform: translateY(-1px); }
.mmr-city b { color: var(--color-ink-strong); font-size: 15px; }
.mmr-city small { color: var(--color-label-muted); font-size: 12px; }
.mmr-city small.clinic { color: var(--color-blue); font-weight: 600; }

.flu-faq-item { background: #fff; border: 1px solid var(--color-sand); border-radius: 12px; overflow: hidden; margin-bottom: 12px; }
.flu-faq-item summary { padding: 16px 20px; font-weight: 700; cursor: pointer; list-style: none; display: flex; justify-content: space-between; align-items: center; font-size: 14.5px; color: var(--color-ink-strong); }
.flu-faq-item summary::-webkit-details-marker { display: none; }
.flu-faq-item summary::after { content: "+"; font-size: 20px; color: var(--color-blue); font-weight: 400; }
.flu-faq-item[open] summary::after { content: "\2212"; }
.flu-faq-item p { padding: 0 20px 18px; margin: 0; color: var(--color-ink); font-size: 14px; max-width: 68ch; }

.mmr-final { background: var(--color-navy); border-radius: 18px; padding: 28px 30px; display: flex; justify-content: space-between; align-items: center; gap: 20px; flex-wrap: wrap; color: #fff; }
.mmr-final h3 { font-family: var(--font-display); font-weight: 700; font-size: 1.3rem; margin: 0 0 4px; color: var(--color-ivory); }
.mmr-final p { margin: 0; color: var(--color-sub-on-blue); font-size: 14px; }
.mmr-more { margin-top: 18px; font-size: 14px; }

.mmr-sticky { display: none; }
@media (max-width: 900px) {
  .mmr-hero-grid, .mmr-price-wrap { grid-template-columns: 1fr; }
  .mmr-cards { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 767px) {
  .mmr-hero { padding: 28px 0 32px; }
  .mmr-hero h1 { font-size: 1.85rem; }
  .mmr-hero-photo { aspect-ratio: 16/10; }
  .mmr-price-chip { flex-wrap: wrap; gap: 2px 10px; }
  .mmr-cta-row .flu-btn { flex: 1 1 100%; }
  .mmr-cards { grid-template-columns: 1fr; }
  .mmr-compare th, .mmr-compare td { padding: 11px 10px; font-size: 13.5px; }
  .mmr-city { flex: 1 1 calc(50% - 10px); min-width: 0; }
  .mmr-final { padding: 22px; }
  .mmr-final .flu-btn { width: 100%; }
  .mmr-sticky { display: flex; position: fixed; left: 0; right: 0; bottom: 0; z-index: 50; background: #fff; border-top: 1px solid var(--color-sand); padding: 10px 14px; gap: 10px; align-items: center; box-shadow: 0 -6px 20px rgba(0,0,0,.08); }
  .mmr-sticky .price { font-size: 12px; color: var(--color-label-muted); line-height: 1.2; }
  .mmr-sticky .price b { display: block; font-family: var(--font-display); color: var(--color-ink-strong); font-size: 17px; }
  .mmr-sticky .flu-btn { flex: 1; padding: 12px 14px; }
}
@media (max-width: 767px) {
  .floating-whatsapp { display: none !important; } /* the sticky bar replaces it */
  .mmr-page { padding-bottom: 70px; }
}
</style>

<div class="mmr-page">

<section class="mmr-hero">
  <div class="container mmr-hero-grid">
    <div>
      <div class="mmr-kicker">MMR in stock now</div>
      <h1>Mumps is back. <span>MR doesn't cover it — MMR does.</span></h1>
      <p class="lead">For the past two weeks our clinic has seen <strong>about 2 children with mumps every day</strong>, and most cases are never reported. The free EPI MR shot protects against measles and rubella only. <strong>MMR is the only vaccine in Pakistan that also protects against mumps.</strong></p>
      <div class="mmr-price-chip"><b><?php echo esc_html( $rs( $mmr_total_price ) ); ?></b><small>per dose · at home or at our clinic · all inclusive</small></div>
      <div class="mmr-cta-row">
        <a class="flu-btn mmr-btn-wa" href="<?php echo esc_url( vaccinepk_mmr_wa( $wa_digits ) ); ?>" target="_blank" rel="noopener"><?php echo $wa_icon; ?>Book on WhatsApp</a>
        <a class="flu-btn mmr-btn-ghost" href="tel:+<?php echo esc_attr( $wa_digits ); ?>">Call <?php echo esc_html( $wa_display ); ?></a>
      </div>
      <div class="mmr-trust"><span>Given by trained staff</span><span>Cold chain kept</span><span>Digital vaccination record</span></div>
    </div>
    <div class="mmr-hero-photo">
      <?php echo wp_get_attachment_image( $mmr_hero_image_id, 'large', false, [ 'alt' => 'Vaccine.pk team with MMR vaccine', 'loading' => 'eager', 'fetchpriority' => 'high' ] ); ?>
    </div>
  </div>
</section>

<section class="flu-section">
  <div class="container">
    <div class="flu-section-label">MR vs MMR</div>
    <h2>Up to date on EPI? Your child can still catch mumps.</h2>
    <p class="intro">Pakistan's free EPI programme gives MR at 9 and 15 months. The extra "M" in MMR is mumps, and it is only available privately.</p>
    <table class="mmr-compare">
      <thead><tr><th></th><th>MR (EPI, free)</th><th class="mmr-col">MMR (private)</th></tr></thead>
      <tbody>
        <tr><td>Measles</td><td class="yes">✓ Yes</td><td class="mmr-col yes">✓ Yes</td></tr>
        <tr><td>Rubella</td><td class="yes">✓ Yes</td><td class="mmr-col yes">✓ Yes</td></tr>
        <tr class="mmr-key"><td>Mumps</td><td class="no">✗ No</td><td class="mmr-col yes">✓ Yes</td></tr>
        <tr><td>Where</td><td>Govt EPI centres</td><td class="mmr-col">Vaccine.pk: home or clinic</td></tr>
      </tbody>
    </table>
    <div class="mmr-callout">MMR doesn't replace EPI. It adds the mumps protection EPI leaves out.</div>
  </div>
</section>

<section class="flu-section mmr-alt">
  <div class="container">
    <div class="flu-section-label">Who needs it</div>
    <h2>Is your child due for MMR?</h2>
    <p class="intro">Send us your child's date of birth and a photo of the vaccination card on WhatsApp. We'll tell you.</p>
    <div class="mmr-cards">
      <div class="mmr-card"><h3>From 12 months</h3><p>All children: 2 doses in total.</p></div>
      <div class="mmr-card"><h3>Had only MR</h3><p>Children who got the free EPI shot still need MMR for mumps.</p></div>
      <div class="mmr-card"><h3>Teens &amp; adults</h3><p>Anyone who never had MMR or isn't sure: 2 doses, 4 weeks apart.</p></div>
      <div class="mmr-card"><h3>Planning pregnancy</h3><p>Get MMR first, then avoid pregnancy for 4 weeks.</p></div>
    </div>
    <div class="mmr-dose">
      <div><b>Dose 1:</b> from 12 months (15 months at our clinic)</div>
      <div><b>Dose 2:</b> 3 years at our clinic, or any time ≥ 4 weeks after dose 1</div>
      <div><b>Just had MR?</b> Wait 4 weeks, then MMR</div>
    </div>
    <p class="mmr-warn">⚠ Not given during pregnancy, or to people with a severely weakened immune system. Ask our doctor if unsure.</p>
  </div>
</section>

<section class="flu-section">
  <div class="container">
    <div class="flu-section-label">Price</div>
    <h2>One price. Home or clinic.</h2>
    <p class="intro">Some of our pages list the vaccine alone at <?php echo esc_html( $rs( $mmr_vaccine_price ) ); ?>. <?php echo esc_html( $rs( $mmr_total_price ) ); ?> is the full price, service charge included. There is nothing else to pay.</p>
    <div class="mmr-price-wrap">
      <div class="mmr-price-box">
        <div class="mmr-prow"><span>MMR vaccine<small>Serum Institute of India</small></span><b><?php echo esc_html( $rs( $mmr_vaccine_price ) ); ?></b></div>
        <div class="mmr-prow"><span>Service charge<small>Trained staff, cold-chain storage and transport, digital record</small></span><b><?php echo esc_html( $rs( $mmr_service_price ) ); ?></b></div>
        <div class="mmr-prow total"><span>Total per dose</span><b><?php echo esc_html( $rs( $mmr_total_price ) ); ?></b></div>
      </div>
      <ul class="mmr-price-notes">
        <li>Same price at home or at our clinic</li>
        <li>No separate visit fee</li>
        <li>Per dose: a child who needs both doses pays for each when it's given</li>
        <li>Every dose recorded in your child's digital vaccination record</li>
      </ul>
    </div>
  </div>
</section>

<section class="flu-section mmr-alt">
  <div class="container">
    <div class="flu-section-label">Where</div>
    <h2>Tap your city to book on WhatsApp</h2>
    <p class="intro">We come to your home in every city below, or you can visit one of our clinics.</p>
    <div class="mmr-cities">
      <?php foreach ( $mmr_cities as $city => $has_clinic ) : ?>
        <a class="mmr-city" href="<?php echo esc_url( vaccinepk_mmr_wa( $wa_digits, $city ) ); ?>" target="_blank" rel="noopener"><b><?php echo esc_html( $city ); ?></b><?php echo $has_clinic ? '<small class="clinic">Home + clinic</small>' : '<small>Home visit</small>'; ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="flu-section">
  <div class="container">
    <div class="flu-section-label">Common questions</div>
    <h2>Before you book</h2>
    <details class="flu-faq-item"><summary>My child got all EPI vaccines. Are they protected against mumps?</summary><p>No. EPI gives MR, which covers measles and rubella only. Mumps protection comes only from MMR.</p></details>
    <details class="flu-faq-item"><summary>My child already had mumps. Do they still need MMR?</summary><p>If a doctor confirmed it, they are probably immune to mumps, but they still benefit from the measles and rubella parts. Cheek swelling can come from other viruses too, so if you're not sure, vaccinating is safe.</p></details>
    <details class="flu-faq-item"><summary>Is MMR safe? Does it cause autism?</summary><p>MMR has been used for over 50 years. Mild fever or rash 7–12 days later is common and harmless. It does not cause autism: the 1998 paper that claimed this was fraudulent and withdrawn, and studies of millions of children found no link.</p></details>
    <details class="flu-faq-item"><summary>Is <?php echo esc_html( $rs( $mmr_total_price ) ); ?> per dose or for both doses?</summary><p>Per dose. A child who needs both doses pays for each dose when it is given.</p></details>
    <details class="flu-faq-item"><summary>Why does the website show MMR at <?php echo esc_html( $rs( $mmr_vaccine_price ) ); ?>?</summary><p><?php echo esc_html( $rs( $mmr_vaccine_price ) ); ?> is the vaccine itself. The <?php echo esc_html( $rs( $mmr_service_price ) ); ?> service charge covers trained staff, the cold chain and your child's digital record. It's the same at home or at the clinic, with no visit fee on top.</p></details>
  </div>
</section>

<section class="flu-section" style="padding-top:0">
  <div class="container">
    <div class="mmr-final">
      <div><h3>Book MMR today</h3><p>Send your child's date of birth and city. We'll confirm a slot.</p></div>
      <a class="flu-btn mmr-btn-wa" href="<?php echo esc_url( vaccinepk_mmr_wa( $wa_digits ) ); ?>" target="_blank" rel="noopener"><?php echo $wa_icon; ?>WhatsApp <?php echo esc_html( $wa_display ); ?></a>
    </div>
    <p class="mmr-more">Want the details? Read our <a href="<?php echo esc_url( home_url( '/mmr-vaccine-mumps-pakistan/' ) ); ?>">full MMR &amp; mumps guide</a> or the <a href="<?php echo esc_url( home_url( '/vaccine/mmr/' ) ); ?>">MMR vaccine page</a>.</p>
  </div>
</section>

<div class="mmr-sticky">
  <div class="price">MMR per dose<b><?php echo esc_html( $rs( $mmr_total_price ) ); ?></b></div>
  <a class="flu-btn mmr-btn-wa" href="<?php echo esc_url( vaccinepk_mmr_wa( $wa_digits ) ); ?>" target="_blank" rel="noopener"><?php echo $wa_icon; ?>Book on WhatsApp</a>
</div>

</div>

<?php get_footer(); ?>
