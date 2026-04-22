<?php
/**
 * Provides error codes for controllers.
 */

namespace App\Common;

use Key\Http\CallbackStream;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class SseController extends \Key\Abstracts\Controller
{

    /**
     * 请求的SSE url.
     * 
     * @var string
     */
    protected $url;

    protected $respHeaders = [];
    protected $postData = [];

    /**
     * 设定远程调用的URL地址。
     * 
     * @param string $url
     * @return self
     */
    protected function setUrl($url)
    {
        $this->url = $url;
        return $this;
    }

    /**
     * 设定远程调用的数据。
     * 
     * @param array $data 请求数据
     * @return self
     */
    protected function setPostData(array $data)
    {
        $this->postData = $data;
        return $this;
    }

    /**
     * 设定SSE的响应头。
     * 
     * @return self
     */
    protected function setSseHeaders()
    {
        // 设置输出头
        if ($this->app->offsetExists('response')) {
            $response = $this->response->withHeader('Content-Type', 'text/event-stream')
                ->withHeader('Cache-Control', 'no-cache')
                ->withHeader('Connection', 'keep-alive')
                ->withHeader('X-Accel-Buffering', 'no')
                ;
            $this->app->offsetSet('response', $response);
        }
        return $this;
    }

    /**
     * 设定远程调用的请求头。
     * 
     * @param array $headers
     * @return self
     */
    protected function setRespHeaders(array $headers)
    {
        $this->respHeaders = $headers;
        return $this;
    }

    /**
     * 远程调用输出。
     * 必须返回接收到的数据长度，否则 cURL 会出错。
     * 
     * @return int
     */
    protected function respCallback($curl, $data)
    {
        echo $data;
        // 确保内容立即发送到浏览器（如果是在 Web 环境下）
        if (ob_get_level() > 0) {
            ob_flush();
        }
        flush();
        // $this->response->withBody($data);
        // 必须返回接收到的数据长度，否则 cURL 会出错
        return strlen($data);
    }

    /**
     * 远程调用实现。
     * 
     * @return void
     */
    protected function resp()
    {
        if (!$this->url) {
            error_log('[resp] No url set');
            return;
        }

        $this->setSseHeaders();

        $jsonPayload = json_encode($this->postData);

        $defaultHeaders = [
            'Content-Type: application/json',
            'Accept: text/event-stream'
        ];
        $headers = array_merge($this->respHeaders, $defaultHeaders);

        // 3. 初始化 cURL
        $ch = curl_init($this->url);

        // 4. 设置 cURL 选项
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, false); // 不直接返回，用回调处理

        // 关键：禁用 cURL 的缓冲，确保数据到达时立即触发回调
        curl_setopt($ch, CURLOPT_BUFFERSIZE, 128); // 设置较小的缓冲区
        curl_setopt($ch, CURLOPT_WRITEFUNCTION, function($curl, $data) {
            return $this->respCallback($curl, $data);
        });

        // 5. 执行请求
        $result = curl_exec($ch);

        // 6. 错误处理
        if (curl_errno($ch)) {
            echo 'cURL 错误: ' . curl_error($ch);
        }

        curl_close($ch);
    }


    /**
     * Repsonse as stream.
     * 
     * @param ServerRequestInterface $request
     * @return ResponseInterface
     */
    public function stream(ServerRequestInterface $request, $localCallback = null, $localCallbackParams = []): ResponseInterface
    {
        // 创建一个回调流，闭包内的代码会在响应发送时执行
        $stream = new CallbackStream(function () use ($request, $localCallback, $localCallbackParams) {
            // 设置必要的 PHP 运行时
            set_time_limit(0);

            $this->resp();
            if ($localCallback) {
                call_user_func_array($localCallback, $localCallbackParams);
            }
        });

        // 构建 PSR-7 响应
        $this->response = $this->response->withBody($stream)
            ->withHeader('Content-Type', 'text/event-stream')
            ->withHeader('Cache-Control', 'no-cache')
            ->withHeader('X-Accel-Buffering', 'no'); // 重要：禁用 Nginx 缓冲

        $this->app->offsetUnset('response');
        $this->app->offsetSet('response', $this->response);

        return $this->response;
    }
}