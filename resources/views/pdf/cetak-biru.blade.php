<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        @page { size: A4 portrait; margin: 16mm; }
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #334155; line-height: 1.5; font-size: 12px; margin: 0; }
        .header { background: #35419C; color: #ffffff; padding: 20px 22px; border-radius: 8px; }
        .header h1 { margin: 0; font-size: 20px; }
        .header p { margin: 4px 0 0; font-size: 11px; opacity: 0.9; }
        .badge { display: inline-block; background: #f97316; color: #ffffff; padding: 3px 8px; border-radius: 4px; font-size: 10px; font-weight: bold; }

        .section { margin-top: 16px; padding: 14px 16px; border: 1px solid #e2e8f0; border-radius: 8px; page-break-inside: avoid; }
        .section-title { color: #35419C; font-size: 14px; border-bottom: 1.5px solid #e2e8f0; padding-bottom: 5px; margin: 0 0 12px; }

        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 8px; text-align: left; font-size: 11px; }
        th { background: #f1f5f9; color: #334155; font-weight: bold; }
        .text-right { text-align: right; }

        .financial-box { background: #f8fafc; border-left: 4px solid #35419C; padding: 12px 14px; margin-top: 10px; page-break-inside: avoid; }
        .price-highlight { font-size: 17px; color: #35419C; font-weight: bold; margin: 6px 0 0; }

        ul, ol { margin: 0; padding-left: 18px; }
        li { margin-bottom: 4px; }
        .footer-note { margin-top: 18px; font-size: 10px; color: #64748b; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Cetak Biru Produk: {{ $nama_resep }}</h1>
        <p>Dokumen SOP Produksi, Kalkulasi HPP Deterministik &amp; Strategi Bisnis — GuBah Pro</p>
    </div>

    <div class="section">
        <h2 class="section-title">1. Dokumen Resep (SOP)</h2>
        <p style="margin: 0 0 8px;"><strong>Waktu Persiapan &amp; Masak:</strong> {{ $waktu_total ?? '-' }}</p>

        <p style="font-weight: bold; margin: 0 0 4px;">Alat Dibutuhkan:</p>
        <ul>
            @if(isset($alat_dibutuhkan) && is_array($alat_dibutuhkan) && count($alat_dibutuhkan) > 0)
                @foreach($alat_dibutuhkan as $alat)
                    <li>{{ $alat }}</li>
                @endforeach
            @else
                <li>-</li>
            @endif
        </ul>

        <p style="font-weight: bold; margin: 12px 0 4px;">Langkah-langkah Pembuatan:</p>
        <ol>
            @if(isset($langkah_langkah) && is_array($langkah_langkah) && count($langkah_langkah) > 0)
                @foreach($langkah_langkah as $langkah)
                    <li>{{ $langkah }}</li>
                @endforeach
            @else
                <li>-</li>
            @endif
        </ol>
    </div>

    <div class="section">
        <h2 class="section-title">2. Kalkulasi HPP &amp; Skala Produksi ({{ $target_porsi ?? 1 }} Porsi)</h2>
        <table>
            <thead>
                <tr>
                    <th>Bahan Baku</th>
                    <th>Takaran 1 Resep</th>
                    <th>Takaran {{ $target_porsi ?? 1 }} Porsi</th>
                    <th class="text-right">Biaya 1 Resep</th>
                    <th class="text-right">Biaya Scale-Up</th>
                </tr>
            </thead>
            <tbody>
                @foreach($bahan as $item)
                <tr>
                    <td>{{ $item['nama'] ?? $item['label_asli'] ?? '-' }}</td>
                    <td>{{ $item['req_qty'] }} {{ $item['req_unit'] }}</td>
                    <td>{{ $item['scaled_qty'] ?? $item['req_qty'] }} {{ $item['req_unit'] }}</td>
                    <td class="text-right">Rp {{ number_format($item['cost'] ?? 0, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($item['scaled_cost'] ?? $item['cost'] ?? 0, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="financial-box">
            <p style="margin: 0;">Hasil 1 Resep: <strong>{{ $yield_porsi ?? 1 }} porsi</strong> | Target Skala Produksi: <strong>{{ $target_porsi ?? 1 }} porsi</strong></p>
            <p style="margin: 4px 0;">Total HPP 1 Resep: <strong>Rp {{ number_format($total_hpp, 0, ',', '.') }}</strong> | Total Modal Scale-Up: <strong>Rp {{ number_format($total_hpp_scale_up ?? $total_hpp, 0, ',', '.') }}</strong></p>
            <p style="margin: 4px 0;">Modal Per Porsi: <strong>Rp {{ number_format($hpp_per_porsi, 0, ',', '.') }}</strong> &nbsp;<span class="badge">TARGET MARGIN {{ $margin_persen }}%</span></p>
            <p class="price-highlight">Rekomendasi Harga Jual: Rp {{ number_format($harga_jual, 0, ',', '.') }} / porsi</p>
        </div>
    </div>

    @if(isset($strategi) && is_array($strategi))
    <div class="section">
        <h2 class="section-title">3. Strategi Pemasaran &amp; Packaging</h2>
        <p style="margin: 0 0 8px;"><strong>Target Pasar:</strong><br>{{ $strategi['target_pasar'] ?? '-' }}</p>
        <p style="margin: 0 0 8px;"><strong>Rekomendasi Packaging:</strong><br>{{ $strategi['ide_packaging'] ?? '-' }}</p>
        <p style="margin: 0;"><strong>Copywriting Promosi:</strong><br><i>"{{ $strategi['copywriting_ig'] ?? '-' }}"</i></p>
    </div>
    @endif

    <p class="footer-note">Dicetak otomatis oleh Sistem GuBah pada {{ now()->format('d M Y H:i') }}.</p>
</body>
</html>