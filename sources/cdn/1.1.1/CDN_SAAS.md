# Cloudflare SaaS 与地区优选接入

CDN 1.1.1，2026-11-16。功能随 NewPress 主程序提供，宿主描述为 `builtin/cdn-v2`。入口：CDN 加速 → 接入与分流。

## 能力与接入方式

访客访问自己的域名。其权威 DNS 默认返回站点的常规 Cloudflare SaaS CNAME 目标；所选地区/运营商线路返回管理员填写的优选域名。HTTPS 的 Host / SNI 仍是访客域名，Cloudflare 通过自定义主机名把请求送到 SaaS 回源。优选域名不预设为任何第三方服务，不以示例域名作默认信任来源。

支持最多 8 个独立 DNS 连接、20 个接入方案、每方案 8 条优选线路。DNS 适配阿里云云解析（2015-01-09）和腾讯云 DNSPod（2021-03-23）；线路和线路组从账号实际可用接口读取。保留默认线路作为常规接入，避免只有“境内 / 境外”两条规则导致其他查询没有兜底。地域判断取决于 DNS 服务商及递归解析器，不承诺所有访客都精确命中所在地。

## 第一次配置

1. 在 Cloudflare 控制台开通 SaaS，准备一个 active Zone，并创建已代理的 fallback origin A/AAAA/CNAME。可再创建同 Zone 下的代理 CNAME 作为常规 SaaS target。两者都必须预先存在；插件不替你猜测源站 IP。
2. 在阿里云或 DNSPod 添加要管理的域名/委派子域，完成服务商授权及 NS 委派。涉及 DNSSEC 时在原服务商和注册商核对 DS。插件查询分配的 NS 与服务器当前可见 NS，不自动修改注册商或父区委派。
3. 在“服务连接”保存 Cloudflare Zone ID / Token；在“接入与分流”保存 DNS 的区域、密钥和可选 STS Token。密钥不回显，只有服务商、账号、区域都相同时留空保留。
4. 新建接入方案，填写访客域名、fallback origin、常规目标、优选目标、公开健康路径。首次可以不选优选线路。健康路径应返回 2xx；可设置响应内容标记，前 16 KiB 内必须匹配，以验证回源站点。
5. “检查接入”读取 Cloudflare、权威 NS、DNS 套餐、可用线路和现有记录。选择实际所需线路并保存。阿里云读取最小 TTL；DNSPod 的默认 TTL 不误当最小 TTL，具体限制由其写入 API 校验。
6. “预览 SaaS 准备”显示 Zone 级 fallback 变更和新增主机名。确认后调用 PUT fallback origin / POST custom hostname，使用 TXT DV、最低 TLS 1.2。已有主机名复用，不覆盖其 SSL 或独立回源配置。改变 fallback 会影响同 Zone 使用默认回源的其他 SaaS 主机名，确认框会列出范围。
7. 再次“检查接入”，等待 Cloudflare 下发验证记录。“预览验证解析”从当前接口读取 `_cf-custom-hostname`、`_acme-challenge` TXT 或 DCV CNAME。支持多证书同时需要不同 TXT；不会覆盖其他证书的 TXT。验证名称严格限定为当前主机名的两个前缀，禁止用远端响应写入任意其他名称。
8. 验证通过后，“预览地区分流”。主机名、证书、fallback 全部 active，NS 匹配，常规和优选 HTTPS 探测通过后，才生成/执行切流计划。默认线路指向常规 target；所选线路指向优选 target。执行前再次检查状态及 DNS 快照。

创建响应可能尚未带验证令牌；稍后检查即可，不重复创建主机名。若 Cloudflare 返回手动 HTTP 验证要求，页面提示前往控制台核对，不自动部署验证文件。

## 权限

Cloudflare Token 应限于所选 Zone，具有 Zone Read、DNS Read，以及 Custom Hostnames / SSL and Certificates 对应读写权限（以 Cloudflare 当前令牌界面和套餐为准）；缓存操作另需 Cache Purge。插件不自动修改授权范围，也不自动开通计费产品。

阿里云使用 `DescribeDomainInfo`、`DescribeSupportLines`、`DescribeDomainRecords`、`AddDomainRecord`、`UpdateDomainRecord`、`DeleteDomainRecord`，签名 HMAC-SHA1，可传 STS `SecurityToken`。精确 RR 查询使用 `SearchMode=COMBINATION`，分页和 `TotalCount` 必须完整。

DNSPod 使用 `DescribeDomain`、`DescribeRecordLineList`、`DescribeRecordList`、`CreateRecord`、`ModifyRecord`、`DeleteRecord`，TC3-HMAC-SHA256 签名，可传临时 `X-TC-Token`。读取 DomainGrade 后再列线路，包含 LineGroupList，写入使用 RecordLineId。限制云凭据的可操作资源，实际接口授权以云控制台为准。

## 变更、回执和回滚

接入任务与原缓存队列分别执行，接入任务全局串行，单任务最多 10 分钟。所有网络请求有超时、响应体限制且不跟随重定向；本地锁只用于短暂快照，不在锁内等待网络。最多保留 100 个接入任务、60 个计划和 500 个受管记录，私有状态总量限制 16 MiB。

