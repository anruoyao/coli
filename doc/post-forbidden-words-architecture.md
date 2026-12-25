# 发帖违禁词拦截：架构与产品方案

> 状态：已实现；本文包含已落地行为、验证结果与尚未覆盖的上线验收项。
> 日期：2026-12-24
> 目标：在用户帖子进入对外可见状态前同步检测文本；命中 `banned` 规则时拒绝发布，并保证检测热路径不会随词库规模线性变慢。

## 1. 结论摘要

建议把这项能力设计为**发布门禁**，而不是发布后的惩罚任务：

1. 在帖子写入/状态切换为可见之前检查作者提交的文本；命中后返回标准化 HTTP 422，数据库事务回滚，不创建可见帖子、不增加发布数、不发事件。
2. 用一个无副作用的 `ForbiddenWordMatcher` 替代“每篇帖子逐词 `str_contains`”的热路径；优先采用 Aho–Corasick 多模式匹配，扫描成本约为 `O(文本字节数 + 命中数)`，而非 `O(规则数 × 文本长度)`。
3. 以现有 `censors` 作为规则来源，增加规则作用域和管理能力；规则变更审计，并按版本重新编译/发布索引。发布请求只读共享缓存，不在热路径逐条查数据库或逐条查词。
4. 普通发布、编辑已发布/已排期帖子、排期发布、立即发布排期帖，以及视频/音频处理完成后变为可见，都必须经过同一门禁；不能只挂在 `PostCreatedEvent` 上。
5. **默认不因一次命中封禁账号/IP/邮箱**。内容命中就拒绝本次发布并引导作者修改；账号处罚应由独立、明确的重复滥用策略决定，不能由词库匹配器暗中触发。

## 2. 当前项目基线与缺口

| 现状 | 代码证据 | 对新功能的影响 |
|---|---|---|
| 用户编辑器创建与更新入口为 `POST /api/post/editor/create`、`PATCH /api/post/editor/{post}` | `routes/api/user/post_editor.php`；路由总组已挂认证、限流和 abuse guard | 应沿用现有 API 和 422 验证响应约定 |
| 创建流程在事务内保存帖子、关联 poll/collections、增加发布数；事件在事务完成后派发 | `PostController::createPost()` | 过滤必须在持久化和相关副作用之前，否则无法可靠撤销事件/计数 |
| 编辑流程先保存新内容，再调用旧 censor 服务 | `PostController::updatePost()` | 目前属于“保存后处理”，不能阻止违规内容进入已发布帖子 |
| `PostCreatedEvent` listener 调用 censor；命中会添加用户 IP/邮箱黑名单并派发封禁事件 | `HandlePostCreation`、`CensorService` | 当前行为既晚于写入又有过强副作用，不能复用为发布门禁 |
| `CensorService` 缓存所有 banned 词并逐词 `str_contains`，永久缓存没有可见的规则编辑失效路径 | `CensorService` | 每次匹配复杂度约为 `O(R×N)`；管理员更新后也可能继续使用旧词库 |
| 举报补充说明已有敏感词拒绝逻辑，使用同一 `censors` 表，匹配大小写不敏感，但仍逐词扫描 | `ReportContentSanitizer` | 可复用 422/词库语义，但需统一规则作用域并避免两套规则不一致 |
| `censors` 目前只有 `word`、`level`，level 为 banned/warning/replaced；未发现对应的后台 CRUD 页面 | `create_censors_table`、`Censor`、`CensorLevel` | 需设计规则管理 UI；第一版只将 `banned` 作为阻断规则，warning/replaced 不改变现有语义 |
| 排期由 `ScheduledPostPublisher` 和定时命令激活；Creator Studio 另有 `publishNow` | `ScheduledPostPublisher`、`PublishScheduledPosts`、`ContentToolsController` | 必须在真正激活时再校验，避免排期后新增的规则被绕过 |
| 视频/音频会先进入 `processing_video` 等状态，转换任务结束后再设为 active | `ConvertAndCompressPostVideo`、`ConvertAndCompressPostAudio` | 对规则在处理期间变化的情形，应在最后的可见状态转换再校验 |
| Poll 选项是用户输入的 `choice_text`，保存到 JSON `choices`；普通帖子正文为 `posts.content` | `ValidatesPollData`、`PostController`、`PostPoll` | 第一版至少检查正文和 poll 选项；外链预览等第三方文本不应算作者提交内容 |
| 商业广告会同步生成可见的 `Post` 影子帖，正文来自广告标题/文案 | `AdPostSyncService`、广告审核/发布入口 | 广告是否纳入本规则必须明确；若规则目标是“所有 feed 可见文字”，影子帖创建/更新也必须走门禁 |
| API 统一验证错误是 422 + `message`/`errors`；缓存默认值来自 `CACHE_STORE`，配置中有 Redis store | `SupportsApiResponses`、`config/cache.php`、`.env.example` | 继续用 422；热路径必须明确使用共享 Redis，不能落到 database cache 默认值 |

