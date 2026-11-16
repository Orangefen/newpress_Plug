# CDN 加速 1.1.0

2026-11-16；`builtin/cdn-v2`；市场 `catalog.extensions-v4.json`，schema 2、序号 5。

本次补齐教程所述的实际 SaaS 接入与访客分流：Cloudflare fallback origin / 自定义主机名、证书与域名验证记录、阿里云云解析及 DNSPod 地区和运营商 CNAME、NS/HTTPS 检查、变更预览、DNS 回滚及可选健康回退。原有六类 CDN 缓存管理、自动刷新、公开资源交付和 Cloudflare IP 测量继续提供。

每个计划有效 10 分钟，绑定配置和凭据身份；执行前比较完整 DNS 记录快照，逐步保存回执。重启或未知结果不自动重放。DNSPod 查询延迟只重试读取；不会因暂时未查到而重复新增。已有 CNAME 默认不接管，不自动删除 A/AAAA/MX/TXT、外部证书 TXT 或父区 NS。

监测、失败回退与自动恢复默认关闭。启用后只修改本方案已经管理且未被外部改变的记录，要求常规线路可用、连续阈值和冷却期通过。SaaS Zone 共用回源变更会在确认中显示范围；DNS 回滚不自动删除 SaaS 主机名或更换回源。

需要配套新版 NewPress 主程序和其内置管理页。ZIP 仅含描述及说明，不能为旧主程序添加 Go 代码。新主程序兼容原版 1.0 描述和已有配置，不需要卸载重装；已有描述版本可能仍显示 1.0。四个旧市场目录和旧 ZIP 保持原样。

已验证：CDN/插件/发布工具/应用/对象存储 Go 测试，CDN/对象存储 HTTP 权限与隐私测试，前端构建和 837 项前端测试，以及浏览器保存和任务流程。核心模拟覆盖两家 DNS 协议、SaaS 请求、多证书验证、现有记录保护、陈旧计划、回滚、未知结果、停用、阈值与冷却。Windows 当前无 CGo 编译器，未运行 Go race detector。未使用真实云账号进行套餐、证书签发或生产切流验收。

指南：[CDN](../sources/cdn/1.1.0/CDN.md)、[SaaS 接入](../sources/cdn/1.1.0/CDN_SAAS.md)。

CDN ZIP：2089 字节，SHA-256 `25b713deeb6c57b5e1e4bbfbc396d4b5f29f1288a1274a6f05efe3ff11e08105`。
