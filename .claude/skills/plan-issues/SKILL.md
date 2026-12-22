---
name: plan-issues
description: Tách một mô tả nghiệp vụ (đoạn văn, ghi chú họp, file, hoặc một mục BRD) thành cây GitHub issue Epic → User Story → Task (+ Decision cho câu hỏi còn mở) của TayTrongBanTay, cho người dùng duyệt plan, rồi tạo hàng loạt, gắn vào Project "TayTrongBanTay Platform", nối sub-issue, và cuối cùng cập nhật BRD lên phiên bản mới (skill update-brd). Dùng khi được yêu cầu "lên danh sách issue/task cho tính năng ...", "break down yêu cầu này", "tạo epic/story/task từ mô tả", "planning sprint từ BRD".
argument-hint: <mô tả nghiệp vụ | đường dẫn file> [ghi chú: milestone, ưu tiên, chỉ BE...]
---

# Mô tả nghiệp vụ → Epic → Story → Task → BRD

Tham số nhận được: `$ARGUMENTS`
- Văn bản mô tả, hoặc đường dẫn file (`.md`, `.txt`, `.docx` → đọc bằng `brd_docx.py to-md`). Ghi chú của người dùng ưu tiên hơn playbook này.
- Quy ước mã, label, repo, milestone, field, mẫu body: [../create-issue/reference/conventions.md](../create-issue/reference/conventions.md). Đọc trước.
- Script: `S=.claude/skills/create-issue/scripts/gh_issues.py`, `B=.claude/skills/update-brd/scripts/brd_docx.py`.

## 1. Thu thập bối cảnh (không đoán)
```bash
python3 $S scan                                                   # mã đã dùng ở cả 2 repo
gh issue list --state open --label "type: epic" ; gh issue list --state all --label "type: story" --limit 300
gh issue list -R fujimiya-shion/taytrongbantay-frontend --state all --label "type: story"
gh api repos/fujimiya-shion/taytrongbantay-backend/milestones --jq '.[] | "\(.title) \(.due_on)"'
python3 $B to-md docs/BRD_TayTrongBanTay_Phase1.docx <tmp>/brd.md      # BRD hiện tại
ls app/Module                                                     # module đang có
FE=$(bash .claude/skills/api-contract/scripts/find-frontend.sh)  # repo FE trên máy (chỉ đọc)
ls "$FE/src/sites/quiz.taytrongbantay.com/"{features,repositories} # màn hình / API FE đang có
```
- Có repo FE: đọc `features/`, `repositories/` để task `[FE]` gọi đúng tên màn hình / repository sẵn có, và biết phần FE nào đã làm
  (vd đã có mock → task FE chỉ còn "nối API thật"). Không có repo FE thì viết task `[FE]` ở mức nghiệp vụ và nói rõ trong báo cáo.
- Tính năng đã có Epic/Story phủ → thêm Story/Task vào Epic có sẵn (parent `#n`), không tạo Epic trùng. Story có sẵn mà chỉ thiếu task → chỉ thêm Task.
- Đối chiếu với BRD: mâu thuẫn với quyết định đã chốt (BRD 7.1) thì nêu ra, không tự chọn.

## 2. Phân tích mô tả
Lập bảng nháp (chỉ trong đầu / file tạm):
1. **Vai trò** tham gia (Guest, Youth member, ACHD, Admin, super_admin...).
2. **Khả năng** người dùng cần → mỗi khả năng có giá trị riêng, kiểm thử độc lập = 1 Story (INVEST). Story quá lớn (> 1 sprint, > ~5 AC) thì tách.
3. **Luật nghiệp vụ** → Business rules đánh số trong Story; mỗi luật có ít nhất 1 AC Given/When/Then.
4. **Câu hỏi chưa rõ**:
   - Làm đổi cấu trúc cây (có Story này không, thuộc module nào, ai làm) → hỏi người dùng ngay (AskUserQuestion, tối đa 4 câu/lần).
   - Chỉ đổi chi tiết hành vi, PO phải quyết → tạo issue **Decision** `[DEC-NN]` + label `needs decision` trên Story/Task bị ảnh hưởng.