## 3. 产品规则与边界

### 3.1 第一版行为

- `level=banned` 且作用域包含 `posts` 的规则，命中即拒绝发布。
- 仅检测用户本次提交的文本：`posts.content` 和 poll 的每个 `choice_text`。以后若加入标题、替代文本等可见文本字段，必须纳入同一文本抽取器和测试矩阵。
- 不扫描被引用帖子的原文、外部网页生成的 link preview 标题/描述，也不做图片 OCR、视频字幕识别；这些内容不是作者本次直接输入，纳入会带来误伤和成本。
- 只在会产生公开可见结果的操作上强制阻断。用户编辑自己的草稿可继续保存；从草稿发布、创建排期、编辑 active/scheduled 内容、排期执行和立即发布时必须检查。
- 第一版建议范围限定为用户自主创建的普通帖子及 poll。商业广告影子帖是公开 feed 内容但走单独广告生命周期；若产品要求一套词库覆盖所有 feed 文案，则必须在广告审核通过/影子帖同步前检测广告标题和文案，不能只加在普通 `PostController`。
- 发布失败不向用户返回命中的词或规则列表，避免词库被探测；只返回通用且本地化的修改提示。内部指标只记录规则 ID/版本和耗时，不记录正文或命中片段。
- 命中后不做自动替换、不做静默删词、不自动封号。warning/replaced 级别不阻断，后续可独立定义提示/替换体验。

### 3.2 需要评审确认的产品选择

1. **旧自动封禁行为**：建议下线“单次发帖命中词即加入 IP/邮箱黑名单”的自动处罚，并将命中处理统一成发布拒绝。若业务要保留处罚，必须另行明确重复次数、时间窗、人工复核和申诉规则；不要藏在 matcher 内。
2. **排期帖规则更新**：按真正发布时的当前规则复检；cron 命中将排期帖退回草稿、清空 `scheduled_at` 并通知作者；手动发布返回通用 422，当前排期内容保持不变。
3. **新规则生效边界**：管理端将状态先标为 pending，提交后构建并切换版本；block 模式在转换期间安全返回 503。已读到旧 ready 状态的并发请求按请求级生效边界完成。
4. **匹配语义**：采用 NFC + `mb_convert_case(..., MB_CASE_FOLD, 'UTF-8')` 后的字面子串匹配；不做 NFKC、拉丁词边界、同形异码、插入标点/空格、拼音/谐音处理。运行环境显式要求 `ext-intl`。

## 4. 推荐架构

```text
Admin MPA / Livewire
  └─ 规则 CRUD + 设置 + 权限校验
       └─ DB transaction(censors + audit + version)
            └─ 编译候选词库 → Redis versioned snapshot → 原子切 active version

Post API / Scheduler / Media completion
  └─ PostPublicationGuard（唯一发布门禁）
       ├─ 抽取本次作者提交的字段
       ├─ 取当前已发布 matcher snapshot
       ├─ ForbiddenWordMatcher（Aho–Corasick，纯函数、无处罚副作用）
       ├─ no match → 继续原事务/状态切换
       └─ match → 422 / scheduled→draft + 通知；不发布、不发事件
```

