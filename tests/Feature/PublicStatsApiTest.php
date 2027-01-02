<?php

namespace Tests\Feature;

use App\Enums\PromoStatus;
use App\Models\ApiClient;
use App\Models\ApiKey;
use App\Models\ApiRequestLog;
use App\Models\ApiRequestLogArchive;
use App\Models\ApiService;
use App\Models\Client;
use App\Models\DocumentationSetting;
use App\Models\Promo;
use App\Models\Setting;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\PublicStatsService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Testing\TestResponse;
use Opis\JsonSchema\Validator as JsonSchemaValidator;
use RuntimeException;
use Tests\TestCase;

class PublicStatsApiTest extends TestCase
{
    private const COUNTER_KEYS = [
        'api_requests',
        'api_services',
        'api_clients',
        'api_keys',
        'documentation_pages',
        'published_promos',
        'languages',
    ];

    private const FAYCAST_STAT_KEYS = [
        'api_requests',
        'documentation_pages',
        'published_promos',
        'languages',
        'api_services',
        'api_clients',
        'api_keys',
    ];

    private const FAYCAST_ICONS = [
        'api_requests' => 'chart-bar',
        'documentation_pages' => 'document-text',
        'published_promos' => 'star',
        'languages' => 'language',
        'api_services' => 'squares-2x2',
        'api_clients' => 'users',
        'api_keys' => 'shield-check',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_stats_endpoint_is_public_and_returns_a_json_object_at_the_root(): void
    {
        $this->travelTo(CarbonImmutable::parse('2030-01-01 12:00:00', 'UTC'));
        SiteSetting::create(['site_name' => 'FayCast API']);

        $response = $this->requestStats();

        $response->assertOk();
        $response->assertHeaderMissing('Location');

        $this->assertSame(
            'application/json; charset=utf-8',
            $response->headers->get('Content-Type'),
        );

        $content = $response->getContent();
        $decoded = json_decode($content, false);

        $this->assertNotFalse($decoded, 'La réponse doit être un JSON valide.');
        $this->assertIsObject($decoded);
        $this->assertStringStartsWith('{', ltrim($content));
        $this->assertFalse(property_exists($decoded, 'data'));
        $this->assertFalse(property_exists($decoded, 'version'));
        $this->assertFalse(property_exists($decoded, 'stats'));
        $this->assertNotEmpty($response->json());

        $this->assertIsString($decoded->updated_at);
        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/',
            $decoded->updated_at,
        );

        $this->assertSame('FayCast API', $decoded->site->name);
        $this->assertSame('http://localhost', $decoded->site->url);
        $this->assertIsString($decoded->site->description);
        $this->assertNotSame('', trim($decoded->site->description));
        $this->assertStringNotContainsString('<', $decoded->site->name);
        $this->assertStringNotContainsString('<', $decoded->site->url);
        $this->assertStringNotContainsString('<', $decoded->site->description);

        $this->assertIsObject($decoded->site->descriptions);
        $this->assertSame(['fr', 'en', 'de'], array_keys((array) $decoded->site->descriptions));
        $this->assertFalse(property_exists($decoded->site->descriptions, 'ar'));

        foreach ((array) $decoded->site->descriptions as $locale => $description) {
            $this->assertIsString($description, $locale);
            $this->assertNotSame('', trim($description), $locale);
            $this->assertStringNotContainsString('<', $description, $locale);
        }

        foreach (self::COUNTER_KEYS as $key) {
            $this->assertIsInt($decoded->{$key}, $key);
            $this->assertGreaterThanOrEqual(0, $decoded->{$key}, $key);
        }

        $this->assertSame(3, $decoded->languages);
        $this->assertSame(count((array) $decoded->site->descriptions), $decoded->languages);
    }

    public function test_site_description_uses_the_french_editorial_text_within_the_portfolio_limit(): void
    {
        config(['app.locale' => 'en']);

        SiteSetting::create(['site_name' => 'FayCast API']);

        $response = $this->requestStats()->assertOk();
        $data = $response->json();

        $frenchDescription = __('app.public_stats.description', [], 'fr');

        $this->assertSame($frenchDescription, $data['site']['description']);
        $this->assertSame($frenchDescription, $data['site']['descriptions']['fr']);
        $this->assertLessThanOrEqual(200, mb_strlen($data['site']['description']));
        $this->assertStringContainsString('plateforme modulaire', $frenchDescription);

        foreach ($data['site']['descriptions'] as $locale => $description) {
            $this->assertLessThanOrEqual(200, mb_strlen($description), $locale);
            $this->assertStringNotContainsString('<', $description, $locale);
        }
    }

