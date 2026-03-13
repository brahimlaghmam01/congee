export default function AuthLayout({ children }: { children: React.ReactNode }) {
  return (
    <div className="min-h-screen bg-gradient-to-br from-blue-50 to-gray-50 flex items-center justify-center p-4">
      <div className="w-full">
        {/* Logo/Header */}
        <div className="flex flex-col items-center mb-8">
          <h1 className="text-3xl font-bold text-blue-600">LeaveHub</h1>
          <p className="text-gray-600 mt-2">Leave Management System</p>
        </div>

        {/* Form Container */}
        <div className="flex justify-center">{children}</div>

        {/* Footer */}
        <div className="text-center mt-8 text-sm text-gray-600">
          <p>© 2024 Leave Management System. All rights reserved.</p>
        </div>
      </div>
    </div>
  );
}
