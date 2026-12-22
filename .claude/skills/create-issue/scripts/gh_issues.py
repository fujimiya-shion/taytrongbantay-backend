#!/usr/bin/env python3
"""Tạo GitHub issue theo plan JSON, gắn vào GitHub Project, set field, nối sub-issue.

Dùng chung cho skill create-issue (1 issue) và plan-issues (Epic → Story → Task).
Chỉ dùng thư viện chuẩn + `gh` CLI (cần scope `project`: `gh auth refresh -s project`).

    gh_issues.py scan                         # ID đã dùng (EPIC/US/TASK/DEC) ở mọi repo của project
    gh_issues.py apply plan.json --dry-run    # kiểm tra plan, không tạo gì
    gh_issues.py apply plan.json              # tạo thật; kết quả ghi vào plan.result.json

Plan JSON:
{
  "project": {"owner": "fujimiya-shion", "number": 3},          # tuỳ chọn, đây là mặc định
  "defaults": {"repo": "fujimiya-shion/taytrongbantay-backend", "status": "Backlog"},
  "issues": [
    {
      "key": "E1",                                  # khoá nội bộ, dùng trong parent / {{E1}}
      "repo": "fujimiya-shion/taytrongbantay-backend",  # mặc định defaults.repo
      "title": "[EPIC-11] Reporting – ...",
      "body": "...",  hoặc  "body_file": "epic.md",   # đường dẫn tương đối theo file plan
      "labels": ["type: epic", "module: game", "priority: P0"],
      "milestone": "Sprint 2 · Game & camera",      # tuỳ chọn, đúng tên milestone của repo
      "assignees": ["fujimiya-shion"],              # tuỳ chọn
      "parent": "#3" | "E1" | "owner/repo#12",      # tuỳ chọn: issue cha (sub-issue)
      "fields": {"Size": "M", "Start date": "2026-12-14"}   # tuỳ chọn, ghi đè giá trị suy ra
    }
  ]
}

Trong body / title, `{{KEY}}` được thay bằng `#<số>` (cùng repo) hoặc `owner/repo#<số>` (khác repo).
Field project tự suy ra nếu không khai báo: Status ← defaults.status, Priority ← label `priority: Px`,
Module ← label `module: x` (hoặc `area: devops` → DevOps), Category ← loại issue, Target date ← hạn milestone.
"""

from __future__ import annotations

import argparse
import json
import re
import subprocess
import sys
from pathlib import Path

DEFAULT_OWNER = "fujimiya-shion"
DEFAULT_PROJECT = 3
DEFAULT_REPO = "fujimiya-shion/taytrongbantay-backend"
ID_RE = re.compile(r"\[(EPIC|US|TASK|DEC)-([\d.]+)\]")
PLACEHOLDER_RE = re.compile(r"\{\{([A-Za-z0-9_.-]+)\}\}")
MODULE_MAP = {
    "identity": "Identity",
    "catalog": "Catalog",
    "question-bank": "QuestionBank",
    "game": "Game",
    "room": "Room",
    "core": "Core",
    "admin": "Admin",
}


class PlanError(Exception):
    pass


def gh(*args: str, input_text: str | None = None) -> str:
    proc = subprocess.run(["gh", *args], input=input_text, capture_output=True, text=True)
    if proc.returncode != 0:
        raise RuntimeError(f"gh {' '.join(args)}\n{proc.stderr.strip()}")
    return proc.stdout


def gh_json(*args: str):
    return json.loads(gh(*args))


# ---------------------------------------------------------------- project metadata


