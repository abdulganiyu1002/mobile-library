# Mobile Library - Style Guide

## Overview
This style guide documents the standardized design system implemented for the Mobile Library PHP application. The system provides a consistent, professional, and accessible user interface across all components.

## Design Principles
- **Simplicity**: Clean, uncluttered design that focuses on content
- **Consistency**: Uniform styling across all components and pages
- **Accessibility**: High contrast ratios and keyboard-friendly interactions
- **Responsiveness**: Optimized for all screen sizes and devices
- **Performance**: Lightweight CSS with efficient selectors

## Color Palette

### Primary Colors
- **Primary 50**: `#eff6ff` - Light backgrounds
- **Primary 100**: `#dbeafe` - Subtle highlights
- **Primary 200**: `#bfdbfe` - Borders and dividers
- **Primary 300**: `#93c5fd` - Disabled states
- **Primary 400**: `#60a5fa` - Hover states
- **Primary 500**: `#3b82f6` - Default primary
- **Primary 600**: `#2563eb` - Primary buttons, links
- **Primary 700**: `#1d4ed8` - Active states
- **Primary 800**: `#1e40af` - Dark variants
- **Primary 900**: `#1e3a8a` - Darkest variant

### Neutral Colors
- **Gray 50**: `#f9fafb` - Page backgrounds
- **Gray 100**: `#f3f4f6` - Card backgrounds
- **Gray 200**: `#e5e7eb` - Borders
- **Gray 300**: `#d1d5db` - Input borders
- **Gray 400**: `#9ca3af` - Placeholders
- **Gray 500**: `#6b7280` - Secondary text
- **Gray 600**: `#4b5563` - Primary text
- **Gray 700**: `#374151` - Headings
- **Gray 800**: `#1f2937` - Dark backgrounds
- **Gray 900**: `#111827` - Darkest text

### Semantic Colors
- **Success**: `#22c55e` - Success states, confirmations
- **Warning**: `#f59e0b` - Warnings, cautions
- **Error**: `#ef4444` - Errors, destructive actions
- **Info**: `#06b6d4` - Information, neutral alerts

## Typography

### Font Family
- **Primary**: Inter, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif
- **Monospace**: 'JetBrains Mono', 'Fira Code', Consolas, monospace

### Font Scale
- **XS**: 12px (0.75rem) - Captions, small labels
- **SM**: 14px (0.875rem) - Body text, form labels
- **Base**: 16px (1rem) - Default body text
- **LG**: 18px (1.125rem) - Large body text
- **XL**: 20px (1.25rem) - Small headings
- **2XL**: 24px (1.5rem) - Medium headings
- **3XL**: 30px (1.875rem) - Large headings
- **4XL**: 36px (2.25rem) - Display headings

### Font Weights
- **Normal**: 400 - Body text
- **Medium**: 500 - Emphasized text
- **Semibold**: 600 - Headings, buttons
- **Bold**: 700 - Strong emphasis

## Spacing System

### Scale
- **1**: 4px - Minimal spacing
- **2**: 8px - Small gaps
- **3**: 12px - Form elements
- **4**: 16px - Standard spacing
- **5**: 20px - Medium spacing
- **6**: 24px - Large spacing
- **8**: 32px - Section spacing
- **10**: 40px - Large sections
- **12**: 48px - Page sections
- **16**: 64px - Major sections
- **20**: 80px - Hero sections

## Components

### Buttons

#### Primary Button
```html
<button class="btn btn-primary">Primary Action</button>
```
- Background: Primary 600
- Text: White
- Hover: Primary 700
- Focus: Blue ring shadow

#### Secondary Button
```html
<button class="btn btn-secondary">Secondary Action</button>
```
- Background: Gray 600
- Text: White
- Hover: Gray 700

#### Outline Button
```html
<button class="btn btn-outline-primary">Outline Action</button>
```
- Background: Transparent
- Border: Primary 600
- Text: Primary 600
- Hover: Primary 600 background, white text

#### Button Sizes
- **Small**: `btn-sm` - Compact buttons
- **Default**: Standard size
- **Large**: `btn-lg` - Prominent actions

