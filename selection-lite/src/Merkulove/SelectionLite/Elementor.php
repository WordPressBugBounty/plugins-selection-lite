<?php
/**
 * Selection Lite
 * Carefully selected Elementor addons bundle, for building the most awesome websites
 *
 * @encoding        UTF-8
 * @version         1.18
 * @copyright       (C) 2018-2026 Merkulove ( https://merkulov.design/ ). All rights reserved.
 * @license         GPLv3
 * @contributors    merkulove, vladcherviakov, phoenixmkua, podolianochka, viktorialev01
 * @support         help@merkulov.design
 **/

namespace Merkulove\SelectionLite;

/** Exit if accessed directly. */
if ( ! defined( 'ABSPATH' ) ) {
	header( 'Status: 403 Forbidden' );
	header( 'HTTP/1.1 403 Forbidden' );
	exit;
}

use Merkulove\SelectionLite\Unity\Settings;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Merkulove\SelectionLite\Unity\Plugin;

/**
 * Class to implement Elementor Widget.
 *
 * @since 1.0
 *
 **/
final class Elementor {

	/**
	 * The one true Elementor.
	 *
	 * @var Elementor
	 **/
	private static $instance;

    /**
     * Setup the Unity.
     *
     * @since  1.0
     * @access public
     *
     * @return void
     **/
    public function setup() {

        /** Define hooks that runs on both the front-end as well as the dashboard. */
	    $this->register_elementor_widgets();

    }

    /**
     * Registers a Elementor Widget.
     *
     * @return void
     * @access public
     **/
    public function register_elementor_widgets() {

        /** Check for basic requirements. */
        $this->initialization();

        /** Elementor widget Editor CSS. */
        add_action( 'elementor/editor/before_enqueue_styles', [$this, 'editor_styles'] );

    }

	/**
	 * Add our css to admin editor.
	 *
	 * @access public
	 **/
	public function editor_styles() {

		wp_enqueue_style( 'mdp-selection-admin', Plugin::get_url() . 'css/elementor-admin' . Plugin::get_suffix() . '.css', [], Plugin::get_version() );

	}

	/**
	 * The init process check for basic requirements and then then run the plugin logic.
	 *
	 * @access public
	 **/
	public function initialization() {

		/** Check if Elementor installed and activated. */
		if ( ! did_action( 'elementor/loaded' ) ) { return; }

		/** Register custom widgets. */
		add_action( 'elementor/widgets/register', [$this, 'register_widgets'] );

	}

	/**
	 * Register new Elementor widgets.
	 *
	 * @access public
     * @since 1.0
     *
     * @return void
     **/
	public function register_widgets( $widgets_manager = null ) {

		if ( ! $widgets_manager instanceof \Elementor\Widgets_Manager ) {
			$widgets_manager = \Elementor\Plugin::instance()->widgets_manager;
		}

		/** @var \Elementor\Widget_Base[] $widgets Widgets to register. */
		$widgets = [];

		/** Load and register Elementor widgets. */
		$path = Plugin::get_path() . 'src/Merkulove/SelectionLite/Elementor/widgets/';

		/** @var array $options Shorthand for options */
		$options = get_option( 'mdp_selection_lite_widgets_settings' );

		/** Get list of the Selection widgets from settings */
		$selection_widgets = is_array( $options ) ? $options : array();

		foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $path ) ) as $filename ) {

			if ( substr( $filename, -4 ) === '.php' ) {

				/** @noinspection PhpIncludeInspection */
				require_once $filename;

				/** Prepare class name from file. */
				$widget_class = $filename->getBasename( '.php' );

				/** @var string $widget_key - Prepare widget key */
				$widget_key = str_replace( '.', '-', $widget_class );
				$widget_key = str_replace( 'graphist-', '', $widget_key );
				$widget_key = str_replace( '-elementor', '', $widget_key );

				/** @var string $widget_class - Prepare widget class name for registration widgets */
				$widget_class = str_replace( '.', '_', $widget_class );

				/** @var string $widget_class Add Namespace. */
				$widget_class = 'Merkulove\SelectionLite\\' . $widget_class;

				/** Register Elementor widgets */
				if ( isset( $options[ $widget_key ] ) ) {

					/** Register widgets with 'ON' status */
					if ( $options[ $widget_key ] === 'on' ) {

						/** Instantiate 'ON' widget. */
						$widgets[] = new $widget_class();

					}

				} else {

					/** Instantiate 'NEW' widget. */
					$widgets[] = new $widget_class();

					$selection_widgets[ $widget_key ] = "on";

				}

			}

		}

		/** Update option if widgets list changed */
		if ( $options !== $selection_widgets ) {

			update_option( 'mdp_selection_lite_widgets_settings', $selection_widgets );

		}

		/** Sort our widgets inside Category and register them in Elementor. */
		foreach ( $this->sort_widgets( $widgets ) as $widget ) {
			$widgets_manager->register( $widget );
		}

	}

	/**
	 * Sort our widgets by mdp_order, then by name.
	 *
	 * Only the plugin's own widgets are sorted. Widgets of Elementor and other
	 * plugins are left untouched: unregistering and re-creating them without
	 * their constructor arguments breaks some of them (Elementor promotion
	 * widgets, Trustindex, WordPress widgets).
	 *
	 * @access private
	 * @since 1.18
	 *
	 * @param \Elementor\Widget_Base[] $widgets
	 *
	 * @return \Elementor\Widget_Base[]
	 **/
	private function sort_widgets( array $widgets ) {

		usort( $widgets, function ( $a, $b ) {

			$order_a = property_exists( $a, 'mdp_order' ) ? (int) $a->mdp_order : 0;
			$order_b = property_exists( $b, 'mdp_order' ) ? (int) $b->mdp_order : 0;

			if ( $order_a !== $order_b ) {
				return $order_a <=> $order_b;
			}

			return strcmp( $a->get_name(), $b->get_name() );

		} );

		return $widgets;

	}

	/**
	 * Main Elementor Instance.
	 *
	 * Insures that only one instance of Elementor exists in memory at any one time.
	 *
	 * @static
     *
	 * @return Elementor
	 **/
	public static function get_instance() {

		if ( ! isset( self::$instance ) && ! ( self::$instance instanceof self ) ) {

			self::$instance = new self;

		}

		return self::$instance;

	}

}
