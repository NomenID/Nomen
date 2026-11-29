-- 2026-11-29：时间统一存 UTC。旧库里的触发器还是本地时间，重建一遍。

DROP TRIGGER IF EXISTS account_recovery_requests__insert_defaults;
DROP TRIGGER IF EXISTS activity_logs__insert_defaults;
DROP TRIGGER IF EXISTS developers__insert_defaults;
DROP TRIGGER IF EXISTS developers__updated_at;
DROP TRIGGER IF EXISTS family_groups__insert_defaults;
DROP TRIGGER IF EXISTS family_groups__updated_at;
DROP TRIGGER IF EXISTS family_members__insert_defaults;
DROP TRIGGER IF EXISTS family_members__updated_at;
DROP TRIGGER IF EXISTS notifications__insert_defaults;
DROP TRIGGER IF EXISTS oauth_access_tokens__insert_defaults;
DROP TRIGGER IF EXISTS oauth_authorization_codes__insert_defaults;
DROP TRIGGER IF EXISTS oauth_clients__insert_defaults;
DROP TRIGGER IF EXISTS oauth_clients__updated_at;
DROP TRIGGER IF EXISTS oauth_refresh_tokens__insert_defaults;
DROP TRIGGER IF EXISTS pending_registrations__insert_defaults;
DROP TRIGGER IF EXISTS pending_registrations__updated_at;
DROP TRIGGER IF EXISTS user_app_subjects__insert_defaults;
DROP TRIGGER IF EXISTS user_authorizations__insert_defaults;
DROP TRIGGER IF EXISTS user_authorizations__updated_at;
DROP TRIGGER IF EXISTS user_biometrics__insert_defaults;
DROP TRIGGER IF EXISTS user_emails__insert_defaults;
DROP TRIGGER IF EXISTS user_notification_settings__insert_defaults;
DROP TRIGGER IF EXISTS user_notification_settings__updated_at;
DROP TRIGGER IF EXISTS user_recovery_codes__insert_defaults;
DROP TRIGGER IF EXISTS user_temp_keys__insert_defaults;
DROP TRIGGER IF EXISTS user_totp_secrets__insert_defaults;
DROP TRIGGER IF EXISTS user_totp_secrets__updated_at;
DROP TRIGGER IF EXISTS users__insert_defaults;
DROP TRIGGER IF EXISTS users__updated_at;

CREATE TRIGGER account_recovery_requests__insert_defaults AFTER INSERT ON account_recovery_requests
BEGIN
  UPDATE account_recovery_requests SET
    created_at = CASE WHEN NEW.created_at IS NULL OR NEW.created_at = '' THEN datetime('now') ELSE NEW.created_at END
  WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER activity_logs__insert_defaults AFTER INSERT ON activity_logs
BEGIN
  UPDATE activity_logs SET
    created_at = CASE WHEN NEW.created_at IS NULL OR NEW.created_at = '' THEN datetime('now') ELSE NEW.created_at END
  WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER developers__insert_defaults AFTER INSERT ON developers
BEGIN
  UPDATE developers SET
    created_at = CASE WHEN NEW.created_at IS NULL OR NEW.created_at = '' THEN datetime('now') ELSE NEW.created_at END,
    updated_at = CASE WHEN NEW.updated_at IS NULL OR NEW.updated_at = '' THEN datetime('now') ELSE NEW.updated_at END
  WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER developers__updated_at AFTER UPDATE ON developers
WHEN NEW.updated_at = OLD.updated_at
BEGIN
  UPDATE developers SET updated_at = datetime('now') WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER family_groups__insert_defaults AFTER INSERT ON family_groups
BEGIN
  UPDATE family_groups SET
    created_at = CASE WHEN NEW.created_at IS NULL OR NEW.created_at = '' THEN datetime('now') ELSE NEW.created_at END,
    updated_at = CASE WHEN NEW.updated_at IS NULL OR NEW.updated_at = '' THEN datetime('now') ELSE NEW.updated_at END
  WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER family_groups__updated_at AFTER UPDATE ON family_groups
WHEN NEW.updated_at = OLD.updated_at
BEGIN
  UPDATE family_groups SET updated_at = datetime('now') WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER family_members__insert_defaults AFTER INSERT ON family_members
BEGIN
  UPDATE family_members SET
    created_at = CASE WHEN NEW.created_at IS NULL OR NEW.created_at = '' THEN datetime('now') ELSE NEW.created_at END,
    updated_at = CASE WHEN NEW.updated_at IS NULL OR NEW.updated_at = '' THEN datetime('now') ELSE NEW.updated_at END
  WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER family_members__updated_at AFTER UPDATE ON family_members
WHEN NEW.updated_at = OLD.updated_at
BEGIN
  UPDATE family_members SET updated_at = datetime('now') WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER notifications__insert_defaults AFTER INSERT ON notifications
BEGIN
  UPDATE notifications SET
    created_at = CASE WHEN NEW.created_at IS NULL OR NEW.created_at = '' THEN datetime('now') ELSE NEW.created_at END
  WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER oauth_access_tokens__insert_defaults AFTER INSERT ON oauth_access_tokens
BEGIN
  UPDATE oauth_access_tokens SET
    created_at = CASE WHEN NEW.created_at IS NULL OR NEW.created_at = '' THEN datetime('now') ELSE NEW.created_at END
  WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER oauth_authorization_codes__insert_defaults AFTER INSERT ON oauth_authorization_codes
BEGIN
  UPDATE oauth_authorization_codes SET
    created_at = CASE WHEN NEW.created_at IS NULL OR NEW.created_at = '' THEN datetime('now') ELSE NEW.created_at END
  WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER oauth_clients__insert_defaults AFTER INSERT ON oauth_clients
