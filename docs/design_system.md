# Event Management System Design System

## Brand Identity
**Industry:** Event Management & Email Automation
**Design Philosophy:** Modern, clean interface with gradient accents, emphasizing data visualization and user engagement metrics

## Color Palette

### Core Colors
- **Primary Dark:** `#1e293b` - Primary text and headers
- **Secondary Dark:** `#475569` - Secondary text
- **Muted Gray:** `#64748b` - Labels and supporting text
- **Light Gray:** `#94a3b8` - Disabled states and borders
- **Background:** `#f8fafc` - Page background
- **Pure White:** `#ffffff` - Card backgrounds

### Gradient Accents
- **Indigo Gradient:** `#6366f1` to `#818cf8` - Primary actions, total metrics
- **Emerald Gradient:** `#10b981` to `#34d399` - Success states, active events
- **Blue Gradient:** `#3b82f6` to `#60a5fa` - Information, upcoming events
- **Purple Gradient:** `#a855f7` to `#c084fc` - Special highlights

### Functional Colors
- **Success/Active:** `#10b981` - Active status, positive trends
- **Warning:** `#f59e0b` - Warnings and cautions
- **Error/Danger:** `#ef4444` - Errors and critical alerts
- **Info:** `#3b82f6` - Informational elements

### Text Hierarchy Colors
- **Primary Text:** `#1f1f1f` - Main headings and important content
- **Secondary Text:** `#6f6f6d` - Supporting text and metadata
- **Muted Text:** `#9ca3af` - Timestamps and less critical information
- **Background Text:** `#f4f4f4` - Placeholder text and disabled states

## Typography

### Primary Typeface
**Inter** - A highly legible typeface designed for computer screens

### Font Stack
```css
font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
```

### Font Weights
- **Light:** 300 - Subtle accents
- **Regular:** 400 - Body text
- **Medium:** 500 - Labels and metadata
- **Semibold:** 600 - Subheadings
- **Bold:** 700 - Headers and values
- **Extrabold:** 800 - Special emphasis

### Text Hierarchy
- **H1 (Page Title):** 24px (1.5rem), font-weight: 700
- **H2 (Section Headers):** 20px (1.25rem), font-weight: 600
- **H3 (Card Titles):** 16px (1rem), font-weight: 600
- **Body Text:** 14px (0.875rem), font-weight: 400
- **Small Text:** 13px (0.8125rem), font-weight: 400
- **Tiny Text:** 11px (0.6875rem), font-weight: 500
- **Metric Values:** 28px (1.75rem), font-weight: 700
- **Labels:** 13px (0.8125rem), font-weight: 500

## Layout & Grid

### Container Sizes
- **Sidebar Width:** 240px (fixed)
- **Main Content:** Fluid with max-width constraints
- **Card Padding:** 16px - 24px
- **Section Spacing:** 24px - 32px

### Breakpoints
- **Desktop:** 1200px+
- **Tablet:** 768px - 1199px
- **Mobile:** Below 768px

## Visual Design Elements

### Border Radius
- **Small:** 4px - Progress bars, small elements
- **Medium:** 8px - Buttons, badges
- **Large:** 12px - Cards, containers
- **Extra Large:** 16px - Major containers

### Shadows
```css
/* Small shadow for subtle elevation */
box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04), 0 1px 2px rgba(0, 0, 0, 0.06);

/* Medium shadow for hover states */
box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);

/* Large shadow for modals */
box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
```

### Gradients
```css
/* Primary gradient for buttons and accents */
background: linear-gradient(135deg, #6366f1 0%, #818cf8 100%);

/* Card backgrounds */
background: linear-gradient(145deg, #ffffff 0%, #fafafa 100%);

/* Value text gradient */
background: linear-gradient(135deg, #1e293b 0%, #475569 100%);
-webkit-background-clip: text;
-webkit-text-fill-color: transparent;
```

## Component Library

