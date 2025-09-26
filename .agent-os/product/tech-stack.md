# Technical Stack

> Last Updated: 2025-09-26
> Version: 1.0.0

## Application Framework

- **Framework:** Laravel
- **Version:** 12.31.1
- **PHP Version:** 8.2+

## Database

- **Primary Database:** SQLite (development)
- **Production Options:** MySQL/PostgreSQL
- **Queue Storage:** Database driver
- **Migration System:** Laravel Artisan migrations

## JavaScript

- **Framework:** Livewire Volt (PHP-based reactivity)
- **Build Tool:** Vite
- **No Traditional JS Framework:** Vue/React not used

## CSS Framework

- **Framework:** Tailwind CSS
- **Version:** v4
- **Component System:** Flux UI components

## Authentication & Security

- **Authentication:** Laravel built-in + WorkOS integration
- **Session Management:** WorkOS session validation
- **Authorization:** Laravel gates and policies

## Email System

- **Queue System:** Laravel Queue with database driver
- **Email Processing:** Background job workers
- **Logging:** Custom email delivery tracking
- **Templates:** Blade-based email templates

## Development Tools

- **Code Formatting:** Laravel Pint
- **Testing:** PHPUnit with Laravel testing utilities
- **Asset Compilation:** Vite with hot module replacement
- **Logging:** Laravel Pail for real-time log viewing

## Deployment Architecture

- **Queue Workers:** Background processes for email job handling
- **Static Assets:** Vite-compiled CSS/JS bundles
- **Environment Configuration:** .env-based configuration
- **Process Management:** Composer scripts for development workflow

## Key Technical Decisions

- **Livewire over SPA:** Chosen for simplicity and server-side rendering benefits
- **Database Queue:** Reliable job processing without external queue services
- **SQLite Default:** Simplified development and deployment for small-scale usage
- **WorkOS Integration:** Professional authentication without custom user management