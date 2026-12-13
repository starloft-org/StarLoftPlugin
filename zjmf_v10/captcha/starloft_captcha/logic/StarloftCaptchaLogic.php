<?php
namespace captcha\starloft_captcha\logic;

use captcha\starloft_captcha\StarloftCaptcha;

/**
 * StarLoft 行为验证码前端组件与服务端票据校验
 *
 * 前端由创蓝 253 的 TJCaptcha SDK 弹出验证框，校验通过后回调
 * captchaCheckSuccsss(true, randstr, ticket)；服务端用 ticket + randstr
 * 调平台 /v2/captcha/verify 完成票据校验（HMAC-SHA256 v2 签名）。
 */
class StarloftCaptchaLogic
{
    /** 平台默认前端脚本地址 */
    const DEFAULT_JS_URL = 'https://service.starloft.cn/captcha/js';

    /**
     * 输出验证码组件 HTML
     *
     * @param bool $is_admin true 渲染「立即验证」按钮（后台登录），false 加载后自动弹出（客户中心）
     */
    public function describe($is_admin = false)
    {
        $config = $this->config();
        $appId  = trim((string)($config['captcha_app_id'] ?? ''));
        $jsUrl  = trim((string)($config['web_js_url'] ?? ''));
        if ($jsUrl === '') {
            $jsUrl = self::DEFAULT_JS_URL;
        }

        if ($appId === '') {
            return '<div style="line-height:40px;color:#d54941;">StarLoft 行为验证码未配置验证 ID（CaptchaAppId）</div>';
        }

        $appIdJs = json_encode($appId, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $jsUrlHtml = htmlspecialchars($jsUrl, ENT_QUOTES, 'UTF-8');
        $isAdminJs = $is_admin ? 'true' : 'false';

        // 同一页面可能多次注入验证码组件，按次生成唯一 id 避免冲突
        $suffix = bin2hex(random_bytes(4));
        $boxId = 'starloft-captcha-' . $suffix;
        $btnId = 'starloft-captcha-btn-' . $suffix;
        $okId  = 'starloft-captcha-ok-' . $suffix;
        $btnIdJs  = json_encode($btnId);
        $okIdJs   = json_encode($okId);

        if ($is_admin) {
            $markup = '<div id="' . $boxId . '" style="display:flex;align-items:center;">'
                . '<button type="button" id="' . $btnId . '" style="width:400px;height:40px;'
                . 'background:#E7E7E7;border:1px solid #DCDCDC;border-radius:3px;cursor:pointer;color:#000000;">立即验证</button>'
                . '<button type="button" id="' . $okId . '" style="width:400px;height:40px;'
                . 'background:#BCEBDC;border:1px solid #DCDCDC;border-radius:3px;color:#00A870;display:none;">✔ 验证成功</button>'
                . '</div>';
        } else {
            $markup = '<div id="' . $boxId . '"></div>';
        }

        $script = <<<HTML
<script src="{$jsUrlHtml}" data-starloft-captcha="1"></script>
<script>
(function () {
    var appid = {$appIdJs};
    var isAdmin = {$isAdminJs};
    var btnId = {$btnIdJs};
    var okId = {$okIdJs};
    var tries = 0;

    function report(ok, randstr, ticket) {
        if (typeof captchaCheckSuccsss === 'function') {
            captchaCheckSuccsss(!!ok, randstr || '', ticket || '');
        }
    }

    function markOk() {
        if (!isAdmin) { return; }
        var btn = document.getElementById(btnId);
        var ok = document.getElementById(okId);
        if (btn) { btn.style.display = 'none'; }
        if (ok) { ok.style.display = ''; }
    }

    function openCaptcha() {
        try {
            var cap = new window.TencentCaptcha(appid, function (res) {
                if (res && res.ret === 0) {
                    markOk();
                    report(true, res.randstr, res.ticket);
                } else {
                    report(false);
                }
            }, {type: 'popup'});
            cap.show();
        } catch (e) {
            report(false);
            window.alert('验证码加载失败，请刷新页面后重试');
        }
    }

    function bind() {
        if (isAdmin) {
            var btn = document.getElementById(btnId);
            if (btn) { btn.onclick = openCaptcha; }
            return;
        }
        openCaptcha();
    }

    // SDK 由 script 标签异步加载，轮询等待其就绪（最多约 10 秒）
    var timer = setInterval(function () {
        if (window.TencentCaptcha) {
            clearInterval(timer);
            bind();
            return;
        }
        if (++tries > 100) {
            clearInterval(timer);
            report(false);
        }
    }, 100);
})();
</script>
HTML;

        return $markup . $script;
    }

    /**
     * 票据校验
     *
     * @param array $param ['captcha' => randstr, 'token' => ticket, 'base' => bool]
     * @return array ['status' => 200|400, 'msg' => string]
     */
    public function verify($param)
    {
        $config = $this->config();
        $ticket  = trim((string)($param['token'] ?? ''));
        $randstr = trim((string)($param['captcha'] ?? ''));

        $clientType = $this->pick((string)($config['client_type'] ?? ''), ['web', 'app', 'mini'], 'web');
        $scene      = $this->pick((string)($config['scene'] ?? ''), ['account', 'sms', 'activity', 'comment', 'data_protection', 'other'], 'account');
        $verifyType = $this->pick((string)($config['verify_type'] ?? ''), ['slide', 'word_click', 'image_click', 'no_sense'], 'slide');

        if ($ticket === '') {
            return ['status' => 400, 'msg' => '请先完成人机验证'];
        }
        if ($clientType !== 'mini' && $randstr === '') {
            return ['status' => 400, 'msg' => '请先完成人机验证'];
        }

        $body = [
            'scene' => $scene,
            'ticket' => $ticket,
        ];
        if ($clientType === 'mini') {
            $path = '/v2/captcha/mini/verify';
        } else {
            $path = '/v2/captcha/verify';
            $body['client_type'] = $clientType;
            $body['verify_type'] = $verifyType;
            $body['randstr'] = $randstr;
        }
        $ip = $this->clientIp();
        if ($ip !== '') {
            $body['ip'] = $ip;
        }

        $result = $this->post($config, $path, $body);
        if ($result === null) {
            return ['status' => 400, 'msg' => '验证服务请求失败，请稍后重试'];
        }
        if ((int)($result['code'] ?? -1) !== 0) {
            $message = trim((string)($result['message'] ?? ''));
            return ['status' => 400, 'msg' => $message !== '' ? $message : '验证失败'];
        }

        $data = isset($result['data']) && is_array($result['data']) ? $result['data'] : [];
        if (!empty($data['verified'])) {
            return ['status' => 200, 'msg' => '验证成功'];
        }

        $message = trim((string)($data['captcha_msg'] ?? ''));
        return ['status' => 400, 'msg' => $message !== '' ? $message : '验证失败'];
    }

    /** 读取插件配置 */
    protected function config()
    {
        return (new StarloftCaptcha())->Config();
    }

    /** 取值校验：不在允许集合内时回落到默认值 */
    protected function pick($value, array $allowed, $default)
    {
        return in_array($value, $allowed, true) ? $value : $default;
    }

    /** 终端用户 IP（平台按此做票据校验，缺失时由平台取请求来源 IP） */
    protected function clientIp()
    {
        if (function_exists('get_client_ip')) {
            try {
                $ip = get_client_ip(0, true);
                if (is_string($ip) && $ip !== '') {
                    return $ip;
                }
            } catch (\Throwable $e) {
            }
        }
        return isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '';
    }

    /**
     * 调用平台接口（HMAC-SHA256 v2 签名）
     *
     * @return array|null 解码后的响应，失败返回 null
     */
    protected function post(array $config, $path, array $body, $timeout = 10)
    {
        $base   = rtrim(trim((string)($config['api_url'] ?? '')), '/');
        $key    = trim((string)($config['api_key'] ?? ''));
        $secret = trim((string)($config['api_secret'] ?? ''));
        if ($base === '' || $key === '' || $secret === '') {
            return null;
        }

        $payload = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($payload === false) {
            return null;
        }

        $timestamp = (string)time();
        $nonce     = bin2hex(random_bytes(16));
        $canonical = implode("\n", ['POST', $path, '', $timestamp, $nonce, hash('sha256', $payload)]);
        $sign      = hash_hmac('sha256', $canonical, $secret);

        $ch = curl_init($base . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'X-Api-Key: ' . $key,
                'X-Sign: ' . $sign,
                'X-Sign-Version: hmac_sha256_v2',
                'X-Timestamp: ' . $timestamp,
                'X-Nonce: ' . $nonce,
            ],
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => (int)$timeout,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $response = curl_exec($ch);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($response === false || $error !== '') {
            return null;
        }

        $decoded = json_decode((string)$response, true);
        return is_array($decoded) ? $decoded : null;
    }
}
