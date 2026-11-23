<?php
/**
 * Front-end Repair Flow board (staff only).
 *
 * Groups repair jobs into the four Repair Flow stages (To Do / In Process /
 * In Review / Done) plus a separate Cancelled lane, and lets staff drag a job
 * between columns to change its job status.
 *
 * @package computer-repair-shop
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WCRB_REPAIR_FLOW' ) ) :

	class WCRB_REPAIR_FLOW {

		/**
		 * Singleton instance.
		 *
		 * @var WCRB_REPAIR_FLOW|null
		 */
		private static $instance = null;

		/**
		 * Cards shown before the "show more" toggle per column.
		 *
		 * @var int
		 */
		const CARDS_VISIBLE = 15;

		/**
		 * Hard cap on cards fetched per column.
		 *
		 * @var int
		 */
		const CARDS_LIMIT = 60;

		/**
		 * Get the singleton.
		 *
		 * @return WCRB_REPAIR_FLOW
		 */
		public static function getInstance() {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}
			return self::$instance;
		}

		/**
		 * Constructor.
		 */
		private function __construct() {
			// Nothing to hook; the dashboard wires this screen up.
		}

		/**
		 * Whether the current user may use the board.
		 *
		 * @return bool
		 */
		public function user_is_staff() {
			$roles = (array) wp_get_current_user()->roles;
			return (bool) array_intersect( $roles, array( 'administrator', 'store_manager', 'technician' ) );
		}

		/**
		 * Whether the current user is a manager (admin / store manager).
		 *
		 * @return bool
		 */
		public function user_is_manager() {
			$roles = (array) wp_get_current_user()->roles;
			return (bool) array_intersect( $roles, array( 'administrator', 'store_manager' ) );
		}

		/**
		 * Render the whole Repair Flow screen.
		 *
		 * @return void
		 */
		public function render() {
			if ( ! $this->user_is_staff() ) {
				echo '<main class="dashboard-content container-fluid py-4"><div class="alert alert-danger">'
					. '<i class="bi bi-exclamation-triangle me-2"></i>'
					. esc_html__( 'You do not have permission to view the Repair Flow board.', 'computer-repair-shop' )
					. '</div></main>';
				return;
			}

			$pro = function_exists( 'wc_rs_license_state' ) ? wc_rs_license_state() : false;

			// The board always renders the real jobs and every step. Without a licence the
			// client-side gates in repair-flow.js block opening a job and moving it (with a
			// Pro notice) instead of hiding the whole board behind the blurred preview.
			echo '<main class="dashboard-content container-fluid py-4 wcrb-repair-flow' . ( $pro ? '' : ' wcrb-flow-free' ) . '" data-wcrb-pro="' . ( $pro ? '1' : '0' ) . '">';

			$this->render_filters();
			$this->render_board();
			$this->render_modal();
			$this->render_settings_modal();

			echo '</main>';
		}

		/**
		 * Locked (free) preview with an upgrade call to action.
		 *
		 * @return void
		 */
		private function render_locked() {
			$stages = wcrb_repair_flow_board_stages();
			?>
			<div class="wcrb-flow-locked-wrap position-relative">
				<div class="wcrb-flow-locked-blur" aria-hidden="true">
					<div class="wcrb-flow-board">
						<?php foreach ( $stages as $stage ) : ?>
							<div class="wcrb-flow-column">
								<div class="wcrb-flow-column-head">
									<span class="wcrb-flow-column-title"><?php echo esc_html( $stage['label'] ); ?></span>
								</div>
								<div class="wcrb-flow-column-body">
									<?php for ( $i = 0; $i < 3; $i++ ) : ?>
										<div class="wcrb-flow-card is-skeleton">
											<span class="wcrb-skeleton-line w-75"></span>
											<span class="wcrb-skeleton-line w-50"></span>
										</div>
									<?php endfor; ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="wcrb-flow-locked-overlay">
					<div class="wcrb-flow-locked-card">
						<i class="bi bi-kanban fs-1 text-primary"></i>
						<h4><?php echo esc_html__( 'Repair Flow board', 'computer-repair-shop' ); ?></h4>
						<p class="text-muted mb-3">
							<?php echo esc_html__( 'See every repair job as a card and move it through To Do, In Process, In Review and Done with a drag. Available on the Pro plan.', 'computer-repair-shop' ); ?>
						</p>
						<a class="btn btn-primary" href="https://www.repairbuddycrm.com/pricing/" target="_blank" rel="noopener">
							<i class="bi bi-star me-1"></i><?php echo esc_html__( 'Upgrade Now', 'computer-repair-shop' ); ?>
						</a>
					</div>
				</div>
			</div>
			<?php
		}

		/**
		 * Allowed HTML for plugin-generated <select>/<option> markup.
		 *
		 * @return array
		 */
		private function allowed_option_html() {
			return array(
				'select'   => array( 'name' => true, 'class' => true, 'id' => true, 'multiple' => true, 'data-*' => true ),
				'option'   => array( 'value' => true, 'selected' => true, 'class' => true ),
				'optgroup' => array( 'label' => true ),
			);
		}

		/**
		 * Board filters.
		 *
		 * @return void
		 */
		/**
		 * Repair Flow settings modal (administrators only).
		 *
		 * Mirrors the wp-admin "Repair Flow" card field-for-field (same names/nonce) so the
		 * shared AJAX handler `wcrb_save_repair_flow_settings` saves both, and adds a
		 * shortcut to the Job Statuses tab for creating new statuses.
		 *
		 * @return void
		 */
		private function render_settings_modal() {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			global $wpdb;

			$stages    = wcrb_repair_flow_stages();
			$defaults  = get_option( 'wcrb_repair_flow_default_status', array() );
			$defaults  = is_array( $defaults ) ? $defaults : array();
			$done_days = get_option( 'wcrb_repair_flow_done_days', 10 );
			$statuses  = $wpdb->get_results( "SELECT status_slug, status_name, stage FROM `" . $wpdb->prefix . "wc_cr_job_status` WHERE `status_status` = 'active' ORDER BY `status_id` ASC" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

			$statuses_url = admin_url( 'admin.php?page=wc-computer-rep-shop-handle' ) . '#panel3';
			?>
			<div class="modal fade" id="wcrbFlowSettingsModal" tabindex="-1" aria-hidden="true">
				<div class="modal-dialog modal-lg modal-dialog-scrollable">
					<div class="modal-content">
						<form id="wcrbFlowSettingsForm" method="post">
							<div class="modal-header">
								<h5 class="modal-title"><i class="bi bi-gear me-2"></i><?php esc_html_e( 'Repair Flow', 'computer-repair-shop' ); ?></h5>
								<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'computer-repair-shop' ); ?>"></button>
							</div>
							<div class="modal-body">
								<div class="alert d-none" id="wcrbFlowSettingsMsg" role="status"></div>
								<p class="text-muted small"><?php esc_html_e( 'Group your job statuses into the workflow columns, and choose which status is applied when a job is dropped into a column on the board.', 'computer-repair-shop' ); ?></p>

								<div class="table-responsive">
									<table class="table table-sm align-middle mb-0">
										<thead>
											<tr>
												<th style="width:90px;"><?php esc_html_e( 'Key', 'computer-repair-shop' ); ?></th>
												<th><?php esc_html_e( 'Column name', 'computer-repair-shop' ); ?></th>
												<th><?php esc_html_e( 'Default status on drop', 'computer-repair-shop' ); ?></th>
											</tr>
										</thead>
										<tbody>
										<?php foreach ( $stages as $stage_key => $stage ) : ?>
											<tr>
												<td><code><?php echo esc_html( $stage_key ); ?></code></td>
												<td>
													<input type="text" class="form-control form-control-sm" name="wcrb_stage_label[<?php echo esc_attr( $stage_key ); ?>]" value="<?php echo esc_attr( $stage['label'] ); ?>" />
												</td>
												<td>
													<?php if ( 'cancelled' === $stage_key ) : ?>
														<span class="text-muted small"><?php esc_html_e( 'Cancelled lane has no default.', 'computer-repair-shop' ); ?></span>
													<?php else : ?>
														<select class="form-select form-select-sm" name="wcrb_stage_default[<?php echo esc_attr( $stage_key ); ?>]">
															<?php
															$has_option = false;
															foreach ( $statuses as $row ) {
																if ( $row->stage !== $stage_key ) {
																	continue;
																}
																$has_option = true;
																$selected   = ( isset( $defaults[ $stage_key ] ) && $defaults[ $stage_key ] === $row->status_slug ) ? 'selected="selected"' : '';
																echo '<option value="' . esc_attr( $row->status_slug ) . '" ' . esc_attr( $selected ) . '>' . esc_html( $row->status_name ) . '</option>';
															}
															if ( ! $has_option ) {
																echo '<option value="">' . esc_html__( 'No active status in this column', 'computer-repair-shop' ) . '</option>';
															}
															?>
														</select>
													<?php endif; ?>
												</td>
											</tr>
										<?php endforeach; ?>
										</tbody>
									</table>
								</div>

								<div class="mt-3">
									<label class="form-label" for="wcrbFlowDoneDays"><?php esc_html_e( 'Hide completed jobs from the Done column after (days):', 'computer-repair-shop' ); ?></label>
									<input type="number" min="0" step="1" class="form-control form-control-sm" style="width:110px;"
											id="wcrbFlowDoneDays" name="wcrb_done_days" value="<?php echo esc_attr( $done_days ); ?>" />
									<div class="form-text"><?php esc_html_e( '0 = never hide.', 'computer-repair-shop' ); ?></div>
								</div>

								<input type="hidden" name="form_type" value="wcrb_repair_flow_form" />
								<?php wp_nonce_field( 'wcrb_repair_flow_nonce', 'wcrb_repair_flow_nonce_field' ); ?>
							</div>
							<div class="modal-footer justify-content-between">
								<a class="btn btn-outline-secondary btn-sm" href="<?php echo esc_url( $statuses_url ); ?>" target="_blank" rel="noopener">
									<i class="bi bi-plus-circle me-1"></i><?php esc_html_e( 'Add Job Status', 'computer-repair-shop' ); ?>
								</a>
								<div class="d-flex gap-2">
									<button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal"><?php esc_html_e( 'Close', 'computer-repair-shop' ); ?></button>
									<button type="submit" class="btn btn-primary btn-sm" id="wcrbFlowSettingsSave">
										<i class="bi bi-check2 me-1"></i><?php esc_html_e( 'Save Repair Flow', 'computer-repair-shop' ); ?>
									</button>
								</div>
							</div>
						</form>
					</div>
				</div>
			</div>
			<?php
		}

		private function render_filters() {
			$filters  = $this->get_filters();
			$priority = function_exists( 'wcrb_job_priorities' ) ? wcrb_job_priorities( 'array' ) : array();
			$page     = get_permalink();
			?>
			<div class="card mb-3">
				<div class="card-body">
					<form method="get" action="<?php echo esc_url( $page ); ?>" class="wcrb-flow-filters d-flex flex-wrap align-items-end gap-2">
						<input type="hidden" name="screen" value="repair-flow" />
						<div class="wcrb-flow-filter wcrb-flow-filter-search">
							<div class="input-group">
								<span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
								<input type="text" class="form-control border-start-0" name="wb_s" value="<?php echo esc_attr( $filters['s'] ); ?>"
									placeholder="<?php echo esc_attr__( 'Search by job ID, case number or title', 'computer-repair-shop' ); ?>" />
							</div>
						</div>

						<?php if ( $this->user_is_manager() ) : ?>
							<div class="wcrb-flow-filter">
								<select class="form-select" name="wb_technician">
									<option value="0"><?php echo esc_html__( 'Technician (All)', 'computer-repair-shop' ); ?></option>
									<?php
									$users = get_users( array(
										'role__in' => array( 'technician', 'store_manager', 'administrator' ),
										'orderby'  => 'display_name',
										'order'    => 'ASC',
									) );
									foreach ( $users as $user ) {
										$label = trim( $user->first_name . ' ' . $user->last_name );
										$label = ( '' !== $label ) ? $label : $user->display_name;
										echo '<option value="' . esc_attr( $user->ID ) . '" ' . selected( (int) $filters['technician'], (int) $user->ID, false ) . '>' . esc_html( $label ) . '</option>';
									}
									?>
								</select>
							</div>
						<?php endif; ?>

						<div class="wcrb-flow-filter">
							<select class="form-select" name="wb_priority">
								<option value=""><?php echo esc_html__( 'Priority (All)', 'computer-repair-shop' ); ?></option>
								<?php foreach ( (array) $priority as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $filters['priority'], $key ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>

						<?php if ( function_exists( 'wc_generate_device_options' ) ) : ?>
							<div class="wcrb-flow-filter wcrb-flow-filter-device">
								<select class="form-select wcrb-flow-device-select" name="wb_device">
									<?php echo wp_kses( wc_generate_device_options( $filters['device'] ), $this->allowed_option_html() ); ?>
								</select>
							</div>
						<?php endif; ?>

						<?php if ( function_exists( 'wc_store_select_options' ) ) : ?>
							<div class="wcrb-flow-filter">
								<select class="form-select" name="wb_store">
									<option value="all" <?php selected( 'all', $filters['store'] ); ?>><?php echo esc_html__( 'Store (All)', 'computer-repair-shop' ); ?></option>
									<?php
									$selected_store = ( '' !== $filters['store'] ) ? $filters['store'] : 'all';
									echo wp_kses( wc_store_select_options( $selected_store ), $this->allowed_option_html() );
									?>
								</select>
							</div>
						<?php endif; ?>

						<div class="wcrb-flow-filter-actions d-flex gap-2 ms-auto">
							<a class="btn btn-outline-secondary" href="<?php echo esc_url( add_query_arg( 'screen', 'repair-flow', $page ) ); ?>"><i class="bi bi-arrow-clockwise"></i></a>
							<button class="btn btn-primary" type="submit"><i class="bi bi-funnel"></i> <?php echo esc_html__( 'Filter', 'computer-repair-shop' ); ?></button>
							<?php if ( current_user_can( 'manage_options' ) ) : ?>
							<?php
							/*
							 * Repair Flow settings (column names, per-column default status, Done
							 * prune days) + a shortcut to the Job Statuses tab, for administrators
							 * only. Rendered by render_settings_modal().
							 */
							?>
							<button type="button" class="btn btn-outline-secondary" id="wcrbFlowSettingsBtn"
									data-bs-toggle="modal" data-bs-target="#wcrbFlowSettingsModal"
									title="<?php esc_attr_e( 'Settings', 'computer-repair-shop' ); ?>"
									aria-label="<?php esc_attr_e( 'Settings', 'computer-repair-shop' ); ?>">
								<i class="bi bi-gear"></i>
							</button>
							<?php endif; ?>
						</div>
					</form>
				</div>
			</div>
			<?php
		}

		/**
		 * Render the four columns + the cancelled lane.
		 *
		 * @return void
		 */
		private function render_board() {
			$stages = wcrb_repair_flow_board_stages();

			// One query for the whole board (was one query per column).
			$all_jobs = $this->get_all_stage_jobs();

			// Prime what every card needs, once: jobs-table rows and customer /
			// technician users were previously fetched per card.
			$card_ids = array();
			foreach ( $all_jobs as $result ) {
				foreach ( $result['jobs'] as $job ) {
					$card_ids[] = (int) $job->ID;
				}
			}
			$this->prime_card_caches( $card_ids );
			?>
			<div class="wcrb-flow-board" id="wcrbFlowBoard">
				<?php foreach ( $stages as $stage_key => $stage ) : ?>
					<?php
					$statuses = wcrb_stage_statuses( $stage_key );
					$result   = isset( $all_jobs[ $stage_key ] ) ? $all_jobs[ $stage_key ] : array( 'jobs' => array(), 'total' => 0, 'found' => 0 );
					$this->render_column( $stage_key, $stage['label'], $statuses, $result['jobs'], $result['total'], $result['found'] );
					?>
				<?php endforeach; ?>
			</div>

			<?php
			// Cancelled lane (collapsed by default).
			$cancel_statuses = wcrb_stage_statuses( 'cancelled' );
			$cancel_result   = isset( $all_jobs['cancelled'] ) ? $all_jobs['cancelled'] : array( 'jobs' => array(), 'total' => 0, 'found' => 0 );
			?>
			<div class="wcrb-flow-lane" data-stage="cancelled">
				<button class="wcrb-flow-lane-toggle wcrb-flow-droppable" type="button" data-bs-toggle="collapse" data-bs-target="#wcrbFlowCancelled"
					data-stage="cancelled"
					data-statuses="<?php echo esc_attr( wp_json_encode( $this->status_names( $cancel_statuses ) ) ); ?>"
					data-default-status="<?php echo esc_attr( wcrb_stage_default_status( 'cancelled' ) ); ?>">
					<i class="bi bi-x-circle text-danger me-2"></i>
					<?php echo esc_html( wcrb_repair_flow_stages()['cancelled']['label'] ); ?>
					<span class="badge bg-secondary ms-2" data-flow-count><?php echo (int) $cancel_result['total']; ?></span>
					<i class="bi bi-chevron-down ms-2"></i>
				</button>
				<div class="collapse" id="wcrbFlowCancelled">
					<div class="wcrb-flow-lane-body" data-stage="cancelled">
						<?php
						if ( ! empty( $cancel_result['jobs'] ) ) {
							foreach ( $cancel_result['jobs'] as $job ) {
								$this->render_card( $job, $cancel_statuses, 'cancelled' );
							}
						} else {
							echo '<div class="wcrb-flow-empty">' . esc_html__( 'No cancelled jobs.', 'computer-repair-shop' ) . '</div>';
						}
						?>
					</div>
				</div>
			</div>
			<?php
		}

		/**
		 * Load the jobs-table rows and users that every card on the board needs,
		 * in two queries instead of one per card.
		 *
		 * @param array $job_ids Job post IDs currently on the board.
		 * @return void
		 */
		private function prime_card_caches( $job_ids ) {
			global $wpdb;

			$job_ids = array_values( array_filter( array_map( 'intval', (array) $job_ids ) ) );
			if ( empty( $job_ids ) ) {
				return;
			}

			// One query for every card's jobs-table row.
			if ( class_exists( 'WCRB_JOBS_MANAGER' ) ) {
				$jobs_manager = WCRB_JOBS_MANAGER::getInstance();
				if ( method_exists( $jobs_manager, 'preload_by_post_ids' ) ) {
					$jobs_manager->preload_by_post_ids( $job_ids );
				}
			}

			// Customer IDs + assigned technicians, then load those users at once.
			$user_ids = array();
			foreach ( $job_ids as $post_id ) {
				$customer = (int) get_post_meta( $post_id, '_customer', true );
				if ( $customer ) {
					$user_ids[] = $customer;
				}
				foreach ( (array) get_post_meta( $post_id, '_technician', true ) as $tech ) {
					if ( is_numeric( $tech ) && (int) $tech > 0 ) {
						$user_ids[] = (int) $tech;
					}
				}
			}

			$user_ids = array_values( array_unique( $user_ids ) );
			if ( ! empty( $user_ids ) ) {
				cache_users( $user_ids );
				update_meta_cache( 'user', $user_ids );
			}
		}

		/**
		 * Job IDs whose `_wc_order_status` exists but is not a recognised slug.
		 *
		 * The per-stage queries filed these under "To Do". Kept out of the main
		 * query because a `NOT IN` on wp_postmeta scans the whole meta table.
		 *
		 * @param array $known_slugs Recognised status slugs.
		 * @return int[]
		 */
		private function get_unknown_status_job_ids( $known_slugs ) {
			global $wpdb;

			static $cache = array();
			$key = md5( implode( ',', $known_slugs ) );

			if ( isset( $cache[ $key ] ) ) {
				return $cache[ $key ];
			}

			$ids = array();
			if ( ! empty( $known_slugs ) ) {
				$placeholders = implode( ',', array_fill( 0, count( $known_slugs ), '%s' ) );
				$ids = $wpdb->get_col( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
					"SELECT DISTINCT p.ID
					 FROM {$wpdb->posts} p
					 INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_wc_order_status'
					 WHERE p.post_type = 'rep_jobs'
					   AND p.post_status IN ('publish','draft')
					   AND m.meta_value NOT IN ({$placeholders})",
					$known_slugs
				) );
			}

			$cache[ $key ] = array_map( 'intval', (array) $ids );

			return $cache[ $key ];
		}

		/**
		 * Render a single board column.
		 *
		 * @param string $stage_key Stage key.
		 * @param string $label     Column label.
		 * @param array  $statuses  Active statuses.
		 * @param array  $jobs      Job posts.
		 * @param int    $total     Jobs shown.
		 * @param int    $found     Total jobs in the stage (may exceed the shown cap).
		 * @return void
		 */
		private function render_column( $stage_key, $label, $statuses, $jobs, $total, $found = 0 ) {
			?>
			<div class="wcrb-flow-column" data-stage="<?php echo esc_attr( $stage_key ); ?>">
				<div class="wcrb-flow-column-head wcrb-flow-droppable"
					data-stage="<?php echo esc_attr( $stage_key ); ?>"
					data-statuses="<?php echo esc_attr( wp_json_encode( $this->status_names( $statuses ) ) ); ?>"
					data-default-status="<?php echo esc_attr( wcrb_stage_default_status( $stage_key ) ); ?>">
					<span class="wcrb-flow-column-title"><?php echo esc_html( $label ); ?></span>
					<span class="badge bg-secondary" data-flow-count><?php echo (int) $total; ?></span>
				</div>
				<div class="wcrb-flow-column-body">
					<?php
					if ( ! empty( $jobs ) ) {
						$i = 0;
						foreach ( $jobs as $job ) {
							$hidden = ( $i >= self::CARDS_VISIBLE ) ? ' is-hidden' : '';
							$this->render_card( $job, $statuses, $stage_key, $hidden );
							$i++;
						}
						if ( $i > self::CARDS_VISIBLE ) {
							$more = $i - self::CARDS_VISIBLE;
							echo '<button type="button" class="wcrb-flow-more btn btn-sm btn-outline-secondary w-100 mt-2">'
								. sprintf( /* translators: %d: number of additional items to show */ esc_html__( 'Show %d more', 'computer-repair-shop' ), (int) $more )
								. '</button>';
						}
						if ( $found > count( $jobs ) ) {
							echo '<div class="wcrb-flow-hint text-muted small mt-2">'
								. sprintf(
									/* translators: 1: jobs shown, 2: total jobs. */
									esc_html__( 'Showing %1$d of %2$d — refine the filters to narrow it down.', 'computer-repair-shop' ),
									count( $jobs ),
									(int) $found
								)
								. '</div>';
						}
					} else {
						echo '<div class="wcrb-flow-empty">' . esc_html__( 'Nothing here yet.', 'computer-repair-shop' ) . '</div>';
					}
					?>
				</div>
			</div>
			<?php
		}

		/**
		 * Render a single job card.
		 *
		 * @param WP_Post $job       Job post.
		 * @param array   $statuses  Statuses available in the column.
		 * @param string  $stage_key Stage key.
		 * @param string  $extra_cls Extra CSS class.
		 * @return void
		 */
		private function render_card( $job, $statuses, $stage_key, $extra_cls = '' ) {
			$job_id     = $job->ID;
			$status     = get_post_meta( $job_id, '_wc_order_status', true );
			// Prefer the live label for the current slug (stored labels can be stale).
			$status_lbl = function_exists( 'wc_return_status_name' ) ? (string) wc_return_status_name( $status ) : '';
			if ( '' === $status_lbl ) {
				$status_lbl = (string) get_post_meta( $job_id, '_wc_order_status_label', true );
			}

			$customer_id = get_post_meta( $job_id, '_customer', true );
			$customer    = $customer_id ? get_userdata( $customer_id ) : false;
			$customer_nm = $customer ? trim( $customer->first_name . ' ' . $customer->last_name ) : '';
			$customer_nm = ( '' !== $customer_nm ) ? $customer_nm : ( $customer ? $customer->display_name : __( 'Walk-in', 'computer-repair-shop' ) );

			$priority    = get_post_meta( $job_id, '_wc_job_priority', true );
			$priorities  = function_exists( 'wcrb_job_priorities' ) ? wcrb_job_priorities( 'array' ) : array();
			$prio_styles = function_exists( 'wcrb_return_priority_styles' ) ? wcrb_return_priority_styles( 'array' ) : array();
			$prio_label  = isset( $priorities[ $priority ] ) ? $priorities[ $priority ] : '';
			$prio_color  = isset( $prio_styles[ $priority ]['color'] ) ? $prio_styles[ $priority ]['color'] : 'secondary';
			$prio_icon   = isset( $prio_styles[ $priority ]['icon'] ) ? $prio_styles[ $priority ]['icon'] : '';

			$delivery_date = get_post_meta( $job_id, '_delivery_date', true );

			$device_name = $this->first_device_label( $job_id );

			$technician = '';
			if ( class_exists( 'WCRB_TIME_MANAGEMENT' ) ) {
				$technician = WCRB_TIME_MANAGEMENT::getInstance()->return_technician_names( $job_id );
			}

			// Order # (formatted job number from the jobs table). Read-only lookup
			// so we never auto-create a job row while rendering the board.
			$order_number = $job_id;
			if ( class_exists( 'WCRB_JOBS_MANAGER' ) ) {
				$jobs_manager = WCRB_JOBS_MANAGER::getInstance();
				if ( $jobs_manager && method_exists( $jobs_manager, 'get_job_by_post_id' ) && method_exists( $jobs_manager, 'get_formatted_job_number' ) ) {
					$job_row = $jobs_manager->get_job_by_post_id( $job_id );
					if ( $job_row && ! empty( $job_row->job_id ) ) {
						$order_number = ( defined( 'WCRB_OLD_JOB_NUMBERS' ) ) ? $job_id : $jobs_manager->get_formatted_job_number( $job_row->job_id );
					}
				}
			}

			$case_title = (string) get_the_title( $job_id );

			$edit_url = add_query_arg( array( 'screen' => 'edit-job', 'job_id' => $job_id ), get_permalink() );
			?>
			<div class="wcrb-flow-card<?php echo esc_attr( $extra_cls ); ?>"
				draggable="true"
				data-job-id="<?php echo esc_attr( $job_id ); ?>"
				data-status="<?php echo esc_attr( $status ); ?>"
				data-stage="<?php echo esc_attr( $stage_key ); ?>">

				<div class="wcrb-flow-card-top">
					<a class="wcrb-flow-card-id" href="<?php echo esc_url( $edit_url ); ?>" title="<?php echo esc_attr__( 'Open job', 'computer-repair-shop' ); ?>">
						<span class="wcrb-flow-order-label"><?php esc_html_e( 'Order', 'computer-repair-shop' ); ?></span>
						<span class="wcrb-flow-order">#<?php echo esc_html( $order_number ); ?></span>
					</a>
					<?php if ( $prio_label ) : ?>
						<span class="wcrb-flow-priority badge bg-<?php echo esc_attr( $prio_color ); ?>" title="<?php echo esc_attr__( 'Priority', 'computer-repair-shop' ); ?>">
							<?php if ( $prio_icon ) : ?><i class="bi <?php echo esc_attr( $prio_icon ); ?> me-1"></i><?php endif; ?><?php echo esc_html( $prio_label ); ?>
						</span>
					<?php endif; ?>
				</div>

				<?php if ( '' !== $case_title && (string) $order_number !== $case_title ) : ?>
					<div class="wcrb-flow-card-case"><i class="bi bi-hash me-1"></i><?php echo esc_html( $case_title ); ?></div>
				<?php endif; ?>

				<div class="wcrb-flow-card-customer"><i class="bi bi-person me-1"></i><?php echo esc_html( $customer_nm ); ?></div>

				<?php if ( $device_name ) : ?>
					<div class="wcrb-flow-card-device"><i class="bi bi-laptop me-1"></i><?php echo esc_html( $device_name ); ?></div>
				<?php endif; ?>

				<?php if ( $delivery_date ) : ?>
					<div class="wcrb-flow-card-meta"><i class="bi bi-truck me-1" title="<?php echo esc_attr__( 'Delivery date', 'computer-repair-shop' ); ?>"></i><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $delivery_date ) ) ); ?></div>
				<?php endif; ?>

				<?php if ( $technician ) : ?>
					<div class="wcrb-flow-card-meta"><i class="bi bi-person-badge me-1"></i><?php echo esc_html( $technician ); ?></div>
				<?php endif; ?>

				<div class="wcrb-flow-card-bottom">
					<span class="wcrb-flow-card-status badge bg-light text-dark"><?php echo esc_html( $status_lbl ); ?></span>
					<div class="dropdown">
						<button class="btn btn-sm btn-link text-decoration-none p-0" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="<?php echo esc_attr__( 'Move to…', 'computer-repair-shop' ); ?>">
							<i class="bi bi-arrow-left-right"></i>
						</button>
						<ul class="dropdown-menu dropdown-menu-end wcrb-flow-move-menu">
							<?php
							foreach ( wcrb_repair_flow_stages() as $skey => $sdef ) {
								?>
								<li><h6 class="dropdown-header"><?php echo esc_html( $sdef['label'] ); ?></h6></li>
								<?php
								foreach ( wcrb_stage_statuses( $skey ) as $st ) {
									$is_current = ( $st['slug'] === $status );
									?>
									<li>
										<a class="dropdown-item wcrb-flow-move" href="#"
											data-job-id="<?php echo esc_attr( $job_id ); ?>"
											data-stage="<?php echo esc_attr( $skey ); ?>"
											data-status="<?php echo esc_attr( $st['slug'] ); ?>">
											<?php echo esc_html( $st['label'] ); ?>
											<?php if ( $is_current ) : ?><i class="bi bi-check2 ms-1 text-primary"></i><?php endif; ?>
										</a>
									</li>
								<?php } ?>
								<?php
							}
							?>
						</ul>
					</div>
				</div>
			</div>
			<?php
		}

		/**
		 * Chooser modal (used when a column has several statuses).
		 *
		 * @return void
		 */
		private function render_modal() {
			?>
			<div class="modal fade" id="wcrbFlowStatusModal" tabindex="-1" aria-hidden="true">
				<div class="modal-dialog modal-dialog-centered">
					<div class="modal-content">
						<div class="modal-header">
							<h5 class="modal-title"><?php echo esc_html__( 'Choose a status', 'computer-repair-shop' ); ?></h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php echo esc_attr__( 'Close', 'computer-repair-shop' ); ?>"></button>
						</div>
						<div class="modal-body">
							<p class="text-muted" id="wcrbFlowModalHint"></p>
							<select class="form-select" id="wcrbFlowStatusSelect"></select>
						</div>
						<div class="modal-footer">
							<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php echo esc_html__( 'Cancel', 'computer-repair-shop' ); ?></button>
							<button type="button" class="btn btn-primary" id="wcrbFlowStatusConfirm"><?php echo esc_html__( 'Move', 'computer-repair-shop' ); ?></button>
						</div>
					</div>
				</div>
			</div>
			<?php
		}

		/**
		 * Read the board filters from the query string.
		 *
		 * @return array
		 */
		private function get_filters() {
			$filters = array(
				's'          => isset( $_GET['wb_s'] ) ? sanitize_text_field( wp_unslash( $_GET['wb_s'] ) ) : '',
				'technician' => 0,
				'priority'   => isset( $_GET['wb_priority'] ) ? sanitize_text_field( wp_unslash( $_GET['wb_priority'] ) ) : '',
				'device'     => isset( $_GET['wb_device'] ) ? sanitize_text_field( wp_unslash( $_GET['wb_device'] ) ) : '',
				'store'      => isset( $_GET['wb_store'] ) ? sanitize_text_field( wp_unslash( $_GET['wb_store'] ) ) : '',
			);

			// "All" sentinels mean "no filter".
			if ( in_array( $filters['device'], array( 'All', 'all', '0' ), true ) ) {
				$filters['device'] = '';
			}
			if ( in_array( $filters['store'], array( 'All', 'all', '0' ), true ) ) {
				$filters['store'] = '';
			}

			if ( $this->user_is_manager() ) {
				$filters['technician'] = isset( $_GET['wb_technician'] ) ? absint( $_GET['wb_technician'] ) : 0;
			} else {
				// Technicians only ever see the jobs assigned to them.
				$filters['technician'] = get_current_user_id();
			}

			return $filters;
		}

		/**
		 * Build the status slug => label list used by the drag chooser.
		 *
		 * @param array $statuses Stage statuses.
		 * @return array<string,string>
		 */
		private function status_names( $statuses ) {
			$out = array();
			foreach ( (array) $statuses as $status ) {
				$out[ $status['slug'] ] = $status['label'];
			}
			return $out;
		}

		/**
		 * Fetch the jobs for a stage.
		 *
		 * @param string $stage Stage key.
		 * @return array{jobs:array,total:int}
		 */
		private function get_stage_jobs( $stage ) {
			$statuses = wcrb_stage_statuses( $stage );
			$slugs    = array();
			foreach ( $statuses as $status ) {
				$slugs[] = $status['slug'];
			}

			if ( empty( $slugs ) ) {
				return array( 'jobs' => array(), 'total' => 0, 'found' => 0 );
			}

			$filters = $this->get_filters();

			$status_clause = array(
				'key'     => '_wc_order_status',
				'value'   => $slugs,
				'compare' => 'IN',
			);

			// Keep jobs with an unknown/empty status in "To Do" so brand-new
			// drafts (which have no status yet) never disappear from the board.
			if ( 'todo' === $stage ) {
				$known = array_keys( wcrb_status_stage_map() );

				$meta_query = array(
					array(
						'relation' => 'OR',
						$status_clause,
						array(
							'key'     => '_wc_order_status',
							'value'   => $known,
							'compare' => 'NOT IN',
						),
						array(
							'key'     => '_wc_order_status',
							'compare' => 'NOT EXISTS',
						),
					),
				);
			} else {
				$meta_query = array( $status_clause );
			}

			if ( ! empty( $filters['technician'] ) ) {
				$meta_query[] = array(
					'key'     => '_technician',
					'value'   => '"' . (int) $filters['technician'] . '"',
					'compare' => 'LIKE',
				);
			}

			if ( ! empty( $filters['priority'] ) ) {
				$meta_query[] = array(
					'key'   => '_wc_job_priority',
					'value' => $filters['priority'],
				);
			}

			if ( ! empty( $filters['device'] ) ) {
				// _wc_device_data is a serialized array of devices; match the
				// device_post_id entry the same way the Jobs screen does.
				$device_id    = $filters['device'];
				$meta_query[] = array(
					'key'     => '_wc_device_data',
					'value'   => '"device_post_id";s:' . strlen( $device_id ) . ':"' . $device_id . '"',
					'compare' => 'LIKE',
				);
			}

			if ( ! empty( $filters['store'] ) ) {
				$meta_query[] = array(
					'key'   => '_store_id',
					'value' => $filters['store'],
				);
			}

			$args = array(
				'post_type'      => 'rep_jobs',
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => self::CARDS_LIMIT,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'meta_query'     => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			);

			if ( '' !== $filters['s'] ) {
				$args['s'] = $filters['s'];
			}

			$query = new WP_Query( $args );
			$posts = $query->posts;

			return $this->finalize_stage_jobs( $stage, $posts, isset( $query->found_posts ) ? (int) $query->found_posts : 0 );
		}

		/**
		 * Fetch every stage in a single query and split the results in PHP.
		 *
		 * Used by the board so opening Repair Flow costs one job query instead of
		 * one per column (five), each with its own SQL_CALC_FOUND_ROWS scan.
		 *
		 * @return array<string,array{jobs:array,total:int,found:int}>
		 */
		private function get_all_stage_jobs() {
			$stages = array_keys( wcrb_repair_flow_board_stages() );
			$stages[] = 'cancelled';

			// Map every status slug back to the stage it belongs to.
			$slug_stage = array();
			foreach ( $stages as $stage ) {
				foreach ( wcrb_stage_statuses( $stage ) as $status ) {
					$slug_stage[ $status['slug'] ] = $stage;
				}
			}

			$buckets = array();
			foreach ( $stages as $stage ) {
				$buckets[ $stage ] = array( 'jobs' => array(), 'found' => 0 );
			}

			if ( empty( $slug_stage ) ) {
				return array();
			}

			$filters = $this->get_filters();

			// Mirror what the per-stage queries would have matched, so no column
			// changes meaning:
			//   * every known stage status (so nothing is dropped from a column)
			//   * rows with NO _wc_order_status meta row
			//   * rows whose status is unknown (e.g. an empty string) -> "To Do"
			//
			// A plain `IN (stage slugs)` would silently lose the last two groups,
			// and 26 jobs on this site have an empty-string status.
			$known_slugs = array_keys( wcrb_status_stage_map() );
			$all_slugs   = array_values( array_unique( array_merge( array_keys( $slug_stage ), $known_slugs ) ) );

			// Two cheap branches here. The third case (a status row that exists but
			// is not a recognised slug) needs a `NOT IN` that scans all of
			// wp_postmeta, so it is resolved separately below and only for the
			// handful of posts the branches above did not already cover.
			$meta_query = array(
				array(
					'relation' => 'OR',
					array(
						'key'     => '_wc_order_status',
						'value'   => $all_slugs,
						'compare' => 'IN',
					),
					// No status row at all (brand-new drafts).
					array(
						'key'     => '_wc_order_status',
						'compare' => 'NOT EXISTS',
					),
				),
			);

			if ( ! empty( $filters['technician'] ) ) {
				$meta_query[] = array(
					'key'     => '_technician',
					'value'   => '"' . (int) $filters['technician'] . '"',
					'compare' => 'LIKE',
				);
			}
			if ( ! empty( $filters['priority'] ) ) {
				$meta_query[] = array(
					'key'   => '_wc_job_priority',
					'value' => $filters['priority'],
				);
			}
			if ( ! empty( $filters['device'] ) ) {
				$device_id    = $filters['device'];
				$meta_query[] = array(
					'key'     => '_wc_device_data',
					'value'   => '"device_post_id";s:' . strlen( $device_id ) . ':"' . $device_id . '"',
					'compare' => 'LIKE',
				);
			}
			if ( ! empty( $filters['store'] ) ) {
				$meta_query[] = array(
					'key'   => '_store_id',
					'value' => $filters['store'],
				);
			}

			// No LIMIT (a shared window would let one busy column starve the others),
			// but IDs only: fetching every row as a full post object made WordPress
			// prime post + term caches for the whole board.
			$args = array(
				'post_type'              => 'rep_jobs',
				'post_status'            => array( 'publish', 'draft' ),
				'posts_per_page'         => -1,
				'orderby'                => 'date',
				'order'                  => 'DESC',
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'meta_query'             => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			);

			if ( '' !== $filters['s'] ) {
				$args['s'] = $filters['s'];
			}

			$query = new WP_Query( $args );

			$ids = array_map( 'intval', (array) $query->posts );

			// One query for the posts + one for their meta, for the whole board.
			if ( ! empty( $ids ) ) {
				_prime_post_caches( $ids, false, false );
				update_meta_cache( 'post', $ids );
			}

			// Jobs whose status exists but is unrecognised also belong in "To Do".
			foreach ( $this->get_unknown_status_job_ids( $known_slugs ) as $extra_id ) {
				if ( ! in_array( $extra_id, $ids, true ) ) {
					$ids[] = $extra_id;
				}
			}

			foreach ( $ids as $post_id ) {
				$slug = (string) get_post_meta( $post_id, '_wc_order_status', true );

				if ( isset( $slug_stage[ $slug ] ) ) {
					// Recognised status: its own column.
					$stage = $slug_stage[ $slug ];
				} elseif ( '' === $slug || ! in_array( $slug, $known_slugs, true ) ) {
					// No status row or an unknown slug: per-stage queries filed these
					// under "To Do", so keep them there instead of dropping them.
					$stage = 'todo';
				} else {
					continue;
				}

				$buckets[ $stage ]['found']++;
				if ( count( $buckets[ $stage ]['jobs'] ) < self::CARDS_LIMIT ) {
					$buckets[ $stage ]['jobs'][] = $post_id;
				}
			}

			$results = array();
			foreach ( $buckets as $stage => $bucket ) {
				$results[ $stage ] = $this->finalize_stage_jobs( $stage, $bucket['jobs'], $bucket['found'] );
			}

			return $results;
		}

		/**
		 * Prune, sort and total the posts collected for one stage.
		 *
		 * @param string $stage Stage key.
		 * @param array  $posts Posts for this stage.
		 * @param int    $found Total matches reported by the query.
		 * @return array{jobs:array,total:int,found:int}
		 */
		private function finalize_stage_jobs( $stage, $posts, $found ) {
			if ( 'done' === $stage ) {
				$posts = $this->prune_done( $posts );
			}

			$posts = $this->sort_jobs( $posts );

			$total = count( $posts );
			if ( 'done' !== $stage ) {
				$found = max( $total, (int) $found );
			}

			// Renderers expect post objects. Resolving IDs one at a time costs a
			// query each, so prime the post cache for the whole stage in one go.
			$ids = array();
			foreach ( $posts as $post_or_id ) {
				if ( ! is_object( $post_or_id ) ) {
					$ids[] = (int) $post_or_id;
				}
			}
			if ( ! empty( $ids ) ) {
				_prime_post_caches( $ids, false, false );
			}

			$objects = array();
			foreach ( $posts as $post_or_id ) {
				$objects[] = is_object( $post_or_id ) ? $post_or_id : get_post( $post_or_id );
			}

			return array( 'jobs' => $objects, 'total' => $total, 'found' => $found );
		}

		/**
		 * Drop completed jobs older than the configured window from Done.
		 *
		 * @param array $posts Job posts.
		 * @return array
		 */
		private function prune_done( $posts ) {
			$days = wcrb_repair_flow_done_days();
			if ( $days <= 0 ) {
				return $posts;
			}

			// Site-local day arithmetic: anchor the local date in UTC so only
			// whole calendar days are subtracted (current_time('timestamp')
			// is already offset-shifted and must not be mixed with local strings).
			$cutoff = strtotime( '-' . (int) $days . ' days', strtotime( current_time( 'Y-m-d' ) . ' 00:00:00 UTC' ) );
			$out    = array();

			foreach ( $posts as $post_or_id ) {
				$post_id = is_object( $post_or_id ) ? $post_or_id->ID : (int) $post_or_id;
				$date    = get_post_meta( $post_id, '_delivery_date', true );
				if ( '' === $date ) {
					$date = get_post_field( 'post_modified', $post_id );
				}
				$ts = strtotime( $date );
				if ( false === $ts || $ts >= $cutoff ) {
					$out[] = $post_or_id;
				}
			}

			return $out;
		}

		/**
		 * Sort cards: priority (urgent first), then next service, then newest.
		 *
		 * @param array $posts Job posts.
		 * @return array
		 */
		private function sort_jobs( $posts ) {
			$rank = array( 'urgent' => 0, 'high' => 1, 'medium' => 2, 'low' => 3, '' => 4 );

			// Resolve the sort keys once instead of on every comparison.
			$rows = array();
			foreach ( array_values( $posts ) as $i => $post_or_id ) {
				$post_id = is_object( $post_or_id ) ? $post_or_id->ID : (int) $post_or_id;
				$p       = get_post_meta( $post_id, '_wc_job_priority', true );
				$d       = get_post_meta( $post_id, '_delivery_date', true );

				// Read post_modified from the already-primed cache rather than
				// get_post_field(), which issues a query per job.
				$cached_post = wp_cache_get( $post_id, 'posts' );
				if ( ! $cached_post ) {
					$cached_post = get_post( $post_id );
				}

				$rows[] = array(
					'post'     => $post_or_id,
					'rank'     => isset( $rank[ $p ] ) ? $rank[ $p ] : 4,
					'delivery' => $d ? strtotime( $d ) : PHP_INT_MAX,
					'modified' => $cached_post ? (int) strtotime( $cached_post->post_modified ) : 0,
					'pos'      => $i, // keeps the original order for full ties
				);
			}

			usort( $rows, function ( $a, $b ) {
				if ( $a['rank'] !== $b['rank'] ) {
					return $a['rank'] - $b['rank'];
				}
				if ( $a['delivery'] !== $b['delivery'] ) {
					return ( $a['delivery'] < $b['delivery'] ) ? -1 : 1;
				}
				if ( $a['modified'] !== $b['modified'] ) {
					return $b['modified'] - $a['modified'];
				}
				return $a['pos'] - $b['pos'];
			} );

			$posts = array();
			foreach ( $rows as $row ) {
				$posts[] = $row['post'];
			}

			return $posts;
		}

		/**
		 * Label of the first device on a job.
		 *
		 * @param int $job_id Job id.
		 * @return string
		 */
		private function first_device_label( $job_id ) {
			$devices = get_post_meta( $job_id, '_wc_device_data', true );
			if ( empty( $devices ) || ! is_array( $devices ) ) {
				return '';
			}

			foreach ( $devices as $device ) {
				$device_post_id = isset( $device['device_post_id'] ) ? $device['device_post_id'] : 0;
				if ( $device_post_id ) {
					return function_exists( 'return_device_label' ) ? return_device_label( $device_post_id ) : get_the_title( $device_post_id );
				}
			}

			return '';
		}
	}

endif;
