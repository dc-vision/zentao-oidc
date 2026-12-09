<?php

class oidcLogoutHelper
{
    /**
     * Build an RP-Initiated Logout URL.
     *
     * @param string $endpoint
     * @param string $idToken
     * @param string $postLogoutRedirectUri
     * @return string
     */
    public static function buildUrl($endpoint, $idToken, $postLogoutRedirectUri = ''): string
    {
        if (!self::isHttpUrl($endpoint))
        {
            return '';
        }

        $params = array();
        if (is_string($idToken) && trim($idToken) !== '')
        {
            $params['id_token_hint'] = trim($idToken);
        }
        if (is_string($postLogoutRedirectUri) && trim($postLogoutRedirectUri) !== '')
        {
            $postLogoutRedirectUri = trim($postLogoutRedirectUri);
            if (!self::isHttpUrl($postLogoutRedirectUri))
            {
                return '';
            }
            $params['post_logout_redirect_uri'] = $postLogoutRedirectUri;
        }
        if (empty($params))
        {
            return $endpoint;
        }

        $separator = strpos($endpoint, '?') === false ? '?' : '&';
        return $endpoint . $separator . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Discover the provider end-session endpoint.
     *
     * @param string $providerUrl
     * @param bool $disableSSLVerify
     * @return string
     */
    public static function discoverEndSessionEndpoint($providerUrl, $disableSSLVerify = false): string
    {
        if (!self::isHttpUrl($providerUrl) || !function_exists('curl_init'))
        {
            return '';
        }

        $providerUrl = rtrim(trim($providerUrl), '/');
        $handle = curl_init($providerUrl . '/.well-known/openid-configuration');
        if ($handle === false)
        {
            return '';
        }

        curl_setopt_array($handle, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_USERAGENT => 'zentao-oidc-logout',
            CURLOPT_HTTPHEADER => array('Accept: application/json'),
        ));
        if ($disableSSLVerify)
        {
            curl_setopt($handle, CURLOPT_SSL_VERIFYHOST, 0);
            curl_setopt($handle, CURLOPT_SSL_VERIFYPEER, false);
        }

        $body = curl_exec($handle);
        $status = (int)curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);
        if ($status < 200 || $status >= 300 || !is_string($body))
        {
            return '';
        }

        $metadata = json_decode($body);
        if (!is_object($metadata) || empty($metadata->end_session_endpoint))
        {
            return '';
        }
        return self::isHttpUrl($metadata->end_session_endpoint) ? $metadata->end_session_endpoint : '';
    }

    /**
     * Validate an absolute HTTP(S) URL.
     *
     * @param mixed $url
     * @return bool
     */
    public static function isHttpUrl($url): bool
    {
        if (!is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false)
        {
            return false;
        }
        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        return $scheme === 'http' || $scheme === 'https';
    }
}