BEGIN
  UPDATE oauth_clients SET
    created_at = CASE WHEN NEW.created_at IS NULL OR NEW.created_at = '' THEN datetime('now') ELSE NEW.created_at END,
    updated_at = CASE WHEN NEW.updated_at IS NULL OR NEW.updated_at = '' THEN datetime('now') ELSE NEW.updated_at END
  WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER oauth_clients__updated_at AFTER UPDATE ON oauth_clients
WHEN NEW.updated_at = OLD.updated_at
BEGIN
  UPDATE oauth_clients SET updated_at = datetime('now') WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER oauth_refresh_tokens__insert_defaults AFTER INSERT ON oauth_refresh_tokens
BEGIN
  UPDATE oauth_refresh_tokens SET
    created_at = CASE WHEN NEW.created_at IS NULL OR NEW.created_at = '' THEN datetime('now') ELSE NEW.created_at END
  WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER pending_registrations__insert_defaults AFTER INSERT ON pending_registrations
BEGIN
  UPDATE pending_registrations SET
    created_at = CASE WHEN NEW.created_at IS NULL OR NEW.created_at = '' THEN datetime('now') ELSE NEW.created_at END,
    updated_at = CASE WHEN NEW.updated_at IS NULL OR NEW.updated_at = '' THEN datetime('now') ELSE NEW.updated_at END
  WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER pending_registrations__updated_at AFTER UPDATE ON pending_registrations
WHEN NEW.updated_at = OLD.updated_at
BEGIN
  UPDATE pending_registrations SET updated_at = datetime('now') WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER user_app_subjects__insert_defaults AFTER INSERT ON user_app_subjects
BEGIN
  UPDATE user_app_subjects SET
    created_at = CASE WHEN NEW.created_at IS NULL OR NEW.created_at = '' THEN datetime('now') ELSE NEW.created_at END
  WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER user_authorizations__insert_defaults AFTER INSERT ON user_authorizations
BEGIN
  UPDATE user_authorizations SET
    created_at = CASE WHEN NEW.created_at IS NULL OR NEW.created_at = '' THEN datetime('now') ELSE NEW.created_at END,
    updated_at = CASE WHEN NEW.updated_at IS NULL OR NEW.updated_at = '' THEN datetime('now') ELSE NEW.updated_at END
  WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER user_authorizations__updated_at AFTER UPDATE ON user_authorizations
WHEN NEW.updated_at = OLD.updated_at
BEGIN
  UPDATE user_authorizations SET updated_at = datetime('now') WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER user_biometrics__insert_defaults AFTER INSERT ON user_biometrics
BEGIN
  UPDATE user_biometrics SET
    created_at = CASE WHEN NEW.created_at IS NULL OR NEW.created_at = '' THEN datetime('now') ELSE NEW.created_at END
  WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER user_emails__insert_defaults AFTER INSERT ON user_emails
BEGIN
  UPDATE user_emails SET
    created_at = CASE WHEN NEW.created_at IS NULL OR NEW.created_at = '' THEN datetime('now') ELSE NEW.created_at END
  WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER user_notification_settings__insert_defaults AFTER INSERT ON user_notification_settings
BEGIN
  UPDATE user_notification_settings SET
    updated_at = CASE WHEN NEW.updated_at IS NULL OR NEW.updated_at = '' THEN datetime('now') ELSE NEW.updated_at END
  WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER user_notification_settings__updated_at AFTER UPDATE ON user_notification_settings
WHEN NEW.updated_at = OLD.updated_at
BEGIN
  UPDATE user_notification_settings SET updated_at = datetime('now') WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER user_recovery_codes__insert_defaults AFTER INSERT ON user_recovery_codes
BEGIN
  UPDATE user_recovery_codes SET
    created_at = CASE WHEN NEW.created_at IS NULL OR NEW.created_at = '' THEN datetime('now') ELSE NEW.created_at END
  WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER user_temp_keys__insert_defaults AFTER INSERT ON user_temp_keys
BEGIN
  UPDATE user_temp_keys SET
    created_at = CASE WHEN NEW.created_at IS NULL OR NEW.created_at = '' THEN datetime('now') ELSE NEW.created_at END
  WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER user_totp_secrets__insert_defaults AFTER INSERT ON user_totp_secrets
BEGIN
  UPDATE user_totp_secrets SET
    created_at = CASE WHEN NEW.created_at IS NULL OR NEW.created_at = '' THEN datetime('now') ELSE NEW.created_at END,
    updated_at = CASE WHEN NEW.updated_at IS NULL OR NEW.updated_at = '' THEN datetime('now') ELSE NEW.updated_at END
  WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER user_totp_secrets__updated_at AFTER UPDATE ON user_totp_secrets
WHEN NEW.updated_at = OLD.updated_at
BEGIN
  UPDATE user_totp_secrets SET updated_at = datetime('now') WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER users__insert_defaults AFTER INSERT ON users
BEGIN
  UPDATE users SET
    created_at = CASE WHEN NEW.created_at IS NULL OR NEW.created_at = '' THEN datetime('now') ELSE NEW.created_at END,
    updated_at = CASE WHEN NEW.updated_at IS NULL OR NEW.updated_at = '' THEN datetime('now') ELSE NEW.updated_at END
  WHERE rowid = NEW.rowid;
END;

CREATE TRIGGER users__updated_at AFTER UPDATE ON users
WHEN NEW.updated_at = OLD.updated_at
BEGIN
  UPDATE users SET updated_at = datetime('now') WHERE rowid = NEW.rowid;
END;
