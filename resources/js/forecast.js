document.addEventListener("DOMContentLoaded", async () => {
    const provinceSelect = document.getElementById("provinceSelect");
    const dataType = document.getElementById("dataType");
    const opacityRange = document.getElementById("opacityRange");
    const btnMap = document.getElementById("btnMap");
    const btnChart = document.getElementById("btnChart");
    const legendContainer = document.getElementById("legendContainer");
    const mapeDisplay = document.getElementById("mapeDisplay");

    // Elemen wrapper untuk toggle
    const mapContainer = document.getElementById("mapContainer");
    const chartContainer = document.getElementById("chartContainer");

    // Chart.js setup
    const ctx = document.getElementById("forecastChart").getContext("2d");
    let chart = new Chart(ctx, {
        type: "line",
        data: { labels: [], datasets: [] },
        options: {
            responsive: true,
            plugins: { legend: { position: "top" } },
            scales: {
                x: { title: { display: true, text: "Periode" } },
                y: { title: { display: true, text: "Jumlah Kunjungan" } },
            },
        },
    });

    // Leaflet map init
    const map = L.map("map").setView([-2.5, 118], 5);
    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        maxZoom: 18,
    }).addTo(map);
    let geojsonLayer = null;

    let selectedMode = "map"; // default mode
    function toggleView(mode) {
        if (mode === "map") {
            mapContainer.style.display = "block";
            legendContainer.parentElement.style.display = "block";
            chartContainer.style.display = "none";
            mapeDisplay.classList.add("hidden");
            btnMap.classList.add("bg-blue-600", "text-white");
            btnMap.classList.remove(
                "border",
                "border-blue-600",
                "text-blue-600"
            );
            btnChart.classList.remove("bg-blue-600", "text-white");
            btnChart.classList.add(
                "border",
                "border-blue-600",
                "text-blue-600"
            );
        } else {
            mapContainer.style.display = "none";
            legendContainer.parentElement.style.display = "none";
            chartContainer.style.display = "block";
            btnChart.classList.add("bg-blue-600", "text-white");
            btnChart.classList.remove(
                "border",
                "border-blue-600",
                "text-blue-600"
            );
            btnMap.classList.remove("bg-blue-600", "text-white");
            btnMap.classList.add("border", "border-blue-600", "text-blue-600");
        }
    }

    function formatPeriodLabel(isoDate) {
        const d = new Date(isoDate);
        return d.toLocaleString("id-ID", { month: "short", year: "numeric" });
    }

    async function loadProvinces() {
        try {
            const r = await fetch("/api/provinces");
            const list = await r.json();
            provinceSelect.innerHTML =
                '<option value="">-- Semua Provinsi --</option>';
            list.forEach((p) => {
                const opt = document.createElement("option");
                opt.value = p;
                opt.textContent = p;
                provinceSelect.appendChild(opt);
            });
        } catch (err) {
            console.error("Gagal memuat provinsi", err);
        }
    }

    provinceSelect.addEventListener("change", () => {
        const selected = provinceSelect.value?.toUpperCase().trim();
        if (!selected) {
            Object.values(provinceLayers).forEach((l) =>
                geojsonLayer.resetStyle(l)
            );
            return;
        }
        highlightProvince(selected);
        // map.fitBounds(provinceLayers[selected].getBounds());
    });

    provinceSelect.addEventListener("mouseover", () => {
        provinceSelect.addEventListener("mousemove", (e) => {
            const hovered = e.target.value?.toUpperCase().trim();
            if (provinceLayers[hovered]) highlightProvince(hovered);
        });
    });

    function highlightProvince(name) {
        // Redupkan semua provinsi lain
        Object.entries(provinceLayers).forEach(([prov, layer]) => {
            geojsonLayer.resetStyle(layer);

            if (prov !== name) {
                layer.setStyle({
                    fillOpacity: 0.1,
                    opacity: 0.2,
                    weight: 0.5
                });
            }
        });

        // Sorot provinsi yang dipilih
        const selectedLayer = provinceLayers[name];
        if (selectedLayer) {
            selectedLayer.setStyle({
                weight: 4,
                color: "#000",
                fillOpacity: 1,
                opacity: 1
            });

            selectedLayer.bringToFront();

            // ✅ Pusatkan peta ke provinsi & buka popup data
            // map.fitBounds(selectedLayer.getBounds());
            selectedLayer.openPopup();
        }
    }

    function computeBreaks(values) {
        if (!values || !values.length) return [];
        const arr = values.slice().sort((a, b) => a - b);
        const n = arr.length;
        const breaks = [];
        for (let i = 1; i <= 5; i++) {
            const idx = Math.floor((i * n) / 5) - 1;
            breaks.push(arr[Math.max(0, Math.min(n - 1, idx))]);
        }
        return breaks;
    }

    function getColorForValue(v, breaks) {
        if (v === null || v === undefined) return "#f0f0f0";
        if (v <= breaks[0]) return "#e0f2ff";
        if (v <= breaks[1]) return "#a8d1ff";
        if (v <= breaks[2]) return "#5bb0ff";
        if (v <= breaks[3]) return "#2176ff";
        return "#08306b";
    }

    function buildLegend(breaks) {
        legendContainer.innerHTML = "";
        if (!breaks.length) {
            legendContainer.textContent = "Data tidak tersedia";
            return;
        }
        for (let i = 0; i < 5; i++) {
            const box = document.createElement("div");
            box.className = "flex items-center mr-3";

            const color = document.createElement("span");
            color.className =
                "inline-block w-6 h-6 rounded border border-gray-300";
            color.style.background = getColorForValue(
                breaks[i] || breaks[breaks.length - 1],
                breaks
            );

            const label = document.createElement("span");
            label.className = "ml-2 text-sm text-gray-700";

            const min = i === 0 ? 0 : breaks[i - 1] + 1;
            const max = breaks[i];
            label.textContent = `${Number(min).toLocaleString(
                "id-ID"
            )} - ${Number(max).toLocaleString("id-ID")}`;
            box.appendChild(color);
            box.appendChild(label);
            legendContainer.appendChild(box);
        }
    }

    let provinceLayers = {};
    async function drawChoropleth(mode = "pred_next", opacity = 0.8) {
        try {
            const r = await fetch("/api/choropleth");
            const dat = await r.json();
            const values = Object.values(dat)
                .map((o) =>
                    mode === "pred_next" ? o.pred_next : o.actual_last
                )
                .filter((v) => v !== undefined && v !== null);
            const breaks = computeBreaks(values);

            const gj = await fetch("/38_Provinsi_Indonesia_Provinsi.json").then(
                (res) => res.json()
            );

            function style(feature) {
                const name = feature.properties.PROVINSI.toUpperCase().trim();
                const info = dat[name];
                const val = info
                    ? mode === "pred_next"
                        ? info.pred_next
                        : info.actual_last
                    : null;
                return {
                    fillColor: getColorForValue(val, breaks),
                    weight: 1,
                    opacity: 1,
                    color: "#444",
                    fillOpacity: opacity,
                };
            }

            function onEachFeature(feature, layer) {
                const name = feature.properties.PROVINSI.toUpperCase().trim();
                provinceLayers[name] = layer;
                const info = dat[name];
                const val = info
                    ? mode === "pred_next"
                        ? info.pred_next
                        : info.actual_last
                    : null;
                layer.bindPopup(
                    `<strong>${name}</strong><br>${
                        val !== null
                            ? "Kunjungan: " +
                              Number(val).toLocaleString("id-ID")
                            : "Data tidak tersedia"
                    }`
                );
            }

            if (geojsonLayer) map.removeLayer(geojsonLayer);
            geojsonLayer = L.geoJson(gj, { style, onEachFeature }).addTo(map);
            map.fitBounds(geojsonLayer.getBounds());

            buildLegend(breaks);
        } catch (err) {
            console.error("error detail : ", err);
            // console.error('Gagal menggambar choropleth', err);
            alert(
                "Gagal memuat data peta. Pastikan file geojson ada di public/ dan backend berjalan."
            );
        }
    }

    async function drawChartForProvince(prov) {
        if (!prov) {
            chart.data.labels = [];
            chart.data.datasets = [];
            chart.update();
            mapeDisplay.classList.add("hidden");
            return;
        }
        try {
            const r = await fetch(
                `/api/forecast?province=${encodeURIComponent(prov)}`
            );
            const d = await r.json();
            if (d.error) {
                alert("Error forecasting: " + d.error);
                return;
            }

            const labels = d.test_index.concat(d.pred_index);
            const labelsFormatted = labels.map((l) => formatPeriodLabel(l));
            const actualSeries = d.test_values
                .slice()
                .concat(new Array(d.pred_values.length).fill(null));
            const predSeries = new Array(d.test_values.length)
                .fill(null)
                .concat(d.pred_values);

            chart.data.labels = labelsFormatted;
            chart.data.datasets = [
                {
                    label: "Aktual (data testing)",
                    data: actualSeries,
                    borderColor: "#1d4ed8",
                    backgroundColor: "rgba(59,130,246,0.15)",
                    tension: 0.2,
                    pointRadius: 3,
                },
                {
                    label: "Prediksi",
                    data: predSeries,
                    borderColor: "#ef4444",
                    backgroundColor: "rgba(239,68,68,0.06)",
                    tension: 0.2,
                    borderDash: [6, 4],
                    pointRadius: 3,
                },
            ];
            chart.update();

            if (d.mape !== undefined) {
                const mape = parseFloat(d.mape).toFixed(2);
                mapeDisplay.textContent = `MAPE: ${mape} % — Akurasi: ${(
                    100 - parseFloat(mape)
                ).toFixed(2)} %`;
                mapeDisplay.classList.remove("hidden");
            }
        } catch (err) {
            console.error("Gagal membuat chart", err);
            alert("Terjadi error saat memuat data peramalan.");
        }
    }

    btnMap.addEventListener("click", async () => {
        const prov = provinceSelect?.value || "";
        const dtype = dataType?.value || "pred_next";
        const opacity = parseInt(opacityRange?.value || 80, 10) / 100;

        toggleView("map");

        const mode =
            dtype === "pred_next"
                ? "pred_next"
                : dtype === "actual_last"
                ? "actual_last"
                : "pred_next";
        await drawChoropleth(mode, opacity);
    });

    btnChart.addEventListener("click", async () => {
        const prov = provinceSelect?.value || "";
        toggleView("chart");
        await drawChartForProvince(prov);
    });

    // initial
    toggleView(selectedMode);
    loadProvinces();
    drawChoropleth("pred_next", 0.8);
});
