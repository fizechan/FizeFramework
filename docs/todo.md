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
