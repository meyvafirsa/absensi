@use('Illuminate\Support\Str')
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $version->title }}</title>
    <style>
        @page {
            margin: 16mm 16mm 12mm 16mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 10pt;
            line-height: 1.45;
            color: #1f2a44;
        }

        .letterhead {
            width: 100%;
            border-collapse: collapse;
        }

        .letterhead td {
            vertical-align: middle;
            padding: 0;
        }

        .letterhead-logo-cell {
            width: 50%;
            text-align: left;
        }

        .letterhead-logo-cell.is-right {
            text-align: right;
        }

        .letterhead-logo {
            display: block;
        }

        .rule {
            margin: 4mm 0 6mm;
            border-top: 2px solid #122a52;
        }

        h1 {
            margin: 0;
            font-size: 15pt;
            letter-spacing: 0.04em;
            text-align: center;
            color: #122a52;
        }

        p {
            margin: 0 0 2.5mm;
            text-align: justify;
        }

        .identity {
            width: 100%;
            margin: 2.5mm 0 3.5mm;
            border-collapse: collapse;
        }

        .identity td {
            padding: 0.9mm 0;
            vertical-align: top;
        }

        .identity .label {
            width: 42mm;
            color: #6b7a90;
            font-size: 9.5pt;
        }

        .identity .value {
            font-weight: bold;
        }

        .statement {
            margin: 0 0 3.5mm;
        }

        .statement p {
            margin: 0 0 2.2mm;
        }

        .statement-subheading {
            margin: 0 0 1mm;
            font-size: 10.5pt;
            font-weight: bold;
            text-align: center;
        }

        .statement .statement-heading {
            margin: 3.5mm 0 1.8mm;
            font-size: 10.5pt;
            font-weight: bold;
            text-align: left;
            page-break-after: avoid;
        }

        .statement .statement-list {
            margin: 0 0 2.5mm;
            padding-left: 5mm;
        }

        .statement .statement-list li {
            margin: 0 0 1.2mm;
            text-align: justify;
        }

        .statement .statement-table-wrap {
            margin: 2mm 0 3.5mm;
        }

        .statement .statement-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 7.6pt;
            line-height: 1.3;
        }

        .statement .statement-table th,
        .statement .statement-table td {
            border: 0.4pt solid #7f8ea3;
            padding: 1.1mm 1.4mm;
            vertical-align: top;
            text-align: left;
        }

        .statement .statement-table th {
            background: #122a52;
            color: #ffffff;
            font-weight: bold;
        }

        .statement .statement-table thead {
            display: table-header-group;
        }

        .statement .statement-table tr {
            page-break-inside: avoid;
        }

        .statement .statement-table th:nth-child(1),
        .statement .statement-table td:nth-child(1) {
            width: 9mm;
            text-align: center;
        }

        .statement .statement-table th:nth-child(2),
        .statement .statement-table td:nth-child(2) {
            width: 42mm;
        }

        .consent {
            margin-top: 4mm;
            padding: 3mm 4mm;
            border-left: 3px solid #2f7bf6;
            background: #f2f7ff;
            page-break-inside: avoid;
        }

        .consent p {
            text-align: left;
        }

        .consent p:last-child {
            margin-bottom: 0;
        }

        .signature {
            width: 100%;
            margin-top: 3mm;
            border-collapse: collapse;
            page-break-inside: avoid;
        }

        .signature td {
            vertical-align: bottom;
            padding: 0;
        }

        .signature-space {
            width: 60%;
        }

        .signature-block {
            width: 40%;
            text-align: right;
            font-size: 10pt;
        }

        .signature-date {
            margin-bottom: 0.5mm;
        }

        .signature-role {
            margin: 0 0 1mm;
            font-size: 9.5pt;
            font-weight: bold;
        }

        .signature-image {
            display: inline-block;
            max-width: 50mm;
            max-height: 20mm;
            margin: 0 0 1mm;
        }

        .signature-empty {
            height: 16mm;
        }

        .signature-name {
            font-weight: bold;
            text-decoration: underline;
        }

        .signature-meta {
            font-size: 8pt;
            color: #6b7a90;
        }
    </style>
</head>
<body>
    <table class="letterhead">
        <tr>
            <td class="letterhead-logo-cell">
                @if ($leftLogo)
                    <img src="{{ $leftLogo['src'] }}"
                         class="letterhead-logo"
                         style="width: {{ $leftLogo['width'] }}mm; height: {{ $leftLogo['height'] }}mm;"
                         alt="Logo kiri">
                @endif
            </td>
            <td class="letterhead-logo-cell is-right">
                @if ($rightLogo)
                    <img src="{{ $rightLogo['src'] }}"
                         class="letterhead-logo"
                         style="width: {{ $rightLogo['width'] }}mm; height: {{ $rightLogo['height'] }}mm;"
                         alt="Logo kanan">
                @endif
            </td>
        </tr>
    </table>

    <div class="rule"></div>

    <h1>{{ Str::upper($version->title ?: 'Lembar Komitmen') }}</h1>

    @php
        $blocks = \App\Support\StatementContent::parse($version->body);
        $leadingSubheadings = [];

        while ($blocks !== [] && $blocks[0]['type'] === 'subheading') {
            $leadingSubheadings[] = array_shift($blocks);
        }
    @endphp

    @foreach ($leadingSubheadings as $block)
        <p class="statement-subheading">{{ $block['text'] }}</p>
    @endforeach

    <table class="identity">
        <tr>
            <td class="label">Nama</td>
            <td class="value">: {{ $participant->name }}</td>
        </tr>
        <tr>
            <td class="label">PN</td>
            <td class="value">: {{ $participant->personal_number }}</td>
        </tr>
        <tr>
            <td class="label">Jabatan</td>
            <td class="value">: {{ $participant->position ?: 'Supervisor' }}</td>
        </tr>
        <tr>
            <td class="label">Unit Kerja</td>
            <td class="value">: {{ $participant->uker_code }}</td>
        </tr>
        <tr>
            <td class="label">Branch Office</td>
            <td class="value">: {{ $participant->branch_office }}</td>
        </tr>
    </table>

    <div class="statement">
        @include('partials.statement-content', ['blocks' => $blocks])
    </div>

    <div class="consent">
        <p>
            <strong>Pernyataan persetujuan.</strong>
            Surat pernyataan ini telah saya baca dan saya setujui secara digital pada
            {{ $consent->approved_at->locale('id')->translatedFormat('d F Y, H:i') }} WIB.
        </p>
        <p>
            Persetujuan ini berlaku untuk versi surat {{ $version->version_number }}.
        </p>
    </div>

    <table class="signature">
        <tr>
            <td class="signature-space"></td>
            <td class="signature-block">
                <div class="signature-date">
                    {{ $event->event_location ?: '' }}{{ $event->event_location ? ', ' : '' }}{{ $consent->approved_at->locale('id')->translatedFormat('d F Y') }}
                </div>
                <div class="signature-role">Supervisor yang Berkomitmen</div>
                @if ($signature)
                    <img src="{{ $signature }}" class="signature-image" alt="Tanda tangan {{ $participant->name }}">
                @else
                    <div class="signature-empty"></div>
                @endif
                <div class="signature-name">{{ $participant->name }}</div>
                <div class="signature-meta">PN: {{ $participant->personal_number }}</div>
                <div class="signature-meta">{{ $participant->uker_code }} &middot; {{ $participant->branch_office }}</div>
            </td>
        </tr>
    </table>
</body>
</html>