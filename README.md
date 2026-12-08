# BOB-LIFT Loader · 多页面 WordPress 网站

同一套原生 PHP 模板同时支持独立前端预览与 WordPress 运行，保留深蓝、米白和大字号排版，并使用真实产品素材。

## 当前站点

共 34 个独立页面入口：

- 首页 `/`。
- 公司介绍 `/about/`，明确事业站归属及主站链接。
- 产品中心 `/products/`，滑移装载机 / 迷你翻斗车分类页。
- 迷你翻斗车栏目页：系列介绍与载荷图、适用场景、制造流程（图文，图片存媒体库，没有工序就不显示）、参数对比、型号命名（FC / FY / FJZ 和履带两款怎么读，产品页型号旁的解码链接到这里）；文字都在“网站内容 → 迷你翻斗车”修改。
- 18 个 `/product/{slug}/` 详情：8 款滑移装载机、10 款迷你翻斗车（含履带翻斗车和履带搅拌车）。装载机型号写作 BL + T（履带）/ S（轮式）+ 数字，对照见 `/Users/a1234/Desktop/工作/滑移装载机(1)/型号对照说明.md`。
- 应用中心 `/applications/` 及 3 个应用详情。按门宽 / 载荷挑型号在系列页的“系列介绍”图里，图上的标记可以拖动。
- 采购与售后 `/support/`：采购流程与装柜数、质保与报修、配件、资料下载、常见问题。条款（起订 1 台、T/T、8–30 个工作日、整机质保 12 个月）只在 `inc/support.php` 定义，产品页和 FAQ 都从这里读取。
- 属具在滑移装载机系列页 `#attachments`，随整机报价，不单独成目录；产品视频在详情页图库下方。属具卡可挂一条 8 到 15 秒的无声循环视频（“网站内容 → 滑移装载机 → 属具 → 循环视频”，接口里是 `attachments.items[].video`，图片留作封面）：进入屏幕才加载并播放，离开暂停，减少动画或省流量时显示封面和播放键；列出该属具的机型页同步显示。
- 新闻 `/news/`：产品新闻、应用案例、行业新闻三个栏目；另有 3 篇有来源的集团文章，只在“全部”中显示。
- 联系 `/contact/`、隐私 `/privacy/`。

WordPress 还支持通过标准页面编辑器新建的内容页。未知地址返回 404。

## 本地预览

独立 PHP 预览，无数据库依赖：

```sh
php -S 127.0.0.1:4173 -t . router.php
```

完整 WordPress 隔离验证（Node 20.18+；运行时依赖仅用于开发）：

```sh
npx --yes @wp-playground/cli@latest server --auto-mount="$PWD" --blueprint="$PWD/tests/wordpress-blueprint.json" --port=9402 --workers=1
```

本次预览：PHP `http://127.0.0.1:4173/`；WordPress `http://127.0.0.1:9402/`。已有进程运行时不要重复占用端口。WordPress Playground 使用隔离的 SQLite 临时数据，退出后不作为持久生产数据保存。

## 本地 WordPress 后台

持久的本地 WordPress（MySQL 数据库 `bobliftloader_wp`，中文后台），用来在 `/wp-admin/` 管理产品、新闻和页面。需要 Homebrew 的 `php`、`wp-cli`、`mysql`，并先 `brew services start mysql`。

```sh
scripts/setup-local-wordpress.sh   # 首次安装；重复运行只补缺，不覆盖已有内容
./start.sh                         # 前台运行，默认 http://127.0.0.1:8090/ ，Ctrl+C 停止；./start.sh 8091 换端口
```

- WordPress 装在仓库内的 `.wordpress/`（已忽略，不进 Git）；主题目录是指向本仓库的软链接，改代码刷新即生效。
- 首次安装生成管理员 `bobadmin` 和随机密码，写在 `.wordpress/admin-login.txt`（仅本机可读）。
- 安装后自动启用主题、导入 18 个产品 / 4 篇新闻 / 9 个页面、静态首页、文章名固定链接、上海时区，并关闭搜索引擎收录。
- 访问地址跟随浏览器打开的主机和端口，换端口不需要改数据库。
- 调试日志在 `.wordpress/wp-content/debug.log`。

