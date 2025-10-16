<?php
declare (strict_types = 1);

namespace app\service;

use app\model\Certificate;
use app\model\Ship;
use app\model\CertificateType;
use think\facade\Db;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * 证书导入服务类
 */
class CertificateImportService
{
    /**
     * 导入证书数据
     */
    public static function importCertificates($file, $options = [])
    {
        try {
            // 读取Excel文件
            $spreadsheet = IOFactory::load($file);
            $worksheet = $spreadsheet->getActiveSheet();
            $highestRow = $worksheet->getHighestRow();
            $highestColumn = $worksheet->getHighestColumn();
            
            // 获取列索引
            $columns = [];
            for ($col = 'A'; $col <= $highestColumn; $col++) {
                $cellValue = $worksheet->getCell($col . '1')->getValue();
                if ($cellValue) {
                    $columns[$col] = $cellValue;
                }
            }
            
            // 验证必需的列
            $requiredColumns = ['证书名称', '证书编号', '证书类型'];
            foreach ($requiredColumns as $column) {
                if (!in_array($column, $columns)) {
                    return ['code' => 400, 'msg' => "缺少必需的列：{$column}"];
                }
            }
            
            // 获取列映射
            $columnMap = array_flip($columns);
            
            // 处理数据行
            $successCount = 0;
            $errorCount = 0;
            $errors = [];
            
            for ($row = 2; $row <= $highestRow; $row++) {
                $rowData = [];
                
                // 读取行数据
                foreach ($columns as $col => $columnName) {
                    $cellValue = $worksheet->getCell($col . $row)->getValue();
                    $rowData[$columnName] = $cellValue;
                }
                
                // 验证必需字段
                if (empty($rowData['证书名称']) || empty($rowData['证书编号']) || empty($rowData['证书类型'])) {
                    $errorCount++;
                    $errors[] = "第{$row}行：缺少必需字段";
                    continue;
                }
                
                // 检查证书编号是否已存在
                if (Certificate::where('certificate_no', $rowData['证书编号'])->find()) {
                    $errorCount++;
                    $errors[] = "第{$row}行：证书编号已存在";
                    continue;
                }
                
                // 处理数据
                $certificateData = [
                    'certificate_name' => $rowData['证书名称'],
                    'certificate_no' => $rowData['证书编号'],
                    'certificate_type' => $rowData['证书类型'],
                    'issue_date' => isset($rowData['发证日期']) ? self::formatDate($rowData['发证日期']) : null,
                    'expire_date' => isset($rowData['到期日期']) ? self::formatDate($rowData['到期日期']) : null,
                    'issue_authority' => $rowData['发证机关'] ?? '',
                    'remarks' => $rowData['备注'] ?? '',
                    'user_id' => $options['user_id'] ?? session('user.id'),
                    'status' => 1
                ];
                
                // 处理船舶信息
                if (!empty($rowData['船舶名称'])) {
                    $ship = Ship::where('ship_name', $rowData['船舶名称'])->find();
                    if ($ship) {
                        $certificateData['ship_id'] = $ship->id;
                    } else {
                        // 如果船舶不存在且允许自动创建
                        if (!empty($options['auto_create_ship']) && $options['auto_create_ship']) {
                            $shipData = [
                                'ship_name' => $rowData['船舶名称'],
                                'ship_no' => $rowData['船舶编号'] ?? '',
                                'ship_type' => $rowData['船舶类型'] ?? '',
                                'owner_name' => $rowData['船东名称'] ?? '',
                                'owner_phone' => $rowData['船东电话'] ?? '',
                                'status' => 1
                            ];
                            
                            $shipResult = Ship::createShip($shipData);
                            if ($shipResult['code'] === 200) {
                                $certificateData['ship_id'] = $shipResult['data']->id;
                            }
                        }
                    }
                }
                
                // 验证日期
                if ($certificateData['issue_date'] && $certificateData['expire_date']) {
                    if (strtotime($certificateData['issue_date']) > strtotime($certificateData['expire_date'])) {
                        $errorCount++;
                        $errors[] = "第{$row}行：发证日期不能晚于到期日期";
                        continue;
                    }
                }
                
                // 创建证书
                $result = Certificate::createCertificate($certificateData);
                
                if ($result['code'] === 200) {
                    $successCount++;
                } else {
                    $errorCount++;
                    $errors[] = "第{$row}行：" . $result['msg'];
                }
            }
            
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
            return ['code' => 400, 'msg' => '导入失败：' . $e->getMessage()];
        }
    }
    
