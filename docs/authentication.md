# Phase 6 authentication and user management

The API uses native PHP sessions and PDO. The [guide application migration](guide-applications.md) extends the baseline schema. Customers can register directly. Tour guides register with pending applications. Admin and manager roles are assigned by an administrator.

## Endpoints

All request bodies use application/json. Successful responses contain a data object. Errors contain an error object with code and message. Password hashes never appear in responses.

| Method and path | Access | Body or result |
| --- | --- | --- |
| GET /api/auth/csrf | Public | Starts a session and returns csrf_token |
| POST /api/auth/register | CSRF | full_name, email, password, password_confirmation, optional role and guide application fields |
| POST /api/auth/login | CSRF | email and password; returns user and a new csrf_token |
| POST /api/auth/logout | Signed in, CSRF | Ends the current session |
| GET /api/auth/me | Signed in | Returns the current user and guide details when applicable |
| PATCH /api/auth/profile | Signed in, CSRF | full_name and email |
| PATCH /api/auth/password | Signed in, CSRF | current_password and new_password; returns a new csrf_token |
| GET /api/users | Admin | Optional limit (1-100) and offset (0-10000000) |
| PATCH /api/users/:id/role | Admin, CSRF | role and professional_details when promoting a user to guide |
| PATCH /api/users/:id/status | Admin, CSRF | is_active as a JSON boolean |

Send the token in the X-CSRF-Token header for every state-changing request. Keep the session cookie with the same browser or HTTP client. Registration creates an account and login establishes the authenticated session. After logout, fetch a new CSRF token before logging in again.

Customer registration defaults to customer. Guide registration requires role tour_guide and the fields in [Guide applications](guide-applications.md). Public registration cannot create staff accounts. Passwords must be 12-72 bytes. Passwords are hashed with PHP password_hash and verified with password_verify.

## Roles and profiles

An administrator can assign roles and activate or deactivate accounts. Administrators cannot change their own role or active status. Role and status changes lock the active administrator records during the transaction. The database triggers enforce guide-role consistency. A user with a guide profile cannot be assigned a different role while that profile exists. Deactivate the account when access must be removed while preserving its records.

Profile updates require the full name and email. Guide application details are updated through the separate application endpoint while pending or rejected. Email addresses are normalized to lowercase and are unique. Password changes invalidate other sessions through a server-side password hash fingerprint. The current session receives a new ID and CSRF token. An inactive account cannot access protected routes. Re-enabling an account can restore an existing session if its password has not changed, so deactivate with this limitation in mind.

## First administrator

The CLI bootstrap creates the first administrator only when no administrator record exists. Run it from the project root against the intended database after checking the private configuration. The following PowerShell example keeps the password out of command history.

~~~powershell
$secret = Read-Host 'Initial administrator password' -AsSecureString
try {
    $env:TOUR_BOOTSTRAP_PASSWORD = [System.Net.NetworkCredential]::new('', $secret).Password
    & 'C:\MAMP\bin\php\php8.3.1\php.exe' -c 'C:\MAMP\conf\php8.3.1\php.ini' backend\bin\create-first-admin.php --email=admin@example.com --name='System Administrator'
} finally {
    Remove-Item Env:\TOUR_BOOTSTRAP_PASSWORD -ErrorAction SilentlyContinue
    $secret.Dispose()
}
~~~

This command writes an administrator to the configured database. Choose your own email and password. It is never required to run the isolated tests against your existing local database.

## Verification

The framework-free HTTP integration test creates accounts, including an administrator. Use it only with a fresh disposable database containing the approved schema and a PHP test server configured to use that same database. Set AUTH_TEST_DISPOSABLE=1 and PHP_BINARY_PATH to the PHP executable. The test process must receive the same database configuration as the server. Do not run it against the MAMP database.

~~~text
python tests/authentication.py http://127.0.0.1:8000
~~~

The test covers CSRF, duplicate registration, forbidden roles, login and session rotation, guide details, profile edits, admin permissions, account status, password changes and logout. Production deployment should use HTTPS, secure cookies and server-level login rate limiting. Email verification and password recovery are outside this phase.
