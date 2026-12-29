<?php
/**
 * Projects: the owner's own portfolio.
 *
 * - "Projects" in the dashboard: title, story, cover photo, a photo gallery, town, year,
 *   optional before and after photos, and a project type.
 * - [jimenez_projects]            the filterable gallery on /projects/.
 * - [jimenez_featured_projects]   a short row of projects (count, exclude="current").
 * - [jimenez_project_meta]        town, type and year on a single project.
 * - [jimenez_project_gallery]     the project's photos, opening in a lightbox.
 * - [jimenez_before_after]        a before and after slider when both photos are set.
 * - Photo slots in page content ("Photo: paver patio in Vineland") fill with a matching project photo.
 *
 * @package jimenez-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const JIMENEZ_PROJECT = 'js_project';
const JIMENEZ_PROJECT_TYPE = 'js_project_type';

/**
 * Project types, with the words that identify them in photo-slot labels.
 */
function jimenez_project_types() {
	return apply_filters( 'jimenez_project_types', array(
		'paver-patios'      => array( 'Paver patios', array( 'patio', 'paver', 'walkway', 'path' ) ),
		'retaining-walls'   => array( 'Walls and steps', array( 'wall', 'steps', 'retaining' ) ),
		'pool-decks'        => array( 'Pool decks', array( 'pool' ) ),
		'outdoor-living'    => array( 'Outdoor living', array( 'outdoor living', 'kitchen', 'pergola', 'seating' ) ),
		'fire-water'        => array( 'Fire and water features', array( 'fire', 'water', 'fountain', 'pond' ) ),
		'landscape-design'  => array( 'Landscape design', array( 'landscape design', 'design', 'garden' ) ),
		'planting-lawns'    => array( 'Planting and lawns', array( 'planting', 'lawn', 'sod', 'mulch', 'beds' ) ),
		'lighting'          => array( 'Lighting', array( 'lighting', 'light', 'night' ) ),
		'decks'             => array( 'Decks', array( 'deck', 'composite', 'railing' ) ),
		'snow-removal'      => array( 'Snow removal', array( 'snow', 'plow', 'clearing' ) ),
	) );
}

add_action( 'init', function () {
	register_post_type( JIMENEZ_PROJECT, array(
		'labels'        => array(
			'name'                  => 'Projects',
			'singular_name'         => 'Project',
			'menu_name'             => 'Projects',
			'add_new'               => 'Add project',
			'add_new_item'          => 'Add a project',
			'edit_item'             => 'Edit project',
			'new_item'              => 'New project',
			'view_item'             => 'View project',
			'view_items'            => 'View projects',
			'all_items'             => 'All projects',
			'search_items'          => 'Search projects',
			'not_found'             => 'No projects yet. Add your first one.',
			'featured_image'        => 'Cover photo',
			'set_featured_image'    => 'Set cover photo',
			'remove_featured_image' => 'Remove cover photo',
			'use_featured_image'    => 'Use as cover photo',
			'item_published'        => 'Project published. It now shows on the Projects page.',
		),
		'public'        => true,
		'show_in_rest'  => true,
		'menu_icon'     => 'dashicons-format-gallery',
		'menu_position' => 4,
		'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes', 'custom-fields' ),
		'has_archive'   => false,
		'rewrite'       => array( 'slug' => 'projects', 'with_front' => false ),
		'template'      => array(
			array( 'core/paragraph', array( 'placeholder' => 'What you built and for whom: the yard before, what the owner wanted, the materials, how long it took.' ) ),
		),
	) );

	register_taxonomy( JIMENEZ_PROJECT_TYPE, JIMENEZ_PROJECT, array(
		'labels'            => array(
			'name'          => 'Project types',
			'singular_name' => 'Project type',
			'menu_name'     => 'Project types',
			'all_items'     => 'All project types',
			'add_new_item'  => 'Add project type',
		),
		'hierarchical'      => true,
		'public'            => false,
		'publicly_queryable'=> false,
		'show_ui'           => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'rewrite'           => false,
	) );

	$auth = function () {
		return current_user_can( 'edit_posts' );
	};
	foreach ( array( '_js_project_town' => 'string', '_js_project_year' => 'string', '_js_project_gallery' => 'string' ) as $key => $type ) {
		register_post_meta( JIMENEZ_PROJECT, $key, array( 'type' => $type, 'single' => true, 'show_in_rest' => true, 'auth_callback' => $auth ) );
	}
	foreach ( array( '_js_project_before', '_js_project_after' ) as $key ) {
		register_post_meta( JIMENEZ_PROJECT, $key, array( 'type' => 'integer', 'single' => true, 'show_in_rest' => true, 'auth_callback' => $auth ) );
	}
	register_post_meta( JIMENEZ_PROJECT, '_js_project_featured', array( 'type' => 'boolean', 'single' => true, 'show_in_rest' => true, 'auth_callback' => $auth ) );

	add_image_size( 'jimenez-xl', 1920, 0, false );
} );