计划 10 分钟有效，只能执行一次，绑定完整方案及凭据身份。编辑方案、更换凭据或账号会使旧计划失效。写入前比较涉及名称的整组 DNS 记录；每条变更前重读，再持久化“准备发出”状态，收到 ID 后保存逐条回执。DNSPod 可能有约 30 秒查询延迟，写入后只重试读取，退避等待最多 40 秒，不重发写入。

接入配置、计划和检查报告保存独立副本。后续准备工作或调用方修改参数不会改动已保存记录；检查点写入失败时，内存回执保持在最后成功保存的阶段，后续普通保存也不会带入未提交的变更。云端可能已完成而本地回执未保存的步骤，仍需核对云端结果。

默认不接管已有 CNAME；需要接管时显式勾选并核对计划。A/AAAA/MX/TXT、暂停、锁定或加权记录不被自动转换为 CNAME。不删除其他证书 TXT，不修改注册商或父区 NS。DNS 提供商没有跨请求原子比较交换，快照保护无法消除读写之间所有外部竞争；检测到不一致即停止后续步骤。

DNS 回滚会生成新计划：仅撤销有已完成回执的步骤，删除本计划新增记录或恢复更新前的值/TTL。当前记录的 ID、值、类型、线路、TTL、状态等必须仍匹配执行回执，否则拒绝覆盖。未知步骤不会推测或删除；需要管理员先在控制台核对。已创建的 SaaS 主机名和 Zone 级 fallback 不会自动删除或回滚。

重启、停用或进程中断不会自动重放已经排队/运行的接入任务。未知结果保留为 unknown / interrupted，以便核查。移除本地方案不删除云端记录；先回滚 DNS 再移除方案。完整卸载插件会删除其私有配置和回执，所以有回滚需要时应先导出。

## 监测和自动切换

默认关闭监测、自动回退和自动恢复。开启监测后按 60–86400 秒检查（默认 300 秒），读取证书状态/可用到期信息、验证记录、NS、DNS 和两条目标线路。检测到证书不足 30 天或新验证要求会在页面提示；续期 DNS 需重新预览执行，不盲目覆盖 TXT。

探测通过服务器解析目标域名，然后仅连接属于实时 Cloudflare 官方网段的公网 IP。每目标最多 3 个地址、每地址最多 5 秒和 16 KiB，验证访问域名 TLS，要求 HTTP 2xx、有效 CF-Ray 和可选内容标记，不跟随跳转，不携带 Cookie/Authorization。只要抽测地址至少一个成功，线路判为可用，界面同时展示成功数；这不是全部 IP、全地区或用户网络的 SLA。

启用自动回退后，只有常规线路正常且优选连续失败达到阈值，才把本方案已管理的优选 CNAME 改为常规目标。默认连续 3 次；范围 2–10。启用自动恢复后，连续成功达到恢复阈值且经过冷却才恢复优选；默认冷却 900 秒，范围 300–86400。两边都失败、NS/证书异常、记录未接管或被外部修改时不自动切换。自动操作也生成持久计划与逐步回执。

暂停 CDN 队列或停用插件停止新监测；停用会取消正在运行的本地请求，已送达云端的请求仍可能成功。DNS TTL 和递归缓存决定访客何时切换；不会立即迁移已有连接。Anycast 不能凭指定 IP 保证固定 HKG/NRT/SIN 机房。静态缓存效果需实际测量，未自动更改 HTML/JSON 缓存规则。

## 发布和验证范围

CDN 使用 1.1.1 的当前描述包和 `catalog.extensions-v5.json` 签名目录。主程序、描述包及两个官方镜像需要配套发布。Go 实现随主程序构建，插件描述包不能独立替换该实现。

测试使用官方协议结构、模拟响应、持久状态及真实后台 HTTP/浏览器操作。未提供真实云账号，因此不声称各套餐生产切流或证书签发已验收；没有操作真实站点 DNS。

## 协议依据

- Cloudflare 配置流程：https://developers.cloudflare.com/cloudflare-for-platforms/cloudflare-for-saas/start/getting-started/
- Cloudflare 自定义主机名：https://developers.cloudflare.com/api/resources/custom_hostnames/
- Cloudflare 证书验证与续期：https://developers.cloudflare.com/cloudflare-for-platforms/cloudflare-for-saas/security/certificate-management/issue-and-validate/validate-certificates/
- Cloudflare 官方 Go SDK：`cloudflare/cloudflare-go/custom_hostnames/{customhostname,fallbackorigin}.go`
- 阿里云 RR 精确查询：https://www.alibabacloud.com/help/en/dns/api-alidns-2015-01-09-describedomainrecords
- 阿里云官方 Go SDK：`aliyun/alibaba-cloud-sdk-go/services/alidns/`
- DNSPod 记录列表及约 30 秒查询延迟：https://cloud.tencent.com/document/product/1427/56166
- DNSPod 线路及线路组：https://cloud.tencent.com/document/product/1427/56168
- 腾讯云官方 Go SDK：`tencentcloud/tencentcloud-sdk-go/tencentcloud/dnspod/v20210323/models.go`
