<?php

namespace middleware;

use utils\JWT;
use utils\Response;

class Auth {
    /**
     * Verify JWT token and return user payload
     */
    public static function verify() {
        try {
            $token = JWT::getBearerToken();

            if (!$token) {
                Response::unauthorized('No token provided');
            }

            $payload = JWT::decode($token);
            return $payload;

        } catch (\Exception $e) {
            Response::unauthorized($e->getMessage());
        }
    }

    /**
     * Check if user has specific role
     */
    public static function requireRole($allowedRoles, $user) {
        if (!is_array($allowedRoles)) {
            $allowedRoles = [$allowedRoles];
        }

        if (!in_array($user['role'], $allowedRoles)) {
            Response::forbidden('Insufficient permissions');
        }

        return true;
    }

    /**
     * Require specific role middleware
     */
    public static function requireRoleMiddleware($allowedRoles) {
        $user = self::verify();
        self::requireRole($allowedRoles, $user);
        return $user;
    }

    /**
     * Optional auth - returns user if token exists, null otherwise
     */
    public static function verifyOptional() {
        try {
            $token = JWT::getBearerToken();
            if (!$token) {
                return null;
            }
            return JWT::decode($token);
        } catch (\Exception $e) {
            return null;
        }
    }
}