/* Seed the project types once, and give the Projects page its gallery. */
add_action( 'init', function () {
	if ( version_compare( (string) get_option( 'jimenez_core_version', '0' ), '1.0.0', '>=' ) ) {
		return;
	}
	foreach ( jimenez_project_types() as $slug => $type ) {
		if ( ! term_exists( $slug, JIMENEZ_PROJECT_TYPE ) ) {
			wp_insert_term( $type[0], JIMENEZ_PROJECT_TYPE, array( 'slug' => $slug ) );
		}
	}
	jimenez_projects_page_upgrade();
	flush_rewrite_rules( false );
	update_option( 'jimenez_core_version', JIMENEZ_CORE_VERSION );
}, 20 );

/**
 * Swap the old placeholder grid on the Projects page for the live gallery.
 * Only touches the section that still holds the placeholder slots.
 */
function jimenez_projects_page_upgrade() {
	$page = get_page_by_path( 'projects' );
	if ( ! $page || false !== strpos( $page->post_content, '[jimenez_projects' ) || false === strpos( $page->post_content, 'js-photo-grid' ) ) {
		return;
	}
	$blocks = parse_blocks( $page->post_content );
	$new    = parse_blocks( "<!-- wp:group {\"align\":\"full\",\"className\":\"js-section is-light js-gallery-section\",\"layout\":{\"type\":\"constrained\"}} -->\n<div class=\"wp-block-group alignfull js-section is-light js-gallery-section\"><!-- wp:shortcode -->\n[jimenez_projects]\n<!-- /wp:shortcode --></div>\n<!-- /wp:group -->" );
	$done   = false;
	foreach ( $blocks as $i => $block ) {
		if ( ! $done && 'core/group' === $block['blockName'] && false !== strpos( serialize_blocks( array( $block ) ), 'js-photo-grid' ) ) {
			$blocks[ $i ] = $new[0];
			$done         = true;
		}
	}
	if ( $done ) {
		wp_update_post( array( 'ID' => $page->ID, 'post_content' => serialize_blocks( $blocks ) ) );
	}
}

/* ---------------------------------------------------------------- Data helpers */

/**
 * Attachment IDs for a project: cover first, then the gallery in the owner's order.
 */
function jimenez_project_photos( $post_id ) {
	$ids   = array();
	$cover = (int) get_post_thumbnail_id( $post_id );
	if ( $cover ) {
		$ids[] = $cover;
	}
	foreach ( explode( ',', (string) get_post_meta( $post_id, '_js_project_gallery', true ) ) as $id ) {
		$id = absint( $id );
		if ( $id && ! in_array( $id, $ids, true ) && wp_attachment_is_image( $id ) ) {
			$ids[] = $id;
		}
	}
	return $ids;
}

/**
 * Published projects, in the owner's order (Order field), newest first within it.
 */
function jimenez_get_projects( $args = array() ) {
	return get_posts( array_merge( array(
		'post_type'        => JIMENEZ_PROJECT,
		'post_status'      => 'publish',
		'numberposts'      => 200,
		'orderby'          => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
		'suppress_filters' => false,
	), $args ) );
}

/**
 * "Bridgeton · Paver patios · 2026".
 */
function jimenez_project_facts( $post_id ) {
	$facts = array();
	$town  = get_post_meta( $post_id, '_js_project_town', true );
	if ( $town ) {
		$facts[] = $town;
	}
	$terms = get_the_terms( $post_id, JIMENEZ_PROJECT_TYPE );
	if ( $terms && ! is_wp_error( $terms ) ) {
		$facts[] = implode( ', ', wp_list_pluck( $terms, 'name' ) );
	}
	$year = get_post_meta( $post_id, '_js_project_year', true );
	if ( $year ) {
		$facts[] = $year;
	}
	return $facts;
}

/**
 * Alt text for a project photo: the photo's own alt, else the project title and town.
 */
function jimenez_photo_alt( $attachment_id, $post_id ) {
	$alt = trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) );
	if ( $alt ) {
		return $alt;
	}
	$town = get_post_meta( $post_id, '_js_project_town', true );
	return get_the_title( $post_id ) . ( $town ? ', ' . $town : '' );
}

/**
 * One project card.
 */
