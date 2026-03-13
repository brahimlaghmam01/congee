import useSWR from 'swr';
import { useApi } from './useApi';
import { useCallback } from 'react';

export interface LeaveBalance {
  id: number;
  user_id: number;
  leave_type_id: number;
  year: number;
  total_days: number;
  used_days: number;
  pending_days: number;
  carry_over_days: number;
  name_en: string;
  name_fr: string;
  name_ar: string;
  color: string;
  is_paid: boolean;
}

export interface LeaveRequest {
  id: number;
  user_id: number;
  leave_type_id: number;
  start_date: string;
  end_date: string;
  num_days: number;
  status: 'pending' | 'approved' | 'rejected';
  reason: string;
  name_en: string;
  name_fr: string;
  name_ar: string;
  color: string;
  created_at: string;
  updated_at: string;
}

export interface LeaveType {
  id: number;
  name_en: string;
  name_fr: string;
  name_ar: string;
  description: string;
  color: string;
  max_days_per_year: number;
  requires_approval: boolean;
  is_paid: boolean;
}

export function useLeaves() {
  const { get, post, delete: delete_ } = useApi();

  // Fetch leave types
  const { data: leaveTypes, isLoading: typesLoading, mutate: mutateTypes } = useSWR<LeaveType[]>(
    '/api/leaves/types',
    () => get<LeaveType[]>('/api/leaves/types').then((res) => res.data || [])
  );

  // Fetch leave balance
  const { data: balances, isLoading: balancesLoading, mutate: mutateBalances } = useSWR<LeaveBalance[]>(
    '/api/leaves/balance',
    () => get<LeaveBalance[]>('/api/leaves/balance').then((res) => res.data || [])
  );

  // Fetch leave requests
  const { data: requests, isLoading: requestsLoading, mutate: mutateRequests } = useSWR<LeaveRequest[]>(
    '/api/leaves/requests',
    () => get<LeaveRequest[]>('/api/leaves/requests').then((res) => res.data || [])
  );

  const createLeaveRequest = useCallback(
    async (leaveTypeId: number, startDate: string, endDate: string, reason: string) => {
      try {
        await post('/api/leaves/request', {
          leave_type_id: leaveTypeId,
          start_date: startDate,
          end_date: endDate,
          reason,
        });
        await mutateRequests();
        await mutateBalances();
        return true;
      } catch (error) {
        throw error;
      }
    },
    [post, mutateRequests, mutateBalances]
  );

  const cancelLeaveRequest = useCallback(
    async (requestId: number) => {
      try {
        await delete_(`/api/leaves/requests/${requestId}`);
        await mutateRequests();
        await mutateBalances();
        return true;
      } catch (error) {
        throw error;
      }
    },
    [delete_, mutateRequests, mutateBalances]
  );

  const getAvailableDays = useCallback(
    (leaveTypeId: number): number => {
      if (!balances) return 0;
      const balance = balances.find((b) => b.leave_type_id === leaveTypeId);
      if (!balance) return 0;
      return balance.total_days + balance.carry_over_days - balance.used_days - balance.pending_days;
    },
    [balances]
  );

  return {
    leaveTypes,
    balances,
    requests,
    isLoading: typesLoading || balancesLoading || requestsLoading,
    createLeaveRequest,
    cancelLeaveRequest,
    getAvailableDays,
    mutateTypes,
    mutateBalances,
    mutateRequests,
  };
}