## 安装到 WordPress

1. 运行 `python3 scripts/package-theme.py` 得到 `dist/bobliftloader-theme.zip`。
2. 在 WordPress 的“外观 → 主题 → 安装主题”上传 ZIP 并启用。
3. 在“工具 → BOB-LIFT 站点初始化”明确执行导入。
4. 初始化补齐缺失的 18 个产品、4 篇新闻和 9 个页面，配置静态首页；已有同路径内容不覆盖，空固定链接配置才会改为文章名形式。
5. 在“设备产品”和“企业新闻”管理标题、正文、摘要、特色图片与来源；关于页正文可通过页面编辑器替换。产品用经典编辑界面，依次是基本信息、规格参数、图片、视频、来源；新闻用块编辑器，栏目、归属、相关产品在右侧栏，展会信息在正文下方。
6. 首页首屏有装载机、迷你翻斗车两张，右上角切换，约 7 秒自动轮换（悬停、聚焦时暂停，点切换或暂停键后停止，减少动画偏好下不轮换）；翻斗车一张在“网站内容 → 首页 → 首屏 · 迷你翻斗车”修改。首页和 Support 页的文字、图片、列表在“网站内容 → 首页 / 采购与售后 Support”修改（含搜索结果标题与描述、采购条款、装柜数量、常见问题）。只保存改过的字段，其余跟随主题默认值（`inc/editable.php`）；“整页恢复默认”可撤销全部修改。采购条款改一处，产品页同步。
7. 产品视频：在产品编辑页的“视频”面板逐个添加（视频、封面、说明，可从媒体库选）。画册：在“网站内容 → 资料下载”从媒体库选择 PDF，留空则使用主题自带的占位画册；能编辑页面的用户都可以改。
8. 后台菜单隐藏了本站不用的“文章”和“评论”，全站评论与 pingback 关闭（已有数据保留）。

编辑产品规格里参数名为 `Rated load`、值为 `1,000 kg` 的一行时，载荷筛选值自动同步，避免展示参数与筛选字段各自维护。未确认的定量参数不要根据型号名称推断。

## 部署到 WordPress.com

线上站托管在 WordPress.com（Business，Atomic）。GitHub 部署连接用「高级」模式，工作流 `.github/workflows/wpcom.yml`，目标目录 `/wp-content/themes/bobliftloader`。工作流只打包主题文件（与 `scripts/package-theme.py` 同一清单，约 28MB），推送 main 自动部署。不要用「简单」模式，它会把整个仓库（600MB+，含设计参考和 3D 源文件）原样放到公开目录。

## 多语言（西班牙语 /es/）

英语是站点本身（根目录）；西班牙语在 `/es/` 子目录，按起重机站的做法：子目录 + hreflang（en / es / x-default）+ 主题硬编码文字走词典，译文一律用 DeepL（ES-419）再人工校对成「usted」敬语和统一术语（minidumper、minicargadora、obra、cucharón、tolva、sobre orugas）。

默认永远是英语，不按浏览器语言跳转（页面缓存不区分语言）。浏览器首选西班牙语、本页又有西语版时，左下角弹一张可关闭的小卡片推荐西语版（反过来西语页对英语浏览器推荐英文版），和起重机站一致：`assets/js/language-suggest.js`，选择记在 localStorage `blLanguageChoice`，Cookie 提示打开时先让位，GA4 事件 `language_suggestion`（accept / dismiss），爬虫看不到。

