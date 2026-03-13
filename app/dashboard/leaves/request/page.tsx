import { LeaveRequestForm } from '@/components/leaves/leave-request-form';

export const metadata = {
  title: 'Request Leave - Leave Management System',
  description: 'Submit a new leave request',
};

export default function LeaveRequestPage() {
  return (
    <div className="py-8">
      <LeaveRequestForm />
    </div>
  );
}
