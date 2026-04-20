<?php add_action('wp_head', 'mm_add_homepage_schema');

function mm_add_homepage_schema() {

    if ( !is_front_page() ) {
        return;
    }

    /*
    =========================================
    ACF OPTIONS FIELDS
    =========================================
    */

    $logo_field = get_field('logo', 'option');

    $telephone = get_field('phone_number', 'option'); 
    $toll_free_phone = get_field('toll_free_phone_number', 'option');
    $email_address = get_field('email_address', 'option');

    $zip_code = get_field('zip_code', 'option');
    $address_line_one = get_field('address_line_one', 'option');
    $address_line_two = get_field('address_line_two', 'option');
    $city = get_field('city', 'option');
    $state = get_field('state', 'option');
    $map_link = get_field('map_link', 'option');

    /*
    =========================================
    LOGO
    =========================================
    */

    $logo_url = is_numeric($logo_field)
        ? wp_get_attachment_url($logo_field)
        : $logo_field;

    /*
    =========================================
    CONTACT POINTS
    =========================================
    */

    $contact_points = array_values(array_filter([

        $telephone ? [
            "@type" => "ContactPoint",
            "telephone" => $telephone,
            "contactType" => "primary number",
            "areaServed" => "US"
        ] : null,

        $toll_free_phone ? [
            "@type" => "ContactPoint",
            "telephone" => $toll_free_phone,
            "contactType" => "toll free",
            "areaServed" => "US",
            "availableLanguage" => "English"
        ] : null,

        $email_address ? [
            "@type" => "ContactPoint",
            "email" => $email_address,
            "contactType" => "customer service",
            "areaServed" => "US"
        ] : null

    ]));

    /*
    =========================================
    ADDRESS + LOCATION
    =========================================
    */

    $postal_address = [
        "@type" => "PostalAddress",
        "streetAddress" => trim($address_line_one . ' ' . $address_line_two),
        "addressLocality" => $city,
        "addressRegion" => $state,
        "postalCode" => $zip_code,
        "addressCountry" => "US"
    ];

    $place = [
        "@type" => "Place",
        "address" => $postal_address
    ];

    if ( !empty($map_link['url']) ) {
        $place["hasMap"] = $map_link['url'];
    }

    /*
    =========================================
    SERVICES (CPT)
    =========================================
    */

    $services_list = [];

    $services_query = new WP_Query([
        'post_type' => 'services',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC'
    ]);

    if ( $services_query->have_posts() ) {
        while ( $services_query->have_posts() ) {
            $services_query->the_post();

            $services_list[] = [
                "@type" => "Service",
                "name" => get_the_title()
            ];
        }
        wp_reset_postdata();
    }

    /*
    =========================================
    STAFF (CPT → PERSON OBJECTS)
    =========================================
    */

    $staff_schema = [];

    $staff_query = new WP_Query([
        'post_type' => 'staff',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'menu_order',
        'order' => 'ASC'
    ]);

    if ( $staff_query->have_posts() ) {

        while ( $staff_query->have_posts() ) {
            $staff_query->the_post();

            $name = get_the_title();
            $slug = sanitize_title($name);

            $staff_schema[] = [
                "@type" => "Person",
                "@id" => home_url("/#person-" . $slug),
                "name" => $name,
                "jobTitle" => get_field('position_display_name'),
                "image" => is_numeric(get_field('attorney_image'))
                    ? wp_get_attachment_url(get_field('attorney_image'))
                    : get_field('attorney_image'),

                "email" => get_field('email_address'),
                "telephone" => get_field('phone_number'),
                "description" => get_field('biography'),

                "worksFor" => [
                    "@id" => home_url('/#legalservice')
                ],

                "knowsAbout" => array_map(function($pa) {
                    return is_object($pa) ? $pa->post_title : get_the_title($pa);
                }, (array) get_field('practice_areas')),

                "hasCredential" => mm_get_bar_admissions(),
                "alumniOf" => mm_get_education()
            ];
        }

        wp_reset_postdata();
    }

    /*
    =========================================
    SCHEMA OUTPUT
    =========================================
    */

    $schema = [
        "@context" => "https://schema.org",
        "@graph" => array_merge(

            [
                [
                    "@type" => "LegalService",
                    "@id" => home_url('/#legalservice'),
                    "name" => "Medina | Morgan",
                    "url" => home_url('/'),

                    "logo" => [
                        "@type" => "ImageObject",
                        "url" => $logo_url
                    ],

                    "image" => $logo_url,
                    "description" => "Catastrophic personal injury law firm dedicated to seeking justice for victims of serious injuries.",

                    "contactPoint" => $contact_points,

                    "areaServed" => [
                        "@type" => "Place",
                        "name" => "Pennsylvania"
                    ],

                    "address" => $postal_address,
                    "location" => $place,

                    "hasOfferCatalog" => [
                        "@type" => "OfferCatalog",
                        "name" => "Legal Services",
                        "itemListElement" => $services_list
                    ],

                    "employee" => array_map(function($p) {
                        return ["@id" => $p["@id"]];
                    }, $staff_schema),

                    "sameAs" => [
                        "https://www.linkedin.com/company/medina-morgan/"
                    ]
                ],

                [
                    "@type" => "WebPage",
                    "@id" => home_url('/#webpage'),
                    "url" => home_url('/'),
                    "name" => get_bloginfo('name'),
                    "about" => [
                        "@id" => home_url('/#legalservice')
                    ]
                ]
            ],

            $staff_schema

        )
    ];

    echo '<script type="application/ld+json">' .
        json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) .
    '</script>';
}

add_action('wp_head', 'mm_add_service_schema');

