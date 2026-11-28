import http from 'http';

const BASE_URL = process.env.API_BASE_URL || 'http://127.0.0.1:8000/api';

console.log(`\n======================================================`);
console.log(`🚀 MCS Network API Collection & Consistency Test Runner`);
console.log(`   Target: ${BASE_URL}`);
console.log(`======================================================\n`);

let engineerToken = '';
let adminToken = '';
let testBookingRef = '';
let testReviewToken = 'sample-review-token-pending-12345';
let testApplicationId = 1;
let testPayoutId = 1;

const stats = {
  total: 0,
  passed: 0,
  failed: 0,
  consistentEnvelope: 0,
  inconsistentEnvelope: 0,
};

async function apiRequest(endpoint, { method = 'GET', body = null, token = null, headers = {} } = {}) {
  const url = new URL(BASE_URL + endpoint);
  const isMultipart = headers['Content-Type']?.includes('multipart');

  const requestHeaders = {
    'Accept': 'application/json',
    ...headers,
  };

  if (token) {
    requestHeaders['Authorization'] = `Bearer ${token}`;
  }

  let requestBody = null;
  if (body && !isMultipart) {
    requestHeaders['Content-Type'] = 'application/json';
    requestBody = typeof body === 'string' ? body : JSON.stringify(body);
    requestHeaders['Content-Length'] = Buffer.byteLength(requestBody);
  }

  return new Promise((resolve) => {
    const startTime = Date.now();
    const req = http.request(url, {
      method,
      headers: requestHeaders,
    }, (res) => {
      let data = '';
      res.on('data', (chunk) => { data += chunk; });
      res.on('end', () => {
        const duration = Date.now() - startTime;
        let json = null;
        let isJson = false;
        try {
          json = JSON.parse(data);
          isJson = true;
        } catch {
          json = null;
          isJson = false;
        }

        resolve({
          status: res.statusCode,
          headers: res.headers,
          duration,
          data,
          json,
          isJson,
        });
      });
    });

    req.on('error', (err) => {
      resolve({
        status: 0,
        headers: {},
        duration: 0,
        data: err.message,
        json: null,
        isJson: false,
        error: err,
      });
    });

    if (requestBody) {
      req.write(requestBody);
    }
    req.end();
  });
}

function checkConsistency(res, allowRawCsv = false) {
  if (allowRawCsv && res.headers['content-type']?.includes('text/csv')) {
    return true;
  }
  if (!res.isJson || !res.json) {
    return false;
  }
  // Check for Stripe webhook exception
  if (res.json.received === true) {
    return true;
  }
  // Standard envelope check
  return typeof res.json.success === 'boolean' && typeof res.json.message === 'string';
}

async function runStep(category, name, method, endpoint, { body = null, tokenType = null, expectedStatus = [200, 201], allowRawCsv = false } = {}) {
  stats.total++;

  let token = null;
  if (tokenType === 'engineer') token = engineerToken;
  if (tokenType === 'admin') token = adminToken;

  const res = await apiRequest(endpoint, { method, body, token });
  const statusOk = Array.isArray(expectedStatus) ? expectedStatus.includes(res.status) : res.status === expectedStatus;
  const isConsistent = checkConsistency(res, allowRawCsv);

  if (statusOk) {
    stats.passed++;
  } else {
    stats.failed++;
  }

  if (isConsistent) {
    stats.consistentEnvelope++;
  } else {
    stats.inconsistentEnvelope++;
  }

  const iconStatus = statusOk ? '✅' : '❌';
  const iconEnvelope = isConsistent ? '⭐' : '⚠️';
  const statusStr = `${res.status}`.padEnd(4);
  const methodStr = method.padEnd(6);
  const timeStr = `${res.duration}ms`.padStart(7);

  console.log(`[${category.padEnd(26)}] ${iconStatus} ${methodStr} ${endpoint.padEnd(42)} ${statusStr} ${timeStr}  Envelope: ${iconEnvelope} ${isConsistent ? 'Consistent' : 'INCONSISTENT'}`);

  if (!statusOk || !isConsistent) {
    console.log(`     ↳ Response snippet:`, (res.json ? JSON.stringify(res.json) : res.data.substring(0, 150)));
  }

  return res;
}

