# Adding a Problem from Polygon to Contester (`school.sgu.ru`)

This guide explains how to import, update, and attach Polygon problems in the **Contester** (`mod_contester`) Moodle activity module.

## Required Permissions

| Moodle capability | What it allows |
| --- | --- |
| `mod/contester:editproblems` | Open **Add / upload problem**, import/sync problems from Polygon or bridge, upload ZIP packages, edit the global problem bank, and manage tags. |
| `mod/contester:manageproblems` | Attach existing bank problems to a contest, remove them from a contest, and change contest settings. |

Both capabilities are required to use the **Add to this contest after syncing** checkbox automatically during import/upload.

---

## Polygon Preparation Checklist

Before syncing or exporting a problem in Polygon:

1. **Build a package and wait for `READY`.**
   Open **Packages**, build a **Standard** or **Full** package, and wait until its status shows **READY**.
2. **Enable HTML statements.**
   Enable HTML statement rendering for Russian and/or English.
   - Polygon math delimiters (`$$$...$$$` and `$$$$$$...$$$$$$`) are automatically normalized to MathJax (`\(...\)` and `\[...\]`), leaving `<code>` and `<pre>` blocks untouched.
   - If only a PDF statement is present, it is attached as a downloadable link (`statement-<lang>.pdf`) and a warning notification is displayed.
   - **Interaction**, **Scoring**, and **Notes** sections are preserved with their headings.
3. **Grant access.**
   - Descriptor mode (`use_api = false` in `director.toml` without API credentials): make sure you copy the problem's valid descriptor URL.
   - API mode (`use_api = true` in `director.toml`) or hybrid mode (`use_api = false` with `api_key`/`api_secret` set in `director.toml`): share the problem or contest with the portal's configured Polygon account.

---

## Method 1: Direct Import / Sync by URL (Recommended)

1. Open the contest → **Problems** tab → **Add / upload problem** (`upload_problem_form.php`).
2. Use the **first (top) card**: **Import or sync problem from Polygon / bridge**.
3. Enter a URL matching the `director` configuration:

| `director` mode | URL format | Example |
| --- | --- | --- |
| Legacy or hybrid (`use_api = false`, descriptor) | `https://polygon.codeforces.com/<token>/<owner>/<name>` | `https://polygon.codeforces.com/abc123def/teacher/a-plus-b` |
| API or hybrid (pasted browser URL with `problemId`) | `https://polygon.codeforces.com/...?...problemId=<id>` | `https://polygon.codeforces.com/p?problemId=12345` or `/edit-start?problemId=12345&ccid=abc` |
| API or hybrid (problem ID URI) | `polygon://main/id/<problem_id>` | `polygon://main/id/12345` |
| API or hybrid (problem URI) | `polygon://main/p/<owner>/<name>` | `polygon://main/p/teacher/a-plus-b` |
| API or hybrid (contest problem URI) | `polygon://main/<contest_id>/<letter>` | `polygon://main/5001/A` |
| Previously uploaded archive | `direct://<frontend>/<slug>` | `direct://school/a-plus-b` |

> **Hybrid mode:** When `use_api = false` **and** `api_key`/`api_secret` are configured in `director.toml`, legacy contests and descriptor URLs continue working unchanged, while `/p/<owner>/<name>`, `polygon://main/id/<id>`, pasted `?problemId=<id>` browser URLs, and automatic fallback on legacy fetch failures all work through the Polygon API.

> **Do NOT paste:**
> - Browser editor URLs **without** a valid numeric `problemId` (`/problems`, `/contests`, `/edit-start` without `problemId`, `?contestId=`, or `?ccid=`).
> - Whole-contest page URLs (`/c/5001` or `/c/5001/contest.xml`).
> - A trailing `/problem.xml`.
> - Short 2-segment paths such as `polygon://main/owner/name` (missing `p/`).

4. Fill in the remaining options:
   - **dbid**: leave `0` to auto-assign a new `dbid`, or enter an existing `dbid` to update that problem.
   - **Revision**: leave `0` to fetch the **latest** `READY` revision (see below).
   - **Language**: `russian` or `english`.
   - **Add to this contest after syncing**: leave checked to attach the problem to the current contest immediately (requires `mod/contester:manageproblems`).
5. Click **Import / sync problem**.

If validation or bridge communication fails, your typed values are preserved in the form so you can correct the URL and retry.

---

## Method 2: Exporting and Uploading a ZIP Package (Fallback)

Use this method when Polygon is unreachable, blocked by Cloudflare, or not shared with the server.

