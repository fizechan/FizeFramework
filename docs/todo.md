# FizeFramework 功能与优化建议
---

## 六、功能扩展

### 6.2 控制器生命周期钩子

在 `Controller` 基类中支持 `_before()` / `_after()` 方法，在每个操作执行前后自动调用：

```php
class BaseController extends Controller
{
    protected function _before()
    {
        // 通用的权限检查、数据预加载等
    }

    protected function _after()
    {
        // 统一的日志记录、资源清理等
    }
}
```

### 6.3 API 响应标准化

当前 `Controller::result()` 固定返回 HTTP 200 + `{code, message, data}`。建议：

- 支持传入 HTTP 状态码
- 提供 JSON:API 规范格式
- 错误响应包含 `errors` 数组而非单一 `message`

```php
protected function result(array $data, string $message = null, int $code = 0, int $httpStatus = 200)
```

---

## 七、测试改进

### 7.2 补充边界用例测试

| 测试场景 | 说明 |
|---------|------|
| 空路由解析 | `PATH_INFO` 为空或 `/` 时路由正确回退到默认控制器 |
| 多级控制器 | URL 如 `/admin/sub/deep/action` 正确解析 |
| 模块关闭时验证器 | `module=false` 时 `Controller::validate()` 正常工作 |
| 配置深层合并 | 嵌套数组配置是否正确合并而非覆盖 |
| 路由捕获组边界 | 命名捕获组为空、含特殊字符时的行为 |
| `convertQuery` 边界 | 空字符串、缺少 `=`、值含 `=` 号的情况 |

---
