<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ---------------------------------------------------------------------------
// Sanitization helpers
// ---------------------------------------------------------------------------

// Sanitize callbacks stay untyped: options.php passes null for missing/unchecked fields.
function wfsp_sanitize_html_template( $input ): string {
    $input = is_scalar( $input ) ? (string) $input : '';
    $allowed_tags = [
        'a'      => [ 'href' => true, 'title' => true, 'class' => true, 'style' => true, 'rel' => true, 'target' => true ],
        'br'     => [],
        'strong' => [],
        'b'      => [],
        'em'     => [],
        'i'      => [],
        'ul'     => [ 'class' => true, 'style' => true ],
        'ol'     => [ 'class' => true, 'style' => true ],
        'li'     => [ 'class' => true, 'style' => true ],
        'p'      => [ 'class' => true, 'style' => true ],
        'span'   => [ 'class' => true, 'style' => true ],
        'h1'     => [ 'class' => true, 'style' => true ],
        'h2'     => [ 'class' => true, 'style' => true ],
        'h3'     => [ 'class' => true, 'style' => true ],
        'h4'     => [ 'class' => true, 'style' => true ],
        'h5'     => [ 'class' => true, 'style' => true ],
        'h6'     => [ 'class' => true, 'style' => true ],
    ];
    return wp_kses( $input, $allowed_tags );
}

function wfsp_sanitize_numeric_csv( $input ): string {
    return preg_replace( '/[^0-9,]/', '', is_scalar( $input ) ? (string) $input : '' );
}

// Unchecked checkboxes arrive as null -> stored as '0'.
function wfsp_sanitize_binary_flag( $input ): string {
    return '1' === ( is_scalar( $input ) ? (string) $input : '' ) ? '1' : '0';
}
