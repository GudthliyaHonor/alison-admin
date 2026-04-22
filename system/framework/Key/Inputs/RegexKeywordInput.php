<?php
/**
 * Key framework.
 *
 * @package Key
 * @copyright 2021 yidianzhishi.cn
 * @version 1.0.0
 * @link http://yidianzhishi.cn
 */
namespace Key\Inputs;

/**
 * 过滤以下字符:
 * ```text
 * *.?+$^[](){}|\/
 * ```
 */
class RegexKeywordInput extends StringInput
{

    const FILTER_REGEX = '[\*|\.|\?|\+|\$|\^|\[|\]|\(|\)|\{|\}|\||\\|\/]';

    public static function filter($subject, $pattern = null)
    {
        return preg_replace_callback($pattern ?: self::FILTER_REGEX, function($match) {
            return '\\' . $match[0];
        }, $subject);
    }

    protected function getReplacePattern()
    {
        return $this->get('replace_pattern');
    }

    public function getValidValue()
    {
        $value = parent::getValidValue();
        if ($value) {
            return self::filter($value, $this->getReplacePattern());
        }
        return $value;
    }
}