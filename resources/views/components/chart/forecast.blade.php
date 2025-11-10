<div class="bg-gray-50 text-gray-800">

    <!-- CONTENT SECTION (mirip contoh) -->
    <section>
        <div class="max-w-7xl mx-auto" data-aos="fade-up">
            <!-- layout 2 kolom: kiri peta/grafik, kanan sidebar -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Kiri: konten utama (peta + legenda + grafik) -->
                <div class="lg:col-span-9 space-y-4">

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
                        <p class="text-sm text-gray-600 mb-3">Atur filter untuk memperbarui tampilan peta dan
                            grafik.
                        </p>

                        <label class="text-sm font-medium">Pilih Provinsi</label>
                        <select id="provinceSelect" class="mt-2 block w-full border rounded p-2">
                            <option value="">-- Semua Provinsi --</option>
                        </select>
                    </div>
                </aside>
            </div>


        </div>
    </section>
</div>
<script>
    document.addEventListener("DOMContentLoaded", async () => {

        const provinceSelect = document.getElementById("provinceSelect");
        const mapeDisplay = document.getElementById("mapeDisplay");
        const ctx = document.getElementById("forecastChart").getContext("2d");

        // Init Chart
        let chart = new Chart(ctx, {
            type: "line",
            data: {
                labels: [],
                datasets: []
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: "top"
                    }
                },
                scales: {
                    x: {
                        title: {
                            display: true,
                            text: "Periode"
                        }
                    },
                    y: {
                        title: {
                            display: true,
                            text: "Jumlah Kunjungan"
                        }
                    }
                }
            }
        });

        // Format periode jadi 'Jan 2023'
        function formatPeriod(isoDate) {
            const d = new Date(isoDate);
            return d.toLocaleString("id-ID", {
                month: "short",
                year: "numeric"
            });
        }

        // Load daftar provinsi
        async function loadProvinces() {
            try {
                const res = await fetch("/api/provinces");
                const list = await res.json();
                provinceSelect.innerHTML = '<option value="">-- Semua Provinsi --</option>';
                list.forEach(p => {
                    provinceSelect.insertAdjacentHTML("beforeend",
                        `<option value="${p}">${p}</option>`);
                });
            } catch (e) {
                console.error("Gagal memuat provinsi:", e);
            }
        }

        // Render grafik untuk provinsi
        async function drawChart(province) {
            if (!province) {
                chart.data.labels = [];
                chart.data.datasets = [];
                chart.update();
                mapeDisplay.classList.add("hidden");
                return;
            }

            try {
                const res = await fetch(`/api/forecast?province=${encodeURIComponent(province)}`);
                const d = await res.json();

                if (d.error) return alert("Error: " + d.error);

                const labels = [...d.test_index, ...d.pred_index].map(formatPeriod);

                const actual = [
                    ...d.test_values,
                    ...Array(d.pred_values.length).fill(null)
                ];

                const prediction = [
                    ...Array(d.test_values.length).fill(null),
                    ...d.pred_values
                ];

                chart.data.labels = labels;
                chart.data.datasets = [{
                        label: "Aktual (Testing)",
                        data: actual,
                        borderColor: "#1d4ed8",
                        backgroundColor: "rgba(59,130,246,0.15)",
                        pointRadius: 3,
                        tension: 0.2
                    },
                    {
                        label: "Prediksi",
                        data: prediction,
                        borderColor: "#ef4444",
                        backgroundColor: "rgba(239,68,68,0.06)",
                        borderDash: [6, 4],
                        pointRadius: 3,
                        tension: 0.2
                    }
                ];
                chart.update();

                // Tampilkan MAPE
                if (d.mape !== undefined) {
                    const mape = parseFloat(d.mape).toFixed(2);
                    mapeDisplay.textContent = `MAPE: ${mape}% — Akurasi: ${(100 - mape).toFixed(2)}%`;
                    mapeDisplay.classList.remove("hidden");
                }

            } catch (e) {
                console.error("Gagal memuat forecast:", e);
                alert("Terjadi masalah saat mengambil data grafik.");
            }
        }

        // Event: ganti provinsi = update grafik
        provinceSelect.addEventListener("change", () => {
            drawChart(provinceSelect.value);
        });

        // Load awal
        await loadProvinces();
    });
</script>
