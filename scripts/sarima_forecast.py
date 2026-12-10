#!/usr/bin/env python3
"""
CaneTrack SARIMA Time-Series Forecasting Script.

Reads JSON from stdin:
{
  "series": [{"period": "2023-01", "value": 120.5}, ...],
  "frequency": "monthly" | "quarterly",
  "horizon": 6,
  "metric": "harvest_mt" | "expenses_php"
}

Writes JSON result to stdout with:
- model_used, is_fallback, notice
- historical_series (regularized)
- forecast_series ([{period, forecast, lower, upper}])
- metrics ({mae, rmse, mape, aic, test_periods, accuracy_rating})
"""

import json
import math
import sys
import warnings
from typing import Any, Dict, List, Optional, Tuple

import numpy as np
import pandas as pd
from statsmodels.tsa.statespace.sarimax import SARIMAX

warnings.filterwarnings("ignore")


def parse_period_to_timestamp(period_str: str, frequency: str) -> pd.Timestamp:
    s = str(period_str).strip()
    if frequency == "quarterly":
        # Supports "2023-Q1", "2023Q1"
        p = pd.Period(s.replace("-", ""), freq="Q")
        return p.to_timestamp(how="start")
    # Monthly: "2023-01" or "2023-01-15"
    if len(s) == 7:
        return pd.Timestamp(f"{s}-01")
    return pd.Timestamp(s).to_period("M").to_timestamp(how="start")


def format_timestamp(ts: pd.Timestamp, frequency: str) -> str:
    if frequency == "quarterly":
        p = ts.to_period("Q")
        return f"{p.year}-Q{p.quarter}"
    return ts.strftime("%Y-%m")


def regularize_series(raw_series: List[Dict[str, Any]], frequency: str) -> pd.Series:
    agg: Dict[pd.Timestamp, float] = {}
    for row in raw_series:
        ts = parse_period_to_timestamp(row["period"], frequency)
        val = float(row["value"])
        agg[ts] = agg.get(ts, 0.0) + val

    if not agg:
        return pd.Series(dtype=float)

    idx_min = min(agg.keys())
    idx_max = max(agg.keys())
    freq_code = "QS" if frequency == "quarterly" else "MS"
    full_index = pd.date_range(start=idx_min, end=idx_max, freq=freq_code)

    values = [round(agg.get(dt, 0.0), 3) for dt in full_index]
    return pd.Series(values, index=full_index, dtype=float)


def rate_mape(mape: Optional[float]) -> str:
    if mape is None:
        return "Not Available"
    if mape < 10.0:
        return "High Accuracy"
    if mape < 20.0:
        return "Good Accuracy"
    if mape < 50.0:
        return "Reasonable Accuracy"
    return "Low Accuracy (High Volatility)"


def compute_metrics(actual: np.ndarray, predicted: np.ndarray, aic: Optional[float]) -> Dict[str, Any]:
    errors = actual - predicted
    mae = float(np.mean(np.abs(errors)))
    rmse = float(np.sqrt(np.mean(errors ** 2)))

    total_actual = float(np.sum(np.abs(actual)))
    wape = float((np.sum(np.abs(errors)) / total_actual) * 100.0) if total_actual > 1e-9 else None

    mean_actual = float(np.mean(np.abs(actual))) if len(actual) > 0 else 0.0
    # Standard MAPE becomes unstable when off-season periods are 0 or tiny relative to peak months.
    # Use WAPE (Weighted Absolute Percentage Error) as the effective percentage error in those cases.
    has_near_zero = bool(np.any(np.abs(actual) < max(1e-6, mean_actual * 0.15)))

    non_zero_mask = np.abs(actual) > 1e-9
    if np.any(non_zero_mask) and not has_near_zero:
        raw_mape = float(np.mean(np.abs(errors[non_zero_mask] / actual[non_zero_mask])) * 100.0)
        effective_pct_error = raw_mape
        pct_metric_label = "MAPE"
    else:
        effective_pct_error = wape
        pct_metric_label = "WAPE"

    return {
        "mae": round(mae, 2),
        "rmse": round(rmse, 2),
        "mape": round(effective_pct_error, 2) if effective_pct_error is not None else None,
        "wape": round(wape, 2) if wape is not None else None,
        "pct_metric_label": pct_metric_label,
        "aic": round(float(aic), 2) if aic is not None and math.isfinite(aic) else None,
        "test_periods": int(len(actual)),
        "accuracy_rating": rate_mape(effective_pct_error),
    }