5. **Task** cho mỗi Story theo tầng: `[BE]` (use case / API / migration theo AGENTS.md), `[ADMIN]` (màn Filament `/admin` hoặc `/mentor`),
   `[FE]` (trang game, repo frontend), `[DEVOPS]`, `[QA]`, `[DOCS]` khi thật sự cần. Task ≤ 3 ngày (Size ≤ L), một PR.
6. **Ưu tiên / milestone / size**: theo ghi chú người dùng; không có thì P0 nếu MVP bắt buộc, milestone theo lộ trình BRD 7.3, size ước lượng.
7. **Phụ thuộc**: Story/Task phụ thuộc nhau → ghi trong `## Dependencies` / `## Related` bằng `{{KEY}}`.

## 3. Viết plan (thư mục tạm, vd scratchpad của session: `<tmp>/plan-<slug>/`)
```
plan.json           thứ tự: Decision → Epic → Story → Task (cha trước con)
bodies/<key>.md     body từng issue, tiếng Anh, đúng mẫu
overview.md         bảng tóm tắt cho người dùng duyệt
```
- Key gợi ý: `D1`, `E1`, `S1`, `S1T1`... Tham chiếu trong body bằng `{{S1}}`, kể cả dòng đầu (`Story {{S1}}`, `Epic {{E1}}` hoặc `Epic #3` nếu cha có sẵn).
- `parent`: Story → Epic, Task → Story, Decision → `#1` (EPIC-00).
- `fields.Size` cho Story và Task; `fields."Start date"` cho Epic mới. Status mặc định `Backlog`.
- Mã liên tục, không nhảy số: US-NN.(max+1), TASK-NN.MM.(max+1).

`overview.md`:
```markdown
| Key | Mã | Repo | Title | Priority | Size | Milestone | Parent |
|---|---|---|---|---|---|---|---|
| E1 | EPIC-11 | BE | Reporting – ... | P1 | – | Sprint 3 | – |
| S1 | US-11.01 | BE | ... | P1 | M | Sprint 3 | E1 |
| S1T1 | TASK-11.01.1 [BE] | BE | ... | P1 | S | Sprint 3 | S1 |
```
Kèm: số issue theo loại, danh sách Decision mới và Story bị `needs decision`, giả định đã đặt ra.

## 4. Duyệt rồi tạo
1. `python3 $S apply <dir>/plan.json --dry-run` phải sạch lỗi (label, milestone, field, ID trùng, parent).
2. Gửi người dùng `overview.md` + giả định + câu hỏi còn lại. Tạo hàng loạt issue là việc ra ngoài, khó thu hồi:
   **chỉ tạo khi người dùng đồng ý plan**. Sửa plan theo góp ý, dry-run lại.
3. `python3 $S apply <dir>/plan.json` → tạo, gắn Project 3, set field, nối sub-issue, thay `{{KEY}}`.
   Lỗi giữa chừng: sửa nguyên nhân, chạy lại cùng lệnh (script đọc `plan.result.json`, làm nốt phần còn thiếu, không tạo trùng).
4. Kiểm tra nhanh: `gh api repos/<repo>/issues/<epic>/sub_issues --jq '.[].title'`, mở Project xem field.

## 5. Cập nhật BRD (bắt buộc sau khi tạo xong)
Theo skill `update-brd`, đầu vào là mô tả nghiệp vụ gốc + `<dir>/plan.result.json`:
nghiệp vụ mới vào đúng mục BRD, Decision mới vào 7.2, tăng phiên bản, ghi lịch sử phiên bản kèm số Epic/Story.
Nếu người dùng không muốn cập nhật BRD lần này thì nói rõ BRD đang lệch với issue.

## 6. Báo cáo
- Cây issue có link (Epic → Story → Task), Decision mới, issue có `needs decision`.
- Giả định đã đặt (priority, milestone, size) để người dùng chỉnh trên Project.
- Phiên bản BRD mới và tóm tắt thay đổi; file BRD chưa commit (chỉ commit khi được yêu cầu, không commit trên `main`/`develop`).
