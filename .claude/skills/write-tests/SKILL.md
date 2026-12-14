---
name: write-tests
description: Chiến lược test của taytrongbantay-backend với PHPUnit — feature test cho endpoint (thành công, 422 validate, lỗi nghiệp vụ, 401 auth), unit test cho use case rẽ nhánh, test token Sanctum, Mail/Notification/Event fake, map test theo Acceptance Criteria. Dùng khi thêm/sửa test hoặc trước khi báo xong ticket.
---

# Viết test

PHPUnit, `Tests\TestCase`, DB `testing` (cấu hình trong `phpunit.xml`), trait `RefreshDatabase`.
Test đặt trong module: `app/Module/<M>/Test/Feature` hoặc `Test/Unit`, namespace `App\Module\<M>\Test\...`.
Sinh file bằng `module:make-test <Name> <Module> [--feature]` (hoặc `make:feature` đã sinh sẵn test CRUD).

```bash
docker compose exec -u sail app php artisan test                                   # chạy hết
docker compose exec -u sail app php artisan test app/Module/Identity/Test/Feature/ProfileTest.php
docker compose exec -u sail app php artisan test --filter=test_youth_can_view_own_profile
```

## Test gì ở tầng nào

| Tầng | Cách test | Mẫu |
|---|---|---|
| Endpoint (bắt buộc mỗi endpoint mới) | Feature test gọi `getJson`/`postJson`/`putJson`, assert status + `assertJsonPath('data.x', ...)` + DB (`assertDatabaseHas`) | `app/Module/Identity/Test/Feature/ProfileTest.php` |
| Validate | Gửi thiếu/sai field → `assertUnprocessable()->assertJsonValidationErrors(['field'])` | `RegisterAccountTest.php` |
| Lỗi nghiệp vụ | Dựng trạng thái gây lỗi → assert `status()` của exception + `success=false` + `errors.<field>` nếu có | `ChangePassword`/`Login` trong Identity |
| Auth | Không token / token sai → `assertUnauthorized()`; token đúng → `withToken($model->createToken('test')->plainTextToken)` | `ProfileTest.php`, `LogoutAccountTest.php` |
| Mail / Notification / Event | `Mail::fake()`, `Notification::fake()`, `Event::fake()` rồi `assertSent`/`assertSentTo`/`assertDispatched` | `VerifyEmailNotificationTest.php`, `ApproveRegistrationTest.php` |
| Use case có nhánh phức tạp | Unit test: `app(XxxUseCase::class)->execute(new XxxCommand(...))`, hoặc bind repository giả cho interface | `Test/Unit` |

## Quy tắc
- Mỗi endpoint: ít nhất case thành công, lỗi validate, lỗi nghiệp vụ (AGENTS.md §11); endpoint cần đăng nhập thêm case 401.
- Mỗi Acceptance Criterion ≥ 1 test; ghi AC trong tên (`test_ac3_locked_account_cannot_login`) hoặc comment trên test.
- Tên method `test_<hành_vi>` snake_case, mô tả kết quả mong đợi, không mô tả cách cài đặt.
- Hai loại tài khoản (Youth `users`, ACHD `mentors`) có thể trùng email/id: luồng theo email hoặc theo token phải có test cho cả hai
  loại và case trùng (xem `test_youth_and_mentor_with_same_id_each_see_own_profile`).
- Hai request với token khác nhau trong một test: gọi `$this->app['auth']->forgetGuards()` ở giữa.
- Throttle / hết hạn: dùng `$this->travel(...)` / `Carbon::setTestNow()`, không `sleep`. Không phụ thuộc giờ hệ thống.
- Không gọi dịch vụ ngoài thật: fake Mail/Queue/Http (`Http::fake()`), hoặc bind cài đặt giả cho interface ở `Domain/Port/Out/`.
- Dữ liệu: dùng factory của model; cột bắt buộc phải có giá trị hợp lệ. Không phụ thuộc thứ tự id/sequence (gán tay nếu cần).
- Assert response theo đúng contract FE dùng (skill `api-contract`): envelope `success/code/message/data`, format ngày `d/m/Y`, enum `->value`.
- Trước khi báo xong: `php artisan test` pass và `vendor/bin/pint --dirty` (chạy trong container, AGENTS.md §2).
