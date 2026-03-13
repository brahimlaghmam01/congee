'use client';

import { useLeaves } from '@/lib/hooks/useLeaves';
import { QuickStats } from '@/components/dashboard/quick-stats';
import { LeaveBalanceCard } from '@/components/dashboard/leave-balance-card';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import Link from 'next/link';
import { Spinner } from '@/components/ui/spinner';

export default function DashboardPage() {
  const { balances, requests, isLoading } = useLeaves();

  if (isLoading) {
    return (
      <div className="flex items-center justify-center min-h-screen">
        <Spinner />
      </div>
    );
  }

  const pendingRequests = (requests || []).filter((r) => r.status === 'pending');
  const recentRequests = (requests || []).slice(0, 5);

  return (
    <div className="space-y-8">
      {/* Header */}
      <div className="flex justify-between items-center">
        <div>
          <h1 className="text-3xl font-bold">Dashboard</h1>
          <p className="text-gray-600 mt-2">Welcome back! Here's your leave overview.</p>
        </div>
        <Link href="/dashboard/leaves/request">
          <Button>Request Leave</Button>
        </Link>
      </div>

      {/* Quick Stats */}
      {balances && <QuickStats balances={balances} />}

      <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
        {/* Leave Balances */}
        <div className="lg:col-span-2">
          <div className="mb-6">
            <h2 className="text-xl font-bold mb-4">Leave Balances</h2>
            {balances && balances.length > 0 ? (
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                {balances.map((balance) => (
                  <LeaveBalanceCard key={balance.id} balance={balance} />
                ))}
              </div>
            ) : (
              <Card>
                <CardContent className="p-6 text-center text-gray-500">
                  No leave balances found
                </CardContent>
              </Card>
            )}
          </div>
        </div>

        {/* Recent Activity */}
        <div className="lg:col-span-1">
          <Card>
            <CardHeader>
              <CardTitle>Recent Requests</CardTitle>
            </CardHeader>
            <CardContent>
              {recentRequests && recentRequests.length > 0 ? (
                <div className="space-y-3">
                  {recentRequests.map((request) => (
                    <div key={request.id} className="pb-3 border-b last:border-b-0">
                      <div className="flex justify-between items-start mb-1">
                        <p className="font-medium text-sm">{request.name_en}</p>
                        <span
                          className={`text-xs px-2 py-1 rounded-full font-medium ${
                            request.status === 'approved'
                              ? 'bg-green-100 text-green-800'
                              : request.status === 'rejected'
                              ? 'bg-red-100 text-red-800'
                              : 'bg-yellow-100 text-yellow-800'
                          }`}
                        >
                          {request.status}
                        </span>
                      </div>
                      <p className="text-xs text-gray-500">
                        {new Date(request.start_date).toLocaleDateString()} - {request.num_days}d
                      </p>
                    </div>
                  ))}
                </div>
              ) : (
                <p className="text-sm text-gray-500 text-center py-4">No requests yet</p>
              )}
              <Link href="/dashboard/leaves" className="mt-4 block">
                <Button variant="outline" className="w-full">
                  View All Requests
                </Button>
              </Link>
            </CardContent>
          </Card>

          {/* Pending Approvals */}
          {pendingRequests.length > 0 && (
            <Card className="mt-4">
              <CardHeader>
                <CardTitle className="text-sm">Pending Action</CardTitle>
              </CardHeader>
              <CardContent>
                <p className="text-sm text-gray-600">
                  You have <strong>{pendingRequests.length}</strong> pending requests awaiting approval.
                </p>
              </CardContent>
            </Card>
          )}
        </div>
      </div>
    </div>
  );
}
