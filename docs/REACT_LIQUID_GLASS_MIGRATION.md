# React + Liquid Glass 前端迁移工作簿

> 这是后续实现的持续记录。每次继续工作前先读本文件；完成一页或发现会影响方案的信息后，更新“进度记录”和对应页面清单。不要把计划描述成已经完成的代码。

## 当前目标

重新设计并逐步将桌面前端迁移到 React，当前 SPA 统一使用白色与质感灰白。Liquid Glass 只用于导航、标签、按钮、搜索、选择器、弹出菜单等控制层；帖子、商品、职位等主要内容使用清晰的普通材质。

需要覆盖的用户反馈：

- 左侧导航不要整块做液态玻璃；修复“更多”点击闪烁。
- 首页“关注／推荐”和推荐来源使用官方圆角分段控件；帖子右上角更多按钮清楚可见，菜单使用官方 Button Group 与 Menu 组合自然展开、收回。
- SPA 范围内相似的页内选择控件统一使用官方 `GlassTabs`；跨页面目的地仍使用 RouterLink。
- Liquid Glass 过渡阶段采用浅色材质，即使系统偏好深色，SPA 也先使用白色背景、白色玻璃和清晰的深色文字。
- 搜索页去掉输入框异常蓝色焦点边框；建议列表使用 Liquid Glass 和合适的展开／收起动画。
- 通知页的关闭按钮必须可见；通知标签使用圆角分段控件并重新布局。
- 商城和职位页面不可重复渲染推荐关注；过滤器、委托市场的操作控件应统一圆角与动画。
- 重新设计个人主页和账号设置页。
- 保留平台现有业务行为、认证和权限限制。

当前桌面业务路由已经全部接入 React host。商城样式、首页时间线、共享帖子菜单、统一 React 侧栏和跨布局壳层已经完成代码迁移。构建、组件夹具、测试站匿名冒烟和真实登录态/后端验收是不同的状态，详见下方验证矩阵。

## 2026-12-15 最新阶段状态

桌面 Vue Router 的业务页面 component 已全部切换为 React host。Vue 仍保留根 bootstrap、Pinia、认证状态、权限守卫、i18n、API client、全局事件桥和业务弹窗基础设施。当前路由没有继续指向旧桌面业务页面。

已切换到 React host 的桌面页面包括：

- 首页 feed、故事、钱包、收藏、探索、标签、合集、出版物和个人主页子路由；
- 搜索、通知、商城列表/详情/收藏、职位列表/详情/收藏、委托市场；
- Messenger 收件箱、归档、聊天和群组页面；
- 账号设置及其余设置子路由；
- Creator analytics/calendar/earnings、events/contests、live、about-author 和错误页。

本阶段新增的运行修复包括：

- Stories 播放器按 frame identity 保留 controller 和剩余时长，暂停、回复弹层和媒体加载不会重新创建计时器；
- Stories 播放进度通过逐帧回调同步到进度条，删除、查看次数、分享、回复和失败状态均有反馈；
- 钱包转账成功后同时刷新余额与交易列表，收款人查询使用 debounce 和请求序列号，防止旧请求覆盖新结果；
- 钱包继续使用浅色普通内容材质；
- MAIN 顶部搜索、通知、头像和回到顶部入口已由 React host 承载。

本轮继续完成了两项桌面 React 收口工作：

- 桌面通知设置中的 Web Push 订阅控制已经改为 React 实现，保留 Service Worker 注册、浏览器权限、订阅创建/删除、VAPID key 读取和现有通知 API；移动端继续使用原 Vue 组件。
- 桌面壳层按媒体查询只挂载当前视口对应的一个“更多”菜单，保留稳定的三点触发标记并同步 `aria-expanded`，避免桌面与移动菜单同时挂载导致触发按钮消失。

本轮继续完成了 React 设置依赖收口和全桌面路由审计：

- React 设置页的保存反馈工具已移入 `settings-remaining/preferences/settings-feedback.ts`，保留 `colibri-settings-saved` session key、重载后全局提示和受限浏览器环境下的行为；桌面 React 设置页不再直接引用 Vue 保存反馈模块。
- 对桌面 Router、布局和 `NestedRouteHost.vue` 做了静态完整性审计。68 个命名叶子路由全部进入 React Host，未发现旧桌面 Vue 业务页面作为路由组件直接挂载。ChatLauncher、Pinia/useHomeFeed、全局弹窗和故事播放控制器仍是有明确边界的基础设施或兼容桥。

本轮 `npm run build` 已通过，Vite 转换 1324 个模块，五套暗色 CSS 校验通过；`node --test tests/Frontend/*.test.mjs` 15 项通过；`node --check resources/js/spa/apps/desktop/router/index.js` 和 `git diff --check` 通过。真实登录态、真实 API 业务动作、全路由浏览器交互和真实设备 WebGL 性能仍待验收。

## 重要工作区状态

- 仓库：`/home/zyb/code/coli`
- 分支：`night/delivery`
- 本阶段开始时 HEAD：`38a24de docs(deploy): record same-origin bootstrap fix`
- 上一交付提交：`6b0b741 Decouple React settings feedback from Vue`。
- 本轮设置反馈改动已提交、推送并部署到测试服务器。代码审计、完整构建和匿名浏览器冒烟已完成，真实登录态和完整页面业务验收仍未完成。
- 工作树有以下未跟踪内容，均为已有内容，必须保留，不可清理或覆盖：
  - `.source-aware/`
  - `tools/`
- 本次交付只纳入本阶段迁移相关源码、样式和工作簿；`.source-aware/`、`tools/` 不纳入提交，保持原样。
- Vue 仍负责应用启动、Pinia、认证、Vue Router 路由守卫、i18n、API client、全局事件桥和必要业务弹窗；React 页面通过现有桥接使用路由和业务状态。
- 测试服务器应用仓库为 `/www/wwwroot/mariawk.cn`，分支为 `night/delivery`，当前为 `111a07d`（功能代码提交为 `6b0b741`），唯一未跟踪项目 `.user.ini` 必须保留。最终检查磁盘约 862 MB 可用（98% 已用）；部署时仅使用本地构建产物同步 manifest 引用的构建文件，禁止在服务器构建、安装依赖或删除未知文件。正式环境不操作。

### 测试机交接资料（只读）

2026-12-14 通过测试服务器 MCP 读取了 `/root/mariawk-night/KNOWN_ISSUES.md` 和 `STATUS.md`。前者是 2026-12-13 的旧交付快照（`5e3aca1`），后者记录另一个 worktree 基线 `ef7a345`，均不代表当前运行实例。已直接核实测试服务器 Git 仓库 `/www/wwwroot/mariawk.cn` 当前为 `38a24de`、分支 `night/delivery`，仅 `.user.ini` 未跟踪；磁盘余量约 1.3 GB。正式环境未访问。

## 技能和资料

已经查看：

- 项目本地 `.agents/skills/liquid-glass/SKILL.md`
- Liquid Glass `references/components.md` 和 `references/layout.md`
- `frontend-design`、`apple-design`、`ios-hig-design`、`fullstack-developer` 技能说明
- 在线 Liquid Glass AI 文档：`https://liquidglass.onemorethink.dev/docs/ai`
- Apple HIG 和 Liquid Glass 设计资料的在线搜索结果（继续实现时如需引用结论，应重新打开相应官方页面核对）

