<?php
/**
 * REST access to Grid Shortcodes for the block editor only.
 *
 * The blocks list the grids through /wp/v2/depg_sc. Visitors must not be able to read that list,
 * so only users who can edit posts get an answer.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( 'WP_REST_Posts_Controller' ) ) {

	class DEPG_REST_Layouts_Controller extends WP_REST_Posts_Controller {

		private function depg_check() {
			if ( ! current_user_can( 'edit_posts' ) ) {
				return new WP_Error(
					'rest_forbidden',
					__( 'Sorry, you are not allowed to list grids.', 'dynamic-post-grid-elementor-addon' ),
					[ 'status' => rest_authorization_required_code() ]
				);
			}
			return true;
		}

		public function get_items_permissions_check( $request ) {
			return $this->depg_check();
		}

		public function get_item_permissions_check( $request ) {
			return $this->depg_check();
		}
	}
}
