<?php

require_once __DIR__ . '/bootstrap.php';

function stripe_secret_key()
{
    $key = getenv('STRIPE_SECRET_KEY');
    if (!$key) {
        throw new RuntimeException('Stripe is not configured.');
    }

    return $key;
}

function stripe_api_request($method, $path, $parameters = [], $idempotencyKey = null)
{
    $url = 'https://api.stripe.com' . $path;
    $curl = curl_init($url);
    if ($curl === false) {
        throw new RuntimeException('Could not initialize payment request.');
    }

    $headers = ['Content-Type: application/x-www-form-urlencoded'];
    if ($idempotencyKey !== null) {
        $headers[] = 'Idempotency-Key: ' . $idempotencyKey;
    }

    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_USERPWD => stripe_secret_key() . ':',
        CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => $headers,
    ];

    if ($method === 'POST') {
        $options[CURLOPT_POSTFIELDS] = http_build_query($parameters);
    }

    curl_setopt_array($curl, $options);
    $body = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);

    if ($body === false) {
        error_log('Stripe connection failed: ' . $error);
        throw new RuntimeException('Payment provider is temporarily unavailable.');
    }

    $response = json_decode($body, true);
    if ($status < 200 || $status >= 300 || !is_array($response)) {
        error_log('Stripe API returned HTTP ' . $status . '.');
        throw new RuntimeException('Payment provider rejected the request.');
    }

    return $response;
}

function stripe_webhook_event($payload, $signatureHeader)
{
    $secret = getenv('STRIPE_WEBHOOK_SECRET');
    if (!$secret || !$signatureHeader || $payload === '' || strlen($payload) > 1000000) {
        throw new RuntimeException('Stripe webhook is not configured.');
    }

    $timestamp = null;
    $signatures = [];
    foreach (explode(',', $signatureHeader) as $component) {
        $parts = explode('=', trim($component), 2);
        if (count($parts) !== 2) {
            continue;
        }
        if ($parts[0] === 't') {
            $timestamp = $parts[1];
        } elseif ($parts[0] === 'v1') {
            $signatures[] = $parts[1];
        }
    }

    if ($timestamp === null || !ctype_digit($timestamp) || abs(time() - (int) $timestamp) > 300) {
        throw new RuntimeException('Invalid Stripe webhook timestamp.');
    }

    $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
    $valid = false;
    foreach ($signatures as $signature) {
        if (hash_equals($expected, $signature)) {
            $valid = true;
            break;
        }
    }
    if (!$valid) {
        throw new RuntimeException('Invalid Stripe webhook signature.');
    }

    $event = json_decode($payload, true);
    if (!is_array($event) || empty($event['type']) || empty($event['data']['object'])) {
        throw new RuntimeException('Invalid Stripe webhook payload.');
    }

    return $event;
}
