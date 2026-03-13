'use client';

import { useState } from 'react';
import { useAuth } from '@/lib/auth-context';
import { useApprovals } from '@/lib/hooks/useApprovals';
import { ProtectedRoute } from '@/lib/protected-route';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';

export default function ApprovalsPage() {
  return (
    <ProtectedRoute requiredRoles={['manager', 'admin']}>
      <ApprovalsContent />
    </ProtectedRoute>
  );
}

function ApprovalsContent() {
  const { user } = useAuth();
  const { pendingApprovals, isLoading, approveRequest, rejectRequest } = useApprovals();
  const [selectedRequest, setSelectedRequest] = useState<number | null>(null);
  const [comment, setComment] = useState<string>('');
  const [processingId, setProcessingId] = useState<number | null>(null);
  const [processingAction, setProcessingAction] = useState<'approve' | 'reject' | null>(null);

  const handleApprove = async (requestId: number) => {
    try {
      setProcessingId(requestId);
      setProcessingAction('approve');
      await approveRequest(requestId, comment);
      setSelectedRequest(null);
      setComment('');
    } catch (error) {
      alert('Failed to approve request');
    } finally {
      setProcessingId(null);
      setProcessingAction(null);
    }
  };

  const handleReject = async (requestId: number) => {
    try {
      setProcessingId(requestId);
      setProcessingAction('reject');
      await rejectRequest(requestId, comment);
      setSelectedRequest(null);
      setComment('');
    } catch (error) {
      alert('Failed to reject request');
    } finally {
      setProcessingId(null);
      setProcessingAction(null);
    }
  };

  if (isLoading) {
    return (
      <div className="flex items-center justify-center min-h-screen">
        <Spinner />
      </div>
    );
  }

  return (
    <div className="space-y-8">
      <div>
        <h1 className="text-3xl font-bold">Leave Approvals</h1>
        <p className="text-gray-600 mt-2">Pending leave requests awaiting your approval</p>
      </div>

      {pendingApprovals.length > 0 ? (
        <div className="space-y-4">
          {pendingApprovals.map((request) => (
            <Card key={request.id} className={selectedRequest === request.id ? 'border-blue-500' : ''}>
              <CardHeader>
                <div className="flex justify-between items-start">
                  <div>
                    <h3 className="font-semibold text-lg">{request.full_name}</h3>
                    <p className="text-sm text-gray-600">{request.email}</p>
                    <p className="text-sm text-gray-600 mt-1">{request.department}</p>
                  </div>
                  <div className="text-right">
                    <p className="font-medium">{request.name_en}</p>
                    <p className="text-sm text-gray-600">{request.num_days} days</p>
                  </div>
                </div>
              </CardHeader>
              <CardContent className="space-y-4">
                <div className="bg-gray-50 p-3 rounded">
                  <p className="text-sm">
                    <span className="font-medium">Period:</span> {new Date(request.start_date).toLocaleDateString()} -{' '}
                    {new Date(request.end_date).toLocaleDateString()}
                  </p>
                  {request.reason && (
                    <p className="text-sm mt-2">
                      <span className="font-medium">Reason:</span> {request.reason}
                    </p>
                  )}
                </div>

                {selectedRequest === request.id && (
                  <div className="space-y-3 border-t pt-4">
                    <div>
                      <label className="text-sm font-medium">Approval Comment</label>
                      <textarea
                        className="w-full px-3 py-2 border rounded-md text-sm mt-1"
                        placeholder="Add a comment (optional)"
                        value={comment}
                        onChange={(e) => setComment(e.target.value)}
                        rows={3}
                      />
                    </div>
                    <div className="flex gap-2 justify-end">
                      <Button
                        variant="outline"
                        onClick={() => {
                          setSelectedRequest(null);
                          setComment('');
                        }}
                        disabled={processingId === request.id}
                      >
                        Cancel
                      </Button>
                      <Button
                        variant="destructive"
                        onClick={() => handleReject(request.id)}
                        disabled={processingId === request.id}
                      >
                        {processingId === request.id && processingAction === 'reject' ? 'Rejecting...' : 'Reject'}
                      </Button>
                      <Button
                        onClick={() => handleApprove(request.id)}
                        disabled={processingId === request.id}
                      >
                        {processingId === request.id && processingAction === 'approve' ? 'Approving...' : 'Approve'}
                      </Button>
                    </div>
                  </div>
                )}

                {selectedRequest !== request.id && (
                  <Button
                    variant="outline"
                    className="w-full"
                    onClick={() => setSelectedRequest(request.id)}
                  >
                    Review Request
                  </Button>
                )}
              </CardContent>
            </Card>
          ))}
        </div>
      ) : (
        <Card>
          <CardContent className="p-12 text-center">
            <p className="text-gray-500 text-lg">No pending requests</p>
            <p className="text-gray-400 text-sm mt-2">All leave requests have been processed</p>
          </CardContent>
        </Card>
      )}
    </div>
  );
}
