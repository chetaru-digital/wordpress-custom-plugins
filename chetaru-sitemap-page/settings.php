<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$current_tab = wfsp_get_current_tab();
$post_types  = get_post_types( [ 'public' => true, '_builtin' => false ], 'objects' );
$taxonomies  = get_taxonomies( [ 'public' => true, '_builtin' => false ], 'objects' );
?>
<div class="wrap wfsp-admin">
    <h1><?php esc_html_e( 'Chetaru Sitemap Page', 'chetaru-sitemap-page' ); ?></h1>

    <div class="welcome-panel" style="margin-top:20px;">
        <div class="welcome-panel-content">
            <h2><?php esc_html_e( 'Quick Start', 'chetaru-sitemap-page' ); ?></h2>
            <div class="welcome-panel-column-container">

                <div class="welcome-panel-column">
                    <h3><?php esc_html_e( 'Full Sitemap', 'chetaru-sitemap-page' ); ?></h3>
                    <p><?php esc_html_e( 'Place this shortcode on any page to display a complete sitemap:', 'chetaru-sitemap-page' ); ?></p>
                    <p><code>[ct_sitemap_page]</code></p>
                </div>

                <div class="welcome-panel-column">
                    <h3><?php esc_html_e( 'Specific Content', 'chetaru-sitemap-page' ); ?></h3>
                    <p><?php esc_html_e( 'Display only a specific content type:', 'chetaru-sitemap-page' ); ?></p>
                    <code>[ct_sitemap_page only="page"]</code><br>
                    <code>[ct_sitemap_page only="post"]</code><br>
                    <code>[ct_sitemap_page only="category"]</code><br>
                    <code>[ct_sitemap_page only="tag"]</code><br>
                    <?php foreach ( $post_types as $pt_slug => $pt_obj ) : ?>
                        <code>[ct_sitemap_page only="<?php echo esc_attr( $pt_slug ); ?>"]</code><br>
                    <?php endforeach; ?>
                </div>

                <div class="welcome-panel-column welcome-panel-last">
                    <h3><?php esc_html_e( 'Developed by', 'chetaru-sitemap-page' ); ?></h3>
                    <p>
                        <a href="https://www.chetaru.com/" target="_blank" rel="noopener noreferrer">
                            <strong>Chetaru Team</strong>
                        </a>
                    </p>
                    <p><?php esc_html_e( 'For support and more WordPress solutions, visit chetaru.com.', 'chetaru-sitemap-page' ); ?></p>
                    <a href="https://www.chetaru.com/" target="_blank" rel="noopener noreferrer" class="button button-primary">
                        <?php esc_html_e( 'Visit Chetaru', 'chetaru-sitemap-page' ); ?>
                    </a>
                </div>

            </div>
        </div>
    </div>

    <form method="post" action="options.php">
        <?php settings_fields( 'chetaru-sitemap-page' ); ?>

        <?php wfsp_render_tabs(); ?>

        <div id="poststuff">
            <div id="post-body" class="metabox-holder columns-2">

                <div id="post-body-content">

                    <?php if ( $current_tab === 'main' ) : ?>

                        <!-- Postbox: General -->
                        <div class="postbox">
                            <h2 class="hndle"><span><?php esc_html_e( 'General Settings', 'chetaru-sitemap-page' ); ?></span></h2>
                            <div class="inside">
                                <table class="form-table">
                                    <tr>
                                        <th scope="row"><?php esc_html_e( 'Link attributes', 'chetaru-sitemap-page' ); ?></th>
                                        <td>
                                            <label>
                                                <input type="checkbox" name="wfsp_add_nofollow" value="1"
                                                    <?php checked( '1', get_option( 'wfsp_add_nofollow', '0' ) ); ?>>
                                                <?php esc_html_e( 'Add a nofollow attribute to the links', 'chetaru-sitemap-page' ); ?>
                                            </label>
                                            <p class="description">
                                                <?php esc_html_e( 'Note: Adding nofollow to your sitemap links may negatively affect internal link equity. Leave unchecked unless you have a specific reason.', 'chetaru-sitemap-page' ); ?>
                                            </p>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                        <!-- Postbox: Post Display Template -->
                        <div class="postbox">
                            <h2 class="hndle"><span><?php esc_html_e( 'Post Display Template', 'chetaru-sitemap-page' ); ?></span></h2>
                            <div class="inside">
                                <p><?php esc_html_e( 'Customize how each post appears in the sitemap using these placeholders:', 'chetaru-sitemap-page' ); ?></p>
                                <ul style="list-style:disc;margin-left:20px;">
                                    <li><code>{title}</code> &mdash; <?php esc_html_e( 'Post title', 'chetaru-sitemap-page' ); ?></li>
                                    <li><code>{permalink}</code> &mdash; <?php esc_html_e( 'Post URL', 'chetaru-sitemap-page' ); ?></li>
                                    <li><code>{year}</code> &mdash; <?php esc_html_e( 'Publication year (e.g. 2025)', 'chetaru-sitemap-page' ); ?></li>
                                    <li><code>{monthnum}</code> &mdash; <?php esc_html_e( 'Month number (e.g. 05)', 'chetaru-sitemap-page' ); ?></li>
                                    <li><code>{day}</code> &mdash; <?php esc_html_e( 'Day (e.g. 28)', 'chetaru-sitemap-page' ); ?></li>
                                    <li><code>{hour}</code> &mdash; <?php esc_html_e( 'Hour (e.g. 15)', 'chetaru-sitemap-page' ); ?></li>
                                    <li><code>{minute}</code> &mdash; <?php esc_html_e( 'Minute (e.g. 43)', 'chetaru-sitemap-page' ); ?></li>
                                    <li><code>{second}</code> &mdash; <?php esc_html_e( 'Second (e.g. 33)', 'chetaru-sitemap-page' ); ?></li>
                                    <li><code>{post_id}</code> &mdash; <?php esc_html_e( 'Post ID', 'chetaru-sitemap-page' ); ?></li>
                                    <li><code>{category}</code> &mdash; <?php esc_html_e( 'Primary category name', 'chetaru-sitemap-page' ); ?></li>
                                </ul>
                                <table class="form-table" style="margin-top:10px;">
                                    <tr>
                                        <th scope="row">
                                            <label for="wfsp_posts_by_category"><?php esc_html_e( 'Template', 'chetaru-sitemap-page' ); ?></label>
                                        </th>
                                        <td>
                                            <textarea
                                                id="wfsp_posts_by_category"
                                                name="wfsp_posts_by_category"
                                                rows="3"
                                                cols="60"
                                                class="large-text"
                                            ><?php echo esc_textarea( get_option( 'wfsp_posts_by_category', '<a href="{permalink}">{title}</a>' ) ); ?></textarea>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row"><?php esc_html_e( 'Multiple categories', 'chetaru-sitemap-page' ); ?></th>
                                        <td>
                                            <label>
                                                <input type="checkbox" name="wfsp_is_display_post_multiple_time" value="1"
                                                    <?php checked( '1', get_option( 'wfsp_is_display_post_multiple_time', '0' ) ); ?>>
                                                <?php esc_html_e( 'Display a post in each category it belongs to (if it has multiple categories)', 'chetaru-sitemap-page' ); ?>
                                            </label>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                        <!-- Postbox: Exclusions -->
                        <div class="postbox">
                            <h2 class="hndle"><span><?php esc_html_e( 'Exclude from Sitemap', 'chetaru-sitemap-page' ); ?></span></h2>
                            <div class="inside">
                                <table class="form-table">
                                    <tr>
                                        <th scope="row">
                                            <label for="wfsp_exclude_pages"><?php esc_html_e( 'Exclude by ID', 'chetaru-sitemap-page' ); ?></label>
                                        </th>
                                        <td>
                                            <input type="text"
                                                id="wfsp_exclude_pages"
                                                name="wfsp_exclude_pages"
                                                value="<?php echo esc_attr( get_option( 'wfsp_exclude_pages', '' ) ); ?>"
                                                class="regular-text"
                                                placeholder="1, 23, 45">
                                            <p class="description"><?php esc_html_e( 'Enter comma-separated post or page IDs to exclude.', 'chetaru-sitemap-page' ); ?></p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row"><?php esc_html_e( 'Exclude built-in types', 'chetaru-sitemap-page' ); ?></th>
                                        <td>
                                            <label style="display:block;margin-bottom:5px;">
                                                <input type="checkbox" name="wfsp_exclude_cpt_page" value="1"
                                                    <?php checked( '1', get_option( 'wfsp_exclude_cpt_page', '0' ) ); ?>>
                                                <?php esc_html_e( 'Pages', 'chetaru-sitemap-page' ); ?>
                                            </label>
                                            <label style="display:block;margin-bottom:5px;">
                                                <input type="checkbox" name="wfsp_exclude_cpt_post" value="1"
                                                    <?php checked( '1', get_option( 'wfsp_exclude_cpt_post', '0' ) ); ?>>
                                                <?php esc_html_e( 'Posts', 'chetaru-sitemap-page' ); ?>
                                            </label>
                                            <label style="display:block;margin-bottom:5px;">
                                                <input type="checkbox" name="wfsp_exclude_cpt_archive" value="1"
                                                    <?php checked( '1', get_option( 'wfsp_exclude_cpt_archive', '1' ) ); ?>>
                                                <?php esc_html_e( 'Archives', 'chetaru-sitemap-page' ); ?>
                                            </label>
                                            <label style="display:block;">
                                                <input type="checkbox" name="wfsp_exclude_cpt_author" value="1"
                                                    <?php checked( '1', get_option( 'wfsp_exclude_cpt_author', '1' ) ); ?>>
                                                <?php esc_html_e( 'Authors', 'chetaru-sitemap-page' ); ?>
                                            </label>
                                        </td>
                                    </tr>

                                    <?php if ( ! empty( $post_types ) ) : ?>
                                    <tr>
                                        <th scope="row"><?php esc_html_e( 'Exclude custom post types', 'chetaru-sitemap-page' ); ?></th>
                                        <td>
                                            <?php foreach ( $post_types as $pt_slug => $pt_obj ) :
                                                $option_key = 'wfsp_exclude_cpt_' . sanitize_key( $pt_slug );
                                                ?>
                                                <label style="display:block;margin-bottom:5px;">
                                                    <input type="checkbox" name="<?php echo esc_attr( $option_key ); ?>" value="1"
                                                        <?php checked( '1', get_option( $option_key, '0' ) ); ?>>
                                                    <?php echo esc_html( $pt_obj->labels->name ); ?>
                                                    <span class="description">(<?php echo esc_html( $pt_slug ); ?>)</span>
                                                </label>
                                            <?php endforeach; ?>
                                        </td>
                                    </tr>
                                    <?php endif; ?>

                                    <?php if ( ! empty( $taxonomies ) ) : ?>
                                    <tr>
                                        <th scope="row"><?php esc_html_e( 'Exclude custom taxonomies', 'chetaru-sitemap-page' ); ?></th>
                                        <td>
                                            <?php foreach ( $taxonomies as $tax_slug => $tax_obj ) :
                                                $option_key = 'wfsp_exclude_taxonomy_' . sanitize_key( $tax_slug );
                                                ?>
                                                <label style="display:block;margin-bottom:5px;">
                                                    <input type="checkbox" name="<?php echo esc_attr( $option_key ); ?>" value="1"
                                                        <?php checked( '1', get_option( $option_key, '0' ) ); ?>>
                                                    <?php echo esc_html( $tax_obj->labels->name ); ?>
                                                    <span class="description">(<?php echo esc_html( $tax_slug ); ?>)</span>
                                                </label>
                                            <?php endforeach; ?>
                                        </td>
                                    </tr>
                                    <?php endif; ?>

                                    <tr>
                                        <th scope="row"><?php esc_html_e( 'Password-protected content', 'chetaru-sitemap-page' ); ?></th>
                                        <td>
                                            <label>
                                                <input type="checkbox" name="wfsp_is_exclude_password_protected" value="1"
                                                    <?php checked( '1', get_option( 'wfsp_is_exclude_password_protected', '0' ) ); ?>>
                                                <?php esc_html_e( 'Exclude password-protected content from the sitemap', 'chetaru-sitemap-page' ); ?>
                                            </label>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                        <!-- Postbox: Branding -->
                        <div class="postbox">
                            <h2 class="hndle"><span><?php esc_html_e( 'Branding', 'chetaru-sitemap-page' ); ?></span></h2>
                            <div class="inside">
                                <table class="form-table">
                                    <tr>
                                        <th scope="row"><?php esc_html_e( 'Chetaru link', 'chetaru-sitemap-page' ); ?></th>
                                        <td>
                                            <label>
                                                <input type="checkbox" name="wfsp_is_display_copyright" value="1"
                                                    <?php checked( '1', get_option( 'wfsp_is_display_copyright', '0' ) ); ?>>
                                                <?php esc_html_e( 'Display a "Chetaru" link at the bottom of the sitemap', 'chetaru-sitemap-page' ); ?>
                                            </label>
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                        <?php submit_button(); ?>

                    <?php elseif ( $current_tab === 'about' ) : ?>

                        <!-- How to use tab -->
                        <div class="postbox">
                            <h2 class="hndle"><span><?php esc_html_e( 'Shortcode Reference', 'chetaru-sitemap-page' ); ?></span></h2>
                            <div class="inside">
                                <table class="widefat striped">
                                    <thead>
                                        <tr>
                                            <th><?php esc_html_e( 'Shortcode', 'chetaru-sitemap-page' ); ?></th>
                                            <th><?php esc_html_e( 'Description', 'chetaru-sitemap-page' ); ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><code>[ct_sitemap_page]</code></td>
                                            <td><?php esc_html_e( 'Full sitemap (all enabled content types)', 'chetaru-sitemap-page' ); ?></td>
                                        </tr>
                                        <tr>
                                            <td><code>[ct_sitemap_page only="page"]</code></td>
                                            <td><?php esc_html_e( 'Pages only', 'chetaru-sitemap-page' ); ?></td>
                                        </tr>
                                        <tr>
                                            <td><code>[ct_sitemap_page only="page" sort="menu_order"]</code></td>
                                            <td><?php esc_html_e( 'Pages sorted by menu order. Valid sort values: post_title, menu_order, post_date, post_modified, ID, post_author, post_name', 'chetaru-sitemap-page' ); ?></td>
                                        </tr>
                                        <tr>
                                            <td><code>[ct_sitemap_page only="post"]</code></td>
                                            <td><?php esc_html_e( 'Posts grouped by category', 'chetaru-sitemap-page' ); ?></td>
                                        </tr>
                                        <tr>
                                            <td><code>[ct_sitemap_page only="post" sort="post_name" order="ASC"]</code></td>
                                            <td><?php esc_html_e( 'Posts sorted by slug, ascending', 'chetaru-sitemap-page' ); ?></td>
                                        </tr>
                                        <tr>
                                            <td><code>[ct_sitemap_page only="category"]</code></td>
                                            <td><?php esc_html_e( 'Categories only', 'chetaru-sitemap-page' ); ?></td>
                                        </tr>
                                        <tr>
                                            <td><code>[ct_sitemap_page only="category" sort="count"]</code></td>
                                            <td><?php esc_html_e( 'Categories sorted by post count', 'chetaru-sitemap-page' ); ?></td>
                                        </tr>
                                        <tr>
                                            <td><code>[ct_sitemap_page only="tag"]</code></td>
                                            <td><?php esc_html_e( 'Tags only', 'chetaru-sitemap-page' ); ?></td>
                                        </tr>
                                        <tr>
                                            <td><code>[ct_sitemap_page only="archive"]</code></td>
                                            <td><?php esc_html_e( 'Monthly archives only', 'chetaru-sitemap-page' ); ?></td>
                                        </tr>
                                        <tr>
                                            <td><code>[ct_sitemap_page only="author"]</code></td>
                                            <td><?php esc_html_e( 'Authors only', 'chetaru-sitemap-page' ); ?></td>
                                        </tr>
                                        <tr>
                                            <td><code>[ct_sitemap_page only="author" sort="post_count"]</code></td>
                                            <td><?php esc_html_e( 'Authors sorted by post count', 'chetaru-sitemap-page' ); ?></td>
                                        </tr>

                                        <?php foreach ( $post_types as $pt_slug => $pt_obj ) : ?>
                                        <tr>
                                            <td><code>[ct_sitemap_page only="<?php echo esc_attr( $pt_slug ); ?>"]</code></td>
                                            <td>
                                                <?php
                                                printf(
                                                    /* translators: %s: custom post type label */
                                                    esc_html__( '%s (custom post type) only', 'chetaru-sitemap-page' ),
                                                    esc_html( $pt_obj->labels->name )
                                                );
                                                ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>

                                        <?php foreach ( $taxonomies as $tax_slug => $tax_obj ) : ?>
                                        <tr>
                                            <td><code>[ct_sitemap_page only="<?php echo esc_attr( $tax_slug ); ?>"]</code></td>
                                            <td>
                                                <?php
                                                printf(
                                                    /* translators: %s: taxonomy label */
                                                    esc_html__( '%s (custom taxonomy) only', 'chetaru-sitemap-page' ),
                                                    esc_html( $tax_obj->labels->name )
                                                );
                                                ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>

                                        <tr>
                                            <td><code>[ct_sitemap_page display_title="false"]</code></td>
                                            <td><?php esc_html_e( 'Hide section headings', 'chetaru-sitemap-page' ); ?></td>
                                        </tr>
                                        <tr>
                                            <td><code>[ct_sitemap_page display_category_title_wording="false"]</code></td>
                                            <td><?php esc_html_e( 'Hide "Category:" prefix on category headings', 'chetaru-sitemap-page' ); ?></td>
                                        </tr>
                                        <tr>
                                            <td><code>[ct_sitemap_page only_private="true"]</code></td>
                                            <td><?php esc_html_e( 'Display only private pages (requires user to be logged in)', 'chetaru-sitemap-page' ); ?></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    <?php endif; ?>

                </div><!-- #post-body-content -->

                <!-- Sidebar -->
                <div id="postbox-container-1" class="postbox-container">
                    <div class="postbox">
                        <h2 class="hndle"><span><?php esc_html_e( 'About', 'chetaru-sitemap-page' ); ?></span></h2>
                        <div class="inside" style="text-align:center;">
                            <p>
                                <strong><?php esc_html_e( 'Chetaru Sitemap Page', 'chetaru-sitemap-page' ); ?></strong><br>
                                <?php
                                /* translators: %s: plugin version */
                                printf( esc_html__( 'Version %s', 'chetaru-sitemap-page' ), esc_html( WFSP_VERSION ) );
                                ?>
                            </p>
                            <p>
                                <?php esc_html_e( 'Developed by', 'chetaru-sitemap-page' ); ?><br>
                                <a href="https://www.chetaru.com/" target="_blank" rel="noopener noreferrer">
                                    <strong>Chetaru Team</strong>
                                </a>
                            </p>
                            <p>
                                <a href="https://www.chetaru.com/" target="_blank" rel="noopener noreferrer" class="button">
                                    <?php esc_html_e( 'Visit Chetaru', 'chetaru-sitemap-page' ); ?>
                                </a>
                            </p>
                        </div>
                    </div>
                </div><!-- .postbox-container -->

            </div><!-- #post-body -->
            <br class="clear">
        </div><!-- #poststuff -->

    </form>
</div><!-- .wrap -->
