# CDN 加速插件 1.1.1

本插件使用 NewPress 内置的 `builtin/cdn-v2` 宿主运行时。插件 ZIP 是受审核的描述包，必须配套包含该运行时和内置 `admin-cdn` 管理页的主程序；旧主程序仅安装 ZIP 不会获得这些能力。管理页由主程序的 `coreui` 提供，独立于前台主题。

1.1 新增 Cloudflare for SaaS 自定义主机名、回源配置、阿里云 / DNSPod 分地区 CNAME、验证记录、健康回退与 DNS 回滚。完整接入流程、权限和边界见 [CDN_SAAS.md](CDN_SAAS.md)。

## 安装与连接

在插件市场安装「CDN 加速」，填写连接后启用。也可以使用 `newpress plugin install cdn` 安装，再用 `newpress plugin enable cdn` 启用。管理入口为 `/admin/plugins/cdn/`。

最多保存 8 个连接，每个连接最多 20 个精确域名。域名填写主机名，不含协议、端口或通配符；国际化域名使用 punycode。操作使用已保存的配置，未保存更改时应先保存。新安装默认停用。

| 服务商 | 凭据 / 资源 | 刷新能力 | 预热 | 连接检查 |
|---|---|---|---|---|
| Cloudflare | API Token、Zone ID | URL、前缀、域名、标签、全 Zone | 无对应全网 API | GET Zone，检查域名所属 Zone |
| 腾讯云 CDN | SecretId、SecretKey，可选临时 Token | URL、目录 | PushUrlsCache | 查询首个配置域名 |
| 腾讯云 EdgeOne | SecretId、SecretKey、Zone ID，可选临时 Token | URL、前缀、域名、全 Zone | CreatePrefetchTask | 查询配置 Zone |
| 阿里云 CDN | AccessKey ID、Secret，可选 STS Token | URL、目录 | PushObjectCache | 查询首个配置域名 |
| 七牛云 Fusion | AccessKey、SecretKey | URL、目录 | Fusion prefetch | 查询首个域名昨日的日志列表，不下载日志 |
| Amazon CloudFront | AccessKey ID、SecretKey、Distribution ID，可选 Session Token | URL、前缀、全 Distribution | 无对应全网 API | GET Distribution |

能力还受套餐、资源类型与 API 权限限制。只读检查通过不代表拥有写权限。腾讯 CDN 和 EdgeOne 使用独立接口；阿里云此版本连接的是 CDN 产品，未实现 ESA 管理接口。Cloudflare 使用 API Token，不接受 Global API Key + 邮箱方式。

Secret 和临时 Token 不会回显到页面、状态接口或导出文件。留空仅在同一服务商、账号和资源标识下保留原凭据。更换账号或 Zone / Distribution 需重新填写。临时 Token 可明确清除。私有配置在插件 data 目录中，备份时应将其作为敏感文件保护。

## 缓存、预热和交付

- URL 批次最多 100 个；七牛目录刷新最多 10 个。目录和前缀以 `/` 结束，不能带查询。不支持任意通配符输入。
- 全站刷新作用于整个云端 Zone / Distribution，包括该云端资源中的其他域名。Cloudflare 标签同样按 Zone 生效。广范围操作要求确认。
- 预热使用服务商真实预热 API。它可能产生回源和计费流量；不会将本站的一次 GET 冒充全网预热。
- 状态 `accepted` 表示云端已受理，回执用于控制台查询；此版本不自动轮询远端任务完成进度，不承诺全球节点同时完成。
- 诊断执行一次最多读取 8 KiB 的匿名 HTTPS GET，检查状态码、TLS 到期、Cache-Control、Age、ETag、Vary、CF-Ray、X-Cache 等头。不会跟随重定向、携带登录凭据或访问内网。
- 不接收带常见签名或访问令牌参数的 URL。诊断与预热进一步限制为无查询参数的公开路径。

主题资源可使用独立 HTTPS 加速域名。该域名应将 `/theme-assets/*` 回源到本站，并在连接域名列表内。启用前先诊断一个实际 CSS/JS 地址。模板在渲染时生成加速 URL，不改文章原文；后台和预览继续使用本站资源。CSP 仅增加已配置域名；公开主题资源设置 CORS 以支持跨域字体。停用插件立即撤销加速地址。

