# 支付网关

## 当前币种与实现边界

- 新支付意图及当前新增商业入口只接受 `CNY`。API 的 `amount` 是整数分；`1250` 表示 ¥12.50。Stripe 使用一次性 Hosted Checkout（`mode=payment`），不是订阅 Checkout；新旧 Checkout 都关闭 Stripe Adaptive Pricing，避免结账页将实际收款币种改成其他货币。
- CNY 迁移不是外币换算或 redenomination。迁移为新记录设置 CNY 默认值并补充 CNY 币种/礼物目录；只有零余额且没有已知账务或商业关联的旧钱包才可初始化为 CNY。仍有余额或历史/待处理账务关联的旧币种钱包、历史流水和旧目录价格不会被换算或改写。
- Stripe 是当前可用于此 CNY 接口的实际网关。PayPal 配置中的币种为 USD/EUR，因此不出现在只接受 CNY 的支付方法列表中。支付宝和微信支付驱动目前明确不可用；`.env` 中的凭证项只是未来接入占位，不代表已有签名、收款或 Checkout 实现。
- 旧钱包 Checkout、回调和后台配置继续保留。新支付意图 webhook 与旧 Stripe webhook 是不同业务入口，勿互换。

## Stripe 测试模式：一次性托管 Checkout

仅在隔离的本地/测试环境接入 Stripe test mode。不要把测试密钥或测试 webhook secret 用于生产。此文档说明代码契约，不表示当前改动已部署或已在线验证。

1. 在本地 `.env` 配置 Stripe 测试密钥并启用 Stripe。`STRIPE_CNY_MINIMUM_MINOR` 默认是 500（¥5）；支付意图低于网关最低金额会被拒绝，低于门槛的商品/方案不会提供可用 Stripe 购买入口。调整前先核对商户结算约束。

   ```dotenv
   PAYMENT_DEFAULT_GATEWAY=stripe
   STRIPE_PAYMENTS_ENABLED=true
   STRIPE_SECRET_KEY=sk_test_REPLACE_WITH_TEST_SECRET
   STRIPE_WEBHOOK_SECRET=whsec_REPLACE_WITH_TEST_ENDPOINT_SECRET
   STRIPE_CNY_MINIMUM_MINOR=500
   ```

   从 Stripe 测试模式创建或转发 webhook endpoint，使用返回的 `whsec_...` 作为 `STRIPE_WEBHOOK_SECRET`。后台「支付管理 → 网关状态」保存的网关覆盖设置优先于默认配置；测试时确认它没有覆盖为其他网关。

2. 将 Stripe 测试 webhook 指向 `https://<测试域名>/webhooks/payments/stripe`。本机可由 Stripe CLI 转发到 `http://localhost:8000/webhooks/payments/stripe`，并使用 CLI 输出的 endpoint signing secret。至少订阅当前驱动处理的事件：

   - `checkout.session.completed`
   - `checkout.session.async_payment_succeeded`
   - `checkout.session.async_payment_failed`
   - `checkout.session.expired`

   新流程验签并处理 Checkout Session 事件。不要把此 endpoint 改为旧的 `/payment/stripe/webhook`，也不要把旧钱包 Checkout 事件路由到新端点。

3. 用登录用户的 Sanctum token 创建支付意图；`amount` 以人民币分计，`gateway` 可省略以使用当前默认网关：

   ```sh
   export PAYMENTS_URL=http://localhost:8000
   export PAYMENTS_TOKEN=your-local-sanctum-token

   curl --fail-with-body "$PAYMENTS_URL/api/v1/payments/intents" \
     -H "Authorization: Bearer $PAYMENTS_TOKEN" \
     -H 'Accept: application/json' -H 'Content-Type: application/json' \
     --data '{"gateway":"stripe","amount":1250,"currency":"CNY","description":"Test payment"}'
   ```

   如果应用启用了客户端 app-key 校验，还要提供 `X-App-Key`。必须有 CNY 钱包且金额符合钱包充值限额。

4. 成功响应的 `data.checkout_url` 是 Stripe 托管页面 URL；客户端应将用户导航到该 HTTPS 地址。Stripe 返回到经认证的 `/support/checkout?intent=<uuid>`，页面/客户端再查询意图状态。浏览器返回页不是付款凭证：钱包入账及订单结算以已验签 webhook 为准。Stripe Hosted Checkout 不使用 `client_secret`。

| 方法 | 路径 | 用途 |
| --- | --- | --- |
| GET | `/api/v1/payments/methods` | 返回当前 CNY 钱包实际可用且已配置的网关 |
| POST | `/api/v1/payments/intents` | 创建 CNY 一次性付款意图，提交整数分 `amount`、`currency: "CNY"`，可选 `gateway`、`description` |
| GET | `/api/v1/payments/intents/{uuid}` | 查询当前用户自己的意图 |
| POST | `/api/v1/payments/intents/{uuid}/cancel` | 取消待处理意图；Stripe Checkout 会先尝试在提供方过期 |
| POST | `/webhooks/payments/{gateway}` | 新网关的验签 webhook；Stripe 使用 `/webhooks/payments/stripe` |

