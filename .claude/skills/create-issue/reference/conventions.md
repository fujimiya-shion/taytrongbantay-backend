# Quy ước GitHub issue của TayTrongBanTay

Dùng chung cho skill `create-issue`, `plan-issues`. Mọi số liệu dưới đây lấy từ repo thật; đổi thì sửa file này.

## Nơi chứa

| Thứ | Giá trị |
|---|---|
| Project | `TayTrongBanTay Platform`, owner `fujimiya-shion`, số **3** (gom issue của cả 2 repo) |
| Repo backend | `fujimiya-shion/taytrongbantay-backend`: Epic, Decision, Story (trừ Story chỉ có FE), task BE / ADMIN / DEVOPS / QA / DOCS |
| Repo frontend | `fujimiya-shion/taytrongbantay-frontend`: task FE, Story chỉ có phần FE. Bản local: `bash .claude/skills/api-contract/scripts/find-frontend.sh` (máy gốc: `../../NextJS/taytrongbantay-frontend`) |
| Ngôn ngữ issue | **Tiếng Anh** (title + body). BRD thì tiếng Việt |

Sub-issue nối được giữa 2 repo (vd Story #38 backend có task FE `taytrongbantay-frontend#16`).
Tham chiếu chéo repo trong body: `fujimiya-shion/taytrongbantay-backend#21`.

## Phân cấp và mã

```
Epic      [EPIC-NN] <Module> – <scope>                         label type: epic
 └ Story  [US-NN.MM] <business outcome>                        label type: story   (NN = số Epic)
    └ Task [TASK-NN.MM.K][AREA] <technical work>               label type: task    (NN.MM = số Story)
Decision  [DEC-NN] <question>                                  label type: decision (sub-issue của EPIC-00 #1)
```

- Số tiếp theo: chạy `gh_issues.py scan`, lấy số lớn nhất trong nhóm + 1. Không dùng lại số đã có, kể cả số của issue đã đóng / repo kia.
- `AREA` của task → label `area:` → repo:

| AREA | Label | Repo | Chữ trong dòng đầu body |
|---|---|---|---|
| `BE` | `area: backend` | backend | `Backend` |
| `ADMIN` | `area: admin` | backend | `Admin (Filament)` |
| `FE` | `area: frontend` | frontend | `Frontend` |
| `DEVOPS` | `area: devops` | backend | `DevOps` |
| `QA` | `area: qa` | backend | `QA` |
| `DOCS` | `area: docs` | backend | `Docs` |

- Một task = một PR, một người, ≤ 3 ngày (Size ≤ L). Lớn hơn thì tách.
- Story có cả BE lẫn FE: tách task `[BE]` và `[FE]` riêng, cùng Story cha.

## Label

| Nhóm | Giá trị | Bắt buộc |
|---|---|---|
| Loại | `type: epic` / `type: story` / `type: task` / `type: decision` | luôn |
| Ưu tiên | `priority: P0` (MVP bắt buộc) / `P1` / `P2` / `P3` | luôn |
| Module | `module: identity` / `catalog` / `question-bank` / `game` / `room` / `core` / `admin` | khi gắn với module (DevOps thuần thì bỏ) |
| Khu vực | `area: backend` / `frontend` / `admin` / `devops` / `qa` / `docs` | task |
| Chờ quyết định | `needs decision` | Story / Task bị chặn bởi một DEC chưa chốt |

Không tạo label mới; thiếu thì hỏi người dùng.

## Milestone (giống nhau ở 2 repo)

`M0 · BRD sign-off & decisions`, `Sprint 1 · Identity, Catalog, QuestionBank`, `Sprint 2 · Game & camera`,
`Sprint 3 · Realtime rooms`, `Sprint 4 · Load test & hardening`, `UAT & acceptance`.
Kiểm tra lại bằng `gh api repos/<repo>/milestones --jq '.[].title'`. Decision → `M0 ...`. Task theo milestone của Story.

## Field trong Project 3

| Field | Lựa chọn | Script tự suy ra |
|---|---|---|
| Status | Backlog, Todo, In Progress, In Review, Done | `Backlog` (đổi bằng `defaults.status`) |
| Priority | P0–P3 | từ label `priority:` |
| Module | Identity, Catalog, QuestionBank, Game, Room, Core, Admin, DevOps | từ label `module:` (`area: devops` → DevOps) |
| Category | Feature, Bug, Refactor, Chore, Docs, Decision | Decision / Bug / Docs / còn lại Feature |
| Size | XS, S, M, L, XL | **không**, phải khai báo cho Story và Task |
| Start date / Target date | ngày | Target date = hạn milestone; Start date khai báo cho Epic |
| Estimate | số | không bắt buộc |

## Mẫu body

Dòng đầu là "thẻ" tóm tắt (blockquote). Cuối body luôn có dòng tham chiếu BRD.

### Epic
```markdown
> **Epic** · Module `<Module>` · <Milestone> · <YYYY-MM-DD> → <YYYY-MM-DD>

## Goal (What)
## Business value (Why)
## Users involved (Who)
## Scope
**In scope**
- ...
**Out of scope**
- ...
## Epic completion criteria
- [ ] All User Stories in the Epic meet their acceptance criteria on staging
## Dependencies / pending decisions
- #<DEC>
## User Stories
See the **Sub-issues** of this Epic.

---
Reference: Phase 1 BRD – section <x> (`docs/BRD_TayTrongBanTay_Phase1.docx`)
```

### User Story
```markdown
> **User Story** · Epic #<n> · Module `<Module>` · <Milestone> · Priority P<x> · Size <S>

## User Story
**As a** <role>,
**I want** <capability>,
**so that** <benefit>.

## Context
## Business rules
1. ...
## Acceptance Criteria
### AC1 – <name>
- **Given** ...
- **When** ...
- **Then** ...
## Dependencies
- #<n>
## Definition of Done
- [ ] All acceptance criteria are met
- [ ] Automated tests (API feature tests, frontend tests where applicable)
- [ ] Code reviewed and merged into `main`
- [ ] Running on staging, confirmed by PO/BA
- [ ] Documentation updated if usage changes
## Tasks
See the **Sub-issues** of this Story.

---
Reference: Phase 1 BRD – section <x> (`docs/BRD_TayTrongBanTay_Phase1.docx`)
```

Vai trò dùng trong Story: Guest, Youth member, ACHD, Admin, super_admin. AC viết Given/When/Then, mỗi AC kiểm chứng được bằng test.

### Task
```markdown
> **Task** · <Backend|Admin (Filament)|Frontend|DevOps|QA|Docs> · Story #<n> · <Milestone> · Priority P<x> · Size <S>

## Description
## To do
- [ ] ...
## Done when
- [ ] ...
- [ ] Pint clean, tests pass, PR reviewed          (BE/ADMIN; FE: lint + tests pass, PR reviewed)
## Related
- #<story> (User Story)
- #<task phụ thuộc>
```

Task BE: nêu tên use case / endpoint / bảng theo AGENTS.md (vd `ApproveRegistration use case`, `POST /api/v1/...`), không viết code.

### Decision
```markdown
> **Decision** · Epic #1 · Due <YYYY-MM-DD> · Decided by: Product owner (PO)

## Question
## Options
| Option | Pros | Cons |
|---|---|---|
## BA / tech lead recommendation
## Impact while undecided
Changes the scope of #<story> ...
## Outcome (fill in when decided)
- **Decision:** 
- **Date:** 
- **Decided by:** 
- [ ] BRD updated
- [ ] `needs decision` label removed from affected issues

---
Reference: Phase 1 BRD – section 7.2 (`docs/BRD_TayTrongBanTay_Phase1.docx`)
```

## Plan JSON cho `gh_issues.py apply`

Xem docstring đầu `scripts/gh_issues.py`. Tóm tắt:
- Mỗi issue có `key` nội bộ; `parent` là `#n` (issue đã có), `owner/repo#n`, hoặc `key` đứng trước trong plan.
- Trong title/body dùng `{{KEY}}` để trỏ tới issue trong plan, script thay bằng `#số` / `owner/repo#số` khi tạo.
- Thứ tự trong plan: cha trước con (Decision → Epic → Story → Task).
- Body dài: `body_file` (đường dẫn tương đối theo file plan).
- Kết quả ghi vào `<plan>.result.json` (key → số issue, URL). Chạy lại `apply` sẽ bỏ qua issue đã tạo → dùng để chạy tiếp khi lỗi giữa chừng.