推荐边界：

- **`PostPublicationGuard`**：负责把“帖子/目标状态/待检查文本”转成发布决策；由各个发布入口调用，且不负责词库管理。
- **`ForbiddenWordMatcher`**：只接收规范化文本和已编译索引，返回 `matched`、规则 ID、索引版本；不读用户资料、不写数据库、不封禁账号。
- **`ForbiddenWordIndexStore`**：从 `censors` 加载 `level=banned` 且 scope 为 `posts` 或 `all` 的规则，构建/校验不可变快照，并维护共享版本与运行设置。
- **规则管理组件**：沿用现有 Admin MPA + Livewire 设置的结构；增加“敏感词规则”列表/新增/编辑/删除/启停与阻断模式开关。
- **发布入口**：API、排期发布器和媒体转换完成处理复用同一个 guard；不把它放在事件 listener 中，因为事件发生时帖子已经写入或可见。
- **旧 CensorService**：block 版本上线时移除 `HandlePostCreation` 和 `PostController::updatePost()` 中“命中后黑名单 IP/邮箱”的调用，避免新门禁和旧处罚并存；举报文本继续按其显式 scope 使用同一词库。

### 4.1 请求时序

```mermaid
sequenceDiagram
    actor U as 用户
    participant API as PostController / 发布入口
    participant G as PostPublicationGuard
    participant C as Redis 规则快照
    participant M as ForbiddenWordMatcher
    participant DB as 数据库事务
    participant E as PostCreatedEvent

    U->>API: 创建/编辑/排期发布内容
    API->>G: 检查正文 + 用户提交的 poll 选项
    G->>C: 读取当前规则版本/快照（warm hit）
    C-->>G: 规则索引
    G->>M: match(规范化文本, 索引)
    alt 命中 banned 词
        M-->>G: matched + rule IDs（不含给用户的词文本）
        G-->>API: Blocked
        API-->>U: HTTP 422，errors.content 通用提示
    else 未命中
        M-->>G: clear
        G-->>API: Allowed
        API->>DB: 保存内容/关系/状态/计数
        DB-->>API: commit
        API->>E: 仅对成功发布的帖子派发事件
        API-->>U: HTTP 200
    end
```

## 5. 高性能匹配与缓存

### 5.1 算法

采用 **Aho–Corasick 多模式匹配自动机**：

1. 规则变更时把所有生效词编译成 trie，并构造 failure links；构建成本约为规则总长度。
2. 发布时对文本只做一次扫描；扫描成本约为 `O(N + Z)`（`N` 为文本字节数、`Z` 为命中数）。当前最大正文长度由 `config/post.php` 限制在 8200 个字符，适合放在同步请求中；当前实现返回匹配 rule IDs（不返回词或片段），供异步审计使用。
3. 当前实现会收集匹配到的唯一规则 ID，不做命中后的 early exit；如果真实词库/命中负载使延迟超标，可增加仅判断命中的快速路径。
4. 不推荐把几千/几万规则拼成一个超长正则；编译耗时、正则复杂度和回溯上限会使延迟不可预测。也不推荐在每个请求中执行 `foreach ($words) str_contains(...)`。

### 5.2 文本规范化

- 规则与正文使用完全相同的确定性流程：UTF-8 校验 → CRLF/CR 换行标准化 → NFC → `mb_convert_case(..., MB_CASE_FOLD, 'UTF-8')` → NFC。双侧 NFC 可拦截组合字符的规范等价绕过；不做 NFKC。normalization 版本写入 snapshot，避免不同节点对 Unicode 判定不一致。
- 字面词以 UTF-8 字节序列建 trie；只要输入和规则均为有效 UTF-8，这可以安全处理精确子串，不需要为每个字符分配一个 PHP 字符数组。
- 第一版不删除所有标点/空白、不做模糊拼写、不做通用同形字映射。比如忽略空格会把正常表达合并，误伤风险显著上升。
- 规则录入时 trim、限制长度、拒绝空串/控制字符并按相同规范化流程去重；匹配器容忍词库中既有重复项。
- HTML entity 是否解码应按项目正文渲染链路确认后再定；不能只在检测侧单独解码，否则检测语义可能与用户看到的文本不一致。

