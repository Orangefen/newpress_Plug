# NewPress 官方插件与主题

NewPress 的官方扩展分发仓库。主程序与主题源码保留在各自仓库，这里发布经过签名的目录、插件/主题包和发布说明。

| 来源 | 用途 |
| --- | --- |
| `Orangefen/newpress_Plug`（GitHub） | 官方发布源 |
| `chunyangnet_0/newpress_plug`（Gitee） | 面向无法稳定访问 GitHub 的国内服务器的镜像 |

两个仓库应推送同一提交。NewPress 从部署服务器并行检测来源，验证签名后优先使用较新的目录，同版本按响应时间选择。包下载失败会切换到目录内容一致的可用镜像。浏览者无需选择源，也不会因访问插件市场而被要求登录 GitHub 或 Gitee。

## 安装

配套的 NewPress 主程序已内置这组官方目录与公钥，更新部署后，在后台「官方插件」中刷新目录，按需安装并启用即可。`deployment.env.example` 用于需要显式配置或固定发布提交的部署。两个仓库及文件必须公开可读；Gitee raw 文件到官方 `raw.giteeusercontent.com` 的同路径签名跳转由主程序安全适配。

插件默认不自动安装；安装后默认停用。停用保留插件设置，完整卸载清理插件独立目录和私有数据。

## 当前插件

| 插件 | 版本 | 功能 |
| --- | --- | --- |
| 评论来源（`comment-origin`） | 1.0.0 | IP 城市归属地、PC/移动设备与浏览器标签、作者用户组显示权限、自定义查询服务 |
| 文章时效提醒（`content-age`） | 1.0.0 | 独立 WASM，按文章发布时间展示时效提醒 |
| 对象存储（`object-storage`） | 1.0.0 | S3/R2、COS、OSS、七牛、Cloudreve/WebDAV；媒体同步、校验、重试和云端访问 |
| CDN 加速（`cdn`） | 1.1.0 | 六类 CDN 缓存、Cloudflare 测速、SaaS 主机名、地区 DNS 分流、验证、健康回退与 DNS 回滚 |

评论来源、对象存储和 CDN 均为宿主插件，实际业务代码随 NewPress 主程序提供，安装包用于激活已注册扩展。功能升级需要配套更新主程序；新版管理页已内置于主程序，独立于前台主题。文章时效提醒是独立 WASM 插件。

## 文件

- `catalog.json`：供 NewPress 验证的 Ed25519 签名目录。
- `catalog.readable.json`：方便查看的目录原文，不作为信任来源。
- `packages/`：由签名目录指定、带 SHA-256 和长度校验的插件 ZIP。
- `signing-public-key.txt`：公开验证密钥。
- `deployment.env.example`：双源配置示例，仅包含公开信息。

私钥、站点数据、API 密钥和访问令牌不属于这个仓库。发布与镜像同步步骤见 [PUBLISHING.md](PUBLISHING.md)。


## 独立 WASM 插件通道

`catalog.runtime-v1.json` 为支持业务 ABI v1 的新版 NewPress 使用，包含评论来源和独立的「文章时效提醒」。旧 `catalog.json` 保留兼容，不包含新配置字段。两个目录的签名公钥相同。

「文章时效提醒」默认不安装，安装后默认停用。打开设置与权限页，保存阈值、标题、文案和授权，再启用。源码与构建方法在 `sources/content-age/1.0.0/`，接口说明见 `PLUGIN_ABI.md`。插件的业务判断在 WASM 中执行。

## 插件与主题 OTA 通道

支持扩展 OTA 的主程序使用 `catalog.extensions-v2.json`，包含多版本、稳定/预览通道、发布时间、说明和数据兼容声明。主题包发布到 `packages/themes/`。后台分别在插件和外观的「版本与更新」中操作，保留配置和一个旧代码快照；新增权限须重新确认。

此通道现已发布序号 3，包含三个插件，暂未发布主题包。后续发布按 [发布步骤](PUBLISHING.md) 递增序号。保留两个旧目录的原格式，不将 schema 2 写入旧目录。

