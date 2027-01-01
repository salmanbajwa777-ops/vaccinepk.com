<?php
/**
 * Plain text pages: Privacy Policy, Terms and Conditions.
 */
get_header();
the_post();
?>
<style>
.pg-wrap { max-width: 800px; margin: 0 auto; padding: 0 16px; }
.pg-top { padding: 48px 0 36px; }
.pg-top h1 { font-size: clamp(1.9rem, 5vw, 2.6rem); line-height: 1.15; margin: 0; }
.pg-text { padding-top: 36px; padding-bottom: 72px; line-height: 1.7; }
.pg-text h2 { font-size: 1.35rem; margin: 36px 0 10px; }
.pg-text h3 { font-size: 1.1rem; margin: 24px 0 10px; }
.pg-text li { margin-bottom: 8px; }
.pg-text table { margin-bottom: 18px; }
.pg-text td, .pg-text th { overflow-wrap: break-word; }
</style>
<section class="pg-top page-top">
    <div class="pg-wrap"><h1><?php the_title(); ?></h1></div>
</section>
<div class="pg-wrap pg-text">
    <?php the_content(); ?>
</div>
<?php get_footer(); ?>
