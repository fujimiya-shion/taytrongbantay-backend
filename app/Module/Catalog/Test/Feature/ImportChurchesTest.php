<?php

declare(strict_types=1);

namespace App\Module\Catalog\Test\Feature;

use App\Module\Catalog\Application\Command\ImportChurchesCommand;
use App\Module\Catalog\Application\Output\ImportChurchesOutput;
use App\Module\Catalog\Application\UseCase\ImportChurchesUseCase;
use App\Module\Catalog\Domain\Enum\ChurchLevel;
use App\Module\Catalog\Domain\Exception\InvalidChurchFileException;
use App\Module\Catalog\Domain\Model\Church;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class ImportChurchesTest extends TestCase
{
    use RefreshDatabase;

    private const SAMPLE = __DIR__.'/../Fixture/churches_sample.csv';

    private const HEADER = 'source_ref,name,level,parent_source_ref,province,ward';

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().'/churches-'.uniqid();
        File::makeDirectory($this->directory);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_first_import_creates_churches_with_parent_links(): void
    {
        $output = $this->import(self::SAMPLE);

        $this->assertCounts($output, created: 5);
        $this->assertSame([], $output->errors);

        // MAU-003 đứng trước chi hội cha trong file.
        $church = $this->church('MAU-003');
        $this->assertSame('Điểm nhóm Mẫu Ba', $church->name);
        $this->assertSame(ChurchLevel::DiemNhom, $church->level);
        $this->assertSame('MAU-001', $church->parent->source_ref);
        $this->assertSame('Tỉnh Mẫu A', $church->province);
        $this->assertSame('Xã Mẫu 2', $church->ward);
        $this->assertTrue($church->is_active);

        $this->assertNull($this->church('MAU-004')->ward);
        $this->assertNull($this->church('MAU-005')->parent_id);
        $this->assertCount(2, $this->church('MAU-001')->children);
    }

    public function test_reimporting_the_same_file_changes_nothing(): void
    {
        $this->import(self::SAMPLE);
        $before = Church::query()->orderBy('id')->get()->toArray();

        $this->travel(1)->hours();
        $output = $this->import(self::SAMPLE);

        $this->assertCounts($output, unchanged: 5);
        $this->assertSame($before, Church::query()->orderBy('id')->get()->toArray());
    }

    public function test_reimport_updates_changed_rows_and_keeps_hidden_churches_hidden(): void
    {
        $this->import(self::SAMPLE);
        $id = $this->church('MAU-003')->id;
        $this->church('MAU-003')->update(['is_active' => false]);

        $output = $this->import($this->csv(
            'MAU-003,Tên mới,diem_nhom,MAU-004,Tỉnh Mẫu B,Xã Mẫu 9',
            'MAU-006,Chi hội mới,chi_hoi,,Tỉnh Mẫu C,',
        ));

        $this->assertCounts($output, created: 1, updated: 1);
        $church = $this->church('MAU-003');
        $this->assertSame($id, $church->id);
        $this->assertSame('Tên mới', $church->name);
        $this->assertSame('MAU-004', $church->parent->source_ref);
        $this->assertFalse($church->is_active);
        $this->assertSame(6, Church::query()->count());
    }

    public function test_import_does_not_touch_churches_added_by_hand(): void
    {
        $manual = Church::query()->create(['name' => 'Tự thêm', 'level' => 'chi_hoi', 'province' => 'Tỉnh Mẫu A']);

        $this->import(self::SAMPLE);

        $this->assertSame('Tự thêm', $manual->refresh()->name);
        $this->assertSame(6, Church::query()->count());
    }

    public function test_invalid_rows_are_reported_with_file_row_numbers_and_valid_rows_imported(): void
    {
        $output = $this->import($this->csv(
            'A,Chi hội A,chi_hoi,,Tỉnh,',        // 2
            'B,,diem_nhom,A,Tỉnh,',               // 3: thiếu tên
            '',                                   // 4: dòng trống
            'C,Điểm nhóm C,diem_nhom,KHONG-CO,Tỉnh,', // 5
            'D,Hội D,cap_la,,Tỉnh,',              // 6
            'A,Trùng mã,chi_hoi,,Tỉnh,',          // 7
            'E,Chi hội E,chi_hoi,A,Tỉnh,',        // 8
            'F,Điểm nhóm F,diem_nhom,A,Tỉnh,',    // 9
            'G,Điểm nhóm G,diem_nhom,F,Tỉnh,',    // 10: cha không phải chi hội
            ',Không mã,chi_hoi,,,',               // 11: thiếu 2 cột
            'H,'.str_repeat('â', 256).',chi_hoi,,Tỉnh,', // 12
        ));

        $this->assertCounts($output, created: 2);
        $this->assertSame(['A', 'F'], Church::query()->orderBy('source_ref')->pluck('source_ref')->all());
        $this->assertSame('Chi hội A', $this->church('A')->name);
        $this->assertSame([
            3 => ['Missing name.'],
            5 => ['Unknown parent congregation "KHONG-CO".'],
            6 => ['Invalid level, expected chi_hoi, hoi_nhanh or diem_nhom.'],
            7 => ['Duplicate source_ref, already used on row 2.'],
            8 => ['A congregation (chi_hoi) cannot have a parent.'],
            10 => ['Parent "F" is not a congregation (chi_hoi).'],
            11 => ['Missing source_ref.', 'Missing province.'],
            12 => ['name is longer than 255 characters.'],
        ], $output->errors);
    }

    public function test_child_of_an_invalid_congregation_row_is_reported(): void
    {
        $output = $this->import($this->csv('A,,chi_hoi,,Tỉnh,', 'B,Điểm nhóm B,diem_nhom,A,Tỉnh,'));

        $this->assertCounts($output);
        $this->assertSame([2, 3], array_keys($output->errors));
        $this->assertSame(0, Church::query()->count());
    }

    public function test_imports_xlsx_with_numeric_references_and_blank_rows(): void
    {
        $output = $this->import($this->xlsx([
            explode(',', self::HEADER),
            [101, 'Chi hội Một', 'Chi hội', null, 'Tỉnh', null],
            [],
            [102, 'Điểm nhóm Hai', 'Điểm nhóm', 101, 'Tỉnh', 'Xã'],
            [103, null, 'Điểm nhóm', 101, 'Tỉnh', 'Xã'],
        ]));

        $this->assertCounts($output, created: 2);
        $this->assertSame([5], array_keys($output->errors));
        $this->assertSame('101', $this->church('102')->parent->source_ref);
    }

    public function test_imports_semicolon_csv_with_bom_and_reordered_columns(): void
    {
        $path = $this->file('excel.csv', "\u{FEFF}Name;Source_Ref;level;ward;province;parent_source_ref;note\r\n".
            "Chi hội A;A;Chi hội;Xã;Tỉnh;;bỏ qua\r\n");

        $this->assertCounts($this->import($path), created: 1);
        $this->assertSame('Xã', $this->church('A')->ward);
    }

    public function test_imports_a_full_size_list(): void
    {
        $rows = [];
        for ($i = 1; $i <= 2475; $i++) {
            $rows[] = $i % 5 === 1
                ? "R{$i},Chi hội {$i},chi_hoi,,Tỉnh,Xã"
                : "R{$i},Điểm nhóm {$i},diem_nhom,R".($i - (($i - 1) % 5)).',Tỉnh,Xã';
        }
        $path = $this->csv(...$rows);

        $this->assertCounts($this->import($path), created: 2475);
        $this->assertSame(495, Church::query()->whereNull('parent_id')->count());
        $this->assertSame('R2471', $this->church('R2475')->parent->source_ref);
        $this->assertCounts($this->import($path), unchanged: 2475);
    }

    #[DataProvider('unusableFiles')]
    public function test_unusable_file_is_rejected(string $name, ?string $content, string $message): void
    {
        $path = $content === null ? $this->directory.'/'.$name : $this->file($name, $content);

        $this->expectException(InvalidChurchFileException::class);
        $this->expectExceptionMessage($message);

        $this->import($path);
    }

    /**
     * @return iterable<string, array{string, ?string, string}>
     */
    public static function unusableFiles(): iterable
    {
        yield 'missing file' => ['none.csv', null, 'could not be read'];
        yield 'unsupported type' => ['list.txt', 'x', 'Only .csv and .xlsx'];
        yield 'empty file' => ['empty.csv', '', 'missing columns: source_ref'];
        yield 'missing columns' => ['a.csv', "source_ref,name,level,province\nA,A,chi_hoi,T", 'missing columns: parent_source_ref, ward'];
        yield 'broken xlsx' => ['a.xlsx', 'not a zip', 'could not be read'];
        yield 'not utf-8' => ['a.csv', self::HEADER."\nA,H\xF4i,chi_hoi,,T,", 'UTF-8'];
    }

    public function test_command_prints_summary_and_invalid_rows(): void
    {
        $path = $this->csv('A,Chi hội A,chi_hoi,,Tỉnh,', 'B,,diem_nhom,A,Tỉnh,');

        $this->artisan('catalog:import-churches', ['file' => $path])
            ->expectsOutputToContain('1 created, 0 updated, 0 unchanged, 1 invalid rows.')
            ->expectsTable(['Row', 'Error'], [[3, 'Missing name.']])
            ->assertSuccessful();

        $this->assertSame(1, Church::query()->count());
    }

    public function test_command_fails_when_file_is_unusable(): void
    {
        $this->artisan('catalog:import-churches', ['file' => $this->directory.'/none.csv'])
            ->expectsOutputToContain('The file could not be read.')
            ->assertFailed();
    }

    private function import(string $path): ImportChurchesOutput
    {
        return $this->app->make(ImportChurchesUseCase::class)->execute(new ImportChurchesCommand($path));
    }

    private function church(string $sourceRef): Church
    {
        return Church::query()->where('source_ref', $sourceRef)->sole();
    }

    private function csv(string ...$rows): string
    {
        return $this->file('churches.csv', implode("\n", [self::HEADER, ...$rows])."\n");
    }

    private function file(string $name, string $content): string
    {
        File::put($this->directory.'/'.$name, $content);

        return $this->directory.'/'.$name;
    }

    /**
     * @param  list<list<string|int|null>>  $rows
     */
    private function xlsx(array $rows): string
    {
        $path = $this->directory.'/churches.xlsx';
        $writer = new Writer;
        $writer->openToFile($path);
        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }
        $writer->close();

        return $path;
    }

    private function assertCounts(ImportChurchesOutput $output, int $created = 0, int $updated = 0, int $unchanged = 0): void
    {
        $this->assertSame(
            ['created' => $created, 'updated' => $updated, 'unchanged' => $unchanged],
            ['created' => $output->created, 'updated' => $output->updated, 'unchanged' => $output->unchanged],
        );
    }
}
