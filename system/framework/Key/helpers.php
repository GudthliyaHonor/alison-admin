<?php
if (!function_exists('startsWith')) {
    function startsWith($haystack, $needle) {
        //return substr_compare ( $haystack , $needle , 0 , strlen ( $needle ) ) === 0 ;
        return (substr($haystack, 0, strlen($needle)) === $needle);
    }
}
if (!function_exists('endsWith')) {
    function endsWith($haystack, $needle) {
        //return substr_compare( $haystack, $needle, -strlen($needle), strlen($needle)) === 0;
        return substr($haystack, -strlen($needle)) === $needle;
    }
}
if (!function_exists('str_contains')) {
    function str_contains($haystack, $needle) {
        return $needle !== '' && mb_strpos($haystack, $needle) !== false;
    }
}
if (!function_exists('env')) {
    /**
     * Gets the value of an environment variable.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    function env($key, $default = null)
    {
        //$value = getenv(CURR_APP_ID . $key);
        $value = isset($_ENV[$key]) ? $_ENV[$key] : false;
        if ($value === false) {
            return $default;
        }

        switch (strtolower($value)) {
            case 'true':
            case '(true)':
                return true;
            case 'false':
            case '(false)':
                return false;
            case 'empty':
            case '(empty)':
                return '';
            case 'null':
            case '(null)':
                return;
        }

        if (strlen($value) > 1 && startsWith($value, '"') && endsWith($value, '"')) {
            return substr($value, 1, -1);
        }

        return $value;
    }
}
if (! function_exists('tap')) {
    /**
     * Call the given Closure with the given value then return the value.
     *
     * @param  mixed  $value
     * @param  callable|null  $callback
     * @return mixed
     */
    function tap($value, $callback = null)
    {

        if (is_callable($callback)) {
            $callback($value);
        }

        return $value;
    }
}

if (! function_exists('ArrayGet')) {
    /**
     * @param $array
     * @param string|string[] $key Array key name or key path (for example: `a.b.c`)
     * @param mixed $defaultValue Return the default value when key not found or value of key in array is null
     * @param string $glue The separator character in the key, default is `.`
     * @param bool $mul If true, may return multiple values by given key
     *  for example
     *  the array: ['val' => [['a' => 1, 'b' => 2], ['a' => 3, 'b' => 4]]], 
     *  given key: 'val.a'
     *  expected result: [1, 3]
     *  ONLY for standard array
     * @return mixed
     */
    function ArrayGet($array, $key, $defaultValue = null, $glue = '.', $mul = false) {
        if (!is_array($array)) {
            return $defaultValue;
        }
    
        if ($key === null) {
            return $array;
        }
    
        $parents = $key;
        if (!is_array($parents)) {
            $parents = explode($glue, $key);
        }
        $ref = &$array;
        foreach ((array) $parents as $parent) {
            if (is_array($ref) && array_key_exists($parent, $ref)) {
                $ref = &$ref[$parent];
            }
            else {
                if ($mul) {
                    $ref = array_column($ref, $parent);
                }
                else {
                    $ref = null;
                }
            }
            if ($ref === null) {
                break;
            }
        }

        return $ref === null ? $defaultValue : $ref;
    }
}

/**
 * 设置数组值（支持嵌套键名）
 *
 * @param array &$array 目标数组（引用传递）
 * @param string $key 键名（支持点号分隔的嵌套结构，如 "abc" 或 "abc.xyz"）
 * @param mixed $value 要设置的值
 * @param string $glue 键名分隔符（默认为点号）
 */
function ArraySet(&$array, $key, $value, $glue = '.')
{
    // 如果键名为空，直接返回不处理
    if (empty($key)) {
        return;
    }

    // 分割键名为多级
    $keys = explode($glue, $key);

    // 遍历数组层级
    $current = &$array;
    foreach ($keys as $k) {
        // 如果当前层级不是数组，则初始化为空数组
        if (!is_array($current)) {
            $current = [];
        }

        // 移动到下一层级
        $current = &$current[$k];
    }

    // 设置最终值
    $current = $value;
}

if (! function_exists('array_path_get_with_keys')) {
    /**
     * 从数组中获取嵌套值，并返回匹配的键
     * @param array $array 要查询的数组
     * @param string $path 查询路径，支持 "a.b.c" 和 "a.$.b.$.c" 格式
     * @param mixed $default 当路径不存在时返回的默认值
     * @param bool $flatten 是否扁平化结果（针对多层 $ 的情况）
     * @return array 包含 'value' 和 'keys' 的关联数组
     */
    function array_path_get_with_keys($array, $path, $default = null, $flatten = true, $matchedCallback = null) {
        // 如果数组为空或路径为空，返回默认值
        if (empty($array) || empty($path)) {
            return ['value' => $default, 'keys' => []];
        }

        // 将路径分割成数组
        $keys = explode('.', $path);
        $result = $array;
        $matchedKeys = [];

        // 遍历路径
        while (count($keys) > 0) {
            $key = array_shift($keys);
            
            // 处理 $ 符号（数组遍历）
            if ($key === '$') {
                // 如果当前结果不是数组，返回默认值
                if (!is_array($result)) {
                    return ['value' => $default, 'keys' => $matchedKeys];
                }
                
                // 获取剩余的路径
                $remainingPath = implode('.', $keys);
                
                // 存储所有匹配的结果和键
                $flatResults = [];
                $flatKeys = [];
                
                // 遍历当前数组的每个元素
                foreach ($result as $arrayKey => $item) {
                    $recursiveResult = array_path_get_with_keys($item, $remainingPath, null, false);
                    
                    if ($recursiveResult['value'] !== null) {
                        if ($flatten) {
                            // 扁平化处理
                            if (is_array($recursiveResult['value'])) {
                                array_walk_recursive($recursiveResult['value'], function($v) use (&$flatResults) {
                                    $flatResults[] = $v;
                                });
                            } else {
                                $flatResults[] = $recursiveResult['value'];
                            }
                            
                            // 记录键路径
                            $flatKeys[] = [
                                'index' => $arrayKey,
                                'path' => array_merge([$arrayKey], $recursiveResult['keys'])
                            ];
                        } else {
                            // 不扁平化，保持原始结构
                            $flatResults[$arrayKey] = $recursiveResult['value'];
                            $flatKeys[$arrayKey] = array_merge([$arrayKey], $recursiveResult['keys']);
                        }
                    }
                }
                
                if (empty($flatResults)) {
                    return ['value' => $default, 'keys' => $matchedKeys];
                }
                echo 'flat results: ' . json_encode($flatResults) . PHP_EOL;
                return ['value' => $flatResults, 'keys' => $flatKeys];
            }
            
            // 处理普通键
            if (!is_array($result) || !array_key_exists($key, $result)) {
                return ['value' => $default, 'keys' => $matchedKeys];
            }
            
            $matchedKeys[] = $key;
            $result = $result[$key];
        }

        return ['value' => $result, 'keys' => $matchedKeys];
    }
}

