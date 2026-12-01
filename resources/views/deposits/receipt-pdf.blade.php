{{-- Modul 4 — Bukti setoran PDF (dompdf). Dipakai admin/petugas dan penyetor. Variabel: $deposit, $printedAt --}}
@php
    $kg = fn ($value) => number_format($value, 2, ',', '.');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Bukti Setoran {{ $deposit->deposit_number }}</title>
    <style>
        /* Helvetica = font bawaan PDF, tidak perlu ditanam sehingga ukuran file kecil */
        body { font-family: Helvetica, sans-serif; font-size: 11px; color: #1f2937; }
        h1 { font-size: 18px; color: #047857; margin: 0; }
        h2 { font-size: 13px; margin: 18px 0 6px; color: #065f46; }
        .muted { color: #6b7280; }
        .header { border-bottom: 2px solid #059669; padding-bottom: 8px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d1d5db; padding: 5px 7px; text-align: left; }
        th { background: #ecfdf5; }
        td.num, th.num { text-align: right; }
        tfoot td { font-weight: bold; background: #f9fafb; }
        .info td { border: none; padding: 3px 0; vertical-align: top; }
        .info td.label { width: 130px; }
        .footer { margin-top: 24px; font-size: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Bukti Setoran Limbah Elektronik</h1>
        <div class="muted">EcoTrack — Pengelolaan Setoran Limbah Elektronik</div>
    </div>

    <h2>Informasi Setoran</h2>
    <table class="info">
        <tr><td class="label">Nomor setoran</td><td>: {{ $deposit->deposit_number }}</td></tr>
        <tr><td class="label">Tanggal setor</td><td>: {{ $deposit->deposit_date->format('d/m/Y') }}</td></tr>
        <tr><td class="label">Penyetor</td><td>: {{ $deposit->user->name }}</td></tr>
        <tr><td class="label">Drop point</td><td>: {{ $deposit->dropPoint->name }}</td></tr>
        <tr><td class="label">Diterima oleh</td><td>: {{ $deposit->receiver?->name ?? '—' }}</td></tr>
        <tr><td class="label">Status saat dicetak</td><td>: {{ $deposit->statusLabel() }}</td></tr>
        @if ($deposit->notes)
            <tr><td class="label">Catatan</td><td>: {{ $deposit->notes }}</td></tr>
        @endif
    </table>

    <h2>Detail Barang</h2>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kategori</th>
                <th>Nama Barang</th>
                <th class="num">Jumlah</th>
                <th class="num">Berat (kg)</th>
                <th>Kondisi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($deposit->items as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $item->category->name }}</td>
                    <td>{{ $item->item_name }}</td>
                    <td class="num">{{ $item->quantity }}</td>
                    <td class="num">{{ $kg($item->weight) }}</td>
                    <td>{{ $item->conditionLabel() }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3">Total</td>
                <td class="num">{{ $deposit->items->sum('quantity') }}</td>
                <td class="num">{{ $kg($deposit->total_weight) }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <div class="footer muted">
        Dicetak: {{ $printedAt }}. Dokumen ini dibuat otomatis oleh sistem EcoTrack sebagai bukti penerimaan setoran.
    </div>
</body>
</html>
