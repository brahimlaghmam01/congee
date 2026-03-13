'use client';

import { useLeaves } from '@/lib/hooks/useLeaves';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import Link from 'next/link';
import { Spinner } from '@/components/ui/spinner';

export default function LeavesPage() {
  const { requests, isLoading } = useLeaves();

  if (isLoading) {
    return (
      <div className="flex items-center justify-center min-h-screen">
        <Spinner />
      </div>
    );
  }

  const approved = requests?.filter((r) => r.status === 'approved') || [];
  const pending = requests?.filter((r) => r.status === 'pending') || [];
  const rejected = requests?.filter((r) => r.status === 'rejected') || [];

  const renderRequestRow = (request: any) => (
    <div key={request.id} className="border-b last:border-b-0 py-4 hover:bg-gray-50">
      <div className="flex justify-between items-start mb-2">
        <div className="flex-1">
          <h4 className="font-medium">{request.name_en}</h4>
          <p className="text-sm text-gray-600">
            {new Date(request.start_date).toLocaleDateString()} -{' '}
            {new Date(request.end_date).toLocaleDateString()}
          </p>
        </div>
        <div className="text-right">
          <p className="text-sm font-medium">{request.num_days} days</p>
          <span
            className={`text-xs px-2 py-1 rounded-full font-medium ${
              request.status === 'approved'
                ? 'bg-green-100 text-green-800'
                : request.status === 'rejected'
                ? 'bg-red-100 text-red-800'
                : 'bg-yellow-100 text-yellow-800'
            }`}
          >
            {request.status.charAt(0).toUpperCase() + request.status.slice(1)}
          </span>
        </div>
      </div>
      {request.reason && <p className="text-sm text-gray-600 mb-2">{request.reason}</p>}
    </div>
  );

  return (
    <div className="space-y-8">
      <div className="flex justify-between items-center">
        <div>
          <h1 className="text-3xl font-bold">Leave Requests</h1>
          <p className="text-gray-600 mt-2">View and manage your leave requests</p>
        </div>
        <Link href="/dashboard/leaves/request">
          <Button>New Request</Button>
        </Link>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-4 gap-4">
        <Card>
          <CardHeader className="pb-3">
            <CardTitle className="text-sm font-medium text-gray-600">Total Requests</CardTitle>
          </CardHeader>
          <CardContent>
            <p className="text-3xl font-bold">{requests?.length || 0}</p>
          </CardContent>
        </Card>
        <Card>
          <CardHeader className="pb-3">
            <CardTitle className="text-sm font-medium text-gray-600">Approved</CardTitle>
          </CardHeader>
          <CardContent>
            <p className="text-3xl font-bold text-green-600">{approved.length}</p>
          </CardContent>
        </Card>
        <Card>
          <CardHeader className="pb-3">
            <CardTitle className="text-sm font-medium text-gray-600">Pending</CardTitle>
          </CardHeader>
          <CardContent>
            <p className="text-3xl font-bold text-yellow-600">{pending.length}</p>
          </CardContent>
        </Card>
        <Card>
          <CardHeader className="pb-3">
            <CardTitle className="text-sm font-medium text-gray-600">Rejected</CardTitle>
          </CardHeader>
          <CardContent>
            <p className="text-3xl font-bold text-red-600">{rejected.length}</p>
          </CardContent>
        </Card>
      </div>

      {/* Approved Requests */}
      {approved.length > 0 && (
        <Card>
          <CardHeader>
            <CardTitle className="text-lg">Approved Requests ({approved.length})</CardTitle>
          </CardHeader>
          <CardContent>
            <div>{approved.map(renderRequestRow)}</div>
          </CardContent>
        </Card>
      )}

      {/* Pending Requests */}
      {pending.length > 0 && (
        <Card>
          <CardHeader>
            <CardTitle className="text-lg">Pending Requests ({pending.length})</CardTitle>
          </CardHeader>
          <CardContent>
            <div>{pending.map(renderRequestRow)}</div>
          </CardContent>
        </Card>
      )}

      {/* Rejected Requests */}
      {rejected.length > 0 && (
        <Card>
          <CardHeader>
            <CardTitle className="text-lg">Rejected Requests ({rejected.length})</CardTitle>
          </CardHeader>
          <CardContent>
            <div>{rejected.map(renderRequestRow)}</div>
          </CardContent>
        </Card>
      )}

      {/* Empty State */}
      {!requests || requests.length === 0 ? (
        <Card>
          <CardContent className="p-12 text-center">
            <p className="text-gray-500 mb-4">No leave requests yet</p>
            <Link href="/dashboard/leaves/request">
              <Button>Create Your First Request</Button>
            </Link>
          </CardContent>
        </Card>
      ) : null}
    </div>
  );
}
