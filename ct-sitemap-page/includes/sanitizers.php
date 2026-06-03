<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ---------------------------------------------------------------------------
// Sanitization helpers
// ---------------------------------------------------------------------------

function wfsp_sanitize_html_template( string $input ): string {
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

function wfsp_sanitize_numeric_csv( string $input ): string {
    return preg_replace( '/[^0-9,]/', '', $input );
}

function wfsp_sanitize_binary_flag( string $input ): string {
    return preg_replace( '/[^01]/', '', $input );
}
