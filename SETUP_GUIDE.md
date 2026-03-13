# Leave Management System - Setup Guide

## Project Overview

This is a comprehensive Leave Management System with a Next.js frontend and PHP backend. The system supports role-based access (employees, managers, admins), leave request workflows, approvals, and reporting.

## Architecture

- **Frontend**: Next.js 16 + React 19 + TypeScript + Tailwind CSS + shadcn/ui
- **Backend**: PHP REST API
- **Database**: MySQL 8.0+
- **Authentication**: JWT tokens with bcrypt password hashing
- **State Management**: SWR for client-side data fetching and caching

## Quick Start

### Prerequisites

- Node.js 18+ and pnpm
- PHP 8.0+
- MySQL 8.0+ or compatible database
- API Gateway/Nginx or local PHP server

### Database Setup

1. **Create the database schema:**
   ```bash
   mysql -u root -p < scripts/01-create-database.sql
   ```

   This will create:
   - All required tables (users, leave_types, leave_balances, leave_requests, leave_approvals, audit_logs)
   - Seed data with test users (admin, manager, employees)
   - Initial leave type definitions and balances

   **Default Credentials:**
   - Admin: `admin@leavemgmt.com` / `admin123`
   - Manager: `manager@leavemgmt.com` / `manager123`
   - Employee: `employee1@leavemgmt.com` / `admin123`

### Frontend Setup

1. **Install dependencies:**
   ```bash
   pnpm install
   ```

2. **Set environment variables:**
   ```bash
   # Create .env.local in project root
   NEXT_PUBLIC_API_URL=http://localhost:8000
   ```

3. **Run development server:**
   ```bash
   pnpm dev
   ```

   The frontend will be available at `http://localhost:3000`

### Backend (PHP) Setup

1. **Configure PHP environment:**
   ```bash
   cd api
   cp .env.example .env
   ```

2. **Update `.env` with your database credentials:**
   ```
   DB_HOST=localhost
   DB_PORT=3306
   DB_NAME=leave_management
   DB_USER=root
   DB_PASSWORD=
   JWT_SECRET=your-secret-key-change-this
   FRONTEND_URL=http://localhost:3000
   ```

3. **Start a local PHP server:**
   ```bash
   cd api
   php -S localhost:8000
   ```

   The API will be available at `http://localhost:8000/api`

## Project Structure

### Frontend (`/app`, `/components`, `/lib`)

- **`/app`**: Page routes and layouts
  - `/auth`: Login and registration pages
  - `/dashboard`: Main application area
  - `/dashboard/leaves`: Leave request management
  - `/dashboard/approvals`: Approval workflows (managers only)
  - `/dashboard/admin`: Admin panel (admins only)

- **`/components`**: Reusable React components
  - `auth/`: Login and registration forms
  - `dashboard/`: Dashboard components
  - `layout/`: Navigation and layout components
  - `ui/`: shadcn/ui components

- **`/lib`**: Utilities and hooks
  - `auth-context.tsx`: Authentication state management
  - `hooks/useApi.ts`: API client hook
  - `hooks/useLeaves.ts`: Leave data management
  - `hooks/useApprovals.ts`: Approval data management
  - `protected-route.tsx`: Route protection wrapper

### Backend (`/api`)

- **`/config`**: Database connection and configuration
  - `Database.php`: PDO database wrapper
  
- **`/middleware`**: Middleware functions
  - `Auth.php`: JWT verification and role checking
  
- **`/models`**: Data models
  - `User.php`: User model
  - `Leave.php`: Leave request model
  - `LeaveBalance.php`: Balance calculations
  
- **`/services`**: Business logic
  - `AuthService.php`: Authentication logic
  - `LeaveService.php`: Leave request logic
  - `ApprovalService.php`: Approval workflow logic
  
- **`/controllers`**: API endpoints
  - `AuthController.php`: Auth endpoints
  - `LeaveController.php`: Leave endpoints
  - `ApprovalController.php`: Approval endpoints

## Key Features Implemented

### Phase 1 ✅ - Authentication & Database
- MySQL database schema with audit logging
- JWT-based authentication with bcrypt hashing
- Role-based access control (RBAC)
- User registration and login flows
- Session management

### Phase 2 ✅ - Frontend Auth
- Login and registration pages
- Auth context provider
- Protected routes
- API client hook with SWR
- Dashboard layout with navbar

