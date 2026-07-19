<?php
/**
 * Standalone test for advanced query filter logic.
 * Run: php tests/test-advanced-query.php
 */

if ( ! function_exists( 'absint' ) ) {
    function absint( $val ) {
        return abs( intval( $val ) );
    }
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
    function sanitize_text_field( $val ) {
        return trim( strip_tags( (string) $val ) );
    }
}
if ( ! function_exists( 'sanitize_key' ) ) {
    function sanitize_key( $val ) {
        return strtolower( preg_replace( '/[^a-z0-9_\-]/', '', (string) $val ) );
    }
}
if ( ! function_exists( 'taxonomy_exists' ) ) {
    function taxonomy_exists( $tax ) {
        return in_array( $tax, [ 'category', 'post_tag', 'product_cat', 'product_tag' ], true );
    }
}

$pass = 0;
$fail = 0;

function assert_true( $val, $msg ) {
    global $pass, $fail;
    if ( $val ) {
        $pass++;
        echo "  PASS: {$msg}\n";
    } else {
        $fail++;
        echo "  FAIL: {$msg}\n";
    }
}

function assert_equal( $expected, $actual, $msg ) {
    global $pass, $fail;
    if ( $expected === $actual ) {
        $pass++;
        echo "  PASS: {$msg}\n";
    } else {
        $fail++;
        echo "  FAIL: {$msg}\n";
        echo "    Expected: " . var_export( $expected, true ) . "\n";
        echo "    Actual:   " . var_export( $actual, true ) . "\n";
    }
}

// ─── Mock: replicate apply_advanced_query_filters logic ───

function apply_advanced_query_filters( &$query_args, $settings ) {
    $exclude = $settings['exclude'] ?? '';
    if ( $exclude !== '' ) {
        $ids = array_filter( array_map( 'absint', explode( ',', $exclude ) ) );
        if ( ! empty( $ids ) ) {
            $query_args['post__not_in'] = $ids;
        }
    }

    $offset_val = absint( $settings['offset'] ?? 0 );
    if ( $offset_val > 0 ) {
        $query_args['offset'] = $offset_val;
    }

    $post_parent = absint( $settings['post_parent'] ?? 0 );
    if ( $post_parent > 0 ) {
        $query_args['post_parent'] = $post_parent;
    }

    if ( ! empty( $settings['ignore_sticky_posts'] ) ) {
        $query_args['ignore_sticky_posts'] = true;
    }

    $include = $settings['include'] ?? '';
    if ( $include !== '' ) {
        $ids = array_filter( array_map( 'absint', explode( ',', $include ) ) );
        if ( ! empty( $ids ) ) {
            $query_args['post__in'] = $ids;
        }
    }

    $search = $settings['search'] ?? '';
    if ( $search !== '' ) {
        $query_args['s'] = $search;
    }

    $author = $settings['author'] ?? '';
    if ( $author !== '' ) {
        $author_ids = array_filter( array_map( 'absint', explode( ',', $author ) ) );
        if ( ! empty( $author_ids ) ) {
            $query_args['author'] = implode( ',', $author_ids );
        }
    }

    $post_status = $settings['post_status'] ?? 'publish';
    if ( $post_status !== 'publish' ) {
        $query_args['post_status'] = $post_status;
    }

    if ( ! empty( $settings['has_password'] ) ) {
        $query_args['has_password'] = true;
    }

    // Date query.
    $date_query = $settings['date_query'] ?? [];
    if ( ! empty( $date_query ) ) {
        $dq = [];
        if ( ! empty( $date_query['after'] ) ) {
            $dq['after'] = $date_query['after'];
        }
        if ( ! empty( $date_query['before'] ) ) {
            $dq['before'] = $date_query['before'];
        }
        $year = absint( $date_query['year'] ?? 0 );
        if ( $year > 0 ) {
            $dq['year'] = $year;
        }
        $month = absint( $date_query['month'] ?? 0 );
        if ( $month > 0 && $month <= 12 ) {
            $dq['month'] = $month;
        }
        $day = absint( $date_query['day'] ?? 0 );
        if ( $day > 0 && $day <= 31 ) {
            $dq['day'] = $day;
        }
        if ( ! empty( $dq ) ) {
            $query_args['date_query'] = [ $dq ];
        }
    }

    // Taxonomy query (advanced repeater).
    $tax_query_advanced = $settings['tax_query_list'] ?? [];
    if ( ! empty( $tax_query_advanced ) && is_array( $tax_query_advanced ) ) {
        $tq = [];
        $tax_relation = $settings['tax_query_relation'] ?? 'AND';
        foreach ( $tax_query_advanced as $clause ) {
            $tax = $clause['taxonomy'] ?? '';
            $terms_raw = $clause['terms'] ?? '';
            if ( is_string( $terms_raw ) ) {
                $terms = array_filter( array_map( 'absint', explode( ',', $terms_raw ) ) );
            } else {
                $terms = array_filter( array_map( 'absint', (array) $terms_raw ) );
            }
            $field   = $clause['field'] ?? 'term_id';
            $compare = $clause['compare'] ?? 'IN';
            if ( $tax && ! empty( $terms ) ) {
                $tq[] = [
                    'taxonomy' => $tax,
                    'field'    => $field,
                    'terms'    => $terms,
                    'compare'  => $compare,
                ];
            }
        }
        if ( ! empty( $tq ) ) {
            $tq['relation'] = strtoupper( $tax_relation ) === 'OR' ? 'OR' : 'AND';
            if ( ! empty( $query_args['tax_query'] ) ) {
                $existing = $query_args['tax_query'];
                $query_args['tax_query'] = array_merge( $existing, $tq );
                $query_args['tax_query']['relation'] = strtoupper( $tax_relation ) === 'OR' ? 'OR' : 'AND';
            } else {
                $query_args['tax_query'] = $tq;
            }
        }
    }

    // Meta query.
    $meta_query_list = $settings['meta_query_list'] ?? [];
    if ( ! empty( $meta_query_list ) && is_array( $meta_query_list ) ) {
        $mq = [];
        $mq_relation = $settings['meta_query_relation'] ?? 'AND';
        foreach ( $meta_query_list as $clause ) {
            $key = $clause['meta_key'] ?? '';
            if ( $key !== '' ) {
                $mq[] = [
                    'key'     => $key,
                    'value'   => $clause['meta_value'] ?? '',
                    'compare' => $clause['meta_compare'] ?? '=',
                    'type'    => $clause['meta_type'] ?? 'CHAR',
                ];
            }
        }
        if ( ! empty( $mq ) ) {
            $mq['relation'] = strtoupper( $mq_relation ) === 'OR' ? 'OR' : 'AND';
            $query_args['meta_query'] = $mq;
        }
    }
}

