<?php

namespace Tests\Unit\Identity;

use App\Services\Identity\ProfileAuditService;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ProfileAuditServiceTest extends TestCase
{
    public function test_audit_records_only_allowed_field_names(): void
    {
        Log::shouldReceive('info')
            ->once()
            ->withArgs(function ($event, $context) {
                return $event === 'identity.profile.changed'
                    && $context['actor_id'] === 7
                    && $context['fields'] === ['name'];
            });

        (new ProfileAuditService())->record(7, [
            'name',
            'password',
            'email',
        ]);
    }
}
