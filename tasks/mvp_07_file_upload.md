# MVP-07: 证书文件上传与信息导入功能实现

## 任务概述

实现证书文件上传功能，支持多种文件类型上传，并附带证书信息导入功能，支持从Excel、CSV等文件批量导入证书信息，提高数据录入效率。

## 前置条件

- 已完成MVP-01：项目基础环境搭建
- 已完成MVP-02：核心数据库表结构创建
- 已完成MVP-03：用户注册登录功能实现
- 已完成MVP-04：管理员账户创建与基础权限控制
- 已完成MVP-05：用户管理基础功能实现
- 已完成MVP-06：证书信息基础管理实现

## 具体步骤

### 1. 创建文件上传服务类

创建`app/service/FileUploadService.php`：
```php
<?php
namespace app\service;

use think\facade\Filesystem;
use think\facade\Config;

class FileUploadService
{
    /**
     * 上传文件
     */
    public static function uploadFile($file, $type = 'certificate')
    {
        // 验证文件
        if (!$file) {
            return ['code' => 400, 'msg' => '请选择要上传的文件'];
        }
        
        // 检查文件大小
        $maxSize = Config::get('filesystem.max_upload_size', 10 * 1024 * 1024); // 默认10MB
        if ($file->getSize() > $maxSize) {
            return ['code' => 400, 'msg' => '文件大小不能超过' . ($maxSize / 1024 / 1024) . 'MB'];
        }
        
        // 检查文件类型
        $allowedTypes = Config::get('filesystem.allowed_file_types', ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx', 'csv']);
        $extension = strtolower($file->getOriginalExtension());
        
        if (!in_array($extension, $allowedTypes)) {
            return ['code' => 400, 'msg' => '文件类型不支持，只允许：' . implode(', ', $allowedTypes)];
        }
        
        try {
            // 上传文件
            $savename = Filesystem::putFile($type, $file);
            
            if (!$savename) {
                return ['code' => 400, 'msg' => '文件上传失败'];
            }
            
            return [
                'code' => 200,
                'msg' => '文件上传成功',
                'data' => [
                    'file_path' => $savename,
                    'file_name' => $file->getOriginalName(),
                    'file_size' => $file->getSize(),
                    'file_type' => $extension,
                    'mime_type' => $file->getMime()
                ]
            ];
            
        } catch (\Exception $e) {
            return ['code' => 400, 'msg' => '文件上传失败：' . $e->getMessage()];
        }
    }
    
    /**
     * 删除文件
     */
    public static function deleteFile($filePath)
    {
        try {
            $result = Filesystem::delete($filePath);
            return $result ? 
                ['code' => 200, 'msg' => '文件删除成功'] : 
                ['code' => 400, 'msg' => '文件删除失败'];
        } catch (\Exception $e) {
            return ['code' => 400, 'msg' => '文件删除失败：' . $e->getMessage()];
        }
    }
}
```

### 2. 创建证书信息导入服务类