// ═══════════════════════════════════════════════════════
// TEST 1: Exclude IDs
// ═══════════════════════════════════════════════════════
echo "\nTEST 1: Exclude IDs\n";
$qa = [ 'post_type' => 'post' ];
$settings = [ 'exclude' => '10, 15, 17' ];
apply_advanced_query_filters( $qa, $settings );
assert_equal( [ 10, 15, 17 ], $qa['post__not_in'], 'Exclude parses comma-separated IDs' );

// ═══════════════════════════════════════════════════════
// TEST 2: Exclude with invalid values
// ═══════════════════════════════════════════════════════
echo "\nTEST 2: Exclude with invalid values\n";
$qa = [ 'post_type' => 'post' ];
$settings = [ 'exclude' => '10, abc, , 17' ];
apply_advanced_query_filters( $qa, $settings );
assert_equal( [ 10, 17 ], array_values( $qa['post__not_in'] ), 'Exclude filters non-numeric values' );

// ═══════════════════════════════════════════════════════
// TEST 3: Empty exclude doesn't add post__not_in
// ═══════════════════════════════════════════════════════
echo "\nTEST 3: Empty exclude\n";
$qa = [ 'post_type' => 'post' ];
$settings = [ 'exclude' => '' ];
apply_advanced_query_filters( $qa, $settings );
assert_true( ! isset( $qa['post__not_in'] ), 'Empty exclude does not add post__not_in' );

// ═══════════════════════════════════════════════════════
// TEST 4: Offset
// ═══════════════════════════════════════════════════════
echo "\nTEST 4: Offset\n";
$qa = [ 'post_type' => 'post' ];
$settings = [ 'offset' => 10 ];
apply_advanced_query_filters( $qa, $settings );
assert_equal( 10, $qa['offset'], 'Offset is set' );

