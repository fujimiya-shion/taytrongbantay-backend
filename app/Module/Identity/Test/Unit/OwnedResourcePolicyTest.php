<?php

declare(strict_types=1);

namespace App\Module\Identity\Test\Unit;

use App\Module\Admin\Domain\Model\Admin;
use App\Module\Admin\Infrastructure\Seeder\AdminRoleSeeder;
use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use App\Shared\Policy\OwnedResourcePolicy;
use App\Shared\Security\PasswordHasher;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Ma trận quyền theo loại tài khoản (US-02.07, BRD mục 2) trên một tài nguyên giả `Thing`
 * thuộc sở hữu của mentor "owner". Policy thật (QuestionSet, Room) extends OwnedResourcePolicy.
 */
class OwnedResourcePolicyTest extends TestCase
{
    use RefreshDatabase;

    private const ABILITIES = ['viewAny', 'view', 'create', 'update', 'delete'];

    /**
     * @return array<string, array{0: string, 1: list<string>}>
     */
    public static function accountMatrix(): array
    {
        return [
            // AC3: super_admin được mọi chức năng, kể cả tài nguyên của người khác.
            'super_admin' => ['super_admin', self::ABILITIES],
            // Admin có mọi quyền của ACHD, kể cả xem/sửa tài nguyên Private của người khác.
            'admin' => ['admin', self::ABILITIES],
            // dev_team (role khởi tạo) mặc định chưa được cấp quyền nào.
            'dev_team' => ['dev_team', []],
            'owner mentor' => ['owner_mentor', self::ABILITIES],
            // AC1: ACHD không sửa / xoá / xem tài nguyên của ACHD khác.
            'other mentor' => ['other_mentor', ['viewAny', 'create']],
            'youth' => ['youth', []],
        ];
    }

    /**
     * @param  list<string>  $allowed
     */
    #[DataProvider('accountMatrix')]
    public function test_permission_matrix_per_account_type(string $account, array $allowed): void
    {
        foreach (self::ABILITIES as $ability) {
            Permission::findOrCreate(ucfirst($ability).':Thing', 'admin');
        }
        $this->seed(AdminRoleSeeder::class);

        $owner = $this->mentor('owner@example.com');
        $accounts = [
            'super_admin' => fn () => $this->admin('super_admin'),
            'admin' => fn () => $this->admin('admin'),
            'dev_team' => fn () => $this->admin('dev_team'),
            'owner_mentor' => fn () => $owner,
            'other_mentor' => fn () => $this->mentor('other@example.com'),
            'youth' => fn () => User::factory()->create(['status' => AccountStatus::Active]),
        ];
        $actor = $accounts[$account]();
        $thing = $this->thingOwnedBy($owner);

        foreach (self::ABILITIES as $ability) {
            $this->assertSame(
                in_array($ability, $allowed, true),
                $this->allows($actor, $ability, $thing),
                "{$account} → {$ability}",
            );
        }
    }

    public function test_ownership_compares_owner_type_not_only_id(): void
    {
        $this->seed(AdminRoleSeeder::class);
        $mentor = $this->mentor('mentor@example.com');
        $admin = $this->admin('admin');
        $admin->forceFill(['id' => $mentor->id]);

        $policy = $this->policy();

        $this->assertTrue($policy->isOwnedBy($this->thingOwnedBy($mentor), $mentor));
        $this->assertFalse($policy->isOwnedBy($this->thingOwnedBy($admin), $mentor));
    }

    public function test_accounts_are_stored_with_morph_alias(): void
    {
        $this->seed(AdminRoleSeeder::class);
        $admin = $this->admin('admin');
        $mentor = $this->mentor('mentor@example.com');

        $this->assertSame('admin', $admin->getMorphClass());
        $this->assertSame('mentor', $mentor->getMorphClass());
        $this->assertSame('user', (new User)->getMorphClass());
        $this->assertDatabaseHas('model_has_roles', ['model_type' => 'admin', 'model_id' => $admin->id]);
        $this->assertSame('mentor', $mentor->createToken('test')->accessToken->tokenable_type);
    }

    public function test_admin_owner_is_still_checked_by_permission_not_ownership(): void
    {
        Permission::findOrCreate('Update:Thing', 'admin');
        $this->seed(AdminRoleSeeder::class);
        $admin = $this->admin('dev_team');

        $this->assertFalse($this->policy()->update($admin, $this->thingOwnedBy($admin)));
    }

    private function allows(Authenticatable $account, string $ability, Model $thing): bool
    {
        $policy = $this->policy();

        return in_array($ability, ['viewAny', 'create'], true)
            ? $policy->{$ability}($account)
            : $policy->{$ability}($account, $thing);
    }

    private function policy(): OwnedResourcePolicy
    {
        return new class extends OwnedResourcePolicy
        {
            protected function subject(): string
            {
                return 'Thing';
            }

            protected function ownerAccounts(): array
            {
                return [Mentor::class];
            }
        };
    }

    private function thingOwnedBy(Model $owner): Model
    {
        return (new class extends Model {})->forceFill([
            'owner_type' => $owner->getMorphClass(),
            'owner_id' => $owner->getKey(),
        ]);
    }

    private function admin(string $role): Admin
    {
        $admin = Admin::query()->create([
            'name' => 'Admin',
            'email' => "{$role}@example.com",
            'password' => PasswordHasher::hash('secret1234'),
        ]);
        $admin->assignRole($role);

        return $admin;
    }

    private function mentor(string $email): Mentor
    {
        return Mentor::query()->create([
            'full_name' => 'Trần Minh Anh',
            'email' => $email,
            'church_id' => 1,
            'birth_date' => '1995-10-20',
            'status' => AccountStatus::Active,
            'password' => PasswordHasher::hash('secret1234'),
        ]);
    }
}
