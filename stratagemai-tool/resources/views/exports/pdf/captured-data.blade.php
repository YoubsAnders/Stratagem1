<!DOCTYPE html>
<html lang="en">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Data Export Report</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            line-height: 1.2;
            color: #333333;
        }

        /* Header Section */
        .header {
            background-color: #f8f9fa;
            border: 2px solid #3b82f6;
            padding: 15px;
            margin-bottom: 20px;
        }

        .header-top {
            display: table;
            width: 100%;
            margin-bottom: 15px;
        }

        .header-left {
            display: table-cell;
            vertical-align: middle;
            width: 60%;
        }

        .header-right {
            display: table-cell;
            vertical-align: middle;
            width: 40%;
            text-align: right;
        }

        .title {
            font-size: 20px;
            font-weight: bold;
            color: #1f2937;
            margin-bottom: 3px;
        }

        .subtitle {
            font-size: 11px;
            color: #6b7280;
        }

        .meta-info {
            font-size: 9px;
            color: #374151;
        }

        .meta-info div {
            margin-bottom: 2px;
        }

        /* Stats Cards */
        .stats-container {
            display: table;
            width: 100%;
            margin-bottom: 15px;
        }

        .stat-card {
            display: table-cell;
            width: 33.33%;
            background-color: #ffffff;
            border: 1px solid #d1d5db;
            text-align: center;
            padding: 12px 8px;
            vertical-align: middle;
        }

        .stat-card:first-child {
            border-right: none;
        }

        .stat-card:last-child {
            border-left: none;
        }

        .stat-label {
            font-size: 8px;
            color: #6b7280;
            text-transform: uppercase;
            font-weight: bold;
            margin-bottom: 3px;
        }

        .stat-value {
            font-size: 16px;
            font-weight: bold;
            color: #1f2937;
        }

        .stat-value.app {
            color: #8b5cf6;
        }

        .stat-value.records {
            color: #3b82f6;
        }

        .stat-value.filters {
            color: #f59e0b;
        }

        /* Filters Section */
        .filters-section {
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            padding: 10px;
            margin-bottom: 15px;
        }

        .filters-title {
            font-size: 10px;
            font-weight: bold;
            color: #374151;
            margin-bottom: 8px;
        }

        .filter-item {
            display: inline-block;
            background-color: #ffffff;
            border: 1px solid #d1d5db;
            padding: 3px 8px;
            margin: 2px 4px 2px 0;
            font-size: 8px;
            color: #374151;
        }

        .filter-key {
            font-weight: bold;
            color: #1f2937;
        }

        .filter-value {
            color: #3b82f6;
        }

        /* Table Styles */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            background-color: #ffffff;
        }

        .table-header {
            background-color: #1e40af;
            color: #ffffff;
        }

        .table-header th {
            padding: 8px 4px;
            text-align: left;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            border: 1px solid #1e40af;
            vertical-align: middle;
        }

        .data-row {
            page-break-inside: avoid;
        }

        .data-row:nth-child(even) {
            background-color: #f8f9fa;
        }

        .data-row td {
            padding: 6px 4px;
            font-size: 7px;
            line-height: 1.3;
            border: 1px solid #e5e7eb;
            vertical-align: top;
            word-wrap: break-word;
        }

        /* Column Widths */
        .col-id {
            width: 4%;
        }

        .col-title {
            width: 18%;
        }

        .col-summary {
            width: 20%;
        }

        .col-content {
            width: 18%;
        }

        .col-source {
            width: 8%;
        }

        .col-link {
            width: 10%;
        }

        .col-date {
            width: 6%;
        }

        .col-sentiment {
            width: 6%;
        }

        .col-type {
            width: 5%;
        }

        .col-lang {
            width: 3%;
        }

        .col-service {
            width: 4%;
        }

        /* Cell Specific Styles */
        .cell-id {
            font-family: DejaVu Sans Mono, monospace;
            color: #6b7280;
            text-align: center;
        }

        .cell-title {
            font-weight: bold;
            color: #1f2937;
        }

        .cell-content,
        .cell-summary {
            color: #4b5563;
        }

        .cell-source {
            background-color: #dbeafe;
            color: #1d4ed8;
            text-align: center;
            font-weight: bold;
            font-size: 6px;
            padding: 2px;
        }

        .cell-link {
            color: #2563eb;
            font-size: 6px;
            word-break: break-all;
        }

        .cell-date {
            font-family: DejaVu Sans Mono, monospace;
            color: #6b7280;
            font-size: 6px;
            text-align: center;
        }

        .sentiment-badge {
            padding: 2px 6px;
            font-size: 6px;
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            display: inline-block;
            width: 100%;
        }

        .sentiment-positive {
            background-color: #dcfce7;
            color: #166534;
        }

        .sentiment-negative {
            background-color: #fef2f2;
            color: #dc2626;
        }

        .sentiment-neutral {
            background-color: #f3f4f6;
            color: #374151;
        }

        .type-badge {
            background-color: #f3f4f6;
            color: #374151;
            padding: 1px 4px;
            font-size: 6px;
            text-align: center;
            display: inline-block;
            width: 100%;
        }

        .cell-language {
            font-family: DejaVu Sans Mono, monospace;
            text-transform: uppercase;
            color: #6b7280;
            text-align: center;
            font-size: 6px;
        }

        .cell-service {
            color: #6b7280;
            font-size: 6px;
            text-align: center;
        }

        /* Footer */
        .footer {
            margin-top: 15px;
            text-align: center;
            font-size: 7px;
            color: #9ca3af;
            border-top: 1px solid #e5e7eb;
            padding-top: 8px;
        }

        /* Text Truncation Helper */
        .truncate {
            overflow: hidden;
            word-wrap: break-word;
            hyphens: auto;
        }

        /* Page Break Controls */
        .page-break-avoid {
            page-break-inside: avoid;
        }

        .header {
            page-break-after: avoid;
        }

        .table-header {
            page-break-after: avoid;
        }
    </style>
