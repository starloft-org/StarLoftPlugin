<?php
/**
 * StarLoft 行为验证码插件后台配置
 *
 * 键名为 config[键] 传给插件；type 支持 text / password / select / radio / textarea。
 */
return [
    'module_name' => [
        'title' => '名称',
        'type'  => 'text',
        'value' => 'StarLoft 行为验证码',
        'tip'   => '插件显示名称',
        'size'  => 200,
    ],
    'api_url' => [
        'title' => '平台 API 地址',
        'type'  => 'text',
        'value' => 'https://api.starloft.cn',
        'tip'   => '星楼网络平台地址，例如 https://api.starloft.cn',
        'size'  => 200,
    ],
    'api_key' => [
        'title' => '平台 API Key',
        'type'  => 'text',
        'value' => '',
        'tip'   => '本站点在星楼网络平台的 API 密钥（用户中心 → API 密钥管理）',
        'size'  => 200,
    ],
    'api_secret' => [
        'title' => '平台 API Secret',
        'type'  => 'password',
        'value' => '',
        'tip'   => '与 API Key 配对的 Secret（用于 HMAC 签名），请妥善保管',
        'size'  => 200,
    ],
    'captcha_app_id' => [
        'title' => '验证 ID（CaptchaAppId）',
        'type'  => 'text',
        'value' => '',
        'tip'   => '在星楼网络控制台「行为验证码」中为对应客户端类型 / 场景 / 验证方式创建应用后获得',
        'size'  => 200,
    ],
    'client_type' => [
        'title' => '客户端类型',
        'type'  => 'select',
        'options' => [
            'web'  => 'Web / App（共用 Web/APP 应用）',
            'app'  => 'App',
            'mini' => '微信小程序',
        ],
        'value' => 'web',
        'tip'   => '须与创建验证 ID 时的客户端类型一致',
    ],
    'scene' => [
        'title' => '应用场景',
        'type'  => 'select',
        'options' => [
            'account'        => '账号（登录 / 注册）',
            'sms'            => '短信',
            'activity'       => '活动',
            'comment'        => '评论',
            'data_protection' => '数据保护',
            'other'          => '其他',
        ],
        'value' => 'account',
        'tip'   => '须与创建验证 ID 时的场景一致',
    ],
    'verify_type' => [
        'title' => '验证方式',
        'type'  => 'select',
        'options' => [
            'slide'      => '滑动拼图',
            'word_click' => '文字点选',
            'image_click'=> '图形点选',
            'no_sense'   => '无感验证',
        ],
        'value' => 'slide',
        'tip'   => '须与创建验证 ID 时的验证方式一致；微信小程序仅支持滑动拼图',
    ],
    'web_js_url' => [
        'title' => '验证码脚本地址',
        'type'  => 'text',
        'value' => 'https://service.starloft.cn/captcha/js',
        'tip'   => '前端验证码 SDK 地址，留空使用平台默认地址',
        'size'  => 300,
    ],
];
