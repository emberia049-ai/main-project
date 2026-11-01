#!/usr/bin/env python3
"""Generate a repeatable, source-level Blade/Vue migration inventory.

This is a lexical inventory, not a rendered UI or runtime route certificate.
It deliberately records dynamic references as unresolved instead of guessing.
Uses only Python's standard library.
"""

from __future__ import annotations

import csv
import hashlib
import json
import re
from collections import Counter, defaultdict
from datetime import datetime, timezone
from html.parser import HTMLParser
from pathlib import Path


ROOT = Path(__file__).resolve().parents[3]
OUT = Path(__file__).resolve().parent
VIEWS = ROOT / "resources" / "views"
INTERACTIVE_TAGS = {"a", "button", "input", "select", "textarea", "form", "label", "summary"}
STRUCTURAL_TAGS = {"table", "thead", "tbody", "tfoot", "tr", "th", "td"}
INTERACTIVE_ROLES = {
    "button", "link", "tab", "checkbox", "radio", "switch", "combobox", "menuitem",
    "menuitemcheckbox", "menuitemradio", "option", "slider", "spinbutton", "treeitem",
}
EVENT_ATTR = re.compile(r"^(?:on[a-z]+|@(?:click|submit|change|input|keydown|keyup|blur|focus)(?:\.|$)|v-on:|wire:|data-(?:toggle|target|dismiss|action|bs-toggle|bs-target))", re.I)
DIRECTIVE = re.compile(r"@(foreach|forelse|for|if|unless|auth|guest|can|cannot|role|hasrole|isset|empty|switch)\b|@(endforeach|endforelse|endfor|endif|endunless|endauth|endguest|endcan|endcannot|endrole|endhasrole|endisset|endempty|endswitch)\b")
VOID_TAGS = {"area", "base", "br", "col", "embed", "hr", "img", "input", "link", "meta", "param", "source", "track", "wbr"}


def read_text(path: Path) -> str:
    return path.read_text(encoding="utf-8", errors="replace")


def rel(path: Path) -> str:
    return path.relative_to(ROOT).as_posix()


def write_csv(name: str, fieldnames: list[str], rows: list[dict]) -> None:
    with (OUT / name).open("w", newline="", encoding="utf-8-sig") as stream:
        writer = csv.DictWriter(stream, fieldnames=fieldnames, extrasaction="ignore")
        writer.writeheader()
        writer.writerows(rows)


def classify_view(path: Path) -> tuple[str, str]:
    parts = path.relative_to(VIEWS).parts
    area = parts[0] if parts else "root"
    if "layouts" in parts[1:-1]:
        return area, "role-layout"
    if area == "emails":
        kind = "non-browser-email"
    elif area == "errors":
        kind = "browser-error"
    elif area in {"installation", "update"}:
        kind = "browser-system-flow"
    elif area in {"components", "modals", "partials"} or any(part in {"inc", "partials", "modals", "components"} for part in parts[1:-1]):
        kind = "shared-fragment"
    elif area == "uploader":
        kind = "browser-fragment"
    elif area == "frontend" and any(x in path.parts for x in ("authorize_net", "bkash", "instamojo", "payhere", "payment", "razorpay", "razor_wallet", "voguepay")):
        kind = "payment-handoff-or-payment-screen-review"
    elif area in {"auth", "backend", "frontend", "seller", "support", "categories"}:
        kind = "browser-screen-or-partial"
    else:
        kind = "needs-classification"
    return area, kind


def view_contexts(text: str) -> dict[int, str]:
    """Return nearest open Blade conditional/loop directives by source line."""
    stack: list[tuple[str, str, int]] = []
    contexts: dict[int, str] = {}
    for line_no, line in enumerate(text.splitlines(), 1):
        for match in DIRECTIVE.finditer(line):
            opening, closing = match.group(1), match.group(2)
            if closing:
                end_family = closing.removeprefix("end")
                for idx in range(len(stack) - 1, -1, -1):
                    if stack[idx][0] == end_family or (end_family == "forelse" and stack[idx][0] == "foreach"):
                        stack = stack[:idx]
                        break
            elif opening:
                stack.append((opening, line[match.start():].strip()[:180], line_no))
        contexts[line_no] = " | ".join(f"@{name} {expr} [L{start}]" for name, expr, start in stack)
    return contexts