def fit_best_sarima(
    series: pd.Series, seasonal_period: int, test_size: int
) -> Tuple[Optional[Any], Tuple[int, int, int], Tuple[int, int, int, int], Optional[Dict[str, Any]]]:
    """
    Evaluate candidate SARIMA orders via out-of-sample backtest RMSE (avoiding the
    pitfall of comparing raw AIC across different differencing orders d and D), then
    refit the winning model on the full series.
    """
    candidates = [
        ((1, 0, 0), (1, 1, 0, seasonal_period)),
        ((0, 0, 1), (1, 1, 0, seasonal_period)),
        ((1, 0, 1), (1, 1, 0, seasonal_period)),
        ((1, 0, 0), (0, 1, 1, seasonal_period)),
        ((1, 1, 0), (1, 0, 0, seasonal_period)),
        ((0, 1, 1), (1, 0, 0, seasonal_period)),
        ((1, 1, 1), (1, 1, 0, seasonal_period)),
        ((0, 1, 1), (0, 1, 1, seasonal_period)),
    ]

    n = len(series)
    use_holdout = test_size >= 2 and (n - test_size) >= seasonal_period + 2
    train_series = series.iloc[:-test_size] if use_holdout else series
    test_actual = series.iloc[-test_size:].to_numpy(dtype=float) if use_holdout else series.to_numpy(dtype=float)

    best_score = float("inf")
    best_order = (1, 0, 0)
    best_seasonal = (1, 1, 0, seasonal_period)
    best_eval_preds: Optional[np.ndarray] = None

    for order, seasonal_order in candidates:
        try:
            eval_model = SARIMAX(
                train_series,
                order=order,
                seasonal_order=seasonal_order,
                enforce_stationarity=False,
                enforce_invertibility=False,
            )
            eval_res = eval_model.fit(disp=False, maxiter=120)
            if not math.isfinite(eval_res.aic):
                continue

            if use_holdout:
                preds = np.maximum(0.0, eval_res.forecast(steps=test_size).to_numpy(dtype=float))
            else:
                preds = np.maximum(0.0, eval_res.fittedvalues.to_numpy(dtype=float))

            if not np.all(np.isfinite(preds)):
                continue

            rmse = float(np.sqrt(np.mean((test_actual - preds) ** 2)))
            if rmse < best_score:
                best_score = rmse
                best_order = order
                best_seasonal = seasonal_order
                best_eval_preds = preds
        except Exception:
            continue

    if best_eval_preds is None:
        return None, best_order, best_seasonal, None

    try:
        full_res = SARIMAX(
            series,
            order=best_order,
            seasonal_order=best_seasonal,
            enforce_stationarity=False,
            enforce_invertibility=False,
        ).fit(disp=False, maxiter=150)
        metrics = compute_metrics(test_actual, best_eval_preds, full_res.aic)
        return full_res, best_order, best_seasonal, metrics
    except Exception:
        return None, best_order, best_seasonal, None


def fit_non_seasonal_arima(series: pd.Series) -> Tuple[Optional[Any], Tuple[int, int, int]]:
    for order in [(1, 1, 1), (1, 0, 0), (0, 1, 1)]:
        try:
            model = SARIMAX(
                series,
                order=order,
                seasonal_order=(0, 0, 0, 0),
                enforce_stationarity=False,
                enforce_invertibility=False,
            )
            res = model.fit(disp=False, maxiter=100)
            if math.isfinite(res.aic):
                return res, order
        except Exception:
            continue
    return None, (1, 0, 0)


def build_future_index(last_ts: pd.Timestamp, horizon: int, frequency: str) -> pd.DatetimeIndex:
    freq_code = "QS" if frequency == "quarterly" else "MS"
    # Generate horizon + 1 starting from last_ts and drop the first (which is last_ts)
    return pd.date_range(start=last_ts, periods=horizon + 1, freq=freq_code)[1:]


def extract_forecast_rows(
    res: Any, future_index: pd.DatetimeIndex, frequency: str
) -> Optional[List[Dict[str, Any]]]:
    try:
        fc_obj = res.get_forecast(steps=len(future_index))
        raw_mean = fc_obj.predicted_mean.to_numpy(dtype=float)
        conf_int = fc_obj.conf_int(alpha=0.05).to_numpy(dtype=float)
    except Exception:
        return None

    if not np.all(np.isfinite(raw_mean)) or not np.all(np.isfinite(conf_int)):
        return None

    mean_fc = np.maximum(0.0, raw_mean)
    forecast_out: List[Dict[str, Any]] = []
    for i, ts in enumerate(future_index):
        point_fc = float(mean_fc[i])
        lower = min(point_fc, max(0.0, float(conf_int[i, 0])))
        upper = max(point_fc, float(conf_int[i, 1]))
        forecast_out.append(
            {
                "period": format_timestamp(ts, frequency),
                "forecast": round(point_fc, 2),
                "lower": round(lower, 2),
                "upper": round(upper, 2),
            }
        )

    return forecast_out


