<?php

namespace Key\Routing\Handlers;


class Date extends Base
{
    const DATA_FORMAT_DEFAULT = 'Y-m-d';

    public function handle($data)
    {
        if (is_numeric($data)) {
            $num = strlen(ceil($data));
            if ($num == 13) {
                $data = $data / 1000;
            }
            return date(self::DATA_FORMAT_DEFAULT, $data);
        }
        if (is_string($data)) {
            if (strlen($data) == 13) { // 可能是时间戳(精确到最接近的微秒)
                if (ctype_digit($data)) {
                    return date(self::DATA_FORMAT_DEFAULT, (int)$data / 1000);
                }
            }
            else {
                $ts = strtotime($data);
                if ($ts !== false) {
                    return date(self::DATA_FORMAT_DEFAULT, $ts);
                }
            }
        }
        return null;
    }

}
   