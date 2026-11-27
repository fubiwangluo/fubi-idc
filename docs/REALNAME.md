# 实名认证（百度人脸 / 支付宝芝麻信用）

后台入口：`/admin/settings/realname`。

客户在「用户中心 → 实名认证」提交姓名、身份证号与人脸照片（手机扫码调起摄像头拍摄）；
调用哪个接口由后台「核验接口」选择，用户中心提交时只走选中的那一个。

## 支付宝芝麻信用

选择「支付宝芝麻信用」并启用后，用户提交流程改为：

1. 用户填写真实姓名、身份证号、手机号并提交。
2. 系统调用 `alipay.user.certify.open.initialize` 创建认证流水号。
3. 用户中心展示支付宝扫码二维码（`alipay.user.certify.open.certify`）。
4. 用户在手机支付宝完成认证，页面每 3 秒调用 `alipay.user.certify.open.query`。
5. `passed=T` 后自动将本地实名状态改为已认证；明确失败时改为驳回，可重新提交。

相关站内接口：

- `GET /account/realname/alipay-status`：轮询认证结果。
- `POST /account/realname/alipay-reset`：删除未完成的扫码记录，重新发起。

后台配置项：

| 字段 | 说明 |
| --- | --- |
| AppID | 支付宝开放平台应用 AppID |
| 应用私钥 | 应用私钥，加密存储；支持 PKCS8 / RSA |
| 支付宝公钥 | 用于校验支付宝响应签名 |
| 网关地址 | 默认 `https://openapi.alipay.com/gateway.do` |
| 认证方式 | `SMART_FACE` / `FACE` / `CERT_PHOTO` / `CERT_PHOTO_FACE` |
| 签名类型 | RSA2（推荐）或 RSA |

注意：当前支付宝渠道仅支持个人身份证实名；企业实名、护照仍走百度或人工审核。
「保存并测试接口」会校验 AppID 与密钥格式，不会发起真实认证。

百度人脸认证说明如下：

| 选项 | 接口 | 说明 |
| --- | --- | --- |
| 意愿核身（权威库）· V4 | `POST /rest/2.0/face/v4/mingjing/verify` | 返回相似度 + 证件状态，对水纹证件照有专项优化 |
| 人脸实名认证 V3 | `POST /rest/2.0/face/v3/person/verify` | 只返回相似度 |
| 意愿核身 H5 方案 | 见下方「H5 流程」 | 手机扫码，百度托管页面做活体/朗读 |

姓名 + 证件号 + 人脸与权威数据源一致、相似度达到阈值即自动通过，否则驳回并给出原因。
每次核验的接口、分数与原因会以 JSON 存入 `verify_detail`，后台详情页逐项展示。

## V4 返回约定

| 字段 | 含义 |
| --- | --- |
| `result.score` | 与权威库人像的相似度，0~100，推荐阈值 80 |
| `result.verify_status` | `0` 正常；`1` 证件号与姓名不匹配或该证件不存在；`2` 数据源查无此信息 |

`verify_status` 非 0 直接驳回并提示用户核对资料，不按相似度判定。
请求参数固定 `quality_control=LOW`、`liveness_control=NORMAL`、`spoofing_control=NORMAL`。

## 服务商切换

后台「实名认证设置」顶部可选择服务商，各家的凭证分开保存，切换不会互相覆盖：

| 服务商 | 字段 | 状态 |
| --- | --- | --- |
| 百度智能云 | API Key / Secret Key、核验方式（V4 / V3 / H5）、阈值、H5 方案 ID、身份信息录入方式、意愿核验文案 | 已接入，可用 |
| 支付宝芝麻信用 | AppID、应用私钥、支付宝公钥、网关、认证方式、签名类型 | 已接入，扫码认证 |
| 阿里云 | AccessKey ID / Secret、场景 ID、接入点 | 凭证可保存，接口适配待联调 |
| 腾讯云 | SecretId / SecretKey、地域、规则 ID、接入点 | 凭证可保存，接口适配待联调 |

选择阿里云或腾讯云时，用户提交的实名资料会直接进入人工审核，不会调用任何接口，
也不会误判为通过。等对应接口联调完成后即可切换生效。

## 配置

- API Key / Secret Key：百度智能云「人脸识别 → 应用列表」里的应用信息。
- 通过阈值：官方推荐 80。
- 启用开关：关闭后提交直接进人工审核，不调用接口。

只有「人脸实名认证 V3」一个接口：需企业认证的百度云账号在应用里勾选该接口，
约 1 小时自动开通，计费按次（企业认证赠送 500 次免费测试量）。

## 错误处理

- `6` / `282103` 无权限、`4` / `17` 额度、`100` / `110` token、`216101` 缺参：
  不驳回用户，记录转人工审核，后台详情显示「核验说明」。
- 无人脸、活体不通过、姓名与证件号不匹配：驳回并提示具体原因，用户可修正后重新提交。

## 其他

- 上传的人脸照片超过 1.5MB 时会等比压到长边 1280px 的 JPEG 再转 base64。
- 后台「保存并测试接口」会检查 access_token 与接口权限，结果显示为提示消息。

## H5 意愿核身流程

方案 ID 与身份信息录入方式在后台设置里配置，需与百度控制台的方案一致。

1. `POST https://aip.baidubce.com/rpc/2.0/brain/solution/faceprint/verifyToken/generate`
   body：`plan_id`（+ 可选的 `will_verify`，留空则使用方案自身文案）→ `result.verify_token`，有效期 2 小时。
2. `POST https://aip.baidubce.com/rpc/2.0/brain/solution/faceprint/idcard/submit`
   body：`verify_token`、`id_name`、`id_no`、`certificate_type=0`。
   仅当方案选择「业务调用时传入身份信息」时调用；「用户自主填写」跳过此步。
3. 用户手机打开 `https://brain.baidu.com/face/print/?token={verify_token}&successUrl=...&failedUrl=...`
   完成活体检测（方案开启意愿核验时还会朗读确认语）。
4. `POST https://aip.baidubce.com/rpc/2.0/brain/solution/faceprint/result/detail`
   body：`verify_token`，返回 `verify_result.score`、`liveness_score`，以及可选的
   `will_verify.verify_status`（`0` 通过）与 `asr_result`。

判定：`verify_status` 存在且不为 0 判失败；`score > 0` 时需 ≥ 阈值（仅活体方案 score 恒为 0，只判活体）。
`code=283450` 表示用户还没开始核身，前端继续轮询。

站内接口：`POST /account/realname/h5-start`、`GET /account/realname/h5-status/{verify_token}`、
`GET /realname/h5/done`（手机端落地页）。
