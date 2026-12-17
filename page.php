<?php
/**
 * Default WordPress Page template.
 *
 * @package UnitMap
 */

defined( 'ABSPATH' ) || exit;

( new \UnitMap\Controllers\Page_Controller() )->render_page( 'page.twig' );
