# AI Pro Max 连接器回归测试

在插件仓库运行 `php wordpress/tests/ai-pro-max.php`。完整源码 ZIP 解压后，从根目录运行 `php extensions/tests/ai-pro-max.php`。

测试脚本使用 PHP 内存中的 WordPress API 替身，覆盖文章、商品和自定义内容类型，检查重复 Cron、任务占用、内容编辑冲突、旧响应、异常字段、冻结重试正文、请求上限、恢复和领取确认。它不访问网络、数据库或已安装的 WordPress 站点。

这些测试用于验证连接器状态转换。发行时还需在独立的 WordPress 环境检验真实的元数据存储、分类法与 WP-Cron 接口；真实模型调用需要站点自己的 API 配置。
