<?php
require __DIR__ . '/../extension/custom/oidc/lib/logout.php';

$url = oidcLogoutHelper::buildUrl(
    'http://47.111.10.95/autoBidder/auth/oauth2/logout',
    'header.payload.signature',
    'http://47.111.10.95:8083/user-login.html'
);
parse_str((string)parse_url($url, PHP_URL_QUERY), $query);
if (parse_url($url, PHP_URL_PATH) !== '/autoBidder/auth/oauth2/logout'
    || $query['id_token_hint'] !== 'header.payload.signature'
    || $query['post_logout_redirect_uri'] !== 'http://47.111.10.95:8083/user-login.html') {
    fwrite(STDERR, "logout URL test failed\n");
    exit(1);
}

$url = oidcLogoutHelper::buildUrl('https://id.example/logout?tenant=a', 'token', '');
if ($url !== 'https://id.example/logout?tenant=a&id_token_hint=token') {
    fwrite(STDERR, "existing query test failed\n");
    exit(1);
}

if (oidcLogoutHelper::buildUrl('/relative', 'token', '') !== '') {
    fwrite(STDERR, "relative endpoint should be rejected\n");
    exit(1);
}
if (oidcLogoutHelper::buildUrl('https://id.example/logout', 'token', 'javascript:alert(1)') !== '') {
    fwrite(STDERR, "unsafe redirect should be rejected\n");
    exit(1);
}

echo "logout tests passed\n";
