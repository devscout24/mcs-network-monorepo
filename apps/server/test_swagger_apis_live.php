<?php

/**
 * Live Swagger API Verification Test Script
 * Tests live endpoints defined in docs/api-spec.json against running server (http://127.0.0.1:8000).
 */

$baseUrl = 'http://127.0.0.1:8000';

function sendReq($method, $path, $headers = [], $body = null) {
    global $baseUrl;
    $url = $baseUrl . $path;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_NOPROXY, '*');
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $h = array_merge(['Accept: application/json'], $headers);
    if ($body !== null) {
        $h[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, is_string($body) ? $body : json_encode($body));
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $h);
    
    $start = microtime(true);
    $raw = curl_exec($ch);
    $latency = round((microtime(true) - $start) * 1000, 1);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    return [
        'status' => $code,
        'latency' => $latency,
        'data' => json_decode($raw, true) ?: $raw
    ];
}

echo "========================================================================\n";
echo " MCS NETWORK — SWAGGER LIVE API VERIFICATION REPORT\n";
echo " Server Target: $baseUrl\n";
echo " Spec File: docs/api-spec.json\n";
echo "========================================================================\n\n";

// 1. Check Swagger UI and Spec JSON endpoints
$uiRes = sendReq('GET', '/docs');
$specRes = sendReq('GET', '/docs/api-spec.json');
$docsJsonRes = sendReq('GET', '/api/docs.json');

echo "--- SWAGGER DOCS & INFRASTRUCTURE ---\n";
printf("  [GET] %-30s -> HTTP %d (%s, %sms)\n", '/docs', $uiRes['status'], $uiRes['status'] === 200 ? 'Swagger UI Loaded' : 'FAIL', $uiRes['latency']);
printf("  [GET] %-30s -> HTTP %d (%s, %sms)\n", '/docs/api-spec.json', $specRes['status'], $specRes['status'] === 200 ? 'Spec Served' : 'FAIL', $specRes['latency']);
printf("  [GET] %-30s -> HTTP %d (%s, %sms)\n\n", '/api/docs.json', $docsJsonRes['status'], $docsJsonRes['status'] === 200 ? 'OpenAPI JSON Served' : 'FAIL', $docsJsonRes['latency']);

// 2. Obtain Auth Tokens
$engAuth = sendReq('POST', '/api/auth/engineer/login', [], [
    'email' => 'tom@mcsnetwork.co.uk',
    'password' => 'Password123!'
]);
$engToken = $engAuth['data']['data']['token'] ?? null;

$adminAuth = sendReq('POST', '/api/auth/admin/login', [], [
    'email' => 'admin@mcsnetwork.co.uk',
    'password' => 'Password123!'
]);
$adminToken = $adminAuth['data']['data']['token'] ?? null;

$engHeader = $engToken ? ["Authorization: Bearer $engToken"] : [];
$adminHeader = $adminToken ? ["Authorization: Bearer $adminToken"] : [];

