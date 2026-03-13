<?php

namespace models;

use config\Database;

class User {
    private $db;
    private $table = 'users';

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Find user by email
     */
    public function findByEmail($email) {
        $sql = "SELECT * FROM {$this->table} WHERE email = ? AND status = 'active'";
        return $this->db->fetch($sql, [$email]);
    }

    /**
     * Find user by ID
     */
    public function findById($id) {
        $sql = "SELECT * FROM {$this->table} WHERE id = ? AND status = 'active'";
        return $this->db->fetch($sql, [$id]);
    }

    /**
     * Create new user
     */
    public function create($data) {
        return $this->db->insert($this->table, [
            'email' => $data['email'],
            'password_hash' => $data['password_hash'],
            'full_name' => $data['full_name'],
            'phone' => $data['phone'] ?? null,
            'role' => $data['role'] ?? 'employee',
            'department' => $data['department'] ?? null,
            'hire_date' => $data['hire_date'] ?? null,
            'language_preference' => $data['language_preference'] ?? 'en'
        ]);
    }

    /**
     * Update user
     */
    public function update($id, $data) {
        $updateData = [];
        $allowedFields = ['full_name', 'phone', 'department', 'hire_date', 'language_preference', 'status'];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }

        if (empty($updateData)) {
            return false;
        }

        return $this->db->update($this->table, $updateData, ['id' => $id]);
    }

    /**
     * Update password
     */
    public function updatePassword($id, $passwordHash) {
        return $this->db->update($this->table, ['password_hash' => $passwordHash], ['id' => $id]);
    }

    /**
     * Get all users (admin only)
     */
    public function getAll($filters = []) {
        $sql = "SELECT id, email, full_name, phone, role, department, hire_date, status, language_preference, created_at FROM {$this->table} WHERE 1=1";
        $params = [];

        if (isset($filters['role'])) {
            $sql .= " AND role = ?";
            $params[] = $filters['role'];
        }

        if (isset($filters['department'])) {
            $sql .= " AND department = ?";
            $params[] = $filters['department'];
        }

        if (isset($filters['status'])) {
            $sql .= " AND status = ?";
            $params[] = $filters['status'];
        }

        $sql .= " ORDER BY created_at DESC";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Check if email exists
     */
    public function emailExists($email, $excludeId = null) {
        $sql = "SELECT id FROM {$this->table} WHERE email = ?";
        $params = [$email];

        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        return $this->db->fetch($sql, $params) !== false;
    }

    /**
     * Get user's direct reports (for managers)
     */
    public function getDirectReports($managerId) {
        $sql = "SELECT id, email, full_name, role, department FROM {$this->table} 
                WHERE department = (SELECT department FROM {$this->table} WHERE id = ?) 
                AND role = 'employee' AND status = 'active'";
        return $this->db->fetchAll($sql, [$managerId]);
    }

    /**
     * Get manager for user
     */
    public function getManager($userId) {
        $sql = "SELECT id, email, full_name, role FROM {$this->table} 
                WHERE department = (SELECT department FROM {$this->table} WHERE id = ?) 
                AND role = 'manager' AND status = 'active' LIMIT 1";
        return $this->db->fetch($sql, [$userId]);
    }
}