意图响应包括 `uuid`、`gateway`、`amount`、`currency`、`status`、`reference`、`description`、`checkout_url`、`client_secret`、`paid_at`、`expires_at` 和 `created_at`。成功页只显示状态，不应仅根据浏览器跳转把支付记为成功。

### 旧钱包回调（保持分离）

`POST /payment/stripe/webhook` 由旧 `StripeWebhookController` 和旧钱包支付记录处理。新 `payment_intents` API 使用 `/webhooks/payments/stripe` 与 `PaymentWebhookController`。旧路由保留独立兼容/账务路径，不要删除、合并或让新意图复用它。旧 PayPal、YooKassa 和 Robokassa 回调也各保留原路径。

## 隔离环境 sandbox

模拟网关只允许 Laravel `local` 和 `testing` 环境。在隔离环境设置 `PAYMENT_DEFAULT_GATEWAY=sandbox`、`PAYMENT_SANDBOX_ENABLED=true` 和专用 `PAYMENT_SANDBOX_WEBHOOK_SECRET`；生产环境即使开关为真，驱动仍不可用。专用密钥为空时，本地/测试环境使用 `hash_hmac('sha256', 'payments.sandbox.webhook', config('app.key'))` 派生密钥。

```dotenv
APP_ENV=local
PAYMENT_DEFAULT_GATEWAY=sandbox
PAYMENT_SANDBOX_ENABLED=true
PAYMENT_SANDBOX_OUTCOME=succeeded
PAYMENT_SANDBOX_WEBHOOK_SECRET=local-only-signing-secret
```

使用登录用户的 Sanctum 凭证创建意图。`amount` 是整数分，例如 CNY 的 `1250` 表示 ¥12.50；货币只接受 `CNY` 且必须与钱包一致，金额须符合钱包充值限额。

```sh
export PAYMENTS_URL=http://localhost:8000
export PAYMENTS_TOKEN=your-local-sanctum-token

curl --fail-with-body "$PAYMENTS_URL/api/v1/payments/intents" \
  -H "Authorization: Bearer $PAYMENTS_TOKEN" \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  --data '{"gateway":"sandbox","amount":1250,"currency":"CNY"}'
```

将下例的 `sb_REPLACE` 替换为响应中的真实 sandbox reference。签名是对原始 JSON 请求体的 HMAC-SHA256；每个新事件使用唯一 `id`，重发同一原始请求体可验证幂等。

```sh
body='{"id":"local-event-1","type":"payment.succeeded","reference":"sb_REPLACE","amount":1250,"currency":"CNY"}'
signature=$(printf '%s' "$body" | php -r \
  'echo hash_hmac("sha256", stream_get_contents(STDIN), getenv("PAYMENT_SANDBOX_WEBHOOK_SECRET"));')
curl --fail-with-body "$PAYMENTS_URL/webhooks/payments/sandbox" \
  -H 'Content-Type: application/json' -H "X-Sandbox-Signature: $signature" \
  --data-binary "$body"
```

`PAYMENT_SANDBOX_OUTCOME` 可设为 `succeeded`、`failed` 或 `pending`；模拟事件类型还支持 `payment.succeeded`、`payment.failed` 和 `payment.pending`。已验签事件返回 `data.event_status`；`rejected` 表示金额、币种、引用或本地状态冲突。验签失败返回 400；暂时不可用或尚未能关联的事件可重试。

## 网关和运维

- 当前 CNY API 只展示实际配置并支持 CNY 的网关。PayPal 的 USD/EUR capabilities 不满足 CNY checkout；不要从遗留配置推断它已成为当前 CNY 付款选项。
- 新网关实现 `App\Contracts\Payments\PaymentGateway` 后，填写 `config/payments.php` 的 `gateways` 注册表，或在服务提供者调用 `GatewayManager::extend('name', fn ($app) => $app->make(Driver::class))`。`GatewayCapabilities` 决定网关可用性、币种和操作能力。未来易支付可按此方式扩展；当前没有易支付驱动，也没有可用的支付宝/微信 Checkout。
- 退款由有财务管理权限的后台用户填写金额与原因，再确认执行。已有确认令牌重复提交会复用同一退款。网关明确失败会退回钱包预扣，待确认或结果未知会保留预扣和退款记录。网关未返回退款编号时，通过后台核对提供方结果并避免重发。
- `php83 artisan payments:reconcile --days=7` 输出金额、币种、状态差异和查单失败。命令只读取账务数据，启用外部网关后会执行提供方查询。
- `php83 artisan payments:expire-intents` 处理到期的待付款意图。Stripe Hosted Checkout 先确认提供方会话已过期（或在提供方执行过期），再关闭本地意图；查单失败或会话已支付时保留本地记录以等待回调并对账。
- 涉及新增/变更数据库表时，按目标环境发布流程先应用对应迁移；修改前端 Checkout 资源后重建 Vite 资产（`npm run build`）。不要把本地构建或测试结果表述为线上验证。
