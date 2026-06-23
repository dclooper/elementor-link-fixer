<?php
/**
 * Plugin Name: Elementor Link Fixer
 * Description: Bulk replace empty or # links in Elementor widgets across all pages or specific posts.
 * Version: 3.1
 * Author: Looper Global / Gil Cagalawan
 * Author URI: https://looper.global
 * Requires PHP: 8.0
 */

if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'admin_menu', function (): void {
    add_menu_page(
        'Elementor Link Fixer',
        'Link Fixer',
        'manage_options',
        'elementor-link-fixer',
        'elf_render_page',
        'dashicons-admin-links',
        100
    );
} );

function elf_render_page(): void {
    $results       = null;
    $raw_dump      = null;
    $meta_dump     = null;
    $revision_dump = null;
    $post_id_val   = isset( $_POST['elf_post_id'] ) ? (int) $_POST['elf_post_id'] : '';

    $nonce_valid = isset( $_POST['_wpnonce'] ) && wp_verify_nonce( $_POST['_wpnonce'], 'elf_action' );

    if ( $nonce_valid ) {
        if ( isset( $_POST['elf_raw'] ) ) {
            $raw_dump = elf_raw_dump( (int) $post_id_val );
        }
        if ( isset( $_POST['elf_meta'] ) ) {
            $meta_dump = elf_all_elementor_meta( (int) $post_id_val );
        }
        if ( isset( $_POST['elf_revisions'] ) ) {
            $revision_dump = elf_revision_dump( (int) $post_id_val );
        }
        if ( isset( $_POST['elf_run'] ) ) {
            $target_url   = esc_url_raw( $_POST['elf_target_url'] ?? '' );
            $dry_run      = isset( $_POST['elf_dry_run'] );
            $widget_types = (array) ( $_POST['elf_widgets'] ?? [] );
            $scope        = $_POST['elf_scope'] ?? 'all';
            $scope_id     = $scope === 'specific' ? (int) ( $_POST['elf_scope_id'] ?? 0 ) : 0;
            $replace_all  = isset( $_POST['elf_replace_all'] );
            $results      = elf_run( $target_url, $dry_run, $widget_types, $scope, $scope_id, $replace_all );
        }

    }
    ?>
    <div class="wrap">
        <h1>Elementor Link Fixer</h1>
        <p>Bulk replace empty or <code>#</code> links in Elementor widgets. Useful for replacing placeholder links across an entire site.</p>

        <div style="background:#fff3cd;border-left:4px solid #ffc107;padding:12px 16px;margin:16px 0;">
            <strong>Always backup your database before running.</strong>
        </div>

        <hr>
        <h2>Inspector Tools</h2>
        <p>Enter a post/page ID to inspect its Elementor data.</p>
        <form method="post">
            <?php wp_nonce_field( 'elf_action' ); ?>
            <input type="number" name="elf_post_id" placeholder="Post / Page ID" style="width:160px;" value="<?php echo esc_attr( $post_id_val ); ?>">
            &nbsp;
            <?php submit_button( 'Dump Widget JSON', 'secondary', 'elf_raw', false ); ?>
            &nbsp;
            <?php submit_button( 'All Elementor Meta Keys', 'secondary', 'elf_meta', false ); ?>
            &nbsp;
            <?php submit_button( 'Inspect Revisions', 'secondary', 'elf_revisions', false ); ?>
        </form>

        <?php if ( $raw_dump !== null ) : ?>
            <h3>Widget JSON dump for post ID <?php echo (int) $post_id_val; ?></h3>
            <?php if ( ! empty( $raw_dump['decode_error'] ) ) : ?>
                <p style="color:red;"><?php echo esc_html( $raw_dump['decode_error'] ); ?></p>
            <?php elseif ( empty( $raw_dump['buttons'] ) ) : ?>
                <p style="color:red;">No button widgets found.<br>
                <strong>All widget types on this page:</strong> <?php echo esc_html( implode( ', ', $raw_dump['all_widget_types'] ) ); ?></p>
            <?php else : ?>
                <p><strong>All widget types:</strong> <?php echo esc_html( implode( ', ', $raw_dump['all_widget_types'] ) ); ?></p>
                <?php foreach ( $raw_dump['buttons'] as $i => $btn ) : ?>
                    <h4>Button #<?php echo $i + 1; ?></h4>
                    <textarea style="width:100%;height:220px;font-family:monospace;font-size:12px;"><?php echo esc_textarea( json_encode( $btn, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ); ?></textarea>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ( $meta_dump !== null ) : ?>
            <h3>All Elementor meta keys for post ID <?php echo (int) $post_id_val; ?></h3>
            <table class="widefat striped">
                <thead><tr><th>Meta Key</th><th>Value preview (first 300 chars)</th></tr></thead>
                <tbody>
                    <?php foreach ( $meta_dump as $row ) : ?>
                        <tr>
                            <td><code><?php echo esc_html( $row['key'] ); ?></code></td>
                            <td><code style="font-size:11px;word-break:break-all;"><?php echo esc_html( $row['preview'] ); ?></code></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <?php if ( $revision_dump !== null ) : ?>
            <h3>Revisions / autosaves for post ID <?php echo (int) $post_id_val; ?></h3>
            <?php if ( empty( $revision_dump ) ) : ?>
                <p>No revisions or autosaves found.</p>
            <?php else : ?>
                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th>Revision ID</th><th>Status</th><th>Date</th>
                            <th>Has _elementor_data?</th><th>Contains #?</th><th>Button URLs</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $revision_dump as $r ) : ?>
                            <tr style="<?php echo $r['has_hash'] ? 'background:#fff3cd;' : ''; ?>">
                                <td><?php echo (int) $r['id']; ?></td>
                                <td><?php echo esc_html( $r['status'] ); ?></td>
                                <td><?php echo esc_html( $r['date'] ); ?></td>
                                <td><?php echo $r['has_data'] ? '✅' : '❌'; ?></td>
                                <td><?php echo $r['has_hash'] ? '⚠️ YES' : 'No'; ?></td>
                                <td><code style="font-size:11px;"><?php echo esc_html( implode( ', ', $r['button_urls'] ) ); ?></code></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        <?php endif; ?>

        <hr>
        <h2>Run Fixer</h2>
        <form method="post">
            <?php wp_nonce_field( 'elf_action' ); ?>
            <table class="form-table">
                <tr>
                    <th><label for="elf_target_url">Replacement URL</label></th>
                    <td>
                        <input type="url" id="elf_target_url" name="elf_target_url"
                               value="<?php echo isset( $_POST['elf_target_url'] ) ? esc_attr( $_POST['elf_target_url'] ) : ''; ?>"
                               style="width:420px;" placeholder="https://example.com/your-link" required>
                        <p class="description">All matched widgets will have their link replaced with this URL.</p>
                    </td>
                </tr>
                <tr>
                    <th>Widget Types</th>
                    <td>
                        <?php
                        $widget_options = [
                            'button'         => 'Button',
                            'image'          => 'Image',
                            'icon-box'       => 'Icon Box',
                            'image-box'      => 'Image Box',
                            'call-to-action' => 'Call to Action',
                            'icon-list'        => 'Icon List',
                            'image-carousel'   => 'Image Carousel',
                        ];
                        $selected_widgets = (array) ( $_POST['elf_widgets'] ?? array_keys( $widget_options ) );
                        foreach ( $widget_options as $key => $label ) : ?>
                            <label style="margin-right:16px;">
                                <input type="checkbox" name="elf_widgets[]" value="<?php echo esc_attr( $key ); ?>"
                                    <?php checked( in_array( $key, $selected_widgets, true ) ); ?>>
                                <?php echo esc_html( $label ); ?>
                            </label>
                        <?php endforeach; ?>
                        <p class="description">Choose which widget types to update.</p>
                    </td>
                </tr>
                <tr>
                    <th>Scope</th>
                    <td>
                        <?php $scope = $_POST['elf_scope'] ?? 'all'; ?>
                        <label style="margin-right:16px;">
                            <input type="radio" name="elf_scope" value="all" <?php checked( $scope, 'all' ); ?>>
                            All pages &amp; posts
                        </label>
                        <label>
                            <input type="radio" name="elf_scope" value="specific" <?php checked( $scope, 'specific' ); ?>>
                            Specific post / page ID:
                        </label>
                        <input type="number" name="elf_scope_id" value="<?php echo isset( $_POST['elf_scope_id'] ) ? (int) $_POST['elf_scope_id'] : ''; ?>" style="width:100px;margin-left:8px;" placeholder="Post ID">
                        <p class="description">Run on all Elementor content, or target a single page/post by ID.</p>
                    </td>
                </tr>
                <tr>
                    <th>Replace Existing Links</th>
                    <td>
                        <label>
                            <input type="checkbox" name="elf_replace_all" value="1" <?php checked( isset( $_POST['elf_replace_all'] ) ); ?>>
                            Replace all links — including widgets that already have a real URL
                        </label>
                        <p class="description">By default only <code>#</code> and empty links are replaced. Enable this to overwrite any existing link regardless of its current value.</p>
                    </td>
                </tr>
                <tr>
                    <th>Mode</th>
                    <td>
                        <label>
                            <input type="checkbox" name="elf_dry_run" value="1" <?php checked( ! isset( $_POST['elf_run'] ) || isset( $_POST['elf_dry_run'] ) ); ?>>
                            Dry run — preview only, no changes saved
                        </label>
                    </td>
                </tr>
            </table>
            <?php submit_button( 'Run Fixer', 'primary', 'elf_run' ); ?>
        </form>

        <?php if ( $results !== null ) : ?>
            <hr>
            <h2>Fixer Results</h2>

            <?php if ( ! empty( $results['errors'] ) ) : ?>
                <div style="background:#f8d7da;border-left:4px solid #dc3545;padding:12px 16px;margin:16px 0;">
                    <strong>Errors:</strong><br>
                    <?php foreach ( $results['errors'] as $err ) : ?>
                        <code><?php echo esc_html( $err ); ?></code><br>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ( empty( $results['matches'] ) ) : ?>
                <p>No matching links found with the selected widget types and scope.</p>
            <?php else :
                $unique_pages = count( array_unique( array_column( $results['matches'], 'post_id' ) ) );
                $total        = count( $results['matches'] );
            ?>
                <div style="background:<?php echo $results['dry_run'] ? '#fff3cd' : '#d4edda'; ?>;border-left:4px solid <?php echo $results['dry_run'] ? '#ffc107' : '#28a745'; ?>;padding:12px 16px;margin:16px 0;">
                    Found <strong><?php echo $total; ?></strong> widget(s) across <strong><?php echo $unique_pages; ?></strong> page(s).
                    <?php if ( $results['dry_run'] ) : ?>
                        <strong>Dry run — no changes were saved.</strong> Uncheck Dry run and run again to apply.
                    <?php else : ?>
                        <strong>All links updated.</strong> Go to Elementor &gt; Tools &gt; Regenerate Files &amp; Data, then clear all caches.
                    <?php endif; ?>
                </div>
                <table class="widefat striped">
                    <thead>
                        <tr><th>Page / Post</th><th>Post ID</th><th>Widget Type</th><th>Label</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $results['matches'] as $m ) : ?>
                            <tr>
                                <td><a href="<?php echo esc_url( (string) get_edit_post_link( $m['post_id'] ) ); ?>" target="_blank"><?php echo esc_html( $m['post_title'] ); ?></a></td>
                                <td><?php echo (int) $m['post_id']; ?></td>
                                <td><?php echo esc_html( $m['widget_type'] ); ?></td>
                                <td><?php echo esc_html( $m['label'] ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        <?php endif; ?>

    </div>
    <?php
}

// ─── Inspector functions ──────────────────────────────────────────────────────

function elf_all_elementor_meta( int $post_id ): array {
    global $wpdb;
    $rows   = $wpdb->get_results( $wpdb->prepare(
        "SELECT meta_key, meta_value FROM {$wpdb->postmeta}
         WHERE post_id = %d AND meta_key LIKE '%%elementor%%' ORDER BY meta_key",
        $post_id
    ) );
    $result = [];
    foreach ( $rows as $row ) {
        $result[] = [ 'key' => $row->meta_key, 'preview' => mb_substr( $row->meta_value, 0, 300 ) ];
    }
    return $result;
}

function elf_raw_dump( int $post_id ): array {
    global $wpdb;
    $result = [ 'buttons' => [], 'all_widget_types' => [], 'decode_error' => '' ];
    if ( $post_id <= 0 ) { $result['decode_error'] = 'No post ID provided.'; return $result; }

    $raw = $wpdb->get_var( $wpdb->prepare(
        "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = '_elementor_data' LIMIT 1",
        $post_id
    ) );
    if ( $raw === null ) { $result['decode_error'] = 'No Elementor data found for this post ID.'; return $result; }

    $data = json_decode( $raw, true );
    if ( ! is_array( $data ) ) $data = json_decode( wp_unslash( $raw ), true );
    if ( ! is_array( $data ) ) { $result['decode_error'] = 'JSON decode failed: ' . json_last_error_msg(); return $result; }

    elf_raw_walk( $data, $result['buttons'], $result['all_widget_types'] );
    $result['all_widget_types'] = array_values( array_unique( $result['all_widget_types'] ) );
    sort( $result['all_widget_types'] );
    return $result;
}

function elf_raw_walk( array $elements, array &$buttons, array &$all_types ): void {
    foreach ( $elements as $element ) {
        if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) )
            elf_raw_walk( $element['elements'], $buttons, $all_types );
        if ( ( $element['elType'] ?? '' ) !== 'widget' ) continue;
        $type = (string) ( $element['widgetType'] ?? 'unknown' );
        $all_types[] = $type;
        $dump_types = [ 'button', 'image', 'icon-box', 'image-box', 'call-to-action', 'icon-list', 'image-carousel' ];
        if ( in_array( $type, $dump_types, true ) ) {
            $buttons[] = array_merge( [ '_widget_type' => $type ], $element['settings'] ?? [] );
        }
    }
}

