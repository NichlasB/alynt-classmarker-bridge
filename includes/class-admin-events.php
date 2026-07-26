<?php
/**
 * Redacted bridge event administration.
 *
 * @package AlyntClassMarkerBridge
 * @since   0.1.0
 */
declare( strict_types=1 );

namespace Alynt\ClassMarkerBridge;

defined( 'ABSPATH' ) || exit;

/**
 * Redacted bridge event administration.
 *
 * @since 0.1.0
 * @package AlyntClassMarkerBridge
 */
class Alynt_ClassMarker_Bridge_Admin_Events {
	/**
	 * Register the event-status page and manual retry action.
	 *
	 * @since 0.1.0
	 * @return void No return value.
	 */
	public function register(): void {
		add_submenu_page( 'options-general.php', __( 'ClassMarker Bridge Events', 'alynt-classmarker-bridge' ), __( 'ClassMarker Bridge Events', 'alynt-classmarker-bridge' ), 'manage_options', 'alynt-classmarker-bridge-events', array( $this, 'render_page' ) );
		add_action( 'admin_post_acmb_retry_stage', array( $this, 'retry_stage' ) );
		add_action( 'admin_post_acmb_export_health', array( $this, 'export_health' ) );
	}

	/**
	 * Render a bounded redacted event list.
	 *
	 * @since 0.1.0
	 * @return void No return value.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$repository  = new Alynt_ClassMarker_Bridge_Event_Query_Repository();
		$page        = max( 1, absint( $_GET['paged'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filtering.
		$status      = isset( $_GET['status'] ) ? sanitize_key( (string) $_GET['status'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filtering.
		$search      = isset( $_GET['event_search'] ) ? sanitize_text_field( (string) $_GET['event_search'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filtering.
		$per_page    = 25;
		$events      = $repository->list_events( $page, $per_page, $status, $search );
		$total       = $repository->count_events( $status, $search );
		$total_pages = max( 1, (int) ceil( $total / $per_page ) );
		$health      = new Alynt_ClassMarker_Bridge_Health_Report();
		$report      = $health->is_enabled() ? $health->snapshot() : null;
		$counts      = is_array( $report ) ? $report['aggregate_event_health']['status_counts'] : ( new Alynt_ClassMarker_Bridge_Event_Health_Repository() )->status_counts();
		?>
		<div class="wrap"><h1><?php esc_html_e( 'ClassMarker Bridge Events', 'alynt-classmarker-bridge' ); ?></h1>
		<?php $this->render_retry_notice(); ?>
		<hr class="wp-header-end">
		<?php $this->render_health_panel( $health, $report ); ?>
		<p><?php /* translators: %s: JSON-encoded redacted event-status counts. */ echo esc_html( sprintf( __( 'Event states: %s', 'alynt-classmarker-bridge' ), wp_json_encode( $counts ) ) ); ?></p>
		<form method="get">
			<input type="hidden" name="page" value="alynt-classmarker-bridge-events" />
			<label for="acmb-event-status"><?php esc_html_e( 'Overall status', 'alynt-classmarker-bridge' ); ?></label>
			<select id="acmb-event-status" name="status">
				<option value=""><?php esc_html_e( 'All statuses', 'alynt-classmarker-bridge' ); ?></option>
				<?php foreach ( $repository->overall_statuses() as $option ) : ?>
					<option value="<?php echo esc_attr( $option ); ?>" <?php selected( $status, $option ); ?>><?php echo esc_html( $option ); ?></option>
				<?php endforeach; ?>
			</select>
			<label class="screen-reader-text" for="acmb-event-search"><?php esc_html_e( 'Search event identifier', 'alynt-classmarker-bridge' ); ?></label>
			<input id="acmb-event-search" name="event_search" type="search" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Event identifier', 'alynt-classmarker-bridge' ); ?>" />
			<?php submit_button( __( 'Filter', 'alynt-classmarker-bridge' ), 'secondary', 'filter_action', false ); ?>
		</form>
		<table class="widefat striped">
			<caption class="screen-reader-text"><?php esc_html_e( 'Redacted ClassMarker bridge events', 'alynt-classmarker-bridge' ); ?></caption>
			<thead><tr><th scope="col"><?php esc_html_e( 'Event', 'alynt-classmarker-bridge' ); ?></th><th scope="col"><?php esc_html_e( 'Overall status', 'alynt-classmarker-bridge' ); ?></th><th scope="col"><?php esc_html_e( 'Stages', 'alynt-classmarker-bridge' ); ?></th><th scope="col"><?php esc_html_e( 'Received', 'alynt-classmarker-bridge' ); ?></th><th scope="col"><?php esc_html_e( 'Last error', 'alynt-classmarker-bridge' ); ?></th><th scope="col"><?php esc_html_e( 'Last manual retry', 'alynt-classmarker-bridge' ); ?></th><th scope="col"><?php esc_html_e( 'Recovery', 'alynt-classmarker-bridge' ); ?></th></tr></thead><tbody>
		<?php foreach ( $events as $event ) : ?>
			<tr><td><code><?php echo esc_html( (string) $event['external_event_key'] ); ?></code></td><td><?php echo esc_html( $this->status_label( (string) $event['overall_status'] ) ); ?></td><td><?php echo esc_html( $this->stage_summary( $event ) ); ?></td><td><?php echo esc_html( (string) $event['created_at'] ); ?></td><td><?php echo esc_html( (string) $event['last_error_code'] ); ?></td><td><?php echo esc_html( $this->manual_retry_audit( $event ) ); ?></td><td><?php $this->retry_controls( $event ); ?></td></tr>
		<?php endforeach; ?>
		<?php
		if ( empty( $events ) ) :
			?>
			<tr><td colspan="7"><?php esc_html_e( 'No bridge events match this view.', 'alynt-classmarker-bridge' ); ?></td></tr><?php endif; ?>
		</tbody></table>
		<?php
		$this->render_pagination( $page, $total_pages, $status, $search );
		?>
		</div>
		<?php
	}

	/** Render feedback from a nonce-protected manual retry request. */
	private function render_retry_notice(): void {
		$outcome = isset( $_GET['acmb_retry'] ) ? sanitize_key( (string) $_GET['acmb_retry'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Displays the result of the preceding nonce-protected action.
		$notice  = $this->retry_notice( $outcome );
		if ( null === $notice ) {
			return;
		}
		?>
		<div class="notice <?php echo esc_attr( $notice['class'] ); ?> is-dismissible"><p><?php echo esc_html( $notice['message'] ); ?></p></div>
		<?php
	}

	/**
	 * Resolve an allowlisted retry outcome to safe user-facing feedback.
	 *
	 * @return array{class:string,message:string}|null
	 */
	private function retry_notice( string $outcome ): ?array {
		$notices = array(
			'queued'            => array(
				'class'   => 'notice-success',
				'message' => __( 'The bridge stage retry was queued.', 'alynt-classmarker-bridge' ),
			),
			'queue_unavailable' => array(
				'class'   => 'notice-error',
				'message' => __( 'The bridge stage retry could not be queued. Confirm that Action Scheduler is available, then try again.', 'alynt-classmarker-bridge' ),
			),
			'invalid'           => array(
				'class'   => 'notice-warning',
				'message' => __( 'That bridge stage is no longer eligible for a manual retry. Refresh the event status before trying again.', 'alynt-classmarker-bridge' ),
			),
		);
		return $notices[ $outcome ] ?? null;
	}

	private function render_pagination( int $page, int $total_pages, string $status, string $search ): void {
		if ( $total_pages <= 1 ) {
			return;
		}
		$base_url = add_query_arg(
			array_filter(
				array(
					'page'         => 'alynt-classmarker-bridge-events',
					'status'       => $status,
					'event_search' => $search,
					'paged'        => '%#%',
				),
				static function ( $value ): bool {
					return '' !== $value;
				}
			),
			admin_url( 'options-general.php' )
		);
		echo '<nav class="tablenav-pages" aria-label="' . esc_attr__( 'Bridge event pages', 'alynt-classmarker-bridge' ) . '">';
		echo wp_kses_post(
			paginate_links(
				array(
					'base'      => $base_url,
					'format'    => '',
					'current'   => min( $page, $total_pages ),
					'total'     => $total_pages,
					'prev_text' => __( 'Previous', 'alynt-classmarker-bridge' ),
					'next_text' => __( 'Next', 'alynt-classmarker-bridge' ),
				)
			)
		);
		echo '</nav>';
	}

	/**
	 * Export the allowlisted aggregate health report as JSON.
	 *
	 * @since 0.1.0
	 * @return void No return value.
	 */
	public function export_health(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to export bridge health.', 'alynt-classmarker-bridge' ), 403 );
		}
		check_admin_referer( 'acmb_export_health' );
		$health = new Alynt_ClassMarker_Bridge_Health_Report();
		if ( ! $health->is_enabled() ) {
			wp_die( esc_html__( 'Aggregate diagnostics are disabled.', 'alynt-classmarker-bridge' ), 403 );
		}
		nocache_headers();
		header( 'Content-Disposition: attachment; filename=alynt-classmarker-bridge-health.json' );
		wp_send_json( $health->snapshot(), 200 );
	}

	/**
	 * Initiate a requested retry only for a currently retryable stage.
	 *
	 * @since 0.1.0
	 * @return void No return value.
	 */
	public function retry_stage(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to retry bridge stages.', 'alynt-classmarker-bridge' ), 403 );
		}
		check_admin_referer( 'acmb_retry_stage' );
		$event_id = absint( $_POST['event_id'] ?? 0 );
		$stage    = sanitize_key( (string) ( $_POST['stage'] ?? '' ) );
		$event    = ( new Alynt_ClassMarker_Bridge_Event_Query_Repository() )->get_retry_state( $event_id );
		if ( ! is_array( $event ) || ! in_array( $stage, array( 'certificate', 'student_email', 'admin_email', 'infinity' ), true ) || 'failed_retryable' !== (string) $event[ $stage . '_status' ] ) {
			wp_safe_redirect( admin_url( 'options-general.php?page=alynt-classmarker-bridge-events&acmb_retry=invalid' ) );
			exit;
		}
		if ( ( new Alynt_ClassMarker_Bridge_Event_Processor() )->enqueue_retry( $event_id, $stage, 1 ) ) {
			( new Alynt_ClassMarker_Bridge_Event_Repository() )->update(
				$event_id,
				array(
					'last_manual_retry_user_id' => get_current_user_id(),
					'last_manual_retry_at'      => current_time( 'mysql', true ),
				)
			);
			wp_safe_redirect( admin_url( 'options-general.php?page=alynt-classmarker-bridge-events&acmb_retry=queued' ) );
		} else {
			wp_safe_redirect( admin_url( 'options-general.php?page=alynt-classmarker-bridge-events&acmb_retry=queue_unavailable' ) );
		}
		exit;
	}

	/** @param array<string, mixed> $event */
	private function manual_retry_audit( array $event ): string {
		$user_id = absint( $event['last_manual_retry_user_id'] ?? 0 );
		$time    = (string) ( $event['last_manual_retry_at'] ?? '' );
		return $user_id > 0 && '' !== $time ? sprintf(
			/* translators: 1: WordPress user ID, 2: UTC retry timestamp. */
			__( 'User #%1$d at %2$s', 'alynt-classmarker-bridge' ),
			$user_id,
			$time
		) : __( 'None', 'alynt-classmarker-bridge' );
	}

	/** @param array<string, mixed> $event */
	private function retry_controls( array $event ): void {
		foreach ( array( 'certificate', 'student_email', 'admin_email', 'infinity' ) as $stage ) {
			if ( 'failed_retryable' !== (string) $event[ $stage . '_status' ] ) {
				continue;
			}
			$stage_label = $this->stage_label( $stage );
			/* translators: 1: translated retryable bridge stage label, 2: redacted event identifier. */
			$aria_label = sprintf( __( 'Retry %1$s for event %2$s', 'alynt-classmarker-bridge' ), $stage_label, (string) $event['external_event_key'] );
			?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="acmb_retry_stage" /><input type="hidden" name="event_id" value="<?php echo esc_attr( (string) $event['id'] ); ?>" /><input type="hidden" name="stage" value="<?php echo esc_attr( $stage ); ?>" /><?php wp_nonce_field( 'acmb_retry_stage' ); ?><button type="submit" class="button-link" aria-label="<?php echo esc_attr( $aria_label ); ?>"><?php /* translators: %s: translated retryable bridge stage label. */ echo esc_html( sprintf( __( 'Retry %s', 'alynt-classmarker-bridge' ), $stage_label ) ); ?></button></form>
			<?php
		}
	}

	private function stage_label( string $stage ): string {
		$labels = array(
			'certificate'   => __( 'certificate', 'alynt-classmarker-bridge' ),
			'student_email' => __( 'student email', 'alynt-classmarker-bridge' ),
			'admin_email'   => __( 'administrator email', 'alynt-classmarker-bridge' ),
			'infinity'      => __( 'Infinity synchronization', 'alynt-classmarker-bridge' ),
		);
		return $labels[ $stage ] ?? $stage;
	}

	/** @param array<string, mixed> $event */
	private function stage_summary( array $event ): string {
		return sprintf(
			/* translators: 1: certificate status, 2: student email status, 3: administrator email status, 4: Infinity synchronization status. */
			__( 'Certificate: %1$s; Student email: %2$s; Administrator email: %3$s; Infinity synchronization: %4$s', 'alynt-classmarker-bridge' ),
			$this->status_label( (string) $event['certificate_status'] ),
			$this->status_label( (string) $event['student_email_status'] ),
			$this->status_label( (string) $event['admin_email_status'] ),
			$this->status_label( (string) $event['infinity_status'] )
		);
	}

	private function status_label( string $status ): string {
		$labels = array(
			'received'            => __( 'Received', 'alynt-classmarker-bridge' ),
			'rejected'            => __( 'Rejected', 'alynt-classmarker-bridge' ),
			'awaiting_grading'    => __( 'Awaiting grading', 'alynt-classmarker-bridge' ),
			'not_qualified'       => __( 'Not qualified', 'alynt-classmarker-bridge' ),
			'queued'              => __( 'Queued', 'alynt-classmarker-bridge' ),
			'processing'          => __( 'Processing', 'alynt-classmarker-bridge' ),
			'partially_completed' => __( 'Partially completed', 'alynt-classmarker-bridge' ),
			'completed'           => __( 'Completed', 'alynt-classmarker-bridge' ),
			'review_required'     => __( 'Review required', 'alynt-classmarker-bridge' ),
			'failed_terminal'     => __( 'Terminal failure', 'alynt-classmarker-bridge' ),
			'not_applicable'      => __( 'Not applicable', 'alynt-classmarker-bridge' ),
			'pending'             => __( 'Pending', 'alynt-classmarker-bridge' ),
			'succeeded'           => __( 'Succeeded', 'alynt-classmarker-bridge' ),
			'failed_retryable'    => __( 'Retryable failure', 'alynt-classmarker-bridge' ),
		);
		return $labels[ $status ] ?? $status;
	}

	/** Render an accessible aggregate-only health summary. */
	private function render_health_panel( Alynt_ClassMarker_Bridge_Health_Report $health, ?array $report ): void {
		?>
		<h2><?php esc_html_e( 'Bridge health', 'alynt-classmarker-bridge' ); ?></h2>
		<?php if ( ! $health->is_enabled() ) : ?>
			<p><?php esc_html_e( 'Aggregate diagnostics are disabled. The operational event ledger and retention remain active.', 'alynt-classmarker-bridge' ); ?> <a href="<?php echo esc_url( admin_url( 'options-general.php?page=alynt-classmarker-bridge' ) ); ?>"><?php esc_html_e( 'Review diagnostics settings', 'alynt-classmarker-bridge' ); ?></a></p>
			<?php
			return;
		endif;
		$report = is_array( $report ) ? $report : $health->snapshot();
		?>
		<p><?php esc_html_e( 'This summary is aggregate-only and excludes event identifiers, personal data, payloads, routes, error messages, and credentials.', 'alynt-classmarker-bridge' ); ?></p>
		<table class="widefat striped" aria-label="<?php esc_attr_e( 'ClassMarker Bridge aggregate health', 'alynt-classmarker-bridge' ); ?>">
			<tbody>
				<tr><th scope="row"><?php esc_html_e( 'Overall severity', 'alynt-classmarker-bridge' ); ?></th><td><?php echo esc_html( (string) $report['overall_severity'] ); ?></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Total retained events', 'alynt-classmarker-bridge' ); ?></th><td><?php echo esc_html( (string) $report['aggregate_event_health']['total_events'] ); ?></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Events with a retryable stage', 'alynt-classmarker-bridge' ); ?></th><td><?php echo esc_html( (string) $report['aggregate_event_health']['retryable_event_count'] ); ?></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Last event (UTC)', 'alynt-classmarker-bridge' ); ?></th><td><?php echo esc_html( (string) ( $report['aggregate_event_health']['last_event_at'] ?? __( 'None', 'alynt-classmarker-bridge' ) ) ); ?></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Next retry (UTC)', 'alynt-classmarker-bridge' ); ?></th><td><?php echo esc_html( (string) ( $report['aggregate_event_health']['next_retry_at'] ?? __( 'None', 'alynt-classmarker-bridge' ) ) ); ?></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'ACG dependency', 'alynt-classmarker-bridge' ); ?></th><td><?php echo esc_html( $report['dependencies']['alynt_certificate_generator']['available'] ? __( 'Available', 'alynt-classmarker-bridge' ) : __( 'Unavailable', 'alynt-classmarker-bridge' ) ); ?></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Action Scheduler', 'alynt-classmarker-bridge' ); ?></th><td><?php echo esc_html( $report['dependencies']['action_scheduler']['available'] ? __( 'Available', 'alynt-classmarker-bridge' ) : __( 'Unavailable', 'alynt-classmarker-bridge' ) ); ?></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Retention schedule', 'alynt-classmarker-bridge' ); ?></th><td><?php echo esc_html( $report['retention_schedule']['scheduled'] ? __( 'Scheduled', 'alynt-classmarker-bridge' ) : __( 'Not scheduled', 'alynt-classmarker-bridge' ) ); ?></td></tr>
			</tbody>
		</table>
		<p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=acmb_export_health' ), 'acmb_export_health' ) ); ?>"><?php esc_html_e( 'Download safe health report', 'alynt-classmarker-bridge' ); ?></a></p>
		<?php
	}
}
