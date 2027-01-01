<?php
/**
 * Template Name: Vaccine Pricing Page
 */
get_header();

$site_settings = pods( 'site_contact_settings' );
$whatsapp      = $site_settings->field( 'whatsapp_number' );
$whatsapp_link = preg_replace( '/[^0-9]/', '', (string) $whatsapp );

$category_tabs = [
    'all'                   => 'All',
    'child-vaccines'        => 'Child Vaccines',
    'adult-vaccines'        => 'Adult Vaccines',
    'travel-vaccines'       => 'Travel Vaccines',
    'flu-vaccines'          => 'Flu Vaccines',
    'special-circumstances' => 'Special Circumstances',
];
?>

<style>
/* ===== PRICING PAGE STYLES ===== */
.vc-pricing-wrap {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 20px 40px;
}

/* CATEGORY TABS */
.vc-cat-tabs {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  justify-content: center;
  margin: 0 0 40px;
}
.vc-cat-tab {
  font-size: 0.85rem;
  font-weight: 600;
  padding: 9px 18px;
  border-radius: 50px;
  border: 1px solid #d2d2d7;
  background: #fff;
  color: #515154;
  cursor: pointer;
  transition: all .2s ease;
}
.vc-cat-tab:hover { border-color: #1d1d1f; color: #1d1d1f; }
.vc-cat-tab.active { background: #1d1d1f; border-color: #1d1d1f; color: #fff; }

/* GROUP HEADING */
.vaccine-group-title {
  font-family: var(--font-display);
  font-size: 1.7rem;
  font-weight: 700;
  color: #1d1d1f;
  margin: 50px 0 20px;
}
.vaccine-group:first-of-type .vaccine-group-title { margin-top: 0; }

/* GRID */
.vaccine-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 25px;
  margin-bottom: 20px;
}
@media (max-width: 900px) { .vaccine-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 580px) { .vaccine-grid { grid-template-columns: 1fr; } }

/* CARD */
.vc-card {
  background: #f5f5f7;
  border-radius: 20px;
  overflow: hidden;
  transition: transform 0.3s;
  position: relative;
}
.vc-card:hover {
  transform: translateY(-4px);
}
.vc-card-img {
  width: 100%;
  height: 200px;
  object-fit: cover;
  object-position: center;
  background: #000;
  box-sizing: border-box;
  cursor: pointer;
  display: block;
}
.vc-card-img-placeholder {
  width: 100%;
  height: 160px;
  background: #e3e3e6;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 3rem;
  cursor: pointer;
}
.vc-card-body {
  padding: 18px;
}
.vc-card-body h3 {
  font-size: 1.1rem;
  color: #1d1d1f;
  margin: 0 0 10px;
  font-weight: 700;
  cursor: pointer;
}
.vc-card-meta {
  list-style: none;
  padding: 0;
  margin: 0 0 12px;
  font-size: 0.85rem;
  color: #515154;
}
.vc-card-meta li {
  padding: 3px 0;
  border-bottom: 1px solid #e3e3e6;
}
.vc-card-meta li:last-child { border: none; }
.vc-card-meta li span.label {
  font-weight: 600;
  color: #515154;
  min-width: 90px;
  display: inline-block;
}
.vc-price-tag {
  font-size: 1.4rem;
  font-weight: 700;
  color: #1d1d1f;
  margin-top: 10px;
}
.vc-price-tag .currency { font-size: 0.9rem; font-weight: 500; }

/* ADD TO CALCULATOR */
.vc-select-row {
  padding: 0 18px 18px;
  font-size: 0.85rem;
  font-weight: 600;
  color: #515154;
}
.vc-select-row:has(.vc-add-calc[style*="none"]) { display: none; }
.vc-add-calc {
  width: 100%;
  min-height: 44px;
  border: 1px solid #006ca8;
  border-radius: 999px;
  background: transparent;
  color: #006ca8;
  font-weight: 600;
  cursor: pointer;
}
.vc-add-calc[aria-pressed="true"] { background: #1d1d1f; border-color: #1d1d1f; color: #fff; }
.vc-card.vc-card-selected { box-shadow: 0 0 0 2px #1d1d1f; }
.vc-card-unavailable .vc-select-row { color: #6e6e73; }

/* ===== MODAL ===== */
.vc-modal-overlay {
  display: none;
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,0.65);
  z-index: 99999;
  align-items: center;
  justify-content: center;
  padding: 20px;
}
.vc-modal-overlay.active { display: flex; }

.vc-modal-box {
  background: #fff;
  border-radius: 20px;
  max-width: 620px;
  width: 100%;
  overflow: hidden;
  animation: modalSlide 0.35s ease;
  position: relative;
  max-height: 88vh;

  overflow-y: auto;
  scrollbar-width: thin;
  scrollbar-color: #86868b #f5f5f7;
}

.vc-modal-box::-webkit-scrollbar { width: 7px; }
.vc-modal-box::-webkit-scrollbar-track { background: #f5f5f7; border-radius: 0 20px 20px 0; }
.vc-modal-box::-webkit-scrollbar-thumb { background: #86868b; border-radius: 10px; border: 1px solid #f5f5f7; }

@keyframes modalSlide {
  from { transform: translateY(40px); opacity: 0; }
  to   { transform: translateY(0); opacity: 1; }
}
.vc-modal-close {
  position: sticky;
  top: 12px;
  float: right;
  margin: 12px 14px 0 0;
  width: 34px;
  height: 34px;
  background: rgba(255,255,255,0.92);
  border: none;
  border-radius: 50%;
  cursor: pointer;
  color: #515154;
  font-size: 1.4rem;
  line-height: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 2px 8px rgba(0,0,0,0.15);
  z-index: 10;
  transition: background 0.2s, color 0.2s;
}
.vc-modal-close:hover { background: #1d1d1f; color: #fff; }
.vc-modal-image {
  width: 100%;
  height: 280px;
  object-fit: contain;
  object-position: center;
  background: #000;
  box-sizing: border-box;
  display: block;
  margin-top: -46px;
}
.vc-modal-image-placeholder {
  width: 100%;
  height: 220px;
  background: #e3e3e6;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 5rem;
  margin-top: -46px;
}
.vc-modal-content { padding: 24px 28px 32px; }
.vc-modal-content h2 { font-size: 1.7rem; color: #1d1d1f; margin: 0 0 6px; }
.vc-modal-vaccine-badge {
  display: inline-block;
  background: #f5f5f7;
  color: #515154;
  padding: 4px 14px;
  border-radius: 20px;
  font-size: 0.85rem;
  font-weight: 600;
  margin-bottom: 20px;
}
.vc-modal-details {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
  margin-bottom: 20px;
}
.vc-modal-detail-item {
  background: #f5f5f7;
  border-radius: 10px;
  padding: 12px 15px;
}
.vc-modal-detail-item .d-label {
  font-size: 0.78rem;
  color: #6e6e73;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  margin-bottom: 4px;
}
.vc-modal-detail-item .d-value { font-size: 1rem; font-weight: 700; color: #1d1d1f; }
.vc-modal-price-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: #f5f5f7;
  border-radius: 12px;
  padding: 16px 20px;
  margin-bottom: 20px;
}
.vc-modal-price-row .mp-label { font-size: 0.95rem; color: #515154; }
.vc-modal-price-row .mp-price { font-size: 2rem; font-weight: 700; color: #1d1d1f; }
.vc-modal-description {
  color: #515154;
  line-height: 1.7;
  font-size: 0.95rem;
  border-top: 1px solid #e3e3e6;
  padding-top: 18px;
}
</style>

<!-- ================= PAGE HEADER ================= -->
<section class="page-header" style="padding: 80px 0 60px;">

    <div class="container" style="position: relative; z-index: 1;">
        <div class="row">
            <div class="col-lg-10 mx-auto text-center">
                <nav aria-label="breadcrumb" class="mb-4">
                    <ol class="breadcrumb justify-content-center" style="background: transparent;">
                        <li class="breadcrumb-item"><a href="<?php echo home_url(); ?>"><i class="bi bi-house-fill"></i> Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Pricing</li>
                    </ol>
                </nav>
                <h1 class="display-4 fw-bold mb-3">Vaccine Pricing &amp; Availability</h1>
                <p class="lead">Transparent pricing with no hidden charges. Get one total for the whole family, or browse every price below.</p>
            </div>
        </div>
    </div>
</section>

<div class="vc-pricing-wrap">

  <?php vaccinepk_render_pricing_calculator( $whatsapp_link ); ?>

  <!-- ================= CATEGORY TABS ================= -->
  <div class="vc-cat-tabs" id="vcCatTabs">
    <?php foreach ( $category_tabs as $slug => $label ) : ?>
      <button type="button" class="vc-cat-tab<?php echo $slug === 'all' ? ' active' : ''; ?>" data-cat="<?php echo esc_attr( $slug ); ?>">
        <?php echo esc_html( $label ); ?>
      </button>
    <?php endforeach; ?>
  </div>

  <?php
  $brands = get_posts( [
      'post_type'      => 'brand',
      'posts_per_page' => -1,
      'post_status'    => 'publish',
      'orderby'        => 'title',
      'order'          => 'ASC',
  ] );

  if ( ! $brands ) {
      echo '<p style="text-align:center;color:#6e6e73;">No vaccine data found. Please add brands from the dashboard.</p>';
  } else {
      // Group brands by their parent vaccine's title so cards for the same
      // disease (e.g. two Hepatitis B doses) sit under one heading, same as
      // the page looked before. A brand with no linked vaccine falls back to
      // its own vaccine_name text so nothing silently disappears from the page.
      $grouped = [];
      foreach ( $brands as $brand ) {
          $brand_pod = pods( 'brand', $brand->ID );

          // Pods relationship fields return an array of related item arrays
          // (each with at least 'ID'), or an empty array when nothing is linked.
          $related        = $brand_pod->field( 'parent_vaccine' );
          $parent_vaccine_id = 0;
          if ( is_array( $related ) && ! empty( $related ) ) {
              $first = reset( $related );
              $parent_vaccine_id = is_array( $first ) ? (int) ( $first['ID'] ?? 0 ) : (int) $first;
          }
          $parent_vaccine = $parent_vaccine_id ? get_post( $parent_vaccine_id ) : null;

          $group_label = $parent_vaccine ? $parent_vaccine->post_title : get_post_meta( $brand->ID, 'vaccine_name', true );
          if ( ! $group_label ) $group_label = 'Other';

          // Category comes from the brand's own Categories field when set,
          // else falls back to its parent vaccine's tags, else 'Other' vaccine's own taxonomy.
          $brand_cat_terms = wp_get_post_terms( $brand->ID, 'vaccine_category', [ 'fields' => 'slugs' ] );
          if ( is_wp_error( $brand_cat_terms ) || empty( $brand_cat_terms ) ) {
              $brand_cat_terms = $parent_vaccine
                  ? wp_get_post_terms( $parent_vaccine->ID, 'vaccine_category', [ 'fields' => 'slugs' ] )
                  : [];
              if ( is_wp_error( $brand_cat_terms ) ) $brand_cat_terms = [];
          }

          $grouped[ $group_label ][] = [
              'post'       => $brand,
              'categories' => $brand_cat_terms,
          ];
      }
      ksort( $grouped );

      foreach ( $grouped as $group_label => $cards ) :
  ?>

  <div class="vaccine-group" data-group="<?php echo esc_attr( sanitize_title( $group_label ) ); ?>">
    <div class="vaccine-group-title"><?php echo esc_html( $group_label ); ?></div>
    <div class="vaccine-grid">
      <?php foreach ( $cards as $entry ) :
          $card         = $entry['post'];
          $cats         = $entry['categories'];
          $thumb        = get_the_post_thumbnail_url( $card->ID, 'medium_large' );
          $disease      = get_post_meta( $card->ID, 'disease', true );
          $manufacturer = get_post_meta( $card->ID, 'manufacturer_name', true );
          $price        = get_post_meta( $card->ID, 'price', true );
          $avail        = get_post_meta( $card->ID, 'availability', true );
          $avail_bool   = ( $avail === '1' || strtolower( $avail ) === 'yes' || $avail === true );
          $full_content = apply_filters( 'the_content', get_post_field( 'post_content', $card->ID ) );
      ?>
      <div class="vc-card<?php echo $avail_bool ? '' : ' vc-card-unavailable'; ?>"
           data-categories="<?php echo esc_attr( implode( ',', $cats ) ); ?>"
           data-id="<?php echo esc_attr( $card->ID ); ?>"
           data-title="<?php echo esc_attr( $card->post_title ); ?>"
           data-vaccine="<?php echo esc_attr( $group_label ); ?>"
           data-disease="<?php echo esc_attr( $disease ); ?>"
           data-manufacturer="<?php echo esc_attr( $manufacturer ); ?>"
           data-price="<?php echo esc_attr( $price ); ?>"
           data-avail="<?php echo $avail_bool ? 'yes' : 'no'; ?>"
           data-thumb="<?php echo esc_attr( $thumb ); ?>"
           data-content="<?php echo esc_attr( $full_content ); ?>"
      >
        <span class="stock-label on-photo<?php echo $avail_bool ? '' : ' is-out'; ?>"><?php echo $avail_bool ? 'Available' : 'Unavailable'; ?></span>

        <?php if ( $thumb ) : ?>
          <img class="vc-card-img <?php echo esc_attr( vaccinepk_photo_class( $card->ID ) ); ?>" loading="lazy" src="<?php echo esc_url( $thumb ); ?>" alt="<?php echo esc_attr( $card->post_title ); ?>" onclick="vcOpenModal(this.closest('.vc-card'))">
        <?php else : ?>
          <div class="vc-card-img-placeholder" onclick="vcOpenModal(this.closest('.vc-card'))">💉</div>
        <?php endif; ?>

        <div class="vc-card-body">
          <h3 onclick="vcOpenModal(this.closest('.vc-card'))"><?php echo esc_html( $card->post_title ); ?></h3>
          <ul class="vc-card-meta">
            <?php if ( $disease ) : ?>
            <li><span class="label">Disease:</span> <?php echo esc_html( $disease ); ?></li>
            <?php endif; ?>
            <?php if ( $manufacturer ) : ?>
            <li><span class="label">Manufacturer:</span> <?php echo esc_html( $manufacturer ); ?></li>
            <?php endif; ?>
          </ul>
          <?php if ( $price ) : ?>
          <div class="vc-price-tag">
            <span class="currency">PKR </span><?php echo esc_html( number_format( (float) $price ) ); ?>
          </div>
          <?php endif; ?>
        </div>

        <div class="vc-select-row">
          <?php if ( $avail_bool ) : ?>
          <button type="button" class="vc-add-calc" data-brand="<?php echo esc_attr( $card->ID ); ?>" style="display:none">+ Add to calculator</button>
          <?php else : ?>
          Currently unavailable
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <?php
      endforeach;
  }
  ?>

</div><!-- .vc-pricing-wrap -->

<?php vaccinepk_render_pricing_calculator_bar(); ?>

<!-- ===== MODAL ===== -->
<div class="vc-modal-overlay" id="vcModal" onclick="vcCloseModal(event)">
  <div class="vc-modal-box">

    <button class="vc-modal-close" onclick="vcCloseModalDirect()">&times;</button>

    <div id="vcModalImageWrap"></div>

    <div class="vc-modal-content">
      <h2 id="vcModalTitle"></h2>
      <div id="vcModalVaccineBadge" class="vc-modal-vaccine-badge"></div>
      <div class="vc-modal-details" id="vcModalDetails"></div>
      <div class="vc-modal-price-row">
        <span class="mp-label">💰 Price</span>
        <span class="mp-price" id="vcModalPrice"></span>
      </div>
      <div class="vc-modal-description" id="vcModalDesc"></div>
    </div>

  </div>
</div>

<script>
function vcOpenModal(el) {
  var title        = el.getAttribute('data-title');
  var vaccine      = el.getAttribute('data-vaccine');
  var disease      = el.getAttribute('data-disease');
  var manufacturer = el.getAttribute('data-manufacturer');
  var price        = el.getAttribute('data-price');
  var avail        = el.getAttribute('data-avail');
  var thumb        = el.getAttribute('data-thumb');
  var content      = el.getAttribute('data-content');

  document.getElementById('vcModalTitle').textContent = title;
  document.getElementById('vcModalVaccineBadge').textContent = '💉 ' + vaccine;

  var imgWrap = document.getElementById('vcModalImageWrap');
  if (thumb) {
    imgWrap.innerHTML = '<img class="vc-modal-image" src="' + thumb + '" alt="' + title + '">';
  } else {
    imgWrap.innerHTML = '<div class="vc-modal-image-placeholder">💉</div>';
  }

  var availHtml = avail === 'yes'
    ? '<span class="stock-label">Available</span>'
    : '<span class="stock-label is-out">Unavailable</span>';

  document.getElementById('vcModalDetails').innerHTML =
    '<div class="vc-modal-detail-item"><div class="d-label">Disease</div><div class="d-value">' + (disease||'—') + '</div></div>' +
    '<div class="vc-modal-detail-item"><div class="d-label">Manufacturer</div><div class="d-value">' + (manufacturer||'—') + '</div></div>' +
    '<div class="vc-modal-detail-item"><div class="d-label">Availability</div><div class="d-value">' + availHtml + '</div></div>' +
    '<div class="vc-modal-detail-item"><div class="d-label">Vaccine</div><div class="d-value">' + vaccine + '</div></div>';

  var priceNum = parseFloat(price);
  document.getElementById('vcModalPrice').innerHTML = price
    ? '<small style="font-size:1rem;font-weight:500;">PKR </small>' + priceNum.toLocaleString()
    : 'Contact Us';

  document.getElementById('vcModalDesc').innerHTML = content || '';

  document.querySelector('.vc-modal-box').scrollTop = 0;

  document.getElementById('vcModal').classList.add('active');
  document.body.style.overflow = 'hidden';
}

function vcCloseModal(e) {
  if (e.target === document.getElementById('vcModal')) vcCloseModalDirect();
}
function vcCloseModalDirect() {
  document.getElementById('vcModal').classList.remove('active');
  document.body.style.overflow = '';
}
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') vcCloseModalDirect();
});

/* ================= CATEGORY FILTER ================= */
document.addEventListener('DOMContentLoaded', function () {
  var tabs  = document.querySelectorAll('.vc-cat-tab');
  var cards = document.querySelectorAll('.vc-card');
  var groups = document.querySelectorAll('.vaccine-group');

  function applyFilter(cat) {
    cards.forEach(function (card) {
      if (cat === 'all') { card.style.display = ''; return; }
      var cardCats = (card.getAttribute('data-categories') || '').split(',');
      card.style.display = cardCats.indexOf(cat) !== -1 ? '' : 'none';
    });

    // Hide a whole group heading if every card inside it is filtered out.
    groups.forEach(function (group) {
      var visibleCards = group.querySelectorAll('.vc-card:not([style*="display: none"])');
      group.style.display = visibleCards.length ? '' : 'none';
    });
  }

  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      tabs.forEach(function (t) { t.classList.remove('active'); });
      tab.classList.add('active');
      applyFilter(tab.getAttribute('data-cat'));
    });
  });
});
</script>

<?php get_footer(); ?>
