"""Exercise server-configured mock failures on isolated local servers."""
import secrets
import sys
from tourist_seed import Client

base, unavailable, invalid, timeout = sys.argv[1:5]
password = secrets.token_urlsafe(24)
email = "tourist-failure@example.test"
client = Client(base); client.register(email,password)
for url, status in [(unavailable,503),(invalid,502),(timeout,504)]:
    c = Client(url); c.login(email,password)
    c.call("GET","/api/external/hotel/search?location=City",status=status)
print("Unavailable, invalid-response and timeout mock handling passed.")
