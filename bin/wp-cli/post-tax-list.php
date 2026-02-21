<?php
/**
 * Custom WP-CLI commands for managing WordPress post taxonomies.
 *
 * This file defines a set of WP-CLI commands to report on, migrate, and delete
 * taxonomy terms associated with posts. It's designed to help with content
 * management, data cleanup, and restructuring.
 */

if ( ! class_exists( 'WP_CLI' ) ) {
	return;
}

// Ensure the base class exists for non-VIP environments.
if ( ! class_exists( 'WP_CLI_Command' ) ) {
	class WP_CLI_Command {}
}

WP_CLI::add_command(
	'ec-taxonomy-tools',
	'EC_Taxonomy_Tools_Command',
	array( 'shortdesc' => 'Custom WP-CLI commands for managing WordPress post taxonomies.' )
);

class EC_Taxonomy_Tools_Command extends WP_CLI_Command {

	/**
	 * Get taxonomy term values for each post in the provided post_type.
	 *
	 * ## OPTIONS
	 *
	 * <post_type_name>
	 * : The name of the post type to be queried.
	 *
	 * [--taxonomies=<tax_names>]
	 * : Post taxonomies to be queried. List of comma-separated taxonomy names is accepted.
	 *
	 * [--posts_per_page=<value>]
	 * : Posts to be queried per page. Value should be 1000 or less and be used with [--paged=<value>] parameter for pagination.
	 * ---
	 * default: 100
	 * ---
	 *
	 * [--paged=<value>]
	 * : Page number to be queried. Used for pagination and should be used with [--posts_per_page=<value>].
	 * ---
	 * default: 1
	 * ---
	 *
	 * [--status=<post_status>]
	 * : Post publishing status to be queried. List of comma-separated values is accepted.
	 * ---
	 * default: publish
	 * ---
	 *
	 * [--year=<post_year>]
	 * : Post publishing year to be queried. Only a single value is accepted.
	 *
	 * ## EXAMPLES
	 *
	 *     wp ec-taxonomy-tools report post --taxonomies=category,post_tag --posts_per_page=200 --paged=2 --url=example.com
	 *     wp ec-taxonomy-tools report product --status=publish,draft --year=2023
	 *
	 * @subcommand report
	 */
	public function report( $args, $assoc_args ) {

		// Posts per page value is optional. Defaults to 100
		$posts_per_page = (int) WP_CLI\Utils\get_flag_value( $assoc_args, 'posts_per_page', 100 );
		if ( $posts_per_page > 1000 || $posts_per_page <= 0 ) {
			WP_CLI::error( '--posts_per_page parameter must use a value less than 1000 and greater than 0.' );
		}

		// Paged value is optional. Defaults to 1. Used for pagination
		$paged = (int) WP_CLI\Utils\get_flag_value( $assoc_args, 'paged', 1 );
		if ( $paged <= 0 ) {
			WP_CLI::error( '--paged parameter must use a value greater than 0.' );
		}

		// Post status value is optional and accepts multiple comma-separated values. Defaults to 'publish'
		$post_status_string = WP_CLI\Utils\get_flag_value( $assoc_args, 'status', 'publish' );
		$post_status_array  = ! empty( $post_status_string ) ? explode( ',', $post_status_string ) : array();

		// Post year value is optional. Accepts single value
		$year       = WP_CLI\Utils\get_flag_value( $assoc_args, 'year' );
		$query_year = ! empty( $year );

		// count total posts
		$count = 0;

		WP_CLI::line( 'Getting posts now.' );
		$query_args = array(
			'posts_per_page'   => $posts_per_page,
			'post_type'        => $args[0],
			'post_status'      => $post_status_array,
			'paged'            => $paged,
			'suppress_filters' => false, // Corrected to boolean false.
			'fields'           => 'ids',
		);

		// If a year is provided, include that in our search query
		if ( $query_year ) {
			$query_args['year'] = $year;
		}

		$posts = get_posts( $query_args );

		// Main array to collect all our posts' info
		$items = array();

		// Taxonomies to query (if provided)
		$taxonomies_string = WP_CLI\Utils\get_flag_value( $assoc_args, 'taxonomies' );
		$taxonomies        = ! empty( $taxonomies_string ) ? explode( ',', $taxonomies_string ) : array();

		foreach ( $posts as $post_id ) {

			// Array for a single post's info
			$single_post_info = array();

			// Collect post ID
			if ( $post_id ) {
				$single_post_info['post_id'] = $post_id;
			} else {
				WP_CLI::error( 'No post ID found.' );
			}

			// Collect post taxonomies
			foreach ( $taxonomies as $single_taxonomy ) {
				$terms                                = wp_get_post_terms( $post_id, $single_taxonomy, array( 'fields' => 'names' ) );
				$single_post_info[ $single_taxonomy ] = '';
				if ( $terms && ! is_wp_error( $terms ) ) {
					$single_post_info[ $single_taxonomy ] = implode( ', ', $terms );
				}
			}

			// Collect post status
			$post_status = get_post_status( $post_id );
			if ( $post_status ) {
				$single_post_info['post_status'] = $post_status;
			} else {
				WP_CLI::line( 'No post status found for post ID: ' . $post_id );
			}

			// Collect post year
			$post_year = get_the_date( 'Y', $post_id );
			if ( $post_year ) {
				$single_post_info['post_year'] = $post_year;
			} else {
				WP_CLI::line( 'No post year found for post ID: ' . $post_id );
			}

			// Collect post URL
			$post_url = get_permalink( $post_id );
			if ( $post_url ) {
				$single_post_info['post_url'] = $post_url;
			} else {
				WP_CLI::line( 'No post URL found for post ID: ' . $post_id );
			}

			// Add single post info to our main array
			$items[] = $single_post_info;

			$count ++;
		}

		// Display results
		$fields = array( 'post_id' );
		if ( ! empty( $taxonomies ) ) {
			$fields = array_merge( $fields, $taxonomies );
		}
		array_push( $fields, 'post_status', 'post_year', 'post_url' );
		WP_CLI\Utils\format_items( 'table', $items, $fields );

		// If post count is greater than 100 take a break
		if ( $count > 100 ) {
			// Pause.
			WP_CLI::line( 'Pausing for a breath...' );
			sleep( 3 );
			// For non-VIP environments, wp_cache_flush() can help with memory,
			// but it's not always necessary if the script is well-optimized.
			// wp_cache_flush();
		}

		WP_CLI::line( 'Finished getting posts. Total posts= ' . $count );
	}

