<?php
/**
 * Key framework.
 *
 * @package Key
 * @copyright 2023 yidianzhishi.com
 * @version 1.0.0
 * @link https://www.yidianzhishi.com
 */
namespace Key\Inputs;


class KeyValuePairInput extends Input
{
    public function __construct($name, $value, $inputConfig = null, $validatedData = null, $parent = null)
    {
        parent::__construct($name, $value, $inputConfig, $validatedData, $parent);
    }
}