class TemplateParser(HTMLParser):
    def __init__(self, source: str, source_path: str, contexts: dict[int, str]):
        super().__init__(convert_charrefs=True)
        self.source = source
        self.source_path = source_path
        self.contexts = contexts
        self.controls: list[dict] = []
        self.components: list[dict] = []
        self.tables = Counter()
        self._tag_stack: list[tuple[str, dict | None]] = []
        self._line_ordinals: Counter = Counter()

    def handle_starttag(self, tag: str, attrs: list[tuple[str, str | None]]) -> None:
        tag = tag.lower()
        attr_map = {str(k).lower(): (v or "") for k, v in attrs if k}
        line, col = self.getpos()
        if tag in STRUCTURAL_TAGS:
            self.tables[tag] += 1
        if tag.startswith("x-"):
            self.components.append({"source": self.source_path, "line": line, "tag": tag, "attributes": json.dumps(attr_map, ensure_ascii=False)})
        role = attr_map.get("role", "").lower()
        has_event = any(EVENT_ATTR.search(name) for name in attr_map)
        is_control = tag in INTERACTIVE_TAGS or role in INTERACTIVE_ROLES or (tag == "dialog" or role == "dialog") or has_event
        item = None
        if is_control:
            self._line_ordinals[(line, tag)] += 1
            ordinal = self._line_ordinals[(line, tag)]
            accessible_name = attr_map.get("aria-label") or attr_map.get("title") or attr_map.get("alt") or attr_map.get("name") or attr_map.get("id") or ""
            control_type = tag
            if tag == "input":
                control_type = "input:" + (attr_map.get("type") or "text")
            item = {
                "control_id": f"{self.source_path}#L{line}:{tag}:{ordinal}",
                "source": self.source_path,
                "line": line,
                "column": col + 1,
                "tag": tag,
                "control_type": control_type,
                "name": attr_map.get("name", ""),
                "id_attr": attr_map.get("id", ""),
                "accessible_name_attr": accessible_name,
                "text_label": "",
                "href_or_action": attr_map.get("href", attr_map.get("action", "")),
                "method": attr_map.get("method", ""),
                "role": role,
                "events": " | ".join(f"{k}={v}" for k, v in attr_map.items() if EVENT_ATTR.search(k)),
                "disabled": "disabled" in attr_map,
                "required": "required" in attr_map,
                "validation_attrs": " | ".join(f"{k}={v}" for k, v in attr_map.items() if k in {"required", "min", "max", "minlength", "maxlength", "pattern", "accept", "multiple", "autocomplete", "aria-describedby", "aria-invalid"}),
                "conditional_or_loop_context": self.contexts.get(line, ""),
                "enclosing_form_id": next((open_item.get("id_attr", "") for open_tag, open_item in reversed(self._tag_stack) if open_tag == "form" and open_item is not None), ""),
                "attributes_json": json.dumps(attr_map, ensure_ascii=False, sort_keys=True),
                "inventory_status": "static-source-record; runtime-state-review-pending",
            }
            self.controls.append(item)
        if tag not in VOID_TAGS:
            self._tag_stack.append((tag, item))

    def handle_endtag(self, tag: str) -> None:
        tag = tag.lower()
        for idx in range(len(self._tag_stack) - 1, -1, -1):
            open_tag, item = self._tag_stack[idx]
            if open_tag == tag:
                self._tag_stack = self._tag_stack[:idx]
                break

    def handle_data(self, data: str) -> None:
        value = " ".join(data.split())
        if not value:
            return
        for _, item in self._tag_stack:
            if item is not None and item["tag"] in {"a", "button", "label", "summary"}:
                item["text_label"] = (item["text_label"] + " " + value).strip()[:300]