function jimenez_project_card( $post, $size_class = '' ) {
	$photos = jimenez_project_photos( $post->ID );
	$types  = get_the_terms( $post->ID, JIMENEZ_PROJECT_TYPE );
	$slugs  = ( $types && ! is_wp_error( $types ) ) ? wp_list_pluck( $types, 'slug' ) : array();
	$count  = count( $photos );
	ob_start();
	?>
	<li class="jsp-card <?php echo esc_attr( $size_class ); ?>" data-types="<?php echo esc_attr( implode( ' ', $slugs ) ); ?>">
		<a class="jsp-card__link" href="<?php echo esc_url( get_permalink( $post ) ); ?>">
			<span class="jsp-card__media" data-reveal-img>
				<?php
				if ( $photos ) {
					echo wp_get_attachment_image( $photos[0], 'large', false, array(
						'alt'     => esc_attr( jimenez_photo_alt( $photos[0], $post->ID ) ),
						'sizes'   => '(max-width: 781px) 100vw, (max-width: 1280px) 60vw, 780px',
						'loading' => 'lazy',
						'class'   => 'jsp-card__img',
					) );
				} else {
					echo '<span class="jsp-card__blank" aria-hidden="true"></span>';
				}
				?>
			</span>
			<span class="jsp-card__body">
				<span class="jsp-card__title"><?php echo esc_html( get_the_title( $post ) ); ?></span>
				<span class="jsp-card__facts"><?php echo esc_html( implode( ' · ', jimenez_project_facts( $post->ID ) ) ); ?></span>
				<?php if ( $count > 1 ) : ?>
					<span class="jsp-card__count"><?php echo esc_html( sprintf( '%d photos', $count ) ); ?></span>
				<?php endif; ?>
			</span>
		</a>
	</li>
	<?php
	return ob_get_clean();
}

/* ---------------------------------------------------------------- Front-end assets */

function jimenez_projects_assets() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	$url  = plugins_url( 'assets/', JIMENEZ_CORE_DIR . '/jimenez-core.php' );
	wp_enqueue_style( 'jimenez-projects', $url . 'projects.css', array(), JIMENEZ_CORE_VERSION );
	wp_enqueue_script( 'jimenez-projects', $url . 'projects.js', array(), JIMENEZ_CORE_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
}

/* Block themes render content before wp_head, so load the gallery files on every project and on pages that use the shortcodes. */
add_action( 'wp_enqueue_scripts', function () {
	if ( is_singular( JIMENEZ_PROJECT ) ) {
		jimenez_projects_assets();
		return;
	}
	if ( is_singular() ) {
		$content = (string) get_post_field( 'post_content', get_queried_object_id() );
		if ( preg_match( '/\[jimenez_(projects|featured_projects|project_gallery|before_after)|js-photo-slot/', $content ) ) {
			jimenez_projects_assets();
		}
	}
} );

/* ---------------------------------------------------------------- Shortcodes */

add_shortcode( 'jimenez_projects', function () {
	jimenez_projects_assets();
	$projects = jimenez_get_projects();
	$active   = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification -- read-only filter.

	if ( ! $projects ) {
		$out = '<div class="jsp-empty-state"><p class="jsp-empty-state__title">New projects are on their way.</p><p>We are photographing recent patios, walls and outdoor kitchens. Ask us for photos of jobs near you, or book a free site visit and see the work in person.</p></div>';
		if ( current_user_can( 'edit_posts' ) ) {
			$out .= '<p class="jsp-editor-hint"><a href="' . esc_url( admin_url( 'post-new.php?post_type=' . JIMENEZ_PROJECT ) ) . '">Add your first project</a> (only you see this link)</p>';
		}
		return $out;
	}

	// Filter chips: only types that have projects.
	$counts = array();
	foreach ( $projects as $p ) {
		$terms = get_the_terms( $p->ID, JIMENEZ_PROJECT_TYPE );
		if ( $terms && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $t ) {
				$counts[ $t->slug ] = isset( $counts[ $t->slug ] ) ? array( $t->name, $counts[ $t->slug ][1] + 1 ) : array( $t->name, 1 );
			}
		}
	}
	if ( 'all' !== $active && ! isset( $counts[ $active ] ) ) {
		$active = 'all';
	}
	$base = get_permalink();

	ob_start();
	?>
	<div class="jsp" data-jsp>
		<?php if ( count( $counts ) > 1 ) : ?>
			<div class="jsp-filters" role="group" aria-label="Show projects by type">
				<a class="jsp-chip" href="<?php echo esc_url( $base ); ?>#projects" data-filter="all" aria-pressed="<?php echo 'all' === $active ? 'true' : 'false'; ?>">All <span class="jsp-chip__n"><?php echo esc_html( count( $projects ) ); ?></span></a>
				<?php foreach ( $counts as $slug => $c ) : ?>
					<a class="jsp-chip" href="<?php echo esc_url( add_query_arg( 'type', $slug, $base ) ); ?>#projects" data-filter="<?php echo esc_attr( $slug ); ?>" aria-pressed="<?php echo $active === $slug ? 'true' : 'false'; ?>"><?php echo esc_html( $c[0] ); ?> <span class="jsp-chip__n"><?php echo esc_html( $c[1] ); ?></span></a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<p class="jsp-status" aria-live="polite" data-jsp-status></p>
		<ul class="jsp-grid" id="projects">
			<?php
			$sizes   = array( 'is-lg', 'is-md', 'is-sm', 'is-sm', 'is-sm' );
			$visible = 0;
			foreach ( $projects as $p ) {
				$show = true;
				if ( 'all' !== $active ) {
					$types = get_the_terms( $p->ID, JIMENEZ_PROJECT_TYPE );
					$slugs = ( $types && ! is_wp_error( $types ) ) ? wp_list_pluck( $types, 'slug' ) : array();
					$show  = in_array( $active, $slugs, true );
				}
				$card = jimenez_project_card( $p, $show ? $sizes[ $visible % 5 ] : '' );
				if ( $show ) {
					$visible++;
				} else {
					$card = str_replace( '<li class="jsp-card', '<li hidden class="jsp-card', $card );
				}
				echo $card; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in jimenez_project_card().
			}
			?>
		</ul>
	</div>
	<?php
	return ob_get_clean();
} );