Liquid Glass 技能安装信息：

- `skills-lock.json` 已记录来源 `bilalgursen/liquid-glass` 和上游提交 `ce60ac1563d41a28db965233eeb793e6608b7774`。
- `resources/js/vendor/liquid-glass/UPSTREAM.md` 记录组件源码来自上述官方上游提交，MIT 许可。
- `npx skills add bilalgursen/liquid-glass` 在此前尝试时曾卡在克隆；本轮检查时没有残留进程。项目内技能文件和锁文件均已存在。避免重复安装造成覆盖；如必须重新执行，先检查 CLI 目标路径和当前未跟踪文件内容。
- 官方源码位于 `resources/js/vendor/liquid-glass/`，包含 React 控件，例如 `GlassButton`、`GlassTabs`、`GlassSearch`、`GlassSelect`、`GlassDropdownMenu`、`GlassMenu`、`GlassPopover`、`GlassDialog`。
- 严格保持 vendor 源码原样。通过文档支持的 props、`className` 和项目外部 CSS 使用组件，不重写 shader、组件运动或源码常量。

关键设计规则：

1. 导航和操作控件可用玻璃；内容面板、帖子、商品卡片、职位卡片保持普通材质。
2. 清玻璃需要有真实页面背景可折射；单色空底上的控件使用合适的 tinted 材质。
3. 玻璃控件同一行按 40/48px 等组件标准高度排布，玻璃按钮彼此至少留 8px；相关操作优先组成一个按钮组。
4. 弹出菜单使用 Liquid Glass 原生菜单，菜单动画从触发控件自然展开；针对用户反馈避免默认节奏过快。
5. `GlassSearch` 自带结果面板，不要在它下方重复实现建议列表。其每层需要 `icon`；输入框 focus 外观要遵照组件能力，不叠加蓝色浏览器 outline。
6. 菜单按钮图标需有可见对比度、`aria-label` 和足够触控区。标签、关闭按钮不能裁切或被遮挡。
7. 动效遵从可中断、清楚反馈和减少动态效果偏好；不要添加无业务意义的延迟。
8. iOS 风格原则：内容优先、层次克制、标签圆角、44px 左右的触控目标、清晰对比；桌面仍根据实际信息密度适配，不机械照搬原生 iPhone 布局。

## 已核实的技术结构

### 构建和入口

- `package.json` 已有 React 19、`react-dom`、`@vitejs/plugin-react`、`vite`、`@ui-sdk/core`、`@ui-sdk/react`。
- `vite.config.js` 同时启用了 Vue 和 React 插件；`@glass` 指向 `resources/js/vendor/liquid-glass`。
- Laravel Vite 入口为 `resources/js/spa/apps/desktop/bootstrap/application.js`。
- 桌面 Blade 根视图：`resources/views/apps/spa/desktop/index.blade.php`；布局入口见 `resources/views/layouts/spa/apps/desktop/index.blade.php`。
- `application.js` 当前初始化 Vue、Pinia、Vue Router、PrimeVue、i18n、全局指令并挂载 `ColibriPlusDesktop.vue`。
- `ColibriPlusDesktop.vue` 在启动期间调用 `appStore.bootstrapApplication()`，并负责维护状态、封禁状态、登录引导、网络状态、全局弹窗、toast 和广播订阅。

### 路由和权限

- Vue Router：`resources/js/spa/apps/desktop/router/index.js`。
- Feature 守卫会检查 `config('features.<name>.enabled')`。
- 登录态守卫等待 `appBootPromise`；访客只能进入明确放行的路由，其他路由会触发登录引导。因此 React 的导航必须调用现有 Vue Router 的 push/replace，不能自己绕过权限。
- 当前关键路径：
  - 首页 `/`、`/home`
  - 搜索 `/search`
  - 通知 `/notifications`
  - 委托 `/commissions`、`/commissions/dashboard`、`/commissions/:uuid`
  - 职位 `/jobs`、`/jobs/:job_id`、`/saved/jobs`
  - 商城 `/marketplace`、`/marketplace/product/:product_id`、`/saved/products`
  - 账号设置 `/settings/account-settings`，以及 `/settings/*` 多个其他设置页
  - 个人主页 `/@:id` 及 posts/media/info/collections 子路由
  - 私信、钱包、故事、创作者分析、收藏、标签、直播等现有页面
- React 页面路径要保留详情路由和子路径行为。未迁移路由必须能继续访问现有 Vue 页面。

### 应用初始化和认证

- API 客户端：`resources/js/spa/kernel/services/api-client/native/index.js`，请求实例为 `colibriAPI()`。
- 应用启动先 GET `/sanctum/csrf-cookie`（带凭据），再经 API 客户端读取访客或登录态 bootstrap。
- `useAuthStore` 是 Pinia store：`resources/js/spa/apps/desktop/store/auth/auth.store.js`。
- 访客状态、功能开关和用户数据均由 bootstrap 提供。React shell 要从现有已初始化应用读取这些状态，不能再造一套独立会话或跳过 CSRF。
- 当前 React/Vue 桥接已经落地：Vue host 在 Pinia 初始化后读取现有 store，并把路由状态、导航函数、认证/用户数据及全局操作传给 React；React 内不创建第二套路由或认证体系。
- React host 使用 Vue 生命周期创建、渲染和卸载 React root。跨框架页面更新需确保将响应式状态转成新 props/snapshot，不能只传同一个已变更的对象引用。

### 可能适用的 API

这些调用模式已在现有代码中核实；最终字段结构应结合相应 API 响应或原 Vue 卡片继续确认。

- 搜索：
  - `colibriAPI().search().params({ q, type, sort, time, engagement, nsfw, page }).getFrom('')`
  - 建议：`colibriAPI().search().params({ q }).getFrom('suggest')`
  - 原搜索页还维护 URL 查询参数、最近搜索、分页、错误和单字过短状态。
- 通知：
  - `colibriAPI().notifications().getFrom('all' | 'mentions')`
  - `patchTo('read/all')` 或 `.with({ ids }).patchTo('read')`
  - 现有 Pinia store 在 `resources/js/spa/kernel/vue/components/notifications/notifications-store.js`。
- 商城：
  - `.marketplace().with({ filter }).sendTo('products')`
  - `.marketplace().getFrom('categories')`、`.getFrom('metadata')`
  - `MarketController` 每页最多返回 12 项，列表按 `id` 倒序使用末项 `id` 作为游标；`ValidatesProductFilters` 的查询上限为 120 字符。
  - 商品详情：`.getFrom('products/{id}')`；收藏：`.with({ id }).sendTo('bookmarks/add')`
  - 原 store 在 `resources/js/spa/apps/desktop/store/market/market.store.js`。
- 职位：
  - `.jobs().with({ filter }).sendTo('jobs')`
  - `.jobs().getFrom('categories')`、`.getFrom('jobs/{id}')`
  - 收藏：`.with({ id }).sendTo('bookmarks/add')`
  - 原 store 在 `resources/js/spa/apps/desktop/store/jobs/jobs.store.js`。
