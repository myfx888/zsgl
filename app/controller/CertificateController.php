<?php
declare (strict_types = 1);

namespace app\controller;

use app\model\Certificate;
use app\model\Ship;
use app\model\CertificateType;
use app\service\FileUploadService;
use app\service\CertificateImportService;
use think\facade\Session;
use think\facade\View;
use think\facade\Request;
use think\facade\Db;

/**
 * 证书控制器
 */
class CertificateController extends BaseController
{
    /**
     * 证书列表页面
     */
    public function index()
    {
        // 获取船舶列表（用于筛选）
        $ships = Ship::getAllShips();
        
        // 获取证书类型列表（用于筛选）
        $certificateTypes = Db::name('certificates')->distinct()->column('certificate_type');
        
        return View::fetch('certificate/index', [
            'ships' => $ships,
            'certificateTypes' => $certificateTypes
        ]);
    }
    
    /**
     * 获取证书列表
     */
    public function getCertificateList()
    {
        $params = [
            'page' => input('get.page', 1),
            'limit' => input('get.limit', 10),
            'keyword' => input('get.keyword', ''),
            'certificate_type' => input('get.certificate_type', ''),
            'status' => input('get.status', ''),
            'ship_id' => input('get.ship_id', ''),
            'expiring_soon' => input('get.expiring_soon', ''),
            'expired' => input('get.expired', ''),
        ];
        
        $list = Certificate::getCertificateList($params);
        
        return $this->success('获取成功', [
            'list' => $list->items(),
            'total' => $list->total(),
            'page' => $params['page'],
            'limit' => $params['limit']
        ]);
    }
    
    /**
     * 添加证书页面
     */
    public function add()
    {
        // 获取船舶列表
        $ships = Ship::getAllShips();
        
        // 获取证书类型列表
        $certificateTypes = CertificateType::getAllCertificateTypes();
        
        return View::fetch('certificate/add', [
            'ships' => $ships,
            'certificateTypes' => $certificateTypes
        ]);
    }
    
