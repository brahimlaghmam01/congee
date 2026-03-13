'use client';

import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { LeaveBalance } from '@/lib/hooks/useLeaves';

interface QuickStatsProps {
  balances: LeaveBalance[];
}

export function QuickStats({ balances }: QuickStatsProps) {
  const totalDays = balances.reduce((sum, b) => sum + (b.total_days + b.carry_over_days), 0);
  const usedDays = balances.reduce((sum, b) => sum + b.used_days, 0);
  const pendingDays = balances.reduce((sum, b) => sum + b.pending_days, 0);
  const availableDays = totalDays - usedDays - pendingDays;

  const stats = [
    {
      label: 'Total Leave Days',
      value: totalDays,
      color: 'bg-blue-50 text-blue-700',
    },
    {
      label: 'Days Used',
      value: usedDays,
      color: 'bg-red-50 text-red-700',
    },
    {
      label: 'Days Pending',
      value: pendingDays,
      color: 'bg-yellow-50 text-yellow-700',
    },
    {
      label: 'Days Available',
      value: Math.max(0, availableDays),
      color: 'bg-green-50 text-green-700',
    },
  ];

  return (
    <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
      {stats.map((stat) => (
        <Card key={stat.label}>
          <CardHeader className="pb-2">
            <CardTitle className="text-sm font-medium text-gray-600">{stat.label}</CardTitle>
          </CardHeader>
          <CardContent>
            <div className={`text-3xl font-bold ${stat.color} p-3 rounded`}>{stat.value}</div>
          </CardContent>
        </Card>
      ))}
    </div>
  );
}
