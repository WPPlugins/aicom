<?php
defined( 'ABSPATH' ) || exit;

( function () {
global $wpdb;

$filter_type = sanitize_key( wp_unslash( $_GET['target_type'] ?? '' ) );
$per_page    = 50;
$page_num    = max( 1, absint( wp_unslash( $_GET['paged'] ?? 1 ) ) );

$where  = [ '1=1' ];
$params = [];
if ( $filter_type ) {
    $where[]  = 'target_type = %s';
    $params[] = $filter_type;
}

$where_sql = implode( ' AND ', $where );
$offset    = ( $page_num - 1 ) * $per_page;
$table     = $wpdb->prefix . 'aicom_backups';

// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
$count_sql = "SELECT COUNT(*) FROM $table WHERE $where_sql";
// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
$total = empty( $params ) ? (int) $wpdb->get_var( $count_sql ) : (int) $wpdb->get_var( $wpdb->prepare( $count_sql, ...$params ) );

$data_params = array_merge( $params, [ $per_page, $offset ] );
// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
$data_sql = "SELECT id, created_at, tool_name, target_type, target_id, manifest_json FROM $table WHERE $where_sql ORDER BY created_at DESC LIMIT %d OFFSET %d";
// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
$backups = $wpdb->get_results( $wpdb->prepare( $data_sql, ...$data_params ), ARRAY_A );

$num_pages    = (int) ceil( $total / $per_page );
$type_options = [
    ''               => __( 'All Types', 'aicom' ),
    'post'           => __( 'Post', 'aicom' ),
    'term'           => __( 'Term', 'aicom' ),
    'elementor_page' => __( 'Elementor Page', 'aicom' ),
];
?>
<?php include AICOM_DIR . 'admin/partials/layout-top.php'; ?>

    <div class="aicom-page-header">
        <h1>
            <?php esc_html_e( 'Backups', 'aicom' ); ?>
            <span class="aicom-count">(<?php echo number_format( $total ); ?> <?php esc_html_e( 'total', 'aicom' ); ?>)</span>
        </h1>
        <p class="aicom-page-desc"><?php esc_html_e( 'Snapshots of posts and terms created before AI agent edits.', 'aicom' ); ?></p>
    </div>

    <?php if ( isset( $_GET['deleted'] ) ) : ?>
    <div class="notice notice-warning is-dismissible"><p><?php esc_html_e( 'Backup deleted.', 'aicom' ); ?></p></div>
    <?php endif; ?>

    <!-- Filters -->
    <div class="aicom-card">
        <div class="aicom-card-head">
            <h2 class="aicom-card-title"><?php esc_html_e( 'Filters', 'aicom' ); ?></h2>
            <?php if ( $filter_type ) : ?>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=aicom-backups' ) ); ?>" style="font-size:0.78em;color:var(--aicom-text-sm)"><?php esc_html_e( 'Reset', 'aicom' ); ?></a>
            <?php endif; ?>
        </div>
        <div class="aicom-card-body">
            <form method="get" action="">
                <input type="hidden" name="page" value="aicom-backups" />
                <div class="aicom-filter-row">
                    <select name="target_type">
                        <?php foreach ( $type_options as $val => $label ) : ?>
                        <option value="<?php echo esc_attr( $val ); ?>" <?php selected( $filter_type, $val ); ?>><?php echo esc_html( $label ); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="button button-primary"><?php esc_html_e( 'Filter', 'aicom' ); ?></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Backups Table -->
    <div class="aicom-card">
        <div class="aicom-card-head">
            <h2 class="aicom-card-title"><?php esc_html_e( 'Backup Snapshots', 'aicom' ); ?></h2>
            <span style="font-size:0.8em;color:var(--aicom-text-sm)"><?php echo number_format( $total ); ?> <?php esc_html_e( 'total', 'aicom' ); ?></span>
        </div>
        <div class="aicom-card-body" style="padding:0">
        <?php if ( empty( $backups ) ) : ?>
            <p style="padding:24px;color:var(--aicom-text-sm);margin:0">
                <?php
                if ( $filter_type ) {
                    esc_html_e( 'No backups found for the selected type.', 'aicom' );
                } else {
                    esc_html_e( 'No backups found.', 'aicom' );
                }
                ?>
            </p>
        <?php else : ?>
            <table class="aicom-keys-table">
                <thead>
                    <tr>
                        <th style="width:50px"><?php esc_html_e( 'ID', 'aicom' ); ?></th>
                        <th style="width:150px"><?php esc_html_e( 'Date', 'aicom' ); ?></th>
                        <th><?php esc_html_e( 'Type', 'aicom' ); ?></th>
                        <th><?php esc_html_e( 'Target', 'aicom' ); ?></th>
                        <th><?php esc_html_e( 'Tool', 'aicom' ); ?></th>
                        <th><?php esc_html_e( 'Manifest', 'aicom' ); ?></th>
                        <th style="width:80px"></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ( $backups as $backup ) :
                    $manifest = json_decode( $backup['manifest_json'] ?? '{}', true );
                ?>
                    <tr>
                        <td class="aicom-key-date"><?php echo (int) $backup['id']; ?></td>
                        <td class="aicom-key-date"><?php echo esc_html( $backup['created_at'] ); ?></td>
                        <td><code style="font-size:0.78em"><?php echo esc_html( $backup['target_type'] ); ?></code></td>
                        <td style="font-size:0.84em"><?php echo esc_html( $backup['target_id'] ); ?></td>
                        <td><code style="font-size:0.78em"><?php echo esc_html( $backup['tool_name'] ); ?></code></td>
                        <td>
                            <?php if ( $manifest ) : ?>
                            <details>
                                <summary style="cursor:pointer;font-size:0.82em;color:var(--aicom-text-sm)"><?php esc_html_e( 'View', 'aicom' ); ?></summary>
                                <pre style="font-size:11px;max-height:100px;overflow:auto;margin:4px 0 0"><?php echo esc_html( wp_json_encode( $manifest, JSON_PRETTY_PRINT ) ); ?></pre>
                            </details>
                            <?php else : ?>—<?php endif; ?>
                        </td>
                        <td>
                            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                                <input type="hidden" name="action" value="aicom_save" />
                                <input type="hidden" name="aicom_action" value="delete_backup" />
                                <input type="hidden" name="backup_id" value="<?php echo (int) $backup['id']; ?>" />
                                <?php wp_nonce_field( AICOM_Admin::NONCE_ACTION ); ?>
                                <button type="submit" class="button button-small aicom-btn-danger"
                                        onclick="return confirm('<?php echo esc_js( __( 'Delete this backup? This cannot be undone.', 'aicom' ) ); ?>')"><?php esc_html_e( 'Delete', 'aicom' ); ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <?php if ( $num_pages > 1 ) : ?>
            <div style="padding:12px 16px;border-top:1px solid var(--aicom-border-light);display:flex;gap:4px">
                <?php for ( $p = 1; $p <= $num_pages; $p++ ) :
                    $url = admin_url( 'admin.php?page=aicom-backups&target_type=' . urlencode( $filter_type ) . '&paged=' . $p );
                    $cls = $p === $page_num ? 'button button-primary button-small' : 'button button-small';
                ?>
                <a href="<?php echo esc_url( $url ); ?>" class="<?php echo esc_attr( $cls ); ?>"><?php echo (int) $p; ?></a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        <?php endif; ?>
        </div>
    </div>

<?php include AICOM_DIR . 'admin/partials/layout-bottom.php'; ?>
<?php
} )();