add_shortcode( 'jimenez_featured_projects', function ( $atts ) {
	$atts    = shortcode_atts( array( 'count' => 3, 'exclude' => '', 'title' => '' ), $atts );
	$exclude = array();
	if ( 'current' === $atts['exclude'] && is_singular() ) {
		$exclude[] = get_queried_object_id();
	}
	$featured = jimenez_get_projects( array( 'numberposts' => (int) $atts['count'], 'post__not_in' => $exclude, 'meta_key' => '_js_project_featured', 'meta_value' => '1' ) );
	if ( count( $featured ) < (int) $atts['count'] ) {
		$more     = jimenez_get_projects( array( 'numberposts' => (int) $atts['count'] - count( $featured ), 'post__not_in' => array_merge( $exclude, wp_list_pluck( $featured, 'ID' ) ) ) );
		$featured = array_merge( $featured, $more );
	}
	if ( ! $featured ) {
		return '';
	}
	jimenez_projects_assets();
	$out = '<div class="jsp jsp--row">';
	if ( $atts['title'] ) {
		$out .= '<h2 class="jsp-row-title">' . esc_html( $atts['title'] ) . '</h2>';
	}
	$out .= '<ul class="jsp-grid jsp-grid--row">';
	foreach ( $featured as $p ) {
		$out .= jimenez_project_card( $p );
	}
	return $out . '</ul><p class="jsp-row-more"><a class="jsp-more-link" href="' . esc_url( home_url( '/projects/' ) ) . '">See all projects</a></p></div>';
} );

add_shortcode( 'jimenez_project_meta', function () {
	if ( ! is_singular( JIMENEZ_PROJECT ) ) {
		return '';
	}
	$facts = jimenez_project_facts( get_queried_object_id() );
	if ( ! $facts ) {
		return '';
	}
	$out = '<ul class="jsp-facts">';
	foreach ( $facts as $fact ) {
		$out .= '<li>' . ( 'Paver patios' === $fact ? '<a href="' . esc_url( home_url( '/services/paver-patios/' ) ) . '" style="color:inherit">Paver patios</a>' : esc_html( $fact ) ) . '</li>';
	}
	return $out . '</ul>';
} );

