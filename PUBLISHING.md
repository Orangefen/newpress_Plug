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

发布工具已支持 `-packages` 传入逗号分隔的独立 WASM ZIP，并使用 `-catalog-name catalog.runtime-v1.json` 生成新通道目录。旧 `catalog.json` 保留，以兼容不认识配置 schema 的旧主程序。使用同一份签名目录同步两端，保留旧包。通用业务接口见 PLUGIN_ABI.md；保留数据的原地升级尚未实现。

当前业务通道序号为 2，文章时效提醒版本 1.0.0。以后发布需递增序号，不能原地改同版本 ZIP。

## 对象存储宿主插件发布

2026-11-16 的对象存储 1.0.0 使用 `catalog.extensions-v2.json`（schema 2、序号 3），有效期至 2027-11-16T00:00:00Z。旧目录和历史安装包保留原字节。两个远程必须推送同一提交。

使用已支持宿主插件校验的 NewPress `cmd/pluginmarket`：`-packages` 除独立 WASM 包外，可接收与 `plugin.BundledManifests()` 完全一致的宿主插件包。额外宿主插件仅允许 schema 2；工具验证注册清单和 `builtin.json`，不接受任意宿主代码。对象存储发行元数据位于 `releases/catalog.extensions-v2.sequence-3.metadata.json`，未声明独立 OTA 数据兼容。

重建已审核目录时，使用仓库外的原签名密钥，传入既有 `packages/content-age-1.0.0.zip`、`packages/object-storage/1.0.0/object-storage-1.0.0.zip` 和上述元数据。发布工具默认包含评论来源；必须核对其生成包与历史包一致。任何后续内容变更都必须使用高于 3 的新序号，同版本安装包不得原地替换。

发布前运行 `go test ./cmd/pluginmarket ./internal/plugin`，验证签名、长度、SHA-256 与包内清单；推送后分别使用匿名市场客户端刷新 GitHub、Gitee 并安装对象存储，核实安装后默认停用。主程序须包含 `builtin/object-storage-v1`，主题须包含对象存储管理页。
