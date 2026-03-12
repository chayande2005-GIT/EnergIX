# ...existing code...
import json
import os
import time
import threading
from datetime import datetime
from pathlib import Path
from watchdog.observers import Observer
from watchdog.events import FileSystemEventHandler
from flask import Flask, jsonify
from flask_socketio import SocketIO, emit

# graceful import for flask_cors (avoids import error in environments without the package)
try:
    import importlib
    flask_cors = importlib.import_module('flask_cors')
    CORS = getattr(flask_cors, 'CORS')
except Exception:
    def CORS(app, **kwargs):  # noop fallback
        print("[WARN] flask_cors not installed — CORS not enabled")
        return None

app = Flask(__name__)
app.config['SECRET_KEY'] = 'smart-meter-secret-2025'
CORS(app)
socketio = SocketIO(app, cors_allowed_origins="*", async_mode='threading')

# Path to NDJSON file - dynamically set based on current month
current_month = datetime.now().strftime('%B_%Y')  # e.g., "February_2026"
NDJSON_FILE = rf'c:\xampp\htdocs\Smart_Meter\data_{current_month}.ndjson'
last_line_position = 0
connected_clients = 0
last_emitted_ts = 0
last_emitted_payload = None

class NDJSONHandler(FileSystemEventHandler):
    """Watch for changes in NDJSON file"""
    def on_modified(self, event):
        global last_line_position, last_emitted_ts, last_emitted_payload
        try:
            # Debug: log all file modifications
            print(f"[FILE MODIFIED] {event.src_path}")
            
            # only react to current month's ndjson data file
            if not event.src_path.endswith('.ndjson'):
                print(f"[SKIP] Not an NDJSON file: {event.src_path}")
                return
            # verify it's the current month's file
            current_month = datetime.now().strftime('%B_%Y')
            if f'data_{current_month}.ndjson' not in event.src_path:
                print(f"[SKIP] Not current month's file. Looking for: data_{current_month}.ndjson")
                return

            print(f"[PROCESSING] Reading {NDJSON_FILE}")
            with open(NDJSON_FILE, 'r', encoding='utf-8') as f:
                f.seek(last_line_position)
                new_lines = f.readlines()
                last_line_position = f.tell()

                if not new_lines:
                    print("[SKIP] No new lines")
                    return

                # parse the newest non-empty line among appended lines
                for line in reversed(new_lines):
                    line = line.strip()
                    if not line:
                        continue
                    try:
                        data = json.loads(line)
                    except json.JSONDecodeError:
                        print(f"[ERROR] Invalid JSON: {line[:50]}")
                        continue

                    # build payload
                    try:
                        payload = {
                            'voltage': float(data.get('voltage', 0)),
                            'current': float(data.get('current', 0)),
                            'power': float(data.get('power', 0)),
                            'pzem_power': float(data.get('pzem_power', 0)),
                            'energy': float(data.get('energy', 0)),
                            'timestamp': int(data.get('timestamp', int(time.time()))),
                            'frequency': float(data.get('freq', data.get('frequency', 0)))
                        }
                    except (ValueError, TypeError):
                        print(f"[ERROR] Failed to parse payload from: {data}")
                        continue

                    # Prevent duplicate / intermediate emits:
                    # Emit only if timestamp increased OR payload changed significantly
                    ts = payload['timestamp']
                    if ts == 0:
                        # if timestamp missing, require payload to differ
                        should_emit = (payload != last_emitted_payload)
                    else:
                        should_emit = (ts > last_emitted_ts) or (payload != last_emitted_payload)

                    if not should_emit:
                        # skip duplicate/partial
                        # (optional) print debug: print("[SKIP] duplicate/partial payload")
                        break

                    # update last emitted markers
                    last_emitted_ts = ts
                    last_emitted_payload = payload

                    print(f"[UPDATE] V:{payload['voltage']:.1f}V | I:{payload['current']:.2f}A | P:{payload['power']:.0f}W | E:{payload['energy']:.2f}kWh")

                    # Emit to all connected clients
                    socketio.emit('data_update', payload)

                    break

        except Exception as e:
            print(f"[ERROR] {e}")

@app.route('/api/latest', methods=['GET'])
def get_latest():
    """REST API endpoint for latest data"""
    try:
        if not os.path.exists(NDJSON_FILE):
            return jsonify({'error': 'File not found'}), 404

        with open(NDJSON_FILE, 'r', encoding='utf-8') as f:
            lines = [ln.strip() for ln in f if ln.strip()]
            if not lines:
                return jsonify({'error': 'No data'}), 404

            data = json.loads(lines[-1])
            return jsonify({
                'voltage': float(data.get('voltage', 0)),
                'current': float(data.get('current', 0)),
                'power': float(data.get('power', 0)),
                'energy': float(data.get('energy', 0)),
                'timestamp': int(data.get('timestamp', int(time.time()))),
                'frequency': float(data.get('freq', 50))
            })
    except Exception as e:
        return jsonify({'error': str(e)}), 500

@socketio.on('connect')
def handle_connect():
    global connected_clients
    connected_clients += 1
    print(f'[CONNECT] Client connected. Total: {connected_clients}')
    emit('response', {'status': 'connected', 'message': 'Connected to real-time server'})

@socketio.on('disconnect')
def handle_disconnect():
    global connected_clients
    connected_clients -= 1
    print(f'[DISCONNECT] Client disconnected. Total: {connected_clients}')

def periodic_file_check():
    """Periodically check file for changes (fallback for watchdog)"""
    global last_line_position, last_emitted_ts, last_emitted_payload
    while True:
        time.sleep(2)  # Check every 2 seconds
        try:
            if os.path.exists(NDJSON_FILE):
                # Trigger manual check by simulating file modification
                handler = NDJSONHandler()
                class FakeEvent:
                    def __init__(self, path):
                        self.src_path = path
                handler.on_modified(FakeEvent(NDJSON_FILE))
        except Exception as e:
            print(f"[PERIODIC CHECK ERROR] {e}")

if __name__ == '__main__':
    print("=" * 60)
    print("Smart Meter NDJSON Monitor")
    print("=" * 60)
    print(f"Watching: {NDJSON_FILE}")
    print(f"WebSocket: ws://localhost:5000")
    print(f"REST API: http://localhost:5000/api/latest")
    print("=" * 60)

    # Start file watcher
    event_handler = NDJSONHandler()
    observer = Observer()
    observer.schedule(event_handler, path=os.path.dirname(NDJSON_FILE) or '.', recursive=False)
    observer.start()
    
    # Start periodic file check as a fallback
    check_thread = threading.Thread(target=periodic_file_check, daemon=True)
    check_thread.start()
    print("[STARTUP] Periodic file check thread started")

    try:
        # allow_unsafe_werkzeug for dev only; use production server for deployment
        socketio.run(app, host='0.0.0.0', port=5000, debug=False, allow_unsafe_werkzeug=True)
    except KeyboardInterrupt:
        observer.stop()
        print("\n[SHUTDOWN] Stopping observer...")
    finally:
        observer.join()
# ...existing code...