def references(text: str, path: Path) -> tuple[list[dict], list[dict], list[dict]]:
    source = rel(path)
    deps: list[dict] = []
    routes: list[dict] = []
    assets: list[dict] = []
    dep_re = re.compile(r"@(extends|include|includeIf|includeWhen|includeUnless|includeFirst|each|component|livewire)\s*\(?\s*([^\r\n;]+)|<x-([\w.:-]+)", re.I)
    for match in dep_re.finditer(text):
        raw = match.group(2) or match.group(3) or ""
        literal = re.match(r"\s*['\"]([^'\"]+)['\"]", raw)
        is_blade_tag = bool(match.group(3))
        dynamic_tail = bool(literal and re.match(r"\s*\.", raw[literal.end():]))
        dynamic_reference = not bool(literal) or dynamic_tail
        deps.append({"source": source, "line": text.count("\n", 0, match.start()) + 1, "dependency_kind": match.group(1) or "blade-component", "reference": literal.group(1) if literal else raw.strip()[:180], "is_dynamic": bool(match.group(1)) and dynamic_reference if not is_blade_tag else False})
    route_re = re.compile(r"\broute\(\s*(['\"])([^'\"]+)\1", re.I)
    for match in route_re.finditer(text):
        routes.append({"source": source, "line": text.count("\n", 0, match.start()) + 1, "route_name": match.group(2)})
    attr_re = re.compile(r"\b(src|href|poster|srcset)\s*=\s*(['\"])(.*?)\2", re.I | re.S)
    helper_re = re.compile(r"\b(static_asset|uploaded_asset|asset|url|mix|Vite::asset)\s*\(\s*(['\"])(.*?)\2", re.I)
    for match in attr_re.finditer(text):
        value = match.group(3).strip()
        assets.append({"source": source, "line": text.count("\n", 0, match.start()) + 1, "reference_kind": match.group(1).lower(), "reference": value[:500], "is_dynamic": "{{" in value or "@" in value})
    for match in helper_re.finditer(text):
        assets.append({"source": source, "line": text.count("\n", 0, match.start()) + 1, "reference_kind": match.group(1), "reference": match.group(3)[:500], "is_dynamic": "{{" in match.group(3)})
    return deps, routes, assets


