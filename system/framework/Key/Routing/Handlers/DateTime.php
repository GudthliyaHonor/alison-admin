<?php

namespace Key\Routing\Handlers;


class DateTime extends Base
{

    const DATE_FORMAT_DEFAULT = 'Y-m-d H:i:s';

    public function handle($data, $params = [])
    {

        $format = $params['format'] ?? self::DATE_FORMAT_DEFAULT;

        if (is_numeric($data)) {
            $num = strlen(ceil($data));
            if ($num == 13) {
                $data = $data / 1000;
            }
            return date($format, $data);
        }
        if (is_string($data)) {
            if (strlen($data) == 13) { // 可能是时间戳(精确到最接近的微秒)
                if (ctype_digit($data)) {
                    return Date($format, (int)$data / 1000);
                }
            }
            else {
                $ts = strtotime($data);
                if ($ts !== false) {
                    return date($format, $ts);
                }
            }
        }
        return null;
    }
}
   