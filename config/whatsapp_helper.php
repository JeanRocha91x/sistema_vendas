<?php
function formatPhoneForWa(?string $phone, string $defaultCountryCode = '351'): ?string
{
    if (!$phone) return null;
    $digits = preg_replace('/\D+/', '', $phone);
    if (!$digits) return null;
    if (strpos($digits, $defaultCountryCode) === 0) {
        return $digits;
    }
    if (strpos($digits, '00') === 0) {
        $digits = substr($digits, 2);
    }
    if (strlen($digits) == 9) {
        $digits = $defaultCountryCode . $digits;
    }
    return $digits;
}
