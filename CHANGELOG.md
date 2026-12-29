# Changelog

## 1.0.11
- Bulk updates are reported per plugin, and a failed update is never reported as successful.
- The update ping says whether wp-admin or an automatic update made the change.

## 1.0.3
- Notices module: hides WooCommerce.com and Yoast subscription notices for delivered plugins.

## 1.0.2
- Version bump to test self-update.

## 1.0.1
- Self-update from GitHub release assets (Plugin Update Checker).

## 0.2.0
- Signed manifest client with key rotation, rollback and wrong-site protection.
- Dry-run by default: settings page shows what would be offered.
- Update injection from cached manifest only, sha256 verification, package URL policy.
- Reporting to the update server and protection against deactivating or deleting protected plugins.

## 0.1.0
- Project scaffold.
