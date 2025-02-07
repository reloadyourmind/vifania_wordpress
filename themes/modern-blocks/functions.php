<?php
/**
 * Functions and definitions
 *
 * @package Modern Blocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit( 'Direct script access denied.' );
}

define( 'MODERNBLOCKS_VERSION', '1.0.1' );
define( 'MODERNBLOCKS_DIR', rtrim( get_template_directory(), '/' ) );
/**
 * Theme setup.
 *
 * @since 1.0.0
 */
function modernblocks_setup(): void {
	// Add default posts and comments RSS feed links to head.
	add_theme_support( 'automatic-feed-links' );

	// Let WordPress manage the document title.
	add_theme_support( 'title-tag' );

	// Enable support for Post Thumbnails.
	add_theme_support( 'post-thumbnails' );

	// Admin editor styles.
	add_theme_support( 'editor-styles' );

	// Switch default core markup for different forms to output valid HTML5.
	add_theme_support( 'html5', array( 'comment-form', 'comment-list' ) );

	// Add support for responsive embeds.
	add_theme_support( 'responsive-embeds' );

	// Add theme support for selective refresh for widgets.
	add_theme_support( 'customize-selective-refresh-widgets' );

	// Enable block styles.
	add_theme_support( 'wp-block-styles' );

	// Enqueue editor styles.
	add_editor_style();
}

add_action( 'after_setup_theme', 'modernblocks_setup' );

/**
 * Enqueue scripts and styles.
 *
 * @since 1.0.0
 */
function modernblocks_scripts(): void {
	wp_enqueue_style( 'modernblocks-style', get_stylesheet_uri(), array(), MODERNBLOCKS_VERSION );
	wp_style_add_data( 'modernblocks-style', 'rtl', 'replace' );
}

add_action( 'wp_enqueue_scripts', 'modernblocks_scripts' );

/**
 * Register block patterns category.
 *
 * @since 1.0.0
 */
function modernblocks_register_block_patterns_category(): void {
	register_block_pattern_category(
		'modernblocks',
		array(
			'label' => esc_html__( 'Modernblocks', 'modern-blocks' ),
		)
	);
}

add_action( 'init', 'modernblocks_register_block_patterns_category', 9 );

/**
 * Register block styles.
 *
 * @since 1.0.0
 */
function modernblocks_register_block_styles(): void {
	$block_styles = array(
		'core/list'      => array(
			'checklist'        => esc_html__( 'Checklist', 'modern-blocks' ),
			'checklist-circle' => esc_html__( 'Checklist Circle', 'modern-blocks' ),
			'square'           => esc_html__( 'Square', 'modern-blocks' ),
			'none'             => esc_html__( 'None', 'modern-blocks' ),
		),
		'core/separator' => array(
			'dotted'         => esc_html__( 'Dotted', 'modern-blocks' ),
			'wide-thin-line' => esc_html__( 'Wide Thin Line', 'modern-blocks' ),
			'left-aligned'   => esc_html__( 'Left Aligned', 'modern-blocks' ),
			'right-aligned'  => esc_html__( 'Right Aligned', 'modern-blocks' ),
		),
	);

	foreach ( $block_styles as $block => $styles ) {
		foreach ( $styles as $style_name => $style_label ) {
			register_block_style(
				$block,
				array(
					'name'  => $style_name,
					'label' => $style_label,
				)
			);
		}
	}
}

add_action( 'init', 'modernblocks_register_block_styles' );

function register_event_post_type(): void {
    $labels = array(
        'name' => 'Мероприятия',
        'singular_name' => 'Мероприятие',
        'add_new_item' => 'Добавить',
        'edit_item' => 'Редактировать',
        'new_item' => 'Новое мероприятие',
        'view_item' => 'Посмотреть',
        'all_items' => 'Все мероприятия',
    );
    $args = array(
        'label' => __( 'Мероприятие', 'textdomain' ),
		'description' => __( '', 'textdomain' ),
		'labels' => $labels,
        'menu_icon' => 'dashicons-schedule',
		'taxonomies' => array(),
		'public' => true,
		'show_ui' => true,
		'show_in_menu' => true,
		'menu_position' => 5,
		'show_in_admin_bar' => true,
		'show_in_nav_menus' => true,
		'can_export' => true,
		'has_archive' => true,
		'hierarchical' => false,
		'exclude_from_search' => false,
		'show_in_rest' => true,
		'publicly_queryable' => true,
		'capability_type' => 'post',
        'rest_base' => 'events',
        'rewrite' => true,
        'supports' => array('title', 'editor', 'custom-fields'),
    );
    register_post_type('event', $args);
}
add_action('init', 'register_event_post_type');