- 个人资料：
  - 登录态 `.userProfile().params({ id: username }).getFrom('profile')`
  - 访客 `.guest().getFrom('profile/{username}')`
- 账号资料设置：
  - `.userSettings().getFrom('account/settings')`
  - `.userSettings().with(form).putTo('account/update')`
  - 保存字段、校验约束和错误结构需继续看现有 `AccountSettings.vue` 后确认。
- 首页 feed：
  - 登录态 `colibriAPI().userTimeline().params({ filter }).getFrom('feed')`
  - `resources/js/spa/apps/desktop/store/timeline/timeline.store.js` 是 Pinia feed store。
  - 帖子操作端点、菜单动作、富媒体结构和发布流程还未核实；开始重做首页前要查阅现有 `TimelinePublication.vue`、`ActionMenu.vue`、编辑器和相关 endpoint namespaces。
- 委托：
  - namespace 确认为 `commissions`；具体列表/详情/创建请求与响应结构尚未核实。继续前阅读 `resources/js/spa/kernel/vue/components/commissions/` 的 index、filters、卡片、详情和请求代码。

## 迁移策略

桌面业务页面已经由 React host 承载，继续保持现有 Vue 根应用、bootstrap、Pinia、权限守卫、广播服务和 API client 工作。路由仍由 Vue Router 判定，React 页面收到当前 path/route 数据并通过桥接导航。移动端入口和必要的 Vue 业务弹窗继续保留。

已采用并需继续遵守的桥接方案：

1. 在现有 Vue 主布局中放置 React host，并以 props 传递路由信息和 `navigate()`。通过 Vue 生命周期创建／卸载 React root。
2. 对已迁移页面由 React host 渲染；其他路由显示 Vue `RouterView`。只挂载一套页面，不能让旧 context rail 和新推荐栏同时输出。
3. React 从 Vue 已创建的 Pinia 实例读取用户状态，或通过明确的只读 props/context 桥接；确认 Pinia instance 和生命周期。
4. 维持 Laravel API 客户端与现有 CSRF、toast、i18n、访客登录引导的行为。
5. 移动端入口 `resources/js/spa/apps/mobile/bootstrap/application.js` 不在本次桌面改版范围，除非用户之后明确要求同步迁移。

建议目录：

```text
resources/js/spa/apps/desktop/react/
  DesktopReactHost.vue        # Vue/React 生命周期和路由桥
  App.tsx                     # shell、导航、响应式内容区
  api.ts                      # 复用 colibriAPI 的轻封装
  components/
  pages/
  styles.css
```

React host 实际放置点确认后，更新上述结构，不要为了漂亮目录复制一套 API 客户端、认证或路由守卫。

## 页面实施清单

按“共享 shell → 可独立验收的功能页 → 首页复杂帖子能力”的次序推进：

1. **React shell 和路由桥**：已完成。白/灰主题 token、固定宽度且非玻璃化的 React 侧栏、统一 React 右栏、响应式主内容、Vue Router 导航和移动端收缩导航已经接入。Vue 仍负责 bootstrap、Pinia、认证、权限守卫、i18n、API client、全局事件和必要业务弹窗。
2. **搜索和通知**：已完成 React host 接入，保留搜索建议、URL、最近搜索、分类筛选、分页、通知分类、已读、删除、关注请求和返回入口。真实登录态和完整动作仍待验收。
3. **商城、职位和委托市场**：列表、详情、收藏、筛选、分页、发布、申请、报价、支付、交付、验收、争议和评价页面已由 React host 承载。内容卡使用普通材质，控制层使用官方 Liquid Glass。真实 API、支付和文件上传仍待验收。
4. **个人主页和内容页**：个人主页 posts/media/info/collections、商城内容、Explore、Tags、Bookmarks、Collections、Publication 已由 React host 承载，并复用 Vue Router、认证和 API 桥接。真实数据字段和业务动作仍待验收。
5. **账号设置及其余设置**：账号设置、authorship、credentials、邮箱/手机确认、密码、通知、隐私/内容、语言/主题、个人资料、验证、会话、屏蔽、快捷键和 API 设置已由 React host 承载。真实字段校验和提交反馈仍待验收。
6. **首页和帖子能力**：首页 feed、故事、发帖器、媒体入口、帖子内容、互动、收藏、分享、翻译、删除/举报/置顶和无限加载已由 React host 承载。官方 GlassTabs 和按需挂载的 GlassMenu 已接入，真实登录态、上传和连续点击仍待验收。
7. **其他桌面功能**：Messenger、Stories、Wallet、Creator analytics/calendar/earnings、Events、Contests、Live、About Author 和错误页已由 React host 承载。移动端 SPA 仍不在本阶段迁移范围。

## 当前实现进展 / 尚未完成

### 当前桌面路由迁移状态

`resources/js/spa/apps/desktop/router/index.js` 中的桌面业务路由当前均已指向 React host，包括首页、搜索、通知、商城、职位、委托市场、个人主页及子路由、Explore、Tags、Bookmarks、Collections、Publication、Messenger、Stories、Wallet、Settings、Creator、Events、Contests、Live、About Author 和错误页。`NestedRouteHost.vue` 只负责把 Vue Router 的嵌套路由交给 React host，不能视为 Vue 业务页面 fallback。

仍待完成的内容集中在验收范围：

- 真实登录态下的全路由访问和权限守卫；
- 真实 API 返回字段、空态、错误态和业务状态；
- 发帖、媒体上传、录音、GIF、合集选择和编辑器动作；
- 点赞、评论、收藏、分享、删除、举报、翻译和置顶；
- 通知已读、删除、关注请求和声音设置；
- 商城收藏/购买、职位收藏/申请；
- 委托支付、文件上传、交付、验收、争议和评价；
- Messenger 实时通信；
- Stories 播放、回复和删除；
- 钱包真实转账；
- 真实 GPU/WebGL 设备性能；
- 移动端 SPA。

以下 React 页面已经接入路由，但功能本身仍有明确缺口，不能视为完整迁移完成：

- `live_index` 仍显示 Coming Soon，旧 Vue 页面也没有直播实现。
- `settings_hotkey` 仍显示 Coming Soon，旧 Vue 页面也没有快捷键实现。
- `settings_api` 仍显示 Coming Soon，旧 Vue 页面也没有 API 设置实现。
- Stories 的隐藏和举报动作仍显示 Coming Soon，React 页面尚未接入对应后端动作。

这些页面没有回退到旧 Vue 业务组件，仍由 React Host 承载。当前保留的 Vue 代码主要是 bootstrap、Pinia、认证、权限守卫、API client、`useHomeFeed`、ChatLauncher、纯逻辑控制器和全局弹窗等桥接基础设施。

