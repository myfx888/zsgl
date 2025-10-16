<?php
declare (strict_types = 1);

namespace app\service;

use think\facade\Filesystem;
use think\facade\Request;

/**
 * 文件上传服务类
 */
class FileUploadService
{
    /**
     * 上传单个文件
     */
    public static function uploadFile($file, $directory = 'uploads')
    {
        if (!$file) {
            return ['code' => 400, 'msg' => '请选择要上传的文件'];
        }
        
        // 验证文件类型
        $allowedTypes = [
            'image/jpeg', 'image/png', 'image/gif', 'image/webp',
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation'
        ];
        
        $mimeType = $file->getMime();
        if (!in_array($mimeType, $allowedTypes)) {
            return ['code' => 400, 'msg' => '不支持的文件类型'];
        }
        
        // 验证文件大小（10MB）
        if ($file->getSize() > 10 * 1024 * 1024) {
            return ['code' => 400, 'msg' => '文件大小不能超过10MB'];
        }
        
        try {
            // 上传文件
            $savename = Filesystem::putFile($directory, $file);
            
            if ($savename) {
                $filepath = $directory . '/' . $savename;
                return [
                    'code' => 200, 
                    'msg' => '上传成功', 
                    'data' => [
                        'file_path' => $filepath,
                        'file_name' => $file->getOriginalName(),
                        'file_size' => $file->getSize(),
                        'file_mime' => $mimeType
                    ]
                ];
            } else {
                return ['code' => 400, 'msg' => '上传失败'];
            }
        } catch (\Exception $e) {
            return ['code' => 400, 'msg' => '上传失败：' . $e->getMessage()];
        }
    }
    
    /**
     * 删除文件
     */
    public static function deleteFile($filepath)
    {
        if (empty($filepath)) {
            return ['code' => 400, 'msg' => '文件路径不能为空'];
        }
        
        try {
            $fullPath = root_path() . 'public/' . $filepath;
            
            if (file_exists($fullPath)) {
                if (unlink($fullPath)) {
                    return ['code' => 200, 'msg' => '删除成功'];
                } else {
                    return ['code' => 400, 'msg' => '删除失败'];
                }
            } else {
                return ['code' => 400, 'msg' => '文件不存在'];
            }
        } catch (\Exception $e) {
            return ['code' => 400, 'msg' => '删除失败：' . $e->getMessage()];
        }
    }
    
    /**
     * 获取文件信息
     */
    public static function getFileInfo($filepath)
    {
        if (empty($filepath)) {
            return ['code' => 400, 'msg' => '文件路径不能为空'];
        }
        
        try {
            $fullPath = root_path() . 'public/' . $filepath;
            
            if (file_exists($fullPath)) {
                $fileInfo = pathinfo($fullPath);
                $size = filesize($fullPath);
                $mime = mime_content_type($fullPath);
                
                return [
                    'code' => 200, 
                    'msg' => '获取成功', 
                    'data' => [
                        'file_path' => $filepath,
                        'file_name' => $fileInfo['basename'],
                        'file_size' => $size,
                        'file_mime' => $mime,
                        'file_ext' => $fileInfo['extension'] ?? '',
                        'create_time' => date('Y-m-d H:i:s', filemtime($fullPath))
                    ]
                ];
            } else {
                return ['code' => 400, 'msg' => '文件不存在'];
            }
        } catch (\Exception $e) {
            return ['code' => 400, 'msg' => '获取失败：' . $e->getMessage()];
        }
    }
}