<?php

declare(strict_types=1);

namespace App\Module\Identity\Test\Feature;

use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use App\Shared\Security\PasswordHasher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_profile_endpoints(): void
    {
        $this->getJson('/api/v1/profile')->assertUnauthorized();
        $this->putJson('/api/v1/profile', [])->assertUnauthorized();
        $this->putJson('/api/v1/auth/change-password', [])->assertUnauthorized();
    }

    public function test_invalid_token_cannot_access_profile(): void
    {
        $this->withToken('1|invalid-token')->getJson('/api/v1/profile')->assertUnauthorized();
    }

    public function test_youth_and_mentor_with_same_id_each_see_own_profile(): void
    {
        $user = User::factory()->create(['email' => 'same@example.com', 'status' => AccountStatus::Active]);
        // Sequence không reset giữa các test, nên gán id tay để hai tài khoản chắc chắn trùng id.
        $mentor = (new Mentor)->forceFill([
            'id' => $user->id,
            'full_name' => 'Trần Minh Anh',
            'email' => 'same@example.com',
            'church_id' => 2,
            'birth_date' => '1995-10-20',
            'status' => AccountStatus::Active,
            'password' => PasswordHasher::hash('secret1234'),
        ]);
        $mentor->save();

        $this->withToken($user->createToken('test')->plainTextToken)->getJson('/api/v1/profile')
            ->assertOk()
            ->assertJsonPath('data.account_type', 'youth');

        $this->app['auth']->forgetGuards();

        $this->withToken($mentor->createToken('test')->plainTextToken)->getJson('/api/v1/profile')
            ->assertOk()
            ->assertJsonPath('data.account_type', 'mentor')
            ->assertJsonPath('data.full_name', 'Trần Minh Anh');
    }

    public function test_youth_can_view_own_profile(): void
    {
        $user = User::factory()->create([
            'full_name' => 'Nguyễn Thiện Nhân',
            'email' => 'youth@example.com',
            'church_id' => 1,
            'birth_date' => '2008-05-15',
            'status' => AccountStatus::Active,
        ]);

        $response = $this->withToken($user->createToken('test')->plainTextToken)->getJson('/api/v1/profile');

        $response->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.full_name', 'Nguyễn Thiện Nhân')
            ->assertJsonPath('data.email', 'youth@example.com')
            ->assertJsonPath('data.account_type', 'youth')
            ->assertJsonPath('data.church_id', 1)
            ->assertJsonPath('data.birth_date', '15/05/2008')
            ->assertJsonPath('data.status', AccountStatus::Active->value);
    }

    public function test_mentor_can_view_own_profile(): void
    {
        $mentor = Mentor::query()->create([
            'full_name' => 'Trần Minh Anh',
            'email' => 'mentor@example.com',
            'church_id' => 2,
            'birth_date' => '1995-10-20',
            'status' => AccountStatus::Active,
            'password' => PasswordHasher::hash('secret1234'),
        ]);

        $response = $this->withToken($mentor->createToken('test')->plainTextToken)->getJson('/api/v1/profile');

        $response->assertOk()
            ->assertJsonPath('data.id', $mentor->id)
            ->assertJsonPath('data.full_name', 'Trần Minh Anh')
            ->assertJsonPath('data.email', 'mentor@example.com')
            ->assertJsonPath('data.account_type', 'mentor')
            ->assertJsonPath('data.church_id', 2)
            ->assertJsonPath('data.birth_date', '20/10/1995');
    }

    public function test_youth_can_update_profile_and_email_cannot_be_changed(): void
    {
        $user = User::factory()->create([
            'full_name' => 'Old Name',
            'email' => 'original@example.com',
            'church_id' => 1,
            'birth_date' => '2008-05-15',
            'status' => AccountStatus::Active,
        ]);

        $response = $this->withToken($user->createToken('test')->plainTextToken)->putJson('/api/v1/profile', [
            'full_name' => 'Nguyễn Văn Mới',
            'email' => 'hacked@example.com',
            'church_id' => 5,
            'birth_date' => '20/06/2007',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Profile updated')
            ->assertJsonPath('data.full_name', 'Nguyễn Văn Mới')
            ->assertJsonPath('data.email', 'original@example.com')
            ->assertJsonPath('data.church_id', 5)
            ->assertJsonPath('data.church_other', null)
            ->assertJsonPath('data.birth_date', '20/06/2007');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'full_name' => 'Nguyễn Văn Mới',
            'email' => 'original@example.com',
            'church_id' => 5,
            'church_other' => null,
        ]);
    }

    public function test_mentor_can_update_profile_with_other_church(): void
    {
        $mentor = Mentor::query()->create([
            'full_name' => 'Old Mentor',
            'email' => 'mentor@example.com',
            'church_id' => 2,
            'birth_date' => '1995-10-20',
            'status' => AccountStatus::Active,
            'password' => PasswordHasher::hash('secret1234'),
        ]);

        $response = $this->withToken($mentor->createToken('test')->plainTextToken)->putJson('/api/v1/profile', [
            'full_name' => 'Trần Minh Mới',
            'church_id' => 99,
            'church_other' => 'Hội Thánh Tin Lành Tân Định',
            'birth_date' => '01/01/1994',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.full_name', 'Trần Minh Mới')
            ->assertJsonPath('data.church_id', null)
            ->assertJsonPath('data.church_other', 'Hội Thánh Tin Lành Tân Định');

        $this->assertDatabaseHas('mentors', [
            'id' => $mentor->id,
            'full_name' => 'Trần Minh Mới',
            'church_id' => null,
            'church_other' => 'Hội Thánh Tin Lành Tân Định',
        ]);
    }

    public function test_update_profile_validates_same_rules_as_registration(): void
    {
        $user = User::factory()->create(['status' => AccountStatus::Active]);

        $response = $this->withToken($user->createToken('test')->plainTextToken)->putJson('/api/v1/profile', [
            'full_name' => 'A',
            'birth_date' => now()->addDay()->format('d/m/Y'),
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['full_name', 'church_id', 'church_other', 'birth_date']);
    }

    public function test_youth_can_change_password_with_correct_current_password(): void
    {
        $user = User::factory()->create([
            'password' => PasswordHasher::hash('oldsecret123'),
            'status' => AccountStatus::Active,
        ]);

        $response = $this->withToken($user->createToken('test')->plainTextToken)->putJson('/api/v1/auth/change-password', [
            'current_password' => 'oldsecret123',
            'password' => 'newsecret456',
            'password_confirmation' => 'newsecret456',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Password changed');

        $user->refresh();
        $this->assertTrue(PasswordHasher::matches('newsecret456', (string) $user->password));
    }

    public function test_mentor_can_change_password_with_correct_current_password(): void
    {
        $mentor = Mentor::query()->create([
            'full_name' => 'Trần Minh Anh',
            'email' => 'mentor-pass@example.com',
            'church_id' => 2,
            'birth_date' => '1995-10-20',
            'status' => AccountStatus::Active,
            'password' => PasswordHasher::hash('oldsecret123'),
        ]);

        $response = $this->withToken($mentor->createToken('test')->plainTextToken)->putJson('/api/v1/auth/change-password', [
            'current_password' => 'oldsecret123',
            'password' => 'newsecret456',
            'password_confirmation' => 'newsecret456',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Password changed');

        $mentor->refresh();
        $this->assertTrue(PasswordHasher::matches('newsecret456', (string) $mentor->password));
    }

    public function test_change_password_fails_with_wrong_current_password_and_nothing_changes(): void
    {
        $user = User::factory()->create([
            'password' => PasswordHasher::hash('oldsecret123'),
            'status' => AccountStatus::Active,
        ]);

        $response = $this->withToken($user->createToken('test')->plainTextToken)->putJson('/api/v1/auth/change-password', [
            'current_password' => 'wrongpassword',
            'password' => 'newsecret456',
            'password_confirmation' => 'newsecret456',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password']);

        $user->refresh();
        $this->assertTrue(PasswordHasher::matches('oldsecret123', (string) $user->password));
    }
}
