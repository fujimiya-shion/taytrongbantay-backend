---
name: scaffold-feature
description: Sinh khung và điền code cho một tính năng mới trong module của taytrongbantay-backend — make:feature cho entity CRUD, make:action cho hành động không phải CRUD, checklist điền TODO (migration, model, repository interface + cài đặt + binding, Command/Output/UseCase, FormRequest, Resource, controller, route, test). Dùng khi tạo entity, endpoint, use case, repository mới.
argument-hint: <Entity|VerbObject> <Module> [--actions=...|--query]
---

# Scaffold một feature

Quy tắc đầy đủ ở AGENTS.md §4–§8; skill này là trình tự làm. Mẫu tham chiếu: module **Admin** (repository chuẩn:
`AdminRepositoryInterface`, `AdminRepository`, `AdminServiceProvider`) và **Identity** (use case, exception, auth, test).

## Chọn lệnh
```bash
# Entity có CRUD (list, show, create, update, delete — bỏ bớt bằng --actions)
docker compose exec -u sail app php artisan make:feature <Entity> <Module> [--actions=list,show]

# Hành động không phải CRUD: ghi / đọc
docker compose exec -u sail app php artisan make:action <VerbObject> <Module>
docker compose exec -u sail app php artisan make:action <VerbObject> <Module> --query

# Module chưa có
docker compose exec -u sail app php artisan module:make <Module> --api
```
File đã có bị bỏ qua; không dùng `--force` nếu người dùng không yêu cầu. Các lệnh lẻ (enum, exception, migration, request, seeder,
test, interface dịch vụ ngoài): bảng ở AGENTS.md §6.

## Checklist sau `make:feature` (ví dụ `Church` trong module `Catalog`, `M = app/Module/Catalog`)

| # | File | Việc cần làm |
|---|------|--------------|
| 1 | `M/Infrastructure/Persistence/Migration/*_create_churches_table.php` | Cột, index, FK, unique (email unique theo từng loại tài khoản — AGENTS.md §1) |
| 2 | `M/Domain/Model/Church.php` | `$fillable`, `$hidden`, `casts()` (enum, date), quan hệ |
| 3 | `M/Domain/Enum/*.php` (nếu cần) | `module:make-enum`; backed enum string |
| 4 | `M/Domain/Port/Out/Persistence/ChurchRepositoryInterface.php` | Chỉ method riêng, trả kiểu cụ thể (`?Church`); không `query()`/`Builder` |
| 5 | `M/Infrastructure/Persistence/Implementation/ChurchRepository.php` | Cài method riêng, dùng `QueryCriteria` / `query()` |
| 6 | `M/Infrastructure/Provider/CatalogServiceProvider.php` | Kiểm tra binding đã được chèn |
| 7 | `M/Application/Command/*Command.php` | Field `final readonly`; đọc thì `extends QueryCommand` |
| 8 | `M/Application/UseCase/*UseCase.php` | Map Command → `create()`/`update()`, nghiệp vụ, `DB::transaction` khi ghi nhiều bảng |
| 9 | `M/Domain/Exception/*Exception.php` | `extends BusinessException`, `status()` nếu khác 422, `errors:` theo field |
| 10 | `M/Inbound/Rest/V1/Dto/*Request.php` | `rules()` (key = tham số Command), `toCommand()` |
| 11 | `M/Inbound/Rest/V1/Dto/ChurchResource.php` | Field trả ra snake_case, ngày `->format('d/m/Y')`, enum `->value` (skill `api-contract`) |
| 12 | `M/Inbound/Rest/V1/Controller/ChurchController.php` | `allowedSorts`, `allowedRelations`; filter riêng → `<Resource>QueryParams extends BaseQueryParams` |
| 13 | `M/Inbound/Rest/V1/Route/api.php` | Route name `catalog.churches.<action>`, `auth:sanctum` khi cần |
| 14 | `M/Test/Feature/*Test.php` | Dữ liệu hợp lệ cho cột bắt buộc, case lỗi validate + nghiệp vụ (skill `write-tests`) |

```bash
grep -rn "TODO" app/Module/<Module>     # không còn TODO trước khi báo xong
```

## Sau `make:action`
Chỉ sinh Command / Output / UseCase. Tự thêm theo mẫu AGENTS.md §8 vào **controller đã có** của entity:
FormRequest (`module:make-request <Action>Request <Module>`), method controller, route, feature test.

## Lặp lại các mẫu đã có trong repo
- Hành vi khác nhau theo loại tài khoản (Youth / Mentor): Strategy theo `AccountType`, bind qua tag trong `IdentityServiceProvider`
  (vd `AccountProfileStrategyInterface`). Chỉ dùng khi thật sự có ≥ 2 nhánh.
- Output khác nhau theo loại model: tách Output riêng (`UserProfileOutput`, `MentorProfileOutput`), không trả union lỏng.
- Config có thể chỉnh: `Config/config.php` của module đọc `env()`, biến mới thêm vào `.env.example`.

## Kiểm tra
```bash
docker compose exec -u sail app php artisan migrate
docker compose exec -u sail app php artisan test
docker compose exec -u sail app vendor/bin/pint --dirty
docker compose exec -u sail app php artisan route:list --path=api
```
