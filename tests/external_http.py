"""Exercise the PHP HTTP client against a loopback-only JSON fixture."""
import http.server
import json
import os
import socket
import subprocess
import sys
import threading
import time
import urllib.parse

class Handler(http.server.BaseHTTPRequestHandler):
    def log_message(self, *args): pass
    def handle_request(self):
        url = urllib.parse.urlsplit(self.path)
        if url.path == "/slow": time.sleep(0.5)
        if url.path == "/redirect":
            self.send_response(302); self.send_header("Location", "/echo"); self.end_headers(); return
        if url.path == "/error":
            self.send_response(500); self.end_headers(); return
        if url.path == "/invalid": body = b"invalid json"
        elif url.path == "/large": body = b"x" * 1048577
        else:
            raw = self.rfile.read(int(self.headers.get("Content-Length", "0")))
            body = json.dumps({"method":self.command, "auth":self.headers.get("X-Test-Auth") == "fixture-token",
                "query":urllib.parse.parse_qs(url.query).get("q", [""])[0],
                "body":json.loads(raw) if raw else None}).encode()
        try:
            self.send_response(200); self.send_header("Content-Type", "application/json")
            self.end_headers(); self.wfile.write(body)
        except OSError: pass
    do_GET = do_POST = do_PUT = do_PATCH = do_DELETE = handle_request

http.server.ThreadingHTTPServer.daemon_threads = False
server = http.server.ThreadingHTTPServer(("127.0.0.1", 0), Handler)
thread = threading.Thread(target=server.serve_forever, daemon=True); thread.start()
try:
    php = os.environ.get("PHP_BINARY_PATH", "php")
    with socket.socket() as probe:
        probe.bind(("127.0.0.1", 0)); closed = probe.getsockname()[1]
    subprocess.run([php, "-d", "display_errors=1", "tests/external_client.php", "http://127.0.0.1:" + str(server.server_port), str(closed)], check=True)
finally:
    server.shutdown(); server.server_close()
