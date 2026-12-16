<?php
/**
 * Default template / property home page.
 *
 * @package UnitMap
 */

defined( 'ABSPATH' ) || exit;

( new \UnitMap\Controllers\Home_Controller() )->render_page();
