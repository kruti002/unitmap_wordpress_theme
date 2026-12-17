<?php
/**
 * Template Name: Contact / Tour request
 *
 * A Page with slug "contact" uses this automatically.
 *
 * @package UnitMap
 */

defined( 'ABSPATH' ) || exit;

( new \UnitMap\Controllers\Contact_Controller() )->render_page();
