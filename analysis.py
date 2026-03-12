#!/usr/bin/env python3
import sys
import os
import json
import datetime

def build_hour_labels_and_targets(last_ts):
    """
    Build hour labels in 24-hour format (01:00, 02:00, ..., 23:00) and target hour boundaries.
    For each label, we store the hour (1-23) so we can match any timestamp within that hour.
    
    RULE-1: Time Window Logic
    - Day starts from 01:00 (not 00:00)
    - Total number of plotted points = current hour (24-hour format)
    
    RULE-3: X-Axis Requirements
    - Format: HH:MM (24-hour format)
    - Always start at 01:00
    - End at the current hour
    - Total labels = current hour number
    """
    dt_last = datetime.datetime.fromtimestamp(int(last_ts))
    year = dt_last.year
    month = dt_last.month
    month_name = dt_last.strftime('%B')
    day = dt_last.day
    
    # Current hour (0-23)
    current_hour = dt_last.hour
    
    labels = []
    target_hours = []  # list of hours (1-23)
    for h in range(1, current_hour + 1):
        # Use 24-hour format: 01:00, 02:00, ..., 23:00
        dt = datetime.datetime(year, month, day, h, 0, 0)
        labels.append(dt.strftime('%H:%M'))
        target_hours.append(h)
    
    return labels, target_hours, month_name, year, day, month


def build_yesterday_labels_and_targets(last_ts):
    """
    Build 24-hour labels for yesterday (01:00 yesterday to 24:00 today/midnight).
    Returns labels in 24-hour HH:MM format (01:00, 02:00, ..., 24:00).
    For each label time T, Y-value = energy(T+1h) - energy(T).
    """
    dt_now = datetime.datetime.fromtimestamp(int(last_ts))
    dt_yesterday = dt_now - datetime.timedelta(days=1)
    
    # Yesterday's date
    year = dt_yesterday.year
    month = dt_yesterday.month
    day = dt_yesterday.day
    
    labels = []
    target_hours = []  # List of (year, month, day, hour) tuples for hours 01-24 yesterday
    
    # Generate 24 labels: 01:00 to 24:00 (24:00 = midnight = start of next day)
    for h in range(1, 25):  # Hours 1 through 24
        if h <= 23:
            # Within yesterday
            labels.append(f'{h:02d}:00')  # 01:00, 02:00, ..., 23:00
            target_hours.append((year, month, day, h))
        else:
            # Hour 24 = midnight = 00:00 today (transition to next day)
            labels.append('24:00')  # Display as 24:00 for clarity
            target_hours.append((dt_now.year, dt_now.month, dt_now.day, 0))
    
    return labels, target_hours


def build_24hour_labels_and_targets(last_ts):
    """
    Build 24-hour labels going back 24 hours from last_ts.
    Returns labels in HH:MM:SS AM/PM format for the START times of each 1-hour interval.
    For each label time T, the Y-value will be: energy(T+1h) - energy(T).
    This covers exactly 24 hours: from (now - 24h) to (now).
    """
    dt_last = datetime.datetime.fromtimestamp(int(last_ts))
    hour = dt_last.hour
    minute = dt_last.minute
    
    labels = []
    target_minutes = []  # List of (hour, minute) tuples for LABEL times (start of each interval)
    
    # Generate 24 points, from 24 hours ago to 1 hour ago
    # Each label represents the START of an hour interval
    for i in range(24, 0, -1):  # 24, 23, 22, ..., 2, 1
        dt = dt_last - datetime.timedelta(hours=i)
        labels.append(dt.strftime('%I:%M:%S %p'))
        target_minutes.append((dt.hour, dt.minute))
    
    return labels, target_minutes


