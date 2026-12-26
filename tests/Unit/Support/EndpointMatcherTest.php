<?php

namespace Tests\Unit\Support;

use App\Support\EndpointMatcher;
use PHPUnit\Framework\TestCase;

class EndpointMatcherTest extends TestCase
{
    public function test_empty_patterns_allow_every_endpoint(): void
    {
        $this->assertTrue(EndpointMatcher::matches(null, 'api/v1/ai/models'));
        $this->assertTrue(EndpointMatcher::matches([], 'api/v1/ai/models'));
    }

    public function test_exact_endpoint_matches(): void
    {
        $this->assertTrue(EndpointMatcher::matches(['api/v1/ai/generate'], 'api/v1/ai/generate'));
        $this->assertFalse(EndpointMatcher::matches(['api/v1/ai/generate'], 'api/v1/ai/models'));
    }

    public function test_wildcard_matches_the_expected_path_only(): void
    {
        $this->assertTrue(EndpointMatcher::matches(['api/v1/ai/*'], 'api/v1/ai/generate'));
        $this->assertTrue(EndpointMatcher::matches(['api/v1/ai/*'], 'api/v1/ai/models'));
        $this->assertFalse(EndpointMatcher::matches(['api/v1/ai/*'], 'api/v1/aiXgenerate'));
        $this->assertFalse(EndpointMatcher::matches(['api/v1/ai/*'], 'api/v1/payments/charge'));
    }

    public function test_leading_slashes_are_normalized(): void
    {
        $this->assertTrue(EndpointMatcher::matches(['/api/v1/ai/*'], '/api/v1/ai/models'));
    }
}
