<img src="https://avatars.githubusercontent.com/u/56885001?s=200&v=4" alt="logo" width="130" height="130" align="right"/>

[![](https://img.shields.io/badge/TgChat-@UnOfficialV2board讨论-blue.svg)](https://t.me/unofficialV2board)

## 本分支支持的后端
 - [修改版V2bX](https://github.com/wyx2685/V2bX)
 - [v2node](https://github.com/wyx2685/v2node)

## 原版迁移步骤

按以下步骤进行面板代码文件迁移：

    git remote set-url origin https://github.com/wyx2685/v2board  
    git checkout master  
    ./update.sh  


按以下步骤配置缓存驱动为redis，然后刷新设置缓存，重启队列:

    sed -i 's/^CACHE_DRIVER=.*/CACHE_DRIVER=redis/' .env
    php artisan config:clear
    php artisan config:cache
    php artisan horizon:terminate

最后进入后台重新保存主题： 主题配置-选择default主题-主题设置-确定保存

## AppleIDAuto 共享账号集成（知识库文档）

支持在知识库文章中动态拉取 [AppleIDAuto](https://github.com/loadinghtml/appleidauto) 的 `/shareapi/` 共享账号信息（仅当文章正文包含 `{{apple_` 占位符时触发请求，不影响普通文档加载）。

### 1. 配置 `.env`

```ini
# AppleIDAuto 分享 API 地址（若分享页设置了密码，在末尾追加 /密码）
APPLEAUTO_SHARE_URL=https://appleid.example.com/shareapi/your-share-code
# 请求 Origin（留空默认读取站点的 app_url；需加入 AppleIDAuto 对应分享页的「分享API域名白名单」）
APPLEAUTO_SHARE_ORIGIN=https://panel.example.com
```

修改后刷新配置缓存：

```bash
php artisan config:clear
php artisan config:cache
```

### 2. 知识库占位符

在知识库文章正文中插入以下占位符（`0` 表示第 1 个账号，多账号依次使用 `1`、`2`...）：

- `{{apple_id0}}`：Apple ID 账号
- `{{apple_pw0}}`：Apple ID 密码（冷却中/单禁/异常时自动隐藏密码并显示中文提示）
- `{{apple_status0}}`：账号状态（`正常` / `冷却中` / `App Store 已禁用` / `维护中`）
- `{{apple_time0}}`：上次检测时间
- `{{apple_remark0}}`：前端备注（如使用注意事项）

> 建议搭配 V2Board 现有的 `<!--access start--> ... <!--access end-->` 权限标签使用，仅对有效订阅用户展示共享账号。

# **V2Board**

- PHP7.3+
- Composer
- MySQL5.5+
- Redis
- Laravel

## Document
[Click](https://v2board.com)

## Sponsors
Thanks to the open source project license provided by [Jetbrains](https://www.jetbrains.com/)

## Community
🔔Telegram Group: [@unofficialV2board](https://t.me/unofficialV2board)  

## How to Feedback
Follow the template in the issue to submit your question correctly, and we will have someone follow up with you.