静态资源缓存 TTL 可设置 0–86400 秒。不会启用 HTML Cache Everything，不改变会员、私密页面、预览、支付等页面的访问权限和禁缓存策略。页面中受管理的自定义 CSS、导航 CSS 等继续按原有站点地址提供。导出的策略文件是核对建议，不会直接修改云端缓存规则。

## 自动刷新

连接的「参与自动刷新」与对应全局开关同时开启时：

- 文章 / 页面发布、编辑、状态变化、修订恢复：刷新旧、新链接及首页、feed、sitemap、相关分类和标签首页。
- 评论新增、回复、修改、审核、删除：刷新关联公开内容与入口页面。
- 定时文章发布：通过现有活动 outbox 在到期后触发刷新。
- 对象存储完成上传或删除，且成功提交本地回执：刷新其已配置的公开下载 URL。支持对象存储插件中的 S3、R2、COS、OSS、七牛、Cloudreve / WebDAV，前提是配置了公开下载域名且与 CDN 连接相匹配。

未匹配域名、未启用的插件不会发请求。签名私有下载地址不参与。导入批次、独立分类修改、分页列表、第三方代码直接写底层存储等不保证覆盖全部旧缓存，可手动刷新目录。自动联动是在内容提交之后入队；极端情况下在提交与入队间进程退出，需手动补刷新，不宣称与内容库跨存储原子提交。自动入队失败会在管理页显示错误，不将已经成功保存的内容回滚。

## 队列和资源限制

任务与配置通过原子私有 JSON 快照保存。最多保留 200 个任务，优先淘汰最旧的已结束任务；如果全部仍待处理则拒绝继续入队。最多 4 个并发连接，同一连接串行，提交间隔可调。重复的待处理任务去重，正在执行的刷新不吞掉后续内容变更。

服务层接收任务时保留独立的参数副本，入队结果和状态查询也返回独立副本，包含目标列表、测速候选、回执和诊断结果。调用方修改这些值不会改变已验证的任务，也不会随其他保存操作写入队列；修改任务仍需通过既有配置或任务操作接口。

临时网络错误、限流与服务端错误进行指数退避重试，遵守可解析的 Retry-After；权限 / 参数错误和部分受理不盲目重试。HTTP 超时可能发生在云端已经受理之后，重试可能重复预热。CloudFront 使用稳定 CallerReference 支持相同任务幂等。任务保存回执失败会明确显示结果未确认。

暂停保留待处理任务。保存配置会中断当前请求；变更连接使该连接旧配置下的待处理任务取消。停用、卸载、进程退出会取消本地请求；已经提交云端的操作无法撤回。中断任务保留为 `interrupted`，需要核对后手动重试，避免重启后悄悄重复收费操作。取消、重试均有版本检查。普通页面读取仅使用内存配置，空队列不会每秒复制和重写全部历史。

刷新、预热、连接检查、诊断和测速任务开始外部调用前，会重新核对当前任务状态、执行令牌和插件代次。领取后已被取消、重试或插件状态变化取代的旧任务不会再次启动。取消命令先保存状态，再通知对应请求停止；保存失败时保留原执行状态，迟到的回执也不能覆盖已取消或重新排队的任务。

## Cloudflare 节点优选

测速位置是运行 NewPress 的服务器当前出口。Cloudflare IP 使用 Anycast，选择 IP 不能指定固定机房，且结果不代表所有访客网络。

每次从 `https://api.cloudflare.com/client/v4/ips` 获取官方网段；获取失败停止测试，不接收任意第三方地址列表。可输入最多 64 个 IPv4 / IPv6，或从指定地址族中限量随机抽样。抽样地址可能不响应，成功率会如实体现；不扫描整个 CIDR。

必须指定该 Cloudflare 连接下的公开 HTTPS 域名及资源。连接直接拨号到候选 IP，保留域名 Host 与 TLS SNI，始终验证证书。仅 2xx 且包含有效 CF-Ray 的响应计入延迟测量成功；不跳转到其他地址。

