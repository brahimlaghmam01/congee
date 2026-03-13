<?php

namespace services;

use models\Leave;
use models\LeaveBalance;

class LeaveService {
    private $leaveModel;
    private $balanceModel;

    public function __construct() {
        $this->leaveModel = new Leave();
        $this->balanceModel = new LeaveBalance();
    }

    /**
     * Create leave request
     */
    public function createLeaveRequest($userId, $leaveTypeId, $startDate, $endDate, $reason) {
        // Validate dates
        if (strtotime($endDate) < strtotime($startDate)) {
            throw new \Exception('End date must be after start date');
        }

        // Calculate number of days
        $start = new \DateTime($startDate);
        $end = new \DateTime($endDate);
        $end->modify('+1 day'); // Include end date
        $interval = $start->diff($end);
        $numDays = $interval->days;

        if ($numDays <= 0) {
            throw new \Exception('Leave duration must be at least 1 day');
        }

        // Check for overlapping leaves
        if ($this->leaveModel->checkOverlap($userId, $startDate, $endDate)) {
            throw new \Exception('Leave request overlaps with existing leave');
        }

        // Get leave type to verify it exists
        $leaveType = $this->leaveModel->getLeaveTypeById($leaveTypeId);
        if (!$leaveType) {
            throw new \Exception('Invalid leave type');
        }

        // Check available balance
        $year = date('Y', strtotime($startDate));
        $available = $this->balanceModel->getAvailableDays($userId, $leaveTypeId, $year);

        if ($available < $numDays) {
            throw new \Exception("Insufficient leave balance. Available: $available days");
        }

        // Create leave request
        $requestId = $this->leaveModel->create([
            'user_id' => $userId,
            'leave_type_id' => $leaveTypeId,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'num_days' => $numDays,
            'reason' => $reason
        ]);

        // Update pending days
        $this->balanceModel->updateOnRequest($userId, $leaveTypeId, $numDays, $year);

        // Log audit
        $this->logAudit($userId, 'CREATE_LEAVE_REQUEST', 'leave_requests', $requestId);

        return $requestId;
    }

    /**
     * Get leave requests for user
     */
    public function getUserLeaves($userId, $filters = []) {
        return $this->leaveModel->getByUserId($userId, $filters);
    }

    /**
     * Get leave request details
     */
    public function getLeaveDetails($requestId) {
        return $this->leaveModel->findById($requestId);
    }

    /**
     * Get user's leave balance
     */
    public function getLeaveBalance($userId) {
        return $this->balanceModel->getBalance($userId);
    }

    /**
     * Get leave types
     */
    public function getLeaveTypes() {
        return $this->leaveModel->getLeaveTypes();
    }

    /**
     * Cancel leave request (only if pending)
     */
    public function cancelLeaveRequest($requestId, $userId) {
        $leave = $this->leaveModel->findById($requestId);

        if (!$leave) {
            throw new \Exception('Leave request not found');
        }

        if ($leave['user_id'] != $userId) {
            throw new \Exception('Unauthorized');
        }

        if ($leave['status'] !== 'pending') {
            throw new \Exception('Can only cancel pending requests');
        }

        // Update status
        $this->leaveModel->update($requestId, ['status' => 'cancelled']);

        // Revert pending days
        $year = date('Y', strtotime($leave['start_date']));
        $this->balanceModel->updateOnRejection(
            $leave['user_id'],
            $leave['leave_type_id'],
            $leave['num_days'],
            $year
        );

        // Log audit
        $this->logAudit($userId, 'CANCEL_LEAVE_REQUEST', 'leave_requests', $requestId);

        return true;
    }

    /**
     * Get pending approvals for manager
     */
    public function getPendingApprovals($managerId) {
        return $this->leaveModel->getPendingApprovals($managerId);
    }

    /**
     * Log audit trail
     */
    private function logAudit($userId, $action, $entityType, $entityId, $changes = null) {
        $db = \config\Database::getInstance();
        $db->insert('audit_logs', [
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
