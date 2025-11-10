<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportDataKunjungan extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:import-data-kunjungan';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import Data Kunjungan dari file CSV ke database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $file = base_path('forecast_service/data kunjungan 2020-2022.csv');
        $data = array_map(function ($line) {
            // Mengurai baris CSV menggunakan delimiter ';'
            return str_getcsv($line, ';');
        }, file($file));

        $headers = array_shift($data); // Ambil header (Provinsi, Tahun, Bulan, Kunjungan)

        // Kosongkan tabel terlebih dahulu
        DB::table('kunjungan')->truncate();

        $this->output->progressStart(count($data));

        foreach ($data as $row) {
            // Mapping kolom ke data
            DB::table('kunjungan')->insert([
                'Provinsi' => $row[0],
                'Tahun' => (int)$row[1],
                'Bulan' => (int)$row[2],
                'Kunjungan' => (int)$row[3],
            ]);
            $this->output->progressAdvance();
        }

        $this->output->progressFinish();
        $this->info('Kunjungan Data Imported Successfully!');
        return 0;
    }
}
