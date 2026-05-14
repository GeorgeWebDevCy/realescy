<?php

namespace DebugToolkit\Services;

use DebugToolkit\Error_Handler;
use DebugToolkit\Constants;
use DebugToolkit\Filesystem_Utils;

/**
 * MU-Plugin Installer Service
 *
 * Handles installation and removal of the MU plugin
 */
class MU_Plugin_Installer {

	/**
	 * @var string Path to MU-plugins directory
	 */
	private $mu_plugins_dir;

	/**
	 * @var string MU-plugin filename
	 */
	private $mu_plugin_file = Constants::DBTK_MU_PLUGIN_FILE;

	/**
	 * @var string Email helpers filename
	 */
	private $helper_file = Constants::DBTK_MU_HELPER_FILE;

	/**
	 * @var string Drop-in filename
	 */
	private $dropin_file = Constants::DBTK_DROPIN_FILE;

	/**
	 * @var string MU-plugin template file path
	 */
	private $mu_template_file;

	/**
	 * @var string Email helpers template file path
	 */
	private $helper_template_file;

	/**
	 * @var string Drop-in template file path
	 */
	private $dropin_template_file;

	/**
	 * Constructor
	 */
	public function __construct() {
		$this->mu_plugins_dir         = WP_CONTENT_DIR . '/mu-plugins';
		$this->mu_template_file       = Constants::DBTK_PATH . '/templates/mu-plugin/' . $this->mu_plugin_file;
		$this->helper_template_file   = Constants::DBTK_PATH . '/templates/mu-plugin/' . $this->helper_file;
		$this->dropin_template_file   = Constants::DBTK_PATH . '/templates/' . $this->dropin_file;
	}

	/**
	 * Check if MU-plugin is installed
	 *
	 * @return bool
	 */
	public function is_installed() {
		return file_exists( $this->get_mu_plugin_path() );
	}

	/**
	 * Check if email helpers are installed
	 *
	 * @return bool
	 */
	public function is_helper_installed() {
		return file_exists( $this->get_helper_path() );
	}

	/**
	 * Check if drop-in is installed
	 *
	 * @return bool
	 */
	public function is_dropin_installed() {
		return file_exists( $this->get_dropin_path() );
	}

	/**
	 * Check if all components are installed (MU-plugin, helpers, drop-in)
	 *
	 * @return bool
	 */
	public function is_fully_installed() {
		return $this->is_installed() && $this->is_helper_installed() && $this->is_dropin_installed();
	}