add_shortcode( 'jimenez_project_gallery', function () {
	if ( ! is_singular( JIMENEZ_PROJECT ) ) {
		return '';
	}
	$post_id = get_queried_object_id();
	$photos  = jimenez_project_photos( $post_id );
	if ( ! $photos ) {
		return current_user_can( 'edit_post', $post_id ) ? '<p class="jsp-editor-hint"><a href="' . esc_url( get_edit_post_link( $post_id ) ) . '">Add photos to this project</a> (only you see this link)</p>' : '';
	}
	jimenez_projects_assets();
	$out = '<ul class="jsp-gallery" data-lightbox-group="project-' . esc_attr( $post_id ) . '">';
	foreach ( $photos as $i => $id ) {
		$full = wp_get_attachment_image_src( $id, 'full' );
		$alt  = jimenez_photo_alt( $id, $post_id );
		$out .= '<li class="jsp-gallery__item' . ( 0 === $i % 5 ? ' is-wide' : '' ) . '"><a class="jsp-gallery__link" data-reveal-img href="' . esc_url( $full[0] ) . '" data-lightbox data-width="' . esc_attr( $full[1] ) . '" data-height="' . esc_attr( $full[2] ) . '" data-srcset="' . esc_attr( (string) wp_get_attachment_image_srcset( $id, 'full' ) ) . '" aria-label="' . esc_attr( sprintf( 'Open photo %1$d of %2$d: %3$s', $i + 1, count( $photos ), $alt ) ) . '">' .
			wp_get_attachment_image( $id, 'large', false, array( 'alt' => esc_attr( $alt ), 'loading' => $i < 2 ? 'eager' : 'lazy', 'sizes' => '(max-width: 781px) 100vw, 640px', 'class' => 'jsp-gallery__img' ) ) .
			'</a></li>';
	}
	return $out . '</ul>';
} );

add_shortcode( 'jimenez_before_after', function () {
	if ( ! is_singular( JIMENEZ_PROJECT ) ) {
		return '';
	}
	$post_id = get_queried_object_id();
	$before  = (int) get_post_meta( $post_id, '_js_project_before', true );
	$after   = (int) get_post_meta( $post_id, '_js_project_after', true );
	if ( ! $before || ! $after || ! wp_attachment_is_image( $before ) || ! wp_attachment_is_image( $after ) ) {
		return '';
	}
	jimenez_projects_assets();
	$title = get_the_title( $post_id );
	$id    = 'jsp-ba-' . $post_id;
	return '<figure class="jsp-ba" data-ba style="--pos:50%">' .
		'<div class="jsp-ba__frame">' .
		wp_get_attachment_image( $after, 'jimenez-xl', false, array( 'class' => 'jsp-ba__img jsp-ba__after', 'alt' => esc_attr( 'After: ' . $title ), 'loading' => 'lazy', 'sizes' => '(max-width: 1280px) 100vw, 1240px' ) ) .
		'<div class="jsp-ba__before">' . wp_get_attachment_image( $before, 'jimenez-xl', false, array( 'class' => 'jsp-ba__img', 'alt' => esc_attr( 'Before: ' . $title ), 'loading' => 'lazy', 'sizes' => '(max-width: 1280px) 100vw, 1240px' ) ) . '</div>' .
		'<span class="jsp-ba__tag jsp-ba__tag--before" aria-hidden="true">Before</span><span class="jsp-ba__tag jsp-ba__tag--after" aria-hidden="true">After</span>' .
		'<span class="jsp-ba__handle" aria-hidden="true"></span>' .
		'</div>' .
		'<label class="screen-reader-text" for="' . esc_attr( $id ) . '">Slide to compare before and after</label>' .
		'<input class="jsp-ba__range" id="' . esc_attr( $id ) . '" type="range" min="0" max="100" value="50" step="1">' .
		'</figure>';
} );

/* ---------------------------------------------------------------- Photo slots in page content */

/**
 * Pick a project photo for a slot label such as "Photo: paver patio in Vineland".
 * Returns [attachment_id, project_post] or null. Never repeats a photo on one page.
 */
function jimenez_match_slot( $label ) {
	static $used = array();
	static $projects = null;
	if ( null === $projects ) {
		$projects = array();
		foreach ( jimenez_get_projects() as $p ) {
			$photos = jimenez_project_photos( $p->ID );
			if ( ! $photos ) {
				continue;
			}
			$terms      = get_the_terms( $p->ID, JIMENEZ_PROJECT_TYPE );
			$projects[] = array(
				'post'     => $p,
				'photos'   => $photos,
				'types'    => ( $terms && ! is_wp_error( $terms ) ) ? wp_list_pluck( $terms, 'slug' ) : array(),
				'town'     => strtolower( (string) get_post_meta( $p->ID, '_js_project_town', true ) ),
				'featured' => (bool) get_post_meta( $p->ID, '_js_project_featured', true ),
			);
		}
	}
	if ( ! $projects ) {
		return null;
	}
	$text = ' ' . strtolower( preg_replace( '/^\s*photo:\s*/i', '', $label ) ) . ' ';

	$wanted = array();
	foreach ( jimenez_project_types() as $slug => $type ) {
		foreach ( $type[1] as $word ) {
			if ( false !== strpos( $text, $word ) ) {
				$wanted[] = $slug;
				break;
			}
		}
	}

	if ( in_array( 'pool-decks', $wanted, true ) ) {
		$wanted = array_values( array_diff( $wanted, array( 'decks' ) ) ); // "Pool deck" is not a wooden deck.
	}

	$best = null;
	$best_score = -1;
	foreach ( $projects as $i => $proj ) {
		$free = array_values( array_diff( $proj['photos'], $used ) );
		if ( ! $free ) {
			continue;
		}
		$type_match = (bool) array_intersect( $wanted, $proj['types'] );
		if ( $wanted && ! $type_match ) {
			continue; // A patio page never borrows a pool deck.
		}
		$score  = $type_match ? 4 : 0;
		$score += ( $proj['town'] && false !== strpos( $text, $proj['town'] ) ) ? 2 : 0;
		$score += $proj['featured'] ? 1 : 0;
		$score -= $i * 0.01; // Owner's order breaks ties.
		if ( $score > $best_score ) {
			$best_score = $score;
			$best       = array( $free[0], $proj['post'] );
		}
	}
	if ( $best ) {
		$used[] = $best[0];
	}
	return $best;
}

