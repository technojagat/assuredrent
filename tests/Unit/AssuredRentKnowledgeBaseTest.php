<?php

namespace Tests\Unit;

use App\Services\AssuredRentKnowledgeBase;
use Tests\TestCase;

class AssuredRentKnowledgeBaseTest extends TestCase
{
    public function test_it_retrieves_the_background_check_sop(): void
    {
        $matches = app(AssuredRentKnowledgeBase::class)
            ->retrieve('How do I complete a background check?', 'landlord');

        $this->assertNotEmpty($matches);
        $this->assertSame('Complete a background check', $matches[0]['title']);
        $this->assertStringContainsString('Pay $… to Proceed', $matches[0]['content']);
    }

    public function test_it_prioritizes_tenant_application_instructions(): void
    {
        $matches = app(AssuredRentKnowledgeBase::class)
            ->retrieve('How can I apply for a property?', 'tenant');

        $this->assertNotEmpty($matches);
        $this->assertSame('Apply for a property', $matches[0]['title']);
    }
}