def build_lastweek_labels_and_targets(last_ts):
    """
    Build labels and target dates for Last Week mode.
    Starts from Sunday of the current week (Sunday = day 1) and goes up to the current day.
    Returns (labels, target_dates) where target_dates is list of (year, month, day) tuples.
    """
    dt_now = datetime.datetime.fromtimestamp(int(last_ts))
    # Determine days since Sunday: Sunday -> 0, Monday -> 1, ..., Saturday -> 6
    days_since_sunday = (dt_now.weekday() + 1) % 7
    dt_sunday = (dt_now - datetime.timedelta(days=days_since_sunday)).replace(hour=0, minute=0, second=0, microsecond=0)

    labels = []
    target_dates = []

    current = dt_sunday
    while current.date() <= dt_now.date():
        labels.append(current.strftime('%a'))
        target_dates.append((current.year, current.month, current.day))
        current = current + datetime.timedelta(days=1)

    return labels, target_dates


def find_last_energy_for_date(ndjson_lines, year, month, day):
    """
    Search backwards for the last occurrence on the given date. Return (energy, index) or (None, None).
    """
    for i in range(len(ndjson_lines) - 1, -1, -1):
        try:
            obj = json.loads(ndjson_lines[i])
            ts = obj.get('timestamp')
            energy = obj.get('energy')
            if ts is None or energy is None:
                continue
            dt = datetime.datetime.fromtimestamp(int(ts))
            if dt.year == year and dt.month == month and dt.day == day:
                return (float(energy), i)
        except Exception:
            continue
    return (None, None)


def find_first_energy_for_date_from_index(ndjson_lines, year, month, day, start_index):
    """
    Search forward from start_index+1 to find the FIRST occurrence on the given date.
    Return (energy, index) or (None, None).
    """
    for i in range(start_index + 1, len(ndjson_lines)):
        try:
            obj = json.loads(ndjson_lines[i])
            ts = obj.get('timestamp')
            energy = obj.get('energy')
            if ts is None or energy is None:
                continue
            dt = datetime.datetime.fromtimestamp(int(ts))
            if dt.year == year and dt.month == month and dt.day == day:
                return (float(energy), i)
        except Exception:
            continue
    return (None, None)

def find_energy_at_exact_hour(ndjson_lines, year, month, day, hour):
    """
    Search NDJSON for the LAST occurrence of a timestamp matching the given year, month, day, and hour (00:00-23:59).
    Returns energy value or None.
    """
    for i in range(len(ndjson_lines) - 1, -1, -1):
        try:
            obj = json.loads(ndjson_lines[i])
            ts = obj.get('timestamp')
            energy = obj.get('energy')
            
            if ts is None or energy is None:
                continue
            
            dt = datetime.datetime.fromtimestamp(int(ts))
            if (dt.year == year and dt.month == month and dt.day == day and dt.hour == hour):
                return float(energy)
        except Exception:
            continue
    
    return None


def find_last_energy_at_time(ndjson_lines, target_hour, target_minute, start_index=None):
    """
    Search backwards to find the LAST occurrence of a timestamp matching the given hour and minute.
    Returns (energy_value, index_of_line) or (None, None).
    """
    if start_index is None:
        start_index = len(ndjson_lines) - 1
    
    for i in range(start_index, -1, -1):
        try:
            obj = json.loads(ndjson_lines[i])
            ts = obj.get('timestamp')
            energy = obj.get('energy')
            
            if ts is None or energy is None:
                continue
            
            dt = datetime.datetime.fromtimestamp(int(ts))
            if dt.hour == target_hour and dt.minute == target_minute:
                return (float(energy), i)
        except Exception:
            continue
    
    return (None, None)


def read_ndjson_lines(filename):
    """Read all NDJSON lines into memory for backward searching."""
    lines = []
    try:
        with open(filename, 'r', encoding='utf-8') as f:
            for raw in f:
                line = raw.strip()
                if line:
                    lines.append(line)
    except Exception as e:
        raise
    return lines


