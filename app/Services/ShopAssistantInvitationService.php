<?php

namespace App\Services;

use App\Core\Database as DB;
use DomainException;
use Throwable;

final class ShopAssistantInvitationService
{
    public const INVITATION_DAYS = 7;

    private function atomic(callable $callback): mixed
    {
        DB::begin();

        try {
            $result = $callback();
            DB::commit();
            return $result;
        } catch (Throwable $error) {
            if (DB::pdo()->inTransaction()) {
                DB::rollBack();
            }
            throw $error;
        }
    }

    private function lockShop(int $designerId): array
    {
        $shop = DB::row(
            'SELECT id,user_id,status FROM designers
             WHERE id=? FOR UPDATE',
            [$designerId]
        );

        if (!$shop || $shop['status'] !== 'approved') {
            throw new DomainException('Shop is unavailable.');
        }

        return $shop;
    }

    private function lockOwner(
        int $ownerId,
        int $designerId
    ): array {
        $shop = $this->lockShop($designerId);

        if ((int)$shop['user_id'] !== $ownerId ||
            !(new ShopAssistantService())->isOwner(
                $ownerId,$designerId
            )) {
            throw new DomainException(
                'Only the shop owner can manage assistants.'
            );
        }

        return $shop;
    }

    private function normalizePermissions(array $permissions): array
    {
        $allowed = ShopAssistantService::PERMISSIONS;
        $selected = [];

        foreach ($permissions as $permission) {
            if (!is_string($permission) ||
                !array_key_exists($permission,$allowed)) {
                throw new DomainException('Invalid assistant permission.');
            }

            $selected[] = $permission;
        }

        $selected = array_values(array_unique($selected));

        if (!$selected) {
            throw new DomainException(
                'Select at least one permission.'
            );
        }

        return $selected;
    }

    private function savePermissions(
        int $assistantId,
        array $permissions
    ): void {
        DB::exec(
            'DELETE FROM shop_assistant_permissions
             WHERE assistant_id=?',
            [$assistantId]
        );

        foreach ($permissions as $permission) {
            DB::exec(
                'INSERT INTO shop_assistant_permissions
                 (assistant_id,permission_key) VALUES (?,?)',
                [$assistantId,$permission]
            );
        }
    }

    private function log(
        int $designerId,
        int $actorId,
        string $action,
        int $assistantId,
        array $metadata=[]
    ): void {
        DB::exec(
            'INSERT INTO shop_assistant_activity_logs
             (designer_id,actor_user_id,action,
              entity_type,entity_id,metadata)
             VALUES (?,?,?,?,?,?)',
            [
                $designerId,
                $actorId,
                $action,
                'shop_assistant',
                $assistantId,
                json_encode($metadata,JSON_THROW_ON_ERROR)
            ]
        );
    }

    private function notifyAccessChange(
        int $designerId,
        int $recipientId,
        string $action,
        string $audience,
        int $activityId
    ): void {
        $shop=DB::row(
            'SELECT display_name FROM designers WHERE id=?',
            [$designerId]
        );

        if (!$shop || $recipientId<1 || $activityId<1) {
            throw new \RuntimeException(
                'Assistant notification context unavailable.'
            );
        }

        $name=(string)$shop['display_name'];

        [$title,$message,$url]=match($action) {
            'invited'=>[
                'New Shop Assistant invitation',
                'You have been invited to assist '.$name.'. Review your invitation and permissions in your Assistant dashboard.',
                '/dashboard/shop-assistant'
            ],
            'accepted'=>[
                'Shop Assistant invitation accepted',
                'Your invited assistant has accepted access to '.$name.'.',
                '/seller/shop-assistants'
            ],
            'permissions_updated'=>[
                'Shop Assistant permissions updated',
                'Your assistant permissions for '.$name.' have changed.',
                '/dashboard/shop-assistant'
            ],
            'revoked'=>[
                'Shop Assistant access removed',
                'Your invitation or assistant access to '.$name.' has been removed.',
                '/dashboard/shop-assistant'
            ]
        };

        if (!NotificationService::create(
            $recipientId,
            'shop_assistant_'.$action,
            $audience,
            $title,
            $message,
            'shop-assistant:'.$activityId.':'.$action,
            $url
        )) {
            throw new \RuntimeException(
                'Assistant notification could not be saved.'
            );
        }
    }