add_filter( 'render_block', function ( $html, $block ) {
	if ( 'core/group' !== $block['blockName'] || empty( $block['attrs']['className'] ) || false === strpos( $block['attrs']['className'], 'js-photo-slot' ) ) {
		return $html;
	}
	$label = trim( wp_strip_all_tags( $html ) );
	$tall  = false !== strpos( $block['attrs']['className'], 'is-tall' );
	$match = jimenez_match_slot( $label );
	if ( $match ) {
		list( $id, $project ) = $match;
		return '<figure class="js-photo-slot has-photo' . ( $tall ? ' is-tall' : '' ) . '"><a class="js-photo-link" href="' . esc_url( get_permalink( $project ) ) . '" data-reveal-img aria-label="' . esc_attr( 'See the project: ' . get_the_title( $project ) ) . '">' .
			wp_get_attachment_image( $id, 'large', false, array( 'alt' => esc_attr( jimenez_photo_alt( $id, $project->ID ) ), 'loading' => 'lazy', 'sizes' => '(max-width: 781px) 100vw, 50vw' ) ) .
			'</a></figure>';
	}
	// No matching project yet: a quiet brand panel. Editors see what belongs here.
	$hint = '';
	if ( current_user_can( 'edit_posts' ) ) {
		$hint = '<a class="js-slot-hint" href="' . esc_url( admin_url( 'post-new.php?post_type=' . JIMENEZ_PROJECT ) ) . '">' . esc_html( preg_replace( '/^photo:\s*/i', 'Add a project photo: ', $label ) ) . '</a>';
	}
	return '<div class="js-photo-slot is-empty' . ( $tall ? ' is-tall' : '' ) . '" aria-hidden="' . ( $hint ? 'false' : 'true' ) . '">' . $hint . '</div>';
}, 10, 2 );

