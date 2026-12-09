<?php
class myUser extends user
{
    public function logout($referer = '')
    {
        $idToken = isset($_SESSION['zentaoOidcIdToken']) ? $_SESSION['zentaoOidcIdToken'] : '';
        $providerUrl = isset($_SESSION['zentaoOidcProviderURL']) ? $_SESSION['zentaoOidcProviderURL'] : '';
        $loginUrl = common::getSysURL() . inlink('login');

        $postLogoutRedirectUri = !empty($this->config->oidc->postLogoutRedirectUri)
            ? trim($this->config->oidc->postLogoutRedirectUri)
            : $loginUrl;
        $endSessionEndpoint = !empty($this->config->oidc->endSessionEndpoint)
            ? trim($this->config->oidc->endSessionEndpoint)
            : '';

        $logoutUrl = '';
        $helperFile = $this->app->getExtensionRoot() . 'custom/oidc/lib/logout.php';
        if (!empty($idToken) && file_exists($helperFile))
        {
            require_once $helperFile;
            if ($endSessionEndpoint === '')
            {
                $endSessionEndpoint = oidcLogoutHelper::discoverEndSessionEndpoint(
                    $providerUrl,
                    !empty($this->config->oidc->disableSSLVerify)
                );
            }
            $logoutUrl = oidcLogoutHelper::buildUrl($endSessionEndpoint, $idToken, $postLogoutRedirectUri);
        }
        if ($logoutUrl === '') $logoutUrl = $loginUrl;

        if(!empty($this->app->user->id)) $this->loadModel('action')->create('user', (int)$this->app->user->id, 'logout');

        helper::setcookie('za',  '', time() - 3600);
        helper::setcookie('zp',  '', time() - 3600);
        helper::setcookie('tab', '', time() - 3600);
        helper::setcookie('logout', '1', 0);

        $_SESSION = array();
        if (function_exists('session_status') and session_status() === PHP_SESSION_ACTIVE) session_destroy();

        return $this->send(array(
            'result' => 'success',
            'status' => 'success',
            'load' => $logoutUrl,
            'locate' => $logoutUrl,
        ));
    }
}
