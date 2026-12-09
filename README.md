本插件用于禅道支持基于OpenID Connect的SSO登录。   
在禅道开源版18.8、21.4、21.7.8及Keycloak 23.0.7上验证通过。

使用方法（以Keycloak为例）：
1. 在Keycloak的Clients页面中添加新的OpenID Connect类型的client。例如：   
![img.jpg](images/img.jpg)
2. 在新创建的client中拿到secret：   
![img_1.jpg](images/img_1.jpg)
3. 在Keycloak的Realm roles页面添加新的角色：`zentao_admin`。并将希望登录禅道后自动赋予管理员角色的用户关联到该角色上，注：只有在禅道中新创建用户时才会自动赋予管理员角色。
4. 在本项目的release页面下载最新插件安装包。
5. 使用本地管理员登录禅道，并使用禅道的插件本地安装功能安装本插件。
6. 编辑文件`extension/pkg/oidc/config/ext/oidc.php`:   
![img_2.jpg](images/img_2.jpg)
7. 缺省情况下，禅道是使用传统的GET请求方式，这种方式不允许URL参数中包含字符`:`，和OpenID Connect Authentication Response中的iss参数冲突。有两种解决方案：
    * 编辑`config/my.php`文件并修改以下选项:   
    ```$config->requestType     = 'PATH_INFO';```
    * 将Keycloak中client的advanced选项中的`Exclude Issuer From Authentication Response`选项打开。   
   ![img.jpg](images/img_3.jpg)
8. 重启禅道后，点击`单点登录`按钮，在Keycloak中输入账号登录。

### 回调地址

在OIDC提供商中登记的回调地址必须与禅道插件实际发送的地址完全一致，且不要包含查询参数。例如：

```text
http://zentao.example.com/oidc-login.html
```

插件会把登录前的站内页面保存在会话中，认证成功后恢复跳转，不再把`referer`拼接到`redirect_uri`。

### 角色声明

管理员角色依次从Access Token和UserInfo中的`realm_access.roles`、`roles`、`groups`读取。认证服务不提供角色声明时，用户按普通用户处理，不会因为缺少`realm_access`而中断登录。

### 退出登录

登录成功后插件会保存ID Token。退出禅道时，插件通过OIDC Discovery找到`end_session_endpoint`，携带`id_token_hint`完成RP-Initiated Logout。使用pub-auth时会同时撤销当前浏览器的SSO会话及其派生令牌，再次登录需要重新认证。

如需覆盖自动发现结果，可在配置文件中设置：

```php
$config->oidc->endSessionEndpoint = 'http://47.111.10.95/autoBidder/auth/oauth2/logout';
$config->oidc->postLogoutRedirectUri = 'http://47.111.10.95:8083/user-login.html';
```
