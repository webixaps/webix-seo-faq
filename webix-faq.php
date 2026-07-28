<?php
/**
 * Plugin Name: Webix SEO FAQ
 * Plugin URI: https://github.com/dit-github-brugernavn/webix-seo-faq
 * Description: Et letvægts FAQ-plugin, der automatisk genererer SEO-optimeret FAQPage Schema (JSON-LD) og viser det via shortcode: [webix_faq].
 * Version: 1.0.0
 * Author: Webix ApS
 * Text Domain: webix-faq
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

// ============================================================
// 1. HENT FAQ ITEMS
// ============================================================
function webix_get_faq_items( $post_id = null ) {
    if ( ! $post_id ) {
        $post_id = get_the_ID();
    }

    // get_post_meta med 'true' returnerer allerede unserialized data i WP
    $data = get_post_meta( $post_id, '_wp_faq_schema', true );
    if ( ! is_array( $data ) ) {
        return [];
    }

    $items = [];
    foreach ( $data as $pair ) {
        if ( ! empty( $pair['q'] ) && ! empty( $pair['a'] ) ) {
            $items[] = [
                'question' => trim( $pair['q'] ),
                'answer'   => trim( $pair['a'] ),
            ];
        }
    }

    return $items;
}

// ============================================================
// 2. HTML RENDERER (FRONTEND)
// ============================================================
function webix_render_faq_html( $items ) {
    if ( empty( $items ) ) {
        return '';
    }

    $html  = '<section class="webix-faq" aria-label="Ofte stillede spørgsmål">' . "\n";
    $html .= '<div class="webix-faq__list">' . "\n";

    foreach ( $items as $item ) {
        $q = esc_html( $item['question'] );
        $a = wp_kses_post( $item['answer'] );

        $html .= '<div class="webix-faq__item">' . "\n";
        $html .= '  <h3 class="webix-faq__question">' . $q . '</h3>' . "\n";
        $html .= '  <div class="webix-faq__answer">' . wpautop( $a ) . '</div>' . "\n";
        $html .= '</div>' . "\n";
    }

    $html .= '</div>' . "\n";
    $html .= '</section>' . "\n";

    return $html;
}

// ============================================================
// 3. SHORTCODE: [webix_faq]
// ============================================================
add_shortcode( 'webix_faq', function( $atts ) {
    $atts    = shortcode_atts( [ 'post_id' => null ], $atts, 'webix_faq' );
    $post_id = $atts['post_id'] ? intval( $atts['post_id'] ) : get_the_ID();
    
    $items = webix_get_faq_items( $post_id );
    return webix_render_faq_html( $items );
} );

// ============================================================
// 4. UNIVERSEL FAQ SCHEMA (UAFHÆNGIG AF RANK MATH)
// ============================================================
add_action( 'wp_head', function() {
    if ( ! is_singular() ) {
        return;
    }

    $items = webix_get_faq_items( get_queried_object_id() );
    if ( empty( $items ) ) {
        return;
    }

    $entities = [];
    foreach ( $items as $item ) {
        $entities[] = [
            '@type'          => 'Question',
            'name'           => wp_strip_all_tags( $item['question'] ),
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text'  => wp_strip_all_tags( $item['answer'] ),
            ],
        ];
    }

    $schema = [
        '@context'   => 'https://schema.org',
        '@type'      => 'FAQPage',
        'mainEntity' => $entities,
    ];

    echo "\n<!-- Webix FAQ Schema -->\n";
    echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE ) . "</script>\n";
    echo "<!-- /Webix FAQ Schema -->\n";
} );

// ============================================================
// 5. CSS — INLINE PÅ SIDER MED FAQ
// ============================================================
add_action( 'wp_head', function() {
    if ( ! is_singular() ) return;
    if ( empty( webix_get_faq_items( get_queried_object_id() ) ) ) return;
    ?>
    <style>
    .webix-faq { margin: 1.5em 0; }
    .webix-faq__list { border: 1px solid #e0e0e0; border-radius: 8px; overflow: hidden; }
    .webix-faq__item { border-bottom: 1px solid #e0e0e0; padding: 1.2em 1.4em; }
    .webix-faq__item:last-child { border-bottom: none; }
    .webix-faq__question { margin: 0 0 0.5em; font-size: 1.05em; font-weight: 600; color: #111; }
    .webix-faq__answer { color: #444; line-height: 1.7; font-size: 0.97em; margin: 0; }
    </style>
    <?php
} );

// ============================================================
// 6. BACKEND: TILFØJ META BOX TIL INDTASTNING AF FAQ
// ============================================================
add_action( 'add_meta_boxes', function() {
    $post_types = get_post_types( [ 'public' => true ] );
    add_meta_box( 
        'webix_faq_meta_box', 
        'Webix SEO FAQ', 
        'webix_faq_render_meta_box', 
        $post_types, 
        'normal', 
        'default' 
    );
} );

function webix_faq_render_meta_box( $post ) {
    wp_nonce_field( 'webix_faq_save', 'webix_faq_nonce' );
    $items = webix_get_faq_items( $post->ID );
    
    // Hvis der ingen items er, vis en tom række som start
    if ( empty( $items ) ) {
        $items[] = [ 'question' => '', 'answer' => '' ];
    }
    ?>
    <div id="webix-faq-wrapper">
        <p>Tilføj spørgsmål og svar herunder. Schema-data genereres automatisk. Brug shortcode <code>[webix_faq]</code> i teksten for at vise dem.</p>
        <div id="webix-faq-rows">
            <?php foreach ( $items as $index => $item ) : ?>
                <div class="webix-faq-row" style="border: 1px solid #ccd0d4; padding: 15px; margin-bottom: 10px; background: #fff;">
                    <p>
                        <label style="font-weight:bold;">Spørgsmål:</label><br>
                        <input type="text" name="webix_faq[<?php echo $index; ?>][q]" value="<?php echo esc_attr( $item['question'] ); ?>" style="width:100%;" />
                    </p>
                    <p>
                        <label style="font-weight:bold;">Svar:</label><br>
                        <textarea name="webix_faq[<?php echo $index; ?>][a]" rows="3" style="width:100%;"><?php echo esc_textarea( $item['answer'] ); ?></textarea>
                    </p>
                    <button type="button" class="button webix-remove-row" style="color: #b32d2e;">Slet spørgsmål</button>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="button" id="webix-add-row" class="button button-primary">Tilføj nyt spørgsmål</button>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        let wrapper = document.getElementById('webix-faq-rows');
        let index = <?php echo count( $items ); ?>;

        document.getElementById('webix-add-row').addEventListener('click', function(e) {
            e.preventDefault();
            let html = `
                <div class="webix-faq-row" style="border: 1px solid #ccd0d4; padding: 15px; margin-bottom: 10px; background: #fff;">
                    <p>
                        <label style="font-weight:bold;">Spørgsmål:</label><br>
                        <input type="text" name="webix_faq[${index}][q]" value="" style="width:100%;" />
                    </p>
                    <p>
                        <label style="font-weight:bold;">Svar:</label><br>
                        <textarea name="webix_faq[${index}][a]" rows="3" style="width:100%;"></textarea>
                    </p>
                    <button type="button" class="button webix-remove-row" style="color: #b32d2e;">Slet spørgsmål</button>
                </div>
            `;
            wrapper.insertAdjacentHTML('beforeend', html);
            index++;
        });

        wrapper.addEventListener('click', function(e) {
            if (e.target.classList.contains('webix-remove-row')) {
                e.preventDefault();
                e.target.closest('.webix-faq-row').remove();
            }
        });
    });
    </script>
    <?php
}

// ============================================================
// 7. GEM FAQ DATA
// ============================================================
add_action( 'save_post', function( $post_id ) {
    // Tjek nonce for sikkerhed
    if ( ! isset( $_POST['webix_faq_nonce'] ) || ! wp_verify_nonce( $_POST['webix_faq_nonce'], 'webix_faq_save' ) ) {
        return;
    }
    // Undgå at gemme under autosave
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    // Tjek rettigheder
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    $faq_data = [];
    if ( isset( $_POST['webix_faq'] ) && is_array( $_POST['webix_faq'] ) ) {
        foreach ( $_POST['webix_faq'] as $item ) {
            $q = sanitize_text_field( $item['q'] );
            $a = wp_kses_post( $item['a'] ); // Tillader standard HTML (links, bold, etc.) i svaret
            
            if ( ! empty( $q ) && ! empty( $a ) ) {
                $faq_data[] = [
                    'q' => $q,
                    'a' => $a,
                ];
            }
        }
    }

    if ( ! empty( $faq_data ) ) {
        update_post_meta( $post_id, '_wp_faq_schema', $faq_data );
    } else {
        delete_post_meta( $post_id, '_wp_faq_schema' );
    }
} );