	/**
	 * Switch terms from one taxonomy to another and tag posts with the new taxonomy in the provided post_type.
	 *
	 * ## OPTIONS
	 *
	 * <post_type_name>
	 * : The name of the post type to be queried.
	 *
	 * [--old_tax=<tax_name>]
	 * : Post taxonomy to be queried from which to migrate the terms.
	 *
	 * [--new_tax=<tax_name>]
	 * : Post taxonomy to migrate the terms into and which will be used to set the post terms.
	 *
	 * [--status=<post_status>]
	 * : Post publishing status to be queried. List of comma-separated values is accepted.
	 * ---
	 * default: publish
	 * ---
	 *
	 * [--dry-run]
	 * : dry-run option to estimate the number of posts that will have their post_status updated.
	 *
	 * ## EXAMPLES
	 *
	 *     wp ec-taxonomy-tools migrate product --old_tax=old_category --new_tax=new_category --url=example.com
	 *     wp ec-taxonomy-tools migrate post --old_tax=themes --new_tax=solutions --status=publish,draft --dry-run
	 *
	 * @subcommand migrate
	 */
	public function migrate( $args, $assoc_args ) {

		// Old taxonomy from which to migrate the terms
		$old_tax = WP_CLI\Utils\get_flag_value( $assoc_args, 'old_tax' );
		if ( empty( $old_tax ) ) {
			WP_CLI::error( '--old_tax parameter must be set.' );
		}

		// New taxonomy to copy the terms into
		$new_tax = WP_CLI\Utils\get_flag_value( $assoc_args, 'new_tax' );
		if ( empty( $new_tax ) ) {
			WP_CLI::error( '--new_tax parameter must be set.' );
		}

		// Post status value is optional and accepts multiple comma-separated values. Defaults to 'publish'
		$post_status_string = WP_CLI\Utils\get_flag_value( $assoc_args, 'status', 'publish' );
		$post_status_array  = ! empty( $post_status_string ) ? explode( ',', $post_status_string ) : array();

		// If --dry-run is not set, then it will default to true.
		$dry_run = WP_CLI\Utils\get_flag_value( $assoc_args, 'dry-run', true );
		if ( 'false' === $dry_run ) {
			$dry_run = false;
		}

		// Let the user know in what mode the command runs.
		if ( $dry_run ) {
			WP_CLI::line( 'Running in dry-run mode.' );

		} else {
			WP_CLI::line( 'We\'re doing it live!' );
		}

		$post_type = '';
		if ( isset( $args[0] ) ) {
			$post_type = $args[0];
		} else {
			WP_CLI::error( 'post_type name must be provided, such as `post` or `product`.' );
		}

		// set vars
		$posts_per_page = 100; // Fixed pagination size for migration
		$paged          = 1;

		// Main array to collect all our items info
		$items = array();

		if ( $dry_run ) {
			/*
			 * If doing dry-run, get the old_tax terms which could get migrated if they
			 * are assigned to posts.
			 */
			WP_CLI::line( 'Getting terms which would be migrated...' );

			$old_terms = get_terms( array(
				'taxonomy'   => $old_tax,
				'hide_empty' => true,
			) );
			if ( ! empty( $old_terms ) && ! is_wp_error( $old_terms ) ) {
				foreach ( $old_terms as $single_term ) {
					// Add single term info to our main array for the term which would be migrated
					$items[] = array(
						'term_name' => $single_term->name,
						'term_slug' => $single_term->slug,
						'term_id'   => $single_term->term_id,
					);
				}
			} else {
				WP_CLI::line( 'No terms found for the old taxonomy provided.' );
			}

		} else {
			/*
			 * If NOT doing dry-run, query posts with terms assigned for the old_tax provided.
			 * For each post, get the term assigned, and create the same term under the new_tax provided.
			 * If the term already exists, assign the term to the post.
			 */

			// In-script cache to avoid repeated database lookups for the same term.
			$migrated_term_cache = array();

			do {
				WP_CLI::line( "Getting posts now with existing taxonomy (page $paged)..." );
				$query_args = array(
					'posts_per_page'   => $posts_per_page,
					'post_type'        => $post_type,
					'post_status'      => $post_status_array,
					'paged'            => $paged,
					'suppress_filters' => false, // Corrected to boolean false.
					'fields'           => 'ids',
					'tax_query'        => array(
						array(
							'taxonomy' => $old_tax,
							'operator' => 'EXISTS',
						),
					),
				);

				// posts with matching taxonomy terms
				$posts = get_posts( $query_args );

				if ( empty( $posts ) ) {
					break; // No more posts to process
				}

				foreach ( $posts as $post_id ) {
					$old_terms = get_the_terms( $post_id, $old_tax );
					if ( $old_terms && ! is_wp_error( $old_terms ) ) {
						foreach ( $old_terms as $single_term ) {

							$new_term_id = null;

							// Check our in-script cache first.
							if ( isset( $migrated_term_cache[ $single_term->name ] ) ) {
								$new_term_id = $migrated_term_cache[ $single_term->name ];
								WP_CLI::line( "  Term '{$single_term->name}' found in cache for post ID: {$post_id}" );
							} else {
								// If not in cache, check the database.
								$existing_new_term = get_term_by( 'name', $single_term->name, $new_tax );

								if ( false === $existing_new_term ) {
									// create term if it doesn't exist
									WP_CLI::line( "  Creating term '{$single_term->name}' in taxonomy '{$new_tax}' for post ID: {$post_id}" );
									$migrated_term = wp_insert_term( $single_term->name, $new_tax );

									if ( ! is_wp_error( $migrated_term ) ) {
										$new_term_id = $migrated_term['term_id'];
										// Add single term info to our main array only when new term is created
										$items[] = array(
											'term_name' => $single_term->name,
											'term_slug' => $single_term->slug,
											'term_id'   => $new_term_id,
										);
									} else {
										WP_CLI::warning( "  Failed to create term '{$single_term->name}': " . $migrated_term->get_error_message() );
									}
								} else {
									$new_term_id = $existing_new_term->term_id;
									WP_CLI::line( "  Term '{$single_term->name}' already exists in '{$new_tax}' for post ID: {$post_id}" );
								}

								// Save the result to our cache for next time.
								$migrated_term_cache[ $single_term->name ] = $new_term_id;
							}

							// Assign the term to the post in the new taxonomy if we have a valid new term ID.
							if ( ! is_null( $new_term_id ) ) {
								$set_result = wp_set_object_terms( $post_id, (int) $new_term_id, $new_tax, true ); // Append terms
								if ( is_wp_error( $set_result ) ) {
									WP_CLI::warning( "  Failed to set term '{$single_term->name}' to post ID {$post_id}: " . $set_result->get_error_message() );
								} else {
									WP_CLI::line( "  Assigned term '{$single_term->name}' to post ID {$post_id} in '{$new_tax}'." );
								}
							}
						}
					}
				}

				// Pause to prevent overwhelming the server.
				WP_CLI::line( 'Pausing for a breath...' );
				sleep( 2 );
				// wp_cache_flush(); // Consider for very large operations.

				// Increase pagination
				$paged ++;

			} while ( ! empty( $posts ) ); // Continue as long as posts are found.
		}

		if ( $dry_run ) {
			WP_CLI::line( 'Terms that would be migrated for new taxonomy: ' . $new_tax );
		} else {
			WP_CLI::line( 'Terms migrated for new taxonomy: ' . $new_tax );
		}

		// Display results
		$fields = array( 'term_name', 'term_slug', 'term_id' );
		WP_CLI\Utils\format_items( 'table', $items, $fields );

		// Notify user of the result of the script
		if ( $dry_run ) {
			WP_CLI::success( 'Finished getting terms that would be migrated. Total terms= ' . count( $items ) );
		} elseif ( 0 === count( $items ) ) {
			WP_CLI::success( 'No new terms were migrated. Total terms= ' . count( $items ) );
		} else {
			WP_CLI::success( 'Finished migrating terms to the new taxonomy provided. Total terms= ' . count( $items ) );
		}
	}


