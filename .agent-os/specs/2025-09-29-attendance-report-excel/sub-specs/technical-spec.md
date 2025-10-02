# Technical Specification

This is the technical specification for the spec detailed in @.agent-os/specs/2025-09-29-attendance-report-excel/spec.md

## Technical Requirements

### Excel Generation Library
- Implement using Laravel Excel (maatwebsite/excel) package for robust Excel file generation
- Support for XLSX format with multiple formatting options
- Rich formatting capabilities for professional appearance
- Memory-efficient streaming for large datasets

### Report Structure
- **Sheet 1: Event Summary**
  - Event name, date, time, and description
  - Total registered vs. attended statistics
  - Attendance rate percentage
  - Summary table with attendance breakdown

- **Sheet 2: Participant Details**
  - Client information (name, email, phone)
  - Registration date
  - Attendance status (Attended/Did Not Attend/Pending)
  - Email delivery status for event communications

### Data Processing
- Query optimization using eager loading for related models (Event -> Clients -> EmailLogs)
- Generate reports asynchronously for events with >100 participants
- Cache generated reports for 24 hours to reduce server load

### UI/UX Requirements
- Add "Export Attendance Report" button to event detail page
- Show loading spinner during report generation
- Display success toast notification with download link
- Handle errors gracefully with user-friendly messages

### Authorization & Security
- Verify user owns the event before allowing export
- Use Laravel policies for authorization checks
- Sanitize all data before Excel export to prevent formula injection
- Log all report generation activities for audit purposes

### Performance Criteria
- Reports for <100 participants: Generate within 2 seconds
- Reports for 100-500 participants: Generate within 5 seconds
- Reports for >500 participants: Queue for async processing
- Maximum file size: 10MB per report

## External Dependencies

- **maatwebsite/excel** (^3.1) - Laravel Excel package for spreadsheet generation
- **Justification:** Industry-standard package for Excel generation in Laravel with excellent documentation, rich formatting options, and memory-efficient processing. Native PHP alternatives lack the advanced formatting capabilities required for professional reports.