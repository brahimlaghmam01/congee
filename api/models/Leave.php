<?php

namespace models;

use config\Database;

class Leave {
    private $db;
    private $table = 'leave_requests';

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Create leave request
     */
    public function create($data) {
        return $this->db->insert($this->table, [
            'user_id' => $data['user_id'],
            'leave_type_id' => $data['leave_type_id'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'num_days' => $data['num_days'],
            'reason' => $data['reason'] ?? null,
            'attachments' => isset($data['attachments']) ? json_encode($data['attachments']) : null,
            'status' => 'pending'
        ]);
    }

    /**
     * Get leave request by ID
     */
    public function findById($id) {
        $sql = "SELECT lr.*, lt.name_en, lt.name_fr, lt.name_ar, u.full_name, u.email 
                FROM {$this->table} lr 
                JOIN leave_types lt ON lr.leave_type_id = lt.id 
                JOIN users u ON lr.user_id = u.id 
                WHERE lr.id = ?";
        return $this->db->fetch($sql, [$id]);
    }

    /**
     * Get all leave requests for a user
     */
    public function getByUserId($userId, $filters = []) {
        $sql = "SELECT lr.*, lt.name_en, lt.name_fr, lt.name_ar, lt.color
                FROM {$this->table} lr 
                JOIN leave_types lt ON lr.leave_type_id = lt.id 
                WHERE lr.user_id = ?";
        $params = [$userId];

        if (isset($filters['status'])) {
            $sql .= " AND lr.status = ?";
            $params[] = $filters['status'];
        }

        if (isset($filters['year'])) {
            $sql .= " AND YEAR(lr.start_date) = ?";
            $params[] = $filters['year'];
        }

        $sql .= " ORDER BY lr.start_date DESC";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Get pending approvals for a manager
     */
    public function getPendingApprovals($managerId) {
        $sql = "SELECT lr.*, lt.name_en, lt.name_fr, lt.name_ar, u.full_name, u.email, u.department
                FROM {$this->table} lr 
                JOIN leave_types lt ON lr.leave_type_id = lt.id 
                JOIN users u ON lr.user_id = u.id 
                WHERE lr.status = 'pending' 
                AND u.department = (SELECT department FROM users WHERE id = ?)
                AND lr.user_id != ?
                ORDER BY lr.created_at DESC";
        return $this->db->fetchAll($sql, [$managerId, $managerId]);
    }

    /**
     * Update leave request
     */
    public function update($id, $data) {
        $updateData = [];
        $allowedFields = ['start_date', 'end_date', 'num_days', 'reason', 'status'];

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
     * Check for overlapping leave requests
     */
    public function checkOverlap($userId, $startDate, $endDate, $excludeId = null) {
        $sql = "SELECT id FROM {$this->table} 
                WHERE user_id = ? 
                AND status IN ('pending', 'approved')
                AND start_date <= ? 
                AND end_date >= ?";
        $params = [$userId, $endDate, $startDate];

        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        return $this->db->fetch($sql, $params) !== false;
    }

    /**
     * Get leave types
     */
    public function getLeaveTypes() {
        $sql = "SELECT * FROM leave_types WHERE status = 'active' ORDER BY name_en";
        return $this->db->fetchAll($sql);
    }

    /**
     * Get leave type by ID
     */
    public function getLeaveTypeById($id) {
        $sql = "SELECT * FROM leave_types WHERE id = ? AND status = 'active'";
        return $this->db->fetch($sql, [$id]);
    }
}