### 5.3 热路径缓存设计

- `censors` 是源数据；数据库只在预热/规则变更/冷缓存时读取，不在每个发帖请求中查询规则行。
- 使用 Laravel Cache 的明确 Redis store；当前 `config/cache.php` 在未配置时默认 `database`，因此不能假定热路径天然就是 Redis。Redis 不可用时不得默默放行。
- Redis 存 `moderation:forbidden:state`（状态、规则版本、enabled/mode，ready 时包含索引长度与 SHA-256）及向旧程序兼容的 `moderation:forbidden:snapshot:{version}`。规则或设置事务提交前置 pending；重建器在版本行锁与 Redis 锁内写完索引后才切 ready。设置回滚恢复原索引引用，只有新版本实际就绪才给被替代的兼容快照设定 30 天保留期。
- 新热路径只读一次共享状态，从 `storage/framework/cache/forbidden-word-matchers/{environment}` 加载紧凑二进制索引。自动机按 BFS 打包状态和边，保留旧匹配器的规则 ID、命中顺序和 Unicode 行为；文件按内容摘要命名，以同目录原子重命名发布，**不执行存储目录内的文件**。
- PHP-FPM 每次加载只读取有长度上限的文件，用标准 OpenSSL SHA-256 与 Redis 中的摘要比对后解析；常驻 worker 可以复用已经校验的内存对象，但仍按每次读取的版本与索引描述判断是否更新。Redis 连接和发布指针属于系统信任边界。文件确认退役后至少保留一小时，随后由后续重建清理。
- 旧 ready 版本在尚未生成新描述时仍可读取原 Redis 快照。一旦 ready 指针包含二进制索引描述，缺失、摘要错误或格式异常不会回退到兼容快照：block 返回可重试的 503，observe 记录异常并放行。普通请求不会因为 ready 索引受损而同步全量重建。
- Observe 模式按日期/入口/版本/规则 ID 聚合扫描数、命中数和耗时（每请求规则指标最多记录 25 个 ID），不记录正文或命中词；后台显示当前版本的当日扫描/命中/平均耗时及入口拆分。后续仍应监控 422/503、重建耗时和 p95/p99。

### 5.4 性能验收目标与本地基准

- Warm cache 下单次 matcher + cache version lookup 端到端增量延迟建议目标：`p95 ≤ 10 ms`。全量 64,014 条词库的 PHP-FPM 路径目前**未达到**该目标；不为追求延迟而减少规则或跳过完整性校验。
- 本地 PHP CLI（PHP 8.3.37、ext-intl）对 8,200-byte 无命中文本各扫描 500 次：100 规则构建 1.88 ms、matcher p95 2.561 ms；1,000 规则构建 9.49 ms、p95 5.340 ms；10,000 规则构建 128.05 ms、额外峰值内存约 6 MiB、p95 2.960 ms/p99 5.016 ms。该结果只测 matcher，不含 Redis/API/DB/生产硬件，也未覆盖命中场景。
- 64,014 条导入词形成 489,700 个状态，二进制文件为 7,454,390 字节（7.11 MiB）。对每条源词进行差分验证，命中 ID 列表和顺序均与旧匹配器一致。服务器私有 PHP-FPM 预检覆盖短文、命中样本、8,200 字符 ASCII/中文及尾部命中，每类 10 次；文件读取、完整性校验和扫描合计 p95 为约 103–151 ms，基准脚本峰值约 9–11 MiB（不含 Laravel/Redis）。全量重建使用独立 CLI，128 MiB 内存预算不足以覆盖框架开销。
- 生产切换前，同一条短文的旧版实际门禁（含 Redis）一次实测约 3,114 ms，PHP 峰值 165.5 MiB。小样本不是整站 API 压测，也不代表高峰并发下的 p95/p99。继续观察真实发布流量的 422、503 和尾延迟。
- Redis 断连、缓存失效和大量规则同时更新要做压测；冷启动应只有一个 worker 重建，其他请求等待/安全失败而不是全量并发扫数据库。
- 若 10,000 规则时 PHP 内存或 p95 超标，先优化紧凑索引/共享内存；再评估原生扩展或独立服务，不要未经测量直接引入新的基础设施依赖。

