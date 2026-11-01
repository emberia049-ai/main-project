#!/usr/bin/env python3
"""Add source context and route-source candidates to the migration inventory."""

from __future__ import annotations

import csv
import json
import re
from pathlib import Path

OUT = Path(__file__).resolve().parent
ROOT = OUT.parents[2]


def read_csv(name: str) -> list[dict[str, str]]:
    with (OUT / name).open(encoding="utf-8-sig", newline="") as stream:
        return list(csv.DictReader(stream))


def write_csv(name: str, fields: list[str], rows: list[dict]) -> None:
    with (OUT / name).open("w", encoding="utf-8-sig", newline="") as stream:
        writer = csv.DictWriter(stream, fieldnames=fields, extrasaction="ignore")
        writer.writeheader()
        writer.writerows(rows)


def line_context(source: str, target: int, tag: str) -> tuple[str, str, str]:
    lines = (ROOT / source).read_text(encoding="utf-8", errors="replace").splitlines()
    before = lines[:target]
    line = lines[target - 1] if target else ""
    text_before = "\n".join(before)
    text_through_line = text_before + "\n" + line
    comment_start = text_through_line.rfind("<!--")
    comment_end = text_through_line.rfind("-->")
    tag_pos = line.lower().find("<" + tag.lower())
    same_line_comment_start = line.find("<!--")
    same_line_comment_end = line.find("-->")
    element_is_commented = same_line_comment_start >= 0 and tag_pos >= same_line_comment_start and (same_line_comment_end < 0 or tag_pos < same_line_comment_end)
    if comment_start > comment_end or element_is_commented:
        kind = "html-comment"
        activity = "commented source; not a rendered control unless comment boundaries differ at runtime"
    elif "data-content=" in text_before.lower() and target - (text_before.lower().rfind("data-content=") and text_before.count("\n", 0, text_before.lower().rfind("data-content=")) + 1) < 80:
        kind = "data-content-template"
        activity = "HTML template stored in add-more attribute; generated control must be migrated and behavior preserved"
    else:
        script_start = max(text_before.lower().rfind("<script"), text_before.lower().rfind("<script "))
        script_end = text_before.lower().rfind("</script")
        if script_start > script_end:
            kind = "script-content"
            if any(marker in line for marker in ("innerHTML", "outerHTML", "append(", "insertAdjacentHTML", "'<", '"<', "`<")):
                activity = "JavaScript-generated markup candidate; event/state and runtime insertion target need review"
            else:
                activity = "script text or literal candidate; executable DOM effect needs review"
        elif any(marker in line for marker in ("innerHTML", "outerHTML", "insertAdjacentHTML", "`<", "'<", '"<')):
            kind = "javascript-markup-string"
            activity = "JavaScript-generated markup candidate; event/state and runtime insertion target need review"
        elif "<script" in line.lower() or "</script" in line.lower():
            kind = "script-boundary-or-textarea-literal"
            activity = "ambiguous parser context; inspect generated DOM and attribute/text handling"
        else:
            kind = "active-markup-parser-gap"
            activity = "potential active control; parse context and browser output must be reviewed"
    excerpt = " ".join(line.strip().split())[:500]
    return kind, activity, excerpt


def route_calls() -> list[dict[str, str]]:
    rows: list[dict[str, str]] = []
    pattern = re.compile(r"\bRoute::(get|post|put|patch|delete|options|any|match|view|redirect|fallback)\s*\(", re.I)
    for path in sorted((ROOT / "routes").rglob("*.php")):
        source = path.relative_to(ROOT).as_posix()
        text = path.read_text(encoding="utf-8", errors="replace")
        for match in pattern.finditer(text):
            i = match.end()
            depth = 1
            quote = ""
            escaped = False
            while i < len(text) and depth:
                ch = text[i]
                if quote:
                    if escaped:
                        escaped = False
                    elif ch == "\\":
                        escaped = True
                    elif ch == quote:
                        quote = ""
                elif ch in "'\"`":
                    quote = ch
                elif ch == "(":
                    depth += 1
                elif ch == ")":
                    depth -= 1
                i += 1
            call_end = i
            chain_end = text.find(";", call_end)
            if chain_end < 0:
                chain_end = call_end
            call = text[match.start():call_end]
            chain = text[call_end:chain_end]
            path_match = re.match(r"\s*(['\"])(.*?)\1", text[match.end():], re.S)
            route_name = re.search(r"->name\(\s*(['\"])(.*?)\1", chain, re.S)
            literal_path = path_match.group(2) if path_match else ""
            action_type = "closure" if re.search(r"\bfunction\b|\bfn\s*\(", call) else "controller-or-view"
            line = text.count("\n", 0, match.start()) + 1
            rows.append({
                "source": source, "line": str(line), "method": match.group(1).upper(),
                "path_literal": literal_path, "route_name": route_name.group(2) if route_name else "",
                "action_kind_candidate": action_type,
                "source_expression": re.sub(r"\s+", " ", text[match.start():chain_end + 1]).strip()[:1800],
            })
    return rows


