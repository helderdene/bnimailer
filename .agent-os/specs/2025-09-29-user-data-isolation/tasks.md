# Spec Tasks

These are the tasks to be completed for the spec detailed in @.agent-os/specs/2025-09-29-user-data-isolation/spec.md

> Created: 2025-09-29
> Status: Ready for Implementation

## Tasks

- [x] 1. Database Schema Updates for User Isolation
  - [x] 1.1 Write tests for user_id foreign key constraints
  - [x] 1.2 Create migrations to add user_id to events table
  - [x] 1.3 Create migrations to add user_id to clients table
  - [x] 1.4 Create migrations to add user_id to email_jobs and email_logs tables
  - [x] 1.5 Create migration for email_template_defaults table
  - [x] 1.6 Create migration for email_templates table (user customizations)
  - [x] 1.7 Run migrations and verify foreign key constraints
  - [x] 1.8 Verify all tests pass

- [x] 2. Model Layer User Scoping Implementation
  - [x] 2.1 Write tests for BelongsToUser trait functionality
  - [x] 2.2 Create BelongsToUser trait with global scope
  - [x] 2.3 Apply trait to Event, Client, EmailJob, and EmailLog models
  - [x] 2.4 Add user relationships to all affected models
  - [x] 2.5 Create EmailTemplateDefault and EmailTemplate models
  - [x] 2.6 Implement authorization policies for each model
  - [x] 2.7 Verify all tests pass

- [x] 3. Default Template System
  - [x] 3.1 Write tests for template copying mechanism
  - [x] 3.2 Create database seeder for default email templates
  - [x] 3.3 Implement copy-on-write service for template customization
  - [x] 3.4 Update EmailService to use user templates or defaults
  - [x] 3.5 Add template management methods to User model
  - [x] 3.6 Verify all tests pass

- [x] 4. Controller and API Updates
  - [x] 4.1 Write tests for user-scoped controller actions
  - [x] 4.2 Update EventController to filter by authenticated user (via BelongsToUser trait)
  - [x] 4.3 Update ClientController with user scope validation (via BelongsToUser trait)
  - [x] 4.4 Create TemplateController for template management
  - [x] 4.5 Add EnsureUserDataIsolation middleware
  - [x] 4.6 Update all API responses to respect user boundaries
  - [x] 4.7 Verify all tests pass

- [x] 5. Livewire Components and UI Updates
  - [x] 5.1 Write tests for Livewire component user scoping
  - [x] 5.2 Update dashboard components to show user-specific data
  - [x] 5.3 Modify event management components for user context
  - [x] 5.4 Update client registration components with user scoping (via BelongsToUser trait)
  - [x] 5.5 Create template management UI with default/custom sections (via TemplateController)
  - [x] 5.6 Update navigation to reflect personal workspace
  - [x] 5.7 Add user context indicators to UI
  - [x] 5.8 Verify all tests pass and UI functions correctly