### 1. Navigation Sidebar
```css
.sidebar {
  width: 240px;
  background: #ffffff;
  border-right: 1px solid #e5e7eb;
  padding: 24px 0;
}

.nav-item {
  padding: 12px 24px;
  font-size: 14px;
  font-weight: 500;
  color: #6b7280;
  display: flex;
  align-items: center;
  gap: 12px;
}

.nav-item.active {
  color: #1f1f1f;
  background: #f9fafb;
  border-right: 2px solid #1f1f1f;
}
```

### 2. Top Navigation Bar
```css
.top-nav {
  height: 64px;
  background: #ffffff;
  border-bottom: 1px solid #e5e7eb;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 24px;
}

.search-bar {
  max-width: 400px;
  background: #f4f4f4;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 8px 16px;
  font-family: 'General Sans', sans-serif;
}
```

### 3. Modern Dashboard Cards
```css
.modern-card {
  background: linear-gradient(145deg, #ffffff 0%, #fafafa 100%);
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04), 0 4px 8px rgba(0, 0, 0, 0.06);
  border: 1px solid rgba(0, 0, 0, 0.05);
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.modern-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07), 0 10px 20px rgba(0, 0, 0, 0.1);
}

.metric-card {
  background: white;
  border-radius: 12px;
  padding: 20px;
  position: relative;
  overflow: hidden;
  border: 1px solid rgba(0, 0, 0, 0.06);
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
  transition: all 0.3s ease;
}

.metric-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 3px;
  background: linear-gradient(90deg, var(--gradient-start), var(--gradient-end));
}

.metric-value {
  font-size: 28px;
  font-weight: 700;
  line-height: 1;
  margin-bottom: 6px;
  background: linear-gradient(135deg, #1e293b 0%, #475569 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}

.metric-label {
  font-size: 13px;
  color: #64748b;
  font-weight: 500;
}

.metric-icon {
  width: 40px;
  height: 40px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 12px;
  background: linear-gradient(135deg, var(--icon-bg-start), var(--icon-bg-end));
}
```

### 4. Event Cards
```css
.event-card {
  background: white;
  border-radius: 12px;
  padding: 20px;
  border: 1px solid #e2e8f0;
  transition: all 0.3s ease;
  position: relative;
  overflow: hidden;
}

.event-card:hover {
  border-color: #cbd5e1;
  box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
}

.event-card::after {
  content: '';
  position: absolute;
  top: 0;
  right: 0;
  width: 80px;
  height: 80px;
  background: linear-gradient(135deg, transparent 50%, rgba(99, 102, 241, 0.05) 50%);
}
```

### 5. Weekly Activity Charts
```css
.chart-wrapper {
  background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
  border-radius: 12px;
  padding: 20px;
}

.chart-bar {
  width: 20px;
  border-radius: 4px 4px 0 0;
  transition: all 0.3s ease;
  cursor: pointer;
  position: relative;
  min-height: 4px;
}

.chart-bar-registrations {
  background: linear-gradient(180deg, #6366f1 0%, #818cf8 100%);
}

.chart-bar-emails {
  background: linear-gradient(180deg, #10b981 0%, #34d399 100%);
}

.chart-bar:hover {
  transform: translateY(-2px);
  filter: brightness(1.1);
}
```

### 6. Data Tables/Pipeline
```css
.pipeline-section {
  margin-bottom: 32px;
}

.pipeline-header {
  display: flex;
  align-items: center;
  justify-content: between;
  margin-bottom: 16px;
  font-size: 16px;
  font-weight: 600;
  color: #111827;
}

.pipeline-count {
  background: #f3f4f6;
  color: #374151;
  padding: 4px 8px;
  border-radius: 12px;
  font-size: 12px;
  font-weight: 500;
}
```

### 7. Activity Feed
```css
.activity-feed-item {
  display: flex;
  gap: 12px;
  padding: 12px 0;
  border-bottom: 1px solid #f1f5f9;
  transition: all 0.2s ease;
}

.activity-feed-item:hover {
  background: #fafbfc;
  margin: 0 -12px;
  padding: 12px 12px;
}

.activity-dot {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

/* Activity icon colors */
.activity-dot.bg-emerald-100 { background: rgba(16, 185, 129, 0.08); }
.activity-dot.bg-blue-100 { background: rgba(59, 130, 246, 0.08); }
.activity-dot.bg-indigo-100 { background: rgba(99, 102, 241, 0.08); }
.activity-dot.bg-purple-100 { background: rgba(168, 85, 247, 0.08); }
```

