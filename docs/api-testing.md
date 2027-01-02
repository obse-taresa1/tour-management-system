# API testing

The [REST reference](api-reference.md) describes the 56 registered operations. The [Postman collection](../postman/Tour-Management.postman_collection.json) and [local environment](../postman/Tour-Management-local.postman_environment.json) contain request examples, response examples, status tests and session token handling.

## Postman setup

1. Import both JSON files into Postman and select Tour Management Local.
2. Set baseUrl to the application public URL. The default points to MAMP at http://localhost/tour-management-system/public.
3. Send GET /api/auth/csrf. Its test script saves the token in the environment. Keep Postman cookies enabled for the same host.
4. Set loginEmail and loginPassword privately for the account you intend to use. Send POST /api/auth/login. The response updates the token and the cookie jar holds the session.
5. Send the desired request. Switch accounts by logging out, fetching a new CSRF token, and logging in again.

For registration, set registerName, registerEmail, registerPassword and registerRole. Use customer or tour_guide. Guide registration also needs the guide application variables described in [Guide applications](guide-applications.md). Profile updates use profileName and profileEmail. Password changes use currentPassword and newPassword. Keep these values in your local environment and do not export or share populated secrets.

Write requests are skipped unless allowWrites is the text true. Delete requests additionally require allowDeletes to be the text true. Use a disposable database for writes. The collection captures IDs from successful creation responses. GET /api/guides can capture guideId when its user_id matches userId. Check IDs and the selected account before editing or deleting records. For scheduled tours, adjust the sample UTC dates to a future date.

The collection is organized by resource. Different requests require different roles and existing records. Run the relevant requests after establishing the appropriate session. The entire collection is not intended to run against a live database in arbitrary order.

## Contract verification

From the project root, regenerate the reference and Postman files after changing a documented contract.

~~~powershell
python tools/generate_api_docs.py
python tools/generate_api_docs.py --check --php 'C:\MAMP\bin\php\php8.3.1\php.exe'
~~~

The check compares the documented method and path pairs with the PHP router and checks that generated files are current. It does not connect to MySQL.

For a configured test server, run the HTTP contract checks.

~~~text
python tests/api_contract.py http://127.0.0.1:8000
~~~

The authentication and tour-management integration suites create records. Follow the disposable-database instructions in [Authentication](authentication.md) and [Core tour management](tour-management.md). The tour suite needs two PHP servers for its concurrent last-seat test. Never run these write suites against the existing MAMP database.