class Project:
    def __init__(self, owner: str, number: int):
        self.owner = owner
        self.number = number
        view = gh_json("project", "view", str(number), "--owner", owner, "--format", "json")
        self.id = view["id"]
        fields = gh_json("project", "field-list", str(number), "--owner", owner, "--format", "json", "--limit", "100")
        self.fields = {f["name"]: f for f in fields["fields"]}
        self._repos: set[str] | None = None

    def field(self, name: str) -> dict:
        if name not in self.fields:
            raise PlanError(f"Project không có field '{name}'. Có: {', '.join(sorted(self.fields))}")
        return self.fields[name]

    def validate_value(self, name: str, value: str) -> None:
        f = self.field(name)
        if f["type"] == "ProjectV2SingleSelectField":
            options = [o["name"] for o in f["options"]]
            if value not in options:
                raise PlanError(f"Field '{name}' không có lựa chọn '{value}'. Có: {', '.join(options)}")
        elif name.lower().endswith("date") and not re.fullmatch(r"\d{4}-\d{2}-\d{2}", value):
            raise PlanError(f"Field '{name}' cần ngày YYYY-MM-DD, nhận '{value}'")

    def set_value(self, item_id: str, name: str, value: str) -> None:
        f = self.field(name)
        args = ["project", "item-edit", "--id", item_id, "--project-id", self.id, "--field-id", f["id"]]
        if f["type"] == "ProjectV2SingleSelectField":
            option = next(o for o in f["options"] if o["name"] == value)
            args += ["--single-select-option-id", option["id"]]
        elif name.lower().endswith("date"):
            args += ["--date", value]
        elif name == "Estimate":
            args += ["--number", value]
        else:
            args += ["--text", value]
        gh(*args)

    def repos(self) -> set[str]:
        """Các repo có issue trong project (để scan ID)."""
        if self._repos is None:
            items = gh_json("project", "item-list", str(self.number), "--owner", self.owner, "--format", "json", "--limit", "1000")
            self._repos = {
                re.sub(r"^https://github.com/", "", i["repository"]) for i in items["items"] if i.get("repository")
            }
        return self._repos


class RepoMeta:
    _cache: dict[str, "RepoMeta"] = {}

    def __init__(self, repo: str):
        self.repo = repo
        self.labels = {l["name"] for l in gh_json("label", "list", "-R", repo, "--limit", "500", "--json", "name")}
        self.milestones = {
            m["title"]: m for m in gh_json("api", f"repos/{repo}/milestones?state=all&per_page=100")
        }

    @classmethod
    def of(cls, repo: str) -> "RepoMeta":
        if repo not in cls._cache:
            cls._cache[repo] = cls(repo)
        return cls._cache[repo]


# ---------------------------------------------------------------- scan


def existing_titles(repos: set[str]) -> list[tuple[str, int, str]]:
    out = []
    for repo in sorted(repos):
        for i in gh_json("issue", "list", "-R", repo, "--state", "all", "--limit", "2000", "--json", "number,title"):
            out.append((repo, i["number"], i["title"]))
    return out


def cmd_scan(args) -> None:
    project = Project(args.owner, args.project)
    repos = project.repos() | {DEFAULT_REPO}
    ids: dict[str, list[tuple[str, str, int, str]]] = {"EPIC": [], "US": [], "TASK": [], "DEC": []}
    for repo, number, title in existing_titles(repos):
        m = ID_RE.search(title)
        if m:
            ids[m.group(1)].append((m.group(2), repo, number, title))

    def sort_key(v: str):
        return [int(p) for p in v.split(".") if p.isdigit()]

    for prefix, rows in ids.items():
        rows.sort(key=lambda r: sort_key(r[0]))
        print(f"== {prefix} ({len(rows)})")
        for idv, repo, number, title in rows:
            short = repo.split("/")[-1]
            print(f"  {prefix}-{idv:<10} {short}#{number:<5} {title}")
    print("\nGợi ý số tiếp theo:")
    epics = [sort_key(r[0])[0] for r in ids["EPIC"]]
    decs = [sort_key(r[0])[0] for r in ids["DEC"]]
    print(f"  EPIC-{(max(epics) + 1 if epics else 0):02d}   DEC-{(max(decs) + 1 if decs else 1):02d}")
    print("  US-<epic>.<n> / TASK-<epic>.<story>.<n>: lấy số lớn nhất trong nhóm ở trên + 1")


# ---------------------------------------------------------------- apply


def parse_ref(ref: str, current_repo: str) -> tuple[str, int] | None:
    m = re.fullmatch(r"(?:([\w.-]+/[\w.-]+))?#(\d+)", ref.strip())
    if not m:
        return None
    return (m.group(1) or current_repo, int(m.group(2)))


def render_ref(target_repo: str, number: int, from_repo: str) -> str:
    return f"#{number}" if target_repo == from_repo else f"{target_repo}#{number}"


def derive_fields(issue: dict, defaults: dict, repo_meta: RepoMeta) -> dict:
    fields = {}
    labels = issue.get("labels", [])
    if defaults.get("status"):
        fields["Status"] = defaults["status"]
    for label in labels:
        if label.startswith("priority: "):
            fields["Priority"] = label.split(": ", 1)[1]
        if label.startswith("module: "):
            mod = MODULE_MAP.get(label.split(": ", 1)[1])
            if mod:
                fields["Module"] = mod
    if "Module" not in fields and "area: devops" in labels:
        fields["Module"] = "DevOps"
    if "type: decision" in labels:
        fields["Category"] = "Decision"
    elif "bug" in labels:
        fields["Category"] = "Bug"
    elif "area: docs" in labels or "documentation" in labels:
        fields["Category"] = "Docs"
    else:
        fields["Category"] = "Feature"
    ms = issue.get("milestone")
    if ms and ms in repo_meta.milestones and repo_meta.milestones[ms].get("due_on"):
        fields["Target date"] = repo_meta.milestones[ms]["due_on"][:10]
    fields.update(issue.get("fields", {}))
    return {k: v for k, v in fields.items() if v not in (None, "")}


