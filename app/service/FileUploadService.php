<?php
declare (strict_types = 1);

namespace app\service;

use think\facade\Filesystem;
use think\facade\Request;
use think\facade\Log;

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
            // 记录上传开始日志
            Log::info('文件上传开始', [
                'original_name' => $file->getOriginalName(),
                'size' => $file->getSize(),
                'mime_type' => $mimeType,
                'directory' => $directory
            ]);
            
            // 检查目标目录是否存在，不存在则创建
            $uploadPath = root_path() . 'public/' . $directory;
            if (!is_dir($uploadPath)) {
                if (!mkdir($uploadPath, 0755, true)) {
                    Log::error('创建上传目录失败', ['directory' => $directory, 'path' => $uploadPath]);
                    return ['code' => 400, 'msg' => '创建上传目录失败'];
                }
                Log::info('创建上传目录成功', ['directory' => $directory, 'path' => $uploadPath]);
            }
            
            // 上传文件
            $savename = Filesystem::putFile($directory, $file);
            
            if ($savename) {
                $filepath = $directory . '/' . $savename;
                
                // 记录上传成功日志
                Log::info('文件上传成功', [
                    'original_name' => $file->getOriginalName(),
                    'save_name' => $savename,
                    'file_path' => $filepath,
                    'size' => $file->getSize(),
                    'mime_type' => $mimeType
                ]);
                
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
                Log::error('文件上传失败，返回空值', [
                    'original_name' => $file->getOriginalName(),
                    'directory' => $directory
                ]);
                return ['code' => 400, 'msg' => '上传失败：文件保存失败'];
            }
        } catch (\think\exception\ValidateException $e) {
            // 验证异常
            Log::error('文件上传验证失败', [
                'original_name' => $file->getOriginalName(),
                'error' => $e->getMessage(),
                'error_code' => $e->getCode()
            ]);
            return ['code' => 400, 'msg' => '文件验证失败：' . $e->getMessage()];
        } catch (\Exception $e) {
            // 其他异常
            Log::error('文件上传异常', [
                'original_name' => $file->getOriginalName(),
                'error' => $e->getMessage(),
                'error_code' => $e->getCode(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            return ['code' => 500, 'msg' => '上传失败：系统异常，请稍后重试'];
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
            
            Log::info('尝试删除文件', ['file_path' => $filepath, 'full_path' => $fullPath]);
            
            if (file_exists($fullPath)) {
                if (unlink($fullPath)) {
                    Log::info('文件删除成功', ['file_path' => $filepath]);
                    return ['code' => 200, 'msg' => '删除成功'];
                } else {
                    Log::error('文件删除失败', ['file_path' => $filepath, 'full_path' => $fullPath]);
                    return ['code' => 400, 'msg' => '删除失败：无法删除文件'];
                }
            } else {
                Log::warning('尝试删除不存在的文件', ['file_path' => $filepath, 'full_path' => $fullPath]);
                return ['code' => 400, 'msg' => '文件不存在'];
            }
        } catch (\Exception $e) {
            Log::error('文件删除异常', [
                'file_path' => $filepath,
                'error' => $e->getMessage(),
                'error_code' => $e->getCode(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return ['code' => 500, 'msg' => '删除失败：系统异常'];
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
            
            Log::info('获取文件信息', ['file_path' => $filepath, 'full_path' => $fullPath]);
            
            if (file_exists($fullPath)) {
                $fileInfo = pathinfo($fullPath);
                $size = filesize($fullPath);
                $mime = mime_content_type($fullPath);
                
                $fileData = [
                    'file_path' => $filepath,
                    'file_name' => $fileInfo['basename'],
                    'file_size' => $size,
                    'file_mime' => $mime,
                    'file_ext' => $fileInfo['extension'] ?? '',
                    'create_time' => date('Y-m-d H:i:s', filemtime($fullPath))
                ];
                
                Log::info('获取文件信息成功', $fileData);
                
                return [
                    'code' => 200,
                    'msg' => '获取成功',
                    'data' => $fileData
                ];
            } else {
                Log::warning('尝试获取不存在的文件信息', ['file_path' => $filepath, 'full_path' => $fullPath]);
                return ['code' => 400, 'msg' => '文件不存在'];
            }
        } catch (\Exception $e) {
            Log::error('获取文件信息异常', [
                'file_path' => $filepath,
                'error' => $e->getMessage(),
                'error_code' => $e->getCode(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return ['code' => 500, 'msg' => '获取失败：系统异常'];
        }
    }
}