<?php
/**
 * Advanced query filter cards for the Shortcode Builder.
 * Included by admin.php inside the Advanced tab panel.
 *
 * @package Dynamic_Post_Grid
 */

if ( ! defined( 'ABSPATH' ) ) exit;
?>

					<div class="depg-card">
						<div class="depg-card-header">
							<div class="depg-card-icon"><span class="dashicons dashicons-randomize"></span></div>
							<div>
								<h3 class="depg-card-title"><?php esc_html_e( 'Taxonomy Query', 'dynamic-post-grid-elementor-addon' ); ?></h3>
								<p class="depg-card-desc"><?php esc_html_e( 'Filter by multiple taxonomies and terms.', 'dynamic-post-grid-elementor-addon' ); ?></p>
							</div>
						</div>

						<div id="depg-tax-query-repeater">
							<?php
							$tax_query_list = $settings['tax_query_list'] ?? [];
							if ( ! is_array( $tax_query_list ) ) {
								$tax_query_list = [];
							}
							$tax_q_index = 0;
							foreach ( $tax_query_list as $tq ) :
							?>
							<div class="depg-meta-clause">
								<div class="depg-field">
									<label><?php esc_html_e( 'Taxonomy', 'dynamic-post-grid-elementor-addon' ); ?></label>
									<select name="depg_sc[tax_query_list][<?php echo esc_attr( $tax_q_index ); ?>][taxonomy]">
										<option value=""><?php esc_html_e( 'Select…', 'dynamic-post-grid-elementor-addon' ); ?></option>
										<?php
										$all_taxonomies = get_taxonomies( [ 'public' => true ], 'objects' );
										$selected_tax = $tq['taxonomy'] ?? '';
										foreach ( $all_taxonomies as $tx ) :
										?>
											<option value="<?php echo esc_attr( $tx->name ); ?>" <?php selected( $selected_tax, $tx->name ); ?>><?php echo esc_html( $tx->labels->singular_name ); ?> (<?php echo esc_html( $tx->name ); ?>)</option>
										<?php endforeach; ?>
									</select>
								</div>
								<div class="depg-field">
									<label><?php esc_html_e( 'Terms (IDs)', 'dynamic-post-grid-elementor-addon' ); ?></label>
									<input type="text" name="depg_sc[tax_query_list][<?php echo esc_attr( $tax_q_index ); ?>][terms]" value="<?php echo esc_attr( $tq['terms'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'e.g. 1, 5, 12', 'dynamic-post-grid-elementor-addon' ); ?>" />
								</div>
								<div class="depg-field">
									<label><?php esc_html_e( 'Field', 'dynamic-post-grid-elementor-addon' ); ?></label>
									<select name="depg_sc[tax_query_list][<?php echo esc_attr( $tax_q_index ); ?>][field]">
										<?php $selected_field = $tq['field'] ?? 'term_id'; ?>
										<option value="term_id" <?php selected( $selected_field, 'term_id' ); ?>><?php esc_html_e( 'Term ID', 'dynamic-post-grid-elementor-addon' ); ?></option>
										<option value="slug" <?php selected( $selected_field, 'slug' ); ?>><?php esc_html_e( 'Slug', 'dynamic-post-grid-elementor-addon' ); ?></option>
										<option value="name" <?php selected( $selected_field, 'name' ); ?>><?php esc_html_e( 'Name', 'dynamic-post-grid-elementor-addon' ); ?></option>
									</select>
								</div>
								<div class="depg-field">
									<label><?php esc_html_e( 'Compare', 'dynamic-post-grid-elementor-addon' ); ?></label>
									<select name="depg_sc[tax_query_list][<?php echo esc_attr( $tax_q_index ); ?>][compare]">
										<?php $selected_tax_cmp = $tq['compare'] ?? 'IN'; ?>
										<option value="IN" <?php selected( $selected_tax_cmp, 'IN' ); ?>>IN</option>
										<option value="NOT IN" <?php selected( $selected_tax_cmp, 'NOT IN' ); ?>>NOT IN</option>
										<option value="AND" <?php selected( $selected_tax_cmp, 'AND' ); ?>>AND</option>
										<option value="EXISTS" <?php selected( $selected_tax_cmp, 'EXISTS' ); ?>>EXISTS</option>
										<option value="NOT EXISTS" <?php selected( $selected_tax_cmp, 'NOT EXISTS' ); ?>>NOT EXISTS</option>
									</select>
								</div>
								<button type="button" class="depg-meta-remove dashicons dashicons-no-alt" title="<?php esc_attr_e( 'Remove', 'dynamic-post-grid-elementor-addon' ); ?>"></button>
							</div>
							<?php $tax_q_index++; endforeach; ?>
						</div>

						<div style="display:flex;gap:12px;align-items:end;margin-top:12px;">
							<button type="button" class="depg-add-meta-btn depg-add-tax-clause">
								<span class="dashicons dashicons-plus-alt2"></span>
								<?php esc_html_e( 'Add Taxonomy Clause', 'dynamic-post-grid-elementor-addon' ); ?>
							</button>
							<div class="depg-field" style="margin-bottom:0;max-width:120px;">
								<label for="depg_sc_tax_relation"><?php esc_html_e( 'Relation', 'dynamic-post-grid-elementor-addon' ); ?></label>
								<select id="depg_sc_tax_relation" name="depg_sc[tax_query_relation]">
									<option value="AND" <?php selected( $settings['tax_query_relation'] ?? 'AND', 'AND' ); ?>><?php esc_html_e( 'AND', 'dynamic-post-grid-elementor-addon' ); ?></option>
									<option value="OR" <?php selected( $settings['tax_query_relation'] ?? 'AND', 'OR' ); ?>><?php esc_html_e( 'OR', 'dynamic-post-grid-elementor-addon' ); ?></option>
								</select>
							</div>
						</div>
					</div>

					<div class="depg-card">
						<div class="depg-card-header">
							<div class="depg-card-icon"><span class="dashicons dashicons-calendar-alt"></span></div>
							<div>
								<h3 class="depg-card-title"><?php esc_html_e( 'Date Query', 'dynamic-post-grid-elementor-addon' ); ?></h3>
								<p class="depg-card-desc"><?php esc_html_e( 'Filter posts by date range or specific date.', 'dynamic-post-grid-elementor-addon' ); ?></p>
							</div>
						</div>
						<div class="depg-field-row">
							<div class="depg-field">
								<label for="depg_sc_date_after"><?php esc_html_e( 'After (date)', 'dynamic-post-grid-elementor-addon' ); ?></label>
								<input type="date" id="depg_sc_date_after" name="depg_sc[date_query][after]" value="<?php echo esc_attr( $settings['date_query']['after'] ?? '' ); ?>" />
								<p class="depg-field-desc"><?php esc_html_e( 'Show posts published after this date.', 'dynamic-post-grid-elementor-addon' ); ?></p>
							</div>
							<div class="depg-field">
								<label for="depg_sc_date_before"><?php esc_html_e( 'Before (date)', 'dynamic-post-grid-elementor-addon' ); ?></label>
								<input type="date" id="depg_sc_date_before" name="depg_sc[date_query][before]" value="<?php echo esc_attr( $settings['date_query']['before'] ?? '' ); ?>" />
								<p class="depg-field-desc"><?php esc_html_e( 'Show posts published before this date.', 'dynamic-post-grid-elementor-addon' ); ?></p>
							</div>
						</div>
						<div class="depg-field-row">
							<div class="depg-field">
								<label for="depg_sc_date_year"><?php esc_html_e( 'Year', 'dynamic-post-grid-elementor-addon' ); ?></label>
								<input type="number" id="depg_sc_date_year" name="depg_sc[date_query][year]" value="<?php echo esc_attr( $settings['date_query']['year'] ?? '' ); ?>" placeholder="e.g. 2026" min="1900" max="2100" />
							</div>
							<div class="depg-field">
								<label for="depg_sc_date_month"><?php esc_html_e( 'Month', 'dynamic-post-grid-elementor-addon' ); ?></label>
								<select id="depg_sc_date_month" name="depg_sc[date_query][month]">
									<option value=""><?php esc_html_e( 'Any', 'dynamic-post-grid-elementor-addon' ); ?></option>
									<?php for ( $m = 1; $m <= 12; $m++ ) : ?>
										<option value="<?php echo esc_attr( $m ); ?>" <?php selected( $settings['date_query']['month'] ?? '', (string) $m ); ?>><?php echo esc_html( wp_date( 'F', mktime( 0, 0, 0, $m, 1 ) ) ); ?></option>
									<?php endfor; ?>
								</select>
							</div>
							<div class="depg-field">
								<label for="depg_sc_date_day"><?php esc_html_e( 'Day', 'dynamic-post-grid-elementor-addon' ); ?></label>
								<input type="number" id="depg_sc_date_day" name="depg_sc[date_query][day]" value="<?php echo esc_attr( $settings['date_query']['day'] ?? '' ); ?>" placeholder="1-31" min="1" max="31" />
							</div>
						</div>
					</div>

					<div class="depg-card">
						<div class="depg-card-header">
							<div class="depg-card-icon"><span class="dashicons dashicons-admin-users"></span></div>
							<div>
								<h3 class="depg-card-title"><?php esc_html_e( 'Author', 'dynamic-post-grid-elementor-addon' ); ?></h3>
								<p class="depg-card-desc"><?php esc_html_e( 'Filter posts by author.', 'dynamic-post-grid-elementor-addon' ); ?></p>
							</div>
						</div>
						<div class="depg-field">
							<label for="depg_sc_author"><?php esc_html_e( 'Author IDs', 'dynamic-post-grid-elementor-addon' ); ?></label>
							<input type="text" id="depg_sc_author" name="depg_sc[author]" value="<?php echo esc_attr( $settings['author'] ?? '' ); ?>" placeholder="e.g. 1, 5" />
							<p class="depg-field-desc"><?php esc_html_e( 'Comma separated user IDs. Leave empty for all authors.', 'dynamic-post-grid-elementor-addon' ); ?></p>
						</div>
					</div>

					<div class="depg-card">
						<div class="depg-card-header">
							<div class="depg-card-icon"><span class="dashicons dashicons-search"></span></div>
							<div>
								<h3 class="depg-card-title"><?php esc_html_e( 'Search', 'dynamic-post-grid-elementor-addon' ); ?></h3>
								<p class="depg-card-desc"><?php esc_html_e( 'Filter posts by keyword search.', 'dynamic-post-grid-elementor-addon' ); ?></p>
							</div>
						</div>
						<div class="depg-field">
							<label for="depg_sc_search"><?php esc_html_e( 'Search Term', 'dynamic-post-grid-elementor-addon' ); ?></label>
							<input type="text" id="depg_sc_search" name="depg_sc[search]" value="<?php echo esc_attr( $settings['search'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Enter keywords…', 'dynamic-post-grid-elementor-addon' ); ?>" />
						</div>
					</div>

					<div class="depg-card">
						<div class="depg-card-header">
							<div class="depg-card-icon"><span class="dashicons dashicons-clipboard"></span></div>
							<div>
								<h3 class="depg-card-title"><?php esc_html_e( 'Include / Exclude', 'dynamic-post-grid-elementor-addon' ); ?></h3>
								<p class="depg-card-desc"><?php esc_html_e( 'Control which posts appear by ID.', 'dynamic-post-grid-elementor-addon' ); ?></p>
							</div>
						</div>
						<div class="depg-field-row">
							<div class="depg-field">
								<label for="depg_sc_include"><?php esc_html_e( 'Include IDs', 'dynamic-post-grid-elementor-addon' ); ?></label>
								<input type="text" id="depg_sc_include" name="depg_sc[include]" value="<?php echo esc_attr( $settings['include'] ?? '' ); ?>" placeholder="e.g. 10, 15, 17" />
								<p class="depg-field-desc"><?php esc_html_e( 'Show only these posts. Overrides other filters.', 'dynamic-post-grid-elementor-addon' ); ?></p>
							</div>
							<div class="depg-field">
								<label for="depg_sc_exclude_adv"><?php esc_html_e( 'Exclude IDs', 'dynamic-post-grid-elementor-addon' ); ?></label>
								<input type="text" id="depg_sc_exclude_adv" name="depg_sc[exclude]" value="<?php echo esc_attr( $settings['exclude'] ?? '' ); ?>" placeholder="e.g. 10, 15, 17" />
								<p class="depg-field-desc"><?php esc_html_e( 'Comma separated post IDs to exclude.', 'dynamic-post-grid-elementor-addon' ); ?></p>
							</div>
						</div>
					</div>

					<div class="depg-card">
						<div class="depg-card-header">
							<div class="depg-card-icon"><span class="dashicons dashicons-admin-post"></span></div>
							<div>
								<h3 class="depg-card-title"><?php esc_html_e( 'Post Status & Password', 'dynamic-post-grid-elementor-addon' ); ?></h3>
								<p class="depg-card-desc"><?php esc_html_e( 'Control post status visibility and password-protected posts.', 'dynamic-post-grid-elementor-addon' ); ?></p>
							</div>
						</div>
						<div class="depg-field-row">
							<div class="depg-field">
								<label for="depg_sc_post_status"><?php esc_html_e( 'Post Status', 'dynamic-post-grid-elementor-addon' ); ?></label>
								<select id="depg_sc_post_status" name="depg_sc[post_status]">
									<?php $selected_status = $settings['post_status'] ?? 'publish'; ?>
									<option value="publish" <?php selected( $selected_status, 'publish' ); ?>><?php esc_html_e( 'Published', 'dynamic-post-grid-elementor-addon' ); ?></option>
									<option value="pending" <?php selected( $selected_status, 'pending' ); ?>><?php esc_html_e( 'Pending', 'dynamic-post-grid-elementor-addon' ); ?></option>
									<option value="draft" <?php selected( $selected_status, 'draft' ); ?>><?php esc_html_e( 'Draft', 'dynamic-post-grid-elementor-addon' ); ?></option>
									<option value="private" <?php selected( $selected_status, 'private' ); ?>><?php esc_html_e( 'Private', 'dynamic-post-grid-elementor-addon' ); ?></option>
								</select>
							</div>
							<div class="depg-field">
								<label class="depg-toggle">
									<input type="checkbox" name="depg_sc[has_password]" value="1" <?php checked( ! empty( $settings['has_password'] ) ); ?> />
									<?php esc_html_e( 'Only password-protected posts', 'dynamic-post-grid-elementor-addon' ); ?>
								</label>
								<p class="depg-field-desc"><?php esc_html_e( 'Check to show only password-protected posts.', 'dynamic-post-grid-elementor-addon' ); ?></p>
							</div>
						</div>
					</div>
