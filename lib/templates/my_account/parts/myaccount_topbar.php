<?php
    defined( 'ABSPATH' ) || exit;
?>
<!-- Main Content -->
<div class="main-content" id="main-content">
    <!-- Top Bar -->
    <?php
        /*
         * A flex toolbox replaces the old row / col-md-6 split. On tablets the two
         * halves broke onto separate lines and the toolbar squeezed the page title
         * down to nothing; now the title takes the free space (and wraps), the
         * actions stay together on the right, and on phones the action bar scrolls
         * sideways instead of overflowing the viewport.
         */
    ?>
    <header class="top-bar bg-white shadow-sm border-bottom">
        <div class="container-fluid">
            <div class="wcrb-topbar">
                <div class="wcrb-topbar-heading">
                    <button type="button"
                            class="btn btn-outline-secondary btn-sm wcrb-sidebar-open-btn d-lg-none"
                            id="sidebarToggle"
                            data-wcrb-sidebar-toggle
                            aria-controls="sidebar"
                            aria-expanded="false"
                            aria-label="<?php echo esc_attr__( 'Open navigation', 'computer-repair-shop' ); ?>"
                            title="<?php echo esc_attr__( 'Open navigation', 'computer-repair-shop' ); ?>">
                        <i class="bi bi-list" aria-hidden="true"></i>
                    </button>
                    <h4 class="mb-0 text-dark wcrb-page-title"><?php echo esc_html( $page_title ); ?></h4>
                </div>

                <div class="wcrb-topbar-actions">
                    <?php
                    /*
                     * Fullscreen toggle. Hidden below 992px: on a phone the browser chrome
                     * already is the fullscreen control, and the space in the header is
                     * needed for the page actions. Hidden with CSS rather than removed so
                     * the button keeps its handler when the window is resized back up.
                     */
                    ?>
                    <button type="button" class="btn btn-outline-secondary btn-sm wcrb-icon-btn wcrb-fullscreen-btn" id="fullscreenToggle" title="<?php echo esc_attr__( 'Toggle Fullscreen', 'computer-repair-shop' ); ?>" aria-label="<?php echo esc_attr__( 'Toggle Fullscreen', 'computer-repair-shop' ); ?>">
                        <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i>
                    </button>

                    <div class="dropdown">
                        <button type="button" class="btn btn-outline-secondary btn-sm wcrb-icon-btn wcrb-theme-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="<?php echo esc_attr__( 'Theme Settings', 'computer-repair-shop' ); ?>" aria-label="<?php echo esc_attr__( 'Theme Settings', 'computer-repair-shop' ); ?>">
                            <i class="bi bi-palette" aria-hidden="true"></i>
                            <span class="wcrb-theme-label visually-hidden"><?php echo esc_html__( 'Theme Settings', 'computer-repair-shop' ); ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end wcrb-theme-menu">
                            <li>
                                <div class="wcrb-theme-options" role="group" aria-label="<?php echo esc_attr__( 'Theme', 'computer-repair-shop' ); ?>">
                                    <button type="button" class="wcrb-theme-option theme-option" data-theme="light" title="<?php echo esc_attr__( 'Light Mode', 'computer-repair-shop' ); ?>" aria-pressed="false">
                                        <i class="bi bi-sun" aria-hidden="true"></i>
                                        <span><?php echo esc_html__( 'Light', 'computer-repair-shop' ); ?></span>
                                    </button>
                                    <button type="button" class="wcrb-theme-option theme-option" data-theme="dark" title="<?php echo esc_attr__( 'Dark Mode', 'computer-repair-shop' ); ?>" aria-pressed="false">
                                        <i class="bi bi-moon" aria-hidden="true"></i>
                                        <span><?php echo esc_html__( 'Dark', 'computer-repair-shop' ); ?></span>
                                    </button>
                                    <button type="button" class="wcrb-theme-option theme-option" data-theme="auto" title="<?php echo esc_attr__( 'Auto Mode', 'computer-repair-shop' ); ?>" aria-pressed="false">
                                        <i class="bi bi-circle-half" aria-hidden="true"></i>
                                        <span><?php echo esc_html__( 'Auto', 'computer-repair-shop' ); ?></span>
                                    </button>
                                </div>
                            </li>
                        </ul>
                    </div>

                    <!-- New Job Button -->
                     <?php
                        $is_staff_role = in_array( $role, array( 'administrator', 'store_manager', 'technician' ), true );
                        $_jobURL       = $is_staff_role ? add_query_arg( array( 'screen' => 'edit-job' ), get_the_permalink( $_mainpage ) ) : add_query_arg( array( 'screen' => 'book-my-device' ), get_the_permalink( $_mainpage ) );
                        $_blankJobURL  = add_query_arg( array( 'screen' => 'edit-job', 'new' => 1 ), get_the_permalink( $_mainpage ) );
                    ?>
                    <?php if ( $is_staff_role ) : ?>
                        <div class="btn-group btn-group-sm">
                            <a class="btn btn-primary" href="<?php echo esc_url( $_jobURL ); ?>" target="_blank">
                                <i class="bi bi-plus-circle me-1" aria-hidden="true"></i><?php echo esc_html__( 'New Job', 'computer-repair-shop' ); ?>
                            </a>
                            <button type="button" class="btn btn-primary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false">
                                <span class="visually-hidden"><?php echo esc_html__( 'More', 'computer-repair-shop' ); ?></span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <a class="dropdown-item" href="<?php echo esc_url( $_blankJobURL ); ?>" target="_blank">
                                        <i class="bi bi-file-earmark-plus me-1" aria-hidden="true"></i><?php echo esc_html__( 'Start blank job', 'computer-repair-shop' ); ?>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    <?php else : ?>
                        <a class="btn btn-primary btn-sm" href="<?php echo esc_url( $_jobURL ); ?>" target="_blank">
                            <i class="bi bi-plus-circle me-1" aria-hidden="true"></i><?php echo esc_html__( 'New Job', 'computer-repair-shop' ); ?>
                        </a>
                    <?php endif; ?>

                    <!-- New Estimate Button (staff) -->
                    <?php if ( $is_staff_role ) : ?>
                        <?php
                            $_estimateURL      = add_query_arg( array( 'screen' => 'edit-estimate' ), get_the_permalink( $_mainpage ) );
                            $_blankEstimateURL = add_query_arg( array( 'screen' => 'edit-estimate', 'new' => 1 ), get_the_permalink( $_mainpage ) );
                        ?>
                        <div class="btn-group btn-group-sm wcrb-topbar-secondary">
                            <a class="btn btn-outline-primary" href="<?php echo esc_url( $_estimateURL ); ?>" target="_blank">
                                <i class="bi bi-clipboard-plus me-1" aria-hidden="true"></i><?php echo esc_html__( 'New Estimate', 'computer-repair-shop' ); ?>
                            </a>
                            <button type="button" class="btn btn-outline-primary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false">
                                <span class="visually-hidden"><?php echo esc_html__( 'More', 'computer-repair-shop' ); ?></span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <a class="dropdown-item" href="<?php echo esc_url( $_blankEstimateURL ); ?>" target="_blank">
                                        <i class="bi bi-file-earmark-plus me-1" aria-hidden="true"></i><?php echo esc_html__( 'Start blank estimate', 'computer-repair-shop' ); ?>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php
                        $current_user = wp_get_current_user();
                        $user_id = $current_user->ID;
                        $first_name = $current_user->first_name;
                        $display_name = $current_user->display_name;

                        // Check for custom avatar
                        $custom_avatar_id = get_user_meta($user_id, 'custom_avatar', true);
                        $custom_avatar_url = get_user_meta($user_id, 'custom_avatar_url', true);

                        // Get user initials for fallback
                        $initials = '';
                        if (!empty($first_name)) {
                            $initials = strtoupper(substr($first_name, 0, 1));
                        } elseif (!empty($display_name)) {
                            $initials = strtoupper(substr($display_name, 0, 1));
                        } else {
                            $initials = 'U';
                        }
                        $short_name = ! empty( $first_name ) ? $first_name : $display_name;
                        ?>

                        <!-- User Menu with Custom Avatar Support -->
                        <div class="dropdown">
                            <button type="button" class="btn btn-outline-secondary btn-sm dropdown-toggle wcrb-user-toggle d-flex align-items-center" data-bs-toggle="dropdown" aria-expanded="false">
                                <?php if ($custom_avatar_url): ?>
                                    <img src="<?php echo esc_url($custom_avatar_url); ?>" class="rounded-circle me-2" width="32" height="32" alt="<?php echo esc_attr($display_name); ?>">
                                <?php elseif ($custom_avatar_id): ?>
                                    <?php echo wp_get_attachment_image($custom_avatar_id, array(32, 32), true, array('class' => 'rounded-circle me-2', 'alt' => $display_name)); ?>
                                <?php else: ?>
                                    <?php 
                                    $default_avatar = get_avatar($user_id, 32, '', '', array('class' => 'rounded-circle me-2'));
                                    if ($default_avatar && !str_contains($default_avatar, 'avatar-default')) {
                                        echo wp_kses($default_avatar, array(
                                            'img' => array(
                                                'src' => array(),
                                                'class' => array(),
                                                'alt' => array(),
                                                'width' => array(),
                                                'height' => array()
                                            )
                                        ));
                                    } else {
                                    ?>
                                        <div class="user-avatar bg-primary rounded-circle me-2 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                            <small class="text-white fw-bold"><?php echo esc_html($initials); ?></small>
                                        </div>
                                    <?php } ?>
                                <?php endif; ?>
                                
                                <span class="user-name"><?php echo esc_html( $short_name ); ?></span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <div class="dropdown-header text-muted small">
                                        <?php esc_html_e("Signed in as", "computer-repair-shop"); ?>
                                    </div>
                                </li>
                                <li>
                                    <div class="dropdown-header fw-bold">
                                        <?php echo esc_html($display_name); ?>
                                    </div>
                                </li>
                                <li><hr class="dropdown-divider m-1"></li>
                                <li>
                                    <a class="dropdown-item" href="<?php echo esc_url(add_query_arg('screen', 'profile', get_permalink())); ?>">
                                        <i class="bi bi-person me-2" aria-hidden="true"></i><?php esc_html_e("Profile", "computer-repair-shop"); ?>
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="<?php echo esc_url(add_query_arg('screen', 'jobs', get_permalink())); ?>">
                                        <i class="bi bi-briefcase me-2" aria-hidden="true"></i><?php esc_html_e("My Jobs", "computer-repair-shop"); ?>
                                    </a>
                                </li>
                                <?php if (current_user_can('manage_options')): ?>
                                <li>
                                    <a class="dropdown-item" href="<?php echo esc_url(admin_url('admin.php?page=wc-computer-rep-shop-handle')); ?>">
                                        <i class="bi bi-gear me-2" aria-hidden="true"></i><?php esc_html_e("Settings", "computer-repair-shop"); ?>
                                    </a>
                                </li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider m-1"></li>
                                <li>
                                    <a class="dropdown-item text-danger" href="<?php echo esc_url(wp_logout_url(get_the_permalink())); ?>">
                                        <i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i><?php echo esc_html__('Logout', 'computer-repair-shop'); ?>
                                    </a>
                                </li>
                            </ul>
                        </div>
                </div>
            </div>
        </div>
    </header>
