<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

// 🔧 Define theme version
$theme = wp_get_theme();
define( 'PW_THEME_CHILD_VERSION', $theme->get( 'Version' ) );
require_once get_stylesheet_directory() . '/includes/acf-options.php';
require_once get_stylesheet_directory() . '/includes/schema.php';
require_once get_stylesheet_directory() . '/includes/custom-post-types/staff.php';
require_once get_stylesheet_directory() . '/includes/custom-post-types/services.php';
require_once get_stylesheet_directory() . '/includes/custom-post-types/homepage-slides.php';
require_once get_stylesheet_directory() . '/includes/custom-post-types/jobs.php';
require_once get_stylesheet_directory() . '/includes/taxonomies/education.php';
require_once get_stylesheet_directory() . '/includes/taxonomies/admissions.php';




add_image_size( 'recent-post-thumbnail', 600, 500, true ); 
add_image_size( 'service-card', 800, 360, true ); 


function pw_enqueue_scripts() {
    wp_enqueue_style( 'parent-style', get_stylesheet_directory_uri() . '/assets/dist/css/style.min.css', [], PW_THEME_CHILD_VERSION );

    // Then enqueue child style, dependent on parent-style
    // wp_enqueue_style( 'pw-style', get_stylesheet_directory_uri() . '/assets/dist/css/style.min.css', ['parent-style'], PW_THEME_CHILD_VERSION );
    
    wp_enqueue_style(
        'questrial-font',
        'https://fonts.googleapis.com/css2?family=Questrial&display=swap',
        array(),
        null
    );

    wp_enqueue_style(
        'league-spartan-font',
        'https://fonts.googleapis.com/css2?family=League+Spartan:wght@100..900&display=swap',
        array(),
        null
    );
    
    // JS if needed
    wp_enqueue_script( 'glide-js', get_stylesheet_directory_uri()  . '/assets/js/glide.min.js', [], PW_THEME_CHILD_VERSION, true );
    wp_enqueue_script( 'pw-main', get_stylesheet_directory_uri()  . '/assets/js/main.js', [], PW_THEME_CHILD_VERSION, true );



      // Font Awesome 6 CDN (replace with your preferred version if needed)
    wp_enqueue_style(
        'font-awesome',
        'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css',
        [],
        '6.5.0'
    );
}

function pw_enqueue_glightbox_assets() {
    wp_enqueue_style('glightbox', 'https://cdn.jsdelivr.net/npm/glightbox/dist/css/glightbox.min.css');
    wp_enqueue_script('glightbox', 'https://cdn.jsdelivr.net/npm/glightbox/dist/js/glightbox.min.js', array(), null, true);

    // Optionally initialize after DOM loads
    wp_add_inline_script('glightbox', 'document.addEventListener("DOMContentLoaded", function() { GLightbox({ selector: ".glightbox" }); });');
}

add_action('wp_enqueue_scripts', 'pw_enqueue_glightbox_assets');
add_action( 'wp_enqueue_scripts', 'pw_enqueue_scripts', 20 );
add_action( 'enqueue_block_editor_assets', 'pw_enqueue_scripts' );



// Register career-accordions shortcode
// Register career-accordions shortcode
function career_accordions_shortcode($atts, $content = null) {
    // Start output buffering
    ob_start();

    $all_jobs_args = array(
        'post_type' => 'jobs', 
        'posts_per_page' => -1, 
    ); 

    $all_jobs = new WP_Query($all_jobs_args); 

    if ($all_jobs->have_posts()) {
        $count = 0; 
        // You can put your HTML here
        while ($all_jobs->have_posts()) {
            $all_jobs->the_post();
            $count++; 
            $id = get_the_id(); 
            $title = get_the_title($id); 
            $content = get_field('job_description', $id); 
            $accordion_id = 'accordion-'.$count; 
            include(locate_template('blocks/accordions/partials/single-accordion.php'));         
        }
        wp_reset_postdata();
    }

    // Return the buffered content
    return ob_get_clean();
}
add_shortcode('career-accordions', 'career_accordions_shortcode');


