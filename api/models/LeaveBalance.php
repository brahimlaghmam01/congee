<?php

namespace models;

use config\Database;

class LeaveBalance {
    private $db;
    private $table = 'leave_balances';

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Get user's leave balance
     */
    public function getBalance($userId, $year = null) {
        $year = $year ?? date('Y');
        $sql = "SELECT lb.*, lt.name_en, lt.name_fr, lt.name_ar, lt.color, lt.is_paid
                FROM {$this->table} lb 
                JOIN leave_types lt ON lb.leave_type_id = lt.id 
                WHERE lb.user_id = ? AND lb.year = ?
                ORDER BY lt.name_en";
        return $this->db->fetchAll($sql, [$userId, $year]);
    }

    /**
     * Get single balance record
     */
    public function getBalanceRecord($userId, $leaveTypeId, $year = null) {
        $year = $year ?? date('Y');
        $sql = "SELECT * FROM {$this->table} 
                WHERE user_id = ? AND leave_type_id = ? AND year = ?";
        return $this->db->fetch($sql, [$userId, $leaveTypeId, $year]);
    }

    /**
     * Get available days for a leave type
     */
    public function getAvailableDays($userId, $leaveTypeId, $year = null) {
        $balance = $this->getBalanceRecord($userId, $leaveTypeId, $year);

        if (!$balance) {
            return 0;
        }

        $available = $balance['total_days'] + $balance['carry_over_days'] 
                     - $balance['used_days'] - $balance['pending_days'];

        return max(0, $available);
    }

    /**
     * Update balance when leave is approved
     */
    public function updateOnApproval($userId, $leaveTypeId, $numDays, $year = null) {
        $year = $year ?? date('Y');

        $sql = "UPDATE {$this->table} 
                SET used_days = used_days + ?, pending_days = pending_days - ? 
                WHERE user_id = ? AND leave_type_id = ? AND year = ?";

        return $this->db->query($sql, [$numDays, $numDays, $userId, $leaveTypeId, $year]);
    }

    /**
     * Update balance when leave is requested (add to pending)
     */
    public function updateOnRequest($userId, $leaveTypeId, $numDays, $year = null) {
        $year = $year ?? date('Y');

        $sql = "UPDATE {$this->table} 
                SET pending_days = pending_days + ? 
                WHERE user_id = ? AND leave_type_id = ? AND year = ?";

        return $this->db->query($sql, [$numDays, $userId, $leaveTypeId, $year]);
    }

    /**
     * Update balance when leave is rejected
     */
    public function updateOnRejection($userId, $leaveTypeId, $numDays, $year = null) {
        $year = $year ?? date('Y');

        $sql = "UPDATE {$this->table} 
                SET pending_days = pending_days - ? 
                WHERE user_id = ? AND leave_type_id = ? AND year = ?";

        return $this->db->query($sql, [$numDays, $userId, $leaveTypeId, $year]);
    }

    /**
     * Get summary for dashboard
     */
    public function getSummary($userId, $year = null) {
        $year = $year ?? date('Y');
        $sql = "SELECT 
                    SUM(total_days) as total_days,
                    SUM(used_days) as used_days,
                    SUM(pending_days) as pending_days,
                    SUM(carry_over_days) as carry_over_days
                FROM {$this->table} 
                WHERE user_id = ? AND year = ?";
        
        $result = $this->db->fetch($sql, [$userId, $year]);
        return $result ?? [
            'total_days' => 0,
            'used_days' => 0,
            'pending_days' => 0,
            'carry_over_days' => 0
        ];
    }
}