def run_forecast(payload: Dict[str, Any]) -> Dict[str, Any]:
    raw_series = payload.get("series", [])
    frequency = payload.get("frequency", "monthly")
    horizon = max(1, min(24, int(payload.get("horizon", 6))))
    seasonal_period = 4 if frequency == "quarterly" else 12

    series = regularize_series(raw_series, frequency)
    n = len(series)

    if n < 3:
        return {
            "ok": False,
            "error": f"At least 3 historical {frequency} periods are required to generate a forecast (found {n}).",
        }

    historical_out = [
        {"period": format_timestamp(ts, frequency), "value": round(float(val), 2)}
        for ts, val in series.items()
    ]

    future_index = build_future_index(series.index[-1], horizon, frequency)

    # Full Seasonal SARIMA path when we have at least 2 full seasonal cycles
    if n >= seasonal_period * 2:
        test_size = min(6, max(3, n // 5))
        if n - test_size < seasonal_period + 2:
            test_size = max(2, n - (seasonal_period + 2))

        best_res, order, seasonal_order, metrics = fit_best_sarima(series, seasonal_period, test_size)
        if best_res is not None and metrics is not None:
            forecast_out = extract_forecast_rows(best_res, future_index, frequency)
            if forecast_out is not None:
                p, d, q = order
                P, D, Q, s = seasonal_order
                return {
                    "ok": True,
                    "model_used": f"SARIMA({p},{d},{q})({P},{D},{Q},{s})",
                    "is_fallback": False,
                    "notice": None,
                    "historical_count": n,
                    "historical_series": historical_out,
                    "forecast_series": forecast_out,
                    "metrics": metrics,
                }

    # Fallback 1: Non-seasonal ARIMA for moderate history (6 <= n < 2*s) or seasonal convergence failure
    if n >= 6:
        res, order = fit_non_seasonal_arima(series)
        if res is not None:
            forecast_out = extract_forecast_rows(res, future_index, frequency)
            if forecast_out is not None:
                test_size = max(2, min(4, n // 4))
                train_series = series.iloc[:-test_size]
                test_series = series.iloc[-test_size:]
                actual_test = test_series.to_numpy(dtype=float)
                metrics: Optional[Dict[str, Any]] = None
                try:
                    eval_res = SARIMAX(
                        train_series,
                        order=order,
                        seasonal_order=(0, 0, 0, 0),
                        enforce_stationarity=False,
                        enforce_invertibility=False,
                    ).fit(disp=False, maxiter=100)
                    preds = np.maximum(0.0, eval_res.forecast(steps=test_size).to_numpy(dtype=float))
                    if np.all(np.isfinite(preds)):
                        metrics = compute_metrics(actual_test, preds, res.aic)
                except Exception:
                    metrics = None

                if metrics is None:
                    fitted = np.maximum(0.0, res.fittedvalues.iloc[-test_size:].to_numpy(dtype=float))
                    if not np.all(np.isfinite(fitted)):
                        fitted = np.nan_to_num(fitted, nan=0.0, posinf=0.0, neginf=0.0)
                    metrics = compute_metrics(actual_test, fitted, res.aic)

                p, d, q = order
                notice = (
                    "Seasonal SARIMA did not converge cleanly on this series; showing non-seasonal ARIMA estimate."
                    if n >= seasonal_period * 2
                    else (
                        f"Only {n} {frequency} periods available; full seasonal SARIMA (s={seasonal_period}) "
                        f"requires at least {seasonal_period * 2} periods. Showing non-seasonal ARIMA estimate."
                    )
                )
                return {
                    "ok": True,
                    "model_used": f"ARIMA({p},{d},{q}) — Non-Seasonal Fallback",
                    "is_fallback": True,
                    "notice": notice,
                    "historical_count": n,
                    "historical_series": historical_out,
                    "forecast_series": forecast_out,
                    "metrics": metrics,
                }

    # Fallback 2: Weighted Moving Average for very short history (3 <= n < 6) or ARIMA convergence failure
    vals = series.to_numpy(dtype=float)
    weights = np.arange(1, n + 1, dtype=float)
    wma = float(np.sum(vals * weights) / np.sum(weights))
    std_dev = float(np.std(vals)) if n > 1 else wma * 0.15
    margin = max(std_dev * 1.25, wma * 0.15)

    forecast_out = [
        {
            "period": format_timestamp(ts, frequency),
            "forecast": round(max(0.0, wma), 2),
            "lower": round(max(0.0, wma - margin), 2),
            "upper": round(max(0.0, wma + margin), 2),
        }
        for ts in future_index
    ]

    naive_preds = np.full_like(vals, wma)
    metrics = compute_metrics(vals, naive_preds, None)

    wma_notice = (
        "SARIMA/ARIMA did not converge cleanly on this series; showing baseline moving-average estimate."
        if n >= seasonal_period * 2
        else (
            f"Only {n} {frequency} periods available; full seasonal SARIMA (s={seasonal_period}) "
            f"requires at least {seasonal_period * 2} periods. Showing baseline moving-average estimate."
        )
    )

    return {
        "ok": True,
        "model_used": "Weighted Moving Average (Limited History)",
        "is_fallback": True,
        "notice": wma_notice,
        "historical_count": n,
        "historical_series": historical_out,
        "forecast_series": forecast_out,
        "metrics": metrics,
    }


def main() -> None:
    try:
        raw_input = sys.stdin.read()
        if not raw_input.strip():
            print(json.dumps({"ok": False, "error": "Empty input payload."}))
            sys.exit(1)
        payload = json.loads(raw_input)
        result = run_forecast(payload)
        print(json.dumps(result, allow_nan=False))
    except Exception as exc:
        print(json.dumps({"ok": False, "error": str(exc)}))
        sys.exit(1)


if __name__ == "__main__":
    main()

