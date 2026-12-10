<?php
return [
    // Désactivé par défaut : accès direct après inscription, sans SMTP.
    // Activer en production après configuration d'un transport mail fonctionnel.
    'require_email_verification' => env('QR_REQUIRE_EMAIL_VERIFICATION', false),
    // Opt-in: IP addresses are shared with IPinfo only when a token is configured.
    'ipinfo_token' => env('QR_IPINFO_TOKEN'),
    // Enable only when requests come exclusively through a trusted Cloudflare proxy.
    'trust_cf_country' => env('QR_TRUST_CF_COUNTRY', false),
];
