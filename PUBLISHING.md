# 插件发布与镜像同步

当前发布通道为 catalog.extensions-v5.json，采用签名 schema 2。目录只列配套核心可安装的当前描述和 WASM 包；当前序号为 6，下一次必须递增。源码目录和 ZIP 使用新语义版本，不覆盖既有制品。

当前版本：评论来源 1.0.1、文章时效提醒 1.0.1、对象存储 1.0.1、CDN 1.1.1、AI Pro Max 1.1.0。四个宿主包的清单须与配套核心 plugin.BundledManifests() 完全一致。宿主业务实现随核心发布。

发布前运行 go test ./cmd/pluginmarket ./internal/plugin；构建新包前核对完整 LICENSE、THIRD_PARTY_NOTICES.md 及所需第三方许可。source/plugin.json 的 license 字段不能替代许可正文。打包器的输入必须是干净源码，不得带站点数据或安装回执。

在配套核心根目录执行，以下占位值按实际发行替换：

```text
python scripts/build_extension.py --kind plugin --source <当前插件源码绝对路径> --output <新版本ZIP绝对路径>
go run ./cmd/pluginmarket -schema 2 -no-bundled -catalog-name catalog.extensions-v5.json -key <仓库外原签名私钥路径> -out <全新输出目录> -sequence <大于6的序号> -expires <未来的RFC3339时间> -packages <逗号分隔的当前ZIP绝对路径> -metadata <完整发行元数据JSON>
```

签名身份是主程序的信任根。正常发布必须使用原私钥；不重新生成密钥，不把私钥放进仓库、安装包或 CI。发布工具不会上传。data_compatible 仅在实际验证更新和回退均能使用现有数据后声明；当前宿主包未声明独立 OTA 数据兼容。

一次生成签名目录、可读目录和全部新包，审阅清单、发行说明、摘要、字节数及有效期，再合并至本仓库。同序号的内容不得改写。只提交本次发行文件，保留其他工作区修改。

```text
git push origin main
git push gitee main
```

GitHub：Orangefen/newpress_Plug；Gitee：chunyangnet_0/newpress_plug。两个远程必须推送同一提交。推送后分别匿名下载目录和包，以配套核心市场客户端验证签名、刷新、安装及初次停用状态。Gitee 官方同路径签名跳转由客户端校验。推送成功不等于 raw 下载可用。

默认分支为 main；固定提交的部署应同时为两个源设置同一提交 SHA。历史目录和 ZIP 仅保留审计原字节，当前发布流程不再维护旧 schema 或兼容通道。