## 6. 规则库、后台与审计

### 6.1 数据模型建议

以现有 `censors` 为词库源，避免另外维护一份重复的 banned word list：

- 保留 `id`, `word`, `level`；新增 `scope`（`posts` / `reports` / `all`，已有数据迁移为 `all`，以保持现有举报检查语义）和 `is_active`（已有记录迁移为 true）。
- 为常用加载条件加 `(scope, level, is_active)` 索引；规则去重按应用层规范化结果处理，避免依赖不同数据库 collation 的大小写行为。
- 第一版子串匹配不要求额外 match-mode 列。若要支持 whole-word 或不同语言边界，再做独立字段和测试，不要将边界猜测写成全局隐式行为。
- 全局运行设置使用项目现有 typed settings 模式，例如 `enabled`、`mode=observe|block`；设置与每条词规则分开，便于灰度与回滚。
- 词表版本由独立 singleton 记录维护单调递增版本。规则 CRUD、AdminAudit、数据库版本递增和 Redis pending 标记在同一事务/锁序列中完成；编译和切换 ready 在事务提交后完成，缓存写失败则数据库修改回滚或状态保持 pending，避免旧快照继续放行。
- 共享状态包含 `status/version/enabled/mode/settings_pending`，ready 状态带索引描述；长驻 worker 每次门禁读取。规则写入锁序为 version row → Redis lock；设置恢复和重建按 settings rows → version row → Redis lock，避免反向等待，并且不发布尚未提交的设置。

### 6.2 管理界面

- Admin 配置下增加“违禁词管理”：分页、按词/级别/scope 搜索；新增、编辑、删除；展示当前规则总数、active version、索引健康状态及 Observe 当日聚合指标。
- 权限建议新增 `moderation.rules.view` 和 `moderation.rules.manage`，在路由及 Livewire action 两层校验；默认仅 root/admin 可管理，是否授予 moderator 另行明确。
- 所有修改调用 `AdminAudit`，记录操作人、规则 ID、动作、规则词文本及 scope/level/active 变更和 IP；后台审计限权展示，不把词表暴露到普通用户 API。
- 词库导入若需要，限制 CSV/文本行数与单词长度，先展示差异预览，再一次性校验重复和规则数，避免逐行触发大量重建。
- 新规则建议先在内部/小流量 observe 阶段检查命中量和误报，再开 block；block 是规则管理 UI 的显式状态，避免静默改变生产策略。

## 7. 发布入口覆盖矩阵

| 入口/状态转换 | 检查时机 | 命中处理 |
|---|---|---|
| `createPost` 立即发布文本/图片/GIF/音频/视频/poll | 内容 normalize 后，保存 draft/poll/quote/collection、增加计数之前 | 422；事务回滚；不派发 `PostCreatedEvent` |
| `createPost` 建立排期帖 | 写入排期状态前 | 422；不要保存新的违规排期 |
| `updatePost` 改 active/scheduled 内容 | 更新数据库前；草稿只保存时可不阻断 | 422；原内容和排期状态不变 |
| `ScheduledPostPublisher::publish()` 与 cron | 锁住排期行、读取最新内容后，改 active/processing 及计数前 | 若 cron 到期命中：事务内退回 draft、清空 scheduled_at、记决定/通知作者；不发事件、不加计数 |
| Creator Studio `publishNow` | 调用共享 scheduled publisher 时 | 422/领域错误；排期不变，允许作者修改后重试 |
| 视频/音频处理完成转 active | 最终可见状态更新之前 | 保持不可见；转回 draft/保留可恢复状态并通知；不能先变 active 再异步封禁 |
| 广告影子帖同步（`AdPostSyncService`） | 若产品决定覆盖广告，则在影子帖 create/update 或广告 approve/publish 前检查 title + content | 命中则拒绝广告发布/更新并给广告主可操作的错误；不生成/更新可见影子帖 |
| Admin/导入等其他非普通 API 生产者 | 每条把帖子变为可见的写入路径都要盘点 | 明确是否属于用户帖子规则 scope；不可因“不是编辑器 API”而遗漏 |

