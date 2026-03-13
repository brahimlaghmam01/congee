<?php

namespace services;

use models\Leave;
use models\LeaveBalance;
use config\Database;

class ApprovalService {
    private $leaveModel;
    private $balanceModel;
    private $db;

    public function __construct() {
        $this->leaveModel = new Leave();
        $this->balanceModel = new LeaveBalance();
        $this->db = Database::getInstance();
    }

    /**
     * Approve leave request
     */
    public function approveLeave($requestId, $approverId, $comment = null) {
        $leave = $this->leaveModel->findById($requestId);

        if (!$leave) {
            throw new \Exception('Leave request not found');
        }

        if ($leave['status'] !== 'pending') {
            throw new \Exception('Can only approve pending requests');
        }

        // Check if approver has permission
        if (!$this->canApprove($leave['user_id'], $approverId)) {
            throw new \Exception('You do not have permission to approve this request');
        }

        // Update leave status
        $this->leaveModel->update($requestId, ['status' => 'approved']);

        // Update leave balance (move from pending to used)
        $year = date('Y', strtotime($leave['start_date']));
        $this->balanceModel->updateOnApproval(
            $leave['user_id'],
            $leave['leave_type_id'],
            $leave['num_days'],
            $year
        );

        // Record approval
        $this->db->insert('leave_approvals', [
            'leave_request_id' => $requestId,
            'approver_id' => $approverId,
            'action' => 'approve',
            'comment' => $comment
        ]);

        // Log audit
        $this->logAudit($approverId, 'APPROVE_LEAVE', 'leave_requests', $requestId, [
            'previous_status' => 'pending',
            'new_status' => 'approved'
        ]);

        return true;
    }

    /**
     * Reject leave request
     */
    public function rejectLeave($requestId, $approverId, $comment = null) {
        $leave = $this->leaveModel->findById($requestId);

        if (!$leave) {
            throw new \Exception('Leave request not found');
        }

        if ($leave['status'] !== 'pending') {
            throw new \Exception('Can only reject pending requests');
        }

        // Check if approver has permission
        if (!$this->canApprove($leave['user_id'], $approverId)) {
            throw new \Exception('You do not have permission to reject this request');
        }

        // Update leave status
        $this->leaveModel->update($requestId, ['status' => 'rejected']);

        // Update leave balance (remove from pending)
        $year = date('Y', strtotime($leave['start_date']));
        $this->balanceModel->updateOnRejection(
            $leave['user_id'],
            $leave['leave_type_id'],
            $leave['num_days'],
            $year
        );

        // Record approval
        $this->db->insert('leave_approvals', [
            'leave_request_id' => $requestId,
            'approver_id' => $approverId,
            'action' => 'reject',
            'comment' => $comment
        ]);

        // Log audit
        $this->logAudit($approverId, 'REJECT_LEAVE', 'leave_requests', $requestId, [
            'previous_status' => 'pending',
            'new_status' => 'rejected'
        ]);

        return true;
    }

    /**
     * Get approval for leave request
     */
    public function getApproval($requestId) {
        $sql = "SELECT la.*, u.full_name as approver_name, u.email as approver_email
                FROM leave_approvals la
                JOIN users u ON la.approver_id = u.id
                WHERE la.leave_request_id = ?";
        return $this->db->fetch($sql, [$requestId]);
    }

    /**
     * Check if user can approve another user's leave
     */
    private function canApprove($targetUserId, $approverId) {
        // Admins can approve anyone
        $sql = "SELECT role FROM users WHERE id = ?";
        $approver = $this->db->fetch($sql, [$approverId]);

        if ($approver && $approver['role'] === 'admin') {
            return true;
        }

        // Managers can approve their department members
        $sql = "SELECT department FROM users WHERE id = ?";
        $targetUser = $this->db->fetch($sql, [$targetUserId]);
        $approverDept = $this->db->fetch($sql, [$approverId]);

        if ($targetUser && $approverDept && 
            $targetUser['department'] === $approverDept['department'] &&
            $approver && $approver['role'] === 'manager') {
            return true;
        }

        return false;
    }

    /**
     * Log audit trail
     */
    private function logAudit($userId, $action, $entityType, $entityId, $changes = null) {
        $this->db->insert('audit_logs', [
            'user_id' => $userId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'changes' => $changes ? json_encode($changes) : null,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
    }
}