- 2026-12-14 本阶段交付前状态：本地完整 `npm run build` 成功（Vite 转换 1482 个模块，五套暗色主题 CSS 校验通过）；`git diff --check` 通过。环境未安装 Playwright、Selenium 或 Puppeteer，本阶段新增页面和全局 shell 尚未完成浏览器验收。
- 2026-12-14 历史阶段：主桌面 SPA 的左侧导航由根级 React host 接管，右侧推荐关注／热门标签／广告改为统一 React rail；当时仍有 Vue 页面由共享内容栏承载。原 Vue Router、Pinia 推荐/广告 store、认证 gate、关注 API 和路由守卫继续复用。
- 2026-12-14 新阶段：帖子 ActionMenu 使用实际 React Liquid Glass 组件；关闭态只保留轻量 Vue 图标按钮，菜单按需挂载，关闭动画结束后延迟回收 island，短时间快速重开复用实例，避免每帖常驻 WebGL。鼠标打开不强制聚焦首项，键盘 ArrowDown 打开会聚焦首项；保留稳定的点阵标记，目标是解决收起/展开期间点阵消失。此实现仍需真实浏览器连续点击验证。
- 2026-12-14 新阶段：桌面 SPA 弹出菜单 hover/highlight 改为浅灰选项底色，不再画矩形焦点框；输入控件不显示浏览器矩形 outline，键盘操作仍使用中性内描边反馈。完整构建已通过，但尚无浏览器/键盘可访问性验收。
- 2026-12-14 新阶段：`jobs_index`、`saved_jobs`、`jobs_show` 已由 React host 承载。列表保留类别、搜索、12 项 cursor 分页、错误/空态、收藏列表和业务发布入口；详情保留 API 权限、收藏切换/反馈、浏览量、简介/完整描述、主页导航及申请入口。申请操作发出 Vue event，由现有 ChatLauncher 负责会话创建和发送。此阶段已构建，未做浏览器交互验收。
- 2026-12-14 历史阶段：`settings_account` 已由 React 表单承载，沿用现有 `account/settings`、`account/update` API、后端最大长度与 validation errors；保存后更新现有 Pinia 用户字段并复用 Liquid Glass toast。当时其他设置页面仍在逐步迁移，当前已由 `DesktopSettingsRemainingReactHost.vue` 承载。
- 2026-12-14 新阶段：统一 React shell frame 覆盖 MAIN/FLAT/MESSENGER/STORIES/INFO 桌面路由，左导航在桌面固定、窄平板收缩、手机变底部栏；MAIN 的 React 右侧 rail 统一推荐、热门标签和广告。职位及账号设置 React host 已与同一 shell 对齐。已构建，未做实际尺寸/路由浏览器验收。
- 2026-12-14 新阶段：委托市场列表、详情和工作台代码已迁入 React，覆盖原 endpoint、过滤/预算转换、分页、发布需求、我的报价/需求、接单、托管 checkout、交付文件、验收、争议和评价；过滤控件用官方 GlassPopover/GlassSelect/GlassTabs，卡片保持普通白色材质。Vite 构建已通过；实际 API/付款流程未做浏览器验收。
- 2026-12-14 委托路由最终复核：工作台仍由 Vue Router auth guard 保护；筛选 popover 由官方 trigger 控制，预算错误保留弹层；列表搜索候选仅来自当前已加载结果；发布查询由 Vue Router replace 消费；交付上传上限与后端 8 个文件、12 个链接一致。职位申请桥接原 Vue ChatLauncher。最终 Vite build 转换 1482 个模块成功，静态检查无重复 load/mutate/withdraw 声明；Playwright/Selenium 未安装，未做浏览器验收。随后已提交、推送并部署测试站。
- 已完成结构、入口、核心 Vue 路由、认证 bootstrap、玻璃组件 API 与部分商城/职位/搜索/资料实现方式的勘察。
- 已确认重复推荐栏的来源之一：`ApplicationMainLayout.vue` 的 `DesktopContextRail` 和商城／职位／个人资料页面各自都包含 `FollowRecommendationList`。React shell 接管后必须保证右栏只保留一份。
- 已确认官方组件源代码已 vendor 化，且有 upstream commit 记录。
- 已在桌面 SPA 根组件中挂载 `DesktopReactHost.vue`，覆盖各布局路由的左侧 React 导航。React 侧栏读取现有 Pinia 用户、消息/通知计数，使用 Vue Router 导航，并复用登录引导、发帖器、通知弹层和登出流程。
- 新侧栏的底色为普通灰白材质，玻璃仅用于“更多”和发布控件；桌面与移动导航均保留现有主入口。React root 在 Vue 生命周期中创建、更新和卸载。
- React `DesktopContextRailReactHost.vue` 当前接管 MAIN 主布局右栏：复用 Pinia 推荐/广告 store 以及热门标签 API，广告覆盖市场、职位、个人主页、书签、合集与探索人物路径；推荐列表按 20 分钟、广告按 5 分钟刷新。旧 Vue `DesktopContextRail.vue` 不再由主布局引用。FLAT、MESSENGER、STORIES 和 INFO 页面使用各自的 React 内容框架，不额外渲染重复推荐栏。
- `ApplicationMainLayout.vue` 的 `search_index` 和 `marketplace_index` 分别通过搜索和商城 React host 承载；`ApplicationFlatLayout.vue` 中的 `notifications_index` 由独立 React host 承载。其他路由继续使用 Vue `RouterView`。
- `ApplicationMainLayout.vue` 现在还将桌面 MAIN 路由交给对应 React host；`ApplicationFlatLayout.vue`、`ApplicationMessengerLayout.vue`、`ApplicationStoriesLayout.vue` 和 `ApplicationInfoLayout.vue` 保留 Vue 布局出口以及全局弹窗容器。
- `ApplicationMainLayout.vue` 将 commissions index/dashboard/detail 三个路由交给 `DesktopCommissionsReactHost.vue`；列表搜索限定在已加载结果内，服务端继续负责分页/筛选。发布 intent query 用 Vue Router replace 消费，dashboard 认证仍由原 route guard 负责。交易操作仍调用既有 endpoints 与支付 intent，checkout 只跳转服务器返回 URL。
- `ApplicationFlatLayout.vue` 通过 Vue Router 承载 React 通知、账号设置和其余设置 host，设置页业务不再回到旧桌面 Vue view。
- 搜索页使用官方 `GlassSearch`、`GlassTabs`、`GlassSelect`、`Checkbox`，通过现有 API client 和 Axios 搜索建议；输入、URL 查询参数、分页、最近搜索及加载/错误/空状态均已在代码中实现。
- 首次生产构建发现 React host 将不存在的 `createElement` 从 `vue` 导入；已修正为从 `react` 导入。修复后 `npm run build:vite:app` 成功，Vite 转换 1461 个模块并完成构建。仍有一条配置提示：esbuild 与 oxc 选项并存时 `esbuild.top-level-await` 被忽略。该构建不等于浏览器交互验收。
- 通知 bridge 已在桌面根组件常驻，负责当前认证用户私有频道订阅、未读数更新、通知刷新事件及声音播放。不要在 React 通知页面重复订阅；事件 handler 在切换账号和卸载时定点解绑。
- 通知页路由 `/notifications` 名为 `notifications_index`，`meta.layout` 为 `FLAT` 且需要认证。原 `NotificationsSurface` standalone 关闭按钮会返回首页，通知项跳转会标记已读并跳目标路由。
- 通知中心行为已核对：四类标签；“提及”使用 `mentions` endpoint，其余分类从 `all` 数据按类型过滤；按 today/yesterday/this_week/this_month/earlier 分桶；支持全部/单项/分组标记已读、删除、marketing posts/detail 跳转、可查看通知跳转、关注请求 accept/decline 和 `notificationsSound` 本地开关。
- React 通知页已编码并构建，但仍需核验旧通知类型的跳转、关注请求失败反馈、删除延时、关闭按钮可见性、弹出菜单和窄屏交互。关注请求沿用 `colibriFollow().user(id).accept()/decline()`；删除通知的旧行为是在约 2.5 秒后触发，仍需对照验收。
- 商城 `/marketplace` 采用普通材质商品卡、按内容栏宽度自适应的网格、独立横向滚动的分类条、以及只有选项区滚动的筛选面板。搜索与价格使用上游 `GlassInput` 的全宽布局；较窄时搜索和筛选分行。应用重置筛选同步清空搜索框；不修改 API、Vue 路由或 vendor 源码。
- 桌面通知设置的 PushSubscription 控件已由 `NotificationsSettingsPages.tsx` 直接实现，桌面设置页不再通过 `createApp` 嵌套 Vue 组件。移动端及旧桌面 Vue 表单仍保留 `PushSubscriptionButton.vue`，不影响未迁移入口。
- `DesktopShell.tsx` 的桌面和移动“更多”菜单按视口只挂载一套，菜单打开状态通过 `onOpenChange` 同步到触发器，并保留稳定的三点标记。该改动已通过完整构建，真实设备上的菜单连续点击仍待验收。
- 桌面 Router 静态审计结果为 68/68 个命名叶子路由进入 React Host，非 React 路由组件 0 个。`NestedRouteHost.vue` 只负责嵌套路由出口。ChatLauncher、`useHomeFeed`、Pinia、Vue Router、i18n 和全局弹窗继续作为兼容桥或基础设施保留。

