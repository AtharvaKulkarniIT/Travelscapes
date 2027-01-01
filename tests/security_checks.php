<?php

require_once __DIR__ . '/../includes/stripe.php';

$validLocalPath = '/bookingform.php?hotel_id=1';
if (local_redirect_target($validLocalPath) !== $validLocalPath) {
    throw new RuntimeException('A valid local redirect was rejected.');
}
foreach (['https://evil.example', '//evil.example', "/\\evil.example", "/login.php\r\nLocation: https://evil.example"] as $invalidTarget) {
    if (local_redirect_target($invalidTarget) !== app_url('cities.php')) {
        throw new RuntimeException('An unsafe redirect target was accepted.');
    }
}

putenv('STRIPE_WEBHOOK_SECRET=whsec_ci_test');
$payload = json_encode([
    'id' => 'evt_ci_test',
    'type' => 'checkout.session.completed',
    'data' => ['object' => ['id' => 'cs_test_ci']],
]);
$timestamp = (string) time();
$signature = hash_hmac('sha256', $timestamp . '.' . $payload, 'whsec_ci_test');
$event = stripe_webhook_event($payload, 't=' . $timestamp . ',v1=' . $signature);
if ($event['id'] !== 'evt_ci_test') {
    throw new RuntimeException('Valid Stripe webhook signature was not accepted.');
}

$rejectedTamperedPayload = false;
try {
    stripe_webhook_event($payload . ' ', 't=' . $timestamp . ',v1=' . $signature);
} catch (RuntimeException $exception) {
    $rejectedTamperedPayload = true;
}
if (!$rejectedTamperedPayload) {
    throw new RuntimeException('Tampered Stripe webhook payload was accepted.');
}

$staleTimestamp = (string) (time() - 301);
$staleSignature = hash_hmac('sha256', $staleTimestamp . '.' . $payload, 'whsec_ci_test');
$rejectedStaleTimestamp = false;
try {
    stripe_webhook_event($payload, 't=' . $staleTimestamp . ',v1=' . $staleSignature);
} catch (RuntimeException $exception) {
    $rejectedStaleTimestamp = true;
}
if (!$rejectedStaleTimestamp) {
    throw new RuntimeException('Stale Stripe webhook signature was accepted.');
}

echo "Stripe webhook signature checks passed.\n";
