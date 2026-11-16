# CDN 加速 1.0.0

发行日期：2026-11-16。目录：`catalog.extensions-v3.json`，schema 2，序号 4。

包：`packages/cdn/1.0.0/cdn-1.0.0.zip`，1609 字节。

SHA-256：`1e5d7c4abf8c5b6266b501955c56d64542dd516caafa3b253ec33cd7f9b9b448`。

需要配套含 `builtin/cdn-v1` 运行时和内置 `admin-cdn` 管理页的 NewPress 主程序。安装默认停用，管理入口 `/admin/plugins/cdn/`。管理页独立于前台主题，主程序业务代码不在此描述包中。

已实现：

- Cloudflare、腾讯 CDN、EdgeOne、阿里 CDN、七牛 Fusion、CloudFront，最多 8 套连接、每套 20 个精确域名。
- 按各服务商能力支持 URL、目录/前缀、域名、标签和全站刷新，以及服务商预热 API。
- 公开主题资源 CDN 地址和 CSP/CORS 配套，文章、评论与对象存储回执后的刷新联动。
- 原子持久化队列、限并发、提交间隔、去重、退避、取消、暂停、配置版本冲突保护、最近 200 个任务及导出。
- HTTPS/缓存头/证书诊断、无密钥配置导入导出、策略建议导出。
- Cloudflare 官方 IP 列表校验、IPv4/IPv6 限量抽样或自填、TCP/TLS/TTFB P50/P95、成功率、CF-Ray 机房、有限下载与排序，支持 CSV/JSON/hosts 导出。

界面明确区分「服务商受理」与「全球节点完成」。未自动轮询云端完成状态，也不伪造 Cloudflare 全网预热功能。优选结果来自服务器当前出口，不代表所有访客；不自动修改 DNS/hosts，不保证固定 Anycast 机房。其他边界见 [完整说明](../sources/cdn/1.0.0/CDN.md)。

已完成协议模拟、参数/签名构造、私密配置、CSRF/权限、版本、取消/恢复、排序和候选边界等测试，并在隔离的真实后台路由中验证保存、任务入队、取消、确认框及移动布局。没有使用真实云账号逐家验收，不将协议测试当作套餐和生产权限验证。

旧 `catalog.json`、`catalog.runtime-v1.json`、`catalog.extensions-v2.json` 及历史包保持原字节。新的两个镜像使用同一签名目录和包。