    public function test_stats_endpoint_returns_exact_counts_from_real_eligible_data(): void
    {
        $this->travelTo(CarbonImmutable::parse('2030-01-01 12:00:00', 'UTC'));

        $fixtures = $this->createStatsFixtures();

        $response = $this->requestStats()->assertOk();
        $data = $response->json();

        $this->assertSame(3, $data['api_requests']);
        $this->assertSame(2, $data['api_services']);
        $this->assertSame(2, $data['api_clients']);
        $this->assertSame(2, $data['api_keys']);
        $this->assertSame(2, $data['documentation_pages']);
        $this->assertSame(1, $data['published_promos']);
        $this->assertSame(3, $data['languages']);
        $this->assertSame('FayCast API', $data['site']['name']);
        $this->assertArrayNotHasKey('data', $data);

        $content = $response->getContent();

        foreach ([
            'owner-secret@example.test',
            'client-secret@example.test',
            'super-secret-value',
            'Active client',
            'Another active client',
            'Inactive client',
            $fixtures['key']->key_encrypted,
        ] as $secret) {
            $this->assertStringNotContainsString($secret, $content);
        }
    }

    public function test_updated_at_uses_the_latest_real_data_change_instead_of_the_request_time(): void
    {
        $this->travelTo(CarbonImmutable::parse('2030-01-01 10:00:00', 'UTC'));

        $user = User::factory()->create();
        SiteSetting::create(['site_name' => 'FayCast API']);

        Promo::create([
            'slug' => 'dated-promo',
            'title' => ['fr' => 'Promo'],
            'content' => ['fr' => 'Contenu'],
            'status' => PromoStatus::PUBLISHED,
            'created_by' => $user->id,
        ]);

        $this->travelTo(CarbonImmutable::parse('2030-01-01 12:00:00', 'UTC'));

        $response = $this->requestStats()->assertOk();

        $this->assertSame('2030-01-01T10:00:00+00:00', $response->json('updated_at'));
        $this->assertDatabaseHas('api_request_logs', ['path' => 'api/v1/stats']);
    }

    public function test_stats_response_is_cached_for_five_minutes(): void
    {
        $this->travelTo(CarbonImmutable::parse('2030-01-01 12:00:00', 'UTC'));

        SiteSetting::create(['site_name' => 'FayCast API']);

        $this->requestStats()->assertOk()->assertJson(['published_promos' => 0]);
        $this->assertTrue(Cache::has(PublicStatsService::CACHE_KEY));

        $user = User::factory()->create();

        Promo::create([
            'slug' => 'late-promo',
            'title' => ['fr' => 'Promo tardive'],
            'content' => ['fr' => 'Contenu'],
            'status' => PromoStatus::PUBLISHED,
            'created_by' => $user->id,
        ]);

        // Le cache de 5 minutes ne doit pas encore voir la nouvelle promo.
        $this->requestStats()->assertOk()->assertJson(['published_promos' => 0]);

        $this->travelTo(CarbonImmutable::parse('2030-01-01 12:06:00', 'UTC'));

        $this->requestStats()->assertOk()->assertJson(['published_promos' => 1]);
    }

    public function test_stats_endpoint_returns_json_500_when_the_service_throws(): void
    {
        $this->mock(PublicStatsService::class, function ($mock): void {
            $mock->shouldReceive('get')->once()->andThrow(
                new RuntimeException('internal database credentials'),
            );
        });

        $response = $this->requestStats();

        $response->assertStatus(500);

        $this->assertSame(
            'application/json; charset=utf-8',
            $response->headers->get('Content-Type'),
        );

        $response->assertExactJson([
            'error' => 'stats_unavailable',
            'message' => 'Statistics are temporarily unavailable.',
        ]);

        $this->assertStringNotContainsString('internal database credentials', $response->getContent());
    }

