<?php
    // AuthMiddleware.php - Role-based access control middleware
    include_once("SecurityHelper.php");

    class AuthMiddleware {
        private $security;

        public function __construct($connection) {
            $this->security = new SecurityHelper($connection);
        }

        /**
         * Require authentication
         */
        public function requireAuth() {
            $token = $this->getTokenFromHeader();
            
            if (!$token) {
                $this->sendUnauthorized("No authentication token provided");
                return null;
            }

            $verification = $this->security->verifyJWT($token);
            
            if (!$verification['valid']) {
                $this->sendUnauthorized($verification['error']);
                return null;
            }

            return $verification['payload'];
        }

        /**
         * Require specific role
         */
        public function requireRole($requiredRole) {
            $user = $this->requireAuth();
            
            if (!$user) {
                return null;
            }

            if (!$this->security->hasRole($user['role'], $requiredRole)) {
                $this->sendForbidden("Insufficient permissions. Required role: {$requiredRole}");
                return null;
            }

            return $user;
        }

        /**
         * Require admin role
         */
        public function requireAdmin() {
            return $this->requireRole('admin');
        }

        /**
         * Get token from Authorization header
         */
        private function getTokenFromHeader() {
            $headers = getallheaders();
            $authHeader = $headers['Authorization'] ?? '';
            
            if (preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
                return $matches[1];
            }
            
            return null;
        }

        /**
         * Send 401 Unauthorized response
         */
        private function sendUnauthorized($message) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode([
                "success" => false,
                "message" => $message,
                "error_code" => "UNAUTHORIZED"
            ]);
            exit;
        }

        /**
         * Send 403 Forbidden response
         */
        private function sendForbidden($message) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode([
                "success" => false,
                "message" => $message,
                "error_code" => "FORBIDDEN"
            ]);
            exit;
        }
    }
?>
