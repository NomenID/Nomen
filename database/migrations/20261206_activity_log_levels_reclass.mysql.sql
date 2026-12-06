-- 白档只留纯噪音（文档重定向、彩蛋）；登录 / 授权 / 更新等回到蓝档
UPDATE `activity_logs` SET `level` = 'blue' WHERE `action` IN (
  'auth.login', 'auth.logout', 'auth.register', 'auth.2fa_passed',
  'oauth.authorize_silent', 'oauth.token_issued',
  'system.update_success', 'system.update_manual_success',
  'family.invite_expired'
);
