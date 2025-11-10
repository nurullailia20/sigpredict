from flask import Flask, jsonify, request
from flask_cors import CORS
import pandas as pd, numpy as np, os
from statsmodels.tsa.holtwinters import ExponentialSmoothing
from sklearn.metrics import mean_absolute_percentage_error

app = Flask(__name__)
CORS(app)

DATA_CSV = os.path.join(os.path.dirname(__file__), "data kunjungan 2020-2022.csv")


def load_data():
    df = pd.read_csv(DATA_CSV, sep=";", encoding="utf-8")
    df.columns = [c.strip() for c in df.columns]
    colmap = {}
    for c in df.columns:
        lc = c.lower()
        if "prov" in lc:
            colmap[c] = "province"
        elif "tahun" in lc or "year" in lc:
            colmap[c] = "year"
        elif "bulan" in lc or "month" in lc:
            colmap[c] = "month"
        elif "kunjung" in lc or "pengunjung" in lc:
            colmap[c] = "visitors"
    df = df.rename(columns=colmap)
    df["date"] = pd.to_datetime(df[["year", "month"]].assign(day=1))
    df["visitors"] = pd.to_numeric(df["visitors"], errors="coerce")
    df = df.dropna(subset=["visitors", "province", "date"])
    df = df.sort_values(["province", "date"]).reset_index(drop=True)
    return df


DATA_DF = load_data()


@app.route("/api/provinces")
def provinces():
    provs = sorted(DATA_DF["province"].unique().tolist())
    return jsonify(provs)


@app.route("/api/forecast")
def forecast():
    prov = request.args.get("province")
    periods = int(request.args.get("periods", 12))
    if not prov:
        return jsonify({"error": "province required"}), 400
    series = (
        DATA_DF[DATA_DF["province"] == prov]
        .set_index("date")["visitors"]
        .asfreq("MS")
        .fillna(method="ffill")
    )
    if series.dropna().shape[0] < 24:
        return jsonify({"error": "insufficient data (need at least 24 months)"}), 400
    train = series.iloc[:-periods]
    test = series.iloc[-periods:]
    best = None
    for s in ["add", "mul"]:
        try:
            m = ExponentialSmoothing(
                train,
                trend="add",
                seasonal=s,
                seasonal_periods=12,
                initialization_method="estimated",
            )
            fit = m.fit(optimized=True)
            pred = fit.forecast(steps=periods)
            mape = mean_absolute_percentage_error(test, pred) * 100
            if best is None or mape < best["mape"]:
                best = {"seasonal": s, "pred": pred, "mape": mape, "test": test}
        except Exception:
            pass
    if best is None:
        return jsonify({"error": "model failed to fit"}), 500
    resp = {
        "province": prov,
        "mape": float(best["mape"]),
        "seasonal": best["seasonal"],
        "pred_index": [d.strftime("%Y-%m-%d") for d in best["pred"].index],
        "pred_values": [float(x) for x in best["pred"].values],
        "test_values": [float(x) for x in best["test"].values],
        "test_index": [d.strftime("%Y-%m-%d") for d in best["test"].index],
    }
    return jsonify(resp)


@app.route("/api/choropleth")
def choropleth():
    name_map = {
        "DI YOGYAKARTA": "DAERAH ISTIMEWA YOGYAKARTA",
        "KEP. BANGKA BELITUNG": "KEPULAUAN BANGKA BELITUNG",
        "KEP. RIAU" : "KEPULAUAN RIAU",
    }
    out = {}
    provs = sorted(DATA_DF["province"].unique())
    for prov in provs:
        series = (
            DATA_DF[DATA_DF["province"] == prov]
            .set_index("date")["visitors"]
            .asfreq("MS")
            .fillna(method="ffill")
        )
        if series.dropna().shape[0] < 24:
            out[prov.upper()] = {"actual_last": 0, "pred_next": 0}
            continue
        train = series.iloc[:-12]
        test = series.iloc[-12:]
        try:
            seasonal_type = "mul" if (train > 0).all() else "add"
            m = ExponentialSmoothing(
                train,
                trend="add",
                seasonal=seasonal_type,
                seasonal_periods=12,
                initialization_method="estimated",
            )

            fit = m.fit(optimized=True)
            pred = fit.forecast(steps=12)
            new_name = name_map.get(prov, prov).upper().strip()
            out[new_name] = {
                "actual_last": float(test.values[-1]),
                "pred_next": float(pred.values[-1]),
            }
        except Exception as e:
            print(" {prov}: model gagal ({e})")
            new_name = name_map.get(prov, prov).upper().strip()
            out[new_name] = {"actual_last": 0, "pred_next": 0}
            continue
    return jsonify(out)


if __name__ == "__main__":
    app.run(host="0.0.0.0", port=5000, debug=True)