def load_plan(path: Path) -> dict:
    plan = json.loads(path.read_text(encoding="utf-8"))
    defaults = plan.setdefault("defaults", {})
    defaults.setdefault("repo", DEFAULT_REPO)
    defaults.setdefault("status", "Backlog")
    plan.setdefault("project", {"owner": DEFAULT_OWNER, "number": DEFAULT_PROJECT})
    for issue in plan["issues"]:
        issue.setdefault("repo", defaults["repo"])
        if "body_file" in issue:
            issue["body"] = (path.parent / issue["body_file"]).read_text(encoding="utf-8")
    return plan


def validate(plan: dict, project: Project, check_duplicates: bool) -> list[str]:
    errors: list[str] = []
    keys: dict[str, int] = {}
    for idx, issue in enumerate(plan["issues"]):
        where = f"issues[{idx}] ({issue.get('key', '?')})"
        for req in ("key", "title", "body"):
            if not issue.get(req):
                errors.append(f"{where}: thiếu '{req}'")
        key = issue.get("key")
        if key in keys:
            errors.append(f"{where}: key '{key}' trùng")
        keys[key] = idx
        repo_meta = RepoMeta.of(issue["repo"])
        for label in issue.get("labels", []):
            if label not in repo_meta.labels:
                errors.append(f"{where}: repo {issue['repo']} không có label '{label}'")
        ms = issue.get("milestone")
        if ms and ms not in repo_meta.milestones:
            errors.append(f"{where}: repo {issue['repo']} không có milestone '{ms}'")
        parent = issue.get("parent")
        if parent and parse_ref(parent, issue["repo"]) is None:
            if parent not in keys:
                errors.append(f"{where}: parent '{parent}' không phải '#n', 'owner/repo#n' hay key đứng TRƯỚC trong plan")
        for ph in PLACEHOLDER_RE.findall(issue.get("title", "") + issue.get("body", "")):
            if ph not in {i.get("key") for i in plan["issues"]}:
                errors.append(f"{where}: placeholder '{{{{{ph}}}}}' không khớp key nào")
        try:
            for name, value in derive_fields(issue, plan["defaults"], repo_meta).items():
                project.validate_value(name, value)
        except PlanError as e:
            errors.append(f"{where}: {e}")

    if check_duplicates:
        repos = {i["repo"] for i in plan["issues"]} | project.repos()
        used = {}
        for repo, number, title in existing_titles(repos):
            m = ID_RE.search(title)
            if m:
                used[m.group(0)] = f"{repo}#{number}"
        for issue in plan["issues"]:
            m = ID_RE.search(issue.get("title", ""))
            if m and m.group(0) in used:
                errors.append(f"{issue.get('key')}: ID {m.group(0)} đã dùng ở {used[m.group(0)]}")
    return errors


def substitute(text: str, created: dict, from_repo: str) -> str:
    def repl(m):
        c = created.get(m.group(1))
        if not c:
            return m.group(0)  # key chưa tạo (tham chiếu tới issue phía sau): để nguyên, sửa ở lượt 2
        return render_ref(c["repo"], c["number"], from_repo)

    return PLACEHOLDER_RE.sub(repl, text)


def issue_rest(repo: str, number: int) -> dict:
    return gh_json("api", f"repos/{repo}/issues/{number}")