$qa = [ 'post_type' => 'post' ];
$settings = [ 'offset' => 0 ];
apply_advanced_query_filters( $qa, $settings );
assert_true( ! isset( $qa['offset'] ), 'Zero offset is not set' );

// ═══════════════════════════════════════════════════════
// TEST 5: Post parent
// ═══════════════════════════════════════════════════════
echo "\nTEST 5: Post parent\n";
$qa = [ 'post_type' => 'post' ];
$settings = [ 'post_parent' => 42 ];
apply_advanced_query_filters( $qa, $settings );
assert_equal( 42, $qa['post_parent'], 'Post parent is set' );

// ═══════════════════════════════════════════════════════
// TEST 6: Include IDs
// ═══════════════════════════════════════════════════════
echo "\nTEST 6: Include IDs\n";
$qa = [ 'post_type' => 'post' ];
$settings = [ 'include' => '5, 10, 20' ];
apply_advanced_query_filters( $qa, $settings );
assert_equal( [ 5, 10, 20 ], $qa['post__in'], 'Include IDs parsed correctly' );

// ═══════════════════════════════════════════════════════
// TEST 7: Author
// ═══════════════════════════════════════════════════════
echo "\nTEST 7: Author\n";
$qa = [ 'post_type' => 'post' ];
$settings = [ 'author' => '1, 5' ];
apply_advanced_query_filters( $qa, $settings );
assert_equal( '1,5', $qa['author'], 'Author IDs joined correctly' );

// ═══════════════════════════════════════════════════════
// TEST 8: Search
// ═══════════════════════════════════════════════════════
echo "\nTEST 8: Search\n";
$qa = [ 'post_type' => 'post' ];
$settings = [ 'search' => 'hello world' ];
apply_advanced_query_filters( $qa, $settings );
assert_equal( 'hello world', $qa['s'], 'Search term set' );

// ═══════════════════════════════════════════════════════
// TEST 9: Post status
// ═══════════════════════════════════════════════════════
echo "\nTEST 9: Post status\n";
$qa = [ 'post_type' => 'post' ];
$settings = [ 'post_status' => 'draft' ];
apply_advanced_query_filters( $qa, $settings );
assert_equal( 'draft', $qa['post_status'], 'Post status set to draft' );

$qa = [ 'post_type' => 'post' ];
$settings = [ 'post_status' => 'publish' ];
apply_advanced_query_filters( $qa, $settings );
assert_true( ! isset( $qa['post_status'] ) || $qa['post_status'] === 'publish', 'Default publish status not overridden' );

// ═══════════════════════════════════════════════════════
// TEST 10: Has password
// ═══════════════════════════════════════════════════════
echo "\nTEST 10: Has password\n";
$qa = [ 'post_type' => 'post' ];
$settings = [ 'has_password' => '1' ];
apply_advanced_query_filters( $qa, $settings );
assert_equal( true, $qa['has_password'], 'Has password set to true' );

$qa = [ 'post_type' => 'post' ];
$settings = [ 'has_password' => '' ];
apply_advanced_query_filters( $qa, $settings );
assert_true( ! isset( $qa['has_password'] ), 'Empty has_password not set' );

// ═══════════════════════════════════════════════════════
// TEST 11: Date query - after/before
// ═══════════════════════════════════════════════════════
echo "\nTEST 11: Date query - after/before\n";
$qa = [ 'post_type' => 'post' ];
$settings = [ 'date_query' => [ 'after' => '2025-01-01', 'before' => '2025-12-31' ] ];
apply_advanced_query_filters( $qa, $settings );
assert_equal( [ [ 'after' => '2025-01-01', 'before' => '2025-12-31' ] ], $qa['date_query'], 'Date range set' );

// ═══════════════════════════════════════════════════════
// TEST 12: Date query - year/month/day
// ═══════════════════════════════════════════════════════
echo "\nTEST 12: Date query - year/month/day\n";
$qa = [ 'post_type' => 'post' ];
$settings = [ 'date_query' => [ 'year' => 2026, 'month' => 7, 'day' => 15 ] ];
apply_advanced_query_filters( $qa, $settings );
assert_equal( [ [ 'year' => 2026, 'month' => 7, 'day' => 15 ] ], $qa['date_query'], 'Year/month/day set' );

