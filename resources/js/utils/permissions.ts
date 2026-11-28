export type PermissionKey =
  | 'businesses.view'
  | 'businesses.update'
  | 'businesses.delete'
  | 'imports.manage'
  | 'scraping.run'
  | 'verification.submit'
  | 'duplicates.manage'
  | 'sls.manage'
  | 'audit.view'
  | 'users.manage';

export function canAccessPermission(
  permissions: readonly string[],
  requiredPermission?: PermissionKey,
): boolean {
  return requiredPermission === undefined || permissions.includes(requiredPermission);
}

export function filterPermittedItems<T extends { permission?: PermissionKey }>(
  items: readonly T[],
  permissions: readonly string[],
): T[] {
  return items.filter((item) => canAccessPermission(permissions, item.permission));
}
