<?php

namespace App\Services;

use App\Core\Database as DB;
use DomainException;

final class ShopAssistantProductPolicy
{
    public function requiredPermissions(
        string $operation
    ): array {
        return match ($operation) {
            'list' => ['products.view'],
            'create' => ['products.create'],
            'edit' => ['products.edit'],
            'upload' => ['products.upload'],
            'price' => ['products.pricing'],
            'publish' => ['products.publish'],
            'unpublish' => ['products.publish'],
            'archive' => ['products.archive'],
            'restore' => ['products.archive'],
            'delete' => ['products.delete'],
            'sale' => ['products.sales'],
            'section' => ['products.edit','store.sections'],
            'feature' => ['store.info'],
            default => throw new DomainException(
                'Unsupported assistant operation.'
            )
        };
    }

    public function allows(
        int $actorId,
        int $designerId,
        string $operation
    ): bool {
        try {
            $required = $this->requiredPermissions($operation);
        } catch (DomainException $error) {
            return false;
        }

        $security = new ShopAssistantService();

        foreach ($required as $permission) {
            if (!$security->can(
                $actorId,$designerId,$permission
            )) {
                return false;
            }
        }

        return true;
    }

    public function requireOperation(
        int $actorId,
        int $designerId,
        string $operation
    ): void {
        if (!$this->allows(
            $actorId,$designerId,$operation
        )) {
            throw new DomainException(
                'This assistant operation is not permitted.'
            );
        }
    }

    public function product(
        int $actorId,
        int $designerId,
        int $productId,
        string $operation
    ): array {
        $this->requireOperation(
            $actorId,$designerId,$operation
        );

        if ($productId < 1) {
            throw new DomainException('Product not found.');
        }

        $product = DB::row(
            'SELECT id,designer_id,title,status,
                    short_description,description,price,
                    category_id,store_section_id,
                    seo_title,seo_description,
                    ai_disclosure,is_hand_drawn,
                    extra_protection_watermark,
                    fulfillment_type,
                    manual_delivery_instructions,
                    commercial_license_enabled,
                    commercial_license_price,
                    pod_allowed,
                    scheduled_publish_at,
                    publication_timezone
             FROM products
             WHERE id=? AND designer_id=?
             LIMIT 1',
            [$productId,$designerId]
        );

        if (!$product) {
            throw new DomainException('Product not found.');
        }

        return $product;
    }

    public function editableFields(): array
    {
        return [
            'title',
            'short_description',
            'description',
            'category_id',
            'tags',
            'ai_disclosure',
            'is_hand_drawn',
            'seo_title',
            'seo_description'
        ];
    }

    public function pricingFields(): array
    {
        return [
            'price',
            'license_enabled',
            'license_price',
            'license_description',
            'commercial_license_enabled',
            'commercial_license_price',
            'pod_allowed'
        ];
    }

    public function uploadFields(): array
    {
        return [
            'preview_images',
            'product_files',
            'preview_alt',
            'preview_sort',
            'delete_image',
            'delete_file',
            'regenerate_image',
            'save_image_order',
            'image_order',
            'extra_protection_watermark',
            'fulfillment_type',
            'manual_delivery_instructions'
        ];
    }

    public function publicationFields(): array
    {
        return [
            'publish_mode',
            'publication_timezone',
            'scheduled_local'
        ];
    }

    public function validateFields(
        array $submitted,
        array $allowed
    ): void {
        foreach (array_keys($submitted) as $field) {
            if (!in_array($field,$allowed,true)) {
                throw new DomainException(
                    'Unauthorized product field.'
                );
            }
        }
    }
}
