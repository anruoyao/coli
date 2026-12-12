# 支付网关

## 本地 sandbox

1. 在隔离环境运行 `php83 artisan migrate --force`。默认网关为 `sandbox`，后台可在「支付管理 → 网关状态」保存覆盖值。选择「使用环境配置」可清除覆盖值。
2. 在隔离环境设置 `PAYMENT_SANDBOX_ENABLED=true` 和专用 `PAYMENT_SANDBOX_WEBHOOK_SECRET`。未配置开关时，仅 `local` 和 `testing` 环境默认启用 sandbox。专用密钥为空时，应用使用 `hash_hmac('sha256', 'payments.sandbox.webhook', config('app.key'))` 派生密钥。
3. 使用登录用户的 Sanctum 凭证请求支付 API。`amount` 是整数最小货币单位，例如 USD 的 `1250` 表示 `12.50`。货币须与钱包一致，金额须符合钱包充值限额。
4. 若应用启用了客户端密钥校验，同时提供 `X-App-Key` 请求头。
5. 使用创建响应中的 `data.reference` 发送模拟事件。成功的签名事件通过校验后，钱包余额和流水在同一事务内更新。

| 方法 | 路径 | 用途 |
| --- | --- | --- |
| GET | `/api/v1/payments/methods` | 当前钱包可用的网关及其支持币种 |
| POST | `/api/v1/payments/intents` | 创建意图，提交 `amount`、`currency`，可选 `gateway`、`description` |
| GET | `/api/v1/payments/intents/{uuid}` | 查询当前用户的支付意图 |
| POST | `/api/v1/payments/intents/{uuid}/cancel` | 本地取消待处理意图 |
| POST | `/webhooks/payments/{gateway}` | 接收经过验签的网关事件 |

```sh
export PAYMENTS_URL=http://localhost:8000
export PAYMENTS_TOKEN=your-local-sanctum-token
export PAYMENT_SANDBOX_WEBHOOK_SECRET=your-local-signing-secret

curl --fail-with-body "$PAYMENTS_URL/api/v1/payments/intents" \
  -H "Authorization: Bearer $PAYMENTS_TOKEN" \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  --data '{"gateway":"sandbox","amount":1250,"currency":"USD"}'
```

将下例 `sb_REPLACE` 替换为响应中的真实 sandbox reference。每个新事件使用唯一 `id`。重发同一原始请求体可验证幂等。

```sh
body='{"id":"local-event-1","type":"payment.succeeded","reference":"sb_REPLACE","amount":1250,"currency":"USD"}'
signature=$(printf '%s' "$body" | /usr/bin/php83 -r \
  'echo hash_hmac("sha256", stream_get_contents(STDIN), getenv("PAYMENT_SANDBOX_WEBHOOK_SECRET"));')
curl --fail-with-body "$PAYMENTS_URL/webhooks/payments/sandbox" \
  -H 'Content-Type: application/json' -H "X-Sandbox-Signature: $signature" \
  --data-binary "$body"
```

`PAYMENT_SANDBOX_OUTCOME` 可设为 `succeeded`、`failed` 或 `pending`。此值控制模拟网关在收到最终事件前的查询状态。`failed` 会直接创建失败意图。模拟事件还支持 `payment.failed` 和 `payment.pending`。

已验签事件返回 HTTP 200 和 `data.event_status`。`rejected` 表示金额、币种或本地状态冲突，详情保存在后台事件记录。验签失败返回 400，暂时无法完成验证或关联的请求可重试。

## 网关和运维

- 新 Stripe/PayPal API 由 `STRIPE_PAYMENTS_ENABLED` 和 `PAYPAL_PAYMENTS_ENABLED` 单独控制。新的 Stripe 客户端使用 `client_secret`，PayPal 使用 `checkout_url`。旧钱包 Checkout、回调和后台配置继续使用原入口。新网关的凭证可从环境变量提供，Stripe 密钥及签名密钥、PayPal 客户端密钥及模式可回退到旧设置。PayPal 的 `PAYPAL_WEBHOOK_ID` 是统一 webhook 的签名验证 ID。
- 支付宝和微信展示为「未配置」。环境变量为将来实现签名和收款协议预留。
- 新网关实现 `App\Contracts\Payments\PaymentGateway` 后，填写 `config/payments.php` 的 `gateways` 注册表，或在服务提供者调用 `GatewayManager::extend('name', fn ($app) => $app->make(Driver::class))`。`GatewayCapabilities` 决定网关可用性、币种和操作能力。
- 退款由有财务管理权限的后台用户填写金额与原因，再确认执行。已有确认令牌重复提交会复用同一退款。网关明确失败会退回钱包预扣，待确认或结果未知会保留预扣和退款记录。网关未返回退款编号时，通过后台核对提供方结果并避免重发。
- `php83 artisan payments:reconcile --days=7` 输出金额、币种、状态差异和查单失败。命令只读取账务数据，启用外部网关后会执行提供方查询。
- `php83 artisan payments:expire-intents` 标记到期的待处理意图。取消和过期是本地状态，迟到的成功事件进入拒绝记录与对账报告。