def main() -> None:
    recon = read_csv("parser_reconciliation.csv")
    review_rows = []
    for row in recon:
        kind, activity, excerpt = line_context(row["source"], int(row["line"]), row["tag"])
        review_rows.append({**row, "source_context_class": kind, "activity_evidence": activity, "source_excerpt": excerpt})
    write_csv("raw_token_review.csv", [*recon[0].keys(), "source_context_class", "activity_evidence", "source_excerpt"], review_rows)

    # Fill parser-missed control candidates from the actual source tag. This
    # preserves names/actions/events on generated markup while keeping its
    # source context explicit; it does not claim that the element renders.
    controls = read_csv("controls.csv")
    review_by_source_line = {(r["source"], r["line"], r["tag"]): r for r in review_rows}
    attr_pattern = re.compile(r"([\w:@.-]+)\s*=\s*(['\"])(.*?)\2", re.S)
    for control in controls:
        if ":raw-candidate:" not in control["control_id"]:
            continue
        review = review_by_source_line.get((control["source"], control["line"], control["tag"]))
        if not review:
            continue
        source_lines = (ROOT / control["source"]).read_text(encoding="utf-8", errors="replace").splitlines()
        source_line = source_lines[int(control["line"]) - 1]
        tag_pattern = re.compile(r"<" + re.escape(control["tag"]) + r"\b[^>]*>", re.I)
        matches = list(tag_pattern.finditer(source_line))
        ordinal = int(control["control_id"].rsplit(":", 1)[-1]) + int(review["parser_occurrences"])
        token = matches[ordinal - 1].group(0) if len(matches) >= ordinal else ""
        attrs = {m.group(1).lower(): m.group(3) for m in attr_pattern.finditer(token)}
        control.update({
            "control_type": f"input:{attrs.get('type', 'text')}" if control["tag"] == "input" else control["tag"] + (":" + attrs["type"] if control["tag"] == "button" and "type" in attrs else ""),
            "name": attrs.get("name", ""), "id_attr": attrs.get("id", ""),
            "accessible_name_attr": attrs.get("aria-label", attrs.get("title", attrs.get("aria-labelledby", ""))),
            "href_or_action": attrs.get("href", attrs.get("action", "")), "method": attrs.get("method", ""),
            "role": attrs.get("role", ""),
            "events": " | ".join(f"{k}={v}" for k, v in attrs.items() if k.startswith("on") or k.startswith("data-toggle") or k.startswith("data-bs-")),
            "disabled": "disabled" in attrs, "required": "required" in attrs,
            "validation_attrs": " | ".join(f"{k}={v}" for k, v in attrs.items() if k in {"required", "min", "max", "minlength", "maxlength", "pattern", "accept", "multiple", "autocomplete", "aria-describedby", "aria-invalid"}),
            "attributes_json": json.dumps(attrs, ensure_ascii=False, sort_keys=True),
            "inventory_status": f"source-candidate; {review['source_context_class']}; {review['activity_evidence']}",
        })
    write_csv("controls.csv", list(controls[0].keys()), controls)

    php_targets = []
    for row in read_csv("php_view_references.csv"):
        literal = row["view_literal"]
        if row["is_dynamic"] == "True" or not literal:
            target_path, status = "", "dynamic target; resolve from renderer/caller data"
        elif "::" in literal:
            target_path, status = "", "package namespace candidate; outside first-party resources/views"
        else:
            relative = literal.replace(".", "/").strip("/") + ".blade.php"
            candidate = ROOT / "resources/views" / relative
            target_path = f"resources/views/{relative}"
            status = "source target found" if candidate.is_file() else "no matching first-party resources/views path; package/alias/missing review required"
        php_targets.append({
            "source": row["source"], "line": row["line"], "function_context": row["function_context"],
            "view_expression": row["view_expression"], "view_literal": literal,
            "candidate_target_path": target_path, "target_status": status,
        })
    write_csv("php_view_targets.csv", ["source", "line", "function_context", "view_expression", "view_literal", "candidate_target_path", "target_status"], php_targets)

    dynamic_deps = [row for row in read_csv("view_dependencies.csv") if row["is_dynamic"] == "True"]
    dynamic_review = []
    theme_names = ["classic", "megamart", "metro", "minima", "reclassic"]
    for row in dynamic_deps:
        source_lines = (ROOT / row["source"]).read_text(encoding="utf-8", errors="replace").splitlines()
        line = source_lines[int(row["line"]) - 1]
        expression = " ".join(line.strip().split())[:1000]
        key, values, prefix, suffix = "", [], "", ""
        selected = re.search(r"@include\(\s*['\"]([^'\"]*)['\"]\s*\.\s*get_setting\(\s*['\"]([^'\"]+)['\"]\s*\)\s*\.\s*['\"]([^'\"]*)['\"]", line)
        variable = re.search(r"@include\(\s*['\"]([^'\"]*)['\"]\s*\.\s*\$([A-Za-z_]\w*(?:->\w+)*)(?:\s*\.\s*['\"]([^'\"]*)['\"])?", line)
        if selected:
            prefix, key, suffix = selected.groups()
            if key == "homepage_select":
                path_parts = Path(row["source"]).parts
                source_theme = path_parts[3] if len(path_parts) > 3 and path_parts[2] == "frontend" and path_parts[3] in theme_names else ""
                values = [source_theme] if source_theme else theme_names
            elif key == "authentication_layout_select":
                values = ["boxed", "free", "focused"]
            candidate_kind = "setting-driven view branch"
        elif variable:
            prefix, key, suffix = variable.group(1), variable.group(2), variable.group(3) or ""
            candidate_kind = "model/variable-driven include"
            folder = ROOT / "resources/views" / Path(prefix.replace(".", "/"))
            values = [p.name.removesuffix(".blade.php") for p in sorted(folder.glob("*.blade.php"))] if folder.is_dir() else []
        else:
            candidate_kind = "dynamic expression; candidate generator not recognized"
        candidates = []
        for value in values:
            view = prefix + value + suffix
            candidate_path = ROOT / "resources/views" / (view.replace(".", "/") + ".blade.php")
            candidates.append(f"{view} ({'exists' if candidate_path.is_file() else 'not found'})")
        existing_count = sum("(exists)" in candidate for candidate in candidates)
        dynamic_review.append({
            "source": row["source"], "line": row["line"], "reference_prefix": prefix,
            "expression": expression, "driver_kind": candidate_kind, "driver": key,
            "candidate_values": " | ".join(values), "candidate_views": " | ".join(candidates),
            "candidate_count": existing_count, "candidate_paths_checked": len(candidates),
            "review_status": "source candidate paths resolved; validate settings/domain constraints and runtime behavior" if candidates and existing_count == len(candidates) else ("candidate paths partially unresolved" if candidates else "unresolved; inspect dynamic expression and possible runtime values"),
        })
    write_csv("dynamic_view_dependencies.csv", ["source", "line", "reference_prefix", "expression", "driver_kind", "driver", "candidate_values", "candidate_views", "candidate_count", "candidate_paths_checked", "review_status"], dynamic_review)

    source_rows = route_calls()
    write_csv("route_source_candidates.csv", ["source", "line", "method", "path_literal", "route_name", "action_kind_candidate", "source_expression"], source_rows)

    # Join direct route names first. Path matching is exact-only and deliberately
    # leaves grouped prefixes, localization, and dynamic route registration unresolved.
    routes = read_csv("routes.csv")
    by_name: dict[str, list[dict[str, str]]] = {}
    by_path: dict[str, list[dict[str, str]]] = {}
    for item in source_rows:
        if item["route_name"]:
            by_name.setdefault(item["route_name"], []).append(item)
        if item["path_literal"]:
            by_path.setdefault(item["path_literal"].strip("/"), []).append(item)
    closure_links = []
    for route in routes:
        if route["source_type"] != "first-party-route-closure-source-pending":
            continue
        candidates = by_name.get(route["name"], []) if route["name"] else []
        basis = "route-name"
        if not candidates:
            candidates = by_path.get(route["uri"].strip("/"), [])
            if not candidates:
                candidates = [item for item in source_rows if item["action_kind_candidate"] == "closure" and item["path_literal"].strip("/") and route["uri"].strip("/").endswith(item["path_literal"].strip("/")) and item["method"] in route["methods"]]
            basis = "exact-path"
        if not candidates and "fallbackPlaceholder" in route["uri"]:
            candidates = [item for item in source_rows if item["method"] == "FALLBACK"]
            basis = "fallback-declaration"
        closure_links.append({
            "route_id": route["route_id"], "route_name": route["name"], "uri": route["uri"],
            "source_candidates": " | ".join(f"{c['source']}:{c['line']}" for c in candidates),
            "candidate_expressions": " | ".join(c["source_expression"] for c in candidates),
            "match_basis": basis if candidates else "unresolved",
            "candidate_count": len(candidates),
            "review_status": "source candidate; group/middleware/response review pending" if candidates else "unresolved; route registration or dynamic source needs review",
        })
    write_csv("route_closure_source_links.csv", ["route_id", "route_name", "uri", "source_candidates", "candidate_expressions", "match_basis", "candidate_count", "review_status"], closure_links)

    # Give every registered route a review row, even when static grouping or
    # generated declarations prevent a deterministic source-file match.
    route_source_map = []
    for route in routes:
        registered_methods = set(route["methods"].split("|"))
        candidates = by_name.get(route["name"], []) if route["name"] else []
        basis = "exact-route-name"
        if not candidates:
            route_path = route["uri"].strip("/")
            candidates = by_path.get(route_path, [])
            basis = "exact-path"
            if not candidates and route_path:
                candidates = [item for item in source_rows if item["path_literal"].strip("/") and (route_path.endswith("/" + item["path_literal"].strip("/")) or item["path_literal"].strip("/").endswith("/" + route_path))]
                basis = "path-suffix-candidate"
        method_candidates = [item for item in candidates if item["method"] == "FALLBACK" or item["method"] in registered_methods or (item["method"] == "ANY" and registered_methods)]
        if method_candidates:
            candidates = method_candidates
        elif candidates:
            basis += "; method-mismatch-review"
        if route["source_type"] == "vendor/framework":
            status = "vendor/framework route; source is outside first-party migration"
        elif candidates:
            status = "candidate source linked; group/prefix/middleware/response review pending"
        else:
            status = "unresolved source link; inspect dynamic registration or parser coverage"
        route_source_map.append({
            "route_id": route["route_id"], "route_name": route["name"], "methods": route["methods"],
            "uri": route["uri"], "action": route["action"], "middleware": route["middleware"],
            "source_type": route["source_type"],
            "source_candidates": " | ".join(f"{item['source']}:{item['line']}" for item in candidates),
            "candidate_expressions": " | ".join(item["source_expression"] for item in candidates),
            "match_basis": basis if candidates else "unresolved", "candidate_count": len(candidates),
            "review_status": status,
        })
    write_csv("registered_route_source_map.csv", ["route_id", "route_name", "methods", "uri", "action", "middleware", "source_type", "source_candidates", "candidate_expressions", "match_basis", "candidate_count", "review_status"], route_source_map)

    summary = json.loads((OUT / "inventory_summary.json").read_text(encoding="utf-8-sig"))
    from collections import Counter
    summary["raw_token_context_classes"] = dict(Counter(row["source_context_class"] for row in review_rows))
    summary["raw_token_reviewed_rows"] = len(review_rows)
    summary["route_source_candidate_rows"] = len(source_rows)
    summary["registered_route_source_map_rows"] = len(route_source_map)
    summary["registered_route_source_map_unresolved"] = sum(row["source_type"] != "vendor/framework" and not int(row["candidate_count"]) for row in route_source_map)
    summary["route_closure_source_link_rows"] = len(closure_links)
    summary["route_closure_source_link_candidates"] = sum(int(row["candidate_count"]) > 0 for row in closure_links)
    summary["route_closure_source_link_unresolved"] = sum(not int(row["candidate_count"]) for row in closure_links)
    summary["dynamic_view_dependency_occurrences"] = len(dynamic_review)
    summary["dynamic_view_dependencies_with_candidates"] = sum(int(row["candidate_count"]) > 0 for row in dynamic_review)
    summary["dynamic_view_dependencies_unresolved"] = sum(row["driver_kind"] == "dynamic expression; candidate generator not recognized" for row in dynamic_review)
    summary["dynamic_view_dependencies_with_missing_candidate_files"] = sum(int(row["candidate_count"]) < int(row["candidate_paths_checked"]) for row in dynamic_review)
    missing_php_targets = [row for row in php_targets if row["target_status"] == "no matching first-party resources/views path; package/alias/missing review required"]
    package_php_targets = [row for row in php_targets if row["target_status"] == "package namespace candidate; outside first-party resources/views"]
    summary["php_view_target_rows"] = len(php_targets)
    summary["static_php_view_targets_missing"] = len(missing_php_targets)
    summary["static_php_view_targets_missing_unique"] = len({row["view_literal"] for row in missing_php_targets})
    summary["package_php_view_target_candidates"] = len(package_php_targets)
    summary["inventory_gate"] = "open; raw context classification is a source heuristic and route/view/workflow parity remains unreviewed"
    (OUT / "inventory_summary.json").write_text(json.dumps(summary, indent=2, ensure_ascii=False) + "\n", encoding="utf-8")
    print(json.dumps({key: summary[key] for key in ("raw_token_context_classes", "route_source_candidate_rows", "route_closure_source_link_candidates", "route_closure_source_link_unresolved", "inventory_gate")}, indent=2, ensure_ascii=False))


if __name__ == "__main__":
    main()