创建`app/service/CertificateImportService.php`：
```php
<?php
namespace app\service;

use app\model\Certificate;
use app\model\CertificateType;
use app\model\Ship;
use think\facade\Db;
use think\facade\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;

class CertificateImportService
{
    /**
     * 从Excel文件导入证书信息
     */
    public static function importFromExcel($filePath, $userId = null)
    {
        try {
            // 检查文件是否存在
            $fullPath = root_path() . 'public/' . $filePath;
            if (!file_exists($fullPath)) {
                return ['code' => 400, 'msg' => '文件不存在'];
            }
            
            // 加载Excel文件
            $spreadsheet = IOFactory::load($fullPath);
            $worksheet = $spreadsheet->getActiveSheet();
            $highestRow = $worksheet->getHighestRow();
            $highestColumn = $worksheet->getHighestColumn();
            
            // 获取表头
            $headers = [];
            for ($col = 'A'; $col <= $highestColumn; $col++) {
                $headers[$col] = $worksheet->getCell($col . '1')->getValue();
            }
            
            // 验证必需的列
            $requiredColumns = ['证书名称', '证书编号', '证书类型'];
            foreach ($requiredColumns as $column) {
                if (!in_array($column, $headers)) {
                    return ['code' => 400, 'msg' => '缺少必需的列：' . $column];
                }
            }
            
            // 获取列索引
            $columnIndexes = [];
            foreach ($headers as $col => $header) {
                $columnIndexes[$header] = $col;
            }
            
            // 开始事务
            Db::startTrans();
            
            $successCount = 0;
            $errorCount = 0;
            $errors = [];
            
            // 处理数据行
            for ($row = 2; $row <= $highestRow; $row++) {
                $data = [];
                
                // 读取每列数据
                foreach ($columnIndexes as $header => $col) {
                    $cellValue = $worksheet->getCell($col . $row)->getValue();
                    $data[$header] = $cellValue;
                }
                
                // 验证必需字段
                if (empty($data['证书名称']) || empty($data['证书编号']) || empty($data['证书类型'])) {
                    $errorCount++;
                    $errors[] = "第{$row}行：缺少必需字段";
                    continue;
                }
                
                // 检查证书编号是否已存在
                $existingCertificate = Certificate::where('certificate_no', $data['证书编号'])->find();
                if ($existingCertificate) {
                    $errorCount++;
                    $errors[] = "第{$row}行：证书编号已存在";
                    continue;
                }
                
                // 获取证书类型
                $certificateType = CertificateType::where('type_name', $data['证书类型'])->find();
                if (!$certificateType) {
                    $errorCount++;
                    $errors[] = "第{$row}行：证书类型不存在";
                    continue;
                }
                
                // 获取船舶信息（如果有）
                $shipId = null;
                if (!empty($data['船舶名称'])) {
                    $ship = Ship::where('ship_name', $data['船舶名称'])->find();
                    if ($ship) {
                        $shipId = $ship->id;
                    }
                }
                
                // 准备证书数据
                $certificateData = [
                    'certificate_name' => $data['证书名称'],
                    'certificate_no' => $data['证书编号'],
                    'certificate_type' => $data['证书类型'],
                    'certificate_type_id' => $certificateType->id,
                    'ship_id' => $shipId,
                    'issue_date' => !empty($data['发证日期']) ? date('Y-m-d', strtotime($data['发证日期'])) : null,
                    'expire_date' => !empty($data['到期日期']) ? date('Y-m-d', strtotime($data['到期日期'])) : null,
                    'issue_authority' => $data['发证机关'] ?? '',
                    'user_id' => $userId ?: session('user.id'),
                    'status' => 1,
                    'create_time' => date('Y-m-d H:i:s'),
                    'update_time' => date('Y-m-d H:i:s')
                ];
                
                // 创建证书
                $certificate = new Certificate;
                $certificate->save($certificateData);
                
                $successCount++;
            }
            
            Db::commit();
            
            return [
                'code' => 200,
                'msg' => '导入完成',
                'data' => [
                    'success_count' => $successCount,
                    'error_count' => $errorCount,
                    'errors' => $errors
                ]
            ];
            
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('证书信息导入失败：' . $e->getMessage());
            return ['code' => 400, 'msg' => '导入失败：' . $e->getMessage()];
        }
    }
    
    /**
     * 从CSV文件导入证书信息
     */
    public static function importFromCsv($filePath, $userId = null)
    {
        try {
            // 检查文件是否存在
            $fullPath = root_path() . 'public/' . $filePath;
            if (!file_exists($fullPath)) {
                return ['code' => 400, 'msg' => '文件不存在'];
            }
            
            // 打开CSV文件
            $file = fopen($fullPath, 'r');
            if (!$file) {
                return ['code' => 400, 'msg' => '无法打开文件'];
            }
            
            // 读取表头
            $headers = fgetcsv($file);
            if (!$headers) {
                fclose($file);
                return ['code' => 400, 'msg' => '无法读取文件表头'];
            }
            
            // 转换编码（如果需要）
            foreach ($headers as &$header) {
                $header = mb_convert_encoding($header, 'UTF-8', 'GBK,UTF-8');
            }
            
            // 验证必需的列
            $requiredColumns = ['证书名称', '证书编号', '证书类型'];
            foreach ($requiredColumns as $column) {
                if (!in_array($column, $headers)) {
                    fclose($file);
                    return ['code' => 400, 'msg' => '缺少必需的列：' . $column];
                }
            }
            
            // 获取列索引
            $columnIndexes = [];
            foreach ($headers as $index => $header) {
                $columnIndexes[$header] = $index;
            }
            
            // 开始事务
            Db::startTrans();
            
            $successCount = 0;
            $errorCount = 0;
            $errors = [];
            $rowNumber = 2; // 从第2行开始（第1行是表头）
            
            // 处理数据行
            while (($data = fgetcsv($file)) !== false) {
                // 转换编码
                foreach ($data as &$value) {
                    $value = mb_convert_encoding($value, 'UTF-8', 'GBK,UTF-8');
                }
                
                // 构建关联数组
                $rowData = [];
                foreach ($columnIndexes as $header => $index) {
                    $rowData[$header] = $data[$index] ?? '';
                }
                
                // 验证必需字段
                if (empty($rowData['证书名称']) || empty($rowData['证书编号']) || empty($rowData['证书类型'])) {
                    $errorCount++;
                    $errors[] = "第{$rowNumber}行：缺少必需字段";
                    $rowNumber++;
                    continue;
                }
                
                // 检查证书编号是否已存在
                $existingCertificate = Certificate::where('certificate_no', $rowData['证书编号'])->find();
                if ($existingCertificate) {
                    $errorCount++;
                    $errors[] = "第{$rowNumber}行：证书编号已存在";
                    $rowNumber++;
                    continue;
                }
                
                // 获取证书类型
                $certificateType = CertificateType::where('type_name', $rowData['证书类型'])->find();
                if (!$certificateType) {
                    $errorCount++;
                    $errors[] = "第{$rowNumber}行：证书类型不存在";
                    $rowNumber++;
                    continue;
                }
                
                // 获取船舶信息（如果有）
                $shipId = null;
                if (!empty($rowData['船舶名称'])) {
                    $ship = Ship::where('ship_name', $rowData['船舶名称'])->find();
                    if ($ship) {
                        $shipId = $ship->id;
                    }
                }
                
                // 准备证书数据
                $certificateData = [
                    'certificate_name' => $rowData['证书名称'],
                    'certificate_no' => $rowData['证书编号'],
                    'certificate_type' => $rowData['证书类型'],
                    'certificate_type_id' => $certificateType->id,
                    'ship_id' => $shipId,
                    'issue_date' => !empty($rowData['发证日期']) ? date('Y-m-d', strtotime($rowData['发证日期'])) : null,
                    'expire_date' => !empty($rowData['到期日期']) ? date('Y-m-d', strtotime($rowData['到期日期'])) : null,
                    'issue_authority' => $rowData['发证机关'] ?? '',
                    'user_id' => $userId ?: session('user.id'),
                    'status' => 1,
                    'create_time' => date('Y-m-d H:i:s'),
                    'update_time' => date('Y-m-d H:i:s')
                ];
                
                // 创建证书
                $certificate = new Certificate;
                $certificate->save($certificateData);
                
                $successCount++;
                $rowNumber++;
            }
            
            fclose($file);
            Db::commit();
            
            return [
                'code' => 200,
                'msg' => '导入完成',
                'data' => [
                    'success_count' => $successCount,
                    'error_count' => $errorCount,
                    'errors' => $errors
                ]
            ];
            
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('证书信息导入失败：' . $e->getMessage());
            return ['code' => 400, 'msg' => '导入失败：' . $e->getMessage()];
        }
    }
    
    /**
     * 生成导入模板
     */
    public static function generateTemplate($format = 'xlsx')
    {
        try {
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            
            // 设置表头
            $headers = [
                '证书名称', '证书编号', '证书类型', '船舶名称', 
                '发证日期', '到期日期', '发证机关', '备注'
            ];
            
            $sheet->fromArray($headers, null, 'A1');
            
            // 设置列宽
            $sheet->getColumnDimension('A')->setWidth(30);
            $sheet->getColumnDimension('B')->setWidth(20);
            $sheet->getColumnDimension('C')->setWidth(20);
            $sheet->getColumnDimension('D')->setWidth(20);
            $sheet->getColumnDimension('E')->setWidth(15);
            $sheet->getColumnDimension('F')->setWidth(15);
            $sheet->getColumnDimension('G')->setWidth(20);
            $sheet->getColumnDimension('H')->setWidth(30);
            
            // 设置表头样式
            $headerStyle = [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF']
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4e73df']
                ]
            ];
            
            $sheet->getStyle('A1:H1')->applyFromArray($headerStyle);
            
            // 添加示例数据
            $exampleData = [
                '船舶安全证书', 'CERT20230001', '船舶安全证书', '测试船舶001',
                '2023-01-01', '2024-01-01', '中国海事局', '示例数据'
            ];
            
            $sheet->fromArray($exampleData, null, 'A2');
            
            // 保存文件
            $filename = '证书导入模板.' . $format;
            $filepath = root_path() . 'public/uploads/' . $filename;
            
            if ($format === 'xlsx') {
                $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
            } else {
                $writer = IOFactory::createWriter($spreadsheet, 'Csv');
                $writer->setUseBOM(true);
            }
            
            $writer->save($filepath);
            
            return [
                'code' => 200,
                'msg' => '模板生成成功',
                'data' => [
                    'filename' => $filename,
                    'filepath' => 'uploads/' . $filename
                ]
            ];
            
        } catch (\Exception $e) {
            Log::error('生成导入模板失败：' . $e->getMessage());
            return ['code' => 400, 'msg' => '模板生成失败：' . $e->getMessage()];
        }
    }
}
```