function register_event_meta_fields(): void {
    register_post_meta('event', 'event_date', array(
        'type' => 'string',
        'description' => 'Дата',
        'single' => true,
        'show_in_rest' => true,
        'supports' => array('title', 'editor', 'custom-fields'),

    ));

    register_post_meta('event', 'event_time', array(
        'type' => 'string',
        'description' => 'Время',
        'single' => true,
        'show_in_rest' => true,
        'supports' => array('title', 'editor', 'custom-fields'),
    ));

    register_post_meta('event', 'event_location', array(
        'type' => 'string',
        'description' => 'Место',
        'single' => true,
        'show_in_rest' => true,
        'supports' => array('title', 'editor', 'custom-fields'),

    ));

    register_post_meta('event', 'background_color', array(
        'type' => 'string',
        'description' => 'Цвет фона',
        'single' => true,
        'show_in_rest' => true,
        'supports' => array('title', 'editor', 'custom-fields'),

    ));
}
add_action('init', 'register_event_meta_fields');

function get_filtered_events( $data ): array {
    $meta_query = array();

    if ( isset($data['event_date']) ) {
        $meta_query[] = array(
            'key' => 'event_date',
            'value' => $data['event_date'],
            'compare' => '='
        );
    }

    $query_args = array(
        'post_type' => 'event',
        'meta_query' => $meta_query,
    );

    $query = new WP_Query($query_args);

    $events = array();
    foreach ($query->posts as $post) {
        $events[] = array(
            'id' => $post->ID,
            'title' => $post->post_title,
            'content' => $post->post_content,
            'meta' => array(
                'event_date' => get_post_meta($post->ID, 'event_date', true),
                'event_time' => get_post_meta($post->ID, 'event_time', true),
                'event_location' => get_post_meta($post->ID, 'event_location', true),
                'background_color' => get_post_meta($post->ID, 'background_color', true),
            ),
        );
    }

    return $events;
}

function register_custom_event_routes(): void {
    register_rest_route('vifania/v1', '/events', array(
        'methods' => 'GET',
        'callback' => 'get_filtered_events',
    ));
}
add_action('rest_api_init', 'register_custom_event_routes');

function event_meta_box_setup(): void {
    add_meta_box(
        'event_meta_box',         // Unique ID
        'Детали мероприятия',          // Box title
        'event_meta_box_callback', // Content callback
        'event',                  // Post type
        'normal',                 // Context
        'high'                    // Priority
    );
}
add_action('add_meta_boxes', 'event_meta_box_setup');

function event_meta_box_callback($post): void {
    // Retrieve current meta values
    $event_date = get_post_meta($post->ID, 'event_date', true);
    $event_time = get_post_meta($post->ID, 'event_time', true);
    $event_location = get_post_meta($post->ID, 'event_location', true);
    $background_color = get_post_meta($post->ID, 'background_color', true);
    $recurring_event = get_post_meta($post->ID, 'recurring_event', true);

    // Nonce field for security
    wp_nonce_field('save_event_meta_box_data', 'event_meta_box_nonce');

    // Display fields
    echo '<p><label for="event_date">Дата:</label></p>';
    echo '<input type="date" id="event_date" name="event_date" value="' . esc_attr($event_date) . '" />';

    echo '<p><label for="event_time">Время:</label></p>';
    echo '<input type="time" id="event_time" name="event_time" value="' . esc_attr($event_time) . '" />';

    echo '<p><label for="event_location">Место:</label></p>';
    echo '<input type="text" id="event_location" name="event_location" value="' . esc_attr($event_location) . '" />';

    echo '<p><label for="background_color">Цвет фона:</label></p>';
    echo '<input type="text" id="background_color" name="background_color" value="' . esc_attr($background_color) . '" class="color-field" />';
    echo '<script>
        jQuery(document).ready(function($) {
            $(".color-field").wpColorPicker();
        });
    </script>';

    echo '<p><label for="recurring_event">Повторяющееся событие:</label></p>';
    echo '<p><input type="checkbox" id="recurring_event" name="recurring_event" value="' . esc_attr($recurring_event) . '/></p>';
}

add_action( 'admin_enqueue_scripts', 'wp_enqueue_color_picker' );
function wp_enqueue_color_picker( $hook_suffix ): void {
    wp_enqueue_style( 'wp-color-picker' );
    wp_enqueue_script( 'wp-color-picker');
}

function save_event_meta_box_data($post_id): void {
    // Verify nonce
    if (!isset($_POST['event_meta_box_nonce']) || !wp_verify_nonce($_POST['event_meta_box_nonce'], 'save_event_meta_box_data')) {
        return;
    }

    // Check if auto-save or non-authorized action
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    // Save meta fields
    if (isset($_POST['event_date'])) {
        update_post_meta($post_id, 'event_date', sanitize_text_field($_POST['event_date']));
    }

    if (isset($_POST['event_time'])) {
        update_post_meta($post_id, 'event_time', sanitize_text_field($_POST['event_time']));
    }

    if (isset($_POST['background_color'])) {
        update_post_meta($post_id, 'background_color', sanitize_text_field($_POST['background_color']));
    }

    if (isset($_POST['event_location'])) {
        update_post_meta($post_id, 'event_location', sanitize_text_field($_POST['event_location']));
    }

    if (isset($_POST['recurring_event'])) {
        update_post_meta($post_id, 'recurring_event', sanitize_text_field($_POST['recurring_event']));
    }
}
add_action('save_post', 'save_event_meta_box_data');