    public function test_stats_endpoint_returns_json_500_when_the_payload_is_empty(): void
    {
        $this->mock(PublicStatsService::class, function ($mock): void {
            $mock->shouldReceive('get')->once()->andReturn([]);
        });

        $response = $this->requestStats();

        $response->assertStatus(500);

        $this->assertSame(
            'application/json; charset=utf-8',
            $response->headers->get('Content-Type'),
        );

        $response->assertExactJson([
            'error' => 'stats_unavailable',
            'message' => 'Statistics are temporarily unavailable.',
        ]);
    }

    public function test_faycast_stats_endpoint_returns_the_v1_envelope_with_prioritized_metadata(): void
    {
        $this->travelTo(CarbonImmutable::parse('2030-01-01 10:00:00', 'UTC'));

        $fixtures = $this->createStatsFixtures();

        $this->travelTo(CarbonImmutable::parse('2030-01-01 12:00:00', 'UTC'));

        $response = $this->requestFaycastStats();

        $response->assertOk();
        $response->assertHeaderMissing('Location');

        $this->assertSame(
            'application/json; charset=utf-8',
            $response->headers->get('Content-Type'),
        );

        $content = $response->getContent();
        $decoded = json_decode($content, false);

        $this->assertNotFalse($decoded, 'La réponse doit être un JSON valide.');
        $this->assertIsObject($decoded);
        $this->assertFalse(property_exists($decoded, 'data'));
        $this->assertFalse(property_exists($decoded, 'api_requests'));
        $this->assertSame(['version', 'updated_at', 'site', 'stats'], array_keys((array) $decoded));
        $this->assertSame('1.0', $decoded->version);
        $this->assertSame('2030-01-01T10:00:00+00:00', $decoded->updated_at);
        $this->assertSame('FayCast API', $decoded->site->name);
        $this->assertSame('http://localhost', $decoded->site->url);
        $this->assertSame(['fr', 'en', 'de'], array_keys((array) $decoded->site->descriptions));
        $this->assertFalse(property_exists($decoded->site->descriptions, 'ar'));

        $this->assertIsObject($decoded->stats);
        $this->assertSame(self::FAYCAST_STAT_KEYS, array_keys((array) $decoded->stats));
        $this->assertCount(7, (array) $decoded->stats);

        $expectedValues = [
            'api_requests' => 3,
            'documentation_pages' => 2,
            'published_promos' => 1,
            'languages' => 3,
            'api_services' => 2,
            'api_clients' => 2,
            'api_keys' => 2,
        ];

        foreach (self::FAYCAST_STAT_KEYS as $index => $key) {
            $stat = $decoded->stats->{$key};

            $this->assertIsObject($stat, $key);
            $this->assertSame($expectedValues[$key], $stat->value, $key);
            $this->assertIsInt($stat->value, $key);
            $this->assertSame('integer', $stat->type, $key);
            $this->assertSame('counter', $stat->format, $key);
            $this->assertSame($index + 1, $stat->priority, $key);
            $this->assertSame(self::FAYCAST_ICONS[$key], $stat->icon, $key);
            $this->assertIsObject($stat->labels, $key);
            $this->assertSame(['fr', 'en', 'de'], array_keys((array) $stat->labels), $key);
            $this->assertFalse(property_exists($stat->labels, 'ar'), $key);

            foreach ((array) $stat->labels as $locale => $label) {
                $this->assertIsString($label, $key.'.'.$locale);
                $this->assertNotSame('', trim($label), $key.'.'.$locale);
                $this->assertLessThanOrEqual(80, mb_strlen($label), $key.'.'.$locale);
                $this->assertStringNotContainsString('<', $label, $key.'.'.$locale);
            }
        }

        $this->assertSame('Requêtes API', $decoded->stats->api_requests->labels->fr);
        $this->assertSame('Clés API', $decoded->stats->api_keys->labels->fr);

        foreach ([
            'owner-secret@example.test',
            'client-secret@example.test',
            'super-secret-value',
            'Active client',
            'Another active client',
            'Inactive client',
            $fixtures['key']->key_encrypted,
        ] as $secret) {
            $this->assertStringNotContainsString($secret, $content);
        }
    }