/* Page heroes take a matching project photo behind the glass, once the owner has one. */
add_filter( 'render_block', function ( $html, $block ) {
	// The Jimenez Scapez theme draws its own banner and drops this photo, so don't use one up there.
	if ( function_exists( 'jimenez_theme_scene' ) ) {
		return $html;
	}
	static $done = false;
	if ( $done || 'core/group' !== $block['blockName'] || empty( $block['attrs']['className'] ) || ! preg_match( '/(^|\s)js-hero(\s|$)/', $block['attrs']['className'] ) || ! is_singular( 'page' ) ) {
		return $html;
	}
	$done    = true;
	$page_id = get_queried_object_id();
	$label   = is_front_page() ? '' : get_the_title( $page_id ) . ' ' . get_post_meta( $page_id, '_jimenez_service', true ) . ' ' . get_post_meta( $page_id, '_jimenez_area', true );
	$match   = jimenez_match_slot( $label );
	if ( ! $match ) {
		return $html;
	}
	$img = wp_get_attachment_image( $match[0], 'jimenez-xl', false, array( 'alt' => '', 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async', 'sizes' => '100vw' ) );
	if ( ! $img ) {
		return $html;
	}
	$media = '<figure class="js-hero-media" aria-hidden="true">' . $img . '</figure>';
	return preg_replace( '/^(\s*<div\b[^>]*class="[^"]*)js-hero([^"]*"[^>]*>)/', '$1js-hero has-media$2' . $media, $html, 1 );
}, 9, 2 );

/* ---------------------------------------------------------------- Notes to the owner stay private */

add_filter( 'render_block', function ( $html, $block ) {
	if ( false === strpos( $html, 'js-confirm' ) || current_user_can( 'edit_pages' ) ) {
		return $html;
	}
	$html = preg_replace( '#<(span|p) class="js-confirm">.*?</\1>#s', '', $html );
	if ( 'core/paragraph' === $block['blockName'] && '' === trim( html_entity_decode( wp_strip_all_tags( $html ) ), " \t\n\r\0\x0B\xC2\xA0" ) ) {
		return '';
	}
	return $html;
}, 9, 2 );

/* ---------------------------------------------------------------- Dashboard: the photo manager */

// Projects open in the one-page classic editor: title, story, cover photo, types and the photo
// manager all on one screen. The block editor folds the photo manager into a collapsed drawer.
add_filter( 'use_block_editor_for_post_type', function ( $use, $post_type ) {
	return JIMENEZ_PROJECT === $post_type ? false : $use;
}, 10, 2 );

add_action( 'add_meta_boxes_' . JIMENEZ_PROJECT, function () {
	add_meta_box( 'jimenez-project', 'Project photos and details', 'jimenez_project_box', JIMENEZ_PROJECT, 'normal', 'high' );
} );

function jimenez_project_box( $post ) {
	wp_nonce_field( 'jimenez_project_save', 'jimenez_project_nonce' );
	$gallery = array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $post->ID, '_js_project_gallery', true ) ) ) );
	$before  = (int) get_post_meta( $post->ID, '_js_project_before', true );
	$after   = (int) get_post_meta( $post->ID, '_js_project_after', true );
	?>
	<div class="jsp-admin">
		<p class="jsp-admin__intro">Set a <strong>cover photo</strong> in the sidebar (it leads the project and fills photo spots on matching service and town pages). Add the rest below, then drag to reorder.</p>

		<h3 class="jsp-admin__h">Gallery photos</h3>
		<input type="hidden" name="_js_project_gallery" id="jsp-gallery-ids" value="<?php echo esc_attr( implode( ',', $gallery ) ); ?>">
		<ul class="jsp-admin__thumbs" id="jsp-gallery-thumbs">
			<?php foreach ( $gallery as $id ) : ?>
				<?php if ( wp_attachment_is_image( $id ) ) : ?>
					<li data-id="<?php echo esc_attr( $id ); ?>"><?php echo wp_get_attachment_image( $id, 'thumbnail' ); ?><button type="button" class="jsp-admin__remove" aria-label="Remove this photo">&times;</button></li>
				<?php endif; ?>
			<?php endforeach; ?>
		</ul>
		<p><button type="button" class="button button-primary" id="jsp-gallery-add">Add photos</button> <span class="description">Select several at once. JPG, PNG or WebP. Photos from your phone are fine; WordPress resizes them.</span></p>

		<h3 class="jsp-admin__h">Details</h3>
		<p class="jsp-admin__row">
			<label>Town <input type="text" name="_js_project_town" value="<?php echo esc_attr( get_post_meta( $post->ID, '_js_project_town', true ) ); ?>" placeholder="Vineland" class="regular-text"></label>
			<label>Year finished <input type="text" name="_js_project_year" value="<?php echo esc_attr( get_post_meta( $post->ID, '_js_project_year', true ) ); ?>" placeholder="<?php echo esc_attr( gmdate( 'Y' ) ); ?>" inputmode="numeric" maxlength="4" size="6"></label>
		</p>
		<p><label><input type="checkbox" name="_js_project_featured" value="1" <?php checked( (bool) get_post_meta( $post->ID, '_js_project_featured', true ) ); ?>> Feature this project (shown first under "More projects")</label></p>
		<p class="description">Pick the project type in the sidebar under <strong>Project types</strong>; it drives the filters on the Projects page and which pages use the photos.</p>

		<h3 class="jsp-admin__h">Before and after <span class="description">(optional)</span></h3>
		<div class="jsp-admin__ba">
			<?php foreach ( array( 'before' => $before, 'after' => $after ) as $key => $id ) : ?>
				<div class="jsp-admin__slot" data-slot="<?php echo esc_attr( $key ); ?>">
					<input type="hidden" name="_js_project_<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $id ? $id : '' ); ?>">
					<div class="jsp-admin__preview"><?php echo $id ? wp_get_attachment_image( $id, 'thumbnail' ) : ''; ?></div>
					<button type="button" class="button jsp-admin__pick"><?php echo esc_html( 'before' === $key ? 'Choose before photo' : 'Choose after photo' ); ?></button>
					<button type="button" class="button-link jsp-admin__clear"<?php echo $id ? '' : ' hidden'; ?>>Remove</button>
				</div>
			<?php endforeach; ?>
		</div>
		<p class="description">Take both from the same spot. The project page shows a slider when both are set.</p>
	</div>
	<?php
}

