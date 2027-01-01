<?php
/**
 * Template Name: Vaccination Schedule Page
 *
 * Child vaccination ages: our clinic's schedule and the free government (EPI) one.
 * Data: vaccinepk_immunization_schedule_data() in functions.php.
 */
get_header();

$schedules = vaccinepk_immunization_schedule_data();
$whatsapp  = preg_replace( '/[^0-9]/', '', (string) pods( 'site_contact_settings' )->field( 'whatsapp_number' ) );
?>

<style>
.vs-wrap { max-width: 860px; margin: 0 auto; padding: 0 16px; }
.vs-top { padding: 56px 0 44px; }
.vs-top h1 { font-size: clamp(1.9rem, 5vw, 2.6rem); line-height: 1.15; margin: 0 0 16px; }
.vs-top p { font-size: 1.05rem; line-height: 1.6; max-width: 620px; margin: 0; }

.vs-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin: 32px 0 20px; }
.vs-tab {
    min-height: 44px; padding: 8px 18px; border: 1px solid #c7c7cc; border-radius: 50px;
    background: #fff; color: var(--color-ink-strong); font-size: 15px; font-weight: 600;
}
.vs-tab:hover { border-color: var(--color-ink-strong); }
.vs-tab[aria-pressed="true"] { background: var(--color-ink-strong); border-color: var(--color-ink-strong); color: #fff; }
.vs-lead { margin: 0 0 24px; line-height: 1.6; }

.vs-age { display: grid; grid-template-columns: 130px minmax(0, 1fr); gap: 0 24px; border-top: 1px solid var(--color-sand); scroll-margin-top: 96px; }
.vs-age h2 { font-size: 1.15rem; margin: 0; padding: 18px 0; }
.vs-row { display: flex; justify-content: space-between; align-items: flex-start; gap: 4px 20px; padding: 16px 0; }
.vs-row + .vs-row { border-top: 1px solid var(--color-ivory); }
.vs-name { font-weight: 600; color: var(--color-ink-strong); }
a.vs-name { color: var(--color-blue); text-decoration: none; }
a.vs-name:hover { text-decoration: underline; }
.vs-row p { margin: 2px 0 0; font-size: 14px; line-height: 1.5; color: var(--color-ink); }
.vs-row .stock-label { flex: none; width: 190px; margin-top: 3px; white-space: normal; align-items: baseline; }

.vs-note { border-top: 1px solid var(--color-sand); padding: 24px 0 0; margin: 0 0 40px; font-size: 14px; line-height: 1.6; }
.vs-note p { margin: 0 0 10px; }
.vs-cta {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 18px 24px;
    background: var(--color-ivory); border-radius: 18px; padding: 28px; margin-bottom: 64px;
}
.vs-cta h3 { font-size: 1.2rem; margin: 0 0 4px; }
.vs-cta p { margin: 0; font-size: 15px; }
.vs-cta > div:first-child { flex: 1 1 300px; }
.vs-actions { display: flex; flex-wrap: wrap; gap: 10px; }
.vs-btn {
    display: inline-flex; align-items: center; gap: 8px; min-height: 48px; padding: 10px 24px;
    border-radius: 999px; border: 1px solid #86868b; color: var(--color-ink-strong); font-weight: 600; font-size: 15px; text-decoration: none;
}
.vs-btn-book { background: var(--color-blue); border-color: var(--color-blue); color: #fff; }
.vs-btn-book:hover { background: #005a8c; color: #fff; }

@media (max-width: 640px) {
    .vs-age { display: block; padding: 18px 0 6px; }
    .vs-age h2 { padding: 0 0 4px; }
    .vs-row { display: block; padding: 12px 0; }
    .vs-row .stock-label { width: auto; margin-top: 6px; }
    .vs-actions { width: 100%; }
    .vs-btn { flex: 1 0 100%; justify-content: center; }
}

.vs-list[hidden], .vs-age[hidden], .vs-row[hidden] { display: none; }
</style>

<section class="vs-top page-top">
    <div class="vs-wrap">
        <h1>Child vaccination schedule in Pakistan</h1>
        <p>What the free government programme (EPI) gives, and what we give at our clinic, from birth to 10 years.</p>
    </div>
</section>

<div class="vs-wrap">
    <div class="vs-tabs" role="group" aria-label="Choose a schedule">
        <button type="button" class="vs-tab" data-view="clinic" aria-pressed="true">Our clinic</button>
        <button type="button" class="vs-tab" data-view="epi" aria-pressed="false">Free EPI</button>
        <button type="button" class="vs-tab" data-view="gaps" aria-pressed="false">Not in EPI</button>
    </div>

    <?php foreach ( $schedules as $key => $ages ) : ?>
    <div class="vs-list" data-list="<?php echo esc_attr( $key ); ?>"<?php echo $key === 'clinic' ? '' : ' hidden'; ?>>
        <p class="vs-lead">
            <?php if ( $key === 'clinic' ) : ?>
                The label shows when EPI gives the same protection free. Started at an EPI centre? Those doses count. Bring the card and we'll continue from there.
            <?php else : ?>
                These vaccines are free at government EPI centres.
            <?php endif; ?>
        </p>
        <?php foreach ( $ages as $age ) : ?>
        <section class="vs-age" id="<?php echo esc_attr( $age['slug'] ); ?>">
            <h2><?php echo esc_html( $age['label'] ); ?></h2>
            <div>
                <?php foreach ( $age['vaccines'] as $v ) :
                    $is_age = strpos( $v['label'], 'at ' ) === 0;
                    $gap    = $v['label'] === '';
                ?>
                <div class="vs-row"<?php echo $key === 'clinic' && $gap ? ' data-gap' : ''; ?>>
                    <div>
                        <?php if ( $v['slug'] ) : ?>
                            <a class="vs-name" href="<?php echo esc_url( home_url( '/vaccine/' . $v['slug'] . '/' ) ); ?>"><?php echo esc_html( $v['name'] ); ?></a>
                        <?php else : ?>
                            <span class="vs-name"><?php echo esc_html( $v['name'] ); ?></span>
                        <?php endif; ?>
                        <p><?php echo esc_html( $v['disease'] ); ?><?php if ( $v['note'] ) : ?><br><?php echo esc_html( $v['note'] ); ?><?php endif; ?></p>
                    </div>
                    <?php if ( $key === 'clinic' ) : ?>
                        <span class="stock-label<?php echo $gap ? ' is-out' : ''; ?>"><?php echo esc_html( $gap ? 'Not in EPI' : ( $is_age ? 'EPI: free ' . $v['label'] : $v['label'] ) ); ?></span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>

    <div class="vs-note">
        <p>EPI ages are from the <a href="https://www.epi.gov.pk/immunization-schedule/" target="_blank" rel="noopener">Federal Directorate of Immunization's chart</a>. In September 2026 the government approved a 6-in-1 vaccine for EPI at the same ages. Your EPI centre can tell you which one it gives.</p>
        <p>This is the usual plan for a healthy child. Our doctor may change it for your child's health, or if doses were missed.</p>
    </div>

    <div class="vs-cta">
        <div>
            <h3>Missed a dose, or not sure?</h3>
            <p>Send us a photo of the vaccine card on WhatsApp and we'll tell you what is due.</p>
        </div>
        <div class="vs-actions">
            <?php if ( $whatsapp ) : ?>
            <a class="vs-btn" href="https://wa.me/<?php echo esc_attr( $whatsapp ); ?>?text=<?php echo rawurlencode( 'Hi! Please check which vaccines my child is due. I am sending a photo of the vaccine card.' ); ?>" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> Send the card</a>
            <?php endif; ?>
            <a class="vs-btn vs-btn-book" href="<?php echo esc_url( home_url( '/booking/' ) ); ?>">Book</a>
        </div>
    </div>
</div>

<script>
(function () {
    var tabs = document.querySelectorAll('.vs-tab'), lists = document.querySelectorAll('.vs-list');
    function show(view) {
        var list = view === 'epi' ? 'epi' : 'clinic';
        tabs.forEach(function (t) { t.setAttribute('aria-pressed', t.dataset.view === view ? 'true' : 'false'); });
        lists.forEach(function (l) { l.hidden = l.dataset.list !== list; });
        document.querySelectorAll('[data-list="clinic"] .vs-age').forEach(function (age) {
            var left = 0;
            age.querySelectorAll('.vs-row').forEach(function (row) {
                row.hidden = view === 'gaps' && !row.hasAttribute('data-gap');
                if (!row.hidden) left++;
            });
            age.hidden = !left;
        });
    }
    tabs.forEach(function (t) { t.addEventListener('click', function () { show(t.dataset.view); }); });
    if (location.hash.indexOf('#epi') === 0) {
        show('epi');
        var age = document.getElementById(location.hash.slice(1));
        if (age) age.scrollIntoView();
    }
})();
</script>

<?php get_footer(); ?>
