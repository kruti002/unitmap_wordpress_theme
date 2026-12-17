<?php
/**
 * 404 template.
 *
 * @package UnitMap
 */

defined( 'ABSPATH' ) || exit;

( new \UnitMap\Controllers\Page_Controller() )->render_page( '404.twig' );