async function runAll() {
  console.log(`\n--- 04 Authentication (Seed & Acquire Bearer Tokens) ---`);
  const engLoginRes = await runStep('04 Authentication', 'Engineer Login', 'POST', '/auth/engineer/login', {
    body: { email: 'dave@mcsnetwork.co.uk', password: 'Password123!' },
    expectedStatus: 200,
  });
  if (engLoginRes.json?.data?.token) {
    engineerToken = engLoginRes.json.data.token;
    console.log(`     🔑 Captured Engineer Token: ${engineerToken.substring(0, 15)}...`);
  }

  const adminLoginRes = await runStep('04 Authentication', 'Admin Login', 'POST', '/auth/admin/login', {
    body: { email: 'admin@mcsnetwork.co.uk', password: 'Password123!' },
    expectedStatus: 200,
  });
  if (adminLoginRes.json?.data?.token) {
    adminToken = adminLoginRes.json.data.token;
    console.log(`     🔑 Captured Admin Token: ${adminToken.substring(0, 15)}...`);
  }

  await runStep('04 Authentication', 'Engineer Me', 'GET', '/auth/engineer/me', { tokenType: 'engineer' });
  await runStep('04 Authentication', 'Admin Me', 'GET', '/auth/admin/me', { tokenType: 'admin' });

  console.log(`\n--- 01 Public & Marketing ---`);
  await runStep('01 Public & Marketing', 'Health Check', 'GET', '/health');
  await runStep('01 Public & Marketing', 'List Active Services', 'GET', '/services');
  await runStep('01 Public & Marketing', 'Get Service Detail (by ID)', 'GET', '/services/1');
  await runStep('01 Public & Marketing', 'Get Service Detail (by Slug)', 'GET', '/services/habitation-checks');
  await runStep('01 Public & Marketing', 'List News Articles', 'GET', '/news');
  await runStep('01 Public & Marketing', 'List News (Category by ID)', 'GET', '/news?category=1');
  await runStep('01 Public & Marketing', 'List News Categories', 'GET', '/news/categories');
  await runStep('01 Public & Marketing', 'Get News Article (by ID)', 'GET', '/news/1');
  await runStep('01 Public & Marketing', 'Get News Article (by Slug)', 'GET', '/news/why-annual-habitation-checks-are-critical');
  await runStep('01 Public & Marketing', 'Submit Contact Inquiry', 'POST', '/contact', {
    body: { name: 'Postman Tester', email: 'test@example.com', message: 'Testing contact inquiry.' },
    expectedStatus: [200, 201],
  });
  await runStep('01 Public & Marketing', 'Newsletter Subscribe', 'POST', '/newsletter/subscribe', {
    body: { email: `test-${Date.now()}@example.com` },
    expectedStatus: [200, 201],
  });
  const appRes = await runStep('01 Public & Marketing', 'Engineer Partnership Application', 'POST', '/engineers/apply', {
    body: {
      name: 'Sam Mobile Tech',
      email: `sam-${Date.now()}@example.com`,
      phone: '07700 900888',
      business_name: 'Sam Motorhome Services',
      postcode: 'LS1 1AA',
      service_radius_miles: 30,
      qualifications: ['Gas Safe', 'NCC'],
      experience_years: 5,
    },
    expectedStatus: [200, 201],
  });
  if (appRes.json?.data?.id) {
    testApplicationId = appRes.json.data.id;
  }

  console.log(`\n--- 02 Customer Booking Engine ---`);
  await runStep('02 Customer Booking Engine', 'Check Availability', 'POST', '/booking/check-availability', {
    body: { postcode: 'LS1 1AA', date: '2026-09-22' },
  });

  const draftRes = await runStep('02 Customer Booking Engine', 'Create Booking Draft', 'POST', '/bookings', {
    body: {
      service_ids: [1],
      customer_name: 'Emma Watson',
      customer_email: 'emma@example.com',
      customer_phone: '07700 900444',
      customer_address: '10 High Street',
      customer_city: 'Leeds',
      customer_postcode: 'LS1 1AA',
      preferred_date: '2026-09-25',
      preferred_time_slot: 'morning',
      vehicle_type: 'motorhome',
      vehicle_make: 'Auto-Trail',
      vehicle_model: 'Tracker',
      registration_number: 'YK23 XYZ',
    },
    expectedStatus: [200, 201],
  });
  if (draftRes.json?.data?.reference) {
    testBookingRef = draftRes.json.data.reference;
    console.log(`     📌 Captured Booking Reference: ${testBookingRef}`);
  }

  if (testBookingRef) {
    await runStep('02 Customer Booking Engine', 'Lookup Booking by Reference', 'GET', `/bookings/${testBookingRef}`);
  }
  await runStep('02 Customer Booking Engine', 'Lookup Booking by Numeric ID', 'GET', '/bookings/1');

  await runStep('02 Customer Booking Engine', 'Stripe Webhook Receiver', 'POST', '/webhooks/stripe', {
    body: {
      type: 'payment_intent.succeeded',
      data: { object: { id: 'pi_test_mock' } }
    },
    expectedStatus: 200,
  });

  console.log(`\n--- 03 Customer Reviews ---`);
  try {
    const { execSync } = await import('child_process');
    execSync(`php artisan tinker --execute="App\\Models\\Review::where('token', '${testReviewToken}')->update(['is_published' => false, 'published_at' => null, 'overall_rating' => null]);"`, { stdio: 'ignore' });
  } catch (e) {}

  let pendingReviewId = 3;
  await runStep('03 Customer Reviews', 'Verify Review (by Token)', 'GET', `/reviews/verify/${testReviewToken}`, {
    expectedStatus: 200,
  });
  await runStep('03 Customer Reviews', 'Verify Review (by ID)', 'GET', `/reviews/verify/${pendingReviewId}`, {
    expectedStatus: 200,
  });
  await runStep('03 Customer Reviews', 'Submit Customer Review', 'POST', '/reviews/submit', {
    body: {
      token: testReviewToken,
      overall_rating: 5,
      punctuality_rating: 5,
      quality_rating: 5,
      communication_rating: 5,
      comment: 'Superb work by Dave! Full checklist was completed thoroughly.',
    },
    expectedStatus: [200, 201],
  });

  console.log(`\n--- 05 Engineer Dashboard & Jobs ---`);
  await runStep('05 Engineer Dashboard', 'Dashboard KPIs', 'GET', '/engineer/dashboard', { tokenType: 'engineer' });
  await runStep('05 Engineer Dashboard', 'List Jobs (tab=new)', 'GET', '/engineer/jobs?tab=new', { tokenType: 'engineer' });
  await runStep('05 Engineer Dashboard', 'List Jobs (tab=accepted)', 'GET', '/engineer/jobs?tab=accepted', { tokenType: 'engineer' });
  await runStep('05 Engineer Dashboard', 'Get Job Detail (ID 1)', 'GET', '/engineer/jobs/1', { tokenType: 'engineer' });
  await runStep('05 Engineer Dashboard', 'Get Schedule & Hours', 'GET', '/engineer/schedule', { tokenType: 'engineer' });
  await runStep('05 Engineer Dashboard', 'Toggle Availability', 'PUT', '/engineer/availability', {
    tokenType: 'engineer',
    body: { is_available: true },
  });
  await runStep('05 Engineer Dashboard', 'Get Earnings Ledger', 'GET', '/engineer/earnings', { tokenType: 'engineer' });
  await runStep('05 Engineer Dashboard', 'List Payment Methods', 'GET', '/engineer/payment-methods', { tokenType: 'engineer' });
  await runStep('05 Engineer Dashboard', 'Get Profile', 'GET', '/engineer/profile', { tokenType: 'engineer' });

  console.log(`\n--- 06 Super Admin Operations ---`);
  await runStep('06 Super Admin', 'Platform Overview KPIs', 'GET', '/admin/overview', { tokenType: 'admin' });
  await runStep('06 Super Admin', 'List All Bookings', 'GET', '/admin/bookings', { tokenType: 'admin' });
  await runStep('06 Super Admin', 'Get Booking Detail (ID 1)', 'GET', '/admin/bookings/1', { tokenType: 'admin' });
  await runStep('06 Super Admin', 'List Engineers Roster', 'GET', '/admin/engineers', { tokenType: 'admin' });
  await runStep('06 Super Admin', 'Get Engineer Detail (ID 1)', 'GET', '/admin/engineers/1', { tokenType: 'admin' });
  await runStep('06 Super Admin', 'Update Engineer Status', 'PUT', '/admin/engineers/1/status', {
    tokenType: 'admin',
    body: { is_active: true },
  });
  await runStep('06 Super Admin', 'List Engineer Applications', 'GET', '/admin/applications', { tokenType: 'admin' });
  await runStep('06 Super Admin', 'List Services', 'GET', '/admin/services', { tokenType: 'admin' });
  await runStep('06 Super Admin', 'Get Service Detail (ID 1)', 'GET', '/admin/services/1', { tokenType: 'admin' });
  await runStep('06 Super Admin', 'List Payout Requests', 'GET', '/admin/payouts', { tokenType: 'admin' });
  await runStep('06 Super Admin', 'List News Categories', 'GET', '/admin/categories', { tokenType: 'admin' });
  await runStep('06 Super Admin', 'List News Articles', 'GET', '/admin/articles', { tokenType: 'admin' });
  await runStep('06 Super Admin', 'List Customer Inquiries', 'GET', '/admin/contacts', { tokenType: 'admin' });
  await runStep('06 Super Admin', 'List Subscribers', 'GET', '/admin/subscribers', { tokenType: 'admin' });
  await runStep('06 Super Admin', 'Export Subscribers CSV', 'GET', '/admin/subscribers/export', { tokenType: 'admin', allowRawCsv: true });

  console.log(`\n--- 07 Exception & Error Envelope Verification ---`);
  await runStep('07 Error Handling', '404 Route Not Found', 'GET', '/nonexistent-test-route-xyz', {
    expectedStatus: 404,
  });
  await runStep('07 Error Handling', '401 Unauthenticated', 'GET', '/engineer/dashboard', {
    tokenType: null,
    expectedStatus: 401,
  });
  await runStep('07 Error Handling', '403 Forbidden Role Guard', 'GET', '/admin/overview', {
    tokenType: 'engineer',
    expectedStatus: 403,
  });
  await runStep('07 Error Handling', '422 Validation Error', 'POST', '/contact', {
    body: {},
    expectedStatus: 422,
  });

  console.log(`\n======================================================`);
  console.log(`📊 FINAL TEST RUN RESULTS`);
  console.log(`======================================================`);
  console.log(`  Total Endpoints Tested:     ${stats.total}`);
  console.log(`  Passed (Expected Status):   ${stats.passed} (${Math.round((stats.passed / stats.total) * 100)}%)`);
  console.log(`  Failed:                     ${stats.failed}`);
  console.log(`  Consistent JSON Envelopes:  ${stats.consistentEnvelope} / ${stats.total} (${Math.round((stats.consistentEnvelope / stats.total) * 100)}%)`);
  console.log(`======================================================\n`);

  if (stats.failed > 0 || stats.inconsistentEnvelope > 0) {
    process.exit(1);
  } else {
    console.log(`🎉 ALL ENDPOINTS RETURNED HEALTHY, CONSISTENT RESULTS!\n`);
  }
}

runAll().catch((err) => {
  console.error('Fatal error during collection run:', err);
  process.exit(1);
});