### 当前待验收事项

| 范围 | 已编码状态 | 构建和浏览器状态 | 尚未验证 |
| --- | --- | --- | --- |
| 桌面业务路由 | 全部指向 React host，Vue 仅保留 bootstrap、Pinia、认证、权限守卫、API 和兼容桥 | 路由构建通过，测试站首页匿名 Chromium smoke 通过 | 全路由真实登录态、真实 API 和业务动作 |
| 帖子时间线与编辑器 | React feed、媒体、互动、菜单、删除/举报/翻译、无限加载已接入 | 构建通过，组件夹具验证菜单开合和焦点恢复 | 登录态发帖、上传、评论、连续快速点击、WebGL 帧率 |
| 个人主页和内容页 | React profile、marketplace content、discovery、collections、publication 已接入 | 构建通过，菜单引用运行时错误已修复 | 真实数据字段、关注、编辑资料、收藏和详情动作 |
| 设置和工具页面 | React account、remaining settings、Messenger、Stories、Wallet、Creator、Events、Contests、Live、About Author、错误页和桌面 Push 订阅控制已接入；保存反馈工具已移入 React | 构建通过 | 登录态表单、Push 权限和真实订阅、实时通信、播放、支付和错误路径 |
| 移动端 SPA | 保留现有 Vue/mobile 入口 | 不属于本阶段 | 后续另行迁移 |
- 首页时间线已经由 React host 承载。帖子右上角更多使用官方 `GlassButtonGroup` + `GlassMenu`；关闭态只保留轻量触发按钮，点击后按需挂载一个 React island，菜单在关闭动画完成后立即卸载，避免每帖常驻 WebGL。共享的 `SolidTabs` 桥接官方 React `GlassTabs` + `GlassLens`；首页关注/推荐、推荐来源、通知、搜索、发现、标签、活动、委托、编辑器和消息选择均使用同一实现。原业务数据加载和 Vue Router 导航保持在现有桥接中。
- 移除了全局压平 `rounded-full` 的规则，避免官方移动镜片在初始态、滑动中、落定后切换成方形。统一浅色镜片背景和深色文字；Tailwind `dark:` 变体现在跟随 `data-theme`，不随访客操作系统的深色媒体查询切到暗色控件。
- 桌面和移动 SPA HTML、预加载、主 CSS 与 `BackendEmbeds` 均采用浅色材质；Liquid Glass 控件禁用入口暂不显示 SPA 深色主题选项。保留用户保存的主题偏好和 MPA 的主题行为；SPA 会在用户之后选择其他偏好时仍保持浅色，待暗色玻璃重新设计后开放。
- 在线 AI 文档已打开尝试，但浏览工具没有返回正文；本地技能文档含有组件约束。若需要 AI 文档的精确描述，可在继续时访问 `/docs/ai.md` 或 `/llms-full.txt`。
- 尚未查完 router 全部守卫以外的 meta 行为，也未查清职位、委托、资料、设置、首页等复杂页面 API 字段和 action endpoints。
- 尚未执行 `npx skills add ...` 的再次安装。现有锁文件表明已安装；之前命令曾卡在克隆。避免重复操作，除非技能内容实际缺失。

## 验证矩阵（2026-12-14）

| 范围 | 已编码 | 已构建 | 已浏览器验证 | 尚未验证 |
| --- | --- | --- | --- | --- |
| 桌面 shell | Vue/React 桥、根级统一左栏、MAIN 共享 React 右栏；推荐/广告/tags 复用既有 store/API；桌面/移动更多菜单按视口单挂载 | 是，完整 `npm run build` | 测试站首页匿名 Chromium smoke 通过，组件夹具验证菜单开合和焦点恢复；Router 静态审计 68/68 叶子路由进入 React | 真实登录/登出、真实尺寸下侧栏布局、推荐/广告刷新、连续点击、发帖与发布权限 |
| 搜索 | `search_index` React | 是 | 本轮未做独立验收 | 建议展开/收起、URL 同步、筛选和分页 |
| 通知 | `notifications_index` React + 全局通知 bridge；桌面设置 Push 订阅控制已 React 化 | 是 | 首页匿名 smoke 通过，通知设置真实权限和 API 动作未验收 | 登录态广播、未读数、通知动作、Push 权限/订阅、返回按钮和窄屏 |
| 商城列表、详情和收藏 | React host，样式和响应式已补齐，内容卡为普通材质 | 是，完整 `npm run build` | 列表已用本地 Chromium + 模拟 API 验证，组件夹具已验证玻璃控件 | 真实登录态、Laravel 数据、详情/收藏动作和实际设备 |
| 全站分段控件与首页 feed | React host；官方 GlassTabs + GlassLens；帖子菜单使用官方 Button Group + Menu；SPA 浅色材质 | 是，完整 `npm run build` | Chromium 组件夹具验证点击、键盘、拖动、减少动态效果、菜单开合和焦点恢复；测试站首页匿名 smoke 通过 | 真实登录态、实际 WebGL 硬件帧率和首页完整业务动作 |
| 职位 | `jobs_index`、`saved_jobs`、`jobs_show` 已由 React 承载；申请聊天通过 Vue ChatLauncher event bridge 保留 | 是，完整 `npm run build` | 否：仅构建验证 | 真实职位 API、收藏/申请行为、浏览器连续交互 |
| 账号设置 | `settings_account` React 表单，原始 API、服务器校验、Pinia 更新及设置导航 | 是，完整 `npm run build` | 否：仅构建验证 | 真实字段校验、保存、语言/窄屏与其它设置页路由 |
| 委托 | 列表、详情、工作台由 React 承载；发布/报价/支付/交付/验收/争议/评价复用现有后端流程 | 是，完整 `npm run build` | 否：仅构建验证 | 实际登录态、付款跳转、文件上传与状态机浏览器验收 |
| 个人主页及其他路由 | 页面主体已由对应 React host 承载；全局 React shell、统一侧栏和帖子菜单已接入 | 是，最终构建需在本次文档更新后重跑 | 测试站首页匿名 smoke 通过，完整登录态和全路由动作未完成 | 真实 API、业务动作、真实设备 WebGL |
| 桌面发帖器媒体与合集控件 | 媒体空态改为直接媒体工具图标；合集选择器使用不透底的普通控件与轻量开合过渡；原上传、创建、选择与记忆行为保留 | 是 | 本轮未做真实浏览器验收 | 真实上传/录音/GIF/合集 API 和触屏操作待验收 |

