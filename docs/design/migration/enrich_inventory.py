#!/usr/bin/env python3
"""Add route, consumer, component, and migration-candidate joins to the source inventory."""

from __future__ import annotations

import csv
import json
import re
from collections import Counter, defaultdict
from pathlib import Path

OUT = Path(__file__).resolve().parent
ROOT = OUT.parents[2]


def read_csv(name: str) -> list[dict[str, str]]:
    with (OUT / name).open(encoding="utf-8-sig", newline="") as stream:
        return list(csv.DictReader(stream))


def write_csv(name: str, columns: list[str], rows: list[dict]) -> None:
    with (OUT / name).open("w", encoding="utf-8-sig", newline="") as stream:
        writer = csv.DictWriter(stream, fieldnames=columns, extrasaction="ignore")
        writer.writeheader()
        writer.writerows(rows)


def candidate_home(row: dict) -> tuple[str, str, str]:
    path = row["path"]
    area = row["area"]
    kind = row["kind_initial_classification"]
    stem = path.removeprefix("resources/views/").removesuffix(".blade.php")
    if kind == "non-browser-email":
        return f"resources/views-php/emails/{stem.removeprefix('emails/')}.php", "P5", "non-browser email renderer"
    if kind.startswith("payment-handoff"):
        return f"resources/views-php/payment-handoffs/{stem.removeprefix('frontend/')}.php", "P2", "direct external-provider transport response"
    if kind == "role-layout":
        role = {"backend": "Admin", "seller": "Seller", "frontend": "Storefront", "auth": "Auth", "delivery_boys": "Delivery"}.get(area, "Shared")
        return f"resources/js/layouts/{role}/", "P0", "role-specific persistent layout"
    if kind == "shared-fragment":
        role = {"backend": "Operations", "seller": "Seller", "frontend": "Storefront", "auth": "Identity", "support": "Support", "delivery_boys": "Delivery"}.get(area)
        home = f"resources/js/components/{role}/" if role else "resources/js/components/shared/"
        return home, "P0" if area in {"components", "partials", "modals"} else "P2", "reusable view-fragment candidate"
    if kind == "browser-system-flow":
        return f"resources/js/Pages/System/{area.title()}/", "P4", "browser system flow"
    if area == "errors":
        return "resources/js/Pages/System/Errors/", "P4", "app-level browser error page"
    role = {"frontend": "Storefront", "auth": "Auth", "seller": "Seller", "backend": "Admin", "support": "Support", "categories": "Storefront"}.get(area, "System")
    priority = "P1" if area == "frontend" and ("index" in stem or "category" in stem or "search" in stem or "product_details" in stem) else "P3"
    if any(x in path.lower() for x in ("checkout", "payment", "refund", "wallet", "withdraw", "order")):
        priority = "P2"
    return f"resources/js/Pages/{role}/", priority, "interactive browser page candidate"


def owner_for(area: str) -> str:
    return {
        "frontend": "Storefront UI + catalog/enquiry domain owner",
        "categories": "Storefront UI + catalog domain owner",
        "auth": "Identity UI + authentication domain owner",
        "backend": "Operations UI + relevant admin domain owner",
        "seller": "Seller UI + seller operations domain owner",
        "delivery_boys": "Delivery UI + fulfillment domain owner",
        "support": "Support UI + ticket workflow owner",
        "installation": "Platform operations owner",
        "update": "Platform operations owner",
        "emails": "Notification/email owner",
    }.get(area, "Frontend UI + route/domain owner to assign")


def theme_candidate(path: str) -> str:
    names = ("classic", "megamart", "metro", "minima", "reclassic")
    matches = [name for name in names if f"/{name}/" in path.lower()]
    if matches:
        return " | ".join(matches)
    if path.startswith("resources/views/frontend/"):
        return "shared or runtime-configured storefront theme"
    return "role/system surface; no storefront theme"


def method_source(source: str, name: str) -> tuple[int, str]:
    path = ROOT / source
    if not source or not path.is_file() or not name:
        return 0, ""
    text = path.read_text(encoding="utf-8", errors="replace")
    match = re.search(r"\bfunction\s+" + re.escape(name) + r"\s*\([^)]*\)[^{;]*\{", text, re.S)
    if not match:
        return 0, ""
    opening = text.find("{", match.start())
    depth, i, quote, comment = 1, opening + 1, "", ""
    while i < len(text) and depth:
        ch = text[i]
        nxt = text[i:i + 2]
        if comment == "line":
            if ch == "\n": comment = ""
        elif comment == "block":
            if nxt == "*/": comment = ""; i += 1
        elif quote:
            if ch == "\\": i += 1
            elif ch == quote: quote = ""
        elif nxt == "//" or ch == "#":
            comment = "line"
            if nxt == "//": i += 1
        elif nxt == "/*":
            comment = "block"; i += 1
        elif ch in "'\"`":
            quote = ch
        elif ch == "{": depth += 1
        elif ch == "}": depth -= 1
        i += 1
    body = text[opening + 1:i - 1]
    line = text.count("\n", 0, match.start()) + 1
    return line, body


