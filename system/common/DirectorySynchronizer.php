<?php

namespace App\Common;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * 目录同步工具类
 */
class DirectorySynchronizer
{
    /**
     * 同步两个目录
     * @param string $dirA 源目录路径
     * @param string $dirB 目标目录路径
     * @return array 同步结果统计
     */
    public static function sync($dirA, $dirB)
    {
        $result = [
            'overwritten' => 0,
            'copied' => 0,
            'deleted' => 0,
            'errors' => []
        ];

        // 验证目录是否存在
        if (!is_dir($dirA)) {
            $result['errors'][] = "源目录不存在: {$dirA}";
            return $result;
        }

        if (!is_dir($dirB)) {
            if (!mkdir($dirB, 0777, true)) {
                $result['errors'][] = "无法创建目标目录: {$dirB}";
                return $result;
            }
        }

        // 获取目录文件列表
        $filesA = self::getFileList($dirA);
        $filesB = self::getFileList($dirB);

        // 处理A中有但B中没有的文件（复制）
        foreach (array_diff($filesA, $filesB) as $file) {
            $src = "{$dirA}/{$file}";
            $dest = "{$dirB}/{$file}";
            
            // 确保目标目录存在
            $destDir = dirname($dest);
            if (!is_dir($destDir)) {
                mkdir($destDir, 0777, true);
            }

            if (copy($src, $dest)) {
                $result['copied']++;
            } else {
                $result['errors'][] = "无法复制文件: {$file}";
            }
        }

        // 处理B中有但A中没有的文件（删除）
        foreach (array_diff($filesB, $filesA) as $file) {
            $path = "{$dirB}/{$file}";
            if (unlink($path)) {
                $result['deleted']++;
            } else {
                $result['errors'][] = "无法删除文件: {$file}";
            }
        }

        // 处理同名但内容不同的文件（覆盖）
        foreach (array_intersect($filesA, $filesB) as $file) {
            $src = "{$dirA}/{$file}";
            $dest = "{$dirB}/{$file}";
            
            if (!self::isSameFile($src, $dest)) {
                if (copy($src, $dest)) {
                    $result['overwritten']++;
                } else {
                    $result['errors'][] = "无法覆盖文件: {$file}";
                }
            }
        }

        return $result;
    }

    /**
     * 获取目录下所有文件的相对路径
     * @param string $dir 目录路径
     * @return array 文件列表
     */
    private static function getFileList($dir)
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $path) {
            if ($path->isFile()) {
                $files[] = substr($path->getPathname(), strlen($dir) + 1);
            }
        }

        return $files;
    }

    /**
     * 比较两个文件内容是否相同
     * @param string $file1 文件1路径
     * @param string $file2 文件2路径
     * @return bool
     */
    private static function isSameFile($file1, $file2)
    {
        return file_exists($file1) && 
               file_exists($file2) && 
               md5_file($file1) === md5_file($file2);
    }
}

// 使用示例
// $result = DirectorySynchronizer::sync('/path/to/dirA', '/path/to/dirB');
// print_r($result);