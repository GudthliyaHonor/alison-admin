<?php
/**
 * Key framework.
 *
 * @package Key
 * @copyright 2026 yidianzhishi.com
 * @version 0.1.0
 * @link https://www.yidianzhishi.com
 */
namespace Key\Inputs;


/**
 * Url Input
 * @package Key\Inputs
 */
class UrlInput extends Input
{
    protected function isPathRequired()
    {
        $isPathRequired = $this->get('path_required');
        return $isPathRequired == 1;
    }

    protected function isQueryRequired()
    {
        $isQueryRequired = $this->get('query_required');
        return $isQueryRequired == 1;
    }

    public function validate()
    {
        $this->validatedCode = static::VALID_CODE_SUCCESS;
        if (strlen($this->value) == 0 && $this->isRequired()) {
            $this->validatedCode = static::INVALID_CODE_REQUIRED;
            return $this->validatedCode;
        }

        // Pattern verify
        if (strlen($this->value) > 0) {
            $filterOpt = FILTER_FLAG_NONE;
            if ($this->isPathRequired()) {
                $filterOpt = $filterOpt | FILTER_FLAG_PATH_REQUIRED;
            }
            if ($this->isQueryRequired()) {
                $filterOpt = $filterOpt | FILTER_FLAG_QUERY_REQUIRED;
            }
            $result = filter_var($this->value, FILTER_VALIDATE_URL, $filterOpt);
            if ($result === false) {
                $this->validatedCode = static::INVALID_CODE_FORMAT;
            }
        }

        return $this->validatedCode;
    }
}