<?php
/*
    Plugin Name: Promise Child Plugin V2
    Plugin URI:
    Description: Plugin to display all PC Children in need of sponsors of front end of site.
    *            In addition, displays a detailed profile card of child.
    *            Plugin loads data from a GraphQL API with AJAX pagination.
    * Version: 2.1
    * Author URI:
    * Author: Brandon Lavello
    * Author URI: https://brandonlavello.com/
    * License: GNU GPLv3
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}
//----------------------------------------
// Includes
//----------------------------------------
include_once( plugin_dir_path( __FILE__ ) . 'pc_child.php');
include_once( plugin_dir_path( __FILE__ ) . 'pc_api_request.php');
include_once( plugin_dir_path( __FILE__ ) . 'pc_profile_page.php');
include_once( plugin_dir_path( __FILE__ ) . 'pc_all_children.php');

//----------------------------------------
// Add Actions
//----------------------------------------
add_action('admin_menu', 'pc_admin_menu_init');
add_action('wp_enqueue_scripts', 'pc_v2_plugin_enqueue_scripts');
add_action('wp_ajax_graphql_api_ajax_pagination', 'graphql_api_ajax_pagination');
add_action('wp_ajax_nopriv_graphql_api_ajax_pagination', 'graphql_api_ajax_pagination');

//----------------------------------------
// All Shortcode adds
//----------------------------------------
add_shortcode('pc_display_child_profile', 'pc_display_child_profile_init');
add_shortcode('pc_display_all_children', 'pc_display_all_children_init');

//----------------------------------------
// All Enqueue scripts and styles
//----------------------------------------
function pc_v2_plugin_enqueue_scripts() {
    $script_path = plugin_dir_path(__FILE__) . 'js/graphql-api-plugin.js';
    $script_version = file_exists($script_path) ? filemtime($script_path) : '2.1';
    wp_enqueue_script('graphql-api-plugin', plugin_dir_url(__FILE__) . 'js/graphql-api-plugin.js', array('jquery'), $script_version, true);
    wp_localize_script('graphql-api-plugin', 'graphql_api_ajax', array('ajax_url' => admin_url('admin-ajax.php')));
}


//----------------------------------------
// Admin page 
//----------------------------------------
// Add menu page for admin page
function pc_admin_menu_init(){
    add_menu_page( 'Promise Child Plugin Page', 'PC Children Plugin', 'manage_options', 'pc_plugin', 'pc_admin_page');
} // end initialization of PC Admin Page

// Write Content to PC admin page
function pc_admin_page(){
  ?>
      <br /><br />
      <h1>Promise Child Children</h1>
      <h2>Copy the shortcodes, and paste on the page.</h2>
      <br />
      <h2>Display All Children</h2>
      <input onclick="this.focus();this.select()" size="50" type="text" value="[pc_display_all_children]" readonly/>
      <p>Add <code>?country=haiti</code> to that page URL to open one country. Capitalization does not matter. If the value is not in the dropdown, the page shows all children.</p>
      <br />   
      <h2>Display Child Profile</h2>
      <input onclick="this.focus();this.select()" size="50" type="text" value="[pc_display_child_profile]" readonly/>
  <?php
} //end pc admin page


//----------------------------------------
// Displaying Promise Child Profile Card Page
//----------------------------------------
// PC Display Child Profile Card function
function pc_display_child_profile_init($atts) {
  # get child_id from URL parameter -- Sanitize and assign to child_id
  $child_id = ( isset( $_GET['child_id'] ) ) ? sanitize_text_field( wp_unslash( $_GET['child_id'] ) ) : '0';
  # get child
  $child = get_child_details($child_id);

  return build_child_HTML($child);
}


//----------------------------------------
// Displaying All Promise Children
//----------------------------------------

// First time page loads
function pc_display_all_children_init(){
  //First time we are here, so it set page to 1
  $page = 1;
  $countries = get_country_list();
  $country = pc_resolve_requested_country($countries);
  $child_obj_array = get_all_children($page,$country);

  ob_start();

  echo '<h1>Promise Child Children</h1>';
  echo '<div id="graphql-api-container">';
  build_children_HTML($child_obj_array,$page,$countries,$country);
  echo '</div>';

  return ob_get_clean();
}

// All consecutive page loads
function graphql_api_ajax_pagination() {

  if (isset($_POST['page'])) {
      $page = intval($_POST['page']);
      $countries = get_country_list();
      $country = pc_resolve_requested_country($countries);
      $child_obj_array = get_all_children($page,$country);
      
      ob_start();
      
      build_children_HTML($child_obj_array,$page,$countries,$country);

      $output = ob_get_clean();
      echo $output;
  }
  wp_die();
}