    public function test_faycast_stats_response_matches_the_official_json_schema_and_keeps_zero_counters(): void
    {
        $this->travelTo(CarbonImmutable::parse('2030-01-01 12:00:00', 'UTC'));
        SiteSetting::create(['site_name' => 'FayCast API']);

        $response = $this->requestFaycastStats()->assertOk();

        $schema = json_decode(
            (string) file_get_contents(base_path('tests/Fixtures/faycast-stats-v1.json')),
            false,
            512,
            JSON_THROW_ON_ERROR,
        );

        $payload = json_decode(
            $response->getContent(),
            false,
            512,
            JSON_THROW_ON_ERROR,
        );

        $validator = new JsonSchemaValidator;
        $result = $validator->validate($payload, $schema);

        $this->assertFalse(
            $result->hasError(),
            'La réponse /api/v2/stats doit respecter le JSON Schema FayCast Stats v1.',
        );

        $data = $response->json();

        foreach (self::FAYCAST_STAT_KEYS as $key) {
            $this->assertArrayHasKey($key, $data['stats'], $key);
        }

        $this->assertSame(0, $data['stats']['api_requests']['value']);
        $this->assertSame(0, $data['stats']['documentation_pages']['value']);
        $this->assertSame(0, $data['stats']['published_promos']['value']);
        $this->assertSame(0, $data['stats']['api_services']['value']);
        $this->assertSame(0, $data['stats']['api_clients']['value']);
        $this->assertSame(0, $data['stats']['api_keys']['value']);
        $this->assertSame(3, $data['stats']['languages']['value']);
    }

    public function test_faycast_stats_response_is_cached_for_five_minutes(): void
    {
        $this->travelTo(CarbonImmutable::parse('2030-01-01 12:00:00', 'UTC'));

        SiteSetting::create(['site_name' => 'FayCast API']);

        $this->requestFaycastStats()
            ->assertOk()
            ->assertJsonPath('stats.published_promos.value', 0);

        $this->assertTrue(Cache::has(PublicStatsService::FAYCAST_CACHE_KEY));
        $this->assertFalse(Cache::has(PublicStatsService::CACHE_KEY));

        $user = User::factory()->create();

        Promo::create([
            'slug' => 'late-promo',
            'title' => ['fr' => 'Promo tardive'],
            'content' => ['fr' => 'Contenu'],
            'status' => PromoStatus::PUBLISHED,
            'created_by' => $user->id,
        ]);

        $this->requestFaycastStats()
            ->assertOk()
            ->assertJsonPath('stats.published_promos.value', 0);

        $this->travelTo(CarbonImmutable::parse('2030-01-01 12:06:00', 'UTC'));

        $this->requestFaycastStats()
            ->assertOk()
            ->assertJsonPath('stats.published_promos.value', 1);
    }

    public function test_faycast_stats_endpoint_returns_json_500_when_the_service_throws(): void
    {
        $this->mock(PublicStatsService::class, function ($mock): void {
            $mock->shouldReceive('getFaycast')->once()->andThrow(
                new RuntimeException('internal database credentials'),
            );
        });

        $response = $this->requestFaycastStats();

        $response->assertStatus(500);

        $this->assertSame(
            'application/json; charset=utf-8',
            $response->headers->get('Content-Type'),
        );

        $response->assertExactJson([
            'error' => 'stats_unavailable',
            'message' => 'Statistics are temporarily unavailable.',
        ]);

        $this->assertStringNotContainsString('internal database credentials', $response->getContent());
    }

    public function test_faycast_stats_endpoint_returns_json_500_when_the_payload_is_empty(): void
    {
        $this->mock(PublicStatsService::class, function ($mock): void {
            $mock->shouldReceive('getFaycast')->once()->andReturn([
                'version' => '1.0',
                'stats' => [],
            ]);
        });

        $response = $this->requestFaycastStats();

        $response->assertStatus(500);

        $this->assertSame(
            'application/json; charset=utf-8',
            $response->headers->get('Content-Type'),
        );

        $response->assertExactJson([
            'error' => 'stats_unavailable',
            'message' => 'Statistics are temporarily unavailable.',
        ]);
    }

    private function requestStats(): TestResponse
    {
        return $this->withHeaders([
            'Accept' => 'application/json',
        ])->get('/api/v1/stats');
    }

    private function requestFaycastStats(): TestResponse
    {
        return $this->withHeaders([
            'Accept' => 'application/json',
        ])->get('/api/v2/stats');
    }

