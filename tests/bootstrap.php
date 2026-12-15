<?php

if ( ! defined( 'ABSPATH' ) ) {
    define( 'ABSPATH', dirname( __DIR__ ) . DIRECTORY_SEPARATOR );
}

if ( ! defined( 'PLUGIN_PATH' ) ) {
    define( 'PLUGIN_PATH', dirname( __DIR__ ) );
}

require_once PLUGIN_PATH . '/vendor/autoload.php';
require_once PLUGIN_PATH . '/includes/class-alynt-es-loader.php';

if ( ! function_exists( 'add_action' ) ) {
    function add_action() {}
}

if ( ! function_exists( 'register_activation_hook' ) ) {
    function register_activation_hook() {}
}

if ( ! function_exists( 'register_deactivation_hook' ) ) {
    function register_deactivation_hook() {}
}

if ( ! function_exists( 'plugin_dir_path' ) ) {
    function plugin_dir_path( $file ) {
        return trailingslashit( dirname( $file ) );
    }
}

if ( ! function_exists( 'plugin_dir_url' ) ) {
    function plugin_dir_url() {
        return 'http://example.com/wp-content/plugins/alynt-enhanced-search/';
    }
}

if ( ! function_exists( 'plugin_basename' ) ) {
    function plugin_basename( $file ) {
        return basename( dirname( $file ) ) . '/' . basename( $file );
    }
}

if ( ! function_exists( 'trailingslashit' ) ) {
    function trailingslashit( $value ) {
        return rtrim( $value, '/\\' ) . '/';
    }
}

if ( ! defined( 'DB_NAME' ) ) {
    define( 'DB_NAME', 'alynt_test' );
}

if ( ! class_exists( 'WP_Error' ) ) {
    class WP_Error {
        private $code;
        private $message;
        private $data;

        public function __construct( $code, $message, $data = null ) {
            $this->code    = $code;
            $this->message = $message;
            $this->data    = $data;
        }

        public function get_error_code() {
            return $this->code;
        }

        public function get_error_message() {
            return $this->message;
        }

        public function get_error_data() {
            return $this->data;
        }
    }
}

require_once PLUGIN_PATH . '/alynt-enhanced-search.php';
