<?php
/**
 * StarLoft 行为验证码插件运行时默认值
 *
 * 后台保存的同名配置会覆盖这里的值，仅在插件未配置时作为兜底。
 */
return [
    'api_url'      => 'https://api.starloft.cn',
    'client_type'  => 'web',
    'scene'        => 'account',
    'verify_type'  => 'slide',
    'web_js_url'   => 'https://service.starloft.cn/captcha/js',
];