if (! function_exists('ArraySet')) {
    /**
     * Set the value of a key in an array.
     *
     * @param array $array An updating array
     * @param string $key The key to set, such as `a.b.c`
     * @param mixed $value New value to set
     * @param string $glue The separator character in the key, default is `.`
     * @return void
     */
    function ArraySet(&$array, $key, $value, $glue = '.') {
        if (!is_array($array)) {
            return;
        }
    
        $parents = explode($glue, $key);
        $ref = &$array;
        foreach ($parents as $parent) {
            if (!isset($ref[$parent]) || !is_array($ref[$parent])) {
                $ref[$parent] = [];
            }
            $ref = &$ref[$parent];
        }
        $ref = $value;
    }
}

if (! function_exists('hmacEncode')) {
    function hmacEncode($sid, $secret) {
        return str_replace('=', '', base64_encode(hash_hmac('sha256', $sid, $secret, true)));
    }
}

if (! function_exists('hmacEncodeV2')) {
    function hmacEncodeV2($sid, $secret) {
        return hash_hmac('sha256', $sid, $secret);
    }
}

if (! function_exists('hmacCheck')) {

    function hmacCheck($token, $secret, &$sid = 0, $extra = []) {
        $token = str_replace(' ', '+', $token);
        if (substr($token, 0, 2) === 's:') {
            $token = substr($token, 2);
        }

        $dot_pos = strpos($token, '.');
        if ($dot_pos !== false) {

            $sections = explode('.', $token);
            if (count($sections) == 2) {
                $hmac_in = substr($token, $dot_pos + 1);
                $token = substr($token, 0, $dot_pos);
                $hmac_calc = hmacEncode($token, $secret); // str_replace('=', '', base64_encode(hash_hmac('sha256', $token, $secret, true)));
                if ($hmac_calc === $hmac_in) {
                    $sid  = $token;
                    return true;
                }
            }
            elseif (count($sections) == 3) {
                $token = $sections[0]; // sid
                $hmac_in = $sections[1];
                $ver = $sections[2]; // v1
                if ($ver == 'v1') {
                    $hmac_calc = hmacEncodeV2($token, $secret);
                }
                elseif ($ver == 'v2') {
                    $hmac_calc = bin2hex(openssl_encrypt($token, 'aes-128-cbc', $secret, OPENSSL_PKCS1_PADDING, env('LOGIN_TOKEN_ENCRYPT_IV', '75QWyIwYusltSfaD')));
                }
                elseif ($ver == 'v3@1' || $ver == 'v3@2' || $ver == 'v3@3') {
                    $data = ['sid' => $token];
                    if ($extra) {
                        $data = array_merge($data, $extra);
                    }
                    // error_log('hmacCheck:extra -> ' . json_encode($data));
                    // error_log('hmacCheck:' . $ver . ' -> ' . $hmac_in);
                    $hmac_calc = bin2hex(openssl_encrypt(json_encode($data), 'aes-128-cbc', $secret, OPENSSL_PKCS1_PADDING, env('LOGIN_TOKEN_ENCRYPT_IV', '75QWyIwYusltSfaD')));
                    if (env('LOGIN_TOKEN_DECRYPTED_CHECK')) {
                        $decrypted = openssl_decrypt(hex2bin($hmac_in), 'aes-128-cbc', $secret, OPENSSL_PKCS1_PADDING, env('LOGIN_TOKEN_ENCRYPT_IV', '75QWyIwYusltSfaD'));
                        if ($decrypted) {
                            $extra = json_decode($decrypted, true);
                            return isset($extra['sid']) && $extra['sid'] == $token;
                        }
                    }
                }
                if (strcmp($hmac_calc, $hmac_in) === 0) {
                    $sid = $token;
                    return true;
                }
            }
            elseif (count($sections) == 4) {
                $token = $sections[0];
                $hmac_in = $sections[1];
                $hmac_calc = hmacEncode($token, $secret); // str_replace('=', '', base64_encode(hash_hmac('sha256', $token, $secret, true)));
                if ($hmac_calc === $hmac_in) {
                    $ts = $sections[2];
                    $hmac_in2 = $sections[3];
                    $hmac_calc = hmacEncode($ts, $hmac_in); // str_replace('=', '', base64_encode(hash_hmac('sha256', $ts, $hmac_in, true)));
                    if ($hmac_calc === $hmac_in2) {
                        $sid  = $token;
                        return true;
                    } else {
                        error_log('Invalid ts');
                    }
                } else {
                    error_log('Invalid sid');
                }
            }
        }

        return false;
    }

}