function elf_revision_dump( int $post_id ): array {
    global $wpdb;
    $revisions = $wpdb->get_results( $wpdb->prepare(
        "SELECT ID, post_status, post_modified FROM {$wpdb->posts}
         WHERE post_parent = %d AND post_type IN ('revision','elementor_autosave') ORDER BY post_modified DESC",
        $post_id
    ) );
    $self = $wpdb->get_row( $wpdb->prepare(
        "SELECT ID, post_status, post_modified FROM {$wpdb->posts} WHERE ID = %d", $post_id
    ) );
    $all    = array_merge( $self ? [ $self ] : [], $revisions );
    $result = [];
    foreach ( $all as $rev ) {
        $rev_id = (int) $rev->ID;
        $meta   = $wpdb->get_var( $wpdb->prepare(
            "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = '_elementor_data' LIMIT 1", $rev_id
        ) );
        $has_data = $meta !== null; $has_hash = false; $button_urls = [];
        if ( $has_data ) {
            $data = json_decode( $meta, true );
            if ( ! is_array( $data ) ) $data = json_decode( wp_unslash( $meta ), true );
            if ( is_array( $data ) ) {
                elf_collect_button_urls( $data, $button_urls );
                $has_hash = in_array( '#', $button_urls, true ) || in_array( '', $button_urls, true )
                    || str_contains( $meta, '"url":"#"' ) || str_contains( $meta, '"url":""' );
            }
        }
        $result[] = [
            'id' => $rev_id, 'status' => $rev->post_status, 'date' => $rev->post_modified,
            'has_data' => $has_data, 'has_hash' => $has_hash,
            'button_urls' => $button_urls ?: [ '(none found)' ],
        ];
    }
    return $result;
}

