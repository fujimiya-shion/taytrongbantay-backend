<?php

declare(strict_types=1);

namespace App\Module\Catalog\Test\Feature;

use App\Module\Admin\Domain\Model\Admin;
use App\Module\Admin\Infrastructure\Seeder\AdminRoleSeeder;
use App\Module\Catalog\Application\Command\CreateChurchCommand;
use App\Module\Catalog\Application\Command\UpdateChurchCommand;
use App\Module\Catalog\Application\UseCase\CreateChurchUseCase;
use App\Module\Catalog\Application\UseCase\UpdateChurchUseCase;
use App\Module\Catalog\Domain\Enum\ChurchLevel;
use App\Module\Catalog\Domain\Exception\InvalidParentChurchException;
use App\Module\Catalog\Domain\Model\Church;
use App\Module\Catalog\Inbound\Filament\Resource\ChurchResource;
use App\Module\Catalog\Inbound\Filament\Resource\Page\ManageChurches;
use App\Module\Identity\Domain\Model\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Màn Hội thánh trong panel Admin và use case Create/Update/SetChurchVisibility (#113). */
final class ChurchResourceTest extends TestCase
{
    use RefreshDatabase;

    private Church $congregation;

    private Church $branch;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('admin');
        $this->seed(AdminRoleSeeder::class);
        $this->signIn('admin');

        $this->congregation = $this->church('Chi hội Mẫu', ChurchLevel::ChiHoi);
        $this->branch = $this->church('Hội nhánh Mẫu', ChurchLevel::HoiNhanh, [
            'parent_id' => $this->congregation->id,
            'province' => 'Tỉnh B',
        ]);
    }

    public function test_admin_opens_the_screen(): void
    {
        $this->get(ChurchResource::getUrl())->assertOk()->assertSee('Chi hội Mẫu');
    }

    public function test_admin_without_permission_cannot_open_the_screen(): void
    {
        $this->signIn('dev_team');

        $this->get(ChurchResource::getUrl())->assertForbidden();
    }

    public function test_viewer_cannot_add_edit_or_hide(): void
    {
        Role::create(['name' => 'viewer', 'guard_name' => 'admin'])->givePermissionTo('ViewAny:Church');
        $this->signIn('viewer');

        Livewire::test(ManageChurches::class)
            ->assertOk()
            ->assertActionHidden('create')
            ->assertActionHidden(TestAction::make('edit')->table($this->branch))
            ->assertActionHidden(TestAction::make('hide')->table($this->branch));
    }

    public function test_church_cannot_be_deleted(): void
    {
        $this->assertTrue(auth('admin')->user()->can('update', $this->branch));
        $this->assertFalse(auth('admin')->user()->can('delete', $this->branch));
    }

    public function test_searches_and_filters(): void
    {
        $hidden = $this->church('Chi hội Ẩn', ChurchLevel::ChiHoi, ['is_active' => false]);

        Livewire::test(ManageChurches::class)
            ->assertCanSeeTableRecords([$this->congregation, $this->branch, $hidden])
            ->searchTable('hội nhánh')
            ->assertCanSeeTableRecords([$this->branch])
            ->assertCountTableRecords(1)
            ->searchTable('')
            ->filterTable('level', ChurchLevel::ChiHoi->value)
            ->assertCanSeeTableRecords([$this->congregation, $hidden])
            ->assertCountTableRecords(2)
            ->resetTableFilters()
            ->filterTable('province', 'Tỉnh B')
            ->assertCanSeeTableRecords([$this->branch])
            ->assertCountTableRecords(1)
            ->resetTableFilters()
            ->filterTable('is_active', false)
            ->assertCanSeeTableRecords([$hidden])
            ->assertCountTableRecords(1);
    }

    public function test_creates_a_church(): void
    {
        Livewire::test(ManageChurches::class)
            ->callAction('create', [
                'name' => 'Điểm nhóm Mới',
                'level' => ChurchLevel::DiemNhom->value,
                'parent_id' => $this->congregation->id,
                'province' => 'Tỉnh A',
                'ward' => null,
            ])
            ->assertHasNoFormErrors();

        $church = Church::query()->where('name', 'Điểm nhóm Mới')->sole();
        $this->assertSame(ChurchLevel::DiemNhom, $church->level);
        $this->assertSame($this->congregation->id, $church->parent_id);
        $this->assertNull($church->source_ref);
        $this->assertTrue($church->is_active);
    }

    public function test_create_validates_the_form(): void
    {
        Livewire::test(ManageChurches::class)
            ->callAction('create', ['name' => '', 'level' => null, 'province' => str_repeat('a', 101)])
            ->assertHasFormErrors(['name' => 'required', 'level' => 'required', 'province' => 'max']);

        Livewire::test(ManageChurches::class)
            ->callAction('create', [
                'name' => 'Điểm nhóm',
                'level' => ChurchLevel::DiemNhom->value,
                'parent_id' => $this->branch->id,
                'province' => 'Tỉnh A',
            ])
            ->assertHasFormErrors(['parent_id']);

        $this->assertSame(2, Church::query()->count());
    }

    public function test_edits_a_church_and_clears_the_parent_of_a_congregation(): void
    {
        $this->branch->update(['source_ref' => 'MAU-1']);

        Livewire::test(ManageChurches::class)
            ->callAction(TestAction::make('edit')->table($this->branch), [
                'name' => 'Chi hội Đổi Tên',
                'level' => ChurchLevel::ChiHoi->value,
                'province' => 'Tỉnh C',
                'ward' => 'Xã 1',
            ])
            ->assertHasNoFormErrors();

        $this->branch->refresh();
        $this->assertSame('Chi hội Đổi Tên', $this->branch->name);
        $this->assertSame(ChurchLevel::ChiHoi, $this->branch->level);
        $this->assertNull($this->branch->parent_id);
        $this->assertSame('Tỉnh C', $this->branch->province);
        $this->assertSame('Xã 1', $this->branch->ward);
        $this->assertSame('MAU-1', $this->branch->source_ref);
    }

    public function test_congregation_with_children_keeps_its_level(): void
    {
        Livewire::test(ManageChurches::class)
            ->callAction(TestAction::make('edit')->table($this->congregation), ['level' => ChurchLevel::DiemNhom->value])
            ->assertNotified(__('catalog::church.errors.has_children'));

        $this->assertSame(ChurchLevel::ChiHoi, $this->congregation->refresh()->level);
    }

    public function test_hiding_keeps_users_and_children_then_shows_again(): void
    {
        $user = User::query()->create([
            'full_name' => 'Nguyễn Văn An',
            'email' => 'youth@example.com',
            'password' => 'secret1234',
            'church_id' => $this->congregation->id,
        ]);

        Livewire::test(ManageChurches::class)
            ->callAction(TestAction::make('hide')->table($this->congregation))
            ->assertNotified(__('catalog::church.hidden'));

        $this->assertFalse($this->congregation->refresh()->is_active);
        $this->assertSame($this->congregation->id, $user->refresh()->church_id);
        $this->assertTrue($this->branch->refresh()->is_active);
        $this->assertSame($this->congregation->id, $this->branch->parent_id);

        Livewire::test(ManageChurches::class)
            ->assertActionHidden(TestAction::make('hide')->table($this->congregation))
            ->callAction(TestAction::make('show')->table($this->congregation))
            ->assertNotified(__('catalog::church.shown'));

        $this->assertTrue($this->congregation->refresh()->is_active);
    }

    /**
     * @return array<string, array{0: ChurchLevel, 1: string}>
     */
    public static function invalidParents(): array
    {
        return [
            'congregation with a parent' => [ChurchLevel::ChiHoi, 'congregation'],
            'parent is not a congregation' => [ChurchLevel::DiemNhom, 'branch'],
        ];
    }

    #[DataProvider('invalidParents')]
    public function test_use_cases_reject_an_invalid_parent(ChurchLevel $level, string $parent): void
    {
        $church = $this->church('Điểm nhóm Mẫu', ChurchLevel::DiemNhom);
        $values = ['name' => 'X', 'level' => $level, 'parentId' => $this->{$parent}->id, 'province' => 'Tỉnh A', 'ward' => null];

        foreach ([
            fn () => app(CreateChurchUseCase::class)->execute(new CreateChurchCommand(...$values)),
            fn () => app(UpdateChurchUseCase::class)->execute(new UpdateChurchCommand($church->id, ...$values)),
        ] as $save) {
            try {
                $save();
                $this->fail('Phải chặn chi hội cha không hợp lệ');
            } catch (InvalidParentChurchException $exception) {
                $this->assertArrayHasKey('parent_id', $exception->errors());
            }
        }

        $this->assertSame(3, Church::query()->count());
    }

    public function test_church_cannot_be_its_own_parent(): void
    {
        $church = $this->church('Chi hội Riêng', ChurchLevel::ChiHoi);

        $this->expectExceptionMessage(__('catalog::church.errors.parent_is_itself'));

        app(UpdateChurchUseCase::class)->execute(
            new UpdateChurchCommand($church->id, $church->name, ChurchLevel::DiemNhom, $church->id, 'Tỉnh A', null),
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function church(string $name, ChurchLevel $level, array $attributes = []): Church
    {
        return Church::query()->create(['name' => $name, 'level' => $level, 'province' => 'Tỉnh A', ...$attributes])->refresh();
    }

    private function signIn(string $role): void
    {
        $admin = Admin::query()->create([
            'name' => 'Admin',
            'email' => $role.'@example.com',
            'password' => 'secret1234',
        ]);
        $admin->assignRole($role);

        $this->actingAs($admin, 'admin');
    }
}