	/**
	 * Install the MU-plugin and drop-in
	 *
	 * @return array ['success' => bool, 'message' => string]
	 */
	public function install() {
		try {
			if ( $this->is_fully_installed() ) {
				return array(
					'success' => false,
					'message' => __( 'Error notification system is already installed.', 'wpdebugtoolkit' ),
				);
			}

			Filesystem_Utils::ensure_directory( $this->mu_plugins_dir );

			if ( ! is_writable( $this->mu_plugins_dir ) ) {
				throw new \Exception( __( 'mu-plugins directory is not writable.', 'wpdebugtoolkit' ) );
			}

			if ( ! is_writable( WP_CONTENT_DIR ) ) {
				throw new \Exception( __( 'wp-content directory is not writable. Cannot install drop-in file.', 'wpdebugtoolkit' ) );
			}

			// Install MU-plugin
			if ( ! $this->is_installed() ) {
				Filesystem_Utils::copy_file(
					$this->mu_template_file,
					$this->get_mu_plugin_path()
				);
			}

			// Install email helpers
			if ( ! $this->is_helper_installed() ) {
				Filesystem_Utils::copy_file(
					$this->helper_template_file,
					$this->get_helper_path()
				);
			}

			// Install drop-in
			if ( ! $this->is_dropin_installed() ) {
				Filesystem_Utils::copy_file(
					$this->dropin_template_file,
					$this->get_dropin_path()
				);
			}

			Error_Handler::log( 'Error notification system installed successfully (MU-plugin + drop-in)', 'info' );

			return array(
				'success' => true,
				'message' => __( 'Error notification system installed successfully.', 'wpdebugtoolkit' ),
			);

		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e );
			return array(
				'success' => false,
				'message' => sprintf( __( 'Failed to install error notification system: %s', 'wpdebugtoolkit' ), $e->getMessage() ),
			);
		}
	}

	/**
	 * Remove the MU-plugin and drop-in
	 *
	 * @return array ['success' => bool, 'message' => string]
	 */
	public function remove() {
		try {
			if ( ! $this->is_installed() && ! $this->is_helper_installed() && ! $this->is_dropin_installed() ) {
				return array(
					'success' => false,
					'message' => __( 'Error notification system is not installed.', 'wpdebugtoolkit' ),
				);
			}

			$errors = array();

			// Remove MU-plugin 
			if ( $this->is_installed() ) {
				try {
					Filesystem_Utils::delete_file( $this->get_mu_plugin_path() );
				} catch ( \Exception $e ) {
					Error_Handler::log_exception( $e );
					$errors[] = __( 'Failed to delete MU-plugin file.', 'wpdebugtoolkit' );
				}
			}

			// Remove email helpers 
			if ( $this->is_helper_installed() ) {
				try {
					Filesystem_Utils::delete_file( $this->get_helper_path() );
				} catch ( \Exception $e ) {
					Error_Handler::log_exception( $e );
					$errors[] = __( 'Failed to delete email helpers file.', 'wpdebugtoolkit' );
				}
			}

			// Remove drop-in 
			if ( $this->is_dropin_installed() ) {
				try {
					Filesystem_Utils::delete_file( $this->get_dropin_path() );
				} catch ( \Exception $e ) {
					Error_Handler::log_exception( $e );
					$errors[] = __( 'Failed to delete drop-in file.', 'wpdebugtoolkit' );
				}
			}

			if ( ! empty( $errors ) ) {
				throw new \Exception( implode( ' ', $errors ) );
			}

			Error_Handler::log( 'Error notification system removed successfully (MU-plugin + drop-in)', 'info' );

			return array(
				'success' => true,
				'message' => __( 'Error notification system removed successfully.', 'wpdebugtoolkit' ),
			);

		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e );
			return array(
				'success' => false,
				'message' => sprintf( __( 'Failed to remove error notification system: %s', 'wpdebugtoolkit' ), $e->getMessage() ),
			);
		}
	}

	/**
	 * Update the MU-plugin 
	 *
	 * @return array ['success' => bool, 'message' => string]
	 */
	public function update() {
		try {
			if ( ! $this->is_installed() ) {
				return array(
					'success' => false,
					'message' => __( 'MU-plugin is not installed. Cannot update.', 'wpdebugtoolkit' ),
				);
			}

			// Remove old version
			$remove_result = $this->remove();
			if ( ! $remove_result['success'] ) {
				return $remove_result;
			}

			// Install new version
			$install_result = $this->install();
			if ( ! $install_result['success'] ) {
				return $install_result;
			}

			return array(
				'success' => true,
				'message' => __( 'MU-plugin updated successfully.', 'wpdebugtoolkit' ),
			);

		} catch ( \Exception $e ) {
			Error_Handler::log_exception( $e );
			return array(
				'success' => false,
				'message' => sprintf( __( 'Failed to update MU-plugin: %s', 'wpdebugtoolkit' ), $e->getMessage() ),
			);
		}
	}

	/**
	 * Get error notification system installation status and info
	 *
	 * @return array
	 */
	public function get_status() {
		$mu_installed     = $this->is_installed();
		$helper_installed = $this->is_helper_installed();
		$dropin_installed = $this->is_dropin_installed();

		$status = array(
			'installed'          => $mu_installed, 
			'fully_installed'    => $this->is_fully_installed(),
			'mu_plugin'          => array(
				'installed' => $mu_installed,
				'path'      => $this->get_mu_plugin_path(),
			),
			'helper'             => array(
				'installed' => $helper_installed,
				'path'      => $this->get_helper_path(),
			),
			'dropin'             => array(
				'installed' => $dropin_installed,
				'path'      => $this->get_dropin_path(),
			),
			'directory_exists'   => is_dir( $this->mu_plugins_dir ),
			'directory_writable' => is_writable( $this->mu_plugins_dir ),
			'content_writable'   => is_writable( WP_CONTENT_DIR ),
		);

		// Add MU-plugin file info if installed
		if ( $mu_installed ) {
			$status['mu_plugin']['file_size']     = filesize( $this->get_mu_plugin_path() );
			$status['mu_plugin']['file_modified'] = filemtime( $this->get_mu_plugin_path() );
			$status['mu_plugin']['file_readable'] = is_readable( $this->get_mu_plugin_path() );
		}

		// Add helper file info if installed
		if ( $helper_installed ) {
			$status['helper']['file_size']     = filesize( $this->get_helper_path() );
			$status['helper']['file_modified'] = filemtime( $this->get_helper_path() );
			$status['helper']['file_readable'] = is_readable( $this->get_helper_path() );
		}

		// Add drop-in file info if installed
		if ( $dropin_installed ) {
			$status['dropin']['file_size']     = filesize( $this->get_dropin_path() );
			$status['dropin']['file_modified'] = filemtime( $this->get_dropin_path() );
			$status['dropin']['file_readable'] = is_readable( $this->get_dropin_path() );
		}

		$status['path'] = $this->get_mu_plugin_path();

		return $status;
	}

	/**
	 * Get full path to MU-plugin file
	 *
	 * @return string
	 */
	private function get_mu_plugin_path() {
		return $this->mu_plugins_dir . '/' . $this->mu_plugin_file;
	}

	/**
	 * Get full path to email helpers file
	 *
	 * @return string
	 */
	private function get_helper_path() {
		return $this->mu_plugins_dir . '/' . $this->helper_file;
	}

	/**
	 * Get full path to drop-in file
	 *
	 * @return string
	 */
	private function get_dropin_path() {
		return WP_CONTENT_DIR . '/' . $this->dropin_file;
	}
}
