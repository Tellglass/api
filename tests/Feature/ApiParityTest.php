<?php

namespace Tests\Feature;

use App\Libraries\JwtService;
use App\Libraries\Uuid;
use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class ApiParityTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = '';

    protected function setUp(): void
    {
        parent::setUp();
        cache()->clean();
        service('currentUser')->clear();
        service('apiRequestContext')->reset();
    }

    public function testRootHealthMatchesGoOk(): void
    {
        $result = $this->get('health');
        $result->assertStatus(200);
        $result->assertJSONFragment(['status' => 'ok']);
        $result->assertHeader('X-Request-ID');
        $result->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function testApiV1HealthMatchesWorkerHealthy(): void
    {
        $result = $this->get('api/v1/health');
        $result->assertStatus(200);
        $result->assertJSONFragment(['status' => 'healthy']);
        $result->assertHeader('X-RateLimit-Limit');
    }

    public function testReadyOk(): void
    {
        $result = $this->get('ready');
        $result->assertStatus(200);
        $result->assertJSONFragment(['status' => 'ready']);
    }

    public function testJsonContentTypeRequiredOnPost(): void
    {
        $result = $this->withHeaders([
            'Content-Type' => 'text/plain',
        ])->post('api/v1/submissions', ['foo' => 'bar']);

        $result->assertStatus(415);
    }

    public function testCreateSubmissionAndStats(): void
    {
        $result = $this->withBodyFormat('json')->post('api/v1/submissions', [
            'type'    => 'email',
            'content' => 'Please verify your account immediately at http://evil.example',
        ]);
        $result->assertStatus(201);
        $result->assertJSONFragment(['type' => 'email']);

        $stats = $this->get('api/v1/stats');
        $stats->assertStatus(200);
        $body = json_decode($stats->response()->getBody(), true);
        $this->assertIsArray($body['statistics'] ?? null);
        $this->assertGreaterThanOrEqual(1, (int) ($body['statistics']['total_submissions'] ?? 0));
    }

    public function testLeaderboardEndpoint(): void
    {
        $result = $this->get('api/v1/leaderboard');
        $result->assertStatus(200);
        $body = json_decode($result->response()->getBody(), true);
        $this->assertArrayHasKey('leaderboard', $body);
    }

    public function testRegisterForcesResearcherAndLoginRequiresApproval(): void
    {
        $email = 'researcher_' . bin2hex(random_bytes(4)) . '@example.com';

        $reg = $this->withBodyFormat('json')->post('api/v1/auth/register', [
            'email'        => $email,
            'password'     => 'password123',
            'organization' => 'Tellglass Lab',
            'purpose'      => 'Building anti-phishing research tooling for open datasets.',
            'role'         => 'admin',
        ]);
        $reg->assertStatus(400);

        $reg = $this->withBodyFormat('json')->post('api/v1/auth/register', [
            'email'        => $email,
            'password'     => 'password123',
            'organization' => 'Tellglass Lab',
            'purpose'      => 'Building anti-phishing research tooling for open datasets.',
        ]);
        $reg->assertStatus(201);
        $reg->assertJSONFragment(['role' => 'researcher']);

        $login = $this->withBodyFormat('json')->post('api/v1/auth/login', [
            'email'    => $email,
            'password' => 'password123',
        ]);
        $login->assertStatus(403);
    }

    public function testLoginIssuesTokenAndRecordsApiToken(): void
    {
        $email = 'approved_' . bin2hex(random_bytes(4)) . '@example.com';
        $id    = Uuid::v4();
        $now   = gmdate('Y-m-d H:i:s');

        model(UserModel::class)->insert([
            'id'            => $id,
            'email'         => $email,
            'password_hash' => password_hash('password123', PASSWORD_BCRYPT),
            'role'          => 'researcher',
            'organization'  => 'Tellglass',
            'purpose'       => 'Research',
            'verified'      => 1,
            'approved'      => 1,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);

        $login = $this->withBodyFormat('json')->post('api/v1/auth/login', [
            'email'    => $email,
            'password' => 'password123',
        ]);
        $login->assertStatus(200);
        $body = json_decode($login->response()->getBody(), true);
        $this->assertNotEmpty($body['token'] ?? null);

        $db = db_connect();
        $count = $db->table('api_tokens')->where('user_id', $id)->countAllResults();
        $this->assertSame(1, $count);

        $protected = $this->withHeaders([
            'Authorization' => 'Bearer ' . $body['token'],
        ])->get('api/v1/submissions');
        $protected->assertStatus(200);
    }

    public function testJwtTtlDefaultsToSevenDays(): void
    {
        $jwt    = new JwtService('test-secret-that-is-long-enough-for-hs256', null);
        $issued = $jwt->issue([
            'user_id' => 'u1',
            'email'   => 'a@b.c',
            'role'    => 'researcher',
        ]);
        $exp = strtotime($issued['expires_at']);
        $this->assertNotFalse($exp);
        $this->assertGreaterThan(time() + 600000, $exp); // ~7 days
    }
}