当前 `PostController::createPost()` 的多个副作用在一个事务内；guard 应在最早可获得规范化正文的位置执行，并早于 quote count、poll choices、collection sync、publication count 等写入。即使后续校验失败也依赖事务回滚兜底。`PostCreatedEvent` 必须只对成功发布的帖子派发。

## 8. API 与用户体验

- 命中用户请求：返回 HTTP 422，沿用 `SupportsApiResponses` 格式：`message` + `errors.content`（poll 可将字段标成 `poll_options`）；新增中文、英文、日文等已支持 locale 的专用文案。
- 建议文案：“内容包含平台禁止发布的信息，请修改后重试。”不返回规则词、命中片段、自动替换结果。
- 若规则索引不可用：返回 503 和可重试提示，不伪装成“内容违规”；客户端保留编辑器内容并允许重试。
- 命中事件不持久化失败帖子全文；可记录匿名化/内部 user ID、规则 ID、规则版本、入口、时间和结果，供误报分析与后台统计。若需要申诉/人工复核，单独定义保留周期和权限。
- 未来可在编辑器添加客户端提示，但客户端校验仅作体验优化；服务端门禁是最终权威，禁止以客户端校验代替服务端检测。

## 9. 安全、失败与一致性

- **Fail-closed**：block 模式不能因 Redis down、matcher exception、索引版本不明确而放行；API 返回 503，定时任务延迟本次发布并告警。
- **事务性**：规则 CRUD + 版本记录 + AdminAudit 在事务内，事务提交前写 Redis pending；DB 版本行锁同时保护 pending/rebuild，事务提交后再编译并切 ready。遇到缓存切换失败保持 pending，block 模式请求安全返回 503。
- **排期幂等**：按现有 `lockForUpdate()` 机制，单条排期在锁内只会发布或退回草稿一次；退草稿动作和决定记录在同一事务中，命令对单帖异常隔离，不能因一条违规帖停止整批扫描。
- **规则可追溯**：命中决策关联 `rule_version` 与 `rule_id`，但避免记录全文；规则删除不删除历史审计。
- **持久化范围**：普通 API 422 只进聚合指标，避免每次拒绝都写数据库；排期/媒体异步状态回退则写最小化 `post_moderation_decisions`（post_id、入口、decision、rule IDs、rule_version、created_at），不存原文，供 Creator Studio 提示和运营追查。
- **权限与隐私**：后台接口不向普通用户暴露词表；避免将用户正文写入日志、异常追踪和指标标签；管理员词库导出需独立授权/审计。
- **避免竞态绕过**：发布入口每次读取共享运行设置和状态版本，长驻 queue worker 不使用启动时的旧 config；设置变更在切换期间安全失败。已经读到旧 ready 状态的并发请求仍按请求级生效边界处理，不能声称 DB/Redis 可天然提供跨请求原子性。

## 10. 测试计划

### 单元测试

- 空词库、空文本、单词/多词/重叠词、中文/英文大小写、Unicode、最大长度和无效 UTF-8。
- 确认规则与正文走完全相同的 normalize；warning/replaced、非 posts scope 不命中帖子门禁。
- 用基准测试校验复杂度/内存，不依赖固定运行时间的脆弱断言。

### Feature / 集成测试

- 普通发布命中 422，未命中成功；失败不创建/修改帖子、不改变 quote/publication counters、不同步 poll/collections、不派发 `PostCreatedEvent`。
- active 帖子编辑为命中内容时 422，原内容保持可见；草稿保存策略按产品选择覆盖。
- poll 选项命中检测；正文不命中但 choice 命中也应拒绝。
- 新建排期、`publishNow` 和 cron 到期前复检；规则在排期后新增时，cron 不发布且退回草稿并通知。
- 视频/音频处理完成时若当前规则命中，不转为 active；正常内容仍按原流程完成。
- 若广告纳入范围，覆盖广告 title/content 的 shadow-post create/update、审批发布和 CLI backfill；若明确排除，则增加测试证明普通用户发布门禁不会意外拦截广告同步。
- Redis 版本切换后下一次请求命中新规则；旧版本快照不得永久粘在常驻 worker；缓存不可用时不发布。
- 后台权限、规则审计、并发更新/缓存重建，以及现有举报 comment 敏感词测试回归。

