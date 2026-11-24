=== NewPress AI Pro Max Connector ===
Stable tag: 1.1.1
Requires at least: 6.0
Requires PHP: 7.4
License: GPLv2 or later

在 WordPress → 插件 → 安装插件上传此 ZIP。激活后，在设置 → AI Pro Max 选择公开内容类型和自动模式。WooCommerce 使用 product_cat 与 product_tag。内容始终保存在原 WordPress 站点。

在 NewPress 环境中设置 NEWPRESS_AI_BRIDGE_TOKEN（32 至 256 个随机字符），在 AI Pro Max 的自动化规则中启用外部内容处理。在 wp-config.php 中定义 NEWPRESS_AI_URL（NewPress 的 HTTPS 根地址）和 NEWPRESS_AI_TOKEN（相同的配对凭据）。请为每个可信发布环境独立部署并配对 NewPress。

编辑内容时可以在「AI Pro Max」面板选择跟随、运行或跳过。列表快捷操作和发布事件会将工作交给 WP-Cron。采集程序可通过 REST Meta 字段 ai_pro_max 传 on、off 或 inherit。任务会核对正文与分类版本，再回填被启用的摘要、别名、分类和标签。模型接口由站长在 NewPress 的「站点设置 → AI」配置。

== 队列与恢复 ==

同一任务只允许一个执行者领取，旧任务返回的结果不能覆盖新任务或已经编辑的内容。连接器会完整校验返回字段后再保存；网络重试保留原请求，手动重试使用新标识。发布内容默认保护别名和分类，草稿与待审内容允许补全。

连续 3 次网络失败、360 次请求或等待 24 小时后停止轮询。请在列表的 AI 操作提示或文章编辑面板查看原因，处理配置或队列问题后重试。若写入中途停止，先核对已保存字段再手动重试。

NewPress 端保留尚未领取的成功结果 24 小时，连接器保存后发送领取确认，使队列可以继续轮换。领取确认失败不会重复写入文章。WP-Cron 需要站点访问或服务器定时触发。

== 开发验证 ==

完整源码包附带 wordpress/tests/ai-pro-max.php（源码 ZIP 中为 extensions/tests/ai-pro-max.php）。使用 PHP CLI 运行该脚本，可验证并发领取、旧响应、网络重试、异常数据、等待上限和结果确认；测试使用内存存储与模拟 HTTP，不读取真实站点或调用付费模型。
