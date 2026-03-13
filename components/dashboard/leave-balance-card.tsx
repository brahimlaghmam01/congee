'use client';

import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Progress } from '@/components/ui/progress';
import type { LeaveBalance } from '@/lib/hooks/useLeaves';

interface LeaveBalanceCardProps {
  balance: LeaveBalance;
}

export function LeaveBalanceCard({ balance }: LeaveBalanceCardProps) {
  const total = balance.total_days + balance.carry_over_days;
  const used = balance.used_days;
  const pending = balance.pending_days;
  const available = total - used - pending;
  const usedPercentage = (used / total) * 100;

  return (
    <Card>
      <CardHeader className="pb-3">
        <div className="flex justify-between items-start">
          <div>
            <CardTitle className="text-lg">{balance.name_en}</CardTitle>
            <p className="text-sm text-gray-500">{balance.is_paid ? 'Paid' : 'Unpaid'}</p>
          </div>
          <div
            className="w-3 h-3 rounded-full"
            style={{ backgroundColor: balance.color }}
            title={balance.name_en}
          />
        </div>
      </CardHeader>
      <CardContent className="space-y-4">
        <div className="space-y-2">
          <div className="flex justify-between text-sm">
            <span className="text-gray-600">Used</span>
            <span className="font-medium">
              {used} / {total} days
            </span>
          </div>
          <Progress value={Math.min(usedPercentage, 100)} className="h-2" />
        </div>

        <div className="grid grid-cols-2 gap-4 text-sm">
          <div className="bg-blue-50 p-3 rounded">
            <p className="text-gray-600">Available</p>
            <p className="text-xl font-bold text-blue-600">{Math.max(0, available)}</p>
          </div>
          <div className="bg-yellow-50 p-3 rounded">
            <p className="text-gray-600">Pending</p>
            <p className="text-xl font-bold text-yellow-600">{pending}</p>
          </div>
        </div>

        {balance.carry_over_days > 0 && (
          <div className="bg-green-50 p-2 rounded text-sm">
            <p className="text-gray-600">Carry Over:</p>
            <p className="font-medium text-green-700">{balance.carry_over_days} days</p>
          </div>
        )}
      </CardContent>
    </Card>
  );
}
