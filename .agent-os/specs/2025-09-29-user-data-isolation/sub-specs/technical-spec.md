# Technical Specification

This is the technical specification for the spec detailed in @.agent-os/specs/2025-09-29-user-data-isolation/spec.md

> Created: 2025-09-29
> Version: 1.0.0

## Technical Requirements

### Laravel Global Scopes Implementation
- Implement a `UserScope` global scope that automatically filters all queries by authenticated user ID
- Apply to models: Event, Client, EmailJob, EmailLog, EmailTemplate (user copies)
- Use Laravel's `booted()` method to register global scopes on relevant models
- Implement trait `BelongsToUser` for consistent user scoping across models

### Authentication & Authorization Layer
- Extend existing Laravel Breeze authentication to include user context in all requests
- Implement authorization policies for each model to verify ownership
- Add middleware `EnsureUserDataIsolation` to validate user access on all routes
- Modify existing controllers to use `auth()->id()` for all data operations

### Default Template System
- Create `email_template_defaults` table for system-wide templates (read-only)
- Implement copy-on-write mechanism when users customize templates
- Add `is_default` flag to distinguish system vs user templates
- Create seeder for initial default templates (reminders, follow-ups, attendance-based)

### Query Optimization
- Add composite indexes on (user_id, created_at) for main tables
- Implement eager loading strategies to prevent N+1 queries in user-scoped contexts
- Cache user-specific counts and metrics in Redis with user-prefixed keys

### Livewire Component Updates
- Update all Livewire components to use authenticated user context
- Modify component queries to automatically filter by current user
- Update dashboard widgets to show user-specific metrics only
- Ensure real-time updates respect user boundaries

### Data Validation Rules
- Add user_id validation to all form requests
- Implement custom validation rule `UserOwns` for relationship validation
- Ensure bulk operations respect user boundaries
- Add database-level foreign key constraints with user_id

## UI/UX Specifications

### Dashboard Personalization
- Display "Your Events", "Your Clients", "Your Campaigns" with personal pronouns
- Show user-specific statistics and analytics
- Remove any global or system-wide metrics from user views

### Template Management Interface
- Separate sections for "Default Templates" (read-only) and "My Templates"
- "Customize" button on default templates creates user copy
- Visual indicators (icons/badges) to distinguish default vs customized templates

### Navigation Updates
- Update sidebar to reflect personal workspace concept
- Add user email/name in header to reinforce personal context
- Remove any admin or system-wide navigation items for regular users

## External Dependencies

- Laravel Global Scopes (built-in Laravel feature)
- Laravel Authorization Policies (built-in Laravel feature)
- Redis for user-scoped caching
- Existing Laravel Breeze authentication system