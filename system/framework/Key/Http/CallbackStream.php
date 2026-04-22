<?php
// src/Stream/CallbackStream.php
namespace Key\Http;

use Psr\Http\Message\StreamInterface;

class CallbackStream implements StreamInterface
{
    private $callback;
    private $called = false;

    public function __construct(callable $callback)
    {
        $this->callback = $callback;
    }

    // 当响应体被输出时，执行回调
    public function output(): ?string
    {
        if ($this->called) {
            return '';
        }
        $this->called = true;
        return call_user_func($this->callback) ?: '';
    }

    // 实现 StreamInterface 的必要方法
    public function __toString(): string { return $this->output() ?? ''; }
    public function close(): void {}
    public function detach(): ?callable { $cb = $this->callback; $this->callback = null; return $cb; }
    public function getSize(): ?int { return null; }
    public function tell(): int { return 0; }
    public function eof(): bool { return $this->called; }
    public function isSeekable(): bool { return false; }
    public function seek($offset, $whence = SEEK_SET): void {}
    public function rewind(): void {}
    public function isWritable(): bool { return false; }
    public function write($string): int { return 0; }
    public function isReadable(): bool { return true; }
    public function read($length): string { return $this->output() ?? ''; }
    public function getContents(): string { return $this->output() ?? ''; }
    public function getMetadata($key = null) { return $key ? null : []; }
}