// ═══════════════════════════════════════════════════════
// TEST 13: Date query - empty values filtered
// ═══════════════════════════════════════════════════════
echo "\nTEST 13: Date query - empty values filtered\n";
$qa = [ 'post_type' => 'post' ];
$settings = [ 'date_query' => [ 'year' => 2026, 'month' => 0, 'day' => '' ] ];
apply_advanced_query_filters( $qa, $settings );
assert_equal( [ [ 'year' => 2026 ] ], $qa['date_query'], 'Zero/empty date values filtered out' );

// ═══════════════════════════════════════════════════════
// TEST 14: Meta query
// ═══════════════════════════════════════════════════════
echo "\nTEST 14: Meta query\n";
$qa = [ 'post_type' => 'post' ];
$settings = [
    'meta_query_list' => [
        [ 'meta_key' => '_price', 'meta_value' => '100', 'meta_compare' => '>=', 'meta_type' => 'NUMERIC' ],
        [ 'meta_key' => '_stock', 'meta_value' => 'instock', 'meta_compare' => '=', 'meta_type' => 'CHAR' ],
    ],
    'meta_query_relation' => 'AND',
];
apply_advanced_query_filters( $qa, $settings );
assert_equal( 'AND', $qa['meta_query']['relation'], 'Meta query relation set' );
assert_equal( 2, count( array_filter( $qa['meta_query'], function($v) { return is_array($v); } ) ), 'Two meta clauses added' );
assert_equal( '_price', $qa['meta_query'][0]['key'], 'First meta key correct' );
assert_equal( '_stock', $qa['meta_query'][1]['key'], 'Second meta key correct' );

// ═══════════════════════════════════════════════════════
// TEST 15: Meta query - OR relation
// ═══════════════════════════════════════════════════════
echo "\nTEST 15: Meta query - OR relation\n";
$qa = [ 'post_type' => 'post' ];
$settings = [
    'meta_query_list' => [
        [ 'meta_key' => '_featured', 'meta_value' => 'yes', 'meta_compare' => '=', 'meta_type' => 'CHAR' ],
    ],
    'meta_query_relation' => 'OR',
];
apply_advanced_query_filters( $qa, $settings );
assert_equal( 'OR', $qa['meta_query']['relation'], 'Meta query OR relation set' );

// ═══════════════════════════════════════════════════════
// TEST 16: Meta query - empty key skipped
// ═══════════════════════════════════════════════════════
echo "\nTEST 16: Meta query - empty key skipped\n";
$qa = [ 'post_type' => 'post' ];
$settings = [
    'meta_query_list' => [
        [ 'meta_key' => '', 'meta_value' => 'test', 'meta_compare' => '=', 'meta_type' => 'CHAR' ],
    ],
    'meta_query_relation' => 'AND',
];
apply_advanced_query_filters( $qa, $settings );
assert_true( ! isset( $qa['meta_query'] ), 'Empty meta key clause is skipped' );

// ═══════════════════════════════════════════════════════
// TEST 17: Taxonomy query
// ═══════════════════════════════════════════════════════
echo "\nTEST 17: Taxonomy query\n";
$qa = [ 'post_type' => 'post' ];
$settings = [
    'tax_query_list' => [
        [ 'taxonomy' => 'category', 'terms' => '1, 5', 'field' => 'term_id', 'compare' => 'IN' ],
        [ 'taxonomy' => 'post_tag', 'terms' => '3', 'field' => 'term_id', 'compare' => 'IN' ],
    ],
    'tax_query_relation' => 'AND',
];
apply_advanced_query_filters( $qa, $settings );
assert_equal( 'AND', $qa['tax_query']['relation'], 'Tax query relation set' );
assert_equal( 2, count( array_filter( $qa['tax_query'], function($v) { return is_array($v); } ) ), 'Two tax clauses added' );