    /**
     * 执行添加证书
     */
    public function doAdd()
    {
        $data = input('post.');
        
        // 验证参数
        $this->validate($data, [
            'certificate_name' => 'require|max:100',
            'certificate_no' => 'require|max:50',
            'certificate_type' => 'require|max:50',
            'issue_date' => 'date',
            'expire_date' => 'date',
            'issue_authority' => 'max:100',
            'remarks' => 'max:500',
        ]);
        
        // 检查发证日期和到期日期
        if (!empty($data['issue_date']) && !empty($data['expire_date'])) {
            if (strtotime($data['issue_date']) > strtotime($data['expire_date'])) {
                return $this->error('发证日期不能晚于到期日期');
            }
        }
        
        // 添加用户ID
        $user = Session::get('user');
        if (!$user || !isset($user['id'])) {
            return $this->error('请先登录');
        }
        $data['user_id'] = $user['id'];
        
        // 创建证书
        $result = Certificate::createCertificate($data);
        
        if ($result['code'] === 200) {
            // 记录操作日志
            $this->logOperation('添加证书', 'certificate', "添加证书 {$data['certificate_name']}");
            
            return $this->success($result['msg']);
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 编辑证书页面
     */
    public function edit($id)
    {
        $certificate = Certificate::getCertificateById($id);
        if (!$certificate) {
            return redirect((string) url('/certificate/index'))->with('error', '证书不存在');
        }
        
        // 获取船舶列表
        $ships = Ship::getAllShips();
        
        // 获取证书类型列表
        $certificateTypes = CertificateType::getAllCertificateTypes();
        
        return View::fetch('certificate/edit', [
            'certificate' => $certificate,
            'ships' => $ships,
            'certificateTypes' => $certificateTypes
        ]);
    }
    
    /**
     * 执行编辑证书
     */
    public function doEdit($id)
    {
        $certificate = Certificate::getCertificateById($id);
        if (!$certificate) {
            return $this->error('证书不存在');
        }
        
        $data = input('post.');
        
        // 验证参数
        $this->validate($data, [
            'certificate_name' => 'require|max:100',
            'certificate_no' => 'require|max:50',
            'certificate_type' => 'require|max:50',
            'issue_date' => 'date',
            'expire_date' => 'date',
            'issue_authority' => 'max:100',
            'remarks' => 'max:500',
        ]);
        
        // 检查发证日期和到期日期
        if (!empty($data['issue_date']) && !empty($data['expire_date'])) {
            if (strtotime($data['issue_date']) > strtotime($data['expire_date'])) {
                return $this->error('发证日期不能晚于到期日期');
            }
        }
        
        // 更新证书
        $result = $certificate->updateCertificate($data);
        
        if ($result['code'] === 200) {
            // 记录操作日志
            $this->logOperation('编辑证书', 'certificate', "编辑证书 {$certificate->certificate_name}");
            
            return $this->success($result['msg']);
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 证书详情页面
     */
    public function detail($id)
    {
        $certificate = Certificate::getCertificateById($id);
        if (!$certificate) {
            return redirect((string) url('/certificate/index'))->with('error', '证书不存在');
        }
        
        return View::fetch('certificate/detail', [
            'certificate' => $certificate
        ]);
    }
    
    /**
     * 删除证书
     */
    public function delete($id)
    {
        $certificate = Certificate::getCertificateById($id);
        if (!$certificate) {
            return $this->error('证书不存在');
        }
        
        // 删除证书
        $result = $certificate->deleteCertificate();
        
        if ($result['code'] === 200) {
            // 记录操作日志
            $this->logOperation('删除证书', 'certificate', "删除证书 {$certificate->certificate_name}");
            
            return $this->success($result['msg']);
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 下载证书文件
     */
    public function download($id)
    {
        $certificate = Certificate::getCertificateById($id);
        if (!$certificate) {
            return $this->error('证书不存在');
        }
        
        if (empty($certificate->certificate_file)) {
            return $this->error('证书文件不存在');
        }
        
        $filepath = root_path() . 'public/' . $certificate->certificate_file;
        
        if (!file_exists($filepath)) {
            return $this->error('证书文件不存在');
        }
        
        // 记录操作日志
        $this->logOperation('下载证书', 'certificate', "下载证书 {$certificate->certificate_name}");
        
        return download($filepath, $certificate->certificate_name . '.' . pathinfo($filepath, PATHINFO_EXTENSION));
    }
    
    /**
     * 上传文件
     */
    public function uploadFile()
    {
        $file = request()->file('file');
        
        if (!$file) {
            return $this->error('请选择要上传的文件');
        }
        
        // 上传文件
        $result = FileUploadService::uploadFile($file);
        
        if ($result['code'] === 200) {
            return $this->success($result['msg'], $result['data']);
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 导入页面
     */
    public function import()
    {
        return View::fetch('certificate/import');
    }
    
    /**
     * 执行导入
     */
    public function doImport()
    {
        $file = request()->file('import_file');
        
        if (!$file) {
            return $this->error('请选择要导入的文件');
        }
        
        // 验证文件类型
        $allowedExtensions = ['xlsx', 'xls', 'csv'];
        $extension = strtolower($file->getOriginalExtension());
        
        if (!in_array($extension, $allowedExtensions)) {
            return $this->error('只支持Excel文件（xlsx, xls）或CSV文件');
        }
        
        // 验证文件大小（10MB）
        if ($file->getSize() > 10 * 1024 * 1024) {
            return $this->error('文件大小不能超过10MB');
        }
        
        // 上传文件
        $uploadResult = FileUploadService::uploadFile($file, 'temp');
        
        if ($uploadResult['code'] !== 200) {
            return $this->error('文件上传失败：' . $uploadResult['msg']);
        }
        
        $filepath = root_path() . 'public/' . $uploadResult['data']['file_path'];
        
        // 导入证书数据
        $user = Session::get('user');
        if (!$user || !isset($user['id'])) {
            return $this->error('请先登录');
        }
        $importOptions = [
            'user_id' => $user['id'],
            'auto_create_ship' => input('post.auto_create_ship', 0)
        ];
        
        $result = CertificateImportService::importCertificates($filepath, $importOptions);
        
        // 删除临时文件
        @unlink($filepath);
        
        if ($result['code'] === 200) {
            // 记录操作日志
            $this->logOperation('批量导入证书', 'certificate', "导入证书数据");
            
            return $this->success($result['msg'], $result['data']);
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 下载导入模板
     */
    public function downloadTemplate()
    {
        // 生成导入模板
        $result = CertificateImportService::generateTemplate();
        
        if ($result['code'] === 200) {
            $filepath = root_path() . 'public/' . $result['data']['filepath'];
            
            // 记录操作日志
            $this->logOperation('下载导入模板', 'certificate', "下载证书导入模板");
            
            return download($filepath, $result['data']['filename']);
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 导出证书数据
     */
    public function export()
    {
        $format = input('get.format', 'xlsx');
        
        // 获取搜索参数
        $params = [
            'keyword' => input('get.keyword', ''),
            'certificate_type' => input('get.certificate_type', ''),
            'status' => input('get.status', ''),
            'ship_id' => input('get.ship_id', '')
        ];
        
        // 导出证书数据
        $result = CertificateImportService::exportCertificates($params);
        
        if ($result['code'] === 200) {
            $filepath = root_path() . 'public/' . $result['data']['filepath'];
            
            // 记录操作日志
            $this->logOperation('导出证书数据', 'certificate', "导出证书数据，格式：{$format}");
            
            if ($format === 'xlsx') {
                return download($filepath, $result['data']['filename']);
            } else {
                // 其他格式的导出可以在这里实现
                return $this->error('暂不支持该格式');
            }
        } else {
            return $this->error($result['msg']);
        }
    }
    
    /**
     * 记录操作日志
     */
    protected function logOperation($action, $module, $description)
    {
        try {
            $user = Session::get('user');
            if (!$user || !isset($user['id'])) {
                return; // 没有用户信息时不记录日志
            }
            
            $log = [
                'user_id' => $user['id'],
                'username' => $user['username'] ?? '',
                'action' => $action,
                'module' => $module,
                'description' => $description,
                'ip_address' => Request::ip(),
                'user_agent' => Request::header('User-Agent'),
                'request_data' => json_encode(Request::param()),
                'create_time' => date('Y-m-d H:i:s')
            ];
            
            Db::name('operation_logs')->insert($log);
        } catch (\Exception $e) {
            // 日志记录失败不影响主流程
        }
    }
}