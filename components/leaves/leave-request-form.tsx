'use client';

import { useState } from 'react';
import { useRouter } from 'next/navigation';
import { useLeaves } from '@/lib/hooks/useLeaves';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
  Select,
  SelectContent,
  SelectItem,
  SelectTrigger,
  SelectValue,
} from '@/components/ui/select';

export function LeaveRequestForm() {
  const router = useRouter();
  const { leaveTypes, createLeaveRequest, getAvailableDays } = useLeaves();
  const [leaveTypeId, setLeaveTypeId] = useState<string>('');
  const [startDate, setStartDate] = useState<string>('');
  const [endDate, setEndDate] = useState<string>('');
  const [reason, setReason] = useState<string>('');
  const [error, setError] = useState<string>('');
  const [isLoading, setIsLoading] = useState(false);

  const calculateDays = (start: string, end: string): number => {
    if (!start || !end) return 0;
    const startD = new Date(start);
    const endD = new Date(end);
    endD.setDate(endD.getDate() + 1);
    const diffTime = Math.abs(endD.getTime() - startD.getTime());
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    return diffDays;
  };

  const numDays = calculateDays(startDate, endDate);
  const selectedLeaveType = leaveTypes?.find((t) => t.id === parseInt(leaveTypeId));
  const availableDays = leaveTypeId ? getAvailableDays(parseInt(leaveTypeId)) : 0;

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError('');

    if (!leaveTypeId || !startDate || !endDate) {
      setError('Please fill in all required fields');
      return;
    }

    if (numDays <= 0) {
      setError('End date must be after start date');
      return;
    }

    if (availableDays < numDays) {
      setError(`Insufficient balance. Available: ${availableDays} days`);
      return;
    }

    setIsLoading(true);

    try {
      await createLeaveRequest(parseInt(leaveTypeId), startDate, endDate, reason);
      router.push('/dashboard/leaves');
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Failed to create request');
    } finally {
      setIsLoading(false);
    }
  };

  return (
    <Card className="max-w-2xl mx-auto">
      <CardHeader>
        <CardTitle>Request Leave</CardTitle>
      </CardHeader>
      <CardContent>
        <form onSubmit={handleSubmit} className="space-y-6">
          {error && (
            <div className="p-3 rounded-md bg-red-50 border border-red-200 text-red-800 text-sm">
              {error}
            </div>
          )}

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div className="sm:col-span-2">
              <label className="text-sm font-medium">Leave Type *</label>
              <Select value={leaveTypeId} onValueChange={setLeaveTypeId}>
                <SelectTrigger>
                  <SelectValue placeholder="Select leave type" />
                </SelectTrigger>
                <SelectContent>
                  {leaveTypes?.map((type) => (
                    <SelectItem key={type.id} value={type.id.toString()}>
                      {type.name_en}
                    </SelectItem>
                  ))}
                </SelectContent>
              </Select>
            </div>

            {selectedLeaveType && (
              <div className="sm:col-span-2 p-3 bg-blue-50 rounded border border-blue-200">
                <p className="text-sm text-gray-600">
                  <span className="font-medium">Available:</span> {availableDays} days
                </p>
                <p className="text-sm text-gray-600">
                  <span className="font-medium">Type:</span>{' '}
                  {selectedLeaveType.is_paid ? 'Paid' : 'Unpaid'} leave
                </p>
              </div>
            )}

            <div>
              <label className="text-sm font-medium">Start Date *</label>
              <Input
                type="date"
                value={startDate}
                onChange={(e) => setStartDate(e.target.value)}
                disabled={isLoading}
                required
              />
            </div>

            <div>
              <label className="text-sm font-medium">End Date *</label>
              <Input
                type="date"
                value={endDate}
                onChange={(e) => setEndDate(e.target.value)}
                disabled={isLoading}
                required
              />
            </div>

            <div className="sm:col-span-2 p-3 bg-gray-50 rounded">
              <p className="text-sm font-medium">
                Total Days: <span className="text-lg font-bold text-blue-600">{numDays}</span>
              </p>
            </div>

            <div className="sm:col-span-2">
              <label className="text-sm font-medium">Reason (Optional)</label>
              <textarea
                className="w-full px-3 py-2 border rounded-md bg-white text-sm"
                placeholder="Provide a reason for your leave request"
                value={reason}
                onChange={(e) => setReason(e.target.value)}
                disabled={isLoading}
                rows={4}
              />
            </div>
          </div>

          <div className="flex gap-3 justify-end">
            <Button
              type="button"
              variant="outline"
              onClick={() => router.back()}
              disabled={isLoading}
            >
              Cancel
            </Button>
            <Button type="submit" disabled={isLoading || numDays <= 0}>
              {isLoading ? 'Submitting...' : 'Submit Request'}
            </Button>
          </div>
        </form>
      </CardContent>
    </Card>
  );
}
