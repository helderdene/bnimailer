# Attendance Tracking User Guide

## Overview

The Attendance Tracking System provides comprehensive tools for monitoring, analyzing, and reporting on event attendance. This guide covers all features available to track and analyze participant attendance across your events.

## Table of Contents

1. [Accessing Attendance Features](#accessing-attendance-features)
2. [Attendance History](#attendance-history)
3. [Analytics Dashboard](#analytics-dashboard)
4. [Exporting Data](#exporting-data)
5. [API Integration](#api-integration)
6. [Best Practices](#best-practices)

## Accessing Attendance Features

### Navigation

All attendance features are accessible from the main navigation menu:

- **Attendance History**: `/attendance/history`
- **Analytics Dashboard**: `/attendance/analytics`
- **Export Options**: Available within each view

### Required Permissions

- Users must be authenticated to access attendance features
- All authenticated users can view attendance data
- Export functionality is available to all authenticated users

## Attendance History

### Overview

The Attendance History page provides a comprehensive view of all past events with their attendance statistics.

### Features

#### 1. Search and Filter

- **Search by Event Name**: Type in the search box to filter events by name
- **Date Range Filter**: Select start and end dates to view events within a specific period
- **Status Filter**: Filter by event status (all, completed only)

#### 2. Sorting Options

Click on column headers to sort by:
- Event Date (default: most recent first)
- Event Name (alphabetical)
- Attendance Rate (highest to lowest)
- Total Participants

#### 3. Pagination

- Default: 20 events per page
- Navigate using Previous/Next buttons
- Jump to specific pages using page numbers

### Understanding the Data

Each row displays:
- **Event Name**: The name of the event
- **Event Date**: When the event occurred
- **Total Participants**: Number of registered participants
- **Attended**: Number who attended
- **Did Not Attend**: Number who didn't attend
- **Attendance Rate**: Percentage of participants who attended

### Color Coding

- 🟢 **Green** (>80%): Excellent attendance
- 🟡 **Yellow** (60-80%): Good attendance
- 🔴 **Red** (<60%): Needs improvement

## Analytics Dashboard

### Key Metrics

The dashboard displays four main metrics at the top:

1. **Total Events**: Number of events in the selected period
2. **Total Participants**: Sum of all registered participants
3. **Average Attendance**: Overall attendance rate
4. **Growth Rate**: Attendance trend compared to previous period

### Charts and Visualizations

#### 1. Attendance Trends Chart

- **Type**: Line chart showing monthly trends
- **Data Points**:
  - Blue line: Attendance rate percentage
  - Green line: Number of events
- **Interaction**: Hover over points for detailed values

#### 2. Participant Trends Chart

- **Type**: Area chart showing participant numbers
- **Data Points**:
  - Orange area: Total participants
  - Green area: Attended count
- **Use Case**: Identify registration vs. actual attendance patterns

### Date Range Selection

Use the date picker to analyze different periods:
- Last 30 days
- Last 3 months
- Last 6 months
- Custom range

### Top Performers Section

View events with the highest attendance rates:
- Top 10 events by default
- Shows event name, date, and rate
- Click on event name for details

## Exporting Data

### Available Export Formats

#### CSV Export
- **Best for**: Spreadsheet analysis, data manipulation
- **Contains**: All data fields in comma-separated format
- **File size**: Smaller, text-based format

#### PDF Export
- **Best for**: Reports, presentations, archiving
- **Contains**: Formatted report with charts and tables
- **File size**: Larger, includes formatting and graphics

### Export Options

#### 1. Quick Export (Synchronous)
For small to medium datasets (< 1000 records):
- Click "Export CSV" or "Export PDF"
- Download starts immediately
- Progress bar shows download status

#### 2. Background Export (Asynchronous)
For large datasets (> 1000 records):
- Click "Queue Export"
- Receive notification when ready
- Download link valid for 24 hours

### Export Filters

Customize your export with:
- **Date Range**: Export specific period only
- **Include Participants**: Add participant details to export
- **Event Status**: Filter by completed/cancelled events

### Export Examples

#### Monthly Report
1. Set date range to previous month
2. Select PDF format
3. Include participant details
4. Click Export

#### Data Analysis Export
1. Set date range to last 6 months
2. Select CSV format
3. Exclude participant details for summary only
4. Click Export

## API Integration

### Authentication

All API endpoints require authentication:
```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
     https://your-domain.com/api/attendance/history
```

### Common Endpoints

#### Get Attendance History
```
GET /api/attendance/history
```

Query parameters:
- `start_date`: Filter from date (YYYY-MM-DD)
- `end_date`: Filter to date (YYYY-MM-DD)
- `per_page`: Results per page (default: 20)
- `search`: Search by event name

#### Get Analytics
```
GET /api/attendance/analytics
```

Returns overall metrics and trends for the specified period.

#### Export Data
```
POST /api/attendance/export
```

Request body:
```json
{
  "format": "csv",
  "type": "history",
  "start_date": "2025-01-01",
  "end_date": "2025-09-27"
}
```

### Rate Limiting

- Standard endpoints: 60 requests/minute
- Export endpoints: 10 requests/minute

## Best Practices

### 1. Regular Monitoring

- Check attendance weekly to identify trends
- Compare month-over-month performance
- Set attendance rate goals (e.g., maintain >75%)

### 2. Data Management

- Export monthly reports for archiving
- Use CSV exports for detailed analysis
- Schedule regular cache warming for performance

### 3. Performance Optimization

- Use date filters to reduce data volume
- Enable pagination for large datasets
- Leverage caching (data refreshes hourly)

### 4. Troubleshooting

#### Slow Loading Times
- Reduce date range
- Use pagination
- Clear browser cache

#### Missing Data
- Verify attendance has been marked
- Check date filters
- Refresh the page

#### Export Issues
- Check file size limits
- Verify network connection
- Use background export for large datasets

## Keyboard Shortcuts

- `Ctrl/Cmd + K`: Open search
- `Ctrl/Cmd + E`: Quick export
- `Ctrl/Cmd + D`: Toggle date picker
- `Escape`: Close modals

## Support

For additional help:
- Contact system administrator
- Check system status page
- Submit support ticket

## Frequently Asked Questions

### Q: How often is attendance data updated?
A: Real-time when attendance is marked, analytics cache refreshes hourly.

### Q: Can I export data for multiple events at once?
A: Yes, use date range filters to include multiple events in one export.

### Q: What's the maximum export size?
A: CSV exports can handle up to 50,000 records. For larger datasets, use the API.

### Q: How long are export files available?
A: Export files are automatically deleted after 24 hours for security.

### Q: Can I schedule automated reports?
A: Yes, use the API with a scheduling tool or contact your administrator for scheduled exports.

## Changelog

### Version 1.0.0 (2025-09-27)
- Initial release
- Attendance history interface
- Analytics dashboard
- CSV and PDF export
- API endpoints
- Performance optimizations