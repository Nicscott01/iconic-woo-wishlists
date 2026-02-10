<?php
/**
 * Iconic_WW_Database class
 *
 * @package iconic-woo-wishlists
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Iconic_WW_Database.
 *
 * @class    Iconic_WW_Database
 * @version  1.0.0
 */
class Iconic_WW_Database {
	/**
	 * Tables.
	 *
	 * @var array
	 */
	private static $tables = array(
		'items' => array(
			'name'    => 'iconic_ww_wishlist_items',
			'version' => '1.0.1',
			'schema'  => 'CREATE TABLE `%%table_name%%` (
				`id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				`wishlist_id` bigint(20) DEFAULT NULL,
				`item_id` bigint(20) DEFAULT NULL,
				`user_id` bigint(20) DEFAULT NULL,
				`date_added` datetime DEFAULT NULL,
				`variation_id` bigint(20) DEFAULT NULL,
				`attributes` longtext,
				PRIMARY KEY (`id`)
			);',
		),
	);

	/**
	 * Run.
	 */
	public static function run() {
		self::install();
	}

	/**
	 * Install databases.
	 */
	private static function install() {
		global $wpdb;

		foreach ( self::$tables as $key => $table ) {
			$version_option_name = sprintf( 'iconic_ww_db_%s_version', $key );
			$installed_version   = get_option( $version_option_name );

			if ( $installed_version >= $table['version'] ) {
				continue;
			}

			$table['schema'] = str_replace( '%%table_name%%', $wpdb->prefix . $table['name'], $table['schema'] );

			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
			dbDelta( $table['schema'] );

			update_option( $version_option_name, $table['version'] );
		}
	}

	/**
	 * Insert into table.
	 *
	 * @param string       $table The table.
	 * @param array        $data The data.
	 * @param array|string $format The data.
	 * @param bool         $unique Whether is unique.
	 *
	 * @return bool|int|string
	 */
	public static function insert( $table, $data, $format = null, $unique = false ) {
		global $wpdb;

		if ( ! isset( self::$tables[ $table ] ) ) {
			return false;
		}

		if ( $unique ) {
			$exists = self::get_row( $table, $data );

			if ( $exists ) {
				return 'exists';
			}
		}

		$data['date_added'] = current_time( 'mysql' );

		if ( is_array( $format ) ) {
			$format[] = '%s';
		}

		return $wpdb->insert(
			$wpdb->prefix . self::$tables[ $table ]['name'],
			$data,
			$format
		);
	}

	/**
	 * Delete from table.
	 *
	 * @param string       $table The table.
	 * @param array        $data The data.
	 * @param array|string $format  The format.
	 *
	 * @return bool|int
	 */
	public static function delete( $table, $data, $format = null ) {
		global $wpdb;

		if ( ! isset( self::$tables[ $table ] ) ) {
			return false;
		}

		return $wpdb->delete(
			$wpdb->prefix . self::$tables[ $table ]['name'],
			$data,
			$format
		);
	}

	/**
	 * Get row.
	 *
	 * @param string $table The table.
	 * @param array  $data The data.
	 *
	 * @return array|bool|null|object
	 */
	public static function get_row( $table, $data ) {
		global $wpdb;

		if ( ! isset( self::$tables[ $table ] ) || empty( $data ) ) {
			return false;
		}

		$table_name  = $wpdb->prefix . self::$tables[ $table ]['name'];
		$data_string = self::get_data_string( $data );

		return $wpdb->get_row( "SELECT * FROM $table_name WHERE $data_string" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared  
	}

	/**
	 * Get rows.
	 *
	 * @param string $table The table.
	 * @param array  $data The data.
	 *
	 * @return array|null|object|bool
	 */
	public static function get_rows( $table, $data ) {
		global $wpdb;

		if ( ! isset( self::$tables[ $table ] ) || empty( $data ) ) {
			return false;
		}

		$table_name       = $wpdb->prefix . self::$tables[ $table ]['name'];
		$data_string      = self::get_data_string( $data );
		$allowed_statuses = implode( "','", Iconic_WW_Helpers::get_allowed_product_statuses() );

		return $wpdb->get_results(
			// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared  
			"
			SELECT *
			FROM $table_name as wishlist_items
			LEFT JOIN $wpdb->posts as posts ON wishlist_items.item_id = posts.ID
			WHERE $data_string
			AND posts.post_status IN ('$allowed_statuses')
		"
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared  
		);
	}

	/**
	 * Count rows.
	 *
	 * @param string $table The table.
	 * @param array  $data The data.
	 *
	 * @return int
	 */
	public static function count_rows( $table, $data ) {
		global $wpdb;

		if ( ! isset( self::$tables[ $table ] ) || empty( $data ) ) {
			return 0;
		}

		$table_name       = $wpdb->prefix . self::$tables[ $table ]['name'];
		$data_string      = self::get_data_string( $data );
		$allowed_statuses = implode( "','", Iconic_WW_Helpers::get_allowed_product_statuses() );

		return absint(
			$wpdb->get_var(
				// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared  
				"
			SELECT COUNT(*) 
			FROM $table_name as wishlist_items
			LEFT JOIN $wpdb->posts as posts ON wishlist_items.item_id = posts.ID
			WHERE $data_string
			AND posts.post_status IN ('$allowed_statuses')
		"
			// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared  
			)
		);
	}

	/**
	 * Get data string.
	 *
	 * @param array $data The data.
	 *
	 * @return string
	 */
	public static function get_data_string( $data ) {
		$data_string = '';

		$i = 0;
		foreach ( $data as $key => $value ) {
			if ( 0 !== $i ) {
				$data_string .= ' AND ';
			}

			$data_string .= sprintf( "%s = '%s'", $key, $value );
			$i ++;
		}

		return $data_string;
	}
}
