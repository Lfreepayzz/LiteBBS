
LiteBBS是一个轻量 博客/论坛程序，提供主题与回复、分区管理、内容审核、审计日志、主题和插件扩展能力。

LiteBLOG仓库合并公告，以后统一使用这个仓库  https://github.com/Lfreepayzz/LiteBBS

重大改版：升级以后数据库配置文件夹private修改为database ，database必须包含最新数据库，后台升级数据库


## 演示

[论坛演示地址](https://bolgk.eu.org/)

[博客演示地址](https://forum.lxi.be/)


## 优点
- 体积极小，极致轻量化：源码仅  100KB左右，没有大量冗余代码、臃肿依赖包，
- 占用资源极低。  访问速度快：低配虚拟主机、小服务器也能流畅跑，负载压力小。
- 部署简单：PHP+MySQL  环境要求低，上传源码、即可快速搭建，上手门槛低。
- 支持模板  +  扩展机制：自带模板管理、扩展接口，方便改界面、按需加功能，不用改动核心代码。
- 开源：源码开放、私有化部署，数据自己掌控，  界面清爽简约：原生适配移动端，没有繁杂多余组件。   


## 截图

![LiteBBS Screenshot 1](https://raw.githubusercontent.com/Lfreepayzz/LiteBBS/refs/heads/main/img/1.png)

![LiteBBS Screenshot 2](https://raw.githubusercontent.com/Lfreepayzz/LiteBBS/refs/heads/main/img/2.png)

![LiteBBS Screenshot 2](https://raw.githubusercontent.com/Lfreepayzz/LiteBBS/refs/heads/main/img/3.png)

## 功能

- 文章主题、回复、编辑与分页
- 可见/隐藏分区及排序管理
- 管理员后台：内容、用户、分区、模板、插件、扩展审核、审计与站点设置
- 登录会话、CSRF 防护、HTTPS 来源校验和操作审计
- Markdown 安全转义渲染
- 文件缓存与主题、分区、主题列表缓存失效
- 内部扩展市场的结构校验、签名清单和审核流程
- 固定 GitHub 官方仓库更新检查与确认式程序更新

## 环境要求

- PHP 8.1 或更高版本
- MySQL 8.0+ 或 MariaDB 10.6+
- PHP 扩展：`pdo_mysql`、`mbstring`、`json`、`fileinfo`、`zip`
- 扩展市场清单签名需要 `openssl`。在线更新通过 PHP 的 HTTPS 流读取 GitHub，需启用 `allow_url_fopen` 和 OpenSSL 支持。
- HTTP 或 HTTPS Web 站点（生产环境建议使用 HTTPS）

## 安装

1. 将本项目文件上传到网站程序目录。
2. 确认 PHP Web 进程可写入 `private/` 和 `cache/`。启用上传或扩展市场时，也要分别赋予 `uploads/` 或 `market-packages/` 写权限。
3. 在数据库面板创建空数据库和独立数据库用户，并授予建表所需权限。
4. 配置 Apache `.htaccess` 或参考 `nginx.conf.example` 配置 Nginx。
5. 在 PHP Web 进程的环境中临时设置 `LITEBBS_INSTALL_SECRET`。使用 `php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'` 生成独立的 64 位小写十六进制密钥。使用 PHP-FPM 时，通过对应进程池的环境配置传入密钥并重新加载进程池。
6. 通过 HTTPS 访问安装页面，在浏览器认证提示中输入用户名 `installer`，密码使用上一步生成的密钥。站点 URL 可留空，填写时支持 HTTP 或 HTTPS。

```text
https://example.com/install
```

仓库提供的路由示例和页面链接以站点根路径为基准，建议使用独立域名或子域名部署。


## 后台管理

管理员登录后访问：

```text
/admin
```

后台使用固定系统布局，不依赖前台主题。后台可管理：

- 主题与回复内容
- 用户角色和状态
- 讨论分区
- 模板和插件
- 扩展审核
- 官方更新检查
- 审计日志
- 站点设置

## 程序更新

程序更新源固定为：

```text
https://github.com/Lfreepayzz/LiteBBS
```
