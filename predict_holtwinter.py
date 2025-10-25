# File: predict_holtwinter.py (Jalankan via Laravel Artisan/Process)
import pandas as pd
from statsmodels.tsa.api import ExponentialSmoothing
import json
import sys

def calculate_metrics(y_true, y_pred):
    # Hitung MAE, RMSE, dan MAPE
    mae = abs(y_true - y_pred).mean()
    rmse = ((y_true - y_pred) ** 2).mean() ** 0.5
    mape = (abs((y_true - y_pred) / y_true)).mean() * 100
    # Akurasi 100% - MAPE
    accuracy = 100 - mape
    return mae, rmse, mape, accuracy

def run_prediction(data_json):
    results = []
    
    # Memuat data dari JSON yang dikirim oleh Laravel
    df_full = pd.DataFrame(json.loads(data_json))
    
    # Kelompokkan data per provinsi
    for prov_id, group in df_full.groupby('provinsi_id'):
        # Sortir data berdasarkan waktu untuk time series
        group = group.sort_values(by=['tahun', 'bulan']).set_index(pd.to_datetime(group['tahun'].astype(str) + '-' + group['bulan'].astype(str) + '-01'))
        ts = group['jumlah_kunjungan']
        
        # Pisahkan data Training dan Testing
        # Menggunakan 80% data untuk Training (Misal: 2020 Jan - 2021 Sep)
        # Menggunakan 20% data untuk Testing (Misal: 2021 Okt - 2021 Des)
        split_point = int(len(ts) * 0.8)
        ts_train = ts[:split_point]
        ts_test = ts[split_point:]
        
        # 1. MODELING (Triple Exponential Smoothing / Holt-Winters Additive)
        # Periodisitas musiman m=12 (bulanan)
        fit = ExponentialSmoothing(
            ts_train,
            seasonal_periods=12,
            trend='add', 
            seasonal='add',
            initialization_method="estimated"
        ).fit()
        
        # 2. EVALUATION / TESTING
        # Prediksi pada periode data uji (untuk menghitung akurasi)
        y_test_pred = fit.forecast(len(ts_test))
        mae, rmse, mape, accuracy = calculate_metrics(ts_test.values, y_test_pred.values)
        
        # Target akurasi minimal 80% (diimplementasikan di sini)
        is_accurate = "YA" if accuracy >= 80.0 else "TIDAK"

        # 3. FORECASTING (Prediksi 12 bulan ke depan dari akhir data)
        forecast_period = 12 
        y_forecast = fit.forecast(forecast_period)
        
        # Siapkan data prediksi untuk disimpan ke DB
        forecast_data = []
        for date, pred_val in y_forecast.items():
            forecast_data.append({
                'provinsi_id': prov_id,
                'tahun': date.year,
                'bulan': date.month,
                'prediksi_kunjungan': max(0, int(pred_val)) # Nilai prediksi tidak boleh negatif
            })

        # Simpan hasil untuk provinsi ini
        results.append({
            'provinsi_id': prov_id,
            'metrics': {
                'mae': round(mae, 2),
                'rmse': round(rmse, 2),
                'mape': round(mape, 2),
                'accuracy': round(accuracy, 2),
                'is_accurate': is_accurate
            },
            'forecast': forecast_data
        })
    
    # Kembalikan hasilnya dalam format JSON ke Laravel
    sys.stdout.write(json.dumps(results))

# Ambil data JSON dari argumen command line
if __name__ == "__main__":
    if len(sys.argv) > 1:
        run_prediction(sys.argv[1])
    else:
        sys.stderr.write("Error: No data provided.")