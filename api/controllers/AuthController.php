<?php

namespace controllers;

use services\AuthService;
use middleware\Auth;
use utils\Response;

class AuthController {
    private $authService;

    public function __construct() {
        $this->authService = new AuthService();
    }

    /**
     * POST /api/auth/register
     */
    public function register() {
        $data = json_decode(file_get_contents('php://input'), true);

        // Validate input
        if (empty($data['email']) || empty($data['password']) || empty($data['full_name'])) {
            Response::validationError([
                'email' => !empty($data['email']) ? '' : 'Email is required',
                'password' => !empty($data['password']) ? '' : 'Password is required',
                'full_name' => !empty($data['full_name']) ? '' : 'Full name is required'
            ]);
        }

        // Basic email validation
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            Response::validationError(['email' => 'Invalid email format']);
        }

        // Password minimum length
        if (strlen($data['password']) < 8) {
            Response::validationError(['password' => 'Password must be at least 8 characters']);
        }

        try {
            $result = $this->authService->register(
                $data['email'],
                $data['password'],
                $data['full_name'],
                $data['phone'] ?? null
            );

            Response::success($result, 'Registration successful', 201);

        } catch (\Exception $e) {
            Response::error($e->getMessage(), 400);
        }
    }

    /**
     * POST /api/auth/login
     */
    public function login() {
        $data = json_decode(file_get_contents('php://input'), true);

        // Validate input
        if (empty($data['email']) || empty($data['password'])) {
            Response::validationError([
                'email' => !empty($data['email']) ? '' : 'Email is required',
                'password' => !empty($data['password']) ? '' : 'Password is required'
            ]);
        }

        try {
            $result = $this->authService->login($data['email'], $data['password']);
            Response::success($result, 'Login successful');

        } catch (\Exception $e) {
            Response::error($e->getMessage(), 401);
        }
    }

    /**
     * POST /api/auth/refresh-token
     */
    public function refreshToken() {
        try {
            $user = Auth::verify();

            $result = $this->authService->refreshToken($user['id']);
            Response::success($result, 'Token refreshed');

        } catch (\Exception $e) {
            Response::error($e->getMessage(), 401);
        }
    }

    /**
     * GET /api/auth/me
     */
    public function getMe() {
        try {
            $user = Auth::verify();
            Response::success($user, 'User data retrieved');

        } catch (\Exception $e) {
            Response::error($e->getMessage(), 401);
        }
    }

    /**
     * POST /api/auth/change-password
     */
    public function changePassword() {
        try {
            $user = Auth::verify();
            $data = json_decode(file_get_contents('php://input'), true);

            // Validate input
            if (empty($data['current_password']) || empty($data['new_password'])) {
                Response::validationError([
                    'current_password' => !empty($data['current_password']) ? '' : 'Current password is required',
                    'new_password' => !empty($data['new_password']) ? '' : 'New password is required'
                ]);
            }

            if (strlen($data['new_password']) < 8) {
                Response::validationError(['new_password' => 'New password must be at least 8 characters']);
            }

            $this->authService->changePassword(
                $user['id'],
                $data['current_password'],
                $data['new_password']
            );

            Response::success(null, 'Password changed successfully');

        } catch (\Exception $e) {
            Response::error($e->getMessage(), 400);
        }
    }
}