def behavior_evidence(body: str) -> tuple[str, str, str, str]:
    response_patterns = {
        "view": r"\b(?:return\s+)?view\s*\(|\bInertia::render\s*\(",
        "json": r"response\(\)->json\s*\(|response\(\s*\[|JsonResponse",
        "redirect": r"redirect\(\)->|Redirect::|\bback\s*\(\)",
        "download": r"->download\s*\(|response\(\)->download\s*\(|Storage::.*download\s*\(",
        "file-response": r"BinaryFileResponse|StreamedResponse",
    }
    found = [name for name, pattern in response_patterns.items() if re.search(pattern, body, re.I)]
    request = sorted(set(re.findall(r"\$request->(?:input|validate|all|file|query|boolean|integer|has|filled|only)\s*\(\s*['\"]?([\w.-]+)?", body)))
    side_effect_tokens = ("save", "create", "update", "delete", "destroy", "dispatch", "queue", "notify", "event", "transaction", "lockForUpdate")
    effects = [token for token in side_effect_tokens if re.search(r"->" + re.escape(token) + r"\s*\(|::" + re.escape(token) + r"\s*\(", body, re.I)]
    return " | ".join(found) or "no recognized response construct", " | ".join(filter(None, request)), " | ".join(effects), " | ".join(sorted(set(re.findall(r"(?:authorize|can|Gate::|Policy|middleware)\w*", body))))


def actor_for(middleware: list[str], uri: str) -> str:
    text = " ".join(middleware).lower() + " " + uri.lower()
    if "delivery_boy" in text or "delivery" in text:
        return "delivery (candidate)"
    if "seller" in text:
        return "seller (candidate)"
    if "admin" in text or "permission:" in text:
        return "admin/staff (candidate)"
    if "auth" in text or "customer" in text or "user" in text:
        return "buyer/authenticated user (candidate)"
    if "api" in text:
        return "API/client (candidate)"
    return "public/system (candidate)"


