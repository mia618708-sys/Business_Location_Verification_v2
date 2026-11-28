import assert from 'node:assert/strict';
import test from 'node:test';

import {
  canAccessPermission,
  filterPermittedItems,
} from '../../resources/js/utils/permissions.ts';

test('permission access is based on effective permissions returned by the API', () => {
  assert.equal(canAccessPermission(['businesses.view'], 'businesses.view'), true);
  assert.equal(canAccessPermission(['businesses.view'], 'imports.manage'), false);
  assert.equal(canAccessPermission([], undefined), true);
});

test('navigation only keeps public authenticated items and permitted items', () => {
  const items = [
    { label: 'Dashboard' },
    { label: 'Data Usaha', permission: 'businesses.view' },
    { label: 'Import', permission: 'imports.manage' },
  ];

  assert.deepEqual(
    filterPermittedItems(items, ['businesses.view']).map((item) => item.label),
    ['Dashboard', 'Data Usaha'],
  );
});
