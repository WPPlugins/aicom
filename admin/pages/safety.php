<?php
defined( 'ABSPATH' ) || exit;

( function () {
$lock_state = AICOM_Lock_Manager::get_state();

if ( $lock_state['effective_lock'] === 'hard_locked' ) {
    $badge_label = __( 'Hard Lock Active', 'aicom' );
    $badge_class = 'aicom-badge-danger';
    $lock_desc   = __( 'Only <code>server.status</code> is allowed. All other tools are blocked.', 'aicom' );
} elseif ( $lock_state['effective_lock'] === 'soft_locked' ) {
    $badge_label = __( 'Soft Lock Active', 'aicom' );
    $badge_class = 'aicom-badge-warning';
    $lock_desc   = __( 'Write, destructive, and admin-sensitive tools are blocked. Read and discovery tools are permitted.', 'aicom' );
} else {
    $badge_label = __( 'Unlocked', 'aicom' );
    $badge_class = 'aicom-badge-success';
    $lock_desc   = __( 'All tools permitted (subject to scope and allowlist checks).', 'aicom' );
}
?>
<?php include AICOM_DIR . 'admin/partials/layout-top.php'; ?>

    <div class="aicom-page-header">
        <h1><?php esc_html_e( 'Safety Controls', 'aicom' ); ?></h1>
        <p class="aicom-page-desc"><?php esc_html_e( 'Control lock mode to restrict what AI agents can do site-wide.', 'aicom' ); ?></p>
    </div>

    <?php if ( isset( $_GET['updated'] ) ) : ?>
    <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Lock settings updated.', 'aicom' ); ?></p></div>
    <?php endif; ?>

    <!-- Current Status -->
    <div class="aicom-card">
        <div class="aicom-card-head">
            <h2 class="aicom-card-title"><?php esc_html_e( 'Current Lock Status', 'aicom' ); ?></h2>
            <span class="aicom-badge <?php echo esc_attr( $badge_class ); ?>"><?php echo esc_html( $badge_label ); ?></span>
        </div>
        <div class="aicom-card-body">
            <p style="margin:0;color:var(--aicom-text-sm);font-size:0.88em"><?php echo wp_kses( $lock_desc, [ 'code' => [], 'strong' => [], 'em' => [] ] ); ?></p>
        </div>
    </div>

    <!-- Lock Controls -->
    <div class="aicom-card">
        <div class="aicom-card-head">
            <h2 class="aicom-card-title"><?php esc_html_e( 'Lock Controls', 'aicom' ); ?></h2>
        </div>
        <div class="aicom-card-body">
            <p style="margin:0 0 20px;font-size:0.85em;color:var(--aicom-text-sm)"><?php esc_html_e( 'Hard Lock overrides Soft Lock. Changes take effect immediately for all subsequent requests.', 'aicom' ); ?></p>

            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <input type="hidden" name="action" value="aicom_save" />
                <input type="hidden" name="aicom_action" value="set_lock" />
                <?php wp_nonce_field( AICOM_Admin::NONCE_ACTION ); ?>

                <div class="aicom-form">

                    <div class="aicom-field-row">
                        <label class="aicom-field-label" for="aicom-soft-lock">
                            <?php esc_html_e( 'Soft Lock', 'aicom' ); ?>
                            <small><?php esc_html_e( 'Read-only mode', 'aicom' ); ?></small>
                        </label>
                        <div class="aicom-field-control">
                            <label class="aicom-toggle-label">
                                <input type="checkbox" name="soft_lock" value="1"
                                    id="aicom-soft-lock"
                                    <?php checked( $lock_state['soft_lock'] ); ?>
                                    <?php disabled( $lock_state['hard_lock'] ); ?> />
                                <?php esc_html_e( 'Enable Soft Lock', 'aicom' ); ?>
                            </label>
                            <p class="aicom-field-desc"><?php echo wp_kses( __( 'Permits <em>public</em>, <em>discovery</em>, <em>read</em> tools only. Blocks write, destructive, admin_sensitive.', 'aicom' ), [ 'em' => [] ] ); ?></p>
                        </div>
                    </div>

                    <div class="aicom-field-row">
                        <label class="aicom-field-label" for="aicom-hard-lock">
                            <?php esc_html_e( 'Hard Lock', 'aicom' ); ?>
                            <small><?php esc_html_e( 'Emergency freeze', 'aicom' ); ?></small>
                        </label>
                        <div class="aicom-field-control">
                            <label class="aicom-toggle-label">
                                <input type="checkbox" name="hard_lock" value="1"
                                    id="aicom-hard-lock"
                                    <?php checked( $lock_state['hard_lock'] ); ?> />
                                <?php esc_html_e( 'Enable Hard Lock', 'aicom' ); ?>
                            </label>
                            <p class="aicom-field-desc"><?php echo wp_kses( __( 'Permits <em>public</em> tools only (<code>server.status</code>). <strong>Hard Lock overrides Soft Lock.</strong>', 'aicom' ), [ 'em' => [], 'code' => [], 'strong' => [] ] ); ?></p>
                        </div>
                    </div>

                </div>

                <?php if ( $lock_state['hard_lock'] ) : ?>
                <div class="notice notice-warning inline" style="margin:0 0 16px"><p><?php echo wp_kses( __( '<strong>Hard Lock is active.</strong> Soft Lock is disabled and ignored.', 'aicom' ), [ 'strong' => [] ] ); ?></p></div>
                <?php endif; ?>

                <div class="aicom-form-footer">
                    <?php submit_button( __( 'Apply Lock Settings', 'aicom' ), 'primary', 'submit', false ); ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Lock Permission Matrix -->
    <div class="aicom-card">
        <div class="aicom-card-head">
            <h2 class="aicom-card-title"><?php esc_html_e( 'Lock Permission Matrix', 'aicom' ); ?></h2>
        </div>
        <div class="aicom-card-body" style="padding:0">
            <table class="aicom-keys-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Tool Class', 'aicom' ); ?></th>
                        <th><?php esc_html_e( 'Examples', 'aicom' ); ?></th>
                        <th style="text-align:center"><?php esc_html_e( 'Unlocked', 'aicom' ); ?></th>
                        <th style="text-align:center"><?php esc_html_e( 'Soft Lock', 'aicom' ); ?></th>
                        <th style="text-align:center"><?php esc_html_e( 'Hard Lock', 'aicom' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $matrix = [
                        [ 'public',          'server.status',                    '✓', '✓', '✓' ],
                        [ 'discovery',       'tools/list, wp.post_types.list',   '✓', '✓', '✗' ],
                        [ 'read',            'wp.posts.list, wp.posts.get',      '✓', '✓', '✗' ],
                        [ 'write',           'wp.posts.create, wp.posts.update', '✓', '✗', '✗' ],
                        [ 'destructive',     'wp.posts.delete, wp.terms.delete', '✓', '✗', '✗' ],
                        [ 'admin_sensitive', 'wp.options.set, wp.users.create',  '✓', '✗', '✗' ],
                    ];
                    foreach ( $matrix as [ $class, $examples, $unlocked, $soft, $hard ] ) : ?>
                    <tr>
                        <td><span class="aicom-class-badge aicom-class-<?php echo esc_attr( $class ); ?>"><?php echo esc_html( $class ); ?></span></td>
                        <td style="font-size:0.82em;color:var(--aicom-text-sm)"><?php echo esc_html( $examples ); ?></td>
                        <td class="aicom-cell-<?php echo esc_attr( $unlocked === '✓' ? 'yes' : 'no' ); ?>"><?php echo esc_html( $unlocked ); ?></td>
                        <td class="aicom-cell-<?php echo esc_attr( $soft === '✓' ? 'yes' : 'no' ); ?>"><?php echo esc_html( $soft ); ?></td>
                        <td class="aicom-cell-<?php echo esc_attr( $hard === '✓' ? 'yes' : 'no' ); ?>"><?php echo esc_html( $hard ); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php include AICOM_DIR . 'admin/partials/layout-bottom.php'; ?>
<?php
} )();