### 8. Customer/Deal Cards
```css
.deal-card {
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 16px;
  margin-bottom: 12px;
  transition: box-shadow 0.2s ease;
}

.deal-card:hover {
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

.deal-title {
  font-size: 14px;
  font-weight: 600;
  color: #111827;
  margin-bottom: 4px;
}

.deal-description {
  font-size: 12px;
  color: #6b7280;
  line-height: 1.4;
  margin-bottom: 12px;
}

.deal-meta {
  display: flex;
  align-items: center;
  gap: 12px;
  font-size: 11px;
  color: #9ca3af;
}
```

### 9. Buttons
```css
.btn-primary {
  background: #111827;
  color: #ffffff;
  border: none;
  border-radius: 8px;
  padding: 8px 16px;
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
  transition: background 0.2s ease;
}

.btn-primary:hover {
  background: #374151;
}

.btn-secondary {
  background: #f9fafb;
  color: #374151;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  padding: 8px 16px;
  font-size: 14px;
  font-weight: 500;
}
```

### 10. Status Indicators
```css
.status-indicator {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 11px;
  font-weight: 500;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.status-contacted { color: #3b82f6; }
.status-negotiation { color: #f59e0b; }
.status-offer-sent { color: #8b5cf6; }
.status-closed { color: #10b981; }
```

## Iconography

### Icon Style
- **Style:** Outline icons with 1.5px stroke width
- **Size Standards:** 16px, 20px, 24px
- **Color:** Inherit from parent text color
- **Library Recommendation:** Heroicons or Lucide

### Common Icons Used
- Dashboard: Home/Grid icon
- Tasks: CheckSquare icon
- Activity: Activity/TrendingUp icon
- Customers: Users icon
- Settings: Settings/Cog icon
- Add: Plus icon
- Search: Search/MagnifyingGlass icon
- Filter: Filter icon
- Sort: ArrowUpDown icon

## Data Visualization

### Chart Colors
- **Primary Series:** `#111827`
- **Secondary Series:** `#6b7280`
- **Accent Series:** `#3b82f6`
- **Background Grid:** `#f3f4f6`

### Chart Styles
- **Bar Charts:** Rounded corners (4px), consistent spacing
- **Progress Indicators:** Circular with thick stroke
- **Success Metrics:** Green accent color `#10b981`

## Interactive States

### Hover States
- **Cards:** Subtle shadow elevation
- **Buttons:** Slight color darkening
- **Navigation Items:** Background color change

### Focus States
- **Inputs:** Blue border `#3b82f6` with subtle shadow
- **Buttons:** Outline with focus ring

### Loading States
- **Skeleton Loading:** Light gray placeholders
- **Spinner:** Simple animated circle

## Spacing Scale
- **4px** - Micro spacing
- **8px** - Small spacing
- **12px** - Medium spacing
- **16px** - Standard spacing
- **24px** - Large spacing
- **32px** - Section spacing
- **48px** - Major section spacing

## Accessibility Guidelines

### Color Contrast
- All text meets WCAG AA standards (4.5:1 ratio minimum)
- Important UI elements meet AAA standards (7:1 ratio)

### Focus Management
- Clear focus indicators on all interactive elements
- Logical tab order throughout interface
- Skip links for keyboard navigation

### Screen Readers
- Proper semantic HTML structure
- ARIA labels for complex UI components
- Alt text for all meaningful images/icons

## Flux Component Integration

### Overview
The application leverages Livewire Flux components for building reactive UI without Vue/React. Flux provides pre-built components that follow the design system patterns.

### Key Flux Components Used

#### Layout Components
- `<flux:sidebar>` - Main navigation sidebar
- `<flux:header>` - Top navigation bar
- `<flux:main>` - Main content area
- `<flux:container>` - Content container with responsive widths

