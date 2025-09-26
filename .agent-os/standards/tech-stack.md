# Tech Stack

## Context

Global tech stack defaults for Agent OS projects, overridable in project-specific `.agent-os/product/tech-stack.md`.

- App Framework: Laravel 12.31.1
- Language: PHP 8.2+
- Primary Database: SQLite (default), MySQL/PostgreSQL compatible
- ORM: Eloquent (Laravel's ORM)
- Frontend Framework: Livewire Volt + Flux components
- Build Tool: Vite
- Import Strategy: Node.js modules
- Package Managers: Composer (PHP) and npm (JavaScript)
- Node Version: 22 LTS
- CSS Framework: Tailwind CSS 4.0+
- UI Components: Flux components
- UI Installation: Via Composer
- Font Provider: Google Fonts
- Font Loading: Self-hosted for performance
- Icons: Lucide components
- Authentication: Laravel with WorkOS integration
- Queue System: Database driver for email jobs
- Testing Framework: Pest PHP
- Application Hosting: Digital Ocean App Platform/Droplets
- Hosting Region: Primary region based on user base
- Database Hosting: Digital Ocean Managed PostgreSQL (or SQLite for development)
- Database Backups: Daily automated
- Asset Storage: Amazon S3
- CDN: CloudFront
- Asset Access: Private with signed URLs
- CI/CD Platform: GitHub Actions
- CI/CD Trigger: Push to main/staging branches
- Tests: Run before deployment
- Production Environment: main branch
- Staging Environment: staging branch