1. In Polygon **Packages**, build a **Standard** or **Full** package (must contain `problem.xml`) and download the `.zip` archive.
2. On **Add / upload problem**, use the **second card**: **Upload problem package (.zip)**.
3. Fill in:
   - **dbid**: `0` for a new problem or an existing `dbid` to update.
   - **Problem slug**: lowercase identifier matching `^[a-z0-9][a-z0-9_-]{0,63}$` (for example `a-plus-b` or `dp_knapsack_1`).
   - **Package format**: **Polygon package (.zip)** (`polygon_zip`). Use `direct_bundle` only for custom archives accompanied by a JSON spec.
   - **Language**: `russian` or `english`.
   - **Problem package (.zip)**: select the downloaded ZIP.
   - **Add to this contest after syncing**: keep checked to attach the problem to this contest right away.
4. Click **Upload problem package (.zip)**.

> If uploading the archive to `director` succeeds but statement synchronization fails, the inline error displays the assigned `direct://<frontend>/<slug>` URL (and pre-fills it in the top card). You can retry syncing that URL without re-uploading the ZIP.

---

## Revisions and Updating to Latest

- **Fetch latest revision.**
  Keep **Revision = `0`** when importing or syncing from the edit page to always fetch the latest `READY` revision. The problem preview page also provides **Update to latest revision**, which always requests revision `0`.
- **Pin a specific revision.**
  Enter a positive integer in **Revision**, or append `@<rev>` to the URL (for example `polygon://main/p/teacher/a-plus-b@3`).
- Any backend warnings (missing statement, PDF fallback, etc.) are shown as warning banners after redirecting to the problem preview page.

---

## Adding a Problem to a Contest

- **During import/upload:** keep **Add to this contest after syncing** checked (requires `mod/contester:manageproblems`).
- **Later:** open the contest → **Problems** tab (manage contest problems), check the problem under **Available problems**, and click **Save changes**.

---

## Troubleshooting

| Symptom / error | Cause | Fix |
| --- | --- | --- |
| Editor URL rejected (`/problems`, `/contests`, `/edit-*`, `?contestId=`, `?ccid=`, or invalid `problemId`) | A browser link without a valid numeric `problemId` was pasted. | Paste a link containing `?problemId=<id>`, or use `polygon://main/id/<id>`, `polygon://main/p/<owner>/<name>`, or the full descriptor URL. |
| HTTP 409 / `requires Polygon API credentials` | A `problemId` or `/p/<owner>/<name>` reference was used, but `api_key`/`api_secret` are not configured in `director.toml`. | Configure `api_key`/`api_secret` in `director.toml` (hybrid or API mode), use a full descriptor URL, or upload the ZIP archive (Method 2). |
| Contest page URL (`/c/<id>`) | Links to a whole contest instead of a single problem. | Use `polygon://main/<contest_id>/<letter>` or the problem descriptor URL. |
| Trailing `/problem.xml` | Direct XML path pasted. | Remove `/problem.xml` from the end of the URL. |
| Short Polygon path | Missing `p/` or token segment (e.g. `polygon://main/owner/name`). | Use `polygon://main/p/<owner>/<name>` or the full descriptor URL. |
| Invalid `@revision` suffix | Non-positive or non-numeric revision after `@`. | Use a positive integer (`@3`) or remove the suffix for latest. |
| Invalid slug | Uppercase letters, spaces, leading dash, disallowed symbols, or length > 64. | Use only `a-z`, `0-9`, `_`, `-`, starting with a letter or digit. |
| No `READY` package | Package was never built, is still running, or failed. | Build a Standard or Full package in Polygon and wait until it shows `READY`. |
| HTTP 403 / Cloudflare / XML parse error / `response is not a zip` | Polygon denied access, returned an HTML challenge page, or rejected API credentials. | Check descriptor/sharing permissions in Polygon or upload the ZIP archive manually (Method 2). |
| HTTP 404 / not found or not shared | Typo in `owner`/`name` or missing sharing permissions. | Verify the URL and share the problem in Polygon. |
| HTTP 429 | Polygon rate limit hit. | Wait 30–60 seconds and retry. |
| HTTP 413 / archive too large | Uploaded archive exceeds the configured size limit. | Check archive contents or contact an administrator. |
| Invalid ZIP / missing `problem.xml` | Wrong archive type uploaded. | Export the Standard or Full package ZIP from Polygon (not the problem sources). |
| Unknown Polygon instance | Instance name after `polygon://` is not configured in `director`. | Usually `main`; confirm with an administrator if unsure. |
| Timeout (HTTP 504 / curl 28) or bridge unreachable | Polygon timed out or `bridge-moodle` is down. | Retry later, upload the ZIP package, or contact an administrator. |
| PDF statement warning | No HTML statement in package; `statement-<lang>.pdf` was attached. | Enable HTML statements in Polygon and rebuild the package for inline MathJax rendering. |
| Missing statement warning | Backend returned no statement text. | Check Polygon Statements and rebuild the package. |
