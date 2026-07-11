<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #111827; font-size: 12px; }
        h1 { font-size: 18px; margin-bottom: 2px; }
        .sub { color: #6b7280; margin-bottom: 4px; }
        .meta { color: #6b7280; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 6px 8px; border-bottom: 1px solid #e5e7eb; text-align: left; }
        th { background: #f3f4f6; text-transform: uppercase; font-size: 10px; color: #6b7280; }
        .summary { margin-top: 16px; }
        .summary span { margin-right: 24px; color: #374151; }
        .summary strong { color: #111827; }
    </style>
</head>
<body>
    <h1>Arunreah Dental Clinic</h1>
    <div class="sub">{{ $title }}</div>
    <div class="meta">Generated on {{ now()->format('Y-m-d H:i') }}</div>

    <table>
        <thead>
            <tr>
                @foreach ($columns as $column)
                    <th>{{ $column['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($columns as $column)
                        <td>{{ $row[$column['key']] ?? '' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($columns) }}">No data found for the selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="summary">
        @foreach ($summary as $label => $value)
            <span>{{ ucwords(str_replace('_', ' ', $label)) }}: <strong>{{ is_numeric($value) ? number_format((float) $value, is_int($value) ? 0 : 2) : $value }}</strong></span>
        @endforeach
    </div>
</body>
</html>
