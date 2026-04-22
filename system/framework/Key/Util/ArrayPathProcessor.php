<?php
namespace Key\Util;

class ArrayPathProcessor
{
    /** @var \Key\Container */
    protected $app;

    public function __construct($app) {
        $this->app = $app;
    }

    /**
     * 主处理方法
     * @param array &$data 待处理的数组（引用传递）
     * @param array $rules 处理规则
     *     格式示例: ['data.$.items.$.value' => fn($v) => $v*2]
     */
    public function process(array &$data, array $rules)
    {
        foreach ($this->normalizeRules($rules) as $rule) {
            try {
                $this->_processSegment(
                    $data,
                    $this->splitPath($rule['path']),
                    $rule['processor'],
                    $rule['toName'] ?? null,
                    $rule['params'] ?? []
                );
            } catch (\InvalidArgumentException $e) {
                error_log('Ex: ' . $e->getMessage());
            }
        }
    }

    /**
     * 递归处理路径段
     * @param mixed &$current 当前处理的数据节点
     * @param array $segments 剩余待处理的路径段, 例如：`['data', '*', 'items', '*', 'value']`
     * @param callable $processor 处理函数
     * @param string|null $toName 设定属性别名
     * @param array $params 额外的参数
     */
    protected function _processSegment(&$current, array $segments, callable $processor, $toName = null, $params = [])
    {
        $segment = array_shift($segments);

        // 到达叶子节点
        if (empty($segments)) {
            if ($segment == '*' || $segment == '$') { // 例如：list.*表示列表的所有元素
                if (! is_array($current)) {
                    return;
                }
                foreach ($current as &$item) {
                    $item = $processor($item, $params);
                }
                return;
            }
            if (is_array($current) && array_key_exists($segment, $current)) {
                $current[$toName ?: $segment] = $processor($current[$segment], $params);
            }
            return;
        }

        // 处理数组循环标记
        if ($segment === '*') {
            if (! is_array($current)) {
                return;
            }

            foreach ($current as &$item) {
                error_log('Processing item: ' . json_encode($item));
                $this->_processSegment($item, $segments, $processor, $toName, $params);
            }
            return;
        }

        if ($segment === '') {
            if (! is_array($current)) {
                return;
            }

            foreach ($current as &$item) {
                $this->_processSegment($item, $segments, $processor, $toName, $params);
            }
            return;
        }

        // 继续向下处理
        if (is_array($current) && array_key_exists($segment, $current)) {
            $this->_processSegment($current[$segment], $segments, $processor, $toName, $params);
        }
    }

    /**
     * 标准化规则格式
     * @param array $rules 原始规则, 示例：`['handlers' => ['robot_list.$.cover' => '\App\Models\File\UrlSignGenerater::sign', 'created' => ['handler' => '\Key\Routing\Handlers\DateTimeHandler::handle', 'toName' => 'created__local']]]`
     * @return array 标准化后的规则
     */
    private function normalizeRules(array $rules): array
    {
        $normalized = [];
        foreach ($rules as $path => $processor) {
            $normalized[] = [
                'path'      => ltrim($path, '.'),
                'processor' => $this->ensureCallable($processor),
                'toName' => is_array($processor) && isset($processor['toName']) ? $processor['toName'] : null,
                'params' => $processor['params'] ?? [],
            ];
        }
        return $normalized;
    }

    /**
     * 确保处理器可调用
     */
    private function ensureCallable($processor): callable
    {
        if (is_string($processor)) {
            $pieces = explode('::', $processor);
            $className = $pieces[0];
            $classMethod = $pieces[1];
            if (class_exists($className)) {
                $class = new $className($this->app);
                if (method_exists($class, $classMethod)) {
                    return function() use($class, $classMethod) {
                        $args = func_get_args();
                        $args = $args ?: [];
                        return $class->$classMethod(...$args);
                    };
                }
            }
            else {
                error_log('class not found: ' . $className);
            }
        }
        elseif (is_array($processor) && isset($processor['name'])) {
            return $this->ensureCallable($processor['name']);
        }

        if (is_callable($processor)) {
            return $processor;
        }

        throw new \InvalidArgumentException('Invalid processor type: ' . var_export($processor, true));
    }

    public function processIf(array &$data, $path, callable $processor, callable $condition)
    {
        $this->process($data, [
            $path => function ($value) use ($processor, $condition) {
                return $condition($value) ? $processor($value) : $value;
            },
        ]);
    }

/**
 * 分解嵌套路径为段数组
 * @param string $path 如 "data.$.items.$.value"
 * @return array 分解后的段数组
 */
    private function splitPath(string $path): array
    {
        $result = [];
        $parts = preg_split('/(?<!\\\\)\$\./', $path);
        
        foreach ($parts as $i => $part) {
            if ($part !== '') {
                $result = array_merge($result, explode('.', $part));
            }
        }
        
        return $result;
    }
}
