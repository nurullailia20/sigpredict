<?php

namespace App\Http\Controllers;

use App\Models\Kunjungan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class KunjunganController extends Controller
{
    /**
     * Menampilkan halaman dengan grafik dan dropdown.
     */
    // public function index()
    // {
    //     // Ambil daftar provinsi unik untuk dropdown
    //     $provinsis = Kunjungan::select('provinsi')->distinct()->pluck('provinsi');

    //     // Data default (misalnya, untuk 'INDONESIA' atau provinsi pertama)
    //     $defaultProvinsi = 'INDONESIA';
    //     $defaultData = $this->getDataByProvinsi($defaultProvinsi);

    //     return view('kunjungan.grafik', compact('provinsis', 'defaultProvinsi', 'defaultData'));
    // }

    // /**
    //  * Mengambil data kunjungan berdasarkan provinsi (dipanggil via AJAX).
    //  */
    // public function getData(Request $request)
    // {
    //     $provinsi = $request->get('provinsi', 'INDONESIA');
    //     $data = $this->getDataByProvinsi($provinsi);

    //     return response()->json($data);
    // }

    // /**
    //  * Logika untuk mengambil data yang diformat untuk Chart.js.
    //  */
    // private function getDataByProvinsi(string $provinsi)
    // {
    //     // Mengambil data per tahun/bulan untuk provinsi tertentu
    //     $kunjunganData = Kunjungan::where('provinsi', $provinsi)
    //         ->orderBy('tahun')
    //         ->orderBy('bulan')
    //         ->get();

    //     $labels = []; // Untuk sumbu X (misalnya: '2020-1', '2020-2', dst.)
    //     $values = []; // Untuk sumbu Y (nilai Kunjungan)

    //     foreach ($kunjunganData as $data) {
    //         $labels[] = "{$data->tahun}-{$data->bulan}";
    //         $values[] = floatval(str_replace('.', '', $data->kunjungan));
    //     }

    //     return [
    //         'labels' => $labels,
    //         'values' => $values,
    //         'provinsi' => $provinsi,
    //     ];
    // }

    public function grafik()
    {
        $csvPath = base_path('forecast_service/data kunjungan 2020-2022.csv');
        $data = $this->processProvinceData($csvPath); // data total per provinsi

        $provinsiList = array_keys($data);

        // Default tampilkan provinsi pertama
        $selectedProvince = request('provinsi', $provinsiList[0] ?? null);
        $chartData = $data[$selectedProvince]['per_bulan'] ?? [];

        return view('chart.actual', compact('provinsiList', 'selectedProvince', 'chartData'));
    }

    private function processProvinceData($filePath)
    {
        if (!File::exists($filePath)) return [];

        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        array_shift($lines); // skip header

        $result = [];
        foreach ($lines as $line) {
            $row = str_getcsv($line, ';');
            if (count($row) < 4) continue;

            [$provinsi, $tahun, $bulan, $kunjungan] = $row;
            $prov = $this->normalizeProvinceName($provinsi);

            // Simpan data per bulan (misal format "2020-01")
            $key = "$tahun-$bulan";
            $result[$prov]['per_bulan'][$key] = (int)$kunjungan;
        }

        return $result;
    }

    private function normalizeProvinceName($name)
    {
        $name = trim(strtoupper($name));
        $mapping = [
            'DI YOGYAKARTA' => 'DAERAH ISTIMEWA YOGYAKARTA',
            'KEP. BANGKA BELITUNG' => 'KEPULAUAN BANGKA BELITUNG',
            'KEP. RIAU' => 'KEPULAUAN RIAU',
        ];

        return $mapping[$name] ?? $name;
    }
}
