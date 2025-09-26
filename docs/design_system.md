# CRM Design System

## Brand Identity 
**Industry:** Customer Relationship Management (CRM)  
**Design Philosophy:** Clean, professional, data-driven interface with emphasis on readability and efficient workflow

## Color Palette

### Core Colors (From Brand Guide)
- **Primary Black:** `#1f1f1f` - Primary text, navigation, and key UI elements
- **Dark Gray:** `#6f6f6d` - Secondary text and supporting elements  
- **Light Gray:** `#f4f4f4` - Background areas and subtle borders
- **Pure White:** `#ffffff` - Card backgrounds and content areas

### Functional Colors
- **Success Green:** `#10b981` - Success indicators, positive metrics
- **Warning Orange:** `#f59e0b` - Alerts and warning states
- **Info Blue:** `#3b82f6` - Links and informational elements
- **Error Red:** `#ef4444` - Error states and critical alerts

### Text Hierarchy Colors
- **Primary Text:** `#1f1f1f` - Main headings and important content
- **Secondary Text:** `#6f6f6d` - Supporting text and metadata
- **Muted Text:** `#9ca3af` - Timestamps and less critical information
- **Background Text:** `#f4f4f4` - Placeholder text and disabled states

## Typography

### Primary Typeface
**General Sans** - A modern, clean sans-serif optimized for digital interfaces

### Font Stack
```css
font-family: 'General Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
```

### Character Set
General Sans includes comprehensive character support:
- **Uppercase:** A B C D E F G H I J K L M N O P Q R S T U V W X Y Z
- **Lowercase:** a b c d e f g h i j k l m n o p q r s t u v w x y z  
- **Numbers:** 0 1 2 3 4 5 6 7 8 9

### Text Hierarchy
- **H1 (Page Title):** 28px, font-weight: 600
- **H2 (Section Headers):** 20px, font-weight: 600
- **H3 (Card Titles):** 16px, font-weight: 600
- **Body Text:** 14px, font-weight: 400
- **Small Text:** 12px, font-weight: 400
- **Labels/Metadata:** 11px, font-weight: 500, uppercase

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

### 3. Dashboard Cards
```css
.dashboard-card {
  background: #ffffff;
  border-radius: 12px;
  padding: 24px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
  border: 1px solid #e5e7eb;
}

.metric-card {
  text-align: center;
  padding: 32px 24px;
}

.metric-value {
  font-size: 36px;
  font-weight: 700;
  color: #1f1f1f;
  margin-bottom: 8px;
  font-family: 'General Sans', sans-serif;
}

.metric-label {
  font-size: 14px;
  color: #6f6f6d;
  font-weight: 500;
  font-family: 'General Sans', sans-serif;
}
```

### 4. Data Tables/Pipeline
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

### 5. Customer/Deal Cards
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

### 6. Buttons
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

### 7. Status Indicators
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

## Implementation Notes

### CSS Custom Properties
```css
:root {
  /* Brand Colors */
  --color-primary: #1f1f1f;
  --color-secondary: #6f6f6d;
  --color-background: #f4f4f4;
  --color-card: #ffffff;
  --color-border: #e5e7eb;
  
  /* Text Colors */
  --color-text-primary: #1f1f1f;
  --color-text-secondary: #6f6f6d;
  --color-text-muted: #9ca3af;
  
  /* Functional Colors */
  --color-success: #10b981;
  --color-warning: #f59e0b;
  --color-info: #3b82f6;
  --color-error: #ef4444;
  
  /* Typography */
  --font-family-primary: 'General Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
  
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

### Responsive Behavior
- Sidebar collapses to hamburger menu on mobile
- Cards stack vertically on smaller screens
- Tables become horizontally scrollable
- Font sizes scale down appropriately

This design system provides a solid foundation for building consistent, professional CRM interfaces that match the BizLink aesthetic and user experience patterns.
