<?php
/**
 * Razorpay Payment Gateway & New Patient Consultation Fee Configuration
 *
 * Paste your Razorpay API keys directly below (from Razorpay Dashboard ->
 * Account & Settings -> API Keys) OR set RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET
 * as environment variables on live hosting (e.g. Render).
 */

declare(strict_types=1);

if (!defined('CONSULTATION_FEE_ENABLED')) {
    define('CONSULTATION_FEE_ENABLED', true);
}
if (!defined('CONSULTATION_FEE_INR')) {
    $envFee = getenv('CONSULTATION_FEE_INR');
    define('CONSULTATION_FEE_INR', ($envFee !== false && trim($envFee) !== '') ? max(0, (int) $envFee) : 300);
}
if (!defined('CLINIC_UPI_ID')) {
    define('CLINIC_UPI_ID', getenv('CLINIC_UPI_ID') ?: '9028614191@upi');
}
if (!defined('RAZORPAY_KEY_ID')) {
    // Enter your Razorpay Key ID here (e.g., 'rzp_test_xxxxxxxxxxxxxx' or 'rzp_live_xxxxxxxxxxxxxx')
    define('RAZORPAY_KEY_ID', getenv('RAZORPAY_KEY_ID') ?: '');
}
if (!defined('RAZORPAY_KEY_SECRET')) {
    // Enter your Razorpay Key Secret here for server-side Order creation & signature verification
    define('RAZORPAY_KEY_SECRET', getenv('RAZORPAY_KEY_SECRET') ?: '');
}
if (!defined('RAZORPAY_PAGE_URL')) {
    // Optional hosted Razorpay Payment Page URL (e.g., 'https://pages.razorpay.com/your-clinic')
    define('RAZORPAY_PAGE_URL', getenv('RAZORPAY_PAGE_URL') ?: '');
}