if (! function_exists('generateHmac')) {
    function generateHmac($sid, $secret, $version = null, $extra = []) {
        // $hmac_calc = str_replace('=', '', base64_encode(hash_hmac('sha256', $sid, $secret, true)));

        // return 's:' . $secret . '.' . $hmac_calc;

        $encodeVersion = env('APP_AUTH_TOKEN_ENCODE_VERSION', $version);
        if ($encodeVersion == 'v1') {
            $encoded = hmacEncodeV2($sid, $secret);
        }
        elseif ($encodeVersion == 'v2') {
            $encoded = bin2hex(openssl_encrypt($sid, 'aes-128-cbc', $secret, OPENSSL_PKCS1_PADDING, env('LOGIN_TOKEN_ENCRYPT_IV', '75QWyIwYusltSfaD')));
        }
        elseif (in_array($encodeVersion, ['v3@1', 'v3@2', 'v3@3'])) {
            $data = ['sid' => $sid];
            if ($extra) {
                $data = array_merge($data, $extra);
            }
            // error_log('generateHmac:' . $version . ' -> ' . json_encode($data));
            $encoded = bin2hex(openssl_encrypt(json_encode($data), 'aes-128-cbc', $secret, OPENSSL_PKCS1_PADDING, env('LOGIN_TOKEN_ENCRYPT_IV', '75QWyIwYusltSfaD')));
        }
        elseif ($encodeVersion == 'v4') {
            $data = ['sid' => $sid];
            if ($extra) {
                $data = array_merge($data, $extra);
            }
            error_log('generateHmac:' . $version . ' -> ' . json_encode($data));
            $encoded = bin2hex(openssl_encrypt(json_encode($data), 'aes-128-cbc', $secret, OPENSSL_PKCS1_PADDING, env('LOGIN_TOKEN_ENCRYPT_IV', '75QWyIwYusltSfaD')));
            // $encoded .= '__' . base64_encode(json_encode($extra));
            $encoded .= '__' . bin2hex(openssl_encrypt(json_encode($extra), 'aes-128-cbc', $secret, OPENSSL_PKCS1_PADDING, env('LOGIN_TOKEN_ENCRYPT_IV', '75QWyIwYusltSfaD')));
        }
        else {
            $encoded = str_replace('=', '', base64_encode(hash_hmac('sha256', $sid, $secret, true)));
        }
        return 's:' . $sid . '.' . $encoded . ($encodeVersion ? '.' . $encodeVersion : '');
    }
}

function isWeixin(){
    if ( strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger') !== false ) {
        return true;
    }
    return false;
}

/**
 * @param int $len Max = 160
 * @param string $type
 * @return string
 */
function randomChars($len = 6, $type ='mix')
{
    $maxlen = 160;
    $len = intval($len);
    if($len > $maxlen) $len = $maxlen;
    switch ($type) {
        case 'int':
            $template = '0123456789012345678901234567890123456789012345678901234567890123456789012345678901234567899012345678901234567890123456789012345678990123456789012345678901234567';
            break;
        case 'lowchar':
            $template = 'abcdefghijklmnopqrstuvwxyzabcdefghijklmnopqrstuvwxyzabcdefghijklmnopqrstuvwxyzabcdefghijklwxyzabcdefghijklmnopqrstuvwxyzabcdefghwxyzabcdefghijklmnopqrstuvwxyzab';
            break;
        case 'upchar':
            $template = 'ABCDEFGHIJKLMNOPQRSTUVWXYZABCDEFGHIJKLMNOPQRSTUVWXYZABCDEFGHIJKLMNOPQRSTUVWXYZABCDEFGHIJKLWXYZABCDEFGHIJKLMNOPQRSTUVWXYZABCDEFGHIJKLMNOPQRSTUVWXYZABCDEFGHIJKLMN';
            break;
        case 'char':
            $template = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789MNOPQRSTUVWXYZabcdefghijk0123456789A';
            break;
        default:
            // 2025/06/13, 短信内容限制https://help.dahantc.com/docs/oss/1apkb302nt0tv.html
            $template = 'abcdefghijklmnopqrstuvwxyz0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ~!@#$%^&*()_+-={}:";<>,.?|abcdefghirtuvwxyz0123789ABCDFGHPQRSTUVWXYZ~!@#$%^&*()_+-={}:";<>,.?|';
            break;
    }
    $start = mt_rand(1, ($maxlen - $len));
    $string = str_shuffle($template);

    return substr($string, $start, $len);
}

function aesEncrypt($plaintext, $cipher = 'AES-128-CBC', $key = null)
{
    $key = $key ?: env('AES_ENCRYPT_KEY', 'x' . '~HyeC4XoFOl^DuV');
    $encrypted = aesEncryptSimple($plaintext, $cipher, $key, $iv);
    $ciphertextRaw = base64_decode($encrypted);
    $hmac = hash_hmac('sha256', $ciphertextRaw, $key, true);
    return base64_encode($iv . $hmac . $ciphertextRaw);
}   

