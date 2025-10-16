<?php
declare (strict_types = 1);

namespace app\controller;

use think\App;
use think\exception\ValidateException;
use think\Response;
use think\response\Json;
use think\facade\Session;

/**
 * 控制器基础类
 */
abstract class BaseController
{
    /**
     * Request实例
     * @var \think\Request
     */
    protected $request;

    /**
     * 应用实例
     * @var \think\App
     */
    protected $app;

    /**
     * 是否批量验证
     * @var bool
     */
    protected $batchValidate = false;

    /**
     * 控制器中间件
     * @var array
     */
    protected $middleware = [];

    /**
     * 构造方法
     * @access public
     * @param  App  $app  应用对象
     */
    public function __construct(App $app)
    {
        $this->app     = $app;
        $this->request = $this->app->request;

        // 控制器初始化
        $this->initialize();
    }

    /**
     * 初始化
     * @access protected
     */
    protected function initialize()
    {
    }

    /**
     * 获取当前登录用户信息
     * @access protected
     * @param bool $checkLogin 是否检查登录状态
     * @return array|null 用户信息
     */
    protected function getCurrentUser($checkLogin = true)
    {
        $user = Session::get('user');
        
        if ($checkLogin && (!$user || !isset($user['id']))) {
            return null;
        }
        
        return $user;
    }

    /**
     * 获取当前用户ID
     * @access protected
     * @param bool $checkLogin 是否检查登录状态
     * @return int|null 用户ID
     */
    protected function getCurrentUserId($checkLogin = true)
    {
        $user = $this->getCurrentUser($checkLogin);
        return $user ? $user['id'] : null;
    }

    /**
     * 检查用户是否已登录
     * @access protected
     * @return bool
     */
    protected function isLoggedIn()
    {
        return $this->getCurrentUser(false) !== null;
    }

    /**
     * 记录操作日志
     * @access protected
     * @param string $action 操作类型
     * @param string $module 模块名称
     * @param string $description 操作描述
     * @return void
     */
    protected function logOperation($action, $module, $description)
    {
        try {
            $user = $this->getCurrentUser(false);
            if (!$user || !isset($user['id'])) {
                return; // 没有用户信息时不记录日志
            }
            
            $log = [
                'user_id' => $user['id'],
                'username' => $user['username'] ?? '',
                'action' => $action,
                'module' => $module,
                'description' => $description,
                'ip_address' => $this->request->ip(),
                'user_agent' => $this->request->header('User-Agent'),
                'request_data' => json_encode($this->request->param()),
                'create_time' => date('Y-m-d H:i:s')
            ];
            
            \think\facade\Db::name('operation_logs')->insert($log);
        } catch (\Exception $e) {
            // 日志记录失败不影响主流程
        }
    }

    /**
     * 验证数据
     * @access protected
     * @param  array        $data     数据
     * @param  string|array $validate 验证器名或者验证规则数组
     * @param  array        $message  提示信息
     * @param  bool         $batch    是否批量验证
     * @return array|string|true
     * @throws ValidateException
     */
    protected function validate(array $data, $validate, array $message = [], bool $batch = false)
    {
        if (is_array($validate)) {
            $v = new \think\Validate();
            $v->rule($validate);
        } else {
            if (strpos($validate, '.')) {
                // 支持场景
                [$validate, $scene] = explode('.', $validate);
            }
            $class = false !== strpos($validate, '\\') ? $validate : $this->app->parseClass('validate', $validate);
            $v     = new $class();
            if (!empty($scene)) {
                $v->scene($scene);
            }
        }

        $v->message($message);

        // 是否批量验证
        if ($batch || $this->batchValidate) {
            $v->batch(true);
        }

        return $v->fail(true)->check($data);
    }

    /**
     * 操作成功返回的数据
     * @param string $msg    提示信息
     * @param mixed  $data   返回的数据
     * @param int    $code   错误码，默认为1
     * @param string $type   输出类型
     * @param array  $header 发送的 Header 信息
     * @return Response
     */
    protected function success($msg = '', $data = null, $code = 200, $type = null, array $header = [])
    {
        $this->result($msg, $data, $code, $type, $header);
    }

    /**
     * 操作失败返回的数据
     * @param string $msg    提示信息
     * @param mixed  $data   返回的数据
     * @param int    $code   错误码，默认为0
     * @param string $type   输出类型
     * @param array  $header 发送的 Header 信息
     * @return Response
     */
    protected function error($msg = '', $data = null, $code = 400, $type = null, array $header = [])
    {
        $this->result($msg, $data, $code, $type, $header);
    }

    /**
     * 返回封装后的 API 数据到客户端
     * @access protected
     * @param mixed  $msg    提示信息
     * @param mixed  $data   要返回的数据
     * @param int    $code   错误码，默认为0
     * @param string $type   输出类型，支持json/xml/jsonp
     * @param array  $header 发送的 Header 信息
     * @return void
     */
    protected function result($msg, $data = null, $code = 200, $type = null, array $header = [])
    {
        $result = [
            'code' => $code,
            'msg'  => $msg,
            'time' => time(),
            'data' => $data,
        ];

        $type = $type ?: 'json';
        $response = \think\Response::create($result, $type)->header($header);

        throw new \think\exception\HttpResponseException($response);
    }
}