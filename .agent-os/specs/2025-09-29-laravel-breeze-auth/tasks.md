# Spec Tasks

These are the tasks to be completed for the spec detailed in @.agent-os/specs/2025-09-29-laravel-breeze-auth/spec.md

> Created: 2025-09-29
> Status: Ready for Implementation

## Tasks

### 1. Install and Configure Laravel Breeze

- [x] **1.1** Write feature tests for Breeze authentication flows (registration, login, logout, password reset)
- [x] **1.2** Install Laravel Breeze package via Composer
- [x] **1.3** Run Breeze installation with Livewire stack option
- [x] **1.4** Configure Breeze views to use Flux UI components instead of default Blade components
- [x] **1.5** Update authentication configuration in `config/auth.php` if needed
- [x] **1.6** Run tests to verify basic Breeze installation is working

### 2. Update Database Schema

- [x] **2.1** Write migration tests for user table updates
- [x] **2.2** Create migration to add missing columns to users table (email_verified_at, remember_token if not present)
- [x] **2.3** Update User model to include Breeze traits and implement required interfaces
- [x] **2.4** Create database factory for User model testing
- [x] **2.5** Run migrations and verify database schema
- [x] **2.6** Run tests to verify user model functionality

### 3. Remove WorkOS Dependencies

- [x] **3.1** Write tests for routes that previously used WorkOS middleware
- [x] **3.2** Remove WorkOS service provider from `config/app.php` and `bootstrap/providers.php`
- [x] **3.3** Remove WorkOS configuration from `.env` and `config/` files
- [x] **3.4** Remove WorkOS packages from `composer.json`
- [x] **3.5** Update middleware stack to use Laravel's built-in auth middleware
- [x] **3.6** Remove WorkOS-specific middleware classes
- [x] **3.7** Run Composer update to remove WorkOS dependencies
- [x] **3.8** Run tests to verify WorkOS removal doesn't break existing functionality

### 4. Integrate Breeze with Flux UI

- [x] **4.1** Write UI tests for authentication forms with Flux components
- [x] **4.2** Replace Breeze's default login form with Flux UI components
- [x] **4.3** Replace Breeze's default registration form with Flux UI components
- [x] **4.4** Replace Breeze's default password reset forms with Flux UI components
- [x] **4.5** Replace Breeze's default password confirmation form with Flux UI components
- [x] **4.6** Update email verification view with Flux UI components
- [x] **4.7** Style authentication layouts to match existing application design
- [x] **4.8** Run UI tests to verify form functionality and styling

### 5. Setup Email Verification and Password Reset

- [x] **5.1** Write tests for email verification flow
- [x] **5.2** Write tests for password reset flow
- [x] **5.3** Configure email verification in User model and routes
- [x] **5.4** Update email templates for verification and password reset to match application branding
- [x] **5.5** Configure mail settings for authentication emails
- [x] **5.6** Test email verification workflow end-to-end
- [x] **5.7** Test password reset workflow end-to-end
- [x] **5.8** Run tests to verify email functionality

### 6. Update Application Routes and Navigation

- [x] **6.1** Write tests for protected routes with new authentication
- [x] **6.2** Update `routes/web.php` to use Laravel's built-in auth middleware
- [x] **6.3** Update navigation components to use Breeze authentication helpers
- [x] **6.4** Update dashboard and settings access control
- [x] **6.5** Remove any WorkOS-specific route definitions
- [x] **6.6** Run tests to verify route protection is working correctly

### 7. Update Livewire Components

- [x] **7.1** Write tests for Livewire components that interact with authentication
- [x] **7.2** Update any Livewire components that reference WorkOS user data
- [x] **7.3** Update user profile and settings components to use Laravel's user model
- [x] **7.4** Update any authorization checks in Livewire components
- [x] **7.5** Run tests to verify Livewire integration with Breeze

### 8. Configuration and Environment Updates

- [x] **8.1** Write tests for application configuration
- [x] **8.2** Update `.env.example` to remove WorkOS variables and add Laravel auth variables
- [x] **8.3** Update documentation to reflect authentication changes
- [x] **8.4** Create data migration script if needed to preserve existing user data
- [x] **8.5** Update deployment scripts to handle authentication changes
- [x] **8.6** Run tests to verify configuration changes

### 9. Security and Performance Testing

- [x] **9.1** Write security tests for authentication endpoints
- [x] **9.2** Test rate limiting on authentication routes
- [x] **9.3** Test CSRF protection on authentication forms
- [x] **9.4** Test session handling and security
- [x] **9.5** Performance test authentication flows
- [x] **9.6** Run security tests to verify protection against common attacks

### 10. Final Integration and Cleanup

- [x] **10.1** Run full test suite to ensure no regressions
- [x] **10.2** Update CLAUDE.md to reflect authentication changes
- [x] **10.3** Remove any unused WorkOS-related files and code
- [x] **10.4** Update any remaining documentation references to WorkOS
- [x] **10.5** Test complete user journey from registration to application usage
- [x] **10.6** Run final integration tests
- [x] **10.7** Verify all tests pass and application is working correctly