function aesEncryptSimple($plaintext, $cipher = 'AES-128-CBC', $key = null, &$iv = null)
{
    $key = $key ?: env('AES_ENCRYPT_KEY', 'x' . '~HyeC4XoFOl^DuV');
    $ivlen = openssl_cipher_iv_length($cipher);
    $iv = openssl_random_pseudo_bytes($ivlen);
    $ciphertextRaw = openssl_encrypt($plaintext, $cipher, $key, OPENSSL_PKCS1_PADDING, $iv);
    return base64_encode($ciphertextRaw);
}

function aesDecrypt($plaintext, $cipher = 'AES-128-CBC', $key = null)
{
    // AES-128-CBC  ->  16 bit
    $key = $key ?: env('AES_ENCRYPT_KEY', 'x' . '~HyeC4XoFOl^DuV');
    $c = base64_decode($plaintext);
    $ivlen = openssl_cipher_iv_length($cipher);
    $iv = substr($c, 0, $ivlen);
    $hmac = substr($c, $ivlen, $sha2len = 32);
    $ciphertextRaw = substr($c, $ivlen + $sha2len);
    $originalPlaintext = openssl_decrypt($ciphertextRaw, $cipher, $key, OPENSSL_PKCS1_PADDING, $iv);
    $calcmac = hash_hmac('sha256', $ciphertextRaw, $key, true);
    if (hash_equals($hmac, $calcmac))  {
        return $originalPlaintext;
    }
    return false;
}

function jsonAesEncrypt($plaintext, $cipher = 'AES-128-CBC', $key = null, $iv = null)
{
    $key = $key ?: env('AES_ENCRYPT_KEY', 'x' . '~HyeC4XoFOl^DuV');
    $iv = $iv ?: env('AES_ENCRYPT_IV', 'Yl#T^a6zJfYFRsqJ');
    $ciphertext_raw = openssl_encrypt($plaintext, $cipher, $key, OPENSSL_RAW_DATA, $iv);
    $hmac = hash_hmac('sha256', $ciphertext_raw, $key, true);
    return base64_encode(';' . json_encode(['iv' => base64_encode($iv), 'hmac' => base64_encode($hmac), 'raw' => base64_encode($ciphertext_raw)]));
}
function jsonAesDecrypt($plaintext, $cipher = 'AES-128-CBC', $key = null, $iv = null)
{
    $key = $key ?: env('AES_ENCRYPT_KEY', 'x' . '~HyeC4XoFOl^DuV');
    $c = base64_decode($plaintext);
    $json = json_decode(ltrim($c, ';'), true);
    if ($json) {
        $iv = $iv ?: base64_decode($json['iv']);
        $hmac = base64_decode($json['hmac']);
        $ciphertextRaw = base64_decode($json['raw']);
        $originalPlaintext = openssl_decrypt($ciphertextRaw, $cipher, $key, OPENSSL_RAW_DATA, $iv);
        $calcmac = hash_hmac('sha256', $ciphertextRaw, $key, true);
        if (hash_equals($hmac, $calcmac))  {
            return $originalPlaintext;
        }
    }
    return false;
}

function sanxiaAesDecrypt($plaintext, $delimiter = null, $key = null, $iv = null, $cipher = 'AES-128-CBC')
{
    $key = $key ?: env('AES_ENCRYPT_SANXIA_KEY', 'x' . '~HyeC4XoFOl^DuV');
    $iv = $iv ?: env('AES_ENCRYPT_SANXIA_IV', 'aaaaaaaaaaaaaaaa');
    $delimiter = $delimiter ?: env('AES_ENCRYPT_SANXIA_DELIMITER', '12345678901234567890123456789012');
    $c = base64_decode($plaintext);
    if ($c) {
        $ciphertextRaw = substr($c, strlen($iv . $delimiter));
        return openssl_decrypt(base64_decode($ciphertextRaw), $cipher, $key, OPENSSL_RAW_DATA, $iv);
    }
    return false;
}


function strToBin($str)
{
    $arr = preg_split('/(?<!^)(?!$)/u', $str);
    foreach($arr as &$v){
        $temp = unpack('H*', $v);
        $v = base_convert($temp[1], 16, 2);
        unset($temp);
    }
    return join('',$arr);
}

/**
 * Recursive diff the arrays.
 *
 * @param array|null $aArray1
 * @param array|null $aArray2
 * @param bool $strict If false, ignore the empty value and the not exist key is equal
 * @return array|null
 */
function arrayRecursiveDiff($aArray1, $aArray2, $strict = true) {
    if (is_null($aArray1)) {
        return $aArray2;
    }
    if (is_null($aArray2)) {
        return $aArray1;
    }
    if (!is_array($aArray1) && !is_array($aArray2)) {
        error_log('[WARN] array1 or array2 is not array');
        return [];
    }
    $aReturn = array();

    foreach ($aArray1 as $mKey => $mValue) {
        if (array_key_exists($mKey, $aArray2)) {
            if (is_array($mValue)) {
                $aRecursiveDiff = arrayRecursiveDiff($mValue, $aArray2[$mKey]);
                if (count($aRecursiveDiff)) { $aReturn[$mKey] = $aRecursiveDiff; }
            } else {
                if ($mValue != $aArray2[$mKey]) {
                    $aReturn[$mKey] = $mValue;
                }
            }
        } else {
            if (!$strict && !$mValue) continue;
            $aReturn[$mKey] = $mValue;
        }
    }

    return $aReturn;
}

function sameArrays($array1, $array2)
{
    $tmp = arrayRecursiveDiff($array1, $array2);
    if ($tmp) {
        return false;
    }
    $tmp = arrayRecursiveDiff($array2, $array1);
    if ($tmp) {
        return false;
    }
    return true;
}