def cmd_apply(args) -> None:
    path = Path(args.plan).resolve()
    plan = load_plan(path)
    proj_cfg = plan["project"]
    project = Project(proj_cfg.get("owner", DEFAULT_OWNER), int(proj_cfg.get("number", DEFAULT_PROJECT)))
    result_path = path.with_suffix(".result.json")
    created: dict = json.loads(result_path.read_text()) if result_path.exists() else {}
    pending = [i for i in plan["issues"] if i["key"] not in created]

    errors = validate({**plan, "issues": plan["issues"]}, project, check_duplicates=not created)
    if created:
        # Chạy tiếp sau lỗi: bỏ qua kiểm tra trùng ID cho issue đã tạo.
        errors = [e for e in errors if not any(e.startswith(f"{k}:") for k in created)]
    if errors:
        print("Plan không hợp lệ:", *errors, sep="\n  - ", file=sys.stderr)
        sys.exit(1)

    print(f"Project #{project.number} ({project.owner}); {len(pending)} issue cần tạo, {len(created)} đã tạo trước đó"
          " (bước còn thiếu của chúng sẽ được làm nốt).")
    for issue in pending:
        meta = RepoMeta.of(issue["repo"])
        fields = derive_fields(issue, plan["defaults"], meta)
        parent = issue.get("parent") or "-"
        print(f"  [{issue['key']}] {issue['repo'].split('/')[-1]}: {issue['title']}")
        print(f"        labels={issue.get('labels', [])} milestone={issue.get('milestone') or '-'} parent={parent}")
        print(f"        fields={fields}")
    if args.dry_run:
        print("\n--dry-run: không tạo gì.")
        return

    def save():
        result_path.write_text(json.dumps(created, ensure_ascii=False, indent=2))

    # Mỗi bước ghi lại vào result.json ngay khi xong: chạy lại `apply` sau lỗi sẽ làm nốt bước còn thiếu.
    for issue in plan["issues"]:
        repo = issue["repo"]
        entry = created.get(issue["key"])
        if entry is None:
            title = substitute(issue["title"], created, repo)
            body = substitute(issue["body"], created, repo)
            cmd = ["issue", "create", "-R", repo, "--title", title, "--body-file", "-"]
            for label in issue.get("labels", []):
                cmd += ["--label", label]
            if issue.get("milestone"):
                cmd += ["--milestone", issue["milestone"]]
            for a in issue.get("assignees", []):
                cmd += ["--assignee", a]
            url = gh(*cmd, input_text=body).strip().splitlines()[-1]
            entry = {"repo": repo, "number": int(url.rstrip("/").split("/")[-1]), "url": url, "title": title}
            created[issue["key"]] = entry
            save()
            print(f"✓ {issue['key']} → {url}")

        if "project_item" not in entry:
            item = gh_json("project", "item-add", str(project.number), "--owner", project.owner, "--url", entry["url"], "--format", "json")
            for name, value in derive_fields(issue, plan["defaults"], RepoMeta.of(repo)).items():
                project.set_value(item["id"], name, value)
            entry["project_item"] = item["id"]
            save()

        if issue.get("parent") and "parent" not in entry:
            ref = parse_ref(issue["parent"], repo)
            p_repo, p_num = ref if ref else (created[issue["parent"]]["repo"], created[issue["parent"]]["number"])
            child_id = issue_rest(repo, entry["number"])["id"]
            gh("api", "-X", "POST", f"repos/{p_repo}/issues/{p_num}/sub_issues", "-F", f"sub_issue_id={child_id}")
            entry["parent"] = f"{p_repo}#{p_num}"
            save()

    # Lượt 2: placeholder trỏ tới issue tạo sau (vd Story nhắc tới Task) → sửa body.
    for issue in plan["issues"]:
        if not PLACEHOLDER_RE.search(issue["title"] + issue["body"]):
            continue
        c = created[issue["key"]]
        current = issue_rest(c["repo"], c["number"])
        new_title = substitute(issue["title"], created, c["repo"])
        new_body = substitute(issue["body"], created, c["repo"])
        edit = ["issue", "edit", str(c["number"]), "-R", c["repo"]]
        if current.get("title") != new_title:
            edit += ["--title", new_title]
        if (current.get("body") or "") != new_body:
            edit += ["--body-file", "-"]
        if len(edit) > 5:
            gh(*edit, input_text=new_body)

    print(f"\nXong. Kết quả: {result_path}")


def main() -> None:
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("--owner", default=DEFAULT_OWNER)
    ap.add_argument("--project", type=int, default=DEFAULT_PROJECT)
    sub = ap.add_subparsers(dest="cmd", required=True)
    sub.add_parser("scan", help="Liệt kê ID EPIC/US/TASK/DEC đã dùng")
    p_apply = sub.add_parser("apply", help="Tạo issue theo plan JSON")
    p_apply.add_argument("plan")
    p_apply.add_argument("--dry-run", action="store_true")
    args = ap.parse_args()
    try:
        {"scan": cmd_scan, "apply": cmd_apply}[args.cmd](args)
    except (RuntimeError, PlanError) as e:
        print(f"Lỗi: {e}", file=sys.stderr)
        sys.exit(1)


if __name__ == "__main__":
    main()
