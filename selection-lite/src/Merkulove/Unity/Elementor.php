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

namespace Merkulove\SelectionLite\Unity;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/** Exit if accessed directly. */
if ( ! defined( 'ABSPATH' ) ) {
	header( 'Status: 403 Forbidden' );
	header( 'HTTP/1.1 403 Forbidden' );
	exit;
}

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

        /** Check if Elementor installed and activated. */
        if ( ! did_action( 'elementor/loaded' ) ) { return; }

        /** Register custom widgets. */
        add_action( 'elementor/widgets/register', [ $this, 'register_widgets' ] );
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

		/** Load our Elementor widgets. */
		$path = Plugin::get_path() . 'src/Merkulove/SelectionLite/Elementor/widgets/';

		$widgets = [];
		foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $path ) ) as $filename ) {

			if ( substr( $filename, -4 ) !== '.php' ) { continue; }

			/** @noinspection PhpIncludeInspection */
			require_once $filename;

			/** Prepare class name from file and add Namespace. */
			$widget_class = 'Merkulove\SelectionLite\\' . str_replace( '.', '_', $filename->getBasename( '.php' ) );

			if ( ! class_exists( $widget_class ) ) { continue; }

			$widgets[] = new $widget_class();

		}

		/** Sort our widgets by mdp_order, then by name, for a stable order. */
		$widgets = $this->sort_widgets( $widgets );

		/** Register our widgets in Elementor. */
		foreach ( $widgets as $widget ) {
			$widgets_manager->register( $widget );
		}

	}

	/**
	 * Sort our widgets by mdp_order.
	 *
	 * Only the plugin's own widgets are sorted. Widgets of Elementor and other
	 * plugins are left untouched: re-creating them without their constructor
	 * arguments breaks some of them (e.g. Elementor promotion widgets).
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