- 原理（`inc/i18n.php`）：`/es/…` 的请求在主题加载时去掉 `/es` 当作英文页处理，记下语言；页面照常按英文渲染，输出前逐段查词典替换（正文、按钮、alt / aria-label / placeholder、title / description / OG、JSON-LD 的文字和面包屑地址、WhatsApp 预填句），站内链接若该页有西语版就改成 `/es/…`。词典里没有的文字保持英文。
- 哪些页有西语：默认 `BL_I18N_DEFAULT_PAGES`（除新闻列表和文章外的全部页面：首页、关于、两个分类、应用、支持、经销商、联系、感谢、隐私、全部产品页和 3D 展示页）；保存选项 `bl_i18n_es_pages`（REST `/wp/v2/settings` 可写）后以它为准。只有列出的页面有 `/es/` 网址、hreflang、站点地图条目，其余 `/es/…` 返回 404。
- 词典：`inc/i18n/es.php`（键 = 页面上看到的英文，行内标签写 `<t0>…</t0>`、换行写 `<br>`）；同一句式只差数字的文字（日期、图集计数、载重等）写在 `inc/i18n/es-patterns.php`，词典里没有时才用；线上修正可写选项 `bl_i18n_es_strings`（同样的键，覆盖主题词典，不用发版）。
- 加新页面：先把英文页存下来，`php tools/i18n/collect.php es page.html > missing.json` 列出词典还缺的文字（`tools/i18n/keep.txt` 里是不译的型号、品牌、数字），DeepL 翻译校对后补进词典，再把路径加进页面清单。管理员访问西语页加 `?bl_i18n_audit=1`，页尾注释列出本页还没翻的文字。
- 脚本文字：`assets/js/i18n.js` 的 `t()` 读页面里的 `#bl-i18n` JSON（`BL_I18N_SCRIPT_STRINGS` 列出的那些），英文页不输出。
- 询盘：表单带上页面语言，西语页提交后去 `/es/thank-you/`，插件提示语走词典，钉钉第一行写「语言：西班牙语（ES）」，邮件里有「页面语言」。

## 主要交互

- 产品分类、关键词搜索、载荷筛选与空结果反馈。
- 原始产品图库、配置 / 参数表、相关产品推荐。
- 产品型号和应用信息跨页带入联系表单。
- 表单校验 → 核对 → 邮件软件草稿，保留编辑和复制入口。
- 新闻分类、文章正文、来源与公司介绍互链。
- 手机菜单、键盘 Tab 切换、弹窗焦点恢复、减少动画偏好。

询盘当前通过访客自己的邮件软件发送，没有服务器提交、CRM 持久化或“发送成功”模拟状态。

## 验证

```sh
python3 tests/test_site.py http://127.0.0.1:4173
python3 tests/test_site.py http://127.0.0.1:9402
```

另外对 PHP 文件执行 `php -l`，对四个 JS 模块执行 `node --check`，并运行 `php tests/test_dumper_models.php`（翻斗车适用场景里的型号新旧写法都能找到产品）、`php tests/test_i18n.php`（西语路径、链接、翻译器和词典占位符 / 不含价格）、`php tests/test_i18n_inquiry.php`（西语询盘的感谢页、提示语和钉钉语言行）和 `node tests/test_spanish_js.cjs`（西语页站内搜索的排序和去重音、浏览器语言推荐卡片带上询盘参数）。WordPress Blueprint 会验证初始化幂等、产品保存 / 读出、新闻正文编辑读出、权限 / nonce 拒绝和草稿隐藏，最后恢复测试数据；仅在隔离实例中移除 WordPress 自带示例内容。

详见 `design-qa.md`、`docs/design-2k.md`、`docs/qa-2k/`、`docs/qa-multipage/`、`docs/content-verification.md` 和 `docs/file-changes.md`。

## 边界