### Cards

#### Basic Card
```html
<div class="card">
  <div class="card-header">
    <h5>Card Title</h5>
  </div>
  <div class="card-body">
    <p>Card content goes here.</p>
  </div>
</div>
```

#### Dashboard Card
```html
<div class="dashboard-card">
  <div class="display-4">42</div>
  <p class="lead">Metric Name</p>
  <small>Additional info</small>
</div>
```

### Forms

#### Form Group
```html
<div class="mb-4">
  <label for="input" class="form-label">Label</label>
  <input type="text" class="form-control" id="input">
</div>
```

#### Checkbox
```html
<div class="form-check">
  <input type="checkbox" class="form-check-input" id="check">
  <label class="form-check-label" for="check">Checkbox Label</label>
</div>
```

### Tables

#### Standard Table
```html
<table class="table">
  <thead>
    <tr>
      <th>Header 1</th>
      <th>Header 2</th>
    </tr>
  </thead>
  <tbody>
    <tr>
      <td>Data 1</td>
      <td>Data 2</td>
    </tr>
  </tbody>
</table>
```

### Navigation

#### Navbar
```html
<nav class="navbar">
  <div class="container-fluid">
    <a class="navbar-brand" href="#">Brand</a>
    <ul class="navbar-nav">
      <li class="nav-item">
        <a class="nav-link" href="#">Link</a>
      </li>
    </ul>
  </div>
</nav>
```

### Alerts

#### Alert Types
```html
<div class="alert alert-success">Success message</div>
<div class="alert alert-warning">Warning message</div>
<div class="alert alert-danger">Error message</div>
<div class="alert alert-info">Info message</div>
```

### Badges

#### Status Badges
```html
<span class="status-badge status-borrowed">Borrowed</span>
<span class="status-badge status-returned">Returned</span>
<span class="status-badge status-overdue">Overdue</span>
<span class="status-badge status-available">Available</span>
```

## Responsive Design

### Breakpoints
- **Mobile**: < 576px
- **Tablet**: 576px - 768px
- **Desktop**: 768px - 1024px
- **Large Desktop**: > 1024px

### Mobile Considerations
- Touch-friendly button sizes (minimum 44px)
- Readable font sizes (minimum 16px)
- Adequate spacing for touch targets
- Simplified navigation for small screens

## Accessibility

### Color Contrast
- All text meets WCAG AA standards (4.5:1 ratio)
- Interactive elements have sufficient contrast
- Focus indicators are clearly visible

### Keyboard Navigation
- All interactive elements are keyboard accessible
- Focus order is logical and predictable
- Skip links available for screen readers

### Screen Reader Support
- Semantic HTML structure
- Proper heading hierarchy
- Alt text for images
- ARIA labels where needed

## Animation and Transitions

### Standard Transitions
- **Fast**: 150ms - Hover states, focus
- **Normal**: 300ms - Component changes
- **Slow**: 500ms - Page transitions

### Easing
- **Default**: cubic-bezier(0.4, 0, 0.2, 1)
- Smooth, natural feeling animations

## Best Practices

### CSS Organization
1. Use CSS custom properties for consistency
2. Follow BEM naming convention where applicable
3. Group related styles together
4. Comment complex calculations or hacks

### Performance
1. Minimize CSS file size
2. Use efficient selectors
3. Avoid deep nesting
4. Optimize for critical rendering path

### Maintenance
1. Document any custom modifications
2. Test changes across all components
3. Maintain consistency with the design system
4. Regular accessibility audits

## Browser Support
- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+

## Implementation Notes

### CSS Custom Properties
The design system uses CSS custom properties (variables) extensively for maintainability. All colors, spacing, and typography values are defined as variables in the `:root` selector.

### Bootstrap Integration
The system builds upon Bootstrap 5.1.3 while overriding default styles to match the design system. This provides a solid foundation while maintaining customization flexibility.

### File Structure
- `css/style.css` - Main stylesheet with all custom styles
- Organized by component type for easy maintenance
- Utility classes for common patterns

This style guide should be referenced when making any design changes to ensure consistency across the application.