</head>

<body>
    <!-- Header Section -->
    <div class="header page-break-avoid">
        <div class="header-top">
            <div class="header-left">
                <div class="title">Data Export Report</div>
                <div class="subtitle">Comprehensive Content Analysis Export</div>
            </div>
            <div class="header-right">
                <div class="meta-info">
                    <div><strong>Application:</strong> {{ $appName }}</div>
                    <div><strong>Generated By:</strong> {{ $generatedBy }}</div>
                    <div><strong>Generated At:</strong> {{ $generatedAt }}</div>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-label">Application</div>
                <div class="stat-value app">{{ $appName }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Total Records</div>
                <div class="stat-value records">{{ count($data) }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Active Filters</div>
                <div class="stat-value filters">{{ count(array_filter($filters)) }}</div>
            </div>
        </div>

        <!-- Applied Filters -->
        @if (!empty(array_filter($filters)))
        <div class="filters-section">
            <div class="filters-title">Applied Filters:</div>
            @foreach ($filters as $key => $value)
            @if (!empty($value))
            <span class="filter-item">
                <span class="filter-key">{{ ucwords(str_replace('_', ' ', $key)) }}:</span>
                <span class="filter-value">{{ $value }}</span>
            </span>
            @endif
            @endforeach
        </div>
        @endif
    </div>

    <!-- Data Table -->
    <table class="data-table">
        <thead class="table-header">
            <tr>
                <th class="col-id">ID</th>
                <th class="col-title">Title</th>
                <th class="col-summary">Summary</th>
                <th class="col-content">Content</th>
                <th class="col-source">Source</th>
                <th class="col-link">Link</th>
                <th class="col-date">Published</th>
                <th class="col-date">Captured</th>
                <th class="col-sentiment">Sentiment</th>
                <th class="col-type">Type</th>
                <th class="col-lang">Lang</th>
                <th class="col-service">Service</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data as $item)
            <tr class="data-row">
                <td class="cell-id">{{ $item->id }}</td>
                <td class="cell-title truncate">{{ Str::limit($item->title, 60) }}</td>
                <td class="cell-summary truncate">{{ Str::limit($item->summary, 80) }}</td>
                <td class="cell-content truncate">{{ Str::limit($item->full_content, 90) }}</td>
                <td class="cell-source">{{ Str::limit($item->source, 15) }}</td>
                <td class="cell-link truncate">
                    @if($item->link_to_source)
                    {{ Str::limit($item->link_to_source, 35) }}
                    @else
                    —
                    @endif
                </td>
                <td class="cell-date">
                    @if($item->date_published)
                    {{ \Carbon\Carbon::parse($item->date_published)->format('M j, Y') }}
                    @else
                    —
                    @endif
                </td>
                <td class="cell-date">
                    @if($item->date_captured)
                    {{ \Carbon\Carbon::parse($item->date_captured)->format('M j, Y') }}
                    @else
                    —
                    @endif
                </td>
                <td>
                    @php
                    $sentiment = strtolower($item->sentiment ?? 'neutral');
                    $sentimentClass = match($sentiment) {
                    'positive' => 'sentiment-positive',
                    'negative' => 'sentiment-negative',
                    default => 'sentiment-neutral'
                    };
                    @endphp
                    <div class="sentiment-badge {{ $sentimentClass }}">
                        {{ ucfirst($sentiment) }}
                    </div>
                </td>
                <td>
                    <div class="type-badge">{{ Str::limit($item->content_type, 10) }}</div>
                </td>
                <td class="cell-language">{{ $item->language }}</td>
                <td class="cell-service">{{ $item->service_id }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Footer -->
    <div class="footer">
        Generated on {{ now()->format('F j, Y \a\t g:i A') }} • Confidential Data Export
    </div>
</body>

</html>