## 11. 分阶段上线

1. **定义规则**：盘点现有 `censors` 规则数量、重复/空词、误报案例；确认 scope 默认值、旧自动封禁去留、排期违规处理。
2. **后台与 matcher**：加 scope/索引/审计/权限、规则 CRUD、版本化 Redis snapshot、离线基准；先在测试/内部环境打开。
3. **Observe**：小流量只记录聚合命中与耗时，不阻止新请求（现有旧策略在切换前如何处理需评审确认）；确认命中率和误报后再启用 block。
4. **Block 灰度**：先内部账号，再小比例账号/实例，监控 422、503、p95/p99、缓存版本和排期回退；出现误报可关闭 block 或回滚前一词库版本。
5. **全量与复盘**：全量开启后观察一周；规则维护、误报反馈和发布门禁告警纳入日常运营。

## 12. 已落地决策与上线验收

- 首版范围为普通用户帖子与 poll；广告影子帖、引用内容、link preview 第三方文案和媒体 OCR 排除。
- 一次命中只拒绝该次发布，不自动封 IP/邮箱；已移除发帖创建和编辑路径对旧 `CensorService` 处罚的调用，但保留类文件。
- 全局设置默认 disabled、block；上线后由授权管理员盘点词库、观察误报并显式启用，部署不得隐式打开。
- 手动发布命中返回通用 422；cron 到期命中退回草稿、清空排期、写最小 moderation decision 并通知；索引不可用时 block 返回 503，observe 不阻断。
- Unicode 使用 NFC + case folding，Composer 显式要求 `ext-intl`。只升级存储格式时，以实际 PHP-FPM/队列用户运行 `php artisan moderation:rebuild-forbidden-index --refresh-ready`，直接由当前兼容快照生成二进制索引，不改规则版本、阻断模式或数据库词库。旧程序仍可读取同版本兼容快照；回滚代码不需要关闭拦截或回滚规则。
- 该命令可修复缺失或损坏的 ready 文件；如果同版本兼容快照不可用，或规范化版本发生变化，改用不带 `--refresh-ready` 的重建命令，从已提交规则生成新版本，重建期间 block 请求安全返回 503。PHP-FPM、排期与队列必须能读取同一路径；多节点部署前需要共享索引目录，或先在所有节点验证索引可读再切指针。
- 本地聚焦回归共 97 tests / 1,446 assertions 通过；覆盖 packed/legacy 差分、Unicode、摘要及格式校验、设置回滚、兼容切换、后台、帖子和 poll、排期及媒体、Creator 日历和举报回归。

## 附：主要代码锚点

```text
routes/api/user/post_editor.php:18-22
routes/api.php:111
app/Http/Controllers/Api/User/Timeline/PostController.php:59-125,128-190
app/Services/Censor/CensorService.php:29-59
app/Listeners/User/Timeline/HandlePostCreation.php:19-50
app/Services/Feedback/ReportContentSanitizer.php:42-74
database/migrations/2025_05_12_083605_create_censors_table.php:16-20
app/Enums/CensorLevel.php:5-10
app/Services/Post/ScheduledPostPublisher.php:13-49
app/Console/Commands/PublishScheduledPosts.php:17-49
app/Http/Controllers/Api/User/Creator/ContentToolsController.php:148-172
app/Traits/Http/Controllers/Api/User/Timeline/ValidatesPollData.php:11-29
config/post.php:6-10
config/cache.php:18,73-77
app/Traits/Http/Api/SupportsApiResponses.php:77-98
app/Services/Ad/AdPostSyncService.php:59-94
```