// ═══════════════════════════════════════════════════════
// TEST 18: Taxonomy query with existing categories
// ═══════════════════════════════════════════════════════
echo "\nTEST 18: Taxonomy query merged with existing categories\n";
$qa = [
    'post_type' => 'post',
    'tax_query' => [
        [ 'taxonomy' => 'category', 'field' => 'term_id', 'terms' => [ 5, 10 ] ],
    ],
];
$settings = [
    'tax_query_list' => [
        [ 'taxonomy' => 'post_tag', 'terms' => '3, 7', 'field' => 'term_id', 'compare' => 'IN' ],
    ],
    'tax_query_relation' => 'AND',
];
apply_advanced_query_filters( $qa, $settings );
// Should have 1 existing + 1 advanced clause + relation
$tax_clauses = array_filter( $qa['tax_query'], function($v) { return is_array($v); } );
assert_true( count( $tax_clauses ) >= 2, 'Tax clauses: at least 1 existing + 1 advanced (got ' . count( $tax_clauses ) . ')' );
assert_equal( 'AND', $qa['tax_query']['relation'], 'Merged tax query has relation' );
$taxonomies = array_map( function($v) { return $v['taxonomy'] ?? ''; }, array_values( $tax_clauses ) );
assert_true( in_array( 'category', $taxonomies ), 'Existing category clause preserved' );
assert_true( in_array( 'post_tag', $taxonomies ), 'Advanced post_tag clause added' );

// ═══════════════════════════════════════════════════════
// TEST 19: Ignore sticky posts
// ═══════════════════════════════════════════════════════
echo "\nTEST 19: Ignore sticky posts\n";
$qa = [ 'post_type' => 'post' ];
$settings = [ 'ignore_sticky_posts' => '1' ];
apply_advanced_query_filters( $qa, $settings );
assert_equal( true, $qa['ignore_sticky_posts'], 'Ignore sticky posts set' );

// ═══════════════════════════════════════════════════════
// TEST 20: Empty settings - no filters added
// ═══════════════════════════════════════════════════════
echo "\nTEST 20: Empty settings - no filters added\n";
$qa = [ 'post_type' => 'post' ];
$settings = [];
apply_advanced_query_filters( $qa, $settings );
assert_equal( [ 'post_type' => 'post' ], $qa, 'No extra keys added with empty settings' );

// ═══════════════════════════════════════════════════════
// TEST 21: All filters combined
// ═══════════════════════════════════════════════════════
echo "\nTEST 21: All filters combined\n";
$qa = [ 'post_type' => 'post' ];
$settings = [
    'exclude' => '99',
    'offset' => 5,
    'post_parent' => 10,
    'include' => '1, 2, 3',
    'search' => 'test',
    'author' => '1',
    'post_status' => 'private',
    'has_password' => '1',
    'date_query' => [ 'year' => 2026 ],
    'meta_query_list' => [ [ 'meta_key' => '_key', 'meta_value' => 'val', 'meta_compare' => '=', 'meta_type' => 'CHAR' ] ],
    'meta_query_relation' => 'AND',
    'tax_query_list' => [ [ 'taxonomy' => 'category', 'terms' => '1', 'field' => 'term_id', 'compare' => 'IN' ] ],
    'tax_query_relation' => 'AND',
    'ignore_sticky_posts' => '1',
];
apply_advanced_query_filters( $qa, $settings );
assert_equal( [ 99 ], $qa['post__not_in'], 'Combined: exclude set' );
assert_equal( 5, $qa['offset'], 'Combined: offset set' );
assert_equal( 10, $qa['post_parent'], 'Combined: post_parent set' );
assert_equal( [ 1, 2, 3 ], $qa['post__in'], 'Combined: include set' );
assert_equal( 'test', $qa['s'], 'Combined: search set' );
assert_equal( '1', $qa['author'], 'Combined: author set' );
assert_equal( 'private', $qa['post_status'], 'Combined: post_status set' );
assert_equal( true, $qa['has_password'], 'Combined: has_password set' );
assert_equal( true, $qa['ignore_sticky_posts'], 'Combined: ignore_sticky_posts set' );
assert_equal( 2026, $qa['date_query'][0]['year'], 'Combined: date_query set' );
assert_equal( 'AND', $qa['meta_query']['relation'], 'Combined: meta_query set' );
assert_equal( 'AND', $qa['tax_query']['relation'], 'Combined: tax_query set' );

// ═══════════════════════════════════════════════════════
// Summary
// ═══════════════════════════════════════════════════════
echo "\n" . str_repeat( '=', 50 ) . "\n";
echo "Results: {$pass} passed, {$fail} failed\n";
echo str_repeat( '=', 50 ) . "\n\n";

exit( $fail > 0 ? 1 : 0 );