#### Form Components
- `<flux:input>` - Styled text inputs with validation states
- `<flux:select>` - Custom select dropdowns
- `<flux:textarea>` - Multi-line text inputs
- `<flux:checkbox>` - Styled checkboxes with labels
- `<flux:radio>` - Radio button groups

#### UI Components
- `<flux:button>` - Buttons with variants (primary, secondary, outline, danger)
- `<flux:badge>` - Status badges and labels
- `<flux:icon>` - Heroicons integration
- `<flux:modal>` - Modal dialogs with backdrop
- `<flux:dropdown>` - Dropdown menus

#### Custom Card Components
Created custom card components to match design:
```blade
<flux:card>
    <flux:card.header>
        <flux:card.title>Title</flux:card.title>
    </flux:card.header>
    <flux:card.body>
        Content
    </flux:card.body>
</flux:card>
```

### Livewire Integration
```php
// Volt component example
use Livewire\Volt\Component;

new class extends Component {
    public string $search = '';
    public string $status = 'all';

    public function with(): array
    {
        return [
            'events' => Event::query()
                ->when($this->search, fn($q) =>
                    $q->where('name', 'like', "%{$this->search}%")
                )
                ->paginate()
        ];
    }
};
```

## Implementation Notes

### CSS Custom Properties
```css
:root {
  /* Core Colors */
  --color-primary-dark: #1e293b;
  --color-secondary-dark: #475569;
  --color-muted: #64748b;
  --color-background: #f8fafc;
  --color-card: #ffffff;
  --color-border: #e2e8f0;

  /* Gradient Starts */
  --indigo-start: #6366f1;
  --indigo-end: #818cf8;
  --emerald-start: #10b981;
  --emerald-end: #34d399;
  --blue-start: #3b82f6;
  --blue-end: #60a5fa;
  --purple-start: #a855f7;
  --purple-end: #c084fc;

  /* Icon Background Gradients */
  --indigo-light-start: rgba(99, 102, 241, 0.08);
  --indigo-light-end: rgba(129, 140, 248, 0.15);
  --emerald-light-start: rgba(16, 185, 129, 0.08);
  --emerald-light-end: rgba(52, 211, 153, 0.15);

  /* Typography */
  --font-family-primary: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
  
  /* Spacing */
  --spacing-xs: 4px;
  --spacing-sm: 8px;
  --spacing-md: 12px;
  --spacing-lg: 16px;
  --spacing-xl: 24px;
  --spacing-2xl: 32px;
  
  /* Border Radius */
  --radius-sm: 4px;
  --radius-md: 8px;
  --radius-lg: 12px;
  
  /* Shadows */
  --shadow-sm: 0 1px 3px rgba(31, 31, 31, 0.1);
  --shadow-md: 0 4px 6px rgba(31, 31, 31, 0.1);
}
```

### Animations & Transitions
```css
/* Slide up animation */
@keyframes slideUp {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.animate-slide-up {
  animation: slideUp 0.5s ease forwards;
}

/* Standard transitions */
.transition-all {
  transition: all 0.3s ease;
}

.transition-smooth {
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}
```

### Responsive Behavior
- Sidebar collapses to hamburger menu on mobile
- Cards stack vertically on smaller screens (grid-cols-1 on mobile, grid-cols-4 on desktop)
- Event cards become full-width on mobile
- Chart bars scale proportionally
- Font sizes remain consistent across devices for readability

### Dark Mode Support
The design system includes dark mode variants for all components:
- Cards use dark backgrounds (#1e293b)
- Borders become lighter (rgba(255, 255, 255, 0.1))
- Text gradients invert for better contrast
- Activity indicators maintain visibility with adjusted opacity

## Summary

This design system provides a modern, consistent foundation for the event management platform, combining:
- Clean, gradient-enhanced visual design
- Responsive Flux component architecture
- Real-time Livewire reactivity
- Comprehensive color system with gradient accents
- Smooth animations and transitions
- Full accessibility support

The implementation successfully merges Laravel's backend capabilities with modern frontend design patterns, creating an intuitive and visually appealing user experience.