### Phase 3 ✅ - Leave Management
- Leave request creation with validation
- Balance calculations and tracking
- Overlap detection for leave requests
- Manager approval workflow
- Pending/approved/rejected status tracking
- Automatic balance updates

### Coming Soon
- **Phase 4**: Complete dashboard with charts and analytics
- **Phase 5**: Reporting and PDF/Excel export
- **Phase 6**: Admin panel for user and leave type management
- **Phase 7**: Internationalization (English, French, Arabic) with RTL support

## API Endpoints

### Authentication
- `POST /api/auth/register` - Create account
- `POST /api/auth/login` - Sign in
- `POST /api/auth/refresh-token` - Refresh JWT
- `GET /api/auth/me` - Get current user
- `POST /api/auth/change-password` - Change password

### Leaves
- `GET /api/leaves/types` - Get leave types
- `GET /api/leaves/balance` - Get user balance
- `POST /api/leaves/request` - Submit leave request
- `GET /api/leaves/requests` - List user requests
- `GET /api/leaves/requests/:id` - Get request details
- `DELETE /api/leaves/requests/:id` - Cancel request

### Approvals (Manager/Admin only)
- `GET /api/approvals/pending` - Get pending approvals
- `POST /api/approvals/requests/:id/approve` - Approve leave
- `POST /api/approvals/requests/:id/reject` - Reject leave

## Database Schema

### Users Table
- Roles: employee, manager, admin
- Stores full_name, email, phone, department
- Language preference for i18n support

### Leave Types
- Multilingual names (English, French, Arabic)
- Color coding for UI
- Max days per year configuration
- Paid/unpaid status

### Leave Balances
- Tracks annual allocation and usage per user
- Supports carry-over days
- Separate tracking for pending vs approved leaves
- Year-based records for historical tracking

### Leave Requests
- Status: pending, approved, rejected
- Automatic day calculation from date ranges
- Reason and attachment storage
- Timestamp tracking

### Audit Logs
- Immutable records of all changes
- IP address and user agent tracking
- JSON change history
- Admin review capability

## Security Features

- **Password Security**: Bcrypt hashing with cost factor 10
- **Token Security**: JWT with configurable expiry
- **CORS**: Properly configured for frontend domain
- **Input Validation**: Comprehensive validation on all endpoints
- **Authorization**: Role-based access checks
- **Audit Trail**: Complete logging of sensitive operations
- **SQL Injection Protection**: Parameterized queries throughout

## Deployment

### Frontend (Vercel/Netlify)
```bash
# Build
pnpm build

# Deploy
# Push to your Git repository, connect to Vercel/Netlify
```

### Backend (Shared Hosting/VPS)
1. Upload API folder to server
2. Configure `.env` with production database
3. Set `ENVIRONMENT=production` in `.env`
4. Configure web server (Apache/Nginx) to point to `/api/index.php`
5. Enable HTTPS and configure proper CORS

### Database (Cloud Provider)
- Use AWS RDS, DigitalOcean, or similar managed MySQL service
- Ensure proper backups and security groups
- Update `DB_HOST` in PHP `.env`

## Troubleshooting

### Database Connection Error
- Check MySQL is running
- Verify credentials in `api/.env`
- Ensure database `leave_management` exists

### API Not Responding
- Check PHP server is running: `php -S localhost:8000`
- Verify `NEXT_PUBLIC_API_URL` matches API URL
- Check browser console for CORS errors

### CORS Errors
- Update `FRONTEND_URL` in `api/.env`
- Ensure it matches your frontend URL exactly
- Restart PHP server after changes

### Login Issues
- Verify credentials in database seed data
- Check JWT_SECRET in `api/.env`
- Review browser localStorage for auth tokens

## Next Steps

1. **Configure Email**: Add SMTP settings for notifications
2. **Add User Management**: Admin panel for user creation
3. **Implement Reporting**: Leave statistics and analytics
4. **Add Localization**: Multilingual UI support
5. **Set Up Monitoring**: Error tracking and analytics
6. **Configure SSL**: HTTPS for production
7. **Database Backups**: Automated backup strategy

## Support

For issues or questions, review the implementation plan at `/v0_plans/neat-map.md` or check the code comments in the respective files.

---

**Last Updated**: 2024
**Version**: 1.0.0
