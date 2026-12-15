<?php

return [
    'excluded_ips' => array_values(array_filter(
        array_map('trim', explode(',', (string) env('ANALYTICS_EXCLUDED_IPS', ''))),
        fn (string $ip): bool => filter_var($ip, FILTER_VALIDATE_IP) !== false,
    )),
];
