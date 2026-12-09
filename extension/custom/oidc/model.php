<?php

class oidcModel extends model
{
    /**
     * Collect supported role/group claims without requiring one specific IdP.
     *
     * @param mixed $accessToken
     * @param mixed $userInfo
     * @return array
     */
    public static function getRoles($accessToken, $userInfo = null): array
    {
        $roles = array();
        foreach(array($accessToken, $userInfo) as $claims)
        {
            if (!is_object($claims))
            {
                continue;
            }
            if (isset($claims->realm_access->roles) && is_array($claims->realm_access->roles))
            {
                foreach($claims->realm_access->roles as $role) $roles[] = $role;
            }
            foreach(array('roles', 'groups') as $claimName)
            {
                if (isset($claims->$claimName) && is_array($claims->$claimName))
                {
                    foreach($claims->$claimName as $role) $roles[] = $role;
                }
            }
        }

        $roles = array_filter($roles, function($role) {
            return is_string($role) && $role !== '';
        });
        return array_values(array_unique($roles));
    }

    /**
     * Resolve the stable account name across Keycloak and generic OIDC claims.
     *
     * @param mixed $userInfo
     * @param mixed $accessToken
     * @return string
     */
    public static function getAccount($userInfo, $accessToken = null): string
    {
        $candidates = array(
            self::claim($userInfo, 'preferred_username'),
            self::claim($accessToken, 'preferred_username'),
            self::claim($userInfo, 'uname'),
            self::claim($accessToken, 'uname'),
            self::claim($userInfo, 'name'),
            self::claim($userInfo, 'sub'),
        );
        foreach($candidates as $candidate)
        {
            $candidate = trim($candidate);
            if ($candidate !== '') return $candidate;
        }
        return '';
    }

    /**
     * Check whether the current request is an OIDC authorization callback.
     *
     * @param array $request
     * @return bool
     */
    public static function isCallbackRequest($request): bool
    {
        return isset($request['code']) || isset($request['error']);
    }

    /**
     * Keep only a same-site absolute path for post-login navigation.
     *
     * @param mixed $referer
     * @return string
     */
    public static function normalizeReturnPath($referer): string
    {
        if (!is_string($referer))
        {
            return '';
        }
        if (preg_match('/[\x00-\x1F\x7F]/', $referer))
        {
            return '';
        }

        $referer = trim($referer);
        if ($referer === '')
        {
            return '';
        }
        if (substr($referer, 0, 2) === '//')
        {
            return '';
        }

        $path = parse_url($referer, PHP_URL_PATH);
        if (!is_string($path) || $path === '' || $path[0] !== '/')
        {
            return '';
        }
        if (substr($path, 0, 2) === '//'
            || strpos($path, '\\') !== false
            || preg_match('/%(?:2f|5c)/i', $path))
        {
            return '';
        }

        return $path;
    }

    /**
     * Read one string claim from an object.
     *
     * @param mixed $claims
     * @param string $name
     * @return string
     */
    private static function claim($claims, $name): string
    {
        if (!is_object($claims) || !isset($claims->$name) || !is_string($claims->$name))
        {
            return '';
        }
        return $claims->$name;
    }

    /**
     * Get bind user.
     *
     * @param string $account
     * @access public
     * @return object
     */
    public function getBindUser($account)
    {
        return $this->dao->select('*')->from(TABLE_USER)
            ->where('account')->eq($account)
            ->andWhere('deleted')->eq('0')
            ->fetch();
    }

    /*
     *生成随机密码 ,pw_length 密码长度
     */
    function create_password($pw_length = 8): string
    {
        $randpwd = '';
        for ($i = 0; $i < $pw_length; $i++) {
            $randpwd .= chr(mt_rand(33, 126));
        }
        return $randpwd;
    }

    /**
     * Create a user
     *
     * @access public
     * @return void
     */
    public function createUser($newUser)
    {
        $user = $this->dao->select('*')->from(TABLE_USER)
            ->where('account')->eq($newUser->account)
            ->andWhere('deleted')->eq('1')
            ->fetch();
        if ($user) {
            error_log("A deleted user exist, remove it.");
            $this->dao->delete()->from(TABLE_USER)->where('account')->eq($newUser->account)->exec();
            $this->dao->delete()->from(TABLE_USERGROUP)->where('account')->eq($newUser->account)->exec();
        }

        $user = new stdclass();
        $user->account = $newUser->account;
        $user->realname = $newUser->name;
        $user->email = $newUser->email;
        $user->password = md5($this->create_password(12)); //随机生成12位密码长度
        $user->deleted = '0';
        $this->dao->insert(TABLE_USER)->data($user)->autoCheck()->exec();
        if (dao::isError()) {
            error_log(dao::getError());
            return;
        }

        //将用户加到默认组
        $group = new stdClass();
        $group->account = $user->account;
        if ($newUser->isAdmin) {
            $group->group = 1; //加到admin组
        } else {
            $group->group = 10; //默认加到Others组
        }

        $this->dao->replace(TABLE_USERGROUP)->data($group)->exec();
        if (dao::isError()) {
            error_log(dao::getError());
            return;
        }
    }
}
