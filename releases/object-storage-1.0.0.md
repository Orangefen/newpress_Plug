# 对象存储 1.0.0

发布日期：2026-11-16。插件标识：`object-storage`。发行目录：`catalog.extensions-v2.json`，schema 2，序号 3，有效期至 2027-11-16T00:00:00Z。

## 安装要求

此包是宿主插件描述符，业务代码由 NewPress 主程序提供。必须先更新到已注册 `builtin/object-storage-v1` 的主程序，并使用包含对象存储管理页的 Chunnel 主题。仅安装 ZIP 无法为旧主程序添加对象存储功能；功能升级随主程序发布，不支持独立替换宿主运行时。

更新配套程序后，在后台刷新官方插件目录并安装「对象存储」。首次安装默认停用，在 `/admin/plugins/object-storage/` 保存配置、测试连接后启用。也可使用 `newpress plugin install object-storage` 离线安装随程序提供的描述符。

## 提供的功能

- AWS S3、Cloudflare R2、腾讯 COS、七牛及兼容 S3 服务；阿里 OSS 使用原生 SDK；Cloudreve 3/4 使用 WebDAV。
- 最多 8 个存储配置，当前配置自动同步，其他配置手动同步。
- 原图、缩略图与 WebP 流式镜像，保留本地媒体，支持 SHA-256 摘要校验。
- 持久任务与对象记录、暂停与恢复、失败退避重试，并发数 1–4。
- CDN 或短时签名访问，继续使用站内 `/media/...` 地址。
- 孤儿对象识别与显式确认清理；仅删除本插件记录的具体对象键。
- 密钥不回显，配置并发修改检查，安装生命周期取消，以及出站地址和请求权限检查。

## 使用边界与验证

Cloudreve 使用独立 WebDAV 账号，不使用 REST 上传会话。WebDAV 未配置公开下载地址时继续本地读取。当前不提供分片上传、断点续传、任意桶浏览或自动删除本地副本；站点现有媒体上传限制默认 64 MiB。云端 307 跳转发出后，云服务故障不能自动回退，需将访问方式改为本地。

实现已通过本地协议模拟、插件生命周期、相关 HTTP 测试与界面检查；尚未使用真实云账号逐家验收。发布工具测试覆盖签名、包校验、安装后默认停用、启用/卸载，以及篡改清单和错误描述符的拒绝。

## 包与来源

- 安装包：[`packages/object-storage/1.0.0/object-storage-1.0.0.zip`](../packages/object-storage/1.0.0/object-storage-1.0.0.zip)
- 长度：1613 字节。
- SHA-256：`b053dd2a032e43b96473fc3e76561324e6e0e1f509e9afc6ab1c64c9454d52e5`。
- 可重建的分发描述符：[`sources/object-storage/1.0.0/`](../sources/object-storage/1.0.0/)。具体业务实现位于配套 NewPress 主程序的 `internal/objectstorage/` 等模块。
- 发行元数据：[`catalog.extensions-v2.sequence-3.metadata.json`](catalog.extensions-v2.sequence-3.metadata.json)。宿主插件未声明独立 OTA 数据兼容。

旧目录 `catalog.json`（序号 1）、`catalog.runtime-v1.json`（序号 2）继续供对应旧主程序使用。新版目录复用原有评论来源和文章时效提醒安装包，不替换已发布版本。