### 3. 更新证书控制器

更新`app/controller/Certificate.php`，添加文件上传和导入功能：
```php
<?php
namespace app\controller;

use app\model\Certificate;
use app\service\FileUploadService;
use app\service\CertificateImportService;
use think\facade\View;

class Certificate extends BaseController
{
    /**
     * 证书列表
     */
    public function index()
    {
        if (request()->isAjax()) {
            $params = [
                'page' => input('get.page', 1),
                'limit' => input('get.limit', 10),
                'keyword' => input('get.keyword', ''),
                'certificate_type' => input('get.certificate_type', ''),
                'status' => input('get.status', ''),
            ];
            
            $list = Certificate::getCertificateList($params);
            
            return $this->success('获取成功', [
                'list' => $list->items(),
                'total' => $list->total(),
                'page' => $params['page'],
                'limit' => $params['limit']
            ]);
        }
        
        return View::fetch('certificate/index');
    }
    
    /**
     * 上传证书文件
     */
    public function uploadFile()
    {
        $file = request()->file('file');
        
        if (!$file) {
            return $this->error('请选择要上传的文件');
        }
        
        $result = FileUploadService::uploadFile($file, 'certificates');
        
        if ($result['code'] === 200) {
            return $this->success($result['msg'], $result['data']);
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 导入证书信息页面
     */
    public function import()
    {
        return View::fetch('certificate/import');
    }
    
    /**
     * 执行证书信息导入
     */
    public function doImport()
    {
        $file = request()->file('import_file');
        
        if (!$file) {
            return $this->error('请选择要导入的文件');
        }
        
        // 上传文件
        $uploadResult = FileUploadService::uploadFile($file, 'imports');
        
        if ($uploadResult['code'] !== 200) {
            return $this->error($uploadResult['msg']);
        }
        
        $filePath = $uploadResult['data']['file_path'];
        $fileType = $uploadResult['data']['file_type'];
        
        // 根据文件类型选择导入方法
        if ($fileType === 'csv') {
            $importResult = CertificateImportService::importFromCsv($filePath);
        } elseif (in_array($fileType, ['xls', 'xlsx'])) {
            $importResult = CertificateImportService::importFromExcel($filePath);
        } else {
            return $this->error('不支持的文件格式，请使用Excel或CSV文件');
        }
        
        return json($importResult);
    }
    
    /**
     * 下载导入模板
     */
    public function downloadTemplate()
    {
        $format = input('get.format', 'xlsx');
        
        $result = CertificateImportService::generateTemplate($format);
        
        if ($result['code'] === 200) {
            $filepath = root_path() . 'public/' . $result['data']['filepath'];
            $filename = $result['data']['filename'];
            
            return download($filepath, $filename);
        } else {
            return $this->error($result['msg']);
        }
    }
    
    // ... 其他方法保持不变 ...
}
```

