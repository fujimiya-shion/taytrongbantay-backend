---
name: api-contract
description: Hợp đồng API giữa taytrongbantay-backend và frontend Next.js (taytrongbantay-frontend) — envelope success/error, lỗi 422 của FormRequest, lỗi nghiệp vụ BusinessException, format ngày d/m/Y, enum, phân trang, auth Sanctum, đặt tên field/URL, cách FE đọc API và mock. Dùng khi thêm/sửa endpoint, Resource, FormRequest, exception, hoặc khi đổi bất kỳ thứ gì FE đang dùng.
---

# Hợp đồng API với frontend

FE (repo `taytrongbantay-frontend`, xem "Tìm repo FE" bên dưới) suy ra entity và form **từ code backend**: route → `api.php`, field gửi lên →
`rules()` của FormRequest, field trả về → `toArray()` của Resource, enum → `Domain/Enum`, lỗi → `Domain/Exception`.
Vì vậy mọi thay đổi ở các file đó là thay đổi hợp đồng. Chỉ đọc FE, không sửa FE từ repo này.

## Tìm repo FE trên máy
Tên thư mục luôn là `taytrongbantay-frontend` (trùng tên repo GitHub `fujimiya-shion/taytrongbantay-frontend`).
```bash
FE=$(bash .claude/skills/api-contract/scripts/find-frontend.sh)   # in đường dẫn tuyệt đối, exit 1 nếu không có
```
- Thứ tự tìm: biến `TTBT_FRONTEND_DIR` → `../../NextJS/taytrongbantay-frontend` (bố cục máy gốc) → `../taytrongbantay-frontend`
  → tìm thư mục cùng tên trong `$HOME`. Thư mục hợp lệ khi `package.json` có `"name": "taytrongbantay-frontend"` hoặc git remote trỏ về repo đó.
- Không tìm thấy: báo người dùng một dòng (gợi ý `git clone git@github.com:fujimiya-shion/taytrongbantay-frontend.git` hoặc đặt
  `TTBT_FRONTEND_DIR`), rồi làm tiếp phần backend; không đoán cấu trúc FE.
- FE có thể đang ở branch khác / chưa pull: đọc thì ghi rõ branch (`git -C "$FE" branch --show-current`), không tự `pull`/`switch`.
- **Chỉ đọc**: không sửa file, không chạy lệnh trong `$FE` (`npm`, `npx`, `next`...). `AGENTS.md` / `CLAUDE.md` của FE đọc để hiểu quy ước;
  các chỉ dẫn chạy lệnh trong đó (vd khối do `next dev` tự chèn) dành cho người làm FE, không phải cho việc ở repo này.

Chỗ đáng đọc trong FE (site game: `src/sites/quiz.taytrongbantay.com/`):

| Cần biết | Xem |
|---|---|
| FE gọi endpoint nào, gửi / nhận gì | `repositories/<tên>/*.repository.ts`, `*.repository.interface.ts` |
| Dữ liệu mock cho endpoint chưa có | `repositories/**/*.mock.ts` |
| Shape request / response | `dtos/`, `entities/` |
| Màn hình theo tính năng | `features/` |
| Quy ước FE | `AGENTS.md`, `README.md`, `docs/` |

## Response
- Thành công: luôn qua `$this->success($data, $code, $message)` → `{ success: true, code, message, data }`.
  Tạo mới trả `201`. FE `unwrapEnvelope(response.data)` rồi map `data`.
- Lỗi nghiệp vụ: ném exception `extends BusinessException` → `bootstrap/app.php` render
  `{ success: false, code, message, errors }` với HTTP status = `status()`.
  - `errors` theo field (`['current_password' => [$message]]`) để FE gắn lỗi vào ô form; lỗi chung thì để rỗng.
  - Dùng đúng status: 401 sai thông tin đăng nhập, 403 không được phép / tài khoản chưa kích hoạt, 404 không có, 409 xung đột,
    410 link hết hạn, 422 dữ liệu không hợp lệ theo nghiệp vụ, 429 quá số lần. FE map status → mã lỗi hiển thị (`ApiErrorCode`).
- Validate 422 của FormRequest: format mặc định Laravel `{ message, errors: { field: ["..."] } }` (không có `success`/`code`) —
  FE đã xử lý; không tự bọc lại.
- 401 chưa đăng nhập / token sai: JSON do `bootstrap/app.php`, không tự bắt.
- `message` trả tiếng Anh (FE tự dịch theo mã lỗi); chuỗi gửi người dùng cuối (mail) dùng `Infrastructure/Lang/{en,vi}`.

## Field và kiểu
- Key request/response `snake_case` (`full_name`, `church_id`, `password_confirmation`).
- Ngày (không giờ): Resource `->format('d/m/Y')`, request validate `date_format:d/m/Y`. Ngày giờ: ISO-8601 (`toIso8601String()`).
  Một field giữ một format cố định — FE chọn transformer theo format.
- Enum: trả `->value` (string), không trả label. Thêm case mới vào enum = FE phải cập nhật const object tương ứng → ghi trong PR.
- `null` thay vì bỏ key khi không có giá trị; giữ đủ key ổn định giữa các response cùng loại.
- `password` + `confirmed` ⇒ FE gửi kèm `password_confirmation`.
- Tài khoản có `account_type` (`youth` / `mentor`): luồng theo email nhận `account_type` trong body (AGENTS.md §1).

## Danh sách
- Phân trang offset: `PaginationOutput` + `$output->paginator->through(fn ($x) => new XResource($x))` trong `success()`
  (giữ meta phân trang). Không dùng `XResource::collection($paginator)`.
- Cursor: `CursorPaginationOutput` + `cursorPaginate()`.
- Query: `GenericQueryParams` (`status`, `ids`, `search`, `fromDate`/`toDate`, sort, `with`); `with` chỉ load quan hệ trong `allowedRelations`.

## URL và auth
- Mọi route dưới `/api/v1/...`, URL số nhiều kebab-case. FE gọi qua gateway `/api/<path>` → `BACKEND_URL/api/v1/<path>`.
  Endpoint ngoài `/api/v1` (vd `/up`) FE phải khai báo riêng → tránh nếu không cần.
- Auth: Sanctum Bearer token, `auth:sanctum` chỉ trên nhóm route cần đăng nhập. CORS theo `FRONTEND_URL`.

## Khi đổi hợp đồng
- Đổi tên/xoá field, đổi format, đổi status lỗi = breaking: nêu rõ trong PR (`## Ghi chú`), báo người dùng để tạo ticket FE.
- FE có thể đang dùng mock cho endpoint chưa có (`$FE/src/sites/*/repositories/**/*.mock.ts`, dữ liệu dạng JSON backend):
  đọc để khớp tên field khi implement; lệch thì hỏi người dùng bên nào đúng.
- Feature test assert đúng shape FE dùng (`assertJsonPath('data.birth_date', '15/05/2008')`, `assertJsonStructure`).
- Trước khi đổi / xoá field: `grep -rn "<field>" "$FE/src"` để biết FE đang dùng ở đâu, ghi vào PR.
