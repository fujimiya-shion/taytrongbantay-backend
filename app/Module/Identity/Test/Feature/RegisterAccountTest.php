<?php

declare(strict_types=1);

namespace App\Module\Identity\Test\Feature;

use App\Module\Identity\Domain\Enum\AccountStatus;
use App\Module\Identity\Domain\Enum\AccountType;
use App\Module\Identity\Domain\Event\MentorRegistered;
use App\Module\Identity\Domain\Event\UserRegistered;
use App\Module\Identity\Domain\Model\Mentor;
use App\Module\Identity\Domain\Model\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class RegisterAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_youth_registration_creates_pending_user_and_dispatches_event(): void
    {
        Event::fake([UserRegistered::class, MentorRegistered::class]);

        $response = $this->postJson('/api/v1/auth/register', [
            'full_name' => 'Nguyễn Thiện Nhân',
            'email' => 'youth@example.com',
            'account_type' => AccountType::Youth->value,
            'church_id' => 1,
            'birth_date' => '15/05/2008',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Waiting for approval')
            ->assertJsonPath('data.full_name', 'Nguyễn Thiện Nhân')
            ->assertJsonPath('data.email', 'youth@example.com')
            ->assertJsonPath('data.account_type', 'youth')
            ->assertJsonPath('data.church_id', 1)
            ->assertJsonPath('data.church_other', null)
            ->assertJsonPath('data.status', AccountStatus::Pending->value);

        $this->assertDatabaseHas('users', [
            'email' => 'youth@example.com',
            'full_name' => 'Nguyễn Thiện Nhân',
            'church_id' => 1,
            'status' => AccountStatus::Pending->value,
        ]);

        Event::assertDispatched(UserRegistered::class, function (UserRegistered $event) {
            return $event->user->email === 'youth@example.com';
        });
        Event::assertNotDispatched(MentorRegistered::class);
    }

    public function test_mentor_registration_creates_pending_mentor_and_dispatches_event(): void
    {
        Event::fake([UserRegistered::class, MentorRegistered::class]);

        $response = $this->postJson('/api/v1/auth/register', [
            'full_name' => 'Trần Minh Anh',
            'email' => 'mentor@example.com',
            'account_type' => AccountType::Mentor->value,
            'church_id' => 2,
            'birth_date' => '20/10/1995',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.account_type', 'mentor')
            ->assertJsonPath('data.status', AccountStatus::Pending->value);

        $this->assertDatabaseHas('mentors', [
            'email' => 'mentor@example.com',
            'full_name' => 'Trần Minh Anh',
            'church_id' => 2,
            'status' => AccountStatus::Pending->value,
        ]);

        Event::assertDispatched(MentorRegistered::class, function (MentorRegistered $event) {
            return $event->mentor->email === 'mentor@example.com';
        });
        Event::assertNotDispatched(UserRegistered::class);
    }

    public function test_youth_registration_fails_when_email_exists_in_users(): void
    {
        User::factory()->create(['email' => 'dup@example.com']);

        $response = $this->postJson('/api/v1/auth/register', [
            'full_name' => 'Lê Văn A',
            'email' => 'dup@example.com',
            'account_type' => AccountType::Youth->value,
            'church_id' => 1,
            'birth_date' => '01/01/2000',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email'])
            ->assertJsonPath('errors.email.0', 'Email is already in use');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_mentor_registration_fails_when_email_exists_in_mentors(): void
    {
        Mentor::query()->create([
            'full_name' => 'Existing Mentor',
            'email' => 'mentor-dup@example.com',
            'church_id' => 1,
            'birth_date' => '1990-01-01',
            'status' => AccountStatus::Pending,
            'password' => 'secret1234',
        ]);

        $response = $this->postJson('/api/v1/auth/register', [
            'full_name' => 'Lê Văn B',
            'email' => 'mentor-dup@example.com',
            'account_type' => AccountType::Mentor->value,
            'church_id' => 1,
            'birth_date' => '01/01/1995',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['email'])
            ->assertJsonPath('errors.email.0', 'Email is already in use');

        $this->assertDatabaseCount('mentors', 1);
    }

    public function test_email_registered_as_youth_can_register_as_mentor(): void
    {
        User::factory()->create(['email' => 'both@example.com']);

        $response = $this->postJson('/api/v1/auth/register', [
            'full_name' => 'Lê Văn C',
            'email' => 'both@example.com',
            'account_type' => AccountType::Mentor->value,
            'church_id' => 1,
            'birth_date' => '01/01/1995',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('mentors', ['email' => 'both@example.com']);
        $this->assertDatabaseHas('users', ['email' => 'both@example.com']);
    }

    public function test_email_registered_as_mentor_can_register_as_youth(): void
    {
        Mentor::query()->create([
            'full_name' => 'Existing Mentor',
            'email' => 'both@example.com',
            'church_id' => 1,
            'birth_date' => '1990-01-01',
            'status' => AccountStatus::Pending,
            'password' => 'secret1234',
        ]);

        $response = $this->postJson('/api/v1/auth/register', [
            'full_name' => 'Lê Văn D',
            'email' => 'both@example.com',
            'account_type' => AccountType::Youth->value,
            'church_id' => 1,
            'birth_date' => '01/01/2008',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('users', ['email' => 'both@example.com']);
        $this->assertDatabaseHas('mentors', ['email' => 'both@example.com']);
    }

    public function test_registration_fails_with_future_birth_date(): void
    {
        $futureDate = now()->addDay()->format('d/m/Y');

        $response = $this->postJson('/api/v1/auth/register', [
            'full_name' => 'Phạm Thị C',
            'email' => 'future@example.com',
            'account_type' => AccountType::Youth->value,
            'church_id' => 1,
            'birth_date' => $futureDate,
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['birth_date']);
    }

    public function test_registration_with_other_church_stores_church_other_and_null_church_id(): void
    {
        Event::fake([UserRegistered::class]);

        $response = $this->postJson('/api/v1/auth/register', [
            'full_name' => 'Hoàng Văn D',
            'email' => 'other@example.com',
            'account_type' => AccountType::Youth->value,
            'church_id' => 99,
            'church_other' => 'Hội Thánh Tin Lành Tân Định',
            'birth_date' => '10/08/2007',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.church_id', null)
            ->assertJsonPath('data.church_other', 'Hội Thánh Tin Lành Tân Định');

        $this->assertDatabaseHas('users', [
            'email' => 'other@example.com',
            'church_id' => null,
            'church_other' => 'Hội Thánh Tin Lành Tân Định',
        ]);
    }
}
