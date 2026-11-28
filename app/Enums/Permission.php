<?php

namespace App\Enums;

enum Permission: string
{
    case BusinessesView = 'businesses.view';
    case BusinessesUpdate = 'businesses.update';
    case BusinessesDelete = 'businesses.delete';
    case ImportsManage = 'imports.manage';
    case ScrapingRun = 'scraping.run';
    case VerificationSubmit = 'verification.submit';
    case DuplicatesManage = 'duplicates.manage';
    case SlsManage = 'sls.manage';
    case AuditView = 'audit.view';
    case UsersManage = 'users.manage';

    public function isLocked(): bool
    {
        return $this === self::UsersManage;
    }
}
