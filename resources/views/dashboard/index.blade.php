@extends('layouts.app')

@section('content')
    <div class="bg-gray-50 text-gray-800">

        <!-- CONTENT SECTION (mirip contoh) -->
        <section class="py-8">
            <div class="max-w-7xl mx-auto px-4" data-aos="fade-up">
                <header class="text-center mb-6">
                    <h2 class="text-2xl md:text-3xl font-bold">Prediksi Kunjungan Wisatawan Nusantara menurut Provinsi
                        Tujuan</h2>
                    <p class="mt-2 text-gray-600 max-w-2xl mx-auto">Pilih provinsi dan mode tampilan untuk melihat hasil
                        prediksi (Holt-Winters) dibanding data aktual. Tersedia juga peta choropleth untuk perbandingan
                        antar provinsi.</p>
                </header>

                <!-- layout 2 kolom: kiri peta/grafik, kanan sidebar -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <!-- Kiri: konten utama (peta + legenda + grafik) -->
                    <div class="lg:col-span-9 space-y-4">

                        <!-- MAIN MAP CARD -->
                        <div id="mapContainer" class="bg-white rounded-4 shadow-gray-800 p-4">
                            <div class="flex items-center justify-between mb-3">
                                <div>
                                    <h3 class="text-lg font-semibold">Peta Sebaran Kunjungan</h3>
                                    <p class="text-sm text-gray-600">Visualisasi choropleth berdasarkan jumlah kunjungan /
                                        prediksi.</p>
                                </div>
                                <div class="text-sm text-gray-500">Sumber: Data internal</div>
                            </div>

                            <!-- ✅ WRAPPER UNTUK MAP -->
                            <div>
                                <div id="map" class="h-[480px] rounded-xl"></div>

                                <!-- Legend -->
                                <div class="mt-4 p-3 bg-white rounded border">
                                    <h4 class="font-semibold text-sm mb-2">Legenda Peta Choropleth</h4>
                                    <div id="legendContainer"
                                        class="grid grid-cols-2 lg:grid-cols-3 gap-6 text-sm text-gray-70"></div>
                                </div>
                            </div>
                        </div>

                        <!-- CHART CARD -->
                        <div id="chartContainer" class="bg-white rounded-4 shadow-gray-800 p-4">

                            <div class="flex items-center justify-between mb-3 gap-3">
                                <div>
                                    <h3 class="text-lg font-semibold">Grafik Perbandingan: Aktual vs Prediksi</h3>
                                    <p class="text-sm text-gray-600">Perbandingan data aktual (testing) dengan prediksi
                                        model Holt-Winters.</p>

                                </div>
                                <!-- ✅ MAPE hanya muncul saat chart -->
                                <div id="mapeDisplay" class="text-sm text-gray-600 hidden"></div>
                            </div>

                            <!-- ✅ WRAPPER UNTUK CHART -->
                            <div class="h-[430px]">
                                <canvas id="forecastChart" style="width:100%; height:100%;"></canvas>
                            </div>
                        </div>

                    </div>

                    <!-- Kanan: Sidebar (filter) -->
                    <aside class="lg:col-span-3">
                        <div class="bg-white rounded-4 shadow-gray-800 border-l-4 border-solid border-blue-500 p-4">
                            <h4 class="font-semibold">Filter & Kontrol</h4>
                            <p class="text-sm text-gray-600 mb-3">Atur filter untuk memperbarui tampilan peta dan grafik.
                            </p>

                            <label class="text-sm font-medium">Pilih Provinsi</label>
                            <select id="provinceSelect" class="mt-2 block w-full border rounded p-2">
                                <option value="">-- Semua Provinsi --</option>
                            </select>

                            {{-- <div class="mt-3">
                                <label class="text-sm font-medium">Jenis Data</label>
                                <select id="dataType" class="mt-2 block w-full border rounded p-2">
                                    <option value="comparison">Perbandingan (Aktual vs Prediksi)</option>
                                    <option value="pred_next">Prediksi (tahun berikut)</option>
                                    <option value="actual_last">Aktual (periode terakhir)</option>
                                </select>
                            </div> --}}

                            <div class="mt-3">
                                <label class="text-sm font-medium">Mode Tampilan</label>
                                <div class="mt-4 flex rounded">
                                    <button id="btnMap" class="flex-1 px-3 py-2 rounded-l-sm">Peta
                                        Choropleth</button>
                                    <button id="btnChart" class="flex-1 px-3 py-2 rounded-r-sm">Grafik
                                        Prediksi</button>
                                </div>
                            </div>

                            <div class="mt-3">
                                <label class="text-sm font-medium">Transparansi Choropleth</label>
                                <input id="opacityRange" type="range" min="0" max="100" value="80"
                                    class="w-full mt-2">
                            </div>

                            <div class="mt-4 text-sm text-gray-500">
                                <p><strong>Catatan:</strong> Model peramalan: <em>Holt-Winters</em> (seasonal p=12). Untuk
                                    hasil akurasi, sistem menampilkan nilai MAPE.</p>
                            </div>
                        </div>
                    </aside>
                </div>


            </div>
        </section>
    </div>
@endsection
