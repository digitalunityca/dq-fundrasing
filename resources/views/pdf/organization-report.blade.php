{{-- The organization report sent to the organization, in French. $report comes from BuildOrganizationReport. --}}
@php
    use App\Support\Money;
    $campaign = $report['campaign'];
    $money = fn (int $cents): string => Money::format($cents, 'fr');
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>{{ __('Organization report') }} · {{ $campaign->name }}</title>
    <style>
        @page { size: letter; margin: 0.6in 0.6in 0.7in; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; font-size: 9pt; color: #1e1e2c; }
        h1 { font-size: 16pt; margin: 0; }
        h2 { font-size: 10.5pt; margin: 18pt 0 6pt; }
        .muted { color: #6b6e80; }
        .meta { margin-top: 3pt; }
        table { width: 100%; border-collapse: collapse; }
        .summary td { width: 25%; padding: 8pt 10pt; background: #f4f5f7; border: 3pt solid #fff; vertical-align: top; }
        .summary .label { font-size: 7pt; text-transform: uppercase; letter-spacing: 0.4pt; color: #6b6e80; }
        .summary .value { font-size: 13pt; font-weight: bold; margin-top: 3pt; }
        .summary .accent { color: #c96a2c; }
        .lines th { text-align: left; font-size: 7.5pt; text-transform: uppercase; letter-spacing: 0.4pt; color: #6b6e80; border-bottom: 1pt solid #1e1e2c; padding: 4pt 6pt; }
        .lines td { padding: 3.5pt 6pt; border-bottom: 0.5pt solid #e2e3e8; }
        .lines .num { text-align: right; white-space: nowrap; }
        .lines .code { font-family: DejaVu Sans Mono, monospace; font-weight: bold; letter-spacing: 1pt; }
        .lines tr.total td { font-weight: bold; border-top: 1pt solid #1e1e2c; border-bottom: none; }
        .note { margin-top: 14pt; font-size: 7.5pt; color: #6b6e80; line-height: 1.4; }
    </style>
</head>
<body>
    <h1>{{ __('Organization report') }}</h1>
    <div class="meta"><strong>{{ $campaign->organization->name }}</strong> · {{ $campaign->name }}</div>
    <div class="meta muted">
        {{ __('Sales') }} : {{ $campaign->sale_starts_on->format('d/m/Y') }} – {{ $campaign->sale_ends_on->format('d/m/Y') }}
        · {{ $campaign->store->name }} · {{ __('Generated on :date', ['date' => now()->format('d/m/Y')]) }}
    </div>

    <table class="summary" style="margin-top: 14pt">
        <tr>
            <td><div class="label">{{ __('Orders') }}</div><div class="value">{{ $report['orders_count'] }}</div></td>
            <td><div class="label">{{ __('Sales before tax') }}</div><div class="value">{{ $money($report['sales_cents']) }}</div></td>
            <td><div class="label">{{ __('Earned (:percentage %)', ['percentage' => rtrim(rtrim(number_format((float) $campaign->earned_percentage, 2, ',', ''), '0'), ',')]) }}</div><div class="value accent">{{ $money($report['earned_cents']) }}</div></td>
            <td><div class="label">{{ __('Balance') }}</div><div class="value">{{ $money($report['balance_cents']) }}</div></td>
        </tr>
    </table>

    <h2>{{ __('Sales per student code') }}</h2>
    <table class="lines">
        <thead>
            <tr>
                <th>{{ __('Student code') }}</th>
                <th class="num">{{ __('Orders') }}</th>
                <th class="num">{{ __('Sales before tax') }}</th>
                <th class="num">{{ __('Earned') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($report['students'] as $row)
                <tr>
                    <td class="code">{{ $row['code'] }}</td>
                    <td class="num">{{ $row['orders_count'] }}</td>
                    <td class="num">{{ $money($row['sales_cents']) }}</td>
                    <td class="num">{{ $money($row['earned_cents']) }}</td>
                </tr>
            @endforeach
            <tr>
                <td>{{ __('No student code') }}</td>
                <td class="num">{{ $report['no_reference']['orders_count'] }}</td>
                <td class="num">{{ $money($report['no_reference']['sales_cents']) }}</td>
                <td class="num">{{ $money($report['no_reference']['earned_cents']) }}</td>
            </tr>
            <tr class="total">
                <td>{{ __('Total') }}</td>
                <td class="num">{{ $report['orders_count'] }}</td>
                <td class="num">{{ $money($report['sales_cents']) }}</td>
                <td class="num">{{ $money($report['earned_cents']) }}</td>
            </tr>
        </tbody>
    </table>

    <div style="page-break-inside: avoid">
    <h2>{{ __('Payouts') }}</h2>
    @if ($report['payouts']->isEmpty())
        <p class="muted">{{ __('No payout recorded yet.') }}</p>
    @else
        <table class="lines">
            <thead>
                <tr>
                    <th>{{ __('Date') }}</th>
                    <th>{{ __('Method') }}</th>
                    <th>{{ __('Reference') }}</th>
                    <th class="num">{{ __('Amount') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($report['payouts'] as $payout)
                    <tr>
                        <td>{{ $payout->paid_on->format('d/m/Y') }}</td>
                        <td>{{ $payout->method->getLabel() }}</td>
                        <td>{{ $payout->reference ?? '—' }}</td>
                        <td class="num">{{ $money($payout->amount_cents) }}</td>
                    </tr>
                @endforeach
                <tr class="total">
                    <td colspan="3">{{ __('Total paid') }}</td>
                    <td class="num">{{ $money($report['paid_out_cents']) }}</td>
                </tr>
            </tbody>
        </table>
    @endif
    </div>

    <p class="note">{{ __('Sales count paid orders, before tax; refunded and cancelled orders are excluded. The amount earned is the sales before tax times the campaign percentage; each line is rounded to the cent, so their sum can differ from the total by a few cents.') }}</p>
</body>
</html>