	/**
	 * Bulk delete terms for the taxonomy provided in batches.
	 *
	 * ## OPTIONS
	 *
	 * [--tax_name=<taxonomy_name>]
	 * : Post taxonomy to be queried from which to delete the terms.
	 *
	 * [--batch_count=<value>]
	 * : Bulk Batch count number to be used as count limit to delete terms in batches and avoid timeouts
	 * ---
	 * default: 200
	 * ---
	 *
	 * [--only-empty]
	 * : only-empty option to only remove terms not assigned to any post
	 *
	 * [--dry-run]
	 * : dry-run option to estimate the number of terms that would be deleted
	 *
	 * ## EXAMPLES
	 *
	 *     wp ec-taxonomy-tools delete --tax_name=old_job_locations --batch_count=100 --url=example.com
	 *     wp ec-taxonomy-tools delete --tax_name=unused_tags --only-empty --dry-run
	 *
	 * @subcommand delete
	 */
	public function delete( $args, $assoc_args ) {

		// Taxonomy name from which to delete existing terms
		$tax_name = WP_CLI\Utils\get_flag_value( $assoc_args, 'tax_name' );
		if ( empty( $tax_name ) ) {
			WP_CLI::error( '--tax_name parameter must be set.' );
		}

		// batch_count value is optional. Defaults to 200.
		$batch_count = (int) WP_CLI\Utils\get_flag_value( $assoc_args, 'batch_count', 200 );
		if ( $batch_count <= 0 ) {
			WP_CLI::error( '--batch_count parameter must use a value greater than 0.' );
		}

		// If --only-empty is set, only remove terms not assigned to any post.
		$delete_only_empty = WP_CLI\Utils\get_flag_value( $assoc_args, 'only-empty', false );

		// If --dry-run is not set, then it will default to true.
		$dry_run = WP_CLI\Utils\get_flag_value( $assoc_args, 'dry-run', true );
		if ( 'false' === $dry_run ) {
			$dry_run = false;
		}

		// Let the user know in what mode the command runs.
		if ( $dry_run ) {
			WP_CLI::line( 'Running in dry-run mode.' );

		} else {
			WP_CLI::line( 'We\'re doing it live!' );
		}

		if ( $dry_run ) {
			WP_CLI::line( 'Checking terms which would be deleted...' );
		} else {
			WP_CLI::line( 'Getting terms to be deleted...' );
		}

		// vars
		$term_counter  = 0;
		$taxonomy_name = $tax_name;

		// Main array to collect all our items info
		$items = array();

		$tax_terms = get_terms( array(
			'taxonomy'   => $taxonomy_name,
			'hide_empty' => false, // We need to see all terms, including empty ones.
		) );

		// proceed if terms are found
		if ( ! empty( $tax_terms ) && ! is_wp_error( $tax_terms ) ) {

			foreach ( $tax_terms as $term ) {

				// Check if we only need to remove empty terms
				$is_empty_term = ( (int) $term->count < 1 );

				if ( $delete_only_empty && ! $is_empty_term ) {
					// If only-empty is true and term is NOT empty, skip it.
					continue;
				}

				// Add term info to our main array for display
				$items[] = array(
					'term_name' => $term->name,
					'term_slug' => $term->slug,
					'term_id'   => $term->term_id,
				);

				/*
				 * If NOT doing dry-run, DELETE TERM
				 */
				if ( ! $dry_run ) {
					WP_CLI::line( "  Deleting term '{$term->name}' (ID: {$term->term_id}) from taxonomy '{$taxonomy_name}'." );
					$delete_result = wp_delete_term( $term->term_id, $taxonomy_name );
					if ( is_wp_error( $delete_result ) ) {
						WP_CLI::warning( "  Failed to delete term '{$term->name}': " . $delete_result->get_error_message() );
					}
				}

				// update counter
				$term_counter++;

				// Check if counter is a multiple of batch_count to take a break and avoid timeout
				if ( $term_counter % $batch_count === 0 ) {
					WP_CLI::line( 'Pausing for a breath...' );
					sleep( 2 );
					// wp_cache_flush(); // Consider for very large operations.
				}
			}
		} else {
			WP_CLI::line( 'No terms found for the taxonomy provided.' );
		}

		if ( $dry_run ) {
			WP_CLI::line( 'Terms that would be deleted for taxonomy: ' . $taxonomy_name );
		} else {
			WP_CLI::line( 'Terms DELETED for taxonomy: ' . $taxonomy_name );
		}

		// Display results
		$fields = array( 'term_name', 'term_slug', 'term_id' );
		WP_CLI\Utils\format_items( 'table', $items, $fields );

		// Notify user of the result of the script
		if ( $dry_run ) {
			WP_CLI::success( 'Finished getting terms that would be deleted. Total terms= ' . count( $items ) );
		} elseif ( 0 === count( $items ) ) {
			WP_CLI::success( 'No terms were deleted. Total terms= ' . count( $items ) );
		} else {
			WP_CLI::success( 'Finished deleting terms for the taxonomy provided. Total terms= ' . count( $items ) );
		}
	}
}
