<?php
/**
 * Arabic search, off by default.
 *
 * WordPress searches for the letters exactly as typed. In Arabic the same
 * word is written with or without its diacritics, and several letters have
 * forms people swap freely, so a shopper who types «دلة» does not find a
 * product named «دلّة», and «اضاءة» does not find «إضاءة».
 *
 * With the option on, a search that has Arabic letters in it also matches
 * after both sides are folded: diacritics and the tatweel are dropped, the
 * alef forms (أ إ آ ٱ) become ا, ى becomes ي, and ة becomes ه. The ordinary
 * search still runs; folding only adds matches, it never removes one.
 *
 * It is done in the query itself, with no index of its own: every product,
 * post and page the search covers is folded on every search. With a large
 * catalog, it is worth trying on a copy of the store's data before turning it
 * on; a search plugin with its own index may serve such a store better.
 *
 * @package khazaf-tools
 * @author Sultan <https://bysltan.com/themes>
 * @license GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the store owner turned Arabic search on.
 *
 * @return bool
 */
function khazaf_tools_arabic_search_is_enabled() {
	return 'yes' === khazaf_tools_get_setting( 'arabic_search', 'no' );
}

/**
 * What folding replaces: each character and what it becomes.
 *
 * @return array
 */
function khazaf_tools_arabic_fold_map() {
	return array(
		// Diacritics: fathatan to sukun, and the superscript alef.
		"\u{064B}" => '',
		"\u{064C}" => '',
		"\u{064D}" => '',
		"\u{064E}" => '',
		"\u{064F}" => '',
		"\u{0650}" => '',
		"\u{0651}" => '',
		"\u{0652}" => '',
		"\u{0670}" => '',
		// Tatweel, the stretch between letters.
		"\u{0640}" => '',
		// Alef with hamza above, hamza below, madda, and alef wasla.
		"\u{0623}" => "\u{0627}",
		"\u{0625}" => "\u{0627}",
		"\u{0622}" => "\u{0627}",
		"\u{0671}" => "\u{0627}",
		// Alef maqsura and yeh.
		"\u{0649}" => "\u{064A}",
		// Teh marbuta and heh.
		"\u{0629}" => "\u{0647}",
	);
}

/**
 * Folds a piece of text.
 *
 * @param string $text Text.
 * @return string
 */
function khazaf_tools_arabic_fold( $text ) {
	return strtr( (string) $text, khazaf_tools_arabic_fold_map() );
}

/**
 * SQL that folds a column the same way.
 *
 * @param string $column Column name, written by this plugin, never from a request.
 * @return string
 */
function khazaf_tools_arabic_fold_sql( $column ) {
	$sql = $column;

	foreach ( khazaf_tools_arabic_fold_map() as $from => $to ) {
		$sql = "REPLACE({$sql}, '" . esc_sql( $from ) . "', '" . esc_sql( $to ) . "')";
	}

	return $sql;
}

/**
 * The words of a search that folding applies to.
 *
 * @param WP_Query $query Query.
 * @return string[] Empty when the search is left to WordPress alone: on the
 *                  dashboard, with the option off, without Arabic letters,
 *                  or when it excludes words (WordPress's own meaning of
 *                  "-word" stays untouched).
 */
function khazaf_tools_arabic_search_terms( $query ) {
	if ( is_admin() || ! $query instanceof WP_Query || ! $query->is_search() || ! khazaf_tools_arabic_search_is_enabled() ) {
		return array();
	}

	$terms = $query->get( 'search_terms' );
	if ( empty( $terms ) || ! is_array( $terms ) || ! preg_match( '/\p{Arabic}/u', implode( ' ', $terms ) ) ) {
		return array();
	}

	/** This filter is documented in wp-includes/class-wp-query.php */
	$exclusion_prefix = apply_filters( 'wp_query_search_exclusion_prefix', '-' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own filter, read here so its answer is respected.

	foreach ( $terms as $term ) {
		if ( $exclusion_prefix && 0 === strpos( $term, $exclusion_prefix ) ) {
			return array();
		}
	}

	return $terms;
}

/**
 * The columns a search looks in, decided as WordPress decides them: the
 * query's search_columns, then the post_search_columns filter, kept to the
 * three columns WordPress supports.
 *
 * @param WP_Query $query Query.
 * @return string[]
 */
function khazaf_tools_arabic_search_columns( $query ) {
	$supported = array( 'post_title', 'post_excerpt', 'post_content' );
	$columns   = $query->get( 'search_columns' );
	$columns   = empty( $columns ) ? $supported : (array) $columns;

	/** This filter is documented in wp-includes/class-wp-query.php */
	$columns = (array) apply_filters( 'post_search_columns', $columns, $query->get( 's' ), $query ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own filter, read here so its answer is respected.
	$columns = array_values( array_intersect( $supported, $columns ) );

	return $columns ? $columns : $supported;
}

/**
 * Adds folded matches to a storefront search.
 *
 * @param string   $search The search part of the WHERE clause.
 * @param WP_Query $query  Query.
 * @return string
 */
function khazaf_tools_arabic_search( $search, $query ) {
	global $wpdb;

	$terms = '' === trim( (string) $search ) ? array() : khazaf_tools_arabic_search_terms( $query );
	if ( ! $terms ) {
		return $search;
	}

	$clauses = array();
	$columns = khazaf_tools_arabic_search_columns( $query );

	foreach ( $terms as $term ) {
		$like  = '%' . $wpdb->esc_like( khazaf_tools_arabic_fold( $term ) ) . '%';
		$parts = array();

		foreach ( $columns as $column ) {
			$folded_column = khazaf_tools_arabic_fold_sql( $wpdb->posts . '.' . $column );

			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- The folding SQL is built from the posts table's own column names and the fixed characters of khazaf_tools_arabic_fold_map(); the search term goes through prepare().
			$parts[] = $wpdb->prepare( $folded_column . ' LIKE %s', $like );
		}

		$clauses[] = '(' . implode( ' OR ', $parts ) . ')';
	}

	$folded = implode( ' AND ', $clauses );
	if ( ! is_user_logged_in() ) {
		$folded .= ' AND (' . $wpdb->posts . ".post_password = '')";
	}

	// WordPress's search, or the folded one.
	return " AND ( ( 1=1 {$search} ) OR ( {$folded} ) ) ";
}
add_filter( 'posts_search', 'khazaf_tools_arabic_search', 20, 2 );

/**
 * Lists products whose title has every word, once folded, before those that
 * match only in their description. WordPress orders by the title as typed,
 * so without this a product found by folding would come after the rest.
 *
 * @param string   $orderby The ORDER BY part WordPress uses for relevance.
 * @param WP_Query $query   Query.
 * @return string
 */
function khazaf_tools_arabic_search_orderby( $orderby, $query ) {
	global $wpdb;

	$terms = khazaf_tools_arabic_search_terms( $query );
	if ( ! $terms ) {
		return $orderby;
	}

	$title = khazaf_tools_arabic_fold_sql( $wpdb->posts . '.post_title' );
	$parts = array();

	foreach ( $terms as $term ) {
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- See khazaf_tools_arabic_search().
		$parts[] = $wpdb->prepare( $title . ' LIKE %s', '%' . $wpdb->esc_like( khazaf_tools_arabic_fold( $term ) ) . '%' );
	}

	$first = '(CASE WHEN ' . implode( ' AND ', $parts ) . ' THEN 1 ELSE 2 END)';

	return '' === trim( (string) $orderby ) ? $first : $first . ', ' . $orderby;
}
add_filter( 'posts_search_orderby', 'khazaf_tools_arabic_search_orderby', 20, 2 );