### 4. 创建证书导入视图

创建`app/view/certificate/import.html`：
```html
{extend name="layout"}

{block name="content"}
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4>证书信息导入</h4>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">批量导入证书信息</h5>
            </div>
            <div class="card-body">
                <form id="importForm" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label for="import_file" class="form-label">选择导入文件</label>
                        <input class="form-control" type="file" id="import_file" name="import_file" accept=".xlsx,.xls,.csv" required>
                        <div class="form-text">支持的文件格式：Excel (.xlsx, .xls) 和 CSV (.csv)</div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="overwrite" name="overwrite">
                            <label class="form-check-label" for="overwrite">
                                覆盖已存在的证书（不推荐）
                            </label>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-start">
                        <button type="submit" class="btn btn-primary" id="importBtn">
                            <i class="bi bi-upload me-1"></i> 开始导入
                        </button>
                        <button type="button" class="btn btn-outline-secondary" id="downloadTemplateBtn">
                            <i class="bi bi-download me-1"></i> 下载模板
                        </button>
                    </div>
                </form>
                
                <!-- 进度条 -->
                <div class="progress mt-3" id="progressBar" style="display: none;">
                    <div class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
                </div>
                
                <!-- 导入结果 -->
                <div id="importResult" style="display: none;">
                    <!-- 结果将通过JavaScript加载 -->
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">导入说明</h5>
            </div>
            <div class="card-body">
                <h6>支持的文件格式</h6>
                <ul>
                    <li>Excel (.xlsx, .xls)</li>
                    <li>CSV (.csv)</li>
                </ul>
                
                <h6>必需字段</h6>
                <ul>
                    <li>证书名称</li>
                    <li>证书编号</li>
                    <li>证书类型</li>
                </ul>
                
                <h6>可选字段</h6>
                <ul>
                    <li>船舶名称</li>
                    <li>发证日期</li>
                    <li>到期日期</li>
                    <li>发证机关</li>
                    <li>备注</li>
                </ul>
                
                <h6>注意事项</h6>
                <ul>
                    <li>证书编号必须唯一</li>
                    <li>证书类型必须已存在</li>
                    <li>日期格式：YYYY-MM-DD</li>
                    <li>CSV文件编码：UTF-8</li>
                </ul>
                
                <div class="mt-3">
                    <button class="btn btn-sm btn-outline-primary w-100" id="downloadTemplateBtn2">
                        <i class="bi bi-download me-1"></i> 下载导入模板
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
{/block}

{block name="script"}
<script>
$(document).ready(function() {
    // 表单提交
    $('#importForm').on('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const importBtn = $('#importBtn');
        const progressBar = $('#progressBar');
        const progressbar = progressBar.find('.progress-bar');
        
        // 显示进度条
        progressBar.show();
        
        // 禁用按钮
        importBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1" role="status"></span>导入中...');
        
        // 模拟进度
        let progress = 0;
        const progressInterval = setInterval(function() {
            progress += Math.random() * 10;
            if (progress > 90) {
                progress = 90;
            }
            progressbar.css('width', progress + '%').attr('aria-valuenow', progress).text(Math.round(progress) + '%');
        }, 200);
        
        // 发送请求
        $.ajax({
            url: '/certificate/doImport',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                clearInterval(progressInterval);
                
                // 完成进度条
                progressbar.css('width', '100%').attr('aria-valuenow', 100).text('100%');
                
                setTimeout(function() {
                    progressBar.hide();
                    progressbar.css('width', '0%').attr('aria-valuenow', 0).text('0%');
                }, 1000);
                
                // 显示结果
                showImportResult(response);
                
                // 恢复按钮
                importBtn.prop('disabled', false).html('<i class="bi bi-upload me-1"></i> 开始导入');
            },
            error: function() {
                clearInterval(progressInterval);
                progressBar.hide();
                progressbar.css('width', '0%').attr('aria-valuenow', 0).text('0%');
                
                alert('导入失败，请重试');
                
                // 恢复按钮
                importBtn.prop('disabled', false).html('<i class="bi bi-upload me-1"></i> 开始导入');
            }
        });
    });
    
    // 下载模板
    $('#downloadTemplateBtn, #downloadTemplateBtn2').on('click', function() {
        const format = confirm('选择模板格式：\n确定 - Excel格式\n取消 - CSV格式') ? 'xlsx' : 'csv';
        
        window.open('/certificate/downloadTemplate?format=' + format);
    });
    
    // 显示导入结果
    function showImportResult(response) {
        const resultDiv = $('#importResult');
        
        if (response.code === 200) {
            const data = response.data;
            
            let resultHtml = '<div class="alert alert-info">';
            resultHtml += '<h5>导入完成</h5>';
            resultHtml += '<p>成功导入：<strong>' + data.success_count + '</strong> 条记录</p>';
            
            if (data.error_count > 0) {
                resultHtml += '<p>失败：<strong>' + data.error_count + '</strong> 条记录</p>';
                
                if (data.errors && data.errors.length > 0) {
                    resultHtml += '<div class="mt-2">';
                    resultHtml += '<h6>错误详情：</h6>';
                    resultHtml += '<ul class="mb-0">';
                    
                    // 只显示前10个错误
                    const errorsToShow = data.errors.slice(0, 10);
                    errorsToShow.forEach(function(error) {
                        resultHtml += '<li>' + error + '</li>';
                    });
                    
                    if (data.errors.length > 10) {
                        resultHtml += '<li>... 还有 ' + (data.errors.length - 10) + ' 个错误</li>';
                    }
                    
                    resultHtml += '</ul>';
                    resultHtml += '</div>';
                }
            }
            
            resultHtml += '</div>';
            
            resultDiv.html(resultHtml).show();
        } else {
            resultDiv.html('<div class="alert alert-danger">' + response.msg + '</div>').show();
        }
        
        // 滚动到结果区域
        $('html, body').animate({
            scrollTop: resultDiv.offset().top - 20
        }, 500);
    }
});
</script>
{/block}
```

