# Phase 10A external services

## Architecture

The authenticated customer workspace calls the local PHP API. ExternalController validates the operation and ExternalGateway selects a service definition and a provider. HotelService, RestaurantService and TaxiService define our internal request fields and normalized result shapes. MockProvider produces explicitly synthetic results. External request references and last-known statuses are stored per customer in the additive external_request_history table. ContractProvider maps the internal representation to a provider-specific contract and uses HttpClient for JSON over HTTP. No external contract is configured by default.

The local endpoints are GET /api/external/services and GET or POST /api/external/{service}/{operation}. Reserve uses POST with CSRF protection. Other operations use GET query parameters. Only authenticated customers can access these routes. These are WayPoint endpoints and internal fields, not provider endpoints.

| Service | Operations | Internal input |
| --- | --- | --- |
| Hotel | search, details, availability, reserve, status | search uses location. Details and status use id. Availability and reserve use id, check_in, check_out and guests |
| Restaurant | search, details, availability, reserve, status | search uses location. Details and status use id. Availability and reserve use id, date, time and party_size |
| Taxi | search, availability, reserve, status | pickup/destination/passengers; same; same; id |

For hotel and restaurant reserve use the same fields as availability. Search returns items with id, name and description. Details returns item. Availability returns available and description. Reserve and status return reservation with id, status and description. Items and availability may include a validated price and currency. Status lookups require a previously recorded customer-owned reference. These shapes are internal and must be mapped to the actual provider contract.

Travel-agency ticket booking is required by FR-15. Its provider and contract remain unconfirmed. No travel adapter is enabled. Confirm the provider before implementing the adapter in Phase 10B.

## Configuration

Set APP_ENV and EXTERNAL_MODE in the server environment or private backend/config/local.php. The default is disabled. Use EXTERNAL_MODE=mock with APP_ENV=local for development. Production cannot use mock mode. Real mode requires a base URL and a trusted private contract file per provider. Base URLs are HOTEL_API_BASE_URL, RESTAURANT_API_BASE_URL and TAXI_API_BASE_URL. TRAVEL_API_BASE_URL is reserved for future confirmation. Set header name and value with the corresponding HOTEL_API_HEADER_NAME and HOTEL_API_HEADER_VALUE variables, and likewise for restaurant and taxi, only when the provider confirms its authentication method. Never put credentials in JavaScript or Git. Providers needing token refresh, signing or other authentication require a contract-specific implementation.

EXTERNAL_CONNECT_MS and EXTERNAL_TIMEOUT_MS default to 2000 and 8000. Production requires HTTPS with certificate verification. Redirects are disabled, response bodies are limited to 1 MiB, and errors log categories without URLs, headers or bodies. The PHP cURL extension is required for real HTTP calls.

## Mock usage

Sign in as a customer and open External services. Mock results and reservations are simulated. Request history persists across customer logins after migration 002. Set EXTERNAL_MOCK_SCENARIO to success, empty, invalid_request, invalid_response, unavailable, authentication, timeout or server_error to exercise failures. These settings are server-side and available only in local mock mode. A simulated timeout does not delay the request.

## Provider onboarding

For each group obtain and verify

- Actual API base URL and deployment environment, availability and support contact
- Endpoints and HTTP methods
- Required parameters and request JSON examples
- Response JSON examples and validation rules
- Authentication method, credential provisioning and required headers
- Error response formats, timeouts and rate limits
- Reservation ownership and status lookup rules

Copy external-contracts.example.php to the ignored external-contracts.local.php. Return an array keyed by hotel, restaurant or taxi, then operation. Each operation supplies method, a request callable accepting internal input and authenticated user ID and returning path, optional query and optional body, and a response callable mapping the provider JSON to the internal shape. The status operation must include an authorize callable accepting the raw provider response and user ID and returning true only for the owner. Implement a trusted ownership mapping or provider identity linkage before enabling status. Validate provider-specific responses in the mapper. Paths must be relative to the configured base URL. Use the actual provider contract for all mappings.

Enable real mode only after reviewing the provider contract, authentication and ownership mapping. Test actual cross-group workflows and update documentation in Phase 10B after Phase 14. Phase 11 is the separate tourist testing website, followed by Phase 12 testing, Phase 13 documentation and Phase 14 final verification. Real integration remains pending until providers are available.

## Verification results

The Phase 10A verification passed the loopback HTTP client and synthetic contract tests for all five HTTP methods, JSON, authentication headers, timeouts, connection refusal, redirects, oversized and invalid responses, and HTTP errors. Mock scenarios covered success, empty results, invalid requests and responses, unavailability, authentication failures, timeouts and server errors.

The isolated MySQL 8.4 test run passed the external API authorization, CSRF, ownership and reservation checks. Existing authentication, guide verification, tour management, booking concurrency, API contract and browser role workflows passed. The browser also exercised the mock workspace. Temporary schemas and test accounts were removed and live record counts remained unchanged.

Run the loopback tests with PHP cURL enabled using `python tests/external_http.py`. Set PHP_BINARY_PATH to the PHP executable if it is not on PATH. Run `tests/external_api.py` against a fresh disposable database and a local server configured with EXTERNAL_MODE=mock and TOUR_TEST_DISPOSABLE=1. Real provider connectivity and cross-group workflows have not been tested.
