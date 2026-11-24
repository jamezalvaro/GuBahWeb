<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #334155; line-height: 1.5; font-size: 13px; }
        .header { background: #35419C; color: white; padding: 25px 20px; border-radius: 8px 8px 0 0; }
        .header h1 { margin: 0; font-size: 22px; }
        .badge { background: #f97316; padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: bold; }
        
        .section { margin-top: 20px; padding: 15px; border: 1px solid #e2e8f0; border-radius: 8px; }
        .section-title { color: #35419C; font-size: 16px; border-bottom: 2px solid #e2e8f0; padding-bottom: 5px; margin-top: 0; margin-bottom: 15px; }
        
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px; text-align: left; }
        th { background: #f1f5f9; color: #475569; font-size: 12px; }
        
        .financial-box { background: #f8fafc; border-left: 4px solid #35419C; padding: 15px; margin-top: 10px; }
        .price-highlight { font-size: 18px; color: #35419C; font-weight: bold; margin: 5px 0; }
        
        ul, ol { margin: 0; padding-left: 20px; }
        li { margin-bottom: 4px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Cetak Biru Produk: {{ $nama_resep }}</h1>
        <p style="margin-top: 5px; opacity: 0.9;">Dihasilkan oleh GuBah Premium AI</p>
    </div>

    <!-- BAGIAN 1: RESEP & LANGKAH -->
    <div class="section">
        <h2 class="section-title">Dokumen Resep (SOP)</h2>
        <p><strong>Waktu Persiapan & Masak:</strong> {{ $waktu_total ?? '-' }}</p>
        
        <p style="font-weight: bold; margin-bottom: 5px;">Alat Dibutuhkan:</p>
        <ul>
            @if(isset($alat_dibutuhkan) && is_array($alat_dibutuhkan))
                @foreach($alat_dibutuhkan as $alat)
                    <li>{{ $alat }}</li>
                @endforeach
            @else
                <li>-</li>
            @endif
        </ul>

        <p style="font-weight: bold; margin-top: 15px; margin-bottom: 5px;">Langkah-langkah Pembuatan:</p>
        <ol>
            @if(isset($langkah_langkah) && is_array($langkah_langkah))
                @foreach($langkah_langkah as $langkah)
                    <li>{{ $langkah }}</li>
                @endforeach
            @else
                <li>-</li>
            @endif
        </ol>
    </div>

    <!-- BAGIAN 2: FINANSIAL & HPP -->
    <div class="section">
        <h2 class="section-title">Kalkulasi Harga Pokok Penjualan (HPP)</h2>
        <table>
            <thead>
                <tr>
                    <th>Bahan Baku</th>
                    <th>Kebutuhan Resep</th>
                    <th>Biaya Proporsional</th>
                </tr>
            </thead>
            <tbody>
                @foreach($bahan as $item)
                <tr>
                    <td>{{ $item['nama'] ?? $item['label_asli'] }}</td>
                    <td>{{ $item['req_qty'] }} {{ $item['req_unit'] }}</td>
                    <td>Rp {{ number_format($item['cost'], 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="financial-box">
            <p style="margin:0;">Total HPP 1 Resep: Rp {{ number_format($total_hpp, 0, ',', '.') }}</p>
            <p style="margin:5px 0;">Modal Per Porsi / Kemasan: Rp {{ number_format($hpp_per_porsi, 0, ',', '.') }}</p>
            <p style="margin:0;"><span class="badge">TARGET MARGIN {{ $margin_persen }}%</span></p>
            <p class="price-highlight">Rekomendasi Harga Jual: Rp {{ number_format($harga_jual, 0, ',', '.') }}</p>
        </div>
    </div>

    <!-- BAGIAN 3: STRATEGI BISNIS -->
    @if(isset($strategi) && $strategi)
    <div class="section">
        <h2 class="section-title">Strategi Pemasaran & Packaging</h2>
        <p><strong>Target Pasar:</strong><br> {{ $strategi['target_pasar'] ?? '-' }}</p>
        <p style="margin-top: 10px;"><strong>Rekomendasi Packaging:</strong><br> {{ $strategi['ide_packaging'] ?? '-' }}</p>
        <p style="margin-top: 10px;"><strong>Copywriting Promosi:</strong><br> <i>"{{ $strategi['copywriting_ig'] ?? '-' }}"</i></p>
    </div>
    @endif

</body>
</html>