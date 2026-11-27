-- 发票申请：客户按已支付账单申请增值税普通/专用发票，后台开具并上传 PDF 或登记邮寄信息。

CREATE TABLE IF NOT EXISTS fa_invoice_requests (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  number VARCHAR(40) NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  type VARCHAR(20) NOT NULL DEFAULT 'normal',
  title_type VARCHAR(20) NOT NULL DEFAULT 'personal',
  title VARCHAR(190) NOT NULL DEFAULT '',
  tax_no VARCHAR(60) NOT NULL DEFAULT '',
  company_address VARCHAR(255) NOT NULL DEFAULT '',
  company_phone VARCHAR(40) NOT NULL DEFAULT '',
  bank_name VARCHAR(190) NOT NULL DEFAULT '',
  bank_account VARCHAR(80) NOT NULL DEFAULT '',
  delivery_type VARCHAR(20) NOT NULL DEFAULT 'email',
  email VARCHAR(190) NOT NULL DEFAULT '',
  recipient VARCHAR(100) NOT NULL DEFAULT '',
  recipient_phone VARCHAR(40) NOT NULL DEFAULT '',
  mailing_address VARCHAR(255) NOT NULL DEFAULT '',
  amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  invoice_no VARCHAR(80) NOT NULL DEFAULT '',
  pdf_path VARCHAR(255) NOT NULL DEFAULT '',
  express_company VARCHAR(100) NOT NULL DEFAULT '',
  express_no VARCHAR(80) NOT NULL DEFAULT '',
  admin_note VARCHAR(255) NOT NULL DEFAULT '',
  reject_reason VARCHAR(255) NOT NULL DEFAULT '',
  reviewed_by INT UNSIGNED NOT NULL DEFAULT 0,
  issued_at DATETIME NULL DEFAULT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_number (number),
  KEY idx_user (user_id),
  KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS fa_invoice_request_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  request_id INT UNSIGNED NOT NULL,
  invoice_id INT UNSIGNED NOT NULL,
  amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_request (request_id),
  KEY idx_invoice (invoice_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
