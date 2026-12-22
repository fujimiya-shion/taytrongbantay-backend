---
name: create-issue
description: Tạo MỘT GitHub issue (Epic, User Story, Task, Decision, bug) cho TayTrongBanTay từ mô tả của người dùng — đúng mã [US-..]/[TASK-..], label, milestone, mẫu body — rồi gắn vào GitHub Project "TayTrongBanTay Platform" (Status, Priority, Module, Size, Category, ngày) và nối làm sub-issue của issue cha. Dùng khi được yêu cầu "tạo issue", "tạo task cho ...", "thêm story vào epic #3", "log bug ...". Muốn tách cả một mô tả nghiệp vụ thành Epic → Story → Task thì dùng plan-issues.
argument-hint: <mô tả issue> [parent #n] [repo/area/priority/size/milestone nếu đã biết]
---

# Tạo một GitHub issue và gắn vào Project

Tham số nhận được: `$ARGUMENTS`

Quy ước (mã, label, repo, milestone, field, mẫu body): [reference/conventions.md](reference/conventions.md). Đọc trước khi viết.
Script: `python3 .claude/skills/create-issue/scripts/gh_issues.py` (gọi `gh`; cần scope `project`).

## 1. Xác định loại issue và vị trí
1. Loại: Epic / Story / Task / Decision / bug. Không rõ thì suy từ mô tả (kết quả cho người dùng → Story; việc kỹ thuật → Task; câu hỏi chờ PO → Decision).
2. Issue cha:
   - Task cần Story cha, Story cần Epic cha, Decision thuộc Epic #1. Người dùng nêu số thì dùng số đó.
   - Không nêu: tìm ứng viên bằng `gh issue list --state all --label "type: story" --search "<từ khoá>"` (và repo frontend), đọc `gh issue view <n>`. Có một ứng viên rõ ràng thì dùng và nói ra; nhiều ứng viên hoặc không có thì hỏi.
3. Repo theo AREA (bảng trong conventions.md): FE → frontend, còn lại → backend.
4. Mã: `python3 .claude/skills/create-issue/scripts/gh_issues.py scan`, lấy số lớn nhất trong nhóm của cha + 1
   (vd Story US-02.09 đã có TASK-02.09.1 → TASK-02.09.2).

## 2. Viết nội dung
- Tiếng Anh, đúng mẫu body của loại đó. Dòng đầu body ghi Story/Epic cha, milestone, priority, size.
- Lấy milestone, priority, module từ issue cha nếu người dùng không nói. Size: ước lượng (XS < 2h, S ≤ ½ ngày, M ≤ 1 ngày, L ≤ 3 ngày, XL thì tách).
- Story: AC Given/When/Then, business rule đánh số. Task: To do dạng checklist cụ thể, Done when.
- Tra BRD khi cần ngữ cảnh: `python3 .claude/skills/update-brd/scripts/brd_docx.py to-md docs/BRD_TayTrongBanTay_Phase1.docx <tmp>/brd.md`.
- Không bịa tên bảng/cột/endpoint: task BE thì xem code (`app/Module/...`) hoặc giữ ở mức nghiệp vụ.
- Task `[FE]` hoặc bug FE: tìm repo FE bằng `FE=$(bash .claude/skills/api-contract/scripts/find-frontend.sh)`, đọc
  `$FE/src/sites/quiz.taytrongbantay.com/{features,repositories}` để gọi đúng tên màn hình / repository (chỉ đọc). Không có repo FE thì giữ ở mức nghiệp vụ.

## 3. Xác nhận rồi tạo
1. Ghi plan 1 phần tử vào thư mục tạm (scratchpad của session), body để trong file `.md` cạnh plan:
   ```json
   {"issues": [{"key": "T1", "repo": "fujimiya-shion/taytrongbantay-backend",
     "title": "[TASK-02.09.2][ADMIN] ...", "body_file": "t1.md",
     "labels": ["type: task", "area: admin", "module: identity", "priority: P0"],
     "milestone": "Sprint 1 · Identity, Catalog, QuestionBank", "assignees": [],
     "parent": "#40", "fields": {"Size": "M"}}]}
   ```
2. `gh_issues.py apply <plan.json> --dry-run` phải sạch lỗi.
3. Cho người dùng xem: title, repo, parent, labels, milestone, field, và body. Tạo issue là việc ra ngoài (người khác thấy ngay),
   nên **hỏi xác nhận trước khi tạo**, trừ khi người dùng đã nói rõ "tạo luôn".
4. `gh_issues.py apply <plan.json>` → tạo issue, thêm vào Project 3, set field, nối sub-issue.

## 4. Sau khi tạo
- Báo: link issue, Project field đã set, cha.
- Issue phụ thuộc một Decision chưa chốt → có label `needs decision` và ghi `#DEC` trong Dependencies.
- Nội dung làm thay đổi nghiệp vụ trong BRD (yêu cầu mới, đổi luật, quyết định mới) → đề nghị chạy skill `update-brd`. Task kỹ thuật thuần thì không cần.
- Lỗi giữa chừng: sửa nguyên nhân rồi chạy lại `apply` với cùng file plan. Script đọc `<plan>.result.json`, không tạo lại issue đã có,
  và làm nốt bước còn thiếu (gắn Project, set field, nối sub-issue).