def main() -> None:
    blade_paths = sorted(VIEWS.rglob("*.blade.php"))
    view_rows, control_rows, component_rows = [], [], []
    dependency_rows, route_ref_rows, asset_rows = [], [], []
    class_files: dict[str, set[str]] = defaultdict(set)
    class_occurrences: Counter = Counter()
    total_tag_counts: Counter = Counter()
    lexical_tag_counts: Counter = Counter()
    lexical_rows: list[dict] = []
    parser_reconciliation: list[dict] = []

    class_re = re.compile(r"\bclass\s*=\s*(['\"])(.*?)\1", re.I | re.S)
    extends_re = re.compile(r"@extends\s*\(\s*(['\"])(.*?)\1", re.I)
    view_call_re = re.compile(r"(?:\bview|\bloadView|->view)\s*\(\s*([^,\)]+)", re.I)

    for path in blade_paths:
        text = read_text(path)
        source = rel(path)
        area, kind = classify_view(path)
        parser = TemplateParser(text, source, view_contexts(text))
        try:
            parser.feed(text)
            parser.close()
        except Exception as exc:  # Preserve the file and flag parser failures for review.
            component_rows.append({"source": source, "line": 0, "tag": "PARSER_ERROR", "attributes": str(exc)})
        for row in parser.controls:
            control_rows.append(row)
            total_tag_counts[row["tag"]] += 1
        component_rows.extend(parser.components)
        class_values = class_re.findall(text)
        for _, class_value in class_values:
            for cls in re.findall(r"[^\s]+", class_value):
                class_files[cls].add(source)
                class_occurrences[cls] += 1
        deps, route_refs, assets = references(text, path)
        dependency_rows.extend(deps)
        route_ref_rows.extend(route_refs)
        asset_rows.extend(assets)
        parsed_by_line_tag = Counter((row["line"], row["tag"]) for row in parser.controls)
        tables_by_line_tag = Counter()
        for match in re.finditer(r"<(table|tr|th|td)\b", text, re.I):
            tag = match.group(1).lower()
            line = text.count("\n", 0, match.start()) + 1
            tables_by_line_tag[(line, tag)] += 1
        raw_tag_counts = Counter()
        for tag in ("a", "button", "input", "select", "textarea", "form", "table", "tr", "th", "td"):
            tag_pattern = re.compile(r"<" + tag + r"\b", re.I)
            for match in tag_pattern.finditer(text):
                line = text.count("\n", 0, match.start()) + 1
                raw_tag_counts[tag] += 1
                lexical_tag_counts[tag] += 1
                row_id = f"{source}#L{line}:{tag}:raw{raw_tag_counts[tag]}"
                parsed_count = tables_by_line_tag[(line, tag)] if tag in STRUCTURAL_TAGS else parsed_by_line_tag[(line, tag)]
                lexical_rows.append({
                    "element_id": row_id,
                    "source": source,
                    "line": line,
                    "tag": tag,
                    "occurrence_in_file": raw_tag_counts[tag],
                    "parser_observed_on_same_line": parsed_count > 0,
                    "element_family": "table-structure" if tag in STRUCTURAL_TAGS else "interactive-control-or-link",
                    "inventory_status": "source-token-recorded; contextual-review-required" if parsed_count == 0 else "source-token-and-parser-recorded; rendered-state-review-pending",
                })
        raw_token_candidate_count = 0
        for (line, tag), raw_count in Counter((row["line"], row["tag"]) for row in lexical_rows if row["source"] == source).items():
            parsed_count = tables_by_line_tag[(line, tag)] if tag in STRUCTURAL_TAGS else parsed_by_line_tag[(line, tag)]
            missing = max(0, raw_count - parsed_count)
            if missing:
                raw_token_candidate_count += missing
                parser_reconciliation.append({"source": source, "line": line, "tag": tag, "raw_occurrences": raw_count, "parser_occurrences": parsed_count, "unparsed_occurrences": missing, "review_status": "unparsed-source-token; inspect comment/script/string/template context"})
                for ordinal in range(1, missing + 1):
                    control_rows.append({
                        "control_id": f"{source}#L{line}:{tag}:raw-candidate:{ordinal}",
                        "source": source, "line": line, "column": "", "tag": tag,
                        "control_type": tag if tag != "input" else "input:unknown",
                        "name": "", "id_attr": "", "accessible_name_attr": "", "text_label": "",
                        "href_or_action": "", "method": "", "role": "", "events": "",
                        "disabled": "", "required": "", "validation_attrs": "",
                        "conditional_or_loop_context": view_contexts(text).get(line, ""),
                        "enclosing_form_id": "",
                        "attributes_json": "{}",
                        "inventory_status": "raw-token-candidate; parser could not identify element boundary",
                    })
        view_rows.append({
            "view_id": source,
            "path": source,
            "sha256": hashlib.sha256(path.read_bytes()).hexdigest(),
            "bytes": path.stat().st_size,
            "area": area,
            "kind_initial_classification": kind,
            "parent_layout": extends_re.search(text).group(2) if extends_re.search(text) else "",
            "includes_components": len(deps),
            "route_name_occurrences": len(route_refs),
            "static_control_occurrences": len(parser.controls),
            "raw_token_candidate_occurrences": raw_token_candidate_count,
            "inventory_control_source_occurrences": len(parser.controls) + raw_token_candidate_count,
            "lexical_key_tag_counts_json": json.dumps(raw_tag_counts, sort_keys=True),
            "table_tag_occurrences": sum(parser.tables.values()),
            "tables_by_tag_json": json.dumps(parser.tables, sort_keys=True),
            "inventory_status": "source-recorded; route-consumer-runtime-review-pending",
        })

    write_csv("views.csv", ["view_id", "path", "sha256", "bytes", "area", "kind_initial_classification", "parent_layout", "includes_components", "route_name_occurrences", "static_control_occurrences", "raw_token_candidate_occurrences", "inventory_control_source_occurrences", "lexical_key_tag_counts_json", "table_tag_occurrences", "tables_by_tag_json", "inventory_status"], view_rows)
    write_csv("controls.csv", ["control_id", "source", "line", "column", "tag", "control_type", "name", "id_attr", "accessible_name_attr", "text_label", "href_or_action", "method", "role", "events", "disabled", "required", "validation_attrs", "conditional_or_loop_context", "enclosing_form_id", "attributes_json", "inventory_status"], control_rows)
    write_csv("view_dependencies.csv", ["source", "line", "dependency_kind", "reference", "is_dynamic"], dependency_rows)
    write_csv("view_routes.csv", ["source", "line", "route_name"], route_ref_rows)
    write_csv("view_assets.csv", ["source", "line", "reference_kind", "reference", "is_dynamic"], asset_rows)
    write_csv("blade_components.csv", ["source", "line", "tag", "attributes"], component_rows)
    write_csv("blade_classes.csv", ["class_name", "source_occurrence_count", "view_consumer_count", "consumer_paths"], [
        {"class_name": cls, "source_occurrence_count": class_occurrences[cls], "view_consumer_count": len(paths), "consumer_paths": " | ".join(sorted(paths))}
        for cls, paths in sorted(class_files.items())
    ])
    write_csv("raw_markup_occurrences.csv", ["element_id", "source", "line", "tag", "occurrence_in_file", "parser_observed_on_same_line", "element_family", "inventory_status"], lexical_rows)
    write_csv("parser_reconciliation.csv", ["source", "line", "tag", "raw_occurrences", "parser_occurrences", "unparsed_occurrences", "review_status"], parser_reconciliation)

    route_rows = []
    route_directives = []
    php_view_rows = []
    route_pattern = re.compile(r"\bRoute::([A-Za-z]+)\s*\(")
    endpoint_methods = {"get", "post", "put", "patch", "delete", "options", "any", "match", "resource", "apiResource", "view", "redirect", "fallback"}
    context_methods = {"controller", "group", "prefix", "name", "middleware", "withoutMiddleware", "scopeBindings", "apiResource"}
    for php_file in sorted(list((ROOT / "routes").rglob("*.php")) + list((ROOT / "app").rglob("*.php"))):
        source = rel(php_file)
        text = read_text(php_file)
        for match in route_pattern.finditer(text):
            line = text.count("\n", 0, match.start()) + 1
            end = text.find(";", match.end())
            snippet = text[match.start():end if end >= 0 else match.end() + 240].replace("\n", " ").strip()
            snippet = re.sub(r"\s+", " ", snippet)[:1000]
            if match.group(1) not in endpoint_methods and match.group(1) not in context_methods:
                route_directives.append({"source": source, "line": line, "directive": match.group(1), "source_expression": snippet})
                continue
            if match.group(1) in context_methods:
                route_directives.append({"source": source, "line": line, "directive": match.group(1), "source_expression": snippet})
                if match.group(1) not in endpoint_methods:
                    continue
            route_name = re.search(r"->name\(\s*(['\"])(.*?)\1", snippet)
            path_match = re.match(r"\s*(['\"])(.*?)\1", text[match.end():])
            route_rows.append({"source": source, "line": line, "declaration": match.group(1), "path_literal": path_match.group(2) if path_match else "", "name_literal": route_name.group(2) if route_name else "", "source_expression": snippet, "inventory_status": "static-route-declaration; grouped-runtime-expansion-pending"})
        if "view" in text or "loadView" in text:
            for match in view_call_re.finditer(text):
                line = text.count("\n", 0, match.start()) + 1
                expr = match.group(1).strip()
                preceding = text[max(0, match.start() - 24):match.start()]
                route_view = re.match(r"view\s*\(\s*(['\"])[^'\"]+\1\s*,\s*(['\"])(.*?)\2", text[match.start():], re.S) if preceding.endswith("Route::") else None
                if route_view:
                    expr = route_view.group(3)
                    php_view_rows.append({"source": source, "line": line, "function_context": "Route::view", "view_expression": expr[:250], "view_literal": expr, "is_dynamic": False})
                    continue
                literal = re.match(r"(['\"])(.*?)\1", expr)
                dynamic_view = not bool(literal) or bool(literal and re.match(r"\s*\.", expr[literal.end():]))
                fn_matches = list(re.finditer(r"function\s+(?:&\s*)?([A-Za-z_][\w]*)\s*\(", text[:match.start()]))
                php_view_rows.append({"source": source, "line": line, "function_context": fn_matches[-1].group(1) if fn_matches else "file-scope-or-closure", "view_expression": expr[:250], "view_literal": literal.group(2) if literal else "", "is_dynamic": dynamic_view})

    write_csv("route_declarations.csv", ["source", "line", "declaration", "path_literal", "name_literal", "source_expression", "inventory_status"], route_rows)
    write_csv("route_group_directives.csv", ["source", "line", "directive", "source_expression"], route_directives)
    write_csv("php_view_references.csv", ["source", "line", "function_context", "view_expression", "view_literal", "is_dynamic"], php_view_rows)

    vue_rows = []
    for path in sorted((ROOT / "resources" / "js").rglob("*.vue")):
        text = read_text(path)
        props = re.search(r"defineProps\s*\(([\s\S]{0,1600}?)\)\s*(?:\n|;|$)", text)
        emits = re.search(r"defineEmits\s*\(([\s\S]{0,800}?)\)\s*(?:\n|;|$)", text)
        vue_rows.append({"path": rel(path), "kind": "page" if "Pages" in path.parts else "component", "sha256": hashlib.sha256(path.read_bytes()).hexdigest(), "imports": " | ".join(re.findall(r"^import\s+[^\n]+", text, re.M)), "props_signature_excerpt": props.group(1).strip()[:1600] if props else "", "emits_signature_excerpt": emits.group(1).strip()[:800] if emits else "", "script_setup": bool(re.search(r"<script[^>]*setup", text)), "inventory_status": "source-recorded; runtime-consumer-map-pending"})
    write_csv("vue_pages_components.csv", ["path", "kind", "sha256", "imports", "props_signature_excerpt", "emits_signature_excerpt", "script_setup", "inventory_status"], vue_rows)

    source_files = []
    for base in (ROOT / "resources", ROOT / "public" / "assets" / "css", ROOT / "public" / "assets" / "js"):
        if not base.exists():
            continue
        for path in sorted(base.rglob("*")):
            if path.is_file() and path.suffix.lower() in {".vue", ".js", ".ts", ".jsx", ".tsx", ".css", ".scss", ".sass"}:
                data = path.read_bytes()
                source_files.append({"path": rel(path), "type": path.suffix.lower(), "bytes": len(data), "sha256": hashlib.sha256(data).hexdigest()})
    write_csv("frontend_assets.csv", ["path", "type", "bytes", "sha256"], source_files)

    behavior_patterns = [
        ("dom-event", re.compile(r"addEventListener\s*\(\s*(['\"])([^'\"]+)\1", re.I), 2),
        ("delegated-event", re.compile(r"\.on\s*\(\s*(['\"])([^'\"]+)\1\s*,\s*(['\"])([^'\"]+)\3", re.I), 2),
        ("event-shorthand", re.compile(r"\.(click|submit|change|keyup|keydown|focus|blur)\s*\(\s*function\b", re.I), 1),
        ("async-request", re.compile(r"\b(fetch|axios\.(?:get|post|put|patch|delete)|\$\.ajax|\$\.get|\$\.post)\s*\(", re.I), 1),
        ("dom-generation", re.compile(r"\b(innerHTML|outerHTML|insertAdjacentHTML|createElement)\b|\.html\s*\(", re.I), 1),
    ]
    behavior_files: dict[str, str] = {}
    for path in blade_paths:
        behavior_files[rel(path)] = read_text(path)
    for base in (ROOT / "resources" / "js", ROOT / "public" / "assets" / "js"):
        if not base.exists():
            continue
        for path in sorted(base.rglob("*.js")):
            if path.name.lower() in {"vendors.js", "vendor.js"}:
                continue
            behavior_files[rel(path)] = read_text(path)
    behavior_rows = []
    for source, text in behavior_files.items():
        occurrences_by_kind: Counter = Counter()
        for kind, pattern, value_group in behavior_patterns:
            for match in pattern.finditer(text):
                occurrences_by_kind[kind] += 1
                line = text.count("\n", 0, match.start()) + 1
                start, end = max(0, match.start() - 100), min(len(text), match.end() + 260)
                snippet = re.sub(r"\s+", " ", text[start:end]).strip()[:420]
                value = match.group(value_group) if value_group <= (pattern.groups or 0) else ""
                if kind == "delegated-event":
                    value = f"{value} {match.group(4)}"
                state_words = [word for word in ("loading", "disabled", "error", "empty", "success", "modal", "focus") if word in snippet.lower()]
                behavior_rows.append({
                    "behavior_id": f"{source}#L{line}:{kind}:{occurrences_by_kind[kind]}", "source": source,
                    "line": line, "behavior_kind": kind, "event_or_api": value,
                    "selector_or_target_evidence": snippet, "state_keyword_candidates": " | ".join(state_words),
                    "inventory_status": "static JS/source occurrence; consumer reachability and runtime behavior pending",
                })
    write_csv("js_behavior_inventory.csv", ["behavior_id", "source", "line", "behavior_kind", "event_or_api", "selector_or_target_evidence", "state_keyword_candidates", "inventory_status"], behavior_rows)

    area_counts = Counter(row["area"] for row in view_rows)
    control_counts = Counter(row["tag"] for row in control_rows)
    summary = {
        "generated_at_utc": datetime.now(timezone.utc).isoformat(),
        "scope": "first-party resources/views Blade templates; routes; PHP view calls; resources Vue/JS/CSS and public/assets CSS/JS",
        "blade_view_count": len(view_rows),
        "view_group_counts": dict(sorted(area_counts.items())),
        "static_control_occurrences": dict(sorted(control_counts.items())),
        "lexical_key_tag_occurrences": dict(sorted(lexical_tag_counts.items())),
        "raw_markup_occurrence_rows": len(lexical_rows),
        "parser_reconciliation_rows": len(parser_reconciliation),
        "route_declaration_occurrences": len(route_rows),
        "route_group_directive_occurrences": len(route_directives),
        "route_files": len(list((ROOT / "routes").rglob("*.php"))),
        "php_view_reference_occurrences": len(php_view_rows),
        "dynamic_php_view_references": sum(bool(row["is_dynamic"]) for row in php_view_rows),
        "blade_dependency_occurrences": len(dependency_rows),
        "dynamic_blade_dependencies": sum(bool(row["is_dynamic"]) for row in dependency_rows),
        "route_name_occurrences_in_views": len(route_ref_rows),
        "asset_reference_occurrences": len(asset_rows),
        "frontend_source_assets": len(source_files),
        "component_tag_occurrences": len(component_rows),
        "vue_pages_and_components": len(vue_rows),
        "javascript_behavior_occurrences": len(behavior_rows),
        "parser_or_component_rows_with_parser_error": sum(row["tag"] == "PARSER_ERROR" for row in component_rows),
        "notes": [
            "Occurrence counts are lexical template records, not unique rendered runtime controls.",
            "Grouped route expansion, runtime role/config branches, JavaScript consumers, and browser state parity still require review.",
            "No credentials, database dumps, user uploads, vendor code, or runtime storage are read by this generator.",
        ],
    }
    (OUT / "inventory_summary.json").write_text(json.dumps(summary, indent=2, ensure_ascii=False) + "\n", encoding="utf-8")
    print(json.dumps(summary, indent=2, ensure_ascii=False))


if __name__ == "__main__":
    main()
