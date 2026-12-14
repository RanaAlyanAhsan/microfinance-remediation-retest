# Broken Access Control retest evidence

- `06-idor-retest-authorized.webp` — authenticated sample user ID 1 can view their own profile.
- `05-idor-retest-blocked.png` — same session requests `user_id=2` with a modified `user_id=2` cookie and receives `Access denied. You can only view your own profile.`

The HTTP session value in the blocked screenshot has been permanently raster-redacted. The example demonstrates this specific cookie-tampering test; it does not establish security for every authorization path.
