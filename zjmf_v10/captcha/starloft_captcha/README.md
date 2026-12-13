# StarLoft 行为验证码插件（智简魔方业务系统 v10）

## 插件简介

对接「星楼网络」行为验证码的验证码插件，适用于**智简魔方业务系统 v10**，按 v10「验证码接口」规范实现，通过框架原生插件机制接入（`插件 → 验证码接口`），**无需替换或修改任何核心文件**。

- 前端：由创蓝 253 提供的 `TJCaptcha` SDK 弹出验证框，取得 `ticket` 与 `randstr`。
- 服务端：插件调用星楼网络 `POST /v2/captcha/verify` 完成票据校验，校验通过才放行。
- 平台 API 域名：`api.starloft.cn`（可在插件配置中修改）。

## 功能特性

- ✅ 两种组件形态：客户中心（`StarloftCaptchaDescribe`，打开即弹出）与后台登录（`StarloftCaptchaDescribeAdmin`，「立即验证」按钮）。
- ✅ 服务端票据校验：`StarloftCaptchaVerify`，返回 `['status' => 200|400, 'msg' => ...]`，与官方验证码插件同一契约。
- ✅ HMAC-SHA256 v2 签名（含方法、路径、时间戳、nonce 与正文摘要）。
- ✅ 客户端类型 / 应用场景 / 验证方式可配，须与控制台创建验证 ID 时的组合一致。
- ✅ 校验失败按平台返回原因提示（票据过期、重复校验、`randstr` 不匹配等）。
- ✅ 配置缺失（未填 API 密钥或验证 ID）时给出明确提示，不产生误放行。

## 目录结构

```
starloft_captcha/
├── StarloftCaptcha.php              # 插件入口（命名空间 captcha\starloft_captcha）
├── config.php                       # 后台插件配置表单
├── config/
│   └── config.php                   # 运行时默认值（后台值优先）
├── logic/
│   └── StarloftCaptchaLogic.php     # 前端组件输出 + 平台票据校验
├── plugin.json                      # 插件元数据
├── README.md                        # 本文档
└── QUICK_START.md                   # 快速开始
```

## 安装步骤

1. 将 `starloft_captcha` 文件夹上传到 `/public/plugins/captcha/starloft_captcha/`（**目录名与命名空间、类名严格对应**：`starloft_captcha` ↔ `captcha\starloft_captcha\StarloftCaptcha`）。
2. 登录 v10 管理后台，进入 `系统设置 → 验证码接口`，找到「StarLoft 行为验证码」点击「安装」。
3. 点击「配置」，填写平台 API 地址、API Key、API Secret 与验证 ID（CaptchaAppId），并按需选择客户端类型 / 场景 / 验证方式。
4. 在 `系统设置 → 安全设置 → 验证码设置` 中打开需要的开关（客户注册、客户登录、登录失败、管理员登录），并把「验证码接口」切换为「StarLoft 行为验证码」。
5. 退出后重新打开登录页验证效果。

## 配置项

| 配置键 | 说明 |
| --- | --- |
| `api_url` | 平台 API 地址，默认 `https://api.starloft.cn` |
| `api_key` / `api_secret` | 平台 API 密钥对（用于 HMAC-SHA256 v2 签名） |
| `captcha_app_id` | 验证 ID（控制台「行为验证码」中按组合创建后获得） |
| `client_type` | `web` / `app` / `mini`（须与创建验证 ID 时一致） |
| `scene` | `account` / `sms` / `activity` / `comment` / `data_protection` / `other` |
| `verify_type` | `slide` / `word_click` / `image_click` / `no_sense`（小程序仅支持 `slide`） |
| `web_js_url` | 前端 SDK 地址，留空使用 `https://service.starloft.cn/captcha/js` |

## 使用前提

- 调用验证码接口的账号须完成**个人实名认证**（`realname_status >= 1`）。
- API Key 权限须为 `all`，或包含 `captcha_config`（获取接入配置）与 `captcha_verify` / `captcha_mini_verify`（票据校验）。
- 账户需有可用额度：命中「行为验证码资源包」时扣次数，未命中扣余额；额度耗尽时校验失败并提示。

## 计费说明

- 仅当平台返回 `charge_status=1` 时计 1 次；平台网络异常或接口报错不计费。
- 用法与官方验证码插件一致：**同一张票据只能校验一次**，校验失败需重新取得票据。

## 常见问题

**Q：页面没有弹出验证框？**
A：先在后台「验证码设置」里确认开关已开启、验证码接口已切换为「StarLoft 行为验证码」；再检查浏览器控制台是否有 SDK 加载失败（`web_js_url` 是否可达）。

**Q：提示「验证服务请求失败」？**
A：插件容器到 `api.starloft.cn` 的出网是否正常；API Key / Secret 是否填写正确（注意不要有多余空格）。

**Q：提示票据过期或重复校验？**
A：票据有效期 5 分钟且仅可校验一次，刷新页面重新取得即可。
