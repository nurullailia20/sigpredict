<div class="container mx-auto p-4">

    <h2 class="text-xl font-bold mb-4">Grafik Kunjungan per Provinsi</h2>

    <form method="GET" action="{{ route('grafik.kunjungan') }}">
        <select name="provinsi" onchange="this.form.submit()" class="border p-2 rounded">
            @foreach ($provinsiList as $prov)
                <option value="{{ $prov }}" {{ $prov == $selectedProvince ? 'selected' : '' }}>
                    {{ $prov }}
                </option>
            @endforeach
        </select>
    </form>

    <a href="{{ route('grafik.prediksi') }}">prediksi</a>
    <a href="{{ route('grafik.perbandingan.prediksi') }}">perbandingan</a>

    <canvas id="chart" height="120"></canvas>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    const labels = {!! json_encode(array_keys($chartData)) !!}; // tahun-bulan
    const data = {!! json_encode(array_values($chartData)) !!};

    new Chart(document.getElementById('chart'), {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: "Jumlah Kunjungan ({{ $selectedProvince }})",
                data: data,
                borderWidth: 2,
                tension: 0.3
            }]
        }
    });
</script>
