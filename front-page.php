<?php
/**
 * Static front page => property home.
 *
 * @package UnitMap
 */

defined( 'ABSPATH' ) || exit;

( new \UnitMap\Controllers\Home_Controller() )->render_page();
