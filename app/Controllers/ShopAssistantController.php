<?php

namespace App\Controllers;

use App\Core\Database as DB;
use App\Core\Helpers as H;
use App\Services\ShopAssistantService;
use App\Services\ShopAssistantInvitationService;
use DomainException;

final class ShopAssistantController
{
    public const ENABLED = false;

    private function protect(): void
    {
        if (!self::ENABLED) H::abort(404);

        header('Cache-Control: no-store, private');
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow');
    }

    private function owner(): array
    {
        $this->protect();
        H::requireLogin();

        $shop = DB::row(
            'SELECT id,display_name,store_slug
             FROM designers
             WHERE user_id=? AND status=? LIMIT 1',
            [(int)H::user()['id'],'approved']
        );

        if (!$shop) H::abort(403);

        return $shop;
    }

    private function permissions(): array
    {
        $permissions = $_POST['permissions'] ?? [];

        if (!is_array($permissions)) {
            throw new DomainException('Invalid permissions.');
        }

        foreach ($permissions as $permission) {
            if (!is_string($permission) ||
                !(new ShopAssistantService())->validPermission($permission)) {
                throw new DomainException('Invalid permission selection.');
            }
        }

        return array_values(array_unique($permissions));
    }

    public function index(): void
    {
        $shop = $this->owner();
        $designerId = (int)$shop['id'];
        $ownerId = (int)H::user()['id'];

        $assistants = DB::rows(
            'SELECT a.id,a.slot,a.status,u.name,u.email,
                    i.expires_at,
                    CASE WHEN a.status="pending"
                         AND i.expires_at<=NOW()
                    THEN 1 ELSE 0 END AS expired
             FROM shop_assistants a
             JOIN users u ON u.id=a.assistant_user_id
             LEFT JOIN shop_assistant_invitations i
               ON i.assistant_id=a.id
             WHERE a.designer_id=?
             ORDER BY a.slot',
            [$designerId]
        );

        foreach ($assistants as &$assistant) {
            $assistant['permissions'] = array_column(
                DB::rows(
                    'SELECT permission_key
                     FROM shop_assistant_permissions
                     WHERE assistant_id=?',
                    [(int)$assistant['id']]
                ),
                'permission_key'
            );
        }
        unset($assistant);

        $used = count(array_filter(
            $assistants,
            fn($a)=>!(int)$a['expired']
        ));

        $saved = $_SESSION['shop_assistant_new_link'] ?? null;
        unset($_SESSION['shop_assistant_new_link']);

        $inviteUrl = '';

        if (is_array($saved)
            && (int)$saved['owner_id']===$ownerId
            && (int)$saved['designer_id']===$designerId
            && preg_match('/^[a-f0-9]{64}$/D',$saved['token'])) {
            $inviteUrl = H::baseUrl().
                '/dashboard/shop-assistant-invite/'.$saved['token'];
        }

        $activityPage=max(1,min(
            100000,(int)($_GET['activity_page']??1)
        ));

        $activityCount=(int)(DB::row(
            'SELECT COUNT(*) c
             FROM shop_assistant_activity_logs
             WHERE designer_id=?',
            [$designerId]
        )['c']??0);

        $activityPages=max(1,(int)ceil($activityCount/30));
        $activityPage=min($activityPage,$activityPages);
        $activityOffset=($activityPage-1)*30;

        $activity=DB::rows(
            'SELECT l.id,l.action,l.entity_type,l.entity_id,
                    l.created_at,l.actor_user_id,
                    u.name AS actor_name,
                    p.title AS product_title
             FROM shop_assistant_activity_logs l
             LEFT JOIN users u ON u.id=l.actor_user_id
             LEFT JOIN products p ON p.id=l.entity_id
                 AND l.entity_type="product"
                 AND p.designer_id=l.designer_id
             WHERE l.designer_id=?
             ORDER BY l.created_at DESC,l.id DESC
             LIMIT 30 OFFSET '.$activityOffset,
            [$designerId]
        );

        $permissions = ShopAssistantService::PERMISSIONS;
        $meta = [
            'title'=>'Shop Assistants',
            'robots'=>'noindex,nofollow'
        ];

        H::view('seller/shop_assistants',compact(
            'shop','assistants','used','permissions','inviteUrl','meta',
            'activity','activityCount',
            'activityPage','activityPages'
        ));
    }

