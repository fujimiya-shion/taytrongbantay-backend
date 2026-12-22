---
name: implement-ticket
description: Quy trình end-to-end để implement một GitHub issue của taytrongbantay-backend (đọc issue + User Story cha, tạo branch, sinh khung bằng make:feature/make:action, code đủ các tầng Request → Command → UseCase → Repository → Model, test, pint, route:list, báo cáo, chuẩn bị PR). Dùng khi được yêu cầu implement / làm / code một ticket như "#106" hoặc "làm API đổi mật khẩu".
argument-hint: <issue-number> [ghi chú thêm]
---

# Implement một GitHub ticket

## Cách gọi
```
/implement-ticket 106
/implement-ticket #106 chưa cần phân trang
"làm issue #106"   (câu tự nhiên cũng kích hoạt skill này)
```
Tham số nhận được: `$ARGUMENTS`
- Token đầu = số issue (cho phép `#`). Phần còn lại = ghi chú của người dùng, **ưu tiên hơn** playbook này khi mâu thuẫn.
- Không có số issue → `gh issue list --state open --label "area: backend"` rồi hỏi làm issue nào. Không tự đoán.
- Kết quả: branch ticket có code + test, `artisan test` / `pint` xanh (hoặc báo trung thực), bản tóm tắt.
  Chỉ commit / push / tạo PR khi được yêu cầu rõ.

## 1. Hiểu ticket
```bash
gh issue view <n>
gh issue view <n> --comments      # làm rõ thường nằm trong comment
gh issue view <story>             # ticket BE thường là "Backend part of #38": AC nằm ở User Story cha
```
- Đọc kỹ Acceptance Criteria (thường ở story cha), To do, Done when, Out of Scope, Open Questions, Dependencies.
- Nghiệp vụ gốc: `docs/BRD_TayTrongBanTay_Phase1.docx` (chỉ đọc khi ticket/story chưa đủ rõ).
- Open Question làm đổi hành vi cần code → hỏi người dùng trước. Còn lại chọn phương án ticket đề xuất và nói rõ.
- Dependencies chưa xong (vd cần bảng/module chưa có, PR khác chưa merge) → báo người dùng, hỏi có làm phần không phụ thuộc không.
- Nhớ AGENTS.md §1: luồng tra tài khoản theo email phải nhận `AccountType` trong Command.

## 2. Checkout branch ticket (bắt buộc, trước khi sửa bất kỳ file nào)

Không bao giờ code trên `main` hoặc `develop`. Một ticket = một branch, tạo từ `origin/develop` mới nhất.
Tên: `<type>/<issue>-<slug>` — `feat` | `fix` | `docs` | `chore` | `refactor`; slug 2–5 từ kebab-case. Vd `feat/106-profile-update`.

```bash
git status --porcelain                    # 1. phải rỗng
git fetch origin --prune
git branch -a --list "*/<n>-*" "*<n>-*"   # 2. branch của issue đã tồn tại?
```
1. Working tree bẩn → dừng, hỏi người dùng (commit / stash / bỏ). Không tự stash/reset.
2. Branch đã có → `git switch <branch>` (hoặc `git switch --track origin/<branch>`) rồi `git pull --ff-only`.
3. Chưa có → `git switch -c feat/<n>-<slug> origin/develop`.
4. Xác nhận `git branch --show-current`, ghi lại commit gốc `git log --oneline -1 origin/develop`.

## 3. Thu thập dữ kiện (không đoán tên bảng/cột/field)
- Module sở hữu nghiệp vụ: label `module: <x>` của issue → `app/Module/<X>/`. Chưa có module → `module:make <X> --api` (hỏi trước nếu không chắc).
- Đọc code sẵn có trước khi tạo mới:
  ```bash
  ls app/Module/<X>/{Domain/Model,Domain/Enum,Domain/Exception,Application/UseCase,Inbound/Rest/V1/Dto}
  grep -rn "Route::" app/Module/*/Inbound/Rest/V1/Route/api.php
  docker compose exec -u sail app php artisan route:list --path=api
  ```
