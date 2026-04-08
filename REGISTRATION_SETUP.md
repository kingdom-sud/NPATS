# User Registration System Setup Guide

## Overview
The NPATS system now includes a complete user registration system with email verification and password reset functionality.

## Database Setup Required

### 1. Import Email Verification Fields
Run this SQL to add email verification columns:
```sql
-- Import: database/add_email_verification.sql
```

### 2. Import Password Reset Fields  
Run this SQL to add password reset columns:
```sql
-- Import: database/add_password_reset.sql
```

### 3. Update Existing Demo Accounts
The migration scripts will automatically mark existing demo accounts as verified.

## New Features Added

### Registration System
- **URL**: `/register.php`
- **Features**: 
  - Username validation (3-50 chars, alphanumeric + underscore)
  - Email verification required
  - Strong password requirements
  - Role selection (Applicant/Officer)
  - Duplicate prevention

### Email Verification
- **URL**: `/verify.php?token=TOKEN`
- **Features**:
  - Secure token-based verification
  - 1-hour expiry for reset tokens
  - Auto-redirect after verification

### Password Reset
- **Forgot Password**: `/forgot-password.php`
- **Reset Password**: `/reset-password.php?token=TOKEN`
- **Features**:
  - Secure token generation
  - 1-hour expiry
  - Email notifications (demo shows links directly)

### Account Management
- **URL**: `/profile.php`
- **Features**:
  - Update full name and email
  - Change password
  - Email re-verification if email changes
  - Activity logging

## Updated Login Page
- Added "Create New Account" button
- Added "Forgot Password?" link
- Shows demo account credentials
- Enforces email verification check

## Navigation Updates
- Added "Profile" link for logged-in users
- Updated to show user info in navigation

## Security Features
- CSRF protection on all forms
- Strong password requirements
- Email verification required
- Secure token generation
- Activity logging for all actions
- Session management

## Password Requirements
- Minimum 8 characters
- Must contain uppercase letter
- Must contain lowercase letter  
- Must contain number
- Must contain special character (@$!%*?&)

## Demo Accounts (Pre-verified)
| Username | Password | Role |
|----------|-----------|------|
| admin | Admin@12345 | admin |
| officer | Officer@12345 | officer |
| applicant | Applicant@12345 | applicant |

## Usage Flow
1. **New User**: Register at `/register.php`
2. **Email Verification**: Check email (or use demo link shown)
3. **Login**: Sign in at `/login.php`
4. **Profile Management**: Update settings at `/profile.php`
5. **Password Reset**: Use forgot password if needed

## Email Configuration (Production)
Currently shows verification/reset links directly for demo. In production:
- Configure SMTP settings in `includes/config.php`
- Update registration and reset scripts to send actual emails
- Add email template system

## Database Schema Updates
The system now includes these additional columns in the `users` table:
- `email_verification_token` (VARCHAR 64)
- `email_verified_at` (DATETIME)
- `password_reset_token` (VARCHAR 64)  
- `password_reset_expires` (DATETIME)

## Testing
1. Run the SQL migration scripts
2. Try registering a new account
3. Verify email (use the demo link shown)
4. Test login with new account
5. Test password reset functionality
6. Update profile information

The system is now ready for user self-registration with proper security measures!
