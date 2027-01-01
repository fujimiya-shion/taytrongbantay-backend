<?php

declare(strict_types=1);

namespace App\Module\Catalog\Test\Feature;

use App\Module\Admin\Domain\Model\Admin;
use App\Module\Admin\Infrastructure\Seeder\AdminRoleSeeder;
use App\Module\Catalog\Application\Command\QueueChurchImportCommand;
use App\Module\Catalog\Application\UseCase\QueueChurchImportUseCase;
use App\Module\Catalog\Domain\Model\Church;
use App\Module\Catalog\Domain\Port\Out\File\ChurchFileReaderInterface;
use App\Module\Catalog\Domain\Port\Out\Queue\ChurchImportQueueInterface;
use App\Module\Catalog\Inbound\Filament\Page\ImportChurches;
use App\Module\Catalog\Infrastructure\Messaging\Job\ImportChurchesJob;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

/** Màn "Import Hội thánh" trong panel Admin (#112). */
final class ImportChurchesPageTest extends TestCase
{
    use RefreshDatabase;

    private const SAMPLE = __DIR__.'/../Fixture/churches_sample.csv';

    private const HEADER = 'source_ref,name,level,parent_source_ref,province,ward';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('media');
        Filament::setCurrentPanel('admin');
        $this->seed(AdminRoleSeeder::class);
        $this->signIn('admin');
    }

    public function test_page_opens_before_any_import(): void
    {
        $this->get(ImportChurches::getUrl())
            ->assertOk()
            ->assertSee(__('catalog::church_import.page.empty'));
    }

    public function test_admin_without_permission_cannot_open_the_page(): void
    {
        $this->signIn('dev_team');

        $this->get(ImportChurches::getUrl())->assertForbidden();
    }

    public function test_upload_queues_the_import_and_blocks_another_one(): void
    {
        Queue::fake();

        $this->upload(file_get_contents(self::SAMPLE))->assertNotified(__('catalog::church_import.page.queued'));

        Queue::assertPushed(ImportChurchesJob::class, 1);
        $this->assertSame(0, Church::query()->count());
        $this->assertCount(1, Storage::disk('media')->allFiles());

        Livewire::test(ImportChurches::class)
            ->assertSee(__('catalog::church_import.page.processing'))
            ->assertActionDisabled('import');
    }

    public function test_valid_file_is_imported_and_the_result_is_shown(): void
    {
        $this->upload(file_get_contents(self::SAMPLE));

        $this->assertSame(5, Church::query()->count());
        $this->assertSame([], Storage::disk('media')->allFiles());

        Livewire::test(ImportChurches::class)
            ->assertSee('churches.csv')
            ->assertSee($this->summary(created: 5, invalid: 0))
            ->assertCountTableRecords(0)
            ->assertActionEnabled('import');
    }

    public function test_invalid_rows_are_listed_with_their_row_number(): void
    {
        $this->upload(implode("\n", [
            self::HEADER,
            'A-1,Chi hội A,chi_hoi,,Tỉnh A,',
            'A-2,,chi_hoi,,Tỉnh A,',
            'A-3,Điểm nhóm A,diem_nhom,KHONG-CO,Tỉnh A,',
        ]));

        Livewire::test(ImportChurches::class)
            ->assertSee($this->summary(created: 1, invalid: 2))
            ->assertCountTableRecords(2)
            ->assertTableColumnStateSet('row', 3, '3')
            ->assertSee(__('catalog::church_import.row.required', ['column' => 'name']))
            ->assertSee(__('catalog::church_import.row.unknown_parent', ['parent' => 'KHONG-CO']));
    }

    public function test_invalid_rows_are_paginated(): void
    {
        $this->upload(self::HEADER.str_repeat("\n,Thiếu mã,chi_hoi,,Tỉnh A,", 12));

        Livewire::test(ImportChurches::class)
            ->assertCountTableRecords(12)
            ->assertCanSeeTableRecords(['2', '11'])
            ->assertCanNotSeeTableRecords(['12', '13'])
            ->call('gotoPage', 2)
            ->assertCanSeeTableRecords(['12', '13']);
    }

    public function test_unusable_file_shows_the_reason(): void
    {
        $this->upload("name,level\nChi hội A,chi_hoi");

        Livewire::test(ImportChurches::class)
            ->assertSee('source_ref, parent_source_ref, province, ward')
            ->assertDontSee(__('catalog::church_import.page.no_invalid_rows'))
            ->assertActionEnabled('import');
        $this->assertSame([], Storage::disk('media')->allFiles());
    }

    public function test_unexpected_failure_is_shown_and_the_file_is_removed(): void
    {
        $this->mock(ChurchFileReaderInterface::class)
            ->shouldReceive('read')
            ->andThrow(new RuntimeException('chi tiết nội bộ'));

        try {
            $this->upload(file_get_contents(self::SAMPLE));
            $this->fail('Queue sync phải ném lại lỗi của job');
        } catch (RuntimeException $exception) {
            $this->assertSame('chi tiết nội bộ', $exception->getMessage());
        }

        Livewire::test(ImportChurches::class)
            ->assertSee(__('catalog::church_import.page.failed'))
            ->assertDontSee('chi tiết nội bộ')
            ->assertActionEnabled('import');
        $this->assertSame([], Storage::disk('media')->allFiles());
    }

    public function test_file_is_removed_when_it_cannot_be_queued(): void
    {
        $this->mock(ChurchImportQueueInterface::class)
            ->shouldReceive('push')
            ->andThrow(new RuntimeException('queue lỗi'));

        try {
            app(QueueChurchImportUseCase::class)->execute(new QueueChurchImportCommand('churches.csv', self::HEADER));
            $this->fail('Lỗi của queue phải được ném ra');
        } catch (RuntimeException $exception) {
            $this->assertSame('queue lỗi', $exception->getMessage());
        }

        $this->assertSame([], Storage::disk('media')->allFiles());
    }

    public function test_file_is_required_and_must_be_a_spreadsheet(): void
    {
        foreach ([null, UploadedFile::fake()->create('churches.pdf', 10, 'application/pdf')] as $file) {
            Livewire::test(ImportChurches::class)
                ->callAction('import', ['file' => $file])
                ->assertHasFormErrors(['file']);
        }

        $this->assertSame([], Storage::disk('media')->allFiles());
    }

    private function upload(string $contents): Testable
    {
        return Livewire::test(ImportChurches::class)
            ->callAction('import', ['file' => UploadedFile::fake()->createWithContent('churches.csv', $contents)])
            ->assertHasNoFormErrors();
    }

    private function summary(int $created, int $invalid): string
    {
        return __('catalog::church_import.summary', [
            'created' => $created,
            'updated' => 0,
            'unchanged' => 0,
            'invalid' => $invalid,
        ]);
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
