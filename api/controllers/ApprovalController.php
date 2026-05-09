<?php

namespace controllers;

use services\ApprovalService;
use services\LeaveService;
use middleware\Auth;
use utils\Response;

class ApprovalController {
    private $approvalService;
    private $leaveService;

    public function __construct() {
        $this->approvalService = new ApprovalService();
        $this->leaveService = new LeaveService();
    }

    /**
     * GET /api/approvals/pending
     */
    public function getPendingApprovals() {
        try {
            $user = Auth::requireRoleMiddleware(['manager', 'admin']);

            $approvals = $this->leaveService->getPendingApprovals($user['id']);
            Response::success($approvals, 'Pending approvals retrieved');

        } catch (\Exception $e) {
            Response::error($e->getMessage(), 401);
        }
    }

    /**
     * POST /api/approvals/requests/:id/approve
     */
    public function approveRequest() {
        try {
            $user = Auth::requireRoleMiddleware(['manager', 'admin']);
            $params = $_REQUEST['route_params'] ?? [];
            $data = json_decode(file_get_contents('php://input'), true);

            // Prefer route param id (/approvals/requests/:id/approve). Fallback to body id.
            $requestId = $params['id'] ?? ($data['id'] ?? null);

            if (!$requestId) {
                Response::error('Request ID is required', 400);
            }

            $this->approvalService->approveLeave(
                $requestId,
                $user['id'],
                $data['comment'] ?? null
            );

            Response::success(null, 'Leave request approved');

        } catch (\Exception $e) {
            Response::error($e->getMessage(), 400);
        }
    }

    /**
     * POST /api/approvals/requests/:id/reject
     */
    public function rejectRequest() {
        try {
            $user = Auth::requireRoleMiddleware(['manager', 'admin']);
            $params = $_REQUEST['route_params'] ?? [];
            $data = json_decode(file_get_contents('php://input'), true);

            // Prefer route param id (/approvals/requests/:id/reject). Fallback to body id.
            $requestId = $params['id'] ?? ($data['id'] ?? null);

            if (!$requestId) {
                Response::error('Request ID is required', 400);
            }

            $this->approvalService->rejectLeave(
                $requestId,
                $user['id'],
                $data['comment'] ?? null
            );

            Response::success(null, 'Leave request rejected');

        } catch (\Exception $e) {
            Response::error($e->getMessage(), 400);
        }
    }
}