## 对象存储与新版市场目录

`catalog.extensions-v2.json` 序号 3 收录评论来源、文章时效提醒和对象存储 1.0.0，使用同一官方公钥验证。对象存储属于宿主插件，需要配套已注册 `builtin/object-storage-v1` 的 NewPress 主程序，以及包含对象存储管理页的 Chunnel 主题。安装包不能为旧主程序添加运行时。

更新主程序和主题后，在后台刷新官方插件目录、安装对象存储，并在 `/admin/plugins/object-storage/` 保存配置、测试连接后启用。使用显式目录配置的站点，应将两个镜像的文件名设置为 `catalog.extensions-v2.json`。

对象存储支持 S3、Cloudflare R2、腾讯 COS、阿里 OSS、七牛和 Cloudreve/WebDAV，保留本地媒体，提供同步、校验、重试与云端访问。功能边界、安装要求及验证记录见 [对象存储 1.0.0 发行说明](releases/object-storage-1.0.0.md)。

旧 `catalog.json`（序号 1）与 `catalog.runtime-v1.json`（序号 2）继续供对应旧主程序使用；对象存储只在新版目录发布。

## CDN 1.0 与 v3 兼容目录

配套 CDN 1.0 运行时的主程序使用 **`catalog.extensions-v3.json`（schema 2、序号 4）**，其中 CDN 版本为 1.0.0。旧的三个目录和既有 ZIP 保留原字节；旧主程序继续使用其兼容目录，不会被新增宿主运行时破坏。

CDN 管理页位于 `/admin/plugins/cdn/`。支持 Cloudflare、腾讯云 CDN / EdgeOne、阿里云 CDN、七牛 Fusion、Amazon CloudFront。按服务商实际能力提供 URL、目录/前缀、域名、标签或全站刷新以及预热，并提供静态资源交付、内容/对象存储联动、持久队列、重试、取消和 HTTPS 诊断。

Cloudflare 优选从实时官方网段验证候选 IPv4/IPv6，记录成功率、TCP/TLS、首字节 P50/P95、CF-Ray 机房和有限下载速度，可导出 CSV、JSON、hosts 片段。测量来自服务器网络，不能固定 Anycast 全球机房；不自动修改 DNS 或系统 hosts。

更新包含 CDN 运行时与内置管理页的配套主程序后，刷新目录、安装并启用。显式配置源的站点可参考 `deployment.env.example` 切换 v3。详情与边界见 [CDN 1.0.0 发行说明](releases/cdn-1.0.0.md) 和 [使用说明](sources/cdn/1.0.0/CDN.md)。

## CDN 1.1 与 v4 目录

当前配套主程序默认使用 **`catalog.extensions-v4.json`（schema 2、序号 5）**，包含 CDN 1.1.0、对象存储、评论来源及文章时效提醒。四个旧目录和历史 ZIP 均保留原字节。

CDN 的“接入与分流”新增 Cloudflare SaaS fallback origin / 自定义主机名、实时 TXT / DCV 记录、阿里云云解析和 DNSPod 地区/运营商 CNAME 分流、NS/证书/HTTPS 检查、受保护的 DNS 预览与回滚，以及可选的健康回退和冷却恢复。默认不开启自动切换，管理员先预览计划再执行；实际效果来自本机抽测，不承诺固定 Anycast 机房或所有访客提速。

1.1 描述包需要配套 `builtin/cdn-v2` 主程序。新主程序仍支持原版 1.0 描述及既有配置，不需卸载；已有安装的描述版本可能仍显示 1.0，实际业务代码随主程序更新。SaaS 开通、DNS 区域/NS 委派及 DNSSEC 在云控制台完成；协议模拟通过不等于真实账号生产验收。

参见 [1.1.0 发行说明](releases/cdn-1.1.0.md)、[完整使用说明](sources/cdn/1.1.0/CDN.md) 和 [SaaS 接入指南](sources/cdn/1.1.0/CDN_SAAS.md)。
