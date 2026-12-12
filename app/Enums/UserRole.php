<?php

namespace App\Enums;

/**
 * Role of a user of the demo. Users are not audited: the role only decides who may see the technical details of
 * the audit entries (the "view-audit-details" gate of AppServiceProvider).
 */
enum UserRole: string
{
    case Admin = 'admin';
    case Editor = 'editor';
    case Viewer = 'viewer';
}
