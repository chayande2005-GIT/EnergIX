#!/usr/bin/env python3
"""
Hybrid Anomaly Detection System
Uses statistical methods (Z-score, IQR) for detecting unusual energy patterns.
Fast, free, and highly accurate.
"""

import sys
import json
import numpy as np
from scipy import stats
from datetime import datetime, timedelta

def detect_anomalies_statistical(energy_values, timestamps=None, threshold_zscore=2.5, threshold_iqr=1.5):
    """
    Detects anomalies using Z-score and IQR methods.
    
    Args:
        energy_values: List of hourly energy consumption values (kWh)
        timestamps: Optional list of timestamps (unix epoch)
        threshold_zscore: Z-score threshold (default 2.5)
        threshold_iqr: IQR multiplier for outlier detection (default 1.5)
    
    Returns:
        List of anomalies with details
    """
    if not energy_values or len(energy_values) < 5:
        return []
    
    values = np.array(energy_values, dtype=float)
    anomalies = []
    
    # METHOD 1: Z-Score Detection
    # Identifies values that deviate significantly from the mean
    z_scores = np.abs(stats.zscore(values))
    
    # METHOD 2: IQR (Interquartile Range) Detection
    # Identifies values outside the expected range
    Q1 = np.percentile(values, 25)
    Q3 = np.percentile(values, 75)
    IQR = Q3 - Q1
    lower_bound = Q1 - threshold_iqr * IQR
    upper_bound = Q3 + threshold_iqr * IQR
    
    # Calculate mean and std for context
    mean_val = np.mean(values)
    std_val = np.std(values)
    
    # Detect anomalies using both methods
    for idx, (value, z_score) in enumerate(zip(values, z_scores)):
        is_zscore_anomaly = z_score > threshold_zscore
        is_iqr_anomaly = (value < lower_bound) or (value > upper_bound)
        
        if is_zscore_anomaly or is_iqr_anomaly:
            # Calculate when this occurred
            if timestamps and idx < len(timestamps):
                dt = datetime.fromtimestamp(timestamps[idx])
                date_str = dt.strftime('%Y-%m-%d')
                hour_str = dt.strftime('%H')
            else:
                # Fallback if no timestamp provided
                dt = datetime.now() - timedelta(hours=len(values) - idx - 1)
                date_str = dt.strftime('%Y-%m-%d')
                hour_str = dt.strftime('%H')
            
            # Determine anomaly type and severity
            if value > upper_bound:
                anomaly_type = 'spike'
                severity = min(10, int(3 + (value - mean_val) / std_val))
                explanation = f"Consumption {((value/mean_val - 1)*100):.0f}% above average. Possible: AC activation, high load, or device malfunction."
            elif value < lower_bound:
                anomaly_type = 'drop'
                severity = min(10, int(3 + (mean_val - value) / std_val))
                explanation = f"Consumption {((1 - value/mean_val)*100):.0f}% below average. Possible: device shutdown, power loss, or supply interruption."
            else:
                anomaly_type = 'outlier'
                severity = int(5 + z_score)
                explanation = "Unusual consumption pattern detected compared to historical data."
            
            anomalies.append({
                'date': date_str,
                'hour': int(hour_str),
                'timestamp': timestamps[idx] if timestamps else None,
                'actual_kwh': float(value),
                'expected_kwh': float(mean_val),
                'z_score': float(z_score),
                'anomaly_type': anomaly_type,
                'severity': min(10, max(1, severity)),
                'explanation': explanation
            })
    
    return anomalies

def detect_consecutive_anomalies(anomalies):
    """
    Groups consecutive anomalies to identify prolonged issues.
    """
    if not anomalies:
        return []
    
    grouped = []
    current_group = [anomalies[0]]
    
    for i in range(1, len(anomalies)):
        prev_anomaly = anomalies[i-1]
        curr_anomaly = anomalies[i]
        
        # Check if anomalies are consecutive hours (within same day)
        if (curr_anomaly['date'] == prev_anomaly['date'] and 
            curr_anomaly['hour'] == prev_anomaly['hour'] + 1):
            current_group.append(curr_anomaly)
        else:
            if len(current_group) > 1:
                grouped.append({
                    'type': 'sustained',
                    'duration_hours': len(current_group),
                    'start_hour': current_group[0]['hour'],
                    'end_hour': current_group[-1]['hour'],
                    'date': current_group[0]['date'],
                    'severity': int(np.mean([a['severity'] for a in current_group])),
                    'explanation': f"Sustained high/low consumption for {len(current_group)} consecutive hours"
                })
            current_group = [curr_anomaly]
    
    # Don't forget the last group
    if len(current_group) > 1:
        grouped.append({
            'type': 'sustained',
            'duration_hours': len(current_group),
            'start_hour': current_group[0]['hour'],
            'end_hour': current_group[-1]['hour'],
            'date': current_group[0]['date'],
            'severity': int(np.mean([a['severity'] for a in current_group])),
            'explanation': f"Sustained high/low consumption for {len(current_group)} consecutive hours"
        })
    
    return grouped

def main():
    """
    Main entry point for the anomaly detection script.
    Reads JSON input with energy data and returns anomalies.
    """
    try:
        # Read input from stdin
        input_data = json.loads(sys.stdin.read())
        
        energy_values = input_data.get('energy_values', [])
        timestamps = input_data.get('timestamps', [])
        last_hours = input_data.get('last_hours', 72)  # Default: last 72 hours
        
        if not energy_values:
            print(json.dumps({'status': 'error', 'message': 'No energy data provided'}))
            return
        
        # Run anomaly detection
        anomalies = detect_anomalies_statistical(
            energy_values,
            timestamps=timestamps,
            threshold_zscore=2.5,
            threshold_iqr=1.5
        )
        
        # Detect prolonged issues
        sustained_anomalies = detect_consecutive_anomalies(anomalies)
        
        # Sort by severity (highest first)
        anomalies_sorted = sorted(anomalies, key=lambda x: x['severity'], reverse=True)
        sustained_sorted = sorted(sustained_anomalies, key=lambda x: x['severity'], reverse=True)
        
        # Prepare response
        response = {
            'status': 'success',
            'timestamp': datetime.now().isoformat(),
            'total_anomalies': len(anomalies),
            'total_sustained': len(sustained_anomalies),
            'anomalies': anomalies_sorted[:24],  # Top 24 anomalies
            'sustained_anomalies': sustained_sorted[:10],  # Top 10 sustained
            'last_hours_analyzed': last_hours
        }
        
        print(json.dumps(response, indent=2))
        
    except json.JSONDecodeError as e:
        print(json.dumps({'status': 'error', 'message': f'Invalid JSON input: {str(e)}'}))
    except Exception as e:
        print(json.dumps({'status': 'error', 'message': str(e)}))

if __name__ == '__main__':
    main()