商城浏览器验证使用临时夹具挂载实际 `DesktopMarketplaceReactHost.vue`，加载桌面样式和中英文资源；请求由 Playwright 以模拟数据完成，不读写业务数据库。无 WebGL 路径验证了 1440×900、1024×600、390×844、320×568 的布局，含浅色/深色、窄屏无整页横向溢出、价格输入不超宽、商品卡无玻璃实例和筛选应用按钮可见。交互覆盖搜索/清除、分类键盘导航、筛选应用/取消/重置、游标分页、初次加载 skeleton、首屏错误重试、加载更多失败后保留已有商品并手动重试、空态和商品/收藏的 Vue Router 路由交接；路由目标在夹具内使用占位页。已检查减少动态效果。软件 WebGL2 路径已完成控件启用、筛选 popover 开合和无 JS 错误的冒烟验证，但低核软件渲染帧率不代表真实设备的完整动画体验；真实登录态、Laravel 数据和实际设备仍待复测。

本轮在本地组件夹具使用 Chromium 对 `SolidTabs.vue` 和实际帖子 `ActionMenu.vue` 验证 960px、390px、320px：初始、点击、键盘方向键、指针拖动下 selection 和胶囊镜片保持一致；320px 页面无横向溢出。操作系统深色媒体偏好下仍显示白色镜片和深色文字。`prefers-reduced-motion` 下切换立即完成。关闭帖子菜单后焦点返回原按钮；菜单在关闭动画完成后才卸载。不同浏览器运行中观察到约 0.85–1.33 秒的收回时长，其中较慢结果来自 SwiftShader 软件渲染。无 WebGL 路径检查了 13 个菜单项和滚动面板可见。Chromium SwiftShader 软件渲染下页面脚本无异常，但玻璃动画帧率低且菜单内容渐显偏慢，不能作为真实 GPU 性能验收；真实登录数据和实际 WebGL 设备仍待测试站验收。

### 测试服务器部署记录（2026-12-14）

- 服务器应用目录：`/www/wwwroot/mariawk.cn`；分支：`night/delivery`。
- 代码已从 `08d493e` fast-forward 到本轮代码提交 `05e1846`；未执行 reset、迁移或覆盖服务器本地 `.user.ini`。
- 使用服务器已有依赖完成 `npm run build`；Vite 应用、五套暗色主题 CSS 和 `build:dark:verify` 均成功。
- 服务器默认 `php` CLI 是 PHP 7.4；按应用 FPM 版本改用 `/www/server/php/83/bin/php` 完成 `view:clear`、`view:cache`，并 reload PHP 8.3 FPM。
- HTTPS smoke：`/`、`/marketplace`、`/search`、`/notifications` 跟随 HTTPS 重定向后均返回 200；`/build/manifest.json` 返回 200。
- 部署结束磁盘约 `669M / 30G` 可用（98% 使用率）。本轮没有删除数据库备份、日志或未知临时目录；后续部署必须继续监控空间。

### React 壳层与业务页面阶段部署记录（2026-12-14）

- 提交 `79a5f5b` 已推送到 `origin/night/delivery`；测试站 `/www/wwwroot/mariawk.cn` 已通过 `git pull --ff-only` 从 `38a24de` fast-forward 到 `79a5f5b`。
- 本地 `npm run build` 成功：Vite 转换 1482 个模块，五套暗色 CSS 产物校验通过；因测试机只有约 1.3G 可用空间，未在服务器重新构建。
- 仅同步本地 manifest 引用的 504 个构建文件（解包约 10.01 MiB，上传包约 5.2 MiB），manifest SHA-256 为 `66943c4a90dc682fec20956ee01ad074014a1a78da5916fbaf94cd14cdc88e75`；资源引用检查 503 项、缺失 0 项。
- 部署前已保存旧 manifest 至 `/root/mariawk-night/backup/codex-react-79a5f5b-20261214-183820/manifest.json`，并记录 `.user.ini` 校验值；未删除旧构建、日志、数据库备份或未知文件，未执行数据库迁移和正式环境操作。
- HTTPS smoke：`/`、`/marketplace`、`/search`、`/notifications`、`/build/manifest.json` 返回 200；带现有 `X-App-Key` 请求头的 `/api/translations/app?locale=zh` 和 `/api/guest/v1/bootstrap` 返回 200。无请求头时这两个 API 由测试站现有准入配置返回 Nginx 404，不影响客户端（生产 bundle 会携带 `X-App-Key`）。
- 部署后磁盘约 `1.3G / 30G` 可用（96% 使用率）；本地和服务器本次临时压缩/解包文件已清理。实际登录态、真实设备 WebGL 帧率及完整浏览器交互仍待验收。

### 浅色时间线与全站 Tabs 部署记录（2026-12-14）

- 提交 `173717e` 已推送至 `origin/night/delivery`；测试站由 `4512104` fast-forward 到 `173717e`。
- 部署前/后磁盘均约 `1.5G / 30G` 可用（96% 使用率）；本轮未清理服务器目录、备份或日志，并保留未跟踪 `.user.ini`。
- 测试站 `npm run build` 成功：Vite 应用构建及五套暗色 CSS 产物校验均通过。使用 PHP 8.3 执行 `view:clear`、`view:cache` 并重载 PHP-FPM。
- HTTPS smoke：`/`、`/marketplace`、`/search`、`/notifications`、`/build/manifest.json` 均返回 200。未执行数据库迁移；未触碰正式环境。实际登录态验收和硬件 WebGL 帧率仍待用户验收。

### 侧栏与发帖器修复部署记录（2026-12-14）