if (!function_exists('dd')) {
    /**
     * 参数打印
     * @param ...$params
     * @return void
     */
    function dd(...$params)
    {
        foreach ($params as $param) {
            highlight_string(var_export($param, true) . PHP_EOL . '---------------------------' . PHP_EOL);
        }
        die;
    }
}

function get_request_ip()
{
    $ip = FALSE;
    //客户端IP 或 NONE
    if(!empty($_SERVER['HTTP_CLIENT_IP'])){
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    }

    //多重代理服务器下的客户端真实IP地址（可能伪造）,如果没有使用代理，此字段为空
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode (', ', $_SERVER['HTTP_X_FORWARDED_FOR']);
        if ($ip) { array_unshift($ips, $ip); $ip = FALSE; }
        for ($i = 0; $i < count($ips); $i++) {
            if (!preg_match('#^(10│172.16│192.168).#', $ips[$i])) {
                $ip = $ips[$i];
                break;
            }
        }
    }

    //客户端IP 或 (最后一个)代理服务器 IP
    return ($ip ? $ip : $_SERVER['REMOTE_ADDR']);
}

function get_module_class_with_loader_no_ref($className, $container, $prefix = '\\App\\Models\\', $loadAppModule = null)
{
    return get_module_class_with_loader($className, $container, $prefix, $loadAppModule);
}

/**
 * Get class of the app module.
 *
 * @param string $className Classname loading
 * @param \Key\Container $container
 * @param string $prefix Class namespace prefix, default: \App\Models\
 * @param string $loadAppModule Special app module name, if better performance that it should be set
 * @return closure|bool
 */
function get_module_class_with_loader(&$className, $container, $prefix = '\\App\\Models\\', $loadAppModule = null)
{
    $originClassName = $className;
    $className = $prefix . ucfirst($className);
    if (!class_exists($className)) {
        $currModelName = $container->offsetExists('current_module') ? $container['current_module']->getName() : null;
        // file_put_contents('/tmp/get_module_class_with_loader.log', 'current model name: ' . $currModelName . PHP_EOL, FILE_APPEND);
        $found = false;
        if ($container->offsetExists('modules')) {
            $modules = $container['modules'];
            if ($loadAppModule && $loadAppModule != $currModelName && isset($modules[$loadAppModule])) {
                $modules[$loadAppModule]->registerClasses($container);
                if (class_exists($className)) {
                    // error_log('1load module from app module: ' . $modules[$loadAppModule]->getName());
                    $found = true;
                }
                else {
                    $classLoaderDef = $modules[$loadAppModule]->getClassLoaderDef();
                    if ($classLoaderDef) {
                        foreach ($classLoaderDef as $def) {
                            $newClassName = $def['ns'] . 'Models\\'. ucfirst($originClassName);
                            if (class_exists($newClassName)) {
                                // error_log('2load module from app module: ' . $modules[$loadAppModule]->getName());
                                $className = $newClassName;
                                $found = true;
                                break;
                            }
                        }
                    }

                }
            }
            else {
                // try to load all modules classes to find special model
                foreach ($modules as $module) {
                    // file_put_contents('/tmp/get_module_class_with_loader.log', 'model name: ' . $module->getName() . PHP_EOL, FILE_APPEND);
                    if ($module->getName() != $currModelName) {
                        $module->registerClasses($container);
                        if (class_exists($className)) {
                            // error_log('3load module from app module: ' . $module->getName());
                            $found = true;
                            break;
                        }
                    }
                    else {
                        $classLoaderDef = $module->getClassLoaderDef();
                        if ($classLoaderDef) {
                            foreach ($classLoaderDef as $def) {
                                $newClassName = $def['ns'] . 'Models\\' . ucfirst($originClassName);
                                // file_put_contents('/tmp/get_module_class_with_loader.log', 'new class name: ' . $newClassName . PHP_EOL, FILE_APPEND);
                                if (class_exists($newClassName)) {
                                    // error_log('4load module from app module: ' . $module->getName());
                                    $className = $newClassName;
                                    $found = true;
                                    break 2;
                                }
                            }
                        }
    
                    }
                }
            }
        }
        if (!$found) {
            return false;
        }
    }
    return function($params) use($className) {
        return new $className($params);
    };
}

/**
 * Use filtered string as filename.
 * Filter some special characters.
 *
 * @param string $str
 * @param string $replacedChar
 * @return string
 */
function filter_string_to_filename($str, $replacedChar = '_')
{
    return str_replace(['/', '\\', ':', '*', '"', '<', '>', '|', '?', '%', '!', '\''], $replacedChar, $str);
}

/**
 * Make dot key splited to array attribute.
 * For example: ['a.b.c' => 1] ==> ['a' => ['b' => ['c' => 1]]]
 * 
 * @param array $props
 * @return void
 */
function dot_key_to_array(&$props = [])
{
    foreach ($props as $key => $val) {
        if (strpos($key, '.') !== false) {
            $pieces = explode('.', $key);
            $pieces = array_reverse($pieces);
            $ref = [];
            foreach ($pieces as $idx => $piece) {
                if ($idx === 0) {
                    $ref[$piece] = $val;
                }
                else {
                    $ref[$piece] = $ref;
                    unset($ref[$pieces[$idx - 1]]);
                }
            }
    
            $props = array_merge_recursive($props, $ref);
            unset($props[$key]);
        }
    }
}