- 线上已部署到 `bobliftloader.com`（WordPress.com），目前仍是「即将上线」模式（noindex）；正式公开前不开收录。收录开关由 WordPress.com「设置 → 隐私」控制。
- 站点名为 **BOB-LIFT Loader**（与兄弟站 bobliftcrane.com 对应）；标签页图标是主题自带的一套（`assets/images/icons/`），不依赖后台的站点图标。
- IndexNow（inc/indexnow.php）：只在 bobliftloader.com 且允许搜索引擎时启用。每小时一次（发布新闻、产品、应用案例后 2 分钟再加跑一次），把站点地图里新增、改过或已删除的网址（含 /es/）提交给 Bing 等引擎；密钥存在选项 `bl_indexnow_key`，文件在 `/<密钥>.txt`；提交失败下次重发。llms.txt 另有「En español」一节，列出西语版的分类页、产品和新闻（`php tests/test_indexnow.php`）。
- robots.txt 允许 AI 爬虫：主题在 `bl_allow_ai_crawlers()` 里去掉平台默认加的 GPTBot / ClaudeBot 等屏蔽段（`php tests/test_robots.php`）。
- Jetpack 统计：新闻列表和两个产品分类页不是文章，Jetpack 默认把它们记成同一个无名归档；主题在 `bl_stats_view_data()` 里按网址路径分别上报（`php tests/test_stats_view_data.php`）。
- Jetpack Social：新闻支持分享到已连接的社媒主页，但只有文章元数据 `_bl_social_share` 为真才会在发布时分享，默认不发；Jetpack 的 Open Graph 标签关闭，由 inc/seo.php 统一输出（`php tests/test_social_share.php`）。
- 小改正文和译文（inc/wp-content-insert.php）：新闻、应用案例开放只写 REST 字段 `bl_content_insert`，`{"at": 原文片段, "html": " 一句话…"}` 在片段后紧接插入（段末加一句内链），`{"after": 原文片段, "html": "<p>…</p>"}` 在片段所在段落/标题（或最外层列表、表格、figure）之后加一段，`{"remove": 原文片段}` 删掉整段元素（可连同区块注释，片段里开的标签必须在片段里关，删过再发会被拒绝）；片段按原始 HTML 匹配且全文只能出现一次，每次只发一项（多处内链分多次发），已插入的会跳过，放不进去就整个请求拒绝；还在用导入分段显示的旧新闻（正文未接管）拒绝插入，先整篇保存一次正文。两个字段读改写时持同一把按文章的锁。新闻另有 `bl_i18n_patch`：`{"es": {"set": {英文: 译文}, "unset": [英文…]}}` 合并进 `_bl_i18n`，不用整表替换。加内链时连接器只发这两个字段，不再整篇读写（`php tests/test_content_insert.php`）。
- 搜索结果标题：新闻和应用案例可以单独写元数据 `_bl_seo_title`（已开放 REST，连接器可写），用作网页 `<title>`、og:title、twitter:title，页面大标题 H1 和 Article 的 headline 仍用文章标题。留空就用文章标题；主题会补「 | BOB-LIFT」，值里已带品牌后缀时不再重复（`php tests/test_seo_title.php`）。
- 文章内嵌视频：正文里写成 `<figure class="bl-article-video" data-upload-date="…" data-duration="PT57S"><video title="…" poster="…" src="…" controls playsinline preload="none"></video><figcaption>…</figcaption></figure>`，点了才加载；inc/seo.php 的 `bl_article_videos()` 据此输出 VideoObject，缺标题、封面、上传日期或地址的不输出（`php tests/test_article_video_schema.php`）。
- 公司 / 产品资料来自用户指定的两个官网。装载机和两款履带翻斗车的定量参数来自供应商参数表（`滑移装载机参数表.xlsx`），见 `docs/content-verification.md`。
- 视觉以 2560 × 1440 为设计基准、其余分辨率自适应：流体 token、2240px 内容框、全出血首屏、双机展台、三联应用图、翻斗车对比表、详情页直达联系与常驻侧栏，详见 `docs/design-2k.md`。产品详情保留官网实拍，场景图标为示意。
- 未验证生产 MySQL、邮件实际收件、第三方 SEO 插件及 Google 实际收录。
- 本次运行验证环境为 WordPress 7.1.1 / PHP 8.3.33；没有宣称完成其他版本、浏览器或生产环境的验证。