function elf_collect_button_urls( array $elements, array &$urls ): void {
    foreach ( $elements as $element ) {
        if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) )
            elf_collect_button_urls( $element['elements'], $urls );
        if ( ( $element['elType'] ?? '' ) !== 'widget' ) continue;
        if ( ( $element['widgetType'] ?? '' ) !== 'button' ) continue;
        $url    = $element['settings']['url'] ?? null;
        $urls[] = is_array( $url ) ? ( $url['url'] ?? '(url key missing)' ) : ( is_string( $url ) ? $url : '(null)' );
    }
}
// ─── Fixer ────────────────────────────────────────────────────────────────────

function elf_run( string $target_url, bool $dry_run, array $widget_types, string $scope, int $scope_id, bool $replace_all = false ): array {
    global $wpdb;

    if ( empty( $target_url ) ) {
        return [ 'matches' => [], 'dry_run' => $dry_run, 'errors' => [ 'No target URL provided.' ] ];
    }

    $matches = [];
    $errors  = [];

    if ( $scope === 'specific' && $scope_id > 0 ) {
        $posts = $wpdb->get_results( $wpdb->prepare(
            "SELECT p.ID, p.post_title, pm.meta_value
             FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
             WHERE p.ID = %d AND pm.meta_key = '_elementor_data'",
            $scope_id
        ) );
    } else {
        $posts = $wpdb->get_results(
            "SELECT p.ID, p.post_title, pm.meta_value
             FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
             WHERE pm.meta_key = '_elementor_data'
               AND p.post_status NOT IN ('trash','auto-draft')"
        );
    }

    foreach ( $posts as $post ) {
        $post_id = (int) $post->ID;
        $raw     = $post->meta_value;
        $data    = json_decode( $raw, true );
        if ( ! is_array( $data ) ) $data = json_decode( wp_unslash( $raw ), true );
        if ( ! is_array( $data ) ) {
            $errors[] = "Post {$post_id}: JSON decode failed — " . json_last_error_msg();
            continue;
        }

        $changed = false;
        elf_walk_widgets( $data, $target_url, $widget_types, $matches, $post_id, $post->post_title ?: "ID {$post_id}", $changed, $replace_all );

        if ( $changed && ! $dry_run ) {
            $encoded = json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
            if ( $encoded === false ) { $errors[] = "Post {$post_id}: JSON encode failed."; continue; }

            // Write directly to DB — safe, clean, no side effects on page settings
            $updated = $wpdb->query( $wpdb->prepare(
                "UPDATE {$wpdb->postmeta} SET meta_value = %s WHERE post_id = %d AND meta_key = '_elementor_data'",
                $encoded, $post_id
            ) );
            if ( $updated === false ) { $errors[] = "Post {$post_id}: DB update failed — " . $wpdb->last_error; continue; }

            // Clear Elementor's CSS and asset caches for this post
            $wpdb->query( $wpdb->prepare(
                "DELETE FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key IN ('_elementor_css','_elementor_page_assets','_elementor_controls_usage')",
                $post_id
            ) );

            // Flush Elementor file cache if available
            if ( class_exists( '\Elementor\Plugin' ) ) {
                try {
                    \Elementor\Plugin::$instance->files_manager->clear_cache();
                } catch ( \Throwable $e ) {
                    // Non-fatal — cache will regenerate on next page load
                }
            }
        }
    }

    return [ 'matches' => $matches, 'dry_run' => $dry_run, 'errors' => $errors ];
}