def find_first_energy_in_hour(ndjson_lines, target_hour, start_index=0):
    """
    Search forward from start_index to find the FIRST occurrence of a timestamp
    within the given hour. Return (energy_value, index_of_line) or (None, None).
    
    Args:
        ndjson_lines: list of NDJSON line strings
        target_hour: hour value (0-23) to search for
        start_index: start searching forward from this index (default: start of list)
    
    Returns:
        (energy_value, line_index) or (None, None) if not found
    """
    for i in range(start_index, len(ndjson_lines)):
        try:
            obj = json.loads(ndjson_lines[i])
            ts = obj.get('timestamp')
            energy = obj.get('energy')
            
            if ts is None or energy is None:
                continue
            
            # Convert UNIX timestamp (seconds) to datetime
            dt = datetime.datetime.fromtimestamp(int(ts))
            line_hour = dt.hour
            
            # Check if this line is in the target hour
            if line_hour == target_hour:
                return (float(energy), i)
        except Exception:
            continue
    
    return (None, None)


def find_last_energy_in_hour(ndjson_lines, target_hour, start_index=None):
    """
    Search backwards from end (or start_index) to find the LAST occurrence of a timestamp
    within the given hour. Return (energy_value, index_of_line) or (None, None).
    
    Args:
        ndjson_lines: list of NDJSON line strings
        target_hour: hour value (0-23) to search for
        start_index: start searching backward from this index (default: end of list)
    
    Returns:
        (energy_value, line_index) or (None, None) if not found
    """
    if start_index is None:
        start_index = len(ndjson_lines) - 1
    
    for i in range(start_index, -1, -1):
        try:
            obj = json.loads(ndjson_lines[i])
            ts = obj.get('timestamp')
            energy = obj.get('energy')
            
            if ts is None or energy is None:
                continue
            
            # Convert UNIX timestamp (seconds) to datetime
            dt = datetime.datetime.fromtimestamp(int(ts))
            line_hour = dt.hour
            
            # Check if this line is in the target hour
            if line_hour == target_hour:
                return (float(energy), i)
        except Exception:
            continue
    
    return (None, None)


def build_thismonth_labels_and_targets(last_ts):
    """
    Build daily labels for 'This Month' mode based on RULE-1:
    - If current date ≤ 15: Load PREVIOUS month, plot days 1 to last day of previous month
    - If current date > 15: Load CURRENT month, plot days 1 to current date
    
    Returns (labels, target_dates, month_name, year) where:
    - labels: list of "DD-MM" date strings
    - target_dates: list of (year, month, day) tuples
    - month_name: month name of the file to load
    - year: year of the file to load
    """
    dt_now = datetime.datetime.fromtimestamp(int(last_ts))
    current_day = dt_now.day
    
    if current_day <= 15:
        # Load PREVIOUS month, plot all days of previous month
        dt_month = dt_now - datetime.timedelta(days=current_day)
        plot_year = dt_month.year
        plot_month = dt_month.month
        last_day_of_month = (datetime.datetime(plot_year, plot_month, 1) + datetime.timedelta(days=32)).replace(day=1) - datetime.timedelta(days=1)
        plot_end_day = last_day_of_month.day
    else:
        # Load CURRENT month, plot days 1 to current day
        plot_year = dt_now.year
        plot_month = dt_now.month
        plot_end_day = current_day
    
    # Get month name for file loading
    dt_for_name = datetime.datetime(plot_year, plot_month, 1)
    month_name = dt_for_name.strftime('%B')
    
    labels = []
    target_dates = []
    
    for day in range(1, plot_end_day + 1):
        # Label in DD-MM format
        label = f"{day:02d}-{plot_month:02d}"
        labels.append(label)
        target_dates.append((plot_year, plot_month, day))
    
    return labels, target_dates, month_name, plot_year