/**
 * array_merge_recursive does indeed merge arrays, but it converts values with duplicate
 * keys to arrays rather than overwriting the value in the first array with the duplicate
 * value in the second array, as array_merge does. I.e., with array_merge_recursive,
 * this happens (documented behavior):
 *
 * array_merge_recursive(array('key' => 'org value'), array('key' => 'new value'));
 *     => array('key' => array('org value', 'new value'));
 *
 * array_merge_recursive_distinct does not change the datatypes of the values in the arrays.
 * Matching keys' values in the second array overwrite those in the first array, as is the
 * case with array_merge, i.e.:
 *
 * array_merge_recursive_distinct(array('key' => 'org value'), array('key' => 'new value'));
 *     => array('key' => array('new value'));
 *
 * Parameters are passed by reference, though only for performance reasons. They're not
 * altered by this function.
 *
 * @param array $array1
 * @param array $array2
 * @return array
 * @author Daniel <daniel (at) danielsmedegaardbuus (dot) dk>
 * @author Gabriel Sobrinho <gabriel (dot) sobrinho (at) gmail (dot) com>
 */
function array_merge_recursive_distinct ( array &$array1, array &$array2 )
{
  $merged = $array1;

  foreach ( $array2 as $key => &$value )
  {
    if ( is_array ( $value ) && isset ( $merged [$key] ) && is_array ( $merged [$key] ) )
    {
      $merged [$key] = array_merge_recursive_distinct ( $merged [$key], $value );
    }
    else
    {
      $merged [$key] = $value;
    }
  }

  return $merged;
}

/**
 * A more inuitive way of sorting multidimensional arrays using array_msort() in just one line, you don't have to divide the original array into per-column-arrays.
 * Sample: 
 *    $arr2 = array_msort($arr1, array('name'=>SORT_DESC, 'cat'=>SORT_ASC));
 * 
 * @link https://www.php.net/manual/zh/function.array-multisort.php#91638
 * @param array $array
 * @param array $cols
 * @return array Sorted array
 */
function array_msort($array, $cols)
{
    $colarr = array();
    foreach ($cols as $col => $order) {
        $colarr[$col] = array();
        foreach ($array as $k => $row) { $colarr[$col]['_'.$k] = strtolower($row[$col]); }
    }
    $eval = 'array_multisort(';
    foreach ($cols as $col => $order) {
        $eval .= '$colarr[\''.$col.'\'],'.$order.',';
    }
    $eval = substr($eval,0,-1).');';
    eval($eval);
    $ret = array();
    foreach ($colarr as $col => $arr) {
        foreach ($arr as $k => $v) {
            $k = substr($k,1);
            if (!isset($ret[$k])) $ret[$k] = $array[$k];
            $ret[$k][$col] = $array[$k][$col];
        }
    }
    return $ret;

}

if (!function_exists('object_to_array')) {
    /**
     * Convert a object to an array.
     * 
     * @param mixed $obj
     * @return array
     */
    function object_to_array($obj)
    {
        $_arr = is_object($obj) ? get_object_vars($obj) : $obj;
        $arr = [];
        if (is_array($_arr)) {
            foreach ($_arr as $key => $val) {
                $val = (is_array($val)) || is_object($val) ? object_to_array($val) : $val;
                $arr[$key] = $val;
            }
        }
        return $arr;
    }
}

/**
 * 
 * @link https://www.php.net/manual/zh/function.apache-response-headers.php#91174
 */
if (!function_exists('apache_response_headers')) {
    function apache_response_headers () {
        $arh = array();
        $headers = headers_list();
        foreach ($headers as $header) {
            $header = explode(":", $header);
            $arh[array_shift($header)] = trim(implode(":", $header));
        }
        return $arh;
    }
}

if (!function_exists('create_uuid')) {
    /**
     * 唯一随机数uuid，用于请求的防重放攻击，每次请求唯一，不能重复使用。
     * 格式为A-B-C-D-E（A、B、C、D、E的字符位数分别为8、4、4、4、12）。
     * 例如，8d1e6a7a-f44e-40d5-aedb-fe4a1c80f434
     */
    function create_uuid($hyphen = null) {
        $uuid = '';
        if (function_exists('com_create_guid')) {
            $uuid = com_create_guid();
        }
        else {
            mt_srand((int) microtime(true) * 10000);
            $charid = strtoupper(md5(uniqid(rand(), true)));
            $hyphen = is_null($hyphen) ? chr(45) : $hyphen; // '-'
            $uuid .= substr($charid, 0, 8) . $hyphen
                . substr($charid, 8, 4) . $hyphen
                . substr($charid, 12, 4) . $hyphen
                . substr($charid, 16, 4) . $hyphen
                . substr($charid, 20, 12);
        }
        return $uuid;
    }
}

if (!function_exists('base64UrlEncode')) {
    function base64UrlEncode($str)
    {
        return rtrim(strtr(base64_encode($str), '+/', '-_'), '=');
    }
}

if (!function_exists('base64UrlDecode')) {
    function base64UrlDecode($data)
    {
        return base64_decode(str_pad(strtr($data, '-_', '+/'), strlen($data) % 4, '=', STR_PAD_RIGHT));
    }
}

if (!function_exists('filterFilenameCharacters')) {
    /**
     * 文件名特殊字符过滤
     * @param string $filename 文件名,不带后缀
     * @return array|string|string[]
     */
    function filterFilenameCharacters($filename)
    {
        return str_replace(['/', '\\', ':', '*', '"', '<', '>', '|', '?', '+', '.', ' '], '_', $filename);
    }
}

    /**
     * 对数组进行分组聚合
     * @param array $array
     * @param string[] $keys 分组的属性, 例如：['name', 'age']
     * @return array
     */
    function array_group_by($array, $keys)
    {
        if(!is_array($keys) || count($keys) == 1)
        {
            $key = is_array($keys) ? array_shift($keys) : $keys;
            return array_reduce($array, function($tmp_result, $item) use ($key)
            {
                $tmp_result[$item[$key]][] = $item;
                return $tmp_result;
            });
        }
        else
        {
            $keys = array_values($keys);
            $result = array_group_by($array, array_shift($keys));
            foreach ($result as $k=>$value)
            {
                $result[$k] = array_group_by($value, $keys);
            }
            return $result;
        }
    }