- 代码提交 `63f250f` 已推送至 `origin/night/delivery`，测试站已从 `173717e` fast-forward 到 `63f250f`。
- 本地 `npm run build` 成功：Vite 转换 1472 个模块，五套暗色 CSS 产物校验通过。考虑测试机磁盘仅约 1.5G 可用，本次在本地构建并同步产物，没有在服务器重新构建。
- 部署前代码快照：`/root/mariawk-night/backup/codex-63f250f-20261214-124908/code.tgz`；旧构建目录保留在同目录的 `public-build-old/`，可用于回退静态资源。
- Blade `view:clear` / `view:cache` 成功，PHP 8.3 FPM 重载成功。HTTPS smoke：`/`、`/marketplace`、`/search`、`/notifications`、`/build/manifest.json` 均返回 200；构建 manifest SHA-256 与本地一致，3414 个文件。
- 测试站最终磁盘约 1.4G 可用（96% 已用）；没有清理旧日志或其他备份。服务器 `.user.ini` 的 SHA-256 前后未变；未执行数据库迁移；正式环境未操作。
- 本地浏览器交互验收仍未完成（无 Playwright 环境），实际登录态、玻璃动画帧率、媒体上传和合集动作待用户在测试站验收。

### 生产构建跨环境 URL 修复部署记录（2026-12-14）

- 提交 `f3f4608` 已推送至 `origin/night/delivery` 并部署到测试站。生产 bundle 的 API base 改为运行时当前页面 origin；Reverb 的 enabled/key 使用 Laravel 页面注入配置，host/port/scheme 从当前页面 origin 推导。Vite `.env` 地址仍只用于开发模式。
- 修复前本地构建把 `http://172.17.0.1:8000` 与 `wss://172.17.0.1:13000` 编入生产 JS；修复后本次上传包只含 manifest 引用资源和五套暗色 CSS，共 505 个文件、约 10.1 MiB，扫描确认无容器网段地址。旧资源目录和代码快照保留在 `/root/mariawk-night/backup/codex-origin-fix-20261214-132001/`。
- `npm run build` 成功：Vite 转换 1472 个模块，五套暗色 CSS 校验通过。HTTPS API `translations/app` 和 `guest/v1/bootstrap` 返回 200；Nginx/Reverb HTTPS WebSocket 握手返回 101；Laravel 注入的广播开关和 key 与运行时配置匹配。
- HTTPS smoke：`/`、`/marketplace`、`/search`、`/notifications`、`/build/manifest.json` 均返回 200。部署后磁盘约 1.4G 可用（96% 使用率）；未改 `.env`、未执行数据库迁移或清理旧备份；正式环境未操作。
- 尚未使用真实浏览器完整跑完 Vue/Pinia bootstrap（本地无 Playwright）；用户刷新测试站后可验证原主页不再进入 bootstrap error。若仍复现，需收集刷新后的新控制台记录。

### 当前测试服务器状态（2026-12-15，上一轮部署后）

- 测试服务器 `/www/wwwroot/mariawk.cn` 的 `night/delivery` 已运行 `4e172d1`，与本地和 `origin/night/delivery` 同步。
- 本轮资源来自本地构建结果，没有在测试服务器执行 `npm build`、`npm install` 或 `npm ci`。上传包约 5.3 MB，包含 manifest 引用的 375 个资源和五套主题 CSS，manifest 原子替换后引用的 375 个实际资源全部存在。
- 本次测试站 manifest SHA-256 为 `bb92cdda9ade99e5ddadcfbaf3b2a2bdbb5fa745b06184889a99f234c58d0f74`，与本地最终构建一致。服务器 `.user.ini` SHA-256 为 `e7380f4f32fa9c1992a8a7065c8ebc662a47ea42a6e030f5f0b8b866350b5c29`，部署前后保持不变。
- `/`、`/marketplace`、`/search`、`/notifications` 和 `/build/manifest.json` 的 HTTPS smoke 返回 200。Chromium 匿名冒烟中首页和搜索页正常渲染，没有 bootstrap error 或页面级 JavaScript error；商城和通知页按权限显示登录引导。首页唯一控制台错误是匿名受保护 API 的预期 401，路由切换产生的后台请求取消没有 5xx。
- 测试服务器约剩 913 MB 可用空间，使用率约 98%。后续部署继续本地构建、只同步 manifest 引用资源，不在服务器编译，不删除旧备份、日志或未知文件。正式环境未操作。
- 本轮没有创建服务器备份目录，上一份部署备份仍为 `/root/mariawk-night/backup/codex-react-82459f4-20261215/`。

### 本轮 React 设置收口和最新部署核验状态（2026-12-15）

- 本地工作树新增 `settings-feedback.ts`，并将 React 设置工具引用从 Vue 模块切换到该文件；未修改 vendor、路由或测试服务器。
- 本地 `npm run build` 成功，Vite 转换 1324 个模块；五套暗色 CSS 校验通过；前端测试 15/15 通过；Router `node --check` 和 `git diff --check` 通过。
- Router 静态审计覆盖 72 个命名路由记录、68 个命名叶子路由：React Host 68/68，非 React 路由组件 0 个。该审计不替代真实登录态和浏览器业务验收。
- 代码已提交为 `6b0b741`，`origin/night/delivery` 与本地提交一致，测试服务器 `/www/wwwroot/mariawk.cn` 也运行该提交。
- 测试服务器没有执行 `npm install`、`npm ci` 或 `npm run build`。服务器仅保留并使用本地构建后同步的资源，manifest SHA-256 为 `691bebab9bf5c87db5c5b8a2f8ba3e7ead31ff22fc41d9c9086b25dfc2279818`，361 条 manifest、375 个资源引用缺失 0。
- 测试站匿名 Chromium 冒烟已覆盖 `/`、`/search`、`/marketplace` 和 `/notifications`。首页与搜索页正常显示，商城与通知按匿名权限跳转登录，没有 bootstrap error、页面级 JavaScript 异常或 5xx。首页的 Stories API 匿名 401 不阻塞页面，受保护路由切换期间的 `ERR_ABORTED` 属于页面卸载时取消的请求。
- 测试服务器最终检查约剩 862 MB、使用率约 98%，inode 使用率约 28%。后续继续禁止服务器编译和依赖安装，部署前后必须检查空间并保留 `.user.ini`、日志、数据库和未知备份。
- 本轮真实登录态、上传、发帖、通知动作、Messenger、支付、Push 权限、实际设备 WebGL 性能和移动端 SPA 仍待验收。

## 继续工作时的操作顺序

上一节“尚未迁移完成”表格记录的是 2026-12-14 的阶段快照。2026-12-15 的最新路由状态以“最新阶段状态”和进度记录为准。剩余工作集中在构建、浏览器、真实 API、真实登录态和测试站验收，不应再按旧表格把已切换的路由重新退回 Vue。

1. 先阅读本文件。
2. 检查 `git status --short`，保留所有已有未跟踪文件。
3. 商城列表样式后，下一页优先核对 `resources/js/spa/apps/desktop/views/jobs/` 和 `resources/js/spa/apps/desktop/store/jobs/jobs.store.js`。继续按迁移顺序阅读目标页面行为和响应字段：
   - `resources/js/spa/kernel/vue/components/commissions/`
   - `resources/js/spa/apps/desktop/views/settings/children/account/AccountSettings.vue`
   - `resources/js/spa/apps/desktop/components/timeline/feed/TimelinePublication.vue`
   - `resources/js/spa/kernel/vue/components/timeline/ActionMenu.vue`（用 `rg --files` 找实际路径）
   - `resources/js/spa/kernel/services/api-client/native/endpoint_namespaces/index.js`
