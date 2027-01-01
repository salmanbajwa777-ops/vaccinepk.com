<?php
/**
 * Single Feature Template
 * Template for displaying individual Feature posts
 */
get_header();

// Initialize Pods
$pod = pods('feature', get_the_ID());
?>

<style>
/* Single Feature Page Styles */
.single-feature-header {
    position: relative;
    padding: 100px 0 60px;
}

.feature-header-content {
    position: relative;
    z-index: 2;
}

.feature-icon-large {
    width: 100px;
    height: 100px;
    background: #fff;
    color: #1d1d1f;
    border-radius: 20px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 48px;
    margin-bottom: 20px;
}

.feature-content-wrapper {
    background: white;
    padding: 60px 0;
}

.feature-content {
    max-width: 900px;
    margin: 0 auto;
    font-size: 18px;
    line-height: 1.8;
    color: #1d1d1f;
}

.feature-content h1,
.feature-content h2,
.feature-content h3,
.feature-content h4,
.feature-content h5,
.feature-content h6 {
    color: #1d1d1f;
    margin-top: 40px;
    margin-bottom: 20px;
    font-weight: 700;
}

.feature-content h2 {
    font-size: 32px;
    border-bottom: 1px solid #e3e3e6;
    padding-bottom: 10px;
    margin-bottom: 25px;
}

.feature-content h3 {
    font-size: 26px;
    color: #1d1d1f;
}

.feature-content p {
    margin-bottom: 20px;
}

.feature-content ul,
.feature-content ol {
    margin-bottom: 25px;
    padding-left: 30px;
}

.feature-content li {
    margin-bottom: 12px;
    line-height: 1.7;
}

.feature-content ul li::marker {
    color: #86868b;
    font-size: 1.2em;
}

.feature-content ol li::marker {
    color: #86868b;
    font-weight: bold;
}

.feature-content img {
    max-width: 100%;
    height: auto;
    border-radius: 15px;
    margin: 30px 0;
}

.feature-content blockquote {
    background: #f5f5f7;
    padding: 20px 30px;
    margin: 30px 0;
    font-style: italic;
    color: #515154;
    border-radius: 10px;
}

.feature-content a {
    color: #006ca8;
    text-decoration: none;
    font-weight: 600;
    transition: color 0.3s ease;
}

.feature-content a:hover {
    color: #006ca8;
    text-decoration: underline;
}

.feature-content table {
    width: 100%;
    margin: 30px 0;
    border-collapse: collapse;
}

.feature-content table th,
.feature-content table td {
    padding: 12px 15px;
    border: 1px solid #e3e3e6;
    text-align: left;
}

.feature-content table th {
    background: #1d1d1f;
    color: white;
    font-weight: 600;
}

.feature-content table tr:nth-child(even) {
    background: #f5f5f7;
}

.back-to-home {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: white;
    color: #006ca8;
    padding: 12px 30px;
    border-radius: 50px;
    text-decoration: none;
    font-weight: 600;
    margin-top: 30px;
    border: 1px solid #006ca8;
    transition: all 0.3s ease;
}

.back-to-home:hover {
    background: #f5f5f7;
    color: #006ca8;
}

.related-features {
    background: #f5f5f7;
    padding: 60px 0;
}

.related-features h3 {
    text-align: center;
    color: #1d1d1f;
    margin-bottom: 40px;
    font-weight: 700;
}

/* Responsive */
@media (max-width: 768px) {
    .single-feature-header {
        padding: 60px 0 40px;
    }
    
    .feature-icon-large {
        width: 80px;
        height: 80px;
        font-size: 36px;
    }
    
    .feature-content {
        font-size: 16px;
    }
    
    .feature-content h2 {
        font-size: 26px;
    }
}
</style>

<!-- Feature Header Section -->
<section class="single-feature-header page-top">
    <div class="container">
        <div class="feature-header-content text-center">
            <?php if ($pod->field('feature_icon')) : ?>
                <div class="feature-icon-large">
                    <i class="<?php echo esc_attr($pod->field('feature_icon')); ?>"></i>
                </div>
            <?php endif; ?>
            
            <h1 class="display-4 fw-bold mb-3">
                <?php echo esc_html(get_the_title()); ?>
            </h1>
            
            <?php if ($pod->field('feature_description')) : ?>
                <p class="lead" style="font-size: 20px; max-width: 700px; margin: 0 auto;">
                    <?php echo esc_html($pod->field('feature_description')); ?>
                </p>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Feature Content Section -->
<section class="feature-content-wrapper">
    <div class="container">
        <div class="feature-content">
            <?php
            // Display featured image if available
            if (has_post_thumbnail()) {
                echo '<div class="featured-image mb-4">';
                the_post_thumbnail('large', array('class' => 'img-fluid'));
                echo '</div>';
            }
            
            // Display the main content
            if (have_posts()) :
                while (have_posts()) : the_post();
                    the_content();
                endwhile;
            endif;
            ?>
            
            <div class="text-center mt-5">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="back-to-home">
                    <i class="bi bi-arrow-left"></i>
                    Back to Home
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Related Features Section -->
<section class="related-features">
    <div class="container">
        <h3>Other Features</h3>
        <div class="row g-4">
            <?php
            // Get other features (exclude current)
            $related_features = pods('feature', array(
                'limit' => 3,
                'where' => 't.ID != ' . get_the_ID(),
                'orderby' => 'rand()'
            ));
            
            if ($related_features->total() > 0) :
                while ($related_features->fetch()) :
                    $icon = $related_features->field('feature_icon');
                    $title = $related_features->field('post_title');
                    $description = $related_features->field('feature_description');
                    $permalink = $related_features->field('permalink');
                    ?>
                    <div class="col-md-4">
                        <a href="<?php echo esc_url($permalink); ?>" class="text-decoration-none">
                            <div class="feature-box h-100">
                                <div class="feature-icon">
                                    <i class="<?php echo esc_attr($icon ?: 'bi bi-star-fill'); ?>"></i>
                                </div>
                                <h5 class="fw-bold"><?php echo esc_html($title); ?></h5>
                                <p class="text-muted mb-0"><?php echo esc_html($description); ?></p>
                            </div>
                        </a>
                    </div>
                    <?php
                endwhile;
            endif;
            ?>
        </div>
    </div>
</section>

<?php get_footer(); ?>