def main() -> None:
    views = read_csv("views.csv")
    controls = read_csv("controls.csv")
    deps = read_csv("view_dependencies.csv")
    php_views = read_csv("php_view_references.csv")
    blade_component_uses = read_csv("blade_components.csv")
    runtime_path = OUT / "runtime_routes.json"
    if not runtime_path.exists():
        raise SystemExit("runtime_routes.json missing; run the controller-free route metadata dumper first")
    routes = json.loads(runtime_path.read_text(encoding="utf-8-sig"))

    route_rows, route_view_rows, view_consumer_rows = [], [], []
    action_behavior_rows = []
    view_calls_by_method: dict[tuple[str, str], list[dict]] = defaultdict(list)
    for call in php_views:
        view_calls_by_method[(call["source"], call["function_context"])].append(call)

    for route in routes:
        methods = "|".join(route.get("methods", []))
        uri = route.get("uri", "")
        action = route.get("action", "")
        middleware = route.get("middleware", []) or []
        controller_file = ""
        method = ""
        source_type = "vendor/framework"
        if action.startswith("App\\"):
            source_type = "first-party"
            left, sep, right = action.partition("@")
            method = right if sep else "__invoke"
            controller_file = "app/" + left.removeprefix("App\\").replace("\\", "/") + ".php"
        elif action == "Closure":
            source_type = "first-party-route-closure-source-pending"
        calls = view_calls_by_method.get((controller_file, method), []) if controller_file else []
        method_line, body = method_source(controller_file, method)
        responses, request_evidence, side_effects, authorization_evidence = behavior_evidence(body)
        route_id = f"{methods} {uri} [{route.get('name') or ''}]"
        route_rows.append({
            "route_id": route_id, "methods": methods, "uri": uri, "name": route.get("name") or "",
            "action": action, "middleware": " | ".join(middleware), "actor_candidate": actor_for(middleware, uri),
            "source_type": source_type, "controller_file_candidate": controller_file,
            "method_candidate": method, "domain": route.get("domain") or "",
            "parameters_json": json.dumps(route.get("parameters", [])),
            "inventory_status": "registered-route metadata; view and workflow parity review pending",
        })
        action_behavior_rows.append({
            "route_id": route_id, "action": action, "source_candidate": controller_file,
            "method_candidate": method, "method_start_line": method_line,
            "response_construct_candidates": responses, "request_input_candidates": request_evidence,
            "side_effect_candidates": side_effects, "authorization_code_candidates": authorization_evidence,
            "review_status": "static method-body token scan; domain/permission/response semantics require review" if body else ("closure source candidate in route_closure_source_links.csv" if action == "Closure" else "first-party action method not matched; source/declaration review required" if action.startswith("App\\") else "vendor/framework route; no first-party method expected"),
        })
        if calls:
            classification = "controller method has static view call(s)"
        elif action == "Closure":
            classification = "route closure requires route-source linkage"
        elif source_type != "first-party":
            classification = "vendor/framework route; record dependency, do not migrate vendor"
        else:
            classification = "no static view call; inspect JSON/redirect/download/HTML-fragment response"
        route_view_rows.append({
            "route_id": route_id, "source_type": source_type, "controller_file_candidate": controller_file,
            "method_candidate": method,
            "view_call_candidates": " | ".join(sorted({c.get("view_literal") or c.get("view_expression", "") for c in calls})),
            "candidate_count": len(calls), "response_classification_candidate": classification,
        })
        for call in calls:
            view_consumer_rows.append({
                "view_call_source": call["source"], "line": call["line"], "function_context": call["function_context"],
                "view_expression": call["view_expression"], "view_literal": call["view_literal"],
                "route_id": route_id, "route_name": route.get("name") or "", "consumer_action": action,
            })

    write_csv("routes.csv", ["route_id", "methods", "uri", "name", "action", "middleware", "actor_candidate", "source_type", "controller_file_candidate", "method_candidate", "domain", "parameters_json", "inventory_status"], route_rows)
    write_csv("route_view_candidates.csv", ["route_id", "source_type", "controller_file_candidate", "method_candidate", "view_call_candidates", "candidate_count", "response_classification_candidate"], route_view_rows)
    write_csv("view_route_consumers.csv", ["view_call_source", "line", "function_context", "view_expression", "view_literal", "route_id", "route_name", "consumer_action"], view_consumer_rows)
    write_csv("route_action_behavior.csv", ["route_id", "action", "source_candidate", "method_candidate", "method_start_line", "response_construct_candidates", "request_input_candidates", "side_effect_candidates", "authorization_code_candidates", "review_status"], action_behavior_rows)
    unresolved_methods = [row for row in action_behavior_rows if row["action"].startswith("App\\") and not row["method_start_line"]]
    app_source_basenames: dict[str, list[str]] = defaultdict(list)
    for path in sorted((ROOT / "app").rglob("*.php")):
        app_source_basenames[path.name].append(path.relative_to(ROOT).as_posix())
    for row in unresolved_methods:
        source_path = ROOT / row["source_candidate"]
        basename = Path(row["source_candidate"]).name
        row["source_file_exists"] = "yes" if source_path.is_file() else "no"
        row["same_basename_source_candidates"] = " | ".join(app_source_basenames.get(basename, []))
    write_csv("unresolved_route_methods.csv", ["route_id", "action", "source_candidate", "method_candidate", "source_file_exists", "same_basename_source_candidates", "review_status"], unresolved_methods)

    view_migration_rows = []
    for row in views:
        home, priority, reason = candidate_home(row)
        view_migration_rows.append({
            "view_id": row["view_id"], "current_path": row["path"], "area": row["area"],
            "initial_kind": row["kind_initial_classification"], "theme": theme_candidate(row["path"]),
            "control_source_occurrences": row["inventory_control_source_occurrences"],
            "parser_observed_control_occurrences": row["static_control_occurrences"],
            "raw_token_candidate_occurrences": row["raw_token_candidate_occurrences"],
            "direct_route_name_occurrences": row["route_name_occurrences"],
            "dependency_occurrences": row["includes_components"], "canonical_home_candidate": home,
            "priority_candidate": priority, "reason": reason,
            "owner": owner_for(row["area"]),
            "behavior_accessibility_states": "See controls.csv; loading/empty/error/disabled/focus/keyboard/RTL/motion states require route-state review",
            "inventory_status": "source-mapped; route/role/runtime-state review pending",
        })
    write_csv("view_migration_map.csv", ["view_id", "current_path", "area", "initial_kind", "theme", "control_source_occurrences", "parser_observed_control_occurrences", "raw_token_candidate_occurrences", "direct_route_name_occurrences", "dependency_occurrences", "canonical_home_candidate", "priority_candidate", "reason", "owner", "behavior_accessibility_states", "inventory_status"], view_migration_rows)

    dep_groups: dict[str, list[dict]] = defaultdict(list)
    for dep in deps:
        dep_groups[dep["reference"]].append(dep)
    component_rows = []
    for ref, items in sorted(dep_groups.items(), key=lambda x: (-len(x[1]), x[0])):
        kinds = {item["dependency_kind"] for item in items}
        consumer_areas = {item["source"].split("/")[2] if len(item["source"].split("/")) > 2 else "shared" for item in items}
        role_names = {"backend": "Operations", "seller": "Seller", "frontend": "Storefront", "auth": "Identity", "support": "Support", "delivery_boys": "Delivery"}
        role_homes = {role_names.get(area, "Shared") for area in consumer_areas}
        if "extends" in kinds:
            canonical_home = f"resources/js/layouts/{next(iter(role_homes))}/" if len(role_homes) == 1 else "resources/js/layouts/shared/"
        elif len(role_homes) == 1 and "Shared" not in role_homes:
            canonical_home = f"resources/js/components/{next(iter(role_homes))}/"
        else:
            canonical_home = "resources/js/components/shared/"
        if ref == "frontend." or any(item["is_dynamic"] == "True" for item in items):
            canonical_home = "resources/js/components/Storefront/ThemeVariants/" if "frontend" in consumer_areas else canonical_home
        design_coverage = "token/component links present in role shell; rendered component adoption unverified" if consumer_areas & {"backend", "seller", "frontend"} else "no canonical token shell evidence for all consumers; review required"
        component_rows.append({
            "source_reference": ref, "source_kind": "layout" if "extends" in kinds else "partial/component reference",
            "dependency_kinds": " | ".join(sorted(kinds)), "source_occurrence_count": len(items),
            "consumer_view_count": len({item["source"] for item in items}),
            "consumer_paths": " | ".join(sorted({item["source"] for item in items})),
            "canonical_home_candidate": canonical_home,
            "role_surface": " | ".join(sorted(role_homes)),
            "owner_candidate": " | ".join(sorted({owner_for(area) for area in consumer_areas})),
            "variant_evidence": " | ".join(sorted({item["source"].split("/")[2] if len(item["source"].split("/")) > 2 else "shared" for item in items})),
            "design_system_coverage": design_coverage,
            "repeated_implementation_evidence": f"{len({item['source'] for item in items})} consumer view(s); per-view implementation duplication review pending",
            "behavior_accessibility_states": "Review consumer controls/events; map loading, empty, error, disabled, focus, keyboard, RTL and reduced-motion states",
            "migration_priority_candidate": "P0" if len({item["source"] for item in items}) >= 10 else "P1/P2",
            "inventory_status": "fanout mapped; behavior/variant/owner review pending",
        })
    for use in blade_component_uses:
        use_area = use["source"].split("/")[2] if len(use["source"].split("/")) > 2 else "shared"
        use_role = {"backend": "Operations", "seller": "Seller", "frontend": "Storefront", "auth": "Identity", "support": "Support"}.get(use_area, "Shared")
        component_rows.append({
            "source_reference": use["tag"], "source_kind": "Blade component invocation",
            "dependency_kinds": "custom-tag", "source_occurrence_count": 1, "consumer_view_count": 1,
            "consumer_paths": use["source"], "canonical_home_candidate": f"resources/js/components/{use_role}/",
            "role_surface": use_role,
            "owner_candidate": owner_for(use_area),
            "variant_evidence": "Blade props/attributes need definition review",
            "design_system_coverage": "role shell links observed; component styling adoption unverified",
            "repeated_implementation_evidence": "custom Blade component definition and usage need review",
            "behavior_accessibility_states": "Definition and rendered interaction review pending",
            "migration_priority_candidate": "P1", "inventory_status": "invocation captured; definition/props/consumer review pending",
        })
    write_csv("component_candidates.csv", ["source_reference", "source_kind", "dependency_kinds", "source_occurrence_count", "consumer_view_count", "consumer_paths", "canonical_home_candidate", "role_surface", "owner_candidate", "variant_evidence", "design_system_coverage", "repeated_implementation_evidence", "behavior_accessibility_states", "migration_priority_candidate", "inventory_status"], component_rows)

    by_id = {(row["source"], row["id_attr"]): row for row in controls if row.get("id_attr")}
    form_labels = []
    for label in controls:
        if label["tag"] != "label":
            continue
        try:
            attrs = json.loads(label["attributes_json"] or "{}")
        except json.JSONDecodeError:
            attrs = {}
        target = attrs.get("for", "")
        if target:
            match = by_id.get((label["source"], target))
            form_labels.append({
                "source": label["source"], "label_control_id": label["control_id"],
                "label_line": label["line"], "for_id": target,
                "target_control_id": match["control_id"] if match else "",
                "association_status": "matched" if match else "unmatched-for-id; review",
            })
    write_csv("form_label_links.csv", ["source", "label_control_id", "label_line", "for_id", "target_control_id", "association_status"], form_labels)

    # Record server-rendered mail/PDF destinations so they cannot accidentally
    # be treated as browser pages during the zero-Blade migration.
    server_outputs = []
    app_php = sorted((ROOT / "app").rglob("*.php"))
    email_assignment = re.compile(r"\$array\s*\[\s*['\"]view['\"]\s*\]\s*=\s*(['\"])(.*?)\1")
    pdf_call = re.compile(r"->download\s*\(\s*[^,]+,\s*(['\"])(.*?)\1", re.S)
    pdf_load_view = re.compile(r"\bPDF::loadView\s*\(\s*(['\"])(.*?)\1", re.I)
    for path in app_php:
        source = path.relative_to(ROOT).as_posix()
        body = path.read_text(encoding="utf-8", errors="replace")
        renderer = "mail" if "Mail/" in source or "Notification" in source else "server-rendered output; classify caller"
        for match in email_assignment.finditer(body):
            view = match.group(2)
            line = body.count("\n", 0, match.start()) + 1
            server_outputs.append({"output_kind": "email", "source": source, "line": line, "view": view, "renderer": renderer, "consumer": "dynamic Mailable view argument", "migration_target_candidate": f"resources/views-php/{view.replace('.', '/')}.php", "inventory_status": "static assignment found; compare generated email output and all locale/data branches"})
        for match in re.finditer(r"\bview\s*:\s*(['\"])(emails\.[^'\"]+)\1", body):
            view = match.group(2)
            line = body.count("\n", 0, match.start()) + 1
            server_outputs.append({"output_kind": "email", "source": source, "line": line, "view": view, "renderer": renderer, "consumer": "named Mailable view argument", "migration_target_candidate": f"resources/views-php/{view.replace('.', '/')}.php", "inventory_status": "static email renderer found; compare generated output and all locale/data branches"})
        for ref in php_views:
            if ref["source"] == source and ref["view_literal"].startswith("emails."):
                view = ref["view_literal"]
                server_outputs.append({"output_kind": "email", "source": source, "line": ref["line"], "view": view, "renderer": renderer, "consumer": "static Mailable/notification view call", "migration_target_candidate": f"resources/views-php/{view.replace('.', '/')}.php", "inventory_status": "static email renderer found; compare generated output and all locale/data branches"})
        if "InvoicePdfRenderer" in body:
            for match in pdf_call.finditer(body):
                view = match.group(2)
                line = body.count("\n", 0, match.start()) + 1
                server_outputs.append({"output_kind": "pdf", "source": source, "line": line, "view": view, "renderer": "InvoicePdfRenderer/Dompdf", "consumer": "invoice PDF download", "migration_target_candidate": f"resources/views-php/{view.replace('.', '/')}.php", "inventory_status": "static PDF view argument found; byte/render parity and data branches pending"})
        for match in pdf_load_view.finditer(body):
            view = match.group(2)
            line = body.count("\n", 0, match.start()) + 1
            server_outputs.append({"output_kind": "pdf", "source": source, "line": line, "view": view, "renderer": "PDF::loadView", "consumer": "generated category/brand/user import guide", "migration_target_candidate": f"resources/views-php/{view.replace('.', '/')}.php", "inventory_status": "static PDF renderer found; compare generated output and verify output format"})
    write_csv("server_renderers.csv", ["output_kind", "source", "line", "view", "renderer", "consumer", "migration_target_candidate", "inventory_status"], server_outputs)

    theme_names = ("classic", "megamart", "metro", "minima", "reclassic")
    theme_rows = []
    for theme in theme_names:
        theme_root = ROOT / "resources" / "views" / "frontend" / theme
        if not theme_root.is_dir():
            continue
        files = sorted(theme_root.rglob("*.blade.php"))
        theme_rows.append({
            "theme": theme, "source_root": f"resources/views/frontend/{theme}/",
            "view_count": len(files), "index_views": " | ".join(p.relative_to(ROOT).as_posix() for p in files if p.name.startswith("index")),
            "selection_source": "app/Http/Controllers/HomeController.php:get_setting('homepage_select')",
            "shell_candidate": "resources/views/frontend/layouts/app.blade.php",
            "design_tokens_loaded": "public/assets/css/bighouz-design-tokens.css (shell source reference)",
            "theme_component_css_loaded": "public/assets/css/bighouz-design-system.css (storefront shell)",
            "runtime_review": "theme layout/configuration and representative page parity pending",
        })
    write_csv("theme_variants.csv", ["theme", "source_root", "view_count", "index_views", "selection_source", "shell_candidate", "design_tokens_loaded", "theme_component_css_loaded", "runtime_review"], theme_rows)

    shell_specs = [
        ("storefront", "resources/views/frontend/layouts/app.blade.php"),
        ("seller", "resources/views/seller/layouts/app.blade.php"),
        ("admin/operations", "resources/views/backend/layouts/app.blade.php"),
        ("authentication", "resources/views/auth/layouts/authentication.blade.php"),
    ]
    shell_rows = []
    asset_rows_by_source: dict[str, list[dict[str, str]]] = defaultdict(list)
    for asset in read_csv("view_assets.csv"):
        asset_rows_by_source[asset["source"]].append(asset)
    for role, layout in shell_specs:
        shell_path = ROOT / layout
        content = shell_path.read_text(encoding="utf-8", errors="replace") if shell_path.is_file() else ""
        css = sorted({row["reference"] for row in asset_rows_by_source.get(layout, []) if row["reference_kind"].lower() == "href" and ".css" in row["reference"].lower()})
        shell_rows.append({
            "role_surface": role, "current_shell": layout if content else "not found",
            "token_layer_reference": "public/assets/css/bighouz-design-tokens.css" if "bighouz-design-tokens.css" in content else "not directly referenced",
            "shared_component_layer_reference": "public/assets/css/bighouz-design-components.css" if "bighouz-design-components.css" in content else "not directly referenced",
            "storefront_component_layer_reference": "public/assets/css/bighouz-design-system.css" if "bighouz-design-system.css" in content else "not loaded in this shell",
            "css_asset_candidates": " | ".join(css),
            "runtime_load_order": "static shell links found; network/render cascade not validated",
        })
    write_csv("design_shells.csv", ["role_surface", "current_shell", "token_layer_reference", "shared_component_layer_reference", "storefront_component_layer_reference", "css_asset_candidates", "runtime_load_order"], shell_rows)

    route_counts = Counter(row["source_type"] for row in route_rows)
    view_class_counts = Counter(row["response_classification_candidate"] for row in route_view_rows)
    summary = json.loads((OUT / "inventory_summary.json").read_text(encoding="utf-8"))
    summary.update({
        "registered_route_rows": len(route_rows),
        "registered_route_source_types": dict(route_counts),
        "route_view_classification_candidates": dict(view_class_counts),
        "route_action_behavior_rows": len(action_behavior_rows),
        "route_action_methods_source_found": sum(bool(row["method_start_line"]) for row in action_behavior_rows),
        "first_party_route_methods_unresolved": len(unresolved_methods),
        "unresolved_route_actions_with_missing_source_files": sum(row["source_file_exists"] == "no" for row in unresolved_methods),
        "route_inventory_fixture": "Local SQLite only; affiliate_system activated; no application controller instantiated.",
        "route_inventory_limit": "Registration depends on feature flags; first-party controller responses and route-closure source links still need review.",
        "view_migration_map_rows": len(view_migration_rows),
        "component_candidate_rows": len(component_rows),
        "direct_form_label_associations": len(form_labels),
        "unmatched_form_label_associations": sum(row["association_status"].startswith("unmatched") for row in form_labels),
        "server_rendered_output_rows": len(server_outputs),
        "server_rendered_output_kinds": dict(Counter(row["output_kind"] for row in server_outputs)),
        "theme_variant_rows": len(theme_rows),
        "design_shell_rows": len(shell_rows),
    })
    (OUT / "inventory_summary.json").write_text(json.dumps(summary, indent=2, ensure_ascii=False) + "\n", encoding="utf-8")
    print(json.dumps(summary, indent=2, ensure_ascii=False))


if __name__ == "__main__":
    main()