/**
 * 智能字符串脱敏处理
 * 
 * @param string $value 原始字符串
 * @param array $options 配置选项：
 *     - 'mask_char'    : 替换字符 (默认 '*')
 *     - 'replace_len'  : 替换长度 (默认 4)
 *     - 'keep_prefix'  : 保留前几位 (默认 3)
 *     - 'keep_suffix'  : 保留后几位 (默认 4)
 * @return string 脱敏后的字符串
 */
function str_desensitize($value, array $options = []) {
    // 参数合并默认值
    $options = array_merge([
        'mask_char' => '*',
        'replace_len' => 4,
        'keep_prefix' => 3,
        'keep_suffix' => 4,
    ], $options);

    // 空值处理
    if (!is_string($value) || $value === '') {
        return $value;
    }

    // 邮箱特殊处理
    if (strpos($value, '@') !== false) {
        return mask_email($value, $options);
    }

    return mask_common_string($value, $options);
}

/**
 * 邮箱脱敏处理
 */
function mask_email($email, $options) {
    $parts = explode('@', $email, 2);
    $localPart = $parts[0];
    $domain = '@' . $parts[1];
    
    // 处理邮箱本地部分
    return mask_common_string($localPart, $options) . $domain;
}

/**
 * 普通字符串脱敏处理
 */
function mask_common_string($value, $options) {
    // 多字节安全处理
    $length = function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
    $replaceLen = max(1, (int)$options['replace_len']);
    
    // 处理保留位数超过字符串长度的情况
    $keepSum = $options['keep_prefix'] + $options['keep_suffix'];
    if ($keepSum >= $length) {
        $options['keep_prefix'] = 1;
        $options['keep_suffix'] = 1;
        $keepSum = 2;
    }

    // 字符串长度不足时直接返回全掩码
    if ($length <= $replaceLen) {
        return str_repeat($options['mask_char'], $replaceLen);
    }

    // 截取保留部分
    $substrFunc = function_exists('mb_substr') ? 'mb_substr' : 'substr';
    $prefix = $options['keep_prefix'] > 0 
        ? $substrFunc($value, 0, $options['keep_prefix'])
        : '';
    
    $suffix = $options['keep_suffix'] > 0 
        ? $substrFunc($value, -$options['keep_suffix'])
        : '';

    return $prefix . str_repeat($options['mask_char'], $replaceLen) . $suffix;
}

function make_star($str)
{
    return str_desensitize($str);
}
// 脱敏数组某些字段
function desensitize_array_fields($array, $fields, $replace = '******')
{
    if (!is_array($array)) {
        throw new InvalidArgumentException('First argument must be an array.');
    }
    if (!is_array($fields)) {
        $fields = (array) $fields;
    }
    $fieldMap = array_flip($fields);
    foreach ($array as $key => $value) {
        if (isset($fieldMap[$key])) {
            $array[$key] = $replace;
        }
    }
    return $array;
}

/**
 * 对二维数组某些字段进行脱敏。
 * @param array $arr 待处理的二维数组
 * @param string[] $keys 待处理的字段，例如`["username", "email", "abc.xyz"]`
 * @return void
 */
function desensitize_array(&$arr, $keys = []) {
    if (!is_array($arr) || empty($keys)) {
        return;
    }
    
    foreach ($arr as &$subArr) {
        if (!is_array($subArr)) continue;
        
        foreach ($keys as $key) {
            if ($val = ArrayGet($subArr, $key)) {
                ArraySet($subArr, $key, str_desensitize($val));
            }
        }
    }
}

function is_mobile($mobile) {
    // 中国手机号
    if (preg_match('/^(\+?86)?1[3-9]\d{9}$/', $mobile)) {
        return true;
    }
    // 其他国际号码（简单验证）
    return preg_match('/^\+\d{1,4}\d{6,14}$/', $mobile);
}

function asyncUrlCall($url, $params = [], $headers = [])
{
    $ch = curl_init();
    
    $optHeaders = [];
    if ($headers) {
        foreach ($headers as $key => $value) {
            $optHeaders[] = $key . ': ' . $value;
        }
    }
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $optHeaders);
    curl_setopt($ch, CURLOPT_TIMEOUT, 1);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
    
    // 开启异步处理
    curl_multi_init();
    $mh = curl_multi_init();
    curl_multi_add_handle($mh, $ch);
    
    $active = null;
    do {
        $status = curl_multi_exec($mh, $active);
        if ($active) {
            curl_multi_select($mh);
        }
    } while ($active && $status == CURLM_OK);
    
    $response = curl_multi_getcontent($ch);
    curl_multi_remove_handle($mh, $ch);
    curl_multi_close($mh);
    curl_close($ch);
    error_log('==asyncUrlCall== response = ' . $response);
    return $response;
}

/**
 * 判断一个时间范围是整月。
 * 
 * @param string $startTime 开始时间，例如2025-06-01
 * @param string $endTime 结束时间，例如2025-06-30
 * @return bool
 */
