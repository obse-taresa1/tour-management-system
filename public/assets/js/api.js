// All requests stay on the current origin and use the PHP session cookie.
const base = new URL('../../api/', import.meta.url);
let csrf = null;
let tokenRequest = null;

export class ApiError extends Error {
  constructor(message, status = 0, code = 'network_error') {
    super(message); this.status = status; this.code = code;
  }
}

async function request(path, {method = 'GET', body, query} = {}) {
  const url = new URL(path.replace(/^\//, ''), base);
  if (query) for (const [key, value] of Object.entries(query)) {
    if (value !== '' && value != null) url.searchParams.set(key, String(value));
  }
  const headers = {Accept:'application/json'};
  if (body !== undefined) headers['Content-Type'] = 'application/json';
  if (method !== 'GET') {
    if (!csrf) await ensureCsrf();
    headers['X-CSRF-Token'] = csrf;
  }
  let response;
  try {
    response = await fetch(url, {method, headers, credentials:'same-origin',
      body:body === undefined ? undefined : JSON.stringify(body),
      signal:AbortSignal.timeout(20000)});
  } catch {
    throw new ApiError('Unable to reach the API. Check that Apache and MySQL are running.');
  }
  let payload;
  try { payload = await response.json(); }
  catch { throw new ApiError('The API returned an unreadable response.', response.status, 'invalid_response'); }
  if (!response.ok) {
    if (response.status === 419 || payload.error?.code === 'csrf_failed') csrf = null;
    throw new ApiError(payload.error?.message || 'The request could not be completed.', response.status, payload.error?.code);
  }
  if (payload.data?.csrf_token) csrf = payload.data.csrf_token;
  return payload.data;
}

export async function ensureCsrf() {
  if (csrf) return csrf;
  if (!tokenRequest) tokenRequest = request('auth/csrf').finally(() => { tokenRequest = null; });
  await tokenRequest;
  return csrf;
}
export const api = (path, options) => request(path, options);
export function clearCsrf() { csrf = null; }

// Pages are bounded to keep large collections responsive.
export async function collection(path, key, query = {}) {
  const rows = [];
  for (let offset = 0; offset < 2000; offset += 100) {
    const data = await api(path, {query:{...query, limit:100, offset}});
    const page = data[key] || [];
    rows.push(...page);
    if (page.length < 100) return {rows, truncated:false};
  }
  return {rows, truncated:true};
}
