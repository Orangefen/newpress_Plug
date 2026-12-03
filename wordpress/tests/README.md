# AI Pro Max 连接器回归测试

在插件仓库运行 `php wordpress/tests/ai-pro-max.php`。完整源码 ZIP 解压后，从根目录运行 `php extensions/tests/ai-pro-max.php`。

测试脚本使用 PHP 内存中的 WordPress API 替身，覆盖文章、商品和自定义内容类型，检查重复 Cron、任务占用、内容编辑冲突、旧响应、异常字段、冻结重试正文、请求上限、恢复和领取确认。它不访问网络、数据库或已安装的 WordPress 站点。

请求边界覆盖 Unicode 标题、分类标签的 UTF-8 字节上限、100 个分类与正文的总 JSON 大小、转义字符、首尾空白、编码失败和旧冻结文档。标题与分类的去空白规则与 Go `strings.TrimSpace` 的 Unicode White_Space 集合一致，覆盖不换行空格、全角空格和只有空白的输入。JSON 替身保留 WordPress 默认编码参数，字符摘要按完整 Unicode 字符截取。新任务只截短发送给 AI 的标题、正文与分类标签投影，保留分类 ID，不修改 WordPress 原始文章或分类；已经冻结的旧请求超限时明确失败，不改写幂等输入。站点 URL 等其他字段仍须满足 NewPress 配对接口的要求。

这些测试用于验证连接器状态转换。发行时还需在独立的 WordPress 环境检验真实的元数据存储、分类法与 WP-Cron 接口；真实模型调用需要站点自己的 API 配置。
