<?php
namespace captcha\starloft_captcha;

use app\common\lib\Plugin;
use captcha\starloft_captcha\logic\StarloftCaptchaLogic;

/**
 * StarLoft 行为验证码插件（智简魔方业务系统 v10）
 *
 * 按 v10「验证码接口」规范实现（目录 public/plugins/captcha/starloft_captcha），继承
 * app\common\lib\Plugin（框架安装时调用 checkInfo / getConfig，须由基类提供）：
 *   - 命名空间 captcha\{目录名}，入口类 {目录名大驼峰}，入口文件 {目录名大驼峰}.php
 *   - 框架经 plugin_reflection() 调用 {插件标识}Describe / {插件标识}DescribeAdmin / {插件标识}Verify
 *   - Describe 返回前端验证码组件 HTML，浏览器侧校验通过后回调 captchaCheckSuccsss(true, randstr, ticket)
 *   - Verify 收到 ['captcha' => randstr, 'token' => ticket]，返回 ['status' => 200|400, 'msg' => ...]
 *
 * 对接「星楼网络」行为验证码：前端由创蓝 253 提供的 TJCaptcha SDK 取得票据，
 * 服务端调用平台 POST /v2/captcha/verify（HMAC-SHA256 v2 签名）完成票据校验与计费。
 *
 * @author StarLoft
 * @version 1.0.0
 */
class StarloftCaptcha extends Plugin
{
    /** 插件基本信息（name 为插件唯一标识，决定类名、方法名与插件目录） */
    public $info = [
        'name'        => 'StarloftCaptcha',
        'title'       => 'StarLoft 行为验证码',
        'description' => 'StarLoft 行为验证码（创蓝 253 通道，服务端票据校验）— 智简魔方业务系统 v10',
        'author'      => 'StarLoft',
        'version'     => '1.0.0',
        'help_url'    => 'https://docs.starloft.cn/captcha/plugin/starloft_captcha',
    ];

    public function install()
    {
        return true;
    }

    public function uninstall()
    {
        return true;
    }

    /** 前台验证码组件（客户登录、注册、找回密码等） */
    public function StarloftCaptchaDescribe()
    {
        return (new StarloftCaptchaLogic())->describe();
    }

    /** 后台验证码组件（管理员登录） */
    public function StarloftCaptchaDescribeAdmin()
    {
        return (new StarloftCaptchaLogic())->describe(true);
    }

    /** 票据校验：$param['captcha'] 为 randstr，$param['token'] 为 ticket */
    public function StarloftCaptchaVerify($param)
    {
        return (new StarloftCaptchaLogic())->verify($param);
    }

    /**
     * 读取插件配置：后台保存的值优先，缺省项回落到 config/config.php 的默认值。
     * 验证码接口的 Describe / Verify 不会收到配置参数，故由插件自行读取。
     */
    public function Config()
    {
        $config = [];
        if (method_exists($this, 'getConfig')) {
            try {
                $loaded = $this->getConfig();
                if (is_array($loaded)) {
                    $config = $loaded;
                }
            } catch (\Throwable $e) {
                $config = [];
            }
        }

        $defaults = [];
        $file = __DIR__ . '/config/config.php';
        if (is_file($file)) {
            $loaded = require $file;
            if (is_array($loaded)) {
                $defaults = $loaded;
            }
        }

        return array_merge($defaults, $config);
    }
}
