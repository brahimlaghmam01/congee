<?php

namespace controllers;

use services\LeaveService;
use middleware\Auth;
use utils\Response;

class LeaveController {
    private $leaveService;

    public function __construct() {
        $this->leaveService = new LeaveService();
    }

    /**
     * GET /api/leaves/types
     */
    public function getLeaveTypes() {
        try {
            Auth::verify();
            $types = $this->leaveService->getLeaveTypes();
            Response::success($types, 'Leave types retrieved');
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 401);
        }
    }

    /**
     * GET /api/leaves/balance
     */
    public function getBalance() {
        try {
            $user = Auth::verify();
            $balance = $this->leaveService->getLeaveBalance($user['id']);
            Response::success($balance, 'Leave balance retrieved');
        } catch (\Exception $e) {
            Response::error($e->getMessage(), 401);
        }
    }

    /**
     * POST /api/leaves/request
     */
    public function createRequest() {
        try {
            $user = Auth::verify();
            $data = json_decode(file_get_contents('php://input'), true);

            // Validate input
            if (empty($data['leave_type_id']) || empty($data['start_date']) || empty($data['end_date'])) {
                Response::validationError([
                    'leave_type_id' => !empty($data['leave_type_id']) ? '' : 'Leave type is required',
                    'start_date' => !empty($data['start_date']) ? '' : 'Start date is required',
                    'end_date' => !empty($data['end_date']) ? '' : 'End date is required'
                ]);
            }

            $requestId = $this->leaveService->createLeaveRequest(
                $user['id'],
                $data['leave_type_id'],
                $data['start_date'],
                $data['end_date'],
                $data['reason'] ?? null
            );

            Response::success(['id' => $requestId], 'Leave request created successfully', 201);

        } catch (\Exception $e) {
            Response::error($e->getMessage(), 400);
        }
    }

    /**
     * GET /api/leaves/requests
     */
    public function getRequests() {
        try {
            $user = Auth::verify();
            $filters = [];

            if (isset($_GET['status'])) {
                $filters['status'] = $_GET['status'];
            }

            if (isset($_GET['year'])) {
                $filters['year'] = $_GET['year'];
            }

            $requests = $this->leaveService->getUserLeaves($user['id'], $filters);
            Response::success($requests, 'Leave requests retrieved');

        } catch (\Exception $e) {
            Response::error($e->getMessage(), 401);
        }
    }

    /**
     * GET /api/leaves/requests/:id
     */
    public function getRequest() {
        try {
            $user = Auth::verify();
            $params = $_REQUEST['route_params'] ?? [];
            $requestId = $params['id'] ?? null;

            if (!$requestId) {
                Response::error('Request ID is required', 400);
            }


            $leave = $this->leaveService->getLeaveDetails($requestId);

            if (!$leave || $leave['user_id'] != $user['id']) {
                Response::error('Leave request not found', 404);
            }

            Response::success($leave, 'Leave request retrieved');

        } catch (\Exception $e) {
            Response::error($e->getMessage(), 401);
        }
    }

    /**
     * DELETE /api/leaves/requests/:id
     */
    public function cancelRequest() {
        try {
            $user = Auth::verify();
            $params = $_REQUEST['route_params'] ?? [];
            $data = json_decode(file_get_contents('php://input'), true);

            // Prefer route param id (/leaves/requests/:id). Fallback to body id.
            $requestId = $params['id'] ?? ($data['id'] ?? null);


            if (!$requestId) {
                Response::error('Request ID is required', 400);
            }

            $this->leaveService->cancelLeaveRequest($requestId, $user['id']);
            Response::success(null, 'Leave request cancelled');

        } catch (\Exception $e) {
            Response::error($e->getMessage(), 400);
        }
    }
}