    /**
     * @return array{key: ApiKey}
     */
    private function createStatsFixtures(): array
    {
        $user = User::factory()->create(['email' => 'owner-secret@example.test']);
        $client = Client::factory()->create(['email' => 'client-secret@example.test']);

        SiteSetting::create(['site_name' => 'FayCast API']);
        Setting::create([
            'key' => 'secret_marker',
            'value' => 'super-secret-value',
            'type' => 'string',
        ]);

        ApiService::create([
            'key' => 'active-service-one',
            'name' => 'Service One',
            'label' => 'Service One',
            'is_active' => true,
        ]);
        ApiService::create([
            'key' => 'active-service-two',
            'name' => 'Service Two',
            'label' => 'Service Two',
            'is_active' => true,
        ]);
        ApiService::create([
            'key' => 'inactive-service',
            'name' => 'Service Three',
            'label' => 'Service Three',
            'is_active' => false,
        ]);

        $activeClient = ApiClient::factory()->create([
            'name' => 'Active client',
            'is_active' => true,
            'client_id' => $client->id,
        ]);
        ApiClient::factory()->create([
            'name' => 'Another active client',
            'is_active' => true,
        ]);
        $inactiveClient = ApiClient::factory()->create([
            'name' => 'Inactive client',
            'is_active' => false,
        ]);

        $makeKey = function (array $attributes = []) use ($activeClient): ApiKey {
            return ApiKey::factory()->create(array_merge([
                'api_client_id' => $activeClient->id,
                'is_active' => true,
                'starts_at' => now()->subDay(),
                'expires_at' => now()->addDay(),
            ], $attributes));
        };

        $countedKey = $makeKey();
        $makeKey(['starts_at' => null, 'expires_at' => null]);
        $makeKey(['is_active' => false]);
        $makeKey(['expires_at' => now()->subDay()]);
        $makeKey(['starts_at' => now()->addDay()]);
        $makeKey(['api_client_id' => $inactiveClient->id]);

        ApiRequestLog::factory()->create([
            'path' => 'api/v1/users',
            'created_at' => now()->subMinutes(10),
        ]);
        ApiRequestLog::factory()->create([
            'path' => 'api/v1/promos',
            'created_at' => now()->subMinutes(5),
        ]);
        ApiRequestLog::factory()->create([
            'path' => 'api/v1/stats',
            'created_at' => now(),
        ]);
        ApiRequestLog::factory()->create([
            'path' => 'api/v2/stats',
            'created_at' => now(),
        ]);

        ApiRequestLogArchive::create([
            'method' => 'GET',
            'path' => 'api/v1/legacy',
            'status_code' => 200,
            'ip' => '127.0.0.1',
            'created_at' => now()->subDays(2),
        ]);
        ApiRequestLogArchive::create([
            'method' => 'GET',
            'path' => 'api/v1/stats',
            'status_code' => 200,
            'ip' => '127.0.0.1',
            'created_at' => now(),
        ]);
        ApiRequestLogArchive::create([
            'method' => 'GET',
            'path' => 'api/v2/stats',
            'status_code' => 200,
            'ip' => '127.0.0.1',
            'created_at' => now(),
        ]);

        DocumentationSetting::create([
            'doc_name' => 'readme',
            'path' => '/README.md',
            'is_visible' => true,
        ]);
        DocumentationSetting::create([
            'doc_name' => 'api',
            'path' => '/docs/API.md',
            'is_visible' => true,
        ]);
        DocumentationSetting::create([
            'doc_name' => 'hidden',
            'path' => '/docs/HIDDEN.md',
            'is_visible' => false,
        ]);

        Promo::create([
            'slug' => 'published-promo',
            'title' => ['fr' => 'Promo publiée', 'en' => 'Published promo'],
            'content' => ['fr' => 'Contenu', 'en' => 'Content'],
            'status' => PromoStatus::PUBLISHED,
            'created_by' => $user->id,
        ]);
        Promo::create([
            'slug' => 'draft-promo',
            'title' => ['fr' => 'Brouillon'],
            'content' => ['fr' => 'Contenu'],
            'status' => PromoStatus::DRAFT,
            'created_by' => $user->id,
        ]);

        return ['key' => $countedKey];
    }
}