    public function invite(
        int $ownerId,
        int $designerId,
        string $email,
        array $permissions
    ): string {
        $permissions = $this->normalizePermissions($permissions);
        $email = trim($email);

        if (!filter_var($email,FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Enter a valid email address.');
        }

        return $this->atomic(function () use (
            $ownerId,$designerId,$email,$permissions
        ) {
            $this->lockOwner($ownerId,$designerId);

            $target = DB::row(
                'SELECT id FROM users
                 WHERE email=? AND status=? LIMIT 1',
                [$email,'active']
            );

            if (!$target) {
                throw new DomainException(
                    'An active Creative Moth account is required.'
                );
            }

            $targetId = (int)$target['id'];

            if ($targetId === $ownerId) {
                throw new DomainException(
                    'You cannot invite yourself.'
                );
            }

            DB::exec(
                'DELETE a FROM shop_assistants a
                 JOIN shop_assistant_invitations i
                   ON i.assistant_id=a.id
                 WHERE a.designer_id=?
                   AND a.status=?
                   AND i.expires_at<=NOW()',
                [$designerId,'pending']
            );

            $existing = DB::rows(
                'SELECT assistant_user_id,slot
                 FROM shop_assistants WHERE designer_id=?',
                [$designerId]
            );

            $usedSlots = [];

            foreach ($existing as $row) {
                if ((int)$row['assistant_user_id'] === $targetId) {
                    throw new DomainException(
                        'This account already has an invitation or access.'
                    );
                }

                $usedSlots[] = (int)$row['slot'];
            }

            $available = array_values(array_diff(
                range(1,ShopAssistantService::MAX_ASSISTANTS),
                $usedSlots
            ));

            if (!$available) {
                throw new DomainException(
                    'All three assistant slots are occupied.'
                );
            }

            DB::exec(
                'INSERT INTO shop_assistants
                 (designer_id,assistant_user_id,slot,status)
                 VALUES (?,?,?,?)',
                [$designerId,$targetId,$available[0],'pending']
            );

            $assistantId = (int)DB::id();

            $this->savePermissions($assistantId,$permissions);

            $token = bin2hex(random_bytes(32));

            DB::exec(
                'INSERT INTO shop_assistant_invitations
                 (assistant_id,token_hash,expires_at)
                 VALUES (?,?,DATE_ADD(NOW(),INTERVAL 7 DAY))',
                [$assistantId,hash('sha256',$token)]
            );

            $this->log(
                $designerId,$ownerId,'invited',$assistantId,
                ['assistant_user_id'=>$targetId,
                 'permissions'=>$permissions]
            );

            $this->notifyAccessChange(
                $designerId,$targetId,
                'invited','system',(int)DB::id()
            );

            return $token;
        });
    }


    public function pendingInvitations(
        int $userId
    ): array {
        if ($userId<1) return [];

        return DB::rows(
            'SELECT a.id AS assistant_id,
                    a.designer_id,
                    d.display_name,
                    i.expires_at
             FROM shop_assistant_invitations i
             JOIN shop_assistants a ON a.id=i.assistant_id
             JOIN designers d ON d.id=a.designer_id
             JOIN users u ON u.id=a.assistant_user_id
             JOIN users owner ON owner.id=d.user_id
             WHERE a.assistant_user_id=?
               AND a.status="pending"
               AND d.status="approved"
               AND u.status="active"
               AND owner.status="active"
               AND a.assistant_user_id<>d.user_id
               AND i.accepted_at IS NULL
               AND i.expires_at>NOW()
             ORDER BY i.expires_at,a.id',
            [$userId]
        );
    }

    private function pendingById(
        int $userId,
        int $assistantId
    ): ?array {
        return DB::row(
            'SELECT a.id AS assistant_id,
                    a.designer_id
             FROM shop_assistant_invitations i
             JOIN shop_assistants a ON a.id=i.assistant_id
             JOIN designers d ON d.id=a.designer_id
             JOIN users u ON u.id=a.assistant_user_id
             JOIN users owner ON owner.id=d.user_id
             WHERE a.id=?
               AND a.assistant_user_id=?
               AND a.status="pending"
               AND d.status="approved"
               AND u.status="active"
               AND owner.status="active"
               AND a.assistant_user_id<>d.user_id
               AND i.accepted_at IS NULL
               AND i.expires_at>NOW()
             LIMIT 1'.
             (DB::pdo()->inTransaction()?' FOR UPDATE':''),
            [$assistantId,$userId]
        );
    }

    public function acceptFromAccount(
        int $userId,
        int $assistantId
    ): int {
        $invitation=$this->pendingById(
            $userId,$assistantId
        );

        if (!$invitation) {
            throw new DomainException(
                'Invitation is invalid or expired.'
            );
        }

        $designerId=(int)$invitation['designer_id'];

        return $this->atomic(function () use (
            $userId,$assistantId,$designerId
        ) {
            $shop=$this->lockShop($designerId);

            $current=$this->pendingById(
                $userId,$assistantId
            );

            if (!$current ||
                (int)$current['designer_id']!==$designerId) {
                throw new DomainException(
                    'Invitation is no longer available.'
                );
            }

            DB::exec(
                'UPDATE shop_assistants
                 SET status=?,accepted_at=NOW()
                 WHERE id=? AND status=?',
                ['active',$assistantId,'pending']
            );

            DB::exec(
                'UPDATE shop_assistant_invitations
                 SET accepted_at=NOW()
                 WHERE assistant_id=?',
                [$assistantId]
            );

            $this->log(
                $designerId,$userId,
                'accepted',$assistantId
            );

            $this->notifyAccessChange(
                $designerId,(int)$shop['user_id'],
                'accepted','designer',(int)DB::id()
            );

            return $designerId;
        });
    }

    public function inspectInvitation(
        int $userId,
        string $token
    ): ?array {
        if (!preg_match('/^[a-f0-9]{64}$/D',$token)) {
            return null;
        }

        return DB::row(
            'SELECT a.id AS assistant_id,a.designer_id,
                    d.display_name,d.store_slug,i.expires_at
             FROM shop_assistant_invitations i
             JOIN shop_assistants a ON a.id=i.assistant_id
             JOIN designers d ON d.id=a.designer_id
             JOIN users u ON u.id=a.assistant_user_id
             JOIN users owner ON owner.id=d.user_id
             WHERE i.token_hash=?
               AND a.assistant_user_id=?
               AND a.status=?
               AND d.status=?
               AND u.status=?
               AND owner.status=?
               AND a.assistant_user_id<>d.user_id
               AND i.accepted_at IS NULL
               AND i.expires_at>NOW()
             LIMIT 1'.(DB::pdo()->inTransaction()?' FOR UPDATE':''),
            [
                hash('sha256',$token),$userId,
                'pending','approved','active','active'
            ]
        );
    }

    public function accept(
        int $userId,
        string $token
    ): int {
        $invitation = $this->inspectInvitation($userId,$token);

        if (!$invitation) {
            throw new DomainException(
                'Invitation is invalid or expired.'
            );
        }

        $designerId = (int)$invitation['designer_id'];

        return $this->atomic(function () use (
            $userId,$token,$designerId
        ) {
            $this->lockShop($designerId);

            $current = $this->inspectInvitation($userId,$token);

            if (!$current ||
                (int)$current['designer_id'] !== $designerId) {
                throw new DomainException(
                    'Invitation is no longer available.'
                );
            }

            $assistantId = (int)$current['assistant_id'];

            DB::exec(
                'UPDATE shop_assistants
                 SET status=?,accepted_at=NOW()
                 WHERE id=? AND status=?',
                ['active',$assistantId,'pending']
            );

            DB::exec(
                'UPDATE shop_assistant_invitations
                 SET accepted_at=NOW()
                 WHERE assistant_id=?',
                [$assistantId]
            );

            $this->log(
                $designerId,$userId,'accepted',$assistantId
            );

            $activityId=(int)DB::id();

            $owner=DB::row(
                'SELECT user_id FROM designers WHERE id=?',
                [$designerId]
            );

            $this->notifyAccessChange(
                $designerId,(int)$owner['user_id'],
                'accepted','designer',$activityId
            );

            return $designerId;
        });
    }

    public function updatePermissions(
        int $ownerId,
        int $designerId,
        int $assistantId,
        array $permissions
    ): void {
        $permissions = $this->normalizePermissions($permissions);

        $this->atomic(function () use (
            $ownerId,$designerId,$assistantId,$permissions
        ) {
            $this->lockOwner($ownerId,$designerId);

            $assistant = DB::row(
                'SELECT id,assistant_user_id,status
                 FROM shop_assistants
                 WHERE id=? AND designer_id=? FOR UPDATE',
                [$assistantId,$designerId]
            );

            if (!$assistant) {
                throw new DomainException('Assistant not found.');
            }

            $this->savePermissions($assistantId,$permissions);

            $this->log(
                $designerId,$ownerId,
                'permissions_updated',$assistantId,
                ['permissions'=>$permissions]
            );

            $activityId=(int)DB::id();

            $this->notifyAccessChange(
                $designerId,(int)$assistant['assistant_user_id'],
                'permissions_updated','system',$activityId
            );
        });
    }

    public function revoke(
        int $ownerId,
        int $designerId,
        int $assistantId
    ): void {
        $this->atomic(function () use (
            $ownerId,$designerId,$assistantId
        ) {
            $this->lockOwner($ownerId,$designerId);

            $assistant = DB::row(
                'SELECT id,assistant_user_id,status
                 FROM shop_assistants
                 WHERE id=? AND designer_id=? FOR UPDATE',
                [$assistantId,$designerId]
            );

            if (!$assistant) {
                throw new DomainException('Assistant not found.');
            }

            $this->log(
                $designerId,$ownerId,
                'revoked',$assistantId,
                ['assistant_user_id'=>
                    (int)$assistant['assistant_user_id'],
                 'previous_status'=>$assistant['status']]
            );

            $activityId=(int)DB::id();

            $this->notifyAccessChange(
                $designerId,(int)$assistant['assistant_user_id'],
                'revoked','system',$activityId
            );

            DB::exec(
                'DELETE FROM shop_assistants
                 WHERE id=? AND designer_id=?',
                [$assistantId,$designerId]
            );
        });
    }
}