function elf_walk_widgets(
    array &$elements, string $target_url, array $widget_types,
    array &$matches, int $post_id, string $post_title, bool &$changed, bool $replace_all = false
): void {
    foreach ( $elements as &$element ) {
        if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) )
            elf_walk_widgets( $element['elements'], $target_url, $widget_types, $matches, $post_id, $post_title, $changed, $replace_all );

        if ( ( $element['elType'] ?? '' ) !== 'widget' ) continue;

        $widget_type = (string) ( $element['widgetType'] ?? '' );
        if ( ! in_array( $widget_type, $widget_types, true ) ) continue;

        $settings = is_array( $element['settings'] ?? null ) ? $element['settings'] : [];

        // Map widget type to its link field(s) and label source
        $map = [
            'button'         => [ 'fields' => [ 'url', 'link' ], 'label' => (string) ( $settings['text'] ?? '' ) ],
            'image'          => [ 'fields' => [ 'link' ],         'label' => (string) ( $settings['image']['alt'] ?? '' ) ],
            'icon-box'       => [ 'fields' => [ 'url', 'link' ],  'label' => (string) ( $settings['title_text'] ?? '' ) ],
            'image-box'      => [ 'fields' => [ 'link' ],         'label' => (string) ( $settings['title_text'] ?? '' ) ],
            'call-to-action'   => [ 'fields' => [ 'link' ], 'label' => (string) ( $settings['button'] ?? '' ) ],
            'image-carousel'   => [ 'fields' => [ 'link' ], 'label' => 'Image Carousel' ],
        ];

        // Icon List widget — links are per-item inside settings['icon_list'], not a top-level field
        // Handle separately below
        if ( $widget_type === 'icon-list' && in_array( 'icon-list', $widget_types, true ) ) {
            if ( ! empty( $settings['icon_list'] ) && is_array( $settings['icon_list'] ) ) {
                foreach ( $element['settings']['icon_list'] as &$item ) {
                    $item_url = is_array( $item['link'] ?? null )
                        ? (string) ( $item['link']['url'] ?? '' )
                        : ( is_string( $item['link'] ?? null ) ? $item['link'] : '' );

                    if ( $replace_all || $item_url === '#' || trim( $item_url ) === '#' || $item_url === '' ) {
                        $matches[] = [
                            'post_id'     => $post_id,
                            'post_title'  => $post_title,
                            'widget_type' => 'Icon List',
                            'label'       => (string) ( $item['text'] ?? '(no text)' ),
                        ];
                        $item['link'] = [
                            'url'               => $target_url,
                            'is_external'       => '',
                            'nofollow'          => '',
                            'custom_attributes' => '',
                        ];
                        $changed = true;
                    }
                }
                unset( $item );
            }
            continue;
        }

        if ( ! isset( $map[ $widget_type ] ) ) continue;

        // Image carousel: only patch if link_to is set to 'custom'
        if ( $widget_type === 'image-carousel' && ( $settings['link_to'] ?? '' ) !== 'custom' ) {
            // Set link_to to custom so our link is actually used
            $element['settings']['link_to'] = 'custom';
        }

        $fields        = $map[ $widget_type ]['fields'];
        $primary_field = $fields[0];
        $field_value   = $settings[ $primary_field ] ?? null;

        if ( is_array( $field_value ) ) {
            $url = (string) ( $field_value['url'] ?? '' );
        } elseif ( is_string( $field_value ) ) {
            $url = $field_value;
        } else {
            $url = '';
        }

        $link_value = [
            'url'               => $target_url,
            'is_external'       => '',
            'nofollow'          => '',
            'custom_attributes' => '',
        ];

        // Condition 1: primary field is empty, # — or replace_all is enabled
        $needs_replace = ( $url === '#' || trim( $url ) === '#' || $url === '' || $replace_all );

        // Condition 2: primary field already has the target URL but secondary fields are missing or mismatched
        // e.g. 'url' is set to target URL but 'link' is absent — Elementor renders from 'link'
        // Only sync if the primary URL is already the target URL — never overwrite a real different URL
        $needs_sync = false;
        if ( ! $needs_replace && count( $fields ) > 1 && $url === $target_url ) {
            foreach ( array_slice( $fields, 1 ) as $secondary ) {
                $sec_val = $settings[ $secondary ] ?? null;
                $sec_url = is_array( $sec_val ) ? (string) ( $sec_val['url'] ?? '' ) : ( is_string( $sec_val ) ? $sec_val : '' );
                if ( $sec_url !== $url ) {
                    $needs_sync = true;
                    break;
                }
            }
        }

        if ( $needs_replace || $needs_sync ) {
            $matches[] = [
                'post_id'     => $post_id,
                'post_title'  => $post_title,
                'widget_type' => $widget_type,
                'label'       => $map[ $widget_type ]['label'] ?: '(no text)',
            ];

            // Write to all relevant fields for this widget type
            foreach ( $fields as $field ) {
                $element['settings'][ $field ] = $link_value;
            }
            $changed = true;
        }
    }
}
