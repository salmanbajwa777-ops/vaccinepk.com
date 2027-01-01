<?php
/**
 * Wrong or old address. WordPress keeps the 404 status by itself.
 */
get_header();
$links = [
    [ '/vaccines/', 'Vaccines', 'Every vaccine we give, for children, adults and travellers' ],
    [ '/pricing/', 'Prices', 'Brands, prices and the visit fee' ],
    [ '/vaccination-schedule/', 'Child vaccination schedule', 'Which vaccine is due at which age' ],
    [ '/contact/', 'Contact us', 'Every day, 9 AM to 9 PM' ],
];
?>
<style>
.nf-wrap { max-width: 800px; margin: 0 auto; padding: 0 16px; }
.nf-top { padding: 48px 0 40px; }
.nf-top h1 { font-size: clamp(1.9rem, 5vw, 2.6rem); line-height: 1.15; margin: 0; }
.nf-top p { margin: 18px 0 24px; max-width: 52ch; }
.nf-search { display: flex; align-items: center; gap: 12px; width: 100%; min-height: 54px; padding: 0 18px; background: #fff; border: 1px solid #c7c7cc; border-radius: 12px; color: var(--color-label-muted); font-size: 16px; text-align: left; }
.nf-search i { color: var(--color-ink-strong); }
.nf-list { list-style: none; margin: 0 auto; padding-top: 12px; padding-bottom: 72px; }
.nf-list li { border-bottom: 1px solid var(--color-sand); }
.nf-list a { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 20px 0; text-decoration: none; color: var(--color-ink); }
.nf-list strong { display: block; color: var(--color-ink-strong); font-size: 1.1rem; font-weight: 600; }
.nf-list i { color: var(--color-blue); }
.nf-list a:hover strong { color: var(--color-blue); }
</style>
<section class="page-top nf-top">
    <div class="nf-wrap">
        <h1>Page not found</h1>
        <p>This link is old or has a typing mistake. Search for a vaccine, or open one of the pages below.</p>
        <button type="button" class="nf-search" id="nfSearch"><i class="bi bi-search"></i> Search vaccines or diseases</button>
    </div>
</section>
<ul class="nf-wrap nf-list">
    <?php foreach ( $links as $l ) : ?>
    <li><a href="<?php echo esc_url( home_url( $l[0] ) ); ?>"><span><strong><?php echo esc_html( $l[1] ); ?></strong><?php echo esc_html( $l[2] ); ?></span><i class="bi bi-chevron-right" aria-hidden="true"></i></a></li>
    <?php endforeach; ?>
</ul>
<script>
// Opens the search in the page header.
document.getElementById('nfSearch').addEventListener('click', function () {
    window.scrollTo(0, 0);
    document.getElementById('searchToggleBtn').click();
});
</script>
<?php get_footer(); ?>