    public function invite(): void
    {
        $shop = $this->owner();
        H::verifyCsrf();

        try {
            if (!is_string($_POST['email']??null)) {
                throw new DomainException('Enter a valid email address.');
            }

            $token = (new ShopAssistantInvitationService())->invite(
                (int)H::user()['id'],
                (int)$shop['id'],
                (string)($_POST['email'] ?? ''),
                $this->permissions()
            );

            $_SESSION['shop_assistant_new_link'] = [
                'owner_id'=>(int)H::user()['id'],
                'designer_id'=>(int)$shop['id'],
                'token'=>$token
            ];

            H::flash('success','Invitation created. Copy the link below.');
        } catch (DomainException $e) {
            H::flash('error',$e->getMessage());
        }

        H::redirect('/seller/shop-assistants');
    }

    public function update($id): void
    {
        $shop = $this->owner();
        H::verifyCsrf();

        if (!ctype_digit((string)$id) || (int)$id<1) {
            H::abort(404);
        }

        try {
            (new ShopAssistantInvitationService())->updatePermissions(
                (int)H::user()['id'],
                (int)$shop['id'],
                (int)$id,
                $this->permissions()
            );

            H::flash('success','Assistant permissions updated.');
        } catch (DomainException $e) {
            H::flash('error',$e->getMessage());
        }

        H::redirect('/seller/shop-assistants');
    }

    public function revoke($id): void
    {
        $shop = $this->owner();
        H::verifyCsrf();

        if (!ctype_digit((string)$id) || (int)$id<1) {
            H::abort(404);
        }

        try {
            (new ShopAssistantInvitationService())->revoke(
                (int)H::user()['id'],
                (int)$shop['id'],
                (int)$id
            );

            H::flash('success','Assistant access removed.');
        } catch (DomainException $e) {
            H::flash('error',$e->getMessage());
        }

        H::redirect('/seller/shop-assistants');
    }

    private function recipient(string $token): array
    {
        $this->protect();

        if (!preg_match('/^[a-f0-9]{64}$/D',$token)) {
            H::abort(404);
        }

        if (!H::user()) {
            $_SESSION['after_login_redirect'] =
                '/dashboard/shop-assistant-invite/'.$token;

            H::redirect('/login');
        }

        H::requireLogin();

        $invitation = (new ShopAssistantInvitationService())
            ->inspectInvitation((int)H::user()['id'],$token);

        if (!$invitation) H::abort(404);

        return $invitation;
    }

    public function invitation($token): void
    {
        $invitation = $this->recipient((string)$token);

        $selected = array_column(
            DB::rows(
                'SELECT permission_key
                 FROM shop_assistant_permissions
                 WHERE assistant_id=?',
                [(int)$invitation['assistant_id']]
            ),
            'permission_key'
        );

        $permissions = ShopAssistantService::PERMISSIONS;

        $meta = [
            'title'=>'Shop Assistant Invitation',
            'robots'=>'noindex,nofollow',
            'canonical'=>H::canonical('/dashboard')
        ];

        H::view('seller/shop_assistant_invite',compact(
            'invitation','selected','permissions','meta'
        ));
    }

    public function accept($token): void
    {
        $this->recipient((string)$token);
        H::verifyCsrf();

        try {
            $designerId = (new ShopAssistantInvitationService())->accept(
                (int)H::user()['id'],
                (string)$token
            );

            H::flash('success','Shop Assistant invitation accepted.');
            H::redirect('/dashboard/shop-assistant/'.(int)$designerId);
        } catch (DomainException $e) {
            H::flash('error',$e->getMessage());
        }

        H::redirect('/dashboard');
    }
}
