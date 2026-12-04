# NewPress 官方插件

NewPress 官方插件源码、安装包及 Ed25519 签名目录。GitHub 为 Orangefen/newpress_Plug，Gitee 镜像为 chunyangnet_0/newpress_plug；两端发布相同的 main 提交。

当前目录为 **catalog.extensions-v6.json（schema 2，序号 7）**，有效期至 **2027-12-04 00:00 UTC**。此目录需要包含 WAF 1.2.0 的配套主程序源码构建；本次不发布新的主程序预编译版本。

| 插件 | 当前版本 | 功能 |
| --- | --- | --- |
| 评论来源（comment-origin） | 1.0.1 | 评论城市归属地、设备及用户组显示 |
| 文章时效提醒（content-age） | 1.0.1 | 独立 WASM，按更新时间显示提醒 |
| 对象存储（object-storage） | 1.0.1 | S3/R2、COS、OSS、七牛、Cloudreve/WebDAV |
| CDN 加速（cdn） | 1.1.1 | 缓存刷新、测速、SaaS 主机名、DNS 分流及回滚 |
| AI Pro Max（ai-pro-max） | 1.1.0 | 写作、文章补全、配图、评论与定时工作流 |
| WAF 安全防护（waf） | 1.2.0 | 请求防护、来源地图、IP 自动定位与多接口置信度 |

使用注册这些完整当前描述的配套 NewPress 主程序，在后台「官方插件」刷新目录，按需安装并启用。插件初次安装默认停用。评论来源、对象存储、CDN、AI Pro Max 和 WAF 的实现随主程序提供；文章时效提醒使用独立 WASM。WAF 的配套源码、兼容性和升级步骤见 [1.2.0 发行说明](releases/waf-1.2.0.md)。

目录只列当前发布版本。已发布的 NewPress v1.0.0-beta.5 仍使用 v5 目录，只包含 WAF 1.1.0 宿主能力；不能单独安装 WAF 1.2.0 包来获得新功能。v5 及更早目录保留原字节，避免旧客户端因不识别新宿主描述而拒绝整个目录。序号和内容摘要共同防止目录回退。下载通过目录签名、包 SHA-256 和长度校验；GitHub 与 Gitee 自动作为镜像来源。

- catalog.extensions-v6.json：配套客户端验证的签名目录。
- catalog.extensions-v6.readable.json：供审阅的目录原文。
- packages/：版本化安装包，每个新包均包含完整 LICENSE 和第三方声明。
- sources/：对应版本的描述、源码与使用说明。
- releases/catalog.extensions-v6.sequence-7.metadata.json：本次完整发行元数据。
- signing-public-key.txt：公钥副本；信任根由主程序提供。

历史制品保留原字节，用于审计。不要复用已发布的版本或覆盖旧 ZIP。构建、签名和镜像验证见 [PUBLISHING.md](PUBLISHING.md)。显式部署配置见 deployment.env.example。

可选的 [WordPress AI 连接器](wordpress/newpress-ai-pro-max/readme.txt) 当前为 1.1.1，使用当前三参数任务和完整请求标识。[离线安装包](packages/ai-pro-max/1.1.0/newpress-ai-pro-max-wordpress-1.1.1.zip) 与 NewPress 的 AI Pro Max 1.1.0 配对，连接器不进入 NewPress 签名插件目录。

NewPress 原创代码、描述与文档采用 [Apache-2.0](LICENSE)，独立 WordPress 连接器采用 [GPL-2.0-or-later](wordpress/newpress-ai-pro-max/LICENSE.txt)。每个安装包的许可材料说明其与配套主程序及第三方服务的边界。私钥、站点数据、服务凭据和访问令牌不进入本仓库。