记录 TCP、TLS、首字节 P50/P95、HTTP 成功率、实际 CF-Ray 机房、有限下载速率、读取字节数及时间。排序优先达到成功率阈值，其次成功率、P95 延迟、下载速度。测试轮数较少时，百分位仅代表这些样本。

默认 24 个 IPv4、每 IP 3 轮、并发 3、超时 5 秒，只测延迟。范围为 1–5 轮、并发 1–4、2–15 秒超时；每轮最多读取 8 KiB。额外吞吐测试每 IP 最多 8 MiB，只执行一次；实际读取不足 64 KiB 不计算下载速率。页面先展示读取预算，协议开销不计入该数值。总体任务最长 12 分钟，支持取消。

`/cdn-cgi/trace` 适合验证延迟，吞吐量测试请用自己的较大静态资源。导出 JSON / CSV 包含完整结果；hosts 导出只包含一个达到阈值的最佳地址，不修改任何系统文件或 DNS。不要将 Cloudflare IP 作为橙云记录的源站地址，以免发生代理循环 / Error 1000。

测速模块不会修改 DNS 或 hosts。1.1 的“接入与分流”可以按确认后的计划修改 DNS，也可显式开启健康回退。它不固定 PoP、不提供浏览器 ICMP、不承诺测速提速。WAF、源站证书部署、缓存规则写入、账单统计、多 CDN 服务商间的 DNS 自动切换和私有 CDN URL 签名不在此版本的管理接口中。

## 接口与发布

后台页面与 API 使用 `plugins.manage` 权限；JSON 写入还要求会话、同源、CSRF、当前用户 ID 和配置版本。未登录只读预览不返回连接、域名、记录或密钥。API 和下载禁止缓存。

- `GET /api/v1/admin/plugins/cdn/status`
- `PUT /api/v1/admin/plugins/cdn/settings`
- `POST /api/v1/admin/plugins/cdn/action`
- `GET /api/v1/admin/plugins/cdn/routing`
- `PUT /api/v1/admin/plugins/cdn/routing/settings`
- `POST /api/v1/admin/plugins/cdn/routing/action`
- `GET /api/v1/admin/plugins/cdn/export?kind=settings|jobs|rules|benchmark|routing|routing-plans`

主程序只接受 CDN 1.1.1 的当前描述包，官方源使用 `catalog.extensions-v5.json` 的签名 schema 2 目录。目录序列必须递增，GitHub 与 Gitee 镜像须发布相同目录和包；发布工具默认生成 v5 目录。CDN 的 Go 实现随主程序发布，描述包用于安装校验和管理入口。

## 协议依据（2026-11-16 核对）

- Cloudflare purge API：https://developers.cloudflare.com/api/resources/cache/methods/purge/
- Cloudflare 实时 IP：https://api.cloudflare.com/client/v4/ips
- 腾讯 CDN PurgeUrlsCache：https://cloud.tencent.com/document/api/228/37870
- 腾讯 EdgeOne 官方 Go SDK：TencentCloud/tencentcloud-sdk-go，`teo/v20220901/models.go`
- 阿里 CDN RefreshObjectCaches：https://help.aliyun.com/zh/cdn/developer-reference/api-cdn-2018-05-10-refreshobjectcaches
- 七牛官方 Go SDK：qiniu/go-sdk，`cdn/api.go`（QBox v1、JSON body 不参与其签名）
- CloudFront 2020-05-31 REST XML / AWS SDK for Go v2 SigV4。

服务商协议使用模拟响应和固定请求检查，真实云账号的授权、套餐和配额需要部署时验证。发布说明不以这些测试替代真实账号验证。

## 中国大陆网络体验

CDN 的可达性取决于服务商、源站和访客线路；部署前在目标地区与运营商网络实测 DNS、TLS 和静态资源加载。只加速公开静态内容，不缓存后台、API、预览、账号或支付响应。停用插件后刷新页面，确认主题资源恢复同源；第三方登录、验证码和支付接口仍按各自服务配置访问。
