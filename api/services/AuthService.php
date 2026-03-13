<?php

namespace services;

use models\User;
use utils\JWT;

class AuthService {
    private $userModel;

    public function __construct() {
        $this->userModel = new User();
    }

    /**
     * Register new user
     */
    public function register($email, $password, $fullName, $phone = null) {
        // Check if user exists
        if ($this->userModel->emailExists($email)) {
            throw new \Exception('Email already registered');
        }

        // Hash password
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);

        // Create user
        $userId = $this->userModel->create([
            'email' => $email,
            'password_hash' => $passwordHash,
            'full_name' => $fullName,
            'phone' => $phone
        ]);

        // Create initial leave balances
        $this->createUserLeaveBalances($userId);

        // Return user without password
        $user = $this->userModel->findById($userId);
        unset($user['password_hash']);

        return $user;
    }

    /**
     * Login user
     */
    public function login($email, $password) {
        $user = $this->userModel->findByEmail($email);

        if (!$user) {
            throw new \Exception('Invalid email or password');
        }

        // Verify password
        if (!password_verify($password, $user['password_hash'])) {
            throw new \Exception('Invalid email or password');
        }

        // Generate JWT token
        $token = JWT::encode([
            'id' => $user['id'],
            'email' => $user['email'],
            'full_name' => $user['full_name'],
            'role' => $user['role'],
            'department' => $user['department'],
            'language_preference' => $user['language_preference']
        ]);

        // Return token and user data
        unset($user['password_hash']);

        return [
            'token' => $token,
            'user' => $user
        ];
    }

    /**
     * Refresh token
     */
    public function refreshToken($userId) {
        $user = $this->userModel->findById($userId);

        if (!$user) {
            throw new \Exception('User not found');
        }

        $token = JWT::encode([
            'id' => $user['id'],
            'email' => $user['email'],
            'full_name' => $user['full_name'],
            'role' => $user['role'],
            'department' => $user['department'],
            'language_preference' => $user['language_preference']
        ]);

        return ['token' => $token];
    }

    /**
     * Verify password
     */
    public function verifyPassword($email, $password) {
        $user = $this->userModel->findByEmail($email);

        if (!$user) {
            return false;
        }

        return password_verify($password, $user['password_hash']);
    }

    /**
     * Change password
     */
    public function changePassword($userId, $currentPassword, $newPassword) {
        $user = $this->userModel->findById($userId);

        if (!$user) {
            throw new \Exception('User not found');
        }

        if (!password_verify($currentPassword, $user['password_hash'])) {
            throw new \Exception('Current password is incorrect');
        }

        $newPasswordHash = password_hash($newPassword, PASSWORD_BCRYPT);
        $this->userModel->updatePassword($userId, $newPasswordHash);

        return true;
    }

    /**
     * Create initial leave balances for new user
     */
    private function createUserLeaveBalances($userId) {
        $db = \config\Database::getInstance();
        $currentYear = date('Y');

        // Get all active leave types
        $sql = "SELECT id, max_days_per_year FROM leave_types WHERE status = 'active'";
        $leaveTypes = $db->fetchAll($sql);

        // Create balance for current and next year
        foreach ($leaveTypes as $leaveType) {
            for ($i = 0; $i < 2; $i++) {
                $year = $currentYear + $i;
                $db->insert('leave_balances', [
                    'user_id' => $userId,
                    'leave_type_id' => $leaveType['id'],
                    'year' => $year,
                    'total_days' => $leaveType['max_days_per_year'],
                    'used_days' => 0,
                    'pending_days' => 0,
                    'carry_over_days' => 0
                ]);
            }
        }
    }
}
