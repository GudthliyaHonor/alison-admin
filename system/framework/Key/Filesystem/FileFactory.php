<?php
/**
 * Key framework.
 *
 * @package Key
 * @copyright 2016 keylogic.com
 * @version 0.1.0
 * @link http://www.keylogic.com
 */

namespace Key\Filesystem;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Class FileFactory
 * @package Key\Filesystem
 */
class FileFactory
{
    const DEFAULT_MIME_TYPE = 'application/octet-stream';

    public static function startsWith($haystack, $needle)
    {
        return substr_compare ( $haystack , $needle , 0 , strlen ( $needle ) ) === 0 ;
    }

    /**
     * Get cache storage.
     *
     * @return mixed
     */
    public static function getCacheStorage()
    {
        return env('FILE_CACHE_FOLDER', sys_get_temp_dir());
    }

    /**
     * Get file storage.
     *
     * @return string
     */
    public static function getFileStorage()
    {
        return rtrim(env('FILE_STORAGE_FOLDER', FILE_PATH), DIRECTORY_SEPARATOR);
    }

    public static function getExportStorage()
    {
        return rtrim(env('FILE_EXPORT_FOLDER', sys_get_temp_dir()), DIRECTORY_SEPARATOR);
    }

    /**
     * Get file instance.
     *
     * @param string $file File path
     * @return \Key\Filesystem\File
     */
    public static function getInstance($file)
    {
        $full_path = static::getFileStorage() . DS . $file;
        if (file_exists($full_path)) {
            $mime_type = mime_content_type($full_path);

            if (!$mime_type) {
                $mime_type = static::DEFAULT_MIME_TYPE;
            }

            $prefix = explode('/', $mime_type);

            $className = 'Key\\Filesystem\\'.ucfirst($prefix[0]);

            if (class_exists($className)) {
                $class = new $className($file, $mime_type);
            } else {
                $class = new File($file, $mime_type);
            }

            return $class;
        }

        throw new \InvalidArgumentException('File must be exist.');
    }

    /**
     * Get local file cache.
     * 
     * @param string $file Cache file name, such as `queue_coll__queue_2026_1`
     * @param int $ttl Check time
     * @param bool $deleteWhenExpired If true, delete the cache file when file expired
     * @param string $cachePath Full path of the cache file
     * @return string|null
     */
    public static function getLocalFileCache($file, $ttl = 86400, $deleteWhenExpired = false, &$cachePath = null)
    {
        $cachePath = static::getCacheStorage() . DIRECTORY_SEPARATOR . ltrim($file, '\/');
        if (is_readable($cachePath)) {
            if ($ttl == -1 || (time() - filectime($cachePath)) < $ttl) {
                // error_log('read cache: ' . $cachePath);
                $content = file_get_contents($cachePath); // read the file to update access time
                if ($content) {
                    return json_decode($content, true);
                }
            }
            else {
                if ($deleteWhenExpired && file_exists($cachePath)) {
                    // error_log('expired cache: ' . $cachePath);
                    unlink($cachePath);
                }
            }
        }
        return null;
    }

    public static function setLocalFileCache($file, $data = [])
    {
        $cachePath = static::getCacheStorage() . DIRECTORY_SEPARATOR . ltrim($file, '\/');
        $ret = file_put_contents($cachePath, json_encode($data));
        if ($ret) {
            return $cachePath;
        }
        return null;
    }

    /**
     * 清理目录下的所有文件和子目录
     * @param string $dirPath 要清理的目录路径
     * @param bool $removeSelf 是否删除目录本身
     * @return array 清理结果统计
     */
    public static function clean($dirPath, $removeSelf = false)
    {
        $result = [
            'files_deleted' => 0,
            'dirs_deleted' => 0,
            'errors' => []
        ];

        if (!is_dir($dirPath)) {
            $result['errors'][] = "目录不存在: {$dirPath}";
            return $result;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dirPath, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $path) {
            try {
                if ($path->isFile()) {
                    if (unlink($path->getPathname())) {
                        $result['files_deleted']++;
                    } else {
                        $result['errors'][] = "无法删除文件: {$path->getFilename()}";
                    }
                } elseif ($path->isDir()) {
                    if (rmdir($path->getPathname())) {
                        $result['dirs_deleted']++;
                    } else {
                        $result['errors'][] = "无法删除目录: {$path->getFilename()}";
                    }
                }
            } catch (\Exception $e) {
                $result['errors'][] = "处理 {$path->getFilename()} 时出错: " . $e->getMessage();
            }
        }

        if ($removeSelf && rmdir($dirPath)) {
            $result['dirs_deleted']++;
        }

        return $result;
    }
}