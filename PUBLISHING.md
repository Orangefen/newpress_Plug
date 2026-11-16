# 发布与镜像同步

此仓库只接受 NewPress 官方发布内容，不开放任意第三方插件上传。

## 首次上线

1. 在 GitHub 的 `Orangefen` 账号下创建公开空仓库 `newpress_Plug`。
2. 在 Gitee 的 `chunyangnet_0` 账号下创建公开空仓库 `newpress_Plug`，不自动生成 README、许可证或 `.gitignore`。
3. 本地使用已有 Git 凭据分别推送 `main`，无需把令牌写进远程 URL：

```sh
git push -u origin main
git push gitee main
```

4. 分别匿名访问两个 raw 目录和 ZIP，确认不是登录页或拦截页。Gitee 目前会跳转到 `raw.giteeusercontent.com` 下同一路径，NewPress 只允许这一次带 `signature` 参数的官方跳转，最终文件仍需通过签名与包校验。Gitee 仓库是否真正公开，以完整匿名下载流程为准。
5. 更新部署配套的 NewPress 主程序（已内置双源及公钥），或按 `deployment.env.example` 显式配置，执行后台刷新、安装、启用、停用和卸载检查。

## 后续发布

在 NewPress 主程序源码目录使用 `cmd/pluginmarket`，私钥路径始终指向仓库之外：

```sh
go run ./cmd/pluginmarket -key /secure/newpress-plugin-signing.key -out /tmp/newpress-release-2 -sequence 2 -expires 2027-11-10T00:00:00Z
```

`sequence` 必须大于此前发布过的所有序号，到期时间必须在未来。复制新生成的 `catalog.json`、`catalog.readable.json` 及 `packages/` 到本仓库，一次提交后推送两个远程。保留既有版本 ZIP，避免仍使用旧目录的站点无法下载；同版本包内容不应被原地替换。

不要分别为两个镜像重新生成目录。两端必须使用相同的签名文件和插件包；同序号改内容会被客户端拒绝，需要使用新序号发布。Gitee 落后时客户端只使用已观察到的较新目录，不会为图快而降级。两个源均不可达时不会禁用已安装插件。

默认示例使用 `main` 作为签名发布通道，刷新目录时可读取后续发布。要求固定版本的部署也可将两个 URL 的 `main` 替换为同一提交 SHA；升级时需同步更改这两个 URL。

签名公钥是站点信任根。妥善离线备份私钥；更换公钥需要通过可信的主程序发布或部署配置更新完成，不能只依赖镜像中的新公钥文件。本文不记录私钥的本机路径，也不要求将私钥放到 GitHub/Gitee 或 CI。

发布工具支持 `-packages` 传入逗号分隔的独立 WASM ZIP，旧业务通道使用 `-catalog-name catalog.runtime-v1.json`。保留旧目录原格式与历史包。通用业务接口见 PLUGIN_ABI.md；多版本及保留数据的 OTA 使用以下 schema 2 通道。

旧业务通道序号为 2，文章时效提醒版本 1.0.0；扩展 OTA 通道从序号 3 开始。以后发布需递增对应通道序号，不能原地改同版本 ZIP。

## 首次发布扩展 OTA 目录

在主程序源码目录构建干净源码 ZIP，再签名新的目录。示例版本、序号与有效期按实际发行调整：

```sh
python scripts/build_extension.py --kind plugin --source examples/plugins/content-age --output output/content-age-1.0.0.zip
python scripts/build_extension.py --kind theme --source themes/chunnel --output output/chunnel-0.42.0.zip
go run ./cmd/pluginmarket -schema 2 -key /secure/newpress-plugin-signing.key \
  -out /tmp/newpress-extensions-3 -sequence 3 -expires 2027-12-31T00:00:00Z \
  -packages output/content-age-1.0.0.zip -themes output/chunnel-0.42.0.zip \
  -data-compatible -notes /secure/release-notes.txt
```

默认输出 `catalog.extensions-v2.json`、`catalog.extensions-v2.readable.json`、插件 ZIP 和 `packages/themes/` 下的主题 ZIP。先核对发行说明、manifest、运行时/模板及数据兼容性，再上传同一份文件到两个镜像。构建命令不执行上传。尚未完成首次签名发布时，新程序仅兼容使用旧插件目录，主题发行不会凭空出现。

