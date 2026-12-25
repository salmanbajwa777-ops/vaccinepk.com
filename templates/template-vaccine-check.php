<?php
/**
 * Template Name: Vaccine Check Page
 *
 * Self-check: date of birth, doses so far, what is due. Spec: VACCINE-CHECK-SPEC.md (locked v1.1).
 * It all runs in the browser. The answers go to the clinic only with a booking or a WhatsApp message.
 */
if ( VACCINEPK_CHECK_HIDDEN ) add_filter( 'wp_robots', 'wp_robots_no_robots' );
get_header();

$vk_wa   = preg_replace( '/[^0-9]/', '', (string) pods( 'site_contact_settings' )->field( 'whatsapp_number' ) );
$vk_data = [
    'doses' => vaccinepk_check_doses(),
    'book'  => (object) vaccinepk_check_booking_map(),
    'wa'    => $vk_wa,
    'child' => home_url( '/book-child-vaccination/' ),
    'adult' => home_url( '/book-adult-vaccination/' ),
];
?>
<style>
.vk { background: #f6f3ec; color: #16232b; font-size: 16px; line-height: 1.5; padding: 28px 16px 40px; min-height: 70vh; }
.vk *, .vk-bar * { box-sizing: border-box; min-width: 0; }
.vk-in { max-width: 560px; margin: 0 auto; display: flex; flex-direction: column; gap: 16px; }
.vk p, .vk h1, .vk h2, .vk h3 { margin: 0; }
.vk h1 { font-family: Ubuntu, sans-serif; font-size: 30px; line-height: 1.15; font-weight: 700; color: #0a2a38; }
.vk h1:focus { outline: none; }
.vk-step { font-size: 14px; color: #4a575e; }
.vk-sm { font-size: 14px; color: #4a575e; }
.vk-card { background: #fff; border: 1px solid #e7e0d3; border-radius: 16px; padding: 14px 16px; display: flex; flex-direction: column; gap: 10px; }
.vk-card h2, .vk-lab { font-size: 17px; font-weight: 700; color: #0a2a38; }
.vk button, .vk-bar button { font-family: inherit; font-size: 16px; cursor: pointer; }
.vk button { scroll-margin: 130px 0 110px; }
.vk-two { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.vk-opts { display: flex; flex-wrap: wrap; gap: 6px; }
.vk-o { min-width: 46px; min-height: 46px; padding: 0 12px; border-radius: 10px; border: 2px solid #c9c0ae; background: #fff; color: #16232b; font-weight: 600; }
.vk-o[aria-pressed="true"] { background: #0b5c87; border-color: #0b5c87; color: #fff; }
.vk-epi { text-align: left; border-radius: 14px; border: 2px solid #c9a24b; background: #fffaf0; color: #0a2a38; padding: 14px 16px; line-height: 1.4; }
.vk-epi b { display: block; }
.vk-epi[aria-pressed="true"] { border-color: #0b5c87; background: #eaf2f6; }
.vk-line { min-height: 50px; padding: 8px 14px; border-radius: 10px; border: 2px solid #0b5c87; background: #fff; color: #0b5c87; font-weight: 700; }
.vk-line.dash { border-style: dashed; background: transparent; }
.vk-d { width: 100%; min-height: 48px; padding: 8px 12px; border: 2px solid #c9c0ae; border-radius: 10px; background: #fff; color: #16232b; font-weight: 600; display: flex; justify-content: space-between; align-items: center; gap: 12px; text-align: left; }
.vk-d span { color: #0b5c87; font-size: 14px; }
.vk-cal { border: 2px solid #0b5c87; border-radius: 12px; padding: 12px; background: #fff; display: flex; flex-direction: column; gap: 10px; }
.vk-ch { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; min-height: 44px; }
.vk-ch b { flex: 1; color: #0a2a38; }
.vk-ch button { min-height: 44px; min-width: 44px; padding: 0 14px; border: 0; border-radius: 22px; background: #eaf2f6; color: #0b5c87; font-size: 15px; font-weight: 600; }
.vk-g { display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px; }
.vk-g.days { grid-template-columns: repeat(7, 1fr); }
.vk-g span { text-align: center; font-size: 13px; font-weight: 600; color: #4a575e; }
.vk-g button { min-height: 46px; padding: 0; border: 1px solid #c9c0ae; border-radius: 8px; background: #faf8f3; color: #16232b; }
.vk-g button.on { background: #0b5c87; border-color: #0b5c87; color: #fff; }
.vk-g button:disabled, .vk-ch button:disabled { background: #fff; border-color: #ece7dc; color: #a39d90; cursor: default; }
.vk-grp { background: #fff; border: 1px solid #e7e0d3; border-radius: 16px; overflow: hidden; --bg: #f0ece2; --ink: #4a4334; }
.vk-grp.red { --bg: #fdeceb; --ink: #9b1c13; }
.vk-grp.gold { --bg: #fbf3e0; --ink: #6b5210; }
.vk-grp.blue { --bg: #eaf2f6; --ink: #0b5c87; }
.vk-grp h2 { display: flex; justify-content: space-between; background: var(--bg); color: var(--ink); padding: 10px 16px; font-size: 16px; font-weight: 700; }
.vk-grp > p { padding: 10px 16px 0; }
.vk-grp ul { list-style: none; margin: 0; padding: 4px 16px 8px; }
.vk-grp li { padding: 10px 0; display: grid; grid-template-columns: minmax(0,1fr) auto; gap: 0 12px; }
.vk-grp li + li { border-top: 1px solid #e7e0d3; }
.vk-grp li em { font-style: normal; font-size: 14px; font-weight: 600; color: var(--ink); text-align: right; }
.vk-grp li span { grid-column: 1 / -1; font-size: 14px; color: #4a575e; }
.vk-note { font-size: 14px; background: #fbf3e0; color: #6b5210; border-radius: 12px; padding: 12px 14px; }
.vk-bar { position: sticky; bottom: 0; z-index: 500; background: #0a2a38; padding: 12px 16px calc(12px + env(safe-area-inset-bottom)); }
.vk-bar > div { max-width: 560px; margin: 0 auto; display: flex; gap: 10px; }
.vk-bar button { min-height: 50px; border-radius: 10px; font-weight: 700; }
#vkBack { padding: 0 16px; border: 2px solid #5d7f8f; background: transparent; color: #fff; }
#vkNext { flex: 1; border: 0; background: #e0b95c; color: #0a2a38; }
#vkNext:disabled { background: #b8ad90; cursor: default; }
.vk :focus-visible { outline: 3px solid #0b5c87; outline-offset: 2px; }
.vk-bar :focus-visible { outline: 3px solid #fff; outline-offset: 2px; }
.floating-whatsapp, #backToTop { bottom: 96px !important; }
@media (max-width: 700px) { .floating-whatsapp, #backToTop { display: none !important; } }
</style>

<main class="vk"><div class="vk-in" id="vk">
    <h1>Is your child missing any vaccines?</h1>
    <noscript><p>This check needs JavaScript. Please message us on WhatsApp and we'll check for you.</p></noscript>
</div></main>
<div class="vk-bar"><div>
    <button type="button" id="vkBack" hidden>Back</button>
    <button type="button" id="vkNext" disabled>Start</button>
</div></div>
<script type="application/json" id="vkData"><?php echo wp_json_encode( $vk_data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); // phpcs:ignore -- hex-escaped JSON ?></script>
<?php
vaccinepk_check_js( 'vaccine-check-engine.js' );
vaccinepk_check_js( 'vaccine-check.js' );
get_footer();
