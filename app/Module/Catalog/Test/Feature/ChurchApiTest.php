<?php

declare(strict_types=1);

namespace App\Module\Catalog\Test\Feature;

use App\Module\Catalog\Domain\Enum\ChurchLevel;
use App\Module\Catalog\Domain\Model\Church;
use App\Module\Catalog\Domain\Port\Out\Persistence\ChurchRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class ChurchApiTest extends TestCase
{
    use RefreshDatabase;

    private const URI = '/api/v1/churches';

    /**
     * @return array<string, array{0: string}>
     */
    public static function searchTerms(): array
    {
        return [
            'exact' => ['Tân Định'],
            'upper case' => ['TÂN ĐỊNH'],
            'without diacritics' => ['tan dinh'],
            'part of the name' => ['định'],
            'surrounding spaces' => ['  Tân Định '],
        ];
    }

    // US-03.03 AC1
    #[DataProvider('searchTerms')]
    public function test_ac1_search_ignores_case_and_diacritics(string $term): void
    {
        $church = $this->church('Hội thánh Tân Định');
        $this->church('Hội thánh Đà Lạt');

        $this->getJson(self::URI.'?'.http_build_query(['search' => $term]))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.data', [[
                'id' => $church->id,
                'name' => 'Hội thánh Tân Định',
                'level' => 'chi_hoi',
                'parent_id' => null,
                'province' => 'TP. Hồ Chí Minh',
                'ward' => null,
            ]]);
    }

    public function test_ac1_search_follows_name_changes_made_by_import(): void
    {
        $row = ['source_ref' => 'A1', 'name' => 'Cũ', 'level' => 'chi_hoi', 'parent_id' => null, 'province' => 'Đồng Nai', 'ward' => null];
        $churchRepository = app(ChurchRepositoryInterface::class);
        $churchRepository->upsertBySourceRef([$row]);
        $churchRepository->upsertBySourceRef([[...$row, 'name' => 'Đường Mới']]);

        $this->assertSame(['Đường Mới'], $this->names(['search' => 'duong moi']));
        $this->assertSame([], $this->names(['search' => 'cu']));
    }

    public function test_search_treats_wildcards_as_plain_text(): void
    {
        $this->church('Hội thánh Tân Định');

        $this->assertSame([], $this->names(['search' => '%']));
        $this->assertSame([], $this->names(['search' => '_']));
    }

    // US-03.03 AC2
    public function test_ac2_province_filter_returns_only_churches_of_that_province(): void
    {
        $this->church('Biên Hòa', 'Đồng Nai');
        $this->church('Long Khánh', 'Đồng Nai');
        $this->church('Đà Lạt', 'Lâm Đồng');

        $this->assertSame(['Biên Hòa', 'Long Khánh'], $this->names(['province' => 'Đồng Nai']));
        $this->assertSame(['Long Khánh'], $this->names(['province' => 'Đồng Nai', 'search' => 'khanh']));
        $this->assertSame([], $this->names(['province' => 'Cần Thơ']));
    }

    public function test_hidden_churches_are_never_returned(): void
    {
        $hidden = $this->church('Đã ẩn', 'Cần Thơ', active: false);
        $this->church('Đang hiện', 'Đồng Nai');

        $this->assertSame(['Đang hiện'], $this->names([]));
        $this->getJson(self::URI.'/'.$hidden->id)->assertNotFound();
        $this->getJson('/api/v1/provinces')->assertOk()->assertJsonPath('data', ['Đồng Nai']);
    }

    public function test_cursor_walks_every_church_once_even_with_duplicate_names(): void
    {
        foreach (['Bình An', 'An Phú', 'Bình An', 'Bình An', 'Cam Ranh'] as $name) {
            $this->church($name);
        }

        $seen = [];
        $cursor = null;
        $pages = 0;
        do {
            $page = $this->getJson(self::URI.'?'.http_build_query(array_filter(['perPage' => 2, 'cursor' => $cursor])))
                ->assertOk()
                ->json('data');
            $this->assertLessThanOrEqual(2, count($page['data']));
            array_push($seen, ...array_column($page['data'], 'id'));
            $cursor = $page['next_cursor'];
            $pages++;
        } while ($cursor !== null && $pages < 10);

        $this->assertSame(3, $pages);
        $this->assertCount(5, $seen);
        $this->assertCount(5, array_unique($seen));
    }

    public function test_unsupported_filters_and_sorts_are_ignored(): void
    {
        $this->church('An Phú');

        $this->assertSame(['An Phú'], $this->names(['status' => 'active', 'ids' => 'abc', 'orderBy' => 'source_ref', 'cursor' => 'xyz']));
    }

    public function test_show_returns_church(): void
    {
        $parent = $this->church('Chi hội A');
        $church = $this->church('Hội nhánh B', level: ChurchLevel::HoiNhanh, parentId: $parent->id);

        $this->getJson(self::URI.'/'.$church->id)
            ->assertOk()
            ->assertJsonPath('data.name', 'Hội nhánh B')
            ->assertJsonPath('data.level', 'hoi_nhanh')
            ->assertJsonPath('data.parent_id', $parent->id);
    }

    public function test_show_returns_404_when_missing(): void
    {
        $this->getJson(self::URI.'/999999')->assertNotFound();
    }

    public function test_provinces_are_distinct_and_sorted(): void
    {
        $this->church('A', 'Lâm Đồng');
        $this->church('B', 'An Giang');
        $this->church('C', 'Lâm Đồng');

        $this->getJson('/api/v1/provinces')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data', ['An Giang', 'Lâm Đồng']);
    }

    private function church(
        string $name,
        string $province = 'TP. Hồ Chí Minh',
        bool $active = true,
        ChurchLevel $level = ChurchLevel::ChiHoi,
        ?int $parentId = null,
    ): Church {
        return Church::query()->create([
            'name' => $name,
            'level' => $level,
            'parent_id' => $parentId,
            'province' => $province,
            'is_active' => $active,
        ]);
    }

    /**
     * @param  array<string, string>  $query
     * @return list<string>
     */
    private function names(array $query): array
    {
        return array_column($this->getJson(self::URI.'?'.http_build_query($query))->assertOk()->json('data.data'), 'name');
    }
}
