<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RootUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class RootUserSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['magicor.root' => ['email' => 'Root@Example.TEST', 'password' => 'root-password', 'referral_code' => 'MAGICOR-ROOT-001']]);
    }

    public function test_it_creates_the_root_account_without_a_sponsor(): void
    {
        $this->seed(RootUserSeeder::class);

        $root = User::where('role', UserRole::Root->value)->sole();
        $this->assertNull($root->sponsor_id);
        $this->assertSame('MAGICOR-ROOT-001', $root->referral_code);
        $this->assertSame('root@example.test', $root->email);
        $this->assertTrue(Hash::check('root-password', $root->password));
        $this->assertTrue($root->isActivated());
        $this->assertFalse($root->isSuperAdmin());
    }

    public function test_running_it_again_changes_nothing(): void
    {
        $this->seed(RootUserSeeder::class);
        $before = User::sole()->getAttributes();

        config(['magicor.root' => ['email' => 'other@example.test', 'password' => 'other-password', 'referral_code' => 'OTHER-CODE']]);
        $this->seed(RootUserSeeder::class);

        $this->assertSame($before, User::sole()->getAttributes());
    }

    /**
     * @return array<string, array{string, ?string, string}>
     */
    public static function badSettings(): array
    {
        return [
            'no email' => ['email', null, 'MAGICOR_ROOT_EMAIL is missing or invalid'],
            'bad email' => ['email', 'root', 'MAGICOR_ROOT_EMAIL is missing or invalid'],
            'short password' => ['password', 'short', 'at least 8 characters'],
            'bad code' => ['referral_code', 'x y', 'MAGICOR_ROOT_REFERRAL_CODE'],
        ];
    }

    #[DataProvider('badSettings')]
    public function test_missing_or_invalid_settings_fail_clearly(string $key, ?string $value, string $message): void
    {
        config(["magicor.root.{$key}" => $value]);

        try {
            $this->seed(RootUserSeeder::class);
            $this->fail('Expected the seeder to fail');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }

        $this->assertSame(0, User::count());
    }
}