### 5. 更新文件上传配置

在`config/filesystem.php`中添加文件上传配置：
```php
<?php
return [
    // 默认磁盘
    'default' => env('filesystem.driver', 'local'),
    
    // 磁盘列表
    'disks'   => [
        'local'  => [
            'type' => 'local',
            'root' => app()->getRuntimePath() . 'storage',
        ],
        'public' => [
            'type'       => 'local',
            'root'       => app()->getRootPath() . 'public/storage',
            'url'       => '/storage',
            'visibility' => 'public',
        ],
        // 更多的磁盘配置信息...
    ],
    
    // 文件上传配置
    'max_upload_size' => 10 * 1024 * 1024, // 10MB
    'allowed_file_types' => [
        'image' => ['jpg', 'jpeg', 'png', 'gif'],
        'document' => ['pdf', 'doc', 'docx'],
        'spreadsheet' => ['xls', 'xlsx', 'csv'],
        'archive' => ['zip', 'rar', '7z']
    ],
];
```

### 6. 配置路由

在`route/app.php`中添加文件上传和导入路由：
```php
Route::group('certificate', function () {
    Route::get('index', 'Certificate/index');
    Route::get('add', 'Certificate/add');
    Route::post('add', 'Certificate/add');
    Route::get('edit/:id', 'Certificate/edit');
    Route::post('edit/:id', 'Certificate/edit');
    Route::get('detail/:id', 'Certificate/detail');
    Route::delete('delete/:id', 'Certificate/delete');
    Route::get('download/:id', 'Certificate/download');
    
    // 文件上传和导入
    Route::post('uploadFile', 'Certificate/uploadFile');
    Route::get('import', 'Certificate/import');
    Route::post('doImport', 'Certificate/doImport');
    Route::get('downloadTemplate', 'Certificate/downloadTemplate');
})->middleware('auth');
```

### 7. 安装依赖

在项目根目录下运行以下命令安装PhpSpreadsheet库：
```bash
composer require phpoffice/phpspreadsheet
```

## 交付物

1. 文件上传服务类
2. 证书信息导入服务类
3. 更新的证书控制器
4. 证书导入视图页面
5. 文件上传配置
6. 导入路由配置
7. PhpSpreadsheet库依赖

## 验收标准

1. ✅ 文件上传功能正常
2. ✅ Excel文件导入功能正常
3. ✅ CSV文件导入功能正常
4. ✅ 导入模板生成功能正常
5. ✅ 导入结果展示正确
6. ✅ 错误处理和提示正常
7. ✅ 权限控制正常

## 注意事项

1. **文件大小限制**：默认限制为10MB，可根据需要调整
2. **文件类型验证**：严格验证文件类型，防止恶意文件上传
3. **数据验证**：导入前验证数据格式和完整性
4. **事务处理**：使用数据库事务确保数据一致性
5. **错误处理**：详细的错误提示和日志记录
6. **性能考虑**：大批量导入时考虑分批处理

---

完成此任务后，证书文件上传与信息导入功能将完整实现，为系统提供批量数据处理能力，大大提高数据录入效率。