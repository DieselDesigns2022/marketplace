<?php

namespace App\Services;

use App\Core\Database as DB;
use App\Core\Helpers as H;

final class ShopAssistantService
{
    public const MAX_ASSISTANTS = 3;

    public const PERMISSIONS = [
        'products.view' => 'View product listings',
        'products.create' => 'Create product listings',
        'products.edit' => 'Edit product listings',
        'products.upload' => 'Upload product files and previews',
        'products.publish' => 'Publish product listings',
        'products.archive' => 'Archive and restore listings',
        'products.delete' => 'Delete product listings',
        'products.pricing' => 'Manage product pricing',
        'products.sales' => 'Manage product sales and discounts',
        'store.info' => 'Update public shop information',
        'store.branding' => 'Update shop branding',
        'store.sections' => 'Manage shop sections',
    ];

    public function validPermission(string $permission): bool
    {
        return array_key_exists($permission, self::PERMISSIONS);
    }

    public function isOwner(int $userId, int $designerId): bool
    {
        if ($userId < 1 || $designerId < 1) {
            return false;
        }

        return (bool) DB::row(
            'SELECT d.id FROM designers d
             JOIN users u ON u.id=d.user_id
             WHERE d.id=? AND d.user_id=?
             AND d.status=? AND u.status=? LIMIT 1',
            [$designerId, $userId, 'approved', 'active']
        );
    }

    public function membership(
        int $userId,
        int $designerId
    ): ?array {
        if ($userId < 1 || $designerId < 1) {
            return null;
        }

        return DB::row(
            'SELECT a.id,a.designer_id,a.assistant_user_id,a.slot
             FROM shop_assistants a
             JOIN designers d ON d.id=a.designer_id
             JOIN users u ON u.id=a.assistant_user_id
             JOIN users owner ON owner.id=d.user_id
             WHERE a.assistant_user_id=? AND a.designer_id=?
             AND a.status=? AND d.status=?
             AND u.status=? AND owner.status=?
             AND a.assistant_user_id<>d.user_id LIMIT 1',
            [
                $userId,
                $designerId,
                'active',
                'approved',
                'active',
                'active'
            ]
        );
    }

    public function can(
        int $userId,
        int $designerId,
        string $permission
    ): bool {
        if (!$this->validPermission($permission)) {
            return false;
        }

        if ($userId < 1 || $designerId < 1) {
            return false;
        }

        $sql = 'SELECT a.id
                FROM shop_assistants a
                JOIN shop_assistant_permissions p
                  ON p.assistant_id=a.id
                JOIN designers d ON d.id=a.designer_id
                JOIN users u ON u.id=a.assistant_user_id
                JOIN users owner ON owner.id=d.user_id
                WHERE a.assistant_user_id=?
                AND a.designer_id=?
                AND p.permission_key=?
                AND a.status="active"
                AND d.status="approved"
                AND u.status="active"
                AND owner.status="active"
                AND a.assistant_user_id<>d.user_id
                LIMIT 1';

        if (DB::pdo()->inTransaction()) {
            $sql .= ' FOR UPDATE';
        }

        return (bool) DB::row(
            $sql,[$userId,$designerId,$permission]
        );
    }

    public function canAccessProducts(
        int $userId,int $designerId
    ): bool {
        foreach (array_keys(self::PERMISSIONS) as $permission) {
            if (str_starts_with($permission,'products.') &&
                $this->can($userId,$designerId,$permission)) {
                return true;
            }
        }

        return false;
    }

    public function requirePermission(
        int $userId,
        int $designerId,
        string $permission
    ): void {
        if (!$this->can($userId,$designerId,$permission)) {
            H::abort(403);
        }
    }

    public function assignedShops(int $userId): array
    {
        return DB::rows(
            'SELECT d.id,d.display_name,d.store_slug,d.avatar_path
             FROM shop_assistants a
             JOIN designers d ON d.id=a.designer_id
             JOIN users u ON u.id=a.assistant_user_id
             JOIN users owner ON owner.id=d.user_id
             WHERE a.assistant_user_id=? AND a.status=?
             AND d.status=? AND u.status=? AND owner.status=?
             AND a.assistant_user_id<>d.user_id
             ORDER BY d.display_name',
            [
                $userId,
                'active',
                'approved',
                'active',
                'active'
            ]
        );
    }
}