- Cần dữ liệu module khác → inject **use case** của module đó (AGENTS.md §5), không dùng repository/model của nó.
- Tra bảng "Class có sẵn" ở AGENTS.md §3 trước khi viết helper.
- Endpoint sẽ được FE dùng: theo skill `api-contract` (envelope, format ngày, enum, lỗi). Tìm repo FE trên máy:
  `FE=$(bash .claude/skills/api-contract/scripts/find-frontend.sh)` (không có thì báo người dùng và làm tiếp backend).
  Ticket có task `[FE]` anh em (cùng Story, repo frontend) hoặc FE đã có repository / mock cho endpoint này
  (`$FE/src/sites/*/repositories/**`, `*.mock.ts`, `dtos/`) thì đọc để khớp URL, tên field, format — chỉ đọc, không sửa, không chạy lệnh trong FE.
  Lệch với ticket thì hỏi người dùng bên nào đúng.

## 4. Implement (đúng thứ tự)
Theo skill `scaffold-feature` cho lệnh sinh khung và checklist điền TODO.
1. **Sinh khung**: CRUD → `make:feature <Entity> <Module> [--actions=...]`; hành động khác → `make:action <VerbObject> <Module> [--query]`.
2. **Schema**: migration (`module:make-migration`, không sửa migration đã commit), Model (`$fillable`, `$hidden`, cast, quan hệ), Enum.
3. **Repository**: method riêng khai báo trong interface, cài đặt trong `<Model>Repository`, binding trong `<Module>ServiceProvider`.
4. **Command / Output** `final readonly`, chỉ dữ liệu.
5. **UseCase**: logic nghiệp vụ, ghi nhiều bảng → `DB::transaction`; lỗi nghiệp vụ → exception `extends BusinessException`
   (`module:make-exception`), có `errors:` theo field nếu gắn với một ô form.
6. **FormRequest** `rules()` + `toCommand()` (key trùng tham số Command); **Resource** field trả ra.
7. **Controller** mỏng, gọi đúng 1 use case, `$this->success(...)`; **Route** name `<module>.<resource>.<action>`,
   `auth:sanctum` chỉ cho nhóm route cần đăng nhập.
8. Config mới → `Config/config.php` của module + biến trong `.env.example` (không sửa `.env`). Chuỗi gửi cho người dùng (mail) →
   `Infrastructure/Lang/{en,vi}`.
9. Không thêm package mới nếu ticket không yêu cầu; cần thì hỏi.

## 5. Test mọi AC
Theo skill `write-tests`. Mỗi AC ít nhất một test; ghi AC trong tên test (`test_ac2_rejects_duplicate_email`) hoặc comment ngay trên test.
```bash
docker compose exec -u sail app php artisan test
docker compose exec -u sail app vendor/bin/pint --dirty
docker compose exec -u sail app php artisan route:list --path=api   # nếu thêm endpoint
```
Đi hết checklist AGENTS.md §12 trước khi báo xong.

## 6. Báo cáo / PR
- Tóm tắt: file theo tầng, endpoint (method + path + auth), quyết định cho Open Question, AC nào đã test thế nào, phần chưa làm.
- Chỉ khi người dùng yêu cầu:
  ```bash
  git branch --show-current                 # phải là branch ticket
  git add <file cụ thể>                      # không add .env*
  git commit -m "feat(<module>): <tóm tắt tiếng Anh> (#<n>)"
  git push -u origin HEAD
  gh pr create --base develop --title "feat(<module>): <tóm tắt> (#<n>)" --body "<body>"
  ```
- PR body (tiếng Việt, theo mẫu các PR trước, vd #193): `## Tóm tắt` (+ `Closes #<n>`), `## Các thay đổi chính`
  (endpoint, use case, exception, migration), `## Ghi chú` (phụ thuộc, việc còn lại), `## Kiểm tra` (checklist: kết quả
  `artisan test` với số test pass, `pint --dirty`, `route:list`).
- **Không** thêm `Co-Authored-By` hay dòng "Generated with …" của AI vào commit/PR.
- PR body bắt buộc có `Closes #<n>`.