// 3. Test Core Endpoints by Tag as documented in Swagger
$tests = [
    // Tag: 00 Health & Documentation
    ['GET', '/api/health', [], null, 'Health check status'],
    ['GET', '/api/health-check', [], null, 'Health check alias'],

    // Tag: 01 Public & Marketing
    ['GET', '/api/services', [], null, 'Public services catalog'],
    ['GET', '/api/services/habitation-checks', [], null, 'Service detail by slug'],
    ['GET', '/api/news', [], null, 'News articles list'],
    ['GET', '/api/news/categories', [], null, 'News categories taxonomy'],
    ['GET', '/api/news/featured', [], null, 'Featured news articles'],
    ['POST', '/api/contact', [], [
        'name' => 'Swagger Tester',
        'email' => 'tester@mcsnetwork.co.uk',
        'phone' => '07700 900888',
        'subject' => 'Swagger Test Verification',
        'message' => 'Automated test from Swagger API verification script.'
    ], 'Contact inquiry submission'],
    ['POST', '/api/newsletter/subscribe', [], ['email' => 'swagger_tester_' . time() . '@example.com'], 'Newsletter subscription'],
    ['GET', '/api/engineers/tom-mitchell', [], null, 'Public engineer profile'],
    ['GET', '/api/engineers/tom-mitchell/public-profile', [], null, 'Public engineer profile alias'],

    // Tag: 02 Customer Booking Engine
    ['POST', '/api/booking/check-availability', [], ['postcode' => 'LS1 1AA', 'date' => '2026-10-15'], 'Check availability (canonical)'],
    ['POST', '/api/check-availability', [], ['postcode' => 'LS1 1AA', 'date' => '2026-10-15'], 'Check availability (root alias)'],
    ['POST', '/api/bookings/check-availability', [], ['postcode' => 'LS1 1AA', 'date' => '2026-10-15'], 'Check availability (nested alias)'],
    ['POST', '/api/bookings', [], [
        'service_ids' => [1],
        'selectedDateId' => '2026-10-25',
        'selectedTimeSlotId' => 'Morning (08:00 - 12:00)',
        'customer' => [
            'name' => 'Swagger Verified Customer',
            'email' => 'swagger.customer@example.com',
            'phone' => '07700 900111'
        ],
        'location' => [
            'address' => '10 Innovation Way',
            'city' => 'Leeds',
            'postcode' => 'LS1 1AA'
        ],
        'vehicle' => [
            'type' => 'motorhome',
            'registration' => 'SW26 TST',
            'make' => 'Auto-Trail',
            'model' => 'Tracker',
            'year' => '2022',
            'locationType' => 'home'
        ]
    ], 'Create booking draft (nested payload)'],

    // Tag: 04 Authentication
    ['POST', '/api/auth/engineer/login', [], ['email' => 'tom@mcsnetwork.co.uk', 'password' => 'Password123!'], 'Engineer login canonical'],
    ['POST', '/api/engineers/login', [], ['email' => 'tom@mcsnetwork.co.uk', 'password' => 'Password123!'], 'Engineer login alias'],
    ['POST', '/api/login', [], ['email' => 'tom@mcsnetwork.co.uk', 'password' => 'Password123!'], 'Root login alias'],
    ['GET', '/api/auth/engineer/me', $engHeader, null, 'Engineer auth self inspection'],
    ['POST', '/api/auth/admin/login', [], ['email' => 'admin@mcsnetwork.co.uk', 'password' => 'Password123!'], 'Admin login canonical'],
    ['GET', '/api/auth/admin/me', $adminHeader, null, 'Admin auth self inspection'],

    // Tag: 05 Engineer Dashboard & Jobs
    ['GET', '/api/engineer/dashboard', $engHeader, null, 'Engineer dashboard KPIs'],
    ['GET', '/api/engineer/jobs?tab=new', $engHeader, null, 'Engineer new jobs list'],
    ['GET', '/api/engineer/jobs?tab=accepted', $engHeader, null, 'Engineer accepted jobs list'],
    ['GET', '/api/engineer/schedule', $engHeader, null, 'Engineer schedule & hours'],
    ['PUT', '/api/engineer/availability', $engHeader, ['is_available' => true], 'Engineer live availability toggle'],
    ['GET', '/api/engineer/earnings', $engHeader, null, 'Engineer earnings & ledger'],
    ['GET', '/api/engineer/payment-methods', $engHeader, null, 'Engineer saved bank accounts'],
    ['GET', '/api/engineer/payouts', $engHeader, null, 'Engineer payout history'],
    ['GET', '/api/engineer/profile', $engHeader, null, 'Engineer profile details'],
    ['GET', '/api/engineer/booking-link', $engHeader, null, 'Engineer direct booking link'],

    // Tag: 06 Super Admin Operations
    ['GET', '/api/admin/overview', $adminHeader, null, 'Admin platform overview KPIs'],
    ['GET', '/api/admin/bookings', $adminHeader, null, 'Admin bookings management list'],
    ['GET', '/api/admin/engineers', $adminHeader, null, 'Admin engineers roster'],
    ['GET', '/api/admin/applications', $adminHeader, null, 'Admin partner applications'],
    ['GET', '/api/admin/services', $adminHeader, null, 'Admin services catalog'],
    ['GET', '/api/admin/payouts', $adminHeader, null, 'Admin payout requests'],
    ['GET', '/api/admin/categories', $adminHeader, null, 'Admin news categories'],
    ['GET', '/api/admin/articles', $adminHeader, null, 'Admin articles list'],
    ['GET', '/api/admin/contacts', $adminHeader, null, 'Admin contact inquiries'],
    ['GET', '/api/admin/subscribers', $adminHeader, null, 'Admin newsletter subscribers'],
    ['GET', '/api/admin/jobs', $adminHeader, null, 'Admin jobs lifecycle roster'],
    ['GET', '/api/admin/reviews', $adminHeader, null, 'Admin customer reviews queue'],
    ['GET', '/api/admin/settings', $adminHeader, null, 'Admin platform settings']
];

echo "--- EXECUTING SWAGGER DOCUMENTED ENDPOINTS ---\n";
printf("%-6s | %-44s | %-6s | %-8s | %-6s\n", "METHOD", "ENDPOINT", "STATUS", "LATENCY", "RESULT");
echo str_repeat("-", 80) . "\n";

$passCount = 0;
$failCount = 0;

foreach ($tests as $t) {
    list($method, $path, $headers, $body, $desc) = $t;
    $res = sendReq($method, $path, $headers, $body);
    $isSuccess = ($res['status'] >= 200 && $res['status'] < 300);
    
    if ($isSuccess) {
        $passCount++;
        $statusStr = $res['status'] . ' OK';
        $resultStr = 'PASS';
    } else {
        $failCount++;
        $statusStr = $res['status'];
        $resultStr = 'FAIL';
    }
    
    printf("%-6s | %-44s | %-6s | %-6sms | %-6s\n", $method, $path, $statusStr, $res['latency'], $resultStr);
}

echo str_repeat("=", 80) . "\n";
echo "SWAGGER API VERIFICATION SUMMARY:\n";
echo "  Total Endpoints Tested: " . count($tests) . "\n";
echo "  Passed (2xx):           $passCount (" . round(($passCount / count($tests)) * 100, 1) . "%)\n";
echo "  Failed:                 $failCount\n";
echo "  Swagger UI URL:         $baseUrl/docs\n";
echo "  Swagger Spec URL:       $baseUrl/docs/api-spec.json\n";
echo "========================================================================\n";
