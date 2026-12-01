{{-- Printable QR cards: 8 per US Letter page (2 × 4), dashed lines to cut along. --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>{{ $campaign->name }}</title>
    <style>
        @page { size: letter; margin: 0.5in; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #1e1e2c; }
        table.sheet { width: 100%; border-collapse: collapse; table-layout: fixed; page-break-after: always; }
        table.sheet:last-child { page-break-after: auto; }
        td.card { width: 50%; height: 2.18in; border: 1px dashed #b8bac6; padding: 0.14in 0.16in; vertical-align: top; }
        td.empty { border: none; }
        .organization { font-size: 8.5pt; font-weight: bold; white-space: nowrap; overflow: hidden; }
        .campaign { font-size: 7.5pt; color: #6b6e80; margin-top: 1pt; }
        .body { margin-top: 0.08in; }
        .body td { vertical-align: middle; }
        .qr { width: 1.55in; height: 1.55in; }
        .text { padding-left: 0.12in; }
        .label { font-size: 6.5pt; color: #6b6e80; text-transform: uppercase; letter-spacing: 0.5pt; }
        .code { font-family: DejaVu Sans Mono, monospace; font-size: 20pt; font-weight: bold; letter-spacing: 2pt; margin: 1pt 0 6pt; }
        .link { font-size: 7pt; word-break: break-all; }
        .hint { font-size: 7pt; color: #6b6e80; margin-top: 5pt; line-height: 1.3; }
        .accent { color: #c96a2c; }
    </style>
</head>
<body>
@foreach ($students->chunk(8) as $page)
    <table class="sheet">
        @foreach ($page->chunk(2) as $row)
            <tr>
                @foreach ($row as $student)
                    <td class="card">
                        <div class="organization">{{ $campaign->organization->name }}</div>
                        <div class="campaign">{{ $campaign->name }} · {{ $campaign->sale_starts_on->format('d/m/Y') }} – {{ $campaign->sale_ends_on->format('d/m/Y') }}</div>
                        <table class="body"><tr>
                            <td><img class="qr" src="data:image/png;base64,{{ $qrCodes[$student->code] }}" alt=""></td>
                            <td class="text">
                                <div class="label">Code élève · Student code</div>
                                <div class="code">{{ $student->code }}</div>
                                <div class="link accent">{{ $student->shortLink() }}</div>
                                <div class="hint">Scannez ou tapez le lien pour commander.<br>Scan or type the link to order.</div>
                            </td>
                        </tr></table>
                    </td>
                @endforeach
                @if ($row->count() < 2)
                    <td class="card empty"></td>
                @endif
            </tr>
        @endforeach
    </table>
@endforeach
</body>
</html>
