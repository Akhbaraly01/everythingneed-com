<?php

namespace Modules\Merchant\Services;

use Core\Services\Contracts\AuditServiceInterface;
use Core\Services\PermissionService;
use Modules\Merchant\Entities\MerchantProfile;

class MerchantProfileService
{
    public function __construct(
        private AuditServiceInterface $audit,
        private PermissionService $permissions,
    ) {}

    public function store(string $userId, array $data): array
    {
        $existing = MerchantProfile::where('user_id', $userId)->first();
        if ($existing) {
            return ['ok' => false, 'error' => 'Merchant profile already exists'];
        }

        $profile = MerchantProfile::create([
            'user_id' => $userId,
            'business_name' => $data['business_name'],
            'business_type' => $data['business_type'] ?? 'retailer',
            'verification_status' => 'pending',
            'pricing_group' => $data['pricing_group'] ?? null,
            'tax_id' => $data['tax_id'] ?? null,
            'contact_name' => $data['contact_name'] ?? null,
            'contact_email' => $data['contact_email'] ?? null,
            'contact_phone' => $data['contact_phone'] ?? null,
            'website' => $data['website'] ?? null,
            'address' => $data['address'] ?? null,
            'notes' => null,
        ]);

        $this->permissions->assignRole($userId, 'merchant');

        $this->audit->log([
            'action' => 'merchant.profile.created',
            'entity_type' => 'merchant_profile',
            'entity_id' => $profile->getKey(),
            'performed_by' => $userId,
            'new_values' => ['business_name' => $data['business_name'], 'business_type' => $data['business_type'] ?? 'retailer'],
        ]);

        return ['ok' => true, 'profile' => $profile->fresh()];
    }

    public function update(string $userId, array $data): array
    {
        $profile = MerchantProfile::where('user_id', $userId)->first();
        if (! $profile) {
            return ['ok' => false, 'error' => 'Merchant profile not found'];
        }
        $updatable = ['business_name', 'business_type', 'pricing_group', 'tax_id', 'contact_name', 'contact_email', 'contact_phone', 'website', 'address', 'notes'];
        $changes = [];
        foreach ($updatable as $field) {
            if (array_key_exists($field, $data)) {
                $changes[$field] = $data[$field];
                $profile->{$field} = $data[$field];
            }
        }
        $profile->save();
        $this->audit->log([
            'action' => 'merchant.profile.updated',
            'entity_type' => 'merchant_profile',
            'entity_id' => $profile->getKey(),
            'performed_by' => $userId,
            'new_values' => $changes,
        ]);
        return ['ok' => true, 'profile' => $profile->fresh()];
    }

    public function verify(string $userId, string $adminId): array
    {
        $profile = MerchantProfile::where('user_id', $userId)->first();
        if (! $profile) {
            return ['ok' => false, 'error' => 'Merchant profile not found'];
        }
        $profile->update(['verification_status' => 'verified']);
        $this->permissions->assignRole($userId, 'merchant');
        $this->audit->log([
            'action' => 'merchant.profile.verified',
            'entity_type' => 'merchant_profile',
            'entity_id' => $profile->getKey(),
            'performed_by' => $adminId,
            'new_values' => ['verification_status' => 'verified'],
        ]);
        return ['ok' => true, 'profile' => $profile->fresh()];
    }

    public function suspend(string $userId, string $adminId): array
    {
        $profile = MerchantProfile::where('user_id', $userId)->first();
        if (! $profile) {
            return ['ok' => false, 'error' => 'Merchant profile not found'];
        }
        $profile->update(['verification_status' => 'suspended']);
        $this->audit->log([
            'action' => 'merchant.profile.suspended',
            'entity_type' => 'merchant_profile',
            'entity_id' => $profile->getKey(),
            'performed_by' => $adminId,
            'new_values' => ['verification_status' => 'suspended'],
        ]);
        return ['ok' => true, 'profile' => $profile->fresh()];
    }
}
