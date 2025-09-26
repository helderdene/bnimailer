# Product Mission

> Last Updated: 2025-09-26
> Version: 1.0.0

## Pitch

An automated email service system designed to streamline event communication for weekly Tuesday online meetings. The platform eliminates manual email management by automatically sending pre-event reminders, post-event follow-ups, and attendance-based messaging, while providing organizers with simple manual attendance tracking capabilities.

## Users

**Primary Users:**
- Event organizers who host regular weekly meetings
- Community managers running recurring online events
- Business teams with consistent meeting schedules

**User Personas:**
- **The Busy Organizer**: Needs reliable automation to reduce weekly administrative tasks
- **The Community Builder**: Wants consistent engagement without manual follow-up overhead
- **The Corporate Coordinator**: Requires professional, timely communication for team meetings

## The Problem

Event organizers face repetitive, time-consuming email management for recurring meetings:
- Manual reminder emails before each event
- Post-event follow-ups that depend on attendance status
- Inconsistent communication timing and messaging
- Administrative overhead that scales poorly with audience size
- Risk of forgetting or delaying important communications

Current solutions are either too complex (enterprise event platforms) or too basic (manual email lists), leaving a gap for focused, automated meeting communication.

## Differentiators

**Automation-First Approach:**
- Complete email lifecycle automation from event creation to post-event follow-up
- Smart attendance-based messaging that adapts content based on participation

**Meeting-Focused Design:**
- Purpose-built for recurring weekly meetings, not general events
- Streamlined workflow optimized for Tuesday meeting schedules

**Simplicity Over Features:**
- Manual attendance tracking keeps the system lightweight and predictable
- Focus on email automation rather than complex event management features

**Laravel/Livewire Architecture:**
- Modern, reactive UI without JavaScript framework complexity
- Queue-based email processing for reliable delivery
- WorkOS authentication for secure, professional access

## Key Features

**Automated Email Campaigns:**
- Pre-event reminders (5 days and 1 day before Tuesday meetings)
- Post-event conditional emails based on manual attendance marking
- Follow-up messages sent 1 day after events

**Event Management:**
- Simple event creation with automatic email job scheduling
- Manual attendance tracking interface
- Event dashboard with status visibility

**Email System:**
- Queue-based processing for reliable delivery
- Email logging and delivery tracking
- Customizable email templates and content

**User Interface:**
- Livewire Volt components for reactive, real-time updates
- Flux UI components for consistent, professional design
- Dashboard for managing events and viewing email status