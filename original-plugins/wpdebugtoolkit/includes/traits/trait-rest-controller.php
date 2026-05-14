<?php

namespace DebugToolkit\Traits;

use DebugToolkit\Error_Handler;

trait Rest_Controller {
    /**
     * Check if user has admin permissions
     *
     * @param \WP_REST_Request $request The request object.
     * @return bool|\WP_REST_Response
     */
    public function check_admin_permissions($request) {
        try {
            if (!is_user_logged_in()) {
                return $this->handle_error(
                    new \Exception(__('You must be logged in to access this endpoint.', 'wpdebugtoolkit')),
                    'Admin Permissions',
                    401
                );
            }

            if (!current_user_can('manage_options')) {
                return $this->handle_error(
                    new \Exception(__('You do not have permission to access this resource.', 'wpdebugtoolkit')),
                    'Admin Permissions',
                    403
                );
            }

            $nonce = $request->get_header('X-WP-Nonce');
            
            if (!$nonce) {
                $params = $request->get_params();
                $nonce = isset($params['_wpnonce']) ? $params['_wpnonce'] : '';
            }

            if (!wp_verify_nonce($nonce, 'wp_rest')) {
                return $this->handle_error(
                    new \Exception(__('Invalid nonce. Please refresh the page and try again.', 'wpdebugtoolkit')),
                    'Admin Permissions',
                    403
                );
            }

            return true;
        } catch (\Exception $e) {
            return $this->handle_error($e, 'Check Admin Permissions', 500);
        }
    }

    /**
     * Handle API response
     *
     * @param mixed $data The response data
     * @param int $status HTTP status code
     * @return \WP_REST_Response
     */
    protected function handle_response($data, $status = 200) {
        $response = [
            'success' => true
        ];

        if (is_array($data)) {
            $response = array_merge($response, $data);
        } else {
            $response['data'] = $data;
        }

        $rest_response = new \WP_REST_Response($response, $status);
        
        $rest_response->header('Cache-Control', 'no-cache, no-store, must-revalidate');
        $rest_response->header('Pragma', 'no-cache');
        $rest_response->header('Expires', '0');
        $rest_response->header('X-Accel-Expires', '0'); 
        $rest_response->header('Surrogate-Control', 'no-store'); 
        
        return $rest_response;
    }

    /**
     * Handle API error 
     *
     * @param \Exception $e The exception
     * @param string $context Error context
     * @param int $status HTTP status code
     * @return \WP_REST_Response
     */
    protected function handle_error(\Exception $e, $context, $status = 500) {

        Error_Handler::log_exception($e, $context);
        
        $raw_message = $e->getMessage();
        if (stripos($raw_message, 'permission') !== false) {
            $error_message = __('Permission denied', 'wpdebugtoolkit');
        } elseif (stripos($raw_message, 'file') !== false) {
            $error_message = __('File operation failed', 'wpdebugtoolkit');
        } elseif (stripos($raw_message, 'database') !== false) {
            $error_message = __('Database operation failed', 'wpdebugtoolkit');
        } else {
            $error_message = __('An error occurred. Please try again.', 'wpdebugtoolkit');
        }
        
        $response_data = [
            'success' => false,
            'error' => $error_message,
            'context' => $context,
        ];

        // Include detailed message for admin users to aid diagnostics
        if (current_user_can('manage_options')) {
            $response_data['detail'] = $raw_message;
        }

        $rest_response = new \WP_REST_Response($response_data, $status);
        
        $rest_response->header('Cache-Control', 'no-cache, no-store, must-revalidate');
        $rest_response->header('Pragma', 'no-cache');
        $rest_response->header('Expires', '0');
        
        return $rest_response;
    }
} 