`-packages`、`-themes` 可各含多个逗号分隔的 ZIP，并保留同一扩展的多个语义版本。`-channel stable|preview` 设置默认通道；`-metadata` 接受按 `plugin/slug@version` 或 `theme/slug@version` 索引的 JSON，值为 `release:{channel,published_at,data_compatible}` 和 `notes`，用于保留旧版原始发行时间。完整规范见主程序的 `docs/EXTENSION_UPDATES.md`。

`data_compatible` 默认为 false；只有确认更新和代码回退都能使用已有数据时才声明为 true。客户端不会在线覆盖缺少该声明的版本。两个旧目录继续使用 schema 1，schema 2 的初始序号也必须高于旧通道，以符合客户端持久化防回退记录。不要复用同一语义版本来更改包内容，即使只更改了构建标识。

## 对象存储宿主插件发布

2026-11-16 的对象存储 1.0.0 使用 `catalog.extensions-v2.json`（schema 2、序号 3），有效期至 2027-11-16T00:00:00Z。旧目录和历史安装包保留原字节。两个远程必须推送同一提交。

使用已支持宿主插件校验的 NewPress `cmd/pluginmarket`：`-packages` 除独立 WASM 包外，可接收与 `plugin.BundledManifests()` 完全一致的宿主插件包。额外宿主插件仅允许 schema 2；工具验证注册清单和 `builtin.json`，不接受任意宿主代码。对象存储发行元数据位于 `releases/catalog.extensions-v2.sequence-3.metadata.json`，未声明独立 OTA 数据兼容。

重建已审核目录时，使用仓库外的原签名密钥，传入既有 `packages/content-age-1.0.0.zip`、`packages/object-storage/1.0.0/object-storage-1.0.0.zip` 和上述元数据。发布工具默认包含评论来源；必须核对其生成包与历史包一致。任何后续内容变更都必须使用高于 3 的新序号，同版本安装包不得原地替换。

发布前运行 `go test ./cmd/pluginmarket ./internal/plugin`，验证签名、长度、SHA-256 与包内清单；推送后分别使用匿名市场客户端刷新 GitHub、Gitee 并安装对象存储，核实安装后默认停用。主程序须包含 `builtin/object-storage-v1`，主题须包含对象存储管理页。

## CDN 宿主插件与 v3 通道

CDN 1.0.0 使用 `catalog.extensions-v3.json`（schema 2，序号 4），有效期至 2027-11-16T00:00:00Z。新版主程序默认切到此通道。发布工具拒绝把 CDN 写入 v2，避免旧主程序因未知宿主运行时而拒绝整个目录。三个旧目录及原有包不能修改。

生成命令增加 `-catalog-name catalog.extensions-v3.json`，同时传入既有 content-age、object-storage 包及新增 CDN 包；评论来源由工具生成并与历史包逐字节核对。使用 `releases/catalog.extensions-v3.sequence-4.metadata.json` 保留原有插件的发布时间和说明。目录序号后续必须递增，同版本 ZIP 继续不可替换。

CDN 包位于 `packages/cdn/1.0.0/cdn-1.0.0.zip`。发布和启用要求配套主程序注册 `builtin/cdn-v1`，并内置 `admin-cdn` 管理页。该 ZIP 不包含可独立加载的 Go 实现；不要向旧主程序宣称仅安装包即可使用。后台页面独立于前台主题。

## CDN 1.1 与 v4 通道

CDN 1.1.0 使用 `catalog.extensions-v4.json`（schema 2、序号 5），包为 `packages/cdn/1.1.0/cdn-1.1.0.zip`，运行时 `builtin/cdn-v2`。当前发布工具要求新 CDN 使用 v4，不能重写历史 v3。以上旧命令是历史发布记录；后续序号必须高于 5。

元数据：`releases/catalog.extensions-v4.sequence-5.metadata.json`。新发布保留其余三个插件的包、时间及说明；评论来源工具生成包须与历史包逐字节一致。默认源配置切到 v4。发布后用同一提交推送两个远程，并验证签名、包哈希、匿名刷新及安装；四个旧目录和历史 ZIP 不变。

宿主包未声明独立 OTA 数据兼容；必须更新配套主程序。新核心识别原版 1.0 描述并继续使用私有数据，旧安装无需卸载；回退旧主程序前需恢复对应数据备份。
