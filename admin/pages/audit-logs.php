<?php
defined( 'ABSPATH' ) || exit;

( function () {
global $wpdb;

// ── Filters ────────────────────────────────────────────────────────────
$filter_tool    = sanitize_text_field( wp_unslash( $_GET['tool_name'] ?? '' ) );
$filter_status  = sanitize_key( wp_unslash( $_GET['status'] ?? '' ) );
$filter_key_id  = absint( wp_unslash( $_GET['api_key_id'] ?? 0 ) );
$filter_ip      = sanitize_text_field( wp_unslash( $_GET['remote_ip'] ?? '' ) );
$filter_period  = sanitize_key( wp_unslash( $_GET['period'] ?? 'today' ) );
$filter_from    = sanitize_text_field( wp_unslash( $_GET['date_from'] ?? '' ) );
$filter_to      = sanitize_text_field( wp_unslash( $_GET['date_to'] ?? '' ) );
$page_num       = max( 1, absint( wp_unslash( $_GET['paged'] ?? 1 ) ) );
$per_page       = 50;

if ( $filter_period !== 'custom' ) {
    $now = current_time( 'mysql', true );
    switch ( $filter_period ) {
        case 'today':
            $filter_from = current_time( 'Y-m-d' ) . ' 00:00:00';
            $filter_to   = $now;
            break;
        case '7days':
            $filter_from = gmdate( 'Y-m-d', strtotime( '-7 days' ) ) . ' 00:00:00';
            $filter_to   = $now;
            break;
        case '30days':
            $filter_from = gmdate( 'Y-m-d', strtotime( '-30 days' ) ) . ' 00:00:00';
            $filter_to   = $now;
            break;
        case 'year':
            $filter_from = gmdate( 'Y' ) . '-01-01 00:00:00';
            $filter_to   = $now;
            break;
        default:
            $filter_from = '';
            $filter_to   = '';
    }
}

$filters = array_filter( [
    'tool_name'  => $filter_tool,
    'status'     => $filter_status,
    'api_key_id' => $filter_key_id ?: null,
    'remote_ip'  => $filter_ip,
    'date_from'  => $filter_from,
    'date_to'    => $filter_to,
] );

$result    = AICOM_Audit_Logger::query( $filters, $per_page, $page_num );
$logs      = $result['items'];
$total     = $result['total'];
$num_pages = (int) ceil( $total / $per_page );

$api_keys = $wpdb->get_results( "SELECT id, label, key_prefix FROM {$wpdb->prefix}aicom_api_keys ORDER BY label", ARRAY_A );

$status_options = [ '', 'success', 'error', 'blocked_soft_lock', 'blocked_hard_lock', 'denied_scope', 'denied_allowlist', 'validation_failed', 'auth_failed', 'dependency_missing' ];
$period_options = [
    'today'   => __( 'Today', 'aicom' ),
    '7days'   => __( 'Last 7 Days', 'aicom' ),
    '30days'  => __( 'Last 30 Days', 'aicom' ),
    'year'    => __( 'This Year', 'aicom' ),
    'custom'  => __( 'Custom Range', 'aicom' ),
    'all'     => __( 'All Time', 'aicom' ),
];

$base_url = admin_url( 'admin.php?page=aicom-audit-logs' );
?>
<?php include AICOM_DIR . 'admin/partials/layout-top.php'; ?>

    <div class="aicom-page-header">
        <h1>
            <?php esc_html_e( 'Audit Logs', 'aicom' ); ?>
            <span class="aicom-count">(<?php echo number_format( $total ); ?> <?php esc_html_e( 'total', 'aicom' ); ?>)</span>
        </h1>
        <p class="aicom-page-desc"><?php esc_html_e( 'Every MCP request logged with key, tool, result, and duration.', 'aicom' ); ?></p>
    </div>

    <!-- Filters -->
    <div class="aicom-card">
        <div class="aicom-card-head">
            <h2 class="aicom-card-title"><?php esc_html_e( 'Filters', 'aicom' ); ?></h2>
            <?php if ( $filter_tool || $filter_status || $filter_key_id || $filter_ip || $filter_period !== 'today' ) : ?>
            <a href="<?php echo esc_url( $base_url ); ?>" style="font-size:0.78em;color:var(--aicom-text-sm)"><?php esc_html_e( 'Reset filters', 'aicom' ); ?></a>
            <?php endif; ?>
        </div>
        <div class="aicom-card-body">
            <form method="get" action="">
                <input type="hidden" name="page" value="aicom-audit-logs" />
                <div class="aicom-filter-row">
                    <input type="text" name="tool_name" value="<?php echo esc_attr( $filter_tool ); ?>" placeholder="<?php esc_attr_e( 'Tool name…', 'aicom' ); ?>" />

                    <select name="status">
                        <?php foreach ( $status_options as $s ) : ?>
                        <option value="<?php echo esc_attr( $s ); ?>" <?php selected( $filter_status, $s ); ?>>
                            <?php echo $s ? esc_html( $s ) : esc_html__( 'All Statuses', 'aicom' ); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>

                    <select name="api_key_id">
                        <option value=""><?php esc_html_e( 'All Keys', 'aicom' ); ?></option>
                        <?php foreach ( $api_keys as $k ) : ?>
                        <option value="<?php echo (int) $k['id']; ?>" <?php selected( $filter_key_id, $k['id'] ); ?>>
                            <?php echo esc_html( $k['label'] . ' (' . $k['key_prefix'] . '…)' ); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>

                    <input type="text" name="remote_ip" value="<?php echo esc_attr( $filter_ip ); ?>" placeholder="<?php esc_attr_e( 'IP address…', 'aicom' ); ?>" />

                    <select name="period" id="aicom-period-select">
                        <?php foreach ( $period_options as $pk => $pl ) : ?>
                        <option value="<?php echo esc_attr( $pk ); ?>" <?php selected( $filter_period, $pk ); ?>><?php echo esc_html( $pl ); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <span id="aicom-custom-range" <?php echo $filter_period !== 'custom' ? 'style="display:none"' : ''; ?>>
                        <input type="datetime-local" name="date_from" value="<?php echo esc_attr( str_replace( ' ', 'T', $filter_from ) ); ?>" />
                        <span><?php esc_html_e( 'to', 'aicom' ); ?></span>
                        <input type="datetime-local" name="date_to" value="<?php echo esc_attr( str_replace( ' ', 'T', $filter_to ) ); ?>" />
                    </span>

                    <button type="submit" class="button button-primary"><?php esc_html_e( 'Filter', 'aicom' ); ?></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Logs Table -->
    <div class="aicom-card">
        <div class="aicom-card-head">
            <h2 class="aicom-card-title"><?php esc_html_e( 'Log Entries', 'aicom' ); ?></h2>
            <span style="font-size:0.8em;color:var(--aicom-text-sm)">
                <?php
                /* translators: %s: formatted number */
                printf( esc_html( _n( '%s result', '%s results', $total, 'aicom' ) ), number_format( $total ) );
                ?>
            </span>
        </div>
        <div class="aicom-card-body" style="padding:0">
        <?php if ( empty( $logs ) ) : ?>
            <p style="padding:24px;color:var(--aicom-text-sm);margin:0"><?php esc_html_e( 'No log entries found for the selected filters.', 'aicom' ); ?></p>
        <?php else : ?>
            <table class="aicom-keys-table aicom-logs-table">
                <thead>
                    <tr>
                        <th style="width:140px"><?php esc_html_e( 'Time', 'aicom' ); ?></th>
                        <th><?php esc_html_e( 'Tool', 'aicom' ); ?></th>
                        <th style="width:130px"><?php esc_html_e( 'Status', 'aicom' ); ?></th>
                        <th style="width:80px"><?php esc_html_e( 'Duration', 'aicom' ); ?></th>
                        <th><?php esc_html_e( 'Key', 'aicom' ); ?></th>
                        <th><?php esc_html_e( 'IP', 'aicom' ); ?></th>
                        <th><?php esc_html_e( 'Target', 'aicom' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ( $logs as $log ) :
                    if ( $log['status'] === 'success' ) {
                        $status_cls = 'aicom-status-active';
                    } elseif ( strpos( $log['status'], 'blocked' ) === 0 ) {
                        $status_cls = 'aicom-status-warning';
                    } else {
                        $status_cls = 'aicom-status-revoked';
                    }
                ?>
                    <tr>
                        <td class="aicom-key-date"><?php echo esc_html( $log['created_at'] ); ?></td>
                        <td><code style="font-size:0.78em"><?php echo esc_html( $log['tool_name'] ); ?></code></td>
                        <td><span class="aicom-status <?php echo esc_attr( $status_cls ); ?>"><?php echo esc_html( $log['status'] ); ?></span></td>
                        <td class="aicom-key-date"><?php echo $log['duration_ms'] !== null ? esc_html( $log['duration_ms'] ) . 'ms' : '—'; ?></td>
                        <td style="font-size:0.84em"><?php echo esc_html( $log['api_key_label'] ?: '—' ); ?></td>
                        <td><code style="font-size:0.75em"><?php echo esc_html( $log['remote_ip'] ); ?></code></td>
                        <td class="aicom-key-date"><?php echo $log['target_type'] ? esc_html( $log['target_type'] . ':' . $log['target_id'] ) : '—'; ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <?php if ( $num_pages > 1 ) : ?>
            <div style="padding:12px 16px;border-top:1px solid var(--aicom-border-light);display:flex;gap:4px;align-items:center">
                <?php
                $pagination_args = array_filter( [
                    'page'       => 'aicom-audit-logs',
                    'tool_name'  => $filter_tool,
                    'status'     => $filter_status,
                    'api_key_id' => $filter_key_id ?: null,
                    'remote_ip'  => $filter_ip,
                    'period'     => $filter_period,
                    'date_from'  => $filter_from,
                    'date_to'    => $filter_to,
                ] );
                $base = admin_url( 'admin.php' ) . '?' . http_build_query( $pagination_args );
                for ( $p = 1; $p <= $num_pages; $p++ ) :
                    $url = $base . '&paged=' . $p;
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