function mm_add_service_schema() {

    if ( !is_singular('services') ) {
        return;
    }

    global $post;

    /*
    =========================================
    BASIC SERVICE DATA
    =========================================
    */

    $name = get_the_title($post->ID);
    $longer_service_description = get_field('longer_service_description', $post->ID); 
    $url = get_permalink($post->ID);
    $image = get_the_post_thumbnail_url($post->ID, 'full');

    /*
    =========================================
    FAQ DATA FROM FLEXIBLE CONTENT
    =========================================
    */

    $faq_schema = [];

    if ( have_rows('service_blocks') ) {

        while ( have_rows('service_blocks') ) {
            the_row();

            if ( get_row_layout() === 'accordions' && get_sub_field('anchor_link') === 'faq' ) {

                if ( have_rows('accordions') ) {

                    while ( have_rows('accordions') ) {
                        the_row();

                        $question = get_sub_field('title');
                        $answer = get_sub_field('content');

                        if ( $question && $answer ) {
                            $faq_schema[] = [
                                "@type" => "Question",
                                "name" => $question,
                                "acceptedAnswer" => [
                                    "@type" => "Answer",
                                    "text" => wp_strip_all_tags($answer)
                                ]
                            ];
                        }
                    }
                }
            }
        }
    }

    /*
    =========================================
    MAIN SERVICE NODE
    =========================================
    */

    $service_node = [
        "@type" => "Service",
        "@id" => $url . "#service",
        "name" => $name,
        "description" => $longer_service_description,
        "url" => $url,

        "provider" => [
            "@id" => home_url('/#legalservice')
        ]
    ];

    if ( $image ) {
        $service_node["image"] = $image;
    }

    /*
    =========================================
    FAQ NODE (ONLY IF EXISTS)
    =========================================
    */

    $schema_graph = [
        $service_node
    ];

    if ( !empty($faq_schema) ) {

        $schema_graph[] = [
            "@type" => "FAQPage",
            "@id" => $url . "#faq",
            "mainEntity" => $faq_schema
        ];
    }

    /*
    =========================================
    OUTPUT SINGLE SCRIPT
    =========================================
    */

    $schema = [
        "@context" => "https://schema.org",
        "@graph" => $schema_graph
    ];

    echo '<script type="application/ld+json">' .
        json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) .
    '</script>';
}


add_action('wp_head', 'mm_add_staff_schema');

function mm_add_staff_schema() {

    if ( !is_singular('staff') ) {
        return;
    }

    global $post;

    /*
    =========================================
    BASIC STAFF DATA
    =========================================
    */

    $name = get_the_title($post->ID);
    $url = get_permalink($post->ID);

    $position = get_field('position_display_name');
    $email = get_field('email_address');
    $phone = get_field('phone_number');
    $bio = get_field('biography');

    $image_id = get_field('attorney_image');
    $image = is_numeric($image_id)
        ? wp_get_attachment_url($image_id)
        : $image_id;

    $practice_areas = get_field('practice_areas');

    /*
    =========================================
    PRACTICE AREAS
    =========================================
    */

    $knows_about = [];

    if ( !empty($practice_areas) && is_array($practice_areas) ) {
        foreach ( $practice_areas as $pa ) {
            $knows_about[] = is_object($pa) ? $pa->post_title : get_the_title($pa);
        }
    }

    /*
    =========================================
    BAR ADMISSIONS (TAXONOMY REPEATER)
    =========================================
    */

    $bar_list = [];

    if ( have_rows('bar_admissions') ) {

        while ( have_rows('bar_admissions') ) {
            the_row();

            $admission_id = get_sub_field('admission');

            if ( $admission_id ) {

                $term = get_term_by('id', $admission_id, 'admissions');

                if ( $term && ! is_wp_error($term) ) {
                    $bar_list[] = $term->name;
                }
            }
        }
    }

    /*
    =========================================
    EDUCATION (TAXONOMY REPEATER)
    =========================================
    */

    $education_list = [];

    if ( have_rows('education') ) {

        while ( have_rows('education') ) {
            the_row();

            $school_id = get_sub_field('school');

            if ( $school_id ) {

                $term = get_term_by('id', $school_id, 'education');

                if ( $term && ! is_wp_error($term) ) {
                    $education_list[] = $term->name;
                }
            }
        }
    }

    /*
    =========================================
    SCHEMA OUTPUT
    =========================================
    */

    $schema = [
        "@context" => "https://schema.org",
        "@type" => "Person",

        "@id" => $url . "#person",

        "name" => $name,
        "jobTitle" => $position,
        "description" => $bio,

        "url" => $url,

        "image" => $image,

        "email" => $email,
        "telephone" => $phone,

        "worksFor" => [
            "@id" => home_url('/#legalservice')
        ],

        "knowsAbout" => $knows_about,

        "hasCredential" => $bar_list,

        "alumniOf" => $education_list
    ];

    echo '<script type="application/ld+json">' .
        json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) .
    '</script>';
}

function mm_get_bar_admissions() {

    $bar_list = [];

    if ( have_rows('bar_admissions') ) {

        while ( have_rows('bar_admissions') ) {
            the_row();

            $admission_id = get_sub_field('admission');

            if ( $admission_id ) {

                $term = get_term_by('id', $admission_id, 'admissions');

                if ( $term && ! is_wp_error($term) ) {
                    $bar_list[] = $term->name;
                }
            }
        }
    }

    return $bar_list;
}

function mm_get_education() {

    $education_list = [];

    if ( have_rows('education') ) {

        while ( have_rows('education') ) {
            the_row();

            $school_id = get_sub_field('school');

            if ( $school_id ) {

                $term = get_term_by('id', $school_id, 'education');

                if ( $term && ! is_wp_error($term) ) {
                    $education_list[] = $term->name;
                }
            }
        }
    }

    return $education_list;
}