add_action( 'save_post_' . JIMENEZ_PROJECT, function ( $post_id ) {
	if ( ! isset( $_POST['jimenez_project_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['jimenez_project_nonce'] ) ), 'jimenez_project_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$ids = array();
	foreach ( explode( ',', isset( $_POST['_js_project_gallery'] ) ? sanitize_text_field( wp_unslash( $_POST['_js_project_gallery'] ) ) : '' ) as $id ) {
		$id = absint( $id );
		if ( $id && wp_attachment_is_image( $id ) && ! in_array( $id, $ids, true ) ) {
			$ids[] = $id;
		}
	}
	update_post_meta( $post_id, '_js_project_gallery', implode( ',', $ids ) );
	update_post_meta( $post_id, '_js_project_town', isset( $_POST['_js_project_town'] ) ? sanitize_text_field( wp_unslash( $_POST['_js_project_town'] ) ) : '' );
	$year = isset( $_POST['_js_project_year'] ) ? preg_replace( '/\D/', '', sanitize_text_field( wp_unslash( $_POST['_js_project_year'] ) ) ) : '';
	update_post_meta( $post_id, '_js_project_year', substr( $year, 0, 4 ) );
	update_post_meta( $post_id, '_js_project_featured', ! empty( $_POST['_js_project_featured'] ) );
	foreach ( array( 'before', 'after' ) as $key ) {
		$id = isset( $_POST[ '_js_project_' . $key ] ) ? absint( $_POST[ '_js_project_' . $key ] ) : 0;
		update_post_meta( $post_id, '_js_project_' . $key, ( $id && wp_attachment_is_image( $id ) ) ? $id : 0 );
	}
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || JIMENEZ_PROJECT !== $screen->post_type ) {
		return;
	}
	$url = plugins_url( 'assets/', JIMENEZ_CORE_DIR . '/jimenez-core.php' );
	wp_enqueue_style( 'jimenez-projects-admin', $url . 'projects-admin.css', array(), JIMENEZ_CORE_VERSION );
	if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		wp_enqueue_media();
		wp_enqueue_script( 'jimenez-projects-admin', $url . 'projects-admin.js', array( 'jquery', 'jquery-ui-sortable' ), JIMENEZ_CORE_VERSION, true );
	}
} );

/* The project list: cover thumbnail, town, photo count, featured. */
add_filter( 'manage_' . JIMENEZ_PROJECT . '_posts_columns', function ( $cols ) {
	$new = array();
	foreach ( $cols as $key => $label ) {
		if ( 'title' === $key ) {
			$new['jsp_cover'] = '<span class="screen-reader-text">Cover</span>';
		}
		$new[ $key ] = $label;
		if ( 'title' === $key ) {
			$new['jsp_town']   = 'Town';
			$new['jsp_photos'] = 'Photos';
		}
	}
	return $new;
} );

add_action( 'manage_' . JIMENEZ_PROJECT . '_posts_custom_column', function ( $col, $post_id ) {
	if ( 'jsp_cover' === $col ) {
		echo get_the_post_thumbnail( $post_id, array( 64, 64 ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	} elseif ( 'jsp_town' === $col ) {
		echo esc_html( get_post_meta( $post_id, '_js_project_town', true ) );
	} elseif ( 'jsp_photos' === $col ) {
		$n = count( jimenez_project_photos( $post_id ) );
		echo esc_html( $n ) . ( get_post_meta( $post_id, '_js_project_featured', true ) ? ' <span class="jsp-admin__star" title="Featured">★</span>' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}, 10, 2 );

/* A nudge on the dashboard until the first project is in. */
add_action( 'admin_notices', function () {
	$screen = get_current_screen();
	if ( ! current_user_can( 'edit_posts' ) || ! $screen || ! in_array( $screen->id, array( 'dashboard', 'edit-page' ), true ) ) {
		return;
	}
	$count = wp_count_posts( JIMENEZ_PROJECT );
	if ( $count && ( (int) $count->publish + (int) $count->draft ) > 0 ) {
		return;
	}
	printf( '<div class="notice notice-info"><p><strong>Show your work:</strong> add a project with a few photos. It appears on the Projects page and fills the photo spots on matching service and town pages. <a class="button button-primary" href="%s">Add your first project</a></p></div>', esc_url( admin_url( 'post-new.php?post_type=' . JIMENEZ_PROJECT ) ) );
} );

/* Projects join the sitemap and breadcrumbs as children of the Projects page. */
add_filter( 'jimenez_breadcrumb_trail', function ( $trail ) {
	if ( is_singular( JIMENEZ_PROJECT ) ) {
		$page = get_page_by_path( 'projects' );
		if ( $page ) {
			array_splice( $trail, 1, 0, array( array( get_the_title( $page ), get_permalink( $page ) ) ) );
		}
	}
	return $trail;
} );
