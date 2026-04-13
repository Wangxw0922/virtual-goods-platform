<?php

namespace app\api\controller;

use think\facade\Cache;

/**
 * 验证码控制器
 */
class CaptchaController extends ApiController
{
    /**
     * 生成验证码
     */
    public function index()
    {
        // 生成 4 位验证码
        $code = $this->generateCode(4);

        // 生成唯一 key
        $key = uniqid('captcha_', true);

        // 存储验证码到缓存，5 分钟过期
        Cache::set('captcha:' . $key, strtolower($code), 300);
        
        // 生成验证码图片
        $image = $this->createCaptchaImage($code);

        // 用 output buffer 捕获图片数据，避免直接 echo 绕过 ThinkPHP 响应管道
        ob_start();
        imagepng($image);
        $imageData = ob_get_clean();
        imagedestroy($image);

        // 通过 ThinkPHP Response 返回，CORS 中间件可以正常附加头部
        return response($imageData, 200, [
            'Content-Type'                 => 'image/png',
            'X-Captcha-Key'                => $key,
            'Access-Control-Expose-Headers'=> 'X-Captcha-Key',
        ]);
    }

    /**
     * 生成验证码字符串
     */
    private function generateCode($length = 4)
    {
        $chars = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'; // 排除易混淆字符 0,O,1,I
        $code = '';
        $len = strlen($chars);

        for ($i = 0; $i < $length; $i++) {
            $code .= $chars[random_int(0, $len - 1)];
        }

        return $code;
    }

    /**
     * 创建验证码图片
     */
    private function createCaptchaImage($code)
    {
        $width = 120;
        $height = 40;

        // 创建画布
        $image = imagecreatetruecolor($width, $height);

        // 填充背景色 (白色)
        $bgColor = imagecolorallocate($image, 255, 255, 255);
        imagefill($image, 0, 0, $bgColor);

        // 添加干扰线
        $this->addNoiseLines($image, $width, $height, 5);

        // 添加干扰点
        $this->addNoiseDots($image, $width, $height, 50);

        // 绘制验证码
        $this->drawCode($image, $code, $width, $height);

        // 添加干扰曲线
        $this->addNoiseCurves($image, $width, $height, 2);

        return $image;
    }

    /**
     * 添加干扰线
     */
    private function addNoiseLines($image, $width, $height, $count = 5)
    {
        for ($i = 0; $i < $count; $i++) {
            $color = imagecolorallocate(
                $image,
                random_int(100, 200),
                random_int(100, 200),
                random_int(100, 200)
            );

            imageline(
                $image,
                random_int(0, $width),
                random_int(0, $height),
                random_int(0, $width),
                random_int(0, $height),
                $color
            );
        }
    }

    /**
     * 添加干扰点
     */
    private function addNoiseDots($image, $width, $height, $count = 50)
    {
        for ($i = 0; $i < $count; $i++) {
            $color = imagecolorallocate(
                $image,
                random_int(150, 220),
                random_int(150, 220),
                random_int(150, 220)
            );

            imagesetpixel(
                $image,
                random_int(0, $width - 1),
                random_int(0, $height - 1),
                $color
            );
        }
    }

    /**
     * 添加干扰曲线
     */
    private function addNoiseCurves($image, $width, $height, $count = 2)
    {
        for ($i = 0; $i < $count; $i++) {
            $color = imagecolorallocate(
                $image,
                random_int(150, 200),
                random_int(150, 200),
                random_int(150, 200)
            );

            $y = random_int((int)($height / 4), (int)($height / 2));

            for ($x = 0; $x < $width; $x += 2) {
                $yOffset = (int)(sin($x / 10) * 5) + random_int(-3, 3);
                imagesetpixel($image, $x, $y + $yOffset, $color);
            }
        }
    }

    /**
     * 绘制验证码
     */
    private function drawCode($image, $code, $width, $height)
    {
        $length = strlen($code);
        $fontSize = 25;
        $charWidth = ($width - 20) / $length;

        // 使用系统字体或默认字体
        $fontPath = __DIR__ . '/../../common/util/Font.ttf';

        if (!file_exists($fontPath)) {
            // 使用 GD 内置字体
            $font = 5; // GD 内置字体大小 1-5
            $fontWidth = imagefontwidth($font);
            $fontHeight = imagefontheight($font);

            for ($i = 0; $i < $length; $i++) {
                $color = imagecolorallocate(
                    $image,
                    random_int(50, 150),
                    random_int(50, 150),
                    random_int(50, 150)
                );

                $x = 10 + $i * $charWidth + random_int(0, 5);
                $y = (int)(($height - $fontHeight) / 2) + random_int(0, 3);

                imagestring($image, $font, $x, $y, $code[$i], $color);
            }
        } else {
            // 使用 TTF 字体
            for ($i = 0; $i < $length; $i++) {
                $color = imagecolorallocate(
                    $image,
                    random_int(50, 150),
                    random_int(50, 150),
                    random_int(50, 150)
                );

                $x = 10 + $i * $charWidth;
                $y = (int)($height / 2) + 5;

                imagettftext(
                    $image,
                    $fontSize,
                    random_int(-15, 15), // 随机角度
                    $x,
                    $y,
                    $color,
                    $fontPath,
                    $code[$i]
                );
            }
        }
    }

    /**
     * 验证验证码
     */
    public function verify()
    {
        $key = $this->request->param('key', '');
        $code = $this->request->param('code', '');

        if (!$key || !$code) {
            return $this->error('参数错误');
        }

        // 获取存储的验证码
        $storedCode = Cache::get('captcha:' . $key);

        if (!$storedCode) {
            return $this->error('验证码已过期');
        }

        // 验证（不区分大小写）
        if (strtolower($code) !== $storedCode) {
            return $this->error('验证码错误');
        }

        // 验证成功后删除验证码，防止重复使用
        Cache::delete('captcha:' . $key);

        return $this->success([], '验证通过');
    }
}
