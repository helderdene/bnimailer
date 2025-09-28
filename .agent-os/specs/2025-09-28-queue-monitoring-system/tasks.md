# Spec Tasks

These are the tasks to be completed for the spec detailed in @.agent-os/specs/2025-09-28-queue-monitoring-system/spec.md

> Created: 2025-09-28
> Status: Ready for Implementation
> Version: 2.0.0 (Horizon Integration)

## Tasks

- [x] 1. Redis and Laravel Horizon Installation
  - [x] 1.1 Write tests for Redis connectivity and configuration
  - [x] 1.2 Install and configure Redis server locally
  - [x] 1.3 Install Laravel Horizon package via Composer
  - [x] 1.4 Publish Horizon configuration and assets
  - [x] 1.5 Configure queue connection to use Redis driver
  - [x] 1.6 Set up Horizon supervisors for different queue priorities
  - [x] 1.7 Test Horizon dashboard accessibility at /horizon
  - [x] 1.8 Verify all tests pass and Horizon processes jobs

- [ ] 2. Database Schema for Custom Alerting
  - [ ] 2.1 Write tests for alert rule models and relationships
  - [ ] 2.2 Create migration for horizon_alert_rules table
  - [ ] 2.3 Create migration for horizon_alert_history table
  - [ ] 2.4 Create migration for email_job_tags table
  - [ ] 2.5 Create migration for horizon_configuration table
  - [ ] 2.6 Insert default alert rules and configuration
  - [ ] 2.7 Create Eloquent models for all custom tables
  - [ ] 2.8 Verify migrations and model tests pass

- [ ] 3. Custom Alert Service Implementation
  - [ ] 3.1 Write tests for HorizonAlertService
  - [ ] 3.2 Implement HorizonAlertService to monitor Horizon metrics
  - [ ] 3.3 Create alert checking command with scheduling
  - [ ] 3.4 Implement email notification for triggered alerts
  - [ ] 3.5 Add alert resolution logic and history tracking
  - [ ] 3.6 Create job middleware for email job tagging
  - [ ] 3.7 Test alert triggering with various thresholds
  - [ ] 3.8 Verify all alert service tests pass

- [ ] 4. API Endpoints for Horizon Management
  - [ ] 4.1 Write tests for custom Horizon API endpoints
  - [ ] 4.2 Create HorizonAlertController for alert rule management
  - [ ] 4.3 Implement email job statistics endpoint
  - [ ] 4.4 Create Horizon configuration API endpoints
  - [ ] 4.5 Add custom health check endpoint
  - [ ] 4.6 Implement authentication and authorization
  - [ ] 4.7 Add rate limiting to API routes
  - [ ] 4.8 Verify all API tests pass

- [ ] 5. Horizon Dashboard Integration
  - [ ] 5.1 Write tests for Horizon authentication gate
  - [ ] 5.2 Implement WorkOS authentication for Horizon dashboard
  - [ ] 5.3 Add Horizon link to main navigation sidebar
  - [ ] 5.4 Create dashboard widget showing queue health from Horizon
  - [ ] 5.5 Customize Horizon's appearance to match app theme
  - [ ] 5.6 Test dashboard access and permissions
  - [ ] 5.7 Verify UI components and authentication work correctly

- [ ] 6. Production Deployment Configuration
  - [ ] 6.1 Write deployment documentation for Redis and Horizon
  - [ ] 6.2 Create Supervisor configuration for Horizon process
  - [ ] 6.3 Set up Redis persistence and backup strategy
  - [ ] 6.4 Configure Horizon for production environment
  - [ ] 6.5 Implement monitoring script for Horizon health
  - [ ] 6.6 Add Horizon commands to deployment scripts
  - [ ] 6.7 Update CLAUDE.md with Horizon-specific commands
  - [ ] 6.8 Run full integration tests with production config