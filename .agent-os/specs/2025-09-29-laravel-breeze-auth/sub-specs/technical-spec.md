# Technical Specification

This is the technical specification for the spec detailed in @.agent-os/specs/2025-09-29-laravel-breeze-auth/spec.md

> Created: 2025-09-29
> Version: 1.0.0

## Technical Requirements

### Laravel Breeze Installation with Livewire Stack

**Installation Process:**
- Install Laravel Breeze package via Composer
- Publish Breeze scaffolding with Livewire stack option: `php artisan breeze:install livewire`
- Ensure compatibility with existing Flux UI components
- Maintain current Tailwind CSS v4 configuration during installation

**Configuration Requirements:**
- Configure Breeze to work with existing Livewire Volt components
- Preserve current asset compilation setup (Vite + Tailwind CSS v4)
- Ensure authentication views integrate seamlessly with Flux component library

### Removal of WorkOS Dependencies and Configuration

**WorkOS Package Removal:**
- Remove `laravel/workos` package from composer.json
- Clean up WorkOS-related configuration files and environment variables
- Remove WorkOS middleware from HTTP kernel and route definitions
- Delete WorkOS-specific service provider configurations

**Configuration Cleanup:**
- Remove WorkOS authentication guards from `config/auth.php`
- Clean up WorkOS-related environment variables from `.env` files
- Remove any WorkOS callback routes and controllers
- Update bootstrap/providers.php to remove WorkOS service provider

### Authentication Middleware Updates

**Middleware Configuration:**
- Replace WorkOS authentication middleware with Laravel Breeze's standard `auth` middleware
- Update route protection to use Laravel's built-in authentication guards
- Ensure `web` middleware group includes proper session and CSRF protection
- Configure `auth:web` guard for protected routes

**Route Protection Patterns:**
- Update all authenticated routes to use `auth` middleware instead of WorkOS-specific middleware
- Implement proper redirect behavior for unauthenticated users to `/login`
- Ensure dashboard and settings routes maintain proper authentication requirements

### Flux UI Component Integration Requirements

**Authentication View Integration:**
- Modify Breeze authentication views to use Flux UI components
- Replace default Breeze form components with Flux equivalents:
  - `flux:input` for form inputs
  - `flux:button` for form submissions
  - `flux:checkbox` for remember me functionality
- Maintain consistent styling with existing application design

**Layout Consistency:**
- Ensure authentication views inherit from existing app layout structure
- Integrate with current navigation and sidebar components
- Preserve Flux theming and design system consistency

### Email Verification Setup with Existing Mail System

**Email Verification Configuration:**
- Enable Laravel's built-in email verification feature in User model
- Configure email verification routes and middleware
- Integrate with existing mail system configuration (MAIL_* environment variables)
- Ensure verification emails use existing email templates and styling

**Integration Requirements:**
- Leverage current email queue system for verification email delivery
- Maintain compatibility with existing Horizon queue monitoring
- Use existing Redis queue configuration for email processing
- Ensure verification emails follow current email design patterns

### Session and Authentication Guard Configuration

**Session Configuration:**
- Maintain existing session driver configuration (likely Redis for production)
- Ensure session lifetime and security settings align with business requirements
- Configure proper session cleanup and garbage collection

**Authentication Guard Setup:**
- Configure `web` guard as default authentication guard
- Set up proper user provider configuration for Eloquent
- Ensure password reset functionality works with existing User model
- Configure remember token functionality for persistent sessions

**Security Requirements:**
- Implement proper password hashing using Laravel's default bcrypt
- Configure rate limiting for authentication attempts
- Set up proper CSRF protection for authentication forms
- Ensure secure session cookie configuration

### Route Protection Patterns

**Protected Route Implementation:**
- Apply `auth` middleware to dashboard routes (`/dashboard`, `/settings/*`)
- Implement proper guest middleware for authentication routes
- Configure redirects for authenticated/unauthenticated users
- Maintain existing route structure while updating protection

**Middleware Stack:**
- Ensure web middleware group includes: `session`, `csrf`, `throttle:web`
- Configure authentication middleware with proper redirect behavior
- Implement email verification middleware where required
- Maintain compatibility with existing Livewire middleware requirements

## External Dependencies

### laravel/breeze Package

**Package Justification:**
Laravel Breeze provides a minimal, simple authentication scaffolding that integrates seamlessly with Livewire. It offers:
- Pre-built authentication views and controllers
- Email verification functionality
- Password reset capabilities
- User registration and login flows
- Lightweight implementation without unnecessary complexity
- Perfect alignment with Laravel's authentication patterns
- Native Livewire stack support

**Version Requirements:**
- Latest stable version compatible with Laravel 12.x
- Ensure compatibility with existing PHP 8.2+ requirements
- Verify compatibility with current Livewire and Flux versions

### Package Removal: laravel/workos

**Removal Justification:**
The WorkOS package adds unnecessary complexity and external dependencies for a system that can function with Laravel's built-in authentication. Removing it provides:
- Simplified authentication flow
- Reduced external service dependencies
- Lower maintenance overhead
- Better integration with Laravel ecosystem
- Elimination of potential single points of failure
- Reduced configuration complexity

**Migration Considerations:**
- Ensure existing user data remains intact during transition
- Maintain user session continuity where possible
- Plan for potential downtime during authentication system transition
- Create backup procedures for user authentication data