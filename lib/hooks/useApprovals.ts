import useSWR from 'swr';
import { useApi } from './useApi';
import { useCallback } from 'react';

export interface PendingApproval {
  id: number;
  user_id: number;
  leave_type_id: number;
  start_date: string;
  end_date: string;
  num_days: number;
  status: string;
  reason: string;
  full_name: string;
  email: string;
  department: string;
  name_en: string;
  name_fr: string;
  name_ar: string;
  color: string;
  created_at: string;
}

export function useApprovals() {
  const { get, post } = useApi();

  // Fetch pending approvals
  const { data: pendingApprovals, isLoading, mutate } = useSWR<PendingApproval[]>(
    '/api/approvals/pending',
    () => get<PendingApproval[]>('/api/approvals/pending').then((res) => res.data || []),
    { revalidateOnFocus: false }
  );

  const approveRequest = useCallback(
    async (requestId: number, comment?: string) => {
      try {
        await post(`/api/approvals/requests/${requestId}/approve`, { id: requestId, comment });
        await mutate();
        return true;
      } catch (error) {
        throw error;
      }
    },
    [post, mutate]
  );

  const rejectRequest = useCallback(
    async (requestId: number, comment?: string) => {
      try {
        await post(`/api/approvals/requests/${requestId}/reject`, { id: requestId, comment });
        await mutate();
        return true;
      } catch (error) {
        throw error;
      }
    },
    [post, mutate]
  );

  return {
    pendingApprovals: pendingApprovals || [],
    isLoading,
    approveRequest,
    rejectRequest,
    mutate,
  };
}
