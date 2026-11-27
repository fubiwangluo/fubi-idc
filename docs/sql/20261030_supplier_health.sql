-- 上游供应商保活状态（bin/supplier-keepalive.php 每 20 分钟写入）
ALTER TABLE `fa_suppliers`
    ADD COLUMN `health_ok` tinyint(1) DEFAULT NULL COMMENT '最近一次保活检测结果：1 正常 / 0 失败' AFTER `remark`,
    ADD COLUMN `health_msg` varchar(500) DEFAULT NULL COMMENT '最近一次保活检测信息' AFTER `health_ok`,
    ADD COLUMN `health_at` datetime DEFAULT NULL COMMENT '最近一次保活检测时间' AFTER `health_msg`;
