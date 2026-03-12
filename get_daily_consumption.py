#!/usr/bin/env python3
"""
Extract hourly energy consumption from NDJSON file for a specific date
Reads file from bottom to top, finds the first occurrence of target date,
then extracts energy values for each hour slot
"""
import json
import sys
import os
from datetime import datetime

def get_hourly_consumption(ndjson_file_path, target_date=None):
    """
    Read NDJSON file from bottom to top and extract hourly energy consumption for a specific date
    
    Args:
        ndjson_file_path: Path to the NDJSON file
        target_date: Date string in YYYY-MM-DD format (default: today)
    
    Returns:
        Dictionary with hour ranges as keys (e.g., "00.00 - 01.00") and energy values
        Energy values are the last reading that falls within that hour
        If no data for an hour, returns None (for "not connected")
    """
    if target_date is None:
        target_date = datetime.now().strftime('%Y-%m-%d')
    
    if not os.path.exists(ndjson_file_path):
        return {}
    
    # Read file and store all lines
    all_lines = []
    try:
        with open(ndjson_file_path, 'r', encoding='utf-8') as f:
            for line in f:
                line = line.strip()
                if line:
                    all_lines.append(line)
    except Exception as e:
        print(f"Error reading file: {e}", file=sys.stderr)
        return {}
    
    if not all_lines:
        return {}
    
    # Step 1: Read from bottom to top to find first occurrence of target date
    target_date_lines = []
    target_date_found = False
    
    for i in range(len(all_lines) - 1, -1, -1):  # Bottom to top
        try:
            record = json.loads(all_lines[i])
            timestamp = record.get('timestamp')
            
            if timestamp is not None:
                dt = datetime.fromtimestamp(int(timestamp))
                record_date = dt.strftime('%Y-%m-%d')
                
                # Skip invalid/corrupted timestamps (e.g., epoch dates from 1970)
                if record_date.startswith('197') or record_date.startswith('196'):
                    continue
                
                if record_date == target_date:
                    target_date_found = True
                    target_date_lines.append((i, record, dt))
                elif target_date_found:
                    # We've gone past the target date (found a valid different date)
                    break
        except (json.JSONDecodeError, ValueError, TypeError, KeyError):
            continue
    
    if not target_date_lines:
        # No data found for target date
        result = {}
        today = datetime.now().strftime('%Y-%m-%d')
        current_hour = datetime.now().hour
        max_hour = current_hour if target_date == today else 24
        
        for hour in range(max_hour):
            hour_label = f"{hour:02d}.00 - {(hour+1):02d}.00"
            result[hour_label] = None
        return result
    
    # Step 2: Sort the collected lines by timestamp (ascending)
    # This gives us lines in chronological order for the target date
    target_date_lines_sorted = sorted(target_date_lines, key=lambda x: x[2])
    
    # Step 3: Extract energy values for each hour
    # For each hour slot (e.g., 00:00-01:00), find the LAST reading that falls within that hour
    
    today = datetime.now().strftime('%Y-%m-%d')
    current_hour = datetime.now().hour
    max_hour = current_hour if target_date == today else 24
    
    result = {}
    
    for hour in range(max_hour):
        # Hour slot: HH:00 to (HH+1):00
        # We need to find the LAST reading where the hour is HH
        # (i.e., the reading closest to but before (HH+1):00)
        
        hour_start = hour
        hour_end = (hour + 1) % 24
        
        # Search through sorted lines from bottom to top (reverse order)
        energy_value = None
        
        for idx, record, dt in reversed(target_date_lines_sorted):
            record_hour = dt.hour
            
            # Check if this record falls within the hour slot
            # Records with hour=HH fall within the slot (HH:00 to HH:59:59)
            if record_hour == hour_start:
                energy_value = record.get('energy', None)
                if energy_value is not None:
                    try:
                        energy_value = float(energy_value)
                    except (ValueError, TypeError):
                        energy_value = None
                break
        
        hour_label = f"{hour:02d}.00 - {(hour+1):02d}.00"
        result[hour_label] = energy_value
    
    return result

def main():
    if len(sys.argv) < 2:
        print(json.dumps({}))
        sys.exit(1)
    
    ndjson_file = sys.argv[1]
    
    # Get optional date parameter (default to today)
    target_date = None
    if len(sys.argv) > 2:
        target_date = sys.argv[2]
    
    data = get_hourly_consumption(ndjson_file, target_date)
    
    print(json.dumps(data))

if __name__ == "__main__":
    main()
