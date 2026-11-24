# 第三方声明

本仓库的 NewPress 原创代码、描述文件、文档与发布工具采用根目录 `LICENSE` 中的 Apache License 2.0。独立 WordPress 连接器的代码采用 GPL-2.0-or-later，完整许可见 `wordpress/newpress-ai-pro-max/LICENSE.txt`。此声明不会改变第三方作品的原有许可证或授权范围。

## 宿主插件与主程序

评论来源（`comment-origin`）、对象存储（`object-storage`）和 CDN（`cdn`）安装包是宿主插件描述包，不包含可独立加载的 Go 业务实现。相关实现及依赖随 NewPress 主程序发行；发布主程序时仍须保留其第三方版权和许可证，包括：

- 评论来源使用的 `flag-icons v7.5.0` 旗帜图形：MIT，Copyright (c) 2013 Panayiotis Lipiridis。完整原文保留在 `third_party/licenses/flag-icons-MIT.txt`，主程序原始路径为 `internal/commentorigin/flags/LICENSE`。这些图形不包含在插件描述 ZIP 中。
- 对象存储及 CDN 所使用的 AWS、阿里云等 SDK：按主程序锁定版本的上游许可证处理。插件描述包不重新授权这些依赖；完整依赖范围以配套主程序的 `go.mod`、`go.sum` 和第三方声明为准。

独立 WASM 插件 `content-age` 的 C 源码由本项目提供，采用 Apache-2.0，使用 `-nostdlib` 构建。宿主 WASM 运行时由主程序提供，不包含在此插件包中。

## 外部服务与素材

插件对外部存储、CDN、DNS、IP 查询及其他服务的调用，不改变这些服务、响应内容、商标或素材的授权条件。本仓库的 Apache-2.0 许可证不提供第三方服务账号、接口配额、商标或素材的使用许可。

后续加入第三方代码或素材时，应在对应插件目录内记录来源、版本、修改情况、适用许可及完整许可证，并确保这些说明随该插件 ZIP 一起分发。不能仅通过修改 `plugin.json` 的 `license` 字段为第三方作品重新授权。