def main():
    # Accept mode (today, 24hours, yesterday, lastweek, thismonth) as first arg, last timestamp as second arg
    mode = 'today'  # default mode
    last_ts = None
    
    if len(sys.argv) > 1:
        try:
            mode_arg = sys.argv[1].lower()
            if mode_arg in ['today', '24hours', 'yesterday', 'lastweek', 'thismonth']:
                mode = mode_arg
            else:
                # Assume it's a timestamp if not a valid mode
                last_ts = int(float(sys.argv[1]))
        except Exception:
            pass
    
    if len(sys.argv) > 2:
        try:
            last_ts = int(float(sys.argv[2]))
        except Exception:
            pass
    
    if last_ts is None:
        last_ts = int(datetime.datetime.now().timestamp())

    # Determine which file to read (based on current date or mode)
    dt_now = datetime.datetime.fromtimestamp(int(last_ts))
    month_name = dt_now.strftime('%B')
    year = dt_now.year
    
    # For yesterday mode, we might need to read from two months if crossing month boundary
    files_to_read = []
    if mode == 'yesterday':
        dt_yesterday = dt_now - datetime.timedelta(days=1)
        yesterday_month = dt_yesterday.strftime('%B')
        yesterday_year = dt_yesterday.year
        if (yesterday_month, yesterday_year) != (month_name, year):
            # Cross-month boundary: read both files
            files_to_read.append(f"data_{yesterday_month}_{yesterday_year}.ndjson")
            files_to_read.append(f"data_{month_name}_{year}.ndjson")
        else:
            # Same month
            files_to_read.append(f"data_{month_name}_{year}.ndjson")
    else:
        files_to_read.append(f"data_{month_name}_{year}.ndjson")
    
    # Read all relevant files
    ndjson_lines = []
    for fname_candidate in files_to_read:
        if os.path.exists(fname_candidate):
            try:
                ndjson_lines.extend(read_ndjson_lines(fname_candidate))
            except Exception:
                pass
    
    # Fallback if files not found
    if not ndjson_lines:
        if os.path.exists('data.ndjson'):
            try:
                ndjson_lines = read_ndjson_lines('data.ndjson')
            except Exception:
                print(json.dumps({'error': 'Unable to read NDJSON files'}))
                return
        else:
            print(json.dumps({'error': 'NDJSON file not found'}))
            return
    
    if not ndjson_lines:
        print(json.dumps({'error': 'No valid NDJSON lines found'}))
        return

    if mode == 'yesterday':
        # Yesterday mode: 24 hours from 01:00 AM yesterday to 12:00 AM today
        labels, target_hours = build_yesterday_labels_and_targets(last_ts)
        
        # For each hour, find energy at that hour and hour+1, then calculate delta
        data = []
        for i in range(len(target_hours)):
            current_target = target_hours[i]
            # Current hour's energy
            energy_current = find_energy_at_exact_hour(ndjson_lines, *current_target)
            
            # Next hour's energy
            if i + 1 < len(target_hours):
                next_target = target_hours[i + 1]
                energy_next = find_energy_at_exact_hour(ndjson_lines, *next_target)
            else:
                # For the last hour (12:00 AM today), we already have it
                energy_next = None
            
            # Calculate delta
            if energy_current is not None and energy_next is not None:
                delta = energy_next - energy_current
                data.append(round(delta, 6))
            else:
                data.append(None)
    elif mode == 'lastweek':
        # Last Week mode: daily points from Sunday of current week to today
        labels, target_dates = build_lastweek_labels_and_targets(last_ts)

        data = []
        # Read backward to find the last occurrence of the first day (Sunday)
        if len(target_dates) == 0:
            print(json.dumps({'error': 'No target dates generated'}))
            return

        # Find last occurrence index and energy for the first day (Sunday)
        first_year, first_month, first_day = target_dates[0]
        last_energy, last_idx = find_last_energy_for_date(ndjson_lines, first_year, first_month, first_day)

        # If we couldn't find any last energy for the first day, try to locate the first occurrence forward
        if last_energy is None:
            # attempt to find first occurrence forward from start
            first_found = None
            for i in range(0, len(ndjson_lines)):
                try:
                    obj = json.loads(ndjson_lines[i])
                    ts = obj.get('timestamp')
                    if ts is None:
                        continue
                    dt = datetime.datetime.fromtimestamp(int(ts))
                    if dt.year == first_year and dt.month == first_month and dt.day == first_day:
                        first_found = (float(obj.get('energy')), i)
                        break
                except Exception:
                    continue
            if first_found:
                last_energy, last_idx = first_found

        # Iterate through consecutive days: for each day D, compute
        # delta = last_energy_of_next_day - last_energy_of_current_day
        for di in range(len(target_dates)):
            y, m, d = target_dates[di]
            if last_energy is None:
                # Can't compute this and subsequent deltas
                data.append(None)
                # Try to update last_energy by finding last occurrence of this day for next iterations
                le, li = find_last_energy_for_date(ndjson_lines, y, m, d)
                last_energy = le
                last_idx = li if li is not None else (last_idx if last_idx is not None else -1)
                continue

            # For the last day (today), compute consumption from start_of_today to last_available_reading
            if di + 1 >= len(target_dates):
                # This is today - compute delta from previous day's end to today's last reading
                # Get today's last energy reading
                today_y, today_m, today_d = target_dates[di]
                today_last_energy, _ = find_last_energy_for_date(ndjson_lines, today_y, today_m, today_d)
                
                if today_last_energy is not None and last_energy is not None:
                    delta = today_last_energy - last_energy
                    data.append(round(delta, 6))
                else:
                    data.append(None)
                break

            # Find last energy of next day searching backward from end
            ny, nm, nd = target_dates[di + 1]
            next_energy, next_idx = find_last_energy_for_date(ndjson_lines, ny, nm, nd)

            if next_energy is None:
                data.append(None)
                # try to find first occurrence of next day for next iteration
                first_found = None
                for i in range(0, len(ndjson_lines)):
                    try:
                        obj = json.loads(ndjson_lines[i])
                        ts = obj.get('timestamp')
                        if ts is None:
                            continue
                        dt = datetime.datetime.fromtimestamp(int(ts))
                        if dt.year == ny and dt.month == nm and dt.day == nd:
                            first_found = (float(obj.get('energy')), i)
                            break
                    except Exception:
                        continue
                if first_found:
                    last_energy, last_idx = first_found
            else:
                delta = next_energy - last_energy
                data.append(round(delta, 6))
                # Update last_energy to be the last occurrence of the next day (for subsequent delta)
                last_energy = next_energy
                last_idx = next_idx

        
    elif mode == '24hours':
        # Last 24 hours mode: 24 hourly intervals spanning (now - 24h) to now
        # Labels are the START times of each interval
        # For each label time T, Y-value = energy(T+1h) - energy(T)
        labels, target_minutes = build_24hour_labels_and_targets(last_ts)
        
        # Collect energy values for each target time + 1 hour (END of each interval)
        energies = []
        last_search_index = len(ndjson_lines) - 1
        
        # Process each target time from LAST (most recent) to FIRST (24h ago)
        for i in range(len(target_minutes) - 1, -1, -1):
            target_hour, target_minute = target_minutes[i]
            # Find energy at target_time + 1 hour (the END of this interval)
            next_hour = (target_hour + 1) % 24
            energy, found_index = find_last_energy_at_time(ndjson_lines, next_hour, target_minute, start_index=last_search_index)
            
            if energy is not None:
                energies.insert(0, energy)
                last_search_index = found_index - 1
            else:
                energies.insert(0, None)
        
        # For the first point's delta, search for energy at the first target time (START of first interval)
        first_target_hour, first_target_minute = target_minutes[0]
        energy_prev, _ = find_last_energy_at_time(ndjson_lines, first_target_hour, first_target_minute, start_index=last_search_index)
        
        # Calculate deltas
        data = []
        for i in range(len(energies)):
            if i == 0:
                # First point: energy(T+1h) - energy(T)
                if energies[0] is not None and energy_prev is not None:
                    delta = energies[0] - energy_prev
                    data.append(round(delta, 6))
                else:
                    data.append(None)
            else:
                cur = energies[i]
                prev = energies[i - 1]
                if cur is None or prev is None:
                    data.append(None)
                else:
                    delta = cur - prev
                    data.append(round(delta, 6))
        
    elif mode == 'thismonth':
        # This Month mode: plot daily consumed energy for the determined month
        labels, target_dates, month_name, year = build_thismonth_labels_and_targets(last_ts)
        
        # Determine which file to read
        files_to_read = [f"data_{month_name}_{year}.ndjson"]
        
        ndjson_lines = []
        for fname_candidate in files_to_read:
            if os.path.exists(fname_candidate):
                try:
                    ndjson_lines.extend(read_ndjson_lines(fname_candidate))
                except Exception:
                    pass
        
        # Fallback if files not found
        if not ndjson_lines:
            if os.path.exists('data.ndjson'):
                try:
                    ndjson_lines = read_ndjson_lines('data.ndjson')
                except Exception:
                    print(json.dumps({'error': 'Unable to read NDJSON files'}))
                    return
            else:
                print(json.dumps({'error': 'NDJSON file not found'}))
                return
        
        if not ndjson_lines:
            print(json.dumps({'error': 'No valid NDJSON lines found'}))
            return
        
        # For each day, find first and last energy values, compute delta
        data = []
        for y, m, d in target_dates:
            # Find first energy of the day (search forward from start)
            first_energy = None
            for i in range(len(ndjson_lines)):
                try:
                    obj = json.loads(ndjson_lines[i])
                    ts = obj.get('timestamp')
                    energy = obj.get('energy')
                    if ts is None or energy is None:
                        continue
                    dt = datetime.datetime.fromtimestamp(int(ts))
                    if dt.year == y and dt.month == m and dt.day == d:
                        first_energy = float(energy)
                        break
                except Exception:
                    continue
            
            # Find last energy of the day (search backward from end)
            last_energy = None
            for i in range(len(ndjson_lines) - 1, -1, -1):
                try:
                    obj = json.loads(ndjson_lines[i])
                    ts = obj.get('timestamp')
                    energy = obj.get('energy')
                    if ts is None or energy is None:
                        continue
                    dt = datetime.datetime.fromtimestamp(int(ts))
                    if dt.year == y and dt.month == m and dt.day == d:
                        last_energy = float(energy)
                        break
                except Exception:
                    continue
            
            # Calculate daily consumption
            if first_energy is not None and last_energy is not None:
                delta = last_energy - first_energy
                # Ensure no negative values
                delta = max(0, delta)
                data.append(round(delta, 6))
            else:
                # Missing data for this day
                data.append(None)
    
    else:
        # Today mode: hourly points from 01:00 AM to current hour (RULE-2 compliant)
        # For each hour: find first and last energy readings, calculate consumed = last - first
        labels, target_hours, month_name, year, day, month = build_hour_labels_and_targets(last_ts)
        
        # Calculate hourly consumption for each hour
        data = []
        for target_hour in target_hours:
            # Find FIRST energy reading in this hour (search forward)
            first_energy, first_idx = find_first_energy_in_hour(ndjson_lines, target_hour, start_index=0)
            
            # Find LAST energy reading in this hour (search backward)
            last_energy, last_idx = find_last_energy_in_hour(ndjson_lines, target_hour, start_index=None)
            
            # Calculate consumed energy for this hour
            if first_energy is not None and last_energy is not None:
                hourly_consumption = last_energy - first_energy
                # Ensure no negative values (consumption should always be >= 0)
                hourly_consumption = max(0, hourly_consumption)
                data.append(round(hourly_consumption, 6))
            else:
                # Missing data for this hour
                data.append(None)

    # Calculate statistics
    valid = [v for v in data if v is not None]
    if valid:
        maxv = max(valid)
        y_max = maxv * 2 if maxv > 0 else 1
        avg = sum(valid) / len(valid)
        peak = maxv
    else:
        y_max = 1
        avg = 0
        peak = 0

    # Determine period label
    if mode in ['lastweek', 'thismonth']:
        period_label = f"{len(labels)} days"
    else:
        period_label = f"{len(labels)} h"

    out = {
        'labels': labels,
        'data': data,
        'yAxisMax': y_max,
        'yTicks': 10,
        'avg': round(avg, 6),
        'peak': round(peak, 6),
        'count': len(valid),
        'totalPeriod': period_label
    }

    print(json.dumps(out))


if __name__ == '__main__':
    main()