4. 选择 React host 桥接点并先完成一个最小可工作的 shell，使 Vue 路由和权限仍可正常承载页面。
5. 每完成一个页面，更新本文件的清单和“进度记录”；标注已实现、已构建验证或仍未验证。
6. 最终交付前执行本地完整构建、前端测试、差异检查和 vendor 完整性检查，再推送 `night/delivery` 并部署测试站。

## 进度记录

| 日期 | 进度 |
| --- | --- |
| 2026-12-13 | 编写迁移工作簿并完成仓库初步勘察。 |
| 2026-12-14 | React shell、Vue/React 生命周期桥、重复推荐栏修复及搜索页进入工作区并通过构建；随后接入 FLAT 布局下的通知页和全局通知 bridge。 |
| 2026-12-14 | 补齐商城列表样式及窄屏滚动边界，修复按钮圆角、筛选重置后的搜索同步和加载更多失败重试。生产构建及本地 Chromium 模拟接口交互结果见上。 |
| 2026-12-14 | 提交并推送 `05e1846` 到 `night/delivery`，部署测试服务器并完成 Vite/暗色主题构建、PHP 8.3 view cache、FPM reload 和 HTTPS smoke；磁盘剩余约 669M，生产未操作。 |
| 2026-12-14 | 首页时间线视觉与交互修补：修复更多按钮图标不可见，菜单改用官方默认 Liquid Glass 动画节奏，补齐圆角分段控件和帖子头部层级；本地构建通过，真实浏览器验收待部署后完成。 |
| 2026-12-14 | 根据官方 Tabs/Button Group 文档重做共享 Vue tabs 和帖子更多控件：使用 `GlassTabs` 的移动镜片与 `GlassButtonGroup` 菜单展开/收回；去除全局圆角压平规则，并将桌面/移动 SPA 暂时切换为浅色材质。 |
| 2026-12-14 | 统一 SPA 各 Vue fallback 与 React 页内分段控件；修正系统暗色媒体影响 Liquid Glass 的文字/镜片色；Chromium 覆盖 960/390/320px、点击/键盘/拖动、减少动态效果、13 项菜单及关闭焦点恢复。完整构建、暗色主题产物校验和 Blade view cache 均通过；本地没有实际 GPU 性能依据。 |
| 2026-12-14 | 提交并推送 `173717e`，测试站 fast-forward 部署并完成完整构建、Blade view cache、PHP 8.3 FPM reload 和 HTTPS smoke；磁盘保持 1.5G 可用，正式环境未操作。 |
| 2026-12-14 | 修正 React 侧栏在各主布局页面的宽度/边距，侧栏更多改为由官方按钮组玻璃锚定的 GlassMenu；修复个人页更多菜单被旧全局实底规则压成空白；发帖器恢复媒体工具图标行，合集列表改为不透底且带轻量动画的普通选择控件。Vite 构建通过；本轮没有 Playwright 浏览器环境，真实交互待测试站验收。 |
| 2026-12-14 | 接入根级 React 桌面导航、MAIN React 右栏、职位/委托/账号设置页面及 ActionMenu 修复；明确列出仍由 Vue fallback 承载的桌面和移动页面。完整本地构建与差异空白检查通过；提交 `79a5f5b` 已推送并部署测试站，尚未做真实浏览器验收。 |
| 2026-12-15 | 将桌面 Router 的业务 component 全部切换到 React host，补齐首页、内容页、Messenger、Stories、Wallet、Settings remaining、Utility 和错误页入口。新增 React MAIN 顶栏，修复 Stories 播放器状态与钱包请求竞态。`npm run build:vite:app` 通过，前端测试 15 项通过。真实登录态和本阶段全路由浏览器验收仍待完成。 |
| 2026-12-15 | 修复个人页帖子菜单 ref 和共享帖子菜单组件引用，提交 `ce2dd9f`、`a844127` 已推送并部署测试站。首页匿名 Chromium smoke 通过，没有 bootstrap error、JavaScript page error 或失败请求。测试站约剩 950 MB 可用，后续部署继续采用本地构建后同步 manifest 资源的方式。 |
| 2026-12-15 | 修复共享帖子菜单的 props 类型不匹配和运行时崩溃风险，关闭动画完成后立即卸载玻璃菜单，避免快速点击时短时间积累多个实例。完整 `npm run build`、15 项前端测试、`git diff --check` 和 manifest 376 项资源完整性检查通过。 |
| 2026-12-15 | 提交 `82459f4` 已推送并部署测试站。服务器未执行 npm 构建，仅同步本地 manifest 引用资源和五套主题 CSS；manifest 376 个资源缺失 0 个，HTTPS smoke 和首页 Chromium 匿名 smoke 通过，服务器约剩 948 MB 可用。 |
| 2026-12-15 | 继续收口桌面 React 迁移：通知设置中的 PushSubscription 控件改为 React，侧栏按视口只挂载一套“更多”菜单并保持触发标记稳定。代码提交 `57584f7`、工作簿提交 `4e172d1` 已推送并部署测试站。完整 `npm run build`、15 项前端测试、`git diff --check`、manifest 375 项资源检查和 HTTPS/Chromium 匿名 smoke 通过；真实登录态和 Push 权限动作仍待验收。 |
| 2026-12-15 | 继续收口桌面 React 迁移：React 设置页保存反馈工具已脱离 Vue 模块；静态审计确认 68/68 命名叶子路由进入 React Host，ChatLauncher、Pinia/useHomeFeed、Vue Router/i18n 和全局弹窗保留为明确兼容桥或基础设施。完整 `npm run build`、15 项前端测试、Router 语法检查和 `git diff --check` 通过；尚未提交、推送或部署。 |
| 2026-12-15 | 完成设置反馈收口后的最终核验。`npm run build` 成功，前端测试 15/15 通过，功能代码提交 `6b0b741` 与最终工作簿提交 `111a07d` 已推送，测试服务器已同步 `111a07d`。服务器未编译，仅使用本地构建资源，manifest 361 条、资源引用 375 项、缺失 0，最终磁盘余量约 862 MB。Chromium 匿名冒烟覆盖首页、搜索、商城和通知，未发现 bootstrap error、页面级 JavaScript 异常或 5xx；真实登录态和完整业务动作仍待用户验收。 |
| 2026-12-17 | 统一桌面主布局和搜索页的侧栏、留白与浅色材质，将全局搜索宽度限制为 352px。首页启动和数据加载共用时间线骨架。发帖器打开即显示编辑区，底部固定显示保存草稿和当前发布方式，合规区只显示敏感内容与 AI 生成两项。 |
| 2026-12-17 | 本地完整构建和 18 项前端测试通过。构建清单 361 条，374 个资源引用均可读取。Chromium 用模拟接口验证 1366px、900px 和 320px 桌面视口，覆盖首页骨架、搜索筛选和联想、发帖控件、草稿恢复以及发布失败后的滑动重试。发布前补测云草稿的延迟读取，保留快速保存或关窗时的已编辑字段和云端未改字段。 |