    /**
     * 生成导入模板
     */
    public static function generateTemplate()
    {
        try {
            // 创建新的Excel文件
            $spreadsheet = new Spreadsheet();
            $worksheet = $spreadsheet->getActiveSheet();
            
            // 设置表头
            $headers = [
                '证书名称', '证书编号', '证书类型', '船舶名称', '船舶编号', 
                '船舶类型', '船东名称', '船东电话', '发证日期', '到期日期', 
                '发证机关', '备注'
            ];
            
            $worksheet->fromArray($headers, null, 'A1');
            
            // 设置示例数据
            $exampleData = [
                [
                    '船舶安全证书', 'CERT2023001', '船舶安全证书', '远洋号', 'SH2023001',
                    '货船', '远洋航运公司', '13800138001', '2023-01-15', '2024-01-15',
                    '中国海事局', '船舶安全证书示例'
                ],
                [
                    '船员适任证书', 'CERT2023002', '船员适任证书', '远洋号', 'SH2023001',
                    '货船', '远洋航运公司', '13800138001', '2023-02-15', '2025-02-15',
                    '中国海事局', '船员适任证书示例'
                ]
            ];
            
            $worksheet->fromArray($exampleData, null, 'A2');
            
            // 设置列宽
            foreach (range('A', 'L') as $column) {
                $worksheet->getColumnDimension($column)->setAutoSize(true);
            }
            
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
            
            $worksheet->getStyle('A1:L1')->applyFromArray($headerStyle);
            
            // 创建临时文件
            $filename = 'certificate_template_' . date('YmdHis') . '.xlsx';
            $filepath = root_path() . 'public/temp/' . $filename;
            
            // 确保目录存在
            $tempDir = dirname($filepath);
            if (!is_dir($tempDir)) {
                mkdir($tempDir, 0755, true);
            }
            
            // 保存文件
            $writer = new Xlsx($spreadsheet);
            $writer->save($filepath);
            
            return [
                'code' => 200,
                'msg' => '模板生成成功',
                'data' => [
                    'filename' => $filename,
                    'filepath' => 'temp/' . $filename
                ]
            ];
            
        } catch (\Exception $e) {
            return ['code' => 400, 'msg' => '模板生成失败：' . $e->getMessage()];
        }
    }
    
    /**
     * 格式化日期
     */
    private static function formatDate($date)
    {
        if (empty($date)) {
            return null;
        }
        
        // 如果是Excel日期格式
        if (is_numeric($date)) {
            return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($date)->format('Y-m-d');
        }
        
        // 如果是字符串格式
        try {
            $dateTime = new \DateTime($date);
            return $dateTime->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }
    
    /**
     * 导出证书数据
     */
    public static function exportCertificates($params = [])
    {
        try {
            // 获取证书数据
            $where = [];
            
            // 权限控制：普通用户只能导出自己的证书
            if (!\app\service\AdminService::isAdmin()) {
                $where[] = ['user_id', '=', session('user.id')];
            }
            
            // 搜索条件
            if (!empty($params['keyword'])) {
                $where[] = ['certificate_name|certificate_no', 'like', "%{$params['keyword']}%"];
            }
            
            if (!empty($params['certificate_type'])) {
                $where[] = ['certificate_type', '=', $params['certificate_type']];
            }
            
            if (isset($params['status']) && $params['status'] !== '') {
                $where[] = ['status', '=', $params['status']];
            }
            
            if (!empty($params['ship_id'])) {
                $where[] = ['ship_id', '=', $params['ship_id']];
            }
            
            $certificates = Certificate::where($where)
                                   ->with(['user', 'ship'])
                                   ->order('create_time', 'desc')
                                   ->select();
            
            // 创建新的Excel文件
            $spreadsheet = new Spreadsheet();
            $worksheet = $spreadsheet->getActiveSheet();
            
            // 设置表头
            $headers = [
                'ID', '证书名称', '证书编号', '证书类型', '船舶名称', '船舶编号',
                '发证日期', '到期日期', '发证机关', '状态', '所属用户', '创建时间'
            ];
            
            $worksheet->fromArray($headers, null, 'A1');
            
            // 填充数据
            $row = 2;
            foreach ($certificates as $certificate) {
                $statusText = '';
                if ($certificate->status == 1) {
                    $statusText = '有效';
                    if ($certificate->is_expiring_soon) {
                        $statusText = '即将到期';
                    }
                } else if ($certificate->status == 2) {
                    $statusText = '已过期';
                } else {
                    $statusText = '已归档';
                }
                
                $data = [
                    $certificate->id,
                    $certificate->certificate_name,
                    $certificate->certificate_no,
                    $certificate->certificate_type,
                    $certificate->ship ? $certificate->ship->ship_name : '',
                    $certificate->ship ? $certificate->ship->ship_no : '',
                    $certificate->issue_date,
                    $certificate->expire_date,
                    $certificate->issue_authority,
                    $statusText,
                    $certificate->user ? $certificate->user->real_name : '',
                    $certificate->create_time
                ];
                
                $worksheet->fromArray($data, null, 'A' . $row);
                $row++;
            }
            
            // 设置列宽
            foreach (range('A', 'L') as $column) {
                $worksheet->getColumnDimension($column)->setAutoSize(true);
            }
            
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
            
            $worksheet->getStyle('A1:L1')->applyFromArray($headerStyle);
            
            // 创建临时文件
            $filename = 'certificates_export_' . date('YmdHis') . '.xlsx';
            $filepath = root_path() . 'public/temp/' . $filename;
            
            // 确保目录存在
            $tempDir = dirname($filepath);
            if (!is_dir($tempDir)) {
                mkdir($tempDir, 0755, true);
            }
            
            // 保存文件
            $writer = new Xlsx($spreadsheet);
            $writer->save($filepath);
            
            return [
                'code' => 200,
                'msg' => '导出成功',
                'data' => [
                    'filename' => $filename,
                    'filepath' => 'temp/' . $filename,
                    'count' => $certificates->count()
                ]
            ];
            
        } catch (\Exception $e) {
            return ['code' => 400, 'msg' => '导出失败：' . $e->getMessage()];
        }
    }
}