function isWholeMonth(string $startDate, string $endDate)
{
    $start = new DateTime($startDate);
    $end = new DateTime($endDate);

    // 检查起始日为当月1日
    if ($start->format('j') != 1) return false;

    // 检查结束日为当月最后一天
    $expectedEnd = clone $start;
    $expectedEnd->modify('last day of this month');
    
    return $end->format('Y-m-d') === $expectedEnd->format('Y-m-d');
}

function openssl_encrypt_compat($plaintext, $password)
{
    // 1. 生成 8 字节随机 salt
    $salt = random_bytes(8);

    // 2. 使用 PBKDF2 派生密钥和 IV
    // OpenSSL 默认: digest=sha256, iterations=10000
    // 输出 32 (key) + 16 (iv) = 48 字节
    $key_iv = hash_pbkdf2('sha256', $password, $salt, 10000, 48, true);
    $key = substr($key_iv, 0, 32);  // AES-256 需要 32 字节密钥
    $iv = substr($key_iv, 32, 16); // CBC 模式需要 16 字节 IV

    // 3. 加密（自动 PKCS#7 填充）
    $ciphertext = openssl_encrypt($plaintext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);

    // 4. 添加 "Salted__" + salt 头
    $salted_header = "Salted__" . $salt;
    $encrypted_raw = $salted_header . $ciphertext;

    // 5. Base64 编码
    return base64_encode($encrypted_raw);
}

function openssl_decrypt_compat($base64_ciphertext, $password)
{
    $data = base64_decode($base64_ciphertext);

    // 检查是否以 "Salted__" 开头
    if (substr($data, 0, 8) !== "Salted__") {
        throw new Exception("Missing 'Salted__' header");
    }

    $salt = substr($data, 8, 8);
    $ciphertext = substr($data, 16);

    // 派生 key 和 iv
    $key_iv = hash_pbkdf2('sha256', $password, $salt, 10000, 48, true);
    $key = substr($key_iv, 0, 32);
    $iv = substr($key_iv, 32, 16);

    return openssl_decrypt($ciphertext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
}

/**
 * Validate auth token.
 * @param string $token
 * @param string $secret
 * @param string $sid
 * @param array $extra
 * @return bool
 */
function validate_auth_token($token, $secret, &$sid = null, $extra = [])
{
    // token sample - s:h83jsccrgcg16l2cdiqmrinrgf.bc4be083f1a9a8a9c9f0b443d7ec12f956e7dc8d9585f056a4d887b70798e1c043dd5314bca64fc5f1839bb9a38fbcf52f3c95c1fa710363d6c7aff85e022e9bedea447cef9eac91686d69799b08166abe09f5bdd683121b238ae670e4baad88.v3
    $extra = is_array($extra) ? $extra : [];
    $token1 = substr($token, 2);
    $pieces = explode('.', $token1);
    $sid = $pieces[0];
    $ver = $pieces[2] ?? null;
    // error_log('[validateSessionToken] ver: ' . $ver);
    switch ($ver) {
        case 'v3@1':
            $extra['ua'] = base64_encode($_SERVER['HTTP_USER_AGENT']);
            $ret = hmacCheck($token, $secret, $sid, $extra);
            break;
        case 'v3@2':
            $extra['ip'] = get_request_ip();
            $ret = hmacCheck($token, $secret, $sid, $extra);
            break;
        case 'v3@3':
            $extra['ua'] = base64_encode($_SERVER['HTTP_USER_AGENT']);
            $extra['ip'] = get_request_ip();
            $ret = hmacCheck($token, $secret, $sid, $extra);
            break;
        case 'v1':
        case 'v2':
        default:
            $ret = hmacCheck($token, $secret, $sid);
    }
    return $ret;
}

/**
 * Download the file via CURL.
 * 
 * @param string $url File url
 * @param string $savePath Downloaded file path
 * @param int $timeout The maximum number of seconds to allow cURL functions to execute
 * @return bool
 */
function curl_download($url, $savePath, $timeout = 180) {
    // 打开本地文件用于写入（二进制安全）
    $fp = fopen($savePath, 'wb');
    if ($fp === false) {
        error_log("无法创建本地文件：{$savePath}\n");
        return false;
    }

    // 初始化 cURL
    $ch = curl_init($url);
    if ($ch === false) {
        echo "cURL 初始化失败\n";
        fclose($fp);
        return false;
    }

    // 设置 cURL 选项
    curl_setopt_array($ch, [
        CURLOPT_FILE        => $fp,           // 将输出直接写入文件句柄
        CURLOPT_FOLLOWLOCATION => true,       // 跟随重定向（最多 3 次）
        CURLOPT_MAXREDIRS    => 3,
        CURLOPT_TIMEOUT      => $timeout ?: 180,            // 超时时间（秒）
        CURLOPT_USERAGENT    => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36', // 模拟浏览器
        CURLOPT_SSL_VERIFYPEER => false,        // 验证 SSL 证书（生产环境建议开启）
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);

    // 执行下载
    $result = curl_exec($ch);

    // 检查是否有错误
    if ($result === false) {
        error_log("cURL 错误：" . curl_error($ch));
        curl_close($ch);
        fclose($fp);
        return false;
    }

    // 检查 HTTP 状态码
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($httpCode >= 400) {
        error_log("HTTP 请求失败，状态码：{$httpCode}");
        curl_close($ch);
        fclose($fp);
        // 删除可能已创建的损坏文件
        unlink($savePath);
        return false;
    }

    // 关闭 cURL 和文件句柄
    curl_close($ch);
    fclose($fp);

    // echo "文件下载成功，已保存至：{$savePath}\n";
    return true;
}