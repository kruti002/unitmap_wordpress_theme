<?php
/**
 * Template Name: About / Property
 *
 * A standard WordPress Page rendered through Timber. Create a Page in
 * wp-admin and assign this template, or a Page with slug "about" will
 * use it automatically.
 *
 * @package UnitMap
 */

defined( 'ABSPATH' ) || exit;

( new \UnitMap\Controllers\Page_Controller() )->render_page